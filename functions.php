<?php
if (!defined('ABSPATH')) {
    exit;
}

function luxureat_origin_upload_images($content) {
    return preg_replace('~https?://i[0-9]+\.wp\.com/luxureat\.cn/wp-content/uploads/~', 'https://luxureat.cn/wp-content/uploads/', $content);
}
add_filter('rest_json_encode_options', 'luxureat_index_encoding', 10, 2);
add_filter('the_content', 'luxureat_origin_upload_images', PHP_INT_MAX);

function luxureat_native_image_attributes($src, $attachment_id = 0) {
    static $cache = array();
    if (!is_string($src) || strpos($src, home_url('/wp-content/uploads/')) !== 0) return array();
    $url = strtok($src, '?');
    $key = $attachment_id . ':' . $url;
    if (isset($cache[$key])) return $cache[$key];
    $id = $attachment_id ?: attachment_url_to_postid($url);
    $meta = $id ? wp_get_attachment_metadata($id) : false;
    if (!$meta || empty($meta['width']) || empty($meta['height'])) return $cache[$key] = array();
    return $cache[$key] = array('id' => $id, 'width' => $meta['width'], 'height' => $meta['height'], 'srcset' => wp_get_attachment_image_srcset($id, 'full', $meta) ?: '');
}

function luxureat_cms_responsive_images($content) {
    $tags = new WP_HTML_Tag_Processor(luxureat_origin_upload_images($content));
    $portrait = false;
    while ($tags->next_tag()) {
        if ($tags->get_tag() === 'FIGURE') {
            $portrait = in_array('heritage-portrait', explode(' ', (string) $tags->get_attribute('class')), true);
        }
        if ($tags->get_tag() !== 'IMG') continue;
        if ($portrait) {
            $tags->set_attribute('sizes', '(max-width: 600px) calc(50vw - 27px), (max-width: 900px) 22vw, 285px');
            $portrait = false;
        }
        $src = $tags->get_attribute('src');
        $attributes = luxureat_native_image_attributes($src);
        if (!$attributes) continue;
        $id = $attributes['id'];
        if (!$tags->get_attribute('width')) $tags->set_attribute('width', $attributes['width']);
        if (!$tags->get_attribute('height')) $tags->set_attribute('height', $attributes['height']);
        if (!$tags->get_attribute('srcset')) {
            $srcset = $attributes['srcset'];
            if ($srcset) {
                $tags->set_attribute('srcset', $srcset);
                if (!$tags->get_attribute('sizes')) $tags->set_attribute('sizes', '(max-width: 767px) 100vw, 960px');
            }
        }
        if (!$tags->get_attribute('alt')) $tags->set_attribute('alt', get_post_meta($id, '_wp_attachment_image_alt', true));
        if (!$tags->get_attribute('loading')) $tags->set_attribute('loading', 'lazy');
        if ($tags->get_attribute('loading') === 'lazy' && $tags->get_attribute('srcset')) {
            $sizes = $tags->get_attribute('sizes') ?: '100vw';
            if (strpos($sizes, 'auto') !== 0) $tags->set_attribute('sizes', 'auto, ' . $sizes);
        }
        $tags->set_attribute('decoding', 'async');
    }
    $tags = new WP_HTML_Tag_Processor($tags->get_updated_html());
    $inline_background = 0;
    $mobile_backgrounds = '';
    while ($tags->next_tag()) {
        $poster = $tags->get_attribute('poster');
        if (is_string($poster) && $poster !== '' && ($tags->get_attribute('data-lux-autoplay') !== null || $tags->get_attribute('autoplay') !== null) && !preg_match('/(?:^|\s)lux-hero-video(?:\s|$)/', (string) $tags->get_attribute('class'))) {
            $tags->set_attribute('data-lux-poster', $poster);
            $attributes = luxureat_native_image_attributes($poster);
            if ($attributes) {
                foreach (array('width', 'height') as $dimension) if (!$tags->get_attribute($dimension)) $tags->set_attribute($dimension, $attributes[$dimension]);
                if ($attributes['srcset']) $tags->set_attribute('data-lux-poster-srcset', $attributes['srcset']);
                $tags->set_attribute('data-lux-poster-ratio', $attributes['width'] / $attributes['height']);
                $mobile = wp_get_attachment_image_url($attributes['id'], 'medium_large');
                if ($mobile) $tags->set_attribute('data-lux-poster-mobile', luxureat_origin_upload_images($mobile));
            }
            $tags->remove_attribute('poster');
        }
        $style = $tags->get_attribute('style');
        if (is_string($style) && preg_match('~(?:^|;)\s*background-image\s*:\s*url\((["\x27]?)(https?://[^)]+?)\1\)\s*(?:;|$)~i', $style, $match)) {
            $attributes = luxureat_native_image_attributes($match[2]);
            if ($attributes) {
                if ($inline_background++ === 0) {
                    $mobile = wp_get_attachment_image_url($attributes['id'], 'large');
                    if ($mobile && !$tags->get_attribute('data-lux-responsive-bg')) {
                        $large = luxureat_origin_upload_images($mobile);
                        $mobile = !empty($GLOBALS['luxureat_product_listing']) ? luxureat_product_phone_hero($attributes['id'], $large) : $large;
                        $background_id = substr(hash('sha256', $match[2]), 0, 16);
                        $tags->set_attribute('data-lux-responsive-bg', $background_id);
                        $tags->set_attribute('data-lux-bg-phone', $mobile);
                        $tags->set_attribute('data-lux-bg-full', $match[2]);
                        $quoted = str_replace('<', '\\3c ', wp_json_encode($mobile, JSON_UNESCAPED_SLASHES));
                        $selector = '[data-lux-responsive-bg="' . $background_id . '"]';
                        $mobile_backgrounds .= $selector . '{background-image:url(' . $quoted . ')!important}';
                        if ($mobile !== $large) {
                            $backup = str_replace('<', '\\3c ', wp_json_encode($large, JSON_UNESCAPED_SLASHES));
                            $mobile_backgrounds .= '.lux-hero-backup ' . $selector . '{background-image:url(' . $backup . ')!important}';
                        }
                    }
                } elseif (!$tags->get_attribute('data-lux-bg') && !$tags->get_attribute('data-lux-home-bg')) {
                    $tags->set_attribute('data-lux-bg', $match[2]);
                    $style = trim(str_replace($match[0], ';', $style), '; ');
                    if ($style === '') $tags->remove_attribute('style');
                    else $tags->set_attribute('style', $style);
                }
            }
        }
        foreach (array('data-lux-bg', 'data-lux-home-bg') as $attribute) {
            $attributes = luxureat_native_image_attributes($tags->get_attribute($attribute));
            if (!$attributes) continue;
            if (!$tags->get_attribute($attribute . '-srcset') && $attributes['srcset']) $tags->set_attribute($attribute . '-srcset', $attributes['srcset']);
            $tags->set_attribute($attribute . '-ratio', $attributes['width'] / $attributes['height']);
            if (!$tags->get_attribute($attribute . '-mobile')) {
                $mobile = wp_get_attachment_image_url($attributes['id'], 'medium_large');
                if ($mobile) $tags->set_attribute($attribute . '-mobile', luxureat_origin_upload_images($mobile));
            }
        }
    }
    $mobile_style = $mobile_backgrounds === '' ? '' : '<style>@media(max-width:767px){' . $mobile_backgrounds . '}</style>';
    return $mobile_style . $tags->get_updated_html();
}
add_filter('the_content', 'luxureat_cms_responsive_images', PHP_INT_MAX);

function luxureat_first_view_image_preload($content, $product = false) {
    $tags = new WP_HTML_Tag_Processor($content);
    while ($tags->next_tag()) {
        $tag = $tags->get_tag();
        // A picture's authored source selection must stay with the browser.
        if ($tag === 'PICTURE') return '';
        if ($product && ($tag !== 'IMG' || $tags->get_attribute('data-product-main-image') === null)) continue;
        if ($tags->get_attribute('data-lux-responsive-bg')) {
            // Use the very same URLs and breakpoint as the generated CSS.
            $phone = $tags->get_attribute('data-lux-bg-phone');
            $full = $tags->get_attribute('data-lux-bg-full');
            if (!$phone || !$full) return '';
            // Keep the full-screen blog background discoverable, but let the
            // high-priority welcome photo get the first available bandwidth.
            $priority = !empty($GLOBALS['luxureat_inline_blog']) ? 'auto' : 'high';
            $hint = '<link rel="preload" as="image" fetchpriority="' . $priority . '"';
            $mobile_hint = $hint . (!empty($GLOBALS['luxureat_product_listing']) ? ' data-lux-product-hero' : '');
            if ($phone === $full) return $mobile_hint . ' href="' . esc_url($full) . '">';
            return $mobile_hint . ' media="(max-width:767px)" href="' . esc_url($phone) . '">'
                . $hint . ' media="not all and (max-width:767px)" href="' . esc_url($full) . '">';
        }
        if ($tag === 'VIDEO') {
            if (!$tags->get_attribute('poster') || !preg_match('/(?:^|\s)lux-hero-video(?:\s|$)/', (string) $tags->get_attribute('class'))) return '';
            return '<link rel="preload" as="image" fetchpriority="high" href="' . esc_url($tags->get_attribute('poster')) . '">';
        }
        if ($tag !== 'IMG') continue;
        if ($tags->get_attribute('loading') !== 'eager' && $tags->get_attribute('fetchpriority') !== 'high') return '';
        $src = $tags->get_attribute('src');
        if (!$src) return '';
        $link = '<link rel="preload" as="image" fetchpriority="high" href="' . esc_url($src) . '"';
        foreach (array('srcset'=>'imagesrcset', 'sizes'=>'imagesizes') as $from=>$to) {
            $value = $tags->get_attribute($from);
            if ($value) $link .= ' ' . $to . '="' . esc_attr($value) . '"';
        }
        return $link . '>';
    }
    return '';
}
function luxureat_page_image_hint() {
    static $done = false;
    if ($done || !isset($GLOBALS['luxureat_font_view'])) return;
    $done = true;
    // The below-fold event poster has a native responsive picture. Let it
    // load near the viewport without competing with the welcome and hero.
    $hint = luxureat_first_view_image_preload($GLOBALS['luxureat_font_view']);
    if (!empty($GLOBALS['luxureat_product_listing']) && strpos($hint, ' data-lux-product-hero') !== false) {
        wp_print_inline_script_tag(file_get_contents(__DIR__ . '/assets/js/product-first-view.js'));
    }
    echo $hint;
}
add_action('wp_head', 'luxureat_page_image_hint', 1);

