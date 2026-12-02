<!DOCTYPE html><html class="dark" lang="en" style=""><head><meta charset="utf-8"><meta content="width=device-width, initial-scale=1.0" name="viewport">
<!-- lux:seo:start -->
<title><?php echo esc_html(luxureat_static_seo_value('title', 'Our Products | LuxurEat')); ?></title>
<meta name="description" content="<?php echo esc_attr(luxureat_static_seo_value('description', 'Browse LuxurEat\'s selected premium Italian foods, truffle products, caviar and culinary collections.')); ?>">
<!-- lux:seo:end -->
<!-- lux:fonts:start -->
<link rel="preload" href="<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/NyghtSerif-Regular.woff2?v=20261202-editorial-links-products12'); ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/Spectral-Regular.woff2?v=20261202-editorial-links-products12'); ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/MaterialSymbolsOutlined-subset.ttf?v=20261202-editorial-links-products12'); ?>" as="font" type="font/ttf" crossorigin>
<style data-lux-critical-fonts>@font-face{font-family:"Nyght Serif";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/NyghtSerif-Regular.woff2?v=20261202-editorial-links-products12'); ?>") format("woff2");font-weight:400;font-style:normal;font-display:swap}@font-face{font-family:"Spectral";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/Spectral-Regular.woff2?v=20261202-editorial-links-products12'); ?>") format("woff2");font-weight:400;font-style:normal;font-display:swap}@font-face{font-family:"Nyght Serif";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/NyghtSerif-RegularItalic.woff2?v=20261202-editorial-links-products12'); ?>") format("woff2");font-weight:400;font-style:italic;font-display:swap}@font-face{font-family:"Nyght Serif";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/NyghtSerif-Bold.woff2?v=20261202-editorial-links-products12'); ?>") format("woff2");font-weight:700;font-style:normal;font-display:swap}@font-face{font-family:"Spectral";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/Spectral-Italic.woff2?v=20261202-editorial-links-products12'); ?>") format("woff2");font-weight:400;font-style:italic;font-display:swap}@font-face{font-family:"Spectral";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/Spectral-Light.woff2?v=20261202-editorial-links-products12'); ?>") format("woff2");font-weight:300;font-style:normal;font-display:swap}@font-face{font-family:"Spectral";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/Spectral-SemiBold.woff2?v=20261202-editorial-links-products12'); ?>") format("woff2");font-weight:600;font-style:normal;font-display:swap}</style>
<!-- lux:fonts:end -->
<link rel="stylesheet" href="<?php echo esc_url(get_template_directory_uri() . '/assets/css/tailwind-site.css?v=20261202-editorial-links-products12'); ?>">

<link rel="stylesheet" href="<?php echo esc_url(get_template_directory_uri() . '/assets/css/newsletter.css?v=20261202-editorial-links-products12'); ?>">
<link rel="icon" type="image/png" href="<?php echo esc_url(get_template_directory_uri() . '/assets/media/brand/luxureat-logo.png'); ?>">
<link rel="ard" href="https://luxureat.cn/.well-known/ard.json">
<?php wp_head(); ?>
</head><body class="bg-background text-on-surface font-body-md antialiased selection:bg-primary-container selection:text-on-primary-container flex flex-col min-h-screen">
<!-- lux:header:start -->
<header class="lux-header">
  <a class="lux-brand" href="<?php echo esc_url(luxureat_static_url('en', '')); ?>"><img width="64" height="64" loading="eager" fetchpriority="high" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/brand/luxureat-logo-64.webp'); ?>" srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/brand/luxureat-logo-64.webp'); ?> 64w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/brand/luxureat-logo-96.webp'); ?> 96w" sizes="(max-width: 1080px) 96px, 64px" alt="LuxurEat"></a>
  <nav class="lux-nav" aria-label="navigation"><a href="<?php echo esc_url(luxureat_static_url('en', '')); ?>">Home</a><a href="<?php echo esc_url(luxureat_static_url('en/about-us', '')); ?>">About Us</a><a class="active" href="<?php echo esc_url(luxureat_static_url('en/product', '')); ?>">Our Products</a><a href="<?php echo esc_url(luxureat_static_url('en/recipe', '')); ?>">Recipe Art</a><a href="<?php echo esc_url(luxureat_static_url('en/brand', '')); ?>">Brand News</a><a href="<?php echo esc_url(luxureat_static_url('en/gallery', '')); ?>">Gallery</a><a href="<?php echo esc_url(luxureat_static_url('en/blog', '')); ?>">Blog</a><a href="<?php echo esc_url(luxureat_static_url('en/certification', '')); ?>">Certification</a><a href="<?php echo esc_url(luxureat_static_url('en/china-market-insights', '')); ?>">China Market</a><a href="<?php echo esc_url(luxureat_static_url('en/import-export-services', '')); ?>">China Services</a><a href="<?php echo esc_url(luxureat_static_url('en/cooperation', '')); ?>">Cooperation</a><a href="<?php echo esc_url(luxureat_static_url('en/contact', '')); ?>">Contact</a></nav>
  <div class="lux-actions">
    <button class="lux-icon-action lux-global-search-trigger" type="button" data-global-search-open aria-label="Search site" aria-haspopup="dialog"><svg class="lux-lucide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg></button>
    <span class="lux-lang"><a href="<?php echo esc_url(luxureat_static_url('zh/product', '')); ?>">ZH</a><span>/</span><a class="active" href="#">EN</a></span>
    <button class="lux-menu" type="button" data-open="Close" data-closed="Menu" aria-expanded="false">Menu</button>
  </div>
