<?php
defined('ABSPATH') || exit;

// One reviewed release; remove this screen after the December editorial work is complete.
luxureat_preparation_ignore_hook('admin_menu', function () {
    add_management_page('LuxurEat 12月 SEO 优化', 'LuxurEat 12月 SEO 优化', 'manage_options', 'luxureat-editorial-december', function () {
        $records = require __DIR__ . '/editorial-data.php';
        echo '<div class="wrap"><h1>LuxurEat 12月 SEO 优化</h1><p>仅应用已审核的 30 篇文章。保留文章状态、日期和全部媒体链接，并恢复草稿编辑器自动刷新的原始日期。修改前保存正文与 SEO 元数据备份；正文有并发修改时跳过。</p><table class="widefat"><thead><tr><th>文章</th><th>状态</th><th>焦点关键词</th><th>本次优化</th></tr></thead><tbody>';
        foreach ($records as $record) {
            $post = get_post($record['id']);
            if (!$post) continue;
            echo '<tr><td><a href="' . esc_url(get_edit_post_link($post->ID)) . '">' . esc_html($post->post_title) . '</a></td><td>' . esc_html($post->post_status) . '</td><td>' . esc_html(get_post_meta($post->ID, '_yoast_wpseo_focuskw', true)) . '</td><td>' . (get_post_meta($post->ID, '_luxureat_editorial_20261205', true) ? '已应用' : '待应用') . '</td></tr>';
        }
        echo '</tbody></table><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="luxureat_editorial_december">';
        wp_nonce_field('luxureat-editorial-december');
        submit_button('应用下一批优化（4 篇）');
        echo '</form></div>';
    });
});

luxureat_preparation_ignore_hook('admin_post_luxureat_editorial_december', function () {
    if (!current_user_can('manage_options') || !current_user_can('unfiltered_html')) wp_die('Permission denied.', '', array('response' => 403));
    check_admin_referer('luxureat-editorial-december');
    $records = require __DIR__ . '/editorial-data.php';
    $done = 0;
    foreach ($records as $record) {
        $id = (int) $record['id'];
        $post = get_post($id);
        if (!$post || !current_user_can('edit_post', $id) || get_post_meta($id, '_luxureat_source_id', true) !== $record['source']) continue;
        if (get_post_meta($id, '_luxureat_editorial_20261205', true)) {
            // Draft editor saves refresh an implicit date; retain the reviewed original date explicitly.
            if ($post->post_status === 'draft' && ($post->post_date !== $record['date'] || $post->post_date_gmt === '0000-00-00 00:00:00')) {
                $result = wp_update_post(array('ID' => $id, 'post_date' => $record['date'], 'post_date_gmt' => get_gmt_from_date($record['date']), 'edit_date' => true), true);
                if (is_wp_error($result)) wp_die(esc_html($result->get_error_message()));
                if (++$done >= 4) break;
            }
            continue;
        }
        if (!hash_equals($record['hash'], hash('sha256', $post->post_content))) continue;
        $backup = array('content' => $post->post_content, 'meta' => array());
        foreach ($record['meta'] as $key => $value) $backup['meta'][$key] = get_post_meta($id, $key, true);
        if (!get_option('luxureat_editorial_backup_20261205_' . $id) && !add_option('luxureat_editorial_backup_20261205_' . $id, $backup, '', false)) wp_die('Could not save editorial backup.');
        wp_save_post_revision($id);
        $processor = new WP_HTML_Tag_Processor($record['body']);
        while ($processor->next_tag('IMG')) {
            $source = $processor->get_attribute('src');
            if (!$source) continue;
            $attachment = attachment_url_to_postid($source);
            if ($attachment) $processor->add_class('wp-image-' . $attachment);
        }
        $result = wp_update_post(wp_slash(array('ID' => $id, 'post_content' => $processor->get_updated_html())), true);
        if (is_wp_error($result)) wp_die(esc_html($result->get_error_message()));
        foreach ($record['meta'] as $key => $value) update_post_meta($id, $key, $value);
        update_post_meta($id, '_luxureat_editorial_20261205', gmdate('c'));
        if (++$done >= 4) break;
    }
    if (function_exists('wp_cache_clear_cache')) wp_cache_clear_cache();
    wp_safe_redirect(admin_url('tools.php?page=luxureat-editorial-december'));
    exit;
});
