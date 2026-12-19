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

const luxSearchRank = (item, terms) => {
  const title = item.title.normalize("NFKC").toLocaleLowerCase();
  const titleMatch = terms.every(term => title.includes(term));
  return (item.type === "product" ? 2 : 0) + Number(titleMatch);
};

const luxSearchMatches = (records, terms) => records
  .filter(item => terms.every(term => item.searchText.includes(term)))
  .sort((a, b) => luxSearchRank(b, terms) - luxSearchRank(a, terms) || b.sortDate.localeCompare(a.sortDate));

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
  let records;
  let loading;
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
    matches = terms.length && records ? luxSearchMatches(records, terms) : [];
    status.textContent = !terms.length ? labels.start : !records ? labels.start : matches.length ? labels.count(matches.length) : labels.empty;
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
    status.textContent = labels.start;
    loading ||= Promise.all([fetch(indexUrl, window.LUXUREAT_WP_SEARCH ? { cache: "no-store" } : {}).then((response) => {
      if (!response.ok) throw new Error(`Search index: ${response.status}`);
      return response.json();
    }), blogDates()]).then(([items, dates]) => { records = items.map((item) => {
      const slug = item.type === "blog" && item.href.match(/^blog\.html\?article=([^&#]+)/)?.[1];
      const published = slug ? dates[`${zh ? "zh" : "en"}-academy-${slug}`] : undefined;
      return { ...item, date: published?.slice(0, 10) || item.date, sortDate: published || item.sortDate || item.date, searchText: normalize(`${item.title} ${item.text}`) };
    }); render(); });
    try { await loading; } catch { loading = undefined; status.textContent = labels.error; }
  });
  input.addEventListener("input", render);
  dialog.querySelector(".lux-search-close").addEventListener("click", () => dialog.close());
  dialog.addEventListener("click", (event) => { if (event.target === dialog) dialog.close(); });
})();
