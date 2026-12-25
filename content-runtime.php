<?php
if (!defined('ABSPATH')) exit;

// Only reuse lookups during this PHP request. A deleted identity may no longer
// be visible to the content checks below, so invalidate before inspecting it.
function luxureat_reset_render_indexes() {
    unset($GLOBALS['luxureat_migration_page_index'], $GLOBALS['luxureat_shared_index']);
}
add_action('switch_blog', 'luxureat_reset_render_indexes');
add_action('deleted_post', 'luxureat_reset_render_indexes');

function luxureat_content_changed($id) {
    luxureat_reset_render_indexes();
    $post = get_post($id);
    if (!$post || $post->post_type === 'revision') return;
    if ($post->post_type !== 'attachment' && !get_post_meta($id, '_luxureat_kind', true) && !get_post_meta($id, '_luxureat_migration_route', true)) return;
    $GLOBALS['luxureat_seo_catalog'] = null;
    $GLOBALS['luxureat_cms_posts'] = array();
    unset($GLOBALS['luxureat_catalog_terms']);
    static $queued = false;
    if ($queued) return;
    $queued = true;
    // Shared cards, custom routes and search must refresh after the complete editor request.
    if (function_exists('luxureat_queue_root_metadata')) luxureat_queue_root_metadata();
    add_action('shutdown', function () {
        if (function_exists('wp_cache_clear_cache')) wp_cache_clear_cache();
    });
}
add_action('clean_post_cache', 'luxureat_content_changed');
add_action('before_delete_post', 'luxureat_content_changed');
foreach (array('added_post_meta', 'updated_post_meta', 'deleted_post_meta') as $hook) {
    add_action($hook, function ($meta_id, $id, $key) {
        if (!in_array($key, array('_edit_lock', '_edit_last'), true)) luxureat_content_changed($id);
    }, 10, 3);
}

function luxureat_content_route_available($route) {
    $catalog = luxureat_static_seo_catalog(false);
    if (!isset($catalog[$route])) return false;
    $meta = $catalog[$route];
    if (($meta['cms_kind'] ?? '') === 'page') {
        $source = $meta['cms_source']; $pages = luxureat_migration_pages(); $page = $pages[$source] ?? null;
        return $page && $page->post_status === 'publish' && ($page->post_password ?? '') === '' && strpos($page->post_content, '<?') === false && in_array($source, (array) get_option('luxureat_migration_enabled', array()), true);
    }
    if (!in_array($meta['cms_kind'] ?? '', array('blog', 'news', 'product', 'recipe'), true)) return true;
    $post = luxureat_cms_post($meta['cms_source'], $meta['lang'], $meta['cms_kind']);
    return $post && $post->post_status === 'publish' && $post->post_password === '' && ($meta['cms_kind'] !== 'recipe' || !is_wp_error(luxureat_validated_recipe_data($post))) && ($meta['cms_kind'] !== 'product' || (class_exists('DOMDocument') && luxureat_validated_product_data($post)));
}

function luxureat_blog_metadata($post) {
    $data = json_decode(get_post_meta($post->ID, '_luxureat_blog_data', true), true);
    if (!is_array($data)) return array();
    return array_intersect_key($data, array_flip(array('lang', 'slug', 'topic', 'topicLabel', 'additionalSeries', 'artClass', 'eyebrow', 'meta', 'archive', 'asideSummary', 'relatedSlugs', 'related', 'column', 'wideCover', 'keyword', 'sourceOrder', 'coverAlt', 'coverCaption')));
}

function luxureat_blog_editor_fields() {
    return array('eyebrow' => '栏目眉题', 'column' => '栏目', 'archive' => '系列', 'topic' => '专题标识', 'topicLabel' => '专题名称', 'additionalSeries' => '兼属推荐系列（专题标识）', 'meta' => '辅助说明', 'asideSummary' => '侧栏摘要', 'keyword' => '关键词', 'coverAlt' => '当前文章的封面替代文字', 'coverCaption' => '当前文章的封面图注');
}

add_action('add_meta_boxes_post', function ($post) {
    if (get_post_meta($post->ID, '_luxureat_kind', true) !== 'blog') return;
    add_meta_box('luxureat-blog-presentation', 'LuxurEat 博客展示', function ($post) {
        $data = luxureat_blog_metadata($post);
        wp_nonce_field('luxureat-blog-editor', 'luxureat_blog_nonce');
        echo '<input type="hidden" name="luxureat_blog[version]" value="' . esc_attr(hash('sha256', get_post_meta($post->ID, '_luxureat_blog_data', true))) . '">';
        echo '<p>标题、摘要、正文和特色图片使用 WordPress 原有编辑栏。以下字段对应现有页面插槽。</p>';
        foreach (luxureat_blog_editor_fields() as $key => $label) {
            echo '<p><label for="lux-blog-' . esc_attr($key) . '">' . esc_html($label) . '</label><br><input class="widefat" id="lux-blog-' . esc_attr($key) . '" name="luxureat_blog[' . esc_attr($key) . ']" value="' . esc_attr($data[$key] ?? '') . '"></p>';
        }
        echo '<p><label for="lux-blog-related">相关阅读来源 ID（同语种，以逗号分隔）</label><br><textarea class="widefat" id="lux-blog-related" name="luxureat_blog[related]">' . esc_textarea(implode(', ', $data['related'] ?? array())) . '</textarea></p>';
        echo '<p><label for="lux-blog-order">排列顺序（数字越小越靠前；相同时按日期）</label><br><input id="lux-blog-order" type="number" name="menu_order" value="' . (int) $post->menu_order . '"></p>';
        echo '<p>语言：' . esc_html(get_post_meta($post->ID, '_luxureat_lang', true)) . '；来源 ID：' . esc_html(get_post_meta($post->ID, '_luxureat_source_id', true)) . '。保留这些关联及现有公开地址。</p>';
    }, 'post', 'normal');
});

function luxureat_blog_editor_data($post, $input) {
    if (!is_array($input)) return new WP_Error('luxureat_blog_fields', 'Invalid blog fields.');
    $data = json_decode(get_post_meta($post->ID, '_luxureat_blog_data', true), true);
    if (!is_array($data)) $data = array();
    foreach (luxureat_blog_editor_fields() as $key => $label) {
        if (!array_key_exists($key, $input)) continue;
        if (!is_string($input[$key])) return new WP_Error('luxureat_blog_fields', 'Invalid blog field.');
        if ($input[$key] === '' && !isset($data[$key]) && in_array($key, ['coverAlt', 'coverCaption'], true)) continue;
        $data[$key] = sanitize_text_field($input[$key]);
    }
    if (array_key_exists('related', $input)) {
        if (!is_string($input['related'])) return new WP_Error('luxureat_blog_fields', 'Invalid related IDs.');
        $ids = preg_split('/[\s,，]+/u', trim($input['related']), -1, PREG_SPLIT_NO_EMPTY);
        $lang = get_post_meta($post->ID, '_luxureat_lang', true);
        foreach ($ids as $id) if (!preg_match('/^' . preg_quote($lang, '/') . '-academy-[a-z0-9-]+$/', $id)) return new WP_Error('luxureat_blog_fields', 'Related IDs must use the same language.');
        $data['related'] = array_values(array_unique($ids));
    }
    return $data;
}

add_action('save_post_post', function ($id, $post) {
    if (get_post_meta($id, '_luxureat_kind', true) !== 'blog' || wp_is_post_revision($id) || wp_is_post_autosave($id) || !current_user_can('edit_post', $id)) return;
    $nonce = $_POST['luxureat_blog_nonce'] ?? '';
    if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'luxureat-blog-editor') || !isset($_POST['luxureat_blog'])) return;
    $input = wp_unslash($_POST['luxureat_blog']);
    $before = get_post_meta($id, '_luxureat_blog_data', true);
    $valid = is_array($input) && is_string($input['version'] ?? null) && hash_equals(hash('sha256', $before), $input['version']);
    $data = $valid ? luxureat_blog_editor_data($post, $input) : new WP_Error('luxureat_blog_changed', 'Content changed while editing.');
    if (!is_wp_error($data)) {
        $after = wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($after === $before || update_post_meta($id, '_luxureat_blog_data', wp_slash($after), $before)) {
            return;
        }
    }
    add_filter('redirect_post_location', function ($url) { return add_query_arg('luxureat_blog_error', '1', $url); });
}, 10, 2);

