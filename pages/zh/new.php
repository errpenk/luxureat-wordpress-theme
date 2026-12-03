<!DOCTYPE html>
<html class="dark" lang="zh-CN">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
<!-- lux:seo:start -->
<title><?php echo esc_html(luxureat_static_seo_value('title', '热门新品 | LuxurEat（露意膳）')); ?></title>
<meta name="description" content="<?php echo esc_attr(luxureat_static_seo_value('description', '发现 LuxurEat（露意膳）的意大利橄榄油、披萨与意式手工冰淇淋等热门新品。')); ?>">
<!-- lux:seo:end -->
  <!-- lux:fonts:start -->
<link rel="preload" href="<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/KingHwaOldSong-news-critical.woff2?v=20261203-caviar-height-loading15'); ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/LuxurEatZhiSong-news-critical.woff2?v=20261203-caviar-height-loading15'); ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/MaterialSymbolsOutlined-subset.ttf?v=20261203-caviar-height-loading15'); ?>" as="font" type="font/ttf" crossorigin>
<style data-lux-critical-fonts>@font-face{font-family:"KingHwa Page Critical";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/KingHwaOldSong-news-critical.woff2?v=20261203-caviar-height-loading15'); ?>") format("woff2");font-weight:700;font-style:normal;font-display:swap}@font-face{font-family:"KingHwa Old Song Site";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/KingHwaOldSong-site.woff2?v=20261203-caviar-height-loading15-site-font7'); ?>") format("woff2");font-weight:700;font-style:normal;font-display:swap}@font-face{font-family:"ZhiSong Page Critical";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/LuxurEatZhiSong-news-critical.woff2?v=20261203-caviar-height-loading15'); ?>") format("woff2");font-weight:400;font-style:normal;font-display:swap}@font-face{font-family:"LuxurEat ZhiSong Site";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/LuxurEatZhiSong-site.woff2?v=20261203-caviar-height-loading15-site-font7'); ?>") format("woff2");font-weight:400;font-style:normal;font-display:swap}html[lang^="zh"]{--lux-page-heading:"KingHwa Page Critical","KingHwa Old Song Site"!important;--lux-zh-headline:"KingHwa Page Critical","KingHwa Old Song Site"!important;--lux-zh-body:"ZhiSong Page Critical","LuxurEat ZhiSong Site"!important}</style>
<!-- lux:fonts:end -->
<link rel="stylesheet" href="<?php echo esc_url(get_template_directory_uri() . '/assets/css/tailwind-site.css?v=20261203-caviar-height-loading15'); ?>">
  
<link rel="stylesheet" href="<?php echo esc_url(get_template_directory_uri() . '/assets/css/newsletter.css?v=20261203-caviar-height-loading15'); ?>">
  <link rel="stylesheet" href="<?php echo esc_url(get_template_directory_uri() . '/assets/css/new-arrivals.css?v=20261203-caviar-height-loading15'); ?>">
  <link rel="icon" type="image/png" href="<?php echo esc_url(get_template_directory_uri() . '/assets/media/brand/luxureat-logo.png'); ?>">
<link rel="ard" href="https://luxureat.cn/.well-known/ard.json">
<?php wp_head(); ?>
</head>
<body class="lux-new-page">
<!-- lux:header:start -->
<header class="lux-header">
  <a class="lux-brand" href="<?php echo esc_url(luxureat_static_url('zh', '')); ?>"><img width="64" height="64" loading="eager" fetchpriority="high" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/brand/luxureat-logo-64.webp'); ?>" srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/brand/luxureat-logo-64.webp'); ?> 64w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/brand/luxureat-logo-96.webp'); ?> 96w" sizes="(max-width: 1080px) 96px, 64px" alt="LuxurEat"></a>
  <nav class="lux-nav" aria-label="navigation"><a href="<?php echo esc_url(luxureat_static_url('zh', '')); ?>">首页</a><a href="<?php echo esc_url(luxureat_static_url('zh/about-us', '')); ?>">关于我们</a><a class="active" href="<?php echo esc_url(luxureat_static_url('zh/product', '')); ?>">我们的产品</a><a href="<?php echo esc_url(luxureat_static_url('zh/recipe', '')); ?>">食谱艺术</a><a href="<?php echo esc_url(luxureat_static_url('zh/brand', '')); ?>">品牌新闻</a><a href="<?php echo esc_url(luxureat_static_url('zh/gallery', '')); ?>">企业画廊</a><a href="<?php echo esc_url(luxureat_static_url('zh/blog', '')); ?>">知识博客</a><a href="<?php echo esc_url(luxureat_static_url('zh/certification', '')); ?>">品质认证</a><a href="<?php echo esc_url(luxureat_static_url('zh/china-market-insights', '')); ?>">中国市场</a><a href="<?php echo esc_url(luxureat_static_url('zh/import-export-services', '')); ?>">中国服务</a><a href="<?php echo esc_url(luxureat_static_url('zh/cooperation', '')); ?>">商务合作</a><a href="<?php echo esc_url(luxureat_static_url('zh/contact', '')); ?>">联系我们</a></nav>
  <div class="lux-actions">
    <button class="lux-icon-action lux-global-search-trigger" type="button" data-global-search-open aria-label="全站搜索" aria-haspopup="dialog"><svg class="lux-lucide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg></button>
    <span class="lux-lang"><a class="active" href="#">ZH</a><span>/</span><a href="<?php echo esc_url(luxureat_static_url('en/new', '')); ?>">EN</a></span>
    <button class="lux-menu" type="button" data-open="关闭" data-closed="菜单" aria-expanded="false">菜单</button>
  </div>
