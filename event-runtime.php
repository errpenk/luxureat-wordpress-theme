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
    // The full slide and the strip may share an attachment or have separate art.
    // Always derive candidates from the slide's current WordPress source.
    $poster_role = !empty($data['displayPoster']) ? 'displayPoster' : 'poster';
    $poster_id = in_array($poster_role, $featured_roles, true) ? get_post_thumbnail_id($post->ID) : ($data['mediaAttachmentIds'][$poster_role] ?? 0);
    $data['displayPosterSrcset'] = $poster_id && !empty($data[$poster_role])
        ? luxureat_origin_upload_images(wp_get_attachment_image_srcset($poster_id, 'full') ?: '') : '';
    $data['displayPosterMobile'] = $poster_id && !empty($data[$poster_role])
        ? luxureat_origin_upload_images(wp_get_attachment_image_url($poster_id, 'medium_large') ?: '') : '';
    $data['cardImageHtml'] = '';
    $data['cardImageMobile'] = '';
    foreach (array('brandCardImage', 'cardImage', 'image') as $role) {
        if (empty($data[$role])) continue;
        $id = in_array($role, $featured_roles, true) ? get_post_thumbnail_id($post->ID) : ($data['mediaAttachmentIds'][$role] ?? 0);
        $data['imageAlt'] = (string) get_post_meta($id, '_wp_attachment_image_alt', true);
        $data['cardImageMobile'] = luxureat_origin_upload_images(wp_get_attachment_image_url($id, 'medium_large') ?: '');
        $data['cardImageHtml'] = luxureat_origin_upload_images(wp_get_attachment_image($id, 'medium_large', false, array('alt'=>get_post_meta($id, '_wp_attachment_image_alt', true) ?: get_the_title($post), 'loading'=>'lazy', 'decoding'=>'async', 'draggable'=>'false', 'sizes'=>'auto, (max-width: 760px) calc(100vw - 36px), 600px')) ?: '');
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

function luxureat_home_active_events($events, $today) {
    $active = array_filter($events, function ($event) use ($today) {
        return !empty($event['endDate']) && $event['endDate'] >= $today;
    });
    usort($active, function ($a, $b) {
        return strcmp($a['startDate'], $b['startDate']) ?: strcmp($a['endDate'], $b['endDate']) ?: strcmp($a['id'], $b['id']);
    });
    return $active;
}

function luxureat_home_exhibition_strip($content, $lang) {
    // Replace only empty, published page slots. The featured exhibition sits
    // below the strip in the initial document, before deferred scripts run.
    $strip = '(<section\b[^>]*\bdata-recent-exhibition-strip\b[^>]*>)\s*(</section>)';
    $feature = '(<section\b[^>]*\bdata-latest-event\b[^>]*>)\s*</section>';
    if (!preg_match('~' . $strip . '~i', $content) && !preg_match('~' . $feature . '~i', $content)) return $content;
    $events = array_filter(luxureat_event_data($lang)['events'], function ($event) use ($lang) {
        return !empty($event[$lang]['title']) && !empty($event['startDate']);
    });
    $content = preg_replace('~' . $feature . '\s*' . $strip . '~i', '$2$3$1</section>', $content, 1);
    $content = preg_replace_callback('~' . $feature . '~i', function ($match) use ($lang, $events) {
        $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Shanghai')))->format('Y-m-d');
        $active = luxureat_home_active_events($events, $today);
        if (!$active) return substr($match[1], 0, -1) . ' hidden></section>';
        ob_start();
        include __DIR__ . '/home-events.php';
        return $match[1] . ob_get_clean() . '</section>';
    }, $content, 1);
    return preg_replace_callback('~' . $strip . '~i', function ($match) use ($lang, $events) {
        usort($events, function ($a, $b) { return strcmp($b['startDate'], $a['startDate']) ?: strcmp($a['id'], $b['id']); });
        if (!$events) return substr($match[1], 0, -1) . ' hidden>' . $match[2];
        $cards = '';
        foreach ($events as $index => $event) {
            $copy = $event[$lang];
            // A saved but blank override still uses the current article title.
            $card_title = trim($copy['cardTitle'] ?? '');
            if ($card_title === '') $card_title = trim($copy['articleTitle'] ?? '');
            if ($card_title === '') $card_title = $copy['title'];
            $image = $event['cardImageHtml'];
            $loading = $index < 3 ? 'eager' : 'lazy';
            $priority = $index === 0 ? 'auto' : 'low';
            $sizes = ($loading === 'lazy' ? 'auto, ' : '') . '(max-width: 600px) 240px, 300px';
            if ($image) {
                $image = preg_replace('/\bsizes="[^"]*"/', 'sizes="' . $sizes . '"', $image);
                $image = str_replace('loading="lazy"', 'loading="' . $loading . '" fetchpriority="' . $priority . '"', $image);
            } else {
                $src = $event['brandCardImage'] ?? $event['cardImage'] ?? $event['image'] ?? '';
                if ($src !== '') $image = '<img loading="' . $loading . '" fetchpriority="' . $priority . '" decoding="async" draggable="false" src="' . esc_url($src) . '" alt="' . esc_attr($card_title) . '">';
            }
            $href = luxureat_static_url($lang === 'zh' ? 'zh/brand' : 'en/brand') . '#event-' . rawurlencode($event['id']);
            $cards .= '<a class="lux-home-exhibition-card" draggable="false" href="' . esc_url($href) . '">' . $image . '<span><strong>' . esc_html($card_title) . '</strong><time datetime="' . esc_attr($event['startDate']) . '">' . esc_html($copy['date'] ?? $copy['dateIso'] ?? $event['startDate']) . '</time></span></a>';
        }
        return $match[1] . '<div class="lux-home-exhibitions-track"><div class="lux-home-exhibitions-set" data-marquee-set>' . $cards . '</div></div>' . $match[2];
    }, $content);
}