add_action('admin_notices', function () {
    if (($_GET['luxureat_blog_error'] ?? '') === '1') echo '<div class="notice notice-error"><p>博客展示字段未保存：请检查同语种相关阅读来源 ID 和输入内容。也可能已被另一窗口修改；原有展示字段已保留，请重新载入后再编辑。</p></div>';
});

// Warm only the attachment objects and metadata needed by this language's cards.
// Rendering still uses the normal WordPress thumbnail functions and filters.
function luxureat_card_posts($kind, $language) {
    $posts = luxureat_cms_posts($kind);
    if (!function_exists('_prime_post_caches')) return $posts;
    $ids = array();
    foreach ($posts as $post) {
        if ($post->post_status !== 'publish' || $post->post_password !== '' || get_post_meta($post->ID, '_luxureat_lang', true) !== $language) continue;
        $id = (int) get_post_meta($post->ID, '_thumbnail_id', true);
        if ($id > 0) $ids[$id] = $id;
    }
    if (count($ids) > 1) _prime_post_caches(array_values($ids), false, true);
    return $posts;
}

// List and recommendation images share the same 768px budget. Keep the
// existing URL if WordPress has no compatible intermediate sizes.
function luxureat_card_srcset($post_id) {
    $id = get_post_thumbnail_id($post_id);
    if (!$id) return '';
    $srcset = luxureat_origin_upload_images(wp_get_attachment_image_srcset($id, 'full') ?: '');
    $cards = array_filter(explode(', ', $srcset), function ($candidate) {
        return preg_match('/\s(\d+)w$/', $candidate, $width) && (int) $width[1] <= 768;
    });
    return count($cards) > 1 ? luxureat_image_candidates(implode(', ', $cards)) : '';
}

function luxureat_academy_data($language) {
    $rows = array();
    $published = luxureat_card_posts('blog', $language);
    // Paired posts were sometimes imported hours apart. Sort the rail by the same
    // publication timestamp in both languages without changing either post date.
    $dates = array();
    foreach ($published as $post) {
        if ($post->post_status !== 'publish' || $post->post_password !== '') continue;
        $slug = luxureat_blog_metadata($post)['slug'] ?? '';
        if (!$slug) continue;
        $date = get_the_date('Y-m-d H:i:s', $post);
        if (!isset($dates[$slug]) || $date < $dates[$slug]) $dates[$slug] = $date;
    }
    foreach ($published as $post) {
        if ($post->post_status !== 'publish' || $post->post_password !== '') continue;
        if (get_post_meta($post->ID, '_luxureat_lang', true) !== $language) continue;
        $data = luxureat_blog_metadata($post);
        if (empty($data['slug'])) continue;
        $data['title'] = html_entity_decode(get_the_title($post), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $data['intro'] = html_entity_decode(get_the_excerpt($post), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $data['image'] = luxureat_origin_upload_images(get_the_post_thumbnail_url($post->ID, 'medium_large') ?: '');
        $data['imageSrcset'] = luxureat_card_srcset($post->ID);
        $data['imageAlt'] = $data['coverAlt'] ?? (string) get_post_meta(get_post_thumbnail_id($post->ID), '_wp_attachment_image_alt', true);
        $data['date'] = get_the_date('Y-m-d H:i:s', $post);
        $data['seriesDate'] = $dates[$data['slug']] ?? $data['date'];
        $data['lang'] = $language;
        $rows[] = array('post' => $post, 'data' => $data);
    }
    usort($rows, function ($a, $b) {
        return ((int) $a['post']->menu_order <=> (int) $b['post']->menu_order)
            ?: strcmp($b['data']['date'], $a['data']['date'])
            ?: (($a['data']['sourceOrder'] ?? PHP_INT_MAX) <=> ($b['data']['sourceOrder'] ?? PHP_INT_MAX));
    });
    $articles = array(); $order = array();
    foreach ($rows as $row) {
        $id = get_post_meta($row['post']->ID, '_luxureat_source_id', true);
        $articles[$id] = $row['data'];
        $order[] = $row['data']['slug'];
    }
    return array('ordered' => true, 'order' => $order, 'articles' => (object) $articles);
}

function luxureat_gallery_data($language) {
    $result = array();
    foreach (luxureat_cms_posts('gallery') as $post) {
        if ($post->post_status !== 'publish' || $post->post_password !== '' || get_post_meta($post->ID, '_luxureat_lang', true) !== $language) continue;
        $data = json_decode(get_post_meta($post->ID, '_luxureat_gallery_data', true), true);
        if (!is_array($data) || !is_numeric($data['width'] ?? null) || !is_numeric($data['height'] ?? null) || (int) $data['width'] <= 0 || (int) $data['height'] <= 0) continue;
        $data['width'] = (int) $data['width'];
        $data['height'] = (int) $data['height'];
        $media = new WP_HTML_Tag_Processor($post->post_content);
        $video = $media->next_tag('VIDEO');
        if (!$video) {
            $media = new WP_HTML_Tag_Processor($post->post_content);
            if (!$media->next_tag('IMG')) continue;
        }
        $src = $media->get_attribute('src');
        $data['imageAlt'] = $video ? '' : (string) $media->get_attribute('alt');
        $poster = $video ? $media->get_attribute('poster') : '';
        if ($video && !$src && $media->next_tag('SOURCE')) $src = $media->get_attribute('src') ?: $media->get_attribute('data-src');
        if (!is_string($src) || $src === '') continue;
        $data['kind'] = $video ? 'video' : 'photo';
        $data['src'] = esc_url_raw(luxureat_origin_upload_images($src));
        if ($data['src'] === '') continue;
        $data['poster'] = is_string($poster) ? esc_url_raw(luxureat_origin_upload_images($poster)) : '';
        $data['thumbnail'] = luxureat_origin_upload_images(get_the_post_thumbnail_url($post->ID, 'medium_large') ?: ($data['poster'] ?: $data['src']));
        $data['imageSrcset'] = luxureat_card_srcset($post->ID);
        $data['phoneThumbnail'] = luxureat_origin_upload_images(get_the_post_thumbnail_url($post->ID, 'medium') ?: '');
        $data['id'] = get_post_meta($post->ID, '_luxureat_source_id', true);
        foreach (array('zh', 'en') as $lang) {
            $translation = luxureat_cms_post($data['id'], $lang, 'gallery');
            $data[$lang] = array('title' => $translation && $translation->post_status === 'publish' && $translation->post_password === '' ? html_entity_decode(get_the_title($translation), ENT_QUOTES | ENT_HTML5, 'UTF-8') : '');
        }
        foreach (array('eventId' => '_luxureat_event_id', 'date' => '_luxureat_date') as $field => $key) {
            $value = get_post_meta($post->ID, $key, true);
            if (is_string($value) && $value !== '') $data[$field] = $value;
        }
        $result[] = $data;
    }
    usort($result, function ($a, $b) {
        $date = strcmp($b['date'] ?? '', $a['date'] ?? '');
        if ($date) return $date;
        if (($a['eventId'] ?? '') === ($b['eventId'] ?? '') && !empty($a['sequence']) && !empty($b['sequence'])) return $a['sequence'] <=> $b['sequence'];
        return strcmp($a['id'], $b['id']);
    });
    return $result;
}

function luxureat_gallery_collection_fields($copy) {
    $fields = array('galleryTitle' => '合集标题', 'city' => '合集地点', 'subtitle' => '合集说明');
    if (isset($copy['productUrl']) || isset($copy['blogUrl'])) {
        $fields += array('flag' => '旗帜图标名', 'productLabel' => '产品链接文字', 'productUrl' => '产品站内路径', 'blogLabel' => '博客链接文字', 'blogUrl' => '博客站内路径');
    }
    return $fields;
}

add_action('add_meta_boxes_post', function ($post) {
    if (get_post_meta($post->ID, '_luxureat_kind', true) !== 'gallery') return;
    add_meta_box('luxureat-gallery-presentation', 'LuxurEat 画廊展示', function ($post) {
        $data = json_decode(get_post_meta($post->ID, '_luxureat_gallery_data', true), true) ?: array();
        $lang = get_post_meta($post->ID, '_luxureat_lang', true);
        wp_nonce_field('luxureat-gallery-editor', 'luxureat_gallery_nonce');
        echo '<input type="hidden" name="luxureat_gallery[version]" value="' . esc_attr(hash('sha256', get_post_meta($post->ID, '_luxureat_gallery_data', true))) . '">';
        echo '<p>标题使用文章标题，卡片使用特色图片；照片原图、视频和视频封面使用正文中的图片或视频。图片 ALT 保存在各语种正文中。</p>';
        foreach (array('width' => '原有展示宽度', 'height' => '原有展示高度', 'sequence' => '同活动内顺序', 'eventId' => '关联活动来源 ID', 'date' => '拍摄日期（YYYY-MM-DD，可留空）') as $key => $label) {
            echo '<p><label>' . esc_html($label) . '<br><input name="luxureat_gallery[' . esc_attr($key) . ']" value="' . esc_attr($data[$key] ?? '') . '"></label></p>';
        }
        echo '<p><label>地点（本语种）<br><input class="widefat" name="luxureat_gallery[place]" value="' . esc_attr($data['place'][$lang] ?? '') . '"></label></p>';
        if (isset($data['collection'])) foreach (luxureat_gallery_collection_fields($data['collection'][$lang] ?? array()) as $key => $label) {
            echo '<p><label>' . esc_html($label) . '（本语种）<br><input class="widefat" name="luxureat_gallery[collection][' . esc_attr($key) . ']" value="' . esc_attr($data['collection'][$lang][$key] ?? '') . '"></label></p>';
        }
    }, 'post', 'normal');
});

function luxureat_gallery_editor_data($post, $input) {
    if (!is_array($input)) return new WP_Error('luxureat_gallery_fields', 'Invalid gallery fields.');
    $data = json_decode(get_post_meta($post->ID, '_luxureat_gallery_data', true), true);
    if (!is_array($data)) return new WP_Error('luxureat_gallery_fields', 'Gallery presentation is missing.');
    foreach (array('width', 'height', 'sequence') as $key) {
        if (!isset($input[$key])) continue;
        if ($key === 'sequence' && $input[$key] === '') { unset($data[$key]); continue; }
        if (!is_string($input[$key]) || !preg_match('/^\d+$/', $input[$key]) || (int) $input[$key] < ($key === 'sequence' ? 0 : 1)) return new WP_Error('luxureat_gallery_fields', 'Invalid gallery dimensions or sequence.');
        $data[$key] = (int) $input[$key];
    }
    foreach (array('eventId', 'date', 'place') as $key) {
        if (!isset($input[$key])) continue;
        if (!is_string($input[$key])) return new WP_Error('luxureat_gallery_fields', 'Invalid gallery field.');
        $value = sanitize_text_field($input[$key]);
        if ($key === 'eventId' && $value !== '' && !preg_match('/^[a-z0-9-]+$/', $value)) return new WP_Error('luxureat_gallery_fields', 'Invalid event ID.');
        if ($key === 'date' && $value !== '' && (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $date) || !checkdate((int) $date[2], (int) $date[3], (int) $date[1]))) return new WP_Error('luxureat_gallery_fields', 'Invalid gallery date.');
        if ($key === 'place') $data['place'][get_post_meta($post->ID, '_luxureat_lang', true)] = $value;
        else $data[$key] = $value;
    }
    if (isset($input['collection']) && isset($data['collection'])) {
        if (!is_array($input['collection'])) return new WP_Error('luxureat_gallery_fields', 'Invalid collection fields.');
        $lang = get_post_meta($post->ID, '_luxureat_lang', true);
        foreach (luxureat_gallery_collection_fields($data['collection'][$lang] ?? array()) as $key => $label) if (isset($input['collection'][$key])) {
            if (!is_string($input['collection'][$key])) return new WP_Error('luxureat_gallery_fields', 'Invalid collection field.');
            $value = sanitize_text_field($input['collection'][$key]);
            if ($value !== '' && in_array($key, array('productUrl', 'blogUrl'), true) && !preg_match('~^/(?![/\\\\])\S+$~D', $value)) return new WP_Error('luxureat_gallery_fields', 'Invalid internal link.');
            if ($key === 'flag' && $value !== '' && !preg_match('/^[a-z-]+$/D', $value)) return new WP_Error('luxureat_gallery_fields', 'Invalid flag.');
            $data['collection'][$lang][$key] = $value;
        }
    }
    return $data;
}

add_action('save_post_post', function ($id, $post) {
    if (get_post_meta($id, '_luxureat_kind', true) !== 'gallery' || wp_is_post_revision($id) || wp_is_post_autosave($id) || !current_user_can('edit_post', $id)) return;
    $nonce = $_POST['luxureat_gallery_nonce'] ?? '';
    if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'luxureat-gallery-editor') || !isset($_POST['luxureat_gallery'])) return;
    $input = wp_unslash($_POST['luxureat_gallery']);
    $before = get_post_meta($id, '_luxureat_gallery_data', true);
    $valid = is_array($input) && is_string($input['version'] ?? null) && hash_equals(hash('sha256', $before), $input['version']);
    $data = $valid ? luxureat_gallery_editor_data($post, $input) : new WP_Error('luxureat_gallery_changed', 'Content changed while editing.');
    if (!is_wp_error($data)) {
        $after = wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($after === $before) return;
        if (update_post_meta($id, '_luxureat_gallery_data', wp_slash($after), $before)) {
            foreach (array('eventId' => '_luxureat_event_id', 'date' => '_luxureat_date') as $field => $key) if (array_key_exists($field, $data)) update_post_meta($id, $key, $data[$field]);
            return;
        }
    }
    add_filter('redirect_post_location', function ($url) { return add_query_arg('luxureat_gallery_error', '1', $url); });
}, 10, 2);

