<?php
defined('ABSPATH') || exit;

function luxureat_prepare_event_editor_fields() {
    return array('eyebrow' => '活动眉题', 'category' => '显示分类', 'subtitle' => '副标题', 'cardTitle' => '独立卡片标题', 'galleryTitle' => '图库活动标题', 'date' => '完整显示日期', 'dateIso' => '简短显示日期', 'location' => '场馆名称', 'city' => '城市', 'posterAlt' => '轮播海报 ALT', 'tagline' => '首页活动标语', 'closing' => '首页结语', 'detail' => '活动详情按钮', 'mapTitle' => '地图链接提示', 'calendarTitle' => '日历链接提示');
}

luxureat_preparation_ignore_hook('add_meta_boxes_post', function ($post) {
    if (get_post_meta($post->ID, '_luxureat_kind', true) !== 'event') return;
    add_meta_box('luxureat-event-presentation', 'LuxurEat 活动与媒体', function ($post) {
        $raw = get_post_meta($post->ID, '_luxureat_event_data', true); $data = json_decode($raw, true); $lang = get_post_meta($post->ID, '_luxureat_lang', true);
        if (!is_array($data) || !is_array($data[$lang] ?? null)) { echo '<p>活动字段无法读取，原内容已保留。</p>'; return; }
        $copy = $data[$lang]; $cover = $data['brandCardImage'] ?? $data['cardImage'] ?? $data['image'] ?? $data['poster'] ?? '';
        $roles = $data['featuredRoles'] ?? array_keys(array_filter(array_intersect_key($data, luxureat_prepare_event_media_roles()), function ($url) use ($cover) { return $url === $cover; }));
        wp_nonce_field('luxureat-event-editor', 'luxureat_event_nonce');
        echo '<div id="luxureat-event-editor" data-editor-prefix="luxureat_event"><input type="hidden" name="luxureat_event[version]" value="' . esc_attr(hash('sha256', $raw)) . '"><p>完整标题、摘要、活动正文、引用、正文视频和图注、特色图片及 Yoast 使用原有编辑栏。海报、宽图、缩略图和日历文件分别选择；独立首页介绍和短标题保留各自用途。</p>';
        foreach (array('order' => '排列顺序', 'startDate' => '开始日期 YYYY-MM-DD', 'endDate' => '结束日期 YYYY-MM-DD', 'mapQuery' => '地图搜索地址', 'mapHref' => '独立地图网址（留空时按地址搜索）', 'displayWidth' => '轮播图显示宽度', 'displayHeight' => '轮播图显示高度') as $key => $label) echo '<p><label>' . esc_html($label) . '<br><input class="widefat" name="luxureat_event[' . esc_attr($key) . ']" value="' . esc_attr($data[$key] ?? '') . '"></label></p>';
        foreach (array(0 => '经度', 1 => '纬度') as $index => $label) echo '<p><label>' . esc_html($label) . '<br><input class="widefat" name="luxureat_event[coordinates][' . (int) $index . ']" value="' . esc_attr($data['coordinates'][$index] ?? '') . '"></label></p>';
        $independent = $copy['independentTitle'] ?? (($copy['title'] ?? '') !== ($copy['articleTitle'] ?? ''));
        echo '<p><label><input type="checkbox" name="luxureat_event[independentTitle]" value="1"' . checked($independent, true, false) . '>使用独立列表短标题（不勾选时跟随文章标题）</label><br><textarea class="widefat" rows="2" aria-label="独立列表短标题" name="luxureat_event[copy][title]">' . esc_textarea($copy['title'] ?? '') . '</textarea></p>';
        foreach (luxureat_prepare_event_editor_fields() as $key => $label) echo '<p><label>' . esc_html($label) . '<br><textarea class="widefat" rows="2" name="luxureat_event[copy][' . esc_attr($key) . ']">' . esc_textarea($copy[$key] ?? '') . '</textarea></label></p>';
        echo '<p><label>首页活动介绍（段落之间留一空行）<br><textarea class="widefat" rows="6" name="luxureat_event[paragraphs]">' . esc_textarea(implode("\n\n", $copy['paragraphs'] ?? array())) . '</textarea></label></p><details><summary><strong>分用途媒体与日历</strong></summary>';
        $labels = array('image' => '活动原图', 'cardImage' => '卡片宽图', 'brandCardImage' => '首页展会卡片', 'previewImage' => '阅读页首图', 'poster' => '活动海报', 'displayPoster' => '轮播显示图', 'thumbnail' => '轮播缩略图', 'calendar' => '日历 ICS 文件');
        foreach (luxureat_prepare_event_media_roles() as $key => $type) {
            echo '<div data-event-media-role="' . esc_attr($key) . '">';
            luxureat_prepare_product_editor_row($key, 0, array('_mime' => $type, 'src' => $data['mediaAttachmentIds'][$key] ?? ''), array('src' => $labels[$key]), 'luxureat_event');
            if ($key !== 'calendar') echo '<p><label><input data-follow-featured type="checkbox" name="luxureat_event[featuredRoles][]" value="' . esc_attr($key) . '"' . checked(in_array($key, $roles, true), true, false) . '>此处跟随特色图片</label></p>';
            echo '</div>';
        }
        echo '</details></div>';
    }, 'post', 'normal');
});

