const luxEscapeCoreHtml = (value) => String(value).replace(/[&<>"']/g, (char) => ({
  "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;",
}[char]));
document.addEventListener("change", (event) => {
  const select = event.target.closest('[data-product-format]');
  if (!select) return;
  const group = select.closest('[data-product-formats]');
  const option = select.selectedOptions[0];
  group.querySelector('[data-format-details]').textContent = option.dataset.details;
  const title = select.closest('article')?.querySelector('#lux-product-title, #lux-reader-title')?.textContent.trim() || '';
  const links = [select.closest('article')?.querySelector('.lux-product-purchase .lux-product-quote-link')].filter(Boolean);
  links.forEach((quote) => {
    const url = new URL(quote.href);
    url.search = '';
    const params = new URLSearchParams(url.hash.slice(1));
    params.set('product', `${quote.dataset.productQuote || title} · ${option.textContent.trim()}`);
    params.set('format', option.textContent.trim());
    params.delete('inquiry');
    url.hash = 'inquiry&' + params.toString();
    quote.href = url.href;
  });
});

const luxIsMobile = matchMedia("(max-width: 640px)").matches;
const luxSaveData = navigator.connection?.saveData || /(^|-)2g$/.test(navigator.connection?.effectiveType || "");
// A prefetched public response is used once, within thirty seconds, never across pages.
const luxNearbyImagePending = () => [...document.images].some(image => {
  const rect = image.getBoundingClientRect();
  return !image.complete && image.getAttribute('src') && rect.width > 0 && rect.bottom > -100 && rect.top < innerHeight + 350;
});
const luxContentPrefetch = new Map();
window.luxFetchContent = (url, options = {}) => {
  const key = String(url);
  const entry = luxContentPrefetch.get(key);
  luxContentPrefetch.delete(key);
  if (!entry || entry.expires <= Date.now()) return window.luxFetchProduct(url, options);
  // A click can consume a warm-up before its failure has evicted the cache entry.
  return entry.request.then(response => !response || response.status >= 500 ? window.luxFetchProduct(url, options) : response);
};
const luxPrefetchContent = (url) => {
  if (luxSaveData || !url || luxContentPrefetch.has(url)) return;
  const request = fetch(url, {cache: "no-store", priority: "low"}).catch(() => null);
  const entry = {request, expires: Date.now() + 30000};
  luxContentPrefetch.set(url, entry);
  request.then(response => { if (!response?.ok && luxContentPrefetch.get(url) === entry) luxContentPrefetch.delete(url); });
  setTimeout(() => { if (luxContentPrefetch.get(url) === entry) luxContentPrefetch.delete(url); }, 30000);
};
// Read product bodies only when opened. A grid can otherwise issue many PHP
// requests while the visitor is still scrolling past unopened products.
window.luxFetchProduct = async (url, options) => {
  const delays = [350, 1000];
  for (let attempt = 0; ; attempt++) {
    options.signal?.throwIfAborted();
    const response = await fetch(url, options);
    if (response.status !== 500 || attempt === delays.length) return response;
    await new Promise(resolve => setTimeout(resolve, delays[attempt]));
  }
};
const luxContentTriggerSelector = '[data-reader-open], [data-reader-related], [data-event-open], [data-news-open]';
const luxContentTriggerUrl = (trigger) => {
  if (!trigger || !window.LUXUREAT_WP_CONTENT) return '';
  const data = trigger.dataset;
  const id = data.newsOpen || data.eventOpen || data.readerOpen || data.readerRelated;
  if (!/^[a-z0-9-]+$/.test(id || '')) return '';
  const kind = data.newsOpen ? 'news' : data.eventOpen ? 'event' : /-academy-/.test(id) ? 'blog' : /-recipe-/.test(id) ? 'recipe' : 'story';
  const lang = document.documentElement.lang.startsWith('zh') ? 'zh' : 'en';
  return `${window.LUXUREAT_WP_CONTENT}${kind}/${lang}/${id}`;
};
['pointerover', 'focusin', 'touchstart'].forEach(type => document.addEventListener(type, event => {
  luxPrefetchContent(luxContentTriggerUrl(event.target.closest?.(luxContentTriggerSelector)));
}, {passive: true}));
if (!luxSaveData && 'IntersectionObserver' in window) {
  let active = 0;
  const queue = new Map();
  const drain = () => {
    if (active >= (luxIsMobile ? 1 : 2) || !queue.size) return;
    if (luxIsMobile && luxNearbyImagePending()) return;
    const [url, trigger] = queue.entries().next().value;
    queue.delete(url);
    const rect = trigger.getBoundingClientRect();
    if (!trigger.isConnected || rect.bottom < -350 || rect.top > innerHeight + 350) { drain(); return; }
    active++;
    luxPrefetchContent(url);
    Promise.resolve(luxContentPrefetch.get(url)?.request).finally(() => { active--; drain(); });
    drain();
  };
  if (luxIsMobile) ['load', 'error'].forEach(type => document.addEventListener(type, event => {
    if (event.target.tagName === 'IMG') drain();
  }, true));
  const observer = new IntersectionObserver(entries => {
    entries.forEach(({target, isIntersecting}) => {
      const url = luxContentTriggerUrl(target);
      if (!url) return;
      if (isIntersecting) { queue.set(url, target); observer.unobserve(target); }
      else queue.delete(url);
    });
    drain();
  }, {rootMargin: '350px'});
  const observe = (root) => {
    if (root.matches?.(luxContentTriggerSelector)) observer.observe(root);
    root.querySelectorAll(luxContentTriggerSelector).forEach(trigger => observer.observe(trigger));
  };
  if (document.readyState === 'complete') observe(document);
  else addEventListener('load', () => observe(document), {once:true});
  new MutationObserver(records => records.forEach(({addedNodes}) => addedNodes.forEach(node => {
    if (document.readyState === 'complete' && node instanceof Element) observe(node);
  }))).observe(document.body, {childList:true, subtree:true});
}

const luxCoreUrl = new URL(document.currentScript.src);
const luxImageSource = (source, thumbnail = false) => {
  if ((!luxIsMobile && !luxSaveData && !thumbnail) || !source) return source;
  try {
    const url = new URL(source, document.baseURI);
    const marker = url.pathname.indexOf("/assets/");
    const variant = marker < 0 ? null : window.LUXUREAT_IMAGE_VARIANTS?.[url.pathname.slice(marker + 8)];
    if (!variant) return source;
    const mobile = new URL(`../${variant}`, luxCoreUrl);
    mobile.search = url.search;
    return mobile.href;
  } catch { return source; }
};
window.luxImageSource = luxImageSource;
window.luxResponsiveData = (value) => {
  if (typeof value === "string") return luxImageSource(value);
  if (Array.isArray(value)) return value.map(window.luxResponsiveData);
  if (value && typeof value === "object") {
    Object.entries(value).forEach(([key, item]) => { value[key] = window.luxResponsiveData(item); });
  }
  return value;
};