</header>
<!-- lux:header:end -->

<!-- TopNavBar -->

<!-- Main Content Canvas -->
<main class="lux-products-main flex-grow w-full max-w-container-max mx-auto px-margin-mobile md:px-margin-desktop py-section-gap flex flex-col gap-section-gap">
<!-- Hero / Header Section -->
<section class="lux-full-bleed lux-dark-photo-block lux-photo-fade-bottom lux-bright-photo flex flex-col items-center justify-end gap-4 pt-32 pb-16 px-margin-mobile md:px-margin-desktop min-h-[520px] text-center">
<div class="lux-dark-photo-bg" style="background-image: url('<?php echo esc_url(get_template_directory_uri() . '/assets/media/brand/products-hero-caviar.jpg'); ?>')"></div>
<span class="lux-hero-kicker">Presenting the purest expression of Italian luxury gastronomy to China</span>
<h1 class="font-display-lg text-display-lg-mobile md:text-display-lg text-on-surface">Premium Products</h1>
<p class="lux-page-hero-subtitle lux-hero-support max-w-2xl mt-4 text-center">
<span class="block">Our products are carefully crafted by professional producers and manufactured under rigorous production and quality-control standards. From ingredient selection to final packaging, every stage is dedicated to delivering consistent, authentic quality that meets the demands of fine dining.</span>
</p>
<nav class="lux-catalogue-switch" aria-label="Product collections"><a href="<?php echo esc_url(luxureat_static_url('en/product', '')); ?>" aria-current="page">All Products</a><a href="<?php echo esc_url(luxureat_static_url('en/new', '')); ?>">New Arrivals</a></nav>
</section>
<!-- Filters & Sorting -->
<section class="flex flex-col md:flex-row justify-between items-center gap-6 border-y border-white/10 py-4 sticky top-[78px] bg-background z-40" data-lux-caviar-controls>
<div class="flex items-center gap-4 overflow-x-auto w-full md:w-auto hide-scrollbar">
<label class="lux-caviar-search"><svg class="lux-lucide" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg><input type="search" data-caviar-search placeholder="Search products" autocomplete="off" aria-label="Search products"><button type="button" class="lux-search-clear" data-caviar-search-clear aria-label="Clear search"><svg class="lux-lucide" viewBox="0 0 24 24" aria-hidden="true"><path d="m18 6-12 12"/><path d="m6 6 12 12"/></svg></button></label>
</div>
<div class="flex items-center gap-8 w-full md:w-auto justify-between md:justify-end">
<div class="flex items-center gap-2">
<span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-widest">View:</span>
<button type="button" data-caviar-view="grid" aria-pressed="true" aria-label="Grid View" class="lux-view-icon text-primary"><svg class="lux-lucide" viewBox="0 0 24 24" aria-hidden="true"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg></button>
<button type="button" data-caviar-view="list" aria-pressed="false" aria-label="List View" class="lux-view-icon text-on-surface-variant hover:text-primary transition-colors"><svg class="lux-lucide" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3v18"/><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M21 9H3"/><path d="M21 15H3"/></svg></button>
</div>
<div class="flex items-center gap-2 lux-sort-wrap">
<span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-widest">Sort:</span>
<button type="button" data-caviar-sort="recommended" class="flex items-center gap-1 font-label-sm text-label-sm text-on-surface uppercase tracking-widest hover:text-primary transition-colors" aria-haspopup="listbox" aria-expanded="false" aria-label="Sort By">
                        <span data-caviar-sort-label>Recommended</span> <span class="material-symbols-outlined text-[16px]" data-icon="expand_more" aria-hidden="true" translate="no"></span>
