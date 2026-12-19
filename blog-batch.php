<?php
defined('ABSPATH') || exit;
// Temporary manual import for approved bilingual pairs. No automatic migration.
add_action('admin_menu', function () {
    add_management_page('Blog pairs','Blog pairs','manage_options','lux-blog-pairs','lux_pairs_screen');
});
function lux_pair_require($ok, $why) {
    if (!$ok) wp_send_json_error($why);
}
function lux_pair_id($item, $lang, $slug) {
    $source = "$lang-academy-$slug";
    $route = ($lang === 'en' ? 'en/' : '') . "blog/$slug";
    global $wpdb;
    $ids = $wpdb->get_col($wpdb->prepare("SELECT DISTINCT p.ID FROM $wpdb->posts p LEFT JOIN $wpdb->postmeta m ON m.post_id=p.ID WHERE p.post_type IN ('page','post') AND
      ((p.post_type='post' AND (p.post_name=%s OR p.post_title=%s)) OR (m.meta_key IN ('_luxureat_route','_luxureat_migration_route') AND m.meta_value=%s) OR (m.meta_key='_luxureat_source_id' AND m.meta_value=%s))", $source,$item['title'],$route,$source));
    $id = (int)($ids[0] ?? 0);
    $expected = (int)$item['id'];
    lux_pair_require(is_array($ids) && count($ids)<=1 && (!$expected || $expected===$id), "Conflict $source " . implode(',',(array)$ids));
    $meta = ['_luxureat_route'=>$route,'_luxureat_source_id'=>$source,'_luxureat_lang'=>$lang,'_luxureat_kind'=>'blog'];
    if ($id) {
        foreach ($meta as $key=>$v) lux_pair_require(get_post_meta($id,$key,true)===$v,"$id $key mismatch");
        lux_pair_require(current_user_can('edit_post',$id) && get_post_type($id)==='post' && !post_password_required($id) && ($expected ? get_post_status($id)==='publish' : (get_post_meta($id,'_lux_pair_created',true)===$source && in_array(get_post_status($id),['draft','publish'],true))), "Review existing $id");
    }
    return [$id,$meta];
}
add_action('wp_ajax_lux_blog_pairs', function () {
    check_ajax_referer('lux_blog_pairs');
    lux_pair_require(current_user_can('manage_options') && current_user_can('publish_posts') && current_user_can('upload_files'),'Access denied');
    $mode = $_POST['mode'] ?? '';
    $data = json_decode(wp_unslash($_POST['payload'] ?? ''), true);
    lux_pair_require(is_array($data),'Invalid data');
    $slug = $data['slug'];
    lux_pair_require(preg_match('/^[a-z0-9-]{2,130}$/D',$slug) && in_array($mode,['check','save'],true),'Invalid slug');
    $ids = $meta = $args = [];
    foreach (['zh','en'] as $lang) {
        $row = $data[$lang];
        [$id,$meta[$lang]] = lux_pair_id($row,$lang,$slug);
        $ids[$lang]=$id;

        $cover=absint($data['cover']);
        lux_pair_require(wp_attachment_is_image($cover) && wp_get_attachment_url($cover)===$data['url'] && !empty($row['alt']),"Cover $slug");
        lux_pair_require(!$id || !wp_check_post_lock($id),"Post locked $id");
        $version=hash('sha256',serialize([$id,$id ? get_post($id)->post_content : '',get_post_meta($id,'_luxureat_blog_data',true),get_post_thumbnail_id($id)]));
        $versions[$lang]=$version;
        if ($mode==='save') lux_pair_require(hash_equals($version,$data['versions'][$lang] ?? ''),"Version $slug");
        if ($row['id']) {
            $blog=json_decode(get_post_meta($id,'_luxureat_blog_data',true),true);
            $prior=get_post_thumbnail_id($id);
            $body=get_post($id)->post_content;
            lux_pair_require(is_array($blog) && $blog['slug']===$slug && $blog['topic']===$data['topic'] && ($prior==$cover || wp_get_attachment_url($prior)===$data['prior']),"Current $id");
            if ($cover!=$prior) {
                $dims=wp_get_attachment_metadata($prior);
                $img=sprintf('<figure class="wp-block-image size-full"><img src="%s" alt="%s" width="%d" height="%d" loading="lazy" /><figcaption>%s</figcaption></figure>',esc_url($data['prior']),esc_attr($row['inline']),$dims['width'],$dims['height'],esc_html($row['caption']));
                $n=preg_match_all('/<h2\b/i',$body,$matches,PREG_OFFSET_CAPTURE);
                $at=absint($data['before']);
                lux_pair_require($at>0 && $n>=$at && strpos($body,$data['prior'])===false,"Insert $id");
                $body=substr_replace($body,$img."\n\n",$matches[0][$at-1][1],0);
            }
            $blog['coverAlt']=sanitize_text_field($row['alt']);
            unset($blog['coverCaption']);
            $meta[$lang]=['_thumbnail_id'=>$cover,'_luxureat_blog_data'=>wp_json_encode($blog,JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
            $args[$lang]=['post_content'=>$body];
            continue;
        }
        lux_pair_require(!$id,"Already exists $slug");
        $ref=absint($row['ref']);
        lux_pair_require(get_post_meta($ref,'_luxureat_kind',true)==='blog' && get_post_meta($ref,'_luxureat_lang',true)===$lang && wp_get_post_categories($ref),'Check category');
        $meta[$lang]['_thumbnail_id']=$cover;
        $body=$row['body'];
        foreach ($row['photos'] as $mid=>$url) {
            lux_pair_require(wp_attachment_is_image($mid) && wp_get_attachment_url($mid)===$url && strpos($body,$url)!==false,"Illustration $mid");
        }
        lux_pair_require(!empty($meta[$lang]['_thumbnail_id']) && strpos($body,'LUXPHOTO')===false && strpos($body,'<img ')!==false && !empty($row['title']) && !empty($row['desc']) && !empty($row['focus']),'Incomplete post');
        $blog = $id ? json_decode(get_post_meta($id,'_luxureat_blog_data',true),true) : [];
        $blog['coverAlt']=sanitize_text_field($row['alt']);
        $label = sanitize_text_field($row['label']);
        $blog = array_merge((array)$blog,['lang'=>$lang,'slug'=>$slug,'topic'=>sanitize_key($data['topic']),'topicLabel'=>$label,'column'=>$label,'eyebrow'=>$label,'archive'=>$label,'asideSummary'=>sanitize_text_field($row['desc']),'keyword'=>sanitize_text_field($row['focus'])]);
        if (!$id) {
            $blog['artClass']='is-academy';
            $blog['relatedSlugs']=array_map('sanitize_title',$data['related']);
            $blog['related']=array_map(fn($s)=>"$lang-academy-$s",$blog['relatedSlugs']);
        }
        $meta[$lang]['_luxureat_blog_data']=wp_json_encode($blog,JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        foreach (['focuskw'=>'focus','title'=>'seo','metadesc'=>'desc'] as $key=>$field) $meta[$lang]['_yoast_wpseo_'.$key]=sanitize_text_field($row[$field]);
        $args[$lang]=['post_title'=>sanitize_text_field($row['title']),'post_content'=>wp_kses_post($body),'post_excerpt'=>sanitize_text_field($row['desc'])];
        if (!$id) $args[$lang]['post_category']=wp_get_post_categories($ref);
    }
    foreach ($ids as $lang=>$id) {
        $peer=$ids[$lang==='zh'?'en':'zh'];
        $other=$id ? (int)get_post_meta($id,'_luxureat_translation_id',true) : 0;
        lux_pair_require(!$other || $peer===$other,"Check translation $id");
    }
    if ($mode==='check') wp_send_json_success($versions);
    foreach ($ids as $lang=>$id) {
        if ($id) continue;
        $source=$meta[$lang]['_luxureat_source_id'];
        $new=wp_insert_post(wp_slash($args[$lang]+['post_type'=>'post','post_name'=>$source,'post_status'=>'draft','meta_input'=>$meta[$lang]+['_lux_pair_created'=>$source]]),true);
        if (is_wp_error($new)) wp_send_json_error($new->get_error_message());
        $ids[$lang]=$new;
    }
    foreach ($ids as $lang=>$id) {
        if ($data[$lang]['id']) {
            add_post_meta($id,'_lux_before_restore_illustration',wp_slash([get_post_thumbnail_id($id),get_post_meta($id,'_luxureat_blog_data',true),get_post($id)->post_content]),true);
        } else $meta[$lang]['_luxureat_translation_id']=$ids[$lang==='zh'?'en':'zh'];
        $done=wp_update_post(wp_slash($args[$lang]+['ID'=>$id,'post_status'=>'publish','meta_input'=>$meta[$lang]]),true);
        if (is_wp_error($done)) wp_send_json_error($done->get_error_message());
        lux_pair_require(get_post_status($id)==='publish' && get_post($id)->post_content===$args[$lang]['post_content'] && (int)get_post_thumbnail_id($id)===$meta[$lang]['_thumbnail_id'],"Verify $id");
    }
    wp_send_json_success($ids);
});
function lux_pairs_screen() {
    if (!current_user_can('manage_options')) return;
    ?>
    <div class="wrap"><h1>Blog pairs</h1>
    <input id="pairFile" type="file" accept=".json">
    <button id="reviewPairs" class="button">Check existing pairs</button>
    <button id="savePairs" class="button" disabled>Publish checked updates</button>
    <pre id="pairProgress"></pre></div>
    <script>
    (()=>{
        const el=id=>document.getElementById(id), log=s=>el('pairProgress').textContent=s+'\n'+el('pairProgress').textContent;
        const request=async(mode,payload)=>{
            const fd=new FormData();
            fd.append('action','lux_blog_pairs'); fd.append('_ajax_nonce',<?php echo wp_json_encode(wp_create_nonce('lux_blog_pairs')); ?>);
            fd.append('mode',mode); fd.append('payload',JSON.stringify(payload));

            const r=await fetch(ajaxurl,{method:'POST',body:fd});
            const j=await r.json();
            if(!j.success) throw Error(j.data || r.status);
            return j.data;
        };
        let batch=null, ready=false;
        const pool=async(list,count,task)=>{
            const queue=list.slice();
            await Promise.all(Array.from({length:count},async()=>{while(queue.length)await task(queue.shift())}));
        };
        const bind=(id,fn)=>el(id).onclick=async()=>{
            const controls=[el('pairFile'),el('reviewPairs'),el('savePairs')];
            controls.forEach(b=>b.disabled=true);
            try{await fn();log('Complete '+id)}catch(e){ log('Check '+e.message) }
            finally{controls.forEach(b=>b.disabled=false);el('savePairs').disabled=!ready;}
        };
        el('pairFile').onchange=()=>{ready=false;el('savePairs').disabled=true;el('pairProgress').textContent=''};
        bind('reviewPairs',async()=>{
            ready=false;
            batch=JSON.parse(await el('pairFile').files[0].text());
            const slugs=batch.pairs.map(p=>p.slug);
            if(!slugs.length || new Set(slugs).size!==slugs.length)throw Error('Duplicate slugs');
            await pool(batch.pairs,3,async p=>{
                p.versions=await request('check',p);
                log('Checked '+p.slug);
            });
            ready=true;log(batch.pairs.length+' pairs / '+'existing media');
        });
        bind('savePairs',async()=>{
            if(!ready)return;
            ready=false;
            for(const p of batch.pairs)log('Saved '+p.slug+' '+JSON.stringify(await request('save',p)));
        });
    })();
    </script>
    <?php
}