// Built pages ship the complete applicable cascade with the HTML. Source
// themes still discover their external stylesheet before starting fonts.
function luxureat_early_page_assets($route) {
    luxureat_page_image_hint();
    $directory = get_template_directory();
    $base = get_template_directory_uri();
    if ($route === 'index' && is_file($directory . '/home.css')) return;
    if ($route === 'blog' && !empty($GLOBALS['luxureat_inline_blog'])) return;
    if ($route !== 'index' && is_readable($directory . '/inner.css')) {
        // Preserve the full cascade if an editor reused a specialized block.
        $view = $GLOBALS['luxureat_font_view'] ?? '';
        $full = $route === 'certification' || strpos($view, 'lux-home-') !== false || strpos($view, 'lux-cert-') !== false;
        $GLOBALS['luxureat_inner_sheet'] = $full ? 'integration.css' : 'inner.css';
        if (!$full && $route === 'product' && !empty($GLOBALS['luxureat_product_listing']) && $view !== '' &&
            is_readable($directory . '/product-list.css') &&
            !preg_match('~\blux-(?:about|academy|blog|brand|channel|collab|contact|event|footprint|gallery|importer|journal|market|new|news|olive|partnership|recipe|recent|topic|vision)-|\bdata-lux-deferred-scripts\b~i', $view)) {
            $GLOBALS['luxureat_inner_sheet'] = 'product-list.css';
        }
        return;
    }
    $styles = array('/integration.css?ver=' . luxureat_asset_version($directory . '/integration.css'));
    if ($route === 'index' || ($route === 'blog' && isset($GLOBALS['luxureat_inline_blog']))) {
        // Source theme fallback when the two listing bundles are absent.
        $styles[] = '/assets/css/tailwind-' . ($route === 'index' ? 'home' : 'site') . '.css?v=20261205-soy-seo-performance2';
        $styles[] = '/assets/css/newsletter.css?v=20261205-soy-seo-performance2';
        if ($route === 'index') $styles[] = '/assets/css/home-editorial.css?v=' . luxureat_asset_version($directory . '/assets/css/home-editorial.css');
    }
    foreach ($styles as $path) echo '<link rel="preload" as="style" href="' . esc_url($base . $path) . '">';
}

function luxureat_inline_style($name) {
    // Only fixed theme files are inlined. Keep their original URL bases.
    if ($name === 'integration') {
        $css = file_get_contents(__DIR__ . '/' . $GLOBALS['luxureat_inner_sheet']);
        $css = str_replace('url("assets/', 'url("' . esc_url(get_template_directory_uri()) . '/assets/', $css);
    } else {
        $css = file_get_contents(__DIR__ . '/assets/css/' . $name . '.css');
        if (strpos($css, 'url("../') !== false) {
            $css = str_replace('url("../', 'url("' . esc_url(get_template_directory_uri()) . '/assets/', $css);
        }
    }
    return '<style data-lux-sheet="' . esc_attr($name) . '">' . $css . '</style>';
}

// Apply one complete cascade before first paint. If the range font sheet
// wins a race against a partial layout, hidden text requests dozens of shards.
function luxureat_home_styles() {
    $css = file_get_contents(__DIR__ . '/home.css');
    echo '<style data-lux-home-styles>' . str_replace('__THEME__', esc_url(get_template_directory_uri()), $css) . '</style>';
}

// Only the two listing templates opt in. Never suppress the detail page
// sheets, or the source theme's styles when built files aren't present.
function luxureat_prepare_blog_styles() {
    $GLOBALS['luxureat_inline_blog'] = is_readable(__DIR__ . '/blog-base.css') && is_readable(__DIR__ . '/blog-reader.css');
}

function luxureat_blog_styles($layer) {
    $file = $layer === 'base' ? '/blog-base.css' : '/blog-reader.css';
    $styles = str_replace('__THEME__', esc_url(get_template_directory_uri()), file_get_contents(__DIR__ . $file));
    return '<style data-lux-blog="' . $layer . '">' . $styles . '</style>';
}

require_once __DIR__ . '/image-cdn.php';
add_action('wp_head', 'luxureat_image_cdn_head', 0);
require_once __DIR__ . '/page-migration.php';
require_once __DIR__ . '/product-hero.php';
require_once __DIR__ . '/chinese-fonts.php';
require_once __DIR__ . '/english-fonts.php';
require_once __DIR__ . '/detail-view.php';
require_once __DIR__ . '/content-runtime.php';
require_once __DIR__ . '/blog-intros.php';
require_once __DIR__ . '/product-detail.php';
require_once __DIR__ . '/product-editor.php';
require_once __DIR__ . '/media-review.php';
require_once __DIR__ . '/recipe-runtime.php';
require_once __DIR__ . '/recipe-editor.php';
require_once __DIR__ . '/event-runtime.php';
require_once __DIR__ . '/event-editor.php';
require_once __DIR__ . '/story-runtime.php';
require_once __DIR__ . '/story-editor.php';
require_once __DIR__ . '/page-background.php';
require_once __DIR__ . '/purchase-guide.php';
require_once __DIR__ . '/shared-content.php';
require_once __DIR__ . '/collection-pages.php';
require_once __DIR__ . '/product-categories.php';
require_once __DIR__ . '/native-seo.php';
require_once __DIR__ . '/reading-metadata-upgrade.php';
require_once __DIR__ . '/legacy-media.php';
require_once __DIR__ . '/native-links.php';
require_once __DIR__ . '/root-metadata.php';
require_once __DIR__ . '/media-cache.php';
require_once __DIR__ . '/knowledge-feed.php';
require_once __DIR__ . '/search-submissions.php';
require_once __DIR__ . '/inquiry-log.php';
add_action('after_setup_theme', function () { add_theme_support('post-thumbnails'); });
// Site search uses the native page excerpt. Let editors maintain it alongside the page.
add_action('init', function () { add_post_type_support('page', 'excerpt'); });

function luxureat_static_routes() {
    // Rebuilding the native catalog invalidates this request's derived layout map.
    $catalog = luxureat_static_seo_catalog(false);
    if (isset($GLOBALS['luxureat_resolved_routes'])) return $GLOBALS['luxureat_resolved_routes'];
    $routes = require get_template_directory() . '/routes.php';
    foreach ($catalog as $route => $meta) {
        if (isset($meta['group'])) {
            $routes[$route] = 'pages/' . $meta['lang'] . '/product.php';
            continue;
        }
        if (!in_array($meta['cms_kind'], array('blog', 'news', 'product', 'recipe'), true)) continue;
        $layout = $meta['product_layout'] ?? $meta['cms_kind'];
        $routes[$route] = 'layouts/' . $meta['lang'] . '/' . $layout . '.php';
    }
    $GLOBALS['luxureat_resolved_routes'] = $routes;
    return $routes;
}

function luxureat_cms_posts($kind) {
    $cache =& $GLOBALS['luxureat_cms_posts'];
    if (isset($cache[$kind])) return $cache[$kind];
    $posts = get_posts(array(
        'post_type' => 'post', 'post_status' => 'publish',
        'numberposts' => -1, 'has_password' => false, 'update_post_term_cache' => false,
        'meta_key' => '_luxureat_kind', 'meta_value' => $kind,
    ));
    $result = array();
    foreach ($posts as $post) {
        $source_id = get_post_meta($post->ID, '_luxureat_source_id', true);
        if (!$source_id) continue;
        $result[$source_id . ':' . get_post_meta($post->ID, '_luxureat_lang', true)] = $post;
    }
    return $cache[$kind] = $result;
}

function luxureat_cms_post($source_id, $lang, $kind) {
    $posts = luxureat_cms_posts($kind);
    return $posts[$source_id . ':' . $lang] ?? null;
}

