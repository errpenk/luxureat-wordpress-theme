<?php
if (!defined('ABSPATH')) {
    exit;
}

function luxureat_prepare_origin_upload_images($content) {
    return preg_replace('~https?://i[0-9]+\.wp\.com/luxureat\.cn/wp-content/uploads/~', 'https://luxureat.cn/wp-content/uploads/', $content);
}
luxureat_preparation_filter('the_content', 'luxureat_prepare_origin_upload_images', PHP_INT_MAX);

function luxureat_prepare_cms_responsive_images($content) {
    $tags = new WP_HTML_Tag_Processor(luxureat_prepare_origin_upload_images($content));
    while ($tags->next_tag('IMG')) {
        $src = $tags->get_attribute('src');
        if (!is_string($src) || strpos($src, home_url('/wp-content/uploads/')) !== 0) continue;
        $id = attachment_url_to_postid(strtok($src, '?'));
        if (!$id) continue;
        $meta = wp_get_attachment_metadata($id);
        if (!$meta || empty($meta['width']) || empty($meta['height'])) continue;
        if (!$tags->get_attribute('width')) $tags->set_attribute('width', $meta['width']);
        if (!$tags->get_attribute('height')) $tags->set_attribute('height', $meta['height']);
        if (!$tags->get_attribute('srcset')) {
            $srcset = wp_get_attachment_image_srcset($id, 'full', $meta);
            if ($srcset) {
                $tags->set_attribute('srcset', $srcset);
                $tags->set_attribute('sizes', '(max-width: 767px) 100vw, 960px');
            }
        }
        if ($tags->get_attribute('alt') === null) $tags->set_attribute('alt', get_post_meta($id, '_wp_attachment_image_alt', true));
        if (!$tags->get_attribute('loading')) $tags->set_attribute('loading', 'lazy');
        if ($tags->get_attribute('loading') === 'lazy' && $tags->get_attribute('srcset')) {
            $sizes = $tags->get_attribute('sizes') ?: '100vw';
            if (strpos($sizes, 'auto') !== 0) $tags->set_attribute('sizes', 'auto, ' . $sizes);
        }
        $tags->set_attribute('decoding', 'async');
    }
    return $tags->get_updated_html();
}
luxureat_preparation_filter('the_content', 'luxureat_prepare_cms_responsive_images', PHP_INT_MAX);
require_once __DIR__ . '/page-migration.php';
require_once __DIR__ . '/news-migration.php';
require_once __DIR__ . '/catalog-sync.php';
require_once __DIR__ . '/content-seed.php';
require_once __DIR__ . '/content-runtime.php';
require_once __DIR__ . '/product-detail.php';
require_once __DIR__ . '/product-editor.php';
require_once __DIR__ . '/recipe-runtime.php';
require_once __DIR__ . '/recipe-editor.php';
require_once __DIR__ . '/event-runtime.php';
require_once __DIR__ . '/event-editor.php';
require_once __DIR__ . '/story-runtime.php';
require_once __DIR__ . '/story-editor.php';
require_once __DIR__ . '/page-media.php';
require_once __DIR__ . '/page-background.php';
require_once __DIR__ . '/shared-content.php';
require_once __DIR__ . '/collection-pages.php';
require_once __DIR__ . '/native-seo.php';
luxureat_preparation_ignore_hook('after_setup_theme', function () { add_theme_support('post-thumbnails'); });
require_once __DIR__ . '/public-content.php';
require_once __DIR__ . '/editorial-maintenance.php';

function luxureat_prepare_static_routes() {
    $routes = require get_template_directory() . '/routes.php';
    return is_array($routes) ? $routes : array();
}

function luxureat_prepare_cms_posts($kind) {
    static $cache = array();
    if (isset($cache[$kind])) return $cache[$kind];
    $posts = get_posts(array(
        'post_type' => 'post', 'post_status' => 'publish',
        'numberposts' => -1, 'has_password' => false, 'meta_key' => '_luxureat_kind', 'meta_value' => $kind,
    ));
    $result = array();
    foreach ($posts as $post) {
        $source_id = get_post_meta($post->ID, '_luxureat_source_id', true);
        if (!$source_id) continue;
        $result[$source_id . ':' . get_post_meta($post->ID, '_luxureat_lang', true)] = $post;
    }
    return $cache[$kind] = $result;
}

function luxureat_prepare_cms_post($source_id, $lang, $kind) {
    static $cache = array();
    if (!isset($cache[$kind])) $cache[$kind] = luxureat_prepare_cms_posts($kind);
    return isset($cache[$kind][$source_id . ':' . $lang]) ? $cache[$kind][$source_id . ':' . $lang] : null;
}