add_action('admin_notices', function () {
    if (($_GET['luxureat_gallery_error'] ?? '') === '1') echo '<div class="notice notice-error"><p>画廊展示字段未保存：请检查尺寸、顺序、活动 ID、日期、图标和站内链接。也可能已被另一窗口修改；原有展示字段已保留，请重新载入后再编辑。</p></div>';
});

function luxureat_news_date($post, $language) {
    if ($language === 'zh') return get_the_date('Y年n月j日', $post);
    // Keep the publication day in the site timezone without translating English months into the site locale.
    $date = get_post_datetime($post);
    return $date ? $date->format('F j, Y') : get_the_date('Y-m-d', $post);
}

function luxureat_news_data($language) {
    $rows = array();
    foreach (luxureat_card_posts('news', $language) as $post) {
        if ($post->post_status !== 'publish' || $post->post_password !== '' || get_post_meta($post->ID, '_luxureat_lang', true) !== $language) continue;
        $data = json_decode(get_post_meta($post->ID, '_luxureat_news_data', true), true);
        if (!is_array($data)) continue;
        $copy = array(
            'title' => html_entity_decode(get_the_title($post), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'intro' => html_entity_decode($data['displayIntro'] ?? get_the_excerpt($post), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'date' => $data['displayDate'] ?? luxureat_news_date($post, $language),
            'category' => get_post_meta($post->ID, '_luxureat_news_category', true),
            'author' => $data['author'] ?? '', 'source' => $data['source'] ?? '', 'sourceUrl' => $data['sourceUrl'] ?? '',
        );
        $rows[] = array('post' => $post, 'data' => array(
            'id' => get_post_meta($post->ID, '_luxureat_source_id', true),
            'date' => get_the_date('Y-m-d', $post),
            'cardImage' => luxureat_origin_upload_images(get_the_post_thumbnail_url($post->ID, 'medium_large') ?: ''),
            'imageSrcset' => luxureat_card_srcset($post->ID),
            'imageAlt' => (string) get_post_meta(get_post_thumbnail_id($post->ID), '_wp_attachment_image_alt', true),
            'eventId' => $data['eventId'] ?? '', 'relatedNewsId' => $data['relatedNewsId'] ?? '',
            $language => $copy,
        ), 'sourceOrder' => $data['sourceOrder'] ?? PHP_INT_MAX);
    }
    usort($rows, function ($a, $b) {
        return ((int) $a['post']->menu_order <=> (int) $b['post']->menu_order) ?: strcmp($b['data']['date'], $a['data']['date']) ?: ($a['sourceOrder'] <=> $b['sourceOrder']);
    });
    return array_column($rows, 'data');
}

add_action('add_meta_boxes_post', function ($post) {
    if (get_post_meta($post->ID, '_luxureat_kind', true) !== 'news') return;
    add_meta_box('luxureat-news-presentation', 'LuxurEat 新闻展示', function ($post) {
        $data = json_decode(get_post_meta($post->ID, '_luxureat_news_data', true), true);
        if (!is_array($data)) $data = array();
        wp_nonce_field('luxureat-news-editor', 'luxureat_news_nonce');
        echo '<input type="hidden" name="luxureat_news[version]" value="' . esc_attr(hash('sha256', get_post_meta($post->ID, '_luxureat_news_data', true) . '\0' . get_post_meta($post->ID, '_luxureat_news_category', true))) . '">';
        echo '<p>标题、摘要、正文、特色图片、日期和 Yoast 使用原有编辑栏。独立展示摘要用于保留历史卡片与弹层中不同于文章摘要的文字。</p>';
        $data['category'] = get_post_meta($post->ID, '_luxureat_news_category', true);
        foreach (array('author' => '作者署名', 'category' => '展示分类', 'source' => '来源名称', 'sourceUrl' => '来源链接', 'eventId' => '关联活动来源 ID', 'relatedNewsId' => '相关阅读来源 ID', 'displayDate' => '独立显示日期（留空跟随文章发布日期）') as $key => $label) {
            echo '<p><label>' . esc_html($label) . '<br><input class="widefat" name="luxureat_news[' . esc_attr($key) . ']" value="' . esc_attr($data[$key] ?? '') . '"></label></p>';
        }
        echo '<p><label><input type="checkbox" name="luxureat_news[separateIntro]" value="1" ' . checked(array_key_exists('displayIntro', $data), true, false) . '>使用独立展示摘要（不勾选时跟随文章摘要）</label><br><textarea class="widefat" rows="4" name="luxureat_news[displayIntro]">' . esc_textarea($data['displayIntro'] ?? '') . '</textarea></p>';
        echo '<p><label>排列顺序（数字越小越靠前；相同时按日期）<br><input type="number" name="menu_order" value="' . (int) $post->menu_order . '"></label></p>';
    }, 'post', 'normal');
});

function luxureat_news_editor_data($post, $input) {
    if (!is_array($input)) return new WP_Error('luxureat_news_fields', 'Invalid news fields.');
    $data = json_decode(get_post_meta($post->ID, '_luxureat_news_data', true), true);
    if (!is_array($data)) $data = array();
    foreach (array('author', 'source', 'sourceUrl', 'eventId', 'relatedNewsId', 'displayIntro', 'displayDate') as $key) {
        if (!array_key_exists($key, $input)) continue;
        if (!is_string($input[$key])) return new WP_Error('luxureat_news_fields', 'Invalid news field.');
        $value = $key === 'displayIntro' ? sanitize_textarea_field($input[$key]) : sanitize_text_field($input[$key]);
        if (in_array($key, array('eventId', 'relatedNewsId'), true) && $value !== '' && !preg_match('/^[a-z0-9-]+$/', $value)) return new WP_Error('luxureat_news_fields', 'Invalid related ID.');
        if ($key === 'sourceUrl' && $value !== '') {
            $value = esc_url_raw($value, array('http', 'https'));
            if ($value === '') return new WP_Error('luxureat_news_fields', 'Invalid source URL.');
        }
        $data[$key] = $value;
    }
    if (isset($input['displayDate']) && $data['displayDate'] === '') unset($data['displayDate']);
    if (empty($input['separateIntro'])) unset($data['displayIntro']);
    if (isset($input['category']) && !is_string($input['category'])) return new WP_Error('luxureat_news_fields', 'Invalid category.');
    return $data;
}

add_action('save_post_post', function ($id, $post) {
    if (get_post_meta($id, '_luxureat_kind', true) !== 'news' || wp_is_post_revision($id) || wp_is_post_autosave($id) || !current_user_can('edit_post', $id)) return;
    $nonce = $_POST['luxureat_news_nonce'] ?? '';
    if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'luxureat-news-editor') || !isset($_POST['luxureat_news'])) return;
    $input = wp_unslash($_POST['luxureat_news']);
    $before = get_post_meta($id, '_luxureat_news_data', true);
    $category = get_post_meta($id, '_luxureat_news_category', true);
    $valid = is_array($input) && is_string($input['version'] ?? null) && hash_equals(hash('sha256', $before . '\0' . $category), $input['version']);
    $data = $valid ? luxureat_news_editor_data($post, $input) : new WP_Error('luxureat_news_changed', 'Content changed while editing.');
    if (!is_wp_error($data)) {
        // Category-only edits also need the nonempty JSON compare-and-save gate.
        if (isset($input['category']) && sanitize_text_field($input['category']) !== $category) $data['categoryVersion'] = wp_generate_uuid4();
        $after = wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($after === $before || update_post_meta($id, '_luxureat_news_data', wp_slash($after), $before)) {
            if (!isset($input['category'])) return;
            $next_category = sanitize_text_field($input['category']);
            if ($next_category === $category || update_post_meta($id, '_luxureat_news_category', $next_category, $category)) return;
        }
    }
    add_filter('redirect_post_location', function ($url) { return add_query_arg('luxureat_news_error', '1', $url); });
}, 10, 2);

