const luxJournalAssetBase = new URL("../", document.currentScript?.src || location.href);
const luxJournalAsset = (path) => new URL(path, luxJournalAssetBase).href;
const luxJournalScriptUrl = new URL(document.currentScript?.src || location.href);
const luxJournalAssetVersion = luxJournalScriptUrl.searchParams.get("ver") || luxJournalScriptUrl.searchParams.get("v") || "1";

function initLuxAboutAnchor(root) {
  if (!root || !location.hash || !("ResizeObserver" in window)) return;
  const hash = location.hash;
  let target;
  try { target = document.getElementById(decodeURIComponent(hash.slice(1))); }
  catch { return; }
  if (!target || !(root.compareDocumentPosition(target) & Node.DOCUMENT_POSITION_FOLLOWING)) return;
  const controller = new AbortController();
  const observer = new ResizeObserver(() => {
    if (location.hash !== hash || !target.isConnected) { stop(); return; }
    target.scrollIntoView({behavior: "instant", block: "start"});
  });
  const stop = () => { observer.disconnect(); controller.abort(); };
  for (const type of ["wheel", "touchstart", "pointerdown", "keydown", "hashchange"]) {
    window.addEventListener(type, stop, {once: true, passive: true, signal: controller.signal});
  }
  observer.observe(root);
}

// A fresh draw on open. Keep the same slugs on a language switch and on Back.
const luxBlogDraws = new Map();
function luxBlogRecommendations(article, index, returning) {
  const {slug, topic, lang} = article;
  if (!slug || !topic || !lang) return [];
  const prefix = lang + "-academy-";
  const candidates = Object.keys(index).filter(key => {
    const item = index[key];
    return item?.slug && item.lang === lang && key === prefix + item.slug && item.slug !== slug &&
      (item.topic === topic || item.additionalSeries === topic);
  }).map(key => index[key].slug);
  return luxDrawThree("lux-blog-draw:" + slug, candidates, lang, returning).map(s => prefix + s);
}

function luxDrawThree(key, candidates, lang, returning) {
  let prior = luxBlogDraws.get(key);
  try { prior ||= JSON.parse(sessionStorage.getItem(key)); } catch {}
  const count = Math.min(3, candidates.length);
  const valid = Array.isArray(prior?.items) && prior.items.length === count &&
    new Set(prior.items).size === count && prior.items.every(s => candidates.includes(s));
  let items;
  if (valid && (returning || prior.lang !== lang)) items = prior.items;
  else {
    for (let i = 0; i < count; i++) {
      const j = i + Math.floor(Math.random() * (candidates.length - i));
      [candidates[i], candidates[j]] = [candidates[j], candidates[i]];
    }
    items = candidates.slice(0, count);
    if (valid && count > 1 && items.every((s,i) => prior.items[i] === s)) items.push(items.shift());
  }
  const draw = {lang, items};
  luxBlogDraws.set(key, draw);
  try { sessionStorage.setItem(key, JSON.stringify(draw)); } catch {}
  return items;
}