function luxureat_prepare_cms_payload($kind, $language = '') {
    $result = array();
    foreach (luxureat_prepare_cms_posts($kind) as $post) {
        $id = get_post_meta($post->ID, '_luxureat_source_id', true);
        $lang = get_post_meta($post->ID, '_luxureat_lang', true);
        if ($language !== '' && $lang !== $language) continue;
        $image = get_the_post_thumbnail_url($post->ID, 'medium_large');
        $record = array(
            'title' => html_entity_decode(get_the_title($post), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'intro' => html_entity_decode(get_the_excerpt($post), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'image' => $image ? luxureat_prepare_origin_upload_images($image) : '',
        );
        if ($kind !== 'blog') {
            $record['cmsHtml'] = apply_filters('the_content', $post->post_content);
        }
        if ($kind === 'blog') $record['date'] = get_the_date('Y-m-d H:i:s', $post);
        if ($kind === 'news') $record['date'] = get_the_date('Y-m-d', $post);
        if ($kind === 'news') $record['category'] = get_post_meta($post->ID, '_luxureat_news_category', true);
        if ($kind === 'gallery') {
            $video_id = (int) get_post_meta($post->ID, '_luxureat_video_attachment_id', true);
            $video_url = $video_id ? wp_get_attachment_url($video_id) : '';
            if (preg_match('/<video\b[^>]*\bsrc=["\']([^"\']+)/i', $post->post_content, $video_match)) {
                $video_url = esc_url_raw(html_entity_decode($video_match[1], ENT_QUOTES));
            }
            $record['src'] = $video_url ? $video_url : '';
            $poster_url = $record['image'];
            if (preg_match('/<video\b[^>]*\bposter=["\']([^"\']+)/i', $post->post_content, $poster_match)) {
                $poster_url = esc_url_raw(html_entity_decode($poster_match[1], ENT_QUOTES));
            }
            $record['poster'] = $poster_url;
            $record['eventId'] = get_post_meta($post->ID, '_luxureat_event_id', true);
            $record['date'] = get_post_meta($post->ID, '_luxureat_date', true);
            $record['lang'] = $lang;
        }
        $result[$id . ':' . $lang] = $record;
    }
    return $result;
}

function luxureat_prepare_cms_detail($source_id, $lang, $kind) {
    $post = luxureat_prepare_cms_post($source_id, $lang, $kind);
    if (!$post) return false;
    if ($kind === 'news') {
        $image = get_the_post_thumbnail_url($post->ID, 'full');
        $title = get_the_title($post);
        $parent_url = luxureat_prepare_static_url($lang . '/brand');
        $category = get_post_meta($post->ID, '_luxureat_news_category', true);
        echo '<main class="lux-article-page"><nav class="lux-breadcrumb"><a href="' . esc_url($parent_url) . '">' . esc_html($lang === 'zh' ? '品牌新闻' : 'Brand News') . '</a><span> / </span><span>' . esc_html($title) . '</span></nav><article class="lux-brand-news-reader lux-brand-news-seo-page">';
        if ($image) echo '<figure class="lux-brand-news-hero">' . luxureat_prepare_origin_upload_images(wp_get_attachment_image(get_post_thumbnail_id($post->ID), 'large', false, array('alt' => $title, 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async', 'sizes' => '(max-width: 760px) 100vw, 1100px'))) . '</figure>';
        echo '<div class="lux-brand-news-sheet"><header><p class="lux-brand-news-meta"><span>' . esc_html(get_the_date($lang === 'zh' ? 'Y年n月j日' : 'F j, Y', $post)) . '</span><span>' . esc_html($category) . '</span><span>LuxurEat</span></p><h1 id="lux-reader-title">' . esc_html($title) . '</h1><p class="lux-brand-news-intro">' . esc_html(get_the_excerpt($post)) . '</p></header><div class="lux-brand-news-copy lux-cms-prose">' . luxureat_prepare_origin_upload_images(apply_filters('the_content', $post->post_content)) . '</div></div></article></main>';
        return true;
    }
    $title = get_the_title($post);
    $image = get_the_post_thumbnail_url($post->ID, 'full');
    $parent = $kind === 'recipe' ? ($lang === 'zh' ? '食谱艺术' : 'Recipes') : ($lang === 'zh' ? '知识博客' : 'Knowledge Blog');
    $parent_url = luxureat_prepare_static_url($lang . '/' . ($kind === 'recipe' ? 'recipe' : 'blog'));
    echo '<main class="lux-article-page"><nav class="lux-breadcrumb"><a href="' . esc_url($parent_url) . '">' . esc_html($parent) . '</a><span> / </span><span>' . esc_html($title) . '</span></nav>';
    echo '<article class="lux-reader-layout lux-academy-reader"><section class="lux-reader-hero"><div class="lux-reader-hero-copy"><h1 id="lux-reader-title">' . esc_html($title) . '</h1><p class="lux-reader-summary">' . esc_html(get_the_excerpt($post)) . '</p></div>';
    if ($image) echo '<figure class="lux-reader-cover">' . luxureat_prepare_origin_upload_images(wp_get_attachment_image(get_post_thumbnail_id($post->ID), 'large', false, array('loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async', 'sizes' => '(max-width: 708px) calc(100vw - 28px), (max-width: 840px) 680px, (max-width: 1220px) calc(42.5vw - 34px), 485px'))) . '</figure>';
    $content = luxureat_prepare_origin_upload_images(apply_filters('the_content', $post->post_content));
    if ($kind === 'recipe') $content = luxureat_prepare_cms_recipe_content($content, $source_id, $image);
    echo '</section><section class="lux-reader-content"><aside class="lux-reader-aside"><a href="' . esc_url($parent_url) . '">' . esc_html($lang === 'zh' ? '返回' . $parent : 'Back to ' . $parent) . '</a></aside><div class="lux-reader-copy lux-cms-prose">' . $content . '</div></section></article></main>';
    return true;
}

function luxureat_prepare_static_aliases() {
    return array(
        'index.html' => 'zh',
        'zh/index.html' => 'zh',
        'en/index.html' => 'en',
        'zh/about-us' => 'zh/about-us',
        'zh/about-us.html' => 'zh/about-us',
        'zh/product' => 'zh/product',
        'zh/product.html' => 'zh/product',
        'zh/recipe' => 'zh/recipe',
        'zh/recipe.html' => 'zh/recipe',
        'zh/brand' => 'zh/brand',
        'zh/brand.html' => 'zh/brand',
        'zh/gallery' => 'zh/gallery',
        'zh/gallery.html' => 'zh/gallery',
        'zh/blog' => 'zh/blog',
        'zh/blog.html' => 'zh/blog',
        'zh/new' => 'zh/new',
        'zh/new.html' => 'zh/new',
        'zh/cooperation' => 'zh/cooperation',
        'zh/cooperation.html' => 'zh/cooperation',
        'zh/certification' => 'zh/certification',
        'zh/certification.html' => 'zh/certification',
        'zh/china-market-insights' => 'zh/china-market-insights',
        'zh/china-market-insights.html' => 'zh/china-market-insights',
        'zh/import-export-services' => 'zh/import-export-services',
        'zh/import-export-services.html' => 'zh/import-export-services',
        'zh/contact' => 'zh/contact',
        'zh/contact.html' => 'zh/contact',
        'en/about-us.html' => 'en/about-us',
        'en/product.html' => 'en/product',
        'en/recipe.html' => 'en/recipe',
        'en/brand.html' => 'en/brand',
        'en/gallery.html' => 'en/gallery',
        'en/blog.html' => 'en/blog',
        'en/cooperation.html' => 'en/cooperation',
        'en/certification.html' => 'en/certification',
        'en/contact.html' => 'en/contact',
        'about-us' => 'zh/about-us',
        'about-us.html' => 'zh/about-us',
        'journal' => 'zh/about-us',
        'journal.html' => 'zh/about-us',
        'product' => 'zh/product',
        'product.html' => 'zh/product',
        'caviar' => 'zh/product',
        'caviar.html' => 'zh/product',
        'recipe' => 'zh/recipe',
        'recipe.html' => 'zh/recipe',
        'rituals' => 'zh/recipe',
        'rituals.html' => 'zh/recipe',
        'brand' => 'zh/brand',
        'brand.html' => 'zh/brand',
        'gallery' => 'zh/gallery',
        'gallery.html' => 'zh/gallery',
        'news' => 'zh/brand',
        'news.html' => 'zh/brand',
        'blog' => 'zh/blog',
        'blog.html' => 'zh/blog',
        'new' => 'zh/new',
        'new.html' => 'zh/new',
        'cooperation' => 'zh/cooperation',
        'cooperation.html' => 'zh/cooperation',
        'gifting' => 'zh/cooperation',
        'gifting.html' => 'zh/cooperation',
        'china-market-insights' => 'zh/china-market-insights',
        'china-market-insights.html' => 'zh/china-market-insights',
        'import-export-services' => 'zh/import-export-services',
        'import-export-services.html' => 'zh/import-export-services',
        'certification' => 'zh/certification',
        'certification.html' => 'zh/certification',
        'contact' => 'zh/contact',
        'contact.html' => 'zh/contact',
        'en/journal' => 'en/about-us',
        'en/journal.html' => 'en/about-us',
        'en/products' => 'en/product',
        'en/products.html' => 'en/product',
        'en/caviar' => 'en/product',
        'en/caviar.html' => 'en/product',
        'en/rituals' => 'en/recipe',
        'en/rituals.html' => 'en/recipe',
        'en/news' => 'en/brand',
        'en/news.html' => 'en/brand',
        'en/new.html' => 'en/new',
        'en/gifting' => 'en/cooperation',
        'en/gifting.html' => 'en/cooperation',
        'en/private' => 'en/cooperation',
        'en/private.html' => 'en/cooperation',
        'en/china-market-insights.html' => 'en/china-market-insights',
        'en/import-export-services.html' => 'en/import-export-services',
        'private-selection' => 'en/cooperation',
        'private-selection.html' => 'en/cooperation',
        'product-imperial-beluga' => 'zh/product',
        'product-imperial-beluga.html' => 'zh/product',
        'trufflelixir-where-truffle-meets-the-world-of-sweets' => 'en/news/truffelixir-sweet-world',
    );
}

function luxureat_prepare_static_normalize_path($path) {
    $path = is_string($path) ? $path : '';
    $path = trim($path);
    $path = trim($path, '/');
    $path = preg_replace('#/+#', '/', $path);
    return $path ? $path : '';
}

function luxureat_prepare_static_pretty_paths() {
    return array(
        'zh' => '/',
        'zh/product' => '/product/',
        'zh/recipe' => '/recipe/',
        'zh/about-us' => '/about-us/',
        'zh/brand' => '/brand/',
        'zh/gallery' => '/gallery/',
        'zh/blog' => '/blog/',
        'zh/new' => '/new/',
        'zh/cooperation' => '/cooperation/',
        'zh/certification' => '/certification/',
        'zh/china-market-insights' => '/china-market-insights/',
        'zh/import-export-services' => '/import-export-services/',
        'zh/contact' => '/contact/',
        'en' => '/en/',
        'en/product' => '/en/product/',
        'en/recipe' => '/en/recipe/',
        'en/about-us' => '/en/about-us/',
        'en/brand' => '/en/brand/',
        'en/gallery' => '/en/gallery/',
        'en/blog' => '/en/blog/',
        'en/new' => '/en/new/',
        'en/cooperation' => '/en/cooperation/',
        'en/certification' => '/en/certification/',
        'en/china-market-insights' => '/en/china-market-insights/',
        'en/import-export-services' => '/en/import-export-services/',
        'en/contact' => '/en/contact/',
    );
}

function luxureat_prepare_static_url($path = 'zh', $suffix = '') {
    $path = luxureat_prepare_static_normalize_path($path);
    $suffix = is_string($suffix) ? $suffix : '';
    $pretty_paths = luxureat_prepare_static_pretty_paths();
    $home = untrailingslashit((string) get_option('home'));

    $route = isset($pretty_paths[$path])
        ? $pretty_paths[$path]
        : '/' . $path . '/';
    $url = $home . $route;

    return $url . $suffix;
}

function luxureat_prepare_static_current_path() {
    $query_path = get_query_var('luxureat_path');
    if (is_string($query_path) && $query_path !== '') {
        return luxureat_prepare_static_normalize_path($query_path);
    }

    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/';
    $request_path = parse_url($request_uri, PHP_URL_PATH);
    $home_path = parse_url((string) get_option('home'), PHP_URL_PATH);

    $request_path = is_string($request_path) ? $request_path : '/';
    $home_path = is_string($home_path) ? $home_path : '/';

    if ($home_path !== '/' && strpos($request_path, $home_path) === 0) {
        $request_path = substr($request_path, strlen($home_path));
    }

    return luxureat_prepare_static_normalize_path($request_path);
}

function luxureat_prepare_static_is_allowed_public_query($key, $route) {
    if (strpos($key, 'utm_') === 0 || strpos($key, 'attribute_') === 0) {
        return true;
    }

    if (in_array($key, array('gclid', 'dclid', 'fbclid', 'msclkid', '_gl'), true)) {
        return true;
    }

    return in_array($route, array('zh/product', 'en/product'), true) && $key === 'category';
}

function luxureat_prepare_static_reject_noncanonical_requests() {
    if (
        is_admin()
        || is_user_logged_in()
        || (function_exists('wp_doing_ajax') && wp_doing_ajax())
        || (function_exists('wp_doing_cron') && wp_doing_cron())
    ) {
        return;
    }

    $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
    if (!in_array($method, array('GET', 'HEAD'), true)) {
        return;
    }

    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/';
    $request_path = parse_url($request_uri, PHP_URL_PATH);
    $request_path = luxureat_prepare_static_normalize_path(is_string($request_path) ? $request_path : '');
    $gone_paths = array('product-category/uncategorized');
    $gone = in_array($request_path, $gone_paths, true);

    $route = $request_path === '' ? 'zh' : $request_path;
    $aliases = luxureat_prepare_static_aliases();
    if (isset($aliases[$route])) {
        $route = $aliases[$route];
    }
    $public_route = isset(luxureat_prepare_static_routes()[$route]);

    $raw_query = parse_url($request_uri, PHP_URL_QUERY);
    if (!$gone && $public_route && is_string($raw_query) && $raw_query !== '') {
        $decoded_query = rawurldecode($raw_query);
        $gone = preg_match('/^[A-Za-z]=[0-9]{7,}$/', $decoded_query) === 1
            || preg_match('#^[^=&]+/[^=&]+\.html(?:&.*)?$#i', $decoded_query) === 1;

        if (!$gone) {
            $query = array();
            wp_parse_str($raw_query, $query);
            foreach (array_keys($query) as $key) {
                if (!luxureat_prepare_static_is_allowed_public_query((string) $key, $route)) {
                    $gone = true;
                    break;
                }
            }
        }
    }

    if (!$gone) {
        return;
    }

    // WP Super Cache does not recognize 410 and can replay its cached body as HTTP 200.
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }
    status_header(410);
    nocache_headers();
    header('X-Robots-Tag: noindex, nofollow', true);
    header('Content-Type: text/html; charset=UTF-8');
    if ($method !== 'HEAD') {
        echo '<!doctype html><html><head><meta charset="utf-8"><meta name="robots" content="noindex,nofollow"><title>Gone</title></head><body><h1>410 Gone</h1></body></html>';
    }
    exit;
}
luxureat_preparation_ignore_hook('template_redirect', 'luxureat_prepare_static_reject_noncanonical_requests', -200);

function luxureat_prepare_static_redirect_legacy_aliases() {
    if (is_admin() || (function_exists('wp_doing_ajax') && wp_doing_ajax())) {
        return;
    }

    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/';
    $request_path = parse_url($request_uri, PHP_URL_PATH);
    $request_path = luxureat_prepare_static_normalize_path(is_string($request_path) ? $request_path : '');
    if (preg_match('#^(en/)?events/([a-z0-9-]+)$#', $request_path, $matches) && in_array($matches[2], array('sial-paris-2026', 'roma-bar-show-2026', 'fhc-shanghai-2026', 'cifie-changsha-2026', 'marca-china-2026', 'sial-guangzhou-2026'), true)) {
        $brand_route = empty($matches[1]) ? 'zh/brand' : 'en/brand';
        wp_safe_redirect(luxureat_prepare_static_url($brand_route, '#event-' . rawurlencode($matches[2])), 301);
        exit;
    }
    $aliases = luxureat_prepare_static_aliases();

    if (isset($aliases[$request_path])) {
        $target_path = $aliases[$request_path];
        $pretty_paths = luxureat_prepare_static_pretty_paths();
        $canonical_request_path = isset($pretty_paths[$target_path])
            ? trim($pretty_paths[$target_path], '/')
            : '';
        if ($canonical_request_path === $request_path) {
            return;
        }
        wp_safe_redirect(luxureat_prepare_static_url($target_path), 301);
        exit;
    }
}
luxureat_preparation_ignore_hook('template_redirect', 'luxureat_prepare_static_redirect_legacy_aliases', -150);

function luxureat_prepare_static_disable_consumer_commerce() {
    if (is_admin() || (function_exists('wp_doing_ajax') && wp_doing_ajax())) {
        return;
    }
    $path = luxureat_prepare_static_current_path();
    $is_consumer_page = in_array($path, array('cart', 'checkout', 'my-account', 'en/cart', 'en/checkout', 'en/my-account'), true)
        || (function_exists('is_cart') && is_cart())
        || (function_exists('is_checkout') && is_checkout())
        || (function_exists('is_account_page') && is_account_page());
    if (!$is_consumer_page) {
        return;
    }
    $language = $path === 'en' || strpos($path, 'en/') === 0 ? 'en' : 'zh';
    wp_safe_redirect(luxureat_prepare_static_url($language . '/product'), 301);
    exit;
}
luxureat_preparation_ignore_hook('template_redirect', 'luxureat_prepare_static_disable_consumer_commerce', -50);

function luxureat_prepare_static_publish_root_metadata() {
    if (!is_writable(ABSPATH)) {
        return;
    }

    foreach (array('robots.txt', 'llms.txt', 'sitemap.xml', '.well-known/ard.json') as $filename) {
        $source = get_template_directory() . '/' . $filename;
        $target = trailingslashit(ABSPATH) . $filename;
        if (!is_readable($source)) {
            continue;
        }

        $contents = $filename === 'sitemap.xml' ? luxureat_prepare_seo_sitemap() : file_get_contents($source);
        $target_hash = is_readable($target) ? hash_file('sha256', $target) : false;
        if ($contents === false || (is_string($target_hash) && hash_equals(hash('sha256', $contents), $target_hash))) {
            continue;
        }

        if (strpos($filename, '/') !== false && !is_dir(dirname($target))) {
            wp_mkdir_p(dirname($target));
        }
        $temporary = $target . '.luxureat.tmp';
        if (file_put_contents($temporary, $contents, LOCK_EX) !== false) {
            @chmod($temporary, 0644);
            @rename($temporary, $target);
        }
        if (is_file($temporary)) {
            @unlink($temporary);
        }
    }
}
luxureat_preparation_ignore_hook('after_setup_theme', 'luxureat_prepare_static_publish_root_metadata', 1);

function luxureat_prepare_static_search_metadata_endpoint() {
    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
    $request_path = parse_url($request_uri, PHP_URL_PATH);
    $files = array(
        '/google053137c136af2773.html' => array('google053137c136af2773.html', 'text/html; charset=UTF-8'),
        '/robots.txt' => array('robots.txt', 'text/plain; charset=UTF-8'),
        '/llms.txt' => array('llms.txt', 'text/plain; charset=UTF-8'),
        '/.well-known/ard.json' => array('.well-known/ard.json', 'application/ard+json; charset=UTF-8'),
        '/sitemap.xml' => array('sitemap.xml', 'application/xml; charset=UTF-8'),
        '/catalogues/tin-caviar-brochure.pdf' => array('assets/documents/tin-caviar-brochure.pdf', 'application/pdf'),
        '/catalogues/luxureat-brochure.pdf' => array('assets/documents/luxureat-brochure.pdf', 'application/pdf'),
    );

    if (!isset($files[$request_path])) {
        return;
    }

    if ($request_path === '/sitemap.xml') {
        status_header(200); nocache_headers();
        header('Content-Type: application/xml; charset=UTF-8');
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') echo luxureat_prepare_seo_sitemap();
        exit;
    }
    $file = get_template_directory() . '/' . $files[$request_path][0];
    if (!is_file($file) || !is_readable($file)) {
        return;
    }

    if ($files[$request_path][1] === 'application/pdf') {
        wp_safe_redirect(get_template_directory_uri() . '/' . $files[$request_path][0], 302);
        exit;
    }
    status_header(200);
    header_remove('X-Robots-Tag');
    header_remove('X-Powered-By');
    header_remove('Set-Cookie');
    header_remove('Pragma');
    header_remove('Expires');
    header_remove('Vary');
    header('Content-Type: ' . $files[$request_path][1], true);
    header('Cache-Control: public, max-age=3600, stale-while-revalidate=86400', true);
    header('Expires: ' . gmdate('D, d M Y H:i:s', time() + HOUR_IN_SECONDS) . ' GMT', true);
    header('Vary: Accept-Encoding', true);
    header('X-Content-Type-Options: nosniff', true);
    if (!isset($_SERVER['REQUEST_METHOD']) || strtoupper((string) $_SERVER['REQUEST_METHOD']) !== 'HEAD') {
        readfile($file);
    }
    exit;
}
luxureat_preparation_ignore_hook('init', 'luxureat_prepare_static_search_metadata_endpoint', -100);

function luxureat_prepare_static_search_dates_endpoint() {
    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
    if (parse_url($request_uri, PHP_URL_PATH) !== '/luxureat-search-dates.json') return;
    $dates = array();
    foreach (luxureat_prepare_cms_posts('blog') as $post) {
        $id = get_post_meta($post->ID, '_luxureat_source_id', true);
        if ($id) $dates[$id] = get_the_date('Y-m-d H:i:s', $post);
    }
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: public, max-age=300, stale-while-revalidate=300');
    echo wp_json_encode($dates);
    exit;
}
luxureat_preparation_ignore_hook('init', 'luxureat_prepare_static_search_dates_endpoint', -99);

function luxureat_prepare_sogou_site_verification() {
    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
    if (parse_url($request_uri, PHP_URL_PATH) !== '/sogousiteverification.txt') {
        return;
    }

    $file = get_template_directory() . '/sogousiteverification.txt';
    if (!is_file($file) || !is_readable($file)) {
        return;
    }

    status_header(200);
    nocache_headers();
    header('Content-Type: text/plain; charset=UTF-8');
    readfile($file);
    exit;
}
luxureat_preparation_ignore_hook('template_redirect', 'luxureat_prepare_sogou_site_verification', -100);

function luxureat_prepare_baidu_site_verification() {
    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
    if (parse_url($request_uri, PHP_URL_PATH) !== '/baidu_verify_codeva-unoYAk5W8p.html') {
        return;
    }

    status_header(200);
    nocache_headers();
    header('Content-Type: text/html; charset=UTF-8');
    echo '6c9c028426f2f70621969ba37ffb0ae3';
    exit;
}
luxureat_preparation_ignore_hook('template_redirect', 'luxureat_prepare_baidu_site_verification', -100);

function luxureat_prepare_cms_canonical($canonical) {
    if (!is_singular('post') || is_preview()) return $canonical;
    $post = get_queried_object();
    if (!$post || $post->post_status !== 'publish') return $canonical;
    $source = get_post_meta($post->ID, '_luxureat_source_id', true);
    $lang = get_post_meta($post->ID, '_luxureat_lang', true);
    $kind = get_post_meta($post->ID, '_luxureat_kind', true);
    if (!$source || !$lang || !$kind) return $canonical;
    foreach (luxureat_prepare_static_seo_catalog() as $route => $meta) {
        if (($meta['cms_source'] ?? '') === $source && ($meta['cms_kind'] ?? '') === $kind && $meta['lang'] === $lang) {
            return luxureat_prepare_seo_canonical($post, $route);
        }
    }
    return $canonical;
}
luxureat_preparation_filter('wpseo_canonical', 'luxureat_prepare_cms_canonical');
luxureat_preparation_filter('wpseo_opengraph_url', 'luxureat_prepare_cms_canonical');

function luxureat_prepare_static_disable_yoast_output() {
    $path = luxureat_prepare_static_current_path();
    $path = $path === '' || $path === '__home' ? 'zh' : $path;
    $aliases = luxureat_prepare_static_aliases();
    $route = isset($aliases[$path]) ? $aliases[$path] : $path;
    if (!isset(luxureat_prepare_static_seo_catalog()[$route]) || !function_exists('YoastSEO')) {
        return;
    }

    $front_end = YoastSEO()->classes->get(Yoast\WP\SEO\Integrations\Front_End_Integration::class);
    luxureat_preparation_ignore_hook('wpseo_head', array($front_end, 'present_head'), -9999);
}
luxureat_preparation_ignore_hook('template_redirect', 'luxureat_prepare_static_disable_yoast_output', -20);

function luxureat_prepare_static_public_plugin_output() {
    $path = luxureat_prepare_static_current_path();
    $path = $path === '' || $path === '__home' ? 'zh' : $path;
    $aliases = luxureat_prepare_static_aliases();
    $route = isset($aliases[$path]) ? $aliases[$path] : $path;
    if (!isset(luxureat_prepare_static_seo_catalog()[$route]) && !is_singular('post')) return;
    luxureat_preparation_filter('jetpack_photon_skip_image', '__return_true');
    if (!is_user_logged_in() && in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', array('GET', 'HEAD'), true)) {
        // Newsletter proofs expire in 15 minutes, so cached HTML must stay younger.
        do_action('litespeed_control_set_ttl', 300);
    }
    global $wp_filter;
    foreach (array('wp' => 'baiduseo_init_session', 'wp_head' => 'baiduseo_mainpage') as $hook => $method) {
        if ($hook === 'wp' && (is_user_logged_in() || !in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', array('GET', 'HEAD'), true))) continue;
        if (!isset($wp_filter[$hook])) continue;
        // The theme owns public metadata; anonymous content needs no SEO-plugin session.
        foreach ($wp_filter[$hook]->callbacks as $priority => $callbacks) {
            foreach ($callbacks as $entry) {
                $callback = $entry['function'];
                if (is_array($callback) && $callback[0] instanceof baiduseo_common && $callback[1] === $method) {
                    luxureat_preparation_ignore_hook($hook, $callback, $priority);
                }
            }
        }
    }
}
luxureat_preparation_ignore_hook('wp', 'luxureat_prepare_static_public_plugin_output', 0);

function luxureat_prepare_static_seo_head() {
    $path = luxureat_prepare_static_current_path();
    $path = $path === '' || $path === '__home' ? 'zh' : $path;
    $aliases = luxureat_prepare_static_aliases();
    $route = isset($aliases[$path]) ? $aliases[$path] : $path;
    $catalog = luxureat_prepare_static_seo_catalog();
    if (!isset($catalog[$route])) {
        return;
    }

    $meta = $catalog[$route];
    if (!luxureat_prepare_content_route_available($route)) return;
    $post = get_post($meta['native_id']);
    if (($meta['cms_kind'] ?? '') !== 'page') {
        if ($post) {
            $meta['datePublished'] = get_the_date('c', $post);
            $meta['dateModified'] = get_the_modified_date('c', $post);
        }
    }
    if ($post && ($meta['cms_kind'] ?? '') === 'recipe') {
        $article = luxureat_prepare_recipe_article($post);
        if (is_wp_error($article)) return;
        $meta = array_replace($meta, luxureat_prepare_recipe_seo($article));
    }
    $canonical = luxureat_prepare_seo_canonical($post, $route);
    $robots = array();
    if (!$meta['indexable'] || (in_array($route, array('zh/product', 'en/product'), true) && isset($_GET['category']))) $robots[] = 'noindex';
    if (get_post_meta($post->ID, '_yoast_wpseo_meta-robots-nofollow', true) === '1') $robots[] = 'nofollow';
    foreach (explode(',', (string) get_post_meta($post->ID, '_yoast_wpseo_meta-robots-adv', true)) as $token) if (in_array(trim($token), array('noimageindex', 'noarchive', 'nosnippet'), true)) $robots[] = trim($token);
    if ($robots) echo '<meta name="robots" content="' . esc_attr(implode(', ', array_unique($robots))) . '">' . "
";
    $image = luxureat_prepare_seo_image($post);
    $twitter_image = metadata_exists('post', $post->ID, '_yoast_wpseo_twitter-image') || metadata_exists('post', $post->ID, '_yoast_wpseo_twitter-image-id') ? luxureat_prepare_seo_image($post, 'twitter') : $image;
    $site = get_option('wpseo_titles', array());
    $site_name = $site['website_name'] ?? get_bloginfo('name');
    $publisher = array('@type'=>'Organization', 'name'=>$site['company_name'] ?? $site_name, 'url'=>luxureat_prepare_static_url('zh'));
    $logo = !empty($site['company_logo_id']) ? wp_get_attachment_image_url((int) $site['company_logo_id'], 'full') : '';
    if ($logo) $publisher['logo'] = array('@type'=>'ImageObject', 'url'=>$logo);
    echo '<link rel="canonical" href="' . esc_url($canonical) . '">' . "
";
    if ($meta['indexable']) {
        echo '<link rel="alternate" hreflang="' . ($meta['lang'] === 'zh' ? 'zh-CN' : 'en') . '" href="' . esc_url($canonical) . '">' . "
";
        $alternate = $catalog[$meta['alternate']] ?? null;
        if ($alternate && $alternate['indexable'] && luxureat_prepare_content_route_available($meta['alternate'])) {
            echo '<link rel="alternate" hreflang="' . ($alternate['lang'] === 'zh' ? 'zh-CN' : 'en') . '" href="' . esc_url(luxureat_prepare_seo_canonical(get_post($alternate['native_id']), $meta['alternate'])) . '">' . "
";
        }
    }
    $content_type = isset($meta['contentType']) ? $meta['contentType'] : $meta['type'];
    $is_article = in_array($meta['type'], array('Article', 'NewsArticle'), true);
    $og_type = $is_article ? 'article' : ($content_type === 'Product' ? 'product' : 'website');
    echo '<meta property="og:type" content="' . esc_attr($og_type) . '">' . "
";
    echo '<meta property="og:site_name" content="' . esc_attr($site_name) . '">' . "
";
    echo '<meta property="og:locale" content="' . esc_attr($meta['lang'] === 'zh' ? 'zh_CN' : 'en_US') . '">' . "
";
    echo '<meta property="og:title" content="' . esc_attr(luxureat_prepare_seo_text($post, '_yoast_wpseo_opengraph-title', $meta['title'])) . '">' . "
";
    echo '<meta property="og:description" content="' . esc_attr(luxureat_prepare_seo_text($post, '_yoast_wpseo_opengraph-description', $meta['description'])) . '">' . "
";
    echo '<meta property="og:url" content="' . esc_url($canonical) . '">' . "
";
    if ($image !== '') echo '<meta property="og:image" content="' . esc_url($image) . '">' . "
";
    echo '<meta name="twitter:card" content="summary_large_image">' . "
";
    echo '<meta name="twitter:title" content="' . esc_attr(luxureat_prepare_seo_text($post, '_yoast_wpseo_twitter-title', $meta['title'])) . '">' . "
";
    echo '<meta name="twitter:description" content="' . esc_attr(luxureat_prepare_seo_text($post, '_yoast_wpseo_twitter-description', $meta['description'])) . '">' . "
";
    if ($twitter_image !== '') echo '<meta name="twitter:image" content="' . esc_url($twitter_image) . '">' . "
";
    $schema = array(
        '@context' => 'https://schema.org',
        '@type' => $content_type,
        'name' => $meta['title'],
        'headline' => $is_article ? $meta['title'] : null,
        'description' => $meta['description'],
        'keywords' => ($is_article || $meta['type'] === 'Recipe') && isset($meta['keywords']) ? $meta['keywords'] : null,
        'url' => $canonical,
        'image' => $image !== '' ? $image : null,
        'inLanguage' => $content_type === 'Product' ? null : ($meta['lang'] === 'zh' ? 'zh-CN' : 'en'),
        'isPartOf' => $content_type === 'Product' ? null : array('@type' => 'WebSite', 'name' => $site_name, 'url' => luxureat_prepare_static_url('zh')),
        'sku' => $content_type === 'Product' ? $meta['sku'] : null,
        'brand' => $content_type === 'Product' ? array('@type' => 'Brand', 'name' => $meta['brand']) : null,
        'category' => in_array($content_type, array('Product', 'Recipe'), true) ? $meta['category'] : null,
        'startDate' => $meta['type'] === 'Event' ? $meta['startDate'] : null,
        'endDate' => $meta['type'] === 'Event' ? $meta['endDate'] : null,
        'eventStatus' => $meta['type'] === 'Event' ? 'https://schema.org/EventScheduled' : null,
        'eventAttendanceMode' => $meta['type'] === 'Event' ? 'https://schema.org/OfflineEventAttendanceMode' : null,
        'location' => $meta['type'] === 'Event' ? array('@type' => 'Place', 'name' => $meta['location'], 'address' => array('@type' => 'PostalAddress', 'name' => $meta['location'], 'addressLocality' => $meta['city'], 'addressCountry' => $meta['country'])) : null,
        'organizer' => $meta['type'] === 'Event' ? array('@type' => 'Organization', 'name' => 'LuxurEat', 'url' => luxureat_prepare_static_url('zh')) : null,
        'totalTime' => $meta['type'] === 'Recipe' && $meta['totalTime'] ? $meta['totalTime'] : null,
        'recipeYield' => $meta['type'] === 'Recipe' ? $meta['yield'] : null,
        'recipeIngredient' => $meta['type'] === 'Recipe' ? $meta['ingredients'] : null,
        'recipeInstructions' => $meta['type'] === 'Recipe' ? array_map(function ($step) { return array('@type' => 'HowToStep', 'text' => $step); }, $meta['instructions']) : null,
        'nutrition' => $meta['type'] === 'Recipe' && $meta['nutrition'] ? array('@type' => 'NutritionInformation', 'description' => $meta['nutrition']) : null,
        'author' => $meta['type'] === 'Recipe' || $is_article ? array('@type' => 'Organization', 'name' => isset($meta['author']) ? $meta['author'] : $publisher['name'], 'url' => luxureat_prepare_static_url('zh')) : null,
        'datePublished' => $is_article && !empty($meta['datePublished']) ? $meta['datePublished'] : null,
        'dateModified' => $is_article && !empty($meta['datePublished']) ? ($meta['dateModified'] ?? $meta['datePublished']) : null,
        'publisher' => $is_article || $content_type === 'WebPage' ? $publisher : null,
    );
    $schema = array_filter($schema, function ($value) { return $value !== null; });
    echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '</script>' . "
";
    if ($route === 'zh') {
        echo '<script type="application/ld+json">' . wp_json_encode(array('@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => $site_name, 'url' => luxureat_prepare_static_url('zh')), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '</script>' . "
";
    }
    $parent_slugs = array('Article' => 'blog', 'NewsArticle' => 'brand', 'Product' => 'product', 'Event' => 'brand', 'Recipe' => 'recipe');
    if (isset($parent_slugs[$content_type])) {
        $is_zh = $meta['lang'] === 'zh';
        $parent_route = ($is_zh ? 'zh/' : 'en/') . $parent_slugs[$content_type];
        $parent_names = array(
            'Article' => $is_zh ? '知识博客' : 'Knowledge Blog',
            'NewsArticle' => $is_zh ? '品牌新闻' : 'Brand News',
            'Product' => $is_zh ? '我们的产品' : 'Products',
            'Event' => $is_zh ? '品牌新闻' : 'Brand News',
            'Recipe' => $is_zh ? '食谱艺术' : 'Recipes',
        );
        $breadcrumb = array(
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array(
                array('@type' => 'ListItem', 'position' => 1, 'name' => $is_zh ? '首页' : 'Home', 'item' => luxureat_prepare_static_url($is_zh ? 'zh' : 'en')),
                array('@type' => 'ListItem', 'position' => 2, 'name' => $parent_names[$content_type], 'item' => luxureat_prepare_static_url($parent_route)),
                array('@type' => 'ListItem', 'position' => 3, 'name' => preg_replace('/ \| LuxurEat$/', '', $meta['title']), 'item' => $canonical),
            ),
        );
        echo '<script type="application/ld+json">' . wp_json_encode($breadcrumb, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '</script>' . "
";
    }
}
luxureat_preparation_ignore_hook('wp_head', 'rel_canonical');
luxureat_preparation_ignore_hook('wp_head', 'luxureat_prepare_static_seo_head', 1);

function luxureat_prepare_static_assets() {
    $theme_dir = get_template_directory();
    $theme_uri = get_template_directory_uri();
    $path = luxureat_prepare_static_current_path();
    $path = $path === '' ? 'zh' : $path;
    $aliases = luxureat_prepare_static_aliases();
    $path = isset($aliases[$path]) ? $aliases[$path] : $path;

    wp_enqueue_style(
        'luxureat-integration',
        $theme_uri . '/integration.css',
        array(),
        filemtime($theme_dir . '/integration.css')
    );
    if (preg_match('~^(?:blog|zh/blog|en/blog)/~', $path)) {
        wp_enqueue_style('luxureat-reader-share', $theme_uri . '/assets/css/reader-share.css', array('luxureat-integration'), filemtime($theme_dir . '/assets/css/reader-share.css'));
    }

    $catalog = array(
        'image-variants' => array('src' => 'assets/data/image-variants.js', 'dependencies' => array()),
        'certification-ui' => array('src' => 'assets/js/certification-ui.js', 'dependencies' => array()),
        'market-insights-ui' => array('src' => 'assets/js/market-insights.js', 'dependencies' => array()),
        'import-export-ui' => array('src' => 'assets/js/import-export.js', 'dependencies' => array()),
        'product-data' => array('src' => 'assets/data/products.js', 'dependencies' => array()),
        'event-data' => array('src' => 'assets/data/events.js', 'dependencies' => array()),
        'gallery-data' => array('src' => 'assets/data/gallery.js', 'dependencies' => array()),
        'brand-news-data' => array('src' => 'assets/data/brand-news.js', 'dependencies' => array()),
        'journal-data' => array('src' => 'assets/data/journal.js', 'dependencies' => array()),
        'academy-index' => array('src' => 'assets/data/academy-index.js', 'dependencies' => array()),
        'brand-data' => array('src' => 'assets/data/brand.js', 'dependencies' => array()),
        'core' => array('src' => 'assets/js/core.js', 'dependencies' => array('image-variants')),
        'content-links' => array('src' => 'assets/js/content-links.js', 'dependencies' => array()),
        'search' => array('src' => 'assets/js/search.js', 'dependencies' => array()),
        'chat' => array('src' => 'assets/js/chat.js', 'dependencies' => array('core')),
        'home-interactions' => array('src' => 'assets/js/home-interactions.js', 'dependencies' => array()),
        'new-arrivals' => array('src' => 'assets/js/new-arrivals.js', 'dependencies' => array()),
        'reader-share' => array('src' => 'assets/js/reader-share.js', 'dependencies' => array('core')),
        'products' => array('src' => 'assets/js/products.js', 'dependencies' => array('product-data', 'reader-share')),
        'buy-soon' => array('src' => 'assets/js/buy-soon.js', 'dependencies' => array()),
        'events' => array('src' => 'assets/js/events.js', 'dependencies' => array('event-data')),
        'gallery' => array('src' => 'assets/js/gallery.js', 'dependencies' => array('event-data', 'gallery-data')),
        'journal' => array('src' => 'assets/js/journal.js', 'dependencies' => array('journal-data', 'reader-share')),
        'academy' => array('src' => 'assets/js/academy.js', 'dependencies' => array('academy-index', 'reader-share')),
        'brand' => array('src' => 'assets/js/brand.js', 'dependencies' => array('brand-data')),
    );
    $assets_by_path = array(
        'zh' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'home-interactions', 'buy-soon'),
        'zh/about-us' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'journal-data', 'reader-share', 'journal'),
        'zh/product' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'product-data', 'reader-share', 'products', 'buy-soon'),
        'zh/new' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'journal-data', 'reader-share', 'journal', 'new-arrivals'),
        'zh/recipe' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'journal-data', 'reader-share', 'journal'),
        'zh/brand' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'event-data', 'gallery-data', 'brand-news-data', 'journal-data', 'reader-share', 'journal'),
        'zh/gallery' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'event-data', 'gallery-data', 'brand-news-data', 'journal-data', 'gallery', 'reader-share', 'journal'),
        'zh/blog' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'academy-index', 'reader-share', 'academy'),
        'zh/certification' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'certification-ui'),
        'zh/cooperation' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'brand-data', 'brand'),
        'zh/china-market-insights' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'market-insights-ui'),
        'zh/import-export-services' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'import-export-ui'),
        'zh/contact' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'brand-data', 'brand'),
        'en' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'home-interactions', 'buy-soon'),
        'en/about-us' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'journal-data', 'reader-share', 'journal'),
        'en/product' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'product-data', 'reader-share', 'products', 'buy-soon'),
        'en/new' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'journal-data', 'reader-share', 'journal', 'new-arrivals'),
        'en/recipe' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'journal-data', 'reader-share', 'journal'),
        'en/brand' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'event-data', 'gallery-data', 'brand-news-data', 'journal-data', 'reader-share', 'journal'),
        'en/gallery' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'event-data', 'gallery-data', 'brand-news-data', 'journal-data', 'gallery', 'reader-share', 'journal'),
        'en/blog' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'academy-index', 'reader-share', 'academy'),
        'en/certification' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'certification-ui'),
        'en/cooperation' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'brand-data', 'brand'),
        'en/china-market-insights' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'market-insights-ui'),
        'en/import-export-services' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'import-export-ui'),
        'en/contact' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'brand-data', 'brand'),
        'blog/tartare' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'academy-index', 'reader-share', 'academy'),
        'en/blog/tartare' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'academy-index', 'reader-share', 'academy'),
        'blog/caviar-after-opening' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/caviar-after-opening' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/baerii-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/baerii-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/beluga-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/beluga-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/kaluga-amur-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/kaluga-amur-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/oscetra-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/oscetra-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/sevruga-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/sevruga-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/white-sturgeon-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/white-sturgeon-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/history-of-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/history-of-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/main-types-of-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/main-types-of-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/caviar-processing' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/caviar-processing' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/olive-oil-basics' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/olive-regions' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/olive-tasting' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/gelato-vs-ice-cream' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/gelato-history' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/ugolini-gelato-mix' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/olive-oil-basics' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/olive-regions' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/olive-tasting' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/gelato-vs-ice-cream' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/gelato-history' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/ugolini-gelato-mix' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/italian-food-culture' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/italian-food-culture' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/italy-regions' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/italy-regions' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/regional-traditions' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/regional-traditions' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/ingredients-territory' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/ingredients-territory' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/table-etiquette' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/table-etiquette' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/cooking-techniques' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/cooking-techniques' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/pasta-academy' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/pasta-academy' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/pairings-class' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/pairings-class' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/olive-nutrition' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/olive-nutrition' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/olive-cultivars' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/olive-cultivars' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/olive-how-to-choose' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/olive-how-to-choose' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/olive-storage' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/olive-storage' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/olive-fasting' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/olive-fasting' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/olive-myths' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/olive-myths' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/olive-recipes-guide' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/olive-recipes-guide' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/pizza-fundamentals' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/pizza-fundamentals' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/gelato-flavours' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/gelato-flavours' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/nutrition-labels' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/nutrition-labels' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/allergens-guide' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/allergens-guide' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/clean-label' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/clean-label' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/nutrition-myths' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/nutrition-myths' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/italian-gelato-vs-ice-cream' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/story-of-italian-gelato' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/truffle-meets-dessert' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/evo-vs-common-cooking-oil' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/story-of-italian-evo' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/evo-chocolate-dessert' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/choose-use-store-evo' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/neapolitan-roman-pizza-styles' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/story-of-italian-pizza' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/modern-pinsa-romana' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/truffle-gelato-at-home' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/pizza-pinsa-at-home' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/china-italian-gelato' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/china-italian-evo' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/china-pizza-pinsa' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/italian-gelato-vs-ice-cream' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/story-of-italian-gelato' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/truffle-meets-dessert' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/evo-vs-common-cooking-oil' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/story-of-italian-evo' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/evo-chocolate-dessert' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/choose-use-store-evo' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/neapolitan-roman-pizza-styles' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/story-of-italian-pizza' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/modern-pinsa-romana' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/truffle-gelato-at-home' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/pizza-pinsa-at-home' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/china-italian-gelato' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/china-italian-evo' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/china-pizza-pinsa' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/dictionary-spaghetti-history' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/dictionary-spaghetti-history' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/caviar-nutrition' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/caviar-omega-3' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/caviar-nutrition' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/caviar-omega-3' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/truffle-what-is-truffle' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/truffle-truffle-types' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/truffle-italian-truffle-map' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/truffle-truffle-aroma-pairing' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/truffle-buying-truffle-products' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/truffle-what-is-truffle' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/truffle-truffle-types' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/truffle-italian-truffle-map' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/truffle-truffle-aroma-pairing' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/truffle-buying-truffle-products' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/dictionary-italian-menu' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/dictionary-pasta-risotto' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/dictionary-cheese-cured-meat' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/dictionary-cooking-methods' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/dictionary-food-labels' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/dictionary-italian-menu' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/dictionary-pasta-risotto' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/dictionary-cheese-cured-meat' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/dictionary-cooking-methods' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/dictionary-food-labels' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/producers-truffle-hunters' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/producers-parmigiano-cheesemakers' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/producers-modena-acetaia' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/producers-neapolitan-pizzaiuolo' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/producers-modern-gelatiere' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/producers-truffle-hunters' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/producers-parmigiano-cheesemakers' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/producers-modena-acetaia' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/producers-neapolitan-pizzaiuolo' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/producers-modern-gelatiere' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/luxureat-seafood-tartare-professional-table' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/luxureat-seafood-tartare-professional-table' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/ugolini-luxureat-tartare-presentation' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/ugolini-luxureat-tartare-presentation' => array('image-variants', 'core', 'content-links', 'search'),
        'product/beluga' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/beluga' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/amur' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/amur' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/royal-baerii' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/royal-baerii' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/russian-oscetra' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/russian-oscetra' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/royal-kaluga' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/royal-kaluga' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/royal-oscetra' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/royal-oscetra' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/white-truffle-oil-60ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/white-truffle-oil-60ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/white-truffle-oil-250ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/white-truffle-oil-250ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/white-truffle-evoo-60ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/white-truffle-evoo-60ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/white-truffle-evoo-250ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/white-truffle-evoo-250ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/summer-truffle-slices-50g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/summer-truffle-slices-50g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/summer-truffle-slices-80g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/summer-truffle-slices-80g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/summer-truffle-slices-180g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/summer-truffle-slices-180g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/summer-truffle-slices-water-350g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/summer-truffle-slices-water-350g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/summer-truffle-slices-oil-350g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/summer-truffle-slices-oil-350g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/truffle-honey-50g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/truffle-honey-50g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/truffle-honey-170g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/truffle-honey-170g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/white-truffle-sauce-80g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/white-truffle-sauce-80g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/white-truffle-sauce-500g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/white-truffle-sauce-500g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/black-truffle-sauce-80g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/black-truffle-sauce-80g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/black-truffle-sauce-180g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/black-truffle-sauce-180g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/black-truffle-sauce-500g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/black-truffle-sauce-500g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/whole-summer-truffles-35g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/whole-summer-truffles-35g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/whole-summer-truffles-55g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/whole-summer-truffles-55g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/whole-summer-truffles-110g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/whole-summer-truffles-110g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/whole-summer-truffles-275g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/whole-summer-truffles-275g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/winter-black-truffle-sauce-80g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/winter-black-truffle-sauce-80g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/winter-black-truffle-sauce-180g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/winter-black-truffle-sauce-180g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/winter-black-truffle-sauce-500g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/winter-black-truffle-sauce-500g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/winter-black-truffle-juice-350ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/winter-black-truffle-juice-350ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/maccheroncini-di-campofilone-pgi' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/maccheroncini-di-campofilone-pgi' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/linguine-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/linguine-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/fettuccine-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/fettuccine-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/tagliatelle-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/tagliatelle-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/chitarrine-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/chitarrine-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/pappardelle-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/pappardelle-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/sfoglia-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/sfoglia-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/saffron-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/saffron-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/truffle-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/truffle-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/porcini-mushroom-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/porcini-mushroom-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/squid-ink-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/squid-ink-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/chili-pepper-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/chili-pepper-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/sage-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/sage-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/spinach-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/spinach-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/nettle-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/nettle-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/lemon-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/lemon-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/rigatoni' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/rigatoni' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/penne-triangolari' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/penne-triangolari' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/mezze-maniche' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/mezze-maniche' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/fusilloni' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/fusilloni' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/spaghetti-ad-archetto' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/spaghetti-ad-archetto' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/spaghetti-quadrati-ad-archetto' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/spaghetti-quadrati-ad-archetto' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/bucatini-ad-archetto' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/bucatini-ad-archetto' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/truffelixir-dark-chocolate-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/truffelixir-dark-chocolate-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/truffelixir-strawberry-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/truffelixir-strawberry-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/truffelixir-spicy-mango-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/truffelixir-spicy-mango-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/truffelixir-pistachio-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/truffelixir-pistachio-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/truffelixir-tamarind-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/truffelixir-tamarind-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/truffelixir-madagascar-vanilla-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/truffelixir-madagascar-vanilla-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/tincaviar-packaging' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/tincaviar-packaging' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'recipe/truffle-eggs' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/truffle-toast' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/truffle-tagliolini' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/truffle-ravioli' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/black-truffle-risotto' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/mushroom-soup' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/beef-carpaccio-scallop-truffle' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/shrimp-tartare-truffle' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/sweet-bread-butter-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/truffle-tiramisu' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/olive-bruschetta' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/olive-pasta' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/pizza-margherita' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/gelato-classic' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/truffle-eggs' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/truffle-toast' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/truffle-tagliolini' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/truffle-ravioli' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/black-truffle-risotto' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/mushroom-soup' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/beef-carpaccio-scallop-truffle' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/shrimp-tartare-truffle' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/sweet-bread-butter-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/truffle-tiramisu' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/olive-bruschetta' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/olive-pasta' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/pizza-margherita' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/gelato-classic' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/olive-panzanella' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/olive-panzanella' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/olive-pinzimonio' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/olive-pinzimonio' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/light-fennel-orange-salad' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/light-fennel-orange-salad' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/light-grilled-zucchini' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/light-grilled-zucchini' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/light-sea-bass-acqua-pazza' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/light-sea-bass-acqua-pazza' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/family-spaghetti-pomodoro' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/family-spaghetti-pomodoro' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/family-zucchini-frittata' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/family-zucchini-frittata' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/family-chicken-cacciatora' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/family-chicken-cacciatora' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/truffle-summer-crostini' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/truffle-summer-crostini' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/truffle-trout' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/truffle-trout' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/truffle-lamb' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/truffle-lamb' => array('image-variants', 'core', 'content-links', 'search'),
        'news/italian-truffle-meets-eastern-umami' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/italian-truffle-meets-eastern-umami' => array('image-variants', 'core', 'content-links', 'search'),
        'news/fuyuan-sturgeon-caviar-origin' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/fuyuan-sturgeon-caviar-origin' => array('image-variants', 'core', 'content-links', 'search'),
        'news/tincaviar-original-tins' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/tincaviar-original-tins' => array('image-variants', 'core', 'content-links', 'search'),
        'news/thai-durian-white-truffle' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/thai-durian-white-truffle' => array('image-variants', 'core', 'content-links', 'search'),
        'news/truffelixir-sweet-world' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/truffelixir-sweet-world' => array('image-variants', 'core', 'content-links', 'search'),
        'news/fhc-shanghai-2026-new-products' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/fhc-shanghai-2026-new-products' => array('image-variants', 'core', 'content-links', 'search'),
        'news/sial-paris-2026-lazio-global' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/sial-paris-2026-lazio-global' => array('image-variants', 'core', 'content-links', 'search'),
        'news/fhc-shanghai-2026-breakfast' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/fhc-shanghai-2026-breakfast' => array('image-variants', 'core', 'content-links', 'search'),
        'news/fhc-shanghai-2026-pancakes' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/fhc-shanghai-2026-pancakes' => array('image-variants', 'core', 'content-links', 'search'),
        'news/sial-paris-2026-preview' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/sial-paris-2026-preview' => array('image-variants', 'core', 'content-links', 'search'),
        'news/cifce-changsha-2026-spotlight' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/cifce-changsha-2026-spotlight' => array('image-variants', 'core', 'content-links', 'search'),
        'news/roma-bar-show-2026' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/roma-bar-show-2026' => array('image-variants', 'core', 'content-links', 'search'),
        'news/marca-china-2026-recap' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/marca-china-2026-recap' => array('image-variants', 'core', 'content-links', 'search'),
        'news/marca-china-2026-countdown' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/marca-china-2026-countdown' => array('image-variants', 'core', 'content-links', 'search'),
        'news/marca-china-2026-italian-pavilion' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/marca-china-2026-italian-pavilion' => array('image-variants', 'core', 'content-links', 'search'),
        'news/marca-china-2026-taste-of-italy' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/marca-china-2026-taste-of-italy' => array('image-variants', 'core', 'content-links', 'search'),
        'news/cicc-member-luxureat-2025' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/cicc-member-luxureat-2025' => array('image-variants', 'core', 'content-links', 'search'),
    );

    foreach (isset($assets_by_path[$path]) ? $assets_by_path[$path] : array('image-variants', 'core', 'content-links') as $handle) {
        if (!isset($catalog[$handle])) {
            continue;
        }
        if ($handle === 'event-data') {
            wp_register_script('luxureat-event-utils', $theme_uri . '/assets/js/event-utils.js', array(), filemtime($theme_dir . '/assets/js/event-utils.js'), true);
            wp_register_script('luxureat-event-data', false, array('luxureat-event-utils'), null, true);
            wp_enqueue_script('luxureat-event-data');
            wp_add_inline_script('luxureat-event-data', 'window.LUXUREAT_EVENT_DATA = ' . wp_json_encode(luxureat_prepare_event_data(strpos($path, 'en') === 0 ? 'en' : 'zh'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';');
            continue;
        }
        if ($handle === 'product-data') {
            wp_register_script('luxureat-product-data', false, array(), null, true);
            wp_enqueue_script('luxureat-product-data');
            wp_add_inline_script('luxureat-product-data', 'window.LUXUREAT_PRODUCT_DATA = ' . wp_json_encode(luxureat_prepare_product_data(strpos($path, 'en') === 0 ? 'en' : 'zh'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';');
            continue;
        }
        if ($handle === 'brand-news-data') {
            wp_register_script('luxureat-brand-news-data', false, array(), null, true);
            wp_enqueue_script('luxureat-brand-news-data');
            wp_add_inline_script('luxureat-brand-news-data', 'window.LUXUREAT_BRAND_NEWS = ' . wp_json_encode(luxureat_prepare_news_data(strpos($path, 'en') === 0 ? 'en' : 'zh'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';');
            continue;
        }
        if ($handle === 'gallery-data') {
            wp_register_script('luxureat-gallery-data', false, array(), null, true);
            wp_enqueue_script('luxureat-gallery-data');
            wp_add_inline_script('luxureat-gallery-data', 'window.LUXUREAT_GALLERY_DATA = ' . wp_json_encode(luxureat_prepare_gallery_data(strpos($path, 'en') === 0 ? 'en' : 'zh'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';');
            continue;
        }
        if ($handle === 'journal-data') {
            wp_register_script('luxureat-journal-data', false, array(), null, true);
            wp_enqueue_script('luxureat-journal-data');
            $language = strpos($path, 'en') === 0 ? 'en' : 'zh';
            $articles = array_merge((array) luxureat_prepare_story_data($language)['articles'], (array) luxureat_prepare_recipe_data($language)['articles']);
            wp_add_inline_script('luxureat-journal-data', 'window.LUXUREAT_ARTICLE_DATA = {articles:' . wp_json_encode((object) $articles, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '};');
            continue;
        }
        if ($handle === 'academy-index') {
            wp_register_script('luxureat-academy-index', false, array(), null, true);
            wp_enqueue_script('luxureat-academy-index');
            $academy = luxureat_prepare_academy_data(strpos($path, 'en') === 0 ? 'en' : 'zh');
            wp_add_inline_script('luxureat-academy-index', 'window.LUXUREAT_ACADEMY_DATA = ' . wp_json_encode($academy, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '; window.LUXUREAT_ARTICLE_DATA = window.LUXUREAT_ARTICLE_DATA || {articles:{}}; Object.assign(window.LUXUREAT_ARTICLE_DATA.articles, window.LUXUREAT_ACADEMY_DATA.articles);');
            continue;
        }
        $script = $catalog[$handle];
        $source = $theme_dir . '/' . $script['src'];
        if (!is_file($source)) {
            continue;
        }
        $dependencies = array_map(function ($dependency) {
            return 'luxureat-' . $dependency;
        }, $script['dependencies']);
        wp_enqueue_script(
            'luxureat-' . $handle,
            $theme_uri . '/' . $script['src'],
            $dependencies,
            filemtime($source),
            true
        );
        $cms_kinds = array( 'academy-index' => 'blog', 'gallery-data' => 'gallery', 'brand-news-data' => 'news');
        if (isset($cms_kinds[$handle])) {
            $kind = $cms_kinds[$handle];
            wp_add_inline_script('luxureat-' . $handle,
                'window.LUXUREAT_CMS = window.LUXUREAT_CMS || {}; window.LUXUREAT_CMS[' . wp_json_encode($kind) . '] = ' . wp_json_encode(luxureat_prepare_cms_payload($kind, strpos($path, 'en') === 0 ? 'en' : 'zh'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';',
                'after');
        }
        if (in_array($handle, array('journal', 'core'), true)) {
            wp_add_inline_script('luxureat-' . $handle, 'window.LUXUREAT_WP_RECIPE_INDEX = ' . wp_json_encode(rest_url('luxureat/v1/recipes/' . (strpos($path, 'en') === 0 ? 'en' : 'zh'))) . ';', 'before');
        }
        if ($handle === 'core') wp_add_inline_script('luxureat-core', 'window.LUXUREAT_SHARED = ' . wp_json_encode(luxureat_prepare_shared_payload(strpos($path, 'en') === 0 ? 'en' : 'zh'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';', 'before');
        if ($handle === 'search') {
            wp_add_inline_script('luxureat-search', 'window.LUXUREAT_WP_SEARCH = ' . wp_json_encode(rest_url('luxureat/v1/search/' . (strpos($path, 'en') === 0 ? 'en' : 'zh'))) . ';', 'before');
        }
        if (in_array($handle, array('academy', 'journal', 'products', 'core'), true)) {
            wp_add_inline_script('luxureat-' . $handle, 'window.LUXUREAT_WP_CONTENT = ' . wp_json_encode(rest_url('luxureat/v1/content/')) . ';', 'before');
        }
        if ($handle === 'core') {
            wp_localize_script('luxureat-core', 'LuxureatNewsletter', array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('luxureat_newsletter'),
                'botChallenge' => luxureat_prepare_static_bot_challenge(),
            ));
        }
        if ($handle === 'brand' && in_array($path, array('zh/contact', 'en/contact', 'zh/cooperation', 'en/cooperation'), true)) {
            wp_localize_script('luxureat-brand', 'LuxureatContact', array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('luxureat_contact'),
            ));
        }
    }
}
luxureat_preparation_ignore_hook('wp_enqueue_scripts', 'luxureat_prepare_static_assets');
// Use ordinary document navigation while investigating refresh-only blank pages.
luxureat_preparation_filter('wp_speculation_rules_configuration', '__return_null');

function luxureat_prepare_static_trim_plugin_assets() {
    $path = luxureat_prepare_static_current_path();
    $aliases = luxureat_prepare_static_aliases();
    $path = isset($aliases[$path]) ? $aliases[$path] : ($path === '' ? 'zh' : $path);
    if (!isset(luxureat_prepare_static_routes()[$path])) {
        return;
    }

    foreach (array('woocommerce-layout', 'woocommerce-smallscreen', 'woocommerce-general', 'wc-blocks-style') as $handle) {
        wp_dequeue_style($handle);
    }
    foreach (array(
        'wc-jquery-blockui', 'wc-add-to-cart', 'wc-js-cookie', 'woocommerce',
        'woocommerce-analytics', 'woocommerce-analytics-client', 'sourcebuster-js',
        'wc-order-attribution', 'googlesitekit-events-provider-woocommerce',
        'jetpack-stats', 'jquery', 'jquery-core', 'jquery-migrate'
    ) as $handle) {
        wp_dequeue_script($handle);
    }
}
luxureat_preparation_ignore_hook('wp_enqueue_scripts', 'luxureat_prepare_static_trim_plugin_assets', 999);
luxureat_preparation_ignore_hook('wp_print_styles', 'luxureat_prepare_static_trim_plugin_assets', PHP_INT_MAX);
luxureat_preparation_ignore_hook('wp_head', 'print_emoji_detection_script', 7);
luxureat_preparation_ignore_hook('wp_print_styles', 'print_emoji_styles');
luxureat_preparation_ignore_hook('wp_enqueue_scripts', 'wp_enqueue_emoji_styles');
luxureat_preparation_filter('emoji_svg_url', '__return_false');

function luxureat_prepare_static_resource_hints($urls, $relation_type) {
    if ($relation_type !== 'preconnect') {
        return $urls;
    }
    return array_values(array_filter($urls, function ($url) {
        $href = is_array($url) && isset($url['href']) ? $url['href'] : $url;
        return !preg_match('#^(?:(?:https?:)?//)?[ic]0\.wp\.com/?$#i', (string) $href);
    }));
}
luxureat_preparation_filter('wp_resource_hints', 'luxureat_prepare_static_resource_hints', PHP_INT_MAX, 2);

function luxureat_prepare_static_filter_plugin_style($html, $handle) {
    $path = luxureat_prepare_static_current_path();
    $aliases = luxureat_prepare_static_aliases();
    $path = isset($aliases[$path]) ? $aliases[$path] : ($path === '' ? 'zh' : $path);
    if (isset(luxureat_prepare_static_routes()[$path]) && in_array($handle, array('wc-blocks-style', 'woocommerce-inline'), true)) {
        return '';
    }
    return $html;
}
luxureat_preparation_filter('style_loader_tag', 'luxureat_prepare_static_filter_plugin_style', PHP_INT_MAX, 2);

function luxureat_prepare_static_delay_analytics($tag, $handle, $src) {
    $path = luxureat_prepare_static_current_path();
    $aliases = luxureat_prepare_static_aliases();
    $path = isset($aliases[$path]) ? $aliases[$path] : ($path === '' ? 'zh' : $path);
    if ($handle === 'google_gtagjs' && isset(luxureat_prepare_static_routes()[$path])) {
        return '<script data-lux-analytics-src="' . esc_url($src) . '"></script>';
    }
    return $tag;
}
luxureat_preparation_filter('script_loader_tag', 'luxureat_prepare_static_delay_analytics', PHP_INT_MAX, 3);

function luxureat_prepare_static_bot_challenge() {
    $payload = time() . '.' . wp_generate_password(16, false, false);
    return $payload . '.' . hash_hmac('sha256', $payload, wp_salt('nonce'));
}

function luxureat_prepare_static_verify_bot_challenge() {
    $token = isset($_POST['bot_challenge']) ? sanitize_text_field(wp_unslash($_POST['bot_challenge'])) : '';
    $nonce = isset($_POST['bot_nonce']) ? sanitize_text_field(wp_unslash($_POST['bot_nonce'])) : '';
    $proof = isset($_POST['bot_proof']) ? sanitize_text_field(wp_unslash($_POST['bot_proof'])) : '';
    $parts = explode('.', $token);
    if (
        count($parts) !== 3 ||
        !ctype_digit($parts[0]) ||
        abs(time() - (int) $parts[0]) > 15 * MINUTE_IN_SECONDS ||
        !hash_equals(hash_hmac('sha256', $parts[0] . '.' . $parts[1], wp_salt('nonce')), $parts[2]) ||
        !preg_match('/^[a-f0-9]{32}$/', $nonce) ||
        !ctype_digit($proof) ||
        (int) $proof > 1000000 ||
        substr(hash('sha256', $token . ':' . $nonce . ':' . $proof), 0, 3) !== '000'
    ) {
        return false;
    }

    $replay_key = 'lux_bot_' . hash('sha256', $token . ':' . $nonce . ':' . $proof);
    if (get_transient($replay_key)) {
        return false;
    }
    set_transient($replay_key, 1, 15 * MINUTE_IN_SECONDS);
    return true;
}




function luxureat_prepare_static_mailpoet_subscribe($email) {
    if (!class_exists('\MailPoet\API\API')) {
        return new WP_Error('mailpoet_unavailable');
    }

    try {
        $api = \MailPoet\API\API::MP('v1');
        $lists = array_values(array_filter($api->getLists(), function ($list) {
            return isset($list['type']) && $list['type'] === 'default' && empty($list['deleted_at']);
        }));
        if (!$lists) {
            return new WP_Error('mailpoet_list_missing');
        }

        $preferred = array_values(array_filter($lists, function ($list) {
            return stripos($list['name'], 'LuxurEat') !== false;
        }));
        $list_id = (int) ($preferred ? $preferred[0]['id'] : $lists[0]['id']);
        $options = array('send_confirmation_email' => true, 'schedule_welcome_email' => true);
        try {
            $subscriber = $api->getSubscriber($email);
            $already_subscribed = isset($subscriber['status']) && $subscriber['status'] === 'subscribed';
            $api->subscribeToLists($subscriber['id'], array($list_id), $options);
            if ($already_subscribed) {
                return 'already_subscribed';
            }
        } catch (\MailPoet\API\MP\v1\APIException $error) {
            if ((int) $error->getCode() !== 4) {
                throw $error;
            }
            $api->addSubscriber(array('email' => $email), array($list_id), $options);
        }
        return 'confirmation_sent';
    } catch (\Throwable $error) {
        return new WP_Error('mailpoet_failed');
    }
}

function luxureat_prepare_static_newsletter_ajax() {
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'luxureat_newsletter')) {
        wp_send_json_error(array('message' => "请刷新页面后重试。
Please refresh the page and try again."), 403);
    }
    if (!empty($_POST['company']) || !luxureat_prepare_static_verify_bot_challenge()) {
        wp_send_json_error(array('message' => "安全验证失败，请刷新页面后重试。
Security verification failed. Please refresh the page and try again."), 403);
    }
    $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
    if (!is_email($email)) {
        wp_send_json_error(array('message' => "请输入正确的邮箱格式。
Please enter a valid email address."), 400);
    }
    $remote_address = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
    $rate_key = 'lux_newsletter_' . hash_hmac('sha256', strtolower($email) . '|' . $remote_address, wp_salt('nonce'));
    if (get_transient($rate_key)) {
        wp_send_json_error(array('message' => "确认邮件已经发送，请检查收件箱或垃圾邮件。
A confirmation email has already been sent. Please check your inbox or spam folder."), 429);
    }
    $subscribed = luxureat_prepare_static_mailpoet_subscribe($email);
    if (is_wp_error($subscribed)) {
        wp_send_json_error(array('message' => "订阅失败，请稍后再试。
Subscription failed. Please try again later."), 503);
    }
    set_transient($rate_key, '1', 10 * MINUTE_IN_SECONDS);
    wp_send_json_success(array('state' => 'confirmation_sent', 'message' => "如果该邮箱尚未订阅，确认邮件将会发送。请检查收件箱或垃圾邮件。
If this email is not already subscribed, a confirmation message will be sent. Please check your inbox or spam folder."));
}
luxureat_preparation_ignore_hook('wp_ajax_nopriv_luxureat_newsletter', 'luxureat_prepare_static_newsletter_ajax');
luxureat_preparation_ignore_hook('wp_ajax_luxureat_newsletter', 'luxureat_prepare_static_newsletter_ajax');


function luxureat_prepare_static_contact_ajax() {
    $is_zh = isset($_POST['lang']) && sanitize_key(wp_unslash($_POST['lang'])) === 'zh';
    $message = function ($zh, $en) use ($is_zh) { return $is_zh ? $zh : $en; };
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'luxureat_contact')) {
        wp_send_json_error(array('message' => $message('请刷新页面后重试。', 'Please refresh the page and try again.')), 403);
    }
    if (!empty($_POST['website'])) {
        wp_send_json_error(array('message' => $message('安全验证失败，请刷新页面后重试。', 'Security verification failed. Please refresh the page and try again.')), 403);
    }

    $name = isset($_POST['name']) ? trim(sanitize_text_field(wp_unslash($_POST['name']))) : '';
    $company = isset($_POST['company']) ? trim(sanitize_text_field(wp_unslash($_POST['company']))) : '';
    $product_industry = isset($_POST['product_industry']) ? trim(sanitize_text_field(wp_unslash($_POST['product_industry']))) : '';
    $estimated_quantity = isset($_POST['estimated_quantity']) ? trim(sanitize_text_field(wp_unslash($_POST['estimated_quantity']))) : '';
    $delivery_market = isset($_POST['delivery_market']) ? trim(sanitize_text_field(wp_unslash($_POST['delivery_market']))) : '';
    $target_date = isset($_POST['target_date']) ? trim(sanitize_text_field(wp_unslash($_POST['target_date']))) : '';
    $is_b2b_quote = isset($_POST['form_context']) && sanitize_key(wp_unslash($_POST['form_context'])) === 'b2b_quote';
    $phone = isset($_POST['phone']) ? trim(sanitize_text_field(wp_unslash($_POST['phone']))) : '';
    $raw_email = isset($_POST['email']) ? trim((string) wp_unslash($_POST['email'])) : '';
    $email = sanitize_email($raw_email);
    $inquiry_type = isset($_POST['inquiry_type']) ? trim(sanitize_text_field(wp_unslash($_POST['inquiry_type']))) : '';
    $content = isset($_POST['message']) ? trim(sanitize_textarea_field(wp_unslash($_POST['message']))) : '';
    $inquiry_labels = array(
        '产品与采购咨询' => 'Richieste su prodotti e acquisti',
        '经销及渠道合作' => 'Distribuzione e partnership commerciali',
        '酒店餐饮与专业供应' => 'Fornitura per hotel, ristorazione e professionisti',
        '自有品牌与私人定制' => 'Private label e personalizzazione su misura',
        '企业礼赠与项目合作' => 'Regali aziendali e collaborazioni di progetto',
        '品牌、媒体合作' => 'Collaborazioni con brand e media',
        '其他' => 'Altro',
        'Product & Purchasing Enquiries' => 'Richieste su prodotti e acquisti',
        'Distribution & Channel Partnerships' => 'Distribuzione e partnership commerciali',
        'Hospitality, Catering & Professional Supply' => 'Fornitura per hotel, ristorazione e professionisti',
        'Private Label & Bespoke Customisation' => 'Private label e personalizzazione su misura',
        'Corporate Gifting & Project Partnerships' => 'Regali aziendali e collaborazioni di progetto',
        'Brand & Media Partnerships' => 'Collaborazioni con brand e media',
        'Other' => 'Altro',
    );
    if ($name === '' || ($raw_email === '' && $phone === '') || (!$is_b2b_quote && $content === '') || !isset($inquiry_labels[$inquiry_type])) {
        wp_send_json_error(array('message' => $message('请填写所有必填信息。', 'Please complete all required fields.')), 400);
    }
    if ($is_b2b_quote && $product_industry === '') {
        wp_send_json_error(array('message' => $message('请填写所有必填报价信息。', 'Please complete all required quote details.')), 400);
    }
    if (strlen($name) > 240 || strlen($company) > 360 || strlen($product_industry) > 360 || strlen($estimated_quantity) > 240 || strlen($delivery_market) > 360 || strlen($target_date) > 120 || strlen($phone) > 120 || strlen($content) > 12000 || ($raw_email !== '' && !is_email($email))) {
        wp_send_json_error(array('message' => $message('请检查所填信息后重试。', 'Please check the information and try again.')), 400);
    }

    $remote_address = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
    $rate_key = 'lux_contact_' . hash_hmac('sha256', $remote_address, wp_salt('nonce'));
    if (get_transient($rate_key)) {
        wp_send_json_error(array('message' => $message('信息已提交，请稍后再试。', 'Your message was submitted. Please wait before trying again.')), 429);
    }

    $subject = $name . ' + ' . $inquiry_labels[$inquiry_type];
    $body = "Nome: " . $name . "
"
        . "Azienda: " . ($company ?: 'Non fornito') . "
"
        . "Prodotto / Settore: " . ($product_industry ?: 'Non fornito') . "
"
        . ($is_b2b_quote ? "Quantità stimata: " . $estimated_quantity . "
"
            . "Mercato di consegna: " . $delivery_market . "
"
            . "Data di consegna desiderata: " . ($target_date ?: 'Non fornito') . "
" : '')
        . "Telefono / WeChat: " . ($phone ?: 'Non fornito') . "
"
        . "E-mail: " . ($email ?: 'Non fornito') . "

"
        . "Messaggio:
" . $content;
    $headers = $email !== '' ? array('Reply-To: ' . $name . ' <' . $email . '>') : array();
    if (!wp_mail('roberto@ugolinigroup.com', $subject, $body, $headers)) {
        wp_send_json_error(array('message' => $message('暂时无法发送，请稍后再试。', 'Your message could not be sent. Please try again later.')), 500);
    }
    set_transient($rate_key, 1, 30);
    wp_send_json_success(array('message' => $message('信息已发送，我们会尽快与您联系。', 'Your message has been sent. We will be in touch soon.')));
}
luxureat_preparation_ignore_hook('wp_ajax_nopriv_luxureat_contact', 'luxureat_prepare_static_contact_ajax');
luxureat_preparation_ignore_hook('wp_ajax_luxureat_contact', 'luxureat_prepare_static_contact_ajax');



function luxureat_prepare_static_defer_scripts($tag, $handle) {
    if (strpos($handle, 'luxureat-') !== 0) {
        return $tag;
    }
    $scripts = new WP_HTML_Tag_Processor($tag);
    while ($scripts->next_tag('SCRIPT')) {
        if ($scripts->get_attribute('src') !== null && $scripts->get_attribute('defer') === null) $scripts->set_attribute('defer', true);
    }
    return $scripts->get_updated_html();
}
luxureat_preparation_filter('script_loader_tag', 'luxureat_prepare_static_defer_scripts', 10, 2);

function luxureat_prepare_static_cache_headers($headers) {
    $headers['Content-Security-Policy'] = "frame-ancestors 'self'; base-uri 'self'; object-src 'none'; upgrade-insecure-requests";
    $headers['Content-Security-Policy-Report-Only'] = "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'; script-src 'self' 'unsafe-inline' https://www.googletagmanager.com https://www.google-analytics.com; style-src 'self' 'unsafe-inline'; img-src 'self' data: https://*.openstreetmap.org https://*.wp.com; font-src 'self' data:; connect-src 'self' https://www.google-analytics.com https://*.google-analytics.com https://*.wp.com; frame-src 'self' https://trufflebar.com https://*.google.com; media-src 'self'; upgrade-insecure-requests";
    $headers['X-Frame-Options'] = 'SAMEORIGIN';
    $headers['X-Content-Type-Options'] = 'nosniff';
    $headers['Referrer-Policy'] = 'strict-origin-when-cross-origin';
    $headers['Permissions-Policy'] = 'camera=(), microphone=(), geolocation=()';
    $headers['Cross-Origin-Opener-Policy'] = 'same-origin-allow-popups';
    if (!is_admin() && !is_user_logged_in()) {
        $headers['Cache-Control'] = 'public, max-age=300, stale-while-revalidate=300';
    }

    return $headers;
}
luxureat_preparation_filter('wp_headers', 'luxureat_prepare_static_cache_headers');

function luxureat_prepare_static_hide_server_version() {
    header_remove('X-Powered-By');
    if (!is_admin() && !is_user_logged_in()) {
        header('Cache-Control: public, max-age=300, s-maxage=300, stale-while-revalidate=300', true);
    }
}
luxureat_preparation_ignore_hook('send_headers', 'luxureat_prepare_static_hide_server_version', PHP_INT_MAX);
luxureat_preparation_ignore_hook('wp_head', 'wp_generator');
luxureat_preparation_ignore_hook('wp_head', 'rsd_link');
luxureat_preparation_filter('the_generator', '__return_empty_string');

function luxureat_prepare_static_remove_xmlrpc_pingbacks($methods) {
    foreach (array('pingback.ping', 'pingback.extensions.getPingbacks') as $method) {
        unset($methods[$method]);
    }
    return $methods;
}
luxureat_preparation_filter('xmlrpc_methods', 'luxureat_prepare_static_remove_xmlrpc_pingbacks', 999);

function luxureat_prepare_static_restrict_xmlrpc_request() {
    if (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST && (!isset($_GET['for']) || $_GET['for'] !== 'jetpack')) {
        status_header(403);
        nocache_headers();
        exit('XML-RPC is available only for Jetpack.');
    }
}
luxureat_preparation_ignore_hook('init', 'luxureat_prepare_static_restrict_xmlrpc_request', 0);

function luxureat_prepare_static_cookie_samesite_headers() {
    $cookies = array_values(array_filter(headers_list(), function ($header) {
        return stripos($header, 'Set-Cookie:') === 0;
    }));
    if (!$cookies) {
        return;
    }

    header_remove('Set-Cookie');
    foreach ($cookies as $cookie) {
        if (
            stripos($cookie, 'Set-Cookie: wordpress_') === 0 &&
            stripos($cookie, 'samesite=') === false
        ) {
            $cookie .= '; SameSite=Lax';
        }
        header($cookie, false);
    }
}

function luxureat_prepare_static_register_cookie_header_callback() {
    if (function_exists('header_register_callback')) {
        header_register_callback('luxureat_prepare_static_cookie_samesite_headers');
    }
}
luxureat_preparation_ignore_hook('init', 'luxureat_prepare_static_register_cookie_header_callback', 0);

function luxureat_prepare_static_register_routes() {
    foreach (array_keys(luxureat_prepare_static_routes()) as $route) {
        add_rewrite_rule('^' . preg_quote($route, '/') . '/?$', 'index.php?luxureat_path=' . $route, 'top');
    }

    foreach (array_keys(luxureat_prepare_static_aliases()) as $alias) {
        add_rewrite_rule('^' . preg_quote($alias, '/') . '/?$', 'index.php?luxureat_path=' . $alias, 'top');
    }

    add_rewrite_rule('^$', 'index.php?luxureat_path=__home', 'top');
}
luxureat_preparation_ignore_hook('init', 'luxureat_prepare_static_register_routes');

function luxureat_prepare_static_query_vars($vars) {
    $vars[] = 'luxureat_path';
    return $vars;
}
luxureat_preparation_filter('query_vars', 'luxureat_prepare_static_query_vars');

function luxureat_prepare_static_template_include($template) {
    $path = luxureat_prepare_static_current_path();
    $routes = luxureat_prepare_static_routes();
    $aliases = luxureat_prepare_static_aliases();

    if ($path === '' || $path === '__home' || isset($routes[$path]) || isset($aliases[$path])) {
        return get_template_directory() . '/index.php';
    }

    return $template;
}
luxureat_preparation_filter('template_include', 'luxureat_prepare_static_template_include');

function luxureat_prepare_static_flush_rewrites() {
    luxureat_prepare_static_register_routes();
    flush_rewrite_rules();
}
luxureat_preparation_ignore_hook('after_switch_theme', 'luxureat_prepare_static_flush_rewrites');
luxureat_preparation_ignore_hook('switch_theme', 'flush_rewrite_rules');

function luxureat_prepare_static_refresh_changed_routes() {
    $route_version = md5(wp_json_encode(array(luxureat_prepare_static_routes(), luxureat_prepare_static_aliases(), 'ca')));
    if (get_option('luxureat_static_route_version') === $route_version) {
        return;
    }
    flush_rewrite_rules(false);
    if (function_exists('wp_cache_clear_cache')) {
        wp_cache_clear_cache();
    }
    if (function_exists('opcache_invalidate')) {
        opcache_invalidate(get_template_directory() . '/pages/zh/index.php', true);
        opcache_invalidate(get_template_directory() . '/pages/en/index.php', true);
    }
    do_action('litespeed_purge_all');
    update_option('luxureat_static_route_version', $route_version, false);
}
luxureat_preparation_ignore_hook('init', 'luxureat_prepare_static_refresh_changed_routes', 20);
