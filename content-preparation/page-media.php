<?php
defined('ABSPATH') || exit;

function luxureat_prepare_page_media_manifest() {
    $data = json_decode(file_get_contents(__DIR__ . '/page-media-manifest.json'), true);
    if (!is_array($data) || ($data['version'] ?? 0) !== 1 || count($data['records'] ?? array()) !== 26 || count($data['assets'] ?? array()) !== 396) throw new RuntimeException('Invalid audited page media manifest.');
    return $data;
}

function luxureat_prepare_page_theme_media_refs($body) {
    preg_match_all('~https?://[a-zA-Z0-9.:-]+/wp-content/themes/(?:luxureat-wordpress-theme|luxureat-static)/assets/((?:media|documents)/[a-zA-Z0-9/._-]+)~', $body, $matches, PREG_SET_ORDER);
    return array_map(function ($match) { return array('url' => $match[0], 'path' => $match[1]); }, $matches);
}

function luxureat_prepare_seed_page_media($originals = false) {
    luxureat_prepare_seed_acquire_lock(); $log = array();
    try {
        $manifest = luxureat_prepare_page_media_manifest(); $index = luxureat_prepare_seed_hash_index(); $remaining = $originals ? 5 : 0;
        if ($originals) {
            foreach ($manifest['assets'] as $path => $asset) if (!luxureat_prepare_seed_attachment($path, $asset, $index, $remaining, $log)) break;
            return $log;
        }
        $completed = 0;
        foreach ($manifest['records'] as $record) {
            $matches = get_posts(array('post_type' => 'page', 'post_status' => array_keys(get_post_stati()), 'numberposts' => -1, 'meta_key' => '_luxureat_migration_route', 'meta_value' => $record['route']));
            if (count($matches) !== 1) throw new RuntimeException('Ambiguous page identity: ' . $record['route']);
            $post = $matches[0];
            if ($post->post_status !== 'publish' || $post->post_password !== '') continue;
            $before = $post->post_content;
            // Materialize the existing responsive delivery before replacing its theme URLs.
            $current_uri = get_template_directory_uri();
            $prepared = str_replace(dirname($current_uri) . '/luxureat-wordpress-theme', $current_uri, $before);
            $prepared = luxureat_prepare_page_image_sizes($prepared);
            $urls = array(); $mapping = array();
            foreach (luxureat_prepare_page_theme_media_refs($prepared) as $ref) {
                $path = $ref['path'];
                if (in_array($path, $manifest['uiIcons'], true)) continue;
                if (!in_array($path, $record['paths'], true) || !isset($manifest['assets'][$path]) || wp_parse_url($ref['url'], PHP_URL_HOST) !== wp_parse_url(home_url(), PHP_URL_HOST)) throw new RuntimeException('Unreviewed page media: ' . $path);
                $id = luxureat_prepare_seed_attachment($path, $manifest['assets'][$path], $index, $remaining, $log);
                if (!$id) throw new RuntimeException('Import page originals first: ' . $path);
                $type = wp_check_filetype($path)['type'];
                $url = luxureat_prepare_product_attachment_url($id, strpos($type, 'image/') === 0 ? 'image' : $type);
                if (is_wp_error($url)) throw new RuntimeException($url->get_error_message());
                $urls[$ref['url']] = $url;
                $mapping[$path] = array('attachmentId' => $id, 'url' => $url, 'sha256' => $manifest['assets'][$path]['sha256']);
            }
            $after = strtr($prepared, $urls);
            if ($after === $before) continue;
            $owned = get_post_meta($post->ID, '_luxureat_media_ids', true);
            $old_mapping = get_post_meta($post->ID, '_luxureat_page_media', true);
            $owned_before = $owned; $mapping_before = $old_mapping;
            if (($owned !== '' && !is_array($owned)) || ($old_mapping !== '' && !is_array($old_mapping))) throw new RuntimeException('Invalid page media associations.');
            $owned = is_array($owned) ? $owned : array(); $old_mapping = is_array($old_mapping) ? $old_mapping : array();
            foreach ($mapping as $path => $value) if (isset($old_mapping[$path]) && $old_mapping[$path] !== $value) throw new RuntimeException('Existing page media mapping differs; preserve it for review.');
            $ids = array_values(array_unique(array_column($mapping, 'attachmentId')));
            foreach ($ids as $id) { $used = get_post_meta($id, '_luxureat_used_by', true); if ($used !== '' && !is_array($used)) throw new RuntimeException('Invalid shared attachment usage.'); }
            $backup = 'luxureat_page_media_before_20261207_' . $post->ID;
            if (get_option($backup, null) === null && !add_option($backup, array('body' => $before, 'media_ids' => $owned, 'mapping' => $old_mapping), '', false)) throw new RuntimeException('Could not retain original page body.');
            clean_post_cache($post->ID); $current = get_post($post->ID);
            if ($current->post_status !== 'publish' || $current->post_password !== '' || $current->post_content !== $before || $current->post_modified !== $post->post_modified || get_post_meta($post->ID, '_luxureat_page_media', true) !== $mapping_before || get_post_meta($post->ID, '_luxureat_media_ids', true) !== $owned_before) throw new RuntimeException('Page changed during media preparation.');
            update_post_meta($post->ID, '_luxureat_media_ids', array_values(array_unique(array_merge($owned, $ids))));
            foreach ($ids as $id) { $used = get_post_meta($id, '_luxureat_used_by', true); update_post_meta($id, '_luxureat_used_by', array_values(array_unique(array_merge(is_array($used) ? $used : array(), array($post->ID))))); }
            if ($mapping + $old_mapping !== $old_mapping && !update_post_meta($post->ID, '_luxureat_page_media', $mapping + $old_mapping)) throw new RuntimeException('Could not save page media associations.');
            $saved = wp_update_post(wp_slash(array('ID' => $post->ID, 'post_content' => $after, 'post_date' => $post->post_date, 'post_date_gmt' => $post->post_date_gmt, 'edit_date' => true)), true);
            if (is_wp_error($saved)) throw new RuntimeException($saved->get_error_message());
            if (get_post($post->ID)->post_content !== $after) throw new RuntimeException('WordPress changed page media markup.');
            $log[] = array('action' => 'page_media', 'id' => $post->ID, 'route' => $record['route'], 'roles' => count($mapping), 'before_sha256' => hash('sha256', $before), 'after_sha256' => hash('sha256', $after));
            if (++$completed >= 2) break;
        }
        return $log;
    } finally {
        if ($log) { $history = get_option('luxureat_seed_log', array()); $history[] = array('at' => gmdate('c'), 'records' => $log); update_option('luxureat_seed_log', $history, false); }
        delete_option('luxureat_seed_lock');
    }
}

