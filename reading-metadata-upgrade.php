<?php
defined('ABSPATH') || exit;

// Each fingerprint covers a reviewed URL, current name and replacement headline.
// All published words come from the site's own editable GEO configuration.
function luxureat_upgrade_news_reader_name($id, $fingerprint) {
    $post = get_post($id);
    if (!$post || $post->post_status !== 'publish' || $post->post_password !== '' || get_post_meta($id, '_luxureat_kind', true) !== 'news') return;
    $before = get_post_meta($id, 'baiduseo_geo_post', true);
    if (!is_array($before) || ($before['activeSchemaMode'] ?? '') !== 'custom') return;
    $schema = json_decode($before['form']['customSchemaJson'] ?? '');
    if (!is_object($schema)) return;
    $url = luxureat_static_url(get_post_meta($id, '_luxureat_route', true));
    foreach ($schema->{'@graph'} ?? array($schema) as $node) {
        if (($node->{'@type'} ?? '') !== 'NewsArticle' || ($node->url ?? '') !== $url || !is_string($node->name ?? null) || !is_string($node->headline ?? null)) continue;
        if (!hash_equals($fingerprint, hash('sha256', $url . "\n" . $node->name . "\n" . $node->headline))) continue;
        $node->name = $node->headline;
        $after = $before;
        $after['form']['customSchemaJson'] = wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($after['form']['customSchemaJson'] !== false) update_post_meta($id, 'baiduseo_geo_post', wp_slash($after), $before);
        return;
    }
}

function luxureat_upgrade_product_reader_links() {
    $destinations = array();
    foreach (luxureat_cms_posts('product') as $post) {
        if ($post->post_status !== 'publish' || $post->post_password !== '') continue;
        $id = $post->ID;
        $lang = get_post_meta($id, '_luxureat_lang', true);
        $before = get_post_meta($id, '_luxureat_product_data', true);
        if (!is_string($before)) continue;
        // Object decoding preserves empty objects and arrays in unrelated product fields.
        $data = json_decode($before);
        $changed = false;
        foreach ($data->relatedContent->links ?? array() as $index => $link) {
            if (!is_array($link) || !is_string($link[1] ?? null)) continue;
            $href = $link[1];
            $destination = $destinations[$lang][$href] ??= luxureat_product_guide_href($href, $lang);
            if ($destination === $href) continue;
            $data->relatedContent->links[$index][1] = wp_make_link_relative($destination);
            $changed = true;
        }
        if (!$changed) continue;
        $after = wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($after !== false) update_post_meta($id, '_luxureat_product_data', wp_slash($after), $before);
    }
}

function luxureat_apply_reviewed_reading_metadata() {
    if (get_option('luxureat_reading_metadata_upgraded_v1')) return;
    // Leave a retry queued if a worker stops midway. Each write compares its original value.
    if (!wp_next_scheduled('luxureat_upgrade_reading_metadata')) wp_schedule_single_event(time() + 900, 'luxureat_upgrade_reading_metadata');
    foreach (array(
        21625 => '8c6160ba76f55d462fc54b8004d907bcde99094c9e699df06ff3fdbec1211bb5',
        21588 => '5d93ecb091ade256f0f36baf1e982ec393b3fad4ba790b353618a108bc90466e',
        21552 => 'e0393ee67ee7d247e72126a6cf214f4e6cd78136c40e818e4964f82d44a1385c',
        21617 => 'e20cbaee6d0b1da0cba1716ddc3f9925e4991eb6d311d3b450ee8fb5fdbab8e3',
    ) as $id => $fingerprint) luxureat_upgrade_news_reader_name($id, $fingerprint);
    luxureat_upgrade_product_reader_links();
    update_option('luxureat_reading_metadata_upgraded_v1', 1, false);
    wp_clear_scheduled_hook('luxureat_upgrade_reading_metadata');
}
add_action('luxureat_upgrade_reading_metadata', 'luxureat_apply_reviewed_reading_metadata');