const luxDelayedAnalytics = document.querySelector("template[data-lux-analytics-scripts]");
const luxCookieConsentKey = "luxureat_cookie_consent";
const luxCookieConsentLifetime = 180 * 24 * 60 * 60;
const luxValidCookieConsents = new Set(["analytics", "necessary"]);
const luxSetCookieConsent = (value) => {
  if (!luxValidCookieConsents.has(value)) return;
  const record = JSON.stringify({ value, expires: Date.now() + luxCookieConsentLifetime * 1000 });
  try { localStorage.setItem(luxCookieConsentKey, record); } catch { /* Storage may be disabled. */ }
  document.cookie = `${luxCookieConsentKey}=${encodeURIComponent(record)}; Max-Age=${luxCookieConsentLifetime}; Path=/; SameSite=Lax${location.protocol === "https:" ? "; Secure" : ""}`;
  document.documentElement.dataset.luxCookieConsent = value;
};
const luxGetCookieConsent = () => {
  const values = [];
  try { values.push(localStorage.getItem(luxCookieConsentKey)); } catch { /* Storage may be disabled. */ }
  values.push(document.cookie.split(/;\s*/).find((item) => item.startsWith(`${luxCookieConsentKey}=`))?.slice(luxCookieConsentKey.length + 1));
  for (const raw of values) {
    if (luxValidCookieConsents.has(raw)) { luxSetCookieConsent(raw); return raw; }
    try {
      const record = JSON.parse(decodeURIComponent(raw));
      if (luxValidCookieConsents.has(record?.value) && Number.isFinite(record.expires) && record.expires > Date.now()) return record.value;
    } catch { /* Ignore malformed or unavailable storage. */ }
  }
  return null;
};
document.documentElement.dataset.luxCookieConsent = luxGetCookieConsent() || "unset";
let luxAnalyticsLoaded = false;
const loadAnalytics = () => {
  if (!luxDelayedAnalytics || luxAnalyticsLoaded || luxGetCookieConsent() !== "analytics") return;
  luxAnalyticsLoaded = true;
  for (const source of luxDelayedAnalytics.content.querySelectorAll("script")) {
    const script = document.createElement("script");
    for (const attribute of source.attributes) script.setAttribute(attribute.name, attribute.value);
    script.textContent = source.textContent;
    document.head.appendChild(script);
  }
  // Some Google tag integrations supply only the loader, without a queue or config.
  if (typeof window.gtag !== "function") {
    const source = luxDelayedAnalytics.content.querySelector('script[src]');
    const id = source && new URL(source.src).searchParams.get("id");
    if (id && /^(?:G|GT|AW)-[A-Z0-9]+$/.test(id)) {
      window.dataLayer ||= [];
      window.gtag = function () { window.dataLayer.push(arguments); };
      window.gtag("js", new Date());
      window.gtag("config", id, {page_location: location.origin + location.pathname});
    }
  }
};
window.luxTrack = (eventName, params = {}) => {
  if (luxGetCookieConsent() !== "analytics") return;
  try {
    loadAnalytics();
    if (typeof window.gtag === "function") window.gtag("event", eventName, params);
    else if (Array.isArray(window.dataLayer)) window.dataLayer.push({ event: eventName, ...params });
  } catch { /* Analytics must not interrupt navigation or enquiry submission. */ }
};
// Only keep coarse source categories in the consenting tab. Hand off a product
// only to the next matching form, never to an unrelated later page.
const luxInquiryAttribution = (() => {
  const key = "lux_inquiry_visit_v1";
  const sources = new Set(["baidu", "google", "wechat", "wechat_browser", "other_campaign", "other_referral", "direct_unknown"]);
  const placements = new Set(["product_page", "product_dialog", "related_products", "contact_page", "content", "navigation", "footer", "page"]);
  const productKey = (id) => typeof id === "string" && /^[a-z0-9][a-z0-9_-]{0,79}$/i.test(id) && !/^\d{7,}$/.test(id) ? id : "";
  const fromProduct = (path) => productKey(path?.match(/^\/(?:en\/)?product\/([^/]+)\/?$/)?.[1]);
  const path = location.pathname;
  let visit;
  const clear = () => {
    visit = null;
    try { sessionStorage.removeItem(key); } catch { /* Storage is optional. */ }
  };
  const save = (next) => {
    try { sessionStorage.setItem(key, JSON.stringify(next)); } catch { /* Keep this page usable. */ }
  };
  const resolve = () => {
    if (luxGetCookieConsent() !== "analytics") { clear(); return null; }
    const now = Date.now();
    if (visit && now - visit.time < 1800000) return visit;
    let previous, ref;
    try { previous = JSON.parse(sessionStorage.getItem(key)); } catch { /* No session data. */ }
    if (!previous || !sources.has(previous.source) || !(now >= previous.time && now - previous.time < 1800000)) previous = null;
    try { ref = new URL(document.referrer); } catch { /* Referrer unavailable. */ }
    const internal = ref?.origin === location.origin;
    const tag = new URLSearchParams(location.search).get("utm_source")?.trim().toLowerCase();
    const host = ref?.hostname || "";
    let source;
    if (tag) {
      source = /^(wechat|weixin|wx|weixin\.qq\.com|mp\.weixin\.qq\.com)$/.test(tag) ? "wechat"
        : /^(baidu|baidu\.com)$/.test(tag) ? "baidu"
        : /^(google|google\.com)$/.test(tag) ? "google" : "other_campaign";
    } else if (ref && !internal) {
      source = /(^|\.)baidu\.com$/.test(host) ? "baidu"
        : /(^|\.)google\.(?:com|[a-z]{2}|com?\.[a-z]{2})$/.test(host) ? "google"
        : /(^|\.)(weixin\.qq\.com|wechat\.com)$/.test(host) ? "wechat" : "other_referral";
    } else {
      source = previous?.source || (/MicroMessenger/i.test(window.navigator?.userAgent || "") ? "wechat_browser" : "direct_unknown");
    }
    visit = {source, time: now};
    const next = previous?.next;
    if (!tag && (!ref || internal) && next?.path === path && now - previous.time < 120000) {
      if (placements.has(next.placement)) visit.placement = next.placement;
      visit.product = productKey(next.product);
    }
    if (!visit.product && internal) visit.product = fromProduct(ref.pathname);
    save({source, time: now});
    return visit;
  };
  const current = () => {
    const v = resolve();
    if (!v) return {};
    return {inquiry_source: v.source, ...(v.product && {inquiry_product: v.product}), ...(v.placement && {cta_location: v.placement})};
  };
  const click = (link, url, placement) => {
    const v = resolve();
    if (!v) return {};
    const product = productKey(link.closest("[data-inquiry-product]")?.dataset.inquiryProduct)
      || fromProduct(path) || (link.matches(".lux-contact-b2b-cta") ? v.product : "");
    const params = {inquiry_source: v.source, ...(product && {inquiry_product: product})};
    if (url.pathname === path) {
      v.placement = placement;
      if (product) v.product = product;
    } else {
      save({source: v.source, time: Date.now(), next: {path: url.pathname, placement, product}});
    }
    return params;
  };
  resolve();
  const wechat = (id, placement) => {
    const visit = resolve();
    if (!visit) return {};
    const product = productKey(id) || fromProduct(path) || visit.product;
    return {inquiry_source: visit.source, cta_location: placement, page_language: document.documentElement.lang.startsWith("zh") ? "zh" : "en",
      ...(product && {inquiry_product: product})};
  };
  return {current, click, clear, wechat};
})();
window.luxInquiryContext = luxInquiryAttribution.current;
window.luxQuoteContext = (hash = location.hash) => {
  const params = new URLSearchParams(hash.slice(1));
  const sku = params.get("sku") || "";
  const format = (params.get("format") || "").trim();
  return {
    product_sku: /^[a-z0-9][a-z0-9._-]{0,79}$/i.test(sku) && !/^\d{7,}$/.test(sku) ? sku : "",
    // Never pass arbitrary fragment text or catalogue placeholders to GA.
    product_format: /^(?:\d{1,3}\s*[x×]\s*)?\d{1,5}(?:[.,]\d{1,3})?\s*(?:mg|kg|g|ml|l|oz|克|千克|公斤|毫升|升)$/i.test(format) ? format : "",
  };
};
// Observe intent before the editorial reader handles internal navigation.
document.addEventListener("click", (event) => {
  if (event.defaultPrevented || !event.isTrusted) return;
  const link = event.target.closest?.("a[href]");
  if (!link || link.hasAttribute("download") || link.closest("#wpadminbar, [hreflang], .lux-language-switch")) return;
  let url;
  try { url = new URL(link.href, location.origin); } catch { return; }
  if (url.origin !== location.origin) return;
  const path = url.pathname.replace(/^\/en\//, "/").replace(/\/$/, "");
  const quote = path === "/cooperation" && /^#inquiry(?:&|$)/.test(url.hash);
  const contact = path === "/contact" && (/^#(?:brand-consultation|product=)/.test(url.hash)
    || (!url.hash && !/^\/(?:en\/)?contact\/?$/.test(location.pathname)));
  if (!quote && !contact) return;
  const marked = link.dataset.quoteLocation;
  const placement = ["product_page", "product_dialog", "related_products"].includes(marked) ? marked
    : link.matches(".lux-contact-b2b-cta") ? "contact_page"
    : link.matches(".lux-context-link") ? "content"
    : link.closest("footer, .lux-footer") ? "footer"
    : link.closest("header, nav, .lux-header") ? "navigation" : "page";
  window.luxTrack(quote ? "quote_click" : "contact_click", {
    ...luxInquiryAttribution.click(link, url, placement),
    ...(quote ? window.luxQuoteContext(url.hash) : {}),
    inquiry_form: quote ? "b2b_quote" : "contact",
    cta_location: placement,
    page_language: document.documentElement.lang.startsWith("zh") ? "zh" : "en",
  });
}, {capture: true});
document.addEventListener("click", (event) => {
  const cta = event.target.closest?.("[data-lux-cta]");
  if (!cta) return;
  const params = {
    content_type: cta.dataset.luxCtaType || "content",
    item_id: cta.dataset.luxCtaId || "",
    link_url: cta.href || "",
    cta_location: cta.dataset.luxCtaLocation || "",
  };
  window.luxTrack("select_content", params);
  window.luxTrack("cta_click", params);
});
if (luxDelayedAnalytics) {
  const scheduleAnalytics = () => { if (!luxSaveData) setTimeout(loadAnalytics, luxIsMobile ? 15000 : 1000); };
  if (luxGetCookieConsent() === "analytics") {
    if (document.readyState === "complete") scheduleAnalytics();
    else addEventListener("load", scheduleAnalytics, { once: true });
    addEventListener("pointerdown", loadAnalytics, { once: true, passive: true });
    addEventListener("keydown", loadAnalytics, { once: true });
  }
}

const luxCopyIcon = `<svg class="lux-lucide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/></svg>`;
const luxCopyTimers = new WeakMap();
async function luxCopyText(button, status, value, failure) {
  if (!value || button.disabled) return false;
  clearTimeout(luxCopyTimers.get(status));
  status.textContent = "";
  button.disabled = true;
  try {
    try {
      await navigator.clipboard.writeText(value);
    } catch (error) {
      if (!document.execCommand) throw error;
      const field = document.createElement("textarea");
      field.value = value;
      field.style.cssText = "position:fixed;top:0;opacity:0";
      document.body.appendChild(field);
      try {
        field.select();
        if (!document.execCommand("copy")) throw error;
      } finally {
        field.remove();
        button.focus({ preventScroll: true });
      }
    }
    status.textContent = document.documentElement.lang.startsWith("zh") ? "已复制" : "Copied";
    luxCopyTimers.set(status, setTimeout(() => { status.textContent = ""; }, 2000));
    return true;
  } catch {
    status.textContent = failure;
    return false;
  } finally {
    button.disabled = false;
  }
}

// Enhance only WeChat contact blocks published by WordPress, never reader-share QR codes.
const luxWeChat = (() => {
  const zh = document.documentElement.lang.startsWith("zh");
  const button = (label, className) => {
    const node = document.createElement("button");
    node.type = "button";
    node.className = className;
    node.textContent = label;
    return node;
  };
  const measure = (event, placement, block) => {
    const product = block.closest("[data-inquiry-product]")?.dataset.inquiryProduct;
    window.luxTrack(event, luxInquiryAttribution.wechat(product, placement));
  };
  const enhance = (block, placement) => {
    const id = block.querySelector(".lux-wechat-copy b, .lux-footer-wechat-id-value");
    const qr = block.querySelector("img");
    if (block.querySelector(".lux-wx-copy, .lux-wx-zoom")) return;
    if (id?.textContent.trim()) {
      const row = document.createElement("span");
      row.className = "lux-wx-id";
      const copy = button("", "lux-wx-copy");
      copy.title = zh ? "复制微信号" : "Copy WeChat ID";
      copy.setAttribute("aria-label", copy.title);
      copy.innerHTML = luxCopyIcon;
      const status = document.createElement("small");
      status.className = "lux-wx-status";
      status.setAttribute("role", "status");
      copy.addEventListener("click", async () => {
        const failure = zh ? "请长按微信号或选中文字复制" : "Select or press and hold the ID to copy it.";
        if (await luxCopyText(copy, status, id.textContent.trim(), failure)) measure("wechat_id_copy", placement, block);
      });
      id.before(row);
      row.append(id, copy, status);
    }
    if (qr && !qr.closest("button, a") && !qr.classList.contains("lux-footer-qr")) {
      const zoom = button("", "lux-wx-zoom");
      const update = (large) => {
        block.classList.toggle("lux-wx-large", large);
        zoom.setAttribute("aria-expanded", String(large));
        zoom.setAttribute("aria-label", large ? (zh ? "收起二维码" : "Reduce QR code") : (zh ? "放大二维码" : "Enlarge QR code"));
      };
      update(false);
      qr.before(zoom);
      zoom.append(qr);
      zoom.addEventListener("click", () => {
        const large = zoom.getAttribute("aria-expanded") !== "true";
        update(large);
        if (large) measure("wechat_qr_expand", placement, block);
      });
    }
  };
  const init = () => {
    document.querySelectorAll(".lux-product-wechat").forEach(block =>
      enhance(block, block.closest("[data-inquiry-product]") ? "product_dialog" : "product_page"));
    document.querySelectorAll(".lux-quote-wechat").forEach(block => enhance(block, "quote_page"));
  };
  init();
  window.addEventListener("lux:product-rendered", init);
  const contact = document.querySelector("#brand-consultation [data-contact-form]:not(.lux-quote-form)");
  if (contact && document.querySelector('[data-footer-modal="wechat"]')) {
    const show = button(zh ? "通过微信咨询" : "Contact us on WeChat", "lux-wx-action lux-wx-contact");
    show.dataset.footerModal = "wechat";
    show.setAttribute("aria-haspopup", "dialog");
    contact.before(show);
  }
  return { opened(body, trigger) {
    const placement = trigger?.classList.contains("lux-wx-contact") ? "contact_page" : "footer";
    if (!body.querySelector(".lux-footer-wechat-id-value, .lux-footer-qr")) return;
    enhance(body, placement);
    measure("wechat_contact_open", placement, body);
  }};
})();

const luxEngagementUrl = new URL("engagement.js", luxCoreUrl);
luxEngagementUrl.searchParams.set("v", "wechat-contact1");
luxEngagementUrl.search = luxCoreUrl.search;
let luxEngagementLoading;
const loadLuxEngagement = () => luxEngagementLoading ||= new Promise((resolve) => {
  const script = document.createElement("script");
  script.src = luxEngagementUrl;
  script.onload = () => resolve(true);
  script.onerror = () => resolve(false);
  document.body.appendChild(script);
});
const luxEngagementSelector = "[data-footer-modal],[data-newsletter-form]";
["pointerover", "focusin"].forEach((type) => document.addEventListener(type, (event) => {
  if (event.target.closest?.(luxEngagementSelector)) loadLuxEngagement();
}, { passive: true }));
document.addEventListener("click", (event) => {
  const trigger = event.target.closest?.("[data-footer-modal]");
  if (!trigger || window.LuxEngagementReady) return;
  event.preventDefault();
  event.stopImmediatePropagation();
  loadLuxEngagement().then((ready) => { if (ready) trigger.click(); });
}, true);
document.addEventListener("submit", (event) => {
  if (!event.target.matches("[data-newsletter-form]") || window.LuxEngagementReady) return;
  event.preventDefault();
  event.stopImmediatePropagation();
  const form = event.target;
  loadLuxEngagement().then((ready) => { if (ready) form.requestSubmit(); });
}, true);
(() => {
  const isEn = document.documentElement.lang.toLowerCase().startsWith("en");
  const label = isEn ? "Cookie preferences" : "Cookie 设置";
  const banner = document.createElement("section");
  banner.className = "lux-cookie-banner";
  banner.setAttribute("role", "region");
  banner.setAttribute("aria-label", label);
  banner.hidden = true;
  banner.innerHTML = window.LUXUREAT_SHARED?.cookieHtml || "";
  document.body.appendChild(banner);

  document.addEventListener("click", (event) => {
    const choice = event.target.closest("[data-cookie-choice]")?.dataset.cookieChoice;
    if (!choice) return;
    luxSetCookieConsent(choice);
    banner.hidden = true;
    if (choice === "analytics") {
      luxInquiryAttribution.current();
      loadAnalytics();
    } else {
      luxInquiryAttribution.clear();
      if (luxAnalyticsLoaded) location.reload();
    }
  });
  banner.hidden = Boolean(luxGetCookieConsent());
})();

const luxLazyBackgrounds = document.querySelectorAll("[data-lux-bg], [data-lux-home-bg]");
const luxBackgroundSource = (element, key) => {
  const mobile = (matchMedia('(max-width: 767px)').matches || luxSaveData) && element.dataset[`${key}Mobile`];
  if (mobile) return mobile;
  const candidates = (element.dataset[`${key}Srcset`] || '').split(',').map(candidate => {
    const match = candidate.trim().match(/^(\S+)\s+(\d+)w$/);
    return match ? {url:match[1], width:Number(match[2])} : null;
  }).filter(Boolean).sort((a,b) => a.width-b.width);
  const rect = element.getBoundingClientRect();
  const width = Math.max(rect.width, rect.height * (Number(element.dataset[`${key}Ratio`]) || 0)) * (window.devicePixelRatio || 1);
  return candidates.find(candidate => candidate.width >= width)?.url || candidates.at(-1)?.url || element.dataset[key];
};
const loadLuxBackground = (element) => {
  if (element.dataset.luxHomeBg) {
    const source = luxBackgroundSource(element, 'luxHomeBg');
    element.style.setProperty("--lux-home-bg", `url("${new URL(luxImageSource(source), document.baseURI).href}")`);
    delete element.dataset.luxHomeBg;
    return;
  }
  const source = luxBackgroundSource(element, 'luxBg');
  element.style.backgroundImage = `url("${luxImageSource(source, element.getBoundingClientRect().width <= 720)}")`;
  delete element.dataset.luxBg;
};

const backgroundObserver = "IntersectionObserver" in window ? new IntersectionObserver((entries, observer) => {
    entries.filter(({ isIntersecting }) => isIntersecting).forEach(({ target }) => {
      loadLuxBackground(target);
      observer.unobserve(target);
    });
  }, { rootMargin: luxIsMobile ? "500px" : "400px" }) : null;
const observeLuxBackground = element => {
  if (element.matches(".cooperation-banner")) return loadLuxBackground(element);
  return backgroundObserver ? backgroundObserver.observe(element) : loadLuxBackground(element);
};
luxLazyBackgrounds.forEach(observeLuxBackground);
new MutationObserver(records => records.forEach(({addedNodes, removedNodes}) => {
    addedNodes.forEach(node => {
      if (!(node instanceof Element)) return;
      if (node.matches('[data-lux-bg], [data-lux-home-bg]')) observeLuxBackground(node);
      node.querySelectorAll('[data-lux-bg], [data-lux-home-bg]').forEach(observeLuxBackground);
    });
    removedNodes.forEach(node => {
      if (!(node instanceof Element)) return;
      [node, ...node.querySelectorAll('[data-lux-bg], [data-lux-home-bg]')].forEach(element => backgroundObserver?.unobserve(element));
    });
  })).observe(document.body, {childList:true, subtree:true});

if (luxIsMobile) {
  document.querySelectorAll("img[data-lux-mobile-src]").forEach((image) => {
    if (image.dataset.luxSrc) image.dataset.luxSrc = image.dataset.luxMobileSrc;
    else if (!image.srcset && !image.closest("picture")) image.src = image.dataset.luxMobileSrc;
    delete image.dataset.luxMobileSrc;
  });
}
const luxLazyImages = document.querySelectorAll("img[data-lux-src]");
const loadLuxImage = (image) => {
  image.loading = "eager";
  image.src = image.dataset.luxSrc;
  delete image.dataset.luxSrc;
};
if ("IntersectionObserver" in window) {
  const imageObserver = new IntersectionObserver((entries, observer) => {
    entries.filter(({ isIntersecting }) => isIntersecting).forEach(({ target }) => {
      loadLuxImage(target);
      observer.unobserve(target);
    });
  }, { rootMargin: luxIsMobile ? "600px 0px" : "1200px 0px" });
  luxLazyImages.forEach((image) => imageObserver.observe(image));
} else {
  luxLazyImages.forEach(loadLuxImage);
}

// Start native lazy images before they enter the viewport so fast scrolling never outruns the network.
const luxNativeLazyImages = 'img[loading="lazy"]:not([data-lux-src])';
if ("IntersectionObserver" in window) {
  const sizeImage = image => {
    const width = Math.ceil(image.getBoundingClientRect().width);
    if (width > 0 && image.srcset) image.sizes = `${image.loading === "lazy" ? "auto, " : ""}${width}px`;
  };
  const imageSizes = "ResizeObserver" in window ? new ResizeObserver(entries => entries.forEach(({target}) => sizeImage(target))) : null;
  const nativeImageObserver = new IntersectionObserver((entries, observer) => {
    entries.filter(({ isIntersecting }) => isIntersecting).forEach(({ target }) => {
      sizeImage(target);
      if (target.sizes?.startsWith("auto,")) target.sizes = target.sizes.replace(/^auto,\s*/, "");
      target.loading = "eager";
      observer.unobserve(target);
    });
  }, { rootMargin: luxIsMobile ? "300px 0px" : "1000px 0px" });
  const observeImages = root => {
    const images = [...root.querySelectorAll(luxNativeLazyImages)];
    if (root.matches?.(luxNativeLazyImages)) images.push(root);
    images.forEach(image => {
      sizeImage(image);
      imageSizes?.observe(image);
      nativeImageObserver.observe(image);
    });
  };
  observeImages(document);
  new MutationObserver(records => records.forEach(({addedNodes, removedNodes}) => {
    addedNodes.forEach(node => { if (node instanceof Element) observeImages(node); });
    removedNodes.forEach(node => {
      if (!(node instanceof Element)) return;
      [node, ...node.querySelectorAll('img')].forEach(image => { nativeImageObserver.unobserve(image); imageSizes?.unobserve(image); });
    });
  })).observe(document.body, {childList:true, subtree:true});
}

window.luxReaderLoadError = (trigger) => {
  if (trigger.nextElementSibling?.classList.contains('lux-reader-load-error')) return;
  const message = document.createElement('span');
  message.className = 'lux-reader-load-error';
  message.setAttribute('role', 'alert');
  message.textContent = document.documentElement.lang.startsWith('zh') ? '加载失败，请再次点击重试。' : 'Unable to load. Please click again to retry.';
  trigger.after(message);
};

const luxDeferredScripts = document.querySelector("[data-lux-deferred-scripts]");
if (luxDeferredScripts) {
  const coreUrl = new URL(document.currentScript.src);
  const deferredUrl = (path) => {
    const url = new URL(path, coreUrl);
    url.search = coreUrl.search;
    return url.href;
  };
  const loadCatalog = async (kind) => {
    const endpoint = window.LUXUREAT_SHARED?.catalogEndpoint;
    if (!endpoint) throw new Error("Missing WordPress catalog endpoint");
    const response = await fetch(`${endpoint}${kind}`, {cache: "no-store", credentials: "same-origin"});
    if (!response.ok) throw new Error("WordPress catalog unavailable");
    const value = await response.json();
    const [globalName, field] = {products: ["LUXUREAT_PRODUCT_DATA", "products"], journal: ["LUXUREAT_ARTICLE_DATA", "articles"], events: ["LUXUREAT_EVENT_DATA", "events"]}[kind];
    if (!value || typeof value !== "object" || !value[field] || typeof value[field] !== "object" || Array.isArray(value[field]) !== (kind === "events")) throw new Error("Invalid WordPress catalog");
    window[globalName] = value;
  };
  const runtimes = ["journal.js", "products.js"].map(deferredUrl);
  let loaded = false;
  let loading;
  let eventLoading;
  const scriptRequests = new Map();
  const loadScript = (src) => {
    if (scriptRequests.has(src)) return scriptRequests.get(src);
    const request = new Promise((resolve, reject) => {
      const script = document.createElement("script");
      script.src = src;
      script.onload = resolve;
      script.onerror = (error) => { scriptRequests.delete(src); reject(error); };
      document.body.append(script);
    });
    scriptRequests.set(src, request);
    return request;
  };
  const loadHomeEvents = () => eventLoading ||= loadCatalog("events")
    .then(() => loadScript(deferredUrl("event-utils.js")))
    .then(() => loadScript(deferredUrl("events.js")))
    .catch((error) => { eventLoading = null; throw error; });
  const loadDeferredScripts = () => {
    if (loading) return loading;
    loading = Promise.all([loadHomeEvents(), loadCatalog("products"), loadCatalog("journal")])
      .then(() => loadScript(deferredUrl("reader-share.js")))
      .then(() => Promise.all(runtimes.map(loadScript)))
      .then(() => loadScript(deferredUrl("product-compare.js")))
      .then(() => {
        loaded = true;
        return true;
      })
      .catch(() => { loading = null; return false; });
    return loading;
  };
  if (!luxSaveData && "IntersectionObserver" in window) {
    const readerObserver = new IntersectionObserver((entries, observer) => {
      if (!entries.some(({ isIntersecting }) => isIntersecting)) return;
      observer.disconnect();
      loadDeferredScripts();
    }, { rootMargin: "600px" });
    document.querySelectorAll("[data-reader-open]").forEach((trigger) => readerObserver.observe(trigger));
  }
  loadHomeEvents().catch(() => {});
  document.addEventListener("click", (event) => {
    const trigger = event.target.closest?.("[data-reader-open]");
    if (!trigger || loaded) return;
    if (trigger.nextElementSibling?.classList.contains("lux-reader-load-error")) trigger.nextElementSibling.remove();
    event.preventDefault();
    event.stopImmediatePropagation();
    loadDeferredScripts()?.then((ready) => {
      if (ready) trigger.click();
      else window.luxReaderLoadError(trigger);
    });
  }, true);
}

document.querySelectorAll("#selected-products > .grid > .group").forEach((card) => {
  const productLink = card.querySelector("[data-product-open], [data-series-link]");
  if (!productLink) return;
  card.setAttribute("role", "link");
  card.tabIndex = 0;
  card.addEventListener("click", (event) => {
    if (event.target.closest("a, button")) return;
    productLink.click();
  });
  card.addEventListener("keydown", (event) => {
    if (event.key !== "Enter") return;
    event.preventDefault();
    productLink.click();
  });
});

document.querySelectorAll("[data-content-search]").forEach((input) => {
  const items = [...document.querySelectorAll(input.dataset.contentSearch || "")];
  input.addEventListener("input", () => {
    const term = input.value.trim().toLocaleLowerCase(document.documentElement.lang || "en");
    items.forEach((item) => {
      item.hidden = Boolean(term) && !item.textContent.toLocaleLowerCase(document.documentElement.lang || "en").includes(term);
    });
  });
});

const loadLuxVideoPoster = (video) => {
  if (!video.dataset.luxPoster) return;
  video.poster = luxBackgroundSource(video, 'luxPoster');
  delete video.dataset.luxPoster;
};
const luxPosterObserver = "IntersectionObserver" in window ? new IntersectionObserver((entries, observer) => {
  entries.filter(entry => entry.isIntersecting).forEach(({target}) => {
    loadLuxVideoPoster(target);
    if (!target.getAttribute('poster') && (!luxIsMobile || !luxNearbyImagePending())) {
      target.preload = 'metadata';
      loadLuxVideo(target);
    }
    observer.unobserve(target);
  });
}, {rootMargin:"800px 0px"}) : null;

const prepareLuxVideo = (video) => {
  video.controls = false;
  video.removeAttribute("controls");
  // Scripted playback avoids iOS adding a low-power autoplay control over decorative videos.
  video.dataset.luxAutoplay = "";
  video.autoplay = false;
  video.removeAttribute("autoplay");
  video.muted = true;
  video.defaultMuted = true;
  video.playsInline = true;
  video.setAttribute("playsinline", "");
  video.setAttribute("webkit-playsinline", "");
  video.disablePictureInPicture = true;
  video.disableRemotePlayback = true;
  video.setAttribute("x-webkit-airplay", "deny");
  video.setAttribute("controlslist", "nodownload nofullscreen noremoteplayback");
};
const startLuxVideo = (video) => {
  if (!video.isConnected || video.dataset.luxVideoVisible !== "true") return;
  prepareLuxVideo(video);
  if (video.dataset.luxPlayPending) return;
  video.dataset.luxPlayPending = "true";
  Promise.resolve(video.play()).then(() => {
    delete video.dataset.luxPlayPending;
    delete video.dataset.luxPlayBlocked;
  }).catch(() => {
    delete video.dataset.luxPlayPending;
    video.dataset.luxPlayBlocked = "true";
  });
};
const luxVideoObserver = "IntersectionObserver" in window
  ? new IntersectionObserver((entries) => entries.forEach(({ target, isIntersecting }) => {
    if (isIntersecting) {
      target.dataset.luxVideoVisible = "true";
      loadLuxVideoPoster(target);
      loadLuxVideo(target);
      target.preload = "auto";
      startLuxVideo(target);
    } else {
      delete target.dataset.luxVideoVisible;
      target.pause();
    }
  }), { threshold: .01 })
  : null;
const loadLuxVideo = (video) => {
  let changed = false;
  [video, ...video.querySelectorAll("source[data-src]")].forEach((source) => {
    if (!source.dataset.src) return;
    source.src = source.dataset.src;
    delete source.dataset.src;
    changed = true;
  });
  if (changed) video.load();
};
const initLuxVideo = (video) => {
  if (video.dataset.luxVideoReady) return;
  video.dataset.luxVideoReady = "true";
  prepareLuxVideo(video);
  if (luxPosterObserver) luxPosterObserver.observe(video);
  else loadLuxVideoPoster(video);
  video.addEventListener("loadeddata", () => startLuxVideo(video), { once: true });
  video.addEventListener("canplay", () => startLuxVideo(video), { once: true });
  if (video.matches(".lux-hero-video")) {
    const startHero = () => {
      prepareLuxVideo(video);
      video.dataset.luxVideoVisible = "true";
      loadLuxVideo(video);
      video.preload = "auto";
      startLuxVideo(video);
    };
    if (luxIsMobile || document.readyState === "complete") startHero();
    else addEventListener("load", startHero, { once: true });
  } else if (!luxVideoObserver) {
    video.dataset.luxVideoVisible = "true";
    loadLuxVideo(video);
    video.preload = "auto";
    startLuxVideo(video);
  } else {
    luxVideoObserver.observe(video);
  }
};
const luxAutoplaySelector = "video[autoplay], video[data-lux-autoplay]";
document.querySelectorAll(luxAutoplaySelector).forEach(initLuxVideo);
addEventListener("pageshow", () => document.querySelectorAll(`${luxAutoplaySelector}[data-lux-video-visible]`).forEach(startLuxVideo));
document.addEventListener("visibilitychange", () => {
  if (!document.hidden) document.querySelectorAll(`${luxAutoplaySelector}[data-lux-video-visible]`).forEach(startLuxVideo);
});
new MutationObserver((records) => records.forEach(({ addedNodes, removedNodes }) => {
  addedNodes.forEach((node) => {
    if (!(node instanceof Element)) return;
    if (node.matches(luxAutoplaySelector)) initLuxVideo(node);
    node.querySelectorAll?.(luxAutoplaySelector).forEach(initLuxVideo);
  });
  removedNodes.forEach(node => {
    if (!(node instanceof Element)) return;
    [node, ...node.querySelectorAll(luxAutoplaySelector)].forEach(video => { luxPosterObserver?.unobserve(video); luxVideoObserver?.unobserve(video); });
  });
})).observe(document.body, { childList: true, subtree: true });
addEventListener("pointerdown", () => {
  document.querySelectorAll(`${luxAutoplaySelector}[data-lux-play-blocked]`).forEach(startLuxVideo);
}, { passive: true });

document.querySelectorAll(".lux-home-market-system").forEach((section) => {
  if (!("IntersectionObserver" in window)) {
    section.classList.add("is-media-ready");
    return;
  }
  const observer = new IntersectionObserver(([entry]) => {
    if (!entry.isIntersecting) return;
    section.classList.add("is-media-ready");
    observer.disconnect();
  }, { rootMargin: "400px" });
  observer.observe(section);
});

const initLuxMobileParallax = () => {
  const targets = [...document.querySelectorAll(".bg-fixed, .lux-partnership-parallax, .lux-vision-parallax, .cooperation-banner, .lux-market-banner")];
  if (!targets.length) return;
  const mobile = matchMedia("(max-width: 960px), (hover: none), (pointer: coarse)");
  const reduced = matchMedia("(prefers-reduced-motion: reduce)");
  let layers = [];
  let frame = 0;
  const update = () => {
    frame = 0;
    const height = document.documentElement.clientHeight;
    layers.forEach(({ target, layer }) => {
      const bounds = target.getBoundingClientRect();
      if (bounds.bottom <= 0 || bounds.top >= height) return;
      const offset = Math.max(-72, Math.min(72, (height / 2 - bounds.top - bounds.height / 2) * .18));
      layer.style.transform = `translateY(${offset.toFixed(2)}px)`;
    });
  };
  const schedule = () => {
    if (layers.length && !frame) frame = requestAnimationFrame(update);
  };
  const sync = () => {
    cancelAnimationFrame(frame);
    frame = 0;
    layers.forEach(({ target, layer }) => { target.classList.remove("lux-mobile-parallax"); layer.remove(); });
    layers = [];
    if (!mobile.matches || reduced.matches) return;
    layers = targets.map(target => {
      const layer = document.createElement("div");
      layer.className = "lux-mobile-parallax-layer";
      layer.setAttribute("aria-hidden", "true");
      target.classList.add("lux-mobile-parallax");
      target.prepend(layer);
      return { target, layer };
    });
    schedule();
  };
  window.addEventListener("scroll", schedule, { passive: true });
  window.addEventListener("resize", schedule, { passive: true });
  mobile.addEventListener("change", sync);
  reduced.addEventListener("change", sync);
  sync();
};

const initLuxScrollReveal = (root = document) => {
  if (!("IntersectionObserver" in window) || matchMedia("(prefers-reduced-motion: reduce)").matches) return;

  // Timeline steps and portrait choreography keep their existing animation system.
  const legacy = root.querySelectorAll(".lux-vision-page .timeline > li, .lux-vision-page .vision-intro-rounds figure");
  if (legacy.length) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(({ target, isIntersecting }) => target.classList.toggle("is-in-view", isIntersecting));
    }, { rootMargin: "0px", threshold: 0 });
    legacy.forEach((element) => {
      if (element.classList.contains("lux-scroll-reveal")) return;
      element.classList.add("lux-scroll-reveal");
      observer.observe(element);
    });
  }

  const panels = ".lux-reader-body, .lux-product-body, .lux-footer-modal-body.is-legal";
  const areas = `main, ${panels}, body > section, body > header:not(.lux-header)`;
  const textAreas = `${areas}, .lux-home-partnership-continuum, .lux-home-global-reach`;
  const componentUI = [
    "[hidden]", "form", "[popover]", "[role=status]", "[role=alert]", ".lux-reader-loading",
    ".leaflet-container", "[data-map]", "iframe", "img", "video",
    ".lux-header", ".lux-footer", ".lux-newsletter", ".lux-chat-greeting",
    ".timeline", ".lux-home-timeline", ".vision-intro-rounds", ".lux-academy-sidebar", ".lux-gallery-stage",
    ".lux-flip-orbit", ".lux-new-filmstrip", ".lux-cert-quote-slides", "[data-chef-carousel]",
    ".lux-product-gallery", ".lux-product-storage-gallery", ".lux-product-purchase",
  ].join(",");
  const protectedUI = [componentUI, "nav", "button:not([data-reader-related], [data-reader-archive-item])", "[role=button]:not(.lux-market-feature)", "[role=tablist]", "table"].join(",");
  // A label and its value, or a comparison table, enter as a single reading unit.
  const groups = [
    "dl > div", ".lux-recipe-details > div", ".lux-product-specs > div", ".lux-reader-table-wrap",
    ".lux-product-summary-table", ".lux-reader-meta-grid", ".lux-event-card-copy", ".lux-recipe-library-copy",
    ".lux-home-why-metrics > div", ".lux-home-exhibition-card > span", ".lux-reader-archive-copy",
    ".lux-home-partnership-process summary", ".lux-vision-page .tc-faq > details", ".lux-vision-page .principle-grid > div",
    ".lux-event-reader-index [data-event-open] > span", ".lux-brand-news-event-link > span:not([aria-hidden])",
  ].join(", ");
  const textSelector = [
    "h1", "h2", "h3", "h4", "h5", "h6", "p", "blockquote", "li", "dt", "dd", "figcaption", "address", "pre",
    ".lux-reader-aside > span", ".lux-event-reader-lead > span", ".lux-event-reader-copy > aside",
    ".lux-product-summary > span", ".lux-product-price", ".lux-product-registration-line", ".lux-product-recent-card > strong",
    ".lux-brand-news-source", ".lux-cert-partnership-notes article > strong", "[data-caviar-item] h2 + span",
    "[data-reader-related] > strong", "[data-reader-related] > span:not(.lux-reader-related-media)",
    ".lux-new-copy > span", ".lux-new-about-copy > span", ".lux-ms-card-label", ".lux-catalogue-pages",
    ".lux-cert-partnership-notes article > span", ".lux-home-testimonial-role", ".lux-legal-paragraph",
  ].join(", ");
  const height = document.documentElement.clientHeight;
  const previousHeight = new WeakMap();
  const revealEntries = (entries) => {
    // Separate the page, each open reader and media so a background image or a
    // hidden page cannot consume the first paragraph's place in the sequence.
    const batches = new Map();
    entries.forEach((entry) => {
      const { target, isIntersecting, boundingClientRect, rootBounds, intersectionRect } = entry;
      const media = target.classList.contains("is-section-media");
      if (isIntersecting && !target.classList.contains("is-section-visible")) {
        const scope = media ? null : target.closest(panels) || document;
        if (!batches.has(scope)) batches.set(scope, []);
        batches.get(scope).push(entry);
      }
      if (!media && intersectionRect) {
        const visible = intersectionRect.height;
        // Only soften a departing edge. Tall paragraphs stay opaque throughout reading.
        const leaving = isIntersecting && visible < previousHeight.get(target) &&
          visible < Math.min(32, boundingClientRect.height * .5);
        target.classList.toggle("is-section-leaving", leaving);
        previousHeight.set(target, visible);
      }
      if (!isIntersecting) {
        target.style.setProperty("--lux-reveal-delay", "0ms");
        target.classList.remove("is-section-restored");
      }
      target.classList.toggle("is-section-above", !isIntersecting && boundingClientRect.bottom <= (rootBounds?.top ?? 0));
      target.classList.toggle("is-section-visible", isIntersecting);
    });
    batches.forEach((batch, scope) => {
      batch.sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top || a.boundingClientRect.left - b.boundingClientRect.left);
      const step = Math.min(75, 300 / Math.max(1, batch.length - 1));
      batch.forEach(({ target }, index) => {
        const delay = scope === null ? Math.min(index, 3) * 90 : Math.round(index * step);
        target.style.setProperty("--lux-reveal-delay", `${delay}ms`);
      });
    });
  };
  // The viewport observer already clips against each nested scrolling panel.
  const observer = new IntersectionObserver(revealEntries, { rootMargin: "0px", threshold: [0, .05, .1, .2, .3, .45, .6, 1] });
  const prepare = (element, bounds) => {
    element.classList.remove("fade-in-up", "reveal-on-scroll");
    element.classList.add("lux-section-motion");
    if (bounds) element.classList.toggle("is-section-visible", !!bounds.width && !!bounds.height && bounds.top < height && bounds.bottom > 0);
    observer.observe(element);
  };
  const observeContent = (area) => {
    const selector = `${groups}, ${textSelector}, .fade-in-up, .reveal-on-scroll`;
    const nodes = [...(area.matches?.(selector) ? [area] : []), ...area.querySelectorAll(selector)];
    const pending = [];
    nodes.forEach((element) => {
      if (element.closest(protectedUI) || element.matches(".opacity-0") || !element.closest(textAreas) ||
          element.closest(".lux-section-motion")) return;
      element.classList.remove("fade-in-up", "reveal-on-scroll");
      const group = element.matches(groups);
      if (!group && (!element.matches(textSelector) || element.querySelector(textSelector) ||
          element.querySelector(componentUI) || element.closest(groups))) return;
      const computed = getComputedStyle(element);
      if (computed.display === "contents" || ["sticky", "fixed"].includes(computed.position) || computed.backgroundAttachment?.includes("fixed")) return;
      // Back navigation restores scrollTop before the mutation observer runs.
      pending.push({element, restored: element.closest(panels)?.scrollTop > 0});
    });
    pending.forEach(({element, restored}) => {
      if (element.closest(".lux-section-motion")) return;
      if (restored) element.classList.add("is-section-restored", "is-section-visible");
      prepare(element);
    });
  };
  (root === document ? root.querySelectorAll(textAreas) : [root]).forEach(observeContent);
  const protectedMedia = [
    "[hidden]", "[aria-hidden=true]", "nav", ".lux-header", ".lux-footer", ".lux-newsletter",
    ".timeline", ".lux-home-timeline", ".vision-intro-rounds", ".lux-gallery-stage", ".lux-flip-orbit", ".lux-service-bento",
    ".lux-home-service-card", ".tc-media", ".tc-contact", ".lux-advantage-item", ".lux-new-filmstrip", ".lux-cert-network-story",
    ".lux-home-exhibition-card",
    "[data-about-story]", "[data-chef-carousel]", "[data-exhibition-map]",
    ".lux-product-gallery", ".lux-product-thumb", ".lux-product-storage-gallery", ".lux-product-image-lightbox", ".lux-partnership-lightbox",
    "#sourcing-export", "#market-entry", ".cooperation-banner", ".lux-vision-parallax",
  ].join(",");
  let mediaIndex = 0;
  const observeMedia = (scope) => {
    const media = scope.matches?.("img, video") ? [scope] : scope.querySelectorAll("img, video");
    media.forEach((element) => {
      if (element.classList.contains("lux-section-motion") || element.closest(protectedMedia) ||
          !element.closest(areas)) return;
      const bounds = element.getBoundingClientRect();
      if (element.closest(".lux-section-motion")) return;
      element.classList.add("is-section-media");
      if (["absolute", "fixed"].includes(getComputedStyle(element).position)) element.classList.add("is-section-backdrop");
      element.style.setProperty("--lux-media-offset", `${mediaIndex++ % 2 ? 18 : -18}px`);
      prepare(element, bounds);
    });
  };
  observeMedia(root);
  if (root === document) new MutationObserver((records) => {
    records.forEach(record => {
      if (record.type === "attributes" && !record.target.hidden) {
        observeContent(record.target);
        observeMedia(record.target);
      } else record.addedNodes.forEach(node => {
        if (node.nodeType !== 1) return;
        observeContent(node);
        observeMedia(node);
      });
    });
  }).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ["hidden"] });
};