luxureat_preparation_ignore_hook('admin_enqueue_scripts', function ($hook) {
    if (!in_array($hook, array('post.php', 'post-new.php'), true)) return;
    $post = get_post(); if (!$post || get_post_meta($post->ID, '_luxureat_kind', true) !== 'event') return;
    wp_enqueue_media(array('post' => $post->ID));
    wp_enqueue_script('luxureat-product-editor', get_template_directory_uri() . '/assets/js/product-editor.js', array('media-editor'), filemtime(__DIR__ . '/assets/js/product-editor.js'), true);
});

function luxureat_prepare_event_editor_data($post, $input) {
    $data = json_decode(get_post_meta($post->ID, '_luxureat_event_data', true), true); $lang = get_post_meta($post->ID, '_luxureat_lang', true);
    if (!is_array($data) || !is_array($input) || !is_array($data[$lang] ?? null)) return new WP_Error('luxureat_event_fields', 'Invalid event fields.');
    foreach (array('order', 'startDate', 'endDate', 'mapQuery', 'displayWidth', 'displayHeight') as $key) if (array_key_exists($key, $input)) {
        if (!is_string($input[$key])) return new WP_Error('luxureat_event_fields', 'Invalid event field.');
        $value = sanitize_text_field($input[$key]);
        if (in_array($key, array('startDate', 'endDate'), true)) {
            if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) return new WP_Error('luxureat_event_fields', 'Invalid event date.');
        } elseif ($key !== 'mapQuery') {
            if (!preg_match('/^-?\d+$/', $value) || abs((float) $value) > 2147483647 || ($key !== 'order' && (int) $value < 1)) return new WP_Error('luxureat_event_fields', 'Invalid event order/dimensions.');
            $value = (int) $value;
        }
        $data[$key] = $value;
    }
    if (($data['startDate'] ?? '') > ($data['endDate'] ?? '')) return new WP_Error('luxureat_event_fields', 'Event ends before its start.');
    if (array_key_exists('mapHref', $input)) {
        $url = $input['mapHref'];
        if (!is_string($url) || ($url !== '' && (!preg_match('~^https?://~i', $url) || preg_match('/[\x00-\x20\\\\]/', $url)))) return new WP_Error('luxureat_event_fields', 'Invalid map URL.');
        if ($url === '') unset($data['mapHref']);
        else {
            $data['mapHref'] = esc_url_raw($url, array('http', 'https'));
            if ($data['mapHref'] === '') return new WP_Error('luxureat_event_fields', 'Invalid map URL.');
        }
    }
    if (isset($input['coordinates'])) {
        if (!is_array($input['coordinates']) || count($input['coordinates']) !== 2) return new WP_Error('luxureat_event_fields', 'Invalid coordinates.');
        foreach (array(0 => 180, 1 => 90) as $index => $limit) {
            $value = $input['coordinates'][$index] ?? null;
            if (!is_string($value) || !is_numeric($value) || !is_finite((float) $value) || abs((float) $value) > $limit) return new WP_Error('luxureat_event_fields', 'Invalid coordinates.');
            $data['coordinates'][$index] = (float) $value;
        }
    }
    $copy = $data[$lang];
    if (isset($input['copy'])) {
        if (!is_array($input['copy'])) return new WP_Error('luxureat_event_fields', 'Invalid event text.');
        foreach (array_merge(array('title' => 'Short title'), luxureat_prepare_event_editor_fields()) as $key => $label) if (array_key_exists($key, $input['copy'])) {
            if (!is_string($input['copy'][$key])) return new WP_Error('luxureat_event_fields', 'Invalid event text.');
            $copy[$key] = sanitize_textarea_field($input['copy'][$key]);
        }
    }
    if (array_key_exists('version', $input)) $copy['independentTitle'] = !empty($input['independentTitle']);
    if (!empty($copy['independentTitle']) && empty($copy['title'])) return new WP_Error('luxureat_event_fields', 'Independent short title is empty.');
    if (array_key_exists('paragraphs', $input)) {
        if (!is_string($input['paragraphs'])) return new WP_Error('luxureat_event_fields', 'Invalid home paragraphs.');
        $text = sanitize_textarea_field($input['paragraphs']);
        $copy['paragraphs'] = $text === '' ? array() : preg_split('/\n\s*\n/', $text);
    }
    $data[$lang] = $copy;
    if (array_key_exists('version', $input)) {
        $roles = $input['featuredRoles'] ?? array();
        if (!is_array($roles)) return new WP_Error('luxureat_event_fields', 'Invalid featured roles.');
        foreach ($roles as $role) if (!is_string($role) || $role === 'calendar' || !isset(luxureat_prepare_event_media_roles()[$role])) return new WP_Error('luxureat_event_fields', 'Invalid featured role.');
        $data['featuredRoles'] = array_values(array_unique($roles));
    }
    foreach (luxureat_prepare_event_media_roles() as $key => $type) if (isset($input[$key])) {
        $id = $input[$key][0]['src'] ?? null;
        if (!is_string($id)) return new WP_Error('luxureat_event_fields', 'Invalid media ID.');
        if ($id === '') { unset($data[$key], $data['mediaAttachmentIds'][$key]); continue; }
        $url = luxureat_prepare_product_attachment_url($id, $type); if (is_wp_error($url)) return $url;
        $data[$key] = $url; $data['mediaAttachmentIds'][$key] = (int) $id;
    }
    return $data;
}

