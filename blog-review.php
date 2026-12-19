<?php
defined('ABSPATH') || exit;
// Temporary supervised review. No writes on load.
add_action('admin_menu', function () {
    add_management_page('Blog review', 'Blog review', 'manage_options', 'lux-blog-review', 'lux_blog_review_screen');
});
function lux_blog_review_screen() {
    if (!current_user_can('manage_options')) return;
    $pages = luxureat_migration_pages();
    $page = $pages['en/blog'] ?? null;
    if (!$page || $page->post_status !== 'publish' || !current_user_can('edit_post',$page->ID)) return;
    $pattern = '~<p class="lux-academy-count">[^<]*<a\b[^>]*>[^<]+</a>[^<]*<a\b[^>]*>[^<]+</a>[^<]*</p>~s';
    $new = preg_replace($pattern,'',$page->post_content,-1,$count);
    $posts = [];
    foreach (luxureat_cms_posts('blog') as $post) {
        if ($post->post_status !== 'publish' || $post->post_password !== '') continue;
        $posts[get_post_meta($post->ID,'_luxureat_source_id',true)] = $post;
    }
    $version = hash('sha256',$page->post_content);
    if (isset($_POST['lux_apply'])) {
        check_admin_referer('lux_review_'.$version);
        $slug = sanitize_key(wp_unslash($_POST['lux_slug'] ?? ''));
        $series = sanitize_key(wp_unslash($_POST['lux_series'] ?? ''));
        if (!$series || !$slug || $count !== 1 || wp_check_post_lock($page->ID) || !current_user_can('unfiltered_html')) wp_die('Check page');
        $targets = [];
        foreach (['zh','en'] as $lang) {
            $p = $posts["$lang-academy-$slug"] ?? null;
            if (!$p || !current_user_can('edit_post',$p->ID) || wp_check_post_lock($p->ID)) wp_die('Check translation');
            $old = get_post_meta($p->ID,'_luxureat_blog_data',true);
            $meta = json_decode($old,true);
            if (($meta['slug'] ?? '') !== $slug || !empty($meta['additionalSeries'])) wp_die('Check series');
            $meta['additionalSeries'] = $series;
            $targets[$p->ID] = [$old,wp_json_encode($meta,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)];
        }
        add_post_meta($page->ID,'_lux_pre_sidebar_review',wp_slash($page->post_content),true);
        $done = wp_update_post(wp_slash(['ID'=>$page->ID,'post_content'=>$new]),true);
        if (is_wp_error($done)) wp_die(esc_html($done->get_error_message()));
        foreach ($targets as $id=>[$old,$value]) {
            add_post_meta($id,'_lux_pre_series_review',wp_slash($old),true);
            if (!update_post_meta($id,'_luxureat_blog_data',wp_slash($value))) wp_die('Check secondary series');
            clean_post_cache($id);
        }
        echo '<p id="lux-result">Updated page and series '.esc_html(implode(', ',array_keys($targets))).'</p>';
    }
    echo '<div class="wrap"><h1>Blog review</h1>';
    if ($count===1 && preg_match($pattern,$page->post_content,$match)) {
        echo '<p id="lux-extra">'.esc_html(wp_strip_all_tags($match[0])).'</p><form method="post">';
        wp_nonce_field('lux_review_'.$version);
        echo '<label>Article slug <input name="lux_slug" required></label> <label>Secondary series <input name="lux_series" required></label>';
        submit_button('Remove extra sidebar paragraph and link article pair','primary','lux_apply');
        echo '</form>';
    } else echo '<p>Matches '.intval($count).'</p>';
    echo '<h2>Yoast '.esc_html(defined('WPSEO_VERSION') ? WPSEO_VERSION : 'inactive').'</h2>';
    $audit = [];
    foreach (array_merge($posts,['zh/blog'=>$pages['zh/blog'],'en/blog'=>$page]) as $key=>$post) {
        $row = [];
        foreach (['title','metadesc','focuskw','linkdex','content_score','meta-robots-noindex','canonical'] as $field) {
            $v = get_post_meta($post->ID,'_yoast_wpseo_'.$field,true);
            $row[] = in_array($field,['title','metadesc','focuskw'],true) ? (int)(trim($v)!=='') : $v;
        }
        $audit[$key]=$row;
    }
    echo '<p>SEO title, description, focus phrase, SEO score, readability, noindex, canonical override</p><pre id="lux-audit">'.esc_html(wp_json_encode($audit,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)).'</pre></div>';
}
