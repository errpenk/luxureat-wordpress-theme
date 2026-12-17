<?php
defined('ABSPATH') || exit;

function luxureat_current_route() {
    $path = luxureat_static_current_path(); $aliases = luxureat_static_aliases();
    return $path === '' || $path === '__home' ? 'zh' : ($aliases[$path] ?? $path);
}
function luxureat_language_url($lang) {
    $catalog = luxureat_static_seo_catalog(false); $route = luxureat_current_route(); $meta = $catalog[$route] ?? null;
    if ($meta && $meta['lang'] === $lang && luxureat_content_route_available($route)) return luxureat_static_url($route);
    $peer_route = $meta['alternate'] ?? ''; $peer = $catalog[$peer_route] ?? null;
    return $peer && $peer['lang'] === $lang && luxureat_content_route_available($peer_route) ? luxureat_static_url($peer_route) : luxureat_static_url($lang);
}
function luxureat_page_navigation_link($route) {
    $meta = luxureat_static_seo_catalog(false)[$route] ?? null;
    if (!$meta || $meta['cms_kind'] !== 'page' || !luxureat_content_route_available($route)) return '';
    $title = preg_replace('/^(?:中文|English)\s*·\s*/u', '', trim(get_the_title($meta['native_id'])));
    if ($title === '') return '';
    $active = luxureat_current_route() === $route ? ' class="active" aria-current="page"' : '';
    $sections = '';
    $post = get_post($meta['native_id']);
    $tags = new WP_HTML_Tag_Processor($post->post_content ?? '');
    if ($tags->next_tag('MAIN')) {
        $value = $tags->get_attribute('data-lux-nav-sections');
        if (is_string($value)) $sections = ' data-lux-nav-sections="' . esc_attr($value) . '"';
    }
    return '<a data-lux-native-page' . $active . $sections . ' href="' . esc_url(luxureat_static_url($route)) . '">' . esc_html($title) . '</a>';
}
add_action('add_meta_boxes_page', function ($post) {
    $route = get_post_meta($post->ID, '_luxureat_migration_route', true);
    if (!in_array($route, array('zh/our-vision', 'en/our-vision'), true)) return;
    add_meta_box('luxureat-page-preview', 'LuxurEat 页面预览', function ($post) use ($route) {
        echo '<p><a class="button" target="_blank" rel="noopener" href="' . esc_url(luxureat_migration_preview_url($route, $post->ID)) . '">预览当前页面</a></p>';
    }, 'page', 'side');
});
function luxureat_native_post_url($post) {
    if (!$post || $post->post_type !== 'post' || $post->post_status !== 'publish' || $post->post_password !== '' || !in_array(get_post_meta($post->ID, '_luxureat_kind', true), array('blog','news','product','recipe','gallery','event','story'), true)) return '';
    $route = get_post_meta($post->ID, '_luxureat_route', true);
    if (!is_string($route) || !preg_match('~^[a-z0-9/-]+(?:#[a-zA-Z0-9_-]+)?$~D', $route) || strpos($route, '..') !== false) return '';
    $parts = explode('#', $route, 2);
    return luxureat_static_url(trim($parts[0], '/'), isset($parts[1]) ? '#' . $parts[1] : '');
}
add_filter('post_link', function ($url, $post) { return luxureat_native_post_url($post) ?: $url; }, 20, 2);
add_action('template_redirect', function () {
    if (!is_singular('post') || is_preview()) return;
    $url = luxureat_native_post_url(get_queried_object());
    if ($url !== '') { wp_safe_redirect($url, 301); exit; }
}, -30);
