<!DOCTYPE html><html class="dark" lang="zh-CN" style=""><head><meta charset="utf-8"><meta content="width=device-width, initial-scale=1.0" name="viewport">
<!-- lux:seo:start -->
<title><?php echo esc_html(luxureat_static_seo_value('title', '我们的产品 | LuxurEat（露意膳）')); ?></title>
<meta name="description" content="<?php echo esc_attr(luxureat_static_seo_value('description', '探索 LuxurEat（露意膳）精选意大利高端食材，浏览松露、鱼子酱及意式美食系列。按产品分类了解风味、规格与使用场景，为餐饮选品和品牌合作寻找灵感。')); ?>">
<!-- lux:seo:end -->
<!-- lux:fonts:start -->
<link rel="preload" href="<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/KingHwaOldSong-caviar-critical.woff2?v=20261202-editorial-links-products12'); ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/LuxurEatZhiSong-caviar-critical.woff2?v=20261202-editorial-links-products12'); ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/MaterialSymbolsOutlined-subset.ttf?v=20261202-editorial-links-products12'); ?>" as="font" type="font/ttf" crossorigin>
<style data-lux-critical-fonts>@font-face{font-family:"KingHwa Page Critical";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/KingHwaOldSong-caviar-critical.woff2?v=20261202-editorial-links-products12'); ?>") format("woff2");font-weight:700;font-style:normal;font-display:swap}@font-face{font-family:"KingHwa Labels Critical";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/KingHwaOldSong-labels-critical.woff2?v=20261202-editorial-links-products12'); ?>") format("woff2");font-weight:700;font-style:normal;font-display:swap}@font-face{font-family:"KingHwa Old Song Site";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/KingHwaOldSong-site.woff2?v=20261202-editorial-links-products12-site-font7'); ?>") format("woff2");font-weight:700;font-style:normal;font-display:swap}@font-face{font-family:"ZhiSong Page Critical";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/LuxurEatZhiSong-caviar-critical.woff2?v=20261202-editorial-links-products12'); ?>") format("woff2");font-weight:400;font-style:normal;font-display:swap}@font-face{font-family:"LuxurEat ZhiSong Site";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/LuxurEatZhiSong-site.woff2?v=20261202-editorial-links-products12-site-font7'); ?>") format("woff2");font-weight:400;font-style:normal;font-display:swap}html[lang^="zh"]{--lux-page-heading:"KingHwa Page Critical","KingHwa Labels Critical","KingHwa Old Song Site"!important;--lux-zh-headline:"KingHwa Page Critical","KingHwa Labels Critical","KingHwa Old Song Site"!important;--lux-zh-body:"ZhiSong Page Critical","LuxurEat ZhiSong Site"!important}</style>
<!-- lux:fonts:end -->
<link rel="stylesheet" href="<?php echo esc_url(get_template_directory_uri() . '/assets/css/tailwind-site.css?v=20261202-editorial-links-products12'); ?>">

