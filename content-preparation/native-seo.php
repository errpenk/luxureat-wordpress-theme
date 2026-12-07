<?php
defined('ABSPATH') || exit;

function luxureat_prepare_seo_text($post, $key, $default = '') {
    $text = metadata_exists('post', $post->ID, $key) ? get_post_meta($post->ID, $key, true) : $default;
    if (!is_string($text)) return '';
    if (function_exists('wpseo_replace_vars')) $text = wpseo_replace_vars($text, $post);
    return trim(html_entity_decode(wp_strip_all_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

function luxureat_prepare_static_seo_catalog() {
    global $luxureat_seo_catalog;
    $catalog = &$luxureat_seo_catalog;
    if ($catalog !== null) return $catalog;
    $catalog = array(); $ids = array();
    $posts = get_posts(array('post_type'=>array('post', 'page'), 'post_status'=>array_keys(get_post_stati()), 'numberposts'=>-1,
        'meta_query'=>array('relation'=>'OR', array('key'=>'_luxureat_kind', 'compare'=>'EXISTS'), array('key'=>'_luxureat_migration_route', 'compare'=>'EXISTS'))));
    foreach ($posts as $post) {
        $page = $post->post_type === 'page';
        $kind = $page ? 'page' : get_post_meta($post->ID, '_luxureat_kind', true);
        if (!in_array($kind, array('page', 'blog', 'news', 'product', 'recipe'), true)) continue;
        $route = get_post_meta($post->ID, $page ? '_luxureat_migration_route' : '_luxureat_route', true);
        $lang = get_post_meta($post->ID, '_luxureat_lang', true);
        if (!in_array($lang, array('zh', 'en'), true) || !is_string($route) || !preg_match('~^[a-z0-9]+(?:[/-][a-z0-9]+)*$~', $route)) continue;
        // Duplicate native identities must not pick an arbitrary page's SEO.
        if (array_key_exists($route, $catalog)) { $catalog[$route] = null; continue; }
        $type = array('blog'=>'Article', 'news'=>'NewsArticle', 'recipe'=>'Recipe')[$kind] ?? 'WebPage';
        if ($page && metadata_exists('post', $post->ID, '_luxureat_collection')) $type = 'CollectionPage';
        $meta = array('native_id'=>$post->ID, 'cms_source'=>$page ? $route : get_post_meta($post->ID, '_luxureat_source_id', true),
            'cms_kind'=>$kind, 'lang'=>$lang, 'type'=>$type, 'alternate'=>'',
            'title'=>luxureat_prepare_seo_text($post, '_yoast_wpseo_title', $post->post_title),
            'description'=>luxureat_prepare_seo_text($post, '_yoast_wpseo_metadesc', $post->post_excerpt),
            'indexable'=>get_post_meta($post->ID, '_yoast_wpseo_meta-robots-noindex', true) !== '1');
        if ($kind === 'product') {
            $data = json_decode(get_post_meta($post->ID, '_luxureat_product_data', true), true);
            $meta += array('contentType'=>'Product', 'sku'=>$data['sku'] ?? '', 'brand'=>$data['brand'] ?? '', 'category'=>$data['eyebrow'] ?? '');
        }
        if ($kind === 'news') {
            $data = json_decode(get_post_meta($post->ID, '_luxureat_news_data', true), true);
            if (is_string($data['author'] ?? null)) $meta['author'] = $data['author'];
        }
        $tags = wp_get_post_terms($post->ID, 'post_tag', array('fields'=>'names'));
        if (!$page && !is_wp_error($tags)) $meta['keywords'] = $tags;
        $catalog[$route] = $meta; $ids[$post->ID] = $route;
    }
    $catalog = array_filter($catalog);
    foreach ($catalog as $route=>&$meta) {
        $other = (int) get_post_meta($meta['native_id'], '_luxureat_translation_id', true);
        $peer = isset($ids[$other]) ? ($catalog[$ids[$other]] ?? null) : null;
        if ($peer && $peer['lang'] !== $meta['lang'] && $peer['cms_kind'] === $meta['cms_kind']) $meta['alternate'] = $ids[$other];
    }
    unset($meta);
    return $catalog;
}

function luxureat_prepare_cms_seo_overrides($route) {
    $catalog = luxureat_prepare_static_seo_catalog(); $meta = $catalog[$route] ?? null;
    if (!$meta || !luxureat_prepare_content_route_available($route)) return array();
    return array_intersect_key($meta, array_flip(array('title', 'description', 'keywords')));
}

function luxureat_prepare_static_seo_value($field, $unused = '') {
    $path = luxureat_prepare_static_current_path(); $aliases = luxureat_prepare_static_aliases();
    $route = $path === '' || $path === '__home' ? 'zh' : ($aliases[$path] ?? $path);
    return luxureat_prepare_cms_seo_overrides($route)[$field] ?? '';
}

function luxureat_prepare_seo_image($post, $network = 'opengraph') {
    $key = '_yoast_wpseo_' . $network . '-image';
    if (metadata_exists('post', $post->ID, $key)) return esc_url_raw(get_post_meta($post->ID, $key, true), array('http','https'));
    if (metadata_exists('post', $post->ID, $key . '-id')) {
        $id = (int) get_post_meta($post->ID, $key . '-id', true);
        return $id ? luxureat_prepare_origin_upload_images(wp_get_attachment_image_url($id, 'full') ?: '') : '';
    }
    return luxureat_prepare_origin_upload_images(get_the_post_thumbnail_url($post->ID, 'full') ?: '');
}

function luxureat_prepare_seo_canonical($post, $route) {
    $url = trim((string) get_post_meta($post->ID, '_yoast_wpseo_canonical', true));
    return ($url !== '' ? esc_url_raw($url, array('http', 'https')) : '') ?: luxureat_prepare_static_url($route);
}

function luxureat_prepare_seed_seo() {
    luxureat_prepare_seed_acquire_lock(); $log = array();
    try {
        $manifest = require __DIR__ . '/seo-seed-manifest.php';
        if (count($manifest['records'] ?? array()) !== 376) throw new RuntimeException('Invalid audited SEO identities.');
        $pages = luxureat_prepare_migration_pages(); $index = null; $remaining = 1;
        foreach ($manifest['records'] as $route=>$meta) {
            $page = $meta['cms_kind'] === 'page';
            $matches = $page ? get_posts(array('post_type'=>'page','post_status'=>array_keys(get_post_stati()),'numberposts'=>-1,'meta_key'=>'_luxureat_migration_route','meta_value'=>$route))
                : luxureat_prepare_seed_matches(array('kind'=>$meta['cms_kind'], 'id'=>$meta['cms_source'], 'lang'=>$meta['lang']));
            if (count($matches) !== 1) throw new RuntimeException('Ambiguous native SEO identity: ' . $route);
            $post = $matches[0];
            if ($post->post_status !== 'publish' || $post->post_password !== '') continue;
            $values = array('_yoast_wpseo_title'=>$meta['title'], '_yoast_wpseo_metadesc'=>$meta['description']);
            if (!$page) $values['_luxureat_route'] = $route;
            else $values['_luxureat_lang'] = $meta['lang'];
            if (!$meta['indexable']) $values['_yoast_wpseo_meta-robots-noindex'] = '1';
            $peer = $manifest['records'][$meta['alternate']] ?? null;
            if ($peer) {
                $peers = $page ? array_filter(array($pages[$meta['alternate']] ?? null)) : luxureat_prepare_seed_matches(array('kind'=>$peer['cms_kind'],'id'=>$peer['cms_source'],'lang'=>$peer['lang']));
                if (count($peers) !== 1) throw new RuntimeException('Ambiguous translation identity.');
                $values['_luxureat_translation_id'] = reset($peers)->ID;
            }
            if ($page && !empty($meta['image']) && !metadata_exists('post', $post->ID, '_yoast_wpseo_opengraph-image') && !metadata_exists('post', $post->ID, '_yoast_wpseo_opengraph-image-id')) {
                if ($index === null) $index = luxureat_prepare_seed_hash_index();
                $id = luxureat_prepare_seed_attachment($meta['image'], $manifest['image'], $index, $remaining, $log);
                if (!$id) throw new RuntimeException('SEO original unavailable.');
                $values['_yoast_wpseo_opengraph-image-id'] = $id;
            }
            $fields = array();
            foreach ($values as $key=>$value) {
                // Existing fields, including explicitly empty SEO fields, always win.
                if (metadata_exists('post', $post->ID, $key)) continue;
                // Yoast text-field sanitizers discard integer IDs as default empty values.
                $value = (string) $value;
                if (!add_post_meta($post->ID, $key, wp_slash($value), true)) throw new RuntimeException('SEO changed during preparation.');
                if (!metadata_exists('post', $post->ID, $key) || get_post_meta($post->ID, $key, true) === '') throw new RuntimeException('SEO field was not persisted; preparation stopped: ' . $key);
                $fields[] = $key;
            }
            if ($fields) $log[] = array('action'=>'seo', 'id'=>$post->ID, 'route'=>$route, 'fields'=>$fields);
            if (count($log) >= 10) break;
        }
        return $log;
    } finally {
        if ($log) { $history = get_option('luxureat_seed_log', array()); $history[] = array('at'=>gmdate('c'), 'records'=>$log); update_option('luxureat_seed_log', $history, false); }
        delete_option('luxureat_seed_lock');
    }
}

luxureat_preparation_ignore_hook('admin_post_luxureat_seo', function () {
    if (!current_user_can('manage_options') || !current_user_can('upload_files') || !current_user_can('unfiltered_html')) wp_die('Permission denied.', '', array('response'=>403));
    check_admin_referer('luxureat-seo');
    try { luxureat_prepare_seed_seo(); }
    catch (Throwable $error) { wp_die(esc_html($error->getMessage()), 'SEO preparation stopped', array('response'=>500)); }
    wp_safe_redirect(admin_url('tools.php?page=luxureat-content-seed')); exit;
});

luxureat_preparation_ignore_hook('add_meta_boxes', function ($type, $post) {
    if (!in_array($type, array('post', 'page'), true) || (!$post || (!get_post_meta($post->ID, '_luxureat_kind', true) && !get_post_meta($post->ID, '_luxureat_migration_route', true)))) return;
    add_meta_box('luxureat-translation', 'LuxurEat 语言关联', function ($post) {
        $value = get_post_meta($post->ID, '_luxureat_translation_id', true);
        wp_nonce_field('luxureat-translation', 'luxureat_translation_nonce');
        echo '<input type="hidden" name="luxureat_translation_version" value="' . esc_attr(hash('sha256', serialize($value))) . '">';
        echo '<p>当前语言：' . esc_html(get_post_meta($post->ID, '_luxureat_lang', true)) . '</p><p><label for="lux-translation">另一语种的文章或页面 ID</label><br><input id="lux-translation" name="luxureat_translation_id" type="number" min="0" value="' . (int) $value . '"></p><p>填 0 可取消关联；未公开内容不会进入公开语言链接。</p>';
    }, $type, 'side');
}, 10, 2);

luxureat_preparation_ignore_hook('save_post', function ($id, $post) {
    if (wp_is_post_revision($id) || wp_is_post_autosave($id) || !current_user_can('edit_post', $id)) return;
    $nonce = $_POST['luxureat_translation_nonce'] ?? '';
    if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'luxureat-translation') || !isset($_POST['luxureat_translation_id'])) return;
    $input = $_POST['luxureat_translation_id']; $version = $_POST['luxureat_translation_version'] ?? '';
    $before = get_post_meta($id, '_luxureat_translation_id', true);
    $valid = is_string($input) && preg_match('/^\d+$/D', $input) && is_string($version) && hash_equals(hash('sha256', serialize($before)), $version);
    $other = $valid ? (int) $input : 0; $peer = $other ? get_post($other) : null;
    $page = $post->post_type === 'page'; $kind = $page ? 'page' : get_post_meta($id, '_luxureat_kind', true);
    $lang = get_post_meta($id, '_luxureat_lang', true);
    $valid = $valid && in_array($kind, array('page', 'blog', 'news', 'product', 'recipe', 'gallery', 'event', 'story'), true) && in_array($lang, array('zh', 'en'), true)
        && (!$other || ($peer && $peer->post_type === $post->post_type && get_post_meta($other, '_luxureat_lang', true) === ($lang === 'zh' ? 'en' : 'zh')
            && ($page ? get_post_meta($other, '_luxureat_migration_route', true) !== '' : get_post_meta($other, '_luxureat_kind', true) === $kind)));
    if ($valid && ((string) $other === (string) $before || update_post_meta($id, '_luxureat_translation_id', $other, $before))) return;
    luxureat_preparation_filter('redirect_post_location', function ($url) { return add_query_arg('luxureat_translation_error', '1', $url); });
}, 10, 2);
luxureat_preparation_ignore_hook('admin_notices', function () {
    if (($_GET['luxureat_translation_error'] ?? '') === '1') echo '<div class="notice notice-error"><p>语言关联未保存：请选择另一语种的同类内容，或重新载入已被其他窗口修改的页面。原关联已保留。</p></div>';
});

function luxureat_prepare_seo_sitemap() {
    $catalog = luxureat_prepare_static_seo_catalog(); $rows = array();
    foreach ($catalog as $route=>$meta) {
        if (!$meta['indexable'] || !luxureat_prepare_content_route_available($route)) continue;
        $post = get_post($meta['native_id']); $url = luxureat_prepare_seo_canonical($post, $route);
        // A deliberate external canonical is not a URL owned by this sitemap.
        if (!$url || wp_parse_url($url, PHP_URL_HOST) !== wp_parse_url(home_url(), PHP_URL_HOST) || isset($rows[$url])) continue;
        $xml = '<url><loc>' . esc_xml($url) . '</loc><lastmod>' . esc_xml(get_the_modified_date('c', $post)) . '</lastmod>';
        foreach (array($route, $meta['alternate']) as $peer_route) {
            $peer = $catalog[$peer_route] ?? null;
            if (!$peer || !$peer['indexable'] || !luxureat_prepare_content_route_available($peer_route)) continue;
            $peer_url = luxureat_prepare_seo_canonical(get_post($peer['native_id']), $peer_route);
            $xml .= '<xhtml:link rel="alternate" hreflang="' . ($peer['lang'] === 'zh' ? 'zh-CN' : 'en') . '" href="' . esc_xml($peer_url) . '"/>';
        }
        $rows[$url] = $xml . '</url>';
    }
    ksort($rows);
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . implode("\n", $rows) . '</urlset>' . "\n";
}
