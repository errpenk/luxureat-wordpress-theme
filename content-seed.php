<?php
defined('ABSPATH') || exit;

function luxureat_seed_manifest() {
    $data = json_decode(file_get_contents(__DIR__ . '/content-seed-manifest.json'), true);
    if (!is_array($data) || ($data['version'] ?? 0) !== 1) throw new RuntimeException('Invalid content migration manifest.');
    return $data;
}

function luxureat_seed_matches($record) {
    return get_posts(array('post_type' => array('post', 'page'), 'post_status' => array_keys(get_post_stati()), 'numberposts' => -1,
        'meta_query' => array(array('key' => '_luxureat_kind', 'value' => $record['kind']), array('key' => '_luxureat_source_id', 'value' => $record['id']), array('key' => '_luxureat_lang', 'value' => $record['lang']))));
}

function luxureat_seed_original($id) {
    $file = wp_get_original_image_path($id);
    return $file ?: get_attached_file($id);
}

function luxureat_seed_hash_index() {
    $index = get_option('luxureat_seed_hash_index', null);
    $index = is_array($index) ? $index : array();
    $known = array_merge(array(), ...array_values($index));
    foreach (get_posts(array('post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => -1, 'fields' => 'ids')) as $id) {
        if (in_array($id, $known, true)) continue;
        $file = luxureat_seed_original($id);
        if ($file && is_readable($file)) $index[hash_file('sha256', $file)][] = $id;
    }
    update_option('luxureat_seed_hash_index', $index, false);
    return $index;
}

function luxureat_seed_attachment($name, $asset, &$index, &$remaining, &$log) {
    if (!preg_match('~^(?:(?:media|documents)/[a-zA-Z0-9/._-]+\.(?:webp|png|jpe?g|mp4|webm|pdf)|[a-zA-Z0-9_-]+\.ics)$~', $name)) throw new RuntimeException('Unsupported media: ' . $name);
    foreach ($index[$asset['sha256']] ?? array() as $id) {
        $file = luxureat_seed_original($id);
        if ($file && is_readable($file) && hash_equals($asset['sha256'], hash_file('sha256', $file))) return (int) $id;
    }
    if ($remaining <= 0) return 0;
    $root = realpath(get_template_directory() . '/assets');
    if (!$root) throw new RuntimeException('Theme media directory is missing.');
    $file = realpath($root . '/' . $name);
    if (!$file || strpos($file, $root . DIRECTORY_SEPARATOR) !== 0 || !is_readable($file) || !hash_equals($asset['sha256'], hash_file('sha256', $file))) throw new RuntimeException('Missing or changed migration original: ' . $name);
    $uploaded = wp_upload_bits(basename($name), null, file_get_contents($file));
    if ($uploaded['error']) throw new RuntimeException($uploaded['error']);
    $type = wp_check_filetype($uploaded['file']);
    if (!$type['type']) throw new RuntimeException('Unsupported file type: ' . $name);
    $id = wp_insert_attachment(array('post_status' => 'inherit', 'post_mime_type' => $type['type'], 'post_title' => pathinfo($name, PATHINFO_FILENAME)), $uploaded['file'], 0, true);
    if (is_wp_error($id)) throw new RuntimeException($id->get_error_message());
    // Persist the association before generating sizes, so an interrupted request reuses the original.
    $index[$asset['sha256']][] = $id;
    update_option('luxureat_seed_hash_index', $index, false);
    update_post_meta($id, '_luxureat_seed_asset', $name);
    update_post_meta($id, '_luxureat_origin_sha256', $asset['sha256']);
    $log[] = array('action' => 'attachment', 'id' => $id, 'source_path' => $name, 'sha256' => $asset['sha256']);
    if (strpos($type['type'], 'image/') === 0) {
        require_once ABSPATH . 'wp-admin/includes/image.php';
        add_filter('big_image_size_threshold', '__return_false');
        try { wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $uploaded['file'])); }
        finally { remove_filter('big_image_size_threshold', '__return_false'); }
    }
    $remaining--;
    return (int) $id;
}

