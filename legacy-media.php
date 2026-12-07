<?php
defined('ABSPATH') || exit;

function luxureat_legacy_media_url($path) {
    if (!is_string($path) || !preg_match('~^(?:(?:media|documents)/[A-Za-z0-9/._-]+|[A-Za-z0-9_-]+\.ics)$~D', $path) || strpos($path, '..') !== false) return '';
    foreach (get_posts(array('post_type'=>'attachment','post_status'=>'inherit','numberposts'=>-1,'meta_key'=>'_luxureat_legacy_paths','orderby'=>'ID','order'=>'ASC')) as $attachment) {
        $paths = get_post_meta($attachment->ID, '_luxureat_legacy_paths', true);
        if (!is_array($paths) || !in_array($path, $paths, true)) continue;
        return luxureat_origin_upload_images((wp_get_original_image_url($attachment->ID) ?: wp_get_attachment_url($attachment->ID)) ?: '');
    }
    return '';
}

add_action('init', function () {
    $path = wp_parse_url(wp_unslash($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    if (!is_string($path)) return;
    $documents = array('/catalogues/tin-caviar-brochure.pdf'=>'documents/tin-caviar-brochure.pdf', '/catalogues/luxureat-brochure.pdf'=>'documents/luxureat-brochure.pdf');
    $asset = $documents[$path] ?? '';
    foreach (array(wp_parse_url(get_template_directory_uri(), PHP_URL_PATH), '/wp-content/themes/luxureat-static', '/wp-content/themes/luxureat-wordpress-theme') as $theme_path) {
        $prefix = rtrim((string) $theme_path, '/') . '/assets/';
        if (strpos($path, $prefix) === 0) { $asset = rawurldecode(substr($path, strlen($prefix))); break; }
    }
    if ($asset === '' || !preg_match('~\.(?:webp|png|jpe?g|avif|mp4|m4v|webm|pdf|ics)$~iD', $asset)) return;
    $url = luxureat_legacy_media_url($asset);
    if ($url !== '') { wp_safe_redirect($url, 301); exit; }
    status_header(404); nocache_headers(); header('X-Robots-Tag: noindex, nofollow', true); exit;
}, -110);
