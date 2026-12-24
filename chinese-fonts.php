<?php
defined('ABSPATH') || exit;

function luxureat_asset_version($file) {
    static $versions;
    if (!isset($versions)) {
        $manifest = __DIR__ . '/asset-versions.php';
        $versions = is_file($manifest) ? require $manifest : array();
    }
    $key = substr($file, strlen(__DIR__) + 1);
    return $versions[$key] ?? filemtime($file);
}

function luxureat_chinese_font_text() {
    if (isset($GLOBALS['luxureat_font_view'])) {
        $html = $GLOBALS['luxureat_font_view'];
        preg_match('~<h1\b[^>]*>(.*?)</h1>~is', $html, $heading, PREG_OFFSET_CAPTURE);
        $after = isset($heading[0]) ? substr($html, $heading[0][1] + strlen($heading[0][0])) : $html;
        preg_match_all('~<p\b[^>]*>(.*?)</p>~is', $after, $paragraphs);
        $text = array('heading'=>$heading[1][0] ?? '', 'body'=>implode(' ', array_slice($paragraphs[1], 0, 2)));
    } else {
        $route = luxureat_current_route();
        $meta = luxureat_static_seo_catalog(false)[$route] ?? null;
        $post = $meta && $meta['lang'] === 'zh' && luxureat_content_route_available($route) ? get_post($meta['native_id']) : null;
        $text = array('heading'=>$post ? $post->post_title : '', 'body'=>$post ? $post->post_excerpt : '');
    }
    foreach ($text as &$value) {
        $value = html_entity_decode(wp_strip_all_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        preg_match('/^.{0,400}/us', $value, $bounded);
        $value = $bounded[0] ?? '';
    }
    unset($value);
    return $text;
}

function luxureat_font_range_pattern($ranges) {
    if ($ranges === '') return null;
    $characters = preg_replace_callback('/U\+([0-9A-F]+)(?:-([0-9A-F]+))?/', function ($match) {
        return '\\x{' . $match[1] . '}' . (isset($match[2]) ? '-\\x{' . $match[2] . '}' : '');
    }, str_replace(',', '', $ranges));
    return '/[' . $characters . ']/u';
}

// Match only the exact missing glyph set. Unknown or edited headings keep
// the complete ranged fallback. No page text or URL is used as a file path.
function luxureat_heading_subset($text, $directory) {
    if (!function_exists('mb_ord') || !preg_match_all('/[^\x{0000}-\x{00ff}]/u', $text, $matches)) return '';
    $chars = array_unique($matches[0]);
    if (count($chars) > 32) return '';
    sort($chars, SORT_STRING);
    $name = 'headings/' . hash('sha256', implode('', $chars)) . '.woff2';
    if (!is_readable($directory . $name)) return '';
    $ranges = array_map(function ($char) {
        return sprintf('U+%X', mb_ord($char, 'UTF-8'));
    }, $chars);
    return array($name, implode(',', $ranges));
}

function luxureat_chinese_font_head($route, $detail = false) {
    luxureat_early_page_assets($route);
    $directory = __DIR__ . '/assets/fonts/chinese/';
    $manifest = json_decode(file_get_contents($directory . 'manifest.json'), true);
    $critical = $manifest['critical'][$route] ?? $manifest['critical']['index'];
    $base = get_template_directory_uri() . '/assets/fonts/chinese/';
    $text = luxureat_chinese_font_text();
    $needed = $text;
    foreach ($critical as $role=>$file) {
        $pattern = luxureat_font_range_pattern($manifest['coverage'][$file] ?? '');
        if ($pattern) $needed[$role] = preg_replace($pattern, '', $text[$role]);
    }
    // Keep headings on their exact first-view path. Body text already in
    // a page pack does not need an additional broad Unicode shard.
    $packs = '';
    $group = $detail ? 'reader' : $route . '-more';
    foreach (array('heading'=>array('KingHwa', 700), 'body'=>array('ZhiSong', 400)) as $role=>$face) {
        foreach (array('shared', 'menu', $group, 'guide-start', 'guide-order') as $prefix) {
            $name = $prefix . '-' . $role . '.woff2';
            if (!isset($manifest['versions'][$name])) continue;
            $range = $manifest['coverage'][$name];
            // Page headings share some menu characters. Reserve those for the
            // page pack so a closed phone menu doesn't cost another full font.
            if ($prefix === 'menu' && !$detail) {
                $page_range = $manifest['coverage'][$group . '-' . $role . '.woff2'] ?? '';
                $range = implode(',', array_diff(explode(',', $range), explode(',', $page_range)));
                if ($range === '') continue;
            }
            // Only the shadow dialog uses the guide family. Never subtract
            // its glyphs from the current page's first-view requirements.
            $guide = strpos($prefix, 'guide-') === 0;
            $family = $face[0] . ($guide ? ' Guide' : ' Page Extra');
            $src = esc_url($base . $name . '?v=' . $manifest['versions'][$name]);
            $packs .= '@font-face{font-family:"' . $family . '";font-weight:' . $face[1] . ';font-style:normal;font-display:swap;src:url("' . $src . '") format("woff2");unicode-range:' . $range . '}';
            if (!$guide && $role === 'body') $needed[$role] = preg_replace(luxureat_font_range_pattern($range), '', $needed[$role]);
        }
    }
    $needs_ranges = preg_match('/[^\x{0000}-\x{00ff}]/u', implode('', $needed));
    $css = $needs_ranges ? file_get_contents($directory . 'fonts.css') : '';
    preg_match_all('~@font-face\{font-family:"([^"]+)";font-weight:(\d+);[^}]*src:url\("((heading|body)-\d+\.woff2\?v=[a-f0-9]+)"\)[^}]*unicode-range:([^}]+)\}~', $css, $faces, PREG_SET_ORDER);
    $early = ''; $heading_missing = false;
    $subset = luxureat_heading_subset($needed['heading'], $directory);
    if ($subset !== '') {
        list($file, $range) = $subset;
        $url = esc_url($base . $file . '?v=' . luxureat_asset_version($directory . $file));
        echo '<link rel="preload" as="font" type="font/woff2" crossorigin href="' . $url . '">';
        $early = '@font-face{font-family:"KingHwa Current View";font-weight:700;font-style:normal;font-display:swap;src:url("' . $url . '") format("woff2");unicode-range:' . $range . '}';
        $heading_missing = true;
    }
    foreach ($faces as $face) {
        $role = $face[4];
        if (($role === 'heading' && $subset !== '') || $needed[$role] === '') continue;
        if (!preg_match(luxureat_font_range_pattern($face[5]), $needed[$role])) continue;
        $family = $role === 'heading' ? 'KingHwa Current View' : 'ZhiSong Current View';
        $url = $base . $face[3];
        $early .= '@font-face{font-family:"' . $family . '";font-weight:' . $face[2] . ';font-style:normal;font-display:swap;src:url("' . esc_url($url) . '") format("woff2");unicode-range:' . $face[5] . '}';
        if ($role === 'heading') {
            $heading_missing = true;
            echo '<link rel="preload" as="font" type="font/woff2" crossorigin href="' . esc_url($url) . '">';
        }
    }
    $url = $base . 'fonts.css?v=' . luxureat_asset_version($directory . 'fonts.css');
    echo '<link rel="stylesheet" href="' . esc_url($url) . '" media="print" onload="this.media=&#39;all&#39;"><noscript><link rel="stylesheet" href="' . esc_url($url) . '"></noscript>';
    // Keep card hints and images close to the start of the HTML. Reuse
    // the same font responses on repeat visits to these collection pages.
    $preload = !$detail && in_array($route, array('index', 'product', 'blog'), true);
    $sources = array();
    foreach ($critical + array('latin'=>'latin.woff2') as $role=>$name) {
        $file = $directory . $name;
        $sources[$role] = $preload || ($role === 'body' && $detail)
            ? esc_url($base . $name . '?v=' . luxureat_asset_version($file))
            : 'data:font/woff2;base64,' . base64_encode(file_get_contents($file));
        if ($preload) echo '<link rel="preload" as="font" type="font/woff2" crossorigin href="' . $sources[$role] . '">';
    }
    echo '<style data-lux-critical-fonts>';
    foreach (array('heading'=>array('KingHwa Page Critical', 700), 'body'=>array('ZhiSong Page Critical', 400)) as $role=>$face) {
        echo '@font-face{font-family:"' . $face[0] . '";font-weight:' . $face[1] . ';font-style:normal;font-display:swap;src:url("' . $sources[$role] . '") format("woff2");unicode-range:' . $manifest['coverage'][$critical[$role]] . '}';
    }
    echo '@font-face{font-family:Spectral;font-weight:400;font-style:normal;font-display:swap;src:url("' . $sources['latin'] . '") format("woff2");unicode-range:U+0-FF}';
    echo $early . $packs . 'html[lang^="zh"]{--lux-page-heading:"KingHwa Page Critical","KingHwa Current View","KingHwa Page Extra","KingHwa Old Song Site","Spectral",serif!important;--lux-zh-headline:var(--lux-page-heading)!important;--lux-zh-body:"ZhiSong Page Critical","ZhiSong Current View","ZhiSong Page Extra","LuxurEat ZhiSong Site","Spectral",serif!important}html[lang^="zh"].lux-font-pending h1{visibility:hidden}</style>';
    $requests = array(array('700 16px "KingHwa Page Critical"', $text['heading']), array('400 16px Spectral', $text['heading']));
    if ($heading_missing) $requests[] = array('700 16px "KingHwa Current View"', $needed['heading']);
    $script = file_get_contents(__DIR__ . '/assets/js/chinese-font-wait.js');
    echo '<script data-lux-font-wait>' . str_replace('__LUXUREAT_FONT_REQUESTS__', wp_json_encode($requests, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), $script) . '</script>';
}