function luxureat_cms_payload($kind, $language = '') {
    $result = array();
    foreach (luxureat_cms_posts($kind) as $post) {
        $id = get_post_meta($post->ID, '_luxureat_source_id', true);
        $lang = get_post_meta($post->ID, '_luxureat_lang', true);
        if ($language !== '' && $lang !== $language) continue;
        $image = get_the_post_thumbnail_url($post->ID, 'medium_large');
        $record = array(
            'title' => html_entity_decode(get_the_title($post), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'intro' => html_entity_decode(get_the_excerpt($post), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'image' => $image ? luxureat_origin_upload_images($image) : '',
        );
        if ($kind !== 'blog') {
            $record['cmsHtml'] = apply_filters('the_content', $post->post_content);
            if ($kind === 'news') $record['cmsHtml'] = luxureat_catalog_links($record['cmsHtml'], $lang);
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

function luxureat_news_suggestions($source_id, $lang) {
    $choices = array();
    foreach (luxureat_news_data($lang) as $story) {
        if (!empty($story['id']) && $story['id'] !== $source_id && !empty($story[$lang]['title'])) {
            $choices[$story['id']] = $story;
        }
    }
    if (!$choices) return;
    shuffle($choices);
    $heading = $lang === 'zh' ? '推荐阅读' : 'Recommended reading';
    echo '<nav class="lux-brand-news-links" aria-label="' . esc_attr($heading) . '"><strong>' . esc_html($heading) . '</strong>';
    foreach (array_slice($choices, 0, 3) as $story) {
        $route = ($lang === 'zh' ? '' : 'en/') . 'news/' . $story['id'];
        echo '<a href="' . esc_url(luxureat_static_url($route)) . '" data-news-open="' . esc_attr($story['id']) . '">';
        echo $story['cardImage'] ? '<img loading="lazy" decoding="async" src="' . esc_url($story['cardImage']) . '" alt="">' : '<span></span>';
        echo '<span><small>' . esc_html($story[$lang]['category'] ?? '') . '</small><strong>' . esc_html($story[$lang]['title']) . '</strong></span><span aria-hidden="true">→</span></a>';
    }
    echo '</nav>';
}

function luxureat_cms_detail($source_id, $lang, $kind) {
    $post = luxureat_cms_post($source_id, $lang, $kind);
    if (!$post) return false;
    if ($kind === 'news') {
        $image = get_the_post_thumbnail_url($post->ID, 'full');
        $title = get_the_title($post);
        $parent_url = luxureat_static_url($lang . '/brand');
        $category = get_post_meta($post->ID, '_luxureat_news_category', true);
        echo '<main class="lux-article-page" data-text-entry="' . esc_attr($source_id) . '" data-text-kind="' . esc_attr($kind) . '"><nav class="lux-breadcrumb"><a href="' . esc_url($parent_url) . '">' . esc_html($lang === 'zh' ? '品牌新闻' : 'Brand News') . '</a><span> / </span><span>' . esc_html($title) . '</span></nav><article class="lux-brand-news-reader lux-brand-news-seo-page">';
        if ($image) echo '<figure class="lux-brand-news-hero">' . luxureat_origin_upload_images(wp_get_attachment_image(get_post_thumbnail_id($post->ID), 'large', false, array('alt' => get_post_meta(get_post_thumbnail_id($post->ID), '_wp_attachment_image_alt', true) ?: $title, 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async', 'sizes' => '(max-width: 760px) 100vw, 1100px'))) . '</figure>';
        echo '<div class="lux-brand-news-sheet"><header><p class="lux-brand-news-meta"><span>' . esc_html(luxureat_news_date($post, $lang)) . '</span><span>' . esc_html($category) . '</span><span>LuxurEat</span></p><h1 id="lux-article-title">' . esc_html($title) . '</h1><p class="lux-brand-news-intro">' . esc_html(get_the_excerpt($post)) . '</p></header><div class="lux-brand-news-copy lux-cms-prose">' . luxureat_catalog_links(luxureat_origin_upload_images(apply_filters('the_content', $post->post_content)), $lang);
        luxureat_news_suggestions($source_id, $lang);
        echo '</div></div></article></main>';
        return true;
    }
    $title = get_the_title($post);
    $image = get_the_post_thumbnail_url($post->ID, 'full');
    $parent = $kind === 'recipe' ? ($lang === 'zh' ? '食谱艺术' : 'Recipes') : ($lang === 'zh' ? '知识博客' : 'Knowledge Blog');
    $parent_url = luxureat_static_url($lang . '/' . ($kind === 'recipe' ? 'recipe' : 'blog'));
    echo '<main class="lux-article-page" data-text-entry="' . esc_attr($source_id) . '" data-text-kind="' . esc_attr($kind) . '"><nav class="lux-breadcrumb"><a href="' . esc_url($parent_url) . '">' . esc_html($parent) . '</a><span> / </span><span>' . esc_html($title) . '</span></nav>';
    echo '<article class="lux-reader-layout lux-academy-reader"><section class="lux-reader-hero"><div class="lux-reader-hero-copy"><h1 id="lux-article-title">' . esc_html($title) . '</h1><p class="lux-reader-summary">' . esc_html(get_the_excerpt($post)) . '</p></div>';
    if ($image) {
        $cover = $kind === 'blog' ? luxureat_blog_metadata($post) : array();
        $attrs = array('loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async', 'sizes' => '(max-width: 708px) calc(100vw - 28px), (max-width: 840px) 680px, (max-width: 1220px) calc(42.5vw - 34px), 485px');
        if (isset($cover['coverAlt'])) $attrs['alt'] = $cover['coverAlt'];
        echo '<figure class="lux-reader-cover">' . luxureat_origin_upload_images(wp_get_attachment_image(get_post_thumbnail_id($post->ID), 'large', false, $attrs));
        echo '</figure>';
    }
    $content = luxureat_catalog_links(luxureat_origin_upload_images(apply_filters('the_content', $post->post_content)), $lang);
    if ($kind === 'recipe') $content = luxureat_cms_recipe_content($content, $source_id, $image);
    echo '</section><section class="lux-reader-content"><aside class="lux-reader-aside"><a href="' . esc_url($parent_url) . '">' . esc_html($lang === 'zh' ? '返回' . $parent : 'Back to ' . $parent) . '</a></aside><div class="lux-reader-copy lux-cms-prose">' . $content . '</div></section></article></main>';
    return true;
}

function luxureat_static_aliases() {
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
        'our-vision' => 'zh/our-vision',
        'our-vision.html' => 'zh/our-vision',
        'zh/our-vision' => 'zh/our-vision',
        'zh/our-vision.html' => 'zh/our-vision',
        'en/our-vision.html' => 'en/our-vision',
        'about-us' => 'zh/about-us',
        'about-us.html' => 'zh/about-us',
        'journal' => 'zh/about-us',
        'journal.html' => 'zh/about-us',
        'product' => 'zh/product',
        'product.html' => 'zh/product',
        'caviar.html' => 'caviar',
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
        'en/caviar.html' => 'en/caviar',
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
    );
}

function luxureat_static_normalize_path($path) {
    $path = is_string($path) ? $path : '';
    $path = trim($path);
    $path = trim($path, '/');
    $path = preg_replace('#/+#', '/', $path);
    return $path ? $path : '';
}

function luxureat_static_pretty_paths() {
    return array(
        'zh' => '/',
        'zh/product' => '/product/',
        'zh/recipe' => '/recipe/',
        'zh/our-vision' => '/our-vision/',
        'en/our-vision' => '/en/our-vision/',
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

function luxureat_static_url($path = 'zh', $suffix = '') {
    $path = luxureat_static_normalize_path($path);
    $suffix = is_string($suffix) ? $suffix : '';
    $pretty_paths = luxureat_static_pretty_paths();
    $home = untrailingslashit((string) get_option('home'));

    $route = isset($pretty_paths[$path])
        ? $pretty_paths[$path]
        : '/' . $path . '/';
    $url = $home . $route;

    return $url . $suffix;
}

function luxureat_static_current_path() {
    $query_path = get_query_var('luxureat_path');
    if (is_string($query_path) && $query_path !== '') {
        return luxureat_static_normalize_path($query_path);
    }

    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/';
    $request_path = parse_url($request_uri, PHP_URL_PATH);
    $home_path = parse_url((string) get_option('home'), PHP_URL_PATH);

    $request_path = is_string($request_path) ? $request_path : '/';
    $home_path = is_string($home_path) ? $home_path : '/';

    if ($home_path !== '/' && strpos($request_path, $home_path) === 0) {
        $request_path = substr($request_path, strlen($home_path));
    }

    return luxureat_static_normalize_path($request_path);
}

function luxureat_static_is_allowed_public_query($key, $route) {
    if (strpos($key, 'utm_') === 0 || strpos($key, 'attribute_') === 0) {
        return true;
    }

    if (in_array($key, array('gclid', 'dclid', 'fbclid', 'msclkid', '_gl'), true)) {
        return true;
    }

    return in_array($route, array('zh/product', 'en/product'), true) && in_array($key, array('category', 'brand'), true);
}

function luxureat_static_reject_noncanonical_requests() {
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
    $request_path = luxureat_static_normalize_path(is_string($request_path) ? $request_path : '');
    $gone_paths = array('product-category/uncategorized');
    $gone = in_array($request_path, $gone_paths, true);

    $route = $request_path === '' ? 'zh' : $request_path;
    $aliases = luxureat_static_aliases();
    if (isset($aliases[$route])) {
        $route = $aliases[$route];
    }
    $public_route = isset(luxureat_static_routes()[$route]);

    $raw_query = parse_url($request_uri, PHP_URL_QUERY);
    if (!$gone && $public_route && is_string($raw_query) && $raw_query !== '') {
        $decoded_query = rawurldecode($raw_query);
        $gone = preg_match('/^[A-Za-z]=[0-9]{7,}$/', $decoded_query) === 1
            || preg_match('#^[^=&]+/[^=&]+\.html(?:&.*)?$#i', $decoded_query) === 1;

        if (!$gone) {
            $query = array();
            wp_parse_str($raw_query, $query);
            foreach (array_keys($query) as $key) {
                if (!luxureat_static_is_allowed_public_query((string) $key, $route)) {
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
add_action('template_redirect', 'luxureat_static_reject_noncanonical_requests', -200);

function luxureat_static_redirect_legacy_aliases() {
    if (is_admin() || (function_exists('wp_doing_ajax') && wp_doing_ajax())) {
        return;
    }

    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/';
    $request_path = parse_url($request_uri, PHP_URL_PATH);
    $request_path = luxureat_static_normalize_path(is_string($request_path) ? $request_path : '');
    if (preg_match('#^(en/)?events/([a-z0-9-]+)$#', $request_path, $matches) && in_array($matches[2], array('sial-paris-2026', 'roma-bar-show-2026', 'fhc-shanghai-2026', 'cifie-changsha-2026', 'marca-china-2026', 'sial-guangzhou-2026'), true)) {
        $brand_route = empty($matches[1]) ? 'zh/brand' : 'en/brand';
        wp_safe_redirect(luxureat_static_url($brand_route, '#event-' . rawurlencode($matches[2])), 301);
        exit;
    }
    $aliases = luxureat_static_aliases();

    if (isset($aliases[$request_path])) {
        $target_path = $aliases[$request_path];
        $pretty_paths = luxureat_static_pretty_paths();
        $canonical_request_path = isset($pretty_paths[$target_path])
            ? trim($pretty_paths[$target_path], '/')
            : '';
        if ($canonical_request_path === $request_path) {
            return;
        }
        wp_safe_redirect(luxureat_static_url($target_path), 301);
        exit;
    }
}
add_action('template_redirect', 'luxureat_static_redirect_legacy_aliases', -150);

function luxureat_static_disable_consumer_commerce() {
    if (is_admin() || (function_exists('wp_doing_ajax') && wp_doing_ajax())) {
        return;
    }
    $path = luxureat_static_current_path();
    $is_consumer_page = in_array($path, array('cart', 'checkout', 'my-account', 'en/cart', 'en/checkout', 'en/my-account'), true)
        || (function_exists('is_cart') && is_cart())
        || (function_exists('is_checkout') && is_checkout())
        || (function_exists('is_account_page') && is_account_page());
    if (!$is_consumer_page) {
        return;
    }
    $language = $path === 'en' || strpos($path, 'en/') === 0 ? 'en' : 'zh';
    wp_safe_redirect(luxureat_static_url($language . '/product'), 301);
    exit;
}
add_action('template_redirect', 'luxureat_static_disable_consumer_commerce', -50);

function luxureat_static_search_metadata_endpoint() {
    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
    $request_path = parse_url($request_uri, PHP_URL_PATH);
    $files = array(
        '/google053137c136af2773.html' => array('google053137c136af2773.html', 'text/html; charset=UTF-8'),
        '/robots.txt' => array('robots.txt', 'text/plain; charset=UTF-8'),
        '/llms.txt' => array('llms.txt', 'text/plain; charset=UTF-8'),
        '/.well-known/ard.json' => array('.well-known/ard.json', 'application/ard+json; charset=UTF-8'),
        '/sitemap.xml' => array('sitemap.xml', 'application/xml; charset=UTF-8'),
    );

    if (!isset($files[$request_path])) {
        return;
    }

    $native_metadata = luxureat_root_metadata($request_path);
    if (is_string($native_metadata)) {
        status_header(200); nocache_headers(); header('Content-Type: ' . $files[$request_path][1]);
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') echo $native_metadata;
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
add_action('init', 'luxureat_static_search_metadata_endpoint', -100);

function luxureat_static_search_dates_endpoint() {
    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
    if (parse_url($request_uri, PHP_URL_PATH) !== '/luxureat-search-dates.json') return;
    $dates = array();
    foreach (luxureat_cms_posts('blog') as $post) {
        $id = get_post_meta($post->ID, '_luxureat_source_id', true);
        if ($id) $dates[$id] = get_the_date('Y-m-d H:i:s', $post);
    }
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: public, max-age=300, stale-while-revalidate=300');
    echo wp_json_encode($dates);
    exit;
}
add_action('init', 'luxureat_static_search_dates_endpoint', -99);

function luxureat_sogou_site_verification() {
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
add_action('template_redirect', 'luxureat_sogou_site_verification', -100);

function luxureat_baidu_site_verification() {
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
add_action('template_redirect', 'luxureat_baidu_site_verification', -100);

function luxureat_cms_canonical($canonical) {
    if (!is_singular('post') || is_preview()) return $canonical;
    $post = get_queried_object();
    if (!$post || $post->post_status !== 'publish') return $canonical;
    $source = get_post_meta($post->ID, '_luxureat_source_id', true);
    $lang = get_post_meta($post->ID, '_luxureat_lang', true);
    $kind = get_post_meta($post->ID, '_luxureat_kind', true);
    if (!$source || !$lang || !$kind) return $canonical;
    foreach (luxureat_static_seo_catalog(false) as $route => $meta) {
        if (($meta['cms_source'] ?? '') === $source && ($meta['cms_kind'] ?? '') === $kind && $meta['lang'] === $lang) {
            return luxureat_seo_canonical($post, $route);
        }
    }
    return $canonical;
}
add_filter('wpseo_canonical', 'luxureat_cms_canonical');
add_filter('wpseo_opengraph_url', 'luxureat_cms_canonical');

function luxureat_static_disable_yoast_output() {
    $path = luxureat_static_current_path();
    $path = $path === '' || $path === '__home' ? 'zh' : $path;
    $aliases = luxureat_static_aliases();
    $route = isset($aliases[$path]) ? $aliases[$path] : $path;
    if (!isset(luxureat_static_seo_catalog(false)[$route]) || !function_exists('YoastSEO')) {
        return;
    }

    $front_end = YoastSEO()->classes->get(Yoast\WP\SEO\Integrations\Front_End_Integration::class);
    remove_action('wpseo_head', array($front_end, 'present_head'), -9999);
}
add_action('template_redirect', 'luxureat_static_disable_yoast_output', -20);

function luxureat_static_public_plugin_output() {
    $path = luxureat_static_current_path();
    $path = $path === '' || $path === '__home' ? 'zh' : $path;
    $aliases = luxureat_static_aliases();
    $route = isset($aliases[$path]) ? $aliases[$path] : $path;
    $object = get_queried_object();
    $category = isset($object->taxonomy) && $object->taxonomy === 'category';
    if (!isset(luxureat_static_seo_catalog(false)[$route]) && !is_singular(array('post', 'page')) && !$category) return;
    add_filter('jetpack_photon_skip_image', '__return_true');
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
                    remove_action($hook, $callback, $priority);
                }
            }
        }
    }
}
add_action('wp', 'luxureat_static_public_plugin_output', 0);

function luxureat_static_seo_head() {
    $path = luxureat_static_current_path();
    $path = $path === '' || $path === '__home' ? 'zh' : $path;
    $aliases = luxureat_static_aliases();
    $route = isset($aliases[$path]) ? $aliases[$path] : $path;
    $catalog = luxureat_static_seo_catalog(false);
    if (!isset($catalog[$route])) {
        return;
    }

    $meta = $catalog[$route];
    if (!luxureat_content_route_available($route)) return;
    $post = get_post($meta['native_id']);
    $meta += luxureat_route_seo_text($route);
    if (($meta['cms_kind'] ?? '') !== 'page') {
        if ($post) {
            $meta['datePublished'] = get_the_date('c', $post);
            $meta['dateModified'] = $meta['cms_kind'] === 'blog' ? luxureat_blog_modified_date($post) : get_the_modified_date('c', $post);
        }
    }
    if ($post && ($meta['cms_kind'] ?? '') === 'recipe') {
        $article = luxureat_recipe_article($post);
        if (is_wp_error($article)) return;
        $meta = array_replace($meta, luxureat_recipe_seo($article));
    }
    $canonical = luxureat_seo_canonical($post, $route);
    $image = luxureat_seo_image($post);
    $twitter_image = metadata_exists('post', $post->ID, '_yoast_wpseo_twitter-image') || metadata_exists('post', $post->ID, '_yoast_wpseo_twitter-image-id') ? luxureat_seo_image($post, 'twitter') : $image;
    $group = isset($meta['group']);
    if ($group && $meta['group'] !== 'caviar') {
        $image = $twitter_image = $GLOBALS['luxureat_category_image'][$route] ?? '';
    }
    $site = get_option('wpseo_titles', array());
    $site_name = $site['website_name'] ?? get_bloginfo('name');
    $publisher = array('@type'=>'Organization', 'name'=>$site['company_name'] ?? $site_name, 'url'=>luxureat_static_url('zh'));
    $logo = !empty($site['company_logo_id']) ? wp_get_attachment_image_url((int) $site['company_logo_id'], 'full') : '';
    if ($logo) $publisher['logo'] = array('@type'=>'ImageObject', 'url'=>$logo);
    echo '<link rel="canonical" href="' . esc_url($canonical) . '">' . "
";
    if ($meta['indexable'] && !(in_array($route, array('zh/product', 'en/product'), true) && isset($_GET['category']))) {
        echo '<link rel="alternate" hreflang="' . ($meta['lang'] === 'zh' ? 'zh-CN' : 'en') . '" href="' . esc_url($canonical) . '">' . "
";
        $alternate = $catalog[$meta['alternate']] ?? null;
        if ($alternate && $alternate['indexable'] && luxureat_content_route_available($meta['alternate'])) {
            echo '<link rel="alternate" hreflang="' . ($alternate['lang'] === 'zh' ? 'zh-CN' : 'en') . '" href="' . esc_url(luxureat_seo_canonical(get_post($alternate['native_id']), $meta['alternate'])) . '">' . "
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
    echo '<meta property="og:title" content="' . esc_attr($group ? $meta['title'] : luxureat_seo_text($post, '_yoast_wpseo_opengraph-title', $meta['title'])) . '">' . "
";
    echo '<meta property="og:description" content="' . esc_attr($group ? $meta['description'] : luxureat_seo_text($post, '_yoast_wpseo_opengraph-description', $meta['description'])) . '">' . "
";
    echo '<meta property="og:url" content="' . esc_url($canonical) . '">' . "
";
    if ($image !== '') echo '<meta property="og:image" content="' . esc_url($image) . '">' . "
";
    echo '<meta name="twitter:card" content="summary_large_image">' . "
";
    echo '<meta name="twitter:title" content="' . esc_attr($group ? $meta['title'] : luxureat_seo_text($post, '_yoast_wpseo_twitter-title', $meta['title'])) . '">' . "
";
    echo '<meta name="twitter:description" content="' . esc_attr($group ? $meta['description'] : luxureat_seo_text($post, '_yoast_wpseo_twitter-description', $meta['description'])) . '">' . "
";
    if ($twitter_image !== '') echo '<meta name="twitter:image" content="' . esc_url($twitter_image) . '">' . "
";
    $schema = array(
        '@context' => 'https://schema.org',
        '@type' => $content_type,
        'name' => $meta['title'],
        'headline' => $is_article ? $meta['title'] : null,
        'description' => $meta['description'],
        'keywords' => null,
        'url' => $canonical,
        'image' => $image !== '' ? $image : null,
        'inLanguage' => $content_type === 'Product' ? null : ($meta['lang'] === 'zh' ? 'zh-CN' : 'en'),
        'isPartOf' => $content_type === 'Product' ? null : array('@type' => 'WebSite', 'name' => $site_name, 'url' => luxureat_static_url('zh')),
        'sku' => $content_type === 'Product' ? $meta['sku'] : null,
        'brand' => $content_type === 'Product' ? array('@type' => 'Brand', 'name' => $meta['brand']) : null,
        'category' => in_array($content_type, array('Product', 'Recipe'), true) ? $meta['category'] : null,
        'startDate' => $meta['type'] === 'Event' ? $meta['startDate'] : null,
        'endDate' => $meta['type'] === 'Event' ? $meta['endDate'] : null,
        'eventStatus' => $meta['type'] === 'Event' ? 'https://schema.org/EventScheduled' : null,
        'eventAttendanceMode' => $meta['type'] === 'Event' ? 'https://schema.org/OfflineEventAttendanceMode' : null,
        'location' => $meta['type'] === 'Event' ? array('@type' => 'Place', 'name' => $meta['location'], 'address' => array('@type' => 'PostalAddress', 'name' => $meta['location'], 'addressLocality' => $meta['city'], 'addressCountry' => $meta['country'])) : null,
        'organizer' => $meta['type'] === 'Event' ? array('@type' => 'Organization', 'name' => 'LuxurEat', 'url' => luxureat_static_url('zh')) : null,
        'totalTime' => $meta['type'] === 'Recipe' && $meta['totalTime'] ? $meta['totalTime'] : null,
        'recipeYield' => $meta['type'] === 'Recipe' ? $meta['yield'] : null,
        'recipeIngredient' => $meta['type'] === 'Recipe' ? $meta['ingredients'] : null,
        'recipeInstructions' => $meta['type'] === 'Recipe' ? array_map(function ($step) { return array('@type' => 'HowToStep', 'text' => $step); }, $meta['instructions']) : null,
        'nutrition' => $meta['type'] === 'Recipe' && $meta['nutrition'] ? array('@type' => 'NutritionInformation', 'description' => $meta['nutrition']) : null,
        'author' => $meta['type'] === 'Recipe' || $is_article ? array('@type' => 'Organization', 'name' => isset($meta['author']) ? $meta['author'] : $publisher['name'], 'url' => luxureat_static_url('zh')) : null,
        'datePublished' => $is_article && !empty($meta['datePublished']) ? $meta['datePublished'] : null,
        'dateModified' => $is_article && !empty($meta['datePublished']) ? ($meta['dateModified'] ?? $meta['datePublished']) : null,
        'publisher' => $is_article || $content_type === 'WebPage' ? $publisher : null,
    );
    if ($group) {
        $items = luxureat_category_items($meta);
        $schema['mainEntity'] = array('@type'=>'ItemList', 'numberOfItems'=>count($items), 'itemListElement'=>$items);
        $schema['isPartOf'] = array('@type'=>'CollectionPage','url'=>luxureat_static_url($meta['cms_source']));
    }
    $geo_schema = $group ? null : luxureat_seo_geo_schema($post, $route);
    if ($geo_schema === null) {
        if ($is_article || $meta['type'] === 'Recipe') $schema['keywords'] = luxureat_post_keywords($post->ID);
        $schema = array_filter($schema, function ($value) { return $value !== null; });
    } else {
        $schema = $geo_schema;
    }
    if ($schema) echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '</script>' . "
";
    if ($route === 'zh' && $geo_schema === null) {
        echo '<script type="application/ld+json">' . wp_json_encode(array('@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => $site_name, 'url' => luxureat_static_url('zh')), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '</script>' . "
";
    }
    $parent_slugs = array('Article' => 'blog', 'NewsArticle' => 'brand', 'Event' => 'brand', 'Recipe' => 'recipe');
    $trail = array();
    if ($schema && ($group || $content_type === 'Product')) {
        $trail = luxureat_catalogue_trail($route);
    } elseif ($schema && isset($parent_slugs[$content_type])) {
        $is_zh = $meta['lang'] === 'zh';
        $parent_route = ($is_zh ? 'zh/' : 'en/') . $parent_slugs[$content_type];
        $parent_names = array(
            'Article' => $is_zh ? '知识博客' : 'Knowledge Blog',
            'NewsArticle' => $is_zh ? '品牌新闻' : 'Brand News',
            'Event' => $is_zh ? '品牌新闻' : 'Brand News',
            'Recipe' => $is_zh ? '食谱艺术' : 'Recipes',
        );
        $label = $meta['title'];
        if ($content_type === 'NewsArticle') {
            $nodes = $schema['@graph'] ?? array($schema);
            $key = is_array($nodes) ? luxureat_schema_page_node_key($nodes, 'NewsArticle', $canonical) : null;
            if ($key !== null && is_string($nodes[$key]['name'] ?? null)) $label = $nodes[$key]['name'];
        }
        $trail = array(
            array('@type' => 'ListItem', 'position' => 1, 'name' => $is_zh ? '首页' : 'Home', 'item' => luxureat_static_url($is_zh ? 'zh' : 'en')),
            array('@type' => 'ListItem', 'position' => 2, 'name' => $parent_names[$content_type], 'item' => luxureat_static_url($parent_route)),
            array('@type' => 'ListItem', 'position' => 3, 'name' => preg_replace('/ \| LuxurEat$/', '', $label), 'item' => $canonical),
        );
    }
    if ($trail) {
        $breadcrumb = array('@context'=>'https://schema.org', '@type'=>'BreadcrumbList', 'itemListElement'=>$trail);
        echo '<script type="application/ld+json">' . wp_json_encode($breadcrumb, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '</script>' . "
";
    }
}
remove_action('wp_head', 'rel_canonical');
add_action('wp_head', 'luxureat_static_seo_head', 1);

// These cards are built by deferred scripts. Use the same WP candidates in
// the head so the first phone rows can load while the scripts are in flight.
function luxureat_phone_card_hint($src, $srcset = '', $sizes = 'calc(100vw - 48px)') {
    if (!$src) return;
    add_action('wp_head', function () use ($src, $srcset, $sizes) {
        echo '<link rel="preload" as="image" media="(max-width: 480px)" href="' . esc_url($src) . '"';
        if ($srcset) echo ' imagesrcset="' . esc_attr($srcset) . '" imagesizes="' . esc_attr($sizes) . '"';
        echo '>';
    }, 2);
}

// Match the images inserted by the deferred catalogue scripts. Avoid
// preloading a fixed first row when the URL selects a different list.
function luxureat_desktop_card_hint($src, $srcset = '') {
    if (!$src) return;
    add_action('wp_head', function () use ($src, $srcset) {
        echo '<link rel="preload" as="image" media="(min-width: 1024px)" href="' . esc_url($src) . '"';
        if ($srcset) echo ' imagesrcset="' . esc_attr($srcset) . '" imagesizes="max(380px, 33vw)"';
        echo '>';
    }, 2);
}

function luxureat_static_assets() {
    $theme_dir = get_template_directory();
    $theme_uri = get_template_directory_uri();
    $path = luxureat_static_current_path();
    $path = $path === '' || $path === '__home' ? 'zh' : $path;
    $aliases = luxureat_static_aliases();
    $path = isset($aliases[$path]) ? $aliases[$path] : $path;

    wp_enqueue_style(
        'luxureat-integration',
        $theme_uri . '/integration.css',
        array(),
        luxureat_asset_version($theme_dir . '/integration.css')
    );
    if (in_array($path, array('zh/our-vision', 'en/our-vision'), true)) {
        wp_enqueue_style('luxureat-our-vision', $theme_uri . '/assets/css/our-vision.css', array('luxureat-integration'), luxureat_asset_version($theme_dir . '/assets/css/our-vision.css'));
    }


    wp_enqueue_style('luxureat-buttons', $theme_uri . '/assets/css/buttons.css', array('luxureat-integration'), luxureat_asset_version($theme_dir . '/assets/css/buttons.css'));

    $catalog = array(
        'image-variants' => array('src' => false, 'dependencies' => array()),
        'certification-ui' => array('src' => 'assets/js/certification-ui.js', 'dependencies' => array()),
        'market-insights-ui' => array('src' => 'assets/js/market-insights.js', 'dependencies' => array()),
        'import-export-ui' => array('src' => 'assets/js/import-export.js', 'dependencies' => array()),
        'product-data' => array('src' => false, 'dependencies' => array()),
        'event-data' => array('src' => false, 'dependencies' => array()),
        'gallery-data' => array('src' => false, 'dependencies' => array()),
        'brand-news-data' => array('src' => false, 'dependencies' => array()),
        'journal-data' => array('src' => false, 'dependencies' => array()),
        'academy-index' => array('src' => false, 'dependencies' => array()),
        'brand-data' => array('src' => false, 'dependencies' => array()),
        'core' => array('src' => 'assets/js/core.js', 'dependencies' => array('image-variants')),
        'content-links' => array('src' => 'assets/js/content-links.js', 'dependencies' => array()),
        'search' => array('src' => 'assets/js/search.js', 'dependencies' => array()),
        'chat' => array('src' => 'assets/js/chat.js', 'dependencies' => array('core')),
        'home-interactions' => array('src' => 'assets/js/home-interactions.js', 'dependencies' => array()),
        'new-arrivals' => array('src' => 'assets/js/new-arrivals.js', 'dependencies' => array()),
        'reader-share' => array('src' => 'assets/js/reader-share.js', 'dependencies' => array('core', 'content-links')),
        'products' => array('src' => 'assets/js/products.js', 'dependencies' => array('product-data', 'reader-share')),
        'product-compare' => array('src' => 'assets/js/product-compare.js', 'dependencies' => array('reader-share')),
        'buy-soon' => array('src' => 'assets/js/buy-soon.js', 'dependencies' => array()),
        'events' => array('src' => 'assets/js/events.js', 'dependencies' => array()),
        'gallery' => array('src' => 'assets/js/gallery.js', 'dependencies' => array('event-data', 'gallery-data')),
        'journal' => array('src' => 'assets/js/journal.js', 'dependencies' => array('journal-data', 'reader-share')),
        'academy' => array('src' => 'assets/js/academy.js', 'dependencies' => array('academy-index', 'reader-share')),
        'brand' => array('src' => 'assets/js/brand.js', 'dependencies' => array('brand-data')),
    );
    $assets_by_path = array(
        'zh' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'home-interactions', 'buy-soon'),
        'zh/our-vision' => array('image-variants', 'core', 'content-links', 'search', 'chat'),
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
        'en/our-vision' => array('image-variants', 'core', 'content-links', 'search', 'chat'),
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
    );
    if (in_array($path, array('zh', 'en'), true) && strpos($GLOBALS['luxureat_font_view'] ?? '', 'data-event-carousel-step') !== false) {
        $assets_by_path[$path][] = 'events';
    }
    $native = luxureat_static_seo_catalog(false)[$path] ?? null;
    if (isset($native['group'])) $path = $native['cms_source'];
    if ($native && $native['cms_kind'] !== 'page') {
        $assets_by_path[$path] = array('image-variants', 'core', 'content-links', 'search');
        if ($native['cms_kind'] === 'product') {
            // Permalinks render their own product. The full index belongs to the catalogue.
            $catalog['products']['dependencies'] = array('reader-share');
            array_push($assets_by_path[$path], 'buy-soon', 'reader-share', 'products', 'chat');
        }
    }
    $detail_assets = array(
        'recipe' => array('journal-data', 'reader-share', 'journal'),
        'news' => array('event-data', 'gallery-data', 'brand-news-data', 'journal-data', 'reader-share', 'journal'),
        'blog' => array('academy-index', 'reader-share', 'academy'),
    );
    if (isset($detail_assets[$native['cms_kind'] ?? ''])) {
        $assets_by_path[$path] = array_merge($assets_by_path[$path], $detail_assets[$native['cms_kind']]);
    }
    if (is_category()) $assets_by_path[$path] = array('image-variants', 'core', 'content-links', 'search', 'chat');
    if (in_array('reader-share', $assets_by_path[$path] ?? array(), true)) {
        wp_enqueue_style('luxureat-reader-share', $theme_uri . '/assets/css/reader-share.css', array('luxureat-integration'), luxureat_asset_version($theme_dir . '/assets/css/reader-share.css'));
    }
    if (in_array($path, array('zh/product', 'en/product'), true) || ($native['cms_kind'] ?? '') === 'product') {
        $assets_by_path[$path][] = 'product-compare';
        wp_enqueue_style('luxureat-product-compare', $theme_uri . '/assets/css/product-compare.css', array('luxureat-integration'), luxureat_asset_version($theme_dir . '/assets/css/product-compare.css'));
    }


    // A slow search or chat download must not hold up the catalogue scripts
    // in the browser's ordered defer queue. Preserve their own dependencies.
    $handles = $assets_by_path[$path] ?? array('image-variants', 'core', 'content-links');
    $utilities = array('search', 'chat');
    $handles = array_merge(array_diff($handles, $utilities), array_intersect($handles, $utilities));
    foreach ($handles as $handle) {
        if (!isset($catalog[$handle])) {
            continue;
        }
        if (in_array($handle, array('image-variants','brand-data'), true)) { wp_register_script('luxureat-' . $handle, false, array(), null, true); wp_enqueue_script('luxureat-' . $handle); continue; }
        if ($handle === 'event-data') {
            wp_register_script('luxureat-event-utils', $theme_uri . '/assets/js/event-utils.js', array(), luxureat_asset_version($theme_dir . '/assets/js/event-utils.js'), true);
            wp_register_script('luxureat-event-data', false, array('luxureat-event-utils'), null, true);
            wp_enqueue_script('luxureat-event-data');
            $events = luxureat_event_data(strpos($path, 'en') === 0 ? 'en' : 'zh');
            foreach ($events['events'] as &$event) {
                $event['cardImageHtml'] = luxureat_cdn_images($event['cardImageHtml']);
            }
            unset($event);
            if (in_array($path, array('zh/brand', 'en/brand'), true)) {
                $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Shanghai')))->format('Y-m-d');
                $active = luxureat_home_active_events($events['events'], $today);
                $first = end($active);
                if (!empty($first['cardImageHtml'])) luxureat_phone_card_hint($first['cardImageMobile']);
            }
            wp_add_inline_script('luxureat-event-data', 'window.LUXUREAT_EVENT_DATA = ' . wp_json_encode($events, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';');
            continue;
        }
        if ($handle === 'product-data') {
            wp_register_script('luxureat-product-data', false, array(), null, true);
            wp_enqueue_script('luxureat-product-data');
            $products = luxureat_product_data(strpos($path, 'en') === 0 ? 'en' : 'zh');
            if (in_array($path, array('zh/product', 'en/product'), true) && !isset($_GET['category']) && !isset($_GET['brand']) && !isset($_GET['product'])) {
                $group = $native['group'] ?? 'all';
                $count = 0;
                foreach ($products['products'] as $card) {
                    if ($group !== 'all' && !in_array($group, $card['categories'] ?? array($card['category'] ?? ''), true)) continue;
                    $src = $card['thumbnail'] ?: $card['image'];
                    if ($group === 'all' && empty($GLOBALS['luxureat_product_listing'])) luxureat_phone_card_hint($src, $card['imageSrcset']);
                    luxureat_desktop_card_hint($src, $card['imageSrcset']);
                    if (++$count === 2) break;
                }
            }
            wp_add_inline_script('luxureat-product-data', 'window.LUXUREAT_PRODUCT_DATA = ' . wp_json_encode($products, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';');
            continue;
        }
        if ($handle === 'brand-news-data') {
            wp_register_script('luxureat-brand-news-data', false, array(), null, true);
            wp_enqueue_script('luxureat-brand-news-data');
            wp_add_inline_script('luxureat-brand-news-data', 'window.LUXUREAT_BRAND_NEWS = ' . wp_json_encode(luxureat_news_data(strpos($path, 'en') === 0 ? 'en' : 'zh'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';');
            continue;
        }
        if ($handle === 'gallery-data') {
            wp_register_script('luxureat-gallery-data', false, array(), null, true);
            wp_enqueue_script('luxureat-gallery-data');
            $gallery = luxureat_gallery_data(strpos($path, 'en') === 0 ? 'en' : 'zh');
            if (in_array($path, array('zh/gallery', 'en/gallery'), true)) {
                foreach (array_slice($gallery, 0, 4) as $item) luxureat_phone_card_hint($item['phoneThumbnail'], $item['imageSrcset'], 'calc(50vw - 24px)');
            }
            wp_add_inline_script('luxureat-gallery-data', 'window.LUXUREAT_GALLERY_DATA = ' . wp_json_encode($gallery, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';');
            continue;
        }
        if ($handle === 'journal-data') {
            wp_register_script('luxureat-journal-data', false, array(), null, true);
            wp_enqueue_script('luxureat-journal-data');
            $language = strpos($path, 'en') === 0 ? 'en' : 'zh';
            $articles = array_merge((array) luxureat_story_data($language)['articles'], (array) luxureat_recipe_data($language)['articles']);
            wp_add_inline_script('luxureat-journal-data', 'window.LUXUREAT_ARTICLE_DATA = {articles:' . wp_json_encode((object) $articles, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '};');
            continue;
        }
        if ($handle === 'academy-index') {
            wp_register_script('luxureat-academy-index', false, array(), null, true);
            wp_enqueue_script('luxureat-academy-index');
            $academy_lang = strpos($path, 'en') === 0 ? 'en' : 'zh';
            // Standalone articles already render their title, lead and body on the server.
            // Keep listing pages self-contained for immediate search and filtering.
            if (($native['cms_kind'] ?? '') === 'blog') {
                wp_add_inline_script('luxureat-academy-index', 'window.LUXUREAT_ACADEMY_URL = ' . wp_json_encode(rest_url('luxureat/v1/academy/' . $academy_lang)) . ';');
                continue;
            }
            $academy = luxureat_academy_data($academy_lang);
            if (in_array($path, array('zh/blog', 'en/blog'), true) && !isset($_GET['topic']) && !isset($_GET['q']) && !isset($_GET['article'])) {
                $cards = (array) $academy['articles'];
                $first = reset($cards);
                $cover = $first['image'] ?? '';
                $srcset = $first['imageSrcset'] ?? '';
                luxureat_desktop_card_hint($cover, $srcset);
                // Share the first card with the latest rail, behind the welcome and hero.
                if ($cover) add_action('wp_head', function () use ($cover, $srcset) {
                    echo '<link rel="preload" as="image" media="(max-width: 767px)" fetchpriority="low" href="' . esc_url($cover) . '"';
                    if ($srcset) echo ' imagesrcset="' . esc_attr($srcset) . '" imagesizes="calc(100vw - 48px)"';
                    echo '>';
                }, 2);
            }
            $academy['topicIntros'] = luxureat_blog_index_intros($academy_lang);
            wp_add_inline_script('luxureat-academy-index', 'window.LUXUREAT_ACADEMY_DATA = ' . wp_json_encode($academy, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '; window.LUXUREAT_ARTICLE_DATA = window.LUXUREAT_ARTICLE_DATA || {articles:{}}; Object.assign(window.LUXUREAT_ARTICLE_DATA.articles, window.LUXUREAT_ACADEMY_DATA.articles);');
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
        $version = luxureat_asset_version($source);
        if (in_array($path, array('zh/product', 'en/product', 'zh/blog', 'en/blog'), true) && in_array($handle, array('core', 'content-links', 'reader-share', 'products', 'academy'), true)) {
            $url = $theme_uri . '/' . $script['src'] . '?ver=' . $version;
            // The catalog is below the phone hero. Keep its deferred script
            // in the original order, but only preload it for wider layouts.
            $wide_only = !empty($GLOBALS['luxureat_product_listing']) && $handle !== 'core';
            add_action('wp_head', function () use ($url, $wide_only) {
                $media = $wide_only ? ' media="(min-width:768px)"' : '';
                echo '<link rel="preload" as="script"' . $media . ' href="' . esc_url($url) . '">';
            }, 2);
        }
        wp_enqueue_script(
            'luxureat-' . $handle,
            $theme_uri . '/' . $script['src'],
            $dependencies,
            $version,
            true
        );
        $cms_kinds = array( 'academy-index' => 'blog', 'gallery-data' => 'gallery', 'brand-news-data' => 'news');
        if (isset($cms_kinds[$handle])) {
            $kind = $cms_kinds[$handle];
            wp_add_inline_script('luxureat-' . $handle,
                'window.LUXUREAT_CMS = window.LUXUREAT_CMS || {}; window.LUXUREAT_CMS[' . wp_json_encode($kind) . '] = ' . wp_json_encode(luxureat_cms_payload($kind, strpos($path, 'en') === 0 ? 'en' : 'zh'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';',
                'after');
        }
        if (in_array($handle, array('journal', 'core'), true)) {
            wp_add_inline_script('luxureat-' . $handle, 'window.LUXUREAT_WP_RECIPE_INDEX = ' . wp_json_encode(rest_url('luxureat/v1/recipes/' . (strpos($path, 'en') === 0 ? 'en' : 'zh'))) . ';', 'before');
        }
        if ($handle === 'search') {
            wp_add_inline_script('luxureat-search', 'window.LUXUREAT_WP_SEARCH = ' . wp_json_encode(rest_url('luxureat/v1/search/' . (strpos($path, 'en') === 0 ? 'en' : 'zh'))) . ';', 'before');
        }
        if (in_array($handle, array('academy', 'journal', 'products', 'core'), true)) {
            wp_add_inline_script('luxureat-' . $handle, 'window.LUXUREAT_WP_CONTENT = ' . wp_json_encode(rest_url('luxureat/v1/content/')) . ';', 'before');
        }
        if ($handle === 'core') {
            $paths = array();
            foreach (luxureat_static_seo_catalog(false) as $key=>$entry) {
                if (isset($entry['group']) && $entry['lang'] === (strpos($path,'en/') === 0 || $path === 'en' ? 'en':'zh')) {
                    $paths[$entry['group']] = wp_parse_url(luxureat_static_url($key), PHP_URL_PATH);
                }
            }
            wp_add_inline_script('luxureat-core', 'window.LUXUREAT_CATEGORY_PATHS = ' . wp_json_encode($paths, JSON_HEX_TAG) . ';', 'before');
            wp_localize_script('luxureat-core', 'LuxureatNewsletter', array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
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
add_action('wp_enqueue_scripts', 'luxureat_static_assets');
// Use ordinary document navigation while investigating refresh-only blank pages.
add_filter('wp_speculation_rules_configuration', '__return_null');

function luxureat_static_trim_plugin_assets() {
    $path = luxureat_static_current_path();
    $aliases = luxureat_static_aliases();
    $path = isset($aliases[$path]) ? $aliases[$path] : ($path === '' ? 'zh' : $path);
    if (!isset(luxureat_static_routes()[$path])) {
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
add_action('wp_enqueue_scripts', 'luxureat_static_trim_plugin_assets', 999);
add_action('wp_print_styles', 'luxureat_static_trim_plugin_assets', PHP_INT_MAX);
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('wp_enqueue_scripts', 'wp_enqueue_emoji_styles');
add_filter('emoji_svg_url', '__return_false');

function luxureat_static_resource_hints($urls, $relation_type) {
    if ($relation_type !== 'preconnect') {
        return $urls;
    }
    return array_values(array_filter($urls, function ($url) {
        $href = is_array($url) && isset($url['href']) ? $url['href'] : $url;
        return !preg_match('#^(?:(?:https?:)?//)?[ic]0\.wp\.com/?$#i', (string) $href);
    }));
}
add_filter('wp_resource_hints', 'luxureat_static_resource_hints', PHP_INT_MAX, 2);

function luxureat_static_filter_plugin_style($html, $handle) {
    $path = luxureat_static_current_path();
    $aliases = luxureat_static_aliases();
    $path = isset($aliases[$path]) ? $aliases[$path] : ($path === '' ? 'zh' : $path);
    if (!empty($GLOBALS['luxureat_inline_blog'])) {
        if ($handle === 'luxureat-integration') return luxureat_blog_styles('reader');
        if (in_array($handle, array('luxureat-buttons', 'luxureat-reader-share'), true)) return '';
    }
    if (in_array($path, array('zh', 'en', '__home'), true) && is_file(__DIR__ . '/home.css') &&
        in_array($handle, array('luxureat-integration', 'luxureat-buttons'), true)) return '';
    if ($handle === 'luxureat-integration' && !empty($GLOBALS['luxureat_inner_sheet'])) return luxureat_inline_style('integration');
    if (in_array($handle, array('luxureat-buttons', 'luxureat-reader-share', 'luxureat-product-compare', 'luxureat-our-vision'), true)) {
        return luxureat_inline_style(substr($handle, strlen('luxureat-')));
    }
    if (isset(luxureat_static_routes()[$path]) && in_array($handle, array('wc-blocks-style', 'woocommerce-inline'), true)) {
        return '';
    }
    return $html;
}
add_filter('style_loader_tag', 'luxureat_static_filter_plugin_style', PHP_INT_MAX, 2);

function luxureat_static_delay_analytics($tag, $handle, $src) {
    $path = luxureat_static_current_path();
    $aliases = luxureat_static_aliases();
    $path = isset($aliases[$path]) ? $aliases[$path] : ($path === '' ? 'zh' : $path);
    if ($handle === 'google_gtagjs' && isset(luxureat_static_routes()[$path])) {
        return '<template data-lux-analytics-scripts>' . $tag . '</template>';
    }
    return $tag;
}
add_filter('script_loader_tag', 'luxureat_static_delay_analytics', PHP_INT_MAX, 3);

function luxureat_static_bot_challenge() {
    $payload = time() . '.' . wp_generate_password(16, false, false);
    return $payload . '.' . hash_hmac('sha256', $payload, wp_salt('nonce'));
}

function luxureat_static_verify_bot_challenge() {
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




function luxureat_static_mailpoet_subscribe($email) {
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

function luxureat_static_newsletter_challenge_ajax() {
    nocache_headers();
    wp_send_json_success(array('nonce' => wp_create_nonce('luxureat_newsletter'), 'botChallenge' => luxureat_static_bot_challenge()));
}
add_action('wp_ajax_nopriv_luxureat_newsletter_challenge', 'luxureat_static_newsletter_challenge_ajax');
add_action('wp_ajax_luxureat_newsletter_challenge', 'luxureat_static_newsletter_challenge_ajax');

function luxureat_static_newsletter_ajax() {
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'luxureat_newsletter')) {
        wp_send_json_error(array('message' => "请刷新页面后重试。
Please refresh the page and try again."), 403);
    }
    if (!empty($_POST['company']) || !luxureat_static_verify_bot_challenge()) {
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
    $subscribed = luxureat_static_mailpoet_subscribe($email);
    if (is_wp_error($subscribed)) {
        wp_send_json_error(array('message' => "订阅失败，请稍后再试。
Subscription failed. Please try again later."), 503);
    }
    set_transient($rate_key, '1', 10 * MINUTE_IN_SECONDS);
    wp_send_json_success(array('state' => 'confirmation_sent', 'message' => "如果该邮箱尚未订阅，确认邮件将会发送。请检查收件箱或垃圾邮件。
If this email is not already subscribed, a confirmation message will be sent. Please check your inbox or spam folder."));
}
add_action('wp_ajax_nopriv_luxureat_newsletter', 'luxureat_static_newsletter_ajax');
add_action('wp_ajax_luxureat_newsletter', 'luxureat_static_newsletter_ajax');


function luxureat_static_contact_ajax() {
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
    if ($is_b2b_quote) {
        $inquiry_labels += array(
            '海外品牌进入中国' => 'Ingresso di un marchio nel mercato cinese',
            '从中国采购与出口' => 'Approvvigionamento in Cina per esportazione',
            'Bringing a brand to China' => 'Ingresso di un marchio nel mercato cinese',
            'Sourcing from China for export' => 'Approvvigionamento in Cina per esportazione',
        );
    }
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
    $recipient = get_option('admin_email');
    $fields = compact('recipient', 'inquiry_type', 'name', 'company', 'product_industry', 'phone', 'email');
    $fields['message'] = $content;
    if ($is_b2b_quote) $fields += compact('estimated_quantity', 'delivery_market', 'target_date');
    $fields += luxureat_inquiry_attribution($is_b2b_quote);
    $ref = luxureat_inquiry_save($is_b2b_quote, $is_zh, $fields);
    if ($ref) $subject = '[' . $ref . '] ' . $subject;
    try {
        $accepted = wp_mail($recipient, $subject, $body, $headers);
    } catch (Throwable $e) {
        // A provider exception may occur after handoff. Do not retry or claim delivery.
        $accepted = null;
    }
    if ($accepted !== null) luxureat_inquiry_transport($ref, $accepted);
    if (!$accepted) {
        wp_send_json_error(array('message' => $message('暂时无法发送，请稍后再试。', 'Your message could not be sent. Please try again later.')), 500);
    }
    set_transient($rate_key, 1, 30);
    wp_send_json_success(array('message' => $message('信息已发送，我们会尽快与您联系。', 'Your message has been sent. We will be in touch soon.')));
}
add_action('wp_ajax_nopriv_luxureat_contact', 'luxureat_static_contact_ajax');
add_action('wp_ajax_luxureat_contact', 'luxureat_static_contact_ajax');



function luxureat_static_defer_scripts($tag, $handle) {
    if (strpos($handle, 'luxureat-') !== 0) {
        return $tag;
    }
    $scripts = new WP_HTML_Tag_Processor($tag);
    while ($scripts->next_tag('SCRIPT')) {
        if ($scripts->get_attribute('src') !== null && $scripts->get_attribute('defer') === null) $scripts->set_attribute('defer', true);
    }
    return $scripts->get_updated_html();
}
add_filter('script_loader_tag', 'luxureat_static_defer_scripts', 10, 2);

function luxureat_static_cache_headers($headers) {
    $headers['Content-Security-Policy'] = "frame-ancestors 'self'; base-uri 'self'; object-src 'none'; upgrade-insecure-requests";
    $headers['Content-Security-Policy-Report-Only'] = "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'; script-src 'self' 'unsafe-inline' https://www.googletagmanager.com https://www.google-analytics.com; style-src 'self' 'unsafe-inline'; img-src 'self' data: https://*.openstreetmap.org https://*.wp.com https://res.cloudinary.com/nxrm8igf/image/fetch/; font-src 'self' data: https://res.cloudinary.com/nxrm8igf/raw/upload/; connect-src 'self' https://www.google-analytics.com https://*.google-analytics.com https://*.wp.com; frame-src 'self' https://trufflebar.com https://*.google.com; media-src 'self'; upgrade-insecure-requests";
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
add_filter('wp_headers', 'luxureat_static_cache_headers');

function luxureat_static_hide_server_version() {
    header_remove('X-Powered-By');
    if (!is_admin() && !is_user_logged_in()) {
        header('Cache-Control: public, max-age=300, s-maxage=300, stale-while-revalidate=300', true);
    }
}
add_action('send_headers', 'luxureat_static_hide_server_version', PHP_INT_MAX);
remove_action('wp_head', 'wp_generator');
remove_action('wp_head', 'rsd_link');
add_filter('the_generator', '__return_empty_string');

function luxureat_static_remove_xmlrpc_pingbacks($methods) {
    foreach (array('pingback.ping', 'pingback.extensions.getPingbacks') as $method) {
        unset($methods[$method]);
    }
    return $methods;
}
add_filter('xmlrpc_methods', 'luxureat_static_remove_xmlrpc_pingbacks', 999);

function luxureat_static_restrict_xmlrpc_request() {
    if (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST && (!isset($_GET['for']) || $_GET['for'] !== 'jetpack')) {
        status_header(403);
        nocache_headers();
        exit('XML-RPC is available only for Jetpack.');
    }
}
add_action('init', 'luxureat_static_restrict_xmlrpc_request', 0);

function luxureat_static_cookie_samesite_headers() {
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

function luxureat_static_register_cookie_header_callback() {
    if (function_exists('header_register_callback')) {
        header_register_callback('luxureat_static_cookie_samesite_headers');
    }
}
add_action('init', 'luxureat_static_register_cookie_header_callback', 0);

function luxureat_static_rewrite_rules() {
    $rules = array();
    foreach (array(luxureat_static_routes(), luxureat_static_aliases()) as $paths) {
        foreach ($paths as $path => $target) {
            $rules['^' . preg_quote($path, '/') . '/?$'] = 'index.php?luxureat_path=' . $path;
        }
    }
    $rules['^$'] = 'index.php?luxureat_path=__home';
    return $rules;
}

function luxureat_static_register_routes() {
    foreach (luxureat_static_rewrite_rules() as $pattern => $query) {
        add_rewrite_rule($pattern, $query, 'top');
    }
}
add_action('init', 'luxureat_static_register_routes');

function luxureat_static_query_vars($vars) {
    $vars[] = 'luxureat_path';
    return $vars;
}
add_filter('query_vars', 'luxureat_static_query_vars');

function luxureat_static_template_include($template) {
    $path = luxureat_static_current_path();
    $routes = luxureat_static_routes();
    $aliases = luxureat_static_aliases();

    if ($path === '' || $path === '__home' || isset($routes[$path]) || isset($aliases[$path])) {
        return get_template_directory() . '/index.php';
    }

    return $template;
}
add_filter('template_include', 'luxureat_static_template_include');

function luxureat_static_flush_rewrites() {
    luxureat_static_register_routes();
    flush_rewrite_rules();
}
add_action('after_switch_theme', 'luxureat_static_flush_rewrites');
add_action('switch_theme', 'flush_rewrite_rules');

function luxureat_static_refresh_changed_routes() {
    // Keep cache purges tied to deployments and routing changes. Only rebuild
    // WordPress permalinks when the actual ordered rewrite rules change.
    $previous = get_option('luxureat_static_route_version');
    $route_version = array(
        'build' => 'e2ce039efd70f7e6c9d9f5dab4337e70859b6191',
        'routes' => md5(wp_json_encode(array(luxureat_static_routes(), luxureat_static_aliases()))),
    );
    if (is_array($previous) && isset($previous['rules']) &&
        ($previous['build'] ?? null) === $route_version['build'] &&
        ($previous['routes'] ?? null) === $route_version['routes']) return;
    $route_version['rules'] = md5(wp_json_encode(luxureat_static_rewrite_rules()));
    if (!get_option('luxureat_reading_metadata_upgraded_v1') && !wp_next_scheduled('luxureat_upgrade_reading_metadata')) {
        wp_schedule_single_event(time(), 'luxureat_upgrade_reading_metadata');
    }
    // A legacy scalar version has no rule fingerprint. Refresh once on upgrade.
    if (!is_array($previous) || ($previous['rules'] ?? null) !== $route_version['rules']) {
        flush_rewrite_rules(false);
    }
    if (function_exists('wp_cache_clear_cache')) {
        wp_cache_clear_cache();
    }
    if (function_exists('opcache_invalidate')) {
        opcache_invalidate(get_template_directory() . '/pages/zh/index.php', true);
        opcache_invalidate(get_template_directory() . '/pages/en/index.php', true);
    }
    do_action('litespeed_purge_all');
    luxureat_queue_root_metadata();
    update_option('luxureat_static_route_version', $route_version, false);
}
add_action('init', 'luxureat_static_refresh_changed_routes', 20);
