<?php
defined('ABSPATH') || exit;

function luxureat_page_background_manifest() {
    static $allowed;
    if ($allowed === null) {
        $file = __DIR__ . '/assets/css/market-services.css';
        preg_match_all('/var\(--lux-bg-([a-z0-9-]+), none\)/', is_readable($file) ? file_get_contents($file) : '', $matches);
        $allowed = array_fill_keys($matches[1], true);
    }
    $records = array();
    foreach (luxureat_migration_pages() as $route=>$page) {
        $mapping = get_post_meta($page->ID, '_luxureat_page_backgrounds', true);
        $roles = is_array($mapping) ? array_keys(array_intersect_key($mapping, $allowed)) : array();
        // Keep these positions editable even when an image has not yet been selected.
        if (in_array($route, array('zh/cooperation', 'en/cooperation'), true)) {
            $roles[] = 'quote-desktop';
            $roles[] = 'quote-mobile';
            $roles[] = 'bulk-supply';
            $roles[] = 'hospitality';
            $roles[] = 'catalogue-texture';
        } elseif (in_array($route, array('zh/certification', 'en/certification'), true)) {
            $roles[] = 'food-safety';
            $roles[] = 'market-access';
        }
        if ($roles) $records[] = array('route'=>$route, 'roles'=>$roles);
    }
    return array('records'=>$records);
}

function luxureat_page_background_roles($route) {
    foreach (luxureat_page_background_manifest()['records'] as $record) if ($record['route'] === $route) return $record['roles'];
    return array();
}