</header>
<!-- lux:header:end -->
<main>
  <section class="lux-new-hero lux-page-top-hero lux-hero-tail lux-standard-hero relative flex items-center justify-center overflow-hidden">
    <div class="absolute inset-0 z-0">
      <div class="lux-new-hero-image w-full h-full bg-cover bg-center scale-105" role="img" aria-label="罗马维多利亚广场与意大利国旗" style="background-image:url('<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/hero-italy.webp'); ?>')"></div>
      <div class="absolute inset-0 lux-hero-fade-both"></div>
      <div class="absolute inset-0 lux-new-hero-shade"></div>
    </div>
    <div class="lux-page-hero-content relative z-10 text-center px-margin-mobile md:px-margin-desktop">
      <span class="lux-hero-kicker">从意大利餐桌上，为你挑选下一组新鲜风味</span>
      <h1 class="zh-display-title text-white mb-6">热门新品</h1>
      <p class="lux-page-hero-subtitle lux-hero-support max-w-2xl mx-auto tracking-wide">橄榄油、披萨与意式手工冰淇淋，三种即将到来的意式经典，三段从原料到餐桌的风味故事。</p>
<nav class="lux-catalogue-switch" aria-label="产品浏览切换"><a href="<?php echo esc_url(luxureat_static_url('zh/product', '')); ?>">产品全览</a><a href="<?php echo esc_url(luxureat_static_url('zh/new', '')); ?>" aria-current="page">热门新品</a></nav>
    </div>
  </section>

  <section class="lux-new-editorial">
  <header class="lux-new-editorial-intro">
    <p>AUTHENTIC ITALIAN FLAVOUR</p>
    <h2>正宗风味，从高品质原料开始</h2>
    <div>
      <p>真正的意大利风味，不只来自一道配方，更来自橄榄成熟度、面粉筋度、发酵时间、奶源与温度之间的准确配合。橄榄油的青果香、披萨饼边的轻盈焦香，以及意式手工冰淇淋细腻而清晰的原料表达，都建立在对产地与工艺的尊重之上。</p>
      <p>LuxurEat（露意膳）将持续甄选高品质意大利原料与专业食材，把可靠产区、真实风味和适合餐饮及家庭使用的产品带到中国。无论是一滴橄榄油、一份面团，还是一勺冰淇淋，我们希望帮助你更稳定地还原意大利餐桌的正宗风味。</p>
    </div>
  </header>

  <section class="lux-new-menu" aria-label="原料与生产线">
    <article><div><img width="422" height="750" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/olive-oil.webp'); ?>" alt="意大利橄榄油原料"></div><h3>从橄榄园到装瓶生产线</h3><p>LuxurEat（露意膳）重视橄榄品种、采收时间、低温压榨、储存与灌装的每个环节。只有稳定透明的生产线，才能让果香、辛香和新鲜度真实抵达餐桌。</p></article>
    <article><div><img width="590" height="750" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/pizza.webp'); ?>" alt="披萨面粉与烘焙原料"></div><h3>从专业面粉到发酵表现</h3><p>我们关注小麦来源、面粉筋度、批次稳定性与专业烘焙测试，确保原料能够适应长时间发酵和高温烘烤，呈现轻盈气孔与自然麦香。</p></article>
    <article><div><img width="500" height="750" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/gelato.webp'); ?>" alt="意式手工冰淇淋原料生产线"></div><h3>从基础原料到低温制作</h3><p>LuxurEat（露意膳）对原料结构、糖度平衡、制作温度与冷链同样审慎。可靠的原料生产线让配方更稳定，也让每一种真实风味保持细腻、清楚而有层次。</p></article>
  </section>
  <div class="lux-new-list" aria-label="热门新品">
    <article class="lux-new-feature" id="olive-oil">
      <figure class="lux-new-product-visual" tabindex="0"><img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/feature-olive-oil-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/feature-olive-oil.webp'); ?> 2000w" sizes="100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/feature-olive-oil-720.webp?v=20261203-caviar-height-loading15'); ?>" width="2000" height="1333" loading="eager" fetchpriority="high" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/feature-olive-oil.webp'); ?>" alt="橄榄油倒入玻璃碗中"><figcaption><strong>LuxurEat（露意膳）的橄榄油特色</strong><span>从橄榄品种、采收成熟度到低温压榨与储运，持续守护清晰果香、辛香和新鲜度。</span></figcaption></figure>
      <div class="lux-new-copy">
        <p>地中海的金色风味</p>
        <h2>意大利橄榄油</h2>
        <span>果香、青绿气息与轻柔辛香在一滴油中展开。从面包、沙拉到意面，让简单食材更加鲜明。</span>
        <div class="lux-new-actions">
          <a href="<?php echo esc_url(luxureat_static_url('zh/product', '?category=olive-oil#product-catalogue')); ?>">立即购买</a>
          <a href="<?php echo esc_url(luxureat_static_url('zh/blog', '#olive-academy')); ?>">了解更多</a>
        </div>
      </div>
    </article>

    <article class="lux-new-feature is-reversed" id="pizza">
      <figure class="lux-new-product-visual" tabindex="0"><img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/feature-pizza-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/feature-pizza.webp'); ?> 2000w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/feature-pizza-720.webp?v=20261203-caviar-height-loading15'); ?>" width="2000" height="1333" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/feature-pizza.webp'); ?>" alt="餐桌上的披萨与葡萄酒"><figcaption><strong>LuxurEat（露意膳）的披萨特色</strong><span>关注专业面粉的筋度、批次稳定性、长时间发酵和高温表现，让饼边轻盈、麦香自然。</span></figcaption></figure>
      <div class="lux-new-copy">
        <p>面团、火候与时间</p>
        <h2>披萨</h2>
        <span>轻盈饼边、高温焦香与浓郁奶酪，共同构成一口平衡。从面团开始，重新认识披萨。</span>
        <div class="lux-new-actions">
          <a href="<?php echo esc_url(luxureat_static_url('zh/product', '?category=pizza#product-catalogue')); ?>">立即购买</a>
          <a href="<?php echo esc_url(luxureat_static_url('zh/blog', '#pizza-academy')); ?>">了解更多</a>
        </div>
      </div>
    </article>

    <article class="lux-new-feature" id="gelato">
      <figure class="lux-new-product-visual" tabindex="0"><img width="2000" height="1334" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/feature-gelato.webp'); ?>" alt="手持意式手工冰淇淋甜筒"><figcaption><strong>LuxurEat（露意膳）的意式手工冰淇淋特色</strong><span>审慎选择基础原料与专业基底，让较低甜度、细腻质地与真实风味稳定呈现。</span></figcaption></figure>
      <div class="lux-new-copy">
        <p>手工工艺的真材实料</p>
        <h2>意式手工冰淇淋</h2>
        <span>更少空气、更细腻的质地，让真实原料与季节风味被清晰表达。</span>
        <div class="lux-new-actions">
          <a href="<?php echo esc_url(luxureat_static_url('zh/product', '?category=gelato#product-catalogue')); ?>">立即购买</a>
          <a href="<?php echo esc_url(luxureat_static_url('zh/blog', '#gelato-academy')); ?>">了解更多</a>
        </div>
      </div>
    </article>
  </div>
  </section>

  <section class="lux-new-discovery" aria-label="新品风味与餐桌灵感">
    <div class="lux-new-filmstrip" aria-label="风味预览">
      <figure tabindex="0"><img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/filmstrip-exhibition-01-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/filmstrip-exhibition-01.webp'); ?> 1440w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/filmstrip-exhibition-01-720.webp?v=20261203-caviar-height-loading15'); ?>" width="1440" height="1085" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/filmstrip-exhibition-01.webp'); ?>" alt="LuxurEat 展会现场与产品陈列"><figcaption><svg class="lux-filmstrip-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg><strong>产地严选</strong></figcaption></figure>
      <figure tabindex="0"><img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/filmstrip-exhibition-02-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/filmstrip-exhibition-02.jpg'); ?> 1440w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/filmstrip-exhibition-02-720.webp?v=20261203-caviar-height-loading15'); ?>" width="1440" height="1440" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/filmstrip-exhibition-02.jpg'); ?>" alt="TrufflEat 展台与团队"><figcaption><svg class="lux-filmstrip-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"/><path d="m9 12 2 2 4-4"/></svg><strong>专业验证</strong></figcaption></figure>
      <figure tabindex="0"><img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/filmstrip-exhibition-03-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/filmstrip-exhibition-03.webp'); ?> 1440w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/filmstrip-exhibition-03-720.webp?v=20261203-caviar-height-loading15'); ?>" width="1440" height="1791" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/filmstrip-exhibition-03.webp'); ?>" alt="意大利食品展台与橄榄油陈列"><figcaption><svg class="lux-filmstrip-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M5 22h14M5 2h14M17 22v-4.17a2 2 0 0 0-.59-1.42L12 12l-4.41 4.41A2 2 0 0 0 7 17.83V22M7 2v4.17a2 2 0 0 0 .59 1.42L12 12l4.41-4.41A2 2 0 0 0 17 6.17V2"/></svg><strong>耐心精筛</strong></figcaption></figure>
      <figure tabindex="0"><img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/filmstrip-exhibition-04-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/filmstrip-exhibition-04.jpg'); ?> 1108w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/filmstrip-exhibition-04-720.webp?v=20261203-caviar-height-loading15'); ?>" width="1108" height="1108" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/filmstrip-exhibition-04.jpg'); ?>" alt="鱼子酱产品展示与专业服务"><figcaption><svg class="lux-filmstrip-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M2 12h20M12 2v20M4.93 4.93l14.14 14.14M19.07 4.93 4.93 19.07M8.5 3.5 12 7l3.5-3.5M8.5 20.5 12 17l3.5 3.5M3.5 8.5 7 12l-3.5 3.5M20.5 8.5 17 12l3.5 3.5"/></svg><strong>手工匠心</strong></figcaption></figure>
    </div>
    <article class="lux-new-space">
      <img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/italian-table-sharing-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/italian-table-sharing.webp'); ?> 1333w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/italian-table-sharing-720.webp?v=20261203-caviar-height-loading15'); ?>" width="1333" height="2000" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/italian-table-sharing.webp'); ?>" alt="亲友共享意式餐桌">
      <div><p>餐桌与生活</p><h2>探索我们的<br>意式风味空间</h2><span>意大利风味建立在产地、季节与手艺之间。我们从原料的真实个性出发，理解橄榄油的果香、面团的发酵状态，以及基础原料在低温中的细腻表达。</span><span>LuxurEat（露意膳）不只挑选产品，也关注它们进入厨房之后的表现。通过稳定的供应、高品质原料与清晰的使用建议，我们帮助专业厨师和家庭用户更准确地掌握火候、比例和完成时机。</span><span>最终抵达餐桌的，是一种热情而克制的意大利方式：尊重食材本身，也珍惜每一次共同分享的时刻。</span></div>
    </article>

    <div class="lux-new-categories" aria-label="热门新品推荐食谱">
      <article class="lux-reader-card lux-recipe-theme-card" data-reader-open="zh-recipe-olive-bruschetta"><img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/journal/recipe-olive-bruschetta-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/journal/recipe-olive-bruschetta.webp'); ?> 1800w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/journal/recipe-olive-bruschetta-720.webp?v=20261203-caviar-height-loading15'); ?>" width="1800" height="1200" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/journal/recipe-olive-bruschetta.webp'); ?>" alt="番茄罗勒橄榄油烤面包"><div><span>专为橄榄油准备</span><h3>番茄罗勒橄榄油烤面包</h3><p>以成熟番茄、罗勒与特级初榨橄榄油完成清爽前菜。</p><button type="button" class="lux-new-recipe-cta" data-reader-open="zh-recipe-olive-bruschetta">阅读详情<svg class="lux-lucide" aria-hidden="true" viewBox="0 0 24 24"><path d="M7 17 17 7M7 7h10v10"/></svg></button></div></article>
      <article class="lux-reader-card lux-recipe-theme-card" data-reader-open="zh-recipe-pizza-margherita"><img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/journal/recipe-pizza-margherita-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/journal/recipe-pizza-margherita.webp'); ?> 1800w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/journal/recipe-pizza-margherita-720.webp?v=20261203-caviar-height-loading15'); ?>" width="1800" height="1134" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/journal/recipe-pizza-margherita.webp'); ?>" alt="经典玛格丽特披萨"><div><span>专为披萨准备</span><h3>经典玛格丽特披萨</h3><p>让面粉、长时间发酵与高温烘烤成为真正主角。</p><button type="button" class="lux-new-recipe-cta" data-reader-open="zh-recipe-pizza-margherita">阅读详情<svg class="lux-lucide" aria-hidden="true" viewBox="0 0 24 24"><path d="M7 17 17 7M7 7h10v10"/></svg></button></div></article>
      <article class="lux-reader-card lux-recipe-theme-card" data-reader-open="zh-recipe-gelato-classic"><img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/journal/recipe-gelato-classic-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/journal/recipe-gelato-classic.webp'); ?> 1600w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/journal/recipe-gelato-classic-720.webp?v=20261203-caviar-height-loading15'); ?>" width="1600" height="1063" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/journal/recipe-gelato-classic.webp'); ?>" alt="经典意式手工冰淇淋"><div><span>专为意式手工冰淇淋准备</span><h3>经典意式手工冰淇淋</h3><p>以均衡甜度、细腻质地与清晰层次表达真实原料。</p><button type="button" class="lux-new-recipe-cta" data-reader-open="zh-recipe-gelato-classic">阅读详情<svg class="lux-lucide" aria-hidden="true" viewBox="0 0 24 24"><path d="M7 17 17 7M7 7h10v10"/></svg></button></div></article>
    </div>

    <section class="lux-new-about">
      <div class="lux-new-about-copy"><p>品牌初心</p><h2>意式餐桌传承</h2><span>LuxurEat（露意膳）尊重意大利餐桌文化与真实食材。</span><span>我们从产地、季节、工艺与专业应用出发，让原料保持正宗表达。</span><span>从餐饮测试、储运到长期合作，我们把供应链经验转化为可靠的餐桌体验，让分享与珍惜食材成为日常。</span></div>
      <div class="lux-new-mosaic">
        <img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/brand-purpose-04-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/brand-purpose-04.webp'); ?> 1440w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/brand-purpose-04-720.webp?v=20261203-caviar-height-loading15'); ?>" width="1440" height="1080" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/brand-purpose-04.webp'); ?>" alt="TrufflEat 产品零售陈列">
        <img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/brand-purpose-05-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/brand-purpose-05.jpg'); ?> 886w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/brand-purpose-05-720.webp?v=20261203-caviar-height-loading15'); ?>" width="886" height="886" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/brand-purpose-05.jpg'); ?>" alt="礼盒中的意大利白松露">
        <img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/brand-purpose-03-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/brand-purpose-03.webp'); ?> 1440w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/brand-purpose-03-720.webp?v=20261203-caviar-height-loading15'); ?>" width="1440" height="1440" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/brand-purpose-03.webp'); ?>" alt="LuxurEat 合作伙伴到访意大利食品门店">
        <img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/brand-purpose-01-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/brand-purpose-01.jpg'); ?> 1024w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/brand-purpose-01-720.webp?v=20261203-caviar-height-loading15'); ?>" width="1024" height="1024" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/brand-purpose-01.jpg'); ?>" alt="LuxurEat 合作伙伴在专业厨房合影">
        <img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/brand-purpose-02-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/brand-purpose-02.jpg'); ?> 960w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/brand-purpose-02-720.webp?v=20261203-caviar-height-loading15'); ?>" width="960" height="960" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/brand-purpose-02.jpg'); ?>" alt="意大利食品合作伙伴品鉴交流">
      </div>
    </section>

    <section class="lux-chef-advice" data-chef-carousel aria-label="LuxurEat（露意膳）厨师建议">
      <div class="lux-chef-advice-stage" aria-live="polite">
        <article class="lux-chef-advice-slide is-active" data-chef-slide><figure><img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/chef-olive-oil-720.webp?v=20261203-caviar-height-loading15'); ?> 560w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/chef-olive-oil.webp'); ?> 1199w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/chef-olive-oil-720.webp?v=20261203-caviar-height-loading15'); ?>" width="1199" height="1800" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/chef-olive-oil.webp'); ?>" alt="刚采收的橄榄与橄榄枝"></figure><div><p class="lux-chef-advice-label">厨师建议 · 专注餐饮</p><span>01 / 橄榄油</span><h3>先闻香，再决定如何用油</h3><p>优质特级初榨橄榄油应保留鲜明果香与干净辛香。LuxurEat（露意膳）建议冷菜在上桌前淋油，热菜则在离火后补充，让产区风味保持清晰。</p></div></article>
        <article class="lux-chef-advice-slide" data-chef-slide hidden><figure><img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/chef-pizza-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/chef-pizza.webp'); ?> 1200w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/chef-pizza-720.webp?v=20261203-caviar-height-loading15'); ?>" width="1200" height="1800" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/chef-pizza.webp'); ?>" alt="搭配意大利原料的新鲜披萨"></figure><div><p class="lux-chef-advice-label">厨师建议 · 专注餐饮</p><span>02 / 披萨</span><h3>好面团需要时间，而不是更多配料</h3><p>从适合长时间发酵的意大利面粉开始，控制含水量与温度。LuxurEat（露意膳）甄选的专业原料，帮助厨师与家庭烘焙者获得轻盈饼边、均匀气孔和自然麦香。</p></div></article>
        <article class="lux-chef-advice-slide" data-chef-slide hidden><figure><img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/chef-gelato-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/chef-gelato.webp'); ?> 1350w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/chef-gelato-720.webp?v=20261203-caviar-height-loading15'); ?>" width="1350" height="1800" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/chef-gelato.webp'); ?>" alt="罗马街头的意式手工冰淇淋"></figure><div><p class="lux-chef-advice-label">厨师建议 · 专注餐饮</p><span>03 / 意式手工冰淇淋</span><h3>呈现食材本味</h3><p>真实原料不应被过多糖分掩盖。以稳定可靠的高品质原料建立配方，才能呈现意式手工冰淇淋细腻、低甜且有层次的风味。</p></div></article>
      </div>
      <button type="button" class="lux-chef-side-nav is-prev" data-chef-prev aria-label="上一条厨师建议"><svg class="lux-lucide" aria-hidden="true" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg></button><button type="button" class="lux-chef-side-nav is-next" data-chef-next aria-label="下一条厨师建议"><svg class="lux-lucide" aria-hidden="true" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg></button>
    </section>

    <section class="lux-new-media-mosaic" id="new-media-mosaic" aria-label="披萨、意式手工冰淇淋与橄榄油影像集">
      <video data-lux-autoplay muted loop playsinline preload="none" aria-label="披萨制作视频"><source data-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/editorial-mosaic/mosaic-pizza-video-01.mp4'); ?>" type="video/mp4"></video>
      <video data-lux-autoplay muted loop playsinline preload="none" aria-label="披萨制作视频"><source data-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/editorial-mosaic/mosaic-pizza-video-02.mp4'); ?>" type="video/mp4"></video>
      <img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/editorial-mosaic/mosaic-pizza-oven-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/editorial-mosaic/mosaic-pizza-oven.webp'); ?> 1280w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/editorial-mosaic/mosaic-pizza-oven-720.webp?v=20261203-caviar-height-loading15'); ?>" width="1280" height="1600" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/editorial-mosaic/mosaic-pizza-oven.webp'); ?>" alt="柴火烤炉中的披萨">
      <img width="1600" height="900" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/editorial-mosaic/mosaic-pizza-prep.webp'); ?>" alt="披萨制作与橄榄油调味">
      <img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/editorial-mosaic/mosaic-gelato-cup-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/editorial-mosaic/mosaic-gelato-cup.webp'); ?> 1920w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/editorial-mosaic/mosaic-gelato-cup-720.webp?v=20261203-caviar-height-loading15'); ?>" width="1920" height="1280" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/editorial-mosaic/mosaic-gelato-cup.webp'); ?>" alt="玻璃杯中的意式手工冰淇淋">
      <img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/editorial-mosaic/mosaic-olive-grove-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/editorial-mosaic/mosaic-olive-grove.webp'); ?> 1920w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/editorial-mosaic/mosaic-olive-grove-720.webp?v=20261203-caviar-height-loading15'); ?>" width="1920" height="1080" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/editorial-mosaic/mosaic-olive-grove.webp'); ?>" alt="枝头的新鲜橄榄">
      <img width="1920" height="1280" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/editorial-mosaic/mosaic-gelato-cone.webp'); ?>" alt="手持意式手工冰淇淋甜筒">
      <img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/editorial-mosaic/mosaic-olive-salad-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/editorial-mosaic/mosaic-olive-salad.webp'); ?> 1920w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/editorial-mosaic/mosaic-olive-salad-720.webp?v=20261203-caviar-height-loading15'); ?>" width="1920" height="1280" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/editorial-mosaic/mosaic-olive-salad.webp'); ?>" alt="以橄榄油调味的沙拉">
    </section>

    <section class="lux-new-features"><header><p>professionalism and perseverance</p><h2>我们的特色</h2><span>从意大利产区到中国餐桌，我们以严格甄选、专业应用与长期供应能力，守护每一批原料的真实风味。</span></header><div>
      <article><img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/feature-origin-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/feature-origin.webp'); ?> 1200w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/feature-origin-720.webp?v=20261203-caviar-height-loading15'); ?>" width="1200" height="1800" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/feature-origin.webp'); ?>" alt="品质检验与产地甄选"><div><strong>产区与品质甄选</strong><span>核查产地、品种、生产工艺与批次表现，为橄榄油及核心原料建立清晰的品质基础。</span></div></article>
      <article><img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/feature-foodservice-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/feature-foodservice.webp'); ?> 1800w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/feature-foodservice-720.webp?v=20261203-caviar-height-loading15'); ?>" width="1800" height="1200" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/feature-foodservice.webp'); ?>" alt="厨师在专业厨房工作"><div><strong>专业餐饮应用</strong><span>围绕面粉、发酵、烘焙与配方进行实际应用，让高品质原料在厨房里稳定发挥。</span></div></article>
      <article><img srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/feature-supply-720.webp?v=20261203-caviar-height-loading15'); ?> 720w, <?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/feature-supply.webp'); ?> 1200w" sizes="auto, 100vw" data-lux-mobile-src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/feature-supply-720.webp?v=20261203-caviar-height-loading15'); ?>" width="1200" height="1800" loading="lazy" decoding="async" src="<?php echo esc_url(get_template_directory_uri() . '/assets/media/new-arrivals/feature-supply.webp'); ?>" alt="仓储供应与库存管理"><div><strong>稳定供应与风味传承</strong><span>重视生产线、储运与长期合作，让正宗意大利风味持续、可靠地抵达中国市场。</span></div></article>
    </div></section>
  </section>
</main>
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









<!-- lux:scripts:end -->
<?php wp_footer(); ?>
</body>
</html>
