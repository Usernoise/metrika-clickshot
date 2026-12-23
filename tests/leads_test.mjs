import assert from 'node:assert/strict';
import http from 'node:http';
import vm from 'node:vm';
import { mkdtempSync, readFileSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { spawn, execFileSync } from 'node:child_process';

const root = resolve(import.meta.dirname, '..');
const workDir = mkdtempSync(join(tmpdir(), 'clickshot-leads-test-'));
const dbPath = join(workDir, 'leads.sqlite');
const password = 'test-leads-password';
const authHeader = 'Basic ' + Buffer.from(`admin:${password}`).toString('base64');

const ymRequests = [];
const tgRequests = [];
let tgMsgSeq = 100;

const mockServer = http.createServer((req, res) => {
  const chunks = [];
  req.on('data', chunk => chunks.push(chunk));
  req.on('end', () => {
    const body = Buffer.concat(chunks).toString('utf8');
    if (req.url.startsWith('/management/v1/counter/')) {
      ymRequests.push({ url: req.url, auth: req.headers.authorization || '', body });
      res.writeHead(200, { 'Content-Type': 'application/json' });
      if (req.method === 'GET') {
        res.end(JSON.stringify({
          counter: {
            id: 99887766,
            name: 'Mock Counter',
            goals: [{ id: 1, name: 'Качественная', conditions: [{ type: 'exact', url: 'qualified_lead' }] }],
          },
        }));
      } else {
        res.end(JSON.stringify({ uploading: { id: 'upload_' + ymRequests.length, status: 'UPLOADED' } }));
      }
      return;
    }
    if (req.url.startsWith('/bot')) {
      const parsed = body ? JSON.parse(body) : {};
      tgRequests.push({ url: req.url, payload: parsed });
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
    body: JSON.stringify({ id: lead1Id, status: 'qualified', price: 25000, comment: 'Хороший клиент, созвонились' }),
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
    body: JSON.stringify({ site: 'lead_site', id: lead2Id, status: 'qualified', comment: 'Из квиза' }),
  });
  const l3Patch = await api('/api/leads.php', {
    method: 'PUT',
    admin: true,
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ site: 'lead_site', id: lead3Id, status: 'qualified' }),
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
  assert.equal(syncRes.json.synced, 2);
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
  assert.ok(!cidReq.body.includes('999'), 'Phone leaked into Yandex Metrika CSV!');

  assert.ok(yclidReq.body.includes('Yclid,Target,DateTime,Price,Currency'));
  assert.ok(yclidReq.body.includes('1122334455667788990,qualified_lead,'));
  assert.ok(!yclidReq.body.includes('Анна'), 'PII leaked into Yandex Metrika YCLID CSV!');

  // Manual CSV export endpoint works too.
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
    body: JSON.stringify({ site: 'lead_site', id: lead3Id, status: 'junk' }),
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
  sandbox.__clickShotLeadsConfig = { site: 'lead_site', ym_counter: '99887766', capture_selectors: '', ignore_selectors: '' };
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
  for (const fn of listeners.get('submit:bub') || []) fn({ target: leadForm, defaultPrevented: false });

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
  for (const fn of listeners.get('submit:bub') || []) fn({ target: loginForm, defaultPrevented: false });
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