</button>
<div class="lux-sort-menu" data-caviar-sort-menu role="listbox" hidden>
<button type="button" data-caviar-sort-option="recommended" role="option" aria-selected="true">Recommended</button>
<button type="button" data-caviar-sort-option="price-asc" role="option" aria-selected="false">Price: Low to High</button>
<button type="button" data-caviar-sort-option="price-desc" role="option" aria-selected="false">Price: High to Low</button>
</div>
</div>
</div>
<button class="lux-product-filter-toggle" type="button" data-caviar-filter-toggle aria-controls="product-filters" aria-expanded="true"><span>Filter by</span><span class="material-symbols-outlined" data-icon="expand_more" aria-hidden="true" translate="no"></span></button>
</section>
<!-- Product Grid -->
<div class="lux-product-browser" id="product-catalogue">
<aside class="lux-product-filter-panel" id="product-filters" aria-label="Product filters">
<div class="lux-product-count">Showing <strong data-caviar-count>59</strong> products</div>
<header><strong>Filter by</strong><button type="button" data-caviar-clear>Clear all</button></header>
<section><h3>Product Category</h3><div class="lux-product-filter-list">
<button type="button" data-caviar-filter-group="category" data-caviar-filter="all" aria-pressed="true"><span aria-hidden="true"></span>All Categories</button>
<button type="button" data-caviar-filter-group="category" data-caviar-filter="caviar" aria-pressed="false"><span aria-hidden="true"></span>Caviar</button>
<button type="button" data-caviar-filter-group="category" data-caviar-filter="truffle" aria-pressed="false"><span aria-hidden="true"></span>Truffle</button>
<button type="button" data-caviar-filter-group="category" data-caviar-filter="truffelixir" aria-pressed="false"><span aria-hidden="true"></span>Flavoured Syrups</button>
<button type="button" data-caviar-filter-group="category" data-caviar-filter="pizza" aria-pressed="false"><span aria-hidden="true"></span>Pizza</button>
<button type="button" data-caviar-filter-group="category" data-caviar-filter="olive-oil" aria-pressed="false"><span aria-hidden="true"></span>Olive Oil</button>
<button type="button" data-caviar-filter-group="category" data-caviar-filter="pasta" aria-pressed="false"><span aria-hidden="true"></span>Italian Pasta</button>
<button type="button" data-caviar-filter-group="category" data-caviar-filter="gelato" aria-pressed="false"><span aria-hidden="true"></span>Italian Gelato</button>
<button type="button" data-caviar-filter-group="category" data-caviar-filter="packaging" aria-pressed="false"><span aria-hidden="true"></span>Packaging & Accessories</button>
</div></section>

