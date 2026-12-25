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

function luxureat_chinese_font_text($html = null) {
    $html = $html ?? ($GLOBALS['luxureat_font_view'] ?? null);
    if ($html !== null) {
        preg_match('~<h1\b[^>]*>(.*?)</h1>~is', $html, $heading, PREG_OFFSET_CAPTURE);
        $after = isset($heading[0]) ? substr($html, $heading[0][1] + strlen($heading[0][0])) : $html;
        preg_match_all('~<p\b[^>]*>(.*?)</p>~is', $after, $paragraphs);
        // The academy hero has two introductory paragraphs. On other
        // templates the second paragraph may already be a separate story.
        $count = strpos(substr($after, 0, 400), 'lux-academy-hero-description') !== false ? 2 : 1;
        $text = array('heading'=>$heading[1][0] ?? '', 'body'=>implode(' ', array_slice($paragraphs[1], 0, $count)));
        if (preg_match('~<strong\b[^>]*class="lux-product-price[^"]*"[^>]*>(.*?)</strong>~is', substr($after, 0, 3000), $price)) {
            $text['price'] = $price[1];
        }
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

// Expose only sorted, distinct missing glyphs to the offline subset builder.
function luxureat_heading_glyphs($text) {
    if (!preg_match_all('/[^\x{0000}-\x{00ff}]/u', $text, $matches)) return array();
    $chars = array_unique($matches[0]);
    if (count($chars) > 32) return array();
    sort($chars, SORT_STRING);
    return $chars;
}

// Match only the exact missing glyph set. Unknown or edited headings keep
// the complete ranged fallback. No page text or URL is used as a file path.
function luxureat_heading_subset($chars, $directory) {
    if (!$chars || !function_exists('mb_ord')) return '';
    $name = 'headings/' . hash('sha256', implode('', $chars)) . '.woff2';
    if (!is_readable($directory . $name)) return '';
    $ranges = array_map(function ($char) {
        return sprintf('U+%X', mb_ord($char, 'UTF-8'));
    }, $chars);
    return array($name, implode(',', $ranges));
}

// Only public, already rendered text can select an inline subset. The
// maintenance tool uses these same sorted glyph sets, never a post ID or slug.
function luxureat_first_paint_glyphs($text, $role) {
    if (empty($text[$role]) || !preg_match('/[^\x{0000}-\x{00ff}]/u', $text[$role])) return array();
    $extra = $role === 'heading' ? ($text['price'] ?? '') : '菜单关闭';
    preg_match_all('/[^\x{0000}-\x{00ff}]/u', $text[$role] . $extra, $matches);
    $chars = array_unique($matches[0]);
    if (count($chars) > ($role === 'heading' ? 40 : 128)) return array();
    sort($chars, SORT_STRING);
    return $chars;
}

function luxureat_first_paint_face($directory, $text, $role) {
    if (!function_exists('mb_ord')) return '';
    $chars = luxureat_first_paint_glyphs($text, $role);
    if (!$chars) return '';
    $heading = $role === 'heading';
    $file = $directory . 'paint/' . ($heading ? 'h-' : 'b-') . hash('sha256', implode('', $chars)) . '.woff2';
    if (!is_readable($file) || filesize($file) > 22000) return '';
    $data = file_get_contents($file);
    if (!$data || substr($data, 0, 4) !== 'wOF2') return '';
    $ranges = array_map(static function ($char) { return sprintf('U+%X', mb_ord($char, 'UTF-8')); }, $chars);
    // Last matching range wins inside the existing family. The original
    // external face remains available for navigation and any other glyphs.
    $family = $heading ? 'KingHwa Page Critical' : 'ZhiSong Page Critical';
    return '@font-face{font-family:"' . $family . '";font-weight:' . ($heading ? 700 : 400)
        . ';font-style:normal;font-display:swap;src:url("data:font/woff2;base64,' . base64_encode($data)
        . '") format("woff2");unicode-range:' . implode(',', $ranges) . '}';
}

// Preload only WordPress. An exact, released copy can back up the primary
// source without making a cold visit depend on another host.
function luxureat_chinese_font_source($directory, $base, $name, $query = null) {
    static $published;
    if (!isset($published)) {
        $map = $directory . 'cdn-files.json';
        $published = is_readable($map) ? json_decode(file_get_contents($map), true) : array();
    }
    $version = luxureat_asset_version($directory . $name);
    $local = esc_url($base . $name . '?v=' . ($query ?? $version));
    $css = 'url("' . $local . '") format("woff2")';
    $stem = $published[$version] ?? '';
    if (!preg_match('/^[a-z-]+$/D', $stem)) return array($local, $css);
    $cdn = 'https://res.cloudinary.com/nxrm8igf/raw/upload/lux-web-' . $stem . '-' . $version . '.woff2';
    return array($local, $css . ',url("' . $cdn . '") format("woff2")');
}

function luxureat_chinese_font_head($route, $detail = false, $view = null) {
    luxureat_early_page_assets($route);
    $directory = __DIR__ . '/assets/fonts/chinese/';
    $manifest = json_decode(file_get_contents($directory . 'manifest.json'), true);
    $critical = $manifest['critical'][$route] ?? $manifest['critical']['index'];
    $base = get_template_directory_uri() . '/assets/fonts/chinese/';
    $text = luxureat_chinese_font_text($view);
    $paint = array();
    foreach (array('heading', 'body') as $role) {
        $paint[$role] = luxureat_first_paint_face($directory, $text, $role);
    }
    $needed = array('heading'=>$text['heading'], 'body'=>$text['body']);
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
            list(, $src) = luxureat_chinese_font_source($directory, $base, $name, $manifest['versions'][$name]);
            $packs .= '@font-face{font-family:"' . $family . '";font-weight:' . $face[1] . ';font-style:normal;font-display:swap;src:' . $src . ';unicode-range:' . $range . '}';
            if (!$guide && $role === 'body') $needed[$role] = preg_replace(luxureat_font_range_pattern($range), '', $needed[$role]);
        }
    }
    $glyphs = luxureat_heading_glyphs($needed['heading']);
    if ($paint['heading']) $needed['heading'] = '';
    if ($paint['body']) $needed['body'] = '';
    $subset = $paint['heading'] ? '' : luxureat_heading_subset($glyphs, $directory);
    $needs_ranges = preg_match('/[^\x{0000}-\x{00ff}]/u', $subset === '' ? implode('', $needed) : $needed['body']);
    $css = $needs_ranges ? file_get_contents($directory . 'fonts.css') : '';
    // Match both the local-only source sheet and the built sheet with
    // verified backups. Keep the same source order for first-view glyphs.
    preg_match_all('~@font-face\{font-family:"[^"]+";font-weight:(?<weight>\d+);[^}]*src:'
        . 'url\("(?<local>(?<role>heading|body)-\d+\.woff2\?v=[a-f0-9]+)"\) format\("woff2"\)'
        . '(?:,url\("(?<cdn>https://[^"]+\.woff2)"\) format\("woff2"\))?;unicode-range:(?<range>[^}]+)\}~',
        $css, $faces, PREG_SET_ORDER);
    // Category listings reuse the product template. Only the main Chinese
    // listing has a phone hero to protect from competing font requests.
    $after_hero = $route === 'product' && !$detail && luxureat_current_route() === 'zh/product';
    if ($after_hero) echo '<template data-lux-product-font-links>';
    $early = '';
    if ($subset !== '') {
        list($file, $range) = $subset;
        $url = esc_url($base . $file . '?v=' . luxureat_asset_version($directory . $file));
        echo '<link rel="preload" as="font" type="font/woff2" crossorigin href="' . $url . '">';
        $early = '@font-face{font-family:"KingHwa Current View";font-weight:700;font-style:normal;font-display:swap;src:url("' . $url . '") format("woff2");unicode-range:' . $range . '}';
    }
    foreach ($faces as $face) {
        $role = $face['role'];
        if (($role === 'heading' && $subset !== '') || $needed[$role] === '') continue;
        if (!preg_match(luxureat_font_range_pattern($face['range']), $needed[$role])) continue;
        $family = $role === 'heading' ? 'KingHwa Current View' : 'ZhiSong Current View';
        $local = esc_url($base . $face['local']);
        $cdn = $face['cdn'] ? esc_url($face['cdn']) : '';
        $src = 'url("' . $local . '") format("woff2")' . ($cdn ? ',url("' . $cdn . '") format("woff2")' : '');
        $early .= '@font-face{font-family:"' . $family . '";font-weight:' . $face['weight'] . ';font-style:normal;font-display:swap;src:' . $src . ';unicode-range:' . $face['range'] . '}';
        if ($role === 'heading') {
            echo '<link rel="preload" as="font" type="font/woff2" crossorigin href="' . $local . '">';
        }
    }
    $url = $base . 'fonts.css?v=' . luxureat_asset_version($directory . 'fonts.css');
    echo '<link rel="stylesheet" href="' . esc_url($url) . '" media="print" onload="this.media=&#39;all&#39;">';
    $noscript = '<noscript><link rel="stylesheet" href="' . esc_url($url) . '"></noscript>';
    if (!$after_hero) echo $noscript;
    // Share versioned faces across visits. Detail bodies still load on demand.
    $sources = array();
    foreach ($critical + array('latin'=>'latin.woff2') as $role=>$name) {
        list($preload, $sources[$role]) = luxureat_chinese_font_source($directory, $base, $name);
        if ($role === 'body' && ($paint['body'] || $detail)) continue;
        // The large desktop navigation still needs the base heading face.
        $media = $role === 'heading' && $paint['heading'] ? ' media="(min-width: 1280px)"' : '';
        echo '<link rel="preload" as="font" type="font/woff2" crossorigin' . $media . ' href="' . $preload . '">';
    }
    if ($after_hero) echo '</template>' . $noscript;
    $metadata = $glyphs ? ' data-lux-heading-glyphs="' . esc_attr(implode('', $glyphs)) . '"' : '';
    $critical_style = '<style data-lux-critical-fonts' . $metadata . '>';
    echo $after_hero ? '<style data-lux-product-font-faces media="(min-width: 768px), (scripting: none)">' : $critical_style;
    foreach (array('heading'=>array('KingHwa Page Critical', 700), 'body'=>array('ZhiSong Page Critical', 400)) as $role=>$face) {
        echo '@font-face{font-family:"' . $face[0] . '";font-weight:' . $face[1] . ';font-style:normal;font-display:swap;src:' . $sources[$role] . ';unicode-range:' . $manifest['coverage'][$critical[$role]] . '}';
    }
    if (!$after_hero) echo $paint['heading'] . $paint['body'];
    echo '@font-face{font-family:Spectral;font-weight:400;font-style:normal;font-display:swap;src:' . $sources['latin'] . ';unicode-range:U+0-FF}';
    echo $early . $packs;
    // Keep exact inline glyphs active and last in source order, even after
    // enabling the wider external faces. Never hide text while waiting.
    if ($after_hero) echo '</style>' . $critical_style . $paint['heading'] . $paint['body'];
    $fallback = $after_hero ? '"Songti SC","STSong","Noto Serif CJK SC",serif' : 'serif';
    echo 'html[lang^="zh"]{--lux-page-heading:"KingHwa Page Critical","KingHwa Current View","KingHwa Page Extra","KingHwa Old Song Site","Spectral",' . $fallback . '!important;--lux-zh-headline:var(--lux-page-heading)!important;--lux-zh-body:"ZhiSong Page Critical","ZhiSong Current View","ZhiSong Page Extra","LuxurEat ZhiSong Site","Spectral",' . $fallback . '!important}</style>';
    if ($after_hero) wp_print_inline_script_tag(file_get_contents(__DIR__ . '/assets/js/product-fonts.js'));
}
