<?php
defined('ABSPATH') || exit;

// Serve responsive renditions from WordPress. Only use the CDN for a failed
// public candidate. Leave src and original links intact for a final retry.
const LUXUREAT_IMAGE_CDN = 'https://res.cloudinary.com/nxrm8igf/image/fetch/f_auto/q_auto:good/';
const LUXUREAT_IMAGE_ORIGIN = 'https://luxureat.cn/wp-content/uploads/';

function luxureat_image_candidates($srcset) {
    if (!is_string($srcset) || strpos($srcset, LUXUREAT_IMAGE_ORIGIN) === false) return $srcset;
    if (is_admin() || isset($_GET['preview']) || isset($_GET['luxureat_migration_preview'])) return $srcset;
    $uploads = wp_get_upload_dir();
    if (!empty($uploads['error']) || $uploads['baseurl'] . '/' !== LUXUREAT_IMAGE_ORIGIN) return $srcset;

    // The local cache and a possible CDN retry must use the same file version.
    $pattern = '~^\s*(' . preg_quote(LUXUREAT_IMAGE_ORIGIN, '~')
        . '(\d{4}/\d{2}/[A-Za-z0-9_-][A-Za-z0-9_.-]*\.(?:jpe?g|png|webp)))\s+([1-9]\d*)w\s*$~iD';
    $items = explode(',', $srcset);
    foreach ($items as &$item) {
        if (!preg_match($pattern, $item, $match)) return $srcset;
        $path = $uploads['basedir'] . '/' . $match[2];
        $stamp = is_file($path) && !is_link($path) ? @filemtime($path) : false;
        if (!$stamp) return $srcset;
        $item = $match[1] . '?v=' . $stamp . ' ' . $match[3] . 'w';
    }
    unset($item);
    return implode(', ', $items);
}

// Run after native image resolution and before extracting the head preload.
// Do not rewrite picture sources, video posters, CSS URLs or lazy data fields.
function luxureat_cdn_images($html) {
    if (strpos($html, LUXUREAT_IMAGE_ORIGIN) === false) return $html;
    $tags = new WP_HTML_Tag_Processor($html);
    while ($tags->next_tag('IMG')) {
        $src = $tags->get_attribute('src');
        if (!is_string($src) || strpos($src, LUXUREAT_IMAGE_ORIGIN) !== 0) continue;
        $set = $tags->get_attribute('srcset');
        $versioned = luxureat_image_candidates($set);
        if ($versioned !== $set) $tags->set_attribute('srcset', $versioned);
    }
    return $tags->get_updated_html();
}

function luxureat_image_cdn_head() {
    if (isset($_GET['preview']) || isset($_GET['luxureat_migration_preview'])) return;
    $script = file_get_contents(__DIR__ . '/assets/js/image-fallback.js');
    wp_print_inline_script_tag(str_replace('__LUXUREAT_CDN__', LUXUREAT_IMAGE_CDN, $script));
}
