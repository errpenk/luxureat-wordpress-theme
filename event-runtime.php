<?php
defined('ABSPATH') || exit;

function luxureat_event_media_roles() {
    return array('image' => 'image', 'cardImage' => 'image', 'brandCardImage' => 'image', 'previewImage' => 'image', 'poster' => 'image', 'displayPoster' => 'image', 'thumbnail' => 'image', 'calendar' => 'text/calendar');
}

function luxureat_event_content($content, $raw) {
    if (!class_exists('DOMDocument') || strpos($content, '<blockquote') === false) return $content;
    $document = new DOMDocument(); $previous = libxml_use_internal_errors(true);
    try { $loaded = $document->loadHTML('<?xml encoding="UTF-8">' . $raw, LIBXML_NONET); }
    finally { libxml_clear_errors(); libxml_use_internal_errors($previous); }
    if (!$loaded) return $content;
    $quotes = $document->getElementsByTagName('blockquote');
    $pattern = '~(<blockquote\b[^>]*>)(.*?)(</blockquote>)~s';
    if (preg_match_all($pattern, $content) !== $quotes->length) return $content;
    $index = 0;
    return preg_replace_callback($pattern, function ($match) use ($quotes, &$index) {
        $raw_quote = $quotes->item($index++);
        // wpautop adds this wrapper; retain paragraphs that the author actually stored.
        if (!$raw_quote->getElementsByTagName('p')->length && preg_match('~^\s*<p>(.*?)</p>\s*$~s', $match[2], $inner) && preg_match_all('~<p(?:\s|>)~', $match[2]) === 1) return $match[1] . $inner[1] . $match[3];
        return $match[0];
    }, $content);
}

function luxureat_event_record($post) {
    if (!$post || $post->post_status !== 'publish' || $post->post_password !== '') return new WP_Error('luxureat_event_missing', 'Event unavailable.', array('status' => 404));
    $data = json_decode(get_post_meta($post->ID, '_luxureat_event_data', true), true);
    $lang = get_post_meta($post->ID, '_luxureat_lang', true);
    $source = get_post_meta($post->ID, '_luxureat_source_id', true);
    if (!is_array($data) || !in_array($lang, array('en', 'zh'), true) || !is_array($data[$lang] ?? null) || ($data['id'] ?? '') !== $source || !preg_match('/^[a-z0-9-]+$/', $source)) return new WP_Error('luxureat_event_missing', 'Event identity unavailable.', array('status' => 404));
    if (!isset($data['order'], $data['mediaAttachmentIds'])) return new WP_Error('luxureat_event_missing', 'Event presentation unavailable.', array('status' => 404));
    $cover = $data['brandCardImage'] ?? $data['cardImage'] ?? $data['image'] ?? $data['poster'] ?? '';
    $featured_roles = $data['featuredRoles'] ?? array_keys(array_filter(array_intersect_key($data, luxureat_event_media_roles()), function ($url) use ($cover) { return $url === $cover; }));
    $featured = luxureat_origin_upload_images(get_the_post_thumbnail_url($post->ID, 'full') ?: '');
    foreach (luxureat_event_media_roles() as $key => $type) {
        if (in_array($key, $featured_roles, true)) { $data[$key] = $featured; continue; }
        if (!isset($data[$key])) continue;
        $url = luxureat_product_attachment_url($data['mediaAttachmentIds'][$key] ?? 0, $type);
        if (is_wp_error($url)) return $url;
        $data[$key] = $url;
    }
    $data['cardImageHtml'] = '';
    foreach (array('brandCardImage', 'cardImage', 'image') as $role) {
        if (empty($data[$role])) continue;
        $id = in_array($role, $featured_roles, true) ? get_post_thumbnail_id($post->ID) : ($data['mediaAttachmentIds'][$role] ?? 0);
        $data['cardImageHtml'] = luxureat_origin_upload_images(wp_get_attachment_image($id, 'medium_large', false, array('alt'=>'', 'loading'=>'lazy', 'decoding'=>'async', 'draggable'=>'false', 'sizes'=>'auto, (max-width: 760px) calc(100vw - 36px), 600px')) ?: '');
        break;
    }
    $copy = $data[$lang];
    $title = html_entity_decode(get_the_title($post), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if (!($copy['independentTitle'] ?? (($copy['title'] ?? '') !== ($copy['articleTitle'] ?? '')))) $copy['title'] = $title;
    $copy['articleTitle'] = $title;
    $copy['intro'] = html_entity_decode(get_the_excerpt($post), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    // Native body supplies sections, quote, video and caption only when opened.
    unset($copy['sections'], $copy['quote']);
    unset($data['en'], $data['zh'], $data['video'], $data['videoPoster'], $data['videoSource']);
    $data[$lang] = $copy;
    return $data;
}

function luxureat_event_data($lang) {
    $rows = array();
    foreach (luxureat_cms_posts('event') as $post) {
        if (get_post_meta($post->ID, '_luxureat_lang', true) !== $lang) continue;
        $data = luxureat_event_record($post);
        if (is_wp_error($data)) continue;
        $rows[] = $data;
    }
    usort($rows, function ($a, $b) { return ((int) $a['order'] <=> (int) $b['order']) ?: strcmp($a['id'], $b['id']); });
    return array('events' => $rows);
}
