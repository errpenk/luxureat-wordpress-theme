(() => {
  const shared = window.LUXUREAT_SHARED;
  const guide = shared?.purchaseGuide;
  if (!guide?.groups?.length || !window.HTMLDialogElement?.prototype.showModal || document.getElementById("purchase-tab")) return;

  const en = guide.lang === "en";
  const label = (zh, english) => en ? english : zh;
  const host = document.createElement("div");
  host.id = "purchase-tab";
  host.lang = guide.lang;
  if (document.querySelector("[data-product-page-reader]")) host.dataset.productPage = "";
  host.hidden = true;
  const root = host.attachShadow({mode: "open"});
  const find = selector => root.querySelector(selector);
  const close = label("关闭", "Close");
  const personal = label("个人购买", "Personal orders");
  const bulk = label("批量采购", "Bulk orders");
  const back = label("返回", "Back");
  const refresh = label("换一款同风味商品", "Show another product with this flavor");
  const use = label(["餐厅", "酒店", "经销商", "其他"], ["Restaurant", "Hotel", "Distributor", "Other"]);
  const repeat = label(["单次", "每周", "每月", "待定"], ["Once", "Weekly", "Monthly", "Not sure"]);
  const cadence = label(["单次采购", "每周补货", "每月补货", "频率待定"], repeat);
  const tabMarks = '<img class="lux" alt=""><i class="rule" aria-hidden="true"></i><img class="caviar" alt="">';
  const navigation = (step, text) => `<div class="order-nav"><button type="button" data-view="start">${back}</button><button type="button" data-view="${step}">${text}</button></div>`;

  // Static controls only. All editorial fields are inserted as text or URL properties.
  root.innerHTML = `
    <button class="tab" id="trigger" type="button" aria-haspopup="dialog" aria-controls="purchase" aria-expanded="false">${tabMarks}</button>
    <dialog id="purchase" autofocus aria-labelledby="caviar-title" aria-describedby="intro">
      <button type="button" class="close" aria-label="${close}"></button>
      <div class="panel">
        <div class="visual"><div class="photo-pan"><img alt=""></div></div>
        <div class="copy">
          <section id="start">
            <div class="emblem"><img class="lux" alt=""><img class="caviar" alt=""></div>
            <h2 id="caviar-title"></h2>
            <p id="intro"></p>
            <div class="branch-actions">
              <button type="button" class="action" data-view="personal">${personal}</button>
              <button type="button" class="action" data-view="bulk">${bulk}</button>
            </div>
          </section>
          <section class="order" id="personal" hidden aria-labelledby="personal-title">
            ${navigation("bulk", bulk)}
            <h2 tabindex="-1" id="personal-title">${label("你喜欢哪种风味？", "Which flavors do you enjoy?")}</h2>
            <fieldset id="flavors" aria-labelledby="personal-title"><div class="choices"></div></fieldset>
            <article id="suggestion" aria-live="polite" aria-atomic="true">
              <div class="tin-view"><img id="tin" alt=""></div>
              <div class="match">
                <div class="productline"><div id="brandline" lang="en"></div><div class="pager">
                  <button type="button" class="next" aria-controls="suggestion" aria-label="${refresh}" title="${refresh}"><svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false" class="lucide lucide-refresh-cw" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/></svg></button>
                </div></div>
                <h3 id="product-name"></h3><p id="personal-help"></p>
              </div>
            </article>
            <div class="branch-actions">
              <a class="action" id="detail">${label("查看商品", "View product")}</a>
              <a class="action primary" id="ask">${label("咨询这款", "Ask about it")}</a>
            </div>
          </section>
          <section class="order" id="bulk" hidden aria-labelledby="bulk-title">
            ${navigation("personal", personal)}
            <h2 tabindex="-1" id="bulk-title">${bulk}</h2>
            <p class="hint" id="bulk-help">${label("选择采购场景和频率，再填写数量和收货地。", "Choose your business type and order frequency, then enter the quantity and delivery location.")}</p>
            <fieldset id="use"><legend>${label("采购场景", "Business type")}</legend><div class="choices"></div></fieldset>
            <fieldset id="repeat"><legend>${label("采购频率", "Order frequency")}</legend><div class="choices"></div></fieldset>
            <a class="action primary" id="quote">${label("填写企业询价单", "Request a quote")}</a>
          </section>
          <div class="social" role="group" aria-label="${label("联系我们", "Contact us")}"></div>
        </div>
      </div>
    </dialog>
    <dialog id="weixin" autofocus aria-labelledby="qr-title">
      <button type="button" class="close" aria-label="${close}"></button>
      <div class="details">
        <h2 id="qr-title">${label("微信咨询", "Contact us on WeChat")}</h2>
        <img alt="${label("微信二维码", "WeChat QR code")}">
        <p>${label("扫码添加或点击复制微信号", "Scan the code or copy the WeChat ID.")}</p>
        <button id="copy-id" type="button"><span></span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" aria-hidden="true"><rect x="8" y="8" width="13" height="13" rx="1"/><path d="M5 16H3V3h13v2"/></svg></button>
        <p id="reply" role="status"></p>
      </div>
    </dialog>`;

  const trigger = find("#trigger");
  // Only the home hero has room for both marks beside the mobile content.
  if (document.querySelector("body.lux-home-page > .lux-home-hero")) {
    const syncHero = () => host.toggleAttribute("data-home-top", window.scrollY <= 1);
    window.addEventListener("scroll", syncHero, {passive:true});
    window.addEventListener("pageshow", syncHero);
    syncHero();
  }
  // Keep the tab flush with the visible edge when pinch zoom pans the viewport.
  const viewport = window.visualViewport;
  if (viewport) {
    const alignTab = () => {
      trigger.style.left = viewport.offsetLeft > 0 ? viewport.offsetLeft + "px" : "";
      trigger.style.top = viewport.scale > 1 ? viewport.offsetTop + viewport.height / 2 + "px" : "";
    };
    viewport.addEventListener("scroll", alignTab, {passive:true});
    viewport.addEventListener("resize", alignTab);
    alignTab();
  }
  const buy = find("#purchase");
  const wx = find("#weixin");
  const [subject, ...qualifiers] = guide.title.split(" · ");
  trigger.setAttribute("aria-label", guide.title);
  find("#caviar-title").textContent = subject;
  if (qualifiers.length) {
    const strong = document.createElement("strong");
    strong.textContent = "· " + qualifiers.join(" · ");
    find("#caviar-title").append(" ", strong);
  }
  find("#intro").textContent = guide.intro;
  for (const [selector, image] of [[".lux", guide.logo], [".caviar", guide.partner]]) {
    root.querySelectorAll(selector).forEach(node => {
      node.alt = image.alt;
      node.src = image.src;
    });
  }

  function choices(id, values) {
    const container = find("#" + id + " .choices");
    values.forEach((value, i) => {
      const row = document.createElement("label");
      const radio = document.createElement("input");
      radio.type = "radio";
      radio.name = id;
      radio.value = i;
      radio.checked = id === "flavors" && i === 0;
      const span = document.createElement("span");
      span.textContent = value;
      row.append(radio, span);
      container.append(row);
    });
  }
  choices("flavors", guide.groups.map(group => group.label));
  choices("use", use);
  choices("repeat", repeat);

  const positions = guide.groups.map(() => 0);
  const selectionKey = "luxureat_purchase_selection";
  const selected = id => find("#" + id + " :checked")?.value;
  function rememberSelection() {
    const index = selected("flavors");
    const state = {
      view: buy.dataset.step || "start",
      slug: guide.groups[index].items[positions[index]].slug,
      use: selected("use"), repeat: selected("repeat")
    };
    try { sessionStorage.setItem(selectionKey, JSON.stringify(state)); }
    catch { /* The controls still retain their state on this page. */ }
  }
  function restoreSelection() {
    // Re-read on each manual open, including after a Back/Forward cache restore.
    let state;
    try { state = JSON.parse(sessionStorage.getItem(selectionKey)); }
    catch { return; }
    if (!state) return;
    // Only use products that are still published in the current language.
    const index = guide.groups.findIndex(group => group.items.some(item => item.slug === state.slug));
    if (index >= 0) {
      positions[index] = guide.groups[index].items.findIndex(item => item.slug === state.slug);
      find('#flavors input[value="' + index + '"]').checked = true;
    }
    for (const id of ["use", "repeat"]) {
      find("#" + id).querySelectorAll("input").forEach(radio => radio.checked = radio.value === state[id]);
    }
    updateBulk();
    if (state.view === "bulk" && guide.cooperation) changeView("bulk", false);
    else if (state.view === "personal" && index >= 0) changeView("personal", false);
    else changeView("start", false);
  }
  function inquiry(selector, url, anchor, fields) {
    const link = find(selector);
    link.hidden = !url;
    if (url) link.href = url + "#" + anchor + "&product=" + encodeURIComponent(fields.filter(Boolean).join(" · "));
  }
  function updatePersonal(advance = false) {
    const index = Number(selected("flavors"));
    const group = guide.groups[index];
    const count = group.items.length;
    if (advance) positions[index] = (positions[index] + 1) % count;
    const product = group.items[positions[index]];
    const photo = find("#tin");
    photo.src = product.image;
    photo.dataset.slug = product.slug;
    photo.dataset.brand = product.brand;
    const [name, subtitle] = product.title.split(" · ");
    const clean = text => text.replace(/\s*[(（]([^()（）]+)[)）]$/, (match, value) => value === product.brand ? "" : match);
    const shortName = clean(name);
    find("#brandline").textContent = [product.brand, !en && subtitle && clean(subtitle).replace(/ (?:Blue )?Tin$/, "")].filter(Boolean).join(" · ");
    find("#product-name").textContent = shortName;
    find("#personal-help").textContent = product.description;
    find(".pager").hidden = count < 2;
    find("#personal").classList.toggle("one", count < 2);
    find("#detail").href = product.url;
    inquiry("#ask", guide.contact, "brand-consultation", [guide.title, personal, product.brand, shortName, group.label]);
    if (advance && !matchMedia("(prefers-reduced-motion: reduce)").matches) {
      find(".next svg").animate([{transform:"rotate(0deg)"}, {transform:"rotate(180deg)"}], {duration:320, easing:"ease-out"});
    }
  }
  function updateBulk() {
    inquiry("#quote", guide.cooperation, "inquiry", [guide.title, bulk, use[selected("use")], cadence[selected("repeat")]]);
  }
  buy.addEventListener("change", event => {
    if (event.target.name === "flavors") updatePersonal();
    else updateBulk();
    rememberSelection();
  });
  find(".next").addEventListener("click", () => {
    updatePersonal(true);
    rememberSelection();
  });
  updateBulk();
  if (!guide.cooperation) root.querySelectorAll('[data-view="bulk"]').forEach(button => button.hidden = true);
  function changeView(name, focus = true) {
    const previous = buy.dataset.step;
    const home = name === "start";
    if (home) delete buy.dataset.step;
    else buy.dataset.step = name;
    buy.querySelectorAll("section").forEach(section => section.hidden = section.id !== name);
    buy.setAttribute("aria-labelledby", home ? "caviar-title" : name + "-title");
    buy.setAttribute("aria-describedby", home ? "intro" : name + "-help");
    if (name === "personal") updatePersonal();
    find("#" + name).scrollTop = 0;
    if (focus) {
      const next = home ? find('#start [data-view="' + previous + '"]') : find("#" + name + "-title");
      next?.focus({preventScroll:true});
    }
  }
  buy.querySelectorAll("[data-view]").forEach(button => {
    button.addEventListener("click", () => {
      changeView(button.dataset.view);
      rememberSelection();
    });
  });

  // A fragment-only navigation won't run the form initializer a second time.
  // Apply the new selection in place without reloading the visitor's draft.
  buy.addEventListener("click", event => {
    const link = event.target.closest("a.action[href]");
    if (!link || event.defaultPrevented || event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    if (link.origin !== location.origin || link.pathname !== location.pathname) return;
    if (link.id === "detail") {
      event.preventDefault();
      buy.close();
      return;
    }
    const section = document.getElementById(link.id === "quote" ? "inquiry" : "brand-consultation");
    const field = section?.querySelector('[data-contact-form] [name="product_industry"]');
    const product = new URLSearchParams(link.hash.slice(1)).get("product");
    if (!field || !product) return;
    event.preventDefault();
    buy.close();
    history.replaceState(history.state, "", link.hash);
    field.value = product.slice(0, 120);
    field.dispatchEvent(new Event("input", {bubbles:true}));
    section.scrollIntoView();
  });

  // Destinations, labels and the account itself follow the published footer
  // and WeChat block for the current locale. Never retain a historical ID.
  const social = find(".social");
  function direct(app, protocol, text, icon) {
    const source = document.querySelector('.lux-footer a[href^="' + protocol + ':"]');
    if (!source) return;
    const link = document.createElement("a");
    link.className = "direct";
    link.dataset.app = app;
    link.href = source.href;
    link.title = source.textContent.trim();
    link.setAttribute("aria-label", text + " " + link.title);
    link.innerHTML = icon;
    social.append(link);
  }
  direct("phone", "tel", label("电话", "Call"), '<svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.08 4.18 2 2 0 0 1 4.06 2h3a2 2 0 0 1 2 1.72c.12.91.33 1.8.62 2.65a2 2 0 0 1-.45 2.11L8 9.71a16 16 0 0 0 6.29 6.29l1.23-1.23a2 2 0 0 1 2.11-.45c.85.29 1.74.5 2.65.62A2 2 0 0 1 22 16.92z"></path></svg>');
  direct("mail", "mailto", label("邮箱", "Email"), '<svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"></rect><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path></svg>');
  const account = document.createElement("template");
  account.innerHTML = shared.productWechatHtml || "";
  const qr = account.content.querySelector(".lux-product-wechat img[src]");
  const wechat = account.content.querySelector(".lux-wechat-copy b")?.textContent.trim();
  for (const app of ["wechat", "rednote", "douyin"]) {
    const icon = document.querySelector('.lux-footer-social img[src*="/' + app + '.svg"]');
    const source = icon?.closest("button,a");
    if (!source) continue;
    const link = document.createElement(app === "wechat" ? "button" : "a");
    if (app === "wechat") {
      if (!qr || !wechat) continue;
      link.type = "button";
      link.addEventListener("click", () => {
        find("#weixin img").src = qr.getAttribute("src");
        find("#copy-id span").textContent = wechat;
        find("#copy-id").setAttribute("aria-label", label("复制微信号", "Copy WeChat ID") + " " + wechat);
        wx.showModal();
      });
    } else {
      if (!source.matches('a[href^="https://"]')) continue;
      link.href = source.href;
      link.rel = "noopener noreferrer";
    }
    link.dataset.app = app;
    link.title = source.textContent.trim();
    link.setAttribute("aria-label", link.title);
    const img = document.createElement("img");
    img.alt = "";
    img.src = icon.src;
    link.append(img);
    social.append(link);
  }
  find("#copy-id").addEventListener("click", async () => {
    try {
      await navigator.clipboard.writeText(wechat);
      find("#reply").textContent = label("微信号已复制", "WeChat ID copied");
    } catch {
      const range = document.createRange();
      range.selectNodeContents(find("#copy-id span"));
      const selection = window.getSelection();
      selection.removeAllRanges();
      selection.addRange(range);
      find("#reply").textContent = label("请手动复制微信号", "Select and copy the WeChat ID.");
    }
  });
  wx.addEventListener("close", () => {find("#reply").textContent = "";});
  // Escape belongs to the top dialog, even above a product reader.
  root.addEventListener("keydown", event => {
    if (event.key === "Escape" && (buy.open || wx.open)) event.stopPropagation();
  });
  for (const dialog of [buy, wx]) {
    dialog.querySelector(".close").addEventListener("click", () => dialog.close());
    let outside = false;
    dialog.addEventListener("pointerdown", event => {outside = event.target === dialog;});
    dialog.addEventListener("click", event => {
      if (outside && event.target === dialog) dialog.close();
      outside = false;
    });
  }

  let returnToTrigger = false;
  function openGuide(fromKeyboard = false) {
    if (buy.open || document.querySelector("dialog[open]")) return;
    returnToTrigger = fromKeyboard;
    const photo = find(".visual img");
    if (!photo.hasAttribute("src")) {
      photo.alt = guide.photo.alt;
      photo.src = guide.photo.src;
    }
    buy.showModal();
    if (!fromKeyboard) buy.focus({preventScroll:true});
    trigger.setAttribute("aria-expanded", "true");
    trigger.style.visibility = "hidden";
    document.documentElement.classList.add("lux-purchase-open");
  }
  trigger.addEventListener("click", event => {
    restoreSelection();
    openGuide(event.detail === 0);
  });
  buy.addEventListener("close", () => {
    document.documentElement.classList.remove("lux-purchase-open");
    trigger.setAttribute("aria-expanded", "false");
    trigger.style.visibility = "";
    // The automatic welcome has no invoking button to receive focus.
    if (returnToTrigger) trigger.focus({preventScroll:true});
  });
  window.addEventListener("pagehide", () => {
    if (wx.open) wx.close();
    if (buy.open) buy.close();
    document.documentElement.classList.remove("lux-purchase-open");
  });
  function offerGuide() {
    if (!shared.openPurchase || host.hidden) return;
    delete shared.openPurchase;
    if (!location.hash) openGuide();
  }
  document.addEventListener("lux:purchase-ready", offerGuide);
  const css = document.createElement("link");
  css.rel = "stylesheet";
  css.href = guide.style;
  css.addEventListener("load", () => {
    host.hidden = false;
    offerGuide();
  }, {once:true});
  root.prepend(css);
  document.body.append(host);
})();
