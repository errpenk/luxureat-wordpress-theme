<?php
defined('ABSPATH') || exit;

add_filter('attachment_fields_to_edit', function ($fields, $post) {
    if ($post->post_mime_type !== 'application/pdf') return $fields;
    $current = get_post_meta($post->ID, '_luxureat_document_language', true);
    $html = '<select name="attachments[' . (int) $post->ID . '][luxureat_document_language]">';
    foreach (array('' => '未标注', 'zh' => '中文', 'en' => 'English') as $value => $label) $html .= '<option value="' . esc_attr($value) . '"' . selected($current, $value, false) . '>' . esc_html($label) . '</option>';
    $fields['luxureat_document_language'] = array('label' => '资料语言', 'input' => 'html', 'html' => $html . '</select>', 'helps' => '用于产品下载链接的语种提示，不改变 PDF 文件。');
    return $fields;
}, 10, 2);

add_filter('attachment_fields_to_save', function ($post, $attachment) {
    $value = $attachment['luxureat_document_language'] ?? null;
    if (get_post_mime_type($post['ID']) === 'application/pdf' && current_user_can('edit_post', $post['ID']) && in_array($value, array('', 'zh', 'en'), true)) update_post_meta($post['ID'], '_luxureat_document_language', $value);
    return $post;
}, 10, 2);

function luxureat_product_editor_fields() {
    return array('order' => '排列顺序（数字越小越靠前）', 'sku' => 'SKU', 'eyebrow' => '产品小标题', 'cardDesc' => '卡片独立摘要', 'unit' => '规格文字', 'manufacturer' => '生产商', 'brand' => '品牌', 'series' => '系列', 'category' => '主分类 ID', 'categories' => '分类 ID（英文逗号分隔）', 'typeKey' => '类型 ID', 'mainIngredients' => '主要成分', 'amount' => '价格数值', 'currency' => '货币', 'priceLabel' => '价格标签', 'videoNotes' => '视频说明', 'storageNotes' => '保存与使用说明', 'defaultFormat' => '默认规格 ID');
}

function luxureat_product_editor_groups() {
    return array(
        'gallery' => array('产品相册', array('src' => '图片', 'alt' => '此处图片 ALT')),
        'showcaseMedia' => array('产品展示影像', array('type' => '类型', 'src' => '原图 / 视频', 'poster' => '视频封面', 'ratio' => '宽高比', 'alt' => '此处图片 ALT')),
        'storyMedia' => array('产品说明影像', array('type' => '类型', 'src' => '原图 / 视频', 'poster' => '视频封面', 'ratio' => '宽高比', 'alt' => '此处图片 ALT')),
        'storageImages' => array('料理与保存影像', array('type' => '类型', 'src' => '桌面图 / 视频', 'poster' => '视频封面', 'mobileSrc' => '手机图', 'thumbSrc' => '缩略图', 'alt' => '此处图片 ALT')),
        'videoUrls' => array('产品视频', array('src' => '视频')),
        'showcaseVideoUrls' => array('独立展示视频', array('src' => '视频', 'ratio' => '宽高比')),
        'formats' => array('包装规格', array('id' => 'ID', 'label' => '显示名称', 'details' => '规格说明')),
        'relatedLinks' => array('详情页相关阅读', array('label' => '链接文字', 'href' => '链接地址')),
        'relatedGuideLinks' => array('弹层相关阅读', array('label' => '链接文字', 'href' => '链接地址')),
    );
}

