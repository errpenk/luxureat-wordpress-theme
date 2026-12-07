<!DOCTYPE html>

<html class="dark lux-home-root" lang="zh-CN"><head><meta charset="utf-8"/><meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<!-- lux:seo:start -->
<title><?php echo esc_html(luxureat_static_seo_value('title')); ?></title>
<meta name="description" content="<?php echo esc_attr(luxureat_static_seo_value('description')); ?>">
<!-- lux:seo:end -->

<!-- lux:fonts:start -->
<link rel="preload" href="<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/KingHwaOldSong-hero-critical.woff2?v=20261205-soy-seo-performance2-home-font5'); ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/LuxurEatZhiSong-hero-critical.woff2?v=20261205-soy-seo-performance2-home-font5'); ?>" as="font" type="font/woff2" crossorigin>
<style data-lux-critical-fonts>@font-face{font-family:"KingHwa Hero Critical";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/KingHwaOldSong-hero-critical.woff2?v=20261205-soy-seo-performance2-home-font5'); ?>") format("woff2");font-weight:700;font-style:normal;font-display:swap}@font-face{font-family:"KingHwa Page Critical";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/KingHwaOldSong-home-critical.woff2?v=20261205-soy-seo-performance2-home-font5'); ?>") format("woff2");font-weight:700;font-style:normal;font-display:swap}@font-face{font-family:"KingHwa Old Song Site";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/KingHwaOldSong-home-complete.woff2?v=20261205-soy-seo-performance2-home-font7'); ?>") format("woff2");font-weight:700;font-style:normal;font-display:swap}@font-face{font-family:"KingHwa Home Reader Extra";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/KingHwaOldSong-home-reader-extra.woff2?v=20261205-soy-seo-performance2-home-reader1'); ?>") format("woff2");font-weight:700;font-style:normal;font-display:swap}@font-face{font-family:"ZhiSong Hero Critical";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/LuxurEatZhiSong-hero-critical.woff2?v=20261205-soy-seo-performance2-home-font5'); ?>") format("woff2");font-weight:400;font-style:normal;font-display:swap}@font-face{font-family:"ZhiSong Page Critical";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/LuxurEatZhiSong-hero-critical.woff2?v=20261205-soy-seo-performance2-home-font5'); ?>") format("woff2");font-weight:400;font-style:normal;font-display:swap}@font-face{font-family:"LuxurEat ZhiSong Site";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/LuxurEatZhiSong-home-complete.woff2?v=20261205-soy-seo-performance2-home-font7'); ?>") format("woff2");font-weight:400;font-style:normal;font-display:swap}html[lang^="zh"]{--lux-page-heading:"KingHwa Page Critical","KingHwa Old Song Site","KingHwa Home Reader Extra"!important;--lux-zh-headline:"KingHwa Page Critical","KingHwa Old Song Site","KingHwa Home Reader Extra"!important;--lux-zh-body:"ZhiSong Page Critical","LuxurEat ZhiSong Site"!important}html[lang^="zh"] .lux-home-hero{--lux-zh-headline:"KingHwa Hero Critical","KingHwa Page Critical","KingHwa Old Song Site"}html[lang^="zh"] body :is(.lux-header,.lux-home-hero,.lux-cookie-banner) :is(p,a,span,button){font-family:"ZhiSong Hero Critical","ZhiSong Page Critical","LuxurEat ZhiSong Site"!important}</style>
<!-- lux:fonts:end -->
<!-- lux:home-critical:start -->
<style data-lux-home-critical>/* First viewport of the bilingual homepage while the full stylesheets load. */
*,*::before,*::after{box-sizing:border-box}
html{line-height:1.5;-webkit-text-size-adjust:100%}
body{margin:0;background:#131313;color:#e5e2e1}
html[lang^="zh"] body{font-family:var(--lux-zh-body)}
html[lang^="en"] body{font-family:"Spectral"}
button{font:inherit;cursor:pointer}
a{color:inherit;text-decoration:none}
img,video{display:block;max-width:100%}
[hidden]{display:none!important}
.lux-header{position:fixed;z-index:9999;top:0;left:0;width:100%;min-height:78px;padding:12px clamp(22px,5vw,80px);display:grid;grid-template-columns:auto 1fr auto;gap:24px;align-items:center;background:transparent;color:#e5e2e1;font-family:var(--lux-page-heading)}
.lux-brand{display:inline-flex;align-items:center;width:72px;height:54px}
.lux-brand img{width:64px;height:64px;object-fit:contain;filter:invert(1) brightness(1.35)}
.lux-nav,.lux-actions{display:flex;align-items:center;gap:clamp(10px,1.25vw,22px)}
.lux-nav{justify-content:center}
.lux-actions{justify-content:flex-end}
.lux-nav a,.lux-actions a,.lux-lang{color:#fff;font-size:11px;line-height:1.2;letter-spacing:.2em;text-transform:uppercase;font-weight:600;white-space:nowrap}
.lux-lang{display:inline-flex;align-items:center;gap:7px}
.lux-lang a.active{color:#9df5ec}
.lux-menu{display:none;border:1px solid rgba(233,195,73,.35);background:transparent;color:#e5e2e1;padding:9px 12px;font-size:11px;letter-spacing:.18em;text-transform:uppercase}
.lux-home-hero{position:relative;display:flex;align-items:center;justify-content:center;width:100%;height:auto!important;min-height:90svh;padding-block:clamp(60px,8vh,96px);overflow:hidden;text-align:center}
.lux-home-hero>.absolute{position:absolute;inset:0;z-index:0}
.lux-home-hero .lux-hero-video{width:100%;height:100%;object-fit:cover;object-position:center;filter:grayscale(.28) contrast(1.06) brightness(.78);transform:scale(1.015)}
.lux-hero-video-shade{position:absolute;inset:0;background:linear-gradient(to bottom,rgba(19,19,19,.76),rgba(19,19,19,.34) 42%,rgba(19,19,19,.88)),rgba(0,0,0,.26)}
.lux-home-hero-content{position:relative;z-index:10;top:clamp(20px,3vh,38px);width:100%;max-width:1024px;padding-inline:24px}
.lux-home-hero-mark{width:clamp(82px,8vw,112px);height:auto;margin:0 auto 22px;filter:invert(1);opacity:.88}
.lux-hero-kicker{display:block;margin-bottom:24px;color:#9df5ec;font-size:14px;line-height:20px;letter-spacing:4.2px;text-transform:uppercase}
.lux-home-hero h1{margin:0 0 32px;font-family:var(--lux-zh-headline,var(--lux-page-heading));font-size:clamp(64px,8.4vw,120px);font-weight:700;line-height:.92}
.lux-home-hero h1 .lux-hero-brand-name{display:block;margin-bottom:18px;color:#fff;font-family:var(--lux-en-body);font-size:clamp(16px,1.5vw,20px);font-weight:500;letter-spacing:.08em;line-height:1.3}
.lux-home-hero h1 .text-secondary{color:#9df5ec}
.lux-hero-support{max-width:672px;margin:0 auto 36px;color:#fff;font-family:var(--lux-zh-body,var(--lux-en-body));font-size:18px;line-height:1.5;font-weight:700}
.lux-home-hero-actions{display:flex;align-items:center;justify-content:center;gap:40px}
.lux-home-hero-action{display:block;min-height:44px;padding:10px 0 8px!important;border:0;border-bottom:1px solid currentColor;background:transparent;color:#9df5ec;font-family:var(--lux-page-heading);font-size:18px!important;line-height:27px;letter-spacing:.3em;text-transform:uppercase}
html[lang^="en"] .lux-home-hero h1{font-family:"Nyght Serif";font-size:clamp(56px,7vw,96px);font-weight:300;line-height:1.05;letter-spacing:-.035em}
html[lang^="en"] .lux-hero-support{font-family:"Spectral";font-weight:400;line-height:1.65}
@media(min-width:1280px) and (max-width:1550px){.lux-header{padding-inline:clamp(16px,1.8vw,28px);gap:clamp(10px,1vw,16px)}.lux-brand{width:58px}.lux-nav,.lux-actions{gap:clamp(5px,.5vw,8px)}.lux-nav a,.lux-lang{font-size:10px;letter-spacing:.06em}html[lang^="en"] .lux-nav{gap:clamp(6px,.55vw,10px)}}
@media(max-width:1279px){.lux-header{grid-template-columns:auto 1fr}.lux-nav{grid-column:1/-1;display:none}.lux-menu{display:inline-flex}}
@media(max-width:720px){.lux-header{padding-inline:18px}.lux-brand{width:58px}.lux-brand img{width:54px;height:54px}.lux-menu{width:72px;height:38px;align-items:center;justify-content:center;padding:0;font-size:12px;font-weight:700}.lux-home-hero{min-height:100svh;padding-block:32px}.lux-home-hero-content{top:0}.lux-home-hero-actions{flex-direction:row!important;align-items:stretch;gap:12px!important;flex-wrap:wrap}.lux-home-hero-action{flex:0 0 auto!important;width:auto!important}}

/* Keep below-the-fold layout deferred while full stylesheets load. */
.lux-home-page > :is(section, aside, footer){content-visibility:auto;contain-intrinsic-size:auto 900px}
.lux-home-page > .lux-home-partnership-continuum{contain-intrinsic-size:auto 1800px}
.lux-hero-kicker{display:none!important}
</style>
<!-- lux:home-critical:end -->
<link rel="stylesheet" href="<?php echo esc_url(get_template_directory_uri() . '/assets/css/tailwind-home.css?v=20261205-soy-seo-performance2'); ?>">
<style>
    .fade-in-up {
        animation: fadeInUp 1s ease-out forwards;
    }
    @keyframes fadeInUp {
        from { transform: translateY(20px); }
        to { transform: translateY(0); }
    }
    .img-reveal {
        transition: transform 1.2s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .group:hover .img-reveal {
        transform: scale(1.05);
    }
</style>


<link rel="stylesheet" href="<?php echo esc_url(get_template_directory_uri() . '/assets/css/home-watermarks-lock.css?v=20261205-soy-seo-performance2'); ?>">
<link rel="stylesheet" href="<?php echo esc_url(get_template_directory_uri() . '/assets/css/newsletter.css?v=20261205-soy-seo-performance2'); ?>">
<link rel="stylesheet" href="<?php echo esc_url(get_template_directory_uri() . '/assets/css/home-editorial.css?v=20261205-soy-seo-performance2-ugolini20-topic-layout7-partnership3-marquee7'); ?>">
<link rel="icon" type="image/png" href="<?php echo esc_url(luxureat_shared_logo_url('zh')); ?>">
<link rel="ard" href="https://luxureat.cn/.well-known/ard.json">
<?php wp_head(); ?>
</head>
<body class="lux-home-page antialiased bg-background text-on-background selection:bg-primary selection:text-on-primary">
<!-- lux:header:start -->
<header class="lux-header">
  <a class="lux-brand" href="<?php echo esc_url(luxureat_static_url('zh', '')); ?>"><?php echo luxureat_shared_html('header-logo', 'zh'); ?></a>
  <nav class="lux-nav" aria-label="navigation"><a class="active" href="<?php echo esc_url(luxureat_static_url('zh', '')); ?>">首页</a><a href="<?php echo esc_url(luxureat_static_url('zh/about-us', '')); ?>">关于我们</a><a href="<?php echo esc_url(luxureat_static_url('zh/product', '')); ?>">我们的产品</a><a href="<?php echo esc_url(luxureat_static_url('zh/recipe', '')); ?>">食谱艺术</a><a href="<?php echo esc_url(luxureat_static_url('zh/brand', '')); ?>">品牌新闻</a><a href="<?php echo esc_url(luxureat_static_url('zh/gallery', '')); ?>">企业画廊</a><a href="<?php echo esc_url(luxureat_static_url('zh/blog', '')); ?>">知识博客</a><a href="<?php echo esc_url(luxureat_static_url('zh/certification', '')); ?>">品质认证</a><a href="<?php echo esc_url(luxureat_static_url('zh/china-market-insights', '')); ?>">中国市场</a><a href="<?php echo esc_url(luxureat_static_url('zh/import-export-services', '')); ?>">中国服务</a><a href="<?php echo esc_url(luxureat_static_url('zh/cooperation', '')); ?>">商务合作</a><a href="<?php echo esc_url(luxureat_static_url('zh/contact', '')); ?>">联系我们</a></nav>
  <div class="lux-actions">
    <button class="lux-icon-action lux-global-search-trigger" type="button" data-global-search-open aria-label="全站搜索" aria-haspopup="dialog"><svg class="lux-lucide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg></button>
    <span class="lux-lang"><a class="active" href="<?php echo esc_url(luxureat_language_url('zh')); ?>">ZH</a><span>/</span><a href="<?php echo esc_url(luxureat_language_url('en')); ?>">EN</a></span>
    <button class="lux-menu" type="button" data-open="关闭" data-closed="菜单" aria-expanded="false">菜单</button>
  </div>
</header>
<!-- lux:header:end -->

<!-- lux:footer:start -->
<?php echo luxureat_shared_html('newsletter', 'zh'); ?>
<footer class="lux-footer">
  <div class="lux-footer-grid">
    <div class="lux-footer-brand"><?php echo luxureat_shared_html('footer-brand', 'zh'); ?><div class="lux-footer-legal"><button type="button" class="lux-with-icon" data-footer-modal="privacy"><svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.68 0C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.5 3.8 17 5 19 5a1 1 0 0 1 1 1z"></path></svg>隐私政策</button><button type="button" class="lux-with-icon" data-footer-modal="cookie"><svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5"></path><circle cx="8.5" cy="8.5" r=".5" fill="currentColor"></circle><circle cx="9" cy="15" r=".5" fill="currentColor"></circle><circle cx="15" cy="13" r=".5" fill="currentColor"></circle></svg>Cookie政策</button><button type="button" class="lux-with-icon" data-footer-modal="terms"><svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path><path d="M14 2v4a2 2 0 0 0 2 2h4"></path><path d="M10 9H8"></path><path d="M16 13H8"></path><path d="M16 17H8"></path></svg>销售条款</button><button type="button" class="lux-with-icon" data-footer-modal="shipping"><svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path><path d="M15 18H9"></path><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path><circle cx="17" cy="18" r="2"></circle><circle cx="7" cy="18" r="2"></circle></svg>配送说明</button></div></div>
    <nav><a href="<?php echo esc_url(luxureat_static_url('zh', '')); ?>" aria-current="page">首页</a><a href="<?php echo esc_url(luxureat_static_url('zh/about-us', '')); ?>">关于我们</a><a href="<?php echo esc_url(luxureat_static_url('zh/product', '')); ?>">我们的产品</a><a href="<?php echo esc_url(luxureat_static_url('zh/recipe', '')); ?>">食谱艺术</a><a href="<?php echo esc_url(luxureat_static_url('zh/brand', '')); ?>">品牌新闻</a><a href="<?php echo esc_url(luxureat_static_url('zh/gallery', '')); ?>">企业画廊</a><a href="<?php echo esc_url(luxureat_static_url('zh/blog', '')); ?>">知识博客</a><a href="<?php echo esc_url(luxureat_static_url('zh/certification', '')); ?>">品质认证</a><a href="<?php echo esc_url(luxureat_static_url('zh/china-market-insights', '')); ?>">中国市场</a><a href="<?php echo esc_url(luxureat_static_url('zh/import-export-services', '')); ?>">中国服务</a><a href="<?php echo esc_url(luxureat_static_url('zh/cooperation', '')); ?>">商务合作</a><a href="<?php echo esc_url(luxureat_static_url('zh/contact', '')); ?>">联系我们</a></nav>
    <?php echo luxureat_shared_html('footer-social', 'zh'); ?>
    <?php echo luxureat_shared_html('footer-contact', 'zh'); ?>
  </div>
  <?php echo luxureat_shared_html('footer-bottom', 'zh'); ?>
</footer>
<!-- lux:footer:end -->
<?php if(class_exists("baiduseo_seo")){echo baiduseo_seo::baiduseo_friends_hh("681729343d0d5902cf9f70b4bc97feef");}?>
<!-- lux:scripts:start -->







<script type="application/json" data-lux-deferred-scripts></script>
<!-- lux:scripts:end --><?php wp_footer(); ?>
</body></html>