add_action('admin_notices', function () {
    if (($_GET['luxureat_news_error'] ?? '') === '1') echo '<div class="notice notice-error"><p>新闻展示字段未保存：请检查来源链接和关联 ID。也可能已被另一窗口修改；原有展示字段已保留，请重新载入后再编辑。</p></div>';
});

// Resolve original images through attachment metadata, never by trimming a filename suffix.
function luxureat_content_image_originals($content) {
    $result = array();
    $tags = new WP_HTML_Tag_Processor($content);
    while ($tags->next_tag('IMG')) {
        $src = $tags->get_attribute('src');
        if (!is_string($src) || $src === '') continue;
        $src = luxureat_origin_upload_images($src);
        $id = preg_match('/(?:^|\s)wp-image-(\d+)(?:\s|$)/', (string) $tags->get_attribute('class'), $match) ? (int) $match[1] : attachment_url_to_postid(strtok($src, '?'));
        if (!$id) continue;
        $full = wp_get_attachment_url($id);
        if (!$full) continue;
        $meta = wp_get_attachment_metadata($id);
        $original = wp_get_original_image_url($id) ?: $full;
        $allowed = array($full, $original);
        foreach ($meta['sizes'] ?? array() as $size) if (!empty($size['file'])) $allowed[] = dirname($full) . '/' . $size['file'];
        if (in_array(strtok($src, '?'), array_map('luxureat_origin_upload_images', $allowed), true)) $result[$src] = luxureat_origin_upload_images($original);
    }
    return (object) $result;
}

function luxureat_product_media_roles($data) {
    $roles = array();
    foreach ($data['gallery'] ?? array() as $index => $url) if (is_string($url) && $url !== '') $roles['gallery/' . $index] = array('url' => $url, 'type' => 'image');
    foreach (array('showcaseMedia', 'storyMedia', 'storageImages') as $group) foreach ($data[$group] ?? array() as $index => $item) {
        foreach (array('src', 'poster', 'mobileSrc', 'thumbSrc') as $key) if (!empty($item[$key]) && is_string($item[$key])) $roles[$group . '/' . $index . '/' . $key] = array('url' => $item[$key], 'type' => $key === 'src' && ($item['type'] ?? '') === 'video' ? 'video' : 'image');
    }
    foreach (array('videoUrls', 'showcaseVideoUrls') as $group) foreach ($data[$group] ?? array() as $index => $url) if (is_string($url) && $url !== '') $roles[$group . '/' . $index] = array('url' => $url, 'type' => 'video');
    foreach (array('brochure', 'cataloguePdf', 'specificationPdf') as $key) if (!empty($data[$key]) && is_string($data[$key])) $roles[$key] = array('url' => $data[$key], 'type' => 'application/pdf');
    return $roles;
}

function luxureat_content_attachment_id($post, $url) {
    $url = strtok(luxureat_origin_upload_images($url), '?');
    $id = attachment_url_to_postid($url);
    if ($id) return (int) $id;
    $owned = get_post_meta($post->ID, '_luxureat_media_ids', true);
    foreach (is_array($owned) ? $owned : array() as $candidate) {
        foreach (array(wp_get_attachment_url($candidate), wp_get_original_image_url($candidate)) as $known) if ($known && luxureat_origin_upload_images($known) === $url) return (int) $candidate;
    }
    return 0;
}

