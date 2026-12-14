function initLuxFooterActions() {
  const triggers = document.querySelectorAll("[data-footer-modal]");
  if (!triggers.length) return;

  const isZh = document.documentElement.lang?.startsWith("zh");
  const copy = isZh ? { close: "关闭", loading: "正在载入内容…", unavailable: "内容暂时无法访问，请稍后重试。" } : { close: "Close", loading: "Loading content…", unavailable: "Content is unavailable. Please try again later." };
  const endpoint = window.LUXUREAT_SHARED?.endpoint;

  const modal = document.createElement("div");
  modal.className = "lux-footer-modal";
  modal.hidden = true;
  modal.innerHTML = `
    <div class="lux-footer-modal-backdrop" data-footer-close></div>
    <section class="lux-footer-modal-panel" role="dialog" aria-modal="true">
      <button type="button" class="lux-footer-modal-close" data-footer-close></button>
      <div class="lux-footer-modal-body" tabindex="-1"></div>
    </section>`;
  document.body.appendChild(modal);

  const panel = modal.querySelector(".lux-footer-modal-panel");
  const body = modal.querySelector(".lux-footer-modal-body");
  const closeButton = modal.querySelector(".lux-footer-modal-close");
  let controller;
  let requestId = 0;
  let returnTo;
  const open = async (key, trigger) => {
    if (!["privacy", "cookie", "terms", "shipping", "wechat"].includes(key)) return;
    controller?.abort();
    controller = new AbortController();
    const currentRequest = ++requestId;
    returnTo = key === "wechat" ? trigger : null;
    modal.classList.toggle("lux-wx-open", key === "wechat");
    if (key === "wechat") panel.setAttribute("aria-label", isZh ? "微信咨询" : "WeChat contact");
    else panel.removeAttribute("aria-label");
    const isLegal = ["privacy", "cookie", "terms", "shipping"].includes(key);
    body.classList.toggle("is-wechat", key === "wechat");
    body.classList.toggle("is-legal", isLegal);
    panel.classList.toggle("is-legal", isLegal);
    body.innerHTML = `<p role="status">${luxEscapeCoreHtml(copy.loading)}</p>`;
    body.setAttribute("aria-busy", "true");
    closeButton.textContent = copy.close;
    modal.hidden = false;
    document.body.classList.add("lux-reader-open");
    if (isLegal) body.scrollTop = 0;
    requestAnimationFrame(() => { if (!modal.hidden && currentRequest === requestId) body.focus({ preventScroll: true }); });
    try {
      if (!endpoint) throw new Error("Missing shared content endpoint");
      const response = await fetch(`${endpoint}${key}`, { cache: "no-store", credentials: "same-origin", signal: controller.signal });
      if (!response.ok) throw new Error("Shared content unavailable");
      const data = await response.json();
      if (typeof data.html !== "string") throw new Error("Invalid shared content response");
      if (currentRequest !== requestId || modal.hidden) return;
      body.innerHTML = data.html;
      // Legal copy can be a single pre-line paragraph. Keep its exact breaks
      // and leave any rich text (links, emphasis, etc.) intact.
      if (isLegal) body.querySelectorAll("p").forEach((paragraph) => {
        if (paragraph.childElementCount) return;
        const parts = paragraph.textContent.split(/(\n{2,})/);
        if (parts.length === 1) return;
        paragraph.replaceChildren(...parts.map((part) => {
          if (!part.trim()) return part;
          const span = document.createElement("span");
          span.className = "lux-legal-paragraph";
          span.textContent = part;
          return span;
        }));
      });
      body.scrollTop = 0;
      if (key === "wechat") luxWeChat.opened(body, trigger);
    } catch (error) {
      if (error.name === "AbortError" || currentRequest !== requestId || modal.hidden) return;
      body.innerHTML = `<p role="status">${luxEscapeCoreHtml(copy.unavailable)}</p>`;
    } finally {
      if (currentRequest === requestId) body.removeAttribute("aria-busy");
    }
  };
  const close = () => {
    controller?.abort();
    requestId += 1;
    body.removeAttribute("aria-busy");
    modal.hidden = true;
    document.body.classList.remove("lux-reader-open");
    returnTo?.focus({ preventScroll: true });
    returnTo = null;
  };

  document.addEventListener("click", (event) => {
    if (event.target.closest("[data-cookie-choice]") && !modal.hidden) close();
    const trigger = event.target.closest("[data-footer-modal]");
    if (trigger) {
      event.preventDefault();
      open(trigger.dataset.footerModal, trigger);
    }
  });
  modal.querySelectorAll("[data-footer-close]").forEach((button) => button.addEventListener("click", close));
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && !modal.hidden) close();
  });
}

async function createLuxBotProof(challenge) {
  if (!challenge || !window.crypto?.subtle) return null;
  const random = new Uint8Array(16);
  crypto.getRandomValues(random);
  const nonce = Array.from(random, (byte) => byte.toString(16).padStart(2, "0")).join("");
  const encoder = new TextEncoder();
  for (let proof = 0; proof <= 1000000; proof += 1) {
    const digest = new Uint8Array(await crypto.subtle.digest("SHA-256", encoder.encode(`${challenge}:${nonce}:${proof}`)));
    if (digest[0] === 0 && digest[1] < 16) return { nonce, proof };
  }
  return null;
}


