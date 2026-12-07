<?php
defined('ABSPATH') || exit;

function luxureat_prepare_recipe_editor_fields() {
    return array('region' => '参考产区', 'oil' => '推荐用油', 'professionalTip' => '专业提示', 'foodSafety' => '食品安全', 'allergens' => '过敏原提示', 'substitutions' => '可替换食材', 'products' => '相关产品文字', 'nutritionNote' => '独立营养说明');
}

luxureat_preparation_ignore_hook('add_meta_boxes_post', function ($post) {
    if (get_post_meta($post->ID, '_luxureat_kind', true) !== 'recipe') return;
    add_meta_box('luxureat-recipe-presentation', 'LuxurEat 食谱与媒体', function ($post) {
        $raw = get_post_meta($post->ID, '_luxureat_recipe_data', true); $data = json_decode($raw, true);
        if (!is_array($data)) { echo '<p>食谱字段尚未完成准备，原内容已保留。</p>'; return; }
        wp_nonce_field('luxureat-recipe-editor', 'luxureat_recipe_nonce');
        echo '<div id="luxureat-recipe-editor" data-editor-prefix="luxureat_recipe"><input type="hidden" name="luxureat_recipe[version]" value="' . esc_attr(hash('sha256', $raw)) . '"><p>标题、摘要、正文中的时间、食材、步骤、营养数据、特色图片和 Yoast 使用原有编辑栏。视频和相关阅读分别选择；只影响当前语言的食谱。</p>';
        foreach (array('order' => '排列顺序', 'eyebrow' => '食谱眉题', 'productCategories' => '相关产品分类 ID（英文逗号分隔）') as $key => $label) {
            $value = $key === 'productCategories' ? implode(', ', $data[$key] ?? array()) : ($data[$key] ?? '');
            echo '<p><label>' . esc_html($label) . '<br><input class="widefat" name="luxureat_recipe[' . esc_attr($key) . ']" value="' . esc_attr($value) . '"></label></p>';
        }
        foreach (luxureat_prepare_recipe_editor_fields() as $key => $label) echo '<p><label>' . esc_html($label) . '<br><textarea class="widefat" rows="3" name="luxureat_recipe[recipe][' . esc_attr($key) . ']">' . esc_textarea($data['recipe'][$key] ?? '') . '</textarea></label></p>';
        echo '<details><summary><strong>主视频与封面</strong></summary>';
        luxureat_prepare_product_editor_row('video', 0, array_merge($data['video'] ?? array(), array('_mime' => 'video', 'src' => $data['video']['attachmentId'] ?? '', 'poster' => $data['video']['posterAttachmentId'] ?? '')), array('src' => '主视频（清空则移除）', 'poster' => '独立视频封面（清空则跟随特色图片）', 'description' => '视频图注', 'creator' => '创作者署名', 'source' => '原始来源链接'), 'luxureat_recipe');
        echo '</details>';
        foreach (array('extraVideos' => array('其他视频与顺序', array('src' => '视频', 'ratio' => '宽高比')), 'relatedKnowledge' => array('相关阅读', array('label' => '链接文字', 'href' => '链接地址'))) as $group => [$label, $fields]) {
            $rows = $group === 'extraVideos' ? ($data['extraVideoIds'] ?? array()) : ($data[$group] ?? array());
            echo '<details data-product-group="' . esc_attr($group) . '"><summary><strong>' . esc_html($label) . '（' . count($rows) . ' 项）</strong></summary><input type="hidden" name="luxureat_recipe[groups][' . esc_attr($group) . ']" value="1"><div data-product-rows>';
            foreach ($rows as $index => $row) {
                if ($group === 'extraVideos') $row = array('src' => $row, 'ratio' => $data['extraVideoRatios'][$index], '_mime' => 'video');
                $row['_key'] = $index; luxureat_prepare_product_editor_row($group, $index, $row, $fields, 'luxureat_recipe');
            }
            echo '</div><button type="button" class="button" data-product-add>添加一项</button><template>';
            luxureat_prepare_product_editor_row($group, '__INDEX__', array('_mime' => $group === 'extraVideos' ? 'video' : '', 'ratio' => 1), $fields, 'luxureat_recipe');
            echo '</template></details>';
        }
        echo '</div>';
    }, 'post', 'normal');
});