</aside>
<section class="lux-product-catalog grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-gutter gap-y-16" data-caviar-grid><nav class="lux-static-detail-links" aria-label="All content"><ul><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/beluga')); ?>">Beluga (Huso huso)</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/amur')); ?>">Amur</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/royal-baerii')); ?>">Royal Baerii</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/russian-oscetra')); ?>">Russian Oscetra</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/royal-kaluga')); ?>">Royal Kaluga</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/royal-oscetra')); ?>">Royal Oscetra</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/white-truffle-oil-60ml')); ?>">Olio aromatizzato al tartufo bianco · 60 ml</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/white-truffle-oil-250ml')); ?>">Olio aromatizzato al tartufo bianco · 250 ml</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/white-truffle-evoo-60ml')); ?>">Olio extravergine al tartufo bianco · 60 ml</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/white-truffle-evoo-250ml')); ?>">Olio extravergine al tartufo bianco · 250 ml</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/summer-truffle-slices-50g')); ?>">Fette tartufo nero estate · 50 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/summer-truffle-slices-80g')); ?>">Fette tartufo nero estate · 80 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/summer-truffle-slices-180g')); ?>">Fette tartufo nero estate · 180 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/summer-truffle-slices-water-350g')); ?>">Fette tartufo nero estate in acqua · 350 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/summer-truffle-slices-oil-350g')); ?>">Fette tartufo nero estate in olio di girasole · 350 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/truffle-honey-50g')); ?>">Miele al tartufo · 50 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/truffle-honey-170g')); ?>">Miele al tartufo · 170 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/white-truffle-sauce-80g')); ?>">Salsa al tartufo bianco · 80 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/white-truffle-sauce-500g')); ?>">Salsa al tartufo bianco · 500 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/black-truffle-sauce-80g')); ?>">Salsa al tartufo nero · 80 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/black-truffle-sauce-180g')); ?>">Salsa al tartufo nero · 180 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/black-truffle-sauce-500g')); ?>">Salsa al tartufo nero · 500 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/whole-summer-truffles-35g')); ?>">Tartufi estivi naturali · 35 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/whole-summer-truffles-55g')); ?>">Tartufi estivi naturali · 55 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/whole-summer-truffles-110g')); ?>">Tartufi estivi naturali · 110 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/whole-summer-truffles-275g')); ?>">Tartufi estivi naturali · 275 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/winter-black-truffle-sauce-80g')); ?>">Salsa al tartufo nero invernale · 80 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/winter-black-truffle-sauce-180g')); ?>">Salsa al tartufo nero invernale · 180 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/winter-black-truffle-sauce-500g')); ?>">Salsa al tartufo nero invernale · 500 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/winter-black-truffle-juice-350ml')); ?>">Succo di tartufo nero pregiato · 350 ml</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/maccheroncini-di-campofilone-pgi')); ?>">Maccheroncini di Campofilone PGI · 250 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/linguine-di-campofilone')); ?>">Linguine di Campofilone · 250 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/fettuccine-di-campofilone')); ?>">Fettuccine di Campofilone · 250 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/tagliatelle-di-campofilone')); ?>">Tagliatelle di Campofilone · 250 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/chitarrine-di-campofilone')); ?>">Chitarrine di Campofilone · 250 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/pappardelle-di-campofilone')); ?>">Pappardelle di Campofilone · 250 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/sfoglia-di-campofilone')); ?>">Sfoglia di Campofilone · 250 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/saffron-fettuccine')); ?>">Saffron Fettuccine · 250 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/truffle-fettuccine')); ?>">Truffle Fettuccine · 250 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/porcini-mushroom-fettuccine')); ?>">Porcini Mushroom Fettuccine · 250 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/squid-ink-fettuccine')); ?>">Squid Ink Fettuccine · 250 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/chili-pepper-fettuccine')); ?>">Chili Pepper Fettuccine · 250 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/sage-fettuccine')); ?>">Sage Fettuccine · 250 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/spinach-fettuccine')); ?>">Spinach Fettuccine · 250 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/nettle-fettuccine')); ?>">Nettle Fettuccine · 250 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/lemon-fettuccine')); ?>">Lemon Fettuccine · 250 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/rigatoni')); ?>">Rigatoni · 6 × 500 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/penne-triangolari')); ?>">Penne Triangolari · 10 × 500 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/mezze-maniche')); ?>">Mezze Maniche · 6 × 500 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/fusilloni')); ?>">Fusilloni · 6 × 350 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/spaghetti-ad-archetto')); ?>">Spaghetti ad Archetto · 12 × 500 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/spaghetti-quadrati-ad-archetto')); ?>">Spaghetti Quadrati ad Archetto · 12 × 500 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/bucatini-ad-archetto')); ?>">Bucatini ad Archetto · 10 × 500 g</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/truffelixir-dark-chocolate-100ml')); ?>">TrufflElixir Dark Chocolate · 100 ml</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/truffelixir-strawberry-100ml')); ?>">TrufflElixir Strawberry · 100 ml</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/truffelixir-spicy-mango-100ml')); ?>">TrufflElixir Spicy Mango · 100 ml</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/truffelixir-pistachio-100ml')); ?>">TrufflElixir Pistachio · 100 ml</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/truffelixir-tamarind-100ml')); ?>">TrufflElixir Tamarind · 100 ml</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/truffelixir-madagascar-vanilla-100ml')); ?>">TrufflElixir Madagascar Vanilla · 100 ml</a></h3></li><li><h3><a href="<?php echo esc_url(luxureat_static_url('en/product/tincaviar-packaging')); ?>">TinCaviar Empty Caviar Tins and Packaging Accessories</a></h3></li></ul></nav></section>
</div>
<section class="lux-product-notes">
<p><strong>Exceptional Taste</strong>Selected from outstanding farms around the world for a refined, exceptional palate.</p>
<p><strong>Compliant &amp; Traceable</strong>Every batch is supported by compliant documentation, traceable sourcing, and professional delivery standards.</p>
<p><strong>Carefully Selected</strong>Every product is rigorously chosen to satisfy the palate’s pursuit of quality.</p>
</section>
<!-- Rituals / Pairing Banner -->
<section class="lux-promo-banner lux-full-bleed lux-dark-photo-block lux-bright-photo lux-photo-fade-bottom py-section-gap px-margin-mobile md:px-margin-desktop flex items-center justify-center mt-12">
<div class="lux-dark-photo-bg" style="background-image: url('<?php echo esc_url(get_template_directory_uri() . '/assets/media/brand/recipe-art-banner.webp'); ?>')"></div>
<div class="relative z-10 text-center flex flex-col items-center gap-6 max-w-3xl">
<h3 class="font-display-lg text-display-lg-mobile md:text-display-lg text-secondary mb-10">Recipe Art</h3>
<p class="font-body-lg text-body-lg text-on-surface-variant lux-promo-support-copy">
                     From breakfast and first courses to desserts, explore Italian recipes shaped by LuxurEat (露意膳) caviar, truffles, and selected ingredients.
                 </p>
