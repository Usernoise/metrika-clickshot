<?php
declare(strict_types=1);

require dirname(__DIR__) . '/lib.php';

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

$token = trim((string)($_GET['token'] ?? ''));
$siteParam = clean_site_id($_GET['site'] ?? '');

$site = null;
$settings = null;
$authByToken = false;

if ($token !== '') {
    $site = site_by_client_token($token);
    if ($site) {
        $settings = lead_settings_raw($site['id']);
        $authByToken = true;
    }
} elseif ($siteParam !== '') {
    $candidate = site_by_id($siteParam);
    if ($candidate) {
        $candidateSettings = lead_settings_raw($candidate['id']);
        // Short ?site= link works only when client access is enabled AND protected by a password.
        if ($candidateSettings['client_access_enabled'] && $candidateSettings['client_password_hash'] !== '') {
            $site = $candidate;
            $settings = $candidateSettings;
        }
    }
}

if (!$site || !$settings || !$settings['client_access_enabled']) {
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
  <p>Кабинет заявок отключён, пароль не задан или ссылка была перегенерирована. Запросите актуальный доступ у администратора.</p>
</div>
</body>
</html><?php
    exit;
}

$selfQuery = $authByToken ? ('?token=' . rawurlencode($token)) : ('?site=' . rawurlencode($site['id']));
$selfUrl = '/leads.php' . $selfQuery;
$passwordRequired = $settings['client_password_hash'] !== '';
$loginError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_admin_origin();
    $action = (string)($_POST['action'] ?? 'login');
    if ($action === 'logout') {
        lead_client_clear_cookie();
        header('Location: ' . $selfUrl, true, 303);
        exit;
    }
    if ($passwordRequired) {
        $password = (string)($_POST['password'] ?? '');
        try {
            if ($password !== '' && lead_client_verify_password($site['id'], $password)) {
                lead_client_issue_cookie($site['id'], $settings);
                header('Location: ' . $selfUrl, true, 303);
                exit;
            }
            $loginError = 'Неверный пароль. Проверьте раскладку и попробуйте ещё раз.';
            http_response_code(401);
        } catch (OverflowException $e) {
            $loginError = 'Слишком много попыток входа. Подождите минуту и попробуйте снова.';
            http_response_code(429);
        }
    }
}

$hasSession = $passwordRequired ? (lead_client_session_site($site['id']) !== null) : true;
$siteName = (string)$site['name'];