luxureat_preparation_ignore_hook('save_post_post', function ($id, $post) {
    if (get_post_meta($id, '_luxureat_kind', true) !== 'event' || wp_is_post_revision($id) || wp_is_post_autosave($id) || !current_user_can('edit_post', $id)) return;
    $nonce = $_POST['luxureat_event_nonce'] ?? '';
    if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'luxureat-event-editor') || !isset($_POST['luxureat_event'])) return;
    $input = wp_unslash($_POST['luxureat_event']); $before = get_post_meta($id, '_luxureat_event_data', true);
    $valid = is_array($input) && is_string($input['version'] ?? null) && hash_equals(hash('sha256', $before), $input['version']);
    $data = $valid ? luxureat_prepare_event_editor_data($post, $input) : new WP_Error('luxureat_event_changed', 'Event changed while editing.');
    if (!is_wp_error($data)) {
        $after = wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($after === $before || update_post_meta($id, '_luxureat_event_data', wp_slash($after), $before)) return;
    }
    luxureat_preparation_filter('redirect_post_location', function ($url) { return add_query_arg('luxureat_event_error', '1', $url); });
}, 10, 2);
luxureat_preparation_ignore_hook('admin_notices', function () {
    if (($_GET['luxureat_event_error'] ?? '') === '1') echo '<div class="notice notice-error"><p>活动展示字段未保存：请检查日期先后、位置、媒体类型和短标题，或重新载入其他窗口已修改的记录。原展示字段已保留。</p></div>';
});
