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
  const TTL_MS = 90 * 24 * 60 * 60 * 1000;
  const UTM_NAMES = ["utm_source", "utm_medium", "utm_campaign", "utm_content", "utm_term"];

  let cachedClientId = "";
  const recentFingerprints = new Map();
  const pendingSnapshots = new WeakMap();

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
        writeCookie("clickshot_yclid", yclid, 90);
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
    const ymYclid = readCookie("_ym_yclid") || readCookie("clickshot_yclid");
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
    const cookieCid = readCookie("_ym_uid");
    if (cookieCid && /^[0-9A-Za-z_.-]{4,128}$/.test(cookieCid)) {
      cachedClientId = cookieCid;
    }
    const counterId = Number(cfg.ym_counter || 0);
    if (counterId > 0 && typeof window.ym === "function") {
      try {
        window.ym(counterId, "getClientID", cid => {
          if (cid && /^[0-9A-Za-z_.-]{4,128}$/.test(String(cid))) {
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

  const SENSITIVE_NAME = /(?:passw|pwd|cvv|cvc|card_?num|cc[_-]|csrf|_token|nonce|recaptcha|hcaptcha|turnstile|_wpcf7|tildaspec|wpforms\[token\]|elementor_form_id|form_build_id|form_token)/i;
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
    if (form.id) return `#${form.id}`.slice(0, 200);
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
      if (rawName && SENSITIVE_NAME.test(rawName)) continue;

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
      const label = (fieldLabel(el, form) || rawName || "Поле").slice(0, 120);
      if (Object.prototype.hasOwnProperty.call(fields, label)) {
        if (Array.isArray(fields[label])) fields[label].push(value);
        else fields[label] = [fields[label], value];
      } else {
        fields[label] = value;
      }
    }
    return fields;
  };

  const isLeadForm = form => {
    if (!form || form.tagName !== "FORM") return false;
    if (form.querySelector('input[type="password"]')) return false;
    if (matchesList(form, cfg.ignore_selectors)) return false;
    if (matchesList(form, cfg.capture_selectors)) return true;

    const role = (form.getAttribute("role") || "").toLowerCase();
    const idClass = `${form.id || ""} ${typeof form.className === "string" ? form.className : ""}`.toLowerCase();
    const hasContactInput = !!form.querySelector('input[type="tel"], input[type="email"], input[name*="phone" i], input[name*="tel" i], input[name*="mail" i], input[name*="name" i], textarea');

    if (role === "search" || form.querySelector('input[type="search"]')) {
      return hasContactInput;
    }
    if (/(?:\bsearch\b|search-form|filter-form|\blogin\b|\bsignin\b|\bauth\b)/.test(idClass) && !hasContactInput) {
      return false;
    }
    const method = (form.getAttribute("method") || "get").toLowerCase();
    if (method === "get" && !hasContactInput && !form.action) {
      return false;
    }
    return true;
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
      if (navigator.sendBeacon && navigator.sendBeacon(endpoint, new Blob([body], { type: "application/json" }))) {
        return Promise.resolve(true);
      }
    } catch (_) {}
    try {
      return fetch(endpoint, {
        method: "POST",
        mode: "cors",
        credentials: "omit",
        referrerPolicy: "no-referrer",
        keepalive: true,
        headers: { "Content-Type": "application/json" },
        body,
      }).then(r => r.ok).catch(() => false);
    } catch (_) {
      return Promise.resolve(false);
    }
  };

  const sendLead = (fields, meta = {}) => {
    if (!fields || typeof fields !== "object" || Object.keys(fields).length === 0) {
      return Promise.resolve(false);
    }
    const formName = String(meta.formName || meta.form_name || "").trim().slice(0, 200);
    const pageUrl = String(meta.pageUrl || meta.page_url || location.href).slice(0, 2048);
    const fp = `${formName}|${JSON.stringify(fields)}`;
    if (!shouldSendFingerprint(fp)) return Promise.resolve(false);

    const payload = {
      site: siteId,
      source_type: meta.sourceType || "form",
      form_name: formName,
      page_url: pageUrl,
      referrer: document.referrer ? String(document.referrer).slice(0, 1024) : "",
      client_id: getClientId(),
      yclid: getYclid(),
      fields,
      ...getUtm(),
    };
    return transmitLead(payload);
  };

  const sendFromForm = (form, snapshot = null) => {
    if (!form || !isLeadForm(form)) return false;
    const fields = snapshot && Object.keys(snapshot.fields || {}).length ? snapshot.fields : extractFormFields(form);
    if (!Object.keys(fields).length) return false;
    const formName = (snapshot && snapshot.formName) || detectFormName(form);
    sendLead(fields, { formName, sourceType: "form" });
    return true;
  };

  // Capture form values before AJAX handlers can reset inputs.
  document.addEventListener("submit", event => {
    const form = event.target;
    if (!isLeadForm(form)) return;
    pendingSnapshots.set(form, {
      fields: extractFormFields(form),
      formName: detectFormName(form),
      ts: Date.now(),
    });
  }, true);

  document.addEventListener("submit", event => {
    const form = event.target;
    if (!isLeadForm(form)) return;
    if (typeof form.checkValidity === "function" && !form.checkValidity()) return;

    const snapshot = pendingSnapshots.get(form) || {
      fields: extractFormFields(form),
      formName: detectFormName(form),
      ts: Date.now(),
    };
    if (!Object.keys(snapshot.fields).length) return;

    // Native CMS adapters fire dedicated success events; let them confirm delivery first.
    const isCf7 = form.classList && form.classList.contains("wpcf7-form");
    const isTilda = form.classList && form.classList.contains("t-form");
    if (isCf7 || isTilda) return;

    if (!event.defaultPrevented) {
      sendFromForm(form, snapshot);
      return;
    }

    // AJAX form: wait briefly so client-side validators can mark invalid fields before sending.
    setTimeout(() => {
      if (form.querySelector('[aria-invalid="true"], .is-invalid, .wpcf7-not-valid, .t-input-error:not(:empty)')) {
        return;
      }
      sendFromForm(form, snapshot);
    }, 180);
  }, false);

  // CMS-specific confirmed success hooks (Tilda, Contact Form 7, Elementor).
  document.addEventListener("wpcf7mailsent", event => {
    const form = event.target && event.target.tagName === "FORM" ? event.target : (event.target && event.target.querySelector ? event.target.querySelector("form") : null);
    if (form) sendFromForm(form, pendingSnapshots.get(form));
  });

  document.addEventListener("tildaform:aftersuccess", event => {
    const form = event.target && event.target.tagName === "FORM" ? event.target : (event.detail && event.detail.form);
    if (form) sendFromForm(form, pendingSnapshots.get(form));
  });

  document.addEventListener("submit_success", event => {
    const form = event.target && event.target.tagName === "FORM" ? event.target : null;
    if (form) sendFromForm(form, pendingSnapshots.get(form));
  });

  captureAttribution();
  refreshClientId();
  setTimeout(refreshClientId, 1500);
  setTimeout(refreshClientId, 4000);

  // Manual API for custom non-<form> widgets / SPA flows.
  window.ClickShotMetrika = window.ClickShotMetrika || {};
  window.ClickShotMetrika.lead = (fields, meta = {}) => {
    return sendLead(fields, { ...(meta || {}), sourceType: "manual" });
  };
})();
