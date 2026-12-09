<?php
defined('ABSPATH') || exit;

function luxureat_recipe_record($post) {
    if (!$post || $post->post_status !== 'publish' || $post->post_password !== '') return new WP_Error('luxureat_recipe_missing', 'Recipe unavailable.', array('status' => 404));
    $data = json_decode(get_post_meta($post->ID, '_luxureat_recipe_data', true), true);
    if (!is_array($data)) return new WP_Error('luxureat_recipe_missing', 'Recipe presentation unavailable.', array('status' => 404));
    $lang = get_post_meta($post->ID, '_luxureat_lang', true);
    $source = get_post_meta($post->ID, '_luxureat_source_id', true);
    if (!in_array($lang, array('en', 'zh'), true) || !preg_match('/^' . $lang . '-recipe-[a-z0-9-]+$/', $source)) return new WP_Error('luxureat_recipe_missing', 'Recipe identity unavailable.', array('status' => 404));
    if (isset($data['video'])) {
        $url = luxureat_product_attachment_url($data['video']['attachmentId'] ?? 0, 'video');
        if (is_wp_error($url)) return $url;
        $data['video']['src'] = $url;
        $data['video']['mime'] = get_post_mime_type((int) $data['video']['attachmentId']);
        if (!empty($data['video']['posterAttachmentId'])) {
            $poster = luxureat_product_attachment_url($data['video']['posterAttachmentId'], 'image');
            if (is_wp_error($poster)) return $poster;
            $data['video']['poster'] = $poster;
        }
    }
    $data['extraVideos'] = array(); $data['extraVideoMimes'] = array();
    foreach ($data['extraVideoIds'] ?? array() as $index => $id) {
        $ratio = $data['extraVideoRatios'][$index] ?? null;
        if (!is_numeric($ratio) || !is_finite((float) $ratio) || (float) $ratio <= 0) return new WP_Error('luxureat_recipe_media', 'Recipe video ratio unavailable.');
        $url = luxureat_product_attachment_url($id, 'video');
        if (is_wp_error($url)) return $url;
        $data['extraVideos'][] = $url;
        $data['extraVideoMimes'][] = get_post_mime_type((int) $id);
        $data['extraVideoRatios'][$index] = (float) $ratio;
    }
    return array_merge($data, array('type' => 'recipe', 'lang' => $lang, 'source' => $source,
        'title' => html_entity_decode(get_the_title($post), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        'intro' => html_entity_decode(get_the_excerpt($post), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        'image' => luxureat_origin_upload_images(get_the_post_thumbnail_url($post->ID, 'full') ?: ''),
    ));
}

function luxureat_recipe_related_html($html) {
    if (!preg_match('~(?:相关食谱|Related recipes|More recipes)~iu', $html) || !class_exists('DOMDocument')) return $html;
    $document = new DOMDocument(); $previous = libxml_use_internal_errors(true);
    try { $loaded = $document->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET); }
    finally { libxml_clear_errors(); libxml_use_internal_errors($previous); }
    $body = $document->getElementsByTagName('body')->item(0);
    if (!$loaded || !$body) return $html;
    foreach (iterator_to_array((new DOMXPath($document))->query('//h2|//h3|//h4')) as $heading) {
        if (!preg_match('~^(?:相关食谱|Related recipes|More recipes)$~iu', trim($heading->textContent)) ||
            in_array('lux-recipe-related', preg_split('/\s+/', $heading->parentNode->getAttribute('class')), true)) continue;
        $group = $document->createElement('section');
        $group->setAttribute('class', 'lux-recipe-related');
        $heading->parentNode->insertBefore($group, $heading);
        $group->appendChild($heading);
        while ($next = $group->nextSibling) {
            if ($next->nodeName !== 'p' && !($next->nodeType === XML_TEXT_NODE && trim($next->textContent) === '')) break;
            $group->appendChild($next);
        }
    }
    $result = ''; foreach ($body->childNodes as $node) $result .= $document->saveHTML($node);
    return $result;
}

function luxureat_recipe_body_slots($content, $summary, $title = '', $index_only = false) {
    $result = array('time' => '', 'difficulty' => '', 'servings' => '', 'ingredients' => array(), 'steps' => array(), 'nutrition' => array(), 'extraHtml' => '');
    if (trim($content) === '') return $result;
    if (!class_exists('DOMDocument')) return new WP_Error('luxureat_recipe_parser', 'Recipe content unavailable.');
    $document = new DOMDocument(); $previous = libxml_use_internal_errors(true);
    try { $loaded = $document->loadHTML('<?xml encoding="UTF-8">' . $content, LIBXML_NONET); }
    finally { libxml_clear_errors(); libxml_use_internal_errors($previous); }
    if (!$loaded) return new WP_Error('luxureat_recipe_parser', 'Recipe content unavailable.');
    $body = $document->getElementsByTagName('body')->item(0);
    if (!$body) return $result;
    $inner = function ($node) use ($document) { $html = ''; foreach ($node->childNodes as $child) $html .= $document->saveHTML($child); return $html; };
    // Bind lists to their native section headings so new intro lists stay authored prose.
    $slot_for = function ($node) {
        $patterns = array('ul' => array('ingredients', '~(?:\bingredients\b|食材|配料)~iu'), 'ol' => array('steps', '~(?:\bmethod\b|\bpreparation\b|步骤|准备|制作)~iu'), 'dl' => array('nutrition', '~(?:nutrition|营养)~iu'));
        if (!isset($patterns[$node->nodeName])) return null;
        $heading = $node->previousSibling;
        while ($heading && $heading->nodeType !== XML_ELEMENT_NODE) $heading = $heading->previousSibling;
        return $heading && in_array($heading->nodeName, array('h2', 'h3', 'h4'), true) && preg_match($patterns[$node->nodeName][1], $heading->textContent) ? $patterns[$node->nodeName][0] : null;
    };
    $seen = array(); $first = true;
    foreach ($body->childNodes as $node) {
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            if (!$index_only && $node->nodeType === XML_TEXT_NODE && trim($node->textContent) !== '') $result['extraHtml'] .= $document->saveHTML($node);
            continue;
        }
        if ($first && $node->nodeName === 'p') {
            $opening = trim($node->textContent);
            $prefix = preg_quote(trim($title), '~');
            if ($title !== '') $opening = preg_replace('~^' . $prefix . '\s*[：:]\s*~u', '', $opening);
            if (trim($summary) !== '' && $opening === trim($summary)) { $first = false; continue; }
        }
        $first = false;
        if ($node->nodeName === 'p' && !isset($seen['facts']) && preg_match('~^(?:时间|Time)[：:]\s*(.*?)\s*·\s*(?:难度|Difficulty)[：:]\s*(.*?)\s*·\s*(?:份量|Serves)[：:]\s*(.*?)\s*$~u', trim($node->textContent), $facts)) {
            $seen['facts'] = true;
            foreach (array('time', 'difficulty', 'servings') as $index => $key) $result[$key] = $facts[$index + 1];
            continue;
        }
        if (in_array($node->nodeName, array('h2', 'h3', 'h4'), true)) {
            $next = $node->nextSibling;
            while ($next && $next->nodeType !== XML_ELEMENT_NODE) $next = $next->nextSibling;
            $next_slot = $next ? $slot_for($next) : null;
            if ($next_slot && !isset($seen[$next_slot])) continue;
        }
        $key = $slot_for($node);
        if ($key && !isset($seen[$key])) {
            $seen[$key] = true;
            if ($index_only && $key !== 'ingredients') continue;
            if ($key === 'nutrition') {
                $label = null;
                foreach ($node->childNodes as $fact) {
                    if ($fact->nodeName === 'dt') $label = $inner($fact);
                    if ($fact->nodeName === 'dd' && $label !== null) { $result[$key][] = array($label, $inner($fact)); $label = null; }
                }
            } else foreach ($node->childNodes as $li) if ($li->nodeName === 'li') $result[$key][] = $inner($li);
            continue;
        }
        if (!$index_only) $result['extraHtml'] .= $document->saveHTML($node);
    }
    if (!$index_only) $result['extraHtml'] = luxureat_recipe_related_html($result['extraHtml']);
    return $result;
}