function luxureat_product_attachment_url($id, $type) {
    if ((!is_int($id) && !(is_string($id) && ctype_digit($id))) || (int) $id < 1) return new WP_Error('luxureat_product_media', 'Invalid media attachment ID.');
    $attachment = get_post((int) $id);
    if (!$attachment || $attachment->post_type !== 'attachment' || !in_array($attachment->post_status, array('inherit', 'publish'), true) || $attachment->post_password !== '') return new WP_Error('luxureat_product_media', 'Media attachment unavailable.');
    $mime = get_post_mime_type($attachment);
    if (in_array($type, array('image', 'video'), true) ? strpos($mime, $type . '/') !== 0 : $mime !== $type) return new WP_Error('luxureat_product_media', 'Media type does not match its role.');
    $url = ($type === 'image' ? wp_get_original_image_url($attachment->ID) : false) ?: wp_get_attachment_url($attachment->ID);
    return $url ? luxureat_origin_upload_images($url) : new WP_Error('luxureat_product_media', 'Media URL unavailable.');
}

function luxureat_product_media_ids($post, $data) {
    $ids = array();
    foreach (luxureat_product_media_roles($data) as $path => $role) {
        $id = luxureat_content_attachment_id($post, $role['url']);
        if (!$id) return new WP_Error('luxureat_product_media', 'Unresolved WordPress media role: ' . $path);
        $url = luxureat_product_attachment_url($id, $role['type']);
        if (is_wp_error($url)) return $url;
        $ids[$path] = $id;
    }
    return $ids;
}

function luxureat_product_resolve_media($post, $data, &$image_ids = array()) {
    $stored = json_decode(get_post_meta($post->ID, '_luxureat_product_data', true), true);
    $linked_cover = !isset($stored['galleryIds']) && isset($stored['gallery'][0]) && $stored['gallery'][0] === ($stored['image'] ?? null);
    $roles = luxureat_product_media_roles($data);
    $data['videoPosters'] = array();
    $data['documentLanguages'] = array();
    // Prime the media for this product in one round trip. Every attachment
    // still goes through the normal visibility, password and type checks.
    $image_ids = array();
    $media = $data['mediaAttachmentIds'] ?? array();
    if (is_array($media) && function_exists('_prime_post_caches')) {
        $ids = array();
        foreach (array_intersect_key($media, $roles) as $id) {
            if (is_numeric($id) && (int) $id > 0) $ids[(int) $id] = (int) $id;
        }
        if (count($ids) > 1) _prime_post_caches(array_values($ids), false, true);
    }
    foreach ($data['mediaAttachmentIds'] ?? array() as $path => $id) {
        if (!isset($roles[$path]) || ($path === 'gallery/0' && $linked_cover)) continue;
        $url = luxureat_product_attachment_url($id, $roles[$path]['type']);
        if (is_wp_error($url)) return $url;
        $value = &$data;
        foreach (explode('/', $path) as $key) $value = &$value[$key];
        $value = $url;
        unset($value);
        if ($roles[$path]['type'] === 'image') $image_ids[$url] = (int) $id;
        if ($roles[$path]['type'] === 'application/pdf') {
            $language = get_post_meta((int) $id, '_luxureat_document_language', true);
            if (in_array($language, array('zh', 'en'), true)) $data['documentLanguages'][$path] = $language;
        }
        if ($roles[$path]['type'] === 'video') {
            $data['mediaMimeTypes'][$url] = get_post_mime_type((int) $id);
            $poster_id = get_post_thumbnail_id((int) $id);
            if ($poster_id) {
                $poster = luxureat_product_attachment_url($poster_id, 'image');
                if (!is_wp_error($poster)) {
                    $data['videoPosters'][$url] = $poster;
                    $image_ids[$poster] = (int) $poster_id;
                }
            }
        }
    }
    return $data;
}

function luxureat_product_body_slots($content, $summaries, $references = array()) {
    $result = array('proseHtml' => '', 'facts' => array());
    if (trim($content) === '') return $result;
    if (!class_exists('DOMDocument')) return new WP_Error('luxureat_product_parser', 'Product content unavailable.', array('status' => 503));
    $document = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    try { $loaded = $document->loadHTML('<?xml encoding="UTF-8">' . $content, LIBXML_NONET); }
    finally { libxml_clear_errors(); libxml_use_internal_errors($previous); }
    if (!$loaded) return new WP_Error('luxureat_product_parser', 'Product content unavailable.', array('status' => 503));
    $body = $document->getElementsByTagName('body')->item(0);
    if (!$body) return $result;
    $first = true; $after_facts = false;
    $inner = function ($node) use ($document) {
        $html = '';
        foreach ($node->childNodes as $child) $html .= $document->saveHTML($child);
        return $html;
    };
    foreach ($body->childNodes as $node) {
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            if ($node->nodeType === XML_TEXT_NODE && trim($node->textContent) !== '') $result['proseHtml'] .= $document->saveHTML($node);
            continue;
        }
        if ($node->nodeName === 'section') {
            $classes = preg_split('/\s+/', $node->getAttribute('class'));
            if (in_array('lux-product-summary-table', $classes, true)) {
                $node->setAttribute('id', 'lux-product-information');
                $node->setAttribute('tabindex', '-1');
                $result['summaryHtml'] = ($result['summaryHtml'] ?? '') . $document->saveHTML($node);
                continue;
            }
            if (in_array('lux-product-faq', $classes, true)) {
                if ($node->getElementsByTagName('summary')->length) {
                    $node->setAttribute('id', 'lux-product-faq');
                    $node->setAttribute('tabindex', '-1');
                    $result['faqHtml'] = $document->saveHTML($node);
                }
                continue;
            }
        }
        // The imported leading paragraph duplicates the separately editable native summary.
        if ($first && $node->nodeName === 'p' && in_array($node->textContent, $summaries, true)) { $first = false; continue; }
        $first = false;
        if ($node->nodeName === 'dl' && !$after_facts) {
            $label = null;
            foreach ($node->childNodes as $fact) {
                if ($fact->nodeName === 'dt') $label = $inner($fact);
                if ($fact->nodeName === 'dd' && $label !== null) {
                    $row = array('labelHtml' => $label, 'valueHtml' => $inner($fact));
                    if ($fact->getAttribute('data-luxureat-nutrition') === '1') $row['nutrition'] = true;
                    $result['facts'][] = $row; $label = null;
                }
            }
            $after_facts = true;
            continue;
        }
        if ($after_facts) {
            $images = $node->getElementsByTagName('img');
            $videos = $node->getElementsByTagName('video');
            $video = $node->nodeName === 'video' ? $node : ($videos->length === 1 ? $videos->item(0) : null);
            if ($node->nodeName === 'figure' && $node->getAttribute('class') === '' && $images->length === 1 && !$video && trim($node->textContent) === '') {
                $src = $images->item(0)->getAttribute('src');
                $src = $references['originals'][$src] ?? $src;
                if (in_array($src, $references['media'] ?? array(), true)) continue;
            }
            if ($node->getAttribute('class') === '' && $video && !$images->length && trim($node->textContent) === '') {
                $src = $video->getAttribute('src');
                if (!$src && $video->getElementsByTagName('source')->length) $src = $video->getElementsByTagName('source')->item(0)->getAttribute('src') ?: $video->getElementsByTagName('source')->item(0)->getAttribute('data-src');
                if (in_array($src, $references['media'] ?? array(), true)) continue;
            }
            $links = $node->getElementsByTagName('a');
            if ($node->nodeName === 'p' && $node->getAttribute('class') === '' && $links->length === 1 && !$links->item(0)->hasAttribute('target') && !$links->item(0)->hasAttribute('rel') && trim($node->textContent) === trim($links->item(0)->textContent)) {
                $href = $links->item(0)->getAttribute('href'); $label = trim($links->item(0)->textContent);
                if (in_array(array('href' => $href, 'label' => $label), $references['links'] ?? array(), true)) continue;
                if (in_array($href, $references['media'] ?? array(), true) && $label === basename(parse_url($href, PHP_URL_PATH))) continue;
            }
        }
        $result['proseHtml'] .= $document->saveHTML($node);
    }
    return $result;
}

