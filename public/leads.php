<?php
declare(strict_types=1);

require dirname(__DIR__) . '/lib.php';

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

$token = trim((string)($_GET['token'] ?? ''));
$site = $token !== '' ? site_by_client_token($token) : null;

if (!$site) {
    http_response_code(403);
    ?><!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Доступ закрыт — ClickShot Заявки</title>
<style>
body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:#e6e9f0;color:#3b4256;font:14px/1.6 system-ui,-apple-system,sans-serif}
.box{max-width:440px;padding:28px;border-radius:20px;background:#e6e9f0;box-shadow:-9px -9px 18px #fff,9px 9px 18px #c3c7d1;text-align:center}
h1{margin:0 0 8px;font-size:20px}
p{margin:0;color:#6b7280}
</style>
</head>
<body>
<div class="box">
  <h1>Ссылка недействительна</h1>
  <p>Кабинет заявок отключён или ссылка была перегенерирована. Запросите актуальную ссылку у администратора.</p>
</div>
</body>
</html><?php
    exit;
}

$siteName = (string)$site['name'];
?>
<!DOCTYPE html>
<html lang="ru" data-theme="neu">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Заявки — <?= e($siteName) ?></title>
<link rel="stylesheet" href="/admin-theme-neu.css">
<link rel="stylesheet" href="/leads-admin.css?v=20261223">
<style>
@import url('https://fonts.googleapis.com/css2?family=Geologica:wght@500;600;700&family=JetBrains+Mono:wght@400;500&family=Onest:wght@400;500;600&display=swap');
:root{--font:'Onest',sans-serif;--mono:'JetBrains Mono',monospace;--display:'Geologica',sans-serif}
body.client-portal{margin:0 auto;max-width:1320px;padding:26px 24px 56px;background:var(--neu-surface,#e6e9f0);color:var(--neu-ink,#3b4256);font:13px/1.5 var(--font);display:block}
.cp-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px;margin-bottom:20px}
.cp-head h1{margin:0;font:600 24px/1.2 var(--display);letter-spacing:-0.02em}
.cp-sub{color:var(--neu-muted,#7b8399);font-size:13px;margin-top:4px}
.cp-badge{display:inline-flex;align-items:center;gap:8px;padding:7px 13px;border-radius:999px;background:var(--neu-surface,#e6e9f0);box-shadow:var(--neu-inset-sm);font:500 11px var(--mono);color:var(--neu-ink)}
.cp-dot{width:8px;height:8px;border-radius:50%;background:var(--neu-teal,#3ec9a7)}
.fc-btn{border-radius:12px;padding:8px 14px;border:0;font:600 12px var(--font);cursor:pointer;background:var(--neu-surface);color:var(--neu-ink);box-shadow:var(--neu-raised-sm)}
.fc-btn:hover{color:var(--neu-accent)}
</style>
</head>
<body class="client-portal">
<header class="cp-head">
  <div>
    <h1>Заявки сайта «<?= e($siteName) ?>»</h1>
    <div class="cp-sub">Отмечайте качественные и некачественные заявки — оценки автоматически передаются для обучения рекламы в Яндекс.Метрике.</div>
  </div>
  <div class="cp-badge"><span class="cp-dot"></span>ClickShot · кабинет заявок</div>
</header>

<main id="leads-panel" class="ld-stack">
  <section class="ld-summary" aria-label="Сводка по заявкам">
    <div class="ld-stat"><div class="ld-stat-label">Всего заявок</div><div class="ld-stat-val" id="cp-total">0</div><div class="ld-stat-sub">за всё время</div></div>
    <div class="ld-stat"><div class="ld-stat-label">Новые</div><div class="ld-stat-val" id="cp-new">0</div><div class="ld-stat-sub">ждут оценки</div></div>
    <div class="ld-stat is-good"><div class="ld-stat-label">Качественные</div><div class="ld-stat-val" id="cp-qualified">0</div><div class="ld-stat-sub" id="cp-qualified-sub">пока не оценивались</div></div>
    <div class="ld-stat is-bad"><div class="ld-stat-label">Некачественные</div><div class="ld-stat-val" id="cp-junk">0</div><div class="ld-stat-sub">спам / нецелевые</div></div>
    <div class="ld-stat is-info"><div class="ld-stat-label">В Метрике</div><div class="ld-stat-val" id="cp-synced">0</div><div class="ld-stat-sub" id="cp-synced-sub">—</div></div>
  </section>

  <section class="ld-card">
    <div class="ld-toolbar">
      <div class="ld-filters" role="group" aria-label="Фильтр по статусу">
        <button type="button" class="ld-filter-btn is-active" data-filter="">Все</button>
        <button type="button" class="ld-filter-btn" data-filter="new">Новые</button>
        <button type="button" class="ld-filter-btn" data-filter="qualified">Качественные</button>
        <button type="button" class="ld-filter-btn" data-filter="junk">Некачественные</button>
      </div>
      <div class="ld-toolbar-right">
        <input type="search" id="cp-search" class="ld-search" placeholder="Поиск: ФИО, телефон, поле, комментарий...">
        <button type="button" class="fc-btn" id="cp-reload">Обновить</button>
      </div>
    </div>
    <div class="ld-sync-bar" id="cp-status" role="status" aria-live="polite">Нажмите «Качественная» или «Некачественная» напротив заявки. При необходимости укажите сумму и комментарий.</div>
    <div class="ld-table-wrap">
      <table class="ld-table">
        <thead>
          <tr>
            <th>Дата / источник</th>
            <th>Контакты и все поля формы</th>
            <th>ClientID / yclid / Метрика</th>
            <th>Оценка качества, сумма и комментарий</th>
          </tr>
        </thead>
        <tbody id="cp-tbody"></tbody>
      </table>
      <div class="ld-empty" id="cp-empty" hidden>
        <strong>Заявок пока нет</strong>
        Новые заявки с форм сайта появятся здесь автоматически.
      </div>
    </div>
  </section>
</main>

<script>
(function () {
  'use strict';
  var TOKEN = <?= json_encode($token, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var currentFilter = '';
  var searchQuery = '';
  var searchTimer = null;

  function q(s, r) { return (r || document).querySelector(s); }
  function qa(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  function esc(v) {
    if (v === null || v === undefined) return '';
    return String(v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
  }
  function fmtNum(v) { return new Intl.NumberFormat('ru-RU').format(Number(v || 0)); }
  function fmtDate(ts) {
    if (!ts) return '—';
    return new Intl.DateTimeFormat('ru-RU', { day: '2-digit', month: '2-digit', year: '2-digit', hour: '2-digit', minute: '2-digit' }).format(new Date(Number(ts) * 1000));
  }

  function renderSummary(s) {
    s = s || {};
    q('#cp-total').textContent = fmtNum(s.total);
    q('#cp-new').textContent = fmtNum(s.new);
    q('#cp-qualified').textContent = fmtNum(s.qualified);
    q('#cp-junk').textContent = fmtNum(s.junk);
    q('#cp-synced').textContent = fmtNum(s.synced);
    var rated = Number(s.qualified || 0) + Number(s.junk || 0);
    q('#cp-qualified-sub').textContent = rated > 0 ? Math.round((Number(s.qualified || 0) / rated) * 100) + '% от оценённых' : 'пока не оценивались';
    q('#cp-synced-sub').textContent = s.pending_sync > 0 ? 'в очереди: ' + fmtNum(s.pending_sync) : 'синхронизировано';
  }

  function syncBadge(lead) {
    var st = lead.ym_sync_status || 'none';
    if (st === 'synced') return '<span class="ld-badge is-synced">Метрика: передано</span>';
    if (st === 'pending') return '<span class="ld-badge is-pending">Метрика: в очереди</span>';
    if (st === 'error') return '<span class="ld-badge is-error">Ошибка отправки</span>';
    if (st === 'skipped') return '<span class="ld-badge is-skipped">Нет ClientID/yclid</span>';
    return '<span class="ld-badge is-none">Метрика: —</span>';
  }

  function rowHtml(lead) {
    var rowClass = lead.status === 'qualified' ? 'ld-row-qualified' : (lead.status === 'junk' ? 'ld-row-junk' : '');
    var utm = [lead.utm_source, lead.utm_medium, lead.utm_campaign].filter(Boolean);
    var entries = Object.entries(lead.fields || {});
    var fieldsHtml = entries.length
      ? '<div class="ld-fields-list">' + entries.map(function (p) { return '<div class="ld-field-row"><span class="ld-field-k">' + esc(p[0]) + '</span><span class="ld-field-v">' + esc(p[1]) + '</span></div>'; }).join('') + '</div>'
      : '<div class="ld-help">Поля не переданы</div>';
    var contactHead = (lead.contact_name || lead.contact_phone || lead.contact_email)
      ? '<div class="ld-contact-head">' +
          (lead.contact_name ? '<span class="ld-contact-name">' + esc(lead.contact_name) + '</span>' : '') +
          (lead.contact_phone ? '<a class="ld-contact-phone" href="tel:' + esc(lead.contact_phone.replace(/[^\d+]/g, '')) + '">' + esc(lead.contact_phone) + '</a>' : '') +
          (lead.contact_email ? '<a class="ld-contact-email" href="mailto:' + esc(lead.contact_email) + '">' + esc(lead.contact_email) + '</a>' : '') +
        '</div>'
      : '';
    var pageLink = lead.page_url
      ? '<a class="ld-meta-url" href="' + esc(lead.page_url) + '" target="_blank" rel="noopener noreferrer">' + esc(lead.page_url.replace(/^https?:\/\//i, '')) + '</a>'
      : '';
    var priceVal = lead.price !== null && lead.price !== undefined ? String(lead.price) : '';

    return '<tr class="' + rowClass + '" data-lead-id="' + lead.id + '">' +
      '<td>' +
        '<div class="ld-meta-date">' + esc(fmtDate(lead.created_at)) + '</div>' +
        '<div class="ld-meta-id">#' + lead.id + '</div>' +
        (lead.form_name ? '<div class="ld-meta-form">' + esc(lead.form_name) + '</div>' : '') +
        pageLink +
        (utm.length ? '<div class="ld-tags"><span class="ld-tag">' + esc(utm.join(' / ')) + '</span></div>' : '') +
      '</td>' +
      '<td>' + contactHead + fieldsHtml + '</td>' +
      '<td><div class="ld-ids">' +
        (lead.client_id ? '<button type="button" class="ld-id-chip" data-copy="' + esc(lead.client_id) + '"><small>ClientID</small><code>' + esc(lead.client_id) + '</code></button>' : '<div class="ld-help">ClientID: —</div>') +
        (lead.yclid ? '<button type="button" class="ld-id-chip" data-copy="' + esc(lead.yclid) + '"><small>yclid</small><code>' + esc(lead.yclid) + '</code></button>' : '<div class="ld-help">yclid: —</div>') +
        syncBadge(lead) +
      '</div></td>' +
      '<td><div class="ld-actions-col">' +
        '<div class="ld-quality-btns">' +
          '<button type="button" class="ld-qbtn is-good' + (lead.status === 'qualified' ? ' is-active' : '') + '" data-status="qualified">✓ Качественная</button>' +
          '<button type="button" class="ld-qbtn is-bad' + (lead.status === 'junk' ? ' is-active' : '') + '" data-status="junk">✕ Некачественная</button>' +
        '</div>' +
        '<div class="ld-inline-row">' +
          '<input type="number" step="0.01" min="0" class="ld-price-input" data-price placeholder="Сумма, ₽" value="' + esc(priceVal) + '">' +
          '<textarea class="ld-comment-input" data-comment rows="2" placeholder="Ваш комментарий...">' + esc(lead.comment || '') + '</textarea>' +
        '</div>' +
        '<div class="ld-row-foot"><span class="ld-save-note" data-note></span><button type="button" class="ld-btn-sm" data-save>Сохранить</button></div>' +
      '</div></td>' +
    '</tr>';
  }

  async function loadLeads() {
    var url = '/api/leads.php?token=' + encodeURIComponent(TOKEN) + '&t=' + Date.now();
    if (currentFilter) url += '&status=' + encodeURIComponent(currentFilter);
    if (searchQuery) url += '&q=' + encodeURIComponent(searchQuery);
    var r = await fetch(url, { cache: 'no-store' });
    var d = await r.json();
    if (!r.ok || !d.ok) {
      q('#cp-status').textContent = d.error || 'Не удалось загрузить заявки';
      return;
    }
    renderSummary(d.summary);
    var leads = d.leads || [];
    q('#cp-empty').hidden = leads.length > 0;
    q('#cp-tbody').innerHTML = leads.map(rowHtml).join('');
  }

  async function patchLead(tr, patch) {
    var id = Number(tr.dataset.leadId || 0);
    var note = q('[data-note]', tr);
    if (note) { note.textContent = 'Сохраняем…'; note.className = 'ld-save-note'; }
    var r = await fetch('/api/leads.php?token=' + encodeURIComponent(TOKEN), {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(Object.assign({ id: id }, patch))
    });
    var d = await r.json();
    if (!r.ok || !d.ok) {
      if (note) { note.textContent = d.error || 'Ошибка'; note.className = 'ld-save-note is-error'; }
      return;
    }
    renderSummary(d.summary);
    tr.outerHTML = rowHtml(d.lead);
    var fresh = q('tr[data-lead-id="' + id + '"]');
    if (fresh) {
      var n = q('[data-note]', fresh);
      if (n) { n.textContent = 'Сохранено ✓'; n.className = 'ld-save-note is-ok'; }
    }
  }

  qa('.ld-filter-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      qa('.ld-filter-btn').forEach(function (b) { b.classList.remove('is-active'); });
      btn.classList.add('is-active');
      currentFilter = btn.dataset.filter || '';
      loadLeads();
    });
  });

  q('#cp-search').addEventListener('input', function (e) {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function () {
      searchQuery = e.target.value.trim();
      loadLeads();
    }, 240);
  });

  q('#cp-reload').addEventListener('click', loadLeads);

  q('#cp-tbody').addEventListener('click', function (e) {
    var copyBtn = e.target.closest('[data-copy]');
    if (copyBtn) {
      navigator.clipboard.writeText(copyBtn.dataset.copy).catch(function () {});
      return;
    }
    var tr = e.target.closest('tr[data-lead-id]');
    if (!tr) return;
    var stBtn = e.target.closest('[data-status]');
    if (stBtn) {
      var next = stBtn.classList.contains('is-active') ? 'new' : stBtn.dataset.status;
      patchLead(tr, { status: next, price: q('[data-price]', tr).value, comment: q('[data-comment]', tr).value });
      return;
    }
    if (e.target.closest('[data-save]')) {
      patchLead(tr, { price: q('[data-price]', tr).value, comment: q('[data-comment]', tr).value });
    }
  });

  loadLeads();
})();
</script>
</body>
</html>