luxureat_preparation_ignore_hook('admin_enqueue_scripts', function ($hook) {
    if (!in_array($hook, array('post.php', 'post-new.php'), true)) return;
    $post = get_post();
    if (!$post || get_post_meta($post->ID, '_luxureat_kind', true) !== 'recipe') return;
    wp_enqueue_media(array('post' => $post->ID));
    wp_enqueue_script('luxureat-product-editor', get_template_directory_uri() . '/assets/js/product-editor.js', array('media-editor'), filemtime(__DIR__ . '/assets/js/product-editor.js'), true);
});

function luxureat_prepare_recipe_editor_data($post, $input) {
    $data = json_decode(get_post_meta($post->ID, '_luxureat_recipe_data', true), true);
    if (!is_array($data) || !is_array($input)) return new WP_Error('luxureat_recipe_fields', 'Invalid recipe fields.');
    foreach (array('eyebrow', 'order', 'productCategories') as $key) if (array_key_exists($key, $input)) {
        if (!is_string($input[$key])) return new WP_Error('luxureat_recipe_fields', 'Invalid recipe text.');
        $value = sanitize_text_field($input[$key]);
        if ($key === 'order') {
            if (!preg_match('/^-?\d+$/', $value) || abs((float) $value) > 2147483647) return new WP_Error('luxureat_recipe_fields', 'Invalid recipe order.');
            $value = (int) $value;
        } elseif ($key === 'productCategories') {
            $value = $value === '' ? array() : array_map('trim', explode(',', $value));
            foreach ($value as $id) if (!preg_match('/^[a-z0-9-]+$/', $id)) return new WP_Error('luxureat_recipe_fields', 'Invalid category ID.');
            if (!in_array($data['productCategory'] ?? '', $value, true)) $data['productCategory'] = $value[0] ?? '';
        }
        $data[$key] = $value;
    }
    if (isset($input['recipe'])) {
        if (!is_array($input['recipe'])) return new WP_Error('luxureat_recipe_fields', 'Invalid recipe notes.');
        foreach (luxureat_prepare_recipe_editor_fields() as $key => $unused) if (array_key_exists($key, $input['recipe'])) {
            if (!is_string($input['recipe'][$key])) return new WP_Error('luxureat_recipe_fields', 'Invalid recipe note.');
            $data['recipe'][$key] = sanitize_textarea_field($input['recipe'][$key]);
        }
    }
    if (isset($input['video'])) {
        $row = $input['video'][0] ?? null;
        if (!is_array($row) || !is_string($row['src'] ?? null)) return new WP_Error('luxureat_recipe_fields', 'Invalid primary video.');
        if ($row['src'] === '') unset($data['video']);
        else {
            $url = luxureat_prepare_product_attachment_url($row['src'], 'video'); if (is_wp_error($url)) return $url;
            $data['video'] = array_merge($data['video'] ?? array(), array('src' => $url, 'attachmentId' => (int) $row['src']));
            foreach (array('description', 'creator', 'source') as $key) if (array_key_exists($key, $row)) {
                if (!is_string($row[$key])) return new WP_Error('luxureat_recipe_fields', 'Invalid video text.');
                $value = sanitize_textarea_field($row[$key]);
                if ($key === 'source' && $value !== '' && (!preg_match('~^https?://~i', $value) || preg_match('/[\x00-\x20\\\\]/', $value))) return new WP_Error('luxureat_recipe_fields', 'Invalid video source URL.');
                $data['video'][$key] = $key === 'source' ? esc_url_raw($value, array('http', 'https')) : $value;
            }
            if (array_key_exists('poster', $row)) {
                if ($row['poster'] === '') unset($data['video']['posterAttachmentId']);
                else { $poster = luxureat_prepare_product_attachment_url($row['poster'], 'image'); if (is_wp_error($poster)) return $poster; $data['video']['posterAttachmentId'] = (int) $row['poster']; }
            }
        }
    }
    $groups = $input['groups'] ?? array(); if (!is_array($groups)) return new WP_Error('luxureat_recipe_fields', 'Invalid recipe groups.');
    foreach (array('extraVideos', 'relatedKnowledge') as $group) {
        if (!isset($groups[$group])) continue;
        $rows = $input[$group] ?? array(); if (!is_array($rows) || count($rows) > 100) return new WP_Error('luxureat_recipe_fields', 'Invalid recipe rows.');
        $values = array(); $ratios = array(); $urls = array(); $seen = array();
        foreach ($rows as $row) {
            if (!is_array($row) || !is_string($row['_key'] ?? null)) return new WP_Error('luxureat_recipe_fields', 'Invalid recipe row.');
            $key = $row['_key']; $old = $group === 'extraVideos' ? ($data['extraVideoIds'] ?? array()) : ($data[$group] ?? array());
            if ($key !== 'new' && (!ctype_digit($key) || !array_key_exists((int) $key, $old) || isset($seen[$key]))) return new WP_Error('luxureat_recipe_fields', 'Recipe row changed.');
            if ($key !== 'new') $seen[$key] = true;
            if ($group === 'extraVideos') {
                $url = luxureat_prepare_product_attachment_url($row['src'] ?? 0, 'video'); if (is_wp_error($url)) return $url;
                $ratio = $row['ratio'] ?? null; if (!is_string($ratio) || !is_numeric($ratio) || !is_finite((float) $ratio) || (float) $ratio <= 0) return new WP_Error('luxureat_recipe_fields', 'Invalid video ratio.');
                $values[] = (int) $row['src']; $ratios[] = (float) $ratio; $urls[] = $url;
            } else {
                if (!is_string($row['label'] ?? null) || !is_string($row['href'] ?? null) || !preg_match('~^(?:/(?!/)|https?://)~i', $row['href']) || preg_match('/[\x00-\x20\\\\]/', $row['href'])) return new WP_Error('luxureat_recipe_fields', 'Invalid related URL.');
                $item = $key !== 'new' ? $old[(int) $key] : array();
                $item['label'] = sanitize_text_field($row['label']); $item['href'] = esc_url_raw($row['href'], array('http', 'https'));
                if ($item['href'] === '') return new WP_Error('luxureat_recipe_fields', 'Invalid related URL.');
                $values[] = $item;
            }
        }
        if ($group === 'extraVideos') { $data['extraVideoIds'] = $values; $data['extraVideoRatios'] = $ratios; $data['extraVideos'] = $urls; }
        else $data[$group] = $values;
    }
    return $data;
}

