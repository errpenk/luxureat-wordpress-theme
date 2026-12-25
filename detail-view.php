<?php
defined('ABSPATH') || exit;

// Render the public entry once. Its head hint and body must agree even when
// WordPress changes the cover, reorders a gallery or removes an image.
function luxureat_prepare_detail($lang) {
    $route = luxureat_current_route();
    $meta = luxureat_static_seo_catalog(false)[$route] ?? null;
    if (!$meta || $meta['lang'] !== $lang || !luxureat_content_route_available($route)) {
        return '<main class="lux-article-page"><p role="status">' . esc_html($lang === 'zh' ? '内容暂时无法访问，请稍后重试。' : 'Content is unavailable. Please try again later.') . '</p></main>';
    }
    $kind = $meta['cms_kind'];
    $source = $meta['cms_source'];
    ob_start();
    $rendered = $kind === 'product'
        ? luxureat_render_product_detail($source, $lang)
        : luxureat_cms_detail($source, $lang, $kind);
    $view = ob_get_clean();
    if (!$rendered) return $view;
    $view = luxureat_cdn_images($view);
    echo luxureat_first_view_image_preload($view, $kind === 'product');

    // Direct links open the same reader as a card click. Overlap its native
    // request with the page download, without requesting unrelated entries.
    if (in_array($kind, array('blog', 'recipe', 'news'), true)) {
        $entry = array(
            'kind'=>$kind, 'source'=>$source, 'lang'=>$lang,
            'url'=>rest_url('luxureat/v1/content/' . $kind . '/' . $lang . '/' . rawurlencode($source)),
            'index'=>$kind === 'blog' ? rest_url('luxureat/v1/academy/' . $lang) : '',
        );
        if ($kind === 'blog') {
            // academy.js passes its own version to the dynamically loaded reader.
            $version = luxureat_asset_version(__DIR__ . '/assets/js/academy.js');
            $reader = get_template_directory_uri() . '/assets/js/journal.js?ver=' . $version;
            echo '<link rel="preload" as="script" fetchpriority="low" href="' . esc_url($reader) . '">';
        }
        $script = file_get_contents(__DIR__ . '/assets/js/entry-prefetch.js');
        $json = wp_json_encode($entry, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        if ($json) wp_print_inline_script_tag(str_replace('__LUXUREAT_ENTRY__', $json, $script));
    }
    return $view;
}
