import assert from 'node:assert/strict';
import http from 'node:http';
import vm from 'node:vm';
import { mkdtempSync, readFileSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { promisify } from 'node:util';
import { spawn, execFile, execFileSync } from 'node:child_process';

const root = resolve(import.meta.dirname, '..');
const workDir = mkdtempSync(join(tmpdir(), 'clickshot-leads-test-'));
const dbPath = join(workDir, 'leads.sqlite');
const password = 'test-leads-password';
const authHeader = 'Basic ' + Buffer.from(`admin:${password}`).toString('base64');

const ymRequests = [];
let respondUpload;
const tgRequests = [];
let tgMsgSeq = 100;
let telegramUnavailable = false;

const mockServer = http.createServer((req, res) => {
  const chunks = [];
  req.on('data', chunk => chunks.push(chunk));
  req.on('end', () => {
    const body = Buffer.concat(chunks).toString('utf8');
    if (req.url.startsWith('/management/v1/counter/')) {
      ymRequests.push({ url: req.url, auth: req.headers.authorization || '', body });
      if (respondUpload && req.method === 'POST') return respondUpload(res);
      res.writeHead(200, { 'Content-Type': 'application/json' });
      if (req.url.includes('/uploading/')) {
        res.end(JSON.stringify({uploading:{id:Number(req.url.split('/').pop()),status:'PROCESSED',source_quantity:1,line_quantity:1}}));
      } else if (req.method === 'GET') {
        res.end(JSON.stringify({
          counter: {
            id: 99887766,
            name: 'Mock Counter',
            goals: [{ id: 1, name: 'Качественная', conditions: [{ type: 'exact', url: 'qualified_lead' }] }],
          },
        }));
      } else {
        res.end(JSON.stringify({ uploading: { id: ymRequests.length, status: 'UPLOADED', source_quantity:1, line_quantity:1 } }));
      }
      return;
    }
    if (req.url.startsWith('/bot')) {
      const parsed = body ? JSON.parse(body) : {};
      tgRequests.push({ url: req.url, payload: parsed });
      if (telegramUnavailable) {
        res.writeHead(503);
        res.end(JSON.stringify({ok:false,description:'Temporary delivery error'}));
        return;
      }
      res.writeHead(200, { 'Content-Type': 'application/json' });
      if (req.url.endsWith('/getMe')) {
        res.end(JSON.stringify({ ok: true, result: { id: 1, username: 'clickshot_test_bot' } }));
      } else if (req.url.endsWith('/sendMessage')) {
        res.end(JSON.stringify({ ok: true, result: { message_id: ++tgMsgSeq } }));
      } else {
        res.end(JSON.stringify({ ok: true, result: true }));
      }
      return;
    }
    res.writeHead(404);
    res.end('not found');
  });
});

await new Promise(resolveListen => mockServer.listen(0, '127.0.0.1', resolveListen));
const mockPort = mockServer.address().port;
const mockBase = `http://127.0.0.1:${mockPort}`;

const env = {
  ...process.env,
  METRIKA_DB_PATH: dbPath,
  METRIKA_DASHBOARD_PASSWORD: password,
  METRIKA_YANDEX_API_BASE: mockBase,
  METRIKA_TELEGRAM_API_BASE: mockBase,
};

execFileSync('php', [join(root, 'bin/database.php'), 'migrate'], { env });

// Find a free port for PHP built-in server.
const probe = http.createServer();
await new Promise(r => probe.listen(0, '127.0.0.1', r));
const phpPort = probe.address().port;
await new Promise(r => probe.close(r));

const phpBase = `http://127.0.0.1:${phpPort}`;
const phpProc = spawn('php', ['-S', `127.0.0.1:${phpPort}`, '-t', join(root, 'public')], {
  env,
  stdio: ['ignore', 'pipe', 'pipe'],
});

async function waitServer() {
  for (let i = 0; i < 60; i++) {
    try {
      const r = await fetch(`${phpBase}/health.php`, { headers: { Authorization: authHeader } });
      if (r.status > 0) return;
    } catch (_) {}
    await new Promise(r => setTimeout(r, 50));
  }
  throw new Error('PHP test server failed to start');
}

async function api(path, options = {}) {
  const headers = { ...(options.headers || {}) };
  if (options.admin) {
    headers.Authorization = authHeader;
    headers.Origin = phpBase;
  }
  const resp = await fetch(`${phpBase}${path}`, { redirect: options.redirect || 'follow', ...options, headers });
  const text = await resp.text();
  let json = null;
  try { json = JSON.parse(text); } catch (_) {}
  const setCookie = typeof resp.headers.getSetCookie === 'function' ? resp.headers.getSetCookie() : [];
  return { status: resp.status, text, json, headers: resp.headers, setCookie };
}

try {
  await waitServer();

  // 1. Create site (leads module disabled by default).
  const createRes = await api('/api/sites.php', {
    method: 'POST',
    admin: true,
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id: 'lead_site', name: 'Test Leads Site', domains: ['client.example'] }),
  });
  assert.equal(createRes.status, 201);

  // Disabled loader must NOT include leads.js.
  const loaderOff = await api('/api/loader.php?id=lead_site');
  assert.equal(loaderOff.status, 200);
  assert.ok(!loaderOff.text.includes('__clickShotLeadsConfig'), 'Disabled leads module must not inject leads.js');

  // Disabled endpoint ignores incoming leads gracefully.
  const leadWhileOff = await api('/api/lead.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Origin: 'https://client.example' },
    body: JSON.stringify({ site: 'lead_site', fields: { 'Имя': 'Иван' } }),
  });
  assert.equal(leadWhileOff.status, 200);
  assert.equal(leadWhileOff.json.captured, false);

  // 2. Enable leads module + Metrika + Telegram + Client portal.
  const putRes = await api('/api/sites.php', {
    method: 'PUT',
    admin: true,
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      id: 'lead_site',
      leads: {
        enabled: true,
        collect_attribution: true,
        collect_telemetry: true,
        ym_counter: '99887766',
        ym_oauth_token: 'secret_oauth_token_123',
        ym_qualified_goal: 'qualified_lead',
        ym_junk_goal: '',
        ym_auto_sync: false,
        telegram_enabled: true,
        telegram_bot_token: '12345678:AABBCCDDEEFFGGHHIIJJKKLLMMNNOOPP',
        telegram_chat_id: '555666777',
        client_access_enabled: true,
      },
    }),
  });
  assert.equal(putRes.status, 200);
  assert.equal(putRes.json.leads.enabled, true);
  assert.equal(putRes.json.leads.ym_oauth_configured, true);
  assert.equal(putRes.json.leads.telegram_bot_configured, true);
  assert.ok(putRes.json.leads.client_access_token.length >= 20);
  assert.ok(putRes.json.leads.webhook_token.length >= 20);
  const clientToken = putRes.json.leads.client_access_token;
  const webhookToken = putRes.json.leads.webhook_token;

  // Enabled loader injects leads.js WITHOUT leaking secret tokens.
  const loaderOn = await api('/api/loader.php?id=lead_site');
  assert.equal(loaderOn.status, 200);
  assert.ok(loaderOn.text.includes('__clickShotLeadsConfig'));
  assert.ok(!loaderOn.text.includes('secret_oauth_token_123'), 'OAuth token leaked in loader.php!');
  assert.ok(!loaderOn.text.includes('AABBCCDDEEFF'), 'Telegram token leaked in loader.php!');
  assert.ok(!loaderOn.text.includes(clientToken), 'Client token leaked in loader.php!');

  // 3. Foreign origin rejected.
  const foreignRes = await api('/api/lead.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Origin: 'https://evil.example' },
    body: JSON.stringify({ site: 'lead_site', fields: { 'Имя': 'Хакер' } }),
  });
  assert.equal(foreignRes.status, 403);

  // 4. Submit lead #1 (with ClientID, yclid, arbitrary fields + sensitive field that must be stripped).
  const lead1Res = await api('/api/lead.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Origin: 'https://client.example' },
    body: JSON.stringify({
      site: 'lead_site',
      form_name: 'Заявка на расчёт',
      page_url: 'https://client.example/services',
      client_id: '1710000000123456789',
      yclid: '9876543210987654321',
      utm_source: 'yandex',
      utm_medium: 'cpc',
      utm_campaign: 'search_msk',
      fields: {
        'ФИО': 'Иван Петров',
        'Телефон': '+7 (999) 123-45-67',
        'Email': 'ivan@example.com',
        'Услуга': 'Ремонт под ключ',
        'Бюджет': '500 000 руб',
        'password': 'must_not_be_stored',
      },
    }),
  });
  assert.equal(lead1Res.status, 201);
  assert.equal(lead1Res.json.duplicate, false);
  const lead1Id = lead1Res.json.id;

  // Telegram sendMessage should have been triggered once.
  assert.equal(tgRequests.length, 1);
  assert.ok(tgRequests[0].url.endsWith('/sendMessage'));
  assert.ok(tgRequests[0].payload.text.includes('Иван Петров'));
  assert.ok(tgRequests[0].payload.text.includes('Ремонт под ключ'));
  assert.ok(!tgRequests[0].payload.text.includes('must_not_be_stored'));

  // Duplicate within 15s is deduplicated and does not spam Telegram.
  const dupRes = await api('/api/lead.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Origin: 'https://client.example' },
    body: JSON.stringify({
      site: 'lead_site',
      form_name: 'Заявка на расчёт',
      page_url: 'https://client.example/services',
      fields: {
        'ФИО': 'Иван Петров',
        'Телефон': '+7 (999) 123-45-67',
        'Email': 'ivan@example.com',
        'Услуга': 'Ремонт под ключ',
        'Бюджет': '500 000 руб',
      },
    }),
  });
  assert.equal(dupRes.status, 201);
  assert.equal(dupRes.json.duplicate, true);
  assert.equal(dupRes.json.id, lead1Id);
  assert.equal(tgRequests.length, 1);

  // 5. Submit lead #2 via Webhook (no ClientID, only yclid) & reject bad webhook token.
  const badWebhook = await api(`/api/lead-webhook.php?site=lead_site&token=wrong`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ name: 'Анна', phone: '+79990001122' }),
  });
  assert.equal(badWebhook.status, 403);

  const lead2Res = await api(`/api/lead-webhook.php?site=lead_site&token=${webhookToken}`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      form_name: 'Marquiz Квиз',
      yclid: '1122334455667788990',
      'Имя': 'Анна Смирнова',
      'Телефон': '+7 999 000-11-22',
      'Город': 'Казань',
    }),
  });
  assert.equal(lead2Res.status, 201);
  const lead2Id = lead2Res.json.id;

  // Lead #3 without ClientID and without yclid + bot telemetry -> risk flags + patterns!
  const lead3Res = await api('/api/lead.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Origin: 'https://client.example',
      'User-Agent': 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/142.0.0.0 Safari/537.36',
    },
    body: JSON.stringify({
      site: 'lead_site',
      form_name: 'Обратный звонок',
      fields: { 'Имя': 'Без ИД', 'Телефон': '+7 900 111-22-33' },
      visitor: {
        language: 'en-US',
        timezone: 'UTC',
        screen_w: 800,
        screen_h: 600,
        gpu_renderer: 'Google SwiftShader',
        webdriver: true,
        time_on_site: 1,
        time_on_page: 1,
        mouse_moves: 0,
        scroll_events: 0,
        key_strokes: 0,
        touch_events: 0,
      },
    }),
  });
  assert.equal(lead3Res.status, 201);
  const lead3Id = lead3Res.json.id;

  // 6. Client portal page + Client token API access & isolation.
  const badPortal = await api('/leads.php?token=invalid_token_1234567890');
  assert.equal(badPortal.status, 403);

  const goodPortal = await api(`/leads.php?token=${clientToken}`);
  assert.equal(goodPortal.status, 200);
  assert.ok(goodPortal.text.includes('Test Leads Site'));

  const clientList = await api(`/api/leads.php?token=${clientToken}`);
  assert.equal(clientList.status, 200);
  assert.equal(clientList.json.leads.length, 3);
  assert.equal(clientList.json.settings, undefined, 'Client API must not expose admin settings');

  // Client updates lead #1 status -> qualified, adds price and comment.
  const clientPatch = await api(`/api/leads.php?token=${clientToken}`, {
    method: 'PUT',
    headers: { 'Content-Type': 'application/json', Origin: phpBase },
    body: JSON.stringify({ id: lead1Id, version:1, status: 'qualified', price: 25000, comment: 'Хороший клиент, созвонились' }),
  });
  assert.equal(clientPatch.status, 200);
  assert.equal(clientPatch.json.lead.status, 'qualified');
  assert.equal(clientPatch.json.lead.price, 25000);
  assert.equal(clientPatch.json.lead.comment, 'Хороший клиент, созвонились');
  assert.equal(clientPatch.json.lead.ym_sync_status, 'pending');
  assert.equal(clientPatch.json.lead.fields.password, undefined);

  // Client must NOT be allowed to delete or export Metrika CSV.
  const clientDelete = await api(`/api/leads.php?token=${clientToken}`, {
    method: 'DELETE',
    headers: { 'Content-Type': 'application/json', Origin: phpBase },
    body: JSON.stringify({ id: lead1Id }),
  });
  assert.equal(clientDelete.status, 403);

  // 6b. Password-protected client portal: cookie session, API enforcement, site isolation & session revocation.
  const shortWithoutPwd = await api('/leads.php?site=lead_site');
  assert.equal(shortWithoutPwd.status, 403, 'Short ?site= link must be rejected when no password is set');

  const setPwdRes = await api('/api/sites.php', {
    method: 'PUT',
    admin: true,
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id: 'lead_site', leads: { client_access_enabled: true, client_password: 'ClientPass2026!' } }),
  });
  assert.equal(setPwdRes.status, 200);
  assert.equal(setPwdRes.json.leads.client_password_configured, true);
  assert.equal(setPwdRes.json.leads.client_password_hash, undefined);

  // Once password is set, token alone must NOT unlock API without session cookie!
  const tokenBlocked = await api(`/api/leads.php?token=${clientToken}`);
  assert.equal(tokenBlocked.status, 401);

  const loginPage = await api('/leads.php?site=lead_site');
  assert.equal(loginPage.status, 200);
  assert.ok(loginPage.text.includes('name="password"'));

  const wrongPwd = await api('/leads.php?site=lead_site', {
    method: 'POST',
    redirect: 'manual',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', Origin: phpBase },
    body: 'password=WrongPassword',
  });
  assert.equal(wrongPwd.status, 401);

  const okLogin = await api('/leads.php?site=lead_site', {
    method: 'POST',
    redirect: 'manual',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', Origin: phpBase },
    body: 'password=' + encodeURIComponent('ClientPass2026!'),
  });
  assert.equal(okLogin.status, 303);
  const cookiePair = (okLogin.setCookie.find(c => c.startsWith('cs_lead_session=')) || '').split(';')[0];
  assert.ok(cookiePair.startsWith('cs_lead_session='), 'Expected HttpOnly client session cookie');

  // Authenticated client can view portal, read leads + patterns, and update comments/status.
  const authedPortal = await api('/leads.php?site=lead_site', { headers: { Cookie: cookiePair } });
  assert.equal(authedPortal.status, 200);
  assert.ok(authedPortal.text.includes('Заявки сайта'));

  const authedList = await api('/api/leads.php?client=1&site=lead_site', { headers: { Cookie: cookiePair } });
  assert.equal(authedList.status, 200);
  assert.equal(authedList.json.leads.length, 3);
  assert.equal(authedList.json.settings, undefined);
  assert.ok(authedList.json.patterns);

  // Client session cannot read another site or admin endpoints.
  const otherSiteAttempt = await api('/api/leads.php?client=1&site=other_site', { headers: { Cookie: cookiePair } });
  assert.equal(otherSiteAttempt.status, 401);
  const adminAttempt = await api('/api/sites.php', { headers: { Cookie: cookiePair } });
  assert.equal(adminAttempt.status, 401);

  // Changing password immediately invalidates existing client session cookie.
  await api('/api/sites.php', {
    method: 'PUT',
    admin: true,
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id: 'lead_site', leads: { client_password: 'NewPassword999' } }),
  });
  const revokedRes = await api('/api/leads.php?client=1&site=lead_site', { headers: { Cookie: cookiePair } });
  assert.equal(revokedRes.status, 401, 'Old session cookie must be invalidated after password change');

  // Qualify lead #2 (yclid only) and lead #3 (no IDs).
  await api('/api/leads.php', {
    method: 'PUT',
    admin: true,
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ site: 'lead_site', id: lead2Id, version:1, status: 'qualified', comment: 'Из квиза' }),
  });
  const l3Patch = await api('/api/leads.php', {
    method: 'PUT',
    admin: true,
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ site: 'lead_site', id: lead3Id, version:1, status: 'qualified' }),
  });
  assert.equal(l3Patch.json.lead.ym_sync_status, 'skipped');

  // 7. Check Metrika token & Sync offline conversions to Yandex Metrika API (verify CLIENT_ID + YCLID batches & NO PII!).
  const checkTokenRes = await api('/api/leads.php', {
    method: 'POST',
    admin: true,
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ site: 'lead_site', action: 'metrika_check' }),
  });
  assert.equal(checkTokenRes.status, 200);
  assert.equal(checkTokenRes.json.ok, true);
  assert.equal(checkTokenRes.json.goal_found, true);

  const syncRes = await api('/api/leads.php', {
    method: 'POST',
    admin: true,
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ site: 'lead_site', action: 'sync_metrika' }),
  });
  assert.equal(syncRes.status, 200);
  assert.equal(syncRes.json.ok, true);
  assert.equal(syncRes.json.synced, 0);
  assert.equal(syncRes.json.processing, 2);
  assert.equal(ymRequests.length, 3);

  const cidReq = ymRequests.find(r => r.url.includes('client_id_type=CLIENT_ID'));
  const yclidReq = ymRequests.find(r => r.url.includes('client_id_type=YCLID'));
  assert.ok(cidReq, 'Expected CLIENT_ID batch');
  assert.ok(yclidReq, 'Expected YCLID batch');
  assert.equal(cidReq.auth, 'OAuth secret_oauth_token_123');
  assert.ok(cidReq.body.includes('ClientId,Target,DateTime,Price,Currency'));
  assert.ok(cidReq.body.includes('1710000000123456789,qualified_lead,'));
  assert.ok(cidReq.body.includes(',25000.00,RUB'));
  assert.ok(!cidReq.body.includes('Иван'), 'PII leaked into Yandex Metrika CSV!');
  assert.ok(!/999\D*123\D*45\D*67/.test(cidReq.body), 'Phone leaked into Yandex Metrika CSV!');

  assert.ok(yclidReq.body.includes('Yclid,Target,DateTime,Price,Currency'));
  assert.ok(yclidReq.body.includes('1122334455667788990,qualified_lead,'));
  assert.ok(!yclidReq.body.includes('Анна'), 'PII leaked into Yandex Metrika YCLID CSV!');

  // Manual CSV export endpoint works too.
  execFileSync('php',['-r', "require 'lib.php'; db()->exec('UPDATE lead_uploads SET next_check=0');"],{env,cwd:root});
  const polled = await api('/api/leads.php',{method:'POST',admin:true,headers:{'Content-Type':'application/json'},body:JSON.stringify({site:'lead_site',action:'sync_metrika'})});
  assert.equal(polled.json.synced,2);
  assert.equal(ymRequests.filter(r=>r.url.includes('/uploading/')).length,2);

  const csvExport = await api('/api/leads.php?site=lead_site&action=export_metrika&id_type=CLIENT_ID', { admin: true });
  assert.equal(csvExport.status, 200);
  assert.ok(csvExport.text.includes('ClientId,Target,DateTime,Price,Currency'));
  assert.ok(csvExport.text.includes('1710000000123456789,qualified_lead,'));

  // 8. Telegram webhook setup + inline button callback + reply comment.
  const setupTg = await api('/api/leads.php', {
    method: 'POST',
    admin: true,
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ site: 'lead_site', action: 'telegram_setup_webhook', base_url: 'https://metrika.clickshot.ru' }),
  });
  assert.equal(setupTg.status, 200);
  assert.equal(setupTg.json.bot_username, 'clickshot_test_bot');
  const setWebhookCall = tgRequests.find(r => r.url.endsWith('/setWebhook'));
  assert.ok(setWebhookCall && setWebhookCall.payload.secret_token);
  const webhookSecret = setWebhookCall.payload.secret_token;

  // Reject Telegram webhook without secret token.
  const badTgHook = await api('/api/telegram-webhook.php?site=lead_site', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({}),
  });
  assert.equal(badTgHook.status, 403);

  // Valid Telegram inline button click -> mark lead #1 as junk.
  const cbRes = await api('/api/telegram-webhook.php?site=lead_site', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-Telegram-Bot-Api-Secret-Token': webhookSecret,
    },
    body: JSON.stringify({
      callback_query: {
        id: 'cq_1',
        data: `lead:j:${lead1Id}`,
        message: { message_id: 101, chat: { id: 555666777 } },
      },
    }),
  });
  assert.equal(cbRes.status, 200);

  // Valid Telegram Reply to lead #1 notification -> appends comment.
  const replyRes = await api('/api/telegram-webhook.php?site=lead_site', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-Telegram-Bot-Api-Secret-Token': webhookSecret,
    },
    body: JSON.stringify({
      message: {
        message_id: 205,
        chat: { id: 555666777 },
        reply_to_message: { message_id: 101 },
        text: 'Ошиблись номером, нецелевой',
      },
    }),
  });
  assert.equal(replyRes.status, 200);

  const afterTg = await api('/api/leads.php?site=lead_site', { admin: true });
  const updated1 = afterTg.json.leads.find(l => l.id === lead1Id);
  assert.equal(updated1.status, 'junk');
  assert.ok(updated1.comment.includes('Ошиблись номером, нецелевой'));

  // 8b. Verify visitor telemetry, risk scoring, anti-fraud patterns & pattern filtering.
  const botLead = afterTg.json.leads.find(l => l.id === lead3Id);
  assert.equal(botLead.browser, 'HeadlessChrome 142');
  assert.equal(botLead.os, 'Linux');
  assert.equal(botLead.gpu_renderer, 'Google SwiftShader');
  assert.equal(botLead.screen_res, '800x600');
  assert.ok(botLead.fingerprint_hash.length === 12);
  assert.ok(botLead.risk_score >= 80, 'Expected high bot risk score');
  assert.ok(botLead.risk_flags.includes('webdriver'));
  assert.ok(botLead.risk_flags.includes('headless_gpu'));
  assert.ok(botLead.risk_flags.includes('instant_submit'));
  assert.ok(botLead.risk_flags.includes('no_interaction'));

  // Mark botLead as junk so junk patterns include it.
  await api('/api/leads.php', {
    method: 'PUT',
    admin: true,
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ site: 'lead_site', id: lead3Id, version:botLead.version, status: 'junk' }),
  });

  const junkPatternsRes = await api('/api/leads.php?site=lead_site&pattern_scope=junk', { admin: true });
  assert.equal(junkPatternsRes.status, 200);
  const pats = junkPatternsRes.json.patterns;
  assert.equal(pats.scope, 'junk');
  assert.equal(pats.scope_count, 2);
  assert.ok(pats.dimensions.gpu.some(r => r.value === 'Google SwiftShader' && r.junk === 1));
  assert.ok(pats.dimensions.risk_flag.some(r => r.value === 'headless_gpu'));
  assert.equal(pats.hours.length, 24);

  const filteredByGpu = await api('/api/leads.php?site=lead_site&filter_field=gpu&filter_value=Google%20SwiftShader', { admin: true });
  assert.equal(filteredByGpu.status, 200);
  assert.equal(filteredByGpu.json.leads.length, 1);
  assert.equal(filteredByGpu.json.leads[0].id, lead3Id);

  // 9. CLI sync-metrika runs cleanly.
  const cliOut = execFileSync('php', [join(root, 'bin/leads.php'), 'sync-metrika', 'lead_site'], { env, encoding: 'utf8' });
  assert.ok(cliOut.includes('Done: synced=0 failed=0'));

  const php = code => execFileSync('php',['-r',"require 'lib.php';"+code],{env,cwd:root,encoding:'utf8'}).trim();
  const post = (file,data,method='POST',admin=true) => api('/api/'+file+'.php',{
    admin,method,headers:{'Content-Type':'application/json',Origin:'https://client.example'},body:JSON.stringify(data)
  });
  const ingest = data => post('lead',{site:'audit',...data},'POST',false);
  const patch = (id,data) => post('leads',{site:'audit',id,...data},'PUT');
  const sync = opts => post('leads',{site:'audit',action:'sync_metrika',...opts});
  const list = async (filter='') => (await api('/api/leads.php?site=audit'+filter,{admin:true})).json;
  const cli = id => promisify(execFile)('php',[join(root,'bin/leads.php'),'sync-metrika',id],{env});
  assert.equal((await post('sites',{id:'audit',name:'Audit',domains:['client.example'],leads:{enabled:true}})).status,201);
  const plain = await ingest({fields:{123:'OK',email:'safe@example.test','Номер карты':'DUMMY','card-number':'DUMMY',account:'OK'},
    page_url:'https://client.example/?private=1#test',client_id:'999999999',visitor:{screen_w:1200}});
  assert.equal(plain.status,201);
  const row = (await list()).leads[0];
  assert.equal(row.client_id,'');
  assert.equal(row.visitor_ip,'');
  assert.equal(row.fingerprint_hash,'');
  assert.equal(row.page_url,'https://client.example/');
  assert.deepEqual(row.fields,{email:'safe@example.test',account:'OK'});
  assert.equal((await patch(row.id,{version:row.version,comment:'keep',price:500})).status,200);
  assert.equal((await patch(row.id,{version:row.version,comment:'',price:'',status:'junk'})).status,409);
  assert.equal((await patch(row.id,{comment:'stale',price:''})).status,409);
  assert.equal((await patch(row.id,{version:2,comment:'я'.repeat(2001)})).status,400);
  assert.equal((await list()).leads[0].price,500);
  assert.equal((await list()).leads[0].comment,'keep');
  const a=await ingest({contact_name:'One'}), b=await ingest({contact_name:'Two'});
  assert.notEqual(a.json.id,b.json.id);
  assert.equal((await post('sites',{id:'audit',leads:{
    collect_attribution:true,ym_counter:'12121',ym_oauth_token:'dummy',ym_junk_goal:'junk_goal'
  }},'PUT')).status,200);
  const late = await ingest({fields:{name:'Late',phone:'+79000000000'},page_url:'https://client.example/test'});
  await patch(late.json.id,{version:1,status:'qualified'});
  const dup=await ingest({fields:{phone:'+79000000000',name:'Late'},client_id:'5454545454',yclid:'9999999'});
  assert.equal(dup.json.duplicate,true);
  assert.equal((await list('&filter_field=page&filter_value=%2F')).leads.length,1);
  assert.equal((await list('&filter_field=page&filter_value=%2Ftest')).leads[0].ym_sync_status,'pending');
  const before = ymRequests.length;
  await assert.rejects(cli('bad id'));
  await assert.rejects(cli('missing_site'));
  assert.equal((await sync({lead_ids:[]})).json.synced,0);
  assert.equal(ymRequests.length,before);
  let release;
  const waiting = new Promise(resolve=>{respondUpload = res=>{
    release=()=>res.end(JSON.stringify({uploading:{id:99,status:'PROCESSED',line_quantity:1,source_quantity:1}}));
    resolve();
  }});
  const first = cli('audit');
  await Promise.race([waiting,first.then(()=>{throw Error('Missing upload')})]);
  try {
    await cli('audit');
    assert.equal(ymRequests.length,before+1);
    assert.equal((await patch(late.json.id,{version:2,status:'junk'})).status,200);
  } finally { release(); }
  await first;
  const current=(await list('&status=junk')).leads[0];
  assert.equal(current.ym_sync_goal,'junk_goal');
  assert.equal(current.ym_sync_status,'pending');
  respondUpload=res=>res.end(JSON.stringify({uploading:{id:100,status:'UPLOADED',line_quantity:0,source_quantity:1}}));
  assert.equal((await sync()).json.failed,1);
  assert.equal((await list('&status=junk')).leads[0].ym_sync_status,'error');
  php("$p=db();$p->beginTransaction();for($i=0;$i<2001;$i++)$p->prepare(\"INSERT INTO leads(site_id,created_at,status,ym_sync_status,client_id,yclid) VALUES('audit',?,'qualified','error',?,?)\")->execute([10000+$i,$i===0?'':'222222','100000'.$i]);$p->commit();");
  assert.equal((await list('&offset=200')).leads.length,200);
  const csv=(await api('/api/leads.php?site=audit&action=export_metrika&id_type=YCLID',{admin:true})).text;
  assert.equal(csv.trim().split('\n').length,2);
  assert.ok(csv.includes('1000000,'));
  const next=await ingest({fields:{name:'Next'},client_id:'999888'});
  await patch(next.json.id,{version:1,status:'qualified'});
  respondUpload=res=>res.end(JSON.stringify({uploading:{id:101,status:'PROCESSED',line_quantity:1,source_quantity:1}}));
  assert.equal((await sync()).json.synced,1);
  assert.ok(ymRequests.at(-1).body.includes('999888,qualified_lead'));
  await patch(next.json.id,{version:2,price:350});
  const batches=ymRequests.length;
  await sync();
  assert.equal(ymRequests.length,batches,'Editing price must not resend a conversion');
  await post('sites',{id:'lead_site',leads:{telegram_chat_id:'555666777,555666778'}},'PUT');
  const extra=await post('lead',{site:'lead_site',fields:{name:'Test'}},'POST',false);
  const message = {update_id:1111,message:{message_id:1234,chat:{id:555666778},reply_to_message:{message_id:tgMsgSeq},text:'second chat'}};
  for(let n=0;n<2;n++){
    const reply=await api('/api/telegram-webhook.php?site=lead_site',{method:'POST',
      headers:{'Content-Type':'application/json','X-Telegram-Bot-Api-Secret-Token':webhookSecret}, body:JSON.stringify(message)});
    assert.equal(reply.status,200);
  }
  assert.equal(php("echo lead_by_id('lead_site',"+extra.json.id+")['comment'];"),'second chat');
  const corrected=await patch(next.json.id,{version:3,status:'new'});
  assert.ok(corrected.json.ok);
  await patch(next.json.id,{version:4,status:'qualified'});
  await sync();
  assert.equal(ymRequests.length,batches,'Resetting the status must not replay the previously processed goal');

  const site='forms_test';
  const createdRules=await post('sites',{id:site,name:'Forms',domains:['client.example'],leads:{
    enabled:true,collect_attribution:true,ym_counter:'7070',ym_oauth_token:'test',ym_junk_goal:'junk',
    client_access_enabled:true
  }});
  assert.equal(createdRules.status,201);
  const getRules=()=>api('/api/leads.php?site='+site,{admin:true});
  const {client_access_token,webhook_token}=(await getRules()).json.settings;
  const policy=(kind,value,exclude=true,target=site)=>api('/api/leads.php?token='+client_access_token,{
    method:'POST',headers:{'Content-Type':'application/json',Origin:phpBase},
    body:JSON.stringify({site:target,action:'form_exclusion',kind,value,exclude})});
  const intake=(name,props={})=>post('lead',{site,fields:{name},...props},'POST',false);
  const meta={form_id:'entry',form_classes:'regular signup',form_name:'Выбор курса',page_url:'https://client.example/apply?key=test',client_id:'444444'};
  const rec=await intake('original',meta);
  const change=(id,version,status)=>post('leads',{site,id,version,status},'PUT');
  await change(rec.json.id,1,'qualified');
  const syncSite=()=>post('leads',{site,action:'sync_metrika'});
  assert.equal((await policy('id','entry',true,'audit')).status,403);
  assert.equal((await policy('class','one two')).status,400);
  assert.equal((await policy('id','#entry')).status,200);
  const hidden=(await getRules()).json;
  assert.equal(hidden.leads.length+hidden.page.total+hidden.summary.total+hidden.patterns.total_analyzed,0);
  assert.equal((await intake('new',meta)).json.captured,false);
  const wh=await api('/api/lead-webhook.php?site='+site+'&token='+webhook_token,{
    method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({formId:'entry',name:'test'})});
  assert.equal(wh.json.captured,false);
  const rest=await api('/api/leads.php?site='+site+'&action=export_metrika',{admin:true});
  assert.equal(rest.text.trim().split('\n').length,1);
  assert.equal((await syncSite()).json.uploads.length,0);
  assert.ok((await ingest({form_id:'entry',fields:{name:'Elsewhere'}})).json.captured);
  for(const [kind,value] of [['class','.signup'],['name','Выбор курса'],['path','/apply']]){
    await policy(kind,value);
    await policy('id','entry',false);
    assert.equal((await intake('another',meta)).json.excluded,true);
    assert.equal((await getRules()).json.summary.total,0);
    await policy(kind,value,false);
    assert.equal((await getRules()).json.summary.total,1);
  }
  await post('sites',{id:site,leads:{ym_counter:'7071'}},'PUT');
  assert.equal((await syncSite()).json.skipped,1);
  assert.equal((await change(rec.json.id,2,'junk')).json.lead.ym_sync_status,'skipped');
  assert.equal((await syncSite()).json.uploads.length,0);
  const firstLimit=await intake('firstLimit',{client_id:'777777'});
  await change(firstLimit.json.id,1,'qualified');
  respondUpload=res=>{res.writeHead(429);res.end('{}')};
  const advance=()=>php("db()->exec(\"UPDATE leads SET ym_retry_at=1 WHERE site_id='forms_test' AND ym_retry_at>0\");");
  for (let i=0;i<4;i++){await syncSite();advance()}
  const freshLimit=await intake('freshLimit',{client_id:'888888'});
  await change(freshLimit.json.id,1,'qualified');
  assert.equal((await syncSite()).json.failed,2);
  advance();
  respondUpload=res=>res.end(JSON.stringify({uploading:{id:125,status:'PROCESSED',source_quantity:1,line_quantity:1}}));
  assert.equal((await syncSite()).json.synced,1);
  assert.ok(ymRequests.at(-1).body.includes('888888,qualified_lead'));
  assert.ok(!ymRequests.at(-1).body.includes('777777,qualified_lead'));
  console.log('PASS Client form rules, hidden history, cross-site isolation, pinned counter, per-lead retries');
  const config={enabled:true,ym_counter:'7071',operator_name:'Test',operator_address:'Demo',operator_email:'forms@example.test',policy_url:'/privacy'};
  const saved=await post('sites',{id:site,slide_cookie:config,leads:{
    telegram_enabled:true,telegram_bot_token:'123456:DummyTelegramTokenForFormsOnly',telegram_chat_id:'1111,2222'
  }},'PUT');
  assert.equal(saved.status,200);
  const doc=JSON.parse(php("echo json_encode(consent_document(site_by_id('forms_test')['slide_cookie']));"));
  const choose=payload=>api('/api/consent.php?site=forms_test',{method:'POST',headers:{
    Origin:'https://client.example','Content-Type':'application/json'
  },body:JSON.stringify(payload)});
  const grant=await choose({action:'granted',method:'keyboard',version:doc.version,hash:doc.hash});
  assert.ok(grant.json.lead_key);
  telegramUnavailable=true;
  const ad=await intake('Ad lead',{lead_key:grant.json.lead_key,utm_source:'test_source',utm_campaign:'test_campaign'});
  assert.ok(tgRequests.at(-1).payload.text.includes('test_campaign'));
  assert.equal((await choose({action:'withdrawn',method:'link',receipt:grant.json.choice.receipt})).status,200);
  const retryTelegram=async()=>{
    php("db()->exec(\"UPDATE lead_messages SET retry_at=0 WHERE site_id='forms_test'\");");
    telegramUnavailable=false;
    const from=tgRequests.length;
    await promisify(execFile)('php',[join(root,'bin/leads.php'),'retry-telegram',site],{env});
    return tgRequests.slice(from);
  };
  const deliveries=await retryTelegram();
  assert.equal(deliveries.length,2);
  assert.ok(deliveries.every(r=>r.url.endsWith('/sendMessage') && !r.payload.text.includes('UTM')));
  telegramUnavailable=true;
  assert.equal((await post('leads',{site,id:ad.json.id,version:1,comment:'Newest'},'PUT')).status,200);
  const changes=await retryTelegram();
  assert.equal(changes.length,2);
  assert.ok(changes.every(r=>r.url.endsWith('/editMessageText') && r.payload.message_id && r.payload.text.includes('Newest') && !r.payload.text.includes('UTM')));
  assert.deepEqual(await retryTelegram(),[]);
  console.log('PASS Telegram refreshes each failed edit and omits attribution after withdrawal');
  const dbCommand = (command,overrides={})=>execFileSync('php',[join(root,'bin/database.php'),command],{env:{...env,...overrides},stdio:'pipe'});
  assert.throws(()=>dbCommand('prune-leads',{METRIKA_LEAD_RETENTION_DAYS:''}));
  dbCommand('prune-leads',{METRIKA_LEAD_RETENTION_DAYS:'30'});
  assert.equal((await list()).page.total,6);
  dbCommand('check');
  console.log('PASS Site scope, queue race, 2001-row export, stale edits, secondary chat and duplicate webhook');

  // 10. Verify browser tracker public/leads.js attribution (yclid/utm/_ym_uid), form capture & password filtering.
  const leadsJsSrc = readFileSync(join(root, 'public/leads.js'), 'utf8');
  const sentBeacons = [];
  const store = new Map();
  const listeners = new Map();
  const cookieJar = new Map([['_ym_uid', '1719999999888777666']]);
  const documentMock = {
    get cookie() { return Array.from(cookieJar.entries()).map(([k, v]) => `${k}=${v}`).join('; '); },
    set cookie(raw) {
      const pair = String(raw).split(';')[0] || '';
      const eq = pair.indexOf('=');
      if (eq > 0) cookieJar.set(pair.slice(0, eq).trim(), pair.slice(eq + 1).trim());
    },
    referrer: 'https://yandex.ru/',
    currentScript: { src: 'https://metrika.clickshot.ru/counter.js?id=lead_site' },
    addEventListener: (type, fn, capture = false) => {
      const key = `${type}:${capture ? 'cap' : 'bub'}`;
      if (!listeners.has(key)) listeners.set(key, []);
      listeners.get(key).push(fn);
    },
  };
  const sandbox = {
    URL,
    Intl,
    Blob: class FakeBlob { constructor(parts) { this.text = parts.join(''); } },
    FormDataEvent:class {},
    fetch: async (url, opts) => {
      assert.equal(opts.credentials, 'omit');
      assert.equal(opts.referrerPolicy, 'no-referrer');
      sentBeacons.push({url,payload:JSON.parse(opts.body)});
      return {ok:true,json:async()=>({captured:true})};
    },
    CSS: { escape: s => s },
    setTimeout: () => 0,
    innerWidth: 1440,
    innerHeight: 900,
    devicePixelRatio: 2,
    screen: { width: 1440, height: 900, colorDepth: 24 },
    addEventListener: () => {},
    location: { href: 'https://client.example/landing?yclid=5544332211&utm_source=yandex&utm_campaign=brand', origin: 'https://client.example' },
    localStorage: {
      getItem: k => store.has(k) ? store.get(k) : null,
      setItem: (k, v) => store.set(k, String(v)),
      removeItem: k => store.delete(k),
    },
    sessionStorage: {
      getItem: () => null,
      setItem: () => {},
    },
    navigator: {
      language: 'ru-RU',
      languages: ['ru-RU', 'en-US'],
      hardwareConcurrency: 8,
      maxTouchPoints: 0,
      platform: 'MacIntel',
      webdriver: false,
      cookieEnabled: true,
      sendBeacon: (url, blob) => { sentBeacons.push({ url, payload: JSON.parse(blob.text) }); return true; },
    },
    document: documentMock,
  };
  sandbox.window = sandbox;
  sandbox.__clickShotLeadsConfig = { collect_attribution:true, collect_telemetry:true, allowed_fields:['ваше имя','телефон','комментарий','имя'], site: 'lead_site', ym_counter: '99887766', capture_selectors: '', ignore_selectors: '' };
  vm.runInNewContext(leadsJsSrc, sandbox);

  // Navigate to another page without yclid in URL: persisted yclid & UTM must still attach!
  sandbox.location.href = 'https://client.example/contacts';

  const makeInput = (overrides) => ({
    tagName: 'INPUT',
    disabled: false,
    type: 'text',
    name: '',
    id: '',
    value: '',
    checked: false,
    getAttribute: (attr) => overrides[attr] || '',
    closest: () => null,
    ...overrides,
  });

  const leadForm = {
    tagName: 'FORM',
    id: 'order-form',
    className: 'lead-form',
    classList: { contains: () => false },
    action: '/send',
    getAttribute: (attr) => ({ method: 'post', 'data-form-name': 'Заказ звонка' }[attr] || ''),
    querySelector: () => null,
    checkValidity: () => true,
    elements: [
      makeInput({ name: 'fio', value: 'Сергей Иванов', placeholder: 'Ваше имя*' }),
      makeInput({ type: 'tel', name: 'phone', value: '+7 911 222-33-44', placeholder: 'Телефон' }),
      makeInput({ type: 'password', name: 'secret', value: 'topsecret' }),
      makeInput({ type: 'hidden', name: '_csrf_token', value: 'abc123' }),
      makeInput({ tagName: 'TEXTAREA', type: 'textarea', name: 'msg', value: 'Нужен расчёт', placeholder: 'Комментарий' }),
    ],
  };

  for (const fn of listeners.get('submit:cap') || []) fn({ target: leadForm, defaultPrevented: false });
  for (const fn of listeners.get('formdata:cap') || []) fn({ target: leadForm });

  await new Promise(resolve=>setImmediate(resolve));
  assert.equal(sentBeacons.length, 1);
  assert.equal(sentBeacons[0].url, 'https://metrika.clickshot.ru/api/lead.php');
  assert.equal(sentBeacons[0].payload.client_id, '1719999999888777666');
  assert.equal(sentBeacons[0].payload.yclid, '5544332211');
  assert.equal(sentBeacons[0].payload.utm_source, 'yandex');
  assert.equal(sentBeacons[0].payload.utm_campaign, 'brand');
  assert.equal(sentBeacons[0].payload.form_name, 'Заказ звонка');
  assert.deepEqual(sentBeacons[0].payload.fields, {
    'Ваше имя': 'Сергей Иванов',
    'Телефон': '+7 911 222-33-44',
    'Комментарий': 'Нужен расчёт',
  });
  assert.equal(sentBeacons[0].payload.visitor.language, 'ru-RU');
  assert.equal(sentBeacons[0].payload.visitor.screen_w, 1440);
  assert.equal(sentBeacons[0].payload.visitor.cpu_cores, 8);
  assert.equal(sentBeacons[0].payload.visitor.webdriver, false);

  // Login form (has password input) must be ignored.
  const loginForm = {
    ...leadForm,
    id: 'login-form',
    querySelector: sel => sel.includes('password') ? {} : null,
  };
  for (const fn of listeners.get('submit:cap') || []) fn({ target: loginForm, defaultPrevented: false });
  for (const fn of listeners.get('formdata:cap') || []) fn({target:loginForm});
  assert.equal(sentBeacons.length, 1, 'Password form must not be captured');

  // Manual API works with persisted attribution.
  sandbox.ClickShotMetrika.lead({ 'Имя': 'Ольга', 'Телефон': '+7 922 555-66-77' }, { formName: 'Квиз' });
  assert.equal(sentBeacons.length, 2);
  assert.equal(sentBeacons[1].payload.source_type, 'manual');
  assert.equal(sentBeacons[1].payload.yclid, '5544332211');
  assert.equal(sentBeacons[1].payload.client_id, '1719999999888777666');

  console.log('PASS Leads module: ingest, dedup, client portal, Metrika CLIENT_ID/YCLID offline conversions (no PII), Telegram buttons & reply comments, leads.js capture');
} finally {
  phpProc.kill('SIGTERM');
  mockServer.close();
  rmSync(workDir, { recursive: true, force: true });
}