<link rel="stylesheet" href="<?php echo esc_url(get_template_directory_uri() . '/assets/css/newsletter.css?v=20261202-editorial-links-products12'); ?>">
<link rel="icon" type="image/png" href="<?php echo esc_url(get_template_directory_uri() . '/assets/media/brand/luxureat-logo.png'); ?>">
<link rel="ard" href="https://luxureat.cn/.well-known/ard.json">
<?php wp_head(); ?>
</head><body class="bg-background text-on-surface font-body-md antialiased selection:bg-primary-container selection:text-on-primary-container flex flex-col min-h-screen">
<!-- lux:header:start -->
<header class="lux-header">
  <a class="lux-brand" href="<?php echo esc_url(luxureat_static_url('zh', '')); ?>"><img width="64" height="64" loading="eager" fetchpriority="high" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/brand/luxureat-logo-64.webp'); ?>" srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/brand/luxureat-logo-64.webp'); ?> 64w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/brand/luxureat-logo-96.webp'); ?> 96w" sizes="(max-width: 1080px) 96px, 64px" alt="LuxurEat"></a>
  <nav class="lux-nav" aria-label="navigation"><a href="<?php echo esc_url(luxureat_static_url('zh', '')); ?>">首页</a><a href="<?php echo esc_url(luxureat_static_url('zh/about-us', '')); ?>">关于我们</a><a class="active" href="<?php echo esc_url(luxureat_static_url('zh/product', '')); ?>">我们的产品</a><a href="<?php echo esc_url(luxureat_static_url('zh/recipe', '')); ?>">食谱艺术</a><a href="<?php echo esc_url(luxureat_static_url('zh/brand', '')); ?>">品牌新闻</a><a href="<?php echo esc_url(luxureat_static_url('zh/gallery', '')); ?>">企业画廊</a><a href="<?php echo esc_url(luxureat_static_url('zh/blog', '')); ?>">知识博客</a><a href="<?php echo esc_url(luxureat_static_url('zh/certification', '')); ?>">品质认证</a><a href="<?php echo esc_url(luxureat_static_url('zh/china-market-insights', '')); ?>">中国市场</a><a href="<?php echo esc_url(luxureat_static_url('zh/import-export-services', '')); ?>">中国服务</a><a href="<?php echo esc_url(luxureat_static_url('zh/cooperation', '')); ?>">商务合作</a><a href="<?php echo esc_url(luxureat_static_url('zh/contact', '')); ?>">联系我们</a></nav>
  <div class="lux-actions">
    <button class="lux-icon-action lux-global-search-trigger" type="button" data-global-search-open aria-label="全站搜索" aria-haspopup="dialog"><svg class="lux-lucide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg></button>
    <span class="lux-lang"><a class="active" href="#">ZH</a><span>/</span><a href="<?php echo esc_url(luxureat_static_url('en/product', '')); ?>">EN</a></span>
    <button class="lux-menu" type="button" data-open="关闭" data-closed="菜单" aria-expanded="false">菜单</button>
  </div>
</header>
<!-- lux:header:end -->

<!-- TopNavBar -->

<!-- Main Content Canvas -->
<main class="lux-products-main flex-grow w-full max-w-container-max mx-auto px-margin-mobile md:px-margin-desktop py-section-gap flex flex-col gap-section-gap">
<!-- Hero / Header Section -->
<section class="lux-full-bleed lux-dark-photo-block lux-photo-fade-bottom lux-bright-photo flex flex-col items-center justify-end gap-4 pt-32 pb-16 px-margin-mobile md:px-margin-desktop min-h-[520px] text-center">
<div class="lux-dark-photo-bg" style="background-image: url('<?php echo esc_url(get_template_directory_uri() . '/assets/media/brand/products-hero-caviar.jpg'); ?>')"></div>
<span class="lux-hero-kicker">为中国呈现地道的意大利高端美食</span>
<h1 class="zh-display-title text-on-surface">产品全览</h1>
<p class="lux-page-hero-subtitle lux-hero-support max-w-2xl mt-4 text-center">
<span class="block">我们的产品由专业生产商精心打造，并按照严格的工艺与品质标准进行生产和管理。从原料筛选到最终包装，每一个环节都致力于呈现稳定、纯正且符合高端餐饮需求的品质表现。</span>
</p>
<nav class="lux-catalogue-switch" aria-label="产品浏览切换"><a href="<?php echo esc_url(luxureat_static_url('zh/product', '')); ?>" aria-current="page">产品全览</a><a href="<?php echo esc_url(luxureat_static_url('zh/new', '')); ?>">热门新品</a></nav>
</section>
<!-- Filters & Sorting -->
<section class="flex flex-col md:flex-row justify-between items-center gap-6 border-y border-white/10 py-4 sticky top-[78px] bg-background z-40" data-lux-caviar-controls>
<div class="flex items-center gap-4 overflow-x-auto w-full md:w-auto hide-scrollbar">
<label class="lux-caviar-search"><svg class="lux-lucide" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg><input type="search" data-caviar-search placeholder="搜索产品" autocomplete="off" aria-label="搜索产品"><button type="button" class="lux-search-clear" data-caviar-search-clear aria-label="清除搜索"><svg class="lux-lucide" viewBox="0 0 24 24" aria-hidden="true"><path d="m18 6-12 12"/><path d="m6 6 12 12"/></svg></button></label>
</div>
<div class="flex items-center gap-8 w-full md:w-auto justify-between md:justify-end">
<div class="flex items-center gap-2">
<span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-widest">视图:</span>
<button type="button" data-caviar-view="grid" aria-pressed="true" aria-label="网格视图" class="lux-view-icon text-primary"><svg class="lux-lucide" viewBox="0 0 24 24" aria-hidden="true"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg></button>
<button type="button" data-caviar-view="list" aria-pressed="false" aria-label="列表视图" class="lux-view-icon text-on-surface-variant hover:text-primary transition-colors"><svg class="lux-lucide" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3v18"/><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M21 9H3"/><path d="M21 15H3"/></svg></button>
</div>
<div class="flex items-center gap-2 lux-sort-wrap">
<span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-widest">排序:</span>
<button type="button" data-caviar-sort="recommended" class="flex items-center gap-1 font-label-sm text-label-sm text-on-surface uppercase tracking-widest hover:text-primary transition-colors" aria-haspopup="listbox" aria-expanded="false" aria-label="排序方式">
                        <span data-caviar-sort-label>推荐排列</span> <span class="material-symbols-outlined text-[16px]" data-icon="expand_more" aria-hidden="true" translate="no"></span>
