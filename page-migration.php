<?php
if (!defined('ABSPATH')) exit;

function luxureat_migration_manifest() {
    static $manifest;
    if (!isset($manifest)) $manifest = json_decode(file_get_contents(__DIR__ . '/migration-pages.json'), true);
    return is_array($manifest) ? $manifest : array();
}


function luxureat_migration_replace($html, $content) {
    return preg_replace_callback('~(<!-- lux:header:end -->).*?(<!-- lux:footer:start -->)~s', function ($match) use ($content) {
        return $match[1] . $content . $match[2];
    }, $html, 1);
}

function luxureat_page_image_sizes($content) {
    $tags = new WP_HTML_Tag_Processor($content);
    while ($tags->next_tag('IMG')) {
        $src = $tags->get_attribute('src');
        $deferred = $tags->get_attribute('data-lux-src');
        if (!$src && is_string($deferred) && $deferred !== '') {
            $src = $deferred;
            $tags->set_attribute('src', $src);
            $tags->remove_attribute('data-lux-src');
        }
        $mobile = $tags->get_attribute('data-lux-mobile-src');
        if (!$tags->get_attribute('srcset') && is_string($src) && is_string($mobile)) {
            $candidates = array();
            $prefix = get_template_directory_uri() . '/assets/media/';
            foreach (array($src, $mobile) as $url) {
                if (strpos($url, $prefix) !== 0) continue;
                $relative = strtok(substr($url, strlen($prefix)), '?');
                if (strpos($relative, '..') !== false || !preg_match('~^[a-zA-Z0-9/_-]+\\.(?:webp|png|jpe?g)$~', $relative)) continue;
                $info = @getimagesize(get_template_directory() . '/assets/media/' . $relative);
                if ($info) $candidates[$info[0]] = $url;
            }
            if (count($candidates) > 1) {
                ksort($candidates);
                $srcset = array();
                foreach ($candidates as $width => $url) $srcset[] = $url . ' ' . $width . 'w';
                $tags->set_attribute('srcset', implode(', ', $srcset));
            }
        }
        if (is_string($src) && strpos($src, '/new-arrivals/feature-olive-oil.webp') !== false) {
            $tags->set_attribute('loading', 'lazy');
            $tags->remove_attribute('fetchpriority');
        }
        if ($tags->get_attribute('loading') !== 'lazy' || !$tags->get_attribute('srcset')) continue;
        $sizes = $tags->get_attribute('sizes') ?: '100vw';
        // Native auto sizing uses the real card width, including narrow gallery thumbnails.
        if (strpos($sizes, 'auto') !== 0) $tags->set_attribute('sizes', 'auto, ' . $sizes);
    }
    return luxureat_cms_responsive_images($tags->get_updated_html());
}

function luxureat_migration_pages() {
    if (isset($GLOBALS['luxureat_migration_page_index'])) return $GLOBALS['luxureat_migration_page_index'];
    $result = array();
    $manifest = luxureat_migration_manifest();
    foreach (get_posts(array('post_type' => 'page', 'post_status' => array('draft', 'publish', 'private', 'pending'), 'numberposts' => -1, 'meta_key' => '_luxureat_migration_route', 'orderby' => 'ID', 'order' => 'ASC')) as $page) {
        $route = get_post_meta($page->ID, '_luxureat_migration_route', true);
        if (isset($manifest[$route]) && !isset($result[$route])) $result[$route] = $page;
    }
    return $GLOBALS['luxureat_migration_page_index'] = $result;
}




function luxureat_migration_preview_url($route, $id) {
    return wp_nonce_url(add_query_arg('luxureat_migration_preview', $id, luxureat_static_url($route)), 'luxureat-migration-preview-' . $id);
}

function luxureat_migration_purge($route) {
    do_action('litespeed_purge_url', luxureat_static_url($route));
}

function luxureat_migration_is_preview($route, $page = null) {
    if (!isset(luxureat_migration_manifest()[$route])) return false;
    if (!$page) { $pages = luxureat_migration_pages(); $page = $pages[$route] ?? null; }
    $id = isset($_GET['luxureat_migration_preview']) ? absint($_GET['luxureat_migration_preview']) : 0;
    return $page && strpos($page->post_content, '<?') === false && $id === $page->ID && current_user_can('edit_post', $page->ID)
        && isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'luxureat-migration-preview-' . $page->ID);
}