luxureat_preparation_ignore_hook('save_post_post', function ($id, $post) {
    if (get_post_meta($id, '_luxureat_kind', true) !== 'recipe' || wp_is_post_revision($id) || wp_is_post_autosave($id) || !current_user_can('edit_post', $id)) return;
    $nonce = $_POST['luxureat_recipe_nonce'] ?? '';
    if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'luxureat-recipe-editor') || !isset($_POST['luxureat_recipe'])) return;
    $input = wp_unslash($_POST['luxureat_recipe']); $before = get_post_meta($id, '_luxureat_recipe_data', true);
    $valid = is_array($input) && is_string($input['version'] ?? null) && hash_equals(hash('sha256', $before), $input['version']);
    $data = $valid ? luxureat_prepare_recipe_editor_data($post, $input) : new WP_Error('luxureat_recipe_changed', 'Recipe changed while editing.');
    if (!is_wp_error($data)) {
        $after = wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($after === $before || update_post_meta($id, '_luxureat_recipe_data', wp_slash($after), $before)) return;
    }
    luxureat_preparation_filter('redirect_post_location', function ($url) { return add_query_arg('luxureat_recipe_error', '1', $url); });
}, 10, 2);
luxureat_preparation_ignore_hook('admin_notices', function () {
    if (($_GET['luxureat_recipe_error'] ?? '') === '1') echo '<div class="notice notice-error"><p>食谱展示字段未保存：请检查媒体类型、链接、比例及顺序，或重新载入其他窗口已修改的记录。原展示字段已保留。</p></div>';
});
