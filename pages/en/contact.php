<!DOCTYPE html><html class="dark" lang="en" style=""><head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<!-- lux:seo:start -->
<title><?php echo esc_html(luxureat_static_seo_value('title')); ?></title>
<meta name="description" content="<?php echo esc_attr(luxureat_static_seo_value('description')); ?>">
<!-- lux:seo:end -->
<!-- lux:fonts:start -->
<link rel="preload" href="<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/NyghtSerif-Regular.woff2?v=20261205-soy-seo-performance2'); ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/Spectral-Regular.woff2?v=20261205-soy-seo-performance2'); ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/MaterialSymbolsOutlined-subset.ttf?v=20261205-soy-seo-performance2'); ?>" as="font" type="font/ttf" crossorigin>
<style data-lux-critical-fonts>@font-face{font-family:"Nyght Serif";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/NyghtSerif-Regular.woff2?v=20261205-soy-seo-performance2'); ?>") format("woff2");font-weight:400;font-style:normal;font-display:swap}@font-face{font-family:"Spectral";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/Spectral-Regular.woff2?v=20261205-soy-seo-performance2'); ?>") format("woff2");font-weight:400;font-style:normal;font-display:swap}@font-face{font-family:"Nyght Serif";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/NyghtSerif-RegularItalic.woff2?v=20261205-soy-seo-performance2'); ?>") format("woff2");font-weight:400;font-style:italic;font-display:swap}@font-face{font-family:"Nyght Serif";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/NyghtSerif-Bold.woff2?v=20261205-soy-seo-performance2'); ?>") format("woff2");font-weight:700;font-style:normal;font-display:swap}@font-face{font-family:"Spectral";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/Spectral-Italic.woff2?v=20261205-soy-seo-performance2'); ?>") format("woff2");font-weight:400;font-style:italic;font-display:swap}@font-face{font-family:"Spectral";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/Spectral-Light.woff2?v=20261205-soy-seo-performance2'); ?>") format("woff2");font-weight:300;font-style:normal;font-display:swap}@font-face{font-family:"Spectral";src:url("<?php echo esc_url(get_template_directory_uri() . '/assets/fonts/Spectral-SemiBold.woff2?v=20261205-soy-seo-performance2'); ?>") format("woff2");font-weight:600;font-style:normal;font-display:swap}</style>
<!-- lux:fonts:end -->
<link rel="stylesheet" href="<?php echo esc_url(get_template_directory_uri() . '/assets/css/tailwind-site.css?v=20261205-soy-seo-performance2'); ?>">
<style>
        body { background-color: #000000; color: #e5e2e1; }
        .glass-panel {
            background: rgba(10, 10, 10, 0.6);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 0.5px solid rgba(255, 255, 255, 0.05);
        }
        .input-minimal {
            background: transparent;
            border: none;
            border-bottom: 0.5px solid rgba(233, 195, 73, 0.3); /* Gold/Secondary tint */
            color: #e5e2e1;
            padding: 12px 0;
            transition: all 0.3s ease;
        }
        .input-minimal:focus {
            outline: none;
            border-bottom-color: #81d8d0; /* Tiffany Blue / Primary Container */
            box-shadow: 0 1px 0 0 #81d8d0;
        }
        .input-label {
            position: absolute;
            top: 12px;
            left: 0;
            pointer-events: none;
            transition: 0.3s ease all;
            color: #889391; /* outline */
        }
        .input-minimal:focus ~ .input-label,
        .input-minimal:not(:placeholder-shown) ~ .input-label {
            top: -20px;
            font-size: 10px;
            color: #81d8d0;
            letter-spacing: 0.1em;
            text-transform: uppercase;
        }

        .btn-outline {
            border: 1px solid #81d8d0;
            color: #81d8d0;
            background: transparent;
            transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
        .btn-outline:hover {
            background: #81d8d0;
            color: #00201e;
        }
    </style>


<link rel="stylesheet" href="<?php echo esc_url(get_template_directory_uri() . '/assets/css/newsletter.css?v=20261205-soy-seo-performance2'); ?>">
<?php if (!has_site_icon()) : ?><link rel="icon" type="image/png" href="<?php echo esc_url(luxureat_shared_logo_url('en')); ?>"><?php endif; ?>
<link rel="ard" href="https://luxureat.cn/.well-known/ard.json">
<?php wp_head(); ?>
</head>
<body class="antialiased min-h-screen flex flex-col selection:bg-primary-container selection:text-on-primary-container">
<!-- lux:header:start -->
<header class="lux-header">
  <a class="lux-brand" href="<?php echo esc_url(luxureat_static_url('en', '')); ?>"><?php echo luxureat_shared_html('header-logo', 'en'); ?></a>
  <nav class="lux-nav" aria-label="navigation"><a href="<?php echo esc_url(luxureat_static_url('en', '')); ?>">Home</a><a href="<?php echo esc_url(luxureat_static_url('en/about-us', '')); ?>">About Us</a><?php echo luxureat_page_navigation_link('en/our-vision'); ?><a href="<?php echo esc_url(luxureat_static_url('en/product', '')); ?>">Our Products</a><a href="<?php echo esc_url(luxureat_static_url('en/recipe', '')); ?>">Recipe Art</a><a href="<?php echo esc_url(luxureat_static_url('en/brand', '')); ?>">Brand News</a><a href="<?php echo esc_url(luxureat_static_url('en/gallery', '')); ?>">Gallery</a><a href="<?php echo esc_url(luxureat_static_url('en/blog', '')); ?>">Blog</a><a href="<?php echo esc_url(luxureat_static_url('en/certification', '')); ?>">Certification</a><a href="<?php echo esc_url(luxureat_static_url('en/china-market-insights', '')); ?>">China Market</a><a href="<?php echo esc_url(luxureat_static_url('en/import-export-services', '')); ?>">China Services</a><a href="<?php echo esc_url(luxureat_static_url('en/cooperation', '')); ?>">Cooperation</a><a class="active" href="<?php echo esc_url(luxureat_static_url('en/contact', '')); ?>">Contact</a></nav>
  <div class="lux-actions">
    <button class="lux-icon-action lux-global-search-trigger" type="button" data-global-search-open aria-label="Search site" aria-haspopup="dialog"><svg class="lux-lucide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg></button>
    <span class="lux-lang"><a href="<?php echo esc_url(luxureat_language_url('zh')); ?>">ZH</a><span>/</span><a class="active" href="<?php echo esc_url(luxureat_language_url('en')); ?>">EN</a></span>
    <button class="lux-menu" type="button" data-open="Close" data-closed="Menu" aria-expanded="false">Menu</button>
  </div>
</header>
<!-- lux:header:end -->

<!-- lux:footer:start -->
<?php echo luxureat_shared_html('newsletter', 'en'); ?>
<footer class="lux-footer">
  <div class="lux-footer-grid">
    <div class="lux-footer-brand"><?php echo luxureat_shared_html('footer-brand', 'en'); ?><div class="lux-footer-legal"><button type="button" class="lux-with-icon" data-footer-modal="privacy"><svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.68 0C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.5 3.8 17 5 19 5a1 1 0 0 1 1 1z"></path></svg>Privacy Policy</button><button type="button" class="lux-with-icon" data-footer-modal="cookie"><svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5"></path><circle cx="8.5" cy="8.5" r=".5" fill="currentColor"></circle><circle cx="9" cy="15" r=".5" fill="currentColor"></circle><circle cx="15" cy="13" r=".5" fill="currentColor"></circle></svg>Cookie Policy</button><button type="button" class="lux-with-icon" data-footer-modal="terms"><svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path><path d="M14 2v4a2 2 0 0 0 2 2h4"></path><path d="M10 9H8"></path><path d="M16 13H8"></path><path d="M16 17H8"></path></svg>Terms of Sale</button><button type="button" class="lux-with-icon" data-footer-modal="shipping"><svg class="lux-lucide lux-inline-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path><path d="M15 18H9"></path><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path><circle cx="17" cy="18" r="2"></circle><circle cx="7" cy="18" r="2"></circle></svg>Shipping</button></div></div>
    <nav><a href="<?php echo esc_url(luxureat_static_url('en', '')); ?>">Home</a><a href="<?php echo esc_url(luxureat_static_url('en/about-us', '')); ?>">About Us</a><?php echo luxureat_page_navigation_link('en/our-vision'); ?><a href="<?php echo esc_url(luxureat_static_url('en/product', '')); ?>">Our Products</a><?php echo luxureat_page_navigation_link('en/new'); ?><a href="<?php echo esc_url(luxureat_static_url('en/recipe', '')); ?>">Recipe Art</a><a href="<?php echo esc_url(luxureat_static_url('en/brand', '')); ?>">Brand News</a><a href="<?php echo esc_url(luxureat_static_url('en/gallery', '')); ?>">Gallery</a><a href="<?php echo esc_url(luxureat_static_url('en/blog', '')); ?>">Blog</a><a href="<?php echo esc_url(luxureat_static_url('en/certification', '')); ?>">Certification</a><a href="<?php echo esc_url(luxureat_static_url('en/china-market-insights', '')); ?>">China Market</a><a href="<?php echo esc_url(luxureat_static_url('en/import-export-services', '')); ?>">China Services</a><a href="<?php echo esc_url(luxureat_static_url('en/cooperation', '')); ?>">Cooperation</a><a href="<?php echo esc_url(luxureat_static_url('en/contact', '')); ?>" aria-current="page">Contact</a></nav>
    <?php echo luxureat_shared_html('footer-social', 'en'); ?>
    <?php echo luxureat_shared_html('footer-contact', 'en'); ?>
  </div>
  <?php echo luxureat_shared_html('footer-bottom', 'en'); ?>
</footer>
<!-- lux:footer:end -->
<!-- lux:scripts:start -->







<!-- lux:scripts:end --><?php wp_footer(); ?>
</body></html>