document.querySelectorAll("[data-cert-quote-carousel]").forEach((carousel) => {
  const quotes = [...carousel.querySelectorAll("[data-cert-quote]")];
  const story = carousel.closest(".lux-cert-network-story");
  story?.querySelectorAll(".lux-cert-quote-nav").forEach((nav, index) => { nav.hidden = index > 0; });
  const images = [...(story?.querySelectorAll("[data-cert-quote-image]") || [])];
  const footers = [...carousel.querySelectorAll("[data-cert-quote-footer]")];
  const status = story?.querySelector("[data-cert-quote-status]");
  const count = Math.max(quotes.length, images.length, footers.length);
  if (count < 2) return;
  let index = 0;
  let timer;
  const show = (next) => {
    index = (next + count) % count;
    quotes.forEach((quote, quoteIndex) => {
      const active = quoteIndex === index % quotes.length;
      quote.hidden = !active;
      quote.classList.toggle("is-active", active);
    });
    images.forEach((image, imageIndex) => image.classList.toggle("is-active", imageIndex === index));
    if (images[index]) story?.style.setProperty("--lux-cert-quote-background", `url("${images[index].currentSrc || images[index].src}")`);
    footers.forEach((footer, footerIndex) => {
      const active = footerIndex === index % footers.length;
      footer.hidden = !active;
      footer.classList.toggle("is-active", active);
    });
    if (status) status.textContent = `${index + 1} / ${count}`;
  };
  const stop = () => window.clearInterval(timer);
  const start = () => {
    stop();
    if (!matchMedia("(prefers-reduced-motion: reduce), (max-width: 767px)").matches) timer = window.setInterval(() => show(index + 1), 4000);
  };
  story?.querySelectorAll("[data-cert-quote-prev]").forEach((button) => button.addEventListener("click", () => { show(index - 1); start(); }));
  story?.querySelectorAll("[data-cert-quote-next]").forEach((button) => button.addEventListener("click", () => { show(index + 1); start(); }));
  carousel.addEventListener("mouseenter", stop);
  carousel.addEventListener("mouseleave", start);
  carousel.addEventListener("focusin", stop);
  carousel.addEventListener("focusout", (event) => {
    if (!carousel.contains(event.relatedTarget)) start();
  });
  document.addEventListener("visibilitychange", () => document.hidden ? stop() : start());
  show(0);
  start();
});

