const academyRuntimeUrl = new URL(document.currentScript.src);
const academyScriptUrl = (path) => {
  const url = new URL(path, academyRuntimeUrl);
  url.search = academyRuntimeUrl.search;
  return url;
};
let academyReaderLoading;
const academyArticleLoading = new Map();
const loadScript = (path) => new Promise((resolve) => {
  const script = document.createElement("script");
  script.src = academyScriptUrl(path);
  script.onload = () => resolve(true);
  script.onerror = () => resolve(false);
  document.body.appendChild(script);
});
const loadAcademyReader = () => {
  if (window.luxReaderReady) return Promise.resolve(true);
  return academyReaderLoading ||= loadScript("journal.js").then(async (loaded) => {
    if (document.readyState === "loading") await new Promise((resolve) => document.addEventListener("DOMContentLoaded", resolve, { once: true }));
    const ready = loaded && Boolean(window.luxReaderReady);
    if (!ready) academyReaderLoading = undefined;
    return ready;
  });
};
const applyAcademyCms = () => {
  for (const [key, cms] of Object.entries(window.LUXUREAT_CMS?.blog || {})) {
    const id = key.split(":")[0];
    for (const articles of [window.LUXUREAT_ACADEMY_DATA?.articles, window.LUXUREAT_ARTICLE_DATA?.articles]) {
      if (articles && Object.hasOwn(articles, id)) Object.assign(articles[id], { title: cms.title, intro: cms.intro, ...(cms.date ? { date: cms.date } : {}), ...(cms.cmsHtml !== undefined ? { cmsHtml: cms.cmsHtml } : {}), ...(cms.image ? { image: cms.image } : {}) });
    }
  }
};
applyAcademyCms();
// Start the first two responsive body pictures as soon as the requested
// article arrives, before mounting its text triggers additional font files.
function warmAcademyImages(html) {
  if (!html || !matchMedia("(min-width: 1024px)").matches || navigator.connection?.saveData || /(^|-)2g$/.test(navigator.connection?.effectiveType || "")) return;
  const template = document.createElement("template");
  template.innerHTML = html;
  const images = template.content.querySelectorAll("img[srcset]");
  for (const image of Array.from(images).slice(0, 2)) {
    if (image.closest("picture") || !image.srcset || !image.getAttribute("src")) continue;
    const warm = new Image();
    warm.fetchPriority = "high";
    warm.sizes = "min(675px, 60vw)";
    warm.srcset = image.srcset;
    warm.src = image.getAttribute("src");
  }
}

