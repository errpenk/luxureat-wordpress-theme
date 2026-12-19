<?php
defined('ABSPATH') || exit;
// Temporary supervised update. No payload or automatic run in the theme.
add_action('admin_menu', function () {
    add_management_page('Blog pairs','Blog pairs','manage_options','lux-blog-pairs','lux_pair_screen');
});
function lux_pair_require($ok, $why) {
    if (!$ok) wp_send_json_error($why);
}
function lux_pair_photo($hash) {
    lux_pair_require(is_string($hash) && preg_match('/^[a-f0-9]{64}$/D',$hash),'Invalid hash');
    $found = get_posts(['post_type'=>'attachment','post_status'=>'inherit','meta_key'=>'_lux_blog_photo_hash','meta_value'=>$hash,'numberposts'=>1]);
    return $found && wp_attachment_is_image($found[0]->ID) && file_exists(get_attached_file($found[0]->ID)) ? (int)$found[0]->ID : 0;
}
function lux_pair_state($id) {
    $post = get_post($id);
    $prior = [];
    foreach (['_thumbnail_id','_luxureat_blog_data','_yoast_wpseo_title','_yoast_wpseo_metadesc'] as $field) $prior[$field]=get_post_meta($id,$field,true);
    return [$post->post_modified_gmt,$post->post_title,$post->post_excerpt,$post->post_content,$prior];
}
add_action('wp_ajax_lux_blog_pairs', function () {
    check_ajax_referer('lux_blog_pairs');
    lux_pair_require(current_user_can('manage_options') && current_user_can('publish_posts') && current_user_can('upload_files') && current_user_can('unfiltered_html'),'Access denied');
    $mode = $_POST['mode'] ?? '';
    $data = json_decode(wp_unslash($_POST['payload'] ?? ''), true);
    lux_pair_require(is_array($data),'Invalid data');
    if ($mode==='media') {
        $hash = $data['hash'];
        $id = lux_pair_photo($hash);
        if (!$id) {
            $f = $_FILES['photo'] ?? [];
            lux_pair_require(!empty($f['tmp_name']) && is_uploaded_file($f['tmp_name']) && $f['size']<3000000 && wp_get_image_mime($f['tmp_name'])==='image/jpeg' && hash_file('sha256',$f['tmp_name'])===$hash,'Check image');
            $f['name'] = sanitize_title($data['name']).'.jpg';
            $id = media_handle_sideload($f,0,sanitize_text_field($data['name']));
            if (is_wp_error($id)) wp_send_json_error($id->get_error_message());
            update_post_meta($id,'_lux_blog_photo_hash',$hash);
            update_post_meta($id,'_wp_attachment_image_alt',sanitize_text_field($data['alt']));
        }
        wp_send_json_success($id);
    }
    $slug = $data['slug'] ?? '';
    lux_pair_require(preg_match('/^[a-z0-9-]{2,130}$/D',$slug) && in_array($mode,['check','save'],true),'Invalid slug');
    $args = $versions = [];
    foreach (['zh','en'] as $lang) {
        $row = $data[$lang];
        $id = absint($row['id']);
        $post = get_post($id);
        $route = ($lang==='zh' ? '' : 'en/')."blog/$slug";
        $peer = (int)get_post_meta($id,'_luxureat_translation_id',true);
        lux_pair_require($id && $post && $post->post_type==='post' && $post->post_status==='publish' && $post->post_password==='' && current_user_can('edit_post',$id) && !wp_check_post_lock($id),"Post status or lock $id");
        foreach (['_luxureat_lang'=>$lang,'_luxureat_kind'=>'blog','_luxureat_source_id'=>"$lang-academy-$slug",'_luxureat_route'=>$route] as $k=>$v) lux_pair_require(get_post_meta($id,$k,true)===$v,"Identity $id $k");
        lux_pair_require(!$peer || $peer===(int)$data[$lang==='zh'?'en':'zh']['id'],"Translation $id");
        $version = hash('sha256',serialize(lux_pair_state($id)));
        $versions[$lang] = $version;
        $blog = json_decode(get_post_meta($id,'_luxureat_blog_data',true),true);
        lux_pair_require(is_array($blog) && $blog['slug']===$slug && $blog['topic']===$row['topic'],"Category $id");
        $plain=static fn($s)=>trim(html_entity_decode($s,ENT_QUOTES | ENT_HTML5,'UTF-8'));
        lux_pair_require(in_array($plain(get_the_title($post)),[$plain($row['previous']),$plain($row['title'])],true),"Changed title $id");
        if ($mode==='check') continue;
        lux_pair_require(hash_equals($version,$data['versions'][$lang] ?? ''),"Edited since check $id");
        $body = $row['body'];
        $photos = $data['photos'];
        lux_pair_require(count($photos)>=2 && count($photos)<=3 && substr_count($body,'<figure')===count($photos)-1,"Images $id");
        foreach ($photos as $k=>$h) {
            $mid = lux_pair_photo($h);
            lux_pair_require($mid && wp_get_attachment_url($mid),'Missing photo');
            if (!$k) $cover=$mid;
            else $body=str_replace('LUXPHOTO'.$k.'END',esc_url_raw(wp_get_attachment_url($mid)),$body);
        }
        lux_pair_require(strpos($body,'LUXPHOTO')===false && !empty($row['title']) && !empty($row['desc']) && !empty($row['alt']) && !empty($row['caption']),"Incomplete $id");
        $blog['coverAlt']=sanitize_text_field($row['alt']);
        $blog['coverCaption']=sanitize_text_field($row['caption']);
        $blog['asideSummary']=sanitize_text_field($row['desc']);
        $meta=['_thumbnail_id'=>$cover,'_luxureat_blog_data'=>wp_json_encode($blog,JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            '_yoast_wpseo_title'=>sanitize_text_field($row['title']),'_yoast_wpseo_metadesc'=>$blog['asideSummary']];
        $args[$id]=['ID'=>$id,'post_title'=>$meta['_yoast_wpseo_title'],'post_content'=>wp_kses_post($body),'post_excerpt'=>$blog['asideSummary'],'meta_input'=>$meta];
    }
    if ($mode==='check') wp_send_json_success($versions);
    foreach ($args as $id=>$item) {
        $old=lux_pair_state($id);
        if ($old[1]===$item['post_title'] && $old[2]===$item['post_excerpt'] && $old[3]===$item['post_content'] && $old[4]==$item['meta_input']) continue;
        if (!metadata_exists('post',$id,'_lux_before_bilingual_cover_update')) add_post_meta($id,'_lux_before_bilingual_cover_update',wp_slash($old),true);
        $done=wp_update_post(wp_slash($item),true);
        if (is_wp_error($done)) wp_send_json_error($done->get_error_message());
        lux_pair_require(get_post_status($id)==='publish' && (int)get_post_thumbnail_id($id)===$cover && get_post($id)->post_content===$item['post_content'],"Verify $id");
    }
    wp_send_json_success(array_keys($args));
});
function lux_pair_screen() {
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
        const request=async(mode,payload,file)=>{
            const fd=new FormData();
            fd.append('action','lux_blog_pairs'); fd.append('_ajax_nonce',<?php echo wp_json_encode(wp_create_nonce('lux_blog_pairs')); ?>);
            fd.append('mode',mode); fd.append('payload',JSON.stringify(payload));
            if(file) fd.append('photo',file,'photo.jpg');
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
            ready=true;log(batch.pairs.length+' pairs / '+batch.media.length+' photos');
        });
        bind('savePairs',async()=>{
            if(!ready)return;
            ready=false;
            await pool(batch.media,2,async ({bytes,...m})=>{
                const img=new Blob([Uint8Array.from(atob(bytes),c=>c.charCodeAt(0))],{type:'image/jpeg'});
                log(m.name+' '+await request('media',m,img));
            });
            for(const p of batch.pairs)log('Saved '+p.slug+' '+JSON.stringify(await request('save',p)));
        });
    })();
    </script>
    <?php
}
