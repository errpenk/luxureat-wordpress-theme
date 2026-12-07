<?php
defined('ABSPATH') || exit;

function luxureat_prepare_shared_roles() {
    return array('header-logo', 'footer-brand', 'footer-social', 'footer-contact', 'footer-bottom', 'privacy', 'cookie', 'terms', 'shipping', 'wechat', 'product-wechat', 'cookie-banner', 'event-atlas', 'newsletter');
}

function luxureat_prepare_shared_post($role, $lang, $public = true) {
    if (!in_array($role, luxureat_prepare_shared_roles(), true) || !in_array($lang, array('zh', 'en'), true)) return null;
    $matches = get_posts(array('post_type'=>'wp_block', 'post_status'=>array_keys(get_post_stati()), 'numberposts'=>2, 'meta_query'=>array('relation'=>'AND', array('key'=>'_luxureat_shared_role', 'value'=>$role), array('key'=>'_luxureat_lang', 'value'=>$lang))));
    if (count($matches) !== 1) return null;
    $post = $matches[0];
    if (strpos($post->post_content, '<?') !== false || ($public && ($post->post_status !== 'publish' || $post->post_password !== ''))) return null;
    return $post;
}

function luxureat_prepare_shared_html($role, $lang) {
    $post = luxureat_prepare_shared_post($role, $lang);
    return $post ? do_blocks($post->post_content) : '';
}

function luxureat_prepare_shared_logo_url($lang) {
    $html = new WP_HTML_Tag_Processor(luxureat_prepare_shared_html('footer-brand', $lang));
    return $html->next_tag('IMG') ? (string) $html->get_attribute('src') : '';
}

function luxureat_prepare_shared_payload($lang) {
    return array('cookieHtml'=>luxureat_prepare_shared_html('cookie-banner', $lang), 'productWechatHtml'=>luxureat_prepare_shared_html('product-wechat', $lang), 'eventAtlasHtml'=>luxureat_prepare_shared_html('event-atlas', $lang), 'endpoint'=>rest_url('luxureat/v1/shared/' . $lang . '/'), 'catalogEndpoint'=>rest_url('luxureat/v1/catalog/' . $lang . '/'));
}

luxureat_preparation_ignore_hook('rest_api_init', function () {
    register_rest_route('luxureat/v1', '/shared/(?P<lang>zh|en)/(?P<role>privacy|cookie|terms|shipping|wechat)', array(
        'methods'=>'GET', 'permission_callback'=>'__return_true',
        'callback'=>function ($request) {
            $post = luxureat_prepare_shared_post($request['role'], $request['lang']);
            $response = $post ? new WP_REST_Response(array('html'=>do_blocks($post->post_content))) : new WP_REST_Response(array('code'=>'luxureat_shared_unavailable', 'message'=>'Content unavailable.'), 404);
            $response->header('Cache-Control', 'no-store, max-age=0');
            return $response;
        },
    ));
});

function luxureat_prepare_shared_manifest() {
    $data = json_decode(file_get_contents(__DIR__ . '/shared-content-manifest.json'), true);
    if (!is_array($data) || ($data['version'] ?? 0) !== 1 || count($data['records'] ?? array()) !== 28 || count($data['assets'] ?? array()) !== 7) throw new RuntimeException('Invalid audited shared content.');
    return $data;
}