</button>
<div class="lux-sort-menu" data-caviar-sort-menu role="listbox" hidden>
<button type="button" data-caviar-sort-option="recommended" role="option" aria-selected="true">推荐排列</button>
<button type="button" data-caviar-sort-option="price-asc" role="option" aria-selected="false">价格低到高</button>
<button type="button" data-caviar-sort-option="price-desc" role="option" aria-selected="false">价格高到低</button>
</div>
</div>
</div>
<button class="lux-product-filter-toggle" type="button" data-caviar-filter-toggle aria-controls="product-filters" aria-expanded="true"><span>筛选条件</span><span class="material-symbols-outlined" data-icon="expand_more" aria-hidden="true" translate="no"></span></button>
</section>
<!-- Product Grid -->
<div class="lux-product-browser" id="product-catalogue">
<aside class="lux-product-filter-panel" id="product-filters" aria-label="产品筛选">
<div class="lux-product-count">共显示 <strong data-caviar-count>59</strong> 款产品</div>
<header><strong>筛选条件</strong><button type="button" data-caviar-clear>全部清除</button></header>
<section><h3>产品分类</h3><div class="lux-product-filter-list">
<button type="button" data-caviar-filter-group="category" data-caviar-filter="all" aria-pressed="true"><span aria-hidden="true"></span>全部分类</button>
<button type="button" data-caviar-filter-group="category" data-caviar-filter="caviar" aria-pressed="false"><span aria-hidden="true"></span>鱼子酱</button>
<button type="button" data-caviar-filter-group="category" data-caviar-filter="truffle" aria-pressed="false"><span aria-hidden="true"></span>松露</button>
<button type="button" data-caviar-filter-group="category" data-caviar-filter="truffelixir" aria-pressed="false"><span aria-hidden="true"></span>风味糖浆</button>
<button type="button" data-caviar-filter-group="category" data-caviar-filter="pizza" aria-pressed="false"><span aria-hidden="true"></span>披萨</button>
<button type="button" data-caviar-filter-group="category" data-caviar-filter="olive-oil" aria-pressed="false"><span aria-hidden="true"></span>橄榄油</button>
<button type="button" data-caviar-filter-group="category" data-caviar-filter="pasta" aria-pressed="false"><span aria-hidden="true"></span>意大利面</button>
<button type="button" data-caviar-filter-group="category" data-caviar-filter="gelato" aria-pressed="false"><span aria-hidden="true"></span>意式手工冰淇淋</button>
<button type="button" data-caviar-filter-group="category" data-caviar-filter="packaging" aria-pressed="false"><span aria-hidden="true"></span>包装与配件</button>
</div></section>

