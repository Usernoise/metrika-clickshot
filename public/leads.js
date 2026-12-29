(() => {
  "use strict";
  const cfg = window.__clickShotLeadsConfig;
  if (!cfg || !cfg.site) return;

  const siteId = String(cfg.site);
  const script = document.currentScript;
  let origin = "";
  try {
    origin = script && script.src ? new URL(script.src, location.href).origin : location.origin;
  } catch (_) {
    origin = location.origin;
  }
  const endpoint = `${origin}/api/lead.php`;

  const YCLID_KEY = `clickshot:yclid:${siteId}`;
  const UTM_KEY = `clickshot:utm:${siteId}`;
  const SESSION_KEY = `clickshot:lead-session:${siteId}`;
  const TTL_MS = 90 * 24 * 60 * 60 * 1000;
  const UTM_NAMES = ["utm_source", "utm_medium", "utm_campaign", "utm_content", "utm_term"];

  let cachedClientId = "";
  let cachedGpu = null;
  const consent = () => window.ClickShotConsent?.getState() || {};
  const permitted = () => !cfg.consent_required || (consent().analytics && !!consent().leadKey);
  const attribution = () => cfg.collect_attribution && permitted();
  const telemetry = () => cfg.collect_telemetry && permitted();
  const pageUrl = value => {
    try {
      const url = new URL(value, location.href);
      return /^https?:$/.test(url.protocol) ? (url.origin + url.pathname).slice(0, 2048) : '';
    } catch (_) { return ''; }
  };
  let pageLoadedAt = Date.now();
  const recentFingerprints = new Map();
  const pendingSnapshots = new WeakMap();

  const behavior = {
    mouseMoves: 0,
    scrollEvents: 0,
    maxScrollPct: 0,
    keyStrokes: 0,
    touchEvents: 0,
    lastMouseTs: 0,
    lastScrollTs: 0,
  };

  const initSession = () => {
    const now = Date.now();
    let sess = { startedAt: now, pages: 1, landingUrl: pageUrl(location.href), lastUrl: pageUrl(location.href) };
    try {
      const raw = sessionStorage.getItem(SESSION_KEY);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (parsed && typeof parsed === "object" && Number(parsed.startedAt) > 0) {
          sess = parsed;
          if (sess.lastUrl !== pageUrl(location.href)) {
            sess.pages = Math.min(999, (Number(sess.pages) || 1) + 1);
            sess.lastUrl = pageUrl(location.href);
          }
        }
      }
      sessionStorage.setItem(SESSION_KEY, JSON.stringify(sess));
    } catch (_) {}
    return sess;
  };
  let sessionMeta = null;

  const readWebGLInfo = () => {
    if (cachedGpu !== null) return cachedGpu;
    cachedGpu = { vendor: "", renderer: "" };
    try {
      if (typeof document.createElement !== "function") return cachedGpu;
      const canvas = document.createElement("canvas");
      if (!canvas || typeof canvas.getContext !== "function") return cachedGpu;
      const gl = canvas.getContext("webgl") || canvas.getContext("experimental-webgl");
      if (!gl) return cachedGpu;
      const dbg = gl.getExtension("WEBGL_debug_renderer_info");
      if (dbg) {
        cachedGpu.vendor = String(gl.getParameter(dbg.UNMASKED_VENDOR_WEBGL) || "").slice(0, 160);
        cachedGpu.renderer = String(gl.getParameter(dbg.UNMASKED_RENDERER_WEBGL) || "").slice(0, 240);
      } else {
        cachedGpu.vendor = String(gl.getParameter(gl.VENDOR) || "").slice(0, 160);
        cachedGpu.renderer = String(gl.getParameter(gl.RENDERER) || "").slice(0, 240);
      }
      const lose = gl.getExtension("WEBGL_lose_context");
      if (lose && typeof lose.loseContext === "function") lose.loseContext();
    } catch (_) {}
    return cachedGpu;
  };

  const collectVisitorTelemetry = () => {
    const now = Date.now();
    const gpu = readWebGLInfo();
    let tz = "";
    try {
      tz = Intl.DateTimeFormat().resolvedOptions().timeZone || "";
    } catch (_) {}
    const nav = typeof navigator !== "undefined" ? navigator : {};
    const scr = typeof screen !== "undefined" ? screen : {};
    const conn = nav.connection || nav.mozConnection || nav.webkitConnection || null;
    const out = {
      language: String(nav.language || ""),
      languages: Array.isArray(nav.languages) ? nav.languages.slice(0, 8).map(String) : [],
      timezone: String(tz),
      tz_offset: new Date().getTimezoneOffset(),
      screen_w: Number(scr.width || 0) || null,
      screen_h: Number(scr.height || 0) || null,
      viewport_w: Number(window.innerWidth || 0) || null,
      viewport_h: Number(window.innerHeight || 0) || null,
      dpr: typeof window.devicePixelRatio === "number" ? window.devicePixelRatio : null,
      color_depth: Number(scr.colorDepth || 0) || null,
      platform: String((nav.userAgentData && nav.userAgentData.platform) || nav.platform || ""),
      cpu_cores: typeof nav.hardwareConcurrency === "number" ? nav.hardwareConcurrency : null,
      ram_gb: typeof nav.deviceMemory === "number" ? nav.deviceMemory : null,
      touch_points: typeof nav.maxTouchPoints === "number" ? nav.maxTouchPoints : null,
      plugins_count: nav.plugins ? Number(nav.plugins.length || 0) : null,
      cookie_enabled: typeof nav.cookieEnabled === "boolean" ? nav.cookieEnabled : null,
      do_not_track: String(nav.doNotTrack || window.doNotTrack || ""),
      webdriver: !!nav.webdriver,
      gpu_vendor: gpu.vendor,
      gpu_renderer: gpu.renderer,
      connection_type: conn && conn.effectiveType ? String(conn.effectiveType) : "",
      connection_rtt: conn && typeof conn.rtt === "number" ? conn.rtt : null,
      connection_downlink: conn && typeof conn.downlink === "number" ? conn.downlink : null,
      time_on_site: Math.max(0, Math.round((now - Number(sessionMeta.startedAt || pageLoadedAt)) / 1000)),
      time_on_page: Math.max(0, Math.round((now - pageLoadedAt) / 1000)),
      pages_viewed: Number(sessionMeta.pages || 1),
      landing_url: String(sessionMeta.landingUrl || ""),
      mouse_moves: behavior.mouseMoves,
      scroll_events: behavior.scrollEvents,
      max_scroll_pct: behavior.maxScrollPct,
      key_strokes: behavior.keyStrokes,
      touch_events: behavior.touchEvents,
    };
    return out;
  };

  // Lightweight passive behavioral listeners for anti-fraud signals.
  try {
    document.addEventListener("mousemove", () => {
      if (!sessionMeta || !telemetry()) return;
      const now = Date.now();
      if (now - behavior.lastMouseTs >= 100) {
        behavior.lastMouseTs = now;
        behavior.mouseMoves++;
      }
    }, { passive: true });
    document.addEventListener("touchstart", () => {
      if (!sessionMeta || !telemetry()) return;
      behavior.touchEvents++;
    }, { passive: true });
    document.addEventListener("keydown", () => {
      if (!sessionMeta || !telemetry()) return;
      behavior.keyStrokes++;
    }, { passive: true });
    window.addEventListener("scroll", () => {
      if (!sessionMeta || !telemetry()) return;
      const now = Date.now();
      if (now - behavior.lastScrollTs < 200) return;
      behavior.lastScrollTs = now;
      behavior.scrollEvents++;
      try {
        const doc = document.documentElement || document.body;
        const maxScroll = Math.max(1, (doc.scrollHeight || 0) - (window.innerHeight || 0));
        const pct = Math.min(100, Math.max(0, Math.round(((window.scrollY || 0) / maxScroll) * 100)));
        if (pct > behavior.maxScrollPct) behavior.maxScrollPct = pct;
      } catch (_) {}
    }, { passive: true });
  } catch (_) {}

  const readCookie = name => {
    try {
      const cookies = document.cookie ? document.cookie.split(";") : [];
      for (const raw of cookies) {
        const idx = raw.indexOf("=");
        if (idx === -1) continue;
        const key = raw.slice(0, idx).trim();
        if (key === name) return decodeURIComponent(raw.slice(idx + 1).trim());
      }
    } catch (_) {}
    return "";
  };

  const writeCookie = (name, value, days) => {
    try {
      const expires = new Date(Date.now() + days * 86400 * 1000).toUTCString();
      document.cookie = `${name}=${encodeURIComponent(value)}; expires=${expires}; path=/; SameSite=Lax`;
    } catch (_) {}
  };

  const readStored = key => {
    try {
      const raw = localStorage.getItem(key);
      if (!raw) return null;
      const parsed = JSON.parse(raw);
      if (!parsed || typeof parsed !== "object") return null;
      if (parsed.ts && Date.now() - Number(parsed.ts) > TTL_MS) {
        localStorage.removeItem(key);
        return null;
      }
      return parsed.data ?? null;
    } catch (_) {
      return null;
    }
  };

  const writeStored = (key, data) => {
    try {
      localStorage.setItem(key, JSON.stringify({ data, ts: Date.now() }));
    } catch (_) {}
  };

  // Persist yclid and UTM parameters from the landing URL across internal navigation.
  const captureAttribution = () => {
    try {
      const params = new URL(location.href).searchParams;
      const yclid = (params.get("yclid") || "").trim();
      if (/^[A-Za-z0-9_.:-]{1,128}$/.test(yclid)) {
        writeStored(YCLID_KEY, yclid);
      }
      const utm = {};
      let hasUtm = false;
      for (const name of UTM_NAMES) {
        const val = (params.get(name) || "").trim();
        if (/^[a-zA-Z0-9_.-]{1,64}$/.test(val)) {
          utm[name] = val;
          hasUtm = true;
        }
      }
      if (hasUtm) writeStored(UTM_KEY, utm);
    } catch (_) {}
  };

  const getYclid = () => {
    try {
      const fromUrl = (new URL(location.href).searchParams.get("yclid") || "").trim();
      if (/^[A-Za-z0-9_.:-]{1,128}$/.test(fromUrl)) return fromUrl;
    } catch (_) {}
    const fromStore = readStored(YCLID_KEY);
    if (typeof fromStore === "string" && fromStore) return fromStore;
    const ymYclid = readCookie("_ym_yclid");
    return /^[A-Za-z0-9_.:-]{1,128}$/.test(ymYclid) ? ymYclid : "";
  };

  const getUtm = () => {
    const out = {};
    const stored = readStored(UTM_KEY);
    if (stored && typeof stored === "object") {
      for (const name of UTM_NAMES) {
        if (typeof stored[name] === "string" && stored[name]) out[name] = stored[name];
      }
    }
    try {
      const params = new URL(location.href).searchParams;
      for (const name of UTM_NAMES) {
        const val = (params.get(name) || "").trim();
        if (/^[a-zA-Z0-9_.-]{1,64}$/.test(val)) out[name] = val;
      }
    } catch (_) {}
    return out;
  };

  const refreshClientId = () => {
    if (!attribution()) return "";
    const cookieCid = readCookie("_ym_uid");
    if (cookieCid && /^[0-9A-Za-z_.-]{4,128}$/.test(cookieCid)) {
      cachedClientId = cookieCid;
    }
    const counterId = Number(cfg.ym_counter || 0);
    if (counterId > 0 && typeof window.ym === "function") {
      try {
        window.ym(counterId, "getClientID", cid => {
          if (attribution() && cid && /^[0-9A-Za-z_.-]{4,128}$/.test(String(cid))) {
            cachedClientId = String(cid);
          }
        });
      } catch (_) {}
    }
    try {
      const ya = window.Ya && window.Ya._metrika;
      if (!cachedClientId && ya && ya.counter && typeof ya.counter.getClientID === "function") {
        const cid = ya.counter.getClientID();
        if (cid) cachedClientId = String(cid);
      }
    } catch (_) {}
    return cachedClientId;
  };

  const getClientId = () => refreshClientId() || readCookie("_ym_uid") || "";

  const matchesList = (el, selectorList) => {
    if (!selectorList || !el || typeof el.matches !== "function") return false;
    const parts = String(selectorList).split(",").map(s => s.trim()).filter(Boolean);
    for (const sel of parts) {
      try {
        if (el.matches(sel) || el.closest(sel)) return true;
      } catch (_) {}
    }
    return false;
  };

  const allowedFields = new Set(cfg.allowed_fields || []);
  const payment = /card|карт[аы]|(?:^|\W)pan(?:$|\W)|(?:^|[\s_-])cc[_-]|cvv|cvc/i;
  const SENSITIVE_NAME = /(?:passw|парол|pwd|one.time.code|otp|csrf|token|nonce|recaptcha|hcaptcha|turnstile|_wpcf7|tildaspec|wpforms\[token\]|elementor_form_id|form_build_id|form_token)/i;
  const TECHNICAL_HIDDEN_ALLOWED = /(?:form_?name|subject|title|product|service|tarif|tariff|plan|price|course|utm_)/i;

  const fieldLabel = (el, form) => {
    if (el.id && form) {
      try {
        const lbl = form.querySelector(`label[for="${CSS.escape(el.id)}"]`);
        if (lbl && lbl.textContent.trim()) return lbl.textContent.trim().replace(/\s+/g, " ").replace(/\*$/, "").trim();
      } catch (_) {}
    }
    const parentLabel = el.closest ? el.closest("label") : null;
    if (parentLabel) {
      const clone = parentLabel.cloneNode(true);
      clone.querySelectorAll("input,select,textarea,button").forEach(n => n.remove());
      const txt = (clone.textContent || "").trim().replace(/\s+/g, " ").replace(/\*$/, "").trim();
      if (txt) return txt;
    }
    const tildaWrap = el.closest ? el.closest(".t-input-group") : null;
    if (tildaWrap) {
      const title = tildaWrap.querySelector(".t-input-title");
      if (title && title.textContent.trim()) return title.textContent.trim().replace(/\s+/g, " ");
    }
    const aria = (el.getAttribute("aria-label") || "").trim();
    if (aria) return aria;
    const placeholder = (el.getAttribute("placeholder") || "").trim();
    if (placeholder) return placeholder.replace(/\*$/, "").trim();
    return (el.name || el.id || "").trim();
  };

  const detectFormName = form => {
    if (!form) return "";
    const direct = form.getAttribute("data-form-name")
      || form.getAttribute("data-formname")
      || form.getAttribute("aria-label")
      || form.getAttribute("name")
      || form.getAttribute("title")
      || "";
    if (direct.trim()) return direct.trim().slice(0, 200);
    const hiddenName = form.querySelector('input[type="hidden"][name*="formname" i], input[type="hidden"][name*="form_name" i], input[type="hidden"][name="subject" i]');
    if (hiddenName && hiddenName.value.trim()) return hiddenName.value.trim().slice(0, 200);
    const heading = form.querySelector("h1,h2,h3,h4,legend");
    if (heading && heading.textContent.trim()) return heading.textContent.trim().replace(/\s+/g, " ").slice(0, 200);
    if (typeof form.id === 'string' && form.id) return `#${form.id}`.slice(0, 200);
    return "";
  };

  const extractFormFields = form => {
    const fields = {};
    const elements = form && form.elements ? Array.from(form.elements) : [];
    const seenRadio = new Set();

    for (const el of elements) {
      if (!el || el.disabled) continue;
      const tag = (el.tagName || "").toLowerCase();
      if (!["input", "textarea", "select"].includes(tag)) continue;
      const type = (el.type || "").toLowerCase();
      if (["submit", "button", "reset", "image", "file", "password"].includes(type)) continue;

      const rawName = (el.name || el.id || "").trim();
      if (SENSITIVE_NAME.test([rawName, el.id, el.getAttribute('autocomplete')].join(' '))) continue;

      if (type === "hidden") {
        if (!rawName || !TECHNICAL_HIDDEN_ALLOWED.test(rawName)) continue;
      }

      if (type === "radio") {
        if (!el.checked) continue;
        if (rawName && seenRadio.has(rawName)) continue;
        if (rawName) seenRadio.add(rawName);
      }
      if (type === "checkbox" && !el.checked) continue;

      let value = "";
      if (tag === "select" && el.multiple) {
        value = Array.from(el.selectedOptions || []).map(o => (o.textContent || o.value || "").trim()).filter(Boolean).join(", ");
      } else if (tag === "select") {
        const opt = el.selectedOptions && el.selectedOptions[0];
        value = opt ? ((opt.textContent || opt.value || "").trim()) : String(el.value || "").trim();
      } else if (type === "checkbox") {
        value = el.value && el.value !== "on" ? el.value.trim() : "Да";
      } else {
        value = String(el.value || "").trim();
      }

      if (!value) continue;
      const caption = fieldLabel(el, form).slice(0, 120);
      if (SENSITIVE_NAME.test(caption)) continue;
      const label = allowedFields.has(caption.toLowerCase()) ? caption : rawName;
      if (Object.prototype.hasOwnProperty.call(fields, label)) {
        if (Array.isArray(fields[label])) fields[label].push(value);
        else fields[label] = [fields[label], value];
      } else {
        fields[label] = value;
      }
    }
    return fields;
  };

  const identity = form => ({
    formId: (form.getAttribute('data-clickshot-form') || form.getAttribute('id') || form.getAttribute('data-form-id') || '').trim().slice(0, 128),
    formClasses: String(form.className || '').trim().replace(/\s+/g, ' ').slice(0, 512),
    formName: detectFormName(form),
    pageUrl: pageUrl(location.href),
  });

  const excluded = meta => {
    if (!cfg.exclusions?.length) return false;
    let path = '';
    try { path = decodeURIComponent(new URL(meta.pageUrl, location.href).pathname); } catch (_) {}
    return cfg.exclusions.some(({kind, value}) => {
      if (kind === 'class') return meta.formClasses.split(/\s+/).includes(value);
      if (kind === 'id') return meta.formId === value || (!meta.formId && meta.formName === '#' + value);
      if (kind === 'name') return meta.formName === value;
      return kind === 'path' && value === path;
    });
  };

  const accountForm = form => {
    if (form.querySelector('input[type="password"],[autocomplete~="current-password"],[autocomplete~="new-password"],[autocomplete~="one-time-code"],[autocomplete~="username"]')) return true;
    const markers = [form.id, form.className, form.getAttribute('name'), form.getAttribute('action'), form.getAttribute('aria-label')].join(' ');
    if (/(?:^|[\s_./-])(?:auth|sign[-_]?in|log[-_]?in|forgot[-_]?password|reset[-_]?password|recover[-_]?password)(?:$|[\s_./?#-])/i.test(markers)) return true;
    const submit = form.querySelector('button[type="submit"],button:not([type]),input[type="submit"]');
    return /^(?:войти|вход|восстановить пароль|получить код входа|sign in|log in)(?:\s|$)/i.test((submit?.textContent || submit?.value || '').trim());
  };

  const isLeadForm = form => {
    if (!form || form.tagName !== "FORM") return false;
    if (accountForm(form) || form.closest?.('[data-clickshot-ignore]') || matchesList(form, cfg.ignore_selectors)) return false;
    if (excluded(identity(form))) return false;
    const elements = Array.from(form.elements || []);
    if (elements.some(el => payment.test([el.name, el.id, el.getAttribute('autocomplete'), fieldLabel(el, form)].join(' ')))) return false;
    if (cfg.capture_selectors) return matchesList(form, cfg.capture_selectors);
    if (form.getAttribute('role') === 'search' || form.querySelector('input[type="search"]')) return false;
    return elements.some(el => ['tel','email'].includes(el.type) || /phone|tel|mail|телефон|почта/i.test(el.name));
  };

  const shouldSendFingerprint = fp => {
    const now = Date.now();
    for (const [k, ts] of recentFingerprints.entries()) {
      if (now - ts > 15000) recentFingerprints.delete(k);
    }
    const prev = recentFingerprints.get(fp);
    if (prev && now - prev < 10000) return false;
    recentFingerprints.set(fp, now);
    return true;
  };

  const transmitLead = payload => {
    const body = JSON.stringify(payload);
    try {
      return fetch(endpoint, {
        method: "POST",
        mode: "cors",
        credentials: "omit",
        referrerPolicy: "no-referrer",
        keepalive: true,
        headers: { "Content-Type": "application/json" },
        body,
      }).then(async r => r.ok && (await r.json()).captured === true).catch(() => false);
    } catch (_) {
      return Promise.resolve(false);
    }
  };

  const sendLead = (fields, meta = {}) => {
    if (!fields || typeof fields !== "object" || Object.keys(fields).length === 0) {
      return Promise.resolve(false);
    }
    const formName = String(meta.formName || meta.form_name || "").trim().slice(0, 200);
    const formId = String(meta.formId || meta.form_id || '').trim().slice(0,128);
    const formClasses = String(meta.formClasses || meta.form_classes || '').trim().slice(0,512);
    const url = pageUrl(meta.pageUrl || meta.page_url || location.href);
    if (excluded({formId,formClasses,formName,pageUrl:url})) return Promise.resolve(false);
    const entries = Object.entries(fields);
    if (entries.some(([key]) => payment.test(key))) return Promise.resolve(false);
    const cleaned = entries.filter(([key, value]) => allowedFields.has(key.trim().toLowerCase())
      && !SENSITIVE_NAME.test(key) && !/(?:\d[ -]?){13,19}/.test(String(value)));
    if (!cleaned.length) return Promise.resolve(false);
    const fp = JSON.stringify([formId || url, formName, meta.submissionId, cleaned]);
    if (!shouldSendFingerprint(fp)) return Promise.resolve(false);

    const state = consent();
    const payload = {
      site: siteId,
      source_type: meta.sourceType || "form",
      form_name: formName,
      form_id: formId,
      form_classes: formClasses,
      submission_id: meta.submissionId || '',
      page_url: url,
      fields: Object.fromEntries(cleaned),
      challenge_passed: state.challengePassed ?? null,
    };
    if (attribution() || telemetry()) payload.lead_key = state.leadKey || "";
    if (attribution()) {
      Object.assign(payload, getUtm(), { client_id: getClientId(), yclid: getYclid() });
      try { payload.referrer = new URL(document.referrer).origin + '/'; } catch (_) {}
    }
    if (telemetry() && sessionMeta) payload.visitor = collectVisitorTelemetry();
    return transmitLead(payload).then(ok => {
      if (!ok) recentFingerprints.delete(fp);
      return ok;
    });
  };

  const sendFromForm = (form, snapshot = null) => {
    if (!form || !isLeadForm(form)) return false;
    pendingSnapshots.delete(form);
    const fields = snapshot && Object.keys(snapshot.fields || {}).length ? snapshot.fields : extractFormFields(form);
    if (!Object.keys(fields).length) return false;
    sendLead(fields, { ...(snapshot?.meta || identity(form)), sourceType: "form" });
    return true;
  };

  // Snapshot before the CMS can reset inputs. A native form fires formdata after submit completes.
  document.addEventListener("submit", event => {
    const form = event.target;
    pendingSnapshots.delete(form);
    if (!isLeadForm(form)) return;
    const snapshot = {fields: extractFormFields(form), meta: identity(form), event};
    pendingSnapshots.set(form, snapshot);
    if (typeof FormDataEvent === 'undefined') setTimeout(() => sendNative(form), 0);
  }, true);

  function sendNative(form) {
    const snapshot = pendingSnapshots.get(form);
    if (!snapshot || snapshot.event.defaultPrevented || snapshot.event.eventPhase) return;
    if (['wpcf7-form','t-form','elementor-form'].some(name => form.classList?.contains(name))) return;
    sendFromForm(form, snapshot);
  }
  document.addEventListener('formdata', event => sendNative(event.target), true);

  // CMS-specific confirmed success hooks (Tilda, Contact Form 7, Elementor).
  document.addEventListener("wpcf7mailsent", event => {
    const form = event.target && event.target.tagName === "FORM" ? event.target : (event.target && event.target.querySelector ? event.target.querySelector("form") : null);
    if (form) sendFromForm(form, pendingSnapshots.get(form));
  });

  document.addEventListener("tildaform:aftersuccess", event => {
    const form = event.target && event.target.tagName === "FORM" ? event.target : (event.detail && event.detail.form);
    if (form) sendFromForm(form, pendingSnapshots.get(form));
  });

  const confirmed = event => {
    const form = event.target;
    if (form?.tagName === 'FORM') sendFromForm(form, pendingSnapshots.get(form));
  };
  document.addEventListener('submit_success', confirmed);
  const bindElementor = () => {
    if (window.jQuery?.fn?.on) window.jQuery(document).on('submit_success', 'form.elementor-form', confirmed);
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bindElementor, {once:true});
  else bindElementor();

  function applyPermissions() {
    if (telemetry()) {
      if (!sessionMeta) {
        pageLoadedAt = Date.now();
        sessionMeta = initSession();
      }
    } else {
      sessionMeta = null;
      cachedGpu = null;
      for (const key of Object.keys(behavior)) behavior[key] = 0;
      try { sessionStorage.removeItem(SESSION_KEY); } catch (_) {}
    }
    if (attribution()) {
      captureAttribution();
      refreshClientId();
      setTimeout(refreshClientId, 1500);
      setTimeout(refreshClientId, 4000);
    } else {
      cachedClientId = '';
      for (const key of [YCLID_KEY, UTM_KEY]) try { localStorage.removeItem(key); } catch (_) {}
      if (['denied','withdrawn'].includes(consent().decision)) writeCookie('clickshot_yclid', '', -1);
    }
  }
  window.addEventListener('clickshot:consent', applyPermissions);
  if (!cfg.consent_required) applyPermissions();
  else window.ClickShotConsent?.ready?.then(applyPermissions);

  // Manual API for custom non-<form> widgets / SPA flows.
  window.ClickShotMetrika = window.ClickShotMetrika || {};
  window.ClickShotMetrika.lead = (fields, meta = {}) => {
    return sendLead(fields, { ...(meta || {}), sourceType: "manual" });
  };
})();