function luxureat_product_editor_row($group, $index, $row, $fields, $prefix = 'luxureat_product') {
    echo '<div data-product-row data-media-type="' . esc_attr($row['_mime'] ?? '') . '" style="border:1px solid #ccd0d4;padding:12px;margin:8px 0"><input type="hidden" data-product-field="_key" name="' . esc_attr($prefix) . '[' . esc_attr($group) . '][' . esc_attr($index) . '][_key]" value="' . esc_attr($row['_key'] ?? 'new') . '">';
    foreach ($fields as $key => $label) {
        $name = $prefix . '[' . $group . '][' . $index . '][' . $key . ']';
        $media = in_array($key, array('src', 'poster', 'mobileSrc', 'thumbSrc'), true);
        echo '<p>' . ($media ? '<span>' . esc_html($label) . '</span>' : '<label>' . esc_html($label)) . '<br>';
        if ($key === 'type') echo '<select data-product-field="type" name="' . esc_attr($name) . '"><option value="image"' . selected($row[$key] ?? 'image', 'image', false) . '>图片</option><option value="video"' . selected($row[$key] ?? 'image', 'video', false) . '>视频</option></select>';
        else {
            echo '<input class="widefat" data-product-field="' . esc_attr($key) . '" name="' . esc_attr($name) . '" value="' . esc_attr(is_float($row[$key] ?? null) ? wp_json_encode($row[$key]) : ($row[$key] ?? '')) . '"' . ($media ? ' type="hidden"' : '') . '>';
            if ($media) {
                $attachment = !empty($row[$key]) ? get_post((int) $row[$key]) : null;
                echo '<span data-product-media-label>' . esc_html($attachment ? $attachment->post_title . ' (#' . $attachment->ID . ')' : '尚未选择') . '</span> <button type="button" class="button" data-product-media="' . esc_attr($key) . '">从媒体库选择</button> <button type="button" class="button-link" data-product-media-clear>清空</button>';
            }
        }
        echo ($media ? '' : '</label>') . '</p>';
    }
    if (in_array($prefix, array('luxureat_event', 'luxureat_story', 'luxureat_page_background'), true) || in_array($group, array('brochure', 'cataloguePdf', 'specificationPdf', 'video'), true)) { echo '</div>'; return; }
    echo '<p><button type="button" class="button" data-product-move="up">上移</button> <button type="button" class="button" data-product-move="down">下移</button> <button type="button" class="button-link-delete" data-product-remove>移除这一项</button></p></div>';
}

add_action('add_meta_boxes_post', function ($post) {
    if (get_post_meta($post->ID, '_luxureat_kind', true) !== 'product') return;
    add_meta_box('luxureat-product-presentation', 'LuxurEat 产品与媒体', function ($post) {
        $raw = get_post_meta($post->ID, '_luxureat_product_data', true);
        $data = json_decode($raw, true);
        if (!is_array($data)) { echo '<p>产品字段无法读取，原记录已保留。</p>'; return; }
        $ids = $data['mediaAttachmentIds'] ?? luxureat_product_media_ids($post, $data);
        if (is_wp_error($ids)) { echo '<p>' . esc_html($ids->get_error_message()) . '</p>'; return; }
        wp_nonce_field('luxureat-product-editor', 'luxureat_product_nonce');
        echo '<div id="luxureat-product-editor"><input type="hidden" name="luxureat_product[version]" value="' . esc_attr(hash('sha256', $raw)) . '"><p>标题、摘要、正文、特色图片和 Yoast 使用原有编辑栏。相册、手机图、缩略图、视频封面和 PDF 分别选择；此处 ALT 只影响当前产品的这一处图片。</p>';
        foreach (luxureat_product_editor_fields() as $key => $label) {
            $value = $key === 'categories' ? implode(', ', $data[$key] ?? array()) : ($data[$key] ?? '');
            echo '<p><label>' . esc_html($label) . '<br><textarea class="widefat" rows="' . (in_array($key, array('cardDesc', 'mainIngredients', 'videoNotes', 'storageNotes'), true) ? 3 : 1) . '" name="luxureat_product[' . esc_attr($key) . ']">' . esc_textarea((string) $value) . '</textarea></label></p>';
        }
        echo '<p><label><input type="checkbox" name="luxureat_product[catalogOnly]" value="1"' . checked(!empty($data['catalogOnly']), true, false) . '>仅展示目录 / 询价</label></p>';
        echo '<p><label><input type="checkbox" name="luxureat_product[catalogAutoLinks]" value="1"' . checked(!empty($data['catalogAutoLinks']), true, false) . '>正文首次提及品牌或产品小标题时，自动链接到对应产品目录</label></p>';
        echo '<p><label>弹层相关阅读标题<br><input class="widefat" name="luxureat_product[relatedGuideTitle]" value="' . esc_attr($data['relatedContent']['title'] ?? '') . '"></label></p>';
        echo '<p><label><input type="checkbox" name="luxureat_product[followCover]" value="1"' . checked(!isset($data['galleryIds']) && isset($data['gallery'][0]) && $data['gallery'][0] === ($data['image'] ?? ''), true, false) . '>相册第一张跟随特色图片</label></p>';
        foreach (luxureat_product_editor_groups() as $group => [$label, $fields]) {
            $rows = $group === 'relatedGuideLinks' ? array_map(function ($link) { return array('label' => $link[0], 'href' => $link[1]); }, $data['relatedContent']['links'] ?? array()) : ($data[$group] ?? array());
            echo '<details data-product-group="' . esc_attr($group) . '"><summary><strong>' . esc_html($label) . '（' . count($rows) . ' 项）</strong></summary><input type="hidden" name="luxureat_product[groups][' . esc_attr($group) . ']" value="1"><div data-product-rows>';
            foreach ($rows as $index => $row) {
                if (in_array($group, array('gallery', 'videoUrls', 'showcaseVideoUrls'), true)) $row = array('src' => $ids[$group . '/' . $index] ?? '', 'alt' => $data['galleryAlts'][$index] ?? '', 'ratio' => $data['showcaseVideoRatios'][$index] ?? '');
                else foreach (array('src', 'poster', 'mobileSrc', 'thumbSrc') as $key) if (isset($fields[$key])) $row[$key] = $ids[$group . '/' . $index . '/' . $key] ?? '';
                $row['_key'] = $index;
                luxureat_product_editor_row($group, $index, $row, $fields);
            }
            echo '</div><button type="button" class="button" data-product-add>添加一项</button><template>';
            luxureat_product_editor_row($group, '__INDEX__', array('type' => 'image', 'ratio' => '1'), $fields);
            echo '</template></details>';
        }
        echo '<details><summary><strong>PDF 下载</strong></summary>';
        foreach (array('brochure' => '品牌手册', 'cataloguePdf' => '产品目录', 'specificationPdf' => '包装规格表') as $key => $label) luxureat_product_editor_row($key, 0, array('src' => $ids[$key] ?? ''), array('src' => $label));
        echo '</details></div>';
    }, 'post', 'normal');
});