function luxureat_prepare_page_controls_from_template($source, $content) {
    preg_match_all('~<section class="lux-newsletter(?: [^"]*)?"[^>]*>.*?</section>~s', $source, $source_sections);
    $newsletters = array();
    foreach ($source_sections[0] as $section) if (preg_match('~aria-labelledby="([^"]+)"~', $section, $id)) $newsletters[$id[1]] = $section;
    $content = preg_replace_callback('~<section class="lux-newsletter(?: [^"]*)?"[^>]*>.*?</section>~s', function ($match) use ($newsletters) {
        $native = $match[0];
        if (stripos($native, '<form') !== false || strpos($native, 'data-newsletter-feedback') === false || strpos($native, '<label') === false) return $native;
        if (!preg_match('~aria-labelledby="([^"]+)"~', $native, $id) || !isset($newsletters[$id[1]]) || !preg_match('~<div class="lux-newsletter-copy">(.*?)</div>~s', $native, $copy)) throw new RuntimeException('Unreviewed newsletter structure; preserve it for review.');
        $widget = luxureat_prepare_migration_extract('<!-- lux:header:end -->' . $newsletters[$id[1]] . '<!-- lux:footer:start -->');
        if (is_wp_error($widget)) throw new RuntimeException('Unsupported newsletter template.');
        preg_match('~^<section\b[^>]*>~', $native, $opening);
        $widget = preg_replace_callback('~^<section\b[^>]*>~', function () use ($opening) { return $opening[0]; }, $widget, 1);
        $widget = preg_replace_callback('~<div class="lux-newsletter-copy">.*?</div>~s', function () use ($copy) { return '<div class="lux-newsletter-copy">' . $copy[1] . '</div>'; }, $widget, 1);
        // Keep manual WP media; only the known interface envelope receives current UI attributes.
        $icon = '~<img\b(?=[^>]*class="[^"]*\blux-newsletter-icon\b)[^>]*>~';
        if (!preg_match($icon, $native, $image)) $widget = preg_replace($icon, '', $widget, 1);
        elseif (strpos($image[0], '/newsletter-envelope-gold.svg') === false) $widget = preg_replace_callback($icon, function () use ($image) { return $image[0]; }, $widget, 1);
        return $widget;
    }, $content);
    if (strpos($content, '<strong data-caviar-count>53</strong>') !== false && strpos($content, 'data-caviar-filter="packaging"') === false && preg_match('~<button\b(?=[^>]*data-caviar-filter-group="category")(?=[^>]*data-caviar-filter="packaging")[^>]*>.*?</button>~s', $source, $button)) {
        $content = preg_replace_callback('~(<div class="lux-product-filter-list">)(.*?)(</div>)~s', function ($match) use ($button) {
            if (strpos($match[2], 'data-caviar-filter-group="category"') === false) throw new RuntimeException('Unreviewed category control structure.');
            return $match[1] . rtrim($match[2]) . "\n" . $button[0] . "\n" . $match[3];
        }, $content, 1);
        if (preg_match('~<strong data-caviar-count>(\d+)</strong>~', $source, $count)) $content = str_replace('<strong data-caviar-count>53</strong>', '<strong data-caviar-count>' . $count[1] . '</strong>', $content);
    }
    return $content;
}