document.querySelectorAll("[data-cert-media-carousel]").forEach((carousel) => {
  const slides = [...carousel.querySelectorAll("[data-cert-media-slide]")];
  carousel.querySelectorAll(".lux-cert-media-nav").forEach((nav, index) => { nav.hidden = index > 0; });
  if (slides.length < 2) return;
  let index = 0;
  let timer;
  let visible = false;
  const syncVideo = () => slides.forEach((slide, slideIndex) => {
    if (!(slide instanceof HTMLVideoElement)) return;
    if (visible && !document.hidden && slideIndex === index) {
      slide.preload = "auto";
      slide.play().catch(() => {});
    } else slide.pause();
  });
  const show = (next) => {
    index = (next + slides.length) % slides.length;
    slides.forEach((slide, slideIndex) => {
      const active = slideIndex === index;
      slide.classList.toggle("is-active", active);
      slide.setAttribute("aria-hidden", String(!active));
    });
    syncVideo();
  };
  const stop = () => window.clearInterval(timer);
  const start = () => {
    stop();
    if (visible && !(slides[index] instanceof HTMLVideoElement) && !matchMedia("(prefers-reduced-motion: reduce), (max-width: 767px)").matches) timer = window.setInterval(() => show(index + 1), 4000);
  };
  carousel.querySelector("[data-cert-media-prev]")?.addEventListener("click", (event) => {
    event.stopPropagation();
    show(index - 1);
    start();
  });
  carousel.querySelector("[data-cert-media-next]")?.addEventListener("click", (event) => {
    event.stopPropagation();
    show(index + 1);
    start();
  });
  carousel.addEventListener("mouseenter", stop);
  carousel.addEventListener("mouseleave", start);
  carousel.addEventListener("focusin", stop);
  carousel.addEventListener("focusout", (event) => {
    if (!carousel.contains(event.relatedTarget)) start();
  });
  slides.filter((slide) => slide instanceof HTMLVideoElement).forEach((video) => video.addEventListener("ended", () => {
    if (video !== slides[index]) return;
    show(index + 1);
    start();
  }));
  if ("IntersectionObserver" in window) new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    syncVideo();
    if (visible) start();
    else stop();
  }, { threshold: .15 }).observe(carousel);
  else visible = true;
  document.addEventListener("visibilitychange", () => {
    syncVideo();
    if (document.hidden) stop();
    else start();
  });
  show(0);
  start();
});