<a class="inline-flex px-12 py-4 border border-primary text-primary font-label-lg uppercase tracking-[0.2em] hover:bg-primary hover:text-on-primary transition-all duration-500 active:scale-95" href="<?php echo esc_url(luxureat_static_url('en/recipe', '')); ?>">Explore Recipes</a>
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
<section class="lux-newsletter" aria-labelledby="lux-newsletter-title-en">
  <div class="lux-newsletter-inner">
    <div class="lux-newsletter-intro"><img width="1024" height="1024" class="lux-newsletter-icon" loading="eager" fetchpriority="low" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/brand/newsletter-envelope.svg'); ?>" alt="" aria-hidden="true"><div class="lux-newsletter-copy"><h2 id="lux-newsletter-title-en">LUXUREAT (露意膳) JOURNAL | SUBSCRIBE TO OUR UPDATES</h2><p>Receive new product releases, brand events and notes on authentic Italian flavour. Confirm your subscription through the email we send you.</p></div></div>
    <form class="lux-newsletter-form" data-newsletter-form novalidate>
      <label class="lux-visually-hidden" for="lux-newsletter-email-en">Enter your email address</label>
      <div><input id="lux-newsletter-email-en" name="email" type="email" autocomplete="email" maxlength="120" placeholder="Enter your email address"><button type="submit">Subscribe</button></div>
      <input name="company" type="text" tabindex="-1" autocomplete="off" hidden aria-hidden="true">
      <p data-newsletter-feedback role="status" aria-live="polite" data-invalid="请输入正确的邮箱格式。
Please enter a valid email address."></p>
    </form>
  </div>
