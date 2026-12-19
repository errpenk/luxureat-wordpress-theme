// Keep complete sentences from one WordPress summary, independent of the match location.
const luxSearchExcerpt = (summary, zh) => {
  const text = (summary || "").replace(/\s+/g, " ").trim();
  const limit = zh ? 90 : 180;
  if (text.length <= limit) return text;
  const start = text.slice(0, limit);
  const sentences = text.slice(0, limit + 1).match(/.*?(?:[。！？]|[.!?](?=\s|$))["”’」』]?/gu) || [];
  let preview = "";
  for (const sentence of sentences) {
    if ((preview + sentence).length > limit) break;
    preview += sentence;
  }
  if (preview) return preview.trim();
  const boundary = Math.max(start.lastIndexOf("，"), start.lastIndexOf(", "), start.lastIndexOf("；"));
  if (boundary >= limit / 2) return start.slice(0, boundary).trimEnd() + "…";
  const space = start.lastIndexOf(" ");
  return (!zh && space > 0 ? start.slice(0, space) : start).trimEnd() + "…";
};

// Fold only the comparison strings. Never change WordPress titles or excerpts.
const luxSearchFold = value => String(value || "").normalize("NFKC").toLowerCase()
  .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
  .replace(/鱼籽酱/g, "鱼子酱").replace(/奥赛特拉/g, "奥西特拉").replace(/贝鲁加/g, "贝鲁迦")
  .replace(/\b(?:oscietra|osetra)\b/g, "oscetra").replace(/\bbaeri\b/g, "baerii")
  .replace(/\b(luxur|caviar)\s+eat\b/g, "$1eat").replace(/\btruffle\s+eat\b/g, "truffleat")
  .replace(/\btruffl\s+elixir\b/g, "trufflelixir").replace(/\btin\s+caviar\b/g, "tincaviar")
  .replace(/(\d)\s*(毫升|千克|公斤|克|ml\b|kg\b|g\b)/g,
    (_, digit, unit) => digit + ({ "毫升": "ml", "千克": "kg", "公斤": "kg", "克": "g" }[unit] || unit))
  .replace(/\s+/g, " ").trim();

const luxSearchFields = new WeakMap();
const luxSearchIndex = item => {
  if (!luxSearchFields.has(item)) {
    const title = luxSearchFold(item.title);
    const name = luxSearchFold([title, item.brand, item.alias, item.unit, item.eyebrow].filter(Boolean).join(" "));
    const text = luxSearchFold(item.searchText || item.text);
    luxSearchFields.set(item, {
      title, name, sku: luxSearchFold(item.sku), text: name + " " + text,
      sizes: new Set(luxSearchFold(item.unit || title).match(/\d+(?:\.\d+)?(?:kg|g|ml)\b/g) || []),
    });
  }
  return luxSearchFields.get(item);
};

const luxSearchMatches = (records, terms) => {
  const query = luxSearchFold(terms.join(" "));
  if (!query) return [];
  const tokens = query.replace(/鲟鱼籽/g, "鱼子酱").replace(/进口服务/g, "进口 服务").replace(/(\d+(?:\.\d+)?(?:kg|g|ml)\b)/g, " $1 ")
    .replace(/([黑白]松露)(油|酱)/g, "$1 $2")
    .replace(/(鱼子酱)(怎么|如何|开封后|保存|空罐)/g, "$1 $2")
    .replace(/(怎么|如何)(保存|吃)/g, " $2 ").replace(/(开封后)(保存)/g, "$1 $2")
    .replace(/\b(?:how to store|how long does (.+?) last|storage|storing)\b/g, "$1 store")
    .replace(/(白松露)和(黑松露)的区别/g, "$1 $2")
    .replace(/\s+vs\.?\s+/g, " ").trim().split(/\s+/);
  const sizes = tokens.filter(t => /^\d+(?:\.\d+)?(?:kg|g|ml)$/.test(t));
  const words = tokens.filter(t => !sizes.includes(t));
  const sizePatterns = sizes.map(size => new RegExp("(^|[^0-9.])" + size.replace(".", "\\.") + "\\b"));
  const info = /保存|怎么|如何|区别|\b(?:how|storage|store|storing|vs|difference)\b/.test(query);
  const quote = /报价|采购|贴牌|自有品牌|品牌进入中国|寄样|询价|批发|\b(?:wholesale|quote|private label|oem|market entry|brand to china|sourcing from china|samples)\b/.test(query);
  const includes = (field, word) => {
    if (word === "store") return /\b(?:stor(?:e|age|ing)|shelf life)\b/.test(field);
    if (word === "tiramisu") return /tiramisu|提拉米苏/.test(field);
    return field.includes(word);
  };
  const hits = [];
  for (const item of records) {
    const {title, name, sku, text, sizes: available} = luxSearchIndex(item);
    const product = item.type === "product";
    const exact = title === query;
    const code = sku === query;
    const enquiry = quote && item.type === "page" && /\/cooperation\/?$/.test(item.href);
    const sizeMatch = sizes.every(size => available.has(size));
    const full = text.includes(query);
    const quotedProduct = product && quote && ((sku && tokens.includes(sku)) ||
      (sku && query.replace(/报价|询价|采购|\bquote\b/g, "").trim() === sku) || (title && query.includes(title)));
    const found = words.every(word => includes(text, word));
    const sizeText = !product && sizePatterns.every(pattern => pattern.test(text));
    if (!(exact || code || enquiry || quotedProduct || (found && (sizeMatch || sizeText)) || (full && !sizes.length))) continue;
    const titleMatch = words.every(word => includes(title, word));
    const nameMatch = words.every(word => includes(name, word));
    const guide = info && ["blog", "recipe", "article"].includes(item.type);
    let score = code ? 1200 : exact ? 1100 : enquiry ? 900 :
      (titleMatch ? 400 : nameMatch ? 350 : 0) + (title.includes(query) ? 80 : 0) +
      (product ? 30 : 0) + (guide ? 180 : 0) + (name.includes(query) ? 20 : 0);
    if (product && !info && titleMatch && /[黑白]松露[酱油]|truffle (oil|sauce)/.test(query)) {
      score += 150 + (title.startsWith(words.join(title.includes("松露") ? "" : " ")) ? 30 : 0);
    }
    if (item.brand && luxSearchFold(item.brand) === query) score = Math.max(score, 800);
    if (quotedProduct) score = Math.max(score, 950);
    hits.push({item, score});
  }
  return hits.sort((a, b) => b.score - a.score || (b.item.sortDate || "").localeCompare(a.item.sortDate || "")).map(hit => hit.item);
};

(() => {
  const trigger = document.querySelector("[data-global-search-open]");
  if (!trigger) return;
  const zh = document.documentElement.lang.startsWith("zh");
  const labels = zh ? {
    title: "全站搜索", placeholder: "搜索网页、产品、文章与展会…", close: "关闭搜索",
    start: "输入关键词搜索全站内容。", empty: "没有找到相关内容。", error: "搜索内容暂时无法加载，请稍后重试。",
    count: (n) => `找到 ${n} 条结果`,
    types: { page: "网页", blog: "知识博客", recipe: "食谱", article: "文章", product: "产品", news: "品牌新闻", event: "展会", gallery: "画廊" },
  } : {
    title: "Search LuxurEat", placeholder: "Search pages, products, articles and events…", close: "Close search",
    start: "Enter a keyword to search the whole site.", empty: "No matching content found.", error: "Search is temporarily unavailable. Please try again.",
    count: (n) => `${n} results`,
    types: { page: "Page", blog: "Knowledge Blog", recipe: "Recipe", article: "Article", product: "Product", news: "Brand News", event: "Event", gallery: "Gallery" },
  };
  const indexUrl = window.LUXUREAT_WP_SEARCH || new URL(`../data/search-index-${zh ? "zh" : "en"}.json`, document.currentScript.src);
  if (!window.LUXUREAT_WP_SEARCH) indexUrl.search = new URL(document.currentScript.src).search;
  const dialog = document.createElement("dialog");
  dialog.className = "lux-search-dialog";
  dialog.id = "lux-global-search";
  dialog.tabIndex = -1;
  dialog.innerHTML = `<div class="lux-search-panel"><header><h2 id="lux-search-title">${labels.title}</h2><button type="button" class="lux-search-close" aria-label="${labels.close}"><svg class="lux-lucide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg></button></header><div class="lux-search-field"><svg class="lux-lucide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg><input type="search" autocomplete="off" aria-label="${labels.title}" placeholder="${labels.placeholder}"></div><p class="lux-search-status" role="status" aria-live="polite">${labels.start}</p><div class="lux-search-results"></div><nav class="lux-search-pages" hidden></nav></div>`;
  dialog.setAttribute("aria-labelledby", "lux-search-title");
  document.body.append(dialog);
  trigger.setAttribute("aria-controls", dialog.id);
  const input = dialog.querySelector("input");
  const status = dialog.querySelector(".lux-search-status");
  const results = dialog.querySelector(".lux-search-results");
  const pages = dialog.querySelector('.lux-search-pages');
  const hrefFor = (item) => {
    if (item.type === "product" && item.readerHref) return item.readerHref;
    if (window.LUXUREAT_WP_SEARCH || location.pathname.endsWith(".html")) return item.href;
    const prefix = zh ? "" : "/en";
    const detail = item.href.match(/^(blog|recipe|product)\.html\?(?:article|recipe|product)=([^&#]+)/);
    if (detail) return `${prefix}/${detail[1]}/${detail[2]}/`;
    const news = item.href.match(/^brand\.html#news-(.+)$/);
    if (news) return `${prefix}/news/${news[1]}/`;
    const [page, suffix = ""] = item.href.split(/(?=[#?])/);
    return `${prefix}/${page === "index.html" ? "" : `${page.replace(/\.html$/, "")}/`}${suffix}`;
  };
  const normalize = (value) => value.normalize("NFKC").toLocaleLowerCase();
  const blogDates = () => window.LUXUREAT_WP_SEARCH || location.pathname.endsWith(".html") ? Promise.resolve({}) : fetch("/luxureat-search-dates.json")
    .then((response) => response.ok ? response.json() : {}).catch(() => ({}));
  let records, preview, warming;
  const waiting = zh ? "正在搜索全文…" : "Searching the full text…";
  const request = async url => {
    const response = await (window.luxFetchProduct || fetch)(url, {cache: "no-cache"});
    if (!response.ok) throw new Error("Index unavailable");
    return response.json();
  };
  // Only warm a compact index on deliberate intent. Never replace full results
  // with a slower preview, or present a partial match count as final.
  const warm = () => {
    if (!window.LUXUREAT_WP_SEARCH || warming || records || navigator.connection?.saveData) return;
    const url = new URL(indexUrl, location.href);
    url.searchParams.set("view", "quick");
    warming = request(url).then(items => {
      if (records || failed || !Array.isArray(items)) return;
      preview = items;
      if (dialog.open) render();
    }).catch(() => { warming = undefined; });
  };
  trigger.addEventListener("pointerenter", warm);
  trigger.addEventListener("focus", warm);
  trigger.addEventListener("pointerdown", warm, {passive: true});
  let loading, failed;
  let matches = [];
  const renderPage = (page, size) => {
    results.scrollTop = 0;
    results.replaceChildren();
    const fragment = document.createDocumentFragment();
    for (const item of matches.slice((page - 1) * size, page * size)) {
      const link = document.createElement("a");
      link.className = "lux-search-result";
      link.href = hrefFor(item);
      // A same-page hash change alone does not initialize the catalogue dialog.
      if (item.type === "product" && item.readerHref && link.pathname === location.pathname) {
        const id = link.hash.slice("#product-".length);
        if (window.LUXUREAT_PRODUCT_DATA?.products?.[id] && document.querySelector(".lux-product-detail")) {
          link.dataset.productOpen = id;
          link.addEventListener("click", event => {
            if (!event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey) dialog.close();
          });
        }
      }
      const meta = document.createElement("span");
      meta.className = "lux-search-result-meta";
      meta.textContent = [labels.types[item.type], item.date].filter(Boolean).join(" · ");
      const title = document.createElement("strong");
      title.textContent = item.title;
      const excerpt = document.createElement("span");
      excerpt.className = "lux-search-result-excerpt";
      excerpt.textContent = luxSearchExcerpt(item.summary ?? item.text, zh);
      link.append(meta, title);
      if (excerpt.textContent) link.append(excerpt);
      fragment.append(link);
    }
    results.append(fragment);
  };
  const pagination = luxCreatePagination(pages, { total: () => matches.length, pageSize: 10, adjustable: false, responsive: true, scrollTarget: results, onChange: renderPage });
  const render = () => {
    const terms = normalize(input.value.trim()).split(/\s+/).filter(Boolean);
    matches = terms.length && (records || preview) ? luxSearchMatches(records || preview, terms) : [];
    status.textContent = !terms.length ? labels.start : failed ? labels.error : !records ? waiting : matches.length ? labels.count(matches.length) : labels.empty;
    pages.hidden = matches.length <= 10;
    pagination.reset();
  };
  // Mobile keyboards can shrink the visible viewport without resizing 100dvh.
  const viewport = window.visualViewport;
  const fitSearch = () => {
    if (!viewport || viewport.scale !== 1) return;
    dialog.style.setProperty("--lux-search-height", viewport.height + "px");
    dialog.style.setProperty("--lux-search-top", viewport.offsetTop + "px");
  };
  dialog.addEventListener("close", () => {
    viewport?.removeEventListener("resize", fitSearch);
    viewport?.removeEventListener("scroll", fitSearch);
    dialog.style.removeProperty("--lux-search-height");
    dialog.style.removeProperty("--lux-search-top");
  });
  trigger.addEventListener("click", async () => {
    dialog.showModal();
    fitSearch();
    viewport?.addEventListener("resize", fitSearch);
    viewport?.addEventListener("scroll", fitSearch);
    dialog.focus();
    if (records) return;
    failed = false;
    render();
    loading ||= Promise.all([request(indexUrl), blogDates()]).then(([items, dates]) => { records = items.map((item) => {
      const slug = item.type === "blog" && item.href.match(/^blog\.html\?article=([^&#]+)/)?.[1];
      const published = slug ? dates[`${zh ? "zh" : "en"}-academy-${slug}`] : undefined;
      return { ...item, date: published?.slice(0, 10) || item.date, sortDate: published || item.sortDate || item.date, searchText: normalize(`${item.title} ${item.text}`) };
    }); render(); });
    try { await loading; } catch { loading = warming = preview = undefined; failed = true; render(); }
  });
  input.addEventListener("input", render);
  dialog.querySelector(".lux-search-close").addEventListener("click", () => dialog.close());
  dialog.addEventListener("click", (event) => { if (event.target === dialog) dialog.close(); });
})();
