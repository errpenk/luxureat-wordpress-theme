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

add_action('admin_menu', function () {
    add_management_page('媒体与标签校对', '媒体与标签校对', 'manage_options', 'luxureat-media-review', function () {
        if (!current_user_can('manage_options')) return;
        echo '<div class="wrap"><h1>媒体与标签校对</h1><p>先导出当前 WordPress 记录，核对图片与正文后上传修改文件。文件必须带原版本；遇到冲突会保留服务器内容。产品可用 fillMedia 补充空白的产品说明影像和料理与保存影像，字段使用产品编辑器中的媒体库 ID。单独设置 moveStoryToShowcase 为 true 可将整组说明影像移至空白的产品展示区。正文和产品每批各最多 25 条，图片每批最多 1000 条；重复提交已保存的内容会跳过。</p>';
        echo '<p><a class="button" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=luxureat_media_review_export'), 'luxureat-media-review-export')) . '">导出当前图片与正文记录</a></p>';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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

// Temporary supervised bilingual editorial pass. Only an administrator can preview and apply a local file.
function lux_copy_snapshot($post) {
    $id = $post->ID;
    $raw = (string) get_post_meta($id, '_luxureat_product_data', true);
    $prod = json_decode($raw, true);
    $seo = array();
    foreach (array('title','metadesc','focuskw','opengraph-title','opengraph-description','opengraph-image','opengraph-image-id','twitter-title','twitter-description','twitter-image','twitter-image-id') as $field) {
        if (metadata_exists('post',$id,'_yoast_wpseo_'.$field)) $seo[$field] = get_post_meta($id,'_yoast_wpseo_'.$field,true);
    }
    $geo = get_post_meta($id, $post->post_type==='page' ? 'baiduseo_geo_page':'baiduseo_geo_post',true);
    $graph = $geo['form']['customSchemaJson'] ?? '';
    $tags = $post->post_type==='post' ? wp_get_post_tags($id,array('fields'=>'names')) : array();
    return array(
        'seo'=>$seo, 'tags'=>$tags, 'graph'=>$graph,
        'id'=>$id, 'title'=>$post->post_title, 'excerpt'=>$post->post_excerpt, 'body'=>$post->post_content,
        'route'=>get_post_meta($id, $post->post_type === 'page' ? '_luxureat_migration_route' : '_luxureat_route', true),
        'type'=>$post->post_type, 'kind'=>get_post_meta($id, '_luxureat_kind', true),
        'product'=>is_array($prod) ? array_intersect_key($prod,array_flip(array('catalogAutoLinks','cardDesc','title','desc','brand','eyebrow','relatedContent','relatedLinks'))) : null,
        'version'=>hash('sha256', serialize(array($post->post_title,$post->post_excerpt,$post->post_content,$raw,$seo,$tags,$graph)))
    );
}
function lux_copy_allowed($post) {
    return $post && in_array($post->post_type, array('post','page'),true) && $post->post_status==='publish' &&
        $post->post_password==='' && current_user_can('manage_options') && current_user_can('unfiltered_html') && current_user_can('edit_post',$post->ID);
}
add_action('admin_post_lux_copy_export', function(){
    check_admin_referer('lux-copy-export');
    if (!current_user_can('manage_options') || !current_user_can('unfiltered_html')) wp_die('Forbidden');
    $items = array();
    foreach (get_posts(array('post_type'=>array('page','post'),'post_status'=>'publish','has_password'=>false,'numberposts'=>-1)) as $p) {
        if (lux_copy_allowed($p)) $items[] = lux_copy_snapshot($p);
    }
    nocache_headers();
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="lux-copy-review.json"');
    echo wp_json_encode($items,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
});
add_action('wp_ajax_lux_copy_edit', function(){
    check_ajax_referer('lux-copy', 'token');
    if (!current_user_can('manage_options') || !current_user_can('unfiltered_html')) wp_send_json_error('Forbidden');
    $batch = json_decode(wp_unslash($_POST['items'] ?? ''), true);
    if (!is_array($batch) || empty($batch) || count($batch)>10) wp_send_json_error('Batch');
    $do_save = ($_POST['op'] ?? '')==='save';
    $done = array();
    foreach ($batch as $row) {
        $id = absint($row['id'] ?? 0);
        $p = get_post($id);
        if (!$id || !lux_copy_allowed($p) || wp_check_post_lock($id)) wp_send_json_error("Unavailable $id");
        $snap = lux_copy_snapshot($p);
        $edit = array('ID'=>$id);
        $changes = $row['set'] ?? null;
        if (!is_array($changes) || !$changes || $snap['route'] !== ($row['route'] ?? null)) wp_send_json_error("Record $id");
        $raw = (string) get_post_meta($id,'_luxureat_product_data',true);
        $product = json_decode($raw);
        $meta = false;
        $others = array();
        $tags = null;
        $geoKey = $p->post_type==='page' ? 'baiduseo_geo_page':'baiduseo_geo_post';
        foreach (array('seo','geo','tags') as $field) {
            if (!isset($changes[$field])) continue;
            $values=$changes[$field];
            if (!is_array($values) || (!$values && $field!=='tags')) wp_send_json_error("Empty $field $id");
            if ($field==='tags') {
                if ($p->post_type!=='post' || ($snap['kind']!=='blog' && array_diff($values,$snap['tags'])) || count($values)>24 || !current_user_can('edit_posts')) wp_send_json_error("Tags $id");
                foreach ($values as $v) if (!is_string($v) || !trim($v) || sanitize_text_field($v)!==$v) wp_send_json_error("Tag $id");
                $prev=$snap['tags']; sort($prev); sort($values);
                if ($prev!==$values) $tags=$values;
            } elseif ($field==='seo') {
                foreach ($values as $key=>$v) {
                    if (!in_array($key,array('title','metadesc','focuskw','opengraph-title','opengraph-description','twitter-title','twitter-description','opengraph-image','twitter-image','opengraph-image-id','twitter-image-id'),true)
                        || !is_string($v) || !trim($v) || strlen($v)>1500 || wp_strip_all_tags($v)!==$v) wp_send_json_error("SEO $id");
                    if (substr($key,-6)==='-image' && strpos($v,home_url('/wp-content/uploads/'))!==0) wp_send_json_error("Image $id");
                    if (substr($key,-9)==='-image-id' && !wp_attachment_is_image((int)$v)) wp_send_json_error("Attachment $id");
                    if (($snap['seo'][$key]??null)!==$v) $others['_yoast_wpseo_'.$key]=$v;
                }
            } else {
                $geo=get_post_meta($id,$geoKey,true);
                $schema=json_decode($snap['graph']);
                if (!is_object($schema)) wp_send_json_error("Graph $id");
                $nodes=$schema->{'@graph'} ?? array($schema);
                $url=luxureat_static_url($snap['route']);
                $found=false; $changed=false;
                foreach ($nodes as $node) {
                    if (($node->url??'')!==$url || !in_array($node->{'@type'}??'',array('Product','CollectionPage','AboutPage','NewsArticle','WebPage','ContactPage','Article'),true)) continue;
                    $found=true;
                    foreach ($values as $key=>$v) {
                        if ($key==='keywords' && $snap['kind']==='blog' && is_array($v) && $v===($changes['tags']??$snap['tags'])) {
                            if (($node->keywords??null)!==$v) { $node->keywords=$v; $changed=true; }
                            continue;
                        }
                        if (!in_array($key,array('name','headline','description','image'),true) || !is_string($v) || !trim($v) || strlen($v)>1800 || wp_strip_all_tags($v)!==$v) wp_send_json_error("Graph field $id");
                        if ($key==='image' && strpos($v,home_url('/wp-content/uploads/'))!==0) wp_send_json_error("Graph image $id");
                        if (($node->$key??null)!==$v) { $node->$key=$v; $changed=true; }
                    }
                }
                if (!$found) wp_send_json_error("Graph URL $id");
                if ($changed) {
                    $geo['form']['customSchemaJson']=wp_json_encode($schema,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
                    if (!$geo['form']['customSchemaJson']) wp_send_json_error("Invalid graph $id");
                    $others[$geoKey]=$geo;
                }
            }
            unset($changes[$field]);
        }
        // Match only the edited snippets on long native pages. Keep every other byte in WordPress.
        if (isset($changes['snippets'])) {
            $parts=$changes['snippets'];
            if ($p->post_type!=='page' || isset($changes['body']) || !is_array($parts) || !$parts || count($parts)>20) wp_send_json_error("Snippets $id");
            $body=$snap['body'];
            foreach ($parts as $part) {
                $from=$part['from'] ?? null;
                $to=$part['to'] ?? null;
                if (!is_string($from) || !is_string($to) || trim($from)==='' || trim($to)==='' || max(strlen($from),strlen($to))>4500 || substr_count($body,$from)!==1) wp_send_json_error("Match $id");
                $body=str_replace($from,$to,$body);
            }
            unset($changes['snippets']);
            $changes['body']=$body;
        }
        foreach ($changes as $k=>$v) {
            if ($k==='desc' || $k==='cardDesc') {
                if ($snap['kind']!=='product' || !is_object($product)) wp_send_json_error("Product $id");
                if ($k==='desc' && is_string($v) && trim($v) && wp_strip_all_tags($v)===$v) $key='desc';
                elseif ($k==='cardDesc' && is_string($v) && $v!=='' && wp_strip_all_tags($v)===$v) $key='cardDesc';
                else wp_send_json_error("Field $id");
                if (($product->$key ?? null)!==$v) { $product->$key=$v; $meta=true; }
                continue;
            }
            if (!in_array($k,array('title','excerpt','body'),true) || !is_string($v) || trim($v)==='' || ($k!=='body' && wp_strip_all_tags($v)!==$v)) wp_send_json_error("Text $id");
            if ($snap[$k]!==$v) $edit[$k==='body'?'post_content':'post_'.$k]=$v;
        }
        if (!$meta && !$others && $tags===null && count($edit)===1) continue;
        if (!hash_equals($snap['version'],(string)($row['version'] ?? ''))) wp_send_json_error("Changed $id");
        if ($do_save) {
            if ($meta) {
                $next=wp_json_encode($product,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
                if (!$next || !update_post_meta($id,'_luxureat_product_data',wp_slash($next),$raw)) wp_send_json_error("Product save $id");
            }
            foreach ($others as $key=>$v) {
                update_post_meta($id,$key,wp_slash($v));
                if (get_post_meta($id,$key,true)!==$v) wp_send_json_error("Metadata $id $key");
            }
            $result=($tags!==null && count($edit)===1 && !$meta && !$others) ? $id : wp_update_post(wp_slash($edit),true);
            if (!$result || is_wp_error($result)) wp_send_json_error("Save $id");
            // Apply the reviewed tag list after save_post callbacks finish assigning automatic tags.
            if ($tags===null && $p->post_type==='post') {
                $saved=wp_get_post_tags($id,array('fields'=>'names'));
                if (is_wp_error($saved)) wp_send_json_error("Read tags $id");
                $prev=$snap['tags']; sort($saved); sort($prev);
                if ($saved!==$prev) $tags=$prev;
            }
            if ($tags!==null) {
                if (is_wp_error(wp_set_post_tags($id,$tags,false))) wp_send_json_error("Tag save $id");
                $saved=wp_get_post_tags($id,array('fields'=>'names'));
                if (is_wp_error($saved)) wp_send_json_error("Read tags $id");
                sort($saved);
                if ($tags!==$saved) wp_send_json_error("Verify tags $id");
            }
            $after=get_post($id);
            foreach ($edit as $key=>$value) if ($after->$key!==$value) wp_send_json_error("Verify $id $key");
        }
        $done[]=$id;
    }
    if ($do_save && !empty($_POST['final_batch']) && function_exists('wp_cache_clear_cache')) wp_cache_clear_cache();
    wp_send_json_success($done);
});
add_action('admin_menu',function(){
    add_management_page('双语内容与搜索校对','双语内容与搜索校对','manage_options','lux-copy-review',function(){
        if (!current_user_can('manage_options') || !current_user_can('unfiltered_html')) return;
        echo '<div class="wrap"><h1>双语内容与搜索校对</h1><a href="'.esc_url(wp_nonce_url(admin_url('admin-post.php?action=lux_copy_export'),'lux-copy-export')).'">导出已发布文案</a><p><input type="file" id="copyfile" accept=".json"><button id="reviewcopy" class="button">校验版本</button> <button id="applycopy" class="button button-primary" disabled>保存校验过的文案</button></p><pre id="copylog"></pre></div>';
        ?>
        <script>
        (()=>{
          const el=id=>document.getElementById(id), file=el('copyfile'), check=el('reviewcopy'), save=el('applycopy'), log=el('copylog');
          let rows;
          file.onchange=()=>{save.disabled=true;rows=null;};
          async function run(op){
            check.disabled=save.disabled=file.disabled=true;
            log.textContent=op+' …';
            try {
              if(op==='review') rows=JSON.parse(await file.files[0].text());
              let count=0;
              for(let i=0;i<rows.length;i+=4){
                const body=new URLSearchParams({action:'lux_copy_edit',token:<?php echo wp_json_encode(wp_create_nonce('lux-copy')); ?>,items:JSON.stringify(rows.slice(i,i+4)),op,final_batch:i+4>=rows.length?'1':''});
                // Requests are version-checked on each attempt and unchanged rows are skipped.
                let res;
                for(let retry=0;retry<=4;retry++){
                  res=await fetch(ajaxurl,{method:'POST',body});
                  if(res.ok) break;
                  if(![500,502,503,504].includes(res.status)||retry===4) throw Error(res.status);
                  log.textContent=op+' '+i+' / '+rows.length+' · '+count+' · 重试 '+(retry+1);
                  await new Promise(resolve=>setTimeout(resolve,3000*(2**retry)));
                }
                const result=await res.json();
                if(!result.success) throw Error(result.data);
                count+=result.data.length;
                log.textContent=op+' '+Math.min(rows.length,i+4)+' / '+rows.length+' · '+count;
              }
              log.textContent+=' · 完成';
              save.disabled=op!=='review'||count===0;
            } catch(e){log.textContent+=' · '+e.message;}
            finally {check.disabled=file.disabled=false;}
          }
          check.onclick=()=>run('review');
          save.onclick=()=>run('save');
        })();
        </script>
        <?php
    });
});
