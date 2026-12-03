(() => {
  const root = new URL("../../../", document.currentScript?.src || location.href);
  const revive = (value) => {
    if (typeof value === "string" && value.startsWith("assets/")) return new URL(value, root).href;
    if (typeof value === "string" && value.includes("<")) return value.replace(/((?:src|poster)=["'])(assets\/[^"']+)/g, (_tag, attribute, asset) => attribute + new URL(asset, root).href);
    if (Array.isArray(value)) return value.map(revive);
    if (value && typeof value === "object") return Object.fromEntries(Object.entries(value).map(([key, item]) => [key, revive(item)]));
    return value;
  };
  const data = window.LUXUREAT_ARTICLE_DATA ||= { articles: {} };
  data.articles["zh-academy-caviar-nutrition"] = revive({"slug":"caviar-nutrition","lang":"zh","topic":"caviar","topicLabel":"鱼子酱学院","column":"鱼子酱学院","eyebrow":"鱼子酱学院","title":"鱼子酱的营养成分","meta":"鱼子酱学院 · 2026","archive":"营养成分","imageFile":"caviar-nutrition-cover.webp","intro":"鱼子酱由鲟鱼卵制成。每一颗鱼子都含有蛋白质和脂质。不同鲟鱼品种的鱼子酱，在氨基酸和脂肪酸组成上各有特点。","opening":["鱼子酱由鲟鱼卵制成。每一颗鱼子都含有蛋白质和脂质。不同鲟鱼品种的鱼子酱，在氨基酸和脂肪酸组成上各有特点。"],"sections":[["氨基酸",["在西伯利亚鲟、施氏鲟和杂交鲟鱼子酱的对比分析中，共检测到18种常见氨基酸，包括亮氨酸、赖氨酸和缬氨酸等人体必需氨基酸。"]],["脂肪酸",["分析共检测到18种常见脂肪酸，其中包括5种饱和脂肪酸、4种单不饱和脂肪酸和9种多不饱和脂肪酸。鱼子酱中的多不饱和脂肪酸包括Omega-3脂肪酸DHA和EPA。"]],["维生素与矿物质",["鱼子酱还含有叶酸，以及钙、铁、锌和硒等矿物质。具体营养成分及含量以各款产品的营养标签为准。"]]],"sectionMedia":[],"asideSummary":"鱼子酱由鲟鱼卵制成。每一颗鱼子都含有蛋白质和脂质。不同鲟鱼品种的鱼子酱，在氨基酸和脂肪酸组成上各有特点。","related":["zh-academy-caviar-omega-3","zh-academy-main-types-of-caviar","zh-academy-caviar-after-opening"],"cmsHtml":"<p>鱼子酱由鲟鱼卵制成。每一颗鱼子都含有蛋白质和脂质。不同鲟鱼品种的鱼子酱，在氨基酸和脂肪酸组成上各有特点。</p><h2>氨基酸</h2><p>在西伯利亚鲟、施氏鲟和杂交鲟鱼子酱的对比分析中，共检测到18种常见氨基酸，包括亮氨酸、赖氨酸和缬氨酸等人体必需氨基酸。</p><h2>脂肪酸</h2><p>分析共检测到18种常见脂肪酸，其中包括5种饱和脂肪酸、4种单不饱和脂肪酸和9种多不饱和脂肪酸。鱼子酱中的多不饱和脂肪酸包括Omega-3脂肪酸DHA和EPA。</p><h2>维生素与矿物质</h2><p>鱼子酱还含有叶酸，以及钙、铁、锌和硒等矿物质。具体营养成分及含量以各款产品的营养标签为准。</p><figure><img src=\"assets/media/academy/caviar-nutrition-composition.webp\" alt=\"鱼子酱营养成分图示\" loading=\"lazy\" decoding=\"async\"></figure><p><a class=\"lux-recipe-product-link\" href=\"/product/?category=caviar#product-catalogue\">了解更多鱼子酱品种及产品信息</a></p>","image":"assets/media/academy/caviar-nutrition-cover.webp"});
})();
