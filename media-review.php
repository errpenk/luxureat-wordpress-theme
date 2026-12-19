<?php
defined('ABSPATH') || exit;

// Explicit, version-checked WordPress edits; this tool never imports default content.
function luxureat_media_review_plan($input) {
    if (!current_user_can('manage_options') || !is_array($input) || ($input['version'] ?? null) !== 1) return new WP_Error('review_input', '无权操作或文件格式不正确。');
    $plan = array('media' => array(), 'posts' => array(), 'products' => array());
    foreach ($plan as $kind => $_) {
        $rows = $input[$kind] ?? array();
        if (!is_array($rows) || count($rows) > ($kind === 'media' ? 1000 : 25)) return new WP_Error('review_limit', '请拆分文件后重试。');
        $seen = array();
        foreach ($rows as $row) {
            if (!is_array($row) || !is_int($row['id'] ?? null) || isset($seen[$row['id']])) return new WP_Error('review_identity', '记录 ID 不正确或重复。');
            $id = $row['id']; $seen[$id] = true; $post = get_post($id);
            if (!$post || !current_user_can('edit_post', $id)) return new WP_Error('review_permission', '记录不可编辑：' . $id);
            if ($kind === 'media') {
                if ($post->post_type !== 'attachment' || strpos((string) get_post_mime_type($id), 'image/') !== 0 || !is_string($row['alt'] ?? null) || !preg_match('/\p{Han}/u', $row['alt']) || strlen($row['alt']) > 1500 || $row['alt'] !== wp_strip_all_tags($row['alt'])) return new WP_Error('review_alt', '图片 ALT 必须是中文纯文本：' . $id);
                $current = (string) get_post_meta($id, '_wp_attachment_image_alt', true);
                if ($current === $row['alt']) continue;
                if (!is_string($row['expectedAlt'] ?? null) || $current !== $row['expectedAlt']) return new WP_Error('review_conflict', '图片已被另一窗口修改：' . $id);
                $plan[$kind][] = $row;
                continue;
            }
            if (!in_array($post->post_type, array('post', 'page', 'wp_block'), true) || $post->post_status !== 'publish' || $post->post_password !== '') return new WP_Error('review_status', '只处理已公开发布的内容：' . $id);
            if ($kind === 'posts') {
                if (!current_user_can('unfiltered_html') || !is_string($row['content'] ?? null) || strlen($row['content']) > 2000000) return new WP_Error('review_content', '正文不可写入：' . $id);
                if ($post->post_content === $row['content']) continue;
                if (!is_string($row['expectedHash'] ?? null) || !hash_equals(hash('sha256', $post->post_content), $row['expectedHash'])) return new WP_Error('review_conflict', '正文已被另一窗口修改：' . $id);
                $plan[$kind][] = $row;
                continue;
            }
            $raw = get_post_meta($id, '_luxureat_product_data', true);
            $data = is_string($raw) ? json_decode($raw, true) : null;
            if (get_post_meta($id, '_luxureat_kind', true) !== 'product' || !is_array($data) || (!is_array($row['alts'] ?? $row['fillMedia'] ?? null) && !isset($row['moveStoryToShowcase']))) return new WP_Error('review_product', '产品媒体字段不可读取：' . $id);
            $next = $data;
            if (isset($row['moveStoryToShowcase'])) {
                if ($row['moveStoryToShowcase'] !== true || !current_user_can('upload_files') || isset($row['alts']) || isset($row['fillMedia'])) return new WP_Error('review_product', '请单独校验影像位置：' . $id);
                if (empty($data['storyMedia']) && !empty($data['showcaseMedia'])) continue;
                if (empty($data['storyMedia']) || !is_array($data['storyMedia']) || !empty($data['showcaseMedia']) || !empty($data['showcaseVideoUrls'])) return new WP_Error('review_conflict', '说明影像为空或展示区已有影像：' . $id);
                $next['showcaseMedia'] = $data['storyMedia'];
                $next['storyMedia'] = array();
                foreach ($data['mediaAttachmentIds'] ?? array() as $path => $attachment) {
                    if (strpos($path, 'showcaseMedia/') === 0) return new WP_Error('review_conflict', '展示区已有附件：' . $id);
                    if (strpos($path, 'storyMedia/') !== 0) continue;
                    $next['mediaAttachmentIds']['showcaseMedia/' . substr($path, strlen('storyMedia/'))] = $attachment;
                    unset($next['mediaAttachmentIds'][$path]);
                }
            } elseif (isset($row['fillMedia'])) {
                $groups = $row['fillMedia'];
                if (!current_user_can('upload_files') || !is_array($groups) || !$groups || isset($row['alts'])) return new WP_Error('review_product', '请单独校验产品影像：' . $id);
                $fields = array('groups' => array());
                foreach ($groups as $group => $items) {
                    if (!in_array($group, array('storyMedia', 'storageImages'), true) || !is_array($items) || !$items) return new WP_Error('review_product', '仅可补充产品说明和料理与保存影像：' . $id);
                    $fields['groups'][$group] = '1';
                    foreach ($items as $item) {
                        if (!is_array($item) || !in_array($item['type'] ?? null, array('image', 'video'), true)) return new WP_Error('review_product', '产品影像格式不正确：' . $id);
                        $fields[$group][] = array('_key' => 'new') + $item;
                    }
                }
                $next = luxureat_product_editor_data($post, $fields);
                if (is_wp_error($next)) return $next;
                foreach ($groups as $group => $items) {
                    if (!empty($data[$group]) && $data[$group] !== $next[$group]) return new WP_Error('review_conflict', '产品已有影像，请在产品编辑页调整：' . $id);
                }
            }
            foreach (($row['alts'] ?? array()) as $group => $alts) {
                if (!in_array($group, array('gallery', 'showcaseMedia', 'storyMedia', 'storageImages'), true) || !is_array($alts)) return new WP_Error('review_product', '只允许修改产品图片 ALT：' . $id);
                foreach ($alts as $index => $alt) {
                    if (!ctype_digit((string) $index) || !isset($data[$group][(int) $index]) || !is_string($alt) || !preg_match('/\p{Han}/u', $alt) || strlen($alt) > 1500 || $alt !== wp_strip_all_tags($alt)) return new WP_Error('review_product', '产品图片 ALT 不正确：' . $id);
                    if ($group === 'gallery') $next['galleryAlts'][(int) $index] = $alt;
                    else $next[$group][(int) $index]['alt'] = $alt;
                }
            }
            if ($next === $data) continue;
            if (!is_string($row['expectedHash'] ?? null) || !hash_equals(hash('sha256', $raw), $row['expectedHash'])) return new WP_Error('review_conflict', '产品媒体已被另一窗口修改：' . $id);
            $plan[$kind][] = array('id' => $id, 'before' => $raw, 'raw' => wp_json_encode($next, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
    }
    return $plan;
}

add_action('admin_post_luxureat_media_review_export', function () {
    if (!current_user_can('manage_options')) wp_die('无权操作。', '', array('response' => 403));
    check_admin_referer('luxureat-media-review-export');
    $result = array('version' => 1, 'media' => array(), 'posts' => array());
    foreach (get_posts(array('post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => 'image', 'numberposts' => -1)) as $post) {
        $result['media'][] = array('id' => $post->ID, 'title' => $post->post_title, 'alt' => (string) get_post_meta($post->ID, '_wp_attachment_image_alt', true), 'url' => wp_get_attachment_url($post->ID), 'aliases' => get_post_meta($post->ID, '_luxureat_legacy_paths', true), 'metadata' => wp_get_attachment_metadata($post->ID));
    }
    foreach (get_posts(array('post_type' => array('post', 'page', 'wp_block'), 'post_status' => 'publish', 'has_password' => false, 'numberposts' => -1)) as $post) {
        if (!current_user_can('edit_post', $post->ID) || $post->post_password !== '') continue;
        $raw = (string) get_post_meta($post->ID, '_luxureat_product_data', true);
        $result['posts'][] = array('id' => $post->ID, 'type' => $post->post_type, 'title' => $post->post_title, 'content' => $post->post_content, 'contentHash' => hash('sha256', $post->post_content), 'thumbnailId' => (int) get_post_thumbnail_id($post->ID), 'kind' => get_post_meta($post->ID, '_luxureat_kind', true), 'lang' => get_post_meta($post->ID, '_luxureat_lang', true), 'source' => get_post_meta($post->ID, '_luxureat_source_id', true), 'product' => $raw ? json_decode($raw, true) : null, 'productHash' => hash('sha256', $raw));
    }
    nocache_headers();
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="luxureat-media-review.json"');
    echo wp_json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
});

// Offer mobile variants only for the current WordPress portrait, on explicit
// administrator request. Never generate files during a visitor's page load.
function luxureat_portrait_ids() {
    $ids = array();
    foreach (luxureat_migration_pages() as $page) {
        if ($page->post_status !== 'publish' || $page->post_password !== '' || strpos($page->post_content, 'heritage-portrait') === false) continue;
        $tags = new WP_HTML_Tag_Processor($page->post_content);
        while ($tags->next_tag(array('tag_name' => 'FIGURE', 'class_name' => 'heritage-portrait'))) {
            if (!$tags->next_tag('IMG')) break;
            $attrs = luxureat_native_image_attributes($tags->get_attribute('src'));
            if ($attrs && current_user_can('edit_post', $attrs['id'])) $ids[$attrs['id']] = $attrs['id'];
        }
    }
    return $ids;
}

function luxureat_portrait_sizes($id) {
    $path = get_attached_file($id);
    $meta = wp_get_attachment_metadata($id);
    if (!$path || !is_file($path) || empty($meta['width']) || !wp_attachment_is_image($id)) return false;
    $before = $meta;
    $needed = array();
    foreach (array(368, 552) as $width) {
        $key = 'luxureat-portrait-' . $width;
        if ($meta['width'] <= $width || !empty($meta['sizes'][$key])) continue;
        $needed[$key] = array('width' => $width, 'height' => 0, 'crop' => false);
    }
    if (!$needed) return true;
    $editor = wp_get_image_editor($path);
    if (is_wp_error($editor)) return false;
    $sizes = $editor->multi_resize($needed);
    if (is_wp_error($sizes) || !$sizes || $before !== wp_get_attachment_metadata($id)) return false;
    foreach ($sizes as $key => $size) $meta['sizes'][$key] = $size;
    if (!wp_update_attachment_metadata($id, $meta)) return false;
    return count($sizes) === count($needed);
}

add_action('admin_menu', function () {
    add_management_page('媒体与标签校对', '媒体与标签校对', 'manage_options', 'luxureat-media-review', function () {
        if (!current_user_can('manage_options')) return;
        echo '<div class="wrap"><h1>媒体与标签校对</h1><p>先导出当前 WordPress 记录，核对图片与正文后上传修改文件。文件必须带原版本；遇到冲突会保留服务器内容。产品可用 fillMedia 补充空白的产品说明影像和料理与保存影像，字段使用产品编辑器中的媒体库 ID。单独设置 moveStoryToShowcase 为 true 可将整组说明影像移至空白的产品展示区。正文和产品每批各最多 25 条，图片每批最多 1000 条；重复提交已保存的内容会跳过。</p>';
        echo '<p><a class="button" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=luxureat_media_review_export'), 'luxureat-media-review-export')) . '">导出当前图片与正文记录</a></p>';
        $portraits = luxureat_portrait_ids();
        foreach ($portraits as $id) {
            echo '<form method="post"><p>' . esc_html(wp_basename(get_attached_file($id))) . ' ';
            wp_nonce_field('luxureat-portrait-' . $id);
            echo '<button class="button" name="portrait_size" value="' . (int) $id . '">生成 368 和 552 像素竖图（保留原图）</button></p></form>';
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['portrait_size'])) {
            $id = absint($_POST['portrait_size']);
            check_admin_referer('luxureat-portrait-' . $id);
            echo isset($portraits[$id]) && current_user_can('upload_files') && luxureat_portrait_sizes($id)
                ? '<p>竖图尺寸已就绪。</p>' : '<p>未能生成全部尺寸，请核对媒体库。</p>';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_admin_referer('luxureat-media-review');
            $file = $_FILES['review_file'] ?? array();
            $payload = (($file['error'] ?? -1) === UPLOAD_ERR_OK && ($file['size'] ?? 0) <= 8000000 && is_uploaded_file($file['tmp_name'])) ? json_decode(file_get_contents($file['tmp_name']), true) : null;
            $plan = luxureat_media_review_plan($payload);
            if (is_wp_error($plan)) echo '<div class="notice notice-error"><p>' . esc_html($plan->get_error_message()) . '</p></div>';
            else {
                $count = array_map('count', $plan);
                if (($_POST['review_mode'] ?? '') === 'apply') {
                    $saved = array(); $failed = null;
                    foreach ($plan['media'] as $row) {
                        update_post_meta($row['id'], '_wp_attachment_image_alt', wp_slash($row['alt']), $row['expectedAlt']);
                        if (get_post_meta($row['id'], '_wp_attachment_image_alt', true) !== $row['alt']) { $failed = new WP_Error('review_write', '图片保存失败或已被修改：' . $row['id']); break; }
                        $saved[] = $row['id'];
                    }
                    foreach ($failed ? array() : $plan['products'] as $row) {
                        update_post_meta($row['id'], '_luxureat_product_data', wp_slash($row['raw']), $row['before']);
                        if (get_post_meta($row['id'], '_luxureat_product_data', true) !== $row['raw']) { $failed = new WP_Error('review_write', '产品媒体保存失败或已被修改：' . $row['id']); break; }
                        $saved[] = $row['id'];
                    }
                    foreach ($failed ? array() : $plan['posts'] as $row) {
                        if (!hash_equals(hash('sha256', get_post($row['id'])->post_content), $row['expectedHash'])) { $failed = new WP_Error('review_conflict', '正文已被另一窗口修改：' . $row['id']); break; }
                        $updated = wp_update_post(wp_slash(array('ID' => $row['id'], 'post_content' => $row['content'])), true);
                        if (is_wp_error($updated)) { $failed = $updated; break; }
                        $saved[] = $row['id'];
                    }
                    if (function_exists('wp_cache_clear_cache')) wp_cache_clear_cache();
                    echo '<div class="notice ' . ($failed ? 'notice-error' : 'notice-success') . '"><p>' . ($failed ? esc_html($failed->get_error_message()) : '修改已保存。') . ' 已保存 ID：' . esc_html(implode(', ', $saved)) . '</p></div>';
                } else echo '<div class="notice notice-success"><p>校验通过。图片 ALT：' . (int) $count['media'] . '，正文：' . (int) $count['posts'] . '，产品媒体：' . (int) $count['products'] . '。</p></div>';
            }
        }
        echo '<form method="post" enctype="multipart/form-data">';
        wp_nonce_field('luxureat-media-review');
        echo '<p><label>已核对的 JSON 文件 <input type="file" name="review_file" accept=".json,application/json" required></label></p><p><button class="button" name="review_mode" value="validate">校验文件</button> <button class="button button-primary" name="review_mode" value="apply">保存已核对的修改</button></p></form></div>';
    });
});
