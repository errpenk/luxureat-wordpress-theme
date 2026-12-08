<?php
defined('ABSPATH') || exit;

function luxureat_knowledge_parts() {
    // shortcut: 16 fixed tawk articles; add slots when an export exceeds 90 KB per part.
    $parts = array_fill(0, 16, '');
    if ((string) get_option('blog_public', '1') === '0') return $parts;
    $items = array();
    foreach (array('zh', 'en') as $lang) {
        $items = array_merge($items, luxureat_content_search(array('lang'=>$lang))->get_data());
        foreach (luxureat_shared_roles() as $role) {
            $post = luxureat_shared_post($role, $lang);
            if (!$post) continue;
            $href = in_array($role, array('privacy', 'cookie', 'terms', 'shipping', 'wechat'), true) ? rest_url('luxureat/v1/shared/' . $lang . '/' . $role) : luxureat_static_url($lang);
            $items[] = array('title'=>$post->post_title, 'href'=>$href, 'text'=>html_entity_decode(wp_strip_all_tags(preg_replace('~>~', '> ', $post->post_content), true), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
    }
    usort($items, function ($a, $b) { return strcmp($a['href'], $b['href']); });
    foreach ($items as $item) {
        $body = '<h2>' . esc_html($item['title']) . '</h2><p>' . esc_html($item['href']) . '</p><p>' . esc_html($item['text']) . '</p>';
        $lengths = array_map('strlen', $parts);
        $slot = array_search(min($lengths), $lengths, true);
        $parts[$slot] .= $body;
    }
    return $parts;
}

function luxureat_publish_knowledge_feed() {
    $directory = trailingslashit(ABSPATH) . '.well-known/luxureat-knowledge';
    if (!wp_mkdir_p($directory)) { update_option('luxureat_knowledge_feed_error', 'write', false); update_option('luxureat_knowledge_feed_version', 0, false); return false; }
    $lock = fopen($directory . '/.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) { if ($lock) fclose($lock); update_option('luxureat_knowledge_feed_error', 'write', false); update_option('luxureat_knowledge_feed_version', 0, false); return false; }
    // Collect after locking: another editor may have published while this request waited.
    $GLOBALS['luxureat_cms_posts'] = array();
    $GLOBALS['luxureat_seo_catalog'] = null;
    $parts = luxureat_knowledge_parts();
    $version = hash('sha256', implode("\n", $parts));
    $files = array();
    foreach ($parts as $index=>$body) {
        $filename = sprintf('part-%02d.json', $index + 1);
        $payload = wp_json_encode(array('version'=>$version, 'part'=>$index + 1, 'body'=>$body ?: '<p>此分片目前没有公开内容。No public content in this part.</p>'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $files[$filename] = $payload;
    }
    // tawk HTTP requests reject responses over 100 KB; never publish a partial export.
    $overflow = in_array(false, $files, true) || max(array_map('strlen', $files)) > 90000;
    if ($overflow) foreach ($files as $name=>$value) $files[$name] = wp_json_encode(array('version'=>$version, 'body'=>'<p>官网知识同步容量超限，当前资料暂不可用，请查看官网或联系人工客服。Knowledge sync unavailable; consult the website or support.</p>'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $files['manifest.json'] = wp_json_encode(array('version'=>$version, 'parts'=>16, 'ready'=>!$overflow, 'maxBytes'=>max(array_map('strlen', $files))), JSON_UNESCAPED_SLASHES);
    $files['.htaccess'] = "Options -Indexes\n<IfModule mod_headers.c>\nHeader set Cache-Control \"no-store, max-age=0\"\nHeader set X-Robots-Tag \"noindex\"\n</IfModule>\n";
    $ok = true;
    foreach ($files as $name=>$contents) {
        $target = $directory . '/' . $name;
        if (is_readable($target) && hash_equals(hash('sha256', $contents), hash_file('sha256', $target))) continue;
        $temporary = tempnam($directory, '.feed-');
        if (!$temporary || file_put_contents($temporary, $contents, LOCK_EX) !== strlen($contents) || !chmod($temporary, 0644) || !rename($temporary, $target)) $ok = false;
        if ($temporary && is_file($temporary)) unlink($temporary);
    }
    flock($lock, LOCK_UN); fclose($lock);
    update_option('luxureat_knowledge_feed_error', !$ok ? 'write' : ($overflow ? 'capacity' : ''), false);
    update_option('luxureat_knowledge_feed_version', $ok ? 1 : 0, false);
    return $ok && !$overflow;
}

function luxureat_queue_knowledge_feed() {
    $GLOBALS['luxureat_cms_posts'] = array();
    $GLOBALS['luxureat_seo_catalog'] = null;
    static $queued = false;
    if ($queued) return;
    $queued = true;
    add_action('shutdown', 'luxureat_publish_knowledge_feed');
}
foreach (array('clean_post_cache', 'before_delete_post', 'added_post_meta', 'updated_post_meta', 'deleted_post_meta', 'after_switch_theme') as $hook) add_action($hook, 'luxureat_queue_knowledge_feed');
add_action('updated_option', function ($name) {
    if (in_array($name, array('blog_public', 'luxureat_migration_enabled', 'wpseo_titles'), true)) luxureat_queue_knowledge_feed();
});
add_action('init', function () {
    if ((int) get_option('luxureat_knowledge_feed_version', 0) !== 1) luxureat_queue_knowledge_feed();
});
add_action('admin_notices', function () {
    if (current_user_can('manage_options') && get_option('luxureat_knowledge_feed_error')) echo '<div class="notice notice-error"><p>LuxurEat 知识库同步导出失败：请检查根目录写入权限或分片容量，修复后重新保存公开内容。</p></div>';
});