add_filter('template_include', function ($template) {
    $route = luxureat_static_current_path();
    $aliases = luxureat_static_aliases();
    $route = $route === '' || $route === '__home' ? 'zh' : (isset($aliases[$route]) ? $aliases[$route] : $route);
    $requested = $route;
    $meta = luxureat_static_seo_catalog(false)[$route] ?? array();
    if (isset($meta['group'])) $route = $meta['cms_source'];
    $manifest = luxureat_migration_manifest();
    if (!isset($manifest[$route])) return $template;
    $pages = luxureat_migration_pages();
    $page = $pages[$route] ?? null;
    $preview = $requested === $route && luxureat_migration_is_preview($route, $page);
    $published = $page && $page->post_status === 'publish' && $page->post_password === '' && in_array($route, (array) get_option('luxureat_migration_enabled', array()), true);
    if ($preview) {
        if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
        nocache_headers();
        header('X-Robots-Tag: noindex, nofollow', true);
    }
    $content = $published || $preview ? do_blocks($page->post_content) : null;
    if ($content !== null && strpos($content, '<?') === false && function_exists('luxureat_collection_content')) $content = luxureat_collection_content($page, $content);
    if ($content !== null && strpos($content, '<?') === false && function_exists('luxureat_collection_detail_links')) $content = luxureat_collection_detail_links($page, $content);
    if ($content !== null && strpos($content, '<?') === false && in_array($route, array('zh/product','en/product'), true)) {
        $content = luxureat_category_content($content, substr($route,0,2), $requested);
    }
    if ($content === null || strpos($content, '<?') !== false) {
        status_header(404);
        nocache_headers();
        $message = strpos($route, 'en') === 0 ? 'Content is unavailable. Please try again later.' : '内容暂时无法访问，请稍后重试。';
        $content = '<main class="lux-article-page"><p role="status">' . $message . '</p></main>';
    }
    $content = luxureat_story_card_images($content, $page ? get_post_meta($page->ID, '_luxureat_lang', true) : '');
    $content = luxureat_home_exhibition_strip($content, $page ? get_post_meta($page->ID, '_luxureat_lang', true) : '');
    $content = luxureat_category_links($content);
    $GLOBALS['luxureat_product_listing'] = $published && !$preview && in_array($requested, array('zh/product', 'en/product'), true);
    $content = luxureat_page_image_sizes($content);
    if (in_array($route, array('zh/about-us', 'en/about-us'), true)) {
        $content = luxureat_about_story_section($content, substr($route, 0, 2));
    }
    if ($published && !$preview) $content = luxureat_cdn_images($content);
    $GLOBALS['luxureat_font_view'] = $content;
    header('X-LuxurEat-Content-Source: wordpress');
    ob_start(function ($html) use ($content) { return luxureat_migration_replace($html, $content); });
    return $template;
}, 100);

add_action('save_post_page', function ($id) {
    $route = get_post_meta($id, '_luxureat_migration_route', true);
    if (isset(luxureat_migration_manifest()[$route])) luxureat_migration_purge($route);
});

add_filter('preview_post_link', function ($url, $page) {
    $route = get_post_meta($page->ID, '_luxureat_migration_route', true);
    return isset(luxureat_migration_manifest()[$route]) ? luxureat_migration_preview_url($route, $page->ID) : $url;
}, 10, 2);

add_filter('page_link', function ($url, $id) {
    $route = get_post_meta($id, '_luxureat_migration_route', true);
    return isset(luxureat_migration_manifest()[$route]) ? luxureat_static_url($route) : $url;
}, 10, 2);

add_action('template_redirect', function () {
    if (!is_page() || is_preview()) return;
    $route = get_post_meta(get_queried_object_id(), '_luxureat_migration_route', true);
    if (!isset(luxureat_migration_manifest()[$route])) return;
    wp_safe_redirect(luxureat_static_url($route), 301);
    exit;
}, -175);
