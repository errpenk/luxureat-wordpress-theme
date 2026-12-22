<?php
defined('ABSPATH') || exit;

// One media-library pair per collection. Both languages share the product key.
function luxureat_collection_film($group, $product_id = null) {
    if (!isset(luxureat_category_slugs()[$group])) return null;
    $value = get_option('luxureat_collection_film_' . $group, array());
    if (empty($value['video']) || empty($value['poster'])) return null;
    if ($product_id === null && !($value['show_hero'] ?? true)) return null;
    if ($product_id !== null && !in_array($product_id, (array) ($value['items'] ?? array()), true)) return null;
    $src = luxureat_product_attachment_url($value['video'], 'video/mp4');
    $poster = luxureat_product_attachment_url($value['poster'], 'image');
    if (is_wp_error($src) || is_wp_error($poster)) return null;
    return array('src'=>$src, 'poster'=>$poster);
}

function luxureat_collection_film_hero($content, $group, $lang, $label) {
    $film = luxureat_collection_film($group);
    if (!$film) return $content;
    // Keep the original heading, navigation, responsive background and descriptive copy.
    return preg_replace_callback('~(<section\b[^>]*\blux-dark-photo-block\b[^>]*>\s*<div\b[^>]*\blux-dark-photo-bg\b[^>]*></div>)(.*?<h1\b.*?</h1>.*?)(</section>)~is', function ($m) use ($film, $label, $lang) {
        $title = $label . ($lang === 'zh' ? '系列视频' : ' collection film');
        return $m[1] . '<div class="lux-collection-feature"><div class="lux-collection-copy">' . $m[2] . '</div>'
            . '<div class="lux-collection-film"><video muted playsinline loop controls preload="none" width="1024" height="576" aria-label="' . esc_attr($title) . '" poster="' . esc_url($film['poster']) . '" src="' . esc_url($film['src']) . '"></video></div></div>' . $m[3];
    }, $content, 1);
}

function luxureat_collection_film_choices($group) {
    $catalog = luxureat_static_seo_catalog(false);
    $choices = array();
    foreach (array('zh','en') as $lang) {
        $category = luxureat_category_route($lang, $group);
        foreach ($catalog[$category]['members'] ?? array() as $route=>$order) {
            $meta = $catalog[$route];
            $id = substr($meta['cms_source'], 3);
            if (!isset($choices[$id])) $choices[$id] = get_the_title($meta['native_id']);
        }
    }
    return $choices;
}

add_action('admin_menu', function () {
    $hook = add_media_page('产品系列视频', '产品系列视频', 'manage_options', 'luxureat-collection-film', 'luxureat_collection_film_editor');
    add_action('load-' . $hook, function () {
        wp_enqueue_media();
        wp_enqueue_script('luxureat-product-editor', get_template_directory_uri() . '/assets/js/product-editor.js', array('media-editor'), filemtime(__DIR__ . '/assets/js/product-editor.js'), true);
    });
});

function luxureat_collection_film_editor() {
    $catalog = luxureat_static_seo_catalog(false);
    $groups = array();
    foreach ($catalog as $meta) if (isset($meta['group']) && $meta['lang'] === 'zh') $groups[$meta['group']] = $meta['label'];
    $group = sanitize_key($_GET['group'] ?? '');
    echo '<div class="wrap"><h1>产品系列视频</h1><p>选择分类，设置中英文分类页的首屏视频及共用该视频的产品相册。清空视频后恢复原有展示。</p>';
    foreach ($groups as $key=>$label) echo '<a class="button ' . ($group === $key ? 'button-primary' : '') . '" href="' . esc_url(add_query_arg('group', $key)) . '">' . esc_html($label) . '</a> ';
    if (!isset($groups[$group])) { echo '</div>'; return; }
    $value = get_option('luxureat_collection_film_' . $group, array());
    if (isset($_GET['saved'])) echo '<p role="status">设置已保存。</p>';
    echo '<form method="post" id="luxureat-collection-film-editor" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('luxureat-film-' . $group);
    echo '<input type="hidden" name="action" value="luxureat_collection_film"><input type="hidden" name="group" value="' . esc_attr($group) . '">';
    luxureat_product_editor_row('video', 0, array('_mime'=>'video','src'=>$value['video'] ?? '', 'poster'=>$value['poster'] ?? ''), array('src'=>'系列视频（MP4）','poster'=>'视频封面'), 'film');
    echo '<p><label><input type="checkbox" name="show_hero" value="1" ' . checked($value['show_hero'] ?? true, true, false) . '> 在分类页首屏显示视频</label></p>';
    echo '<h2>同步至产品相册</h2>';
    foreach (luxureat_collection_film_choices($group) as $id=>$title) {
        echo '<p><label><input type="checkbox" name="items[]" value="' . esc_attr($id) . '" ' . checked(in_array($id, $value['items'] ?? array(), true), true, false) . '> ' . esc_html($title) . ' <code>' . esc_html($id) . '</code></label></p>';
    }
    submit_button('保存系列视频');
    echo '</form></div>';
}

add_action('admin_post_luxureat_collection_film', function () {
    $group = sanitize_key($_POST['group'] ?? '');
    if (!current_user_can('manage_options') || !isset(luxureat_category_slugs()[$group])) wp_die('无权操作。');
    check_admin_referer('luxureat-film-' . $group);
    $input = $_POST['film']['video'][0] ?? array();
    $video = absint($input['src'] ?? 0);
    $poster = absint($input['poster'] ?? 0);
    $key = 'luxureat_collection_film_' . $group;
    if (!$video) {
        delete_option($key);
    } else {
        if (is_wp_error(luxureat_product_attachment_url($video, 'video/mp4')) || is_wp_error(luxureat_product_attachment_url($poster, 'image'))) wp_die('请同时选择媒体库中的 MP4 视频和封面图片。');
        $items = array_values(array_intersect(array_keys(luxureat_collection_film_choices($group)), (array) ($_POST['items'] ?? array())));
        $show_hero = isset($_POST['show_hero']);
        update_option($key, compact('video', 'poster', 'items', 'show_hero'), false);
    }
    $catalog = luxureat_static_seo_catalog(false);
    foreach (array('zh','en') as $lang) {
        $category = luxureat_category_route($lang, $group);
        luxureat_migration_purge($category);
        foreach ($catalog[$category]['members'] ?? array() as $route=>$order) luxureat_migration_purge($route);
    }
    wp_safe_redirect(admin_url('upload.php?page=luxureat-collection-film&group=' . $group . '&saved=1'));
    exit;
});
