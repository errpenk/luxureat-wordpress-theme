<?php
defined('ABSPATH') || exit;

function luxureat_prepare_page_background_manifest() {
    static $data;
    if ($data === null) {
        $data = json_decode(file_get_contents(__DIR__ . '/page-background-manifest.json'), true);
        if (!is_array($data) || ($data['version'] ?? 0) !== 1 || count($data['roles'] ?? array()) !== 41 || count($data['records'] ?? array()) !== 4) throw new RuntimeException('Invalid audited page backgrounds.');
    }
    return $data;
}

function luxureat_prepare_page_background_roles($route) {
    foreach (luxureat_prepare_page_background_manifest()['records'] as $record) if ($record['route'] === $route) return $record['roles'];
    return array();
}

function luxureat_prepare_seed_page_backgrounds($originals = false) {
    luxureat_prepare_seed_acquire_lock(); $log = array();
    try {
        $manifest = luxureat_prepare_page_background_manifest(); $index = luxureat_prepare_seed_hash_index(); $remaining = $originals ? 5 : 0;
        if ($originals) {
            foreach ($manifest['roles'] as $asset) if (!luxureat_prepare_seed_attachment($asset['path'], $asset, $index, $remaining, $log)) break;
            return $log;
        }
        foreach ($manifest['records'] as $record) {
            $matches = get_posts(array('post_type'=>'page', 'post_status'=>array_keys(get_post_stati()), 'numberposts'=>-1, 'meta_key'=>'_luxureat_migration_route', 'meta_value'=>$record['route']));
            if (count($matches) !== 1) throw new RuntimeException('Ambiguous background page identity.');
            $post = $matches[0];
            if ($post->post_status !== 'publish' || $post->post_password !== '') continue;
            // An existing native selection, including an intentional empty selection, wins.
            if (metadata_exists('post', $post->ID, '_luxureat_page_backgrounds')) continue;
            $mapping = array();
            foreach ($record['roles'] as $role) {
                $asset = $manifest['roles'][$role];
                $id = luxureat_prepare_seed_attachment($asset['path'], $asset, $index, $remaining, $log);
                if (!$id) throw new RuntimeException('Import background originals first: ' . $role);
                $url = luxureat_prepare_product_attachment_url($id, 'image');
                if (is_wp_error($url)) throw new RuntimeException($url->get_error_message());
                $mapping[$role] = $id;
            }
            $ids = array_values(array_unique(array_values($mapping)));
            $owned = get_post_meta($post->ID, '_luxureat_media_ids', true);
            if ($owned !== '' && !is_array($owned)) throw new RuntimeException('Invalid existing page media.');
            foreach ($ids as $id) { $used = get_post_meta($id, '_luxureat_used_by', true); if ($used !== '' && !is_array($used)) throw new RuntimeException('Invalid existing shared media usage.'); }
            clean_post_cache($post->ID); $current = get_post($post->ID);
            if ($current->post_status !== 'publish' || $current->post_password !== '' || $current->post_modified !== $post->post_modified || get_post_meta($post->ID, '_luxureat_media_ids', true) !== $owned) throw new RuntimeException('Page changed during background preparation.');
            if (!add_post_meta($post->ID, '_luxureat_page_backgrounds', $mapping, true)) throw new RuntimeException('Existing background selections were preserved; reload for review.');
            update_post_meta($post->ID, '_luxureat_media_ids', array_values(array_unique(array_merge(is_array($owned) ? $owned : array(), $ids))));
            foreach ($ids as $id) { $used = get_post_meta($id, '_luxureat_used_by', true); update_post_meta($id, '_luxureat_used_by', array_values(array_unique(array_merge(is_array($used) ? $used : array(), array($post->ID))))); }
            $log[] = array('action'=>'page_backgrounds', 'id'=>$post->ID, 'route'=>$record['route'], 'roles'=>count($mapping));
            if (count($log) >= 2) break;
        }
        return $log;
    } finally {
        if ($log) { $history = get_option('luxureat_seed_log', array()); $history[] = array('at'=>gmdate('c'), 'records'=>$log); update_option('luxureat_seed_log', $history, false); }
        delete_option('luxureat_seed_lock');
    }
}

foreach (array('background_originals', 'page_backgrounds') as $background_action) luxureat_preparation_ignore_hook('admin_post_luxureat_' . $background_action, function () use ($background_action) {
    if (!current_user_can('manage_options') || !current_user_can('upload_files') || !current_user_can('unfiltered_html')) wp_die('Permission denied.', '', array('response'=>403));
    check_admin_referer('luxureat-' . str_replace('_', '-', $background_action));
    try { luxureat_prepare_seed_page_backgrounds($background_action === 'background_originals'); }
    catch (Throwable $error) { wp_die(esc_html($error->getMessage())); }
    wp_safe_redirect(admin_url('tools.php?page=luxureat-content-seed')); exit;
});

