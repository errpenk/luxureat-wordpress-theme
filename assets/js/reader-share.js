const luxShareScript = new URL(document.currentScript.src);
const luxShareAsset = (path) => {
  const url = new URL(`../${path}`, luxShareScript);
  url.search = luxShareScript.search;
  return url.href;
};
window.luxInitReaderShare = (reader, body, lang, options = {}) => {
  if (reader.dataset.shareReady) return;
  reader.dataset.shareReady = "true";
  if (!document.querySelector('link[href*="reader-share.css"]')) {
    const styles = document.createElement("link");
    styles.rel = "stylesheet";
    styles.href = luxShareAsset("css/reader-share.css");
    styles.dataset.luxShareStyles = "true";
    document.head.appendChild(styles);
  }
  if (!reader.querySelector('[data-share-qr]')) {
    const qr = document.createElement("div");
    qr.className = "lux-share-qr";
    qr.hidden = true;
    qr.setAttribute("data-share-qr", "");
    qr.setAttribute("role", "dialog");
    qr.setAttribute("aria-modal", "true");
    qr.setAttribute("aria-label", lang === "zh" ? "微信分享" : "Share with WeChat");
    qr.innerHTML = `<div><button type="button" data-share-qr-close aria-label="${lang === "zh" ? "关闭" : "Close"}">×</button><strong data-share-qr-title></strong><div data-share-qr-image></div><p data-share-qr-help></p></div>`;
    reader.appendChild(qr);
  }
  const shareIcon = (path) => `<svg class="lux-lucide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${path}</svg>`;
  const shareBrandPaths = {
    qq: "M21.395 15.035a40 40 0 0 0-.803-2.264l-1.079-2.695c.001-.032.014-.562.014-.836C19.526 4.632 17.351 0 12 0S4.474 4.632 4.474 9.241c0 .274.013.804.014.836l-1.08 2.695a39 39 0 0 0-.802 2.264c-1.021 3.283-.69 4.643-.438 4.673.54.065 2.103-2.472 2.103-2.472 0 1.469.756 3.387 2.394 4.771-.612.188-1.363.479-1.845.835-.434.32-.379.646-.301.778.343.578 5.883.369 7.482.189 1.6.18 7.14.389 7.483-.189.078-.132.132-.458-.301-.778-.483-.356-1.233-.646-1.846-.836 1.637-1.384 2.393-3.302 2.393-4.771 0 0 1.563 2.537 2.103 2.472.251-.03.581-1.39-.438-4.673",
    weibo: "M10.098 20.323c-3.977.391-7.414-1.406-7.672-4.02-.259-2.609 2.759-5.047 6.74-5.441 3.979-.394 7.413 1.404 7.671 4.018.259 2.6-2.759 5.049-6.737 5.439l-.002.004zM9.05 17.219c-.384.616-1.208.884-1.829.602-.612-.279-.793-.991-.406-1.593.379-.595 1.176-.861 1.793-.601.622.263.82.972.442 1.592zm1.27-1.627c-.141.237-.449.353-.689.253-.236-.09-.313-.361-.177-.586.138-.227.436-.346.672-.24.239.09.315.36.18.601l.014-.028zm.176-2.719c-1.893-.493-4.033.45-4.857 2.118-.836 1.704-.026 3.591 1.886 4.21 1.983.64 4.318-.341 5.132-2.179.8-1.793-.201-3.642-2.161-4.149zm7.563-1.224c-.346-.105-.57-.18-.405-.615.375-.977.42-1.804 0-2.404-.781-1.112-2.915-1.053-5.364-.03 0 0-.766.331-.571-.271.376-1.217.315-2.224-.27-2.809-1.338-1.337-4.869.045-7.888 3.08C1.309 10.87 0 13.273 0 15.348c0 3.981 5.099 6.395 10.086 6.395 6.536 0 10.888-3.801 10.888-6.82 0-1.822-1.547-2.854-2.915-3.284v.01zm1.908-5.092c-.766-.856-1.908-1.187-2.96-.962-.436.09-.706.511-.616.932.09.42.511.691.932.602.511-.105 1.067.044 1.442.465.376.421.466.977.316 1.473-.136.406.089.856.51.992.405.119.857-.105.992-.512.33-1.021.12-2.178-.646-3.035l.03.045zm2.418-2.195c-1.576-1.757-3.905-2.419-6.054-1.968-.496.104-.812.587-.706 1.081.104.496.586.813 1.082.707 1.532-.331 3.185.15 4.296 1.383 1.112 1.246 1.429 2.943.947 4.416-.165.48.106 1.007.586 1.157.479.165.991-.104 1.157-.586.675-2.088.241-4.478-1.338-6.235l.03.045z",
    wechat: "M8.691 2.188C3.891 2.188 0 5.476 0 9.53c0 2.212 1.17 4.203 3.002 5.55a.59.59 0 0 1 .213.665l-.39 1.48c-.019.07-.048.141-.048.213 0 .163.13.295.29.295a.326.326 0 0 0 .167-.054l1.903-1.114a.864.864 0 0 1 .717-.098 10.16 10.16 0 0 0 2.837.403c.276 0 .543-.027.811-.05-.857-2.578.157-4.972 1.932-6.446 1.703-1.415 3.882-1.98 5.853-1.838-.576-3.583-4.196-6.348-8.596-6.348zM5.785 5.991c.642 0 1.162.529 1.162 1.18a1.17 1.17 0 0 1-1.162 1.178A1.17 1.17 0 0 1 4.623 7.17c0-.651.52-1.18 1.162-1.18zm5.813 0c.642 0 1.162.529 1.162 1.18a1.17 1.17 0 0 1-1.162 1.178 1.17 1.17 0 0 1-1.162-1.178c0-.651.52-1.18 1.162-1.18zm5.34 2.867c-1.797-.052-3.746.512-5.28 1.786-1.72 1.428-2.687 3.72-1.78 6.22.942 2.453 3.666 4.229 6.884 4.229.826 0 1.622-.12 2.361-.336a.722.722 0 0 1 .598.082l1.584.926a.272.272 0 0 0 .14.047c.134 0 .24-.111.24-.247 0-.06-.023-.12-.038-.177l-.327-1.233a.582.582 0 0 1-.023-.156.49.49 0 0 1 .201-.398C23.024 18.48 24 16.82 24 14.98c0-3.21-2.931-5.837-6.656-6.088V8.89c-.135-.01-.27-.027-.407-.03zm-2.53 3.274c.535 0 .969.44.969.982a.976.976 0 0 1-.969.983.976.976 0 0 1-.969-.983c0-.542.434-.982.97-.982zm4.844 0c.535 0 .969.44.969.982a.976.976 0 0 1-.969.983.976.976 0 0 1-.969-.983c0-.542.434-.982.969-.982z",
  };
  const shareBrandIcon = (name) => `<svg class="lux-share-brand" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="${shareBrandPaths[name]}"/></svg>`;
  const shareUi = () => `<nav class="lux-reader-share" aria-label="${lang === "zh" ? "分享" : "Share this page"}">
    <button type="button" data-share="copy" aria-label="${lang === "zh" ? "复制链接" : "Copy link"}" title="${lang === "zh" ? "复制链接" : "Copy link"}">${shareIcon('<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>')}</button>
    <a data-share="qq" href="https://connect.qq.com/widget/shareqq/index.html" target="_blank" rel="noopener noreferrer" aria-label="QQ" title="QQ">${shareBrandIcon("qq")}</a>
    <button type="button" data-share="weibo" aria-label="微博" title="微博">${shareBrandIcon("weibo")}</button>
    <button type="button" data-share="wechat" aria-label="${lang === "zh" ? "微信" : "WeChat"}" title="${lang === "zh" ? "微信" : "WeChat"}">${shareBrandIcon("wechat")}</button>
    <span class="lux-share-status" role="status" aria-live="polite"></span>
  </nav>`;
  reader.querySelector("[data-share-ui]").innerHTML = shareUi();
  const shareUrl = () => options.getUrl?.() || location.href;
  const shareTitle = () => options.getTitle?.() || body.querySelector("#lux-reader-title, #lux-product-title")?.textContent.trim() || document.title;
  const showShareQr = async () => {
    const qr = reader.querySelector("[data-share-qr]");
    qr.hidden = false;
    qr.querySelector("[data-share-qr-title]").textContent = lang === "zh" ? "分享到微信" : "Share to WeChat";
    qr.querySelector("[data-share-qr-help]").textContent = lang === "zh" ? "用微信扫描二维码，打开后分享给好友或朋友圈。" : "Scan with WeChat, then share to a chat or Moments.";
    const image = qr.querySelector("[data-share-qr-image]");
    image.textContent = lang === "zh" ? "正在生成二维码…" : "Generating QR code…";
    try {
      if (!window.qrcode) {
        await new Promise((resolve, reject) => {
          const script = document.createElement("script");
          script.src = luxShareAsset("js/vendor/qrcode.js");
          script.onload = resolve;
          script.onerror = reject;
          document.head.appendChild(script);
        });
      }
      const code = window.qrcode(0, "M");
      code.addData(shareUrl());
      code.make();
      image.innerHTML = code.createSvgTag({ cellSize: 5, margin: 4 });
    } catch {
      image.textContent = lang === "zh" ? "二维码暂不可用，请复制链接。" : "QR code unavailable. Please copy the link.";
    }
  };
  let shareStatusTimer;
  reader.addEventListener("click", async (event) => {
    if (event.target.closest("[data-share-qr-close]") || event.target.matches("[data-share-qr]")) { reader.querySelector("[data-share-qr]").hidden = true; return; }
    const button = event.target.closest("[data-share]");
    if (!button) return;
    const type = button.dataset.share;
    const url = shareUrl();
    const title = shareTitle();
    if (type === "copy") {
      try { await navigator.clipboard.writeText(url); }
      catch {
        const input = document.createElement("textarea");
        input.value = url;
        document.body.appendChild(input);
        input.select();
        document.execCommand("copy");
        input.remove();
      }
      const status = button.closest(".lux-reader-share").querySelector(".lux-share-status");
      status.textContent = lang === "zh" ? "已复制" : "Copied";
      clearTimeout(shareStatusTimer);
      shareStatusTimer = setTimeout(() => { status.textContent = ""; }, 2000);
    } else if (type === "qq") {
      button.href = `https://connect.qq.com/widget/shareqq/index.html?url=${encodeURIComponent(url)}&title=${encodeURIComponent(title)}`;
    } else if (type === "weibo") {
      const target = `https://service.weibo.com/share/share.php?url=${encodeURIComponent(url)}&title=${encodeURIComponent(title)}`;
      window.open(target, "_blank", "noopener,noreferrer,width=700,height=600");
    } else if (navigator.share && /Mobi|Android|iPhone|iPad/i.test(navigator.userAgent)) {
      try { await navigator.share({ title, url }); } catch (error) { if (error.name !== "AbortError") showShareQr(); }
    } else showShareQr();
  });
};
document.querySelectorAll('[data-product-share]').forEach((slot) => {
  const root = slot.closest('main');
  const body = root.querySelector('.lux-reader-body') || root;
  window.luxInitReaderShare(root, body, document.documentElement.lang.startsWith('zh') ? 'zh' : 'en');
  if (!root.hasAttribute('data-product-page-reader')) return;
  const panel = root.querySelector('.lux-reader-panel');
  const back = root.querySelector('[data-product-page-back]');
  const close = root.querySelector('a[data-product-page-dismiss]');
  const dismiss = () => {
    if (!window.luxCloseLinkedPage?.('product')) location.replace(close.href);
  };
  back.hidden = !window.luxHasPreviousText?.('product');
  root.querySelectorAll('[data-product-page-back], [data-product-page-dismiss]').forEach(button => {
    button.addEventListener('click', event => { event.preventDefault(); dismiss(); });
  });
  document.body.classList.add('lux-reader-open');
  body.focus({ preventScroll: true });
  body.addEventListener('scroll', () => panel.classList.toggle('is-at-top', body.scrollTop <= 4), { passive: true });
  body.addEventListener('click', event => {
    const link = event.target.closest('a[href^="#"]');
    const target = link?.hash && document.getElementById(link.hash.slice(1));
    if (target && body.contains(target)) { event.preventDefault(); target.scrollIntoView(); }
  });
  document.addEventListener('keydown', event => {
    if (event.key !== 'Escape' || event.defaultPrevented || document.querySelector('dialog[open]')) return;
    const qr = root.querySelector('[data-share-qr]');
    if (!qr.hidden) qr.hidden = true;
    else if (root.contains(document.activeElement)) dismiss();
  });
});