function luxureat_page_background_css($post, $route) {
    $mapping = get_post_meta($post->ID, '_luxureat_page_backgrounds', true);
    if (!is_array($mapping)) return '';
    $css = '';
    $mobile_css = '';
    $hints = '';
    $cards = '';
    $hero = array('china-market-insights'=>'china-market-hero', 'import-export-services'=>'china-services-hero')[basename($route)] ?? '';
    $services = $hero === 'china-services-hero' && str_contains($GLOBALS['luxureat_font_view'] ?? '', 'lux-service-bento');
    foreach (luxureat_page_background_roles($route) as $role) {
        if (empty($mapping[$role])) continue;
        $url = luxureat_product_attachment_url($mapping[$role], 'image');
        if (is_wp_error($url)) continue;
        $mobile = wp_get_attachment_image_url($mapping[$role], 'medium_large');
        if ($mobile) $mobile = luxureat_origin_upload_images($mobile);
        // The three circular controls are only 88–104px across, even on desktop.
        if ($hero === 'china-services-hero' && $mobile && in_array($role, array('contact-global-network', 'gifting-global-partnership', 'home-partnership-fair'), true)) {
            $url = $mobile;
        }
        $quoted = wp_json_encode($url, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $css .= '--lux-bg-' . $role . ':url(' . str_replace('<', '\\3c ', $quoted) . ');';
        if ($hero && ($role === $hero || $role === $hero . '-mobile')) {
            $phone = $role !== $hero;
            $media = $phone ? '(max-width:640px)' : 'not all and (max-width:640px)';
            $src = $phone && $mobile ? $mobile : $url;
            $hints .= '<link rel="preload" as="image" fetchpriority="high" media="' . $media . '" href="' . esc_url($src) . '">';
        }
        // Start only the first row before the deferred background observer runs.
        if ($services && $role === 'service-nav-import') {
            $cards .= '<link rel="preload" as="image" fetchpriority="low" media="(max-width:640px)" href="' . esc_url($mobile ? $mobile : $url) . '">';
            $cards .= '<link rel="preload" as="image" fetchpriority="low" media="not all and (max-width:640px)" href="' . esc_url($url) . '">';
        }
        if ($services && $role === 'service-nav-sourcing') {
            $cards .= '<link rel="preload" as="image" fetchpriority="low" media="(min-width:901px)" href="' . esc_url($url) . '">';
        }
        if ($mobile) $mobile_css .= '--lux-bg-' . $role . ':url(' . str_replace('<', '\\3c ', wp_json_encode($mobile, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . ');';
    }
    return $css === '' ? '' : $hints . $cards . '<style id="luxureat-page-backgrounds">:root{' . $css . '}@media(max-width:640px){:root{' . $mobile_css . '}}</style>';
}

function luxureat_page_background_head() {
    // Market and services pages call this before the fonts and inline styles.
    remove_action('wp_head', __FUNCTION__, 20);
    $route = luxureat_static_current_path();
    $aliases = luxureat_static_aliases();
    $route = $route === '' || $route === '__home' ? 'zh' : ($aliases[$route] ?? $route);
    if (!luxureat_page_background_roles($route)) return;
    $pages = luxureat_migration_pages(); $page = $pages[$route] ?? null;
    if (!$page || (!luxureat_content_route_available($route) && !luxureat_migration_is_preview($route, $page))) return;
    echo luxureat_page_background_css($page, $route);
}
add_action('wp_head', 'luxureat_page_background_head', 20);

add_action('add_meta_boxes_page', function ($post) {
    if (!luxureat_page_background_roles(get_post_meta($post->ID, '_luxureat_migration_route', true))) return;
    add_meta_box('luxureat-page-backgrounds', 'LuxurEat 页面背景图片', function ($post) {
        $mapping = get_post_meta($post->ID, '_luxureat_page_backgrounds', true);
        wp_nonce_field('luxureat-page-background-editor', 'luxureat_page_background_nonce');
        echo '<div id="luxureat-page-background-editor" data-editor-prefix="luxureat_page_background"><input type="hidden" name="luxureat_page_background[version]" value="' . esc_attr(hash('sha256', serialize($mapping))) . '"><p>标有 desktop 和 mobile 的位置分别选图，其他位置会自动适配手机尺寸。清空后该位置不显示图片。</p>';
        $labels = array('bulk-supply'=>'大宗采购服务', 'hospitality'=>'餐饮供应', 'catalogue-texture'=>'采购与定制方案背景', 'food-safety'=>'食品安全控制', 'market-access'=>'多元市场准入');
        foreach (luxureat_page_background_roles(get_post_meta($post->ID, '_luxureat_migration_route', true)) as $role) luxureat_product_editor_row($role, 0, array('_mime'=>'image', 'src'=>$mapping[$role] ?? ''), array('src'=>$labels[$role] ?? $role), 'luxureat_page_background');
        echo '</div>';
    }, 'page', 'normal');
});

add_action('admin_enqueue_scripts', function ($hook) {
    if (!in_array($hook, array('post.php', 'post-new.php'), true)) return;
    $post = get_post();
    if (!$post || $post->post_type !== 'page' || !luxureat_page_background_roles(get_post_meta($post->ID, '_luxureat_migration_route', true))) return;
    wp_enqueue_media(array('post'=>$post->ID));
    wp_enqueue_script('luxureat-product-editor', get_template_directory_uri() . '/assets/js/product-editor.js', array('media-editor'), filemtime(__DIR__ . '/assets/js/product-editor.js'), true);
});

function luxureat_page_background_editor_data($post, $input) {
    if (!is_array($input)) return new WP_Error('luxureat_background_fields', 'Invalid background fields.');
    $roles = luxureat_page_background_roles(get_post_meta($post->ID, '_luxureat_migration_route', true));
    $before = get_post_meta($post->ID, '_luxureat_page_backgrounds', true);
    $mapping = is_array($before) ? $before : array();
    foreach ($input as $role=>$rows) {
        if ($role === 'version') continue;
        if (!in_array($role, $roles, true) || !is_array($rows) || !is_string($rows[0]['src'] ?? null)) return new WP_Error('luxureat_background_fields', 'Invalid background role.');
        $id = $rows[0]['src'];
        if ($id === '') { $mapping[$role] = 0; continue; }
        $url = luxureat_product_attachment_url($id, 'image');
        if (is_wp_error($url)) return $url;
        $mapping[$role] = (int) $id;
    }
    return $mapping;
}

add_action('save_post_page', function ($id, $post) {
    if (wp_is_post_revision($id) || wp_is_post_autosave($id) || !current_user_can('edit_post', $id) || !luxureat_page_background_roles(get_post_meta($id, '_luxureat_migration_route', true))) return;
    $nonce = $_POST['luxureat_page_background_nonce'] ?? '';
    if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'luxureat-page-background-editor') || !isset($_POST['luxureat_page_background'])) return;
    $input = wp_unslash($_POST['luxureat_page_background']); $before = get_post_meta($id, '_luxureat_page_backgrounds', true);
    $valid = is_array($input) && is_string($input['version'] ?? null) && hash_equals(hash('sha256', serialize($before)), $input['version']);
    $mapping = $valid ? luxureat_page_background_editor_data($post, $input) : new WP_Error('luxureat_background_changed', 'Backgrounds changed while editing.');
    if (!is_wp_error($mapping) && ($mapping === $before || update_post_meta($id, '_luxureat_page_backgrounds', $mapping, $before))) return;
    add_filter('redirect_post_location', function ($url) { return add_query_arg('luxureat_background_error', '1', $url); });
}, 10, 2);

add_action('admin_notices', function () {
    if (($_GET['luxureat_background_error'] ?? '') === '1') echo '<div class="notice notice-error"><p>页面背景图片未保存：请检查媒体类型，或重新载入其他窗口已修改的页面。原有背景选择已保留。</p></div>';
});