document.querySelectorAll("[data-home-timeline]").forEach((timeline) => {
  const steps = [...timeline.querySelectorAll("[data-timeline-step]")];
  const images = [...timeline.querySelectorAll("[data-timeline-image]")];
  const activate = (index) => {
    steps.forEach((step, stepIndex) => step.classList.toggle("is-active", stepIndex === index));
    images.forEach((image, imageIndex) => image.classList.toggle("is-active", imageIndex === index));
  };
  if ("IntersectionObserver" in window) {
    const observer = new IntersectionObserver((entries) => {
      const active = entries.filter(({ isIntersecting }) => isIntersecting).sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0];
      if (active) activate(Number(active.target.dataset.timelineIndex) || 0);
    }, { rootMargin: "-28% 0px -38%", threshold: [0, .25, .5, .75] });
    steps.forEach((step) => observer.observe(step));
  }
});

document.querySelectorAll("[data-count-up]").forEach((counter) => {
  const target = Number(counter.dataset.countUp) || 0;
  const suffix = counter.dataset.countSuffix || "";
  const showFinal = () => {
    counter.textContent = `${target}${suffix}`;
  };
  if (matchMedia("(prefers-reduced-motion: reduce)").matches) {
    showFinal();
    return;
  }
  const animate = () => {
    window.cancelAnimationFrame(frameId);
    const started = performance.now();
    const duration = 950;
    const frame = (now) => {
      const progress = Math.min(1, (now - started) / duration);
      const eased = 1 - (1 - progress) ** 3;
      counter.textContent = `${Math.round(target * eased)}${suffix}`;
      if (progress < 1) frameId = requestAnimationFrame(frame);
    };
    frameId = requestAnimationFrame(frame);
  };
  let frameId;
  if ("IntersectionObserver" in window) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(({ intersectionRatio }) => {
        if (intersectionRatio >= .35) animate();
      });
    }, { threshold: .35 });
    observer.observe(counter);
  } else {
    animate();
  }
});

const luxNav = document.querySelector(".lux-nav");
const luxMenu = document.querySelector(".lux-menu");

const luxNavigation = {
  zh: [
    ["index.html", "首页", [["甄选产品", "selected-products"], ["意式美食文化", "italian-food-culture"], ["我们的价值观", "market-system"], ["品牌历程", "brand-timeline"], ["中国合作伙伴", "china-partnership"], ["合作流程", "partnership-process"], ["可验证评价", "verified-reviews"]]],
    ["about-us.html", "关于我们", [["关于我们", "about-us"], ["品牌传承", "featured"], ["品牌承诺", "brand-promise"], ["时令随笔", "seasonal-notes"]]],
["product.html", "我们的产品", [["热门新品", "new.html"], ["全部分类", "product-catalogue"], ["鱼子酱", "?category=caviar#product-catalogue"], ["松露", "?category=truffle#product-catalogue"], ["风味糖浆", "?category=truffelixir#product-catalogue"], ["披萨", "?category=pizza#product-catalogue"], ["橄榄油", "?category=olive-oil#product-catalogue"], ["意大利面", "?category=pasta#product-catalogue"], ["意式手工冰淇淋", "?category=gelato#product-catalogue"], ["包装与配件", "?category=packaging#product-catalogue"]]],
    ["recipe.html", "食谱艺术", [["意式风味食谱", "italian-flavor-recipes"], ["橄榄油食谱", "olive-recipes"], ["松露食谱", "truffle-recipes"], ["健康轻食", "healthy-light-recipes"], ["适合中国家庭的意大利菜", "china-family-recipes"], ["食谱库", "recipe-library"]]],
    ["brand.html", "品牌新闻", [["展览活动", "recent-events"], ["展会地图", "exhibition-map"], ["新闻中心", "news-center"]]],
    ["gallery.html", "企业画廊", [["筛选素材", "gallery-filters"], ["全部影像", "gallery-results"]]],
    ["blog.html", "知识博客", [["探索意大利", "culture-academy"], ["鱼子酱学院", "caviar-academy"], ["橄榄油学院", "olive-academy"], ["塔塔料理", "tartare"], ["披萨学院", "pizza-academy"], ["松露学院", "truffle-academy"], ["意式手工冰淇淋", "gelato-academy"], ["营养与配料指南", "nutrition-guide"], ["意大利美食词典", "italian-food-dictionary"], ["生产者、工艺师与产地故事", "producers-stories"]]],
    ["certification.html", "品质认证", [["责任采购与全球合规", "responsible-trade"], ["全球品质体系", "quality-system"], ["认证体系", "certification-system"], ["品牌与行业合作", "award-proofs"], ["品质与认证", "certification-glossary"], ["合作图集", "partnership-gallery"]]],
    ["china-market-insights.html", "中国市场", [["市场概况", "market-overview"], ["城市与经济中心", "cities"], ["意中贸易", "italy-china-trade"], ["食品与饮料", "italian-food-beverage"], ["意大利葡萄酒", "italian-wine"], ["市场判断", "market-judgement"]]],
    ["import-export-services.html", "中国服务", [["产品目录", "catalogues"], ["进口中国", "import-into-china"], ["中国采购与出口", "sourcing-export"], ["中国市场落地", "market-entry"], ["品牌与数字化", "brand-digital"], ["商务拓展", "business-development"], ["为什么选择我们", "why-luxureat-china"], ["常见问题", "faq"]]],
    ["cooperation.html", "商务合作", [["国际市场定制", "private-label"], ["合作案例", "partnership-cases"], ["企业合作方案", "business-partnership"], ["中国经销合作", "china-partnership"], ["获取 B2B 报价", "inquiry"]]],
    ["contact.html", "联系我们", [["品牌咨询", "brand-consultation"], ["全球足迹", "global-footprint"]]],
  ],
  en: [
    ["index.html", "Home", [["Curated Selection", "selected-products"], ["Italian Food Culture", "italian-food-culture"], ["Our Values", "market-system"], ["Brand Journey", "brand-timeline"], ["China Partnership", "china-partnership"], ["Partnership Process", "partnership-process"], ["Verified Reviews", "verified-reviews"]]],
    ["about-us.html", "About Us", [["About Us", "about-us"], ["Brand Heritage", "featured"], ["Brand Promise", "brand-promise"], ["Seasonal Notes", "seasonal-notes"]]],
    ["product.html", "Our Products", [["New Arrivals", "new.html"], ["All Categories", "product-catalogue"], ["Caviar", "?category=caviar#product-catalogue"], ["Truffle", "?category=truffle#product-catalogue"], ["Flavoured Syrups", "?category=truffelixir#product-catalogue"], ["Pizza", "?category=pizza#product-catalogue"], ["Olive Oil", "?category=olive-oil#product-catalogue"], ["Italian Pasta", "?category=pasta#product-catalogue"], ["Italian Gelato", "?category=gelato#product-catalogue"], ["Packaging & Accessories", "?category=packaging#product-catalogue"]]],
    ["recipe.html", "Recipe Art", [["Italian Flavor Recipes", "italian-flavor-recipes"], ["Olive Oil Recipes", "olive-recipes"], ["Truffle Recipes", "truffle-recipes"], ["Healthy Light Meals", "healthy-light-recipes"], ["Italian Food for Chinese Homes", "china-family-recipes"], ["Recipe Library", "recipe-library"]]],
    ["brand.html", "Brand News", [["Exhibitions & Events", "recent-events"], ["Exhibition Map", "exhibition-map"], ["News Centre", "news-center"]]],
    ["gallery.html", "Gallery", [["Filters", "gallery-filters"], ["All Media", "gallery-results"]]],
    ["blog.html", "Blog", [["Explore Italy", "culture-academy"], ["Caviar Academy", "caviar-academy"], ["Olive Oil Academy", "olive-academy"], ["Tartare", "tartare"], ["Pizza Academy", "pizza-academy"], ["Truffle Academy", "truffle-academy"], ["Italian Gelato", "gelato-academy"], ["Nutrition & Ingredients", "nutrition-guide"], ["Italian Food Dictionary", "italian-food-dictionary"], ["Producers, Masters & Stories of Place", "producers-stories"]]],
    ["certification.html", "Certification", [["Responsible Trade", "responsible-trade"], ["Global Quality System", "quality-system"], ["Certification System", "certification-system"], ["Brand & Industry Partnerships", "award-proofs"], ["Quality & Certification", "certification-glossary"], ["Partnership Gallery", "partnership-gallery"]]],
    ["china-market-insights.html", "China Market", [["Market Overview", "market-overview"], ["Cities & Economic Centres", "cities"], ["Italy–China Trade", "italy-china-trade"], ["Food & Beverages", "italian-food-beverage"], ["Italian Wine", "italian-wine"], ["Market Assessment", "market-judgement"]]],
    ["import-export-services.html", "China Services", [["Product Catalogues", "catalogues"], ["Import into China", "import-into-china"], ["Sourcing & Export", "sourcing-export"], ["China Market Entry", "market-entry"], ["Brand & Digital", "brand-digital"], ["Business Development", "business-development"], ["Why LuxurEat China", "why-luxureat-china"], ["FAQ", "faq"]]],
    ["cooperation.html", "Cooperation", [["International Market Solutions", "private-label"], ["Partnership Cases", "partnership-cases"], ["Business Partnership Solutions", "business-partnership"], ["Distribution Partners", "china-partnership"], ["Request a B2B Quote", "inquiry"]]],
    ["contact.html", "Contact", [["Brand Consultation", "brand-consultation"], ["Global Presence", "global-footprint"]]],
  ],
};

