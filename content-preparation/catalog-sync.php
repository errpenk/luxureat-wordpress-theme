<?php
if (!defined('ABSPATH')) exit;

function luxureat_prepare_catalog_manifest() {
    $records = json_decode(file_get_contents(__DIR__ . '/catalog-manifest.json'), true);
    return is_array($records) ? $records : array();
}

function luxureat_prepare_catalog_attachment($name, $parent, $title) {
    if (!preg_match('~^(?:media|documents)/[a-zA-Z0-9/._-]+\.(?:webp|png|jpe?g|mp4|pdf)$~', $name)) return new WP_Error('bad_asset', 'Invalid asset path.');
    $root = realpath(get_template_directory() . '/assets');
    $source = realpath($root . '/' . $name);
    if (!$source || strpos($source, $root . DIRECTORY_SEPARATOR) !== 0 || !is_readable($source)) return new WP_Error('missing_asset', 'Missing asset: ' . $name);
    $matches = get_posts(array('post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'meta_key' => '_luxureat_catalog_asset', 'meta_value' => $name));
    if (!$matches) {
        // Reuse earlier uploads only when their original bytes match this source.
        $candidates = get_posts(array('post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => -1, 's' => pathinfo($name, PATHINFO_FILENAME)));
        foreach ($candidates as $candidate) {
            $file = get_attached_file($candidate->ID);
            if ($file && is_readable($file) && hash_file('sha256', $file) === hash_file('sha256', $source)) { $matches = array($candidate); break; }
        }
    }
    if ($matches) {
        $id = $matches[0]->ID;
        if (!$matches[0]->post_parent) wp_update_post(array('ID' => $id, 'post_parent' => $parent));
    } else {
        $uploaded = wp_upload_bits(basename($name), null, file_get_contents($source));
        if ($uploaded['error']) return new WP_Error('upload_failed', $uploaded['error']);
        $type = wp_check_filetype($uploaded['file']);
        $id = wp_insert_attachment(array('post_mime_type' => $type['type'], 'post_title' => $title . ' · ' . pathinfo($name, PATHINFO_FILENAME), 'post_status' => 'inherit', 'post_parent' => $parent), $uploaded['file'], $parent, true);
        if (is_wp_error($id)) return $id;
        require_once ABSPATH . 'wp-admin/includes/image.php';
        wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $uploaded['file']));
        if (strpos($type['type'], 'image/') === 0) update_post_meta($id, '_wp_attachment_image_alt', $title);
    }
    update_post_meta($id, '_luxureat_catalog_asset', $name);
    $uses = get_post_meta($id, '_luxureat_used_by', true);
    $uses = is_array($uses) ? $uses : array();
    if (!in_array($parent, $uses, true)) { $uses[] = $parent; update_post_meta($id, '_luxureat_used_by', $uses); }
    return $id;
}

function luxureat_prepare_catalog_progress() {
    $files = array();
    foreach (luxureat_prepare_catalog_manifest() as $record) foreach ($record['media'] as $name) $files[$name] = true;
    $done = get_posts(array('post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => -1, 'meta_key' => '_luxureat_catalog_asset'));
    $names = array_map(function ($post) { return get_post_meta($post->ID, '_luxureat_catalog_asset', true); }, $done);
    return array(count(array_intersect(array_keys($files), $names)), count($files));
}

luxureat_preparation_ignore_hook('admin_menu', function () {
    add_management_page('LuxurEat 产品与媒体同步', 'LuxurEat 产品与媒体同步', 'manage_options', 'luxureat-catalog-sync', function () {
        list($done, $total) = luxureat_prepare_catalog_progress();
        echo '<div class="wrap"><h1>LuxurEat 产品与媒体同步</h1><p>同步鱼子酱、包装与配件、鱼子酱学院、松露学院和塔塔博客到 WordPress。媒体按源文件去重，已有关联保留；共享素材记录所有使用它的产品。</p><p>已入库媒体：<strong>' . $done . ' / ' . $total . '</strong></p>';
        if (isset($_GET['synced'])) echo '<div class="notice notice-success"><p>本批已同步。已有媒体已按实际使用情况关联到文章或页面。</p></div>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="luxureat_catalog_sync">';
        wp_nonce_field('luxureat-catalog-sync');
        echo '<button class="button button-primary">同步产品、博客及媒体（每批 6 个新文件）</button></form><p><a href="' . esc_url(admin_url('upload.php?mode=list')) . '">查看媒体库</a> · <a href="' . esc_url(admin_url('edit.php?category_name=luxureat-products')) . '">查看产品内容</a> · <a href="' . esc_url(admin_url('edit.php?category_name=tartare')) . '">查看塔塔博客</a></p></div>';
    });
});

luxureat_preparation_ignore_hook('admin_post_luxureat_catalog_sync', function () {
    if (!current_user_can('manage_options') || !current_user_can('upload_files') || !current_user_can('unfiltered_html')) wp_die('Permission denied.', '', array('response' => 403));
    check_admin_referer('luxureat-catalog-sync');
    $categories = array();
    foreach (array('luxureat-products' => 'LuxurEat · 产品目录', 'tartare' => '塔塔料理 / Tartare', 'luxureat-blog' => 'LuxurEat · 知识博客', 'caviar-products' => '鱼子酱', 'caviar-academy' => '鱼子酱学院', 'truffle-academy' => '松露学院', 'packaging-accessories' => '包装与配件') as $slug => $label) {
        $term = get_term_by('slug', $slug, 'category');
        $id = $term ? $term->term_id : wp_insert_term($label, 'category', array('slug' => $slug, 'description' => $slug === 'tartare' ? 'LuxurEat 与 Ugolini Group 的海鲜、鱼肉与肉类塔塔：食材选择、风味搭配和专业呈现。' : $label));
        if (is_wp_error($id)) wp_die(esc_html($id->get_error_message()));
        $categories[$slug] = is_array($id) ? $id['term_id'] : $id;
    }
    $imported = 0;
    foreach (luxureat_prepare_catalog_manifest() as $record) {
        $matches = get_posts(array('post_type' => 'post', 'post_status' => 'any', 'numberposts' => 1, 'meta_query' => array(array('key' => '_luxureat_source_id', 'value' => $record['id']), array('key' => '_luxureat_lang', 'value' => $record['lang']))));
        $post_id = $matches ? $matches[0]->ID : wp_insert_post(wp_slash(array('post_type' => 'post', 'post_status' => 'draft', 'post_title' => $record['title'], 'post_excerpt' => $record['intro'], 'post_content' => $record['body'])), true);
        if (is_wp_error($post_id)) wp_die(esc_html($post_id->get_error_message()));
        foreach (array('_luxureat_source_id' => $record['id'], '_luxureat_kind' => $record['kind'], '_luxureat_lang' => $record['lang'], '_luxureat_route' => $record['route'], '_yoast_wpseo_title' => isset($record['seoTitle']) ? $record['seoTitle'] : $record['title'] . ' | LuxurEat', '_yoast_wpseo_metadesc' => $record['intro']) as $key => $value) { if (strpos($key, '_yoast_') === 0 && get_post_meta($post_id, $key, true) !== '') continue; update_post_meta($post_id, $key, $value); }
        if ($record['kind'] === 'news') { $news = get_term_by('name', '新闻中心', 'category'); $terms = $news ? array($news->term_id) : array(); }
        elseif ($record['kind'] === 'blog') $terms = array($categories[isset($record['topic']) && in_array($record['topic'], array('caviar', 'truffle'), true) ? $record['topic'] . '-academy' : 'tartare']);
        else $terms = array($categories['luxureat-products'], $categories[$record['data']['category'] === 'caviar' ? 'caviar-products' : 'packaging-accessories']);
        if ($record['kind'] === 'blog') { $blog = get_term_by('name', 'LuxurEat · 知识博客', 'category'); if ($blog) $terms[] = $blog->term_id; }
        wp_set_post_categories($post_id, $terms, true);
        if ($record['kind'] === 'blog' && isset($record['topic']) && in_array($record['topic'], array('caviar', 'truffle'), true)) {
            if (!get_post_meta($post_id, '_yoast_wpseo_focuskw', true)) update_post_meta($post_id, '_yoast_wpseo_focuskw', $record['title']);
            update_post_meta($post_id, '_yoast_wpseo_canonical', home_url('/' . trim($record['route'], '/') . '/'));
        }
        if (isset($record['data'])) update_post_meta($post_id, '_luxureat_product_data', wp_slash(wp_json_encode($record['data'], JSON_UNESCAPED_UNICODE)));
        $urls = array(); $ids = array();
        foreach ($record['media'] as $name) {
            $existing = get_posts(array('post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'meta_key' => '_luxureat_catalog_asset', 'meta_value' => $name));
            if (!$existing && $imported >= 6) continue;
            $id = luxureat_prepare_catalog_attachment($name, $post_id, $record['title']);
            if (is_wp_error($id)) wp_die(esc_html($id->get_error_message()));
            if (!$existing) $imported++;
            $ids[] = $id; $urls['__LUX_MEDIA__' . $name] = wp_get_attachment_url($id);
            if ($name === $record['cover']) set_post_thumbnail($post_id, $id);
        }
        update_post_meta($post_id, '_luxureat_media_ids', $ids);
        // Update only our last generated body; preserve subsequent manual WordPress edits.
        $post = get_post($post_id); $previous = get_post_meta($post_id, '_luxureat_generated_body', true);
        if (!$matches || $post->post_content === $previous || (!empty($record['refresh']) && get_post_meta($post_id, '_luxureat_source_refresh', true) !== sha1($record['body']))) {
            $body = strtr($record['body'], $urls);
            wp_update_post(wp_slash(array('ID' => $post_id, 'post_content' => $body)));
            update_post_meta($post_id, '_luxureat_generated_body', wp_slash($body));
            if (!empty($record['refresh'])) update_post_meta($post_id, '_luxureat_source_refresh', sha1($record['body']));
        }
    }
    // Attach existing orphan records only when a page/post actually uses their filename.
    $posts = get_posts(array('post_type' => array('post', 'page'), 'post_status' => array('publish', 'draft', 'private'), 'numberposts' => -1));
    foreach (get_posts(array('post_type' => 'attachment', 'post_status' => 'inherit', 'post_parent' => 0, 'numberposts' => -1)) as $attachment) {
        $name = basename(get_attached_file($attachment->ID));
        if (!$name) continue;
        foreach ($posts as $post) {
            $linked_ids = get_post_meta($post->ID, '_luxureat_media_ids', true);
            $linked_ids = is_array($linked_ids) ? array_map('intval', $linked_ids) : array();
            $video_id = (int) get_post_meta($post->ID, '_luxureat_video_attachment_id', true);
            if (strpos($post->post_content, $name) === false && (int) get_post_thumbnail_id($post->ID) !== $attachment->ID && $video_id !== $attachment->ID && !in_array($attachment->ID, $linked_ids, true)) continue;
            wp_update_post(array('ID' => $attachment->ID, 'post_parent' => $post->ID)); break;
        }
    }
    if (function_exists('wp_cache_clear_cache')) wp_cache_clear_cache();
    wp_safe_redirect(admin_url('tools.php?page=luxureat-catalog-sync&synced=1')); exit;
});

luxureat_preparation_filter('term_link', function ($url, $term, $taxonomy) {
    if ($taxonomy === 'category' && $term->slug === 'tartare') return home_url('/blog/tartare/');
    return $url;
}, 10, 3);
luxureat_preparation_ignore_hook('template_redirect', function () {
    if (is_category('tartare')) { wp_safe_redirect(home_url('/blog/tartare/'), 301); exit; }
});