function luxureat_prepare_page_background_css($post, $route) {
    $mapping = get_post_meta($post->ID, '_luxureat_page_backgrounds', true);
    if (!is_array($mapping)) return '';
    $css = '';
    foreach (luxureat_prepare_page_background_roles($route) as $role) {
        if (empty($mapping[$role])) continue;
        $url = luxureat_prepare_product_attachment_url($mapping[$role], 'image');
        if (is_wp_error($url)) continue;
        $quoted = wp_json_encode($url, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $css .= '--lux-bg-' . $role . ':url(' . str_replace('<', '\\3c ', $quoted) . ');';
    }
    return $css === '' ? '' : '<style id="luxureat-page-backgrounds">:root{' . $css . '}</style>';
}

luxureat_preparation_ignore_hook('wp_head', function () {
    $route = luxureat_prepare_static_current_path();
    $aliases = luxureat_prepare_static_aliases();
    $route = $route === '' || $route === '__home' ? 'zh' : ($aliases[$route] ?? $route);
    if (!luxureat_prepare_page_background_roles($route)) return;
    $pages = luxureat_prepare_migration_pages(); $page = $pages[$route] ?? null;
    if (!$page || (!luxureat_prepare_content_route_available($route) && !luxureat_prepare_migration_is_preview($route, $page))) return;
    echo luxureat_prepare_page_background_css($page, $route);
}, 20);

luxureat_preparation_ignore_hook('add_meta_boxes_page', function ($post) {
    if (!luxureat_prepare_page_background_roles(get_post_meta($post->ID, '_luxureat_migration_route', true))) return;
    add_meta_box('luxureat-page-backgrounds', 'LuxurEat 页面背景图片', function ($post) {
        $mapping = get_post_meta($post->ID, '_luxureat_page_backgrounds', true);
        wp_nonce_field('luxureat-page-background-editor', 'luxureat_page_background_nonce');
        echo '<div id="luxureat-page-background-editor" data-editor-prefix="luxureat_page_background"><input type="hidden" name="luxureat_page_background[version]" value="' . esc_attr(hash('sha256', serialize($mapping))) . '"><p>背景图片按原有位置选择，桌面图和手机图分别保存；清空后该位置不显示图片。</p>';
        foreach (luxureat_prepare_page_background_roles(get_post_meta($post->ID, '_luxureat_migration_route', true)) as $role) luxureat_prepare_product_editor_row($role, 0, array('_mime'=>'image', 'src'=>$mapping[$role] ?? ''), array('src'=>$role), 'luxureat_page_background');
        echo '</div>';
    }, 'page', 'normal');
});

luxureat_preparation_ignore_hook('admin_enqueue_scripts', function ($hook) {
    if (!in_array($hook, array('post.php', 'post-new.php'), true)) return;
    $post = get_post();
    if (!$post || $post->post_type !== 'page' || !luxureat_prepare_page_background_roles(get_post_meta($post->ID, '_luxureat_migration_route', true))) return;
    wp_enqueue_media(array('post'=>$post->ID));
    wp_enqueue_script('luxureat-product-editor', get_template_directory_uri() . '/assets/js/product-editor.js', array('media-editor'), filemtime(__DIR__ . '/assets/js/product-editor.js'), true);
});

function luxureat_prepare_page_background_editor_data($post, $input) {
    if (!is_array($input)) return new WP_Error('luxureat_background_fields', 'Invalid background fields.');
    $roles = luxureat_prepare_page_background_roles(get_post_meta($post->ID, '_luxureat_migration_route', true));
    $before = get_post_meta($post->ID, '_luxureat_page_backgrounds', true);
    $mapping = is_array($before) ? $before : array();
    foreach ($input as $role=>$rows) {
        if ($role === 'version') continue;
        if (!in_array($role, $roles, true) || !is_array($rows) || !is_string($rows[0]['src'] ?? null)) return new WP_Error('luxureat_background_fields', 'Invalid background role.');
        $id = $rows[0]['src'];
        if ($id === '') { $mapping[$role] = 0; continue; }
        $url = luxureat_prepare_product_attachment_url($id, 'image');
        if (is_wp_error($url)) return $url;
        $mapping[$role] = (int) $id;
    }
    return $mapping;
}

luxureat_preparation_ignore_hook('save_post_page', function ($id, $post) {
    if (wp_is_post_revision($id) || wp_is_post_autosave($id) || !current_user_can('edit_post', $id) || !luxureat_prepare_page_background_roles(get_post_meta($id, '_luxureat_migration_route', true))) return;
    $nonce = $_POST['luxureat_page_background_nonce'] ?? '';
    if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'luxureat-page-background-editor') || !isset($_POST['luxureat_page_background'])) return;
    $input = wp_unslash($_POST['luxureat_page_background']); $before = get_post_meta($id, '_luxureat_page_backgrounds', true);
    $valid = is_array($input) && is_string($input['version'] ?? null) && hash_equals(hash('sha256', serialize($before)), $input['version']);
    $mapping = $valid ? luxureat_prepare_page_background_editor_data($post, $input) : new WP_Error('luxureat_background_changed', 'Backgrounds changed while editing.');
    if (!is_wp_error($mapping) && ($mapping === $before || update_post_meta($id, '_luxureat_page_backgrounds', $mapping, $before))) return;
    luxureat_preparation_filter('redirect_post_location', function ($url) { return add_query_arg('luxureat_background_error', '1', $url); });
}, 10, 2);

luxureat_preparation_ignore_hook('admin_notices', function () {
    if (($_GET['luxureat_background_error'] ?? '') === '1') echo '<div class="notice notice-error"><p>页面背景图片未保存：请检查媒体类型，或重新载入其他窗口已修改的页面。原有背景选择已保留。</p></div>';
});
