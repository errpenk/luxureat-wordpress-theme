<?php
defined('ABSPATH') || exit;

function luxureat_story_record($post) {
    if (!$post || $post->post_status !== 'publish' || $post->post_password !== '') return new WP_Error('luxureat_story_missing', 'Story unavailable.', array('status' => 404));
    $data = json_decode(get_post_meta($post->ID, '_luxureat_story_data', true), true);
    $lang = get_post_meta($post->ID, '_luxureat_lang', true); $source = get_post_meta($post->ID, '_luxureat_source_id', true);
    if (!is_array($data) || !in_array($lang, array('en', 'zh'), true) || !preg_match('/^' . $lang . '-[a-z0-9-]+$/', $source) || ($data['id'] ?? '') !== $source || !isset($data['order'])) return new WP_Error('luxureat_story_missing', 'Story identity unavailable.', array('status' => 404));
    $record = array_intersect_key($data, array_flip(array('eyebrow', 'meta', 'archive', 'archiveGroup', 'coverPosition', 'cardPosition', 'cardEyebrow', 'cardTitle', 'cardText', 'tocLabels', 'related', 'order')));
    if (isset($data['cardImage'])) {
        $url = luxureat_product_attachment_url($data['cardImageId'] ?? 0, 'image');
        if (is_wp_error($url)) return $url;
        $record['cardImage'] = $url;
        $record['cardImageAlt'] = (string) get_post_meta($data['cardImageId'], '_wp_attachment_image_alt', true);
    }
    $image_attributes = array('loading' => 'lazy', 'decoding' => 'async', 'sizes' => 'auto, (max-width: 760px) calc(95vw - 48px), 680px');
    $image_attributes['alt'] = get_post_meta(get_post_thumbnail_id($post->ID), '_wp_attachment_image_alt', true) ?: html_entity_decode($post->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if (!empty($record['coverPosition'])) $image_attributes['style'] = 'object-position: ' . $record['coverPosition'];
    $record['imageAlt'] = $image_attributes['alt'];
    $record['imageHtml'] = luxureat_origin_upload_images(wp_get_attachment_image(get_post_thumbnail_id($post->ID), 'full', false, $image_attributes) ?: '');
    return array_merge($record, array('type' => 'story', 'source' => $source, 'lang' => $lang,
        'title' => html_entity_decode($post->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        'intro' => html_entity_decode($post->post_excerpt, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        'image' => luxureat_origin_upload_images(get_the_post_thumbnail_url($post->ID, 'full') ?: ''),
    ));
}

function luxureat_story_body_slots($content) {
    $result = array('opening' => array(), 'sections' => array(), 'sectionMedia' => array(), 'quote' => '', 'quoteHtml' => '');
    if (trim($content) === '') return $result;
    if (!class_exists('DOMDocument')) return new WP_Error('luxureat_story_parser', 'Story content unavailable.');
    $document = new DOMDocument(); $previous = libxml_use_internal_errors(true);
    try { $loaded = $document->loadHTML('<?xml encoding="UTF-8">' . $content, LIBXML_NONET); }
    finally { libxml_clear_errors(); libxml_use_internal_errors($previous); }
    if (!$loaded) return new WP_Error('luxureat_story_parser', 'Story content unavailable.');
    $body = $document->getElementsByTagName('body')->item(0); if (!$body) return $result;
    $inner = function ($node) use ($document) { $html = ''; foreach ($node->childNodes as $child) $html .= $document->saveHTML($child); return $html; };
    $section = -1;
    foreach ($body->childNodes as $node) {
        if ($node->nodeType !== XML_ELEMENT_NODE && trim($node->textContent) === '') continue;
        if (in_array($node->nodeName, array('h2', 'h3'), true)) {
            $section++; $result['sections'][] = array(trim($node->textContent), array(), $inner($node)); $result['sectionMedia'][] = array(); continue;
        }
        $next = $node->nextSibling;
        while ($next && $next->nodeType !== XML_ELEMENT_NODE && trim($next->textContent) === '') $next = $next->nextSibling;
        if ($node->nodeName === 'blockquote' && !$next) {
            $result['quote'] = trim($node->textContent); $result['quoteHtml'] = $inner($node); continue;
        }
        // Only plain image figures enter the existing zoom gallery; authored captions stay in prose.
        if ($section >= 0 && $node->nodeName === 'figure' && $node->getElementsByTagName('img')->length === 1 && $node->getElementsByTagName('*')->length === 1 && trim($node->textContent) === '') {
            $image = $node->getElementsByTagName('img')->item(0);
            $result['sectionMedia'][$section][] = array('src' => $image->getAttribute('src'), 'alt' => $image->getAttribute('alt'), 'imageHtml' => $document->saveHTML($image)); continue;
        }
        $item = array('type' => 'html', 'html' => $document->saveHTML($node), 'text' => $node->textContent);
        if ($section < 0) $result['opening'][] = $item;
        else $result['sections'][$section][1][] = $item;
    }
    return $result;
}

function luxureat_story_article($post) {
    $record = luxureat_story_record($post); if (is_wp_error($record)) return $record;
    $content = luxureat_event_content(luxureat_origin_upload_images(apply_filters('the_content', $post->post_content)), $post->post_content);
    $slots = luxureat_story_body_slots($content); if (is_wp_error($slots)) return $slots;
    if (preg_match('/^(?:zh|en)-about$/', $record['source'])) {
        $data = json_decode(get_post_meta($post->ID, '_luxureat_story_data', true), true);
        $about = $data['aboutPresentation'] ?? null;
        if (!is_array($about)) return new WP_Error('luxureat_story_missing', 'About presentation unavailable.', array('status' => 404));
        $url = luxureat_product_attachment_url($about['divider']['attachmentId'] ?? 0, 'image');
        if (is_wp_error($url)) return $url;
        $about['divider']['imageHtml'] = luxureat_origin_upload_images(wp_get_attachment_image($about['divider']['attachmentId'], 'full', false, array('alt' => get_post_meta($about['divider']['attachmentId'], '_wp_attachment_image_alt', true) ?: ($about['divider']['alt'] ?? ''), 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => 'auto, (max-width: 760px) calc(95vw - 48px), 1200px')) ?: '');
        $about['divider']['src'] = $url; $record['aboutPresentation'] = $about;
    }
    return array_merge($record, $slots);
}

function luxureat_story_data($lang) {
    $articles = array();
    foreach (luxureat_cms_posts('story') as $post) {
        if (get_post_meta($post->ID, '_luxureat_lang', true) !== $lang) continue;
        $record = luxureat_story_record($post); if (is_wp_error($record)) continue;
        $articles[$record['source']] = $record;
    }
    uasort($articles, function ($a, $b) { return ($a['order'] <=> $b['order']) ?: strcmp($a['source'], $b['source']); });
    return array('articles' => (object) $articles);
}

function luxureat_story_card_images($content, $lang) {
    if (strpos($content, 'lux-journal-season-card') === false) return $content;
    return preg_replace_callback('~<article\b[^>]*>.*?</article\s*>~is', function ($match) use ($lang) {
        $tags = new WP_HTML_Tag_Processor($match[0]);
        if (!$tags->next_tag('ARTICLE') || !in_array('lux-journal-season-card', preg_split('/\s+/', (string) $tags->get_attribute('class')), true)) return $match[0];
        $id = '';
        while ($tags->next_tag()) {
            $id = $tags->get_attribute('data-reader-open');
            if (is_string($id) && $id !== '') break;
        }
        if (!$id) return $match[0];
        $story = luxureat_story_record(luxureat_cms_post($id, $lang, 'story'));
        if (is_wp_error($story)) return '';
        $source = $story['image'];
        $tags = new WP_HTML_Tag_Processor($match[0]);
        if (!$tags->next_tag('IMG')) return $match[0];
        // Resolve before paint; later WordPress image sizing supplies candidates for this cover.
        $same_image = $source !== '' && $tags->get_attribute('src') === $source;
        if (!$same_image) {
            $tags->remove_attribute('data-lux-page-alt');
            foreach (array('srcset', 'sizes', 'width', 'height') as $attribute) $tags->remove_attribute($attribute);
        }
        foreach (array('data-lux-src', 'data-lux-mobile-src') as $attribute) $tags->remove_attribute($attribute);
        $tags->set_attribute('src', $source);
        // A page may describe its own copy of this image in the page language.
        if ($tags->get_attribute('data-lux-page-alt') !== '1' || trim((string) $tags->get_attribute('alt')) === '') {
            $tags->set_attribute('alt', $story['imageAlt'] ?: $story['title']);
        }
        $tags->set_attribute('style', 'object-position: ' . ($story['cardPosition'] ?? 'center'));
        if ($source === '') $tags->set_attribute('hidden', true);
        else $tags->remove_attribute('hidden');
        return preg_replace_callback('~(<h[1-6]\b[^>]*>).*?(</h[1-6]\s*>)~is', function ($heading) use ($story) {
            return $heading[1] . esc_html($story['title']) . $heading[2];
        }, $tags->get_updated_html(), 1);
    }, $content);
}

function luxureat_about_story_section($content, $lang) {
    if (!in_array($lang, array('zh', 'en'), true)) return $content;
    return preg_replace_callback('~(<section\b[^>]*\bdata-about-story\b[^>]*>)\s*</section>~i', function ($match) use ($lang) {
        $source = $lang . '-about';
        $story = luxureat_story_article(luxureat_cms_post($source, $lang, 'story'));
        if (is_wp_error($story) || $story['source'] !== $source || $story['lang'] !== $lang) {
            // Keep the empty slot for the existing REST retry and error state.
            return $match[0];
        }
        ob_start();
        include __DIR__ . '/about-story.php';
        return $match[1] . ob_get_clean() . '</section>';
    }, $content, 1);
}
