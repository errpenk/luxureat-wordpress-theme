<?php
defined('ABSPATH') || exit;

function luxureat_blog_intros($id) {
    $rows = get_post_meta($id, '_luxureat_topic_intros', true);
    $out = array();
    foreach (is_array($rows) ? $rows : array() as $key => $row) {
        if (!preg_match('/^[a-z][a-z0-9-]*$/D', $key) || !is_array($row) || count($row) !== 3) continue;
        $fields = array_map('sanitize_text_field', array_values($row));
        if (!in_array('', $fields, true)) $out[$key] = $fields;
    }
    return $out;
}

function luxureat_blog_index_intros($lang) {
    $page = luxureat_migration_pages()[$lang . '/blog'] ?? null;
    if (!$page || $page->post_status !== 'publish' || $page->post_password !== '') return array();
    return luxureat_blog_intros($page->ID);
}

function luxureat_blog_intro_header($page, $content) {
    if (strpos($content, 'lux-academy-intro') === false) return $content;
    $row = luxureat_blog_intros($page->ID)['all'] ?? null;
    if (!$row) return $content;
    return preg_replace_callback('~(<header class="lux-academy-intro">).*?</header>~s', function ($m) use ($row) {
        return $m[1] . '<span>' . esc_html($row[0]) . '</span><h2>' . esc_html($row[1]) . '</h2><p>' . esc_html($row[2]) . '</p></header>';
    }, $content, 1);
}

add_action('add_meta_boxes_page', function ($post) {
    $route = get_post_meta($post->ID, '_luxureat_migration_route', true);
    if (!in_array($route, array('zh/blog', 'en/blog'), true)) return;
    add_meta_box('lux-blog-intros', 'Blog topic introductions / 博客分类导语', function ($post) use ($route) {
        wp_nonce_field('luxureat_intros_' . $post->ID, 'lux_blog_nonce');
        $rows = luxureat_blog_intros($post->ID);
        foreach (luxureat_academy_data(substr($route, 0, 2))['articles'] as $article) {
            $key = $article['topic'] ?? '';
            if (preg_match('/^[a-z][a-z0-9-]*$/D', $key) && !isset($rows[$key])) $rows[$key] = array($article['topicLabel'] ?? '', '', '');
        }
        foreach ($rows as $key => $row) {
            echo '<fieldset><legend><strong>' . esc_html($key) . '</strong></legend>';
            foreach (array('Label / 栏目', 'Heading / 标题', 'Summary / 说明') as $i => $label) {
                printf('<label>%s<input class="widefat" type="text" name="lux_blog_rows[%s][]" value="%s"></label>', esc_html($label), esc_attr($key), esc_attr($row[$i]));
            }
            echo '</fieldset><br>';
        }
    }, 'page');
});

add_action('save_post_page', function ($id) {
    if (!isset($_POST['lux_blog_nonce'], $_POST['lux_blog_rows']) || !current_user_can('edit_post', $id)
        || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['lux_blog_nonce'])), 'luxureat_intros_' . $id)
        || wp_is_post_revision($id) || wp_is_post_autosave($id)) return;
    if (!in_array(get_post_meta($id, '_luxureat_migration_route', true), array('zh/blog', 'en/blog'), true)) return;
    $rows = luxureat_blog_intros($id);
    foreach ((array) wp_unslash($_POST['lux_blog_rows']) as $key => $row) {
        if (!preg_match('/^[a-z][a-z0-9-]*$/D', $key) || !is_array($row) || count($row) !== 3) continue;
        $fields = array_map('sanitize_text_field', array_values($row));
        if (!in_array('', $fields, true)) $rows[$key] = $fields;
    }
    update_post_meta($id, '_luxureat_topic_intros', wp_slash($rows));
});
