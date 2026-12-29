/* ClickShot Metrika — Leads, Visitor Intelligence & Anti-fraud Patterns controller. */
(function () {
  'use strict';

  var currentFilter = '';
  var currentPatternScope = 'all';
  var patternFilterField = '';
  var patternFilterValue = '';
  var searchQuery = '';
  var searchTimer = null;
  var latestLeads = [];
  var requestSeq = 0, siteEpoch = 0, readySite = '', table;
  var saving = false;
  const settingsWrites = new Map();

  function lockSettings(locked) {
    q('#ld-settings-details').inert = locked;
    q('#ld-quick-enable').disabled = locked;
    q('#ld-save-settings').disabled = locked;
  }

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
    ip: 'IP',
    subnet: 'Подсеть',
    fingerprint: 'Отпечаток',
    browser: 'Браузер',
    os: 'ОС',
    device: 'Устройство',
    gpu: 'Видеокарта (GPU)',
    screen: 'Экран',
    timezone: 'Часовой пояс',
    language: 'Язык',
    utm: 'UTM',
    page: 'Страница',
    risk_flag: 'Признак риска'
  };

  var VISITOR_KV_LABELS = [
    ['ip', 'IP-адрес'],
    ['ip_subnet', 'Подсеть'],
    ['cf_country', 'Страна (CF)'],
    ['fingerprint', 'Отпечаток'],
    ['browser', 'Браузер'],
    ['os', 'ОС'],
    ['device', 'Устройство'],
    ['platform', 'Платформа'],
    ['screen_res', 'Экран'],
    ['viewport', 'Окно (Viewport)'],
    ['dpr', 'Pixel Ratio'],
    ['color_depth', 'Глубина цвета'],
    ['gpu_vendor', 'GPU Vendor'],
    ['gpu_renderer', 'GPU Renderer'],
    ['cpu_cores', 'Ядер CPU'],
    ['ram_gb', 'RAM (ГБ)'],
    ['touch_points', 'Touch Points'],
    ['plugins_count', 'Плагины'],
    ['webdriver', 'WebDriver'],
    ['cookie_enabled', 'Cookies'],
    ['do_not_track', 'Do Not Track'],
    ['language', 'Язык'],
    ['languages', 'Все языки'],
    ['accept_language', 'Accept-Language'],
    ['timezone', 'Часовой пояс'],
    ['tz_offset', 'TZ Offset (мин)'],
    ['connection_type', 'Сеть'],
    ['connection_rtt', 'RTT (мс)'],
    ['connection_downlink', 'Скорость (Мбит)'],
    ['time_on_site', 'На сайте (сек)'],
    ['time_on_page', 'На странице (сек)'],
    ['pages_viewed', 'Страниц за визит'],
    ['landing_url', 'Точка входа'],
    ['mouse_moves', 'Движений мыши'],
    ['touch_events', 'Касаний'],
    ['scroll_events', 'Событий скролла'],
    ['max_scroll_pct', 'Макс. скролл (%)'],
    ['key_strokes', 'Нажатий клавиш'],
    ['slide_cookie_passed', 'Slide Cookie пройден'],
    ['sec_ch_ua', 'Sec-CH-UA'],
    ['sec_ch_platform', 'Sec-CH-Platform'],
    ['user_agent', 'User-Agent']
  ];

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

  function fmtSec(v) {
    if (v === null || v === undefined) return '—';
    var n = Number(v);
    if (n < 60) return n + 'с';
    var m = Math.floor(n / 60);
    var s = Math.round(n % 60);
    return m + 'м ' + s + 'с';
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
    if (el.id === 'ld-sync-bar') el.hidden = !text;
    el.classList.remove('is-ok', 'is-error');
    if (tone === 'ok') el.classList.add('is-ok');
    if (tone === 'error') el.classList.add('is-error');
  }

  function renderActivePatternChip() {
    var chip = q('#ld-active-pattern-filter');
    if (!chip) return;
    if (!patternFilterField || !patternFilterValue) {
      chip.hidden = true;
      chip.innerHTML = '';
      return;
    }
    var lbl = FIELD_LABELS[patternFilterField] || patternFilterField;
    var valText = patternFilterField === 'risk_flag' ? (RISK_LABELS[patternFilterValue] || patternFilterValue) : patternFilterValue;
    chip.hidden = false;
    chip.innerHTML = esc(lbl + ': ' + valText) + ' <button type="button" id="ld-clear-pattern" title="Сбросить фильтр">×</button>';
    var clearBtn = q('#ld-clear-pattern', chip);
    if (clearBtn) {
      clearBtn.addEventListener('click', function () {
        patternFilterField = '';
        patternFilterValue = '';
        renderActivePatternChip();
        loadLeads();
      });
    }
  }

  function applyPatternFilter(field, value) {
    patternFilterField = field;
    patternFilterValue = value;
    renderActivePatternChip();
    loadLeads();
    var tableCard = q('#ld-tbody');
    if (tableCard) tableCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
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
      syncBtn.textContent = queueCount > 0 ? 'В Метрику (' + queueCount + ')' : 'В Метрику';
    }
  }

  function renderPatterns(patterns) {
    var meta = q('#ld-patterns-meta');
    var cmp = q('#ld-behavior-compare');
    var grid = q('#ld-patterns-grid');
    var hoursWrap = q('#ld-hours-wrap');
    var hoursChart = q('#ld-hours-chart');
    if (!cmp || !grid) return;

    if (!patterns || !patterns.total_analyzed) {
      if (meta) meta.textContent = 'появятся после первых заявок';
      cmp.innerHTML = '';
      if (hoursWrap) hoursWrap.hidden = true;
      grid.innerHTML = '<div class="ld-help">Пока нет заявок для анализа закономерностей.</div>';
      return;
    }

    var scopeNames = { all: 'Все заявки', junk: 'Только некачественные', qualified: 'Только качественные', new: 'Новые' };
    if (meta) {
      meta.textContent = (scopeNames[patterns.scope] || 'Все') + ': ' + fmtNum(patterns.scope_count) + ' из ' + fmtNum(patterns.total_analyzed);
    }

    var b = patterns.behavior || {};
    var bAll = b.all || {};
    var bGood = b.qualified || {};
    var bJunk = b.junk || {};
    cmp.innerHTML = [
      {
        label: 'Среднее время на сайте',
        vals: '<span class="is-all" title="Все">' + fmtSec(bAll.avg_time_on_site) + '</span>' +
          '<span class="is-good" title="Качественные">✓ ' + fmtSec(bGood.avg_time_on_site) + '</span>' +
          '<span class="is-bad" title="Некачественные">✕ ' + fmtSec(bJunk.avg_time_on_site) + '</span>'
      },
      {
        label: 'Нажатий клавиш (ср.)',
        vals: '<span class="is-all">' + (bAll.avg_key_strokes ?? '—') + '</span>' +
          '<span class="is-good">✓ ' + (bGood.avg_key_strokes ?? '—') + '</span>' +
          '<span class="is-bad">✕ ' + (bJunk.avg_key_strokes ?? '—') + '</span>'
      },
      {
        label: 'Движений мыши (ср.)',
        vals: '<span class="is-all">' + (bAll.avg_mouse_moves ?? '—') + '</span>' +
          '<span class="is-good">✓ ' + (bGood.avg_mouse_moves ?? '—') + '</span>' +
          '<span class="is-bad">✕ ' + (bJunk.avg_mouse_moves ?? '—') + '</span>'
      },
      {
        label: 'Высокий риск бота',
        vals: '<span class="is-all">' + (bAll.high_risk_pct ?? 0) + '%</span>' +
          '<span class="is-good">✓ ' + (bGood.high_risk_pct ?? 0) + '%</span>' +
          '<span class="is-bad">✕ ' + (bJunk.high_risk_pct ?? 0) + '%</span>'
      },
      {
        label: 'Есть ClientID / yclid',
        vals: '<span class="is-all">' + (bAll.with_ids_pct ?? 0) + '%</span>' +
          '<span class="is-good">✓ ' + (bGood.with_ids_pct ?? 0) + '%</span>' +
          '<span class="is-bad">✕ ' + (bJunk.with_ids_pct ?? 0) + '%</span>'
      }
    ].map(function (c) {
      return '<div class="ld-cmp-card"><div class="ld-cmp-label">' + esc(c.label) + '</div><div class="ld-cmp-vals">' + c.vals + '</div></div>';
    }).join('');

    var hours = patterns.hours || [];
    var maxH = Math.max(1, Math.max.apply(null, hours.map(function (h) { return Number(h.all || 0); }).concat([0])));
    if (hoursWrap && hoursChart && hours.length === 24) {
      hoursWrap.hidden = false;
      hoursChart.innerHTML = hours.map(function (h) {
        var allPct = h.all > 0 ? Math.max(8, Math.round((h.all / maxH) * 100)) : 0;
        var junkPct = h.all > 0 ? Math.round((h.junk / h.all) * 100) : 0;
        var hh = String(h.hour).padStart(2, '0');
        var tip = hh + ':00 — всего ' + h.all + ', некачественных ' + h.junk + ', качественных ' + h.qualified;
        return '<div class="ld-hbar-col" title="' + esc(tip) + '">' +
          '<div class="ld-hbar-track">' +
            (h.all > 0 ? '<div class="ld-hbar-all" style="height:' + allPct + '%">' + (h.junk > 0 ? '<div class="ld-hbar-junk" style="height:' + junkPct + '%"></div>' : '') + '</div>' : '') +
          '</div>' +
          '<span class="ld-hbar-lbl">' + (h.hour % 3 === 0 ? hh : '') + '</span>' +
        '</div>';
      }).join('');
    }

    var dims = patterns.dimensions || {};
    var cards = [
      { key: 'ip', title: 'IP-адреса' },
      { key: 'subnet', title: 'Подсети (/24)' },
      { key: 'fingerprint', title: 'Отпечатки устройств' },
      { key: 'risk_flag', title: 'Подозрительные признаки' },
      { key: 'browser', title: 'Браузеры' },
      { key: 'os', title: 'Операционные системы' },
      { key: 'device', title: 'Типы устройств' },
      { key: 'gpu', title: 'Видеокарты (WebGL GPU)' },
      { key: 'screen', title: 'Разрешения экрана' },
      { key: 'timezone', title: 'Часовые пояса' },
      { key: 'language', title: 'Языки браузера' },
      { key: 'utm', title: 'UTM (источник / кампания)' }
    ];

    grid.innerHTML = cards.map(function (card) {
      var rows = dims[card.key] || [];
      if (!rows.length) {
        return '<div class="ld-pcard"><div class="ld-pcard-title">' + esc(card.title) + '<span>0</span></div><div class="ld-help">Нет данных в этом срезе</div></div>';
      }
      var listHtml = rows.map(function (r) {
        var displayVal = card.key === 'risk_flag' ? (RISK_LABELS[r.value] || r.value) : r.value;
        var rateBadge = '';
        if (r.junk_rate !== null && r.junk_rate !== undefined) {
          rateBadge = r.junk_rate >= 50
            ? '<span class="ld-prow-junk" title="Доля некачественных">' + r.junk_rate + '% брак</span>'
            : '<span class="ld-prow-good" title="Доля качественных">' + Math.round(100 - r.junk_rate) + '% кач.</span>';
        }
        return '<button type="button" class="ld-prow" data-pfield="' + esc(card.key) + '" data-pval="' + esc(r.value) + '" title="' + esc(displayVal) + ' (всего: ' + r.total + ', качественных: ' + r.qualified + ', некачественных: ' + r.junk + ')">' +
          '<span class="ld-prow-val">' + esc(displayVal) + '</span>' +
          '<span class="ld-prow-nums"><span>' + r.scope_count + ' (' + r.share_pct + '%)</span>' + rateBadge + '</span>' +
        '</button>';
      }).join('');
      return '<div class="ld-pcard"><div class="ld-pcard-title">' + esc(card.title) + '<span>топ ' + rows.length + '</span></div><div class="ld-plist">' + listHtml + '</div></div>';
    }).join('');
  }

  function syncBadgeHtml(lead) {
    var st = lead.ym_sync_status || 'none';
    if (st === 'processing') return '<span class="ld-badge is-pending">Метрика обрабатывает</span>';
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
      return '<span class="ld-badge is-skipped" title="' + esc(lead.ym_sync_error || '') + '">Передача пропущена</span>';
    }
    return '<span class="ld-badge is-none">Метрика: —</span>';
  }

  function shortPageLabel(url) {
    if (!url) return '';
    try {
      var u = new URL(url);
      return u.pathname === '/' ? u.hostname : (u.hostname + u.pathname);
    } catch (_) {
      return url.replace(/^https?:\/\//i, '').split('?')[0];
    }
  }

  function renderVisitorBlock(lead) {
    var v = lead.visitor && typeof lead.visitor === 'object' ? lead.visitor : {};
    var parts = [];

    if (lead.risk_score > 0 || (lead.risk_flags && lead.risk_flags.length)) {
      var flagText = (lead.risk_flags || []).map(function (f) { return RISK_LABELS[f] || f; }).join(', ');
      var isMed = Number(lead.risk_score || 0) < 40;
      parts.push(
        '<div class="ld-risk-strip' + (isMed ? ' is-medium' : '') + '">' +
          '<span>⚠ Риск ' + Number(lead.risk_score || 0) + '/100</span>' +
          (flagText ? '<span class="ld-risk-flags-txt">· ' + esc(flagText) + '</span>' : '') +
        '</div>'
      );
    }

    var metaRows = [];
    var netParts = [];
    if (lead.visitor_ip) {
      netParts.push('<button type="button" class="ld-v-link" data-pfield="ip" data-pval="' + esc(lead.visitor_ip) + '" title="Показать все заявки с этого IP">' + esc(lead.visitor_ip) + '</button>');
      netParts.push('<a class="ld-v-ext" href="https://ipinfo.io/' + encodeURIComponent(lead.visitor_ip) + '" target="_blank" rel="noopener noreferrer" title="Проверить IP и провайдера">whois ↗</a>');
    }
    if (lead.fingerprint_hash) {
      if (netParts.length) netParts.push('<span class="ld-v-sep">·</span>');
      netParts.push('<button type="button" class="ld-v-link" data-pfield="fingerprint" data-pval="' + esc(lead.fingerprint_hash) + '" title="Показать все заявки с этим отпечатком">FP ' + esc(lead.fingerprint_hash) + '</button>');
    }
    if (netParts.length) metaRows.push('<div class="ld-v-row">' + netParts.join('') + '</div>');

    var techItems = [
      lead.browser ? ['browser', lead.browser] : null,
      lead.os ? ['os', lead.os] : null,
      lead.device ? ['device', lead.device] : null
    ].filter(Boolean);
    if (techItems.length) {
      metaRows.push('<div class="ld-v-row">' + techItems.map(function (item) {
        return '<button type="button" class="ld-v-link is-text" data-pfield="' + item[0] + '" data-pval="' + esc(item[1]) + '">' + esc(item[1]) + '</button>';
      }).join('<span class="ld-v-sep">·</span>') + '</div>');
    }

    var envBits = [];
    if (lead.screen_res) envBits.push(lead.screen_res);
    if (lead.timezone) envBits.push(lead.timezone);
    if (lead.language) envBits.push(lead.language);
    if (lead.time_on_site !== null && lead.time_on_site !== undefined) envBits.push('на сайте ' + fmtSec(lead.time_on_site));
    if (v.key_strokes !== undefined && v.key_strokes !== null) envBits.push('клавиш: ' + v.key_strokes);
    if (envBits.length) {
      metaRows.push('<div class="ld-v-sub">' + envBits.map(function (b) { return '<span>' + esc(b) + '</span>'; }).join('') + '</div>');
    }
    if (metaRows.length) parts.push('<div class="ld-v-meta">' + metaRows.join('') + '</div>');

    var idLines = [];
    if (lead.client_id) {
      idLines.push('<button type="button" class="ld-id-line" data-copy="' + esc(lead.client_id) + '" title="Скопировать ClientID"><small>CID</small><code>' + esc(lead.client_id) + '</code></button>');
    }
    if (lead.yclid) {
      idLines.push('<button type="button" class="ld-id-line" data-copy="' + esc(lead.yclid) + '" title="Скопировать yclid"><small>yclid</small><code>' + esc(lead.yclid) + '</code></button>');
    }
    if (idLines.length) parts.push('<div class="ld-id-list">' + idLines.join('') + '</div>');

    var kvRows = [];
    VISITOR_KV_LABELS.forEach(function (pair) {
      var key = pair[0];
      var val = v[key];
      if (val === undefined || val === null || val === '') return;
      if (Array.isArray(val)) val = val.join(', ');
      if (typeof val === 'boolean') val = val ? 'Да' : 'Нет';
      kvRows.push('<div><span>' + esc(pair[1]) + '</span><b>' + esc(val) + '</b></div>');
    });

    parts.push(
      '<div class="ld-v-foot">' +
        syncBadgeHtml(lead) +
        (kvRows.length ? '<details class="ld-visitor-more"><summary>Все техданные (' + kvRows.length + ')</summary><div class="ld-visitor-kv">' + kvRows.join('') + '</div></details>' : '') +
      '</div>'
    );

    if (lead.ym_sync_error && lead.ym_sync_status === 'error') {
      parts.push('<div class="ld-help" style="color:var(--ld-bad)">' + esc(lead.ym_sync_error) + '</div>');
    }

    return '<div class="ld-visitor-col">' + parts.join('') + '</div>';
  }

  function renderLeadRow(lead) {
    var rowClass = lead.status === 'qualified' ? 'ld-row-qualified' : (lead.status === 'junk' ? 'ld-row-junk' : '');
    var utmParts = [lead.utm_source, lead.utm_medium, lead.utm_campaign].filter(Boolean);
    var fields = lead.fields && typeof lead.fields === 'object' ? lead.fields : {};

    // Keep all captured fields visible, skipping exact duplicates of contact_name/phone/email already shown in header.
    var headerValues = new Set([lead.contact_name, lead.contact_phone, lead.contact_email].filter(Boolean).map(function (s) { return String(s).trim().toLowerCase(); }));
    var extraEntries = Object.entries(fields).filter(function (pair) {
      return !headerValues.has(String(pair[1] || '').trim().toLowerCase());
    });
    var displayEntries = extraEntries.length ? extraEntries : (!lead.contact_name && !lead.contact_phone && !lead.contact_email ? Object.entries(fields) : []);

    var fieldsHtml = displayEntries.length
      ? '<div class="ld-fields-list">' + displayEntries.map(function (pair) {
          return '<div class="ld-field-row"><span class="ld-field-k">' + esc(pair[0]) + '</span><span class="ld-field-v">' + esc(pair[1]) + '</span></div>';
        }).join('') + '</div>'
      : '';

    var contactHead = '';
    if (lead.contact_name || lead.contact_phone || lead.contact_email) {
      contactHead = '<div class="ld-contact-head">' +
        (lead.contact_name ? '<div class="ld-contact-name">' + esc(lead.contact_name) + '</div>' : '') +
        ((lead.contact_phone || lead.contact_email)
          ? '<div class="ld-contact-row">' +
              (lead.contact_phone ? '<a class="ld-contact-phone" href="tel:' + esc(lead.contact_phone.replace(/[^\d+]/g, '')) + '">' + esc(lead.contact_phone) + '</a>' : '') +
              (lead.contact_email ? '<a class="ld-contact-email" href="mailto:' + esc(lead.contact_email) + '">' + esc(lead.contact_email) + '</a>' : '') +
            '</div>'
          : '') +
        '</div>';
    }

    var pageLink = /^https?:\/\//i.test(lead.page_url)
      ? '<a class="ld-meta-url" href="' + esc(lead.page_url) + '" target="_blank" rel="noopener noreferrer" title="' + esc(lead.page_url) + '">' + esc(shortPageLabel(lead.page_url)) + '</a>'
      : '';

    var priceVal = lead.price !== null && lead.price !== undefined ? String(lead.price) : '';

    return '<tr class="' + rowClass + '" data-version="' + lead.version + '" data-lead-id="' + lead.id + '">' +
      '<td>' +
        '<div class="ld-meta-top"><span class="ld-meta-date">' + esc(fmtDate(lead.created_at)) + '</span><span class="ld-meta-id">#' + lead.id + '</span></div>' +
        leadFormControl(lead, esc) +
        pageLink +
        (utmParts.length ? '<div class="ld-meta-utm" title="' + esc(utmParts.join(' / ')) + '">' + esc(utmParts.join(' / ')) + '</div>' : '') +
      '</td>' +
      '<td>' + contactHead + fieldsHtml + '</td>' +
      '<td>' + renderVisitorBlock(lead) + '</td>' +
      '<td><div class="ld-actions-col">' +
        '<div class="ld-quality-btns">' +
          '<button type="button" class="ld-qbtn is-good' + (lead.status === 'qualified' ? ' is-active' : '') + '" data-lead-status="qualified">✓ Качественная</button>' +
          '<button type="button" class="ld-qbtn is-bad' + (lead.status === 'junk' ? ' is-active' : '') + '" data-lead-status="junk">✕ Некачественная</button>' +
        '</div>' +
        '<textarea class="ld-comment-input" aria-label="Комментарий до 2000 символов" data-lead-comment rows="2" placeholder="Комментарий до 2000 символов">' + esc(lead.comment || '') + '</textarea>' +
        '<div class="ld-action-bar">' +
          '<input type="number" step="0.01" min="0" class="ld-price-input" data-lead-price placeholder="Сумма, ₽" value="' + esc(priceVal) + '">' +
          '<button type="button" class="ld-btn-sm" data-lead-save>Сохранить</button>' +
          '<button type="button" class="ld-btn-sm is-danger" data-lead-delete title="Удалить заявку" aria-label="Удалить заявку">✕</button>' +
        '</div>' +
        '<div class="ld-save-note" data-lead-note></div>' +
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

  var lastSavedClientPassword = '';
  var serverYandexClientId = '';
  var YM_CLIENT_ID_KEY = 'clickshot:yandex-oauth-client-id';

  function getYandexOAuthClientId() {
    var input = q('#ld-ym-oauth-client-id');
    var fromInput = input ? input.value.trim() : '';
    if (fromInput) return fromInput;
    if (serverYandexClientId) return serverYandexClientId;
    try { return (localStorage.getItem(YM_CLIENT_ID_KEY) || '').trim(); } catch (_) { return ''; }
  }

  function openYandexOAuthFlow(clientId) {
    var cid = (clientId || '').trim();
    if (!cid) {
      var helper = q('#ld-ym-oauth-helper');
      if (helper) helper.open = true;
      var inp = q('#ld-ym-oauth-client-id');
      if (inp) inp.focus();
      var st = q('#ld-ym-check-status');
      if (st) {
        st.hidden = false;
        setStatus(st, 'Укажите ClientID вашего OAuth-приложения Яндекса ниже (создаётся один раз на все сайты).', '');
      }
      return;
    }
    try { localStorage.setItem(YM_CLIENT_ID_KEY, cid); } catch (_) {}
    var url = 'https://oauth.yandex.ru/authorize?response_type=token&client_id=' + encodeURIComponent(cid);
    window.open(url, '_blank', 'noopener,noreferrer');
  }

  function generateReadablePassword() {
    var alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
    var bytes = new Uint8Array(12);
    if (window.crypto && window.crypto.getRandomValues) {
      window.crypto.getRandomValues(bytes);
    } else {
      for (var i = 0; i < bytes.length; i++) bytes[i] = Math.floor(Math.random() * 256);
    }
    var out = [];
    for (var j = 0; j < bytes.length; j++) {
      if (j === 4 || j === 8) out.push('-');
      out.push(alphabet[bytes[j] % alphabet.length]);
    }
    return out.join('');
  }

  function renderLeadSettings(settings, effectiveCounter) {
    var s = settings || {};
    var enabled = !!s.enabled;
    q('#ld-enabled').checked = enabled;
    q('#ld-attribution').checked = !!s.collect_attribution;
    for (const id of ['#ld-export-cid', '#ld-export-yclid','#ld-sync-now']) {
      q(id).disabled = !enabled || !s.collect_attribution;
    }
    q('#ld-telemetry').checked = !!s.collect_telemetry;
    q('#ld-allowed-fields').value = s.allowed_fields || '';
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
    var pwdConfigured = !!s.client_password_configured;
    q('#ld-client-pwd-badge').textContent = pwdConfigured ? 'Пароль установлен' : 'Не задан';
    q('#ld-client-password').value = '';
    q('#ld-client-password').placeholder = pwdConfigured
      ? 'Пароль установлен (введите новый для замены)'
      : 'Введите пароль (от 4 симв.) или нажмите «Сгенерировать»';
    q('#ld-client-pwd-clear').checked = false;
    q('#ld-client-pwd-clear-wrap').hidden = !pwdConfigured;

    var origin = location.origin;
    var siteId = currentSiteId();
    var portalUrl = '';
    if (s.client_access_enabled) {
      if (pwdConfigured && siteId) {
        portalUrl = origin + '/leads.php?site=' + encodeURIComponent(siteId);
      } else if (s.client_access_token) {
        portalUrl = origin + '/leads.php?token=' + encodeURIComponent(s.client_access_token);
      }
    }
    q('#ld-client-url').value = portalUrl;
    q('#ld-client-url-wrap').hidden = !portalUrl;
    var openLink = q('#ld-client-open');
    if (openLink) openLink.href = portalUrl || '#';

    var webhookUrl = (siteId && s.webhook_token)
      ? origin + '/api/lead-webhook.php?site=' + encodeURIComponent(siteId) + '&token=' + encodeURIComponent(s.webhook_token)
      : '';
    q('#ld-webhook-url').value = webhookUrl;

    q('#ld-capture-selectors').value = s.capture_selectors || '';
    q('#ld-ignore-selectors').value = s.ignore_selectors || '';
  }

  async function loadLeads(reusePatterns) {
    var siteId = currentSiteId();
    if (!siteId) {
      renderSummary(null);
      renderPatterns(null);
      renderLeadsTable([]);
      renderLeadSettings(null, '');
      return;
    }
    var seq = ++requestSeq;
    // Returning to A while its PUT is still travelling must not load A's old values.
    if (settingsWrites.has(siteId)) {
      await settingsWrites.get(siteId);
      if (seq !== requestSeq || currentSiteId() !== siteId) return;
    }
    var url = '/api/leads.php?site=' + encodeURIComponent(siteId) + '&pattern_scope=' + encodeURIComponent(currentPatternScope) + '&t=' + Date.now();
    if (currentFilter) url += '&status=' + encodeURIComponent(currentFilter);
    if (searchQuery) url += '&q=' + encodeURIComponent(searchQuery);
    if (patternFilterField && patternFilterValue) {
      url += '&filter_field=' + encodeURIComponent(patternFilterField) + '&filter_value=' + encodeURIComponent(patternFilterValue);
    }

    url += table.params(JSON.stringify([siteId,currentFilter,searchQuery,patternFilterField,patternFilterValue]), reusePatterns === true && readySite === siteId);
    try {
      var r = await fetch(url, { cache: 'no-store' });
      var d = await r.json();
      if (seq !== requestSeq || currentSiteId() !== siteId) return;
      if (!r.ok || !d.ok) throw new Error(d.error || ('HTTP ' + r.status));
      if (d.site?.id !== siteId) throw new Error('Сайт заявок изменился');
      renderSummary(d.summary);
      if (d.patterns) renderPatterns(d.patterns);
      renderLeadsTable(d.leads);
      table.render(d);
      if (d.telegram_errors) setStatus(q('#ld-tg-status'), 'Ошибок доставки Telegram: ' + d.telegram_errors, 'error');
      if (readySite === siteId) return;
      readySite = siteId;
      lockSettings(false);
      if (d.yandex_oauth_client_id) serverYandexClientId = d.yandex_oauth_client_id;
      var oauthCidInput = q('#ld-ym-oauth-client-id');
      if (oauthCidInput && !oauthCidInput.value) {
        oauthCidInput.value = getYandexOAuthClientId();
      }
      renderLeadSettings(d.settings, d.effective_ym_counter || '');
    } catch (e) {
      if (seq !== requestSeq || currentSiteId() !== siteId) return;
      setStatus(q('#ld-sync-bar'), e.message || 'Не удалось загрузить заявки', 'error');
    }
  }

  async function updateLeadRow(tr, patch) {
    var siteId = currentSiteId();
    var leadId = Number(tr.dataset.leadId || 0);
    if (!siteId || !leadId || siteId !== readySite || tr.inert) return;
    tr.inert = true;
    var epoch = siteEpoch;
    var note = q('[data-lead-note]', tr);
    setStatus(note, 'Сохраняем…', '');

    try {
      var r = await fetch('/api/leads.php', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(Object.assign({ site: siteId, id: leadId }, table.changes(tr), patch))
      });
      var d = await r.json();
      if (epoch !== siteEpoch || siteId !== readySite) return;
      if (!r.ok || !d.ok) throw new Error(d.error || 'Не удалось обновить заявку');
      table.saved(leadId);
      renderSummary(d.summary);
      var idx = latestLeads.findIndex(function (item) { return item.id === leadId; });
      if (idx !== -1) latestLeads[idx] = d.lead;
      tr.outerHTML = renderLeadRow(d.lead);
      var freshTr = q('tr[data-lead-id="' + leadId + '"]');
      if (freshTr) setStatus(q('[data-lead-note]', freshTr), 'Сохранено ✓', 'ok');
      // Refresh patterns silently when qualification status changes.
      if (Object.prototype.hasOwnProperty.call(patch, 'status')) {
        loadLeads();
      }
    } catch (e) {
      setStatus(note, e.message || 'Ошибка сохранения', 'error');
    } finally { tr.inert = false; }
  }

  async function saveLeadSettings(extraFlags) {
    var siteId = currentSiteId();
    if (!siteId || siteId !== readySite || saving) return;
    var epoch = siteEpoch;
    saving = true;
    let finished;
    settingsWrites.set(siteId, new Promise(resolve => { finished = resolve; }));
    lockSettings(true);
    var status = q('#ld-settings-status');
    var payload = Object.assign({
      enabled: q('#ld-enabled').checked,
      collect_attribution: q('#ld-attribution').checked,
      collect_telemetry: q('#ld-telemetry').checked,
      allowed_fields: q('#ld-allowed-fields').value.trim(),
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
      client_password: q('#ld-client-password').value.trim(),
      clear_client_password: q('#ld-client-pwd-clear').checked,
      capture_selectors: q('#ld-capture-selectors').value.trim(),
      ignore_selectors: q('#ld-ignore-selectors').value.trim()
    }, extraFlags || {});

    setStatus(status, 'Сохраняем настройки…', '');
    try {
      var r = await fetch('/api/sites.php', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: siteId, leads: payload })
      });
      var d = await r.json();
      if (epoch !== siteEpoch || currentSiteId() !== siteId) return;
      if (!r.ok || !d.ok) throw new Error(d.error || 'Не удалось сохранить настройки');
      if (window.clickshotSitesById && window.clickshotSitesById[siteId]) {
        window.clickshotSitesById[siteId].leads = d.leads;
        window.clickshotSitesById[siteId].slide_cookie = d.slide_cookie;
      }
      var site = currentSiteObj();
      var eff = (d.leads && d.leads.ym_counter) || (site && site.slide_cookie && site.slide_cookie.ym_counter) || '';
      if (payload.clear_client_password) lastSavedClientPassword = '';
      else if (payload.client_password) lastSavedClientPassword = payload.client_password;
      renderLeadSettings(d.leads, eff);
      setStatus(status, 'Настройки сохранены.' + (payload.client_password ? ' Пароль клиента обновлён — можно скопировать доступ.' : ' Изменения сразу применяются к счётчику.'), 'ok');
    } catch (e) {
      if (epoch === siteEpoch) setStatus(status, e.message || 'Ошибка сохранения', 'error');
    } finally {
      settingsWrites.delete(siteId);
      finished();
      if (epoch === siteEpoch) { saving = false; lockSettings(false); }
    }
  }

  function bindEvents() {
    var panel = q('#leads-panel');
    if (!panel) return;
    table = leadTable(q('#ld-tbody'), loadLeads);
    lockSettings(true);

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

    qa('.ld-scope-btn', panel).forEach(function (btn) {
      btn.addEventListener('click', function () {
        qa('.ld-scope-btn', panel).forEach(function (b) { b.classList.remove('is-active'); });
        btn.classList.add('is-active');
        currentPatternScope = btn.dataset.ldScope || 'all';
        loadLeads();
      });
    });

    var patternsGrid = q('#ld-patterns-grid');
    if (patternsGrid) {
      patternsGrid.addEventListener('click', function (e) {
        var rowBtn = e.target.closest('[data-pfield]');
        if (!rowBtn) return;
        applyPatternFilter(rowBtn.dataset.pfield, rowBtn.dataset.pval);
      });
    }

    var search = q('#ld-search');
    if (search) {
      search.addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () {
          searchQuery = search.value.trim();
          loadLeads(true);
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

    var genPwdBtn = q('#ld-client-gen-pwd');
    if (genPwdBtn) {
      genPwdBtn.addEventListener('click', function () {
        q('#ld-client-enabled').checked = true;
        q('#ld-client-pwd-clear').checked = false;
        q('#ld-client-password').value = generateReadablePassword();
        setStatus(q('#ld-settings-status'), 'Пароль сгенерирован — нажмите «Сохранить настройки заявок», чтобы применить его.', '');
      });
    }

    var copyInvite = q('#ld-client-copy-invite');
    if (copyInvite) {
      copyInvite.addEventListener('click', function () {
        var url = q('#ld-client-url').value;
        if (!url) return;
        var site = currentSiteObj();
        var title = site && site.name ? site.name : currentSiteId();
        if (readySite !== currentSiteId() || saving || q('#ld-client-password').value) {
          setStatus(q('#ld-settings-status'), 'Сначала сохраните пароль.', 'error');
          return;
        }
        var pwd = lastSavedClientPassword;
        var text = 'Кабинет заявок сайта ' + title + '\nСсылка: ' + url + (pwd ? ('\nПароль: ' + pwd) : '');
        copyText(text, copyInvite);
      });
    }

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
        if (!siteId || siteId !== readySite) return;
        var epoch = siteEpoch;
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
          if (epoch !== siteEpoch) return;
          if (!r.ok || (!d.ok && !d.synced && d.error)) {
            throw new Error(d.error || (d.errors && d.errors.join('; ')) || 'Ошибка синхронизации');
          }
          if (d.synced === 0 && !d.processing && d.failed === 0 && d.skipped === 0) {
            setStatus(bar, 'Нет новых размеченных заявок в очереди на отправку.', '');
          } else {
            var msg = 'Обработано Метрикой: ' + d.synced + ', в обработке: ' + d.processing + (d.skipped ? ', пропущено: ' + d.skipped : '') + (d.failed ? ', ошибок: ' + d.failed + ' (' + (d.errors || []).join('; ') + ')' : '');
            setStatus(bar, msg, d.failed ? 'error' : 'ok');
          }
          await loadLeads();
        } catch (e) {
          if (epoch !== siteEpoch) return;
          setStatus(bar, e.message || 'Не удалось отправить в Метрику', 'error');
        } finally {
          if (epoch !== siteEpoch) return;
          syncBtn.disabled = !currentSiteObj()?.leads?.collect_attribution || !currentSiteObj()?.leads?.enabled;
        }
      });
    }

    var ymGetBtn = q('#ld-ym-get-token');
    if (ymGetBtn) {
      ymGetBtn.addEventListener('click', function () {
        openYandexOAuthFlow(getYandexOAuthClientId());
      });
    }

    var ymOpenBtn = q('#ld-ym-open-oauth');
    if (ymOpenBtn) {
      ymOpenBtn.addEventListener('click', function () {
        var inp = q('#ld-ym-oauth-client-id');
        openYandexOAuthFlow(inp ? inp.value.trim() : '');
      });
    }

    var ymCheckBtn = q('#ld-ym-check-token');
    if (ymCheckBtn) {
      ymCheckBtn.addEventListener('click', async function () {
        var siteId = currentSiteId();
        if (!siteId || siteId !== readySite) return;
        var epoch = siteEpoch;
        var st = q('#ld-ym-check-status');
        if (st) st.hidden = false;
        ymCheckBtn.disabled = true;
        setStatus(st, 'Проверяем доступ к счётчику Яндекс.Метрики…', '');
        try {
          var r = await fetch('/api/leads.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ site: siteId, action: 'metrika_check' })
          });
          var d = await r.json();
          if (epoch !== siteEpoch) return;
          if (!r.ok || !d.ok) throw new Error(d.error || 'Не удалось проверить токен');
          var goalInfo = d.goal_found
            ? 'цель «' + d.goal_name + '» найдена ✓'
            : 'цель «' + d.goal_name + '» пока не найдена — создайте JS-цель с этим ID в Метрике';
          setStatus(st, 'Чтение доступно ✓ Право загрузки не проверено. Счётчик #' + d.counter_id + (d.counter_name ? ' («' + d.counter_name + '»)' : '') + ' · ' + goalInfo, 'ok');
        } catch (e) {
          if (epoch !== siteEpoch) return;
          setStatus(st, e.message || 'Ошибка проверки токена', 'error');
        } finally {
          if (epoch !== siteEpoch) return;
          ymCheckBtn.disabled = false;
        }
      });
    }

    var tgSetupBtn = q('#ld-tg-setup');
    if (tgSetupBtn) {
      tgSetupBtn.addEventListener('click', async function () {
        var siteId = currentSiteId();
        if (!siteId || siteId !== readySite) return;
        var epoch = siteEpoch;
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
          if (epoch !== siteEpoch) return;
          if (!r.ok || !d.ok) throw new Error(d.error || 'Не удалось настроить webhook');
          setStatus(st, 'Webhook подключён' + (d.bot_username ? ' (@' + d.bot_username + ')' : '') + '. Кнопки в чате активны.', 'ok');
        } catch (e) {
          if (epoch !== siteEpoch) return;
          setStatus(st, e.message || 'Ошибка настройки Telegram', 'error');
        } finally {
          if (epoch !== siteEpoch) return;
          tgSetupBtn.disabled = false;
        }
      });
    }

    var tgTestBtn = q('#ld-tg-test');
    if (tgTestBtn) {
      tgTestBtn.addEventListener('click', async function () {
        var siteId = currentSiteId();
        if (!siteId || siteId !== readySite) return;
        var epoch = siteEpoch;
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
          if (epoch !== siteEpoch) return;
          if (!r.ok || !d.ok) throw new Error(d.error || 'Не удалось отправить тест');
          setStatus(st, 'Тестовое сообщение отправлено в Telegram ✓', 'ok');
        } catch (e) {
          if (epoch !== siteEpoch) return;
          setStatus(st, e.message || 'Ошибка отправки в Telegram', 'error');
        } finally {
          if (epoch !== siteEpoch) return;
          tgTestBtn.disabled = false;
        }
      });
    }

    // Delegated table interactions
    var tbody = q('#ld-tbody');
    if (tbody) {
      tbody.addEventListener('click', async function (e) {
        var pBtn = e.target.closest('[data-pfield]');
        if (pBtn) {
          applyPatternFilter(pBtn.dataset.pfield, pBtn.dataset.pval);
          return;
        }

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
          await updateLeadRow(tr, {status: nextStatus});
          return;
        }

        if (e.target.closest('[data-lead-save]')) {
          await updateLeadRow(tr, {});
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
      ++siteEpoch;
      ++requestSeq;
      readySite = '';
      lastSavedClientPassword = '';
      saving = false;
      lockSettings(true);
      clearTimeout(searchTimer);
      searchQuery = '';
      if (search) search.value = '';
      table.reset();
      renderSummary(null);
      renderPatterns(null);
      renderLeadsTable([]);
      renderLeadSettings(null, '');
      for (const id of ['#ld-settings-status','#ld-sync-bar','#ld-ym-check-status','#ld-tg-status']) setStatus(q(id), '', '');
      for (const id of ['#ld-tg-test','#ld-tg-setup','#ld-ym-check-token']) q(id).disabled = false;
      patternFilterField = '';
      patternFilterValue = '';
      renderActivePatternChip();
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