add_action('admin_enqueue_scripts', function ($hook) {
    if (!in_array($hook, array('post.php', 'post-new.php'), true)) return;
    $post = get_post();
    if (!$post || get_post_meta($post->ID, '_luxureat_kind', true) !== 'product') return;
    wp_enqueue_media(array('post' => $post->ID));
    wp_enqueue_script('luxureat-product-editor', get_template_directory_uri() . '/assets/js/product-editor.js', array('media-editor'), filemtime(__DIR__ . '/assets/js/product-editor.js'), true);
});

function luxureat_product_editor_data($post, $input) {
    $data = json_decode(get_post_meta($post->ID, '_luxureat_product_data', true), true);
    if (!is_array($data) || !is_array($input)) return new WP_Error('luxureat_product_fields', 'Invalid product fields.');
    foreach (luxureat_product_editor_fields() as $key => $label) {
        if (!array_key_exists($key, $input)) continue;
        if (!is_string($input[$key])) return new WP_Error('luxureat_product_fields', 'Invalid product text.');
        $value = sanitize_textarea_field($input[$key]);
        if ($key === 'order') {
            if (!preg_match('/^-?\d+$/', $value) || abs((float) $value) > 2147483647) return new WP_Error('luxureat_product_fields', 'Invalid order.');
            $value = (int) $value;
        } elseif ($key === 'amount') {
            if ($value !== '' && (!is_numeric($value) || !is_finite((float) $value) || (float) $value < 0)) return new WP_Error('luxureat_product_fields', 'Invalid amount.');
            if ($value !== '') $value = (float) $value;
        } elseif ($key === 'categories') {
            $value = $value === '' ? array() : array_map('trim', explode(',', $value));
            foreach ($value as $category) if (!preg_match('/^[a-z0-9-]+$/', $category)) return new WP_Error('luxureat_product_fields', 'Invalid category ID.');
        } elseif (in_array($key, array('category', 'typeKey'), true) && $value !== '' && !preg_match('/^[a-z0-9-]+$/', $value)) return new WP_Error('luxureat_product_fields', 'Invalid category/type ID.');
        $data[$key] = $value;
    }
    if (array_key_exists('version', $input)) {
        $data['catalogOnly'] = !empty($input['catalogOnly']);
        $data['catalogAutoLinks'] = !empty($input['catalogAutoLinks']);
    }
    $ids = $data['mediaAttachmentIds'] ?? array();
    $groups = $input['groups'] ?? array();
    if (!is_array($groups)) return new WP_Error('luxureat_product_fields', 'Invalid product groups.');
    foreach (luxureat_product_editor_groups() as $group => [$label, $fields]) {
        if (!isset($groups[$group])) continue;
        $rows = $input[$group] ?? array();
        if (!is_array($rows) || count($rows) > 100) return new WP_Error('luxureat_product_fields', 'Invalid product rows.');
        $old = $data[$group] ?? array(); $saved = array(); $seen = array(); $alts = array(); $ratios = array();
        foreach ($ids as $path => $id) if (strpos($path, $group . '/') === 0) unset($ids[$path]);
        foreach (array_values($rows) as $index => $row) {
            if (!is_array($row) || !is_string($row['_key'] ?? null)) return new WP_Error('luxureat_product_fields', 'Invalid product row.');
            $key = $row['_key'];
            if ($key !== 'new' && (!ctype_digit($key) || isset($seen[$key]) || !array_key_exists((int) $key, $old))) {
                if ($group !== 'relatedGuideLinks' || !ctype_digit($key) || isset($seen[$key]) || !isset($data['relatedContent']['links'][(int) $key])) return new WP_Error('luxureat_product_fields', 'Product row changed.');
            }
            if ($key !== 'new') $seen[$key] = true;
            $item = $key !== 'new' && isset($old[(int) $key]) && is_array($old[(int) $key]) ? $old[(int) $key] : array();
            $type = in_array($group, array('videoUrls', 'showcaseVideoUrls'), true) ? 'video' : ($row['type'] ?? 'image');
            if (!is_string($type) || !in_array($type, array('image', 'video'), true)) return new WP_Error('luxureat_product_fields', 'Invalid media type.');
            foreach ($fields as $field => $unused) {
                if (!is_string($row[$field] ?? null)) return new WP_Error('luxureat_product_fields', 'Missing product row field.');
                $value = $row[$field];
                if (in_array($field, array('src', 'poster', 'mobileSrc', 'thumbSrc'), true)) {
                    if ($value === '') { if ($field === 'src') return new WP_Error('luxureat_product_fields', 'Choose media or remove the empty row.'); unset($item[$field]); continue; }
                    if (!ctype_digit($value) || (int) $value < 1) return new WP_Error('luxureat_product_fields', 'Invalid media ID.');
                    $url = luxureat_product_attachment_url((int) $value, $field === 'src' ? $type : 'image');
                    if (is_wp_error($url)) return $url;
                    $ids[$group . '/' . $index . (in_array($group, array('gallery', 'videoUrls', 'showcaseVideoUrls'), true) ? '' : '/' . $field)] = (int) $value;
                    $item[$field] = $url;
                } elseif ($field === 'ratio') {
                    if (!is_numeric($value) || !is_finite((float) $value) || (float) $value <= 0) return new WP_Error('luxureat_product_fields', 'Invalid media ratio.');
                    $item[$field] = (float) $value;
                } elseif ($field === 'href') {
                    if (!preg_match('~^(?:/(?!/)|https?://)~i', $value) || preg_match('/[\x00-\x20\\\\]/', $value)) return new WP_Error('luxureat_product_fields', 'Invalid related URL.');
                    $item[$field] = esc_url_raw($value, array('http', 'https'));
                    if ($item[$field] === '') return new WP_Error('luxureat_product_fields', 'Invalid related URL.');
                } elseif ($field === 'id') {
                    if (!preg_match('/^[a-z0-9-]+$/', $value)) return new WP_Error('luxureat_product_fields', 'Invalid format ID.');
                    $item[$field] = $value;
                } else $item[$field] = sanitize_textarea_field($value);
            }
            if (isset($item['alt']) && $item['alt'] === '') unset($item['alt']);
            if (in_array($group, array('gallery', 'videoUrls', 'showcaseVideoUrls'), true)) {
                $saved[] = $item['src'];
                if (isset($item['alt'])) $alts[$index] = $item['alt'];
                if (isset($item['ratio'])) $ratios[] = $item['ratio'];
            } elseif ($group === 'relatedGuideLinks') $saved[] = array($item['label'], $item['href']);
            else {
                if (isset($fields['type'])) $item['type'] = $type;
                if ($group === 'storageImages' && $type === 'image' && empty($item['mobileSrc'])) $item['mobileSrc'] = $item['src'];
                $saved[] = $item;
            }
        }
        if ($group === 'relatedGuideLinks') $data['relatedContent']['links'] = $saved;
        else $data[$group] = $saved;
        if ($group === 'gallery') {
            $data['galleryAlts'] = $alts;
            $data['galleryIds'] = array_values(array_filter($ids, function ($path) { return strpos($path, 'gallery/') === 0; }, ARRAY_FILTER_USE_KEY));
            if (!empty($input['followCover']) && $saved) { $data['gallery'][0] = $data['image'] ?? ''; unset($data['galleryIds']); }
        }
        if ($group === 'showcaseVideoUrls') $data['showcaseVideoRatios'] = $ratios;
    }
    foreach (array('brochure', 'cataloguePdf', 'specificationPdf') as $key) {
        if (!isset($input[$key])) continue;
        $value = $input[$key][0]['src'] ?? null;
        if (!is_string($value) || ($value !== '' && (!ctype_digit($value) || (int) $value < 1))) return new WP_Error('luxureat_product_fields', 'Invalid PDF ID.');
        if ($value === '') { unset($data[$key], $ids[$key]); continue; }
        $url = luxureat_product_attachment_url((int) $value, 'application/pdf');
        if (is_wp_error($url)) return $url;
        $data[$key] = $url; $ids[$key] = (int) $value;
    }
    if (array_key_exists('relatedGuideTitle', $input)) {
        if (!is_string($input['relatedGuideTitle'])) return new WP_Error('luxureat_product_fields', 'Invalid related title.');
        $data['relatedContent']['title'] = sanitize_text_field($input['relatedGuideTitle']);
    }
    if (!empty($data['formats'])) {
        $formats = array_column($data['formats'], 'id');
        if (count($formats) !== count(array_unique($formats)) || !in_array($data['defaultFormat'] ?? null, $formats, true)) return new WP_Error('luxureat_product_fields', 'Default format must match one unique format ID.');
    }
    $data['mediaAttachmentIds'] = $ids;
    return $data;
}

