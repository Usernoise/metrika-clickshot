(() => {
  "use strict";
  const script = document.currentScript;
  if (!script) return;
  try {
    const scriptUrl = new URL(script.src, location.href);
    const siteId = script.dataset.id || scriptUrl.searchParams.get("id") || "";
    if (!/^[a-zA-Z0-9_-]{2,64}$/.test(siteId)) return;
    const endpoint = `${scriptUrl.origin}/api/hit.php`;
    const bootstrap = window.__clickShotBootstrap;
    let collection = bootstrap && bootstrap.site === siteId ? bootstrap.collection : null;
    const consentEnabled = !!(bootstrap && bootstrap.site === siteId && bootstrap.slide_cookie?.enabled);
    const strictPreconsent = consentEnabled && bootstrap.slide_cookie.strict_preconsent !== false;
    const memory = new Map();
    const useMemory = () => strictPreconsent && !window.ClickShotConsent?.getState().analytics;
    const analyticsStorage = {
      getItem(key) {
        if (!useMemory()) try { return sessionStorage.getItem(key); } catch (_) {}
        return memory.get(key) ?? null;
      },
      setItem(key, value) {
        memory.set(key, value);
        if (!useMemory()) try { sessionStorage.setItem(key, value); } catch (_) {}
      },
    };
    let configRequest;
    let firstWrite;
    const inFlightGoals = new Set();
    const getCollection = () => {
      if (collection) return Promise.resolve(collection);
      if (!configRequest) {
        configRequest = fetch(`${scriptUrl.origin}/api/config.php?site=${encodeURIComponent(siteId)}`,
          {mode: "cors", credentials: "omit", cache: "no-store", referrerPolicy:"no-referrer"})
          .then(async response => {
            const data = await response.json();
            if (!response.ok || !data.collection) return null;
            collection = data.collection;
            return collection;
          }).catch(() => null);
      }
      return configRequest;
    };
    const post = async (payload, confirm = false) => {
      const body = JSON.stringify(payload);
      try {
        if (!confirm && !consentEnabled && navigator.sendBeacon && navigator.sendBeacon(endpoint, new Blob([body], {type: "application/json"}))) {
          return true; // Queued by the browser; not a server delivery receipt.
        }
      } catch (_) {}
      try {
        const response = await fetch(endpoint, {method: "POST", mode: "cors", credentials: "omit",
          referrerPolicy: "no-referrer", keepalive: true,
          signal: typeof AbortSignal !== 'undefined' && AbortSignal.timeout ? AbortSignal.timeout(10000) : undefined, headers: {"Content-Type": "application/json"}, body});
        return response.ok;
      } catch (_) { return false; }
    };
    if (navigator.webdriver && !window.__clickShotAllowWebdriver
      && !["localhost", "127.0.0.1"].includes(location.hostname || "")) return;
    const VISIT_TIMEOUT_MS = 30 * 60 * 1000;
    const ENGAGED_AFTER_MS = 15000;
    const storagePrefix = `clickshot-metrika:${siteId}:`;
    // Holds the last activity time; the legacy value "1" means an open visit.
    const visitKey = `${storagePrefix}started`;
    const visitDayKey = storagePrefix + 'day';
    const visitDay = () => {
      try { return new Intl.DateTimeFormat('sv-SE', {timeZone:bootstrap.timezone}).format(new Date()); }
      catch (_) { return undefined; }
    };
    const engagedKey = `${storagePrefix}engaged`;
    const goalPrefix = `${storagePrefix}event:`;
    const isNewVisit = key => {
      try {
        const raw = analyticsStorage.getItem(key);
        if (raw === "1") return false;
        return key !== visitKey || !(Date.now() - Number(raw) <= VISIT_TIMEOUT_MS);
      } catch (_) { return true; }
    };
    // Goal and engagement markers belong to one visit, so goal conversion and
    // bounces are counted per visit rather than per tab session.
    const resetVisitState = () => {
      const reset = key => key === engagedKey || key?.startsWith(goalPrefix);
      for (const key of memory.keys()) if (reset(key)) memory.delete(key);
      if (!useMemory()) try {
        for (let i = sessionStorage.length - 1; i >= 0; i--) {
          const key = sessionStorage.key(i);
          if (reset(key)) sessionStorage.removeItem(key);
        }
      } catch (_) {}
    };
    // The visit's first pageview counts a bounce on the server; the first later
    // activity cancels it. The in-flight flag keeps concurrent pageviews, goals
    // and the engagement timer from cancelling it twice; the marker is stored
    // only once a report has been queued.
    let engagementInFlight = false;
    const claimEngagement = () => {
      if (engagementInFlight) return false;
      try {
        if (analyticsStorage.getItem(engagedKey) === "1") return false;
      } catch (_) { return false; }
      return engagementInFlight = true;
    };
    const settleEngagement = queued => {
      engagementInFlight = false;
      if (queued) try { analyticsStorage.setItem(engagedKey, "1"); } catch (_) {}
    };
    const safePath = value => {
      const parts = String(value || '/').split('/');
      return parts.map((raw, index) => {
        let part = raw;
        try { for (let i=0;i<3;i++) { const decoded=decodeURIComponent(part); if(decoded===part) break; part=decoded; } }
        catch (_) { return ':id'; }
        if (/[\\/%@\u0000-\u001f]/.test(part) || /\d{5,}/.test(part)
          || /^[a-f0-9]{8}-[a-f0-9-]{27}$/i.test(part)
          || (/^[A-Za-z0-9_-]{24,}$/.test(part) && (/[\d_]/.test(part) || !part.includes('-')))
          || (/^\+?[\d ().-]{10,}$/.test(part) && part.replace(/\D/g, '').length >= 10)
          || /^(?:token|reset-password|access-token|email|phone)$/i.test(parts[index-1] || '')) return ':id';
        return part;
      }).join('/').slice(0,500);
    };
    const safeReferrer = () => {
      try { const url = new URL(document.referrer); return /^https?:$/.test(url.protocol) ? url.origin + '/' : ''; }
      catch (_) { return ''; }
    };
    const utmParams = href => {
      const utm = {};
      try {
        const params = new URL(href).searchParams;
        for (const name of ["utm_source", "utm_medium", "utm_campaign"]) {
          const value = (params.get(name) || "").trim();
          if (/^[a-zA-Z0-9_.-]{1,64}$/.test(value)) utm[name] = value;
        }
      } catch (_) {}
      return utm;
    };
    // ClickShot aggregates, including banner goals, are independent of Yandex consent.
    const send = async (name = "") => {
      const {pathname, href} = location;
      if (consentEnabled) await window.ClickShotConsent?.ready;
      const settings = await getCollection();
      if (!settings) return false;
      // A second view may only cancel a bounce after its first view was committed.
      while (firstWrite) await firstWrite;
      const key = name ? goalPrefix + name : visitKey;
      const newVisit = !!settings.visits && isNewVisit(key) && !inFlightGoals.has(key);
      if (newVisit && name) inFlightGoals.add(key);
      if (newVisit && !name) resetVisitState();
      const startedOn = !name && newVisit ? visitDay() : null;
      const serviceGoal = /^(cookie_consent_|slider_challenge_)/.test(name);
      const engaged = !!settings.visits && !serviceGoal && !isNewVisit(visitKey) && claimEngagement();
      const payload = {site: siteId, newVisit};
      if (name) payload.event = name;
      else {
        if (settings.pages) payload.path = safePath(pathname);
        if (settings.referrers) Object.assign(payload, utmParams(href));
      }
      if (engaged) {
        payload.engaged = true;
        payload.visitDay = analyticsStorage.getItem(visitDayKey);
      }
      if (settings.referrers) payload.referrer = safeReferrer();
      const starting = newVisit && !name;
      const request = post(payload, starting);
      if (starting) firstWrite = request;
      const queued = await request;
      if (starting) firstWrite = null;
      if (settings.visits && queued) {
        analyticsStorage.setItem(key, name ? "1" : String(Date.now()));
        if (startedOn) analyticsStorage.setItem(visitDayKey, startedOn);
      }
      if (engaged) settleEngagement(queued);
      if (newVisit && name) inFlightGoals.delete(key);
      return queued;
    };
    let counterStarted = false;
    window.ClickShotMetrika = window.ClickShotMetrika || {};
    window.ClickShotMetrika.goal = name => {
      if (typeof name !== "string" || !/^[a-z][a-z0-9_]{1,63}$/.test(name)) return Promise.resolve(false);
      if (!counterStarted) {
        (window.__clickShotPendingGoals = window.__clickShotPendingGoals || []).push(name);
        return Promise.resolve(true);
      }
      return send(name).catch(() => false);
    };
    if (consentEnabled) window.addEventListener('clickshot:consent', event => {
      if (event.detail.analytics) {
        if (memory.has(visitKey)) {
          const saved = [...memory];
          resetVisitState();
          for (const [key, value] of saved) analyticsStorage.setItem(key, value);
        }
        return;
      }
      if (!['denied','withdrawn'].includes(event.detail.decision)) return;
      try {
        Object.keys(sessionStorage).filter(key => key.startsWith(storagePrefix)).forEach(key => sessionStorage.removeItem(key));
      } catch (_) {}
    });
    let engagedTimer = null;
    const scheduleEngagement = () => {
      if (typeof setTimeout !== "function") return;
      clearTimeout(engagedTimer);
      engagedTimer = setTimeout(async () => {
        const settings = await getCollection();
        if (!settings || !settings.visits) return;
        if (document.visibilityState === "hidden") {
          // Time in a background tab is not engagement; wait for the user to return.
          document.addEventListener("visibilitychange", scheduleEngagement, {once: true});
          return;
        }
        // A ping without newVisit is the server's signal for engagement only.
        if (firstWrite) await firstWrite;
        if (!isNewVisit(visitKey) && claimEngagement()) {
          settleEngagement(await post({site: siteId, engaged: true, visitDay: analyticsStorage.getItem(visitDayKey)}));
        }
      }, ENGAGED_AFTER_MS);
    };

    // One pageview per distinct path: the initial load and SPA route changes.
    let trackedPath = null;
    const trackPageview = () => {
      const path = location.pathname || "/";
      if (path === trackedPath) return;
      trackedPath = path;
      send().catch(() => {});
      scheduleEngagement();
    };
    // Goals queued before load go after the pageview, so they cannot report
    // engagement ahead of the visit that they belong to.
    const start = () => {
      counterStarted = true;
      trackPageview();
      (window.__clickShotPendingGoals || []).splice(0, 100).forEach(name => window.ClickShotMetrika.goal(name));
    };
    start();
    try {
      for (const method of ["pushState", "replaceState"]) {
        const original = history[method];
        if (typeof original !== "function") continue;
        history[method] = function (...args) {
          const result = original.apply(this, args);
          try { trackPageview(); } catch (_) {}
          return result;
        };
      }
      window.addEventListener("popstate", trackPageview);
    } catch (_) {}
  } catch (_) {}
})();