function luxureat_recipe_article($post) {
    $data = luxureat_recipe_record($post);
    if (is_wp_error($data)) return $data;
    $body = luxureat_origin_upload_images(apply_filters('the_content', $post->post_content));
    $slots = luxureat_recipe_body_slots($body, $data['intro'], $data['title']);
    if (is_wp_error($slots)) return $slots;
    $data['bodySlots'] = $slots;
    return $data;
}

function luxureat_recipe_data($lang) {
    $rows = array();
    foreach (luxureat_cms_posts('recipe') as $post) {
        if (get_post_meta($post->ID, '_luxureat_lang', true) !== $lang) continue;
        $data = luxureat_recipe_record($post);
        if (is_wp_error($data)) continue;
        // Render authored blocks/shortcodes without running detail-page image filters.
        $body = do_shortcode(do_blocks($post->post_content));
        $slots = luxureat_recipe_body_slots($body, $data['intro'], $data['title'], true);
        if (is_wp_error($slots)) continue;
        $index = array_intersect_key($data, array_flip(array('type', 'lang', 'title', 'intro', 'eyebrow', 'meta', 'image', 'productCategory', 'productCategories')));
        $index['image'] = luxureat_origin_upload_images(get_the_post_thumbnail_url($post->ID, 'medium_large') ?: '');
        $index['recipe'] = array_intersect_key($slots, array_flip(array('time', 'difficulty', 'servings')));
        $index['recipe']['region'] = $data['recipe']['region'] ?? '';
        $index['recipe']['products'] = $data['recipe']['products'] ?? '';
        $index['recipe']['ingredients'] = array_map(function ($item) { return html_entity_decode(wp_strip_all_tags($item), ENT_QUOTES | ENT_HTML5, 'UTF-8'); }, $slots['ingredients']);
        $rows[] = array('source' => $data['source'], 'order' => (int) ($data['order'] ?? 0), 'data' => $index);
    }
    usort($rows, function ($a, $b) { return ($a['order'] <=> $b['order']) ?: strcmp($a['source'], $b['source']); });
    $articles = array(); foreach ($rows as $row) $articles[$row['source']] = $row['data'];
    return array('articles' => (object) $articles);
}

