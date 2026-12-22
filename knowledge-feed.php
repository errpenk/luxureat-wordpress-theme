<?php
defined('ABSPATH') || exit;

function luxureat_knowledge_parts() {
    // shortcut: 32 fixed tawk articles; add slots when an export exceeds 45 KB per part.
    $parts = array_fill(0, 32, '');
    if ((string) get_option('blog_public', '1') === '0') return $parts;
    $items = array();
    foreach (array('zh', 'en') as $lang) {
        $items = array_merge($items, luxureat_content_search(array('lang'=>$lang, 'knowledge'=>true))->get_data(), luxureat_knowledge_public_fields($lang));
        foreach (luxureat_shared_roles() as $role) {
            if ($role === 'seasonal-welcome') continue; // Time-limited UI is not evergreen support content.
            $post = luxureat_shared_post($role, $lang);
            if (!$post) continue;
            $href = in_array($role, array('privacy', 'cookie', 'terms', 'shipping', 'wechat'), true) ? rest_url('luxureat/v1/shared/' . $lang . '/' . $role) : luxureat_static_url($lang);
            $items[] = array('title'=>$post->post_title, 'href'=>$href, 'text'=>html_entity_decode(wp_strip_all_tags(preg_replace('~>~', '> ', $post->post_content), true), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
    }
    // Place larger entries first to keep the fixed import slots evenly sized.
    usort($items, function ($a, $b) { return strlen($b['text']) <=> strlen($a['text']) ?: strcmp($a['href'], $b['href']); });
    foreach ($items as $item) {
        $date = !empty($item['date']) ? '<p>Published: ' . esc_html($item['date']) . "</p>\n" : '';
        $body = '<h2>' . esc_html($item['title']) . "</h2>\n<p>SOURCE_URL: " . esc_html($item['href']) . "</p>\n" . $date . '<p>' . esc_html($item['text']) . "</p>\n";
        $lengths = array_map('strlen', $parts);
        $slot = array_search(min($lengths), $lengths, true);
        $parts[$slot] .= $body;
    }
    return $parts;
}

function luxureat_knowledge_public_fields($lang) {
    $items = array();
    $datasets = array('product'=>(array) luxureat_product_data($lang)['products'], 'event'=>luxureat_event_data($lang)['events']);
    foreach ($datasets as $kind=>$rows) foreach ($rows as $key=>$data) {
        $id = $kind === 'product' ? $key : $data['id'];
        $post = luxureat_cms_post($id, $lang, $kind);
        if (!$post || $post->post_status !== 'publish' || $post->post_password !== '') continue;
        $route = get_post_meta($post->ID, '_luxureat_route', true);
        if (!$route) continue;
        $parts = explode('#', $route, 2);
        if ($kind === 'product') {
            $fields = array_intersect_key($data, array_flip(array('sku', 'unit', 'categories', 'category', 'typeKey', 'series', 'amount', 'currency', 'priceLabel', 'catalogOnly', 'available', 'stockQuantity')));
        } else {
            $fields = array_intersect_key($data, array_flip(array('startDate', 'endDate', 'mapQuery', 'mapHref', 'coordinates', 'calendar')));
            $fields['details'] = array_intersect_key($data[$lang] ?? array(), array_flip(array('title', 'eyebrow', 'category', 'subtitle', 'cardTitle', 'galleryTitle', 'date', 'dateIso', 'location', 'city', 'tagline', 'closing', 'paragraphs', 'posterAlt')));
        }
        $items[] = array('title'=>html_entity_decode(get_the_title($post), ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'href'=>luxureat_static_url(trim($parts[0], '/'), isset($parts[1]) ? '#' . $parts[1] : ''), 'text'=>wp_json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
    return $items;
}

function luxureat_knowledge_availability() {
    $sections = array();
    $enabled = (array) get_option('luxureat_migration_enabled', array());
    $pages = luxureat_migration_pages();
    if ((string) get_option('blog_public', '1') !== '0') foreach (array('zh', 'en') as $lang) {
        $route = $lang . '/new'; $post = $pages[$route] ?? null;
        if (!$post || !in_array($route, $enabled, true) || $post->post_status !== 'publish' || $post->post_password !== '' || strpos($post->post_content, '<?') !== false) continue;
        $dom = new DOMDocument(); $errors = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $post->post_content, LIBXML_NONET);
        libxml_clear_errors(); libxml_use_internal_errors($errors);
        $nodes = (new DOMXPath($dom))->query('//*[contains(concat(" ",normalize-space(@class)," ")," lux-page-hero-subtitle ")]');
        $html = '';
        foreach ($nodes as $node) $html .= $dom->saveHTML($node) . ' ';
        $body = trim(html_entity_decode(wp_strip_all_tags(preg_replace('~>~', '> ', $html), true), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($body !== '') $sections[] = $post->post_title . "\n" . luxureat_static_url($route) . "\n" . $body;
    }
    $text = implode("\n\n", $sections);
    $characters = preg_match_all('/./us', $text, $unused);
    return $text !== '' && $characters !== false && $characters <= 900 ? $text : '新品供应状态摘要暂不可用，请核对官网当前产品与新品页或联系团队确认。Current availability summary unavailable; consult the current website or support.';
}

function luxureat_publish_knowledge_feed() {
    $directory = trailingslashit(ABSPATH) . '.well-known/luxureat-knowledge';
    if (!wp_mkdir_p($directory)) { update_option('luxureat_knowledge_feed_error', 'write', false); update_option('luxureat_knowledge_feed_version', 0, false); return false; }
    $lock = fopen($directory . '/.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) { if ($lock) fclose($lock); return false; }
    // Collect after locking: another editor may have published while this request waited.
    $GLOBALS['luxureat_cms_posts'] = array();
    $GLOBALS['luxureat_seo_catalog'] = null;
    $dirty = get_option('luxureat_knowledge_feed_dirty', '');
    $parts = luxureat_knowledge_parts();
    $availability = luxureat_knowledge_availability();
    $version = hash('sha256', implode("\n", $parts) . "\n" . $availability);
    $files = array();
    foreach ($parts as $index=>$body) {
        $files[sprintf('part-%02d.html', $index + 1)] = '<!-- WordPress version ' . $version . ' -->' . ($body ?: '<p>此分片目前没有公开内容。No public content in this part.</p>');
    }
    // tawk silently truncates HTTP bodies at 48 KiB, even when the request succeeds.
    $overflow = max(array_map('strlen', $files)) > 45000;
    if ($overflow) foreach ($files as $name=>$value) $files[$name] = '<p>官网知识同步容量超限，当前资料暂不可用，请查看官网或联系人工客服。Knowledge sync unavailable; consult the website or support.</p>';
    foreach ($files as &$contents) $contents .= '<!-- luxureat-knowledge-complete -->';
    unset($contents);
    $files['availability.txt'] = $availability;
    $files['manifest.json'] = wp_json_encode(array('version'=>$version, 'parts'=>32, 'ready'=>!$overflow, 'maxBytes'=>max(array_map('strlen', $files))), JSON_UNESCAPED_SLASHES);
    $files['.htaccess'] = "Options -Indexes\n<IfModule mod_headers.c>\nHeader set Cache-Control \"no-store, max-age=0\"\nHeader set X-Robots-Tag \"noindex\"\n</IfModule>\n";
    $ok = true;
    foreach ($files as $name=>$contents) {
        $target = $directory . '/' . $name;
        if (is_readable($target) && hash_equals(hash('sha256', $contents), hash_file('sha256', $target))) continue;
        $temporary = tempnam($directory, '.feed-');
        if (!$temporary || file_put_contents($temporary, $contents, LOCK_EX) !== strlen($contents) || !chmod($temporary, 0644) || !rename($temporary, $target)) $ok = false;
        if ($temporary && is_file($temporary)) unlink($temporary);
    }
    foreach (range(1, 16) as $index) {
        $legacy = $directory . '/' . sprintf('part-%02d.json', $index);
        if (is_file($legacy) && !unlink($legacy)) $ok = false;
    }
    flock($lock, LOCK_UN); fclose($lock);
    update_option('luxureat_knowledge_feed_error', !$ok ? 'write' : ($overflow ? 'capacity' : ''), false);
    update_option('luxureat_knowledge_feed_version', $ok ? 4 : 0, false);
    if ($ok) update_option('luxureat_knowledge_feed_built', $dirty, false);
    return $ok && !$overflow;
}

function luxureat_queue_knowledge_feed() {
    $GLOBALS['luxureat_cms_posts'] = array();
    $GLOBALS['luxureat_seo_catalog'] = null;
    static $queued = false;
    if ($queued) return;
    $queued = true;
    // Publishing only marks the export dirty; a scheduled tawk GET does the expensive work.
    update_option('luxureat_knowledge_feed_dirty', wp_generate_uuid4(), false);
}
foreach (array('clean_post_cache', 'before_delete_post', 'after_switch_theme') as $hook) add_action($hook, 'luxureat_queue_knowledge_feed');
foreach (array('added_post_meta', 'updated_post_meta', 'deleted_post_meta') as $hook) add_action($hook, function ($meta_id, $id, $key) {
    if (strpos($key, '_luxureat_') === 0 || $key === '_yoast_wpseo_title') luxureat_queue_knowledge_feed();
}, 10, 3);
add_action('updated_option', function ($name) {
    if (in_array($name, array('blog_public', 'luxureat_migration_enabled', 'wpseo_titles'), true)) luxureat_queue_knowledge_feed();
});
add_action('init', function () {
    if ((int) get_option('luxureat_knowledge_feed_version', 0) !== 4) luxureat_queue_knowledge_feed();
});
add_action('rest_api_init', function () {
    register_rest_route('luxureat/v1', '/knowledge-refresh', array('methods'=>'GET', 'permission_callback'=>'__return_true', 'callback'=>function () {
        // Poll the current source even when an integration did not fire editor hooks.
        $ok = luxureat_publish_knowledge_feed();
        $response = new WP_REST_Response(array('ready'=>$ok), $ok ? 200 : 503);
        $response->header('Cache-Control', 'no-store');
        return $response;
    }));
});
add_action('admin_notices', function () {
    if (current_user_can('manage_options') && get_option('luxureat_knowledge_feed_error')) echo '<div class="notice notice-error"><p>LuxurEat 知识库同步导出失败：请检查根目录写入权限或分片容量，修复后重新保存公开内容。</p></div>';
});