</section>
<footer class="lux-footer">
  <div class="lux-footer-grid">
    <div class="lux-footer-brand"><div class="lux-footer-brand-main"><img width="256" height="256" loading="eager" fetchpriority="low" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/brand/luxureat-logo.png'); ?>" alt="LuxurEat"><p>Beyond importing, we are committed to defining a new standard for premium Italian gastronomy in China.<br>Rooted in authentic flavor and guided by quality and safety, LuxurEat (露意膳) brings Italian food culture and innovative experiences to China.</p></div><div class="lux-footer-legal"><button type="button" class="lux-with-icon" data-footer-modal="privacy"><svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.68 0C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.5 3.8 17 5 19 5a1 1 0 0 1 1 1z"></path></svg>Privacy Policy</button><button type="button" class="lux-with-icon" data-footer-modal="cookie"><svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5"></path><circle cx="8.5" cy="8.5" r=".5" fill="currentColor"></circle><circle cx="9" cy="15" r=".5" fill="currentColor"></circle><circle cx="15" cy="13" r=".5" fill="currentColor"></circle></svg>Cookie Policy</button><button type="button" class="lux-with-icon" data-footer-modal="terms"><svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path><path d="M14 2v4a2 2 0 0 0 2 2h4"></path><path d="M10 9H8"></path><path d="M16 13H8"></path><path d="M16 17H8"></path></svg>Terms of Sale</button><button type="button" class="lux-with-icon" data-footer-modal="shipping"><svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path><path d="M15 18H9"></path><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path><circle cx="17" cy="18" r="2"></circle><circle cx="7" cy="18" r="2"></circle></svg>Shipping</button></div></div>
    <nav><a href="<?php echo esc_url(luxureat_static_url('en', '')); ?>">Home</a><a href="<?php echo esc_url(luxureat_static_url('en/about-us', '')); ?>">About Us</a><a href="<?php echo esc_url(luxureat_static_url('en/product', '')); ?>" aria-current="page">Our Products</a><a href="<?php echo esc_url(luxureat_static_url('en/recipe', '')); ?>">Recipe Art</a><a href="<?php echo esc_url(luxureat_static_url('en/brand', '')); ?>">Brand News</a><a href="<?php echo esc_url(luxureat_static_url('en/gallery', '')); ?>">Gallery</a><a href="<?php echo esc_url(luxureat_static_url('en/blog', '')); ?>">Blog</a><a href="<?php echo esc_url(luxureat_static_url('en/certification', '')); ?>">Certification</a><a href="<?php echo esc_url(luxureat_static_url('en/china-market-insights', '')); ?>">China Market</a><a href="<?php echo esc_url(luxureat_static_url('en/import-export-services', '')); ?>">China Services</a><a href="<?php echo esc_url(luxureat_static_url('en/cooperation', '')); ?>">Cooperation</a><a href="<?php echo esc_url(luxureat_static_url('en/contact', '')); ?>">Contact</a></nav>
    <div class="lux-footer-social"><a href="https://xhslink.com/m/AfATtrqiQvu" target="_blank" rel="noopener"><img width="200" height="200" loading="eager" fetchpriority="low" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/social/rednote.svg'); ?>" alt="">Rednote</a><button type="button" data-footer-modal="wechat"><img width="229" height="200" loading="eager" fetchpriority="low" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/social/wechat.svg'); ?>" alt="">WeChat</button><a href="https://v.douyin.com/9H5RI6LEdaU" target="_blank" rel="noopener"><img width="200" height="200" loading="eager" fetchpriority="low" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/social/douyin.svg'); ?>" alt="">Douyin</a><a href="https://weibo.com/u/6353448966" target="_blank" rel="noopener"><img width="200" height="200" loading="eager" fetchpriority="low" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/social/weibo.svg'); ?>" alt="">Weibo</a></div>
    <div><a href="mailto:china@luxureat.com">china@luxureat.com</a><a href="mailto:roberto@ugolinigroup.com">roberto@ugolinigroup.com</a><a href="tel:+8615721452475">+86 15721452475</a></div>
  </div>
  <div class="lux-footer-bottom">© 2026 LuxurEat (露意膳)｜LuxurEat (Shanghai) Trading Co., Ltd. All Rights Reserved ｜ Unified Social Credit Code: 91310000MAERED2X1W</div>
</footer>
<!-- lux:footer:end -->
<!-- lux:scripts:start -->









<!-- lux:scripts:end --><?php wp_footer(); ?>
</body></html>