let academyIndexRequest;
const ensureAcademyIndex = () => {
  if (window.LUXUREAT_ACADEMY_DATA || !window.LUXUREAT_ACADEMY_URL) return Promise.resolve();
  return academyIndexRequest ||= (window.luxFetchProduct || fetch)(window.LUXUREAT_ACADEMY_URL, {cache: 'no-cache'})
    .then(response => {
      if (!response.ok) throw new Error('Article list unavailable');
      return response.json();
    }).then(data => {
      if (!data?.articles || !Array.isArray(data.order)) throw new Error('Invalid article list');
      window.LUXUREAT_ACADEMY_DATA = data;
      window.LUXUREAT_ARTICLE_DATA ||= {articles: {}};
      Object.assign(window.LUXUREAT_ARTICLE_DATA.articles, data.articles);
      applyAcademyCms();
    }).catch(error => { academyIndexRequest = undefined; throw error; });
};
const loadAcademyArticle = (id) => {
  if (!/^(?:zh|en)-academy-[a-z0-9-]+$/.test(id)) return Promise.resolve(false);
  const articles = window.LUXUREAT_ARTICLE_DATA?.articles || {};
  const cached = Object.hasOwn(articles, id) ? articles[id] : undefined;
  const cms = window.LUXUREAT_CMS?.blog?.[`${id}:${id.startsWith('zh-') ? 'zh' : 'en'}`];
  if (window.LUXUREAT_WP_CONTENT && cached?.cmsHtml !== undefined) return loadAcademyReader();
  if (!window.LUXUREAT_WP_CONTENT && cached?.sections && (!cms || cached.cmsHtml)) return loadAcademyReader();
  if (academyArticleLoading.has(id)) return academyArticleLoading.get(id);
  const loading = (async () => {
    if (window.LUXUREAT_WP_CONTENT) {
      try {
        const lang = id.startsWith('zh-') ? 'zh' : 'en';
        const [response] = await Promise.all([(window.luxFetchContent || fetch)(`${window.LUXUREAT_WP_CONTENT}blog/${lang}/${encodeURIComponent(id)}`, { cache: 'no-store' }), ensureAcademyIndex()]);
        if (!response.ok) throw new Error('Article request failed');
        const record = await response.json();
        if (record.source !== id || record.lang !== lang || record.kind !== 'blog' || typeof record.cmsHtml !== 'string') throw new Error('Article identity mismatch');
        window.LUXUREAT_CMS ||= {};
        window.LUXUREAT_CMS.blog ||= {};
        window.LUXUREAT_CMS.blog[`${id}:${lang}`] = record;
        const index = window.LUXUREAT_ACADEMY_DATA?.articles?.[id];
        if (!index) return false;
        window.LUXUREAT_ARTICLE_DATA ||= { articles: {} };
        window.LUXUREAT_ARTICLE_DATA.articles[id] = { ...index, ...record, sections: [] };
        warmAcademyImages(record.cmsHtml);
        return await loadAcademyReader();
      } catch {
        return false;
      }
    }
    const ready = await loadScript(`../data/academy-articles/${encodeURIComponent(id)}.js`);
    if (ready) {
      applyAcademyCms();
      if (!Object.hasOwn(window.LUXUREAT_ARTICLE_DATA?.articles || {}, id)) return false;
      const article = window.LUXUREAT_ARTICLE_DATA.articles[id];
      if (window.LUXUREAT_CMS?.blog?.[`${id}:${id.startsWith('zh-') ? 'zh' : 'en'}`]) {
        try {
          const url = new URL(`${id.startsWith('zh-') ? '' : 'en/'}blog/${encodeURIComponent(article.slug)}/`, location.origin);
          const response = await fetch(url);
          if (!response.ok) throw new Error('Article request failed');
          const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
          const content = doc.querySelector('.lux-reader-copy');
          if (!content) throw new Error('Article content missing');
          article.cmsHtml = content.innerHTML;
        } catch {
          return false;
        }
      }
    }
    return ready && loadAcademyReader();
  })();
  academyArticleLoading.set(id, loading);
  loading.then((ready) => { if (!ready) academyArticleLoading.delete(id); });
  return loading;
};
window.luxLoadAcademyArticle = loadAcademyArticle;
const academyHashId = location.hash.startsWith("#reader-") ? decodeURIComponent(location.hash.slice(8)) : document.querySelector('[data-text-kind="blog"]')?.dataset.textEntry;
if (window.LUXUREAT_ACADEMY_DATA?.articles?.[academyHashId] || (window.LUXUREAT_ACADEMY_URL && /^(zh|en)-academy-/.test(academyHashId))) loadAcademyArticle(academyHashId);
else if (/^(?:zh|en)-recipe-[a-z0-9-]+$/.test(academyHashId)) loadScript("../data/journal.js").then((ready) => ready && loadAcademyReader());
const academyTriggerSelector = '[data-reader-open*="-academy-"], [data-reader-related*="-academy-"]';
const academyTriggerId = (trigger) => trigger?.dataset.readerOpen || trigger?.dataset.readerRelated;
["pointerover", "focusin", "touchstart"].forEach((type) => document.addEventListener(type, (event) => {
  const id = academyTriggerId(event.target.closest?.(academyTriggerSelector));
  if (id) loadAcademyArticle(id);
}, { passive: true }));
document.addEventListener("click", (event) => {
  const trigger = event.target.closest?.(academyTriggerSelector);
  const id = academyTriggerId(trigger);
  if (!id) return;
  const article = window.LUXUREAT_ARTICLE_DATA?.articles?.[id];
  const cms = window.LUXUREAT_CMS?.blog?.[`${id}:${id.startsWith('zh-') ? 'zh' : 'en'}`];
  if (window.luxReaderReady && article?.sections && (window.LUXUREAT_WP_CONTENT ? article.cmsHtml !== undefined : (!cms || article.cmsHtml))) return;
  if (trigger.nextElementSibling?.classList.contains("lux-reader-load-error")) trigger.nextElementSibling.remove();
  event.preventDefault();
  event.stopImmediatePropagation();
  // The loading view detaches the clicked card. Capture its context before replacing it.
  const nested = Boolean(trigger.closest?.(".lux-reader-body"));
  // Load the reader alongside the body so a first click does not wait for two round trips.
  const opening = loadAcademyReader().then((ready) => ready ? window.luxReaderLoading?.(article?.title || window.LUXUREAT_ACADEMY_DATA?.articles?.[id]?.title, nested ? id : null) : undefined);
  loadAcademyArticle(id).then(async (ready) => {
    const isCurrent = await opening;
    if (isCurrent && !isCurrent()) return;
    if (ready) window.luxOpenReader(id, nested);
    else if (window.luxReaderError) window.luxReaderError(article?.title || window.LUXUREAT_ACADEMY_DATA?.articles?.[id]?.title || "", id, "blog");
    else window.luxReaderLoadError(trigger);
  });
}, true);

