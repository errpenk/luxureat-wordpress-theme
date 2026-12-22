<?php
defined('ABSPATH') || exit;

function luxureat_root_metadata($filename) {
    $filename = ltrim($filename, '/');
    if (!in_array($filename, array('robots.txt','llms.txt','sitemap.xml','.well-known/ard.json'), true)) return null;
    $public = (string) get_option('blog_public', '1') !== '0';
    if ($filename === 'robots.txt') return "User-agent: *\n" . ($public ? "Disallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\nDisallow: /wp-login.php\n\nSitemap: " . home_url('/sitemap.xml') . "\n" : "Disallow: /\n");
    if ($filename === 'sitemap.xml') return $public ? luxureat_seo_sitemap() : '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"/>';
    $site = get_option('wpseo_titles', array()); $name = $site['website_name'] ?? get_bloginfo('name');
    $catalog = $public ? luxureat_static_seo_catalog(false) : array();
    if ($filename === 'llms.txt') {
        $text = '# ' . str_replace(array("\r","\n"), ' ', $name) . "\n\n";
        foreach (array('zh','en') as $lang) {
            $text .= '## ' . ($lang === 'zh' ? '中文' : 'English') . "\n\n";
            foreach ($catalog as $route=>$meta) {
                if ($meta['cms_kind'] !== 'page' || $meta['lang'] !== $lang || !$meta['indexable'] || !luxureat_content_route_available($route)) continue;
                $fields = luxureat_route_seo_text($route);
                $text .= '- [' . str_replace(array("\r","\n"), ' ', $fields['title']) . '](' . luxureat_seo_canonical(get_post($meta['native_id']), $route) . '): ' . str_replace(array("\r","\n"), ' ', $fields['description']) . "\n";
            }
            $text .= "\n";
        }
        return $text;
    }
    // Each entry describes an actual public, read-only search index. Never
    // advertise a language whose home is private, missing or not indexable.
    $entries = array();
    foreach (array('zh', 'en') as $lang) {
        if (empty($catalog[$lang]['indexable']) || !luxureat_content_route_available($lang)) continue;
        $home = luxureat_route_seo_text($lang);
        $queries = array();
        foreach (array($lang, $lang . '/product', $lang . '/blog', $lang . '/recipe') as $route) {
            if (empty($catalog[$route]['indexable']) || !luxureat_content_route_available($route)) continue;
            $page = $route === $lang ? $home : luxureat_route_seo_text($route);
            if (!empty($page['title'])) $queries[] = $page['title'];
        }
        $entry = array(
            'identifier' => 'urn:air:' . parse_url(home_url('/'), PHP_URL_HOST) . ':search-' . $lang,
            'displayName' => ($home['title'] ?? $name) . ' (' . $lang . ')',
            'type' => 'application/json',
            'url' => add_query_arg('view', 'quick', rest_url('luxureat/v1/search/' . $lang)),
        );
        if (!empty($home['description'])) $entry['description'] = $home['description'];
        if ($queries) $entry['representativeQueries'] = array_values(array_unique($queries));
        $entries[] = $entry;
    }
    return wp_json_encode(array('specVersion'=>'1.0', 'entries'=>$entries), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . "\n";
}

function luxureat_queue_root_metadata($changed = true) {
    static $queued = false, $marked = false;
    if ($changed && !$marked) { update_option('luxureat_root_metadata_dirty', wp_generate_uuid4(), false); $marked = true; }
    if ($queued) return;
    $queued = true;
    add_action('shutdown', 'luxureat_static_publish_root_metadata');
}

function luxureat_static_publish_root_metadata() {
    if (!is_writable(ABSPATH)) return;
    $directory = trailingslashit(ABSPATH) . '.well-known';
    if (!wp_mkdir_p($directory)) return;
    $lock = fopen($directory . '/.luxureat-metadata.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) { if ($lock) fclose($lock); return; }
    // Read after locking and after all editor writes, including deletions.
    luxureat_reset_render_indexes();
    $GLOBALS['luxureat_seo_catalog'] = null;
    $GLOBALS['luxureat_cms_posts'] = array();
    $dirty = get_option('luxureat_root_metadata_dirty', '');
    $ok = true;
    foreach (array('robots.txt','llms.txt','sitemap.xml','.well-known/ard.json') as $filename) {
        $contents = luxureat_root_metadata($filename); $target = trailingslashit(ABSPATH) . $filename;
        if (!is_string($contents)) { $ok = false; continue; }
        if (is_file($target) && is_readable($target) && hash_equals(hash('sha256', $contents), hash_file('sha256', $target))) continue;
        $temporary = tempnam(dirname($target), '.lux-root-');
        if (!$temporary || file_put_contents($temporary, $contents, LOCK_EX) !== strlen($contents) || !chmod($temporary, 0644) || !rename($temporary, $target)) $ok = false;
        if ($temporary && is_file($temporary)) unlink($temporary);
    }
    if ($ok) update_option('luxureat_root_metadata_built', $dirty, false);
    flock($lock, LOCK_UN); fclose($lock);
}

add_action('init', function () {
    if (get_option('luxureat_root_metadata_dirty', '') !== get_option('luxureat_root_metadata_built', '')) { luxureat_queue_root_metadata(false); return; }
    foreach (array('robots.txt','llms.txt','sitemap.xml','.well-known/ard.json') as $file) {
        if (!is_file(trailingslashit(ABSPATH) . $file)) { luxureat_queue_root_metadata(false); return; }
    }
});
add_action('after_switch_theme', 'luxureat_queue_root_metadata');
foreach (array('added_option', 'updated_option', 'deleted_option') as $hook) add_action($hook, function ($name) {
    if (in_array($name, array('blog_public','luxureat_migration_enabled','wpseo_titles','blogname','home','siteurl','permalink_structure'), true)) luxureat_queue_root_metadata();
});
foreach (array('added_post_meta','updated_post_meta','deleted_post_meta') as $hook) add_action($hook, function ($meta_id, $id, $key) {
    if (strpos($key, '_luxureat_') === 0 || strpos($key, '_yoast_wpseo_') === 0 || $key === '_thumbnail_id') luxureat_queue_root_metadata();
}, 10, 3);
add_action('set_object_terms', 'luxureat_content_changed');
foreach (array('edited_term','delete_term') as $hook) add_action($hook, 'luxureat_queue_root_metadata');