// Resolve old reader links against the destination's current WordPress route.
// Keep editorial links in place and omit their duplicates from both reader menus.
function luxureat_product_filter_recommendations(&$product, $slots) {
    $tags = new WP_HTML_Tag_Processor($slots['proseHtml'] . ($slots['summaryHtml'] ?? '') . ($slots['faqHtml'] ?? ''));
    $body_links = array();
    $origin = rtrim(home_url('/'), '/');
    $key = static function ($href) use ($origin) {
        return strpos($href, $origin . '/') === 0 ? substr($href, strlen($origin)) : $href;
    };
    while ($tags->next_tag('A')) {
        $href = $tags->get_attribute('href');
        if (is_string($href) && $href !== '') $body_links[$key($href)] = true;
    }
    if (!$body_links) return;
    if (!empty($product['relatedContent']['links'])) {
        $keep = array();
        foreach ($product['relatedContent']['links'] as $link) {
            if (!isset($body_links[$key($link[1])])) $keep[] = $link;
        }
        if ($keep) $product['relatedContent']['links'] = $keep;
        else unset($product['relatedContent']);
    }
    if (!empty($product['relatedLinks'])) {
        $keep = array();
        foreach ($product['relatedLinks'] as $link) {
            if (!isset($body_links[$key($link['href'])])) $keep[] = $link;
        }
        if ($keep) $product['relatedLinks'] = $keep;
        else unset($product['relatedLinks']);
    }
}

function luxureat_product_guide_href($href, $lang) {
    if (!is_string($href) || !preg_match('~^/(en/)?(blog|recipe)/#reader-((zh|en)-(academy|recipe)-[a-z0-9-]+)$~D', $href, $match)) return $href;
    list(, $prefix, $kind, $source, $source_lang, $collection) = $match;
    if ($lang !== $source_lang || ($prefix === 'en/' ? 'en' : 'zh') !== $lang || ($kind === 'blog' ? 'academy' : 'recipe') !== $collection) return $href;
    $post = luxureat_cms_post($source, $lang, $kind);
    if (!$post) return $href;
    $route = get_post_meta($post->ID, '_luxureat_route', true);
    $meta = luxureat_static_seo_catalog(false)[$route] ?? array();
    if (($meta['cms_source'] ?? '') !== $source || $meta['lang'] !== $lang || $meta['cms_kind'] !== $kind || !luxureat_content_route_available($route)) return $href;
    return luxureat_static_url($route);
}

function luxureat_validated_product_data($post) {
    $data = json_decode(get_post_meta($post->ID, '_luxureat_product_data', true), true);
    if (!is_array($data)) return array();
    $lang = get_post_meta($post->ID, '_luxureat_lang', true);
    if (!is_string($data['id'] ?? null) || !preg_match('/^[a-z0-9-]+$/', $data['id']) || get_post_meta($post->ID, '_luxureat_source_id', true) !== $lang . '-' . $data['id']) return array();
    foreach (array('showcaseMedia', 'storyMedia') as $key) foreach ($data[$key] ?? array() as $index => $media) {
        if (!is_numeric($media['ratio'] ?? null) || (float) $media['ratio'] <= 0 || !is_finite((float) $media['ratio'])) return array();
        $data[$key][$index]['ratio'] = (float) $media['ratio'];
    }
    foreach ($data['showcaseVideoRatios'] ?? array() as $index => $ratio) {
        if (!is_numeric($ratio) || (float) $ratio <= 0 || !is_finite((float) $ratio)) return array();
        $data['showcaseVideoRatios'][$index] = (float) $ratio;
    }
    if (isset($data['formats'])) {
        if (!$data['formats']) unset($data['formats']);
        else {
            foreach ($data['formats'] as $format) if (!preg_match('/^[a-z0-9-]+$/', (string) ($format['id'] ?? ''))) return array();
            if (!in_array($data['defaultFormat'] ?? null, array_column($data['formats'], 'id'), true)) return array();
        }
    }
    return $data;
}

