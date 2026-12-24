<?php
defined('ABSPATH') || exit;

// Synced patterns imported through Appearance > Patterns have no private role
// meta. Treat the two editor names as identities, never as front-end copy.
function luxureat_purchase_pattern($lang, $public = true) {
    if (!in_array($lang, array('zh', 'en'), true)) return null;
    $matches = get_posts(array(
        'post_type' => 'wp_block', 'title' => 'LuxurEat Purchase Guide ' . strtoupper($lang),
        'post_status' => array_keys(get_post_stati()), 'numberposts' => 2,
        'update_post_term_cache' => false, 'update_post_meta_cache' => false,
    ));
    if (count($matches) !== 1) return null;
    $block = $matches[0];
    if (strpos($block->post_content, '<?') !== false ||
        ($public && ($block->post_status !== 'publish' || $block->post_password !== ''))) return null;
    return $block;
}

function luxureat_purchase_text($html) {
    return trim(html_entity_decode(wp_strip_all_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

// A flavor paragraph starts a group. The following item paragraphs point at
// native product posts, so reordering or removing one in the editor is enough.
function luxureat_purchase_fields($content) {
    $fields = array('groups' => array(), 'media' => array());
    $group = -1;
    foreach (parse_blocks($content) as $block) {
        $attrs = $block['attrs'] ?? array();
        if (!is_string($attrs['className'] ?? null)) continue;
        if (!preg_match('/(?:^|\s)guide-(title|intro|photo|logo|partner|flavor|item-[1-9][0-9]*)(?:\s|$)/', $attrs['className'] ?? '', $m)) continue;
        $role = $m[1];
        if ($block['blockName'] === 'core/image' && in_array($role, array('photo', 'logo', 'partner'), true)) {
            $tags = new WP_HTML_Tag_Processor($block['innerHTML']);
            if (!$tags->next_tag('img')) continue;
            if (!is_int($attrs['id'] ?? null) || $attrs['id'] < 1) continue;
            $fields['media'][$role] = array('id' => $attrs['id'], 'alt' => (string) $tags->get_attribute('alt'));
        }
        if ($block['blockName'] !== 'core/paragraph') continue;
        $text = luxureat_purchase_text($block['innerHTML']);
        if ($role === 'title' || $role === 'intro') $fields[$role] = $text;
        if ($role === 'flavor') $fields['groups'][++$group] = array('label' => $text, 'items' => array());
        if (strpos($role, 'item-') === 0 && $group >= 0 && $text !== '') {
            $fields['groups'][$group]['items'][(int) substr($role, 5)] = $text;
        }
    }
    return $fields;
}

function luxureat_purchase_image($id, $size) {
    if (!$id || is_wp_error(luxureat_product_attachment_url($id, 'image'))) return '';
    $url = wp_get_attachment_image_url($id, $size);
    return $url ? luxureat_origin_upload_images($url) : '';
}

function luxureat_purchase_guide($lang) {
    $block = luxureat_purchase_pattern($lang);
    if (!$block) return null;
    $fields = luxureat_purchase_fields($block->post_content);
    if (empty($fields['title']) || empty($fields['intro']) || empty($fields['groups'])) return null;
    $guide = array('lang' => $lang, 'title' => $fields['title'], 'intro' => $fields['intro'], 'groups' => array());
    $catalog = luxureat_static_seo_catalog(false);
    foreach (array('contact', 'cooperation') as $route) {
        $key = $lang . '/' . $route;
        if (luxureat_content_route_available($key)) $guide[$route] = luxureat_static_url($key);
    }

    // Batch the thumbnails with the three pattern images. Product metadata
    // and visibility are read from the same request index as product routes.
    $images = array_column($fields['media'], 'id');
    $products = array();
    foreach ($fields['groups'] as $group) foreach ($group['items'] as $id => $description) {
        $route = get_post_meta($id, '_luxureat_route', true);
        if (!is_string($route) || $route === '') continue;
        $meta = $catalog[$route] ?? null;
        if (!$meta || $meta['cms_kind'] !== 'product' || $meta['lang'] !== $lang || (int) $meta['native_id'] !== $id) continue;
        $post = get_post($id);
        if (!$post || $post->post_status !== 'publish' || $post->post_password !== '' || !luxureat_content_route_available($route)) continue;
        $image = (int) get_post_thumbnail_id($post);
        $title = luxureat_purchase_text(get_the_title($post));
        if (!$image || $title === '') continue;
        $images[] = $image;
        $products[$id] = array('title' => $title, 'brand' => (string) ($meta['brand'] ?? ''),
            'slug' => basename($route), 'url' => luxureat_static_url($route), 'thumbnail' => $image);
    }
    if ($images) _prime_post_caches(array_unique($images), false, true);
    foreach (array('photo', 'logo', 'partner') as $role) {
        $image = $fields['media'][$role] ?? null;
        if (!$image) return null;
        $src = luxureat_purchase_image($image['id'], $role === 'photo' ? 'full' : 'medium');
        if (!$src) return null;
        $guide[$role] = array('src' => $src, 'alt' => $image['alt']);
        if ($role === 'photo') {
            $mobile = luxureat_origin_upload_images(wp_get_attachment_image_url($image['id'], 'medium_large') ?: '');
            if ($mobile && $mobile !== $src) $guide[$role]['mobile'] = $mobile;
        }
    }
    foreach ($fields['groups'] as $group) {
        $items = array();
        foreach ($group['items'] as $id => $description) {
            if (!isset($products[$id])) continue;
            $item = $products[$id];
            $item['image'] = luxureat_purchase_image($item['thumbnail'], 'medium');
            if (!$item['image']) continue;
            unset($item['thumbnail']);
            $items[] = $item + array('description' => $description);
        }
        if ($group['label'] !== '' && $items) $guide['groups'][] = array('label' => $group['label'], 'items' => $items);
    }
    if (!$guide['groups']) return null;
    $guide['style'] = get_template_directory_uri() . '/assets/css/purchase-guide.css?v=' . luxureat_asset_version(__DIR__ . '/assets/css/purchase-guide.css');
    return $guide;
}

// These shared patterns are embedded across routes. A pattern edit must
// invalidate cached pages, including when its title or status changes.
function luxureat_purchase_pattern_changed($id, $post, $before = null) {
    if ($post->post_type !== 'wp_block') return;
    $roles = array('LuxurEat Purchase Guide ZH', 'LuxurEat Purchase Guide EN');
    if (!in_array($post->post_title, $roles, true) && !in_array($before->post_title ?? '', $roles, true)) return;
    if (function_exists('wp_cache_clear_cache')) wp_cache_clear_cache();
}
add_action('post_updated', 'luxureat_purchase_pattern_changed', 10, 3);