add_action('save_post_post', function ($id, $post) {
    if (get_post_meta($id, '_luxureat_kind', true) !== 'product' || wp_is_post_revision($id) || wp_is_post_autosave($id) || !current_user_can('edit_post', $id)) return;
    $nonce = $_POST['luxureat_product_nonce'] ?? '';
    if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'luxureat-product-editor') || !isset($_POST['luxureat_product'])) return;
    $input = wp_unslash($_POST['luxureat_product']);
    $before = get_post_meta($id, '_luxureat_product_data', true);
    $valid = is_array($input) && is_string($input['version'] ?? null) && hash_equals(hash('sha256', $before), $input['version']);
    $data = $valid ? luxureat_product_editor_data($post, $input) : new WP_Error('luxureat_product_changed', 'Product changed while editing.');
    if (!is_wp_error($data)) {
        $after = wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($after === $before || update_post_meta($id, '_luxureat_product_data', wp_slash($after), $before)) return;
    }
    add_filter('redirect_post_location', function ($url) { return add_query_arg('luxureat_product_error', '1', $url); });
}, 10, 2);

add_action('admin_notices', function () {
    if (($_GET['luxureat_product_error'] ?? '') === '1') echo '<div class="notice notice-error"><p>产品展示字段未保存：请检查媒体类型、规格、链接和顺序；也可能已被另一窗口修改。原有展示字段已保留，请重新载入后再编辑。</p></div>';
});
