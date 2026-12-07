<?php
defined('ABSPATH') || exit;

function luxureat_prepare_public_content_manifest() {
    $rows = json_decode(file_get_contents(__DIR__ . '/public-content-manifest.json'), true);
    if (!is_array($rows) || count($rows) !== 154) throw new RuntimeException('Invalid public-content manifest.');
    return $rows;
}

function luxureat_prepare_public_content_post($row) {
    $post = get_post((int) $row['wp_id']);
    if (!$post || $post->post_type !== 'post' || get_post_meta($post->ID, '_luxureat_seed_version', true) !== '20261207') return null;
    foreach (array('kind', 'source_id', 'lang', 'route') as $key) {
        if (get_post_meta($post->ID, '_luxureat_' . $key, true) !== $row[$key]) return null;
    }
    return $post;
}

function luxureat_prepare_public_content_row($id) {
    foreach (luxureat_prepare_public_content_manifest() as $row) {
        if ((int) $row['wp_id'] === (int) $id && luxureat_prepare_public_content_post($row)) return $row;
    }
    return null;
}

function luxureat_prepare_public_content_url($row, $fragment = true) {
    $parts = explode('#', $row['route'], 2);
    return luxureat_prepare_static_url(trim($parts[0], '/'), $fragment && isset($parts[1]) ? '#' . $parts[1] : '');
}

// These records existed publicly at their original routes before WordPress storage migration.
function luxureat_prepare_public_content_batch() {
    $rows = luxureat_prepare_public_content_manifest();
    $previous = get_option('luxureat_public_content_lock', false);
    if ($previous && time() - (int) $previous > 300) {
        global $wpdb;
        if ($wpdb->delete($wpdb->options, array('option_name' => 'luxureat_public_content_lock', 'option_value' => (string) $previous))) wp_cache_delete('luxureat_public_content_lock', 'options');
    }
    if (!add_option('luxureat_public_content_lock', time(), '', false)) throw new RuntimeException('Another public-state batch is running.');
    $log = array();
    try {
        foreach ($rows as $row) {
            $post = luxureat_prepare_public_content_post($row);
            if (!$post || !in_array($post->post_status, array('draft', 'publish'), true) || $post->post_password !== '') throw new RuntimeException('Public-content identity/status conflict: ' . $row['wp_id']);
        }
        foreach ($rows as $row) {
            $post = luxureat_prepare_public_content_post($row);
            if ($post->post_status === 'publish') continue;
            if (!current_user_can('edit_post', $post->ID)) throw new RuntimeException('Cannot edit record: ' . $post->ID);
            $result = wp_update_post(array('ID' => $post->ID, 'post_status' => 'publish', 'post_date' => $post->post_date, 'post_date_gmt' => get_gmt_from_date($post->post_date), 'edit_date' => true), true);
            if (is_wp_error($result)) throw new RuntimeException($result->get_error_message());
            $after = get_post($post->ID);
            if ($after->post_status !== 'publish' || $after->post_date !== $post->post_date) throw new RuntimeException('Publication date/status mismatch: ' . $post->ID);
            $log[] = array('id' => $post->ID, 'source_id' => $row['source_id'], 'action' => 'preserve_public', 'date' => $post->post_date);
            if (count($log) >= 10) break;
        }
    } finally {
        delete_option('luxureat_public_content_lock');
        if ($log) {
            $history = get_option('luxureat_public_content_log', array());
            $history[] = array('at' => gmdate('c'), 'records' => $log);
            update_option('luxureat_public_content_log', $history, false);
            if (function_exists('wp_cache_clear_cache')) wp_cache_clear_cache();
        }
    }
    return $log;
}

function luxureat_prepare_public_content_redirect() {
    if (!is_singular('post') || is_preview()) return;
    $post = get_queried_object();
    if (!$post || $post->post_status !== 'publish') return;
    $row = luxureat_prepare_public_content_row($post->ID);
    if (!$row) return;
    wp_safe_redirect(luxureat_prepare_public_content_url($row), 301);
    exit;
}
luxureat_preparation_ignore_hook('template_redirect', 'luxureat_prepare_public_content_redirect', -30);

function luxureat_prepare_public_content_canonical($canonical) {
    if (!is_singular('post') || is_preview()) return $canonical;
    $post = get_queried_object();
    $row = $post && $post->post_status === 'publish' ? luxureat_prepare_public_content_row($post->ID) : null;
    return $row ? luxureat_prepare_public_content_url($row, false) : $canonical;
}
luxureat_preparation_filter('wpseo_canonical', 'luxureat_prepare_public_content_canonical', 20);
luxureat_preparation_filter('wpseo_opengraph_url', 'luxureat_prepare_public_content_canonical', 20);

luxureat_preparation_ignore_hook('pre_get_posts', function ($query) {
    if (is_admin() || !$query->is_main_query() || !($query->is_home() || $query->is_archive() || $query->is_search())) return;
    $ids = array();
    foreach (luxureat_prepare_public_content_manifest() as $row) if (luxureat_prepare_public_content_post($row)) $ids[] = (int) $row['wp_id'];
    $query->set('post__not_in', array_values(array_unique(array_merge((array) $query->get('post__not_in'), $ids))));
});

luxureat_preparation_ignore_hook('admin_menu', function () {
    add_management_page('LuxurEat 原公开内容状态', 'LuxurEat 原公开内容状态', 'manage_options', 'luxureat-public-content', function () {
        if (!current_user_can('manage_options')) return;
        $drafts = 0; $published = 0; $conflicts = 0;
        echo '<div class="wrap"><h1>LuxurEat 原公开内容状态</h1><p>仅处理已核实的 154 条迁入记录。它们迁移前已在原站公开；原有文章、草稿、私密和回收站记录不在此名单内。每批最多 10 条，保留已有标题、正文、图片、顺序及创建日期。新增详情地址返回原站公开链接。</p><table class="widefat striped"><thead><tr><th>ID</th><th>类型 / 语言 / 来源</th><th>状态</th></tr></thead><tbody>';
        foreach (luxureat_prepare_public_content_manifest() as $row) {
            $post = luxureat_prepare_public_content_post($row);
            if (!$post || !in_array($post->post_status, array('draft', 'publish'), true) || $post->post_password !== '') $conflicts++;
            elseif ($post->post_status === 'draft') $drafts++;
            else $published++;
            echo '<tr><td>' . (int) $row['wp_id'] . '</td><td>' . esc_html($row['kind'] . ' / ' . $row['lang'] . ' / ' . $row['source_id']) . '</td><td>' . esc_html($post ? $post->post_status : '标识冲突') . '</td></tr>';
        }
        echo '</tbody></table><p>已保持公开：<strong>' . $published . '</strong>；待处理：<strong>' . $drafts . '</strong>；冲突：<strong>' . $conflicts . '</strong>。</p>';
        if ($drafts && !$conflicts) {
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="luxureat_preserve_public">';
            wp_nonce_field('luxureat-preserve-public');
            submit_button('保持原公开状态：处理下一批（最多 10 条）');
            echo '</form>';
        }
        echo '</div>';
    });
});

luxureat_preparation_ignore_hook('admin_post_luxureat_preserve_public', function () {
    if (!current_user_can('manage_options')) wp_die('Permission denied.', '', array('response' => 403));
    check_admin_referer('luxureat-preserve-public');
    try { luxureat_prepare_public_content_batch(); }
    catch (Throwable $error) { wp_die(esc_html($error->getMessage()), 'Public state transition stopped', array('response' => 500)); }
    wp_safe_redirect(admin_url('tools.php?page=luxureat-public-content')); exit;
});
