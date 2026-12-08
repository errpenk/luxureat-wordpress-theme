<?php
defined('ABSPATH') || exit;

function luxureat_chinese_font_head($route) {
    $directory = __DIR__ . '/assets/fonts/chinese/';
    $manifest = json_decode(file_get_contents($directory . 'manifest.json'), true);
    $critical = $manifest['critical'][$route] ?? $manifest['critical']['index'];
    $url = get_template_directory_uri() . '/assets/fonts/chinese/fonts.css?v=' . filemtime($directory . 'fonts.css');
    echo '<link rel="stylesheet" href="' . esc_url($url) . '" media="print" onload="this.media=&#39;all&#39;"><noscript><link rel="stylesheet" href="' . esc_url($url) . '"></noscript>';
    echo '<style data-lux-critical-fonts>';
    foreach (array('heading'=>array('KingHwa Page Critical', 700), 'body'=>array('ZhiSong Page Critical', 400)) as $role=>$face) {
        $data = base64_encode(file_get_contents($directory . $critical[$role]));
        echo '@font-face{font-family:"' . $face[0] . '";font-weight:' . $face[1] . ';font-style:normal;font-display:swap;src:url("data:font/woff2;base64,' . $data . '") format("woff2")}';
    }
    $latin = base64_encode(file_get_contents($directory . 'latin.woff2'));
    echo '@font-face{font-family:Spectral;font-weight:400;font-style:normal;font-display:swap;src:url("data:font/woff2;base64,' . $latin . '") format("woff2");unicode-range:U+0-FF}';
    echo 'html[lang^="zh"]{--lux-page-heading:"KingHwa Page Critical","KingHwa Old Song Site","Spectral",serif!important;--lux-zh-headline:"KingHwa Page Critical","KingHwa Old Song Site","Spectral",serif!important;--lux-zh-body:"ZhiSong Page Critical","LuxurEat ZhiSong Site","Spectral",serif!important}</style>';
}