function initCaviarAcademy() {
  const data = window.LUXUREAT_ACADEMY_DATA;
  window.luxResponsiveData?.(data);
  const list = document.querySelector("[data-academy-list]");
  const latest = document.querySelector("[data-academy-latest]");
  const search = document.querySelector("[data-academy-search]");
  const count = document.querySelector("[data-academy-count]");
  const empty = document.querySelector("[data-academy-empty]");
  if (!data || !list || !latest || !search) return;

  const lang = document.documentElement.lang?.startsWith("zh") ? "zh" : "en";
  const copy = lang === "zh"
    ? { read: "阅读文章", latest: "最新文章", empty: "未找到相关文章", topics: "内容专题", all: "全部", tartare: "塔塔料理", culture: "探索意大利", caviar: "鱼子酱学院", olive: "橄榄油学院", pizza: "披萨学院", gelato: "意式手工冰淇淋", nutrition: "营养与配料", truffle: "松露学院", dictionary: "意大利美食词典", producers: "生产者、工艺师与产地故事" }
    : { read: "Read article", latest: "Latest posts", empty: "No articles found", topics: "Topics", all: "All", tartare: "Tartare", culture: "Explore Italy", caviar: "Caviar Academy", olive: "Olive Oil Academy", pizza: "Pizza Academy", gelato: "Italian Gelato", nutrition: "Nutrition & Ingredients", truffle: "Truffle Academy", dictionary: "Italian Food Dictionary", producers: "Producers, Masters & Stories of Place" };
  const escapeHtml = (value) => String(value).replace(/[&<>"']/g, (char) => ({
    "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;",
  }[char]));
  const articles = data.order.map((slug) => data.articles[`${lang}-academy-${slug}`]).filter(Boolean)
    .sort((a, b) => data.ordered ? 0 : (b.date || "").localeCompare(a.date || ""));
  const articleHref = (article) => location.pathname.endsWith(".html")
    ? `blog.html?article=${encodeURIComponent(article.slug)}`
    : `${encodeURIComponent(article.slug)}/`;

  // Share the large covers already loading for nearby cards with the latest rail.
  const nearby = new Set(articles.slice(0, 3));
  const art = (article, compact = false) => {
    if (!article.image) return `<span class="lux-academy-card-art ${escapeHtml(article.artClass || "is-caviar")}" role="img" aria-label="${escapeHtml(article.imageAlt || article.title)}"></span>`;
    const first = !compact && article === articles[0];
    const small = compact && !nearby.has(article) && article.imageSrcset ? `srcset="${escapeHtml(article.imageSrcset)}" sizes="76px"` : "";
    return `<img ${first ? 'loading="eager" fetchpriority="high"' : 'loading="lazy"'} decoding="async" ${small} src="${escapeHtml(window.luxImageSource(article.image, true))}" alt="${escapeHtml(article.imageAlt || article.title)}">`;
  };
  list.innerHTML = articles.map(article => `
    <article class="lux-academy-card lux-reader-card${article.wideCover ? " is-wide-cover" : ""}" data-academy-item data-academy-topic="${escapeHtml(article.topic || "caviar")}" data-academy-search-text="${escapeHtml(`${article.title} ${article.intro} ${article.topicLabel || ""}`.toLowerCase())}">
      <button class="lux-academy-card-media lux-reader-media" type="button" data-reader-open="${lang}-academy-${escapeHtml(article.slug)}" aria-label="${copy.read}: ${escapeHtml(article.title)}">
        ${art(article)}
        <span class="lux-reader-cta">${copy.read}</span>
      </button>
      <div class="lux-academy-card-copy">
        <h2><a href="${articleHref(article)}" data-reader-open="${lang}-academy-${escapeHtml(article.slug)}">${escapeHtml(article.title)}</a></h2>
        <p>${escapeHtml(article.intro)}</p>
      </div>
    </article>`).join("");
  const cards = [...list.querySelectorAll("[data-academy-item]")];
  let matchingCards = cards;
  const pageNav = document.createElement("nav");
  pageNav.className = "lux-blog-pager";
  list.after(pageNav);
  const pagination = luxCreatePagination(pageNav, { pageSize: 10, responsive: true, total: () => matchingCards.length, scrollTarget: list, onChange: (page, size) => {
    const start = (page - 1) * size;
    const pages = Math.max(1, Math.ceil(matchingCards.length / size));
    pageNav.hidden = matchingCards.length === 0;
    pageNav.setAttribute("aria-label", lang === "zh" ? `翻页，第 ${page} 页，共 ${pages} 页` : `Pagination, page ${page} of ${pages}`);
    cards.forEach((card) => { card.hidden = true; });
    matchingCards.forEach((card, index) => { card.hidden = index < start || index >= start + size; });
  } });

  // Keep the latest rail independent of the topic grid, including short series.
  const newest = [...articles].sort((a,b) => (b.seriesDate || b.date || "").localeCompare(a.seriesDate || a.date || "") || a.slug.localeCompare(b.slug));
  const size = 5;
  const pages = Math.ceil(newest.length / size);
  const controls = document.createElement("div");
  controls.className = "lux-event-carousel-controls lux-blog-controls";
  const directions = lang === "zh" ? ["上一组最新文章", "下一组最新文章"] : ["Previous latest posts", "Next latest posts"];
  const arrow = (step, label) => `<button type="button" data-latest-step="${step}" aria-label="${label}"><svg class="lux-lucide" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${step < 0 ? 'm15 18-6-6 6-6' : 'm9 18 6-6-6-6'}"></path></svg></button>`;
  latest.innerHTML = `<h2>${copy.latest}</h2><div class="lux-blog-viewport"><div class="lux-blog-page"></div></div>`;
  const viewport = latest.querySelector(".lux-blog-viewport");
  const latestPage = viewport.firstElementChild;
  let page = 0;
  if (pages > 1) {
    controls.innerHTML = arrow(-1, directions[0]) + '<span aria-live="polite" aria-atomic="true"></span>' + arrow(1, directions[1]);
    latest.append(controls);
    controls.addEventListener("click", event => {
      const button = event.target.closest("[data-latest-step]");
      if (button) renderLatest(Number(button.dataset.latestStep));
    });
    let touch;
    viewport.addEventListener("touchstart", e => { touch = e.touches.length === 1 ? e.touches[0] : null; }, { passive: true });
    viewport.addEventListener("touchend", e => {
      if (!touch) return;
      const dx = e.changedTouches[0].clientX - touch.clientX;
      const dy = e.changedTouches[0].clientY - touch.clientY;
      if (Math.abs(dx) > Math.max(50, Math.abs(dy) * 1.6)) renderLatest(dx < 0 ? 1 : -1);
      touch = null;
    }, { passive: true });
  }
  const renderLatest = (step = 0) => {
    if (!pages) { latest.hidden = true; return; }
    page = (page + step + pages) % pages;
    const start = Math.max(0, Math.min(page * size, newest.length - size));
    latestPage.innerHTML = newest.slice(start, start + size).map(article => `
      <button class="lux-reader-card${article.wideCover ? " is-wide-cover" : ""}" type="button" data-reader-open="${lang}-academy-${escapeHtml(article.slug)}">
        ${art(article, true)}
        <span><strong>${escapeHtml(article.title)}</strong></span>
      </button>`).join("");
    if (pages > 1) controls.querySelector("span").textContent = `${page + 1} / ${pages}`;
    if (step && latestPage.animate && !matchMedia("(prefers-reduced-motion: reduce)").matches) {
      latestPage.animate([{transform: `translateX(${step * 100}%)`}, {transform: "translateX(0)"}], { duration: 310, easing: "ease-out" });
    }
  };
  renderLatest();

  // Fetch only the shared script, at low priority, while the visitor reads
  // the list. Leave execution and the WordPress body request to user intent.
  if (matchMedia("(min-width: 1024px)").matches && !navigator.connection?.saveData && !/(^|-)2g$/.test(navigator.connection?.effectiveType || "") && !academyReaderLoading) {
    const hint = document.createElement("link");
    hint.rel = "preload";
    hint.as = "script";
    hint.href = academyScriptUrl("journal.js");
    hint.fetchPriority = "low";
    document.head.append(hint);
  }

  const topicNav = document.createElement("nav");
  topicNav.className = "lux-academy-topics";
  topicNav.setAttribute("aria-label", copy.topics);
  const topics = [["all", copy.all], ["culture", copy.culture], ["caviar", copy.caviar], ["olive", copy.olive], ["tartare", copy.tartare], ["pizza", copy.pizza], ["truffle", copy.truffle], ["gelato", copy.gelato], ["nutrition", copy.nutrition], ["dictionary", copy.dictionary], ["producers", copy.producers]];
  for (const {topic, topicLabel} of articles) {
    if (topicLabel && /^[a-z][a-z0-9-]*$/.test(topic || "") && !topics.some(([key]) => key === topic)) topics.push([topic, topicLabel]);
  }
  topicNav.innerHTML = topics.map(([topic, label]) => `<button type="button" data-academy-topic-filter="${topic}">${escapeHtml(label)}</button>`).join("");
  document.querySelector(".lux-academy-intro")?.after(topicNav);
  const intro = document.querySelector(".lux-academy-intro");
  const introLabel = intro?.querySelector("span");
  const introTitle = intro?.querySelector("h2");
  const introSummary = intro?.querySelector("p");

  const initialIntro = [introLabel?.textContent || copy.topics, introTitle?.textContent || copy.all, introSummary?.textContent || ""];

  const applyFilters = (topic) => {
    const query = search.value.trim().toLowerCase();
    matchingCards = cards.filter((card) => {
      const matchesTopic = topic === "all" || card.dataset.academyTopic === topic;
      return matchesTopic && (!query || card.dataset.academySearchText.includes(query));
    });
    const visible = matchingCards.length;
    pagination.reset();
    if (count) count.innerHTML = lang === "zh" ? `共显示 <strong>${visible}</strong> 篇文章` : `Showing <strong>${visible}</strong> articles`;
    if (empty) {
      empty.textContent = copy.empty;
      empty.hidden = visible !== 0;
    }
  };
  const setTopic = (topic) => {
    const label = topics.find(([key]) => key === topic)?.[1] || copy.topics;
    const saved = data.topicIntros?.[topic];
    const currentIntro = Array.isArray(saved) && saved.length === 3 ? saved : topic === "all" ? initialIntro :
      [copy.topics, label, articles.find((item) => item.topic === topic && item.intro)?.intro || initialIntro[2]];
    if (introLabel) introLabel.textContent = currentIntro[0];
    if (introTitle) introTitle.textContent = currentIntro[1];
    if (introSummary) introSummary.textContent = currentIntro[2];
    topicNav.querySelectorAll("[data-academy-topic-filter]").forEach((button) => button.classList.toggle("is-active", button.dataset.academyTopicFilter === topic));
    applyFilters(topic);
  };
  const topicFromHash = () => ({
    "tartare": "tartare",
    "culture-academy": "culture",
    "food-academy": "culture",
    "caviar-academy": "caviar",
    "olive-academy": "olive",
    "pizza-academy": "pizza",
    "gelato-academy": "gelato",
    "nutrition-guide": "nutrition",
    "truffle-academy": "truffle",
    "italian-food-dictionary": "dictionary",
    "producers-stories": "producers",
  }[location.hash.slice(1)] || topics.find(([key]) => key === location.hash.slice(1))?.[0] || "all");
  const scrollToTopics = () => requestAnimationFrame(() => {
    const headerOffset = innerWidth <= 1080 ? 82 : 108;
    scrollTo({ top: scrollY + (intro || topicNav).getBoundingClientRect().top - headerOffset, behavior: "smooth" });
  });
  const params = new URLSearchParams(location.search);
  const requestedTopic = params.get("topic") || topicFromHash();
  const requestedQuery = params.get("q");
  if (requestedQuery) search.value = requestedQuery;
  topicNav.addEventListener("click", (event) => {
    const button = event.target.closest("[data-academy-topic-filter]");
    if (button) setTopic(button.dataset.academyTopicFilter);
  });
  addEventListener("hashchange", () => {
    setTopic(topicFromHash());
    scrollToTopics();
  });

  search.addEventListener("input", () => {
    const topic = topicNav.querySelector(".is-active")?.dataset.academyTopicFilter || "all";
    applyFilters(topic);
  });
  setTopic(topics.some(([key]) => key === requestedTopic) ? requestedTopic : requestedTopic === "academy" ? "culture" : "all");
  const requestedArticle = params.get("article");
  if (requestedArticle) {
    const id = `${lang}-academy-${requestedArticle}`;
    loadAcademyArticle(id).then((ready) => {
      if (ready) list.querySelector(`[data-reader-open="${id}"]`)?.click();
    });
  }
  if (params.has("topic") || location.hash) scrollToTopics();
}

if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", initCaviarAcademy, { once: true });
else initCaviarAcademy();