function luxureat_seed_replace($value, $urls) {
    if (is_array($value)) return array_map(function ($item) use ($urls) { return luxureat_seed_replace($item, $urls); }, $value);
    return is_string($value) ? strtr($value, $urls) : $value;
}

function luxureat_seed_batch() {
    $previous_lock = get_option('luxureat_seed_lock');
    if ($previous_lock && time() - (int) $previous_lock > 300) {
        global $wpdb;
        if ($wpdb->delete($wpdb->options, array('option_name' => 'luxureat_seed_lock', 'option_value' => (string) $previous_lock))) wp_cache_delete('luxureat_seed_lock', 'options');
    }
    $locked = add_option('luxureat_seed_lock', time(), '', false);
    if (!$locked) throw new RuntimeException('Another migration request is running.');
    $log = array();
    try {
        $manifest = luxureat_seed_manifest();
        $index = luxureat_seed_hash_index();
        $remaining = 5;
        $created = 0;
        $started = time();
        foreach ($manifest['records'] as $record) {
            // Existing records, including trash/private/drafts, always win. Never overwrite them.
            if (luxureat_seed_matches($record)) continue;
            $ids = array(); $urls = array();
            foreach ($record['media'] as $name) {
                $id = luxureat_seed_attachment($name, $manifest['assets'][$name], $index, $remaining, $log);
                if (!$id) return $log;
                $ids[$name] = $id;
                $urls['__LUX_MEDIA__' . $name] = wp_get_original_image_url($id) ?: wp_get_attachment_url($id);
            }
            $data = luxureat_seed_replace($record, $urls);
            if (strpos(wp_json_encode($data), '__LUX_MEDIA__') !== false) throw new RuntimeException('Unresolved media mapping.');
            if (luxureat_seed_matches($record)) continue;
            $category = get_term_by('slug', $record['category'], 'category');
            if (!$category) {
                $names = array('luxureat-products' => 'LuxurEat · 产品目录', 'luxureat-gallery' => 'LuxurEat · 企业画廊', 'luxureat-events' => 'LuxurEat · 活动', 'luxureat-stories' => 'LuxurEat · 品牌故事');
                $term = wp_insert_term($names[$record['category']] ?? $record['category'], 'category', array('slug' => $record['category']));
                if (is_wp_error($term)) throw new RuntimeException($term->get_error_message());
                $category = get_term($term['term_id'], 'category');
            }
            $meta = array('_luxureat_kind' => $record['kind'], '_luxureat_source_id' => $record['id'], '_luxureat_lang' => $record['lang'], '_luxureat_route' => $record['route'], '_luxureat_media_ids' => array_values(array_unique($ids)), '_luxureat_seed_version' => '20261207',
                '_luxureat_' . $record['kind'] . '_data' => wp_json_encode($data['data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            if ($record['kind'] === 'gallery') {
                $meta['_luxureat_event_id'] = $record['data']['eventId'] ?? '';
                $meta['_luxureat_date'] = $record['data']['date'] ?? '';
                if (($record['data']['kind'] ?? '') === 'video') $meta['_luxureat_video_attachment_id'] = $ids[str_replace('__LUX_MEDIA__', '', $record['data']['src'])];
            }
            $cover = str_replace('__LUX_MEDIA__', '', $record['cover'] ?? '');
            if (isset($ids[$cover])) {
                if (!wp_attachment_is_image($ids[$cover])) throw new RuntimeException('Cover must be an image.');
                $meta['_thumbnail_id'] = $ids[$cover];
            }
            $id = wp_insert_post(wp_slash(array('post_type' => 'post', 'post_status' => 'draft', 'post_title' => $data['title'], 'post_excerpt' => $data['excerpt'], 'post_content' => $data['body'], 'post_category' => array($category->term_id), 'menu_order' => $record['order'], 'comment_status' => 'closed', 'ping_status' => 'closed', 'meta_input' => $meta)), true);
            if (is_wp_error($id)) throw new RuntimeException($id->get_error_message());
            if (get_post($id)->post_content !== $data['body']) throw new RuntimeException('WordPress filtered the imported body; review draft #' . $id);
            foreach (array_unique($ids) as $attachment) {
                $used = get_post_meta($attachment, '_luxureat_used_by', true);
                $used = is_array($used) ? $used : array();
                $used[] = $id;
                update_post_meta($attachment, '_luxureat_used_by', array_values(array_unique($used)));
            }
            $log[] = array('action' => 'draft', 'id' => $id, 'kind' => $record['kind'], 'source_id' => $record['id'], 'lang' => $record['lang'], 'status' => 'draft', 'media' => $ids, 'body_sha256' => hash('sha256', $data['body']));
            if (++$created >= 4 || $remaining <= 0 || time() - $started >= 20) break;
        }
        return $log;
    } finally {
        $history = get_option('luxureat_seed_log', array());
        $history[] = array('at' => gmdate('c'), 'records' => $log);
        update_option('luxureat_seed_log', $history, false);
        delete_option('luxureat_seed_lock');
    }
}

add_action('admin_menu', function () {
    add_management_page('LuxurEat 缺项补齐', 'LuxurEat 缺项补齐', 'manage_options', 'luxureat-content-seed', function () {
        if (!current_user_can('manage_options')) return;
        $manifest = luxureat_seed_manifest(); $missing = array(); $conflicts = array();
        echo '<div class="wrap"><h1>LuxurEat 缺项补齐</h1><p>仅新增有明确来源 ID、类型和语言的缺项，保存为草稿。已有记录、正文、日期和状态均不覆盖；媒体仅按原件 SHA-256 匹配。此工具不会切换生产内容源，也不会发布文章。</p><table class="widefat striped"><thead><tr><th>类型</th><th>来源 ID / 语言</th><th>状态</th></tr></thead><tbody>';
        foreach ($manifest['records'] as $record) {
            $matches = luxureat_seed_matches($record);
            if (!$matches) $missing[] = $record;
            if (count($matches) > 1) $conflicts[] = $record;
            echo '<tr><td>' . esc_html($record['kind']) . '</td><td>' . esc_html($record['id'] . ' / ' . $record['lang']) . '</td><td>';
            foreach ($matches as $post) echo '<a href="' . esc_url(get_edit_post_link($post->ID)) . '">#' . (int) $post->ID . ' ' . esc_html($post->post_status) . '</a> ';
            if (!$matches) echo '缺失（拟新增草稿；' . count($record['media']) . ' 个媒体使用项）';
            echo '</td></tr>';
        }
        echo '</tbody></table><p>待补齐：<strong>' . count($missing) . '</strong>；重复来源标记冲突：<strong>' . count($conflicts) . '</strong>。</p>';
        if ($missing && !$conflicts) {
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="luxureat_content_seed">';
            wp_nonce_field('luxureat-content-seed');
            submit_button('补齐下一批（最多 4 条草稿 / 5 个新媒体）');
            echo '</form>';
        }
        echo '</div>';
    });
});

add_action('admin_post_luxureat_content_seed', function () {
    if (!current_user_can('manage_options') || !current_user_can('upload_files') || !current_user_can('unfiltered_html')) wp_die('Permission denied.', '', array('response' => 403));
    check_admin_referer('luxureat-content-seed');
    try { luxureat_seed_batch(); }
    catch (Throwable $error) { wp_die(esc_html($error->getMessage()), 'Content migration stopped', array('response' => 500)); }
    wp_safe_redirect(admin_url('tools.php?page=luxureat-content-seed')); exit;
});