</aside>
<section class="lux-product-catalog grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-gutter gap-y-16" data-caviar-grid><nav class="lux-static-detail-links" aria-label="全部内容"><ul><li><a href="<?php echo esc_url(luxureat_static_url('product/beluga')); ?>">鳇鱼鱼子酱</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/amur')); ?>">阿穆尔鱼子酱</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/royal-baerii')); ?>">皇家西伯利亚鲟鱼子酱</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/russian-oscetra')); ?>">俄罗斯奥西特拉鱼子酱</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/royal-kaluga')); ?>">皇家卡露伽鱼子酱</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/royal-oscetra')); ?>">皇家奥西特拉鱼子酱</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/white-truffle-oil-60ml')); ?>">白松露风味油 · 60 ml</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/white-truffle-oil-250ml')); ?>">白松露风味油 · 250 ml</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/white-truffle-evoo-60ml')); ?>">白松露特级初榨橄榄油 · 60 ml</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/white-truffle-evoo-250ml')); ?>">白松露特级初榨橄榄油 · 250 ml</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/summer-truffle-slices-50g')); ?>">夏季黑松露片 · 50 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/summer-truffle-slices-80g')); ?>">夏季黑松露片 · 80 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/summer-truffle-slices-180g')); ?>">夏季黑松露片 · 180 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/summer-truffle-slices-water-350g')); ?>">水浸夏季黑松露片 · 350 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/summer-truffle-slices-oil-350g')); ?>">葵花籽油浸夏季黑松露片 · 350 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/truffle-honey-50g')); ?>">松露蜂蜜 · 50 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/truffle-honey-170g')); ?>">松露蜂蜜 · 170 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/white-truffle-sauce-80g')); ?>">白松露酱 · 80 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/white-truffle-sauce-500g')); ?>">白松露酱 · 500 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/black-truffle-sauce-80g')); ?>">黑松露酱 · 80 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/black-truffle-sauce-180g')); ?>">黑松露酱 · 180 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/black-truffle-sauce-500g')); ?>">黑松露酱 · 500 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/whole-summer-truffles-35g')); ?>">整颗夏季黑松露 · 35 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/whole-summer-truffles-55g')); ?>">整颗夏季黑松露 · 55 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/whole-summer-truffles-110g')); ?>">整颗夏季黑松露 · 110 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/whole-summer-truffles-275g')); ?>">整颗夏季黑松露 · 275 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/winter-black-truffle-sauce-80g')); ?>">冬季黑松露酱 · 80 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/winter-black-truffle-sauce-180g')); ?>">冬季黑松露酱 · 180 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/winter-black-truffle-sauce-500g')); ?>">冬季黑松露酱 · 500 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/winter-black-truffle-juice-350ml')); ?>">冬季黑松露汁 · 350 ml</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/maccheroncini-di-campofilone-pgi')); ?>">坎波菲洛内细面（原产地认证） · 250 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/linguine-di-campofilone')); ?>">坎波菲洛内细扁面 · 250 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/fettuccine-di-campofilone')); ?>">坎波菲洛内宽面 · 250 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/tagliatelle-di-campofilone')); ?>">坎波菲洛内宽扁面 · 250 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/chitarrine-di-campofilone')); ?>">坎波菲洛内干长面 · 250 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/pappardelle-di-campofilone')); ?>">坎波菲洛内平扁面 · 250 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/sfoglia-di-campofilone')); ?>">坎波菲洛内鸡蛋面皮 · 250 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/saffron-fettuccine')); ?>">藏红花宽面 · 250 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/truffle-fettuccine')); ?>">松露宽面 · 250 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/porcini-mushroom-fettuccine')); ?>">牛肝菌宽面 · 250 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/squid-ink-fettuccine')); ?>">鱿鱼墨汁宽面 · 250 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/chili-pepper-fettuccine')); ?>">辣椒宽面 · 250 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/sage-fettuccine')); ?>">鼠尾草宽面 · 250 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/spinach-fettuccine')); ?>">菠菜宽面 · 250 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/nettle-fettuccine')); ?>">荨麻宽面 · 250 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/lemon-fettuccine')); ?>">柠檬宽面 · 250 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/rigatoni')); ?>">粗通心粉 · 6 × 500 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/penne-triangolari')); ?>">斜管面 · 10 × 500 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/mezze-maniche')); ?>">袖筒面 · 6 × 500 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/fusilloni')); ?>">螺旋粉 · 6 × 350 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/spaghetti-ad-archetto')); ?>">U型长面 · 12 × 500 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/spaghetti-quadrati-ad-archetto')); ?>">方形粗面 · 12 × 500 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/bucatini-ad-archetto')); ?>">U型细管面 · 10 × 500 g</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/truffelixir-dark-chocolate-100ml')); ?>">TrufflElixir 黑巧克力风味糖浆 · 100 ml</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/truffelixir-strawberry-100ml')); ?>">TrufflElixir 草莓风味糖浆 · 100 ml</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/truffelixir-spicy-mango-100ml')); ?>">TrufflElixir 香辣芒果风味糖浆 · 100 ml</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/truffelixir-pistachio-100ml')); ?>">TrufflElixir 开心果风味糖浆 · 100 ml</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/truffelixir-tamarind-100ml')); ?>">TrufflElixir 罗望子风味糖浆 · 100 ml</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/truffelixir-madagascar-vanilla-100ml')); ?>">TrufflElixir 马达加斯加香草风味糖浆 · 100 ml</a></li><li><a href="<?php echo esc_url(luxureat_static_url('product/tincaviar-packaging')); ?>">TinCaviar 鱼子酱空罐与包装配件</a></li></ul></nav></section>
</div>
<section class="lux-product-notes">
<p><strong>品味非凡</strong>精选来自全球优质养殖场的鱼子酱，口感细腻卓越。</p>
<p><strong>合规可溯</strong>所有批次以合规文件、可追溯来源与专业交付标准为基础。</p>
<p><strong>匠心臻选</strong>每一款产品都经过严格挑选，满足味蕾对品质的追求。</p>
</section>
<!-- Rituals / Pairing Banner -->
<section class="lux-promo-banner lux-full-bleed lux-dark-photo-block lux-bright-photo lux-photo-fade-bottom py-section-gap px-margin-mobile md:px-margin-desktop flex items-center justify-center mt-12">
<div class="lux-dark-photo-bg" style="background-image: url('<?php echo esc_url(get_template_directory_uri() . '/assets/media/brand/recipe-art-banner.webp'); ?>')"></div>
<div class="relative z-10 text-center flex flex-col items-center gap-6 max-w-3xl">
<h3 class="font-display-lg text-display-lg-mobile md:text-display-lg text-secondary">食谱艺术</h3>
<p class="lux-page-hero-subtitle lux-promo-support-copy">
                     从早餐、意式主食到甜点，以LuxurEat（露意膳）鱼子酱、松露与精选食材构筑意大利餐桌，让每一道食谱兼具本味、技法与优雅。
                 </p>