const luxHeader = document.querySelector(".lux-header");
if (luxHeader) {
  luxHeader.classList.toggle("is-light-surface", Boolean(document.querySelector(".lux-article-page")));
  const syncHeaderSurface = () => luxHeader.classList.toggle("is-scrolled", window.scrollY > 1);
  if ("IntersectionObserver" in window) {
    const headerSentinel = document.createElement("span");
    headerSentinel.setAttribute("aria-hidden", "true");
    headerSentinel.style.cssText = "position:absolute;top:1px;width:1px;height:1px;pointer-events:none;opacity:0";
    document.body.prepend(headerSentinel);
    new IntersectionObserver(([entry]) => {
      luxHeader.classList.toggle("is-scrolled", !entry.isIntersecting || window.scrollY > 1);
    }).observe(headerSentinel);
  }
  window.addEventListener("scroll", syncHeaderSurface, { passive: true });
  window.addEventListener("pageshow", syncHeaderSurface);
  syncHeaderSurface();
}

if (luxNav && luxMenu) {
  const language = document.documentElement.lang?.startsWith("zh") ? "zh" : "en";
  const pathParts = location.pathname.split("/").filter(Boolean);
  const isStaticPage = location.pathname.endsWith(".html");
  const currentSlug = isStaticPage
    ? (pathParts[pathParts.length - 1] || "index.html").replace(/\.html$/, "")
    : (!pathParts.length || pathParts[pathParts.length - 1] === "en" ? "index" : pathParts[pathParts.length - 1]);
  const categoryPaths = window.LUXUREAT_CATEGORY_PATHS || {};
  const currentPage = Object.values(categoryPaths).includes(location.pathname) ? "product.html" : `${currentSlug}.html`;
  // Keep the server's published links and titles; only enrich known pages with submenus.
  const pageItems = Array.from(luxNav.querySelectorAll(":scope > a"), (link) => {
    const slug = new URL(link.href, location.href).pathname.split("/").filter(Boolean).pop();
    const href = `${!slug || slug === "en" || slug === "zh" ? "index" : slug.replace(/\.html$/, "")}.html`;
    let sections = luxNavigation[language].find(([page]) => page === href)?.[2] || [];
    if (link.dataset.luxNavSections !== undefined) {
      try {
        const nativeSections = JSON.parse(link.dataset.luxNavSections);
        sections = Array.isArray(nativeSections) ? nativeSections.filter((item) => Array.isArray(item) && typeof item[0] === "string" && item[0].trim() && typeof item[1] === "string" && /^[a-zA-Z][\w-]*$/.test(item[1])) : [];
      } catch { sections = []; }
    }
    return [href, link.textContent.trim(), sections];
  });
  const pageHref = (href, targetLanguage = language) => {
    if (isStaticPage) return targetLanguage === language ? href : `../${targetLanguage}/${href}`;
    const slug = href.replace(/\.html$/, "");
    if (targetLanguage === "zh") return slug === "index" ? "/" : `/${slug}/`;
    return slug === "index" ? "/en/" : `/en/${slug}/`;
  };

  luxNav.replaceChildren(...pageItems.map(([href, label, sections], itemIndex) => {
    const item = document.createElement("div");
    item.className = "lux-nav-item";

    const link = document.createElement("a");
    link.href = pageHref(href);
    link.textContent = label;
    link.classList.toggle("active", href === currentPage || (href === "product.html" && currentPage === "new.html"));
    item.appendChild(link);

    if (!sections.length) return item;

    const toggle = document.createElement("button");
    toggle.type = "button";
    toggle.className = "lux-nav-toggle";
    toggle.setAttribute("aria-expanded", "false");
    toggle.setAttribute("aria-controls", `lux-nav-flyout-${itemIndex}`);
    toggle.setAttribute("aria-label", language === "zh" ? `展开${label}子菜单` : `Expand ${label} submenu`);
    toggle.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
    item.appendChild(toggle);

    const flyout = document.createElement("div");
    flyout.className = "lux-nav-flyout";
    flyout.id = `lux-nav-flyout-${itemIndex}`;
    flyout.setAttribute("aria-label", `${label} sections`);
    sections.forEach((section, index) => {
      const [sectionLabel, targetIndex] = Array.isArray(section) ? section : [section, index + 1];
      const sectionLink = document.createElement("a");
      const sectionHash = typeof targetIndex === "number" ? `section-${targetIndex}` : targetIndex;
      sectionLink.href = sectionHash.endsWith(".html")
        ? pageHref(sectionHash)
        : sectionHash.startsWith("?") ? `${pageHref(href)}${sectionHash}` : `${pageHref(href)}#${sectionHash}`;
      if (sectionHash.startsWith("?category=")) {
        const key = new URL(sectionLink.href, location.href).searchParams.get("category");
        if (categoryPaths[key]) sectionLink.href = categoryPaths[key] + "#product-catalogue";
      }
      sectionLink.textContent = sectionLabel;
      flyout.appendChild(sectionLink);
    });
    item.appendChild(flyout);

    toggle.addEventListener("click", () => {
      const expanded = !item.classList.contains("is-expanded");
      luxNav.querySelectorAll(".lux-nav-item.is-expanded").forEach((node) => {
        node.classList.remove("is-expanded");
        node.querySelector(".lux-nav-toggle")?.setAttribute("aria-expanded", "false");
      });
      item.classList.toggle("is-expanded", expanded);
      toggle.setAttribute("aria-expanded", String(expanded));
    });
    return item;
  }));

  const footerNav = document.querySelector(".lux-footer nav");
  if (footerNav) {
    const publishedLinks = new Map(pageItems.map(([href, label]) => [new URL(pageHref(href), location.href).pathname, label]));
    footerNav.querySelectorAll("a[href]").forEach(link => {
      const path = new URL(link.href, location.href).pathname;
      if (!publishedLinks.has(path) && !link.hasAttribute('data-lux-native-page')) { link.remove(); return; }
      if (publishedLinks.has(path)) link.textContent = publishedLinks.get(path);
      const active = path === location.pathname || (path !== '/' && path !== '/en/' && location.pathname.startsWith(path));
      if (active) link.setAttribute("aria-current", "page");
      else link.removeAttribute("aria-current");
    });
  }

  const pairedPage = currentPage;
  const languageLinks = document.querySelectorAll(".lux-lang a");
  if (!Object.values(categoryPaths).includes(location.pathname) && languageLinks.length === 2 && (pageItems.some(([href]) => href === pairedPage) || pairedPage === "new.html")) {
    languageLinks[0].href = language === "zh" ? "#" : pageHref(pairedPage, "zh");
    languageLinks[1].href = language === "en" ? "#" : pageHref(pairedPage, "en");
  }

  if (pageItems.some(([href]) => href === currentPage) || currentPage === "new.html") {
    const headings = document.querySelectorAll("body > header:not(.lux-header) h1, body > section h1, body > section h2, main h1, main h2");
    headings.forEach((heading, index) => {
      heading.id ||= `section-${index + 1}`;
      heading.classList.add("lux-section-anchor");
    });
    if (location.hash.startsWith("#section-")) {
      requestAnimationFrame(() => document.querySelector(location.hash)?.scrollIntoView());
    }
  }

  let menuScrollY = 0;
  const setOpen = (open) => {
    if (open) {
      menuScrollY = window.scrollY;
      document.body.style.setProperty("--lux-menu-scroll-top", `-${menuScrollY}px`);
      document.body.classList.add("lux-menu-open");
    } else if (document.body.classList.contains("lux-menu-open")) {
      document.body.classList.remove("lux-menu-open");
      document.body.style.removeProperty("--lux-menu-scroll-top");
      window.scrollTo(0, menuScrollY);
    }
    luxNav.classList.toggle("open", open);
    luxHeader?.classList.toggle("is-menu-open", open);
    luxMenu.setAttribute("aria-expanded", String(open));
    luxMenu.textContent = open ? luxMenu.dataset.open : luxMenu.dataset.closed;
    if (!open) {
      luxNav.querySelectorAll(".lux-nav-item.is-expanded").forEach((item) => item.classList.remove("is-expanded"));
      luxNav.querySelectorAll(".lux-nav-toggle").forEach((toggle) => toggle.setAttribute("aria-expanded", "false"));
    }
  };

  window.addEventListener("pageshow", (event) => { if (event.persisted) setOpen(false); });

  luxMenu.addEventListener("click", () => {
    setOpen(!luxNav.classList.contains("open"));
  });
  window.addEventListener("resize", () => {
    if (window.innerWidth >= 1280 && luxNav.classList.contains("open")) setOpen(false);
  });

  luxNav.querySelectorAll("a").forEach((link) => {
    link.addEventListener("click", () => setOpen(false));
  });

  luxNav.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
      setOpen(false);
      luxMenu.focus();
    }
  });
}



(() => {
  const lang = () => document.documentElement.lang?.startsWith("zh") ? "返回顶部" : "Back to top";

  const init = () => {
    const activeScroller = () => document.querySelector(".lux-product-detail:not([hidden]) .lux-product-body, .lux-reader:not([hidden]) .lux-reader-body, .lux-footer-modal:not([hidden]) .lux-footer-modal-body.is-legal");
    const scrollPosition = () => activeScroller()?.scrollTop ?? window.scrollY;
    const sentinel = document.createElement("span");
    sentinel.setAttribute("aria-hidden", "true");
    sentinel.style.cssText = "position:absolute;top:360px;width:1px;height:1px;pointer-events:none;opacity:0";
    const button = document.createElement("button");
    button.type = "button";
    button.className = "lux-back-to-top";
    button.setAttribute("aria-label", lang());
    button.innerHTML = '<svg class="lux-back-to-top-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 15-6-6-6 6"></path></svg>';
    document.body.prepend(sentinel);
    document.body.appendChild(button);

    button.addEventListener("click", () => {
      (activeScroller() || window).scrollTo({ top: 0, behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth" });
    });
    const update = () => button.classList.toggle("visible", scrollPosition() > 360);
    if ("IntersectionObserver" in window) {
      new IntersectionObserver(([entry]) => {
        button.classList.toggle("visible", scrollPosition() > 360 || (!entry.isIntersecting && entry.boundingClientRect.top < 0));
      }).observe(sentinel);
    }
    window.addEventListener("scroll", update, { passive: true });
    document.addEventListener("scroll", update, { capture: true, passive: true });
    window.addEventListener("pageshow", update);
    update();
  };

  document.addEventListener("DOMContentLoaded", init);
})();

function initLuxInfoPopovers() {
  const buttons = [...document.querySelectorAll("[data-info-popover]")];
  document.querySelectorAll("[data-gift-grid] > .group").forEach((card) => {
    const details = card.querySelector("[data-info-popover]");
    const media = card.querySelector(":scope > div:first-child");
    if (!details || !media) return;
    media.dataset.infoTitle = details.dataset.infoTitle || "";
    media.dataset.infoText = details.dataset.infoText || "";
    media.classList.add("lux-gift-media-trigger");
    media.setAttribute("role", "button");
    media.setAttribute("tabindex", "0");
    media.setAttribute("aria-label", details.getAttribute("aria-label") || "");
    buttons.push(media);
  });
  if (!buttons.length) return;

  const popover = document.createElement("div");
  popover.className = "lux-info-popover";
  popover.hidden = true;
  document.body.appendChild(popover);

  let activeButton = null;
  let closeTimer = 0;

  const clearCloseTimer = () => {
    clearTimeout(closeTimer);
    closeTimer = 0;
  };
  const close = () => {
    clearCloseTimer();
    popover.hidden = true;
    if (activeButton) activeButton.setAttribute("aria-expanded", "false");
    activeButton = null;
  };
  const scheduleClose = () => {
    clearCloseTimer();
    closeTimer = setTimeout(() => {
      if (activeButton?.matches(":hover, :focus") || popover.matches(":hover, :focus-within")) return;
      close();
    }, 90);
  };
  const place = (button) => {
    const rect = button.getBoundingClientRect();
    const top = Math.min(window.innerHeight - 150, rect.bottom + 12);
    const left = Math.min(window.innerWidth - 280, Math.max(16, rect.right - 260));
    popover.style.top = `${Math.max(16, top)}px`;
    popover.style.left = `${left}px`;
  };
  const open = (button) => {
    clearCloseTimer();
    if (activeButton === button && !popover.hidden) {
      place(button);
      return;
    }
    if (activeButton) activeButton.setAttribute("aria-expanded", "false");
    activeButton = button;
    button.setAttribute("aria-expanded", "true");
    popover.innerHTML = `<strong>${luxEscapeCoreHtml(button.dataset.infoTitle || "")}</strong><p>${luxEscapeCoreHtml(button.dataset.infoText || "")}</p>`;
    place(button);
    popover.hidden = false;
  };

  buttons.forEach((button) => {
    if (button instanceof HTMLButtonElement) button.type = "button";
    button.setAttribute("aria-haspopup", "dialog");
    button.setAttribute("aria-expanded", "false");
    button.addEventListener("mouseenter", () => open(button));
    button.addEventListener("focus", () => open(button));
    button.addEventListener("click", () => open(button));
    button.addEventListener("mouseleave", scheduleClose);
    button.addEventListener("blur", scheduleClose);
  });
  popover.addEventListener("mouseenter", clearCloseTimer);
  popover.addEventListener("mouseleave", scheduleClose);
  document.addEventListener("click", (event) => {
    if (!popover.contains(event.target) && !activeButton?.contains(event.target)) close();
  });
  window.addEventListener("resize", close);
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") close();
  });
}