function luxureat_product_record($post) {
    $data = luxureat_validated_product_data($post);
    if (!$data) return array();
    $image = luxureat_origin_upload_images(get_the_post_thumbnail_url($post->ID, 'full') ?: '');
    if (!isset($data['galleryIds']) && isset($data['gallery'][0]) && $data['gallery'][0] === ($data['image'] ?? '')) $data['gallery'][0] = $image;
    return array_merge($data, array(
        'title' => html_entity_decode(get_the_title($post), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        'desc' => html_entity_decode(get_the_excerpt($post), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        'image' => $image,
        'imageAlt' => (string) get_post_meta(get_post_thumbnail_id($post->ID), '_wp_attachment_image_alt', true),
        'thumbnail' => luxureat_origin_upload_images(get_the_post_thumbnail_url($post->ID, 'medium_large') ?: ''),
    ));
}

function luxureat_product_data($language) {
    $rows = array();
    foreach (luxureat_card_posts('product', $language) as $post) {
        if ($post->post_status !== 'publish' || $post->post_password !== '' || get_post_meta($post->ID, '_luxureat_lang', true) !== $language) continue;
        $data = luxureat_product_record($post);
        if (!isset($data['order']) || !is_numeric($data['order'])) continue;
        $data['imageSrcset'] = luxureat_card_srcset($post->ID);
        $rows[] = array('id' => get_post_meta($post->ID, '_luxureat_source_id', true), 'order' => (int) $data['order'], 'data' => array_intersect_key($data, array_flip(array('id', 'sku', 'title', 'desc', 'cardDesc', 'eyebrow', 'brand', 'mainIngredients', 'unit', 'categories', 'category', 'typeKey', 'series', 'amount', 'currency', 'priceLabel', 'catalogOnly', 'available', 'stockQuantity', 'image', 'thumbnail', 'imageSrcset', 'imageAlt'))));
    }
    usort($rows, function ($a, $b) { return ($a['order'] <=> $b['order']) ?: strcmp($a['id'], $b['id']); });
    $products = array();
    foreach ($rows as $row) $products[$row['id']] = $row['data'];
    return array('products' => (object) $products);
}

// Link the first mention of each opted-in catalogue term without modifying saved prose.
function luxureat_catalog_links($html, $lang) {
    if ($html === '' || !in_array($lang, array('zh', 'en'), true)) return $html;
    $cache =& $GLOBALS['luxureat_catalog_terms'];
    if (!isset($cache[$lang])) {
        $cache[$lang] = array();
        $available = array();
        foreach (luxureat_cms_posts('product') as $post) {
            if ($post->post_status !== 'publish' || $post->post_password !== '' || get_post_meta($post->ID, '_luxureat_lang', true) !== $lang) continue;
            $data = json_decode(get_post_meta($post->ID, '_luxureat_product_data', true), true);
            if (empty($data['catalogAutoLinks']) || empty($data['category']) || !isset($data['order'])) continue;
            $url = luxureat_static_url($lang . '/product') . '?category=' . rawurlencode($data['category']);
            $collection = function_exists('luxureat_category_route') ? luxureat_category_route($lang, $data['category']) : '';
            if ($collection && !isset($available[$collection])) $available[$collection] = luxureat_content_route_available($collection);
            $listing = $collection && $available[$collection] ? luxureat_static_url($collection) : $url;
            if (!empty($data['eyebrow'])) $cache[$lang][$data['eyebrow']] = $listing . '#product-catalogue';
            if (!empty($data['brand'])) $cache[$lang][$data['brand']] = $url . '&brand=' . rawurlencode($data['brand']) . '#product-catalogue';
        }
    }
    $terms = $cache[$lang];
    if (!$terms) return $html;
    $patterns = array();
    $remaining = array();
    foreach ($terms as $label => $href) {
        $term = preg_quote($label, '~');
        if (preg_match('/^[a-z0-9]/i', $label)) $term = '(?<![a-z0-9_])' . $term;
        if (preg_match('/[a-z0-9]$/i', $label)) $term .= '(?![a-z0-9_])';
        $patterns[] = $term;
        $remaining[strtolower($label)] = $href;
    }
    $pattern = '~(?:' . implode('|', $patterns) . ')~iu';
    if (!preg_match($pattern, $html)) return $html;
    $parts = wp_html_split($html);
    $prose = $skip = 0;
    foreach ($parts as $index => $part) {
        if ($part === '') continue;
        if ($part[0] === '<') {
            if (preg_match('~^<(/?)(p|li|a|code|pre|script|style|textarea|button|table|svg|h[1-6])(?=[\\s>])~i', $part, $tag)) {
                $delta = $tag[1] === '/' ? -1 : 1;
                if (in_array(strtolower($tag[2]), array('p','li'), true)) $prose = max(0, $prose + $delta);
                else $skip = max(0, $skip + $delta);
            }
            continue;
        }
        if (!$prose || $skip) continue;
        $parts[$index] = preg_replace_callback($pattern, function ($match) use (&$remaining) {
            $key = strtolower($match[0]);
            if (!isset($remaining[$key])) return $match[0];
            $href = $remaining[$key];
            unset($remaining[$key]);
            return '<a href="' . esc_url($href) . '">' . esc_html($match[0]) . '</a>';
        }, $part);
        if (!$remaining) break;
    }
    return implode('', $parts);
}

// Fetch one public body on demand; never serve drafts or password-protected posts.
function luxureat_content_body($request) {
    $kind = $request['kind'];
    $lang = $request['lang'];
    $id = $request['source'];
    $posts = get_posts(array(
        'post_type' => 'post', 'post_status' => 'publish', 'has_password' => false,
        'numberposts' => 1, 'meta_query' => array(
            array('key' => '_luxureat_kind', 'value' => $kind),
            array('key' => '_luxureat_lang', 'value' => $lang),
            array('key' => '_luxureat_source_id', 'value' => $id),
        ),
    ));
    $post = $posts[0] ?? null;
    if (!$post || $post->post_status !== 'publish' || $post->post_password !== '') {
        return new WP_Error('luxureat_content_missing', 'Content unavailable.', array('status' => 404));
    }
    $content = luxureat_origin_upload_images(apply_filters('the_content', $post->post_content));
    $content = luxureat_catalog_links($content, $lang);
    if ($kind === 'event') $content = luxureat_event_content($content, $post->post_content);
    $originals = luxureat_content_image_originals($content);
    $news = $kind === 'news' ? json_decode(get_post_meta($post->ID, '_luxureat_news_data', true), true) : array();
    if (!is_array($news)) $news = array();
    $native_content = $content;
    if ($kind === 'recipe') {
        $content = luxureat_cms_recipe_content($content, $id, get_the_post_thumbnail_url($post->ID, 'full'));
    }
    $fields = $kind === 'blog' ? luxureat_blog_metadata($post) : array();
    if ($kind === 'story') {
        $story = luxureat_story_article($post);
        if (is_wp_error($story)) return $story;
        $fields['storyArticle'] = $story;
    }
    if ($kind === 'event') {
        $event = luxureat_event_record($post);
        if (is_wp_error($event)) return $event;
        $fields['event'] = $event;
    }
    if ($kind === 'recipe') {
        $article = luxureat_recipe_record($post);
        if (is_wp_error($article)) return $article;
        $article['bodySlots'] = luxureat_recipe_body_slots($native_content, $article['intro'], $article['title']);
        if (is_wp_error($article['bodySlots'])) return $article['bodySlots'];
        $fields['recipeArticle'] = $article;
    }
    if ($kind === 'product') {
        $product = json_decode(get_post_meta($post->ID, '_luxureat_product_data', true), true);
        if (!is_array($product)) return new WP_Error('luxureat_product_missing', 'Product content unavailable.', array('status' => 404));
        $references = array('media' => array_column(luxureat_product_media_roles($product), 'url'), 'links' => array(), 'originals' => (array) $originals);
        $owned = get_post_meta($post->ID, '_luxureat_media_ids', true);
        foreach (is_array($owned) ? $owned : array() as $attachment) {
            $url = wp_get_original_image_url($attachment) ?: wp_get_attachment_url($attachment);
            if ($url) $references['media'][] = luxureat_origin_upload_images($url);
        }
        foreach ($product['relatedLinks'] ?? array() as $link) $references['links'][] = array('href' => $link['href'], 'label' => $link['label']);
        $slots = luxureat_product_body_slots($content, array($product['desc'] ?? '', html_entity_decode(get_the_excerpt($post), ENT_QUOTES | ENT_HTML5, 'UTF-8')), $references);
        if (is_wp_error($slots)) return $slots;
        $current = luxureat_product_record($post);
        if (!$current) return new WP_Error('luxureat_product_missing', 'Product content unavailable.', array('status' => 404));
        $resolved = luxureat_product_resolve_media($post, $current, $image_ids);
        if (is_wp_error($resolved)) return $resolved;
        foreach ($resolved['relatedContent']['links'] ?? array() as $index => $link) {
            if (isset($link[1])) $resolved['relatedContent']['links'][$index][1] = luxureat_product_guide_href($link[1], $lang);
        }
        luxureat_product_filter_recommendations($resolved, $slots);
        $resolved['responsiveImages'] = array();
        if ($resolved['image']) $image_ids[$resolved['image']] = (int) get_post_thumbnail_id($post->ID);
        $images = array_merge(array($resolved['image']), array_values($resolved['videoPosters']));
        foreach (luxureat_product_media_roles($resolved) as $role) if ($role['type'] === 'image') $images[] = $role['url'];
        foreach (array_unique($images) as $url) {
            $attributes = luxureat_native_image_attributes($url, $image_ids[$url] ?? 0);
            if (!$attributes) continue;
            if (!in_array($url, $resolved['videoPosters'], true)) {
                $attributes['srcset'] = luxureat_image_candidates($attributes['srcset'] ?? '');
            }
            $resolved['responsiveImages'][$url] = array_intersect_key($attributes, array_flip(array('width', 'height', 'srcset')));
        }
        foreach (array('details', 'descriptionSections', 'detailDescription', 'videoIds', 'showcaseVideoIds') as $unused) unset($resolved[$unused]);
        $route = get_post_meta($post->ID, '_luxureat_route', true);
        $resolved['trailHtml'] = is_string($route) && $route !== '' ? luxureat_catalogue_trail_html($route) : '';
        if (function_exists('luxureat_collection_film')) {
            $film = luxureat_collection_film($resolved['category'] ?? '', $resolved['id']);
            if ($film) $resolved['collectionFilm'] = $film;
        }
        $fields['product'] = array_merge($resolved, array('bodySlots' => $slots));
    }
    if ($kind === 'news') $fields = array_merge(array_intersect_key($news, array_flip(array('author', 'sourceUrl'))), array(
        'category' => get_post_meta($post->ID, '_luxureat_news_category', true),
        'sourceLabel' => $news['source'] ?? '',
        'displayDate' => $news['displayDate'] ?? luxureat_news_date($post, $lang),
        'cardImage' => luxureat_origin_upload_images(get_the_post_thumbnail_url($post->ID, 'medium_large') ?: ''),
            'imageAlt' => (string) get_post_meta(get_post_thumbnail_id($post->ID), '_wp_attachment_image_alt', true),
    ));
    $alt = $kind === 'blog' ? ($fields['coverAlt'] ?? null) : null;
    if ($alt !== null) $fields['imageAlt'] = $alt;
    $response = new WP_REST_Response(array_merge($fields, array(
        'source' => $id,
        'lang' => $lang,
        'kind' => $kind,
        'date' => get_the_date('Y-m-d H:i:s', $post),
        'title' => html_entity_decode(get_the_title($post), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        'intro' => html_entity_decode($news['displayIntro'] ?? get_the_excerpt($post), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        'image' => luxureat_origin_upload_images(get_the_post_thumbnail_url($post->ID, 'full') ?: ''),
        'imageHtml' => luxureat_cdn_images(luxureat_origin_upload_images(wp_get_attachment_image(get_post_thumbnail_id($post->ID), 'full', false, array('alt' => $alt ?? (get_post_meta(get_post_thumbnail_id($post->ID), '_wp_attachment_image_alt', true) ?: get_the_title($post)), 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => 'auto, (max-width: 767px) calc(100vw - 48px), 680px')) ?: '')),
        'cmsHtml' => luxureat_cdn_images($content),
        'imageOriginals' => $originals,
    )));
    // Revalidate after edits, including publication status changes, even for logged-in readers.
    $response->header('Cache-Control', 'no-store');
    return $response;
}

// Keep the full text searchable, but never concatenate separate blocks for a preview.
function luxureat_search_summary($post) {
    $plain = static function ($html) {
        return trim(html_entity_decode(wp_strip_all_tags($html, true), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    };
    $excerpt = $plain($post->post_excerpt ?? '');
    if ($excerpt !== '') return $excerpt;
    $description = get_post_meta($post->ID, '_yoast_wpseo_metadesc', true);
    if ($description && strpos($description, '%%') === false) return $plain($description);

    $body = preg_replace('~<(nav|aside|footer|table|figure|form|script|style)\b[^>]*>.*?</\1>~is', '', $post->post_content);
    preg_match_all('~<p\b[^>]*>(.*?)</p>~is', $body, $paragraphs);
    foreach ($paragraphs[1] as $paragraph) {
        $text = $plain($paragraph);
        if (preg_match('~^(?:延伸阅读|相关阅读|Further reading|Read more)\s*[:：]?~iu', $text)) continue;
        if (preg_match('~[。！？.!?]~u', $text) && preg_match('~.{10}~us', $text)) return $text;
    }
    return '';
}

// Revalidate against live, public WordPress records on every visit. No stale
// fallback after an unpublish, password change, translation edit or media change.
function luxureat_index_response($records, $request) {
    $response = new WP_REST_Response($records);
    if (!is_object($request) || !empty($request['knowledge']) || is_user_logged_in()) {
        $response->header('Cache-Control', 'no-store');
        return $response;
    }
    $etag = 'W/"' . hash('sha256', wp_json_encode($records, JSON_UNESCAPED_UNICODE)) . '"';
    $response->header('ETag', $etag);
    $response->header('Cache-Control', 'private, no-cache, must-revalidate');
    if ($request->get_header('if-none-match') === $etag) {
        $response->set_status(304);
        $response->set_data(null);
    }
    return $response;
}

function luxureat_index_encoding($options, $request) {
    return preg_match('~^/luxureat/v1/(search|academy)/(zh|en)$~D', $request->get_route())
        ? $options | JSON_UNESCAPED_UNICODE : $options;
}


function luxureat_product_search_names($lang) {
    $names = array();
    $other = $lang === 'zh' ? 'en' : 'zh';
    foreach (luxureat_cms_posts('product') as $post) {
        if ($post->post_status !== 'publish' || $post->post_password !== '' ||
            get_post_meta($post->ID, '_luxureat_lang', true) !== $other ||
            !get_post_meta($post->ID, '_luxureat_route', true)) continue;
        $data = luxureat_validated_product_data($post);
        if (!empty($data['id'])) $names[$data['id']] = html_entity_decode(get_the_title($post), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    return $names;
}

function luxureat_content_search($request) {
    $lang = $request['lang'];
    $quick = empty($request['knowledge']) && ($request['view'] ?? '') === 'quick';
    $names = empty($request['knowledge']) ? luxureat_product_search_names($lang) : array();
    $items = array();
    foreach (array('blog', 'recipe', 'news', 'product', 'gallery', 'event', 'story') as $kind) {
        foreach (luxureat_cms_posts($kind) as $post) {
            if ($post->post_status !== 'publish' || $post->post_password !== '' || get_post_meta($post->ID, '_luxureat_lang', true) !== $lang) continue;
            $route = get_post_meta($post->ID, '_luxureat_route', true);
            if (!$route && $kind === 'news') $route = ($lang === 'en' ? 'en/' : '') . 'news/' . get_post_meta($post->ID, '_luxureat_source_id', true);
            if (!$route) continue;
            $parts = explode('#', $route, 2);
            $search_content = $post->post_content;
            // Knowledge imports use the authored recap once; site search retains the full body.
            if ($kind === 'product' && !empty($request['knowledge'])) {
                $slots = luxureat_product_body_slots($search_content, array());
                if (!is_wp_error($slots) && !empty($slots['summaryHtml'])) $search_content = $slots['summaryHtml'];
            }
            $item = array(
                'type' => $kind === 'story' ? 'article' : $kind,
                'title' => html_entity_decode(get_the_title($post), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'href' => luxureat_static_url(trim($parts[0], '/'), isset($parts[1]) ? '#' . $parts[1] : ''),
                'date' => in_array($kind, array('blog', 'news'), true) ? get_the_date('Y-m-d', $post) : '',
                'sortDate' => in_array($kind, array('blog', 'news'), true) ? get_the_date('Y-m-d H:i:s', $post) : '',
                'text' => $quick ? '' : html_entity_decode(wp_strip_all_tags($post->post_excerpt . ' ' . preg_replace('~>~', '> ', $search_content), true), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            );
            if (empty($request['knowledge'])) {
                $item['summary'] = luxureat_search_summary($post);
                if ($kind === 'product') {
                    $product = luxureat_validated_product_data($post);
                    foreach (array('sku', 'brand', 'unit', 'eyebrow') as $field) {
                        if (is_string($product[$field] ?? null)) $item[$field] = $product[$field];
                    }
                    $item['alias'] = $names[$product['id'] ?? ''] ?? '';
                    $source = get_post_meta($post->ID, '_luxureat_source_id', true);
                    if (preg_match('/^' . preg_quote($lang, '/') . '-[a-z0-9-]+$/D', $source)) {
                        $item['readerHref'] = luxureat_static_url($lang . '/product', '#product-' . $source);
                    }
                }
            }
            $items[] = $item;
        }
    }
    $enabled = get_option('luxureat_migration_enabled', array());
    foreach (luxureat_migration_pages() as $route => $post) {
        if (!in_array($route, $enabled, true) || $post->post_status !== 'publish' || $post->post_password !== '' || strpos($post->post_content, '<?') !== false || (strpos($route, 'en') === 0 ? 'en' : 'zh') !== $lang) continue;
        $title = get_post_meta($post->ID, '_yoast_wpseo_title', true);
        if ($title && function_exists('wpseo_replace_vars')) $title = wpseo_replace_vars($title, $post);
        $items[] = array(
            'type' => 'page',
            'summary' => empty($request['knowledge']) ? luxureat_search_summary($post) : '',
            'title' => html_entity_decode($title ?: preg_replace('~^(?:中文|English) · ~u', '', get_the_title($post)), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'href' => luxureat_static_url($route),
            'date' => '',
            'text' => $quick ? '' : html_entity_decode(wp_strip_all_tags(preg_replace('~>~', '> ', $post->post_content), true), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        );
    }
    if (function_exists('luxureat_category_slugs') && empty($request['knowledge'])) {
        foreach (luxureat_static_seo_catalog(false) as $route=>$meta) {
            if (!isset($meta['group']) || $meta['lang'] !== $lang || !$meta['indexable'] || !luxureat_content_route_available($route)) continue;
            $fields = luxureat_route_seo_text($route);
            $items[] = array('type'=>'page','title'=>$meta['label'],'href'=>luxureat_static_url($route),
                'summary'=>$fields['description'],'date'=>'','text'=>$quick ? '' : $fields['description']);
        }
    }
    return luxureat_index_response($items, $request);
}

function luxureat_content_catalog($request) {
    $lang = $request['lang']; $kind = $request['kind'];
    if (!in_array($lang, array('zh', 'en'), true) || !in_array($kind, array('products', 'journal', 'events'), true)) {
        $response = new WP_REST_Response(array('code'=>'luxureat_catalog_unavailable'), 404);
    } else {
        if ($kind === 'products') $data = luxureat_product_data($lang);
        elseif ($kind === 'events') $data = luxureat_event_data($lang);
        else $data = array('articles'=>(object) array_merge((array) luxureat_story_data($lang)['articles'], (array) luxureat_recipe_data($lang)['articles']));
        $response = new WP_REST_Response($data);
    }
    $response->header('Cache-Control', 'no-store');
    return $response;
}

function luxureat_register_content_routes() {
    register_rest_route('luxureat/v1', '/catalog/(?P<lang>zh|en)/(?P<kind>products|journal|events)', array(
        'methods'=>'GET', 'permission_callback'=>'__return_true', 'callback'=>'luxureat_content_catalog',
    ));
    register_rest_route('luxureat/v1', '/recipes/(?P<lang>zh|en)', array(
        'methods' => 'GET', 'permission_callback' => '__return_true',
        'callback' => function ($request) {
            $response = new WP_REST_Response(luxureat_recipe_data($request['lang']));
            $response->header('Cache-Control', 'no-store');
            return $response;
        },
    ));
    register_rest_route('luxureat/v1', '/academy/(?P<lang>zh|en)', array(
        'methods' => 'GET', 'permission_callback' => '__return_true',
        'callback' => function ($request) {
            return luxureat_index_response(luxureat_academy_data($request['lang']), $request);
        },
    ));
    register_rest_route('luxureat/v1', '/search/(?P<lang>zh|en)', array(
        'methods' => 'GET',
        'callback' => 'luxureat_content_search',
        'permission_callback' => '__return_true',
    ));
    register_rest_route('luxureat/v1', '/content/(?P<kind>blog|recipe|news|product|gallery|event|story)/(?P<lang>zh|en)/(?P<source>[a-z0-9-]+)', array(
        'methods' => 'GET',
        'callback' => 'luxureat_content_body',
        'permission_callback' => '__return_true',
    ));
}
add_action('rest_api_init', 'luxureat_register_content_routes');
