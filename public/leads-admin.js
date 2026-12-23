/* ClickShot Metrika — Leads & Qualification admin UI controller. */
(function () {
  'use strict';

  var currentFilter = '';
  var searchQuery = '';
  var searchTimer = null;
  var latestLeads = [];
  var requestSeq = 0;

  function q(sel, root) { return (root || document).querySelector(sel); }
  function qa(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

  function esc(v) {
    if (v === null || v === undefined) return '';
    return String(v)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function fmtNum(v) {
    return new Intl.NumberFormat('ru-RU').format(Number(v || 0));
  }

  function fmtDate(ts) {
    if (!ts) return '—';
    try {
      return new Intl.DateTimeFormat('ru-RU', {
        day: '2-digit', month: '2-digit', year: '2-digit',
        hour: '2-digit', minute: '2-digit'
      }).format(new Date(Number(ts) * 1000));
    } catch (_) {
      return String(ts);
    }
  }

  function currentSiteId() {
    var sel = q('#site');
    return sel ? sel.value : '';
  }

  function currentSiteObj() {
    var id = currentSiteId();
    return (window.clickshotSitesById && window.clickshotSitesById[id]) || null;
  }

  function copyText(text, triggerBtn) {
    if (!text) return;
    navigator.clipboard.writeText(text).then(function () {
      if (!triggerBtn) return;
      var orig = triggerBtn.dataset.origText || triggerBtn.textContent;
      triggerBtn.dataset.origText = orig;
      triggerBtn.textContent = 'Скопировано';
      setTimeout(function () { triggerBtn.textContent = orig; }, 1400);
    }).catch(function () {});
  }

  function setStatus(el, text, tone) {
    if (!el) return;
    el.textContent = text || '';
    el.classList.remove('is-ok', 'is-error');
    if (tone === 'ok') el.classList.add('is-ok');
    if (tone === 'error') el.classList.add('is-error');
  }

  function renderSummary(summary) {
    var s = summary || { total: 0, new: 0, qualified: 0, junk: 0, pending_sync: 0, synced: 0, error: 0 };
    q('#ld-sum-total').textContent = fmtNum(s.total);
    q('#ld-sum-new').textContent = fmtNum(s.new);
    q('#ld-sum-qualified').textContent = fmtNum(s.qualified);
    q('#ld-sum-junk').textContent = fmtNum(s.junk);
    q('#ld-sum-synced').textContent = fmtNum(s.synced);

    var rated = Number(s.qualified || 0) + Number(s.junk || 0);
    q('#ld-sum-qualified-sub').textContent = rated > 0
      ? Math.round((Number(s.qualified || 0) / rated) * 100) + '% от оценённых'
      : 'пока не оценивались';
    q('#ld-sum-synced-sub').textContent = s.pending_sync > 0
      ? 'в очереди: ' + fmtNum(s.pending_sync) + (s.error > 0 ? ', ошибок: ' + fmtNum(s.error) : '')
      : (s.error > 0 ? 'ошибок: ' + fmtNum(s.error) : 'очередь пуста');

    var syncBtn = q('#ld-sync-now');
    if (syncBtn) {
      var queueCount = Number(s.pending_sync || 0) + Number(s.error || 0);
      syncBtn.textContent = queueCount > 0 ? 'Отправить в Метрику (' + queueCount + ')' : 'Отправить в Метрику';
    }
  }

  function syncBadgeHtml(lead) {
    var st = lead.ym_sync_status || 'none';
    if (st === 'synced') {
      return '<span class="ld-badge is-synced" title="Upload ID: ' + esc(lead.ym_upload_id || '—') + '">Метрика: передано</span>';
    }
    if (st === 'pending') {
      return '<span class="ld-badge is-pending">Метрика: в очереди (' + esc(lead.ym_sync_goal || 'qualified_lead') + ')</span>';
    }
    if (st === 'error') {
      return '<span class="ld-badge is-error" title="' + esc(lead.ym_sync_error || '') + '">Ошибка Метрики</span>';
    }
    if (st === 'skipped') {
      return '<span class="ld-badge is-skipped" title="' + esc(lead.ym_sync_error || '') + '">Нет ClientID/yclid</span>';
    }
    return '<span class="ld-badge is-none">Метрика: —</span>';
  }

  function renderLeadRow(lead) {
    var rowClass = lead.status === 'qualified' ? 'ld-row-qualified' : (lead.status === 'junk' ? 'ld-row-junk' : '');
    var utmParts = [lead.utm_source, lead.utm_medium, lead.utm_campaign].filter(Boolean);
    var fields = lead.fields && typeof lead.fields === 'object' ? lead.fields : {};
    var fieldEntries = Object.entries(fields);

    var fieldsHtml = fieldEntries.length
      ? '<div class="ld-fields-list">' + fieldEntries.map(function (pair) {
          return '<div class="ld-field-row"><span class="ld-field-k">' + esc(pair[0]) + '</span><span class="ld-field-v">' + esc(pair[1]) + '</span></div>';
        }).join('') + '</div>'
      : '<div class="ld-help">Поля не переданы</div>';

    var contactHead = '';
    if (lead.contact_name || lead.contact_phone || lead.contact_email) {
      contactHead = '<div class="ld-contact-head">' +
        (lead.contact_name ? '<span class="ld-contact-name">' + esc(lead.contact_name) + '</span>' : '') +
        (lead.contact_phone ? '<a class="ld-contact-phone" href="tel:' + esc(lead.contact_phone.replace(/[^\d+]/g, '')) + '">' + esc(lead.contact_phone) + '</a>' : '') +
        (lead.contact_email ? '<a class="ld-contact-email" href="mailto:' + esc(lead.contact_email) + '">' + esc(lead.contact_email) + '</a>' : '') +
        '</div>';
    }

    var pageLink = '';
    if (lead.page_url) {
      var shortUrl = lead.page_url.replace(/^https?:\/\//i, '');
      pageLink = '<a class="ld-meta-url" href="' + esc(lead.page_url) + '" target="_blank" rel="noopener noreferrer" title="' + esc(lead.page_url) + '">' + esc(shortUrl) + '</a>';
    }

    var idsHtml = '<div class="ld-ids">' +
      (lead.client_id
        ? '<button type="button" class="ld-id-chip" data-copy="' + esc(lead.client_id) + '" title="Нажмите, чтобы скопировать ClientID"><small>ClientID</small><code>' + esc(lead.client_id) + '</code></button>'
        : '<div class="ld-help">ClientID: не пойман</div>') +
      (lead.yclid
        ? '<button type="button" class="ld-id-chip" data-copy="' + esc(lead.yclid) + '" title="Нажмите, чтобы скопировать yclid"><small>yclid</small><code>' + esc(lead.yclid) + '</code></button>'
        : '<div class="ld-help">yclid: —</div>') +
      syncBadgeHtml(lead) +
      (lead.ym_sync_error && lead.ym_sync_status === 'error'
        ? '<div class="ld-help" style="color:var(--ld-bad)">' + esc(lead.ym_sync_error) + '</div>'
        : '') +
      '</div>';

    var priceVal = lead.price !== null && lead.price !== undefined ? String(lead.price) : '';

    return '<tr class="' + rowClass + '" data-lead-id="' + lead.id + '">' +
      '<td>' +
        '<div class="ld-meta-date">' + esc(fmtDate(lead.created_at)) + '</div>' +
        '<div class="ld-meta-id">#' + lead.id + ' · ' + esc(lead.source_type || 'form') + '</div>' +
        (lead.form_name ? '<div class="ld-meta-form">' + esc(lead.form_name) + '</div>' : '') +
        pageLink +
        (utmParts.length ? '<div class="ld-tags"><span class="ld-tag" title="' + esc(utmParts.join(' / ')) + '">' + esc(utmParts.join(' / ')) + '</span></div>' : '') +
      '</td>' +
      '<td>' + contactHead + fieldsHtml + '</td>' +
      '<td>' + idsHtml + '</td>' +
      '<td><div class="ld-actions-col">' +
        '<div class="ld-quality-btns">' +
          '<button type="button" class="ld-qbtn is-good' + (lead.status === 'qualified' ? ' is-active' : '') + '" data-lead-status="qualified">✓ Качественная</button>' +
          '<button type="button" class="ld-qbtn is-bad' + (lead.status === 'junk' ? ' is-active' : '') + '" data-lead-status="junk">✕ Некачественная</button>' +
        '</div>' +
        '<div class="ld-inline-row">' +
          '<input type="number" step="0.01" min="0" class="ld-price-input" data-lead-price placeholder="Сумма, ₽" value="' + esc(priceVal) + '">' +
          '<textarea class="ld-comment-input" data-lead-comment rows="2" placeholder="Комментарий клиента...">' + esc(lead.comment || '') + '</textarea>' +
        '</div>' +
        '<div class="ld-row-foot">' +
          '<span class="ld-save-note" data-lead-note></span>' +
          '<div class="ld-row-btns">' +
            '<button type="button" class="ld-btn-sm" data-lead-save>Сохранить</button>' +
            '<button type="button" class="ld-btn-sm is-danger" data-lead-delete title="Удалить заявку">Удалить</button>' +
          '</div>' +
        '</div>' +
      '</div></td>' +
    '</tr>';
  }

  function renderLeadsTable(leads) {
    latestLeads = leads || [];
    var tbody = q('#ld-tbody');
    var empty = q('#ld-empty');
    if (!tbody || !empty) return;
    if (!latestLeads.length) {
      tbody.innerHTML = '';
      empty.hidden = false;
      return;
    }
    empty.hidden = true;
    tbody.innerHTML = latestLeads.map(renderLeadRow).join('');
  }

  function renderLeadSettings(settings, effectiveCounter) {
    var s = settings || {};
    var enabled = !!s.enabled;
    q('#ld-enabled').checked = enabled;
    q('#ld-banner-off').hidden = enabled;

    var details = q('#ld-settings-details');
    if (details && !details.dataset.userToggled) {
      details.open = !enabled;
    }

    q('#ld-ym-counter').value = s.ym_counter || '';
    q('#ld-ym-counter').placeholder = effectiveCounter ? ('Из Slide Cookie: ' + effectiveCounter) : 'Например, 12345678';
    q('#ld-ym-token').value = '';
    q('#ld-ym-token').placeholder = s.ym_oauth_configured ? 'Токен сохранён (введите новый для замены)' : 'y0_AgAAAA...';
    q('#ld-ym-token-badge').textContent = s.ym_oauth_configured ? 'Токен сохранён' : 'Не задан';
    q('#ld-ym-token-clear').checked = false;
    q('#ld-ym-token-clear-wrap').hidden = !s.ym_oauth_configured;
    q('#ld-ym-qualified-goal').value = s.ym_qualified_goal || 'qualified_lead';
    q('#ld-ym-junk-goal').value = s.ym_junk_goal || '';
    q('#ld-ym-auto-sync').checked = !!s.ym_auto_sync;

    q('#ld-tg-enabled').checked = !!s.telegram_enabled;
    q('#ld-tg-token').value = '';
    q('#ld-tg-token').placeholder = s.telegram_bot_configured ? 'Токен бота сохранён (введите новый для замены)' : '123456:ABC-DEF...';
    q('#ld-tg-token-badge').textContent = s.telegram_bot_configured ? 'Токен сохранён' : 'Не задан';
    q('#ld-tg-token-clear').checked = false;
    q('#ld-tg-token-clear-wrap').hidden = !s.telegram_bot_configured;
    q('#ld-tg-chat-id').value = s.telegram_chat_id || '';

    q('#ld-client-enabled').checked = !!s.client_access_enabled;
    var origin = location.origin;
    var portalUrl = (s.client_access_enabled && s.client_access_token)
      ? origin + '/leads.php?token=' + encodeURIComponent(s.client_access_token)
      : '';
    q('#ld-client-url').value = portalUrl;
    q('#ld-client-url-wrap').hidden = !portalUrl;
    var openLink = q('#ld-client-open');
    if (openLink) openLink.href = portalUrl || '#';

    var siteId = currentSiteId();
    var webhookUrl = (siteId && s.webhook_token)
      ? origin + '/api/lead-webhook.php?site=' + encodeURIComponent(siteId) + '&token=' + encodeURIComponent(s.webhook_token)
      : '';
    q('#ld-webhook-url').value = webhookUrl;

    q('#ld-capture-selectors').value = s.capture_selectors || '';
    q('#ld-ignore-selectors').value = s.ignore_selectors || '';
  }

  async function loadLeads() {
    var siteId = currentSiteId();
    if (!siteId) {
      renderSummary(null);
      renderLeadsTable([]);
      renderLeadSettings(null, '');
      return;
    }
    var seq = ++requestSeq;
    var url = '/api/leads.php?site=' + encodeURIComponent(siteId) + '&t=' + Date.now();
    if (currentFilter) url += '&status=' + encodeURIComponent(currentFilter);
    if (searchQuery) url += '&q=' + encodeURIComponent(searchQuery);

    try {
      var r = await fetch(url, { cache: 'no-store' });
      var d = await r.json();
      if (seq !== requestSeq) return;
      if (!r.ok || !d.ok) throw new Error(d.error || ('HTTP ' + r.status));
      renderSummary(d.summary);
      renderLeadsTable(d.leads);
      renderLeadSettings(d.settings, d.effective_ym_counter || '');
    } catch (e) {
      if (seq !== requestSeq) return;
      setStatus(q('#ld-sync-bar'), e.message || 'Не удалось загрузить заявки', 'error');
    }
  }

  async function updateLeadRow(tr, patch) {
    var siteId = currentSiteId();
    var leadId = Number(tr.dataset.leadId || 0);
    if (!siteId || !leadId) return;
    var note = q('[data-lead-note]', tr);
    setStatus(note, 'Сохраняем…', '');

    try {
      var r = await fetch('/api/leads.php', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(Object.assign({ site: siteId, id: leadId }, patch))
      });
      var d = await r.json();
      if (!r.ok || !d.ok) throw new Error(d.error || 'Не удалось обновить заявку');
      renderSummary(d.summary);
      var idx = latestLeads.findIndex(function (item) { return item.id === leadId; });
      if (idx !== -1) latestLeads[idx] = d.lead;
      tr.outerHTML = renderLeadRow(d.lead);
      var freshTr = q('tr[data-lead-id="' + leadId + '"]');
      if (freshTr) setStatus(q('[data-lead-note]', freshTr), 'Сохранено ✓', 'ok');
    } catch (e) {
      setStatus(note, e.message || 'Ошибка сохранения', 'error');
    }
  }

  async function saveLeadSettings(extraFlags) {
    var siteId = currentSiteId();
    if (!siteId) return;
    var btn = q('#ld-save-settings');
    var status = q('#ld-settings-status');
    var payload = Object.assign({
      enabled: q('#ld-enabled').checked,
      ym_counter: q('#ld-ym-counter').value.trim(),
      ym_oauth_token: q('#ld-ym-token').value.trim(),
      clear_ym_oauth_token: q('#ld-ym-token-clear').checked,
      ym_qualified_goal: q('#ld-ym-qualified-goal').value.trim() || 'qualified_lead',
      ym_junk_goal: q('#ld-ym-junk-goal').value.trim(),
      ym_auto_sync: q('#ld-ym-auto-sync').checked,
      telegram_enabled: q('#ld-tg-enabled').checked,
      telegram_bot_token: q('#ld-tg-token').value.trim(),
      clear_telegram_bot_token: q('#ld-tg-token-clear').checked,
      telegram_chat_id: q('#ld-tg-chat-id').value.trim(),
      client_access_enabled: q('#ld-client-enabled').checked,
      capture_selectors: q('#ld-capture-selectors').value.trim(),
      ignore_selectors: q('#ld-ignore-selectors').value.trim()
    }, extraFlags || {});

    if (btn) btn.disabled = true;
    setStatus(status, 'Сохраняем настройки…', '');
    try {
      var r = await fetch('/api/sites.php', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: siteId, leads: payload })
      });
      var d = await r.json();
      if (!r.ok || !d.ok) throw new Error(d.error || 'Не удалось сохранить настройки');
      if (window.clickshotSitesById && window.clickshotSitesById[siteId]) {
        window.clickshotSitesById[siteId].leads = d.leads;
      }
      var site = currentSiteObj();
      var eff = (d.leads && d.leads.ym_counter) || (site && site.slide_cookie && site.slide_cookie.ym_counter) || '';
      renderLeadSettings(d.leads, eff);
      setStatus(status, 'Настройки сохранены. Изменения сразу применяются к счётчику.', 'ok');
    } catch (e) {
      setStatus(status, e.message || 'Ошибка сохранения', 'error');
    } finally {
      if (btn) btn.disabled = false;
    }
  }

  function bindEvents() {
    var panel = q('#leads-panel');
    if (!panel) return;

    var details = q('#ld-settings-details');
    if (details) {
      details.addEventListener('toggle', function () {
        details.dataset.userToggled = '1';
      });
    }

    qa('.ld-filter-btn', panel).forEach(function (btn) {
      btn.addEventListener('click', function () {
        qa('.ld-filter-btn', panel).forEach(function (b) { b.classList.remove('is-active'); });
        btn.classList.add('is-active');
        currentFilter = btn.dataset.ldFilter || '';
        loadLeads();
      });
    });

    var search = q('#ld-search');
    if (search) {
      search.addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () {
          searchQuery = search.value.trim();
          loadLeads();
        }, 240);
      });
    }

    var reloadBtn = q('#ld-reload');
    if (reloadBtn) reloadBtn.addEventListener('click', loadLeads);

    var quickEnable = q('#ld-quick-enable');
    if (quickEnable) {
      quickEnable.addEventListener('click', function () {
        q('#ld-enabled').checked = true;
        saveLeadSettings();
      });
    }

    var saveSettingsBtn = q('#ld-save-settings');
    if (saveSettingsBtn) saveSettingsBtn.addEventListener('click', function () { saveLeadSettings(); });

    var regenClient = q('#ld-client-regen');
    if (regenClient) {
      regenClient.addEventListener('click', function () {
        if (!confirm('Сменить ссылку доступа клиента? Старая ссылка перестанет работать.')) return;
        saveLeadSettings({ regenerate_client_token: true });
      });
    }

    var regenWebhook = q('#ld-webhook-regen');
    if (regenWebhook) {
      regenWebhook.addEventListener('click', function () {
        if (!confirm('Сменить токен вебхука? Старый URL перестанет принимать заявки.')) return;
        saveLeadSettings({ regenerate_webhook_token: true });
      });
    }

    var copyClient = q('#ld-client-copy');
    if (copyClient) copyClient.addEventListener('click', function () { copyText(q('#ld-client-url').value, copyClient); });

    var copyWebhook = q('#ld-webhook-copy');
    if (copyWebhook) copyWebhook.addEventListener('click', function () { copyText(q('#ld-webhook-url').value, copyWebhook); });

    var exportCid = q('#ld-export-cid');
    if (exportCid) {
      exportCid.addEventListener('click', function () {
        var siteId = currentSiteId();
        if (!siteId) return;
        window.location.href = '/api/leads.php?site=' + encodeURIComponent(siteId) + '&action=export_metrika&id_type=CLIENT_ID';
      });
    }

    var exportYclid = q('#ld-export-yclid');
    if (exportYclid) {
      exportYclid.addEventListener('click', function () {
        var siteId = currentSiteId();
        if (!siteId) return;
        window.location.href = '/api/leads.php?site=' + encodeURIComponent(siteId) + '&action=export_metrika&id_type=YCLID';
      });
    }

    var syncBtn = q('#ld-sync-now');
    if (syncBtn) {
      syncBtn.addEventListener('click', async function () {
        var siteId = currentSiteId();
        if (!siteId) return;
        var bar = q('#ld-sync-bar');
        syncBtn.disabled = true;
        setStatus(bar, 'Отправляем размеченные заявки в Яндекс.Метрику…', '');
        try {
          var r = await fetch('/api/leads.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ site: siteId, action: 'sync_metrika' })
          });
          var d = await r.json();
          if (!r.ok || (!d.ok && !d.synced && d.error)) {
            throw new Error(d.error || (d.errors && d.errors.join('; ')) || 'Ошибка синхронизации');
          }
          if (d.synced === 0 && d.failed === 0 && d.skipped === 0) {
            setStatus(bar, 'Нет новых размеченных заявок в очереди на отправку.', '');
          } else {
            var msg = 'Отправлено в Метрику: ' + d.synced + (d.skipped ? ', пропущено без ID: ' + d.skipped : '') + (d.failed ? ', ошибок: ' + d.failed + ' (' + (d.errors || []).join('; ') + ')' : '');
            setStatus(bar, msg, d.failed ? 'error' : 'ok');
          }
          await loadLeads();
        } catch (e) {
          setStatus(bar, e.message || 'Не удалось отправить в Метрику', 'error');
        } finally {
          syncBtn.disabled = false;
        }
      });
    }

    var tgSetupBtn = q('#ld-tg-setup');
    if (tgSetupBtn) {
      tgSetupBtn.addEventListener('click', async function () {
        var siteId = currentSiteId();
        if (!siteId) return;
        var st = q('#ld-tg-status');
        tgSetupBtn.disabled = true;
        setStatus(st, 'Подключаем webhook Telegram…', '');
        try {
          var r = await fetch('/api/leads.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ site: siteId, action: 'telegram_setup_webhook' })
          });
          var d = await r.json();
          if (!r.ok || !d.ok) throw new Error(d.error || 'Не удалось настроить webhook');
          setStatus(st, 'Webhook подключён' + (d.bot_username ? ' (@' + d.bot_username + ')' : '') + '. Кнопки в чате активны.', 'ok');
        } catch (e) {
          setStatus(st, e.message || 'Ошибка настройки Telegram', 'error');
        } finally {
          tgSetupBtn.disabled = false;
        }
      });
    }

    var tgTestBtn = q('#ld-tg-test');
    if (tgTestBtn) {
      tgTestBtn.addEventListener('click', async function () {
        var siteId = currentSiteId();
        if (!siteId) return;
        var st = q('#ld-tg-status');
        tgTestBtn.disabled = true;
        setStatus(st, 'Отправляем тестовое сообщение…', '');
        try {
          var r = await fetch('/api/leads.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ site: siteId, action: 'telegram_test' })
          });
          var d = await r.json();
          if (!r.ok || !d.ok) throw new Error(d.error || 'Не удалось отправить тест');
          setStatus(st, 'Тестовое сообщение отправлено в Telegram ✓', 'ok');
        } catch (e) {
          setStatus(st, e.message || 'Ошибка отправки в Telegram', 'error');
        } finally {
          tgTestBtn.disabled = false;
        }
      });
    }

    // Delegated table interactions
    var tbody = q('#ld-tbody');
    if (tbody) {
      tbody.addEventListener('click', async function (e) {
        var copyBtn = e.target.closest('[data-copy]');
        if (copyBtn) {
          copyText(copyBtn.dataset.copy, copyBtn.querySelector('code') || copyBtn);
          return;
        }

        var tr = e.target.closest('tr[data-lead-id]');
        if (!tr) return;

        var statusBtn = e.target.closest('[data-lead-status]');
        if (statusBtn) {
          var targetStatus = statusBtn.dataset.leadStatus;
          var nextStatus = statusBtn.classList.contains('is-active') ? 'new' : targetStatus;
          var priceInput = q('[data-lead-price]', tr);
          var commentInput = q('[data-lead-comment]', tr);
          await updateLeadRow(tr, {
            status: nextStatus,
            price: priceInput ? priceInput.value : '',
            comment: commentInput ? commentInput.value : ''
          });
          return;
        }

        if (e.target.closest('[data-lead-save]')) {
          var pIn = q('[data-lead-price]', tr);
          var cIn = q('[data-lead-comment]', tr);
          await updateLeadRow(tr, {
            price: pIn ? pIn.value : '',
            comment: cIn ? cIn.value : ''
          });
          return;
        }

        if (e.target.closest('[data-lead-delete]')) {
          var leadId = Number(tr.dataset.leadId || 0);
          if (!confirm('Удалить заявку #' + leadId + '?')) return;
          var r = await fetch('/api/leads.php', {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ site: currentSiteId(), id: leadId })
          });
          if (r.ok) await loadLeads();
        }
      });
    }

    document.addEventListener('clickshot:tab', function (event) {
      if (event.detail && event.detail.tab === 'leads') loadLeads();
    });

    document.addEventListener('clickshot:site', function () {
      var leadsPanel = q('[data-tab-panel="leads"]');
      if (leadsPanel && !leadsPanel.hidden) loadLeads();
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bindEvents);
  } else {
    bindEvents();
  }
})();