function initLuxGiftScroller() {
  document.querySelectorAll("[data-gift-grid]").forEach((grid) => {
    const section = grid.closest(".lux-gift-catalogue-section");
    const buttons = section?.querySelectorAll("[data-gift-scroll]") || [];
    let timer, hintTimer, resumeTimer, visible = false;
    const max = () => grid.scrollWidth - grid.clientWidth;
    const sync = () => buttons.forEach((button) => {
      const limit = max();
      const disabled = limit <= 1 || (Number(button.dataset.giftScroll) < 0 ? grid.scrollLeft <= 1 : grid.scrollLeft >= limit - 1);
      button.disabled = disabled;
      button.setAttribute("aria-disabled", String(disabled));
    });
    const advance = () => {
      const limit = max();
      if (limit <= 1) return;
      grid.scrollTo({ left: grid.scrollLeft >= limit - 1 ? 0 : Math.min(grid.scrollLeft + grid.clientWidth, limit), behavior: "smooth" });
    };
    const stop = () => window.clearInterval(timer);
    const cancelHint = () => {
      window.clearTimeout(hintTimer);
      window.clearTimeout(resumeTimer);
    };
    const start = () => {
      stop();
      if (visible && !matchMedia("(prefers-reduced-motion: reduce), (max-width: 767px)").matches && max() > 1) timer = window.setInterval(advance, 4000);
    };
    const hint = () => {
      const limit = max();
      if (limit <= 1) return;
      cancelHint();
      stop();
      grid.scrollTo({ left: 0, behavior: "auto" });
      hintTimer = window.setTimeout(() => {
        if (!visible) return;
        grid.scrollTo({ left: limit, behavior: "smooth" });
        hintTimer = window.setTimeout(() => {
          grid.scrollTo({ left: 0, behavior: "smooth" });
          resumeTimer = window.setTimeout(start, 850);
        }, 850);
      }, 40);
    };
    buttons.forEach((button) => button.addEventListener("click", () => {
      cancelHint();
      if (!button.disabled) grid.scrollBy({ left: Number(button.dataset.giftScroll) * grid.clientWidth, behavior: "smooth" });
      start();
    }));
    grid.addEventListener("scroll", sync, { passive: true });
    grid.addEventListener("pointerdown", cancelHint, { passive: true });
    grid.addEventListener("wheel", cancelHint, { passive: true });
    grid.addEventListener("mouseenter", stop);
    grid.addEventListener("mouseleave", start);
    grid.addEventListener("focusin", stop);
    grid.addEventListener("focusout", (event) => { if (!grid.contains(event.relatedTarget)) start(); });
    window.addEventListener("resize", () => { sync(); start(); });
    document.addEventListener("visibilitychange", () => document.hidden ? stop() : start());
    if ("IntersectionObserver" in window && !matchMedia("(prefers-reduced-motion: reduce), (max-width: 767px)").matches) {
      const observer = new IntersectionObserver(([entry]) => {
        const wasVisible = visible;
        visible = entry.intersectionRatio >= .25;
        if (visible && !wasVisible) hint();
        else if (!visible) {
          cancelHint();
          stop();
        }
      }, { threshold: [.25] });
      observer.observe(section || grid);
    } else {
      visible = true;
    }
    requestAnimationFrame(() => { sync(); start(); });
  });
}

function initLuxPartnershipLightbox() {
  const triggers = [...document.querySelectorAll("[data-partnership-image], .lux-brand-promise-card > img")];
  if (!triggers.length || typeof HTMLDialogElement === "undefined") return;

  const isChinese = document.documentElement.lang?.toLowerCase().startsWith("zh");
  const viewLabel = isChinese ? "查看大图" : "View large image";
  const closeLabel = isChinese ? "关闭大图" : "Close image";
  const dialog = document.createElement("dialog");
  dialog.className = "lux-partnership-lightbox";
  dialog.setAttribute("aria-label", viewLabel);
  dialog.innerHTML = `<div class="lux-image-lightbox-frame"><button type="button" data-partnership-lightbox-close aria-label="${closeLabel}"><svg class="lux-lucide" viewBox="0 0 24 24" aria-hidden="true"><path d="m18 6-12 12"/><path d="m6 6 12 12"/></svg></button><img alt=""></div>`;
  document.body.appendChild(dialog);

  const lightboxImage = dialog.querySelector("img");
  const close = () => dialog.open && dialog.close();

  triggers.forEach((trigger) => {
    if (!trigger.hasAttribute("role")) trigger.setAttribute("role", "button");
    if (!trigger.hasAttribute("tabindex")) trigger.tabIndex = 0;
    const sourceImage = trigger.matches("img") ? trigger : trigger.querySelector("img");
    if (!sourceImage) return;
    trigger.setAttribute("aria-label", `${viewLabel}：${sourceImage.alt}`);
    const open = () => {
      const currentImage = trigger.matches("img")
        ? trigger
        : trigger.querySelector("[data-cert-media-slide].is-active") || trigger.querySelector("img");
      if (!currentImage || currentImage instanceof HTMLVideoElement) return;
      lightboxImage.src = currentImage.currentSrc || currentImage.src;
      lightboxImage.alt = currentImage.alt;
      dialog.showModal();
    };
    trigger.addEventListener("click", open);
    trigger.addEventListener("keydown", (event) => {
      if (event.key !== "Enter" && event.key !== " ") return;
      event.preventDefault();
      open();
    });
  });

  dialog.addEventListener("click", (event) => {
    if (event.target === dialog || event.target.closest("[data-partnership-lightbox-close]")) close();
  });
}


/* Reserve slots for the first/last page and any gaps, shifting the whole
   window to the near end instead of leaving empty space at either edge. */
function luxPageWindow(page, pages, slots) {
  const count = Math.max(5, slots);
  const range = (start, length) => Array.from({ length }, (_, i) => start + i);
  if (pages <= count) return range(1, pages);
  const middle = count - 4;
  const start = page - Math.floor((middle - 1) / 2);
  if (start <= 3) return [...range(1, count - 2), null, pages];
  if (start + middle >= pages - 1) return [1, null, ...range(pages - count + 3, count - 2)];
  return [1, null, ...range(start, middle), null, pages];
}

function luxCreatePagination(mount, { total, onChange, pageSize = 20, adjustable = true, responsive = false, scrollTarget = mount }) {
  const zh = document.documentElement.lang?.startsWith("zh");
  let page = 1;
  let size = pageSize;
  let width = 0;
  mount.classList.add("lux-pagination");
  mount.setAttribute("aria-label", zh ? "翻页" : "Pagination");
  const options = (values, selected) => values.map(value =>
    `<option value="${value}"${selected === value ? " selected" : ""}>${value}</option>`).join("");
  const controls = () => {
    const pages = Math.max(1, Math.ceil(total() / size));
    width = responsive ? mount.clientWidth : 0;
    const small = responsive && width < 600;
    const showSize = adjustable || small || size !== pageSize;
    const sizeLabel = zh ? "每页显示" : "Items per page";
    const sizes = [...new Set([pageSize, 10, 20, 50, 100])].sort((a, b) => a - b);
    const sizeControl = showSize ? `<label>${small ? "" : zh ? "每页显示" : "Per page"}<select data-size aria-label="${sizeLabel}">${options(sizes, size)}</select></label>` : "";
    const arrow = (direction, label, disabled) =>
      `<button type="button" data-page="${direction}" aria-label="${label}"${disabled ? " disabled" : ""}>${small ? "" : label}</button>`;
    const prev = arrow("prev", zh ? "上一页" : "Previous", page === 1);
    const next = arrow("next", zh ? "下一页" : "Next", page === pages);
    mount.classList.toggle("lux-pagination-compact", small);
    mount.innerHTML = `${sizeControl}<div class="lux-pagination-pages">${prev}${next}</div>`;
    const row = mount.lastElementChild;
    let numbered;
    if (small) {
      const values = Array.from({ length: pages }, (_, i) => i + 1);
      numbered = `<select data-jump aria-label="${zh ? "跳转到页码" : "Go to page"}">${options(values, page)}</select>`;
    } else {
      let slots = pages;
      if (responsive) {
        const gap = parseFloat(getComputedStyle(row).columnGap);
        const available = row.clientWidth - row.firstElementChild.offsetWidth - row.lastElementChild.offsetWidth - gap;
        slots = Math.floor(available / (40 + gap));
      }
      numbered = luxPageWindow(page, pages, slots).map(value => value === null
        ? '<span class="lux-pagination-ellipsis" aria-hidden="true">…</span>'
        : `<button type="button" data-page="${value}"${page === value ? ' aria-current="page"' : ""}>${value}</button>`).join("");
    }
    row.lastElementChild.insertAdjacentHTML("beforebegin", numbered);
  };
  const draw = () => {
    page = Math.min(page, Math.max(1, Math.ceil(total() / size)));
    onChange(page, size);
    controls();
  };
  const change = (value, focus) => {
    page = value;
    draw();
    if (responsive) {
      const target = mount.querySelector(focus);
      const active = target?.disabled ? mount.querySelector('[data-jump], [aria-current="page"]') : target;
      active?.focus({ preventScroll: true });
    }
    (typeof scrollTarget === "function" ? scrollTarget() : scrollTarget).scrollIntoView({ block: "start" });
  };
  mount.addEventListener("change", (event) => {
    const select = event.target;
    if (select.matches("[data-jump]")) change(Number(select.value), "[data-jump]");
    if (select.matches("[data-size]")) {
      size = Number(select.value);
      if (responsive) change(1, "[data-size]");
      else { page = 1; draw(); }
    }
  });
  mount.addEventListener("click", (event) => {
    const button = event.target.closest("[data-page]");
    if (!button || button.disabled) return;
    const value = button.dataset.page;
    change(value === "prev" ? page - 1 : value === "next" ? page + 1 : Number(value), `[data-page="${value}"]`);
  });
  draw();
  if (responsive) {
    // Reflow only the controls. Resizing must not reset results or scroll position.
    const reflow = () => { if (mount.clientWidth && mount.clientWidth !== width) controls(); };
    if ("ResizeObserver" in window) new ResizeObserver(reflow).observe(mount);
    else window.addEventListener("resize", reflow);
  }
  return { reset: () => { page = 1; draw(); }, setPage: (value) => { page = value; draw(); } };
}

function initLuxRecipePagination() {
  const library = document.querySelector("[data-recipe-library]");
  if (!library) return;
  const sections = [...document.querySelectorAll("#italian-flavor-recipes, [data-recipe-panel], #olive-recipes, #truffle-recipes, #healthy-light-recipes, #china-family-recipes")];
  const nav = document.createElement("nav");
  const firstPageEnd = sections.at(-1);
  let panelState = new Map();
  let currentPage = 1;
  const pagination = luxCreatePagination(nav, { total: () => 2, adjustable: false, pageSize: 1, scrollTarget: () => library.hidden ? sections[0] : library, onChange: (page) => {
    if (page === 2 && currentPage !== 2) panelState = new Map(sections.filter((section) => section.hasAttribute("data-recipe-panel")).map((section) => [section, section.hidden]));
    sections.forEach((section) => { section.dataset.recipePage = "1"; section.hidden = page === 2 || (section.hasAttribute("data-recipe-panel") && (panelState.get(section) ?? section.hidden)); });
    library.hidden = page !== 2;
    if (page === 2) library.append(nav);
    else if (firstPageEnd) firstPageEnd.append(nav);
    else library.before(nav);
    currentPage = page;
  } });
  if (location.hash === "#recipe-library") { pagination.setPage(2); requestAnimationFrame(() => library.scrollIntoView({ block: "start" })); }
  addEventListener("hashchange", () => {
    pagination.setPage(location.hash === "#recipe-library" ? 2 : 1);
    if (location.hash === "#recipe-library") requestAnimationFrame(() => library.scrollIntoView({ block: "start" }));
  });
}

function initLuxRecipePanels() {
  const buttons = [...document.querySelectorAll("[data-recipe-panel-open]")];
  const panels = [...document.querySelectorAll("[data-recipe-panel]")];
  if (!buttons.length || !panels.length) return;
  buttons.forEach((button) => button.addEventListener("click", () => {
    const id = button.dataset.recipePanelOpen;
    const opening = button.getAttribute("aria-expanded") !== "true";
    panels.forEach((panel) => { panel.hidden = !opening || panel.id !== id; });
    buttons.forEach((item) => {
      const active = opening && item === button;
      item.classList.toggle("is-active", active);
      item.setAttribute("aria-expanded", String(active));
    });
    if (opening) document.getElementById(id)?.scrollIntoView({ behavior: "smooth", block: "start" });
  }));
  const initial = buttons.find((button) => button.dataset.recipePanelOpen === "breakfast") || buttons[0];
  panels.forEach((panel) => { panel.hidden = panel.id !== initial.dataset.recipePanelOpen; });
  initial.classList.add("is-active");
  initial.setAttribute("aria-expanded", "true");
}

