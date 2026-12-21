<?php
defined('ABSPATH') || exit;

function luxureat_collection_detail_links($page, $content) {
    if (strpos($content, 'lux-static-detail-links') === false) return $content;
    $route = get_post_meta($page->ID, '_luxureat_migration_route', true);
    $lang = get_post_meta($page->ID, '_luxureat_lang', true);
    $kind = array('blog'=>'blog', 'brand'=>'news', 'product'=>'product', 'recipe'=>'recipe')[preg_replace('~^(?:zh|en)/~', '', $route)] ?? '';
    if (!$kind || !in_array($lang, array('zh', 'en'), true)) return $content;
    $links = array();
    $catalog = luxureat_static_seo_catalog(false);
    $active = $kind === 'product' && function_exists('luxureat_current_route') ? ($catalog[luxureat_current_route()] ?? array()) : array();
    if (isset($active['group'])) $catalog = array_replace($active['members'], array_intersect_key($catalog, $active['members']));
    foreach ($catalog as $target=>$meta) {
        $collection = $kind === 'blog' && $meta['cms_kind'] === 'page'
            && metadata_exists('post', $meta['native_id'], '_luxureat_collection') && preg_match('~^(?:en/)?blog/~', $target);
        if (($meta['cms_kind'] !== $kind && !$collection) || $meta['lang'] !== $lang || !$meta['indexable'] || !luxureat_content_route_available($target)) continue;
        $title = html_entity_decode(get_the_title($meta['native_id']), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($collection) $title = preg_replace('/^(?:中文|English)\s*·\s*/u', '', $title);
        if (trim($title) !== '') $links[] = '<a href="' . esc_url(luxureat_static_url($target)) . '">' . esc_html($title) . '</a>';
    }
    // Refresh only the existing no-script list; JavaScript replaces this same container with its cards.
    return preg_replace_callback('~(<nav\b[^>]*\bclass=(["\'])[^"\']*\blux-static-detail-links\b[^"\']*\2[^>]*>)(.*?)(</nav>)~s', function ($match) use ($links) {
        $heading = strpos($match[3], '<h3') !== false;
        $items = array_map(function ($link) use ($heading) { return '<li>' . ($heading ? '<h3>' . $link . '</h3>' : $link) . '</li>'; }, $links);
        return $match[1] . '<ul>' . implode('', $items) . '</ul>' . $match[4];
    }, $content);
}


function luxureat_collection_content($page, $content) {
    if (function_exists('luxureat_blog_intro_header')) $content = luxureat_blog_intro_header($page, $content);
    if (strpos($content, '<!-- lux:collection-items -->') === false) return $content;
    $data = get_post_meta($page->ID, '_luxureat_collection', true);
    $lang = get_post_meta($page->ID, '_luxureat_lang', true);
    $cards = array();
    if (is_array($data) && is_string($data['topic'] ?? null) && $data['topic'] !== '' && is_array($data['order'] ?? null) && in_array($lang, array('zh', 'en'), true)) {
        foreach (luxureat_cms_posts('blog') as $post) {
            if ($post->post_status !== 'publish' || $post->post_password !== '' || get_post_meta($post->ID, '_luxureat_lang', true) !== $lang) continue;
            $blog = luxureat_blog_metadata($post);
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
        $href = esc_url(wp_make_link_relative(luxureat_static_url($row['route'])));
        $image = luxureat_product_attachment_url(get_post_thumbnail_id($post->ID), 'image');
        $img = is_wp_error($image) ? '' : '<img src="' . esc_url($image) . '" alt="' . esc_attr($row['data']['coverAlt'] ?? $title) . '" loading="lazy">';
        $class = !empty($row['data']['wideCover']) ? ' is-wide-cover' : '';
        $html .= '<article class="lux-academy-card' . $class . '"><a class="lux-academy-card-media" href="' . $href . '" data-reader-open="' . esc_attr($id) . '">' . $img . '</a><div class="lux-academy-card-copy"><h2><a href="' . $href . '" data-reader-open="' . esc_attr($id) . '">' . esc_html($title) . '</a></h2><p>' . esc_html($intro) . '</p></div></article>';
    }
    return str_replace('<!-- lux:collection-items -->', $html, $content);
}


add_action('add_meta_boxes_page', function ($post) {
    if (!metadata_exists('post', $post->ID, '_luxureat_collection')) return;
    add_meta_box('luxureat-collection', 'LuxurEat 专题文章', function ($post) {
        $data = get_post_meta($post->ID, '_luxureat_collection', true);
        if (!is_array($data)) { echo '<p>专题字段无法读取，原记录已保留。</p>'; return; }
        wp_nonce_field('luxureat-collection-editor', 'luxureat_collection_nonce');
        echo '<input type="hidden" name="luxureat_collection[version]" value="' . esc_attr(hash('sha256', serialize($data))) . '"><p>正文编辑专题标题与介绍；文章使用博客中的当前标题、摘要和特色图片。专题标识与博客的“专题标识”对应，新加入的文章会自动追加。</p><p><label>专题标识（清空则不显示文章）<br><input class="widefat" name="luxureat_collection[topic]" value="' . esc_attr($data['topic'] ?? '') . '"></label></p><p><label>优先排列的同语种文章来源 ID（每行一项，留空按博客顺序）<br><textarea class="widefat" rows="4" name="luxureat_collection[order]">' . esc_textarea(implode("\n", $data['order'] ?? array())) . '</textarea></label></p>';
    }, 'page', 'normal');
});

function luxureat_collection_editor_data($post, $input) {
    $data = get_post_meta($post->ID, '_luxureat_collection', true); $lang = get_post_meta($post->ID, '_luxureat_lang', true);
    if (!is_array($data) || !is_array($input) || !is_string($input['topic'] ?? null) || !is_string($input['order'] ?? null) || !in_array($lang, array('zh', 'en'), true) || !preg_match('/^[a-z0-9-]*$/', $input['topic'])) return new WP_Error('luxureat_collection_fields', 'Invalid collection fields.');
    $ids = preg_split('/[\s,，]+/u', trim($input['order']), -1, PREG_SPLIT_NO_EMPTY);
    foreach ($ids as $id) if (!preg_match('/^' . $lang . '-academy-[a-z0-9-]+$/', $id)) return new WP_Error('luxureat_collection_fields', 'Collection order must use same-language article IDs.');
    $data['topic'] = $input['topic']; $data['order'] = array_values(array_unique($ids));
    return $data;
}

add_action('save_post_page', function ($id, $post) {
    if (wp_is_post_revision($id) || wp_is_post_autosave($id) || !current_user_can('edit_post', $id) || !metadata_exists('post', $id, '_luxureat_collection')) return;
    $nonce = $_POST['luxureat_collection_nonce'] ?? '';
    if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'luxureat-collection-editor') || !isset($_POST['luxureat_collection'])) return;
    $input = wp_unslash($_POST['luxureat_collection']); $before = get_post_meta($id, '_luxureat_collection', true);
    $valid = is_array($input) && is_string($input['version'] ?? null) && hash_equals(hash('sha256', serialize($before)), $input['version']);
    $data = $valid ? luxureat_collection_editor_data($post, $input) : new WP_Error('luxureat_collection_changed', 'Collection changed while editing.');
    if (!is_wp_error($data) && ($data === $before || update_post_meta($id, '_luxureat_collection', $data, $before))) return;
    add_filter('redirect_post_location', function ($url) { return add_query_arg('luxureat_collection_error', '1', $url); });
}, 10, 2);

add_action('admin_notices', function () {
    if (($_GET['luxureat_collection_error'] ?? '') === '1') echo '<div class="notice notice-error"><p>专题字段未保存：请检查专题标识与同语种文章顺序，或重新载入其他窗口已修改的页面。原记录已保留。</p></div>';
});
