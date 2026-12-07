<?php
defined('ABSPATH') || exit;

function luxureat_prepare_seed_manifest() {
    $data = json_decode(file_get_contents(__DIR__ . '/content-seed-manifest.json'), true);
    if (!is_array($data) || ($data['version'] ?? 0) !== 1) throw new RuntimeException('Invalid content migration manifest.');
    return $data;
}

function luxureat_prepare_seed_matches($record) {
    return get_posts(array('post_type' => array('post', 'page'), 'post_status' => array_keys(get_post_stati()), 'numberposts' => -1,
        'meta_query' => array(array('key' => '_luxureat_kind', 'value' => $record['kind']), array('key' => '_luxureat_source_id', 'value' => $record['id']), array('key' => '_luxureat_lang', 'value' => $record['lang']))));
}

function luxureat_prepare_seed_story_presentation() {
    luxureat_prepare_seed_acquire_lock(); $log = array();
    try {
        $records = array_values(array_filter(luxureat_prepare_seed_manifest()['records'], function ($r) { return $r['kind'] === 'story'; }));
        if (count($records) !== 16) throw new RuntimeException('Invalid story presentation identities.');
        $index = null; $remaining = 1; $manifest = luxureat_prepare_seed_manifest();
        foreach ($records as $order => $record) {
            $matches = luxureat_prepare_seed_matches($record);
            if (count($matches) !== 1) throw new RuntimeException('Ambiguous story identity.');
            $post = $matches[0]; if ($post->post_status !== 'publish') continue;
            $before = get_post_meta($post->ID, '_luxureat_story_data', true); $data = json_decode($before, true);
            if (!is_array($data)) throw new RuntimeException('Invalid story metadata.');
            $added = array();
            if (!array_key_exists('order', $data)) $added['order'] = $order;
            if (isset($record['data']['archiveGroup']) && !array_key_exists('archiveGroup', $data)) $added['archiveGroup'] = $record['data']['archiveGroup'];
            if (isset($data['cardImage']) && !array_key_exists('cardImageId', $data)) {
                $id = luxureat_prepare_content_attachment_id($post, $data['cardImage']);
                if (!$id || is_wp_error(luxureat_prepare_product_attachment_url($id, 'image'))) throw new RuntimeException('Unresolved story card media.');
                $added['cardImageId'] = $id;
            }
            if (isset($record['data']['aboutPresentation']) && !array_key_exists('aboutPresentation', $data)) {
                $about = $record['data']['aboutPresentation'];
                $path = substr($about['divider']['src'], strlen('__LUX_MEDIA__'));
                if ($path !== 'media/brand/about-aquaculture-divider.webp' || !isset($manifest['assets'][$path])) throw new RuntimeException('Unreviewed story divider.');
                if ($index === null) $index = luxureat_prepare_seed_hash_index();
                $id = luxureat_prepare_seed_attachment($path, $manifest['assets'][$path], $index, $remaining, $log);
                $url = luxureat_prepare_product_attachment_url($id, 'image');
                if (!$id || is_wp_error($url)) throw new RuntimeException('Story divider unavailable.');
                $about['divider']['src'] = $url; $about['divider']['attachmentId'] = $id;
                $added['aboutPresentation'] = $about;
                $owned = get_post_meta($post->ID, '_luxureat_media_ids', true); $used = get_post_meta($id, '_luxureat_used_by', true);
                if (($owned !== '' && !is_array($owned)) || ($used !== '' && !is_array($used))) throw new RuntimeException('Invalid story media associations.');
                update_post_meta($post->ID, '_luxureat_media_ids', array_values(array_unique(array_merge(is_array($owned) ? $owned : array(), array($id)))));
                update_post_meta($id, '_luxureat_used_by', array_values(array_unique(array_merge(is_array($used) ? $used : array(), array($post->ID)))));
            }
            if (!$added) continue;
            if (!update_post_meta($post->ID, '_luxureat_story_data', wp_slash(wp_json_encode($data + $added, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), $before)) throw new RuntimeException('Story changed during presentation preparation.');
            $log[] = array('action' => 'story_presentation', 'id' => $post->ID, 'source_id' => $record['id'], 'fields' => array_keys($added));
            if (count($log) >= 5) break;
        }
        return $log;
    } finally {
        if ($log) { $history = get_option('luxureat_seed_log', array()); $history[] = array('at' => gmdate('c'), 'records' => $log); update_option('luxureat_seed_log', $history, false); }
        delete_option('luxureat_seed_lock');
    }
}

function luxureat_prepare_story_quote_format($body, $data) {
    foreach ($data['sections'] ?? array() as $section) foreach (is_array($section[1]) ? $section[1] : array() as $item) {
        if (!is_array($item) || ($item['type'] ?? '') !== 'quote' || empty($item['bold'])) continue;
        $before = ''; $after = '';
        foreach ($item['lines'] as $index => $line) {
            $text = htmlspecialchars($line, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $text = str_replace('&#039;', '&#39;', $text);
            $before .= '<p>' . $text . '</p>';
            $after .= '<p>' . (in_array($index, $item['bold'], true) ? '<strong>' . $text . '</strong>' : $text) . '</p>';
        }
        $body = str_replace('<blockquote class="lux-reader-indent-quote">' . $before . '</blockquote>', '<blockquote class="lux-reader-indent-quote">' . $after . '</blockquote>', $body);
    }
    return $body;
}

function luxureat_prepare_seed_story_format() {
    luxureat_prepare_seed_acquire_lock(); $log = array();
    try {
        foreach (luxureat_prepare_seed_manifest()['records'] as $record) {
            if ($record['kind'] !== 'story' || !in_array($record['id'], array('zh-harvest', 'en-harvest'), true)) continue;
            $matches = luxureat_prepare_seed_matches($record);
            if (count($matches) !== 1) throw new RuntimeException('Ambiguous story formatting identity.');
            $post = $matches[0]; if ($post->post_status !== 'publish') continue;
            $body = luxureat_prepare_story_quote_format($record['body'], $record['data']);
            if ($post->post_content === $body) continue;
            if ($post->post_content !== $record['body']) throw new RuntimeException('Story body was edited; preserve it and review formatting manually.');
            $backup = 'luxureat_story_format_before_20261207_' . $post->ID;
            if (get_option($backup, null) === null && !add_option($backup, $post->post_content, '', false)) throw new RuntimeException('Could not retain original story body.');
            clean_post_cache($post->ID); $current = get_post($post->ID);
            if ($current->post_content !== $post->post_content || $current->post_status !== 'publish' || $current->post_modified !== $post->post_modified) throw new RuntimeException('Story changed during formatting preparation.');
            $saved = wp_update_post(wp_slash(array('ID' => $post->ID, 'post_content' => $body, 'post_date' => $post->post_date, 'post_date_gmt' => $post->post_date_gmt, 'edit_date' => true)), true);
            if (is_wp_error($saved)) throw new RuntimeException($saved->get_error_message());
            if (get_post($post->ID)->post_content !== $body) throw new RuntimeException('WordPress changed the story formatting.');
            $log[] = array('action' => 'story_format', 'id' => $post->ID, 'source_id' => $record['id'], 'before_sha256' => hash('sha256', $post->post_content), 'after_sha256' => hash('sha256', $body));
        }
        return $log;
    } finally {
        if ($log) { $history = get_option('luxureat_seed_log', array()); $history[] = array('at' => gmdate('c'), 'records' => $log); update_option('luxureat_seed_log', $history, false); }
        delete_option('luxureat_seed_lock');
    }
}

function luxureat_prepare_seed_event_presentation() {
    luxureat_prepare_seed_acquire_lock(); $log = array();
    try {
        $records = array_values(array_filter(luxureat_prepare_seed_manifest()['records'], function ($r) { return $r['kind'] === 'event'; }));
        if (count($records) !== 12) throw new RuntimeException('Invalid event presentation identities.');
        $order = array_values(array_unique(array_column($records, 'id')));
        foreach ($records as $record) {
            $matches = luxureat_prepare_seed_matches($record);
            if (count($matches) !== 1) throw new RuntimeException('Ambiguous event identity.');
            $post = $matches[0]; if ($post->post_status !== 'publish') continue;
            $before = get_post_meta($post->ID, '_luxureat_event_data', true); $data = json_decode($before, true);
            if (!is_array($data)) throw new RuntimeException('Invalid event metadata.');
            $added = array();
            if (!array_key_exists('order', $data)) $added['order'] = array_search($record['id'], $order, true);
            if (!array_key_exists('mediaAttachmentIds', $data)) {
                $ids = array();
                foreach (luxureat_prepare_event_media_roles() as $key => $type) {
                    if (!isset($data[$key])) continue;
                    $id = luxureat_prepare_content_attachment_id($post, $data[$key]);
                    if (!$id || is_wp_error(luxureat_prepare_product_attachment_url($id, $type))) throw new RuntimeException('Unresolved event media role: ' . $key);
                    $ids[$key] = $id;
                }
                $added['mediaAttachmentIds'] = $ids;
            }
            if (!$added) continue;
            if (!update_post_meta($post->ID, '_luxureat_event_data', wp_slash(wp_json_encode($data + $added, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), $before)) throw new RuntimeException('Event changed during presentation preparation.');
            $log[] = array('action' => 'event_presentation', 'id' => $post->ID, 'source_id' => $record['id'], 'fields' => array_keys($added));
            if (count($log) >= 5) break;
        }
        return $log;
    } finally {
        if ($log) { $history = get_option('luxureat_seed_log', array()); $history[] = array('at' => gmdate('c'), 'records' => $log); update_option('luxureat_seed_log', $history, false); }
        delete_option('luxureat_seed_lock');
    }
}

function luxureat_prepare_seed_recipe_manifest() {
    $manifest = json_decode(file_get_contents(__DIR__ . '/recipe-presentation-manifest.json'), true);
    if (!is_array($manifest) || ($manifest['version'] ?? 0) !== 1 || count($manifest['records'] ?? array()) !== 50 || !is_array($manifest['assets'] ?? null)) throw new RuntimeException('Invalid recipe presentation manifest.');
    return $manifest;
}

function luxureat_prepare_seed_recipe_presentation($originals = false) {
    luxureat_prepare_seed_acquire_lock();
    $log = array();
    try {
        $manifest = luxureat_prepare_seed_recipe_manifest();
        $index = luxureat_prepare_seed_hash_index();
        $remaining = $originals ? 5 : 0;
        foreach ($manifest['records'] as $record) {
            $matches = luxureat_prepare_seed_matches($record);
            if (count($matches) !== 1) throw new RuntimeException('Ambiguous recipe identity: ' . $record['id']);
            $post = $matches[0];
            if ($post->post_status !== 'publish' || metadata_exists('post', $post->ID, '_luxureat_recipe_data')) continue;
            $urls = array(); $ids = array();
            $collect = function ($value) use (&$collect, &$ids, &$urls, &$index, &$remaining, &$log, $manifest) {
                if (is_array($value)) { foreach ($value as $item) $collect($item); return; }
                if (!is_string($value) || strpos($value, '__LUX_MEDIA__') !== 0) return;
                $path = substr($value, strlen('__LUX_MEDIA__'));
                if (!isset($manifest['assets'][$path])) throw new RuntimeException('Unreviewed recipe media reference.');
                $id = luxureat_prepare_seed_attachment($path, $manifest['assets'][$path], $index, $remaining, $log);
                if (!$id) throw new RuntimeException('Recipe original must be imported first: ' . $path);
                $url = luxureat_prepare_product_attachment_url($id, 'video');
                if (is_wp_error($url)) throw new RuntimeException($url->get_error_message());
                $ids[$path] = $id; $urls[$value] = $url;
            };
            if ($originals) {
                // Stop at the file limit without starting a source binding.
                foreach (array_merge(isset($record['data']['video']) ? array($record['data']['video']['src']) : array(), $record['data']['extraVideos'] ?? array()) as $value) {
                    $path = substr($value, strlen('__LUX_MEDIA__'));
                    if (!isset($manifest['assets'][$path])) throw new RuntimeException('Unreviewed recipe media reference.');
                    if (!luxureat_prepare_seed_attachment($path, $manifest['assets'][$path], $index, $remaining, $log)) return $log;
                }
                continue;
            }
            $collect($record['data']);
            $data = luxureat_prepare_seed_replace($record['data'], $urls);
            if (isset($record['data']['video'])) $data['video']['attachmentId'] = $ids[substr($record['data']['video']['src'], strlen('__LUX_MEDIA__'))];
            $data['extraVideoIds'] = array_map(function ($value) use ($ids) { return $ids[substr($value, strlen('__LUX_MEDIA__'))]; }, $record['data']['extraVideos'] ?? array());
            $owned = get_post_meta($post->ID, '_luxureat_media_ids', true);
            if ($owned !== '' && !is_array($owned)) throw new RuntimeException('Invalid recipe media associations.');
            foreach (array_unique($ids) as $id) {
                $used = get_post_meta($id, '_luxureat_used_by', true);
                if ($used !== '' && !is_array($used)) throw new RuntimeException('Invalid attachment usage metadata.');
            }
            clean_post_cache($post->ID);
            if (get_post($post->ID)->post_status !== 'publish' || metadata_exists('post', $post->ID, '_luxureat_recipe_data')) throw new RuntimeException('Recipe changed during presentation preparation.');
            update_post_meta($post->ID, '_luxureat_media_ids', array_values(array_unique(array_merge(is_array($owned) ? $owned : array(), array_values($ids)))));
            foreach (array_unique($ids) as $id) {
                $used = get_post_meta($id, '_luxureat_used_by', true);
                update_post_meta($id, '_luxureat_used_by', array_values(array_unique(array_merge(is_array($used) ? $used : array(), array($post->ID)))));
            }
            // Commit the missing binding last so interrupted association writes are retryable.
            if (!add_post_meta($post->ID, '_luxureat_recipe_data', wp_slash(wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), true)) throw new RuntimeException('Recipe presentation was added concurrently.');
            $log[] = array('action' => 'recipe_presentation', 'id' => $post->ID, 'source_id' => $record['id'], 'media' => $ids);
            if (count($log) >= 5) break;
        }
        return $log;
    } finally {
        if ($log) {
            $history = get_option('luxureat_seed_log', array());
            $history[] = array('at' => gmdate('c'), 'records' => $log);
            update_option('luxureat_seed_log', $history, false);
        }
        delete_option('luxureat_seed_lock');
    }
}

function luxureat_prepare_seed_product_presentation() {
    luxureat_prepare_seed_acquire_lock();
    $log = array();
    try {
        $records = json_decode(file_get_contents(__DIR__ . '/product-presentation-manifest.json'), true);
        if (!is_array($records) || count($records) !== 120) throw new RuntimeException('Invalid product presentation manifest.');
        foreach ($records as $record) {
            $matches = luxureat_prepare_seed_matches($record);
            if (count($matches) !== 1) throw new RuntimeException('Ambiguous product identity: ' . $record['id']);
            $post = $matches[0];
            if ($post->post_status !== 'publish') continue;
            $before = get_post_meta($post->ID, '_luxureat_product_data', true);
            $data = json_decode($before, true);
            if (!is_array($data)) throw new RuntimeException('Invalid product metadata: ' . $record['id']);
            $added = array_diff_key($record['data'], $data);
            if (!array_key_exists('mediaAttachmentIds', $data)) {
                $ids = luxureat_prepare_product_media_ids($post, $data);
                if (is_wp_error($ids)) throw new RuntimeException($ids->get_error_message());
                $added['mediaAttachmentIds'] = $ids;
            }
            if (!$added) continue;
            if (!update_post_meta($post->ID, '_luxureat_product_data', wp_slash(wp_json_encode($data + $added, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), $before)) throw new RuntimeException('Product changed during presentation migration.');
            $log[] = array('action' => 'product_presentation', 'id' => $post->ID, 'source_id' => $record['id'], 'fields' => array_keys($added));
            if (count($log) >= 10) break;
        }
        return $log;
    } finally {
        if ($log) {
            $history = get_option('luxureat_seed_log', array());
            $history[] = array('at' => gmdate('c'), 'records' => $log);
            update_option('luxureat_seed_log', $history, false);
        }
        delete_option('luxureat_seed_lock');
    }
}

function luxureat_prepare_seed_news_presentation() {
    $records = json_decode(file_get_contents(__DIR__ . '/news-presentation-manifest.json'), true);
    if (!is_array($records) || count($records) !== 34) throw new RuntimeException('Invalid news presentation manifest.');
    $log = array();
    foreach ($records as $record) {
        $matches = luxureat_prepare_seed_matches($record);
        if (count($matches) !== 1) throw new RuntimeException('Ambiguous news identity: ' . $record['id']);
        $post = $matches[0];
        if ($post->post_status !== 'publish' || metadata_exists('post', $post->ID, '_luxureat_news_data')) continue;
        if (add_post_meta($post->ID, '_luxureat_news_data', wp_slash(wp_json_encode($record['data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), true)) $log[] = array('action' => 'news_presentation', 'id' => $post->ID, 'source_id' => $record['id']);
        if (count($log) >= 10) break;
    }
    if ($log) {
        $history = get_option('luxureat_seed_log', array());
        $history[] = array('at' => gmdate('c'), 'records' => $log);
        update_option('luxureat_seed_log', $history, false);
    }
    return $log;
}

function luxureat_prepare_seed_gallery_presentation() {
    $log = array();
    foreach (luxureat_prepare_seed_manifest()['records'] as $record) {
        if ($record['kind'] !== 'gallery') continue;
        $matches = luxureat_prepare_seed_matches($record);
        if (count($matches) !== 1) throw new RuntimeException('Ambiguous gallery identity: ' . $record['id']);
        $post = $matches[0];
        if ($post->post_status !== 'publish' || metadata_exists('post', $post->ID, '_luxureat_gallery_data')) continue;
        $data = $record['data'];
        // Existing WordPress body and featured image supply media, including manual replacements.
        unset($data['src'], $data['poster'], $data['thumb']);
        if (strpos(wp_json_encode($data), '__LUX_MEDIA__') !== false) throw new RuntimeException('Gallery has an unreviewed media role: ' . $record['id']);
        if (add_post_meta($post->ID, '_luxureat_gallery_data', wp_slash(wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), true)) {
            $log[] = array('action' => 'gallery_presentation', 'id' => $post->ID, 'source_id' => $record['id']);
        }
        if (count($log) >= 10) break;
    }
    if ($log) {
        $history = get_option('luxureat_seed_log', array());
        $history[] = array('at' => gmdate('c'), 'records' => $log);
        update_option('luxureat_seed_log', $history, false);
    }
    return $log;
}

function luxureat_prepare_seed_blog_presentation() {
    $records = json_decode(file_get_contents(__DIR__ . '/blog-presentation-manifest.json'), true);
    if (!is_array($records) || count($records) !== 144) throw new RuntimeException('Invalid blog presentation manifest.');
    $log = array();
    foreach ($records as $record) {
        $matches = luxureat_prepare_seed_matches($record);
        if (count($matches) !== 1) throw new RuntimeException('Ambiguous blog identity: ' . $record['id']);
        $post = $matches[0];
        // Existing drafts and manually managed presentation fields remain untouched.
        if ($post->post_status !== 'publish' || metadata_exists('post', $post->ID, '_luxureat_blog_data')) continue;
        if (add_post_meta($post->ID, '_luxureat_blog_data', wp_slash(wp_json_encode($record['data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), true)) {
            $log[] = array('action' => 'blog_presentation', 'id' => $post->ID, 'source_id' => $record['id']);
        }
        if (count($log) >= 10) break;
    }
    if ($log) {
        $history = get_option('luxureat_seed_log', array());
        $history[] = array('at' => gmdate('c'), 'records' => $log);
        update_option('luxureat_seed_log', $history, false);
    }
    return $log;
}

function luxureat_prepare_seed_original($id) {
    $file = wp_get_original_image_path($id);
    return $file ?: get_attached_file($id);
}

function luxureat_prepare_seed_hash_index() {
    $index = get_option('luxureat_prepare_seed_hash_index', null);
    $index = is_array($index) ? $index : array();
    $known = array_merge(array(), ...array_values($index));
    foreach (get_posts(array('post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => -1, 'fields' => 'ids')) as $id) {
        if (in_array($id, $known, true)) continue;
        $file = luxureat_prepare_seed_original($id);
        if ($file && is_readable($file)) $index[hash_file('sha256', $file)][] = $id;
    }
    update_option('luxureat_prepare_seed_hash_index', $index, false);
    return $index;
}

function luxureat_prepare_seed_attachment($name, $asset, &$index, &$remaining, &$log) {
    if (!preg_match('~^(?:(?:media|documents)/[a-zA-Z0-9/._-]+\.(?:webp|png|jpe?g|avif|mp4|m4v|webm|pdf)|[a-zA-Z0-9_-]+\.ics)$~', $name)) throw new RuntimeException('Unsupported media: ' . $name);
    foreach ($index[$asset['sha256']] ?? array() as $id) {
        $file = luxureat_prepare_seed_original($id);
        if ($file && is_readable($file) && hash_equals($asset['sha256'], hash_file('sha256', $file))) return (int) $id;
    }
    if ($remaining <= 0) return 0;
    $root = realpath(get_template_directory() . '/assets');
    if (!$root) throw new RuntimeException('Theme media directory is missing.');
    $file = realpath($root . '/' . $name);
    if (!$file || strpos($file, $root . DIRECTORY_SEPARATOR) !== 0 || !is_readable($file) || !hash_equals($asset['sha256'], hash_file('sha256', $file))) throw new RuntimeException('Missing or changed migration original: ' . $name);
    $uploaded = wp_upload_bits(basename($name), null, file_get_contents($file));
    if ($uploaded['error']) throw new RuntimeException($uploaded['error']);
    $type = wp_check_filetype($uploaded['file']);
    if (!$type['type']) throw new RuntimeException('Unsupported file type: ' . $name);
    $id = wp_insert_attachment(array('post_status' => 'inherit', 'post_mime_type' => $type['type'], 'post_title' => pathinfo($name, PATHINFO_FILENAME)), $uploaded['file'], 0, true);
    if (is_wp_error($id)) throw new RuntimeException($id->get_error_message());
    // Persist the association before generating sizes, so an interrupted request reuses the original.
    $index[$asset['sha256']][] = $id;
    update_option('luxureat_prepare_seed_hash_index', $index, false);
    update_post_meta($id, '_luxureat_seed_asset', $name);
    update_post_meta($id, '_luxureat_origin_sha256', $asset['sha256']);
    $log[] = array('action' => 'attachment', 'id' => $id, 'source_path' => $name, 'sha256' => $asset['sha256']);
    if (strpos($type['type'], 'image/') === 0) {
        require_once ABSPATH . 'wp-admin/includes/image.php';
        luxureat_preparation_filter('big_image_size_threshold', '__return_false');
        try { wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $uploaded['file'])); }
        finally { luxureat_preparation_remove_filter('big_image_size_threshold', '__return_false'); }
    }
    $original = luxureat_prepare_seed_original($id);
    if (!$original || !is_readable($original) || !hash_equals($asset['sha256'], hash_file('sha256', $original))) throw new RuntimeException('WordPress changed the imported original; stop and review media processing: ' . $name);
    $remaining--;
    return (int) $id;
}

function luxureat_prepare_seed_replace($value, $urls) {
    if (is_array($value)) return array_map(function ($item) use ($urls) { return luxureat_prepare_seed_replace($item, $urls); }, $value);
    return is_string($value) ? strtr($value, $urls) : $value;
}

function luxureat_prepare_seed_product_media_paths($data, $assets) {
    $paths = array();
    array_walk_recursive($data, function ($value) use (&$paths, $assets) {
        if (!is_string($value) || !preg_match('~(?:file:|/themes/|/assets/(?:media|documents)/)~', $value)) return;
        if (!preg_match('~^(?:file|https?)://[^?#]*/assets/((?:media|documents)/[a-zA-Z0-9/._-]+)([?#].*)?$~', $value, $match) || !isset($assets[$match[1]])) throw new RuntimeException('Unreviewed product media reference.');
        $paths[$value] = array('path' => $match[1], 'suffix' => $match[2] ?? '');
    });
    return $paths;
}

function luxureat_prepare_product_missing_facts($content, $data, $lang) {
    $filled = array();
    foreach ($data['details'] ?? array() as $fact) {
        if (empty($fact['values']) || !is_array($fact['values']) || !isset($fact['label'])) continue;
        foreach ($fact['values'] as $value) if (!is_string($value)) throw new RuntimeException('Invalid structured product fact.');
        $before = '<dt>' . esc_html($fact['label']) . '</dt><dd></dd>';
        if (strpos($content, $before) === false) continue;
        if (substr_count($content, $before) !== 1) throw new RuntimeException('Ambiguous empty product fact.');
        $content = str_replace($before, '<dt>' . esc_html($fact['label']) . '</dt><dd data-luxureat-nutrition="1">' . esc_html(implode($lang === 'zh' ? '；' : '; ', $fact['values'])) . '</dd>', $content);
        $filled[] = $fact['label'];
    }
    return array('body' => $content, 'filled' => $filled);
}

function luxureat_prepare_seed_product_facts() {
    luxureat_prepare_seed_acquire_lock();
    $log = array();
    try {
        foreach (luxureat_prepare_seed_manifest()['records'] as $record) {
            if ($record['kind'] !== 'product') continue;
            $matches = luxureat_prepare_seed_matches($record);
            if (count($matches) !== 1) throw new RuntimeException('Ambiguous product identity: ' . $record['id']);
            $post = $matches[0];
            if ($post->post_status !== 'publish') continue;
            $stored = get_post_meta($post->ID, '_luxureat_product_data', true);
            $data = json_decode($stored, true);
            if (!is_array($data)) throw new RuntimeException('Invalid product metadata.');
            $result = luxureat_prepare_product_missing_facts($post->post_content, $data, $record['lang']);
            if (!$result['filled']) continue;
            $backup = 'luxureat_product_facts_before_20261207_' . $post->ID;
            if (get_option($backup, null) === null && !add_option($backup, $post->post_content, '', false)) throw new RuntimeException('Could not retain original product body.');
            clean_post_cache($post->ID);
            $current = get_post($post->ID);
            if ($current->post_status !== 'publish' || $current->post_content !== $post->post_content || $current->post_modified !== $post->post_modified || $current->post_date !== $post->post_date || $current->post_date_gmt !== $post->post_date_gmt || get_post_meta($post->ID, '_luxureat_product_data', true) !== $stored) throw new RuntimeException('Product changed during fact migration.');
            $saved = wp_update_post(wp_slash(array('ID' => $post->ID, 'post_content' => $result['body'], 'post_date' => $post->post_date, 'post_date_gmt' => $post->post_date_gmt, 'edit_date' => true)), true);
            if (is_wp_error($saved)) throw new RuntimeException($saved->get_error_message());
            if (get_post($post->ID)->post_content !== $result['body']) throw new RuntimeException('WordPress changed the product fact markup.');
            $log[] = array('action' => 'product_facts', 'id' => $post->ID, 'source_id' => $record['id'], 'fields' => $result['filled'], 'before_sha256' => hash('sha256', $post->post_content), 'after_sha256' => hash('sha256', $result['body']));
            if (count($log) >= 10) break;
        }
        return $log;
    } finally {
        if ($log) {
            $history = get_option('luxureat_seed_log', array());
            $history[] = array('at' => gmdate('c'), 'records' => $log);
            update_option('luxureat_seed_log', $history, false);
        }
        delete_option('luxureat_seed_lock');
    }
}

function luxureat_prepare_seed_product_originals() {
    luxureat_prepare_seed_acquire_lock();
    $log = array();
    try {
        $manifest = luxureat_prepare_seed_manifest();
        $index = luxureat_prepare_seed_hash_index();
        $remaining = 5; $checked = array();
        foreach ($manifest['records'] as $record) {
            if ($record['kind'] !== 'product') continue;
            $matches = luxureat_prepare_seed_matches($record);
            if (count($matches) !== 1) throw new RuntimeException('Ambiguous product identity: ' . $record['id']);
            $post = $matches[0];
            if ($post->post_status !== 'publish') continue;
            $data = json_decode(get_post_meta($post->ID, '_luxureat_product_data', true), true);
            if (!is_array($data)) throw new RuntimeException('Invalid product metadata: ' . $record['id']);
            foreach (luxureat_prepare_seed_product_media_paths($data, $manifest['assets']) as $media) {
                $name = $media['path'];
                if (isset($checked[$name])) continue;
                if (!luxureat_prepare_seed_attachment($name, $manifest['assets'][$name], $index, $remaining, $log)) return $log;
                $checked[$name] = true;
            }
        }
        return $log;
    } finally {
        if ($log) {
            $history = get_option('luxureat_seed_log', array());
            $history[] = array('at' => gmdate('c'), 'records' => $log);
            update_option('luxureat_seed_log', $history, false);
        }
        delete_option('luxureat_seed_lock');
    }
}

function luxureat_prepare_seed_product_media() {
    luxureat_prepare_seed_acquire_lock();
    $log = array();
    try {
        $manifest = luxureat_prepare_seed_manifest();
        $index = luxureat_prepare_seed_hash_index();
        $plan = array(); $resolved = array();
        foreach ($manifest['records'] as $record) {
            if ($record['kind'] !== 'product') continue;
            $matches = luxureat_prepare_seed_matches($record);
            if (count($matches) !== 1) throw new RuntimeException('Ambiguous product identity: ' . $record['id']);
            $post = $matches[0];
            if ($post->post_status !== 'publish') continue;
            $values = get_post_meta($post->ID, '_luxureat_product_data');
            if (count($values) !== 1 || !is_array($data = json_decode($values[0], true))) throw new RuntimeException('Invalid product metadata: ' . $record['id']);
            $paths = luxureat_prepare_seed_product_media_paths($data, $manifest['assets']);
            if (!$paths) continue;
            $owned = get_post_meta($post->ID, '_luxureat_media_ids', true);
            if (!is_array($owned)) throw new RuntimeException('Invalid product media association: ' . $record['id']);
            $urls = array(); $used = array();
            foreach ($paths as $old => $media) {
                $name = $media['path'];
                if (!isset($resolved[$name])) {
                    $asset = $manifest['assets'][$name];
                    $candidates = $index[$asset['sha256']] ?? array();
                    $preferred = array($asset['sha256'] => array_merge(array_intersect($owned, $candidates), array_diff($candidates, $owned)));
                    $remaining = 0; $unused = array();
                    $id = luxureat_prepare_seed_attachment($name, $asset, $preferred, $remaining, $unused);
                    if (!$id) throw new RuntimeException('No verified existing WordPress original: ' . $name);
                    $url = wp_get_original_image_url($id) ?: wp_get_attachment_url($id);
                    if (!$url) throw new RuntimeException('Missing attachment URL: ' . $name);
                    $resolved[$name] = array('id' => $id, 'url' => $url);
                }
                $used[$name] = $resolved[$name]['id'];
                $urls[$old] = $resolved[$name]['url'] . $media['suffix'];
            }
            $plan[] = array('id' => $post->ID, 'source_id' => $record['id'], 'before' => $values[0], 'data' => luxureat_prepare_seed_replace($data, $urls), 'media' => $used, 'owned' => $owned, 'uses' => count($paths));
            if (count($plan) >= 2) break;
        }
        // Validate the batch before writes, then compare the old value to protect concurrent edits.
        foreach ($plan as $row) foreach (array_unique($row['media']) as $id) {
            $used = get_post_meta($id, '_luxureat_used_by', true);
            if ($used !== '' && !is_array($used)) throw new RuntimeException('Invalid attachment usage metadata: ' . $id);
        }
        foreach ($plan as $row) {
            $backup = 'luxureat_product_media_before_20261207_' . $row['id'];
            if (get_option($backup, null) === null && !add_option($backup, array('data' => $row['before'], 'media_ids' => $row['owned']), '', false)) throw new RuntimeException('Could not retain product mapping backup.');
            if (get_post_meta($row['id'], '_luxureat_product_data', true) !== $row['before']) throw new RuntimeException('Product changed during media mapping; reload before retrying.');
            $ids = array_values(array_unique(array_merge($row['owned'], array_values($row['media']))));
            if ($ids !== $row['owned'] && !update_post_meta($row['id'], '_luxureat_media_ids', $ids, $row['owned'])) throw new RuntimeException('Product media associations changed; reload before retrying.');
            foreach (array_unique($row['media']) as $id) {
                $used = get_post_meta($id, '_luxureat_used_by', true);
                if (!is_array($used)) $used = array();
                $used[] = $row['id'];
                update_post_meta($id, '_luxureat_used_by', array_values(array_unique($used)));
            }
            // Commit the source binding last; interrupted association writes are additive and retryable.
            if (!update_post_meta($row['id'], '_luxureat_product_data', wp_slash(wp_json_encode($row['data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), $row['before'])) throw new RuntimeException('Product changed during media mapping; reload before retrying.');
            $log[] = array('action' => 'product_media', 'id' => $row['id'], 'source_id' => $row['source_id'], 'media' => $row['media'], 'distinct_legacy_urls' => $row['uses']);
        }
        return $log;
    } finally {
        if ($log) {
            $history = get_option('luxureat_seed_log', array());
            $history[] = array('at' => gmdate('c'), 'records' => $log);
            update_option('luxureat_seed_log', $history, false);
        }
        delete_option('luxureat_seed_lock');
    }
}

function luxureat_prepare_seed_acquire_lock() {
    $previous_lock = get_option('luxureat_seed_lock');
    if ($previous_lock && time() - (int) $previous_lock > 300) {
        global $wpdb;
        if ($wpdb->delete($wpdb->options, array('option_name' => 'luxureat_seed_lock', 'option_value' => (string) $previous_lock))) wp_cache_delete('luxureat_seed_lock', 'options');
    }
    $locked = add_option('luxureat_seed_lock', time(), '', false);
    if (!$locked) throw new RuntimeException('Another migration request is running.');
}

function luxureat_prepare_seed_batch() {
    luxureat_prepare_seed_acquire_lock();
    $log = array();
    try {
        $manifest = luxureat_prepare_seed_manifest();
        $index = luxureat_prepare_seed_hash_index();
        $remaining = 5;
        $created = 0;
        $started = time();
        foreach ($manifest['records'] as $record) {
            // Existing records, including trash/private/drafts, always win. Never overwrite them.
            if (luxureat_prepare_seed_matches($record)) continue;
            $ids = array(); $urls = array();
            foreach ($record['media'] as $name) {
                $id = luxureat_prepare_seed_attachment($name, $manifest['assets'][$name], $index, $remaining, $log);
                if (!$id) return $log;
                $ids[$name] = $id;
                $urls['__LUX_MEDIA__' . $name] = wp_get_original_image_url($id) ?: wp_get_attachment_url($id);
            }
            $data = luxureat_prepare_seed_replace($record, $urls);
            if (strpos(wp_json_encode($data), '__LUX_MEDIA__') !== false) throw new RuntimeException('Unresolved media mapping.');
            if (luxureat_prepare_seed_matches($record)) continue;
            $category = get_term_by('slug', $record['category'], 'category');
            if (!$category) {
                $names = array('luxureat-products' => 'LuxurEat · 产品目录', 'luxureat-gallery' => 'LuxurEat · 企业画廊', 'luxureat-events' => 'LuxurEat · 活动', 'luxureat-stories' => 'LuxurEat · 品牌故事');
                $term = wp_insert_term($names[$record['category']] ?? $record['category'], 'category', array('slug' => $record['category']));
                if (is_wp_error($term)) throw new RuntimeException($term->get_error_message());
                $category = get_term($term['term_id'], 'category');
            }
            $meta = array('_luxureat_kind' => $record['kind'], '_luxureat_source_id' => $record['id'], '_luxureat_lang' => $record['lang'], '_luxureat_route' => $record['route'], '_luxureat_media_ids' => array_values(array_unique($ids)), '_luxureat_seed_version' => '20261207',
                '_luxureat_' . $record['kind'] . '_data' => wp_json_encode($data['data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            if ($record['kind'] === 'gallery') {
                $meta['_luxureat_event_id'] = $record['data']['eventId'] ?? '';
                $meta['_luxureat_date'] = $record['data']['date'] ?? '';
                if (($record['data']['kind'] ?? '') === 'video') $meta['_luxureat_video_attachment_id'] = $ids[str_replace('__LUX_MEDIA__', '', $record['data']['src'])];
            }
            $cover = str_replace('__LUX_MEDIA__', '', $record['cover'] ?? '');
            if (isset($ids[$cover])) {
                if (!wp_attachment_is_image($ids[$cover])) throw new RuntimeException('Cover must be an image.');
                $meta['_thumbnail_id'] = $ids[$cover];
            }
            $id = wp_insert_post(wp_slash(array('post_type' => 'post', 'post_status' => 'draft', 'post_title' => $data['title'], 'post_excerpt' => $data['excerpt'], 'post_content' => $data['body'], 'post_category' => array($category->term_id), 'menu_order' => $record['order'], 'comment_status' => 'closed', 'ping_status' => 'closed', 'meta_input' => $meta)), true);
            if (is_wp_error($id)) throw new RuntimeException($id->get_error_message());
            if (get_post($id)->post_content !== $data['body']) throw new RuntimeException('WordPress filtered the imported body; review draft #' . $id);
            foreach (array_unique($ids) as $attachment) {
                $used = get_post_meta($attachment, '_luxureat_used_by', true);
                $used = is_array($used) ? $used : array();
                $used[] = $id;
                update_post_meta($attachment, '_luxureat_used_by', array_values(array_unique($used)));
            }
            $log[] = array('action' => 'draft', 'id' => $id, 'kind' => $record['kind'], 'source_id' => $record['id'], 'lang' => $record['lang'], 'status' => 'draft', 'media' => $ids, 'body_sha256' => hash('sha256', $data['body']));
            if (++$created >= 4 || $remaining <= 0 || time() - $started >= 20) break;
        }
        return $log;
    } finally {
        $history = get_option('luxureat_seed_log', array());
        $history[] = array('at' => gmdate('c'), 'records' => $log);
        update_option('luxureat_seed_log', $history, false);
        delete_option('luxureat_seed_lock');
    }
}

luxureat_preparation_ignore_hook('admin_menu', function () {
    add_management_page('LuxurEat 缺项补齐', 'LuxurEat 缺项补齐', 'manage_options', 'luxureat-content-seed', function () {
        if (!current_user_can('manage_options')) return;
        $manifest = luxureat_prepare_seed_manifest(); $missing = array(); $conflicts = array();
        echo '<div class="wrap"><h1>LuxurEat 缺项补齐</h1><p>仅新增有明确来源 ID、类型和语言的缺项，保存为草稿。已有记录、正文、日期和状态均不覆盖；媒体仅按原件 SHA-256 匹配。此工具不会切换生产内容源，也不会发布文章。</p><table class="widefat striped"><thead><tr><th>类型</th><th>来源 ID / 语言</th><th>状态</th></tr></thead><tbody>';
        foreach ($manifest['records'] as $record) {
            $matches = luxureat_prepare_seed_matches($record);
            if (!$matches) $missing[] = $record;
            if (count($matches) > 1) $conflicts[] = $record;
            echo '<tr><td>' . esc_html($record['kind']) . '</td><td>' . esc_html($record['id'] . ' / ' . $record['lang']) . '</td><td>';
            foreach ($matches as $post) echo '<a href="' . esc_url(get_edit_post_link($post->ID)) . '">#' . (int) $post->ID . ' ' . esc_html($post->post_status) . '</a> ';
            if (!$matches) echo '缺失（拟新增草稿；' . count($record['media']) . ' 个媒体使用项）';
            echo '</td></tr>';
        }
        echo '</tbody></table><p>待补齐：<strong>' . count($missing) . '</strong>；重复来源标记冲突：<strong>' . count($conflicts) . '</strong>。</p>';
        if ($missing && !$conflicts) {
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="luxureat_content_seed">';
            wp_nonce_field('luxureat-content-seed');
            submit_button('补齐下一批（最多 4 条草稿 / 5 个新媒体）');
            echo '</form>';
        }
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="luxureat_blog_presentation">';
        wp_nonce_field('luxureat-blog-presentation');
        echo '<p>为已有公开博客补齐缺失的栏目、关联与排列字段；每批最多 10 条，不改标题、正文、图片、日期和发布状态，不覆盖已有字段。</p>';
        submit_button('补齐下一批博客展示字段');
        echo '</form><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="luxureat_gallery_presentation">';
        wp_nonce_field('luxureat-gallery-presentation');
        echo '<p>为已有公开画廊补齐缺失的展示字段，每批最多 10 条；正文、封面、媒体文件及现有字段保持不动。</p>';
        submit_button('补齐下一批画廊展示字段');
        echo '</form><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="luxureat_news_presentation">';
        wp_nonce_field('luxureat-news-presentation');
        echo '<p>为已有公开新闻补齐作者、来源、关联及既有独立展示摘要，每批最多 10 条；不覆盖现有文章、摘要、媒体或展示字段。</p>';
        submit_button('补齐下一批新闻展示字段');
        echo '</form><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="luxureat_product_originals">';
        wp_nonce_field('luxureat-product-originals');
        echo '<p>只补齐已有公开产品确实使用、且媒体库没有相同 SHA-256 原件的文件；每批最多 5 个。不改文章或现有媒体，原件保持完整。</p>';
        submit_button('补齐下一批产品缺失媒体原件');
        echo '</form><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="luxureat_product_media">';
        wp_nonce_field('luxureat-product-media');
        echo '<p>将已核验的产品旧媒体路径关联到 SHA-256 相同的现有附件；每批最多 2 条，不上传媒体，不改正文、标题、日期或有效字段。保留修改前映射。</p>';
        submit_button('关联下一批产品媒体');
        echo '</form><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="luxureat_product_presentation">';
        wp_nonce_field('luxureat-product-presentation');
        echo '<p>仅补齐产品缺失的排列及既有相关阅读字段，每批最多 10 条；不覆盖现有字段、正文、媒体、日期或状态。</p>';
        submit_button('补齐下一批产品展示字段');
        echo '</form><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="luxureat_product_facts">';
        wp_nonce_field('luxureat-product-facts');
        echo '<p>仅将 WordPress 既有结构字段中的数值补入同名且确实为空的正文规格位置；保留原正文备份、发布日期及所有非空内容，每批最多 10 条。</p>';
        submit_button('补齐下一批产品正文空规格');
        echo '</form>';
        foreach (array('seo' => '补齐缺失 SEO 字段及语言关联（每批最多 10 条）', 'background_originals' => '补齐页面背景原件（每批最多 5 个）', 'page_backgrounds' => '关联页面背景图片（每批最多 2 页）', 'page_controls' => '补齐原有控件缺失结构（每批最多 2 页）', 'page_originals' => '补齐页面媒体原件（每批最多 5 个）', 'page_media' => '关联已核对的页面媒体（每批最多 2 页）', 'story_format' => '恢复两篇原有故事引用标签的粗体格式', 'story_presentation' => '补齐品牌故事缺失顺序及卡片关联', 'event_presentation' => '补齐活动缺失顺序及媒体关联', 'recipe_originals' => '补齐食谱缺失媒体原件', 'recipe_presentation' => '补齐食谱缺失展示字段') as $action => $label) {
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="luxureat_' . esc_attr($action) . '">';
            wp_nonce_field('luxureat-' . str_replace('_', '-', $action));
            echo '<p>仅执行上述受控缺项补齐；保留已有正文、特色图片、日期、状态及非空展示字段。</p>';
            submit_button($label);
            echo '</form>';
        }
        echo '</div>';
    });
});

luxureat_preparation_ignore_hook('admin_post_luxureat_blog_presentation', function () {
    if (!current_user_can('manage_options')) wp_die('Permission denied.', '', array('response' => 403));
    check_admin_referer('luxureat-blog-presentation');
    try { luxureat_prepare_seed_blog_presentation(); }
    catch (Throwable $error) { wp_die(esc_html($error->getMessage()), 'Content migration stopped', array('response' => 500)); }
    wp_safe_redirect(admin_url('tools.php?page=luxureat-content-seed')); exit;
});

luxureat_preparation_ignore_hook('admin_post_luxureat_gallery_presentation', function () {
    if (!current_user_can('manage_options')) wp_die('Permission denied.', '', array('response' => 403));
    check_admin_referer('luxureat-gallery-presentation');
    try { luxureat_prepare_seed_gallery_presentation(); }
    catch (Throwable $error) { wp_die(esc_html($error->getMessage()), 'Content migration stopped', array('response' => 500)); }
    wp_safe_redirect(admin_url('tools.php?page=luxureat-content-seed')); exit;
});

luxureat_preparation_ignore_hook('admin_post_luxureat_news_presentation', function () {
    if (!current_user_can('manage_options')) wp_die('Permission denied.', '', array('response' => 403));
    check_admin_referer('luxureat-news-presentation');
    try { luxureat_prepare_seed_news_presentation(); }
    catch (Throwable $error) { wp_die(esc_html($error->getMessage()), 'Content migration stopped', array('response' => 500)); }
    wp_safe_redirect(admin_url('tools.php?page=luxureat-content-seed')); exit;
});

luxureat_preparation_ignore_hook('admin_post_luxureat_product_media', function () {
    if (!current_user_can('manage_options')) wp_die('Permission denied.', '', array('response' => 403));
    check_admin_referer('luxureat-product-media');
    try { luxureat_prepare_seed_product_media(); }
    catch (Throwable $error) { wp_die(esc_html($error->getMessage()), 'Content migration stopped', array('response' => 500)); }
    wp_safe_redirect(admin_url('tools.php?page=luxureat-content-seed')); exit;
});

luxureat_preparation_ignore_hook('admin_post_luxureat_product_originals', function () {
    if (!current_user_can('manage_options') || !current_user_can('upload_files')) wp_die('Permission denied.', '', array('response' => 403));
    check_admin_referer('luxureat-product-originals');
    try { luxureat_prepare_seed_product_originals(); }
    catch (Throwable $error) { wp_die(esc_html($error->getMessage()), 'Content migration stopped', array('response' => 500)); }
    wp_safe_redirect(admin_url('tools.php?page=luxureat-content-seed')); exit;
});

luxureat_preparation_ignore_hook('admin_post_luxureat_product_presentation', function () {
    if (!current_user_can('manage_options')) wp_die('Permission denied.', '', array('response' => 403));
    check_admin_referer('luxureat-product-presentation');
    try { luxureat_prepare_seed_product_presentation(); }
    catch (Throwable $error) { wp_die(esc_html($error->getMessage()), 'Content migration stopped', array('response' => 500)); }
    wp_safe_redirect(admin_url('tools.php?page=luxureat-content-seed')); exit;
});

luxureat_preparation_ignore_hook('admin_post_luxureat_product_facts', function () {
    if (!current_user_can('manage_options') || !current_user_can('unfiltered_html')) wp_die('Permission denied.', '', array('response' => 403));
    check_admin_referer('luxureat-product-facts');
    try { luxureat_prepare_seed_product_facts(); }
    catch (Throwable $error) { wp_die(esc_html($error->getMessage()), 'Content migration stopped', array('response' => 500)); }
    wp_safe_redirect(admin_url('tools.php?page=luxureat-content-seed')); exit;
});

luxureat_preparation_ignore_hook('admin_post_luxureat_event_presentation', function () {
    if (!current_user_can('manage_options')) wp_die('Permission denied.', '', array('response' => 403));
    check_admin_referer('luxureat-event-presentation');
    try { luxureat_prepare_seed_event_presentation(); }
    catch (Throwable $error) { wp_die(esc_html($error->getMessage()), 'Content migration stopped', array('response' => 500)); }
    wp_safe_redirect(admin_url('tools.php?page=luxureat-content-seed')); exit;
});

luxureat_preparation_ignore_hook('admin_post_luxureat_story_presentation', function () {
    if (!current_user_can('manage_options') || !current_user_can('upload_files')) wp_die('Permission denied.', '', array('response' => 403));
    check_admin_referer('luxureat-story-presentation');
    try { luxureat_prepare_seed_story_presentation(); }
    catch (Throwable $error) { wp_die(esc_html($error->getMessage()), 'Content migration stopped', array('response' => 500)); }
    wp_safe_redirect(admin_url('tools.php?page=luxureat-content-seed')); exit;
});

luxureat_preparation_ignore_hook('admin_post_luxureat_story_format', function () {
    if (!current_user_can('manage_options')) wp_die('Permission denied.', '', array('response' => 403));
    check_admin_referer('luxureat-story-format');
    try { luxureat_prepare_seed_story_format(); }
    catch (Throwable $error) { wp_die(esc_html($error->getMessage()), 'Content migration stopped', array('response' => 500)); }
    wp_safe_redirect(admin_url('tools.php?page=luxureat-content-seed')); exit;
});

foreach (array('recipe_originals', 'recipe_presentation') as $recipe_action) {
    luxureat_preparation_ignore_hook('admin_post_luxureat_' . $recipe_action, function () use ($recipe_action) {
        if (!current_user_can('manage_options') || ($recipe_action === 'recipe_originals' && !current_user_can('upload_files'))) wp_die('Permission denied.', '', array('response' => 403));
        check_admin_referer('luxureat-' . str_replace('_', '-', $recipe_action));
        try { luxureat_prepare_seed_recipe_presentation($recipe_action === 'recipe_originals'); }
        catch (Throwable $error) { wp_die(esc_html($error->getMessage()), 'Content migration stopped', array('response' => 500)); }
        wp_safe_redirect(admin_url('tools.php?page=luxureat-content-seed')); exit;
    });
}

luxureat_preparation_ignore_hook('admin_post_luxureat_content_seed', function () {
    if (!current_user_can('manage_options') || !current_user_can('upload_files') || !current_user_can('unfiltered_html')) wp_die('Permission denied.', '', array('response' => 403));
    check_admin_referer('luxureat-content-seed');
    try { luxureat_prepare_seed_batch(); }
    catch (Throwable $error) { wp_die(esc_html($error->getMessage()), 'Content migration stopped', array('response' => 500)); }
    wp_safe_redirect(admin_url('tools.php?page=luxureat-content-seed')); exit;
});