<a class="inline-flex px-12 py-4 border border-primary text-primary font-label-lg uppercase tracking-[0.2em] hover:bg-primary hover:text-on-primary transition-all duration-500 active:scale-95" href="<?php echo esc_url(luxureat_static_url('zh/recipe', '')); ?>">探索食谱</a>
</div>
</section>
</main>
<!-- Footer -->

<style class="">
        .hide-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .hide-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>










<!-- lux:footer:start -->
<section class="lux-newsletter" aria-labelledby="lux-newsletter-title-zh">
  <div class="lux-newsletter-inner">
    <div class="lux-newsletter-intro"><img width="1024" height="1024" class="lux-newsletter-icon" loading="eager" fetchpriority="low" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/brand/newsletter-envelope.svg'); ?>" alt="" aria-hidden="true"><div class="lux-newsletter-copy"><h2 id="lux-newsletter-title-zh">LUXUREAT（露意膳）通讯｜订阅我们的更新</h2><p>接收产品上新、品牌活动与意式风味资讯。提交后，请通过邮件完成确认。</p></div></div>
    <form class="lux-newsletter-form" data-newsletter-form novalidate>
      <label class="lux-visually-hidden" for="lux-newsletter-email-zh">请输入电子邮箱</label>
      <div><input id="lux-newsletter-email-zh" name="email" type="email" autocomplete="email" maxlength="120" placeholder="请输入电子邮箱"><button type="submit">确认订阅</button></div>
      <input name="company" type="text" tabindex="-1" autocomplete="off" hidden aria-hidden="true">
      <p data-newsletter-feedback role="status" aria-live="polite" data-invalid="请输入正确的邮箱格式。
Please enter a valid email address."></p>
    </form>
  </div>
