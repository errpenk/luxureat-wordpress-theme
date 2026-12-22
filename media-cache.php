<?php
defined('ABSPATH') || exit;

// Only year/month image and video files in the standard public upload tree.
// Do not change WordPress rewrites, private documents, APIs, or existing rules.
function luxureat_public_media_headers() {
    return <<<'RULES'
# LuxurEat public media cache
<IfModule mod_setenvif.c>
  <IfModule mod_headers.c>
    SetEnvIfNoCase Request_URI "^/wp-content/uploads/[0-9]{4}/[0-9]{2}/[^/]+\.(avif|gif|jpe?g|png|webp|mp4|m4v|webm)$" lux_public_media
    <FilesMatch "(?i)\.(?:avif|gif|jpe?g|png|webp|mp4|m4v|webm)$">
      Header set Cache-Control "max-age=2592000" env=lux_public_media
    </FilesMatch>
  </IfModule>
</IfModule>

RULES;
}

function luxureat_media_cache_file() {
    $upload = wp_get_upload_dir();
    if (!empty($upload['error']) || $upload['basedir'] !== WP_CONTENT_DIR . '/uploads' ||
        parse_url($upload['baseurl'], PHP_URL_PATH) !== '/wp-content/uploads' || is_link($upload['basedir'])) return '';
    return $upload['basedir'] . '/.htaccess';
}

function luxureat_install_media_headers() {
    $target = luxureat_media_cache_file();
    if (!$target || file_exists($target) || is_link($target) || !is_writable(dirname($target))) return;
    // Publish atomically and never replace a file installed by the host or a plugin.
    if (!function_exists('link')) return;
    $temp = tempnam(dirname($target), '.lux-media-');
    if (!$temp) return;
    $rules = luxureat_public_media_headers();
    if (file_put_contents($temp, $rules) === strlen($rules) && chmod($temp, 0644)) {
        @link($temp, $target);
    }
    unlink($temp);
}
add_action('update_option_luxureat_static_route_version', 'luxureat_install_media_headers');
add_action('after_switch_theme', 'luxureat_install_media_headers');
add_action('switch_theme', function () {
    $target = luxureat_media_cache_file();
    if ($target && !is_link($target) && is_file($target) && is_readable($target) &&
        file_get_contents($target) === luxureat_public_media_headers()) unlink($target);
});