function initLuxRecipeCtas() {
  const label = document.documentElement.lang?.startsWith("zh") ? "阅读详情" : "Read More";
  document.querySelectorAll(".lux-recipe-anchor .lux-reader-card[data-reader-open]").forEach((card) => {
    const cta = card.querySelector(".lux-reader-cta") || card.querySelector("button[data-reader-open]") || document.createElement("button");
    const media = card.closest(".lux-olive-recipe-stories") ? card.querySelector("figure") || card : card;
    if (cta.parentElement !== media) media.appendChild(cta);
    cta.type = "button";
    cta.classList.add("lux-reader-cta");
    cta.dataset.readerOpen = card.dataset.readerOpen;
    cta.textContent = label;
  });
}

function initLuxAwardLightbox() {
  const triggers = [...document.querySelectorAll("[data-cert-award-open]")];
  if (!triggers.length || typeof HTMLDialogElement === "undefined") return;
  const dialog = document.createElement("dialog");
  dialog.className = "lux-cert-award-dialog";
  dialog.innerHTML = '<button type="button" aria-label="Close">\u00d7</button><img alt="">';
  document.body.appendChild(dialog);
  const image = dialog.querySelector("img");
  const close = dialog.querySelector("button");
  triggers.forEach((trigger) => trigger.addEventListener("click", () => {
    image.src = trigger.dataset.certAwardOpen;
    image.alt = trigger.querySelector("img")?.alt || "";
    dialog.showModal();
    close.focus();
  }));
  close.addEventListener("click", () => dialog.close());
  dialog.addEventListener("click", (event) => { if (event.target === dialog) dialog.close(); });
}

function initLuxSectionFlips() {
  const groups = [...document.querySelectorAll("[data-section-flips]")];
  if (!groups.length) return;

  const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  groups.forEach((group) => {
    const buttons = [...group.querySelectorAll(".lux-section-flip")];
    buttons.forEach((button) => {
      button.setAttribute("aria-pressed", "false");
      button.addEventListener("click", () => {
        const flipped = button.classList.toggle("is-flipped");
        button.setAttribute("aria-pressed", String(flipped));
      });
    });

    if (reducedMotion || !("IntersectionObserver" in window)) return;
    let autoFlipped = false;
    let timers = [];
    const resetAutoFlip = () => {
      timers.forEach(window.clearTimeout);
      timers = [];
      buttons.forEach((button) => button.classList.remove("is-auto-flipped"));
    };
    const flipObserver = new IntersectionObserver(([entry]) => {
      resetAutoFlip();
      if (!entry.isIntersecting || autoFlipped) return;
      autoFlipped = true;
      buttons.forEach((button, index) => {
        timers.push(window.setTimeout(() => button.classList.add("is-auto-flipped"), 120 + index * 180));
        timers.push(window.setTimeout(() => button.classList.remove("is-auto-flipped"), 1050 + index * 180));
      });
    }, { threshold: .45 });
    flipObserver.observe(group);
    addEventListener("pageshow", (event) => {
      if (!event.persisted) return;
      autoFlipped = false;
      resetAutoFlip();
      flipObserver.unobserve(group);
      flipObserver.observe(group);
    });
  });
}



function initLuxVisionCards(principles = new Map()) {
  const cards = document.querySelectorAll('.lux-vision-page .direction-card-media');
  if (!cards.length && !principles.size) return;
  const tiles = [...principles.keys()];
  const centered = (items, center) => {
    let active = null, distance = Infinity;
    items.forEach(card => {
      const rect = card.getBoundingClientRect();
      const next = Math.abs((rect.top + rect.bottom) / 2 - center);
      if (rect.top <= center && rect.bottom >= center && next < distance) {
        active = card;
        distance = next;
      }
    });
    return active;
  };
  let scheduled = false, tracking = false;
  const update = () => {
    scheduled = false;
    const mobile = matchMedia('(max-width: 600px), (hover: none)').matches;
    const stacked = tiles.length && matchMedia('(max-width: 767px)').matches;
    const viewport = window.visualViewport;
    const center = (viewport?.offsetTop || 0) + (viewport?.height || window.innerHeight) / 2;
    const active = mobile ? centered(cards, center) : null;
    const reading = stacked ? centered(tiles, center) : null;
    cards.forEach(card => card.classList.toggle('is-active', card === active));
    // Clear the last mobile selection once on returning to the desktop hover layout.
    if (stacked || tracking) principles.forEach((show, card) => show(card === reading));
    tracking = stacked;
  };
  const schedule = () => {
    if (scheduled) return;
    scheduled = true;
    requestAnimationFrame(update);
  };
  window.addEventListener('scroll', schedule, {passive:true});
  window.addEventListener('resize', schedule);
  window.visualViewport?.addEventListener('scroll', schedule, {passive:true});
  window.visualViewport?.addEventListener('resize', schedule);
  update();
  cards.forEach(card => {
    card.addEventListener('click', event => {
      if (!matchMedia('(max-width: 600px), (hover: none)').matches || event.detail === 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      if (card.classList.contains('is-active') && event.target.closest('.direction-card-action')) return;
      event.preventDefault();
    });
  });
}

function initLuxHomeServiceCards() {
  const cards = document.querySelectorAll('.lux-home-service-card');
  cards.forEach(card => {
    const figure = card.querySelector('figure');
    const action = card.querySelector('div > b');
    if (!figure || !action) return;
    figure.append(action);
    bindImageAction(cards, card, 'figure', 'b');
  });
}

// Touch previews the photo action first. Captions and keyboard links navigate directly.
function bindImageAction(cards, card, media, action) {
  card.addEventListener('click', event => {
    if (!matchMedia('(hover: none)').matches || event.detail === 0 || !event.target.closest(media)) return;
    if (card.classList.contains('is-active') && event.target.closest(action)) return;
    event.preventDefault();
    cards.forEach(other => other.classList.toggle('is-active', other === card));
  });
  card.addEventListener('focusout', () => card.classList.remove('is-active'));
}

function initVisionInteractions() {
  const links = document.querySelectorAll('.lux-vision-page .tc-item, .lux-vision-page .tc-contact');
  links.forEach(link => bindImageAction(links, link, '.tc-media, .direction-card-action, .tc-contact', '.direction-card-action'));

  const principles = new Map();
  document.querySelectorAll('.lux-vision-page .principle-grid > div').forEach((card, index) => {
    const title = card.querySelector('h2');
    const copy = card.querySelector('p');
    if (!title || !copy || card.querySelector('button')) return;
    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'principle-toggle';
    toggle.setAttribute('aria-label', title.textContent.trim());
    if (!copy.id) copy.id = 'vision-principle-' + index;
    toggle.setAttribute('aria-controls', copy.id);
    const show = expanded => {
      if (toggle.getAttribute('aria-expanded') === String(expanded)) return;
      card.classList.toggle('is-showing-copy', expanded);
      toggle.setAttribute('aria-expanded', String(expanded));
      title.setAttribute('aria-hidden', String(expanded));
      copy.setAttribute('aria-hidden', String(!expanded));
    };
    card.append(toggle);
    card.classList.add('has-toggle');
    show(false);
    principles.set(card, show);
    toggle.addEventListener('pointerenter', event => {
      if (event.pointerType === 'mouse' && !matchMedia('(max-width: 767px)').matches) show(true);
    });
    toggle.addEventListener('pointerleave', event => {
      if (event.pointerType === 'mouse' && !matchMedia('(max-width: 767px)').matches) show(false);
    });
    toggle.addEventListener('click', event => {
      if (event.pointerType !== 'mouse') show(toggle.getAttribute('aria-expanded') !== 'true');
    });
    toggle.addEventListener('keydown', event => { if (event.key === 'Escape') show(false); });
    toggle.addEventListener('blur', () => show(false));
  });
  return principles;
}

document.addEventListener("DOMContentLoaded", () => {
  initLuxHomeServiceCards();
  const principles = initVisionInteractions();
  initLuxVisionCards(principles);
  initLuxMobileParallax();
  initLuxScrollReveal();
  initLuxInfoPopovers();
  initLuxGiftScroller();
  initLuxPartnershipLightbox();
  initLuxRecipePanels();
  initLuxRecipePagination();
  initLuxRecipeCtas();
  initLuxAwardLightbox();
  initLuxSectionFlips();
});

// Keep short Chinese words together without inserting spaces or changing text.
window.luxGroupHeading = heading => {
  if (!heading || heading.childElementCount || !window.Intl?.Segmenter ||
      !document.documentElement.lang.startsWith("zh") || !matchMedia("(max-width: 680px)").matches) return;
  const fragment = document.createDocumentFragment();
  const words = Array.from(new Intl.Segmenter("zh", {granularity: "word"}).segment(heading.textContent), part => part.segment);
  for (let i = 0; i < words.length; i++) {
    let segment = words[i];
    // Dictionaries sometimes split both halves of a two-character noun.
    if (/^[和与]$/.test(segment) && [words[i+1], words[i+2]].every(word => /^\p{Script=Han}$/u.test(word))) {
      segment += words[++i] + words[++i];
    }
    if (/^\p{Script=Han}{2,4}$/u.test(segment)) {
      const phrase = document.createElement("span");
      phrase.className = "lux-heading-word";
      phrase.textContent = segment;
      fragment.append(phrase);
    } else fragment.append(segment);
  }
  heading.replaceChildren(fragment);
};
window.luxGroupHeading(document.getElementById("lux-article-title"));

// Both languages share one welcome per tab. Parse in an inert template so a
// skipped campaign never downloads its image, even on a cached page.
function luxFirstVisit() {
  const key = "luxureat_welcome_visit";
  const navigation = performance.getEntriesByType("navigation")[0];
  const entry = !navigation || navigation.type === "navigate";
  try {
    if (sessionStorage.getItem(key)) return false;
    sessionStorage.setItem(key, "1");
  } catch {
    // When storage is blocked, still suppress internal navigation.
  }
  return entry && !document.referrer.startsWith(location.origin + "/");
}

function luxWelcomeActive({ start, end }, now) {
  return Date.parse(start) <= now && now < Date.parse(end);
}

// Keep labels, validation messages, destinations and artwork in the native
// shared blocks. The delegated newsletter handler also serves this form.
function luxWelcomeContact(card, dismiss) {
  const copy = card.querySelector(".lux-welcome-copy");
  if (!copy) return;
  const form = document.querySelector(".lux-newsletter [data-newsletter-form]")?.cloneNode(true);
  const email = form?.querySelector('input[name="email"]');
  if (email && form.querySelector("[data-newsletter-feedback]") && form.querySelector('button[type="submit"]')) {
    form.className = "lux-welcome-form";
    email.id = "lux-welcome-email";
    const label = form.querySelector("label");
    if (label) label.htmlFor = email.id;
    form.reset();
    copy.append(form);
  }
  const social = document.createElement("div");
  social.className = "lux-welcome-social";
  for (const icon of ["wechat", "rednote", "douyin"]) {
    const source = document.querySelector(`.lux-footer-social img[src*="/${icon}.svg"]`)?.closest("a, button");
    if (!source) continue;
    const link = source.cloneNode(true);
    link.setAttribute("aria-label", source.textContent.trim());
    link.title = source.textContent.trim();
    link.replaceChildren(link.querySelector("img"));
    if (link.dataset.footerModal === "wechat") {
      // Hand off to the existing, localized contact dialog outside the top layer.
      link.addEventListener("click", dismiss);
    }
    social.append(link);
  }
  if (social.childElementCount) copy.append(social);
}

(() => {
  const html = window.LUXUREAT_SHARED?.welcomeHtml;
  if (!html || !window.HTMLDialogElement?.prototype.showModal || !luxFirstVisit()) return;
  const template = document.createElement("template");
  template.innerHTML = html;
  const card = template.content.querySelector(".lux-welcome-card");
  if (!card || !luxWelcomeActive(card.dataset, Date.now()) ||
      !card.querySelector("#lux-welcome-title") || card.querySelectorAll("a[href]").length !== 2) return;

  const dialog = document.createElement("dialog");
  dialog.className = "lux-welcome";
  dialog.autofocus = true;
  dialog.dataset.luxUiTone = "light";
  dialog.setAttribute("aria-labelledby", "lux-welcome-title");
  dialog.setAttribute("aria-describedby", "lux-welcome-text");
  const close = document.createElement("button");
  close.type = "button";
  close.setAttribute("aria-label", document.documentElement.lang.startsWith("en") ? "Close" : "关闭");
  const dismiss = () => dialog.close();
  close.addEventListener("click", dismiss);
  dialog.addEventListener("click", event => {
    if (event.target === dialog) dismiss();
  });
  luxWelcomeContact(card, dismiss);
  dialog.append(close, card);
  document.body.append(dialog);
  dialog.showModal();

  // Close before a history snapshot and expire an open dialog at the cutoff.
  let timer;
  const expire = () => {
    const remaining = Date.parse(card.dataset.end) - Date.now();
    if (remaining <= 0) dismiss();
    else timer = setTimeout(expire, Math.min(remaining, 2147483647));
  };
  expire();
  window.addEventListener("pagehide", dismiss);
  dialog.addEventListener("close", () => {
    clearTimeout(timer);
    window.removeEventListener("pagehide", dismiss);
    dialog.remove();
  }, { once: true });
})();
