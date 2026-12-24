(() => {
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

  function prepareWelcome() {
    const shared = window.LUXUREAT_SHARED;
    const html = shared?.welcomeHtml;
    if ((!html && !shared?.purchaseGuide) || !window.HTMLDialogElement?.prototype.showModal || !luxFirstVisit()) return;

    // The guide shares the campaign's visit, not a second language-specific one.
    // Keep a flag for deferred code if the user dismisses before it has loaded.
    let eligible = !!shared.purchaseGuide && !location.hash;
    if (eligible) window.addEventListener("pagehide", () => {
      eligible = false;
      delete shared.openPurchase;
      shared.releasePurchaseLayout?.();
    }, { once: true });
    const offerPurchase = () => {
      if (!eligible || !shared.purchaseGuide || location.hash) return;
      shared.openPurchase = true;
      // Outside a campaign the guide itself is the first visible dialog.
      // Start its selected photo during parsing. Always release the layout
      // guard, even if the deferred script never runs.
      if (document.readyState === "loading") {
        const {photo} = shared.purchaseGuide;
        const hint = document.createElement("link");
        hint.rel = "preload";
        hint.as = "image";
        hint.fetchPriority = "high";
        hint.href = photo.mobile && matchMedia("(max-width: 720px)").matches ? photo.mobile : photo.src;
        document.head.append(hint);
        const root = document.documentElement;
        const release = () => {
          root.classList.remove("lux-welcome-pending");
          clearTimeout(timer);
          window.removeEventListener("scroll", release);
          document.removeEventListener("DOMContentLoaded", release);
          delete shared.releasePurchaseLayout;
        };
        const timer = setTimeout(release, 1500);
        shared.releasePurchaseLayout = release;
        root.classList.add("lux-welcome-pending");
        document.addEventListener("DOMContentLoaded", release, {once:true});
        window.addEventListener("scroll", release, {once:true});
      }
      document.dispatchEvent(new CustomEvent("lux:purchase-ready"));
    };
    if (!html) return offerPurchase();
    const template = document.createElement("template");
    template.innerHTML = html;
    const card = template.content.querySelector(".lux-welcome-card");
    if (!card || !luxWelcomeActive(card.dataset, Date.now()) ||
        !card.querySelector("#lux-welcome-title") || card.querySelectorAll("a[href]").length !== 2) return offerPurchase();

    // Only an eligible first visit competes with the hero for image bandwidth.
    const image = card.querySelector("img[src]");
    let releasePhoto;
    if (image) {
      // WordPress can supply the visible band of the portrait for the short,
      // full-width phone slot. Keep the portrait for narrow or side-by-side layouts.
      const mobile = image.dataset?.welcomeMobile;
      if (mobile) {
        const portrait = image.srcset;
        const slot = matchMedia("(min-width: 327px) and (max-width: 720px) and (orientation: portrait), (min-width: 327px) and (max-width: 560px)");
        const update = () => { image.srcset = slot.matches ? mobile : portrait; };
        update();
        slot.addEventListener("change", update);
        releasePhoto = () => slot.removeEventListener("change", update);
        image.addEventListener("error", () => {
          releasePhoto();
          if (image.srcset === mobile) image.srcset = portrait;
        }, { once: true });
      }
      image.loading = "eager";
      image.fetchPriority = "high";
      const hint = document.createElement("link");
      hint.rel = "preload";
      hint.as = "image";
      hint.fetchPriority = "high";
      if (image.srcset) hint.imageSrcset = image.srcset;
      if (image.sizes) hint.imageSizes = image.sizes;
      hint.href = image.getAttribute("src");
      document.head.append(hint);
    }

    // Track early scrolling without forcing a full layout before showModal.
    let atTop = !location.hash;
    const root = document.documentElement;
    // The parser can lay out the document before readystatechange. Apply the
    // same offscreen containment during parsing and hand it to the open dialog.
    const release = () => root.classList.remove("lux-welcome-pending");
    if (atTop) root.classList.add("lux-welcome-pending");
    const scrolled = () => { atTop = false; release(); };
    window.addEventListener("scroll", scrolled, { once: true });
    // At interactive the footer blocks exist, even if deferred JS is still downloading.
    document.addEventListener("readystatechange", () => {
      window.removeEventListener("scroll", scrolled);
      release();
      if (luxWelcomeActive(card.dataset, Date.now())) showWelcome(card, atTop && !location.hash, releasePhoto, offerPurchase);
      else {
        releasePhoto?.();
        offerPurchase();
      }
    }, { once: true });
  }

  function showWelcome(card, atTop, releasePhoto, offerPurchase) {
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
    const dismissOnly = () => {
      offerPurchase = null;
      dismiss();
    };
    close.addEventListener("click", dismiss);
    dialog.addEventListener("click", event => {
      if (event.target === dialog) dismiss();
    });
    luxWelcomeContact(card, dismissOnly);
    card.querySelectorAll('button[type="submit"], button[data-footer-modal]').forEach(control => {
      if (control.disabled) return;
      control.disabled = true;
      control.dataset.welcomePending = "";
    });
    dialog.append(close, card);
    document.body.append(dialog);
    // Never disturb a deep link or an already scrolled viewport.
    if (atTop) dialog.dataset.atTop = "";
    dialog.showModal();

    // Close before a history snapshot and expire an open dialog at the cutoff.
    let timer;
    const expire = () => {
      const remaining = Date.parse(card.dataset.end) - Date.now();
      if (remaining <= 0) dismissOnly();
      else timer = setTimeout(expire, Math.min(remaining, 2147483647));
    };
    expire();
    window.addEventListener("pagehide", dismissOnly);
    dialog.addEventListener("close", () => {
      clearTimeout(timer);
      window.removeEventListener("pagehide", dismissOnly);
      releasePhoto?.();
      // Reading the scroll position while opening the guide can force
      // layout. Keep the below-fold fonts dormant across this handoff.
      const root = document.documentElement;
      if (dialog.dataset.atTop !== undefined) root.classList.add("lux-welcome-pending");
      dialog.remove();
      try { offerPurchase?.(); }
      finally { root.classList.remove("lux-welcome-pending"); }
    }, { once: true });
  }

  prepareWelcome();
})();