async function initLuxReader() {
  const articleData = window.LUXUREAT_ARTICLE_DATA || {};
  window.luxResponsiveData?.(articleData);
  window.luxResponsiveData?.(window.LUXUREAT_EVENT_DATA);
  const articles = articleData.articles || {};
  let recipeLoading;
  const loadRecipeData = () => {
    if (window.LUXUREAT_WP_RECIPE_INDEX) return recipeLoading ||= fetch(window.LUXUREAT_WP_RECIPE_INDEX, {cache: "no-store"}).then(response => {
      if (!response.ok) throw new Error("Recipe index unavailable");
      return response.json();
    }).then(index => {
      if (!index.articles || typeof index.articles !== "object" || Array.isArray(index.articles)) throw new Error("Invalid recipe index");
      for (const [id, article] of Object.entries(index.articles)) if (article.type !== "recipe" || article.lang !== lang || !id.startsWith(`${lang}-recipe-`)) throw new Error("Recipe index identity mismatch");
      for (const [id, article] of Object.entries(articles)) if (article.type === "recipe") delete articles[id];
      Object.assign(articles, index.articles);
      return true;
    }).catch(() => { recipeLoading = undefined; return false; });
    return recipeLoading ||= new Promise((resolve) => {
    const script = document.createElement("script");
    const url = new URL("../data/journal.js", luxJournalScriptUrl);
    url.search = luxJournalScriptUrl.search;
    script.src = url.href;
    script.onload = () => resolve(true);
    script.onerror = () => { recipeLoading = undefined; resolve(false); };
    document.body.appendChild(script);
  });
  };
  for (const [key, cms] of Object.entries(window.LUXUREAT_CMS?.recipe || {})) {
    const id = key.split(":")[0];
    if (articles[id]) Object.assign(articles[id], { title: cms.title, intro: cms.intro, cmsHtml: cms.cmsHtml, ...(cms.image ? { image: cms.image } : {}) });
  }
  for (const [key, cms] of Object.entries(window.LUXUREAT_CMS?.blog || {})) {
    const id = key.split(":")[0];
    if (articles[id]) Object.assign(articles[id], { title: cms.title, intro: cms.intro, ...(cms.cmsHtml !== undefined ? { cmsHtml: cms.cmsHtml } : {}), ...(cms.date ? { date: cms.date } : {}), ...(cms.image ? { image: cms.image } : {}) });
  }
  const events = window.LUXUREAT_EVENT_DATA?.events || [];
  const galleryItems = window.LUXUREAT_GALLERY_DATA || [];
  for (const [key, cms] of Object.entries(window.LUXUREAT_CMS?.gallery || {})) {
    const id = key.slice(0, key.lastIndexOf(":"));
    let item = galleryItems.find((entry) => entry.id === id);
    if (!item) {
      item = { id, kind: "video", width: 768, height: 576, zh: { title: id }, en: { title: id } };
      galleryItems.push(item);
    }
    item[cms.lang] = { title: cms.title };
    if (cms.eventId) item.eventId = cms.eventId;
    if (cms.date) item.date = cms.date;
    if (cms.src) item.src = cms.src;
    if (cms.poster) item.poster = cms.poster;
  }
  const brandNews = window.LUXUREAT_BRAND_NEWS || [];
  for (const [key, cms] of Object.entries(window.LUXUREAT_CMS?.news || {})) {
    const [id, newsLang] = key.split(":");
    const item = brandNews.find((story) => story.id === id);
    if (!item || !item[newsLang]) continue;
    const completeIntro = ["truffelixir-sweet-world", "tincaviar-original-tins", "fuyuan-sturgeon-caviar-origin"].includes(id);
    Object.assign(item[newsLang], { title: cms.title, intro: completeIntro ? item[newsLang].intro : cms.intro, category: cms.category || item[newsLang].category });
    if (cms.image) item.cardImage = cms.image;
    if (cms.imageAlt) item.imageAlt = cms.imageAlt;
    if (cms.date) item.date = cms.date;
  }
  const eventMount = document.querySelector("[data-recent-events]");
  const mapMount = document.querySelector("[data-exhibition-map]");
  const newsMount = document.querySelector("[data-news-center]");
  const aboutMount = document.querySelector("[data-about-story]");
  initLuxAboutAnchor(aboutMount);
  const recipeLibraryMount = document.querySelector("[data-recipe-library-app]");
  const entry = document.querySelector('[data-text-entry]');
  const entryId = entry?.dataset.textEntry;
  const entryKind = entry?.dataset.textKind;
  const eventHash = decodeURIComponent(location.hash).replace(/^#event-/, "");
  const newsHash = location.hash.startsWith("#news-") ? decodeURIComponent(location.hash.slice(6)) : entryKind === "news" ? entryId : "";
  const readerHash = location.hash.startsWith("#reader-") ? decodeURIComponent(location.hash.slice(8)) : entryId;
  const triggers = document.querySelectorAll("[data-reader-open], [data-reader-archive], [data-event-open]");
  if (!entry && !triggers.length && !eventMount && !mapMount && !newsMount && !aboutMount && !recipeLibraryMount && !events.some((event) => event.id === eventHash)) return;
  if (!entry && !Object.keys(articles).length && !events.length) return;

  const escapeHtml = (value) => String(value).replace(/[&<>"']/g, (char) => ({
    "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;",
  }[char]));
  const formatEmphasis = (value) => escapeHtml(value).replace(/\*\*([^*]+)\*\*/g, "<strong>$1</strong>");
  const formatTitle = (value) => lang === "en"
    ? escapeHtml(value).replace(/([\u3400-\u9fff]+)/g, '<span lang="zh-CN">$1</span>')
    : escapeHtml(value);
  const labels = () => document.documentElement.lang?.startsWith("zh")
    ? { back: "返回", close: "关闭", related: "延伸阅读", read: "阅读详情", archive: "往期随笔", note: "品鉴笔记", noteText: "温度、器具与节奏共同决定入口的第一层印象；真正的奢华来自克制而准确的服务。" }
    : { back: "Back", close: "Close", related: "Further Reading", read: "View Details", archive: "Archive", note: "Tasting Notes", noteText: "Temperature, service ware, and pacing shape the first impression; luxury is restraint made precise." };
  const archiveGroups = () => {
    if (window.LUXUREAT_WP_CONTENT) {
      const groups = new Map();
      for (const [id, article] of Object.entries(articles).sort(([, a], [, b]) => (a.order ?? 0) - (b.order ?? 0))) {
        if (article.type !== "story" || !article.archiveGroup) continue;
        if (!groups.has(article.archiveGroup)) groups.set(article.archiveGroup, []);
        groups.get(article.archiveGroup).push(id);
      }
      return [...groups];
    }
    return document.documentElement.lang?.startsWith("zh")
    ? [
      ["品牌与产业", ["zh-harvest", "zh-truffle", "zh-service"]],
      ["品鉴与文化", ["zh-malossol", "zh-champagne"]],
      ["品质与溯源", ["zh-mother-of-pearl"]],
    ]
    : [
      ["Brand & Industry", ["en-harvest", "en-truffle", "en-service"]],
      ["Tasting & Culture", ["en-malossol", "en-champagne"]],
      ["Quality & Traceability", ["en-mother-of-pearl"]],
    ];
  };
  const lang = document.documentElement.lang?.startsWith("zh") ? "zh" : "en";
  const requestedRecipe = new URLSearchParams(location.search).get("recipe");
  const contentLinks = lang === "zh" ? {
    truffle: { knowledge: { label: "为什么松露只需要一点？理解松露的香气与风味搭配", href: "blog.html?article=truffle-truffle-aroma-pairing" }, recipe: { label: "查看白松露或黑松露细面食谱 →", href: "recipe.html?recipe=truffle-tagliolini" }, product: "松露产品目录（以实际库存和标签为准）", productCategory: "truffle" },
    olive: { knowledge: { label: "如何选择、使用与保存特级初榨橄榄油", href: "blog.html?article=choose-use-store-evo" }, recipe: { label: "查看蒜香橄榄油意面食谱 →", href: "recipe.html?recipe=olive-pasta" }, product: "橄榄油产品目录（以实际库存和标签为准）", productCategory: "olive-oil" },
    caviar: { knowledge: { label: "鱼子酱的风味搭配与品鉴", href: "blog.html?article=pairings-class" }, recipe: { label: "查看甜面包配黄油和鱼子酱食谱 →", href: "recipe.html?recipe=sweet-bread-butter-caviar" } },
    pizza: { knowledge: { label: "意大利披萨的面团、发酵与烘烤基础", href: "blog.html?article=pizza-fundamentals" }, recipe: { label: "查看经典玛格丽特披萨食谱 →", href: "recipe.html?recipe=pizza-margherita" } },
    gelato: { knowledge: { label: "意式手工冰淇淋与普通冰淇淋有什么不同？", href: "blog.html?article=gelato-vs-ice-cream" }, recipe: { label: "查看经典意式手工冰淇淋食谱 →", href: "recipe.html?recipe=gelato-classic" } },
  } : {
    truffle: { knowledge: { label: "Why Does Truffle Often Need Only a Little? Understanding Aroma and Pairing", href: "blog.html?article=truffle-truffle-aroma-pairing" }, recipe: { label: "View the Tagliolini with White or Black Truffle recipe →", href: "recipe.html?recipe=truffle-tagliolini" }, product: "Truffle product catalogue (subject to current stock and labels)", productCategory: "truffle" },
    olive: { knowledge: { label: "How to Choose, Use and Store Extra Virgin Olive Oil", href: "blog.html?article=choose-use-store-evo" }, recipe: { label: "View the Garlic and Olive Oil Pasta recipe →", href: "recipe.html?recipe=olive-pasta" }, product: "Olive oil product catalogue (subject to current stock and labels)", productCategory: "olive-oil" },
    caviar: { knowledge: { label: "Caviar Flavour Pairing and Tasting", href: "blog.html?article=pairings-class" }, recipe: { label: "View the Sweet Bread with Butter and Caviar recipe →", href: "recipe.html?recipe=sweet-bread-butter-caviar" } },
    pizza: { knowledge: { label: "Italian Pizza Dough, Fermentation and Baking Fundamentals", href: "blog.html?article=pizza-fundamentals" }, recipe: { label: "View the Classic Margherita Pizza recipe →", href: "recipe.html?recipe=pizza-margherita" } },
    gelato: { knowledge: { label: "How Is Italian Gelato Different from Ordinary Ice Cream?", href: "blog.html?article=gelato-vs-ice-cream" }, recipe: { label: "View the Classic Italian Gelato recipe →", href: "recipe.html?recipe=gelato-classic" } },
  };
  const topicPatterns = { truffle: /松露|truffle/i, olive: /橄榄油|olive oil|extra virgin/i, caviar: /鱼子酱|caviar/i, pizza: /披萨|pizza/i, gelato: /冰淇淋|gelato/i };
  const topicFor = (id, article) => article.topic && contentLinks[article.topic] ? article.topic : Object.entries(topicPatterns).find(([, pattern]) => pattern.test(`${id} ${article.title || ""} ${(article.recipe?.ingredients || []).join(" ")}`))?.[0];
  const localized = (zh, en) => lang === "zh" ? zh : en;
  const pageHref = (page) => document.querySelector(`.lux-nav a[href$="${page}.html"], .lux-nav a[href$="/${page}/"]`)?.href || `${page}.html`;
  const eventHref = (id) => `${pageHref("brand")}#event-${encodeURIComponent(id)}`;
  const newsHref = (id) => location.pathname.endsWith(".html") ? `${pageHref("brand")}#news-${encodeURIComponent(id)}` : `${lang === "zh" ? "/" : "/en/"}news/${encodeURIComponent(id)}/`;
  const detailHref = (page, hash) => `${pageHref(page)}#${hash}`;
  const safeDetailHref = (href) => href
    .replace(/^blog\.html\?article=([^&#]+).*$/, (_, slug) => detailHref("blog", `reader-${lang}-academy-${slug}`))
    .replace(/^recipe\.html\?recipe=([^&#]+).*$/, (_, slug) => detailHref("recipe", `reader-${lang}-recipe-${slug}`))
    .replace(/^product\.html\?product=([^&#]+).*$/, (_, slug) => detailHref("product", `product-${lang}-${slug}`))
    .replace(/^([a-z-]+)\.html(?=[?#]|$)/, (_, page) => pageHref(page));
  const safeLink = (link) => link ? { ...link, href: safeDetailHref(link.href) } : link;
  const guideLink = (slug, zh, en) => ({ label: localized(zh, en), href: detailHref("blog", `reader-${lang}-academy-${slug}`) });
  const recipeLink = (slug, zh, en) => ({ label: localized(zh, en), href: detailHref("recipe", `reader-${lang}-recipe-${slug}`) });
  const productLink = (href, zh, en) => ({ label: localized(zh, en), href: safeDetailHref(href) });
  const recipeKnowledgeRules = [
    [/truffle-tiramisu/, [guideLink("truffle-meets-dessert", "松露甜点中如何平衡香气与甜味", "How to Balance Truffle Aroma and Sweetness in Desserts"), guideLink("truffle-truffle-aroma-pairing", "理解松露用量与风味搭配", "Understanding Truffle Quantity and Flavour Pairing")]],
    [/truffle-summer-crostini/, [guideLink("truffle-truffle-types", "夏季松露与其他松露有什么不同？", "How Summer Truffle Differs from Other Truffles"), guideLink("truffle-buying-truffle-products", "整颗松露与松露制品应该如何选择？", "Choosing Whole Truffles and Truffle Products")]],
    [/(?:black-truffle-risotto|truffle-ravioli|mushroom-soup)/, [guideLink("truffle-buying-truffle-products", "为烩饭、馄饨与汤选择合适的松露产品", "Choosing Truffle Products for Risotto, Ravioli and Soup"), guideLink("truffle-truffle-aroma-pairing", "温度与脂肪如何释放松露香气", "How Temperature and Fat Release Truffle Aroma")]],
    [/(?:beef-carpaccio-scallop-truffle|shrimp-tartare-truffle|truffle-trout|truffle-lamb)/, [guideLink("truffle-truffle-types", "不同松露适合搭配哪些肉类与海鲜？", "Which Truffles Suit Meat and Seafood?"), guideLink("truffle-truffle-aroma-pairing", "松露与主食材的风味平衡原则", "Balancing Truffle with the Main Ingredient")]],
    [/(?:truffle-eggs|truffle-toast|truffle-tagliolini)/, [guideLink("truffle-truffle-aroma-pairing", "鸡蛋、黄油与意面为什么适合松露？", "Why Eggs, Butter and Pasta Suit Truffle"), guideLink("truffle-truffle-types", "根据菜式选择白松露、黑松露或夏季松露", "Choosing White, Black or Summer Truffle for a Dish")]],
    [/olive-bruschetta/, [guideLink("olive-tasting", "烤面包如何帮助品鉴橄榄油？", "How Bruschetta Helps You Taste Olive Oil"), guideLink("olive-how-to-choose", "选择适合生食和蘸食的橄榄油", "Choosing Olive Oil for Raw Serving and Dipping")]],
    [/olive-panzanella/, [guideLink("olive-recipes-guide", "橄榄油在托斯卡纳面包沙拉中的作用", "The Role of Olive Oil in Tuscan Panzanella"), guideLink("olive-tasting", "用香气、苦味与辛辣感调整沙拉", "Balancing Salad with Aroma, Bitterness and Pungency")]],
    [/olive-pinzimonio/, [guideLink("olive-how-to-choose", "如何选择适合生蔬菜蘸食的橄榄油", "How to Choose Olive Oil for Raw Vegetables"), guideLink("olive-tasting", "通过 Pinzimonio 练习橄榄油品鉴", "Practising Olive Oil Tasting with Pinzimonio")]],
    [/(?:light-fennel-orange-salad|light-grilled-zucchini|light-sea-bass-acqua-pazza)/, [guideLink("olive-tasting", "用香气、苦味与辛辣感搭配清淡菜式", "Pairing Light Dishes with Aroma, Bitterness and Pungency"), guideLink("olive-nutrition", "橄榄油在均衡饮食中的用量与位置", "Olive Oil Portions in a Balanced Diet")]],
    [/olive-pasta/, [guideLink("choose-use-store-evo", "意面用橄榄油的选择、使用与保存", "Choosing, Using and Storing Olive Oil for Pasta"), guideLink("olive-oil-basics", "理解特级初榨橄榄油的基础特征", "Understanding Extra Virgin Olive Oil Basics")]],
    [/family-spaghetti-pomodoro/, [guideLink("pasta-academy", "番茄酱汁应该搭配什么意面形状？", "Which Pasta Shapes Suit Tomato Sauce?"), guideLink("dictionary-pasta-risotto", "意面与烩饭基础术语", "Essential Pasta and Risotto Terms")]],
    [/(?:family-zucchini-frittata|family-chicken-cacciatora)/, [guideLink("cooking-techniques", "这道家庭料理使用的意大利烹饪技法", "Italian Techniques Used in This Home-Style Dish")]],
  ];
  const articleContentLinks = {
    "caviar-nutrition": [guideLink("caviar-omega-3", "鱼子酱与 Omega-3", "Caviar and Omega-3"), guideLink("main-types-of-caviar", "认识鱼子酱品种", "Explore Caviar Varieties")],
    "caviar-omega-3": [guideLink("caviar-nutrition", "鱼子酱的营养成分", "Nutritional Composition of Caviar"), guideLink("baerii-caviar", "了解西伯利亚鲟鱼子酱", "Discover Baerii Caviar")],
    "luxureat-seafood-tartare-professional-table": [guideLink("ugolini-luxureat-tartare-presentation", "鱼肉与肉类塔塔的呈现思路", "Fish and Meat Tartare Presentation")],
    "ugolini-luxureat-tartare-presentation": [recipeLink("shrimp-tartare-truffle", "鲜虾塔塔与松露搭配食谱", "Shrimp Tartare and Truffle Recipe")],
    "allergens-guide": [recipeLink("family-zucchini-frittata", "通过西葫芦烘蛋识别鸡蛋与乳制品过敏原", "Identify Egg and Dairy Allergens in a Courgette Frittata"), productLink("product.html?product=white-truffle-sauce-80g", "查看白松露酱的配料与过敏原信息", "Review Ingredients and Allergens for White Truffle Sauce")],
    "baerii-caviar": [recipeLink("sweet-bread-butter-caviar", "用贝氏鲟鱼子酱完成黄油甜面包", "Finish Buttered Sweet Bread with Baerii Caviar")],
    "beluga-caviar": [recipeLink("sweet-bread-butter-caviar", "参考黄油与鱼子酱的经典呈现方式", "See a Classic Butter-and-Caviar Presentation")],
    "caviar-after-opening": [recipeLink("sweet-bread-butter-caviar", "用黄油甜面包尽快享用开封后的鱼子酱", "Enjoy Opened Caviar Promptly with Buttered Sweet Bread")],
    "caviar-processing": [recipeLink("sweet-bread-butter-caviar", "观察轻盐鱼子酱在温热食谱中的使用", "Use Malossol Caviar in a Warm Recipe")],
    "china-italian-evo": [recipeLink("olive-pasta", "用蒜香意面理解橄榄油在中国家庭厨房的应用", "Use Garlic Pasta to Explore EVOO in Chinese Home Kitchens"), productLink("new.html#olive-oil", "查看即将推出的意大利橄榄油系列", "Explore the Upcoming Italian Olive Oil Range")],
    "china-italian-gelato": [recipeLink("gelato-classic", "在家制作基础意式手工冰淇淋", "Make a Classic Gelato Base at Home"), productLink("new.html#gelato", "查看意式手工冰淇淋新品计划", "Explore the Upcoming Gelato Range")],
    "china-pizza-pinsa": [recipeLink("pizza-margherita", "先用玛格丽特披萨练习面团与炉温", "Practise Dough and Oven Control with Margherita Pizza"), productLink("new.html#pizza", "查看披萨与 Pinsa 原料计划", "Explore the Pizza and Pinsa Ingredient Range")],
    "choose-use-store-evo": [recipeLink("olive-pasta", "把橄榄油用于蒜香意面的乳化收尾", "Use EVOO to Emulsify and Finish Garlic Pasta"), recipeLink("olive-bruschetta", "把橄榄油用于烤面包生食调味", "Use EVOO Raw on Bruschetta"), productLink("new.html#olive-oil", "查看意大利橄榄油产品计划", "Explore the Italian Olive Oil Range")],
    "clean-label": [recipeLink("mushroom-soup", "从菌菇汤配料理解“简单配方”", "Explore Simple Ingredient Lists with Mushroom Soup"), productLink("product.html?product=winter-black-truffle-sauce-80g", "核对冬季黑松露酱的正式标签", "Review the Winter Black Truffle Sauce Label")],
    "cooking-techniques": [recipeLink("family-chicken-cacciatora", "用猎人烩鸡练习煎香与慢炖", "Practise Browning and Braising with Chicken Cacciatora"), recipeLink("light-sea-bass-acqua-pazza", "用海鲈鱼练习温和水煮火候", "Practise Gentle Cooking with Acqua Pazza Sea Bass")],
    "dictionary-cheese-cured-meat": [recipeLink("pizza-margherita", "在玛格丽特披萨中认识莫扎里拉奶酪", "Understand Mozzarella through Margherita Pizza"), recipeLink("truffle-toast", "用奶酪与松露烤面包理解风味搭配", "Explore Cheese Pairing with Truffle Toast")],
    "dictionary-cooking-methods": [recipeLink("family-chicken-cacciatora", "用猎人烩鸡理解煎与炖", "Understand Browning and Braising with Chicken Cacciatora"), recipeLink("light-grilled-zucchini", "用烤西葫芦理解 Griglia 烹饪", "Understand Griglia Cooking with Courgettes")],
    "dictionary-food-labels": [productLink("product.html?product=summer-truffle-slices-water-350g", "用水浸夏季松露片练习阅读食品标签", "Practise Reading a Food Label with Summer Truffle Slices")],
    "dictionary-italian-menu": [recipeLink("family-chicken-cacciatora", "从猎人烩鸡认识意大利主菜", "Learn Italian Main-Course Terms with Chicken Cacciatora"), recipeLink("gelato-classic", "从意式手工冰淇淋认识甜点栏目", "Learn Dessert Menu Terms with Gelato")],
    "dictionary-pasta-risotto": [recipeLink("family-spaghetti-pomodoro", "用番茄意面理解意面形状与酱汁", "Understand Pasta Shapes with Spaghetti al Pomodoro"), recipeLink("black-truffle-risotto", "用黑松露烩饭理解 Risotto 技法", "Understand Risotto Technique with Black Truffle Risotto")],
    "dictionary-spaghetti-history": [recipeLink("family-spaghetti-pomodoro", "从番茄意面认识今日的意大利餐桌", "Explore Today's Italian Table with Spaghetti al Pomodoro"), recipeLink("olive-pasta", "用蒜香橄榄油意面理解经典做法", "Explore a Classic with Garlic and Olive Oil Pasta")],
    "evo-chocolate-dessert": [recipeLink("gelato-classic", "在经典意式冰淇淋上尝试少量橄榄油", "Try a Small EVOO Finish on Classic Gelato"), productLink("new.html#olive-oil", "选择适合甜点的意大利橄榄油", "Explore Italian Olive Oils for Desserts")],
    "evo-vs-common-cooking-oil": [recipeLink("light-grilled-zucchini", "用烤西葫芦比较橄榄油的完成风味", "Compare Finishing Flavour on Grilled Courgettes"), recipeLink("olive-pasta", "观察橄榄油在意面乳化中的作用", "See EVOO's Role in Pasta Emulsification"), productLink("new.html#olive-oil", "查看意大利橄榄油产品方向", "Explore the Italian Olive Oil Range")],
    "gelato-flavours": [recipeLink("gelato-classic", "用基础配方练习牛奶、香草与坚果风味", "Practise Milk, Vanilla and Nut Flavours with a Classic Base"), productLink("new.html#gelato", "查看意式手工冰淇淋基底与新品", "Explore Gelato Bases and New Products")],
    "gelato-history": [recipeLink("gelato-classic", "从经典配方理解现代意式手工冰淇淋", "Connect Gelato History with a Classic Modern Recipe")],
    "gelato-vs-ice-cream": [recipeLink("gelato-classic", "用经典配方比较空气量与食用温度", "Compare Overrun and Serving Temperature with a Classic Recipe"), productLink("new.html#gelato", "查看意式手工冰淇淋产品计划", "Explore the Gelato Product Plan")],
    "history-of-caviar": [recipeLink("sweet-bread-butter-caviar", "从经典食谱认识鱼子酱的现代餐桌应用", "See Caviar's Modern Table Role in a Classic Recipe")],
    "ingredients-territory": [recipeLink("light-sea-bass-acqua-pazza", "从海鲈鱼、番茄与橄榄油理解产地组合", "Explore Terroir through Sea Bass, Tomato and Olive Oil"), productLink("product.html?product=whole-summer-truffles-35g", "查看整颗夏季松露的产地与标签信息", "Review Origin and Label Details for Whole Summer Truffle")],
    "italian-food-culture": [recipeLink("family-spaghetti-pomodoro", "从番茄意面进入意大利家庭餐桌", "Enter Italian Home Cooking through Spaghetti al Pomodoro"), recipeLink("olive-panzanella", "从托斯卡纳面包沙拉理解地方饮食", "Explore Regional Food through Tuscan Panzanella")],
    "italian-gelato-vs-ice-cream": [recipeLink("gelato-classic", "实际制作并比较意式手工冰淇淋质地", "Make Gelato and Compare Its Texture with Ice Cream"), productLink("new.html#gelato", "了解意式手工冰淇淋原料计划", "Explore the Gelato Ingredient Plan")],
    "italy-regions": [recipeLink("black-truffle-risotto", "从北部烩饭理解地域差异", "Explore Northern Italy through Truffle Risotto"), recipeLink("pizza-margherita", "从那不勒斯披萨理解南部传统", "Explore Southern Italy through Neapolitan Pizza")],
    "kaluga-amur-caviar": [recipeLink("sweet-bread-butter-caviar", "用黄油甜面包比较卡露伽与其他鱼子酱", "Compare Kaluga with Other Caviars on Buttered Sweet Bread")],
    "main-types-of-caviar": [recipeLink("sweet-bread-butter-caviar", "用同一基础食谱比较不同鱼子酱类型", "Compare Caviar Types with One Neutral Recipe")],
    "modern-pinsa-romana": [recipeLink("pizza-margherita", "先掌握披萨面团，再理解 Pinsa 的差异", "Master Pizza Dough before Comparing Pinsa"), productLink("new.html#pizza", "查看披萨与 Pinsa 原料系列", "Explore Pizza and Pinsa Ingredients")],
    "neapolitan-roman-pizza-styles": [recipeLink("pizza-margherita", "用玛格丽特披萨实践那不勒斯风格", "Practise Neapolitan Style with Margherita Pizza"), productLink("new.html#pizza", "查看适合不同披萨风格的原料方向", "Explore Ingredients for Different Pizza Styles")],
    "nutrition-labels": [recipeLink("light-fennel-orange-salad", "用清淡沙拉理解每份营养与用油量", "Understand Portions and Oil Quantity with a Light Salad"), productLink("product.html?product=white-truffle-evoo-60ml", "查看白松露特级初榨橄榄油营养标签", "Review the Nutrition Label for White Truffle EVOO")],
    "nutrition-myths": [recipeLink("light-grilled-zucchini", "用简单食谱把营养判断放回份量", "Put Nutrition Claims Back into Portion Context")],
    "olive-cultivars": [recipeLink("olive-pinzimonio", "用生蔬菜比较不同橄榄品种的风味", "Compare Olive Cultivars with Pinzimonio"), productLink("new.html#olive-oil", "查看意大利橄榄油品种计划", "Explore the Italian Olive Cultivar Range")],
    "olive-fasting": [recipeLink("light-fennel-orange-salad", "把橄榄油放回完整的一餐，而非空腹饮用", "Use Olive Oil in a Complete Meal, Not as a Fasting Cure"), recipeLink("olive-panzanella", "通过面包沙拉控制实际用油份量", "Control Real Portions with Panzanella")],
    "olive-how-to-choose": [recipeLink("olive-pinzimonio", "用生蔬菜判断橄榄油是否适合生食", "Judge Raw-Serving EVOO with Pinzimonio"), productLink("new.html#olive-oil", "查看不同用途的意大利橄榄油", "Explore Italian Olive Oils for Different Uses")],
    "olive-myths": [recipeLink("olive-pasta", "在加热与乳化中验证橄榄油常见误区", "Test Common EVOO Myths through Heating and Emulsification"), recipeLink("light-grilled-zucchini", "在烤制菜式中观察橄榄油风味", "Observe EVOO Flavour in a Grilled Dish")],
    "olive-nutrition": [recipeLink("light-fennel-orange-salad", "用茴香橙子沙拉控制橄榄油份量", "Control EVOO Portions with Fennel and Orange Salad"), productLink("new.html#olive-oil", "查看意大利橄榄油产品计划", "Explore the Italian Olive Oil Range")],
    "olive-oil-basics": [recipeLink("olive-bruschetta", "从烤面包开始认识特级初榨橄榄油", "Start Understanding EVOO with Bruschetta"), productLink("new.html#olive-oil", "查看特级初榨橄榄油产品方向", "Explore the Extra Virgin Olive Oil Range")],
    "olive-recipes-guide": [recipeLink("olive-panzanella", "在托斯卡纳面包沙拉中生用橄榄油", "Use EVOO Raw in Tuscan Panzanella"), recipeLink("olive-pasta", "在蒜香意面中用橄榄油完成乳化", "Emulsify Garlic Pasta with EVOO"), productLink("new.html#olive-oil", "查看适合不同菜式的橄榄油", "Explore Olive Oils for Different Dishes")],
    "olive-regions": [recipeLink("olive-pinzimonio", "用生蔬菜比较不同产区橄榄油", "Compare Regional Olive Oils with Pinzimonio"), productLink("new.html#olive-oil", "查看意大利不同产区的橄榄油计划", "Explore Olive Oils from Different Italian Regions")],
    "olive-storage": [recipeLink("olive-pasta", "用保存良好的橄榄油完成蒜香意面", "Finish Garlic Pasta with Properly Stored EVOO"), productLink("new.html#olive-oil", "查看橄榄油包装与储存建议", "Explore Olive Oil Packaging and Storage")],
    "olive-tasting": [recipeLink("olive-bruschetta", "用烤面包进行橄榄油品鉴", "Taste Olive Oil with Bruschetta"), recipeLink("olive-pinzimonio", "用生蔬菜比较苦味与辛辣感", "Compare Bitterness and Pungency with Pinzimonio")],
    "oscetra-caviar": [recipeLink("sweet-bread-butter-caviar", "用黄油甜面包衬托奥西特拉的坚果风味", "Highlight Oscetra's Nutty Notes with Buttered Sweet Bread")],
    "pairings-class": [recipeLink("sweet-bread-butter-caviar", "用鱼子酱练习咸度、脂肪与温度平衡", "Balance Salt, Fat and Temperature with Caviar"), recipeLink("truffle-trout", "用松露鳟鱼练习香气强度搭配", "Practise Aroma Intensity with Truffle Trout")],
    "pasta-academy": [recipeLink("family-spaghetti-pomodoro", "用番茄意面实践形状与酱汁搭配", "Practise Shape-and-Sauce Pairing with Spaghetti al Pomodoro"), recipeLink("truffle-tagliolini", "用细面理解酱汁附着与出锅收尾", "Understand Sauce Cling and Finishing with Tagliolini")],
    "pizza-fundamentals": [recipeLink("pizza-margherita", "从和面到烘烤完成玛格丽特披萨", "Make Margherita Pizza from Dough to Bake"), productLink("new.html#pizza", "查看披萨面粉与专业原料计划", "Explore Pizza Flour and Professional Ingredients")],
    "pizza-pinsa-at-home": [recipeLink("pizza-margherita", "先用玛格丽特面团建立家庭发酵基准", "Establish a Home Fermentation Baseline with Margherita Dough"), productLink("new.html#pizza", "查看家庭披萨与 Pinsa 原料", "Explore Home Pizza and Pinsa Ingredients")],
    "producers-modena-acetaia": [recipeLink("light-fennel-orange-salad", "用茴香橙子沙拉理解酸甜调味平衡", "Explore Sweet-and-Sour Balance with Fennel and Orange Salad")],
    "producers-modern-gelatiere": [recipeLink("gelato-classic", "用经典配方理解现代冰淇淋师的配方平衡", "Understand Modern Gelato Balancing with a Classic Recipe"), productLink("new.html#gelato", "查看专业意式手工冰淇淋基底计划", "Explore Professional Gelato Base Plans")],
    "producers-neapolitan-pizzaiuolo": [recipeLink("pizza-margherita", "用玛格丽特披萨理解披萨师的技艺", "Understand Pizzaiuolo Craft through Margherita Pizza"), productLink("new.html#pizza", "查看专业披萨原料方向", "Explore Professional Pizza Ingredients")],
    "producers-parmigiano-cheesemakers": [recipeLink("truffle-ravioli", "在松露馄饨中使用帕尔马干酪完成收尾", "Finish Truffle Ravioli with Parmigiano Reggiano"), recipeLink("pizza-margherita", "比较帕尔马干酪与莫扎里拉的使用位置", "Compare the Roles of Parmigiano and Mozzarella")],
    "producers-truffle-hunters": [recipeLink("truffle-summer-crostini", "把采集到的夏季松露用于烤面包", "Use Summer Truffle from the Hunt on Crostini"), productLink("product.html?product=whole-summer-truffles-35g", "查看整颗夏季松露产品", "View Whole Summer Truffle")],
    "regional-traditions": [recipeLink("family-chicken-cacciatora", "从猎人烩鸡理解地方家庭传统", "Explore Regional Home Traditions with Chicken Cacciatora"), recipeLink("olive-panzanella", "从面包沙拉理解托斯卡纳传统料理", "Explore Tuscan Cucina Povera through Panzanella")],
    "sevruga-caviar": [recipeLink("sweet-bread-butter-caviar", "用黄油甜面包平衡闪光鲟浓郁风味", "Balance Sevruga's Intensity with Buttered Sweet Bread")],
    "story-of-italian-evo": [recipeLink("olive-panzanella", "从托斯卡纳面包沙拉理解橄榄油日常传统", "See EVOO's Everyday Tradition through Panzanella"), productLink("new.html#olive-oil", "查看意大利橄榄油产品故事", "Explore the Italian Olive Oil Story")],
    "story-of-italian-gelato": [recipeLink("gelato-classic", "用经典配方连接冰冻甜品历史与现代工艺", "Connect Frozen-Dessert History with a Modern Gelato Recipe"), productLink("new.html#gelato", "查看意式手工冰淇淋系列计划", "Explore the Gelato Range")],
    "story-of-italian-pizza": [recipeLink("pizza-margherita", "用玛格丽特披萨连接那不勒斯历史与今天", "Connect Neapolitan History with Today's Margherita Pizza"), productLink("new.html#pizza", "查看意大利披萨原料计划", "Explore the Italian Pizza Ingredient Range")],
    "table-etiquette": [recipeLink("olive-panzanella", "用共享面包沙拉实践意大利餐桌节奏", "Practise Italian Table Sharing with Panzanella"), recipeLink("pizza-margherita", "用披萨理解分食与共同用餐", "Explore Sharing and Togetherness with Pizza")],
    "truffle-buying-truffle-products": [recipeLink("truffle-ravioli", "在馄饨中使用松露酱", "Use Truffle Sauce in Ravioli"), recipeLink("mushroom-soup", "在菌菇汤中使用松露制品", "Use Truffle Products in Mushroom Soup"), productLink("product.html?product=white-truffle-sauce-80g", "查看适合精细菜式的白松露酱", "View White Truffle Sauce for Refined Dishes"), productLink("product.html?product=summer-truffle-slices-50g", "查看适合点缀的夏季松露片", "View Summer Truffle Slices for Garnishing")],
    "truffle-gelato-at-home": [recipeLink("gelato-classic", "先制作适合加入松露的冰淇淋基底", "Prepare a Gelato Base Suitable for Truffle"), recipeLink("truffle-tiramisu", "比较松露在另一种甜点中的使用", "Compare Truffle in Another Dessert"), productLink("product.html?product=truffle-honey-170g", "用松露蜂蜜尝试甜味松露搭配", "Try Sweet Truffle Pairing with Truffle Honey")],
    "truffle-italian-truffle-map": [recipeLink("truffle-lamb", "用松露羊肉理解中部产区风味", "Explore Central Italian Flavour with Truffle Lamb"), recipeLink("black-truffle-risotto", "用烩饭理解北部松露料理", "Explore Northern Truffle Cooking through Risotto"), productLink("product.html?product=whole-summer-truffles-55g", "查看整颗夏季松露", "View Whole Summer Truffle")],
    "truffle-meets-dessert": [recipeLink("truffle-tiramisu", "用松露完成提拉米苏", "Make Tiramisu with Truffle"), recipeLink("gelato-classic", "以经典冰淇淋基底尝试松露甜点", "Use a Classic Gelato Base for a Truffle Dessert"), productLink("product.html?product=truffle-honey-50g", "查看适合甜点的松露蜂蜜", "View Truffle Honey for Desserts")],
    "truffle-truffle-aroma-pairing": [recipeLink("truffle-tagliolini", "用细面突出松露香气", "Showcase Truffle Aroma with Tagliolini"), recipeLink("truffle-eggs", "体验松露与鸡蛋的经典搭配", "Try the Classic Truffle-and-Egg Pairing"), productLink("product.html?product=white-truffle-oil-60ml", "查看适合出锅调味的白松露油", "View White Truffle Oil for Finishing")],
    "truffle-truffle-types": [recipeLink("black-truffle-risotto", "用黑松露制作烩饭", "Make Risotto with Black Truffle"), recipeLink("truffle-summer-crostini", "用夏季松露制作烤面包", "Make Crostini with Summer Truffle"), productLink("product.html?product=summer-truffle-slices-50g", "查看夏季松露片", "View Summer Truffle Slices"), productLink("product.html?product=winter-black-truffle-sauce-80g", "查看冬季黑松露酱", "View Winter Black Truffle Sauce")],
    "truffle-what-is-truffle": [recipeLink("truffle-eggs", "从鸡蛋开始认识松露香气", "Start Understanding Truffle Aroma with Eggs"), recipeLink("truffle-summer-crostini", "用烤面包体验夏季松露质地", "Experience Summer Truffle Texture on Crostini"), productLink("product.html?product=whole-summer-truffles-35g", "查看整颗夏季松露的原料形态", "View Whole Summer Truffle")],
    "ugolini-gelato-mix": [recipeLink("gelato-classic", "用经典配方理解冰淇淋基底的作用", "Understand Gelato Base Function with a Classic Recipe"), productLink("new.html#gelato", "查看意式手工冰淇淋基底新品", "Explore the Upcoming Gelato Base")],
    "white-sturgeon-caviar": [recipeLink("sweet-bread-butter-caviar", "用黄油甜面包衬托白鲟鱼子酱的细腻口感", "Highlight White Sturgeon Caviar with Buttered Sweet Bread")],
  };
  const knowledgeForRecipe = (id, article, fallback) => (article.recipe?.knowledge ? [article.recipe.knowledge] : recipeKnowledgeRules.find(([pattern]) => pattern.test(id))?.[1] || (fallback ? [fallback] : [])).map(safeLink);
  const recipeForArticle = (article, fallback) => [article.cta, ...(article.slug ? articleContentLinks[article.slug] || [] : fallback ? [fallback] : [])].map(safeLink).filter((link, index, links) => link && links.findIndex((item) => item?.href === link.href) === index);
  const renderRecipeLibrary = () => {
    if (!recipeLibraryMount) return;
    const copy = lang === "zh"
      ? { region: "参考地区", ingredient: "核心原料", allRegions: "全部地区", allIngredients: "全部原料", clear: "清空筛选", count: "份食谱", read: "阅读详情", empty: "没有符合当前条件的食谱" }
      : { region: "Reference region", ingredient: "Core ingredient", allRegions: "All regions", allIngredients: "All ingredients", clear: "Clear filters", count: "recipes", read: "View Details", empty: "No recipes match these filters" };
    const ingredientGroups = [
      ["olive-oil", lang === "zh" ? "橄榄油" : "Olive oil", /橄榄油|olive oil|extra-virgin/i],
      ["truffle", lang === "zh" ? "松露" : "Truffle", /松露|truffle/i],
      ["caviar", lang === "zh" ? "鱼子酱" : "Caviar", /鱼子酱|caviar/i],
      ["pasta", lang === "zh" ? "意面与面粉" : "Pasta & flour", /意面|面粉|披萨|spaghetti|pasta|flour|pizza|ravioli|tagliolini/i],
      ["rice", lang === "zh" ? "米" : "Rice", /卡纳罗利米|烩饭|rice|risotto|carnaroli/i],
      ["egg", lang === "zh" ? "鸡蛋" : "Egg", /鸡蛋|蛋黄|蛋白|egg/i],
      ["mushroom", lang === "zh" ? "菌菇" : "Mushroom", /蘑菇|香菇|牛肝菌|mushroom|porcini/i],
      ["seafood", lang === "zh" ? "海鲜" : "Seafood", /虾|扇贝|鱼|shrimp|prawn|scallop|fish|caviar/i],
      ["dairy", lang === "zh" ? "乳制品" : "Dairy", /牛奶|奶油|奶酪|黄油|马斯卡彭|milk|cream|cheese|butter|mascarpone|mozzarella/i],
      ["vegetable", lang === "zh" ? "蔬菜" : "Vegetables", /番茄|茴香|橙子|西葫芦|胡萝卜|西芹|甜椒|tomato|fennel|orange|courgette|zucchini|carrot|celery|pepper/i],
      ["meat", lang === "zh" ? "肉类" : "Meat", /鸡|羊|chicken|lamb/i],
    ];
    const regionGroups = [
      ["piedmont", lang === "zh" ? "皮埃蒙特" : "Piedmont", /皮埃蒙特|piedmont/i],
      ["lombardy", lang === "zh" ? "伦巴第" : "Lombardy", /伦巴第|lombardy/i],
      ["liguria", lang === "zh" ? "利古里亚" : "Liguria", /利古里亚|ligurian/i],
      ["veneto", lang === "zh" ? "威尼托" : "Veneto", /威尼斯|威尼托|venetian|veneto/i],
      ["tuscany", lang === "zh" ? "托斯卡纳" : "Tuscany", /托斯卡纳|tuscany/i],
      ["umbria", lang === "zh" ? "翁布里亚" : "Umbria", /翁布里亚|瓦尔内里纳|umbria|valnerina/i],
      ["lazio", lang === "zh" ? "拉齐奥" : "Lazio", /拉齐奥|lazio/i],
      ["campania", lang === "zh" ? "坎帕尼亚" : "Campania", /坎帕尼亚|那不勒斯|campania|naples/i],
      ["sicily", lang === "zh" ? "西西里" : "Sicily", /西西里|sicily/i],
      ["north", lang === "zh" ? "意大利北部" : "Northern Italy", /意大利北部|northern italian/i],
      ["central", lang === "zh" ? "意大利中部" : "Central Italy", /意大利中部|central italy/i],
      ["south", lang === "zh" ? "意大利南部" : "Southern Italy", /意大利南部|southern italy/i],
      ["italy", lang === "zh" ? "意大利通用 / 跨地区" : "Italy-wide / Cross-regional", /./],
    ];
    const recipeRegions = (value = "") => {
      const specific = regionGroups.slice(0, 9).filter(([, , pattern]) => pattern.test(value)).map(([key]) => key);
      if (specific.length) return specific;
      return [regionGroups.slice(9).find(([, , pattern]) => pattern.test(value))?.[0] || "italy"];
    };
    const recipes = Object.entries(articles)
      .filter(([, article]) => article.type === "recipe" && article.lang === lang && article.recipe)
      .map(([id, article]) => {
        const searchable = [article.title, article.recipe.ingredients.join(" "), article.recipe.products || ""].join(" ");
        return { id, article, regions: recipeRegions(article.recipe.region), ingredients: ingredientGroups.filter(([, , pattern]) => pattern.test(searchable)).map(([key]) => key) };
      });
    const regions = regionGroups.filter(([key]) => recipes.some((recipe) => recipe.regions.includes(key)));
    const usedIngredients = ingredientGroups.filter(([key]) => recipes.some((recipe) => recipe.ingredients.includes(key)));
    recipeLibraryMount.innerHTML = `
      <div class="lux-recipe-library-controls">
        <label><span>${copy.region}</span><select data-recipe-region><option value="">${copy.allRegions}</option>${regions.map(([key, label]) => `<option value="${key}">${label}</option>`).join("")}</select></label>
        <label><span>${copy.ingredient}</span><select data-recipe-ingredient><option value="">${copy.allIngredients}</option>${usedIngredients.map(([key, label]) => `<option value="${key}">${label}</option>`).join("")}</select></label>
        <button type="button" data-recipe-clear>${copy.clear}</button>
        <p aria-live="polite" data-recipe-count></p>
      </div>
      <div class="lux-recipe-library-grid" data-recipe-grid></div>
      <p class="lux-recipe-library-empty" data-recipe-empty hidden>${copy.empty}</p>`;
    const regionSelect = recipeLibraryMount.querySelector("[data-recipe-region]");
    const ingredientSelect = recipeLibraryMount.querySelector("[data-recipe-ingredient]");
    const grid = recipeLibraryMount.querySelector("[data-recipe-grid]");
    const count = recipeLibraryMount.querySelector("[data-recipe-count]");
    const empty = recipeLibraryMount.querySelector("[data-recipe-empty]");
    const update = () => {
      const filtered = recipes.filter(({ regions, ingredients }) => (!regionSelect.value || regions.includes(regionSelect.value)) && (!ingredientSelect.value || ingredients.includes(ingredientSelect.value)));
      grid.innerHTML = filtered.map(({ id, article, ingredients }) => {
        const slug = id.replace(/^(?:zh|en)-recipe-/, "");
        const href = location.pathname.endsWith(".html") ? `recipe.html?recipe=${encodeURIComponent(slug)}` : `${encodeURIComponent(slug)}/`;
        return `
        <a href="${href}" class="lux-recipe-library-card" data-reader-open="${escapeHtml(id)}">
          <span class="lux-recipe-library-media"><img loading="lazy" decoding="async" src="${escapeHtml(window.luxImageSource(article.image, true))}" alt="${escapeHtml(article.imageAlt || article.title)}"><span class="lux-reader-cta">${copy.read}</span></span>
          <span class="lux-recipe-library-copy"><small>${escapeHtml(article.recipe.region || article.eyebrow)}</small><strong>${escapeHtml(article.title)}</strong><span>${escapeHtml(article.recipe.time)} · ${escapeHtml(article.recipe.difficulty)}</span><span class="lux-recipe-library-tags">${ingredients.map((key) => `<i>${escapeHtml(ingredientGroups.find(([groupKey]) => groupKey === key)?.[1] || key)}</i>`).join("")}</span></span>
        </a>`;
      }).join("");
      count.textContent = `${filtered.length} ${copy.count}`;
      empty.hidden = filtered.length > 0;
    };
    regionSelect.addEventListener("change", update);
    ingredientSelect.addEventListener("change", update);
    recipeLibraryMount.querySelector("[data-recipe-clear]").addEventListener("click", () => { regionSelect.value = ""; ingredientSelect.value = ""; update(); regionSelect.focus(); });
    update();
  };
  renderRecipeLibrary();
  const localizeArchiveLabel = (value) => {
    if (lang !== "zh") return value;
    const labels = {
      GROUP: "品牌",
      MASTERCLASS: "大师课",
      RECIPE: "食谱",
      ATLAS: "产业版图",
      MARKET: "市场",
      RITUAL: "品鉴",
      PAIRING: "配餐",
      SERVICE: "服务",
    };
    return labels[value] || value;
  };
  const eventLabels = lang === "zh"
    ? { kicker: "发布 LuxurEat（露意膳）参与的国际食品展会、行业活动与品牌展示信息，包括活动预告、展位安排、现场动态及展后回顾。", title: "展览活动", past: "过往活动", empty: "暂无过往活动", read: "查看详情" }
    : { kicker: "Updates on LuxurEat（露意膳） at international food fairs, industry events and brand showcases, including previews, stand information, live coverage and post-event reviews.", title: "Exhibitions & Events", past: "Past Events", empty: "No past events yet", read: "View details" };
  const newsLabels = lang === "zh"
    ? { kicker: "聚焦 LuxurEat（露意膳）的品牌动态、新品发布、战略合作、市场拓展与企业发展，及时分享公司在高端食品领域的创新成果、业务进展及重要资讯。", title: "新闻中心", read: "阅读详情" }
    : { kicker: "Follow LuxurEat（露意膳） brand updates, product launches, strategic partnerships, market expansion and company development, with timely news on innovation and business progress in premium food.", title: "News Centre", read: "Read more" };
  const loadStoryArticle = async (id) => {
    const response = await (window.luxFetchContent || fetch)(`${window.LUXUREAT_WP_CONTENT}story/${lang}/${encodeURIComponent(id)}`, {cache: "no-store"});
    if (!response.ok) throw new Error("Story request failed");
    const record = await response.json();
    const article = record.storyArticle;
    if (record.source !== id || record.lang !== lang || record.kind !== "story" || article?.source !== id || article.lang !== lang || article.type !== "story" || !Array.isArray(article.opening) || !Array.isArray(article.sections) || !Array.isArray(article.sectionMedia) || typeof article.quoteHtml !== "string") throw new Error("Story identity mismatch");
    return article;
  };
  let aboutArticle = articles[`${lang}-about`];
  const aboutRendered = aboutMount?.querySelector("[data-about-rendered]");
  if (aboutMount && !aboutRendered && window.LUXUREAT_WP_CONTENT) {
    try { aboutArticle = await loadStoryArticle(`${lang}-about`); }
    catch { aboutArticle = undefined; aboutMount.textContent = lang === "zh" ? "品牌故事暂时无法加载，请刷新重试。" : "Brand story is temporarily unavailable. Please refresh to retry."; }
  }
  const aboutLabels = lang === "zh"
    ? { title: "关于我们", journal: "品牌调查", story: "品牌故事", madeIn: "意大利制造", view: "查看大图", previous: "查看上一张图片", next: "查看下一张图片", slide: "左右滑动查看", close: "关闭", portrait: "Roberto Ugolini 肖像" }
    : { title: "About Us", journal: "LuxurEat (露意膳) Journal", story: "Brand Story", madeIn: "Made in Italy", view: "View Full Size", previous: "View previous image", next: "View next image", slide: "Slide left or right", close: "Close", portrait: "Portrait of Roberto Ugolini" };
  Object.assign(aboutLabels, {kicker: "Group Story"}, aboutArticle?.aboutPresentation?.labels);
  const loadLeaflet = () => {
    if (window.L) return Promise.resolve(window.L);
    if (!document.querySelector('link[data-lux-leaflet]')) {
      const stylesheet = document.createElement("link");
      stylesheet.rel = "stylesheet";
      stylesheet.href = luxJournalAsset("vendor/leaflet/leaflet.css");
      stylesheet.dataset.luxLeaflet = "";
      document.head.append(stylesheet);
    }
    return new Promise((resolve, reject) => {
      const existing = document.querySelector('script[data-lux-leaflet]');
      if (existing) {
        existing.addEventListener("load", () => resolve(window.L), { once: true });
        existing.addEventListener("error", reject, { once: true });
        return;
      }
      const script = document.createElement("script");
      script.src = luxJournalAsset("vendor/leaflet/leaflet.js");
      script.dataset.luxLeaflet = "";
      script.addEventListener("load", () => resolve(window.L), { once: true });
      script.addEventListener("error", reject, { once: true });
      document.head.append(script);
    });
  };

  const renderRecentEvents = () => {
    if (!eventMount) return;
    const { active: latest, past } = window.LUXUREAT_EVENT_UTILS.groupBrandEvents(events);
    eventMount.innerHTML = `
      <div class="lux-recent-events-inner">
        <header class="lux-recent-events-head">
          <span>${eventLabels.kicker}</span>
          <h2>${eventLabels.title}</h2>
        </header>
        <div class="lux-recent-events-latest">
          ${latest.map((event) => {
            const copy = event[lang];
            const card = event.cardImageHtml && event.cardImageMobile
              ? `<picture><source media="(max-width: 480px)" srcset="${escapeHtml(event.cardImageMobile)}">${event.cardImageHtml}</picture>`
              : event.cardImageHtml;
            return copy ? `<a href="${eventHref(event.id)}" class="lux-event-card" data-event-open="${escapeHtml(event.id)}">
              ${card || `<img loading="lazy" decoding="async" src="${escapeHtml(window.luxImageSource(event.brandCardImage || event.cardImage || event.image, true))}" alt="${escapeHtml(copy.cardTitle || copy.articleTitle)}">`}
              <span class="lux-event-card-copy">
                <small>${escapeHtml(copy.dateIso)} · ${escapeHtml(copy.city)}</small>
                <strong>${formatTitle(copy.cardTitle || copy.articleTitle)}</strong>
                <span>${formatEmphasis(copy.cardIntro || copy.intro)}</span>
                <span class="lux-narrative-link">${eventLabels.read}<span class="material-symbols-outlined" data-icon="arrow_forward" aria-hidden="true" translate="no"></span></span>
              </span>
            </a>` : "";
          }).join("")}
        </div>
        ${past.length ? `<div class="lux-past-events">
          <div class="lux-past-events-grid">${past.map((event) => {
            const copy = event[lang];
            return `<a href="${eventHref(event.id)}" class="lux-event-card" data-event-open="${escapeHtml(event.id)}">${event.cardImageHtml || `<img loading="lazy" decoding="async" src="${escapeHtml(event.brandCardImage || event.cardImage || event.image)}" alt="${escapeHtml(copy.cardTitle || copy.articleTitle)}">`}<span class="lux-event-card-copy"><small>${escapeHtml(copy.dateIso)} · ${escapeHtml(copy.city)}</small><strong>${formatTitle(copy.cardTitle || copy.articleTitle)}</strong></span></a>`;
          }).join("")}</div>
        </div>` : ""}
      </div>`;
  };
  renderRecentEvents();

  const renderExhibitionMap = () => {
    if (!mapMount) return;
    const mapLabels = lang === "zh"
      ? { kicker: "", title: "展会地图", intro: "查看 LuxurEat（露意膳）即将参与及已经结束的展会。将鼠标移至地点标记可预览，点击可打开对应活动详情。", upcoming: "即将开始", ended: "已结束", detail: "查看详情", reset: "返回中国地图视角", unavailable: "地图暂时无法加载，请稍后重试。" }
      : { kicker: "Exhibition Atlas", title: "Exhibition Map", intro: "Explore upcoming and completed LuxurEat（露意膳） exhibitions. Hover over a location to preview it, then select the marker to open the event article.", upcoming: "Upcoming", ended: "Ended", detail: "View details", reset: "Reset to China view", unavailable: "The map is temporarily unavailable. Please try again shortly." };
    const mappedEvents = events.filter((event) => Array.isArray(event.coordinates)).map((event) => ({
      ...event,
      isEnded: window.LUXUREAT_EVENT_UTILS.getEventStatus(event) === "past",
    }));
    const groups = [...mappedEvents.reduce((result, event) => {
      const key = event.coordinates.join(",");
      const group = result.get(key) || { coordinates: event.coordinates, events: [] };
      group.events.push(event);
      result.set(key, group);
      return result;
    }, new Map()).values()];
    const details = (group) => group.events.map((event) => {
      const copy = event[lang];
      const image = event.cardImage || event.previewImage || event.image;
      return `<article style="--lux-map-event-image:url('${escapeHtml(image)}')"><small class="${event.isEnded ? "is-ended" : "is-upcoming"}">${event.isEnded ? mapLabels.ended : mapLabels.upcoming}</small><strong>${escapeHtml(copy.articleTitle)}</strong><span>${escapeHtml(copy.date)} · ${escapeHtml(copy.city)}</span><button type="button" data-event-open="${escapeHtml(event.id)}">${mapLabels.detail}</button></article>`;
    }).join("");

    mapMount.innerHTML = `<div class="lux-exhibition-map-head"><span>${mapLabels.kicker}</span><h2>${mapLabels.title}</h2><p>${mapLabels.intro}</p><div><span><i class="is-upcoming"></i>${mapLabels.upcoming}</span><span><i class="is-ended"></i>${mapLabels.ended}</span></div></div><div class="lux-amap-shell"><div class="lux-amap-canvas" data-osm-map role="application" aria-label="${escapeHtml(mapLabels.title)}"></div><button type="button" class="lux-map-reset" data-map-reset aria-label="${escapeHtml(mapLabels.reset)}" title="${escapeHtml(mapLabels.reset)}"><svg class="lux-lucide" xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="8"></circle><path d="M12 2v2"></path><path d="M12 20v2"></path><path d="m4.93 4.93 1.42 1.42"></path><path d="m17.66 17.66 1.41 1.41"></path><path d="M2 12h2"></path><path d="M20 12h2"></path><path d="m6.34 17.66-1.41 1.41"></path><path d="m19.07 4.93-1.41 1.41"></path><circle cx="12" cy="12" r="2"></circle></svg></button><div class="lux-map-popover" data-map-popover hidden></div></div>`;

    const popover = mapMount.querySelector("[data-map-popover]");
    const mapCanvas = mapMount.querySelector("[data-osm-map]");
    const chinaBounds = [[18, 73], [54, 135]];
    let hideTimer;
    const showGroup = (group) => {
      clearTimeout(hideTimer);
      popover.innerHTML = details(group);
      popover.hidden = false;
    };
    const hideGroup = () => {
      clearTimeout(hideTimer);
      hideTimer = setTimeout(() => { popover.hidden = true; }, 480);
    };
    popover.addEventListener("mouseenter", () => clearTimeout(hideTimer));
    popover.addEventListener("mouseleave", hideGroup);

    loadLeaflet().then((L) => {
      const map = L.map(mapCanvas, {
        minZoom: 3,
        maxZoom: 18,
        zoomControl: true,
        worldCopyJump: false,
        scrollWheelZoom: false,
        touchZoom: false,
        doubleClickZoom: false,
        boxZoom: false,
        keyboard: false,
      });
      map.attributionControl.setPrefix(false);
      L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
      }).addTo(map);
      const resetView = () => map.fitBounds(chinaBounds, { padding: [24, 24], animate: true });
      resetView();
      groups.forEach((group) => {
        const ended = group.events.every((event) => event.isEnded);
        const city = group.events.map((event) => event[lang].city).filter((value, index, values) => values.indexOf(value) === index).join("、");
        const icon = L.divIcon({
          className: "lux-osm-marker-wrap",
          html: `<span class="lux-osm-marker ${ended ? "is-ended" : "is-upcoming"}"><span>${group.events.length}</span></span>`,
          iconSize: [40, 48],
          iconAnchor: [20, 44],
        });
        const marker = L.marker([group.coordinates[1], group.coordinates[0]], { icon, title: city, keyboard: true }).addTo(map);
        marker.on("mouseover", () => showGroup(group));
        marker.on("mouseout", hideGroup);
        marker.on("click", () => {
          showGroup(group);
          renderEvent(group.events[0].id);
        });
        const markerElement = marker.getElement();
        markerElement?.addEventListener("mouseenter", () => showGroup(group));
        markerElement?.addEventListener("mouseleave", hideGroup);
        markerElement?.addEventListener("focus", () => showGroup(group));
        markerElement?.addEventListener("blur", hideGroup);
      });
      mapMount.querySelector("[data-map-reset]").addEventListener("click", resetView);
    }).catch(() => {
      mapCanvas.classList.add("is-unavailable");
      mapCanvas.textContent = mapLabels.unavailable;
    });
  };
  renderExhibitionMap();

  const renderNewsCenter = () => {
    if (!newsMount) return;
    const stories = brandNews
      .filter((item) => item[lang])
      .sort((a, b) => window.LUXUREAT_WP_CONTENT ? 0 : b.date.localeCompare(a.date));
    newsMount.innerHTML = `
      <div class="lux-recent-events-inner">
        <header class="lux-recent-events-head"><span>${newsLabels.kicker}</span><h2>${newsLabels.title}</h2></header>
        <div class="lux-news-grid">
          ${stories.map((item, index) => {
            const story = item[lang];
            return `<a href="${newsHref(item.id)}" class="lux-event-card lux-news-card${index === 0 ? " lux-news-feature" : ""}" data-news-open="${escapeHtml(item.id)}">
            <img loading="lazy" decoding="async" src="${escapeHtml(window.luxImageSource(item.cardImage, true))}" alt="${escapeHtml(item.imageAlt || story.title)}">
            <span class="lux-event-card-copy">
              <small>${escapeHtml(story.date)} · ${escapeHtml(story.category)}</small>
              <strong>${escapeHtml(story.title)}</strong>
              <span>${escapeHtml(story.intro)}</span>
              <span class="lux-narrative-link">${escapeHtml(newsLabels.read)}<span class="material-symbols-outlined" data-icon="arrow_forward" aria-hidden="true" translate="no"></span></span>
            </span>
          </a>`;
          }).join("")}
        </div>
      </div>`;
    const grid = newsMount.querySelector(".lux-news-grid");
    const cards = [...grid.children];
    const pageNav = document.createElement("nav");
    grid.after(pageNav);
    luxCreatePagination(pageNav, { total: () => cards.length, pageSize: 6, scrollTarget: newsMount, onChange: (page, size) => {
      const start = (page - 1) * size;
      cards.forEach((card, index) => { card.hidden = index < start || index >= start + size; });
    } });
  };
  renderNewsCenter();

  const renderAboutStory = () => {
    if (!aboutMount || aboutRendered || !aboutArticle) return;
    const [titleBrand, ...titleRest] = aboutArticle.title.split("｜");
    const paragraphs = (content) => content.map((paragraph) => paragraph?.type === "html" ? paragraph.html : `<p>${escapeHtml(paragraph)}</p>`).join("");
    const dividerMedia = aboutArticle.aboutPresentation?.divider || (!window.LUXUREAT_WP_CONTENT ? {src:luxJournalAsset("media/brand/about-aquaculture-divider.webp"), alt:lang === "zh" ? "山水之间的可持续水产养殖场" : "Sustainable aquaculture among mountains and clear water", section:2} : null);
    const tour = aboutArticle.aboutPresentation?.tour || (!window.LUXUREAT_WP_CONTENT ? {url:"https://trufflebar.com/vr/", title:lang === "zh" ? "曼谷 TruffleBar & Restaurant 360° 全景体验" : "TruffleBar & Restaurant Bangkok 360° virtual tour", caption:lang === "zh" ? "TruffleBar & Restaurant · 曼谷全景体验" : "TruffleBar & Restaurant · Bangkok Virtual Tour", linkLabel:lang === "zh" ? "全屏打开" : "Open Full Screen", section:1} : null);
    const sectionHtml = aboutArticle.sections.map(([heading, content, headingHtml], index) => {
      const media = aboutArticle.sectionMedia[index] || [];
      const figures = media.map((item) => `<figure>
        <button type="button" class="lux-about-image-button" data-about-image="${escapeHtml(item.src)}" data-about-image-alt="${escapeHtml(item.alt)}" aria-label="${escapeHtml(aboutLabels.view)}: ${escapeHtml(item.alt)}">
          ${item.imageHtml || `<img loading="lazy" decoding="async" src="${escapeHtml(item.src)}" alt="${escapeHtml(item.alt)}">`}
          <span>${escapeHtml(aboutLabels.view)}</span>
        </button>
      </figure>`).join("");
      const gallery = index === aboutArticle.sections.length - 1
        ? `<div class="lux-about-carousel" data-about-carousel data-carousel-hint="${escapeHtml(aboutLabels.slide)}">
            <button type="button" class="lux-about-carousel-arrow is-prev" data-about-carousel-step="-1" aria-label="${escapeHtml(aboutLabels.previous)}"><svg class="lux-lucide" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg></button>
            <div class="lux-about-carousel-track">${figures}</div>
            <button type="button" class="lux-about-carousel-arrow is-next" data-about-carousel-step="1" aria-label="${escapeHtml(aboutLabels.next)}"><svg class="lux-lucide" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></button>
          </div>`
        : `<div class="lux-reader-section-media">${figures}</div>`;
      const divider = dividerMedia && index === dividerMedia.section
        ? `<figure class="lux-about-section-divider">${dividerMedia.imageHtml || `<img loading="lazy" decoding="async" src="${escapeHtml(dividerMedia.src)}" alt="${escapeHtml(dividerMedia.alt)}">`}</figure>`
        : "";
      const virtualTour = tour && index === tour.section
        ? `<figure class="lux-about-vr">
            <iframe loading="lazy" src="${escapeHtml(tour.url)}" title="${escapeHtml(tour.title)}" allow="fullscreen; accelerometer; gyroscope" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
            <figcaption><span>${escapeHtml(tour.caption)}</span><a href="${escapeHtml(tour.url)}" target="_blank" rel="noopener">${escapeHtml(tour.linkLabel)}<svg class="lux-lucide" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"></path><path d="M7 7h10v10"></path></svg></a></figcaption>
          </figure>`
        : "";
      return `${divider}${virtualTour}<section class="lux-reader-section" id="lux-about-section-${index}">
        <h3>${headingHtml ?? escapeHtml(heading)}</h3>
        ${paragraphs(content)}
        ${gallery}
      </section>`;
    }).join("");

    aboutMount.innerHTML = `
      <div class="lux-recent-events-inner">
        <header class="lux-recent-events-head">
          <span>${escapeHtml(aboutLabels.kicker)}</span>
          <h2>${escapeHtml(aboutLabels.title)}</h2>
        </header>
      </div>
      <article class="lux-reader-layout">
        <section class="lux-reader-hero">
          <div class="lux-reader-hero-copy">
            <div class="lux-reader-meta-grid"><span>${escapeHtml(aboutLabels.journal)}</span><span>${escapeHtml(aboutLabels.title)}</span><span>${escapeHtml(aboutLabels.story)}</span><span>${escapeHtml(aboutLabels.madeIn)}</span></div>
            <h2>${titleRest.length ? `<span class="lux-about-title-brand">${escapeHtml(titleBrand)}｜</span>${escapeHtml(titleRest.join("｜"))}` : escapeHtml(titleBrand)}</h2>
            <p class="lux-reader-summary">${escapeHtml(aboutArticle.intro)}</p>
          </div>
          <figure class="lux-reader-cover">
            <button type="button" class="lux-about-image-button" data-about-image="${escapeHtml(aboutArticle.image)}" data-about-image-alt="${escapeHtml(aboutLabels.portrait)}" aria-label="${escapeHtml(aboutLabels.view)}: ${escapeHtml(aboutLabels.portrait)}">
              ${aboutArticle.imageHtml || `<img loading="lazy" decoding="async" src="${escapeHtml(aboutArticle.image)}" alt="${escapeHtml(aboutLabels.portrait)}">`}
              <span>${escapeHtml(aboutLabels.view)}</span>
            </button>
          </figure>
        </section>
        <section class="lux-reader-content lux-about-content">
          <div class="lux-reader-copy">
            <section class="lux-reader-section lux-reader-section-opening">${paragraphs(aboutArticle.opening)}</section>
            ${sectionHtml}
            ${aboutArticle.quote ? `<blockquote class="lux-reader-quote">${aboutArticle.quoteHtml ?? escapeHtml(aboutArticle.quote)}</blockquote>` : ""}
          </div>
        </section>
      </article>`;
    if (typeof initLuxScrollReveal === "function") initLuxScrollReveal(aboutMount);
  };
  renderAboutStory();

  if (aboutMount) {
    aboutMount.querySelectorAll("[data-about-carousel]").forEach((carousel) => {
      const track = carousel.querySelector(".lux-about-carousel-track");
      if (!track) return;
      let timer;
      const advance = () => track.scrollTo({ left: track.scrollLeft >= track.scrollWidth - track.clientWidth - 1 ? 0 : track.scrollLeft + track.clientWidth * .8, behavior: "smooth" });
      const stop = () => clearInterval(timer);
      const start = () => {
        stop();
        if (!matchMedia("(prefers-reduced-motion: reduce), (max-width: 767px)").matches && track.scrollWidth > track.clientWidth) timer = setInterval(advance, 4000);
      };
      carousel.addEventListener("mouseenter", stop);
      carousel.addEventListener("mouseleave", start);
      carousel.addEventListener("focusin", stop);
      carousel.addEventListener("focusout", (event) => { if (!carousel.contains(event.relatedTarget)) start(); });
      document.addEventListener("visibilitychange", () => document.hidden ? stop() : start());
      start();
    });
    const lightbox = document.createElement("dialog");
    lightbox.className = "lux-about-lightbox";
    lightbox.innerHTML = `<div class="lux-image-lightbox-frame"><button type="button" data-about-lightbox-close aria-label="${escapeHtml(aboutLabels.close)}"><svg class="lux-lucide" viewBox="0 0 24 24" aria-hidden="true"><path d="m18 6-12 12"/><path d="m6 6 12 12"/></svg></button><img loading="lazy" decoding="async" alt=""></div>`;
    document.body.appendChild(lightbox);

    document.addEventListener("click", (event) => {
      const imageTrigger = event.target.closest("[data-about-image]");
      if (imageTrigger) {
        const image = lightbox.querySelector("img");
        image.src = imageTrigger.dataset.aboutImage;
        image.alt = imageTrigger.dataset.aboutImageAlt || "";
        lightbox.showModal();
        return;
      }

      const carouselTrigger = event.target.closest("[data-about-carousel-step]");
      if (carouselTrigger) {
        const track = carouselTrigger.closest("[data-about-carousel]").querySelector(".lux-about-carousel-track");
        track.scrollBy({ left: Number(carouselTrigger.dataset.aboutCarouselStep) * track.clientWidth * .8, behavior: "smooth" });
        return;
      }

      if (event.target === lightbox || event.target.closest("[data-about-lightbox-close]")) lightbox.close();
    });
  }

  const syncReaderCards = () => {
    const seen = new Set();
    const sync = (node, article) => {
      if (!node || seen.has(node) || node.closest(".lux-home-harvest, .lux-olive-recipe-stories") || node.matches(".lux-recipe-theme-card")) return;
      seen.add(node);
      if (node.matches(".lux-journal-season-card")) article = {...article, cardTitle: article.title, cardImage: article.image, cardPosition: article.cardPosition || "center"};
      const image = node.querySelector("img");
      const background = node.querySelector(".lux-dark-photo-bg, [style*='background-image']");
      if (image) {
        const source = article.cardImage || article.image;
        const existing = image.getAttribute("data-lux-src") || image.getAttribute("src");
        const sameImage = existing && new URL(window.luxImageSource(existing), document.baseURI).pathname === new URL(source, document.baseURI).pathname;
        if (!sameImage) {
          image.removeAttribute("srcset");
          image.removeAttribute("sizes");
          image.removeAttribute("data-lux-mobile-src");
          if (image.hasAttribute("data-lux-src")) image.setAttribute("data-lux-src", window.luxImageSource(source, true));
          else image.src = window.luxImageSource(source, true);
        }
        if (!sameImage) image.removeAttribute("data-lux-page-alt");
        if (image.getAttribute("data-lux-page-alt") !== "1" || !image.alt.trim()) {
          image.alt = article.cardImageAlt || article.imageAlt || article.cardTitle || article.title;
        }
        if (article.cardPosition || article.coverPosition) image.style.objectPosition = article.cardPosition || article.coverPosition;
      } else if (background) {
        background.style.backgroundImage = `url("${article.cardImage || article.image}")`;
      }
      const heading = node.querySelector("h1,h2,h3,h4");
      const headingLabel = heading?.querySelector("a") || heading;
      if (headingLabel) headingLabel.textContent = article.cardTitle || article.title;
      const eyebrow = Array.from(node.querySelectorAll("span"))
        .find((span) => !span.closest("a,button") && !span.classList.contains("material-symbols-outlined") && /\D/.test(span.textContent.trim()) && span.textContent.trim().length < 64);
      if (eyebrow) eyebrow.textContent = article.cardEyebrow || article.eyebrow;
      const paragraph = node.querySelector("p");
      if (paragraph) {
        paragraph.textContent = article.cardText || article.intro;
        paragraph.style.whiteSpace = article.cardText?.includes("\n") ? "pre-line" : "";
      }
    };

    document.querySelectorAll("[data-reader-open]").forEach((trigger) => {
      if (trigger.closest(".lux-home-market-collage")) return;
      const id = trigger.dataset.readerOpen;
      const article = window.LUXUREAT_ACADEMY_DATA?.articles?.[id] || articles[id];
      if (!article) return;
      sync(trigger.closest(".lux-journal-season-card, .lux-reader-card, .article-card") || trigger.parentElement, article);
    });
  };
  syncReaderCards();

  const reader = document.createElement("div");
  reader.className = "lux-reader";
  reader.hidden = true;
  reader.innerHTML = `
    <div class="lux-reader-backdrop" data-reader-close></div>
    <section class="lux-reader-panel" role="dialog" aria-modal="true" aria-labelledby="lux-reader-title">
      <header class="lux-reader-header">
        <div class="lux-reader-header-share" data-share-ui></div>
        <button type="button" class="lux-reader-back" data-reader-back hidden></button>
        <button type="button" class="lux-reader-close" data-reader-close></button>
      </header>
      <div class="lux-reader-body" tabindex="-1"></div>
      <div class="lux-share-qr" data-share-qr hidden role="dialog" aria-modal="true" aria-label="${lang === "zh" ? "微信分享" : "Share with WeChat"}"><div><button type="button" data-share-qr-close aria-label="${lang === "zh" ? "关闭" : "Close"}">×</button><strong data-share-qr-title></strong><div data-share-qr-image></div><p data-share-qr-help></p></div></div>
    </section>`;
  document.body.appendChild(reader);

  const body = reader.querySelector(".lux-reader-body");
  const panel = reader.querySelector(".lux-reader-panel");
  const backButton = reader.querySelector("[data-reader-back]");
  const closeButtons = reader.querySelectorAll("[data-reader-close]");
  let currentId = "";
  let readerRequest = 0;
  let archiveOrigin = false;
  const stack = [];
  let restoringEntry = true;
  let returnPosition;
  const enterView = (id, push, preserveStack = false) => {
    if (push && currentId && currentId !== id) stack.push({ id: currentId, ...window.luxReaderPosition(body) });
    else if (!push && !preserveStack) stack.length = 0;
    if (restoringEntry) {
      const prior = history.state?.luxReaderTrail;
      if (prior?.id === id && Array.isArray(prior.parents)) stack.push(...prior.parents);
      restoringEntry = false;
    }
    currentId = id;
  };
  const setReaderHash = (hash, id) => {
    if (entryId === id) hash = "";
    if (location.hash !== hash) history.replaceState(history.state, "", location.pathname + location.search + hash);
  };
  const caviarSpeciesSlugs = new Set(["white-sturgeon-caviar", "sevruga-caviar", "oscetra-caviar", "kaluga-amur-caviar", "beluga-caviar", "baerii-caviar"]);
  const seasonalReaderIds = new Set(archiveGroups().flatMap(([, ids]) => ids));
  window.luxInitReaderShare(reader, body, lang);
  const syncReaderTop = () => {
    panel.classList.toggle("is-at-top", body.scrollTop <= 4);
  };

  const showReader = (copy) => {
    window.luxGroupHeading?.(body.querySelector("#lux-reader-title"));
    reader.hidden = false;
    if (entry) entry.inert = true;
    reader.querySelector("[data-share-qr]").hidden = true;
    document.body.classList.add("lux-reader-open");
    window.luxUpdateReaderBack?.(body, backButton, "reader", stack.filter(parent => parent.id !== "__archive").length);
    backButton.textContent = copy.back;
    reader.querySelector(".lux-reader-close").textContent = copy.close;
    body.focus();
    body.scrollTop = 0;
    if (!body.querySelector(".lux-reader-loading")) {
      history.replaceState({ ...history.state, luxReaderTrail: { id: currentId, parents: stack.slice() } }, "");
      if (returnPosition?.id === currentId) window.luxRestoreReaderPosition(body, returnPosition);
      returnPosition = null;
      window.luxRestoreLinkPosition?.(body);
    }
    syncReaderTop();
  };

  const showReaderLoading = (title = '', kind = 'reader') => {
    body.innerHTML = `<article class="lux-reader-loading${kind === "news" ? " is-news" : ""}"><h2 id="lux-reader-title">${escapeHtml(title)}</h2><p role="status" aria-live="polite">${lang === "zh" ? "正在加载正文…" : "Loading article…"}</p></article>`;
    showReader(labels());
  };
  const showReaderError = (title, id, kind = 'reader') => {
    const attribute = {reader:'data-reader-related', blog:'data-reader-open', news:'data-news-open'}[kind];
    body.innerHTML = `<article class="lux-reader-loading${kind === "news" ? " is-news" : ""}"><h2 id="lux-reader-title">${escapeHtml(title)}</h2><p role="alert">${lang === "zh" ? "内容暂时无法加载，请重试。" : "Content is temporarily unavailable. Please retry."}</p><button type="button" ${attribute}="${escapeHtml(id)}">${lang === "zh" ? "重试" : "Retry"}</button></article>`;
    showReader(labels());
  };
  window.luxReaderError = showReaderError;
  window.luxReaderLoading = (title, nestedId) => {
    // Save the parent scroll anchor while its content is still mounted.
    if (nestedId && currentId) enterView(nestedId, true, true);
    const request = ++readerRequest;
    showReaderLoading(title);
    return () => request === readerRequest;
  };

  const renderArchive = (push) => {
    readerRequest++;
    enterView("__archive", push, true);
    const copy = labels();
    const groups = archiveGroups();
    const allLabel = document.documentElement.lang?.startsWith("zh") ? "全部内容" : "All Collections";
    const items = groups.flatMap(([title, ids]) => ids.map((id) => ({ id, title })));
    body.innerHTML = `
      <article class="lux-reader-archive">
        <div class="lux-reader-archive-head">
          <h2>${escapeHtml(copy.archive)}</h2>
          <div class="lux-reader-archive-tabs">
            <button type="button" class="is-active" data-reader-archive-filter="all">${escapeHtml(allLabel)}</button>
            ${groups.map(([title]) => `<button type="button" data-reader-archive-filter="${escapeHtml(title)}">${escapeHtml(title)}</button>`).join("")}
          </div>
        </div>
        <div class="lux-reader-archive-grid">
          ${items.map(({ id, title }) => {
            const item = articles[id];
            return item ? `
              <button type="button" class="lux-reader-archive-card" data-reader-archive-item="${escapeHtml(id)}" data-reader-archive-category="${escapeHtml(title)}">
                <span class="lux-reader-archive-media" style="--lux-story-card-position: ${escapeHtml(item.cardPosition || "center")}">${item.imageHtml || `<img loading="lazy" decoding="async" src="${escapeHtml(item.image)}" alt="${escapeHtml(item.imageAlt || item.title)}">`}<span class="lux-reader-archive-cta">${copy.read}</span></span>
                <span class="lux-reader-archive-copy"><span>${escapeHtml(item.eyebrow)}</span><strong>${escapeHtml(item.title)}</strong><small>${escapeHtml(lang === "zh" ? item.meta.split("·").map((part, index) => index ? part.trim() : localizeArchiveLabel(part.trim())).join(" · ") : item.meta)}</small></span>
              </button>` : "";
          }).join("")}
        </div>
      </article>`;
    showReader(copy);
  };

  const topicArt = (article) => article.imageHtml || (article.image
    ? `<img loading="lazy" decoding="async" src="${escapeHtml(article.image)}" alt="${escapeHtml(article.imageAlt || article.title)}">`
    : `<div class="lux-reader-cover-art ${escapeHtml(article.artClass || "is-caviar")}" role="img" aria-label="${escapeHtml(article.title)}"></div>`);

  const relatedArt = (id, article) => {
    // An opened article carries its full-size hero. Reuse the public list
    // entry for the small recommendation even after navigating back.
    const card = window.LUXUREAT_ACADEMY_DATA?.articles?.[id];
    if (!card?.image) return topicArt(article);
    const sizes = card.imageSrcset ? `srcset="${escapeHtml(card.imageSrcset)}" sizes="auto, 310px"` : "";
    return `<img loading="lazy" decoding="async" ${sizes} src="${escapeHtml(card.image)}" alt="${escapeHtml(card.imageAlt || card.title)}">`;
  };

  const textHero = (metadata, title, summary, cover) => `<section class="lux-reader-hero">
    <div class="lux-reader-hero-copy">
      <div class="lux-reader-meta-grid">${metadata.filter(Boolean).map(item => `<span>${escapeHtml(item)}</span>`).join("")}</div>
      <h2 id="lux-reader-title">${formatTitle(title)}</h2>
      ${summary ? `<p class="lux-reader-summary">${escapeHtml(summary)}</p>` : ""}
    </div>
    ${cover ? `<figure class="lux-reader-cover">${cover}</figure>` : ""}
  </section>`;

  const render = async (id, push) => {
    const request = ++readerRequest;
    let article = articles[id];
    if (!article) return;
    enterView(id, push, true);
    if (window.LUXUREAT_WP_CONTENT && ["recipe", "story"].includes(article.type)) showReaderLoading(article.title);
    if (window.LUXUREAT_WP_CONTENT && article.type === "story") {
      try {
        const current = await loadStoryArticle(id);
        if (request !== readerRequest) return;
        article = current;
      } catch {
        if (request === readerRequest) {
          body.innerHTML = `<p role="status">${lang === "zh" ? "品牌故事暂时无法加载，请稍后重试。" : "Brand story is temporarily unavailable. Please try again."}</p><button type="button" data-reader-related="${escapeHtml(id)}">${lang === "zh" ? "重试" : "Retry"}</button>`;
          showReader(labels());
        }
        return;
      }
    }
    if (window.LUXUREAT_WP_CONTENT && article.type === "recipe") {
      try {
        const response = await (window.luxFetchContent || fetch)(`${window.LUXUREAT_WP_CONTENT}recipe/${lang}/${encodeURIComponent(id)}`, {cache: "no-store"});
        if (!response.ok) throw new Error("Recipe request failed");
        const record = await response.json();
        const current = record.recipeArticle;
        if (record.source !== id || record.lang !== lang || record.kind !== "recipe" || current?.source !== id || current.lang !== lang || current.type !== "recipe" || typeof current.bodySlots?.extraHtml !== "string" || !["ingredients", "steps", "nutrition"].every(key => Array.isArray(current.bodySlots[key]))) throw new Error("Recipe identity mismatch");
        if (request !== readerRequest) return;
        current.imageHtml = record.imageHtml || '';
        article = current;
        articles[id] = current;
      } catch {
        if (request === readerRequest) showReaderError(article.title, id);
        return;
      }
    }
    if (request !== readerRequest) return;
    setReaderHash(`#reader-${id}`, id);
    const copy = labels();
    if (id.startsWith(lang + "-academy-")) {
      const index = window.LUXUREAT_ACADEMY_DATA?.articles || articles;
      article = {...article, related: luxBlogRecommendations(article, index, returnPosition?.id === id)};
    }
    if (article.cmsHtml !== undefined && article.slug && article.type !== "recipe") {
      const cmsDoc = document.createElement("div");
      cmsDoc.innerHTML = article.cmsHtml.replaceAll(/https?:\/\/i\d\.wp\.com\/luxureat\.cn\/wp-content\/uploads\//g, "https://luxureat.cn/wp-content/uploads/");
      cmsDoc.querySelectorAll(":scope > table").forEach((table) => {
        const headers = table.rows[0]?.cells;
        if (!headers?.length || headers[0].tagName !== "TH") return;
        const wrap = document.createElement("div");
        wrap.className = "lux-reader-table-wrap";
        wrap.tabIndex = 0;
        wrap.setAttribute("role", "region");
        wrap.setAttribute("aria-label", table.caption?.textContent || (lang === "zh" ? "数据表格" : "Data table"));
        wrap.style.setProperty("--lux-table-columns", headers.length);
        table.replaceWith(wrap);
        wrap.append(table);
      });
      const cmsHeadings = [...cmsDoc.querySelectorAll("h2, h3")];
      cmsHeadings.forEach((heading, index) => { heading.id = `lux-reader-section-${index}`; });
      const plainText = `${article.intro} ${cmsDoc.textContent}`;
      const units = article.lang === "zh" ? plainText.replace(/\s/g, "").length / 300 : (plainText.match(/[A-Za-z0-9]+(?:['’-][A-Za-z0-9]+)*/g) || []).length / 200;
      const readTime = article.lang === "zh" ? `${Math.max(1, Math.ceil(units))} 分钟阅读` : `${Math.max(1, Math.ceil(units))} min read`;
      const metaParts = (article.meta || "").split("·").map((part) => part.trim()).filter(Boolean);
      const date = article.date || article.publishedAt || (metaParts.find((part) => /^(?:19|20)\d{2}(?:[-./年]\d{1,2})?/.test(part)) || (article.lang === "zh" ? "2026年10月28日" : "October 28, 2026"));
      const metadata = [article.lang === "zh" ? "知识博客" : "Knowledge Blog", article.column || article.eyebrow, readTime, article.keyword || metaParts.find((part) => !/^(?:19|20)\d{2}/.test(part)) || article.topicLabel];
      const sidebar = [[article.lang === "zh" ? "栏目" : "Column", article.column || article.eyebrow], [article.lang === "zh" ? "档案" : "Series", article.archive || article.topicLabel], [article.lang === "zh" ? "日期" : "Date", date]];
      const tocLabel = article.lang === "zh" ? "目录" : "Contents";
      body.innerHTML = `<article class="lux-reader-layout lux-academy-reader${article.wideCover ? " is-wide-cover" : ""}">${textHero(metadata, article.title, article.intro, article.image ? topicArt(article) : "")}<section class="lux-reader-content"><aside class="lux-reader-aside">${sidebar.map(([label, value]) => `<span>${escapeHtml(label)}：${escapeHtml(value)}</span>`).join("")}</aside><aside class="lux-reader-pull"><p>${escapeHtml(article.asideSummary || article.intro)}</p><nav class="lux-reader-toc" aria-label="${escapeHtml(tocLabel)}"><span>${escapeHtml(tocLabel)}</span>${cmsHeadings.map((heading) => `<a href="#${escapeHtml(heading.id)}">${escapeHtml(heading.textContent.trim())}</a>`).join("")}</nav></aside><div class="lux-reader-copy lux-cms-prose">${cmsDoc.innerHTML}</div></section>${article.related?.length ? `<section class="lux-reader-related"><div class="lux-reader-related-head"><h3>${copy.related}</h3></div><div class="lux-reader-related-grid">${article.related.map((relatedId) => { const related = articles[relatedId]; const isCaviarSpecies = caviarSpeciesSlugs.has(related?.slug); return related ? `<button type="button"${related.wideCover || isCaviarSpecies ? ` class="${[related.wideCover && "is-wide-cover", isCaviarSpecies && "is-caviar-species-related"].filter(Boolean).join(" ")}"` : ""} data-reader-related="${escapeHtml(relatedId)}"><span class="lux-reader-related-media">${relatedArt(relatedId, related)}<span class="lux-reader-related-cta">${copy.read}</span></span><span>${escapeHtml(article.topicLabel || related.topicLabel)}</span><strong>${escapeHtml(related.title)}</strong></button>` : ""; }).join("")}</div></section>` : ""}</article>`;
      window.luxPrioritizeReaderImages?.(body.firstElementChild, ".lux-reader-copy img, .lux-reader-related-media img");
      showReader(copy);
      return;
    }
    if (article.type === "recipe" && article.recipe) {
      let recipe = article.recipe;
      const slots = article.bodySlots;
      if (slots) recipe = {...recipe, time: slots.time, difficulty: slots.difficulty, servings: slots.servings, ingredients: slots.ingredients, steps: slots.steps, nutrition: slots.nutrition};
      if (!window.LUXUREAT_WP_CONTENT && article.cmsHtml) {
        const cms = document.createElement("div");
        cms.innerHTML = article.cmsHtml;
        const items = (selector) => [...(cms.querySelector(selector)?.querySelectorAll("li") || [])].map((node) => node.textContent.trim());
        const factsText = [...cms.querySelectorAll("p")].map((node) => node.textContent).find((text) => /(?:时间|Time)[：:]/i.test(text) && /(?:难度|Difficulty)[：:]/i.test(text)) || "";
        const facts = factsText.split("·").map((part) => part.split(/[：:]/).at(-1).trim());
        const nutrition = [...cms.querySelectorAll("dl dt")].map((dt) => [dt.textContent.trim(), dt.nextElementSibling?.textContent.trim() || ""]);
        const ingredients = items("ul");
        const steps = items("ol");
        recipe = { ...recipe, ingredients: ingredients.length ? ingredients : recipe.ingredients, steps: steps.length ? steps : recipe.steps, nutrition: nutrition.length ? nutrition : recipe.nutrition, time: facts[0] || recipe.time, difficulty: facts[1] || recipe.difficulty, servings: facts[2] || recipe.servings };
      }
      const relatedContent = window.LUXUREAT_WP_CONTENT ? {} : contentLinks[topicFor(id, article)] || {};
      const relatedKnowledge = window.LUXUREAT_WP_CONTENT ? article.relatedKnowledge || [] : knowledgeForRecipe(id, article, relatedContent.knowledge);
      const recipeLabels = article.lang === "zh"
        ? { time: "时间", difficulty: "难度", servings: "份量", ingredients: "食材", method: "准备", nutrition: "每份的估计营养成分", region: "参考产区", oil: "推荐用油", professionalTip: "专业提示", foodSafety: "食品安全", allergens: "过敏原提示", substitutions: "可替换食材", knowledge: "相关知识", products: "相关产品" }
        : { time: "Time", difficulty: "Difficulty", servings: "Serves", ingredients: "Ingredients", method: "Method", nutrition: "Estimated nutrition per serving", region: "Reference region", oil: "Suggested oil", professionalTip: "Professional tip", foodSafety: "Food safety", allergens: "Allergen note", substitutions: "Substitutions", knowledge: "Related guide", products: "Related products" };
      const productCategories = article.productCategories?.length
        ? article.productCategories
        : [article.productCategory || relatedContent.productCategory].filter(Boolean);
      const productIndex = document.querySelector('.lux-nav a[href$="product.html"], .lux-nav a[href$="/product/"]')?.href || "product.html";
      const productUrl = new URL(productIndex, location.href);
      if (productCategories.length) productUrl.searchParams.set("category", productCategories.join(","));
      productUrl.hash = productCategories.length ? "product-catalogue" : "";
      const productHref = productUrl.href;
      const productCta = recipe.products || relatedContent.product;
      body.innerHTML = `
        <article class="lux-reader-layout lux-recipe-reader">
          ${textHero([article.eyebrow, recipe.region], article.title, article.intro, topicArt(article))}
          <dl class="lux-recipe-facts">
                <div><dt>${recipeLabels.time}</dt><dd>${escapeHtml(recipe.time)}</dd></div>
                <div><dt>${recipeLabels.difficulty}</dt><dd>${escapeHtml(recipe.difficulty)}</dd></div>
                <div><dt>${recipeLabels.servings}</dt><dd>${escapeHtml(recipe.servings)}</dd></div>
          </dl>
          <section class="lux-recipe-body">
            <aside class="lux-recipe-ingredients">
              <h3>${recipeLabels.ingredients}</h3>
              <ul>${recipe.ingredients.map((item) => `<li>${slots ? item : escapeHtml(item)}</li>`).join("")}</ul>
            </aside>
            <div class="lux-recipe-method">
              <h3>${recipeLabels.method}</h3>
              <ol>${recipe.steps.map((item) => `<li>${slots ? item : escapeHtml(item)}</li>`).join("")}</ol>
            </div>
          </section>
          <section class="lux-recipe-nutrition">
            <header><h3>${recipeLabels.nutrition}</h3></header>
            ${recipe.nutritionNote ? `<p class="lux-recipe-nutrition-note">${escapeHtml(recipe.nutritionNote)}</p>` : ""}
            <dl>${recipe.nutrition.map(([label, value]) => `<div><dt>${slots ? label : escapeHtml(label)}</dt><dd>${slots ? value : escapeHtml(value)}</dd></div>`).join("")}</dl>
            ${article.video ? `<figure class="lux-recipe-video">
              <video controls playsinline preload="none" poster="${escapeHtml(article.video.poster || article.image)}" aria-label="${escapeHtml(article.title)} — ${article.lang === "zh" ? "菜品相关素材画面" : "related stock footage"}"><source src="${escapeHtml(article.video.src)}" type="${escapeHtml(article.video.mime || "video/mp4")}"></video>
              <figcaption>${escapeHtml(article.video.description)}</figcaption>
            </figure>` : ""}
            ${article.extraVideos?.length ? `<div class="lux-recipe-extra-videos">${article.extraVideos.map((src, index) => `<video style="flex-grow: ${article.extraVideoRatios[index]}; aspect-ratio: ${article.extraVideoRatios[index]}" data-lux-autoplay muted loop playsinline preload="none" controls aria-label="${escapeHtml(article.title)} ${index + 1}"><source data-src="${escapeHtml(src)}" type="${escapeHtml(article.extraVideoMimes?.[index] || "video/mp4")}"></video>`).join("")}</div>` : ""}
          </section>
          <section class="lux-recipe-details">
            ${[[recipeLabels.region, recipe.region], [recipeLabels.oil, recipe.oil], [recipeLabels.professionalTip, recipe.professionalTip], [recipeLabels.foodSafety, recipe.foodSafety], [recipeLabels.allergens, recipe.allergens], [recipeLabels.substitutions, recipe.substitutions]].filter(([, value]) => value).map(([label, value]) => `<div><dt>${escapeHtml(label)}</dt><dd>${escapeHtml(value)}</dd></div>`).join("")}
            ${relatedKnowledge.length ? `<div><dt>${recipeLabels.knowledge}</dt><dd><nav class="flex flex-col items-start gap-2" aria-label="${recipeLabels.knowledge}">${relatedKnowledge.map((link) => `<a class="lux-recipe-product-link" href="${escapeHtml(link.href)}">${escapeHtml(link.label)}<svg class="lux-lucide" aria-hidden="true" viewBox="0 0 24 24"><path d="M7 17 17 7M7 7h10v10"/></svg></a>`).join("")}</nav></dd></div>` : ""}
            ${productCta ? `<div><dt>${recipeLabels.products}</dt><dd><a class="lux-recipe-product-link" href="${escapeHtml(productHref)}" data-lux-cta data-lux-cta-type="product" data-lux-cta-id="${escapeHtml(id)}" data-lux-cta-location="recipe-details">${escapeHtml(productCta)}<svg class="lux-lucide" aria-hidden="true" viewBox="0 0 24 24"><path d="M7 17 17 7M7 7h10v10"/></svg></a></dd></div>` : ""}
          </section>
          ${slots?.extraHtml ? `<div class="lux-cms-prose">${slots.extraHtml}</div>` : ""}
        </article>`;
      showReader(copy);
      return;
    }
    const articleSections = article.sections.length || article.type === "story" ? article.sections : [[copy.note, copy.noteText]];
    const contentText = (item) => typeof item === "string"
      ? item
      : item?.type === "table"
        ? item.rows.flat().join(" ")
        : item?.lines?.join("") || item?.text || "";
    const paragraphs = (content, mergeShortCopy = false) => {
      const items = Array.isArray(content) ? content : [content];
      if (mergeShortCopy && items.every((item) => typeof item === "string")) {
        const groups = [];
        for (const item of items) {
          const isListItem = item.startsWith("• ");
          const previous = groups.at(-1);
          if (isListItem && previous?.type === "list") previous.items.push(item.slice(2));
          else if (isListItem) groups.push({ type: "list", items: [item.slice(2)] });
          else if (previous?.type === "copy") previous.items.push(item);
          else groups.push({ type: "copy", items: [item] });
        }
        return groups.map((group) => group.type === "list"
          ? `<ul class="lux-reader-prose-list">${group.items.map((item) => `<li>${escapeHtml(item)}</li>`).join("")}</ul>`
          : `<p>${group.items.map(escapeHtml).join(article.lang === "zh" ? "" : " ")}</p>`).join("");
      }
      return items.map((item) => item?.type === "html" ? item.html : item?.type === "table"
        ? `<div class="lux-reader-table-wrap"><table><tbody>${item.rows.map((row, rowIndex) => `<tr>${row.map((cell) => `<${rowIndex ? "td" : "th"}>${escapeHtml(cell)}</${rowIndex ? "td" : "th"}>`).join("")}</tr>`).join("")}</tbody></table></div>`
        : item?.type === "strong"
        ? `<p class="lux-reader-inline-heading"><strong>${escapeHtml(item.text)}</strong></p>`
        : item?.type === "quote"
          ? `<blockquote class="lux-reader-indent-quote">${item.lines.map((line, index) => `<p>${item.bold?.includes(index) ? `<strong>${escapeHtml(line)}</strong>` : escapeHtml(line)}</p>`).join("")}</blockquote>`
          : `<p>${escapeHtml(item)}</p>`)
        .join("");
    };
    const opening = article.opening || [];
    const plainText = [article.intro, ...opening.map(contentText), ...articleSections.flatMap(([, content]) => (Array.isArray(content) ? content : [content]).map(contentText))].join(" ");
    const units = article.lang === "zh" ? plainText.replace(/\s/g, "").length / 300 : (plainText.match(/[A-Za-z0-9]+(?:['’-][A-Za-z0-9]+)*/g) || []).length / 200;
    const minutes = Math.max(1, Math.ceil(units));
    const metaParts = article.meta.split("·").map((part) => part.trim()).filter(Boolean);
    const readTime = article.lang === "zh" ? `${minutes} 分钟阅读` : `${minutes} min read`;
    const issue = article.slug
      ? (article.lang === "zh" ? "知识博客" : "Knowledge Blog")
      : (article.lang === "zh" ? "品牌调查" : "LuxurEat (露意膳) Journal");
    const metaItems = [issue, article.eyebrow, readTime, metaParts[1] || metaParts[0] || ""];
    const asideRows = [
      [article.lang === "zh" ? "栏目" : "Column", article.column || article.eyebrow],
      [article.lang === "zh" ? "档案" : "Series", article.archive || localizeArchiveLabel(metaParts[0]) || copy.archive],
      [article.lang === "zh" ? "日期" : "Date", article.date || article.publishedAt || (metaParts.find((part) => /^(?:19|20)\d{2}(?:[-./年]\d{1,2})?/.test(part)) || (article.lang === "zh" ? "2026年10月28日" : "October 28, 2026"))],
    ].filter(([, value]) => value);
    const tocLabel = article.lang === "zh" ? "目录" : "Contents";
    const figureLabel = article.lang === "zh" ? "图" : "Figure";
    const openingHtml = opening.length ? `<section class="lux-reader-section lux-reader-section-opening">${paragraphs(opening, Boolean(article.slug))}</section>` : "";
    const articleLinks = recipeForArticle(article, contentLinks[article.topic]?.recipe);
    const primaryArticleLink = articleLinks[0];
    const secondaryArticleLinks = articleLinks.slice(1);
    const middleSectionIndex = Math.max(0, Math.ceil(articleSections.length / 2) - 1);
    const linkType = (href) => href.includes("recipe=") ? "recipe" : /(?:product|new)\.html/.test(href) ? "product" : "content";
    const sectionHtml = articleSections.map(([heading, content, headingHtml], index) => {
      const media = article.sectionMedia?.[index] || [];
      return `
          <section class="lux-reader-section" id="lux-reader-section-${index}">
            <h3>${headingHtml ?? escapeHtml(heading)}</h3>
            ${paragraphs(content, Boolean(article.slug))}
            ${media.length ? `<div class="lux-reader-section-media">${media.map((item, mediaIndex) => `
              <figure>
                <button type="button" class="lux-reader-image-button" data-reader-image="${escapeHtml(item.src)}" aria-label="${escapeHtml(article.lang === "zh" ? `放大查看：${item.alt || heading}` : `View full size: ${item.alt || heading}`)}">
                  ${item.imageHtml || `<img loading="lazy" decoding="async" src="${escapeHtml(item.src)}" alt="${escapeHtml(item.alt || heading)}">`}
                </button>
                <figcaption>${figureLabel} ${String(mediaIndex + 1).padStart(2, "0")} / ${escapeHtml(heading)}</figcaption>
              </figure>`).join("")}</div>` : ""}
          </section>
          ${primaryArticleLink && index === middleSectionIndex ? `<nav class="lux-reader-article-links lux-reader-inline-links" aria-label="${escapeHtml(copy.related)}"><a class="lux-recipe-product-link" href="${escapeHtml(primaryArticleLink.href)}" data-lux-cta data-lux-cta-type="${linkType(primaryArticleLink.href)}" data-lux-cta-id="${escapeHtml(article.slug || id)}" data-lux-cta-location="article-body">${escapeHtml(primaryArticleLink.label.replace(/\s*→\s*$/, ""))}<svg class="lux-lucide" aria-hidden="true" viewBox="0 0 24 24"><path d="M7 17 17 7M7 7h10v10"/></svg></a></nav>` : ""}`;
    }).join("");
    const tocHtml = articleSections.map(([heading], index) => `<a href="#lux-reader-section-${index}">${escapeHtml(article.tocLabels?.[index] || heading)}</a>`).join("");

    body.innerHTML = `
      <article data-reader-id="${escapeHtml(id)}" class="lux-reader-layout${article.slug ? " lux-academy-reader" : ""}${seasonalReaderIds.has(id) ? " lux-seasonal-reader" : ""}${article.wideCover ? " is-wide-cover" : ""}">
        <div class="lux-reader-rule"></div>
        <section class="lux-reader-hero">
          <div class="lux-reader-hero-copy">
            <div class="lux-reader-meta-grid">
              ${metaItems.map((item) => `<span>${escapeHtml(item)}</span>`).join("")}
            </div>
            <h2 id="lux-reader-title">${escapeHtml(article.title)}</h2>
            <p class="lux-reader-summary">${escapeHtml(article.intro)}</p>
          </div>
          <figure class="lux-reader-cover">
            ${article.imageHtml || (article.image ? `<img loading="lazy" decoding="async" src="${escapeHtml(article.image)}" alt="${escapeHtml(article.imageAlt || article.title)}"${article.coverPosition ? ` style="object-position: ${escapeHtml(article.coverPosition)}"` : ""}>` : topicArt(article))}
            <figcaption>${figureLabel} 01 / ${escapeHtml(article.archive || article.eyebrow)}</figcaption>
          </figure>
        </section>
        <section class="lux-reader-content">
          <aside class="lux-reader-aside">
            ${asideRows.map(([label, value]) => `<span>${escapeHtml(label)}：${escapeHtml(value)}</span>`).join("")}
          </aside>
          <aside class="lux-reader-pull">
            <p>${escapeHtml(article.asideSummary || (article.type === "story" ? article.intro : article.quote || copy.noteText))}</p>
            <nav class="lux-reader-toc" aria-label="${escapeHtml(tocLabel)}">
              <span>${escapeHtml(tocLabel)}</span>
              ${tocHtml}
            </nav>
          </aside>
          <div class="lux-reader-copy">
            ${openingHtml}
            ${sectionHtml}
            ${secondaryArticleLinks.length ? `<nav class="lux-reader-article-links" aria-label="${escapeHtml(copy.related)}">${secondaryArticleLinks.map((link) => `<a class="lux-recipe-product-link" href="${escapeHtml(link.href)}" data-lux-cta data-lux-cta-type="${linkType(link.href)}" data-lux-cta-id="${escapeHtml(article.slug || id)}" data-lux-cta-location="article-related">${escapeHtml(link.label.replace(/\s*→\s*$/, ""))}<svg class="lux-lucide" aria-hidden="true" viewBox="0 0 24 24"><path d="M7 17 17 7M7 7h10v10"/></svg></a>`).join("")}</nav>` : ""}
            ${article.quote ? `<blockquote class="lux-reader-quote">${article.quoteHtml ?? escapeHtml(article.quote)}</blockquote>` : ""}
          </div>
        </section>
          <section class="lux-reader-related">
            <div class="lux-reader-related-head">
              <h3>${copy.related}</h3>
            </div>
            <div class="lux-reader-related-grid">
              ${article.related.map((relatedId) => {
                const item = articles[relatedId];
                return item ? `
                  <button type="button"${item.wideCover || caviarSpeciesSlugs.has(item.slug) ? ` class="${[item.wideCover && "is-wide-cover", caviarSpeciesSlugs.has(item.slug) && "is-caviar-species-related"].filter(Boolean).join(" ")}"` : ""} data-reader-related="${escapeHtml(relatedId)}">
                    <span class="lux-reader-related-media">
                      ${item.imageHtml || (item.image ? `<img loading="lazy" decoding="async" src="${escapeHtml(item.image)}" alt="${escapeHtml(item.imageAlt || item.title)}">` : topicArt(item, true))}
                      <span class="lux-reader-related-cta">${copy.read}</span>
                    </span>
                    <span>${escapeHtml(item.archive || item.eyebrow || item.topicLabel)}</span>
                    <strong>${escapeHtml(item.title)}</strong>
                  </button>` : "";
              }).join("")}
            </div>
          </section>
      </article>`;

    showReader(copy);
  };

  const renderEvent = async (id, push = false, preserveStack = false) => {
    const request = ++readerRequest;
    enterView(`event:${id}`, push, preserveStack);
    let event = events.find((item) => item.id === id);
    if (window.LUXUREAT_WP_CONTENT) showReaderLoading(event?.[lang]?.articleTitle);
    if (window.LUXUREAT_WP_CONTENT) {
      try {
        const response = await (window.luxFetchContent || fetch)(`${window.LUXUREAT_WP_CONTENT}event/${lang}/${encodeURIComponent(id)}`, {cache: "no-store"});
        if (!response.ok) throw new Error("Event request failed");
        const record = await response.json();
        if (record.source !== id || record.lang !== lang || record.kind !== "event" || record.event?.id !== id || !record.event[lang] || typeof record.cmsHtml !== "string") throw new Error("Event identity mismatch");
        if (request !== readerRequest) return;
        event = {...record.event, cmsHtml: record.cmsHtml};
      } catch {
        if (request === readerRequest) {
          body.innerHTML = `<p role="status">${lang === "zh" ? "活动内容暂时无法加载，请稍后重试。" : "Event content is temporarily unavailable. Please try again."}</p><button type="button" data-event-open="${escapeHtml(id)}">${lang === "zh" ? "重试" : "Retry"}</button>`;
          showReader(labels());
        }
        return;
      }
    }
    if (request !== readerRequest) return;
    const article = event?.[lang];
    if (!event || !article) return;
    archiveOrigin = false;
    const copy = labels();
    const status = window.LUXUREAT_EVENT_UTILS?.getEventStatus(event);
    const eventLabel = (lang === "zh"
      ? {upcoming: "展会预告", current: "展会进行中", past: "活动回顾"}
      : {upcoming: "Upcoming exhibition", current: "Now showing", past: "Event Journal"})[status] || article.category;
    const relatedNews = brandNews.filter((story) => story.eventId === id && story[lang]);
    const allEvents = events.map((item) => ({ item, copy: item[lang] })).filter(({ copy: itemCopy }) => itemCopy);
    const videoHtml = event.video ? `<figure class="lux-brand-news-media is-video"><video controls playsinline webkit-playsinline preload="metadata" width="${event.videoWidth || 720}" height="${event.videoHeight || 768}" poster="${escapeHtml(event.videoPoster || event.previewImage || event.image)}"><source src="${escapeHtml(event.video)}" type="video/mp4"></video><figcaption>${escapeHtml(event.videoSource?.[lang] || "")}</figcaption></figure>` : "";
    const eventMedia = galleryItems.filter((media) => media.eventId === id);
    const galleryRoute = location.protocol === "file:" || location.pathname.endsWith(".html") ? "gallery.html?v=20261025-gallery15" : lang === "zh" ? "/gallery/" : "/en/gallery/";
    const galleryHref = `${galleryRoute}#event-${encodeURIComponent(id)}`;
    body.innerHTML = `
      <article class="lux-event-reader">
        <header class="lux-event-reader-intro">
          <div>
            <p>${escapeHtml(article.eyebrow)} / ${escapeHtml(article.category)}</p>
            <h2 id="lux-reader-title">${formatTitle(article.articleTitle)}</h2>
            ${article.subtitle ? `<p class="lux-event-reader-subtitle">${escapeHtml(article.subtitle)}</p>` : ""}
          </div>
          <p>${escapeHtml(article.intro)}</p>
        </header>
        <div class="lux-event-reader-layout">
          <section class="lux-event-reader-article">
            ${event.previewImage || event.image ? `<figure><img loading="lazy" decoding="async" src="${escapeHtml(event.previewImage || event.image)}" alt="${escapeHtml(article.articleTitle)}"></figure>` : ""}
            <div class="lux-event-reader-lead">
              <span>${escapeHtml(article.dateIso)}<br>${escapeHtml(article.city)}<br>${escapeHtml(article.category)}</span>
              <p>${escapeHtml(article.intro)}</p>
            </div>
            <div class="lux-event-reader-copy">
              <aside>${eventLabel}<br>${escapeHtml(article.location)}</aside>
              <div>
                ${event.cmsHtml !== undefined ? event.cmsHtml : `${article.sections.map(([heading, text]) => `<section><h3>${escapeHtml(heading)}</h3>${(Array.isArray(text) ? text : [text]).map((paragraph) => `<p>${formatEmphasis(paragraph)}</p>`).join("")}</section>`).join("")}
                ${videoHtml}
                <blockquote>${escapeHtml(article.quote)}</blockquote>`}
                ${relatedNews.length || eventMedia.length ? `<nav class="lux-brand-news-links" aria-label="${lang === "zh" ? "相关品牌新闻" : "Related Brand News"}"><strong>${lang === "zh" ? "相关品牌新闻" : "Related Brand News"}</strong>${relatedNews.map((story) => `<a href="${newsHref(story.id)}" data-news-open="${escapeHtml(story.id)}"><img loading="lazy" decoding="async" src="${escapeHtml(story.cardImage)}" alt="${escapeHtml(story[lang].title)}"><span><small>${lang === "zh" ? "新闻中心" : "News Centre"}</small><strong>${escapeHtml(story[lang].title)}</strong></span><span aria-hidden="true">→</span></a>`).join("")}${eventMedia.length ? `<a href="${galleryHref}"><img loading="lazy" decoding="async" src="${escapeHtml(eventMedia[0].poster || eventMedia[0].src)}" alt="${escapeHtml(eventMedia[0][lang]?.title || event[lang].title)}"><span><small>${lang === "zh" ? "企业画廊" : "Company Gallery"}</small><strong>${lang === "zh" ? "查看这场展会的影像" : "Explore media from this exhibition"}</strong></span><span aria-hidden="true">→</span></a>` : ""}</nav>` : ""}
              </div>
            </div>
          </section>
          <aside class="lux-event-reader-index">
            <div><h3>${lang === "zh" ? "所有活动" : "All Events"}</h3></div>
            ${allEvents.map(({ item, copy: itemCopy }) => `<a href="${eventHref(item.id)}" data-event-open="${escapeHtml(item.id)}"><img loading="lazy" decoding="async" src="${escapeHtml(item.poster || item.image)}" alt="${escapeHtml(itemCopy.articleTitle)}"><span><strong>${formatTitle(itemCopy.articleTitle)}</strong><small>${escapeHtml(itemCopy.city)} / ${escapeHtml(itemCopy.dateIso)}</small></span></a>`).join("")}
          </aside>
        </div>
      </article>`;
    history.replaceState(history.state, "", `#event-${encodeURIComponent(id)}`);
    showReader(copy);
  };

  const renderBrandNews = async (id, push = false, preserveStack = false) => {
    const request = ++readerRequest;
    const item = brandNews.find((story) => story.id === id);
    const article = item?.[lang];
    if (!item || !article) return;
    enterView(`news:${id}`, push, preserveStack);
    if (window.LUXUREAT_WP_CONTENT) showReaderLoading(article.title, "news");
    if (window.LUXUREAT_WP_CONTENT) {
      try {
        const response = await (window.luxFetchContent || fetch)(`${window.LUXUREAT_WP_CONTENT}news/${lang}/${encodeURIComponent(id)}`, { cache: "no-store" });
        if (!response.ok) throw new Error("News request failed");
        const record = await response.json();
        if (record.source !== id || record.lang !== lang || record.kind !== "news" || typeof record.cmsHtml !== "string") throw new Error("News identity mismatch");
        if (request !== readerRequest) return;
        window.LUXUREAT_CMS ||= {};
        window.LUXUREAT_CMS.news ||= {};
        window.LUXUREAT_CMS.news[`${id}:${lang}`] = record;
        Object.assign(article, { title: record.title, intro: record.intro, date: record.displayDate, category: record.category, author: record.author, source: record.sourceLabel, sourceUrl: record.sourceUrl });
        item.cardImage = record.cardImage;
        item.imageHtml = record.imageHtml || '';
      } catch {
        if (request !== readerRequest) return;
        showReaderError(article.title, id, "news");
        return;
      }
    }
    if (request !== readerRequest) return;
    archiveOrigin = false;
    const copy = labels();
    const cmsHtml = window.LUXUREAT_CMS?.news?.[`${id}:${lang}`]?.cmsHtml;
    const linkedEvent = events.find((event) => event.id === item.eventId);
    const alternatives = new Map(brandNews
      .filter(story => story.id && story.id !== id && story[lang]?.title)
      .map(story => [story.id, story]));
    const suggested = luxDrawThree("lux-news-draw:" + id, [...alternatives.keys()], lang,
      preserveStack || returnPosition?.id === "news:" + id).map(key => alternatives.get(key));
    const heading = lang === "zh" ? "推荐阅读" : "Recommended reading";
    const renderMedia = (entry) => {
      if (entry.type === "video") return `<figure class="lux-brand-news-media is-video"><video controls playsinline webkit-playsinline preload="metadata" width="${item.videoWidth || 1080}" height="${item.videoHeight || 1920}" poster="${escapeHtml(item.videoPoster || item.cardImage)}"><source src="${escapeHtml(item.video)}" type="video/mp4"></video><figcaption>${lang === "zh" ? "视频来源：" : "Video source: "}${item.videoSourceUrl ? `<a href="${escapeHtml(item.videoSourceUrl)}" target="_blank" rel="noopener">arsial.lazio</a>` : "arsial.lazio"}</figcaption></figure>`;
      const alt = entry.alt?.[lang] || article.title;
      const imageCredit = entry.sourceUrl
        ? `<figcaption>${lang === "zh" ? "图片来源：" : "Image source: "}<a href="${escapeHtml(entry.sourceUrl)}" target="_blank" rel="noopener">${escapeHtml(entry.sourceName?.[lang] || entry.sourceUrl)}</a></figcaption>`
        : entry.note?.[lang] ? `<figcaption>${escapeHtml(entry.note[lang])}</figcaption>` : "";
      return `<figure class="lux-brand-news-media"><button type="button" data-reader-image="${escapeHtml(entry.src)}" aria-label="${escapeHtml(lang === "zh" ? `放大查看：${alt}` : `View full size: ${alt}`)}"><img loading="lazy" decoding="async" src="${escapeHtml(entry.src)}" alt="${escapeHtml(alt)}"></button>${imageCredit}</figure>`;
    };
    const renderParagraph = (paragraph) => paragraph?.type === "table"
      ? `<div class="lux-reader-table-wrap"><table><tbody>${paragraph.rows.map((row, index) => `<tr>${row.map((cell) => `<${index ? "td" : "th"}>${escapeHtml(cell)}</${index ? "td" : "th"}>`).join("")}</tr>`).join("")}</tbody></table></div>`
      : `<p>${escapeHtml(paragraph)}</p>`;
    const cover = item.imageHtml || (item.cardImage ? `<img loading="eager" decoding="async" src="${escapeHtml(item.cardImage)}" alt="${escapeHtml(article.imageAlt || article.title)}">` : "");
    body.innerHTML = `
      <article class="lux-brand-news-reader">
        ${cover ? `<figure class="lux-brand-news-hero">${cover}</figure>` : ""}
        <div class="lux-brand-news-sheet">
          <header>
            <p class="lux-brand-news-meta">${[article.date, article.category, article.author].filter(Boolean).map(item => `<span>${escapeHtml(item)}</span>`).join("")}</p>
            <h2 id="lux-reader-title">${escapeHtml(article.title)}</h2>
            ${article.intro ? `<p class="lux-brand-news-intro">${escapeHtml(article.intro)}</p>` : ""}
            ${article.sourceUrl ? `<a class="lux-brand-news-source" href="${escapeHtml(article.sourceUrl)}" target="_blank" rel="noopener">${escapeHtml(article.source)}<svg class="lux-lucide notranslate" translate="no" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M7 17 17 7M7 7h10v10"/></svg></a>` : ""}
          </header>
          <div class="lux-brand-news-copy">
            ${cmsHtml !== undefined ? cmsHtml : `
            ${article.opening.map(renderParagraph).join("")}

            ${(item.relatedLinks || []).filter((link) => !link[`${lang}Href`].includes("?category=caviar")).map((link) => `<p><a class="lux-brand-news-source" href="${escapeHtml(link[`${lang}Href`])}">${escapeHtml(link[lang])}<svg class="lux-lucide notranslate" translate="no" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M7 17 17 7M7 7h10v10"/></svg></a></p>`).join("")}
            ${(item.documents || []).map((file) => `<p><a class="lux-brand-news-source" href="${escapeHtml(luxJournalAsset(file.path))}" target="_blank" rel="noopener">${escapeHtml(file[lang])}</a></p>`).join("")}
            ${article.sections.map(([heading, paragraphs, sectionMedia = []]) => `<section>
              <h3>${escapeHtml(heading)}</h3>
              ${paragraphs.map(renderParagraph).join("")}
              ${sectionMedia.map(renderMedia).join("")}
            </section>`).join("")}
            ${(item.relatedLinks || []).filter((link) => link[`${lang}Href`].includes("?category=caviar")).map((link) => `<p><a class="lux-brand-news-source" href="${escapeHtml(link[`${lang}Href`])}">${escapeHtml(link[lang])}<svg class="lux-lucide notranslate" translate="no" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M7 17 17 7M7 7h10v10"/></svg></a></p>`).join("")}
            `}
            ${linkedEvent ? `<a href="${eventHref(linkedEvent.id)}" class="lux-brand-news-event-link" data-event-open="${escapeHtml(linkedEvent.id)}"><img loading="lazy" decoding="async" src="${escapeHtml(linkedEvent.thumbnail || linkedEvent.poster || linkedEvent.image)}" alt="${escapeHtml(linkedEvent.imageAlt || linkedEvent[lang].articleTitle)}"><span><small>Exhibitions &amp; Events</small><strong>${formatTitle(linkedEvent[lang].articleTitle)}</strong></span><span aria-hidden="true">→</span></a>` : ""}
            ${suggested.length ? `<nav class="lux-brand-news-links" aria-label="${heading}">
              <strong>${heading}</strong>
              ${suggested.map(story => `<a href="${newsHref(story.id)}" data-news-open="${escapeHtml(story.id)}">
                ${story.cardImage ? `<img loading="lazy" decoding="async" src="${escapeHtml(story.cardImage)}" alt="">` : "<span></span>"}
                <span><small>${escapeHtml(story[lang].category || "")}</small><strong>${escapeHtml(story[lang].title)}</strong></span>
                <span aria-hidden="true">→</span>
              </a>`).join("")}
            </nav>` : ""}
          </div>
        </div>
      </article>`;
    if (cmsHtml !== undefined) body.querySelectorAll(".lux-brand-news-copy img").forEach((image) => {
      if (image.closest("a, button")) return;
      const button = document.createElement("button");
      button.type = "button";
      button.dataset.readerImage = window.LUXUREAT_CMS?.news?.[`${id}:${lang}`]?.imageOriginals?.[image.getAttribute("src")] || image.src;
      button.setAttribute("aria-label", lang === "zh" ? `放大查看：${image.alt}` : `View full size: ${image.alt}`);
      image.replaceWith(button);
      button.append(image);
    });
    setReaderHash(`#news-${encodeURIComponent(id)}`, id);
    showReader(copy);
  };

  const open = (id, nested = false) => {
    if (nested && currentId) return render(id, true);
    stack.length = 0;
    archiveOrigin = false;
    currentId = "";
    render(id, false);
  };
  const close = () => {
    readerRequest++;
    reader.hidden = true;
    document.body.classList.remove("lux-reader-open");
    body.innerHTML = "";
    body.scrollTop = 0;
    stack.length = 0;
    archiveOrigin = false;
    currentId = "";
    backButton.hidden = true;
    if (location.hash.startsWith("#event-") || location.hash.startsWith("#news-") || location.hash.startsWith("#reader-")) history.replaceState(null, "", `${location.pathname}${location.search}`);
  };

  const imageLightbox = document.createElement("dialog");
  imageLightbox.className = "lux-about-lightbox";
  imageLightbox.innerHTML = `<div class="lux-image-lightbox-frame"><button type="button" data-reader-lightbox-close aria-label="${lang === "zh" ? "关闭大图" : "Close full-size image"}"><svg class="lux-lucide" viewBox="0 0 24 24" aria-hidden="true"><path d="m18 6-12 12"/><path d="m6 6 12 12"/></svg></button><img alt=""></div>`;
  document.body.appendChild(imageLightbox);

  document.addEventListener("click", (event) => {
    const newsTrigger = event.target.closest("[data-news-open]");
    if (newsTrigger) {
      event.preventDefault();
      renderBrandNews(newsTrigger.dataset.newsOpen, !reader.hidden && reader.contains(newsTrigger));
      return;
    }
    const eventTrigger = event.target.closest("[data-event-open]");
    if (eventTrigger) {
      event.preventDefault();
      renderEvent(eventTrigger.dataset.eventOpen, !reader.hidden && reader.contains(eventTrigger));
      return;
    }
    const archive = event.target.closest("[data-reader-archive]");
    if (archive) {
      event.preventDefault();
      stack.length = 0;
      archiveOrigin = false;
      currentId = "";
      renderArchive(false);
      return;
    }
    const trigger = event.target.closest("[data-reader-open]") || event.target.closest(".lux-reader-media")?.querySelector("[data-reader-open]");
    if (!trigger || !articles[trigger.dataset.readerOpen]) return;
    event.preventDefault();
    open(trigger.dataset.readerOpen, reader.contains(trigger));
  });
  body.addEventListener("click", (event) => {
    if (event.defaultPrevented) return;
    const tocLink = event.target.closest('.lux-reader-toc a[href^="#"]');
    if (tocLink && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey) {
      const section = tocLink.hash && body.querySelector("#" + CSS.escape(tocLink.hash.slice(1)));
      if (section) { event.preventDefault(); section.scrollIntoView({ block: "start" }); }
      return;
    }
    const collection = event.target.closest('a[href$="#tartare"]');
    if (collection && collection.origin === location.origin && collection.pathname === location.pathname &&
        !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey) close();
    const imageTrigger = event.target.closest("[data-reader-image]");
    if (imageTrigger) {
      const image = imageLightbox.querySelector("img");
      image.src = imageTrigger.dataset.readerImage;
      image.alt = imageTrigger.querySelector("img")?.alt || "";
      imageLightbox.showModal();
      return;
    }
    const archived = event.target.closest("[data-reader-archive-item]");
    if (archived) {
      archiveOrigin = true;
      render(archived.dataset.readerArchiveItem, true);
      return;
    }
    const related = event.target.closest("[data-reader-related]");
    if (related) render(related.dataset.readerRelated, true);
    const archiveFilter = event.target.closest("[data-reader-archive-filter]");
    if (archiveFilter) {
      const filter = archiveFilter.dataset.readerArchiveFilter || "all";
      body.querySelectorAll("[data-reader-archive-filter]").forEach((button) => {
        button.classList.toggle("is-active", button === archiveFilter);
      });
      body.querySelectorAll("[data-reader-archive-category]").forEach((card) => {
        card.hidden = filter !== "all" && card.dataset.readerArchiveCategory !== filter;
      });
    }
  });
  imageLightbox.addEventListener("click", (event) => {
    if (event.target === imageLightbox || event.target.closest("[data-reader-lightbox-close]")) imageLightbox.close();
  });
  body.addEventListener("scroll", syncReaderTop, { passive: true });
  backButton.addEventListener("click", () => {
    const previous = stack.pop();
    if (!previous) { window.luxCloseLinkedPage?.("reader"); return; }
    returnPosition = previous;
    if (previous.id === "__archive") renderArchive(false);
    else if (previous.id.startsWith("event:")) renderEvent(previous.id.slice(6), false, true);
    else if (previous.id.startsWith("news:")) renderBrandNews(previous.id.slice(5), false, true);
    else if (previous.id.includes("-academy-") && window.luxLoadAcademyArticle) {
      const request = ++readerRequest;
      window.luxLoadAcademyArticle(previous.id).then(ready => {
        if (request !== readerRequest) return;
        if (ready) render(previous.id, false);
        else showReaderError("", previous.id, "blog");
      });
    } else render(previous.id, false);
  });
  const dismiss = () => {
    if (window.luxCloseLinkedPage?.("reader")) return;
    if (entry) location.replace(entry.querySelector(".lux-breadcrumb a").href);
    else close();
  };
  closeButtons.forEach((button) => button.addEventListener("click", dismiss));
  document.addEventListener("keydown", (event) => {
    if (event.key !== "Escape" || imageLightbox.open) return;
    if (reader.hidden) readerRequest++;
    else dismiss();
  });
  window.luxOpenTextFragment = (hash, nested) => {
    if (hash.startsWith("#news-") && brandNews.some(story => story.id === hash.slice(6))) {
      renderBrandNews(hash.slice(6), nested);
      return true;
    }
    if (hash.startsWith("#event-") && events.some(event => event.id === hash.slice(7))) {
      renderEvent(hash.slice(7), nested);
      return true;
    }
    if (!hash.startsWith("#reader-")) return false;
    const id = hash.slice(8);
    if (id.includes("-academy-") && window.luxLoadAcademyArticle) {
      const request = ++readerRequest;
      window.luxLoadAcademyArticle(id).then(ready => {
        if (request !== readerRequest) return;
        if (ready) open(id, nested);
        else showReaderError("", id, "blog");
      });
    } else if (!articles[id] && id.startsWith(lang + "-recipe-")) {
      const request = ++readerRequest;
      loadRecipeData().then(ready => {
        if (request !== readerRequest) return;
        if (ready && articles[id]) open(id, nested);
        else showReaderError("", id);
      });
    } else if (articles[id]) open(id, nested);
    else return false;
    return true;
  };
  window.luxOpenReader = open;
  window.luxReaderReady = true;
  if (location.hash === "#archive") renderArchive(false);
  else if (!document.body.classList.contains("lux-gallery-page") && events.some((event) => event.id === eventHash)) renderEvent(eventHash);
  else if (window.LUXUREAT_WP_CONTENT && location.hash.startsWith("#event-") && !document.body.classList.contains("lux-gallery-page")) renderEvent(eventHash);
  else if ((!location.hash || location.hash.startsWith("#news-")) && brandNews.some((story) => story.id === newsHash)) renderBrandNews(newsHash);
  else if (articles[readerHash]) open(readerHash);
  else if (requestedRecipe && articles[`${lang}-recipe-${requestedRecipe}`]) open(`${lang}-recipe-${requestedRecipe}`);
}


if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", initLuxReader, { once: true });
else initLuxReader();