(() => {
  const copy = {
    working: "正在准备确认邮件…\nPreparing your confirmation email…",
    success: "确认邮件已发送，请打开邮件完成订阅。\nConfirmation email sent. Open it to complete your subscription.",
    unavailable: "订阅失败，请稍后再试。\nSubscription failed. Please try again later.",
  };

  document.addEventListener("submit", async (event) => {
    if (!event.target.matches("[data-newsletter-form]")) return;
    event.preventDefault();
    const form = event.target;
    const email = form.elements.email;
    const feedback = form.querySelector("[data-newsletter-feedback]");
    const button = form.querySelector("button[type='submit']");
    feedback.classList.remove("is-success");
    if (!email.value.trim() || !email.validity.valid) {
      feedback.textContent = feedback.dataset.invalid;
      email.setAttribute("aria-invalid", "true");
      email.focus();
      return;
    }
    email.removeAttribute("aria-invalid");
    const newsletter = window.LuxureatNewsletter;
    if (!newsletter?.ajaxUrl) {
      feedback.textContent = copy.unavailable;
      return;
    }
    button.disabled = true;
    feedback.textContent = copy.working;
    try {
      const challengeUrl = new URL(newsletter.ajaxUrl, location.href);
      challengeUrl.searchParams.set("action", "luxureat_newsletter_challenge");
      const challengeResponse = await fetch(challengeUrl.href, {cache: "no-store", credentials: "same-origin"});
      const challenge = await challengeResponse.json();
      if (!challengeResponse.ok || !challenge.success || typeof challenge.data?.nonce !== "string" || typeof challenge.data?.botChallenge !== "string") throw new Error(copy.unavailable);
      const bot = await createLuxBotProof(challenge.data.botChallenge);
      if (!bot) throw new Error(copy.unavailable);
      const data = new URLSearchParams(new FormData(form));
      data.set("action", "luxureat_newsletter");
      data.set("nonce", challenge.data.nonce);
      data.set("bot_challenge", challenge.data.botChallenge);
      data.set("bot_nonce", bot.nonce);
      data.set("bot_proof", String(bot.proof));
      const response = await fetch(newsletter.ajaxUrl, {
        method: "POST",
        credentials: "same-origin",
        headers: { "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8" },
        body: data,
      });
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(result.data?.message || copy.unavailable);
      feedback.textContent = result.data?.message || copy.success;
      feedback.classList.add("is-success");
      form.reset();
    } catch (error) {
      feedback.textContent = error.message || copy.unavailable;
    } finally {
      button.disabled = false;
    }
  });

  document.addEventListener("input", (event) => {
    if (!event.target.matches("[data-newsletter-form] input[name='email']")) return;
    const feedback = event.target.form.querySelector("[data-newsletter-feedback]");
    event.target.removeAttribute("aria-invalid");
    feedback.textContent = "";
    feedback.classList.remove("is-success");
  });
})();

(() => {
  const icons = {
    mail: '<svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"></rect><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path></svg>',
    phone: '<svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.08 4.18 2 2 0 0 1 4.06 2h3a2 2 0 0 1 2 1.72c.12.91.33 1.8.62 2.65a2 2 0 0 1-.45 2.11L8 9.71a16 16 0 0 0 6.29 6.29l1.23-1.23a2 2 0 0 1 2.11-.45c.85.29 1.74.5 2.65.62A2 2 0 0 1 22 16.92z"></path></svg>',
    shield: '<svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.68 0C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.5 3.8 17 5 19 5a1 1 0 0 1 1 1z"></path></svg>',
    cookie: '<svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5"></path><circle cx="8.5" cy="8.5" r=".5" fill="currentColor"></circle><circle cx="9" cy="15" r=".5" fill="currentColor"></circle><circle cx="15" cy="13" r=".5" fill="currentColor"></circle></svg>',
    file: '<svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path><path d="M14 2v4a2 2 0 0 0 2 2h4"></path><path d="M10 9H8"></path><path d="M16 13H8"></path><path d="M16 17H8"></path></svg>',
    truck: '<svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path><path d="M15 18H9"></path><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path><circle cx="17" cy="18" r="2"></circle><circle cx="7" cy="18" r="2"></circle></svg>',
  };

  const prependIcon = (node, icon) => {
    if (!node || node.classList.contains("lux-with-icon")) return;
    node.classList.add("lux-with-icon");
    node.insertAdjacentHTML("afterbegin", icon);
  };

  document.querySelectorAll(".lux-footer a[href^='mailto:']").forEach((node) => prependIcon(node, icons.mail));
  document.querySelectorAll(".lux-footer a[href^='tel:']").forEach((node) => prependIcon(node, icons.phone));
  document.querySelectorAll(".lux-footprint-card a[href^='mailto:']").forEach((node) => prependIcon(node, icons.mail));
  document.querySelectorAll(".lux-footprint-card a[href^='tel:']").forEach((node) => prependIcon(node, icons.phone));
  document.querySelectorAll(".lux-footer [data-footer-modal='privacy']").forEach((node) => prependIcon(node, icons.shield));
  document.querySelectorAll(".lux-footer [data-footer-modal='cookie']").forEach((node) => prependIcon(node, icons.cookie));
  document.querySelectorAll(".lux-footer [data-footer-modal='terms']").forEach((node) => prependIcon(node, icons.file));
  document.querySelectorAll(".lux-footer [data-footer-modal='shipping']").forEach((node) => prependIcon(node, icons.truck));
})();


initLuxFooterActions();
window.LuxEngagementReady = true;