</section>
<footer class="lux-footer">
  <div class="lux-footer-grid">
    <div class="lux-footer-brand"><div class="lux-footer-brand-main"><img width="256" height="256" loading="eager" fetchpriority="low" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/brand/luxureat-logo.png'); ?>" alt="LuxurEat"><p>不止于进口，更致力于定义意大利高端美食在中国的新标准。<br>LuxurEat（露意膳）以正宗风味为根，以品质与安全为准则，将意大利饮食文化与创新体验带到中国。</p></div><div class="lux-footer-legal"><button type="button" class="lux-with-icon" data-footer-modal="privacy"><svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.68 0C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.5 3.8 17 5 19 5a1 1 0 0 1 1 1z"></path></svg>隐私政策</button><button type="button" class="lux-with-icon" data-footer-modal="cookie"><svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5"></path><circle cx="8.5" cy="8.5" r=".5" fill="currentColor"></circle><circle cx="9" cy="15" r=".5" fill="currentColor"></circle><circle cx="15" cy="13" r=".5" fill="currentColor"></circle></svg>Cookie政策</button><button type="button" class="lux-with-icon" data-footer-modal="terms"><svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path><path d="M14 2v4a2 2 0 0 0 2 2h4"></path><path d="M10 9H8"></path><path d="M16 13H8"></path><path d="M16 17H8"></path></svg>销售条款</button><button type="button" class="lux-with-icon" data-footer-modal="shipping"><svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path><path d="M15 18H9"></path><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path><circle cx="17" cy="18" r="2"></circle><circle cx="7" cy="18" r="2"></circle></svg>配送说明</button></div></div>
    <nav><a href="<?php echo esc_url(luxureat_static_url('zh', '')); ?>">首页</a><a href="<?php echo esc_url(luxureat_static_url('zh/about-us', '')); ?>">关于我们</a><a href="<?php echo esc_url(luxureat_static_url('zh/product', '')); ?>" aria-current="page">我们的产品</a><a href="<?php echo esc_url(luxureat_static_url('zh/recipe', '')); ?>">食谱艺术</a><a href="<?php echo esc_url(luxureat_static_url('zh/brand', '')); ?>">品牌新闻</a><a href="<?php echo esc_url(luxureat_static_url('zh/gallery', '')); ?>">企业画廊</a><a href="<?php echo esc_url(luxureat_static_url('zh/blog', '')); ?>">知识博客</a><a href="<?php echo esc_url(luxureat_static_url('zh/certification', '')); ?>">品质认证</a><a href="<?php echo esc_url(luxureat_static_url('zh/china-market-insights', '')); ?>">中国市场</a><a href="<?php echo esc_url(luxureat_static_url('zh/import-export-services', '')); ?>">中国服务</a><a href="<?php echo esc_url(luxureat_static_url('zh/cooperation', '')); ?>">商务合作</a><a href="<?php echo esc_url(luxureat_static_url('zh/contact', '')); ?>">联系我们</a></nav>
    <div class="lux-footer-social"><a href="https://xhslink.com/m/AfATtrqiQvu" target="_blank" rel="noopener"><img width="200" height="200" loading="eager" fetchpriority="low" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/social/rednote.svg'); ?>" alt="">小红书</a><button type="button" data-footer-modal="wechat"><img width="229" height="200" loading="eager" fetchpriority="low" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/social/wechat.svg'); ?>" alt="">微信</button><a href="https://v.douyin.com/9H5RI6LEdaU" target="_blank" rel="noopener"><img width="200" height="200" loading="eager" fetchpriority="low" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/social/douyin.svg'); ?>" alt="">抖音</a><a href="https://weibo.com/u/6353448966" target="_blank" rel="noopener"><img width="200" height="200" loading="eager" fetchpriority="low" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/social/weibo.svg'); ?>" alt="">微博</a></div>
    <div><a href="mailto:china@luxureat.com">china@luxureat.com</a><a href="mailto:roberto@ugolinigroup.com">roberto@ugolinigroup.com</a><a href="tel:+8615721452475">+86 15721452475</a></div>
  </div>
  <div class="lux-footer-bottom">© 2026 LuxurEat（露意膳）｜露意膳（上海）贸易有限公司 版权所有 ｜ 统一社会信用代码：91310000MAERED2X1W</div>
</footer>
<!-- lux:footer:end -->
<!-- lux:scripts:start -->









<!-- lux:scripts:end --><?php wp_footer(); ?>
</body></html>