function luxureat_cms_recipe_media($source_id, $image) {
    $post = luxureat_cms_post($source_id, substr($source_id, 0, 2), 'recipe');
    $data = luxureat_recipe_record($post);
    if (is_wp_error($data)) return array('video' => '', 'note' => '');
    $video = $data['video'] ?? null;
    $html = '';
    if ($video) $html = '<figure class="lux-recipe-video"><video controls playsinline preload="none" poster="' . esc_url($video['poster'] ?? $image) . '" aria-label="' . esc_attr($video['description']) . '"><source src="' . esc_url($video['src']) . '" type="' . esc_attr($video['mime']) . '"></video><figcaption>' . esc_html($video['description']) . '</figcaption></figure>';
    $html .= '<div class="lux-recipe-extra-videos">';
    foreach ($data['extraVideos'] as $index => $src) {
        $ratio = (float) $data['extraVideoRatios'][$index];
        $html .= '<video style="flex-grow: ' . $ratio . '; aspect-ratio: ' . $ratio . '" data-lux-autoplay muted loop playsinline preload="none" controls><source data-src="' . esc_url($src) . '" type="' . esc_attr($data['extraVideoMimes'][$index]) . '"></video>';
    }
    return array('video' => $html . '</div>', 'note' => $data['recipe']['nutritionNote'] ?? '');
}

function luxureat_cms_recipe_content($content, $source_id, $image) {
    $content = luxureat_recipe_related_html($content);
    $media = luxureat_cms_recipe_media($source_id, $image);
    $note = $media['note'] ? '<p class="lux-recipe-nutrition-note">' . esc_html($media['note']) . '</p>' : '';
    $pattern = '~(<h[2-4]\b[^>]*>\s*(?:每份的估计营养成分|Estimated nutrition per serving)\s*</h[2-4]>)(\s*<dl\b[^>]*>.*?</dl>)(\s*<p>\s*(?:<strong>)?\s*(?:营养说明|Nutrition note).*?</p>)?~su';
    if (preg_match($pattern, $content)) return preg_replace_callback($pattern, function ($match) use ($note, $media) {
        return '<section class="lux-cms-recipe-nutrition">' . $match[1] . (!empty($match[3]) ? '' : $note) . $match[2] . ($match[3] ?? '') . $media['video'] . '</section>';
    }, $content, 1);
    return $content . '<section class="lux-cms-recipe-nutrition">' . $note . $media['video'] . '</section>';
}

function luxureat_recipe_seo($article) {
    $slots = $article['bodySlots'];
    $plain = function ($value) { return html_entity_decode(wp_strip_all_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'); };
    $duration = ''; $hours = 0; $minutes = 0;
    if (preg_match('/(\d+)(?:\s*[–—-]\s*\d+)?\s*(?:小时|hours?|hrs?)/iu', $slots['time'], $match)) $hours = (int) $match[1];
    if (preg_match('/(\d+)(?:\s*[–—-]\s*\d+)?\s*(?:分钟|minutes?|mins?)/iu', $slots['time'], $match)) $minutes = (int) $match[1];
    if ($hours || $minutes) $duration = 'PT' . ($hours ? $hours . 'H' : '') . ($minutes ? $minutes . 'M' : '');
    return array('category' => $article['eyebrow'] ?? '', 'totalTime' => $duration, 'yield' => $slots['servings'],
        'ingredients' => array_map($plain, $slots['ingredients']), 'instructions' => array_map($plain, $slots['steps']),
        'nutrition' => implode('; ', array_map(function ($row) use ($plain) { return $plain($row[0]) . ': ' . $plain($row[1]); }, $slots['nutrition'])),
    );
}