function luxureat_prepare_seed_shared_content($originals = false) {
    luxureat_prepare_seed_acquire_lock(); $log = array();
    try {
        $manifest = luxureat_prepare_shared_manifest(); $index = luxureat_prepare_seed_hash_index(); $remaining = $originals ? 5 : 0;
        if ($originals) {
            foreach ($manifest['assets'] as $path=>$asset) if (!luxureat_prepare_seed_attachment($path, $asset, $index, $remaining, $log)) break;
            return $log;
        }
        foreach ($manifest['records'] as $record) {
            $role = $record['role']; $lang = $record['lang']; $body = $record['body'];
            if (!in_array($role, luxureat_prepare_shared_roles(), true) || !in_array($lang, array('zh', 'en'), true) || !hash_equals($record['sha256'], hash('sha256', $body)) || strpos($body, '<?') !== false || preg_match('~<(?:script|style)\b~i', $body)) throw new RuntimeException('Unreviewed shared content.');
            $matches = get_posts(array('post_type'=>'wp_block', 'post_status'=>array_keys(get_post_stati()), 'numberposts'=>2, 'meta_query'=>array('relation'=>'AND', array('key'=>'_luxureat_shared_role', 'value'=>$role), array('key'=>'_luxureat_lang', 'value'=>$lang))));
            if (count($matches) > 1) throw new RuntimeException('Ambiguous shared block identity.');
            if ($matches) continue;
            $replacements = array(); $ids = array();
            preg_match_all('~__LUX_MEDIA__((?:media|documents)/[a-zA-Z0-9/._-]+)~', $body, $refs);
            foreach (array_unique($refs[1]) as $path) {
                if (!isset($manifest['assets'][$path])) throw new RuntimeException('Unreviewed shared media.');
                $id = luxureat_prepare_seed_attachment($path, $manifest['assets'][$path], $index, $remaining, $log);
                if (!$id) throw new RuntimeException('Import shared originals first.');
                $type = wp_check_filetype($path)['type'];
                $url = luxureat_prepare_product_attachment_url($id, strpos($type, 'image/') === 0 ? 'image' : $type);
                if (is_wp_error($url)) throw new RuntimeException($url->get_error_message());
                $used = get_post_meta($id, '_luxureat_used_by', true);
                if ($used !== '' && !is_array($used)) throw new RuntimeException('Invalid existing shared media usage.');
                $replacements['__LUX_MEDIA__' . $path] = $url; $ids[] = $id;
            }
            foreach ($manifest['uiIcons'] as $path) $replacements['__LUX_UI__' . $path] = get_template_directory_uri() . '/assets/' . $path;
            $body = strtr($body, $replacements);
            if (strpos($body, '__LUX_') !== false) throw new RuntimeException('Unresolved shared content binding.');
            $ids = array_values(array_unique($ids));
            $content = '<!-- wp:html -->' . $body . '<!-- /wp:html -->';
            $id = wp_insert_post(wp_slash(array('post_type'=>'wp_block', 'post_status'=>'publish', 'post_name'=>'luxureat-shared-' . $lang . '-' . $role, 'post_title'=>$record['title'], 'post_content'=>$content, 'meta_input'=>array('_luxureat_shared_role'=>$role, '_luxureat_lang'=>$lang, '_luxureat_kind'=>'shared', '_luxureat_media_ids'=>$ids, '_luxureat_origin_sha256'=>$record['sha256']))), true);
            if (is_wp_error($id)) throw new RuntimeException($id->get_error_message());
            if (get_post($id)->post_content !== $content) throw new RuntimeException('WordPress changed shared content markup.');
            foreach ($ids as $attachment_id) { $used = get_post_meta($attachment_id, '_luxureat_used_by', true); update_post_meta($attachment_id, '_luxureat_used_by', array_values(array_unique(array_merge(is_array($used) ? $used : array(), array($id))))); }
            $log[] = array('action'=>'shared_content', 'id'=>$id, 'role'=>$role, 'lang'=>$lang, 'sha256'=>hash('sha256', $content));
            if (count($log) >= 2) break;
        }
        return $log;
    } finally {
        if ($log) { $history = get_option('luxureat_seed_log', array()); $history[] = array('at'=>gmdate('c'), 'records'=>$log); update_option('luxureat_seed_log', $history, false); }
        delete_option('luxureat_seed_lock');
    }
}

foreach (array('shared_originals', 'shared_content') as $shared_action) luxureat_preparation_ignore_hook('admin_post_luxureat_' . $shared_action, function () use ($shared_action) {
    if (!current_user_can('manage_options') || !current_user_can('upload_files') || !current_user_can('unfiltered_html')) wp_die('Permission denied.', '', array('response'=>403));
    check_admin_referer('luxureat-' . str_replace('_', '-', $shared_action));
    try { luxureat_prepare_seed_shared_content($shared_action === 'shared_originals'); }
    catch (Throwable $error) { wp_die(esc_html($error->getMessage())); }
    wp_safe_redirect(admin_url('tools.php?page=luxureat-shared-content')); exit;
});

luxureat_preparation_ignore_hook('admin_menu', function () {
    add_management_page('LuxurEat 共享内容', 'LuxurEat 共享内容', 'edit_pages', 'luxureat-shared-content', function () {
        if (!current_user_can('edit_pages')) return;
        echo '<div class="wrap"><h1>LuxurEat 共享内容</h1><p>各位置分别使用原生 WordPress 区块编辑；中英文分别保存。现有草稿和私密状态均予保留。</p><table class="widefat"><thead><tr><th>位置</th><th>语言</th><th>状态</th><th>编辑</th></tr></thead><tbody>';
        foreach (array('zh', 'en') as $lang) foreach (luxureat_prepare_shared_roles() as $role) {
            $post = luxureat_prepare_shared_post($role, $lang, false);
            echo '<tr><td>' . esc_html($role) . '</td><td>' . esc_html($lang) . '</td><td>' . esc_html($post ? $post->post_status : '未关联或身份冲突') . '</td><td>';
            if ($post && current_user_can('edit_post', $post->ID)) echo '<a href="' . esc_url(get_edit_post_link($post->ID)) . '">' . esc_html($post->post_title) . '</a>';
            echo '</td></tr>';
        }
        echo '</tbody></table>';
        if (current_user_can('manage_options')) foreach (array('shared_originals'=>'补齐共享媒体原件（每批最多 5 个）', 'shared_content'=>'补齐共享内容（每批最多 2 项）') as $action=>$label) {
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="luxureat_' . esc_attr($action) . '">';
            wp_nonce_field('luxureat-' . str_replace('_', '-', $action)); submit_button($label); echo '</form>';
        }
        echo '</div>';
    });
});