if ($passwordRequired && !$hasSession) {
    ?><!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Вход в кабинет заявок — <?= e($siteName) ?></title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Geologica:wght@500;600;700&family=JetBrains+Mono:wght@400;500&family=Onest:wght@400;500;600&display=swap');
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:#e6e9f0;color:#3b4256;font:14px/1.55 'Onest',system-ui,sans-serif;-webkit-font-smoothing:antialiased}
.login-card{width:min(100%,420px);padding:32px 28px;border-radius:26px;background:#e6e9f0;box-shadow:-9px -9px 18px #fff,9px 9px 18px #c3c7d1}
.badge{display:inline-flex;align-items:center;gap:8px;padding:6px 12px;border-radius:999px;background:#e6e9f0;box-shadow:inset -3px -3px 6px #fff,inset 3px 3px 6px #c3c7d1;font:500 10px 'JetBrains Mono',monospace;letter-spacing:.08em;text-transform:uppercase;color:#687086}
.badge i{width:7px;height:7px;border-radius:50%;background:#3ec9a7}
h1{margin:16px 0 6px;font:600 22px/1.2 'Geologica',sans-serif;letter-spacing:-.02em;color:#2e3547}
.sub{margin:0 0 22px;color:#747c94;font-size:13px}
.err{margin:0 0 16px;padding:11px 13px;border-radius:12px;background:rgba(227,104,95,.14);color:#c4453d;font-size:12px;font-weight:500}
label{display:grid;gap:7px;font:500 12px 'Onest',sans-serif;color:#4a5368}
input[type="password"]{width:100%;height:46px;padding:10px 14px;border:0;border-radius:14px;background:#e6e9f0;box-shadow:inset -4px -4px 8px #fff,inset 4px 4px 8px #c3c7d1;color:#2e3547;font:500 15px 'Onest',sans-serif;outline:none}
input[type="password"]:focus{box-shadow:inset -4px -4px 8px #fff,inset 4px 4px 8px #c3c7d1,0 0 0 2px #5c7cfa}
button{margin-top:18px;width:100%;height:46px;border:0;border-radius:14px;background:#5c7cfa;color:#fff;font:600 14px 'Onest',sans-serif;cursor:pointer;box-shadow:-4px -4px 10px #fff,4px 4px 10px #b7bfd2;transition:transform .15s ease,filter .15s ease}
button:hover{filter:brightness(1.04);transform:translateY(-1px)}
.foot{margin-top:18px;text-align:center;font:400 11px 'JetBrains Mono',monospace;color:#8c94aa}
</style>
</head>
<body>
<form class="login-card" method="post" action="<?= e($selfUrl) ?>">
  <div class="badge"><i></i>ClickShot · Кабинет заявок</div>
  <h1><?= e($siteName) ?></h1>
  <p class="sub">Введите пароль, чтобы просматривать и оценивать заявки этого сайта.</p>
  <?php if ($loginError !== ''): ?><div class="err" role="alert"><?= e($loginError) ?></div><?php endif; ?>
  <label>Пароль доступа
    <input type="password" name="password" required autofocus autocomplete="current-password" placeholder="Введите пароль">
  </label>
  <button type="submit">Войти в кабинет</button>
  <div class="foot">Доступ ограничен только заявками этого сайта</div>
</form>
</body>
</html><?php
    exit;
}

$apiAuthQuery = $authByToken
    ? ('token=' . rawurlencode($token))
    : ('client=1&site=' . rawurlencode($site['id']));
?>
<!DOCTYPE html>
<html lang="ru" data-theme="neu">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Заявки — <?= e($siteName) ?></title>
<link rel="stylesheet" href="/admin-theme-neu.css">
<link rel="stylesheet" href="/leads-admin.css?v=8">
<style>
@import url('https://fonts.googleapis.com/css2?family=Geologica:wght@500;600;700&family=JetBrains+Mono:wght@400;500&family=Onest:wght@400;500;600&display=swap');
:root{--font:'Onest',sans-serif;--mono:'JetBrains Mono',monospace;--display:'Geologica',sans-serif}
body.client-portal{margin:0 auto;max-width:1360px;padding:26px 24px 56px;background:var(--neu-surface,#e6e9f0);color:var(--neu-ink,#3b4256);font:13px/1.5 var(--font);display:block}
.cp-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px;margin-bottom:20px}
.cp-head h1{margin:0;font:600 24px/1.2 var(--display);letter-spacing:-0.02em}
.cp-sub{color:var(--neu-muted,#7b8399);font-size:13px;margin-top:4px}
.cp-right{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.cp-badge{display:inline-flex;align-items:center;gap:8px;padding:7px 13px;border-radius:999px;background:var(--neu-surface,#e6e9f0);box-shadow:var(--neu-inset-sm);font:500 11px var(--mono);color:var(--neu-ink)}
.cp-dot{width:8px;height:8px;border-radius:50%;background:var(--neu-teal,#3ec9a7)}
.fc-btn{border-radius:10px;height:34px;padding:0 14px;border:0;font:600 12px var(--font);cursor:pointer;background:var(--neu-surface);color:var(--neu-ink,#3b4256);box-shadow:var(--neu-raised-sm)}
.fc-btn:hover{color:var(--neu-accent)}
</style>
</head>
<body class="client-portal">
<header class="cp-head">
  <div>
    <h1>Заявки сайта «<?= e($siteName) ?>»</h1>
    <div class="cp-sub">Отмечайте качественные и некачественные заявки — оценки передаются для обучения рекламы в Яндекс.Метрике.</div>
  </div>
  <div class="cp-right">
    <div class="cp-badge"><span class="cp-dot"></span>ClickShot · кабинет заявок</div>
    <?php if ($passwordRequired): ?>
      <form method="post" action="<?= e($selfUrl) ?>" style="margin:0"><input type="hidden" name="action" value="logout"><button type="submit" class="fc-btn">Выйти</button></form>
    <?php endif; ?>
  </div>
</header>

<main id="leads-panel" class="ld-stack">
  <section class="ld-summary" aria-label="Сводка по заявкам">
    <div class="ld-stat"><div class="ld-stat-label">Всего заявок</div><div class="ld-stat-val" id="cp-total">0</div><div class="ld-stat-sub">за всё время</div></div>
    <div class="ld-stat"><div class="ld-stat-label">Новые</div><div class="ld-stat-val" id="cp-new">0</div><div class="ld-stat-sub">ждут оценки</div></div>
    <div class="ld-stat is-good"><div class="ld-stat-label">Качественные</div><div class="ld-stat-val" id="cp-qualified">0</div><div class="ld-stat-sub" id="cp-qualified-sub">пока не оценивались</div></div>
    <div class="ld-stat is-bad"><div class="ld-stat-label">Некачественные</div><div class="ld-stat-val" id="cp-junk">0</div><div class="ld-stat-sub">спам / нецелевые</div></div>
    <div class="ld-stat is-info"><div class="ld-stat-label">В Метрике</div><div class="ld-stat-val" id="cp-synced">0</div><div class="ld-stat-sub" id="cp-synced-sub">—</div></div>
  </section>

  <details class="ld-settings-details" id="cp-patterns-details">
    <summary class="ld-settings-summary">
      <span>Закономерности посетителей и поиск ботов</span>
      <small id="cp-patterns-meta">раскрыть аналитику</small>
    </summary>
    <div class="ld-patterns-body">
      <div class="ld-patterns-head">
        <div class="ld-filters" role="group" aria-label="Срез закономерностей">
          <button type="button" class="ld-scope-btn is-active" data-scope="all">Все заявки</button>
          <button type="button" class="ld-scope-btn is-bad" data-scope="junk">Только некачественные</button>
          <button type="button" class="ld-scope-btn is-good" data-scope="qualified">Только качественные</button>
          <button type="button" class="ld-scope-btn" data-scope="new">Новые</button>
        </div>
        <span class="ld-help">Клик по любому значению отфильтрует заявки ниже.</span>
      </div>
      <div class="ld-compare-grid" id="cp-behavior-compare"></div>
      <div class="ld-hours-wrap" id="cp-hours-wrap" hidden>
        <div class="ld-hours-head">
          <strong>Активность заявок по часам суток (00–23)</strong>
          <span class="ld-hours-legend"><span><i class="is-all"></i>все</span><span><i class="is-junk"></i>некачественные</span></span>
        </div>
        <div class="ld-hours-chart" id="cp-hours-chart"></div>
      </div>
      <div class="ld-patterns-grid" id="cp-patterns-grid"></div>
    </div>
  </details>

  <section class="ld-card">
    <div class="ld-toolbar">
      <div class="ld-toolbar-left">
        <div class="ld-segmented" role="group" aria-label="Фильтр по статусу">
          <button type="button" class="ld-filter-btn is-active" data-filter="">Все</button>
          <button type="button" class="ld-filter-btn" data-filter="new">Новые</button>
          <button type="button" class="ld-filter-btn" data-filter="qualified">Качественные</button>
          <button type="button" class="ld-filter-btn" data-filter="junk">Некачественные</button>
        </div>
        <span class="ld-active-chip" id="cp-active-pattern" hidden></span>
      </div>
      <div class="ld-toolbar-right">
        <input type="search" id="cp-search" class="ld-search" placeholder="Поиск по заявке или ID формы">
        <button type="button" class="ld-tbtn ld-tbtn-icon" id="cp-reload" title="Обновить список" aria-label="Обновить">↻</button>
      </div>
    </div>
    <div class="ld-sync-bar" id="cp-status" role="status" aria-live="polite" hidden></div>
    <div class="ld-table-wrap">
      <table class="ld-table">
        <thead>
          <tr>
            <th class="ld-col-meta">Дата / источник</th>
            <th class="ld-col-lead">Заявка и поля формы</th>
            <th class="ld-col-visitor">Посетитель и Метрика</th>
            <th class="ld-col-actions">Оценка и комментарий</th>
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

<script src="/leads-table.js?v=8"></script>
<script>
(function () {
  'use strict';
  var AUTH_QUERY = <?= json_encode($apiAuthQuery, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var currentFilter = '';
  var currentScope = 'all';
  var patternField = '';
  var patternValue = '';
  var searchQuery = '';
  var searchTimer = null;

  var RISK_LABELS = {
    webdriver: 'WebDriver / Автоматизация',
    headless_gpu: 'Headless GPU (SwiftShader)',
    instant_submit: 'Отправка < 3 сек',
    no_interaction: 'Нет действий на странице',
    zero_keystrokes: 'Заполнено без клавиш',
    fake_mobile: 'Фейковый мобильный',
    repeat_ip: 'Повторный IP (7 дн.)',
    repeat_fingerprint: 'Повторный отпечаток (7 дн.)',
    no_metrika_fast: 'Быстрая заявка без ID Метрики'
  };
  var FIELD_LABELS = {
    ip: 'IP', subnet: 'Подсеть', fingerprint: 'Отпечаток', browser: 'Браузер', os: 'ОС',
    device: 'Устройство', gpu: 'GPU', screen: 'Экран', timezone: 'Часовой пояс',
    language: 'Язык', utm: 'UTM', page: 'Страница', risk_flag: 'Признак риска'
  };
  var VISITOR_KV = [
    ['ip', 'IP-адрес'], ['ip_subnet', 'Подсеть'], ['fingerprint', 'Отпечаток'],
    ['browser', 'Браузер'], ['os', 'ОС'], ['device', 'Устройство'], ['platform', 'Платформа'],
    ['screen_res', 'Экран'], ['viewport', 'Окно'], ['dpr', 'Pixel Ratio'],
    ['gpu_renderer', 'GPU'], ['cpu_cores', 'Ядер CPU'], ['ram_gb', 'RAM (ГБ)'],
    ['touch_points', 'Touch Points'], ['webdriver', 'WebDriver'],
    ['language', 'Язык'], ['timezone', 'Часовой пояс'], ['connection_type', 'Сеть'],
    ['time_on_site', 'На сайте (сек)'], ['time_on_page', 'На странице (сек)'],
    ['pages_viewed', 'Страниц'], ['mouse_moves', 'Движений мыши'], ['touch_events', 'Касаний'],
    ['scroll_events', 'Скроллов'], ['max_scroll_pct', 'Макс. скролл (%)'],
    ['key_strokes', 'Нажатий клавиш'], ['user_agent', 'User-Agent']
  ];

  function q(s, r) { return (r || document).querySelector(s); }
  function qa(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  function esc(v) {
    if (v === null || v === undefined) return '';
    return String(v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
  }
  function fmtNum(v) { return new Intl.NumberFormat('ru-RU').format(Number(v || 0)); }
  function fmtSec(v) {
    if (v === null || v === undefined) return '—';
    var n = Number(v);
    return n < 60 ? n + 'с' : Math.floor(n / 60) + 'м ' + Math.round(n % 60) + 'с';
  }
  function fmtDate(ts) {
    if (!ts) return '—';
    return new Intl.DateTimeFormat('ru-RU', { day: '2-digit', month: '2-digit', year: '2-digit', hour: '2-digit', minute: '2-digit' }).format(new Date(Number(ts) * 1000));
  }

  function renderChip() {
    var chip = q('#cp-active-pattern');
    if (!patternField || !patternValue) { chip.hidden = true; chip.innerHTML = ''; return; }
    var lbl = FIELD_LABELS[patternField] || patternField;
    var txt = patternField === 'risk_flag' ? (RISK_LABELS[patternValue] || patternValue) : patternValue;
    chip.hidden = false;
    chip.innerHTML = esc(lbl + ': ' + txt) + ' <button type="button" id="cp-clear-pattern">×</button>';
    q('#cp-clear-pattern', chip).addEventListener('click', function () {
      patternField = ''; patternValue = ''; renderChip(); loadLeads();
    });
  }

  function applyPattern(f, v) {
    patternField = f; patternValue = v; renderChip(); loadLeads();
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
    q('#cp-synced-sub').textContent = 'в очереди: ' + fmtNum(s.pending_sync) + (s.error ? ', ошибок: ' + fmtNum(s.error) : '');
  }

  function renderPatterns(p) {
    var meta = q('#cp-patterns-meta'), cmp = q('#cp-behavior-compare'), grid = q('#cp-patterns-grid'), hWrap = q('#cp-hours-wrap'), hChart = q('#cp-hours-chart');
    if (!p || !p.total_analyzed) {
      meta.textContent = 'нет данных'; cmp.innerHTML = ''; hWrap.hidden = true;
      grid.innerHTML = '<div class="ld-help">Закономерности появятся после первых заявок.</div>';
      return;
    }
    meta.textContent = 'проанализировано ' + fmtNum(p.scope_count) + ' из ' + fmtNum(p.total_analyzed);
    var b = p.behavior || {}, bA = b.all || {}, bG = b.qualified || {}, bJ = b.junk || {};
    cmp.innerHTML = [
      ['Среднее время на сайте', fmtSec(bA.avg_time_on_site), fmtSec(bG.avg_time_on_site), fmtSec(bJ.avg_time_on_site)],
      ['Нажатий клавиш (ср.)', bA.avg_key_strokes ?? '—', bG.avg_key_strokes ?? '—', bJ.avg_key_strokes ?? '—'],
      ['Движений мыши (ср.)', bA.avg_mouse_moves ?? '—', bG.avg_mouse_moves ?? '—', bJ.avg_mouse_moves ?? '—'],
      ['Высокий риск бота', (bA.high_risk_pct ?? 0) + '%', (bG.high_risk_pct ?? 0) + '%', (bJ.high_risk_pct ?? 0) + '%'],
      ['Есть ClientID / yclid', (bA.with_ids_pct ?? 0) + '%', (bG.with_ids_pct ?? 0) + '%', (bJ.with_ids_pct ?? 0) + '%']
    ].map(function (c) {
      return '<div class="ld-cmp-card"><div class="ld-cmp-label">' + esc(c[0]) + '</div><div class="ld-cmp-vals"><span class="is-all">' + esc(c[1]) + '</span><span class="is-good">✓ ' + esc(c[2]) + '</span><span class="is-bad">✕ ' + esc(c[3]) + '</span></div></div>';
    }).join('');

    var hours = p.hours || [];
    var maxH = Math.max(1, Math.max.apply(null, hours.map(function (h) { return Number(h.all || 0); }).concat([0])));
    if (hours.length === 24) {
      hWrap.hidden = false;
      hChart.innerHTML = hours.map(function (h) {
        var allPct = h.all > 0 ? Math.max(8, Math.round((h.all / maxH) * 100)) : 0;
        var junkPct = h.all > 0 ? Math.round((h.junk / h.all) * 100) : 0;
        var hh = String(h.hour).padStart(2, '0');
        return '<div class="ld-hbar-col" title="' + hh + ':00 — всего ' + h.all + ', некачественных ' + h.junk + '"><div class="ld-hbar-track">' +
          (h.all > 0 ? '<div class="ld-hbar-all" style="height:' + allPct + '%">' + (h.junk > 0 ? '<div class="ld-hbar-junk" style="height:' + junkPct + '%"></div>' : '') + '</div>' : '') +
          '</div><span class="ld-hbar-lbl">' + (h.hour % 3 === 0 ? hh : '') + '</span></div>';
      }).join('');
    }

    var dims = p.dimensions || {};
    var cards = [
      ['ip', 'IP-адреса'], ['subnet', 'Подсети (/24)'], ['fingerprint', 'Отпечатки устройств'],
      ['risk_flag', 'Подозрительные признаки'], ['browser', 'Браузеры'], ['os', 'ОС'],
      ['device', 'Устройства'], ['gpu', 'Видеокарты (GPU)'], ['screen', 'Экраны'],
      ['timezone', 'Часовые пояса'], ['language', 'Языки'], ['utm', 'UTM']
    ];
    grid.innerHTML = cards.map(function (c) {
      var rows = dims[c[0]] || [];
      if (!rows.length) return '<div class="ld-pcard"><div class="ld-pcard-title">' + esc(c[1]) + '<span>0</span></div><div class="ld-help">Нет данных</div></div>';
      return '<div class="ld-pcard"><div class="ld-pcard-title">' + esc(c[1]) + '<span>топ ' + rows.length + '</span></div><div class="ld-plist">' +
        rows.map(function (r) {
          var val = c[0] === 'risk_flag' ? (RISK_LABELS[r.value] || r.value) : r.value;
          var badge = r.junk_rate !== null && r.junk_rate !== undefined
            ? (r.junk_rate >= 50 ? '<span class="ld-prow-junk">' + r.junk_rate + '% брак</span>' : '<span class="ld-prow-good">' + Math.round(100 - r.junk_rate) + '% кач.</span>')
            : '';
          return '<button type="button" class="ld-prow" data-pfield="' + esc(c[0]) + '" data-pval="' + esc(r.value) + '"><span class="ld-prow-val">' + esc(val) + '</span><span class="ld-prow-nums"><span>' + r.scope_count + ' (' + r.share_pct + '%)</span>' + badge + '</span></button>';
        }).join('') + '</div></div>';
    }).join('');
  }

  function syncBadge(lead) {
    var st = lead.ym_sync_status || 'none';
    if (st === 'processing') return '<span class="ld-badge is-pending">Метрика обрабатывает</span>';
    if (st === 'synced') return '<span class="ld-badge is-synced">Метрика: передано</span>';
    if (st === 'pending') return '<span class="ld-badge is-pending">Метрика: в очереди</span>';
    if (st === 'error') return '<span class="ld-badge is-error">Ошибка отправки</span>';
    if (st === 'skipped') return '<span class="ld-badge is-skipped">Передача пропущена</span>';
    return '<span class="ld-badge is-none">Метрика: —</span>';
  }

  function shortPage(url) {
    if (!url) return '';
    try { var u = new URL(url); return u.pathname === '/' ? u.hostname : (u.hostname + u.pathname); }
    catch (_) { return url.replace(/^https?:\/\//i, '').split('?')[0]; }
  }

  function visitorHtml(lead) {
    var v = lead.visitor || {}, parts = [];
    if (lead.risk_score > 0 || (lead.risk_flags && lead.risk_flags.length)) {
      var ft = (lead.risk_flags || []).map(function (f) { return RISK_LABELS[f] || f; }).join(', ');
      parts.push('<div class="ld-risk-strip' + (Number(lead.risk_score || 0) < 40 ? ' is-medium' : '') + '"><span>⚠ Риск ' + Number(lead.risk_score || 0) + '/100</span>' + (ft ? '<span class="ld-risk-flags-txt">· ' + esc(ft) + '</span>' : '') + '</div>');
    }
    var metaRows = [], net = [];
    if (lead.visitor_ip) net.push('<button type="button" class="ld-v-link" data-pfield="ip" data-pval="' + esc(lead.visitor_ip) + '">' + esc(lead.visitor_ip) + '</button>');
    if (lead.fingerprint_hash) {
      if (net.length) net.push('<span class="ld-v-sep">·</span>');
      net.push('<button type="button" class="ld-v-link" data-pfield="fingerprint" data-pval="' + esc(lead.fingerprint_hash) + '">FP ' + esc(lead.fingerprint_hash) + '</button>');
    }
    if (net.length) metaRows.push('<div class="ld-v-row">' + net.join('') + '</div>');
    var tech = [lead.browser, lead.os, lead.device].filter(Boolean);
    if (tech.length) metaRows.push('<div class="ld-v-row">' + tech.map(function (t) { return '<span>' + esc(t) + '</span>'; }).join('<span class="ld-v-sep">·</span>') + '</div>');
    var env = [lead.screen_res, lead.timezone, lead.time_on_site !== null && lead.time_on_site !== undefined ? 'на сайте ' + fmtSec(lead.time_on_site) : ''].filter(Boolean);
    if (env.length) metaRows.push('<div class="ld-v-sub">' + env.map(function (b) { return '<span>' + esc(b) + '</span>'; }).join('') + '</div>');
    if (metaRows.length) parts.push('<div class="ld-v-meta">' + metaRows.join('') + '</div>');

    var ids = [];
    if (lead.client_id) ids.push('<button type="button" class="ld-id-line" data-copy="' + esc(lead.client_id) + '"><small>CID</small><code>' + esc(lead.client_id) + '</code></button>');
    if (lead.yclid) ids.push('<button type="button" class="ld-id-line" data-copy="' + esc(lead.yclid) + '"><small>yclid</small><code>' + esc(lead.yclid) + '</code></button>');
    if (ids.length) parts.push('<div class="ld-id-list">' + ids.join('') + '</div>');

    var kv = [];
    VISITOR_KV.forEach(function (pair) {
      var val = v[pair[0]];
      if (val === undefined || val === null || val === '') return;
      if (Array.isArray(val)) val = val.join(', ');
      if (typeof val === 'boolean') val = val ? 'Да' : 'Нет';
      kv.push('<div><span>' + esc(pair[1]) + '</span><b>' + esc(val) + '</b></div>');
    });
    parts.push('<div class="ld-v-foot">' + syncBadge(lead) + (kv.length ? '<details class="ld-visitor-more"><summary>Все техданные (' + kv.length + ')</summary><div class="ld-visitor-kv">' + kv.join('') + '</div></details>' : '') + '</div>');
    return '<div class="ld-visitor-col">' + parts.join('') + '</div>';
  }

  function rowHtml(lead) {
    var rowClass = lead.status === 'qualified' ? 'ld-row-qualified' : (lead.status === 'junk' ? 'ld-row-junk' : '');
    var utm = [lead.utm_source, lead.utm_medium, lead.utm_campaign].filter(Boolean);
    var headSet = new Set([lead.contact_name, lead.contact_phone, lead.contact_email].filter(Boolean).map(function (s) { return String(s).trim().toLowerCase(); }));
    var extra = Object.entries(lead.fields || {}).filter(function (p) { return !headSet.has(String(p[1] || '').trim().toLowerCase()); });
    var entries = extra.length ? extra : (!lead.contact_name && !lead.contact_phone && !lead.contact_email ? Object.entries(lead.fields || {}) : []);
    var fieldsHtml = entries.length
      ? '<div class="ld-fields-list">' + entries.map(function (p) { return '<div class="ld-field-row"><span class="ld-field-k">' + esc(p[0]) + '</span><span class="ld-field-v">' + esc(p[1]) + '</span></div>'; }).join('') + '</div>'
      : '';
    var contactHead = (lead.contact_name || lead.contact_phone || lead.contact_email)
      ? '<div class="ld-contact-head">' +
          (lead.contact_name ? '<div class="ld-contact-name">' + esc(lead.contact_name) + '</div>' : '') +
          ((lead.contact_phone || lead.contact_email)
            ? '<div class="ld-contact-row">' +
                (lead.contact_phone ? '<a class="ld-contact-phone" href="tel:' + esc(lead.contact_phone.replace(/[^\d+]/g, '')) + '">' + esc(lead.contact_phone) + '</a>' : '') +
                (lead.contact_email ? '<a class="ld-contact-email" href="mailto:' + esc(lead.contact_email) + '">' + esc(lead.contact_email) + '</a>' : '') +
              '</div>'
            : '') +
        '</div>'
      : '';
    var pageLink = /^https?:\/\//i.test(lead.page_url)
      ? '<a class="ld-meta-url" href="' + esc(lead.page_url) + '" target="_blank" rel="noopener noreferrer" title="' + esc(lead.page_url) + '">' + esc(shortPage(lead.page_url)) + '</a>'
      : '';
    var priceVal = lead.price !== null && lead.price !== undefined ? String(lead.price) : '';

    return '<tr class="' + rowClass + '" data-version="' + lead.version + '" data-lead-id="' + lead.id + '">' +
      '<td>' +
        '<div class="ld-meta-top"><span class="ld-meta-date">' + esc(fmtDate(lead.created_at)) + '</span><span class="ld-meta-id">#' + lead.id + '</span></div>' +
        leadFormControl(lead, esc) +
        pageLink +
        (utm.length ? '<div class="ld-meta-utm" title="' + esc(utm.join(' / ')) + '">' + esc(utm.join(' / ')) + '</div>' : '') +
      '</td>' +
      '<td>' + contactHead + fieldsHtml + '</td>' +
      '<td>' + visitorHtml(lead) + '</td>' +
      '<td><div class="ld-actions-col">' +
        '<div class="ld-quality-btns">' +
          '<button type="button" class="ld-qbtn is-good' + (lead.status === 'qualified' ? ' is-active' : '') + '" data-status="qualified">✓ Качественная</button>' +
          '<button type="button" class="ld-qbtn is-bad' + (lead.status === 'junk' ? ' is-active' : '') + '" data-status="junk">✕ Некачественная</button>' +
        '</div>' +
        '<textarea class="ld-comment-input" aria-label="Комментарий до 2000 символов" data-comment rows="2" placeholder="Комментарий до 2000 символов">' + esc(lead.comment || '') + '</textarea>' +
        '<div class="ld-action-bar">' +
          '<input type="number" step="0.01" min="0" class="ld-price-input" data-price placeholder="Сумма, ₽" value="' + esc(priceVal) + '">' +
          '<button type="button" class="ld-btn-sm" data-save>Сохранить</button>' +
        '</div>' +
        '<div class="ld-save-note" data-note></div>' +
      '</div></td>' +
    '</tr>';
  }

  var requestSeq = 0;
  var table = leadTable(q('#cp-tbody'), loadLeads, '/api/leads.php?' + AUTH_QUERY);

  async function loadLeads(reusePatterns) {
    var seq = ++requestSeq;
    var url = '/api/leads.php?' + AUTH_QUERY + '&pattern_scope=' + encodeURIComponent(currentScope) + '&t=' + Date.now();
    if (currentFilter) url += '&status=' + encodeURIComponent(currentFilter);
    if (searchQuery) url += '&q=' + encodeURIComponent(searchQuery);
    if (patternField && patternValue) url += '&filter_field=' + encodeURIComponent(patternField) + '&filter_value=' + encodeURIComponent(patternValue);
    url += table.params(JSON.stringify([currentFilter,searchQuery,patternField,patternValue]), reusePatterns === true);
    try {
      var r = await fetch(url, { cache: 'no-store' });
      if (r.status === 401) { window.location.reload(); return; }
      var d = await r.json();
      if (seq !== requestSeq) return;
      if (!r.ok || !d.ok) throw new Error(d.error || 'Не удалось загрузить заявки');
      q('#cp-status').hidden = true;
      renderSummary(d.summary);
      if (d.patterns) renderPatterns(d.patterns);
      var leads = d.leads || [];
      q('#cp-empty').hidden = leads.length > 0;
      q('#cp-tbody').innerHTML = leads.map(rowHtml).join('');
      table.render(d);
    } catch (e) {
      if (seq !== requestSeq) return;
      q('#cp-status').textContent = e.message;
      q('#cp-status').hidden = false;
    }
  }

  async function patchLead(tr, patch) {
    if (tr.inert) return;
    tr.inert = true;
    try {
      var id = Number(tr.dataset.leadId || 0);
      var note = q('[data-note]', tr);
      if (note) { note.textContent = 'Сохраняем…'; note.className = 'ld-save-note'; }
      var r = await fetch('/api/leads.php?' + AUTH_QUERY, {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(Object.assign({ id: id }, table.changes(tr), patch))
      });
      if (r.status === 401) { window.location.reload(); return; }
      var d = await r.json();
      if (!r.ok || !d.ok) {
        if (note) { note.textContent = d.error || 'Ошибка'; note.className = 'ld-save-note is-error'; }
        return;
      }
      renderSummary(d.summary);
      table.saved(id);
      tr.outerHTML = rowHtml(d.lead);
      var fresh = q('tr[data-lead-id="' + id + '"]');
      if (fresh) {
        var n = q('[data-note]', fresh);
        if (n) { n.textContent = 'Сохранено ✓'; n.className = 'ld-save-note is-ok'; }
      }
      if (Object.prototype.hasOwnProperty.call(patch, 'status')) loadLeads();
    } catch (e) {
      if (note) note.textContent = 'Не удалось сохранить. Обновите список.';
    } finally { tr.inert = false; }
  }

  qa('.ld-filter-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      qa('.ld-filter-btn').forEach(function (b) { b.classList.remove('is-active'); });
      btn.classList.add('is-active');
      currentFilter = btn.dataset.filter || '';
      loadLeads();
    });
  });

  qa('.ld-scope-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      qa('.ld-scope-btn').forEach(function (b) { b.classList.remove('is-active'); });
      btn.classList.add('is-active');
      currentScope = btn.dataset.scope || 'all';
      loadLeads();
    });
  });

  q('#cp-patterns-grid').addEventListener('click', function (e) {
    var btn = e.target.closest('[data-pfield]');
    if (btn) applyPattern(btn.dataset.pfield, btn.dataset.pval);
  });

  q('#cp-search').addEventListener('input', function (e) {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function () {
      searchQuery = e.target.value.trim();
      loadLeads(true);
    }, 240);
  });

  q('#cp-reload').addEventListener('click', loadLeads);

  q('#cp-tbody').addEventListener('click', function (e) {
    var pBtn = e.target.closest('[data-pfield]');
    if (pBtn) { applyPattern(pBtn.dataset.pfield, pBtn.dataset.pval); return; }
    var copyBtn = e.target.closest('[data-copy]');
    if (copyBtn) { navigator.clipboard.writeText(copyBtn.dataset.copy).catch(function () {}); return; }
    var tr = e.target.closest('tr[data-lead-id]');
    if (!tr) return;
    var stBtn = e.target.closest('[data-status]');
    if (stBtn) {
      var next = stBtn.classList.contains('is-active') ? 'new' : stBtn.dataset.status;
      patchLead(tr, {status: next});
      return;
    }
    if (e.target.closest('[data-save]')) {
      patchLead(tr, {});
    }
  });

  loadLeads();
})();
</script>
</body>
</html>
