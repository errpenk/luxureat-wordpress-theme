<?php
defined('ABSPATH') || exit;

function luxureat_root_metadata($filename) {
    $filename = ltrim($filename, '/');
    if (!in_array($filename, array('robots.txt','llms.txt','sitemap.xml','.well-known/ard.json'), true)) return null;
    $public = (string) get_option('blog_public', '1') !== '0';
    if ($filename === 'robots.txt') return "User-agent: *\n" . ($public ? "Disallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\nDisallow: /wp-login.php\n\nSitemap: " . home_url('/sitemap.xml') . "\n" : "Disallow: /\n");
    if ($filename === 'sitemap.xml') return $public ? luxureat_seo_sitemap() : '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"/>';
    $site = get_option('wpseo_titles', array()); $name = $site['website_name'] ?? get_bloginfo('name');
    $catalog = $public ? luxureat_static_seo_catalog() : array();
    if ($filename === 'llms.txt') {
        $text = '# ' . str_replace(array("\r","\n"), ' ', $name) . "\n\n";
        foreach (array('zh','en') as $lang) {
            $text .= '## ' . ($lang === 'zh' ? '中文' : 'English') . "\n\n";
            foreach ($catalog as $route=>$meta) {
                if ($meta['cms_kind'] !== 'page' || $meta['lang'] !== $lang || !$meta['indexable'] || !luxureat_content_route_available($route)) continue;
                $text .= '- [' . str_replace(array("\r","\n"), ' ', $meta['title']) . '](' . luxureat_seo_canonical(get_post($meta['native_id']), $route) . '): ' . str_replace(array("\r","\n"), ' ', $meta['description']) . "\n";
            }
            $text .= "\n";
        }
        return $text;
    }
    $home = array();
    foreach (array('zh','en') as $route) if (isset($catalog[$route]) && $catalog[$route]['indexable'] && luxureat_content_route_available($route)) { $home = $catalog[$route]; break; }
    return wp_json_encode(array('ard_version'=>'1.0','system_id'=>home_url('/'),'capabilities'=>array(array('name'=>$name,'description'=>$home['description'] ?? '', 'url'=>home_url('/'),'keywords'=>array(),'representativeQueries'=>array()))), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . "\n";
}
