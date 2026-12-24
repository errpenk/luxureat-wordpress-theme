<?php
defined('ABSPATH') || exit;

// Ordinary English pages share these faces. The home and market pages have
// their own first-view sets. Full fonts cover characters outside the subset.
function luxureat_english_font_head() {
    $directory = __DIR__ . '/assets/fonts/';
    $base = get_template_directory_uri() . '/assets/fonts/';
    $manifest = json_decode(file_get_contents($directory . 'english.json'), true);
    $css = '';
    foreach ($manifest['faces'] as list($family, $weight, $style, $subset, $full)) {
        foreach (array('latin' => $subset, 'extra' => $full) as $range => $file) {
            $url = esc_url($base . $file . '?v=' . luxureat_asset_version($directory . $file));
            if ($range === 'latin' && $weight === 400 && $style === 'normal') {
                echo '<link rel="preload" as="font" type="font/woff2" crossorigin href="' . $url . '">';
            }
            $css .= '@font-face{font-family:"' . $family . '";font-weight:' . $weight . ';font-style:' . $style
                . ';font-display:swap;src:url("' . $url . '") format("woff2");unicode-range:' . $manifest[$range] . '}';
        }
    }
    echo '<style data-lux-critical-fonts>' . $css . '</style>';
}
