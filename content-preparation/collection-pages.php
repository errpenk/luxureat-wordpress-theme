<?php
defined('ABSPATH') || exit;

function luxureat_prepare_collection_manifest() {
    $data = json_decode(file_get_contents(__DIR__ . '/collection-pages-manifest.json'), true);
    if (!is_array($data) || ($data['version'] ?? 0) !== 1 || count($data['records'] ?? array()) !== 2) throw new RuntimeException('Invalid audited collection pages.');
    return $data['records'];
}

function luxureat_prepare_collection_content($page, $content) {
    if (strpos($content, '<!-- lux:collection-items -->') === false) return $content;
    $data = get_post_meta($page->ID, '_luxureat_collection', true);
    $lang = get_post_meta($page->ID, '_luxureat_lang', true);
    $cards = array();
    if (is_array($data) && is_string($data['topic'] ?? null) && $data['topic'] !== '' && is_array($data['order'] ?? null) && in_array($lang, array('zh', 'en'), true)) {
        foreach (luxureat_prepare_cms_posts('blog') as $post) {
            if ($post->post_status !== 'publish' || $post->post_password !== '' || get_post_meta($post->ID, '_luxureat_lang', true) !== $lang) continue;
            $blog = luxureat_prepare_blog_metadata($post);
            $id = get_post_meta($post->ID, '_luxureat_source_id', true);
            if (($blog['topic'] ?? '') !== $data['topic'] || !preg_match('/^' . $lang . '-academy-[a-z0-9-]+$/', $id)) continue;
            $route = get_post_meta($post->ID, '_luxureat_route', true);
            if (!preg_match('~^' . ($lang === 'en' ? 'en/' : '') . 'blog/[a-z0-9-]+$~', $route)) continue;
            $cards[$id] = array('post'=>$post, 'route'=>$route, 'data'=>$blog);
        }
        $order = array_flip($data['order']);
        uasort($cards, function ($a, $b) use ($order) {
            $a_id = get_post_meta($a['post']->ID, '_luxureat_source_id', true); $b_id = get_post_meta($b['post']->ID, '_luxureat_source_id', true);
            return (($order[$a_id] ?? PHP_INT_MAX) <=> ($order[$b_id] ?? PHP_INT_MAX))
                ?: ((int) $a['post']->menu_order <=> (int) $b['post']->menu_order)
                ?: strcmp($b['post']->post_date, $a['post']->post_date)
                ?: (($a['data']['sourceOrder'] ?? PHP_INT_MAX) <=> ($b['data']['sourceOrder'] ?? PHP_INT_MAX))
                ?: ($a['post']->ID <=> $b['post']->ID);
        });
    }
    $html = '';
    foreach ($cards as $id=>$row) {
        $post = $row['post']; $title = html_entity_decode($post->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $intro = html_entity_decode($post->post_excerpt, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $href = esc_url(wp_make_link_relative(luxureat_prepare_static_url($row['route'])));
        $image = luxureat_prepare_product_attachment_url(get_post_thumbnail_id($post->ID), 'image');
        $img = is_wp_error($image) ? '' : '<img src="' . esc_url($image) . '" alt="' . esc_attr($title) . '" loading="lazy">';
        $html .= '<article class="lux-academy-card"><a class="lux-academy-card-media" href="' . $href . '" data-reader-open="' . esc_attr($id) . '">' . $img . '</a><div class="lux-academy-card-copy"><h2><a href="' . $href . '" data-reader-open="' . esc_attr($id) . '">' . esc_html($title) . '</a></h2><p>' . esc_html($intro) . '</p></div></article>';
    }
    return str_replace('<!-- lux:collection-items -->', $html, $content);
}

function luxureat_prepare_seed_collection_pages() {
    luxureat_prepare_seed_acquire_lock(); $log = array();
    try {
        foreach (luxureat_prepare_collection_manifest() as $record) {
            $route = $record['route']; $lang = $record['lang'];
            if (!in_array($route, array('blog/tartare', 'en/blog/tartare'), true) || $lang !== (strpos($route, 'en/') === 0 ? 'en' : 'zh') || !hash_equals($record['sha256'], hash('sha256', $record['body'])) || strpos($record['body'], '<?') !== false || preg_match('~<(?:script|style)\b~i', $record['body'])) throw new RuntimeException('Unreviewed collection page.');
            $matches = get_posts(array('post_type'=>'page', 'post_status'=>array_keys(get_post_stati()), 'numberposts'=>2, 'meta_key'=>'_luxureat_migration_route', 'meta_value'=>$route));
            if (count($matches) > 1) throw new RuntimeException('Ambiguous collection identity.');
            if ($matches) continue;
            foreach ($record['order'] as $source) if (!luxureat_prepare_cms_post($source, $lang, 'blog')) throw new RuntimeException('Missing original collection article.');
            $body = '<!-- wp:html -->' . str_replace('__LUX_SITE__', home_url(), $record['body']) . '<!-- /wp:html -->';
            $id = wp_insert_post(wp_slash(array('post_type'=>'page', 'post_status'=>'publish', 'post_name'=>'luxureat-cms-' . str_replace('/', '-', $route), 'post_title'=>($lang === 'zh' ? '中文' : 'English') . ' · ' . $record['title'], 'post_excerpt'=>$record['description'], 'post_content'=>$body, 'meta_input'=>array('_luxureat_migration_route'=>$route, '_luxureat_route'=>$route, '_luxureat_kind'=>'page', '_luxureat_lang'=>$lang, '_luxureat_collection'=>array('topic'=>$record['topic'], 'order'=>$record['order']), '_luxureat_origin_sha256'=>$record['sha256'], '_yoast_wpseo_title'=>$record['seoTitle'], '_yoast_wpseo_metadesc'=>$record['description']))), true);
            if (is_wp_error($id)) throw new RuntimeException($id->get_error_message());
            if (get_post($id)->post_content !== $body) throw new RuntimeException('WordPress changed the collection introduction.');
            $enabled = (array) get_option('luxureat_migration_enabled', array());
            update_option('luxureat_migration_enabled', array_values(array_unique(array_merge($enabled, array($route)))), false);
            $log[] = array('action'=>'collection_page', 'id'=>$id, 'route'=>$route, 'sha256'=>hash('sha256', $body));
        }
        return $log;
    } finally {
        if ($log) { $history = get_option('luxureat_seed_log', array()); $history[] = array('at'=>gmdate('c'), 'records'=>$log); update_option('luxureat_seed_log', $history, false); }
        delete_option('luxureat_seed_lock');
    }
}

luxureat_preparation_ignore_hook('admin_post_luxureat_collection_pages', function () {
    if (!current_user_can('manage_options') || !current_user_can('unfiltered_html')) wp_die('Permission denied.', '', array('response'=>403));
    check_admin_referer('luxureat-collection-pages');
    try { luxureat_prepare_seed_collection_pages(); }
    catch (Throwable $error) { wp_die(esc_html($error->getMessage())); }
    wp_safe_redirect(admin_url('tools.php?page=luxureat-page-pilot')); exit;
});

luxureat_preparation_ignore_hook('add_meta_boxes_page', function ($post) {
    if (!metadata_exists('post', $post->ID, '_luxureat_collection')) return;
    add_meta_box('luxureat-collection', 'LuxurEat 专题文章', function ($post) {
        $data = get_post_meta($post->ID, '_luxureat_collection', true);
        if (!is_array($data)) { echo '<p>专题字段无法读取，原记录已保留。</p>'; return; }
        wp_nonce_field('luxureat-collection-editor', 'luxureat_collection_nonce');
        echo '<input type="hidden" name="luxureat_collection[version]" value="' . esc_attr(hash('sha256', serialize($data))) . '"><p>正文编辑专题标题与介绍；文章使用博客中的当前标题、摘要和特色图片。专题标识与博客的“专题标识”对应，新加入的文章会自动追加。</p><p><label>专题标识（清空则不显示文章）<br><input class="widefat" name="luxureat_collection[topic]" value="' . esc_attr($data['topic'] ?? '') . '"></label></p><p><label>优先排列的同语种文章来源 ID（每行一项，留空按博客顺序）<br><textarea class="widefat" rows="4" name="luxureat_collection[order]">' . esc_textarea(implode("\n", $data['order'] ?? array())) . '</textarea></label></p>';
    }, 'page', 'normal');
});

function luxureat_prepare_collection_editor_data($post, $input) {
    $data = get_post_meta($post->ID, '_luxureat_collection', true); $lang = get_post_meta($post->ID, '_luxureat_lang', true);
    if (!is_array($data) || !is_array($input) || !is_string($input['topic'] ?? null) || !is_string($input['order'] ?? null) || !in_array($lang, array('zh', 'en'), true) || !preg_match('/^[a-z0-9-]*$/', $input['topic'])) return new WP_Error('luxureat_collection_fields', 'Invalid collection fields.');
    $ids = preg_split('/[\s,，]+/u', trim($input['order']), -1, PREG_SPLIT_NO_EMPTY);
    foreach ($ids as $id) if (!preg_match('/^' . $lang . '-academy-[a-z0-9-]+$/', $id)) return new WP_Error('luxureat_collection_fields', 'Collection order must use same-language article IDs.');
    $data['topic'] = $input['topic']; $data['order'] = array_values(array_unique($ids));
    return $data;
}

luxureat_preparation_ignore_hook('save_post_page', function ($id, $post) {
    if (wp_is_post_revision($id) || wp_is_post_autosave($id) || !current_user_can('edit_post', $id) || !metadata_exists('post', $id, '_luxureat_collection')) return;
    $nonce = $_POST['luxureat_collection_nonce'] ?? '';
    if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'luxureat-collection-editor') || !isset($_POST['luxureat_collection'])) return;
    $input = wp_unslash($_POST['luxureat_collection']); $before = get_post_meta($id, '_luxureat_collection', true);
    $valid = is_array($input) && is_string($input['version'] ?? null) && hash_equals(hash('sha256', serialize($before)), $input['version']);
    $data = $valid ? luxureat_prepare_collection_editor_data($post, $input) : new WP_Error('luxureat_collection_changed', 'Collection changed while editing.');
    if (!is_wp_error($data) && ($data === $before || update_post_meta($id, '_luxureat_collection', $data, $before))) return;
    luxureat_preparation_filter('redirect_post_location', function ($url) { return add_query_arg('luxureat_collection_error', '1', $url); });
}, 10, 2);

luxureat_preparation_ignore_hook('admin_notices', function () {
    if (($_GET['luxureat_collection_error'] ?? '') === '1') echo '<div class="notice notice-error"><p>专题字段未保存：请检查专题标识与同语种文章顺序，或重新载入其他窗口已修改的页面。原记录已保留。</p></div>';
});