function luxureat_prepare_seed_page_controls() {
    luxureat_prepare_seed_acquire_lock(); $log = array();
    try {
        foreach (luxureat_prepare_migration_manifest() as $route => $item) {
            if (!in_array($route, array('zh', 'en', 'zh/product', 'en/product'), true)) continue;
            $matches = get_posts(array('post_type' => 'page', 'post_status' => array_keys(get_post_stati()), 'numberposts' => -1, 'meta_key' => '_luxureat_migration_route', 'meta_value' => $route));
            if (count($matches) !== 1) throw new RuntimeException('Ambiguous page identity: ' . $route);
            $post = $matches[0];
            if ($post->post_status !== 'publish' || $post->post_password !== '') continue;
            $file = realpath(get_template_directory() . '/' . $item['file']);
            $root = realpath(get_template_directory() . '/pages');
            if (!$root || !$file || strpos($file, $root . DIRECTORY_SEPARATOR) !== 0) throw new RuntimeException('Invalid reviewed page template.');
            $source = file_get_contents($file);
            $after = luxureat_prepare_page_controls_from_template($source, $post->post_content);
            if ($after === $post->post_content) continue;
            if (strpos($after, '<?') !== false) throw new RuntimeException('Unsupported page control markup.');
            $backup = 'luxureat_page_controls_before_20261207_' . $post->ID;
            if (get_option($backup, null) === null && !add_option($backup, $post->post_content, '', false)) throw new RuntimeException('Could not retain original page controls.');
            clean_post_cache($post->ID); $current = get_post($post->ID);
            if ($current->post_status !== 'publish' || $current->post_password !== '' || $current->post_content !== $post->post_content || $current->post_modified !== $post->post_modified) throw new RuntimeException('Page changed during control preparation.');
            $saved = wp_update_post(wp_slash(array('ID' => $post->ID, 'post_content' => $after, 'post_date' => $post->post_date, 'post_date_gmt' => $post->post_date_gmt, 'edit_date' => true)), true);
            if (is_wp_error($saved)) throw new RuntimeException($saved->get_error_message());
            if (get_post($post->ID)->post_content !== $after) throw new RuntimeException('WordPress changed page control markup.');
            $log[] = array('action' => 'page_controls', 'id' => $post->ID, 'route' => $route, 'source_sha256' => hash('sha256', $source), 'before_sha256' => hash('sha256', $post->post_content), 'after_sha256' => hash('sha256', $after));
            if (count($log) >= 2) break;
        }
        return $log;
    } finally {
        if ($log) { $history = get_option('luxureat_seed_log', array()); $history[] = array('at' => gmdate('c'), 'records' => $log); update_option('luxureat_seed_log', $history, false); }
        delete_option('luxureat_seed_lock');
    }
}

foreach (array('page_originals', 'page_media', 'page_controls') as $page_action) {
    luxureat_preparation_ignore_hook('admin_post_luxureat_' . $page_action, function () use ($page_action) {
        if (!current_user_can('manage_options') || !current_user_can('upload_files') || !current_user_can('unfiltered_html')) wp_die('Permission denied.', '', array('response' => 403));
        check_admin_referer('luxureat-' . str_replace('_', '-', $page_action));
        try { if ($page_action === 'page_controls') luxureat_prepare_seed_page_controls(); else luxureat_prepare_seed_page_media($page_action === 'page_originals'); }
        catch (Throwable $error) { wp_die(esc_html($error->getMessage()), 'Content migration stopped', array('response' => 500)); }
        wp_safe_redirect(admin_url('tools.php?page=luxureat-content-seed')); exit;
    });
}
