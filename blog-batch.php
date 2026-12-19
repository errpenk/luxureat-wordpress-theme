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
function lux_pair_photo($hash) {
    lux_pair_require(preg_match('/^[a-f0-9]{64}$/D',$hash),'Invalid hash');
    $found = get_posts(['post_type'=>'attachment','post_status'=>'inherit','meta_key'=>'_lux_blog_photo_hash','meta_value'=>$hash,'numberposts'=>1]);
    return $found && wp_attachment_is_image($found[0]->ID) && file_exists(get_attached_file($found[0]->ID)) ? (int)$found[0]->ID : 0;
}
add_action('wp_ajax_lux_blog_pairs', function () {
    check_ajax_referer('lux_blog_pairs');
    lux_pair_require(current_user_can('manage_options') && current_user_can('publish_posts') && current_user_can('upload_files'),'Access denied');
    $mode = $_POST['mode'] ?? '';
    $data = json_decode(wp_unslash($_POST['payload'] ?? ''), true);
    lux_pair_require(is_array($data),'Invalid data');
    if ($mode==='links') {
        $changes=[];
        foreach ($data as $row) {
            $id=absint($row['id']);
            $lang=get_post_meta($id,'_luxureat_lang',true);
            $source=get_post_meta($id,'_luxureat_source_id',true);
            lux_pair_require(in_array($lang,['zh','en'],true) && $source===$lang.'-academy-'.$row['slug'] && get_post_meta($id,'_lux_pair_created',true)===$source && current_user_can('edit_post',$id) && get_post_status($id)==='publish' && !wp_check_post_lock($id),"Check source $id");
            $before=get_post_meta($id,'_luxureat_blog_data',true);
            $blog=json_decode($before,true);
            $slugs=array_map('sanitize_title',$row['related']);
            $targets=array_map(fn($slug)=>"$lang-academy-$slug",$slugs);
            lux_pair_require(is_array($blog) && $targets && !in_array($source,$targets,true) && ($blog['relatedSlugs']===$row['prior'] || $blog['relatedSlugs']===$slugs),"Check existing links $id");
            foreach ($slugs as $slug) {
                $target=get_page_by_path("$lang-academy-$slug",OBJECT,'post');
                lux_pair_require($target && $target->post_status==='publish' && get_post_meta($target->ID,'_luxureat_source_id',true)==="$lang-academy-$slug","Check target $slug");
            }
            $blog['related']=$targets;
            $blog['relatedSlugs']=$slugs;
            $changes[$id]=[$before,wp_json_encode($blog,JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
        }
        foreach ($changes as $id=>[$before,$after]) {
            if ($before!==$after) lux_pair_require(update_post_meta($id,'_luxureat_blog_data',wp_slash($after),$before),"Post changed $id");
        }
        wp_send_json_success(array_keys($changes));
    }
    if ($mode==='media') {
        $hash = $data['hash'];
        $id = lux_pair_photo($hash);
        if (!$id) {
            $f = $_FILES['photo'] ?? [];
            lux_pair_require(!empty($f['tmp_name']) && is_uploaded_file($f['tmp_name']) && $f['size']<3000000 && wp_get_image_mime($f['tmp_name'])==='image/jpeg' && hash_file('sha256',$f['tmp_name'])===$hash,'Check image');
            $f['name'] = sanitize_title($data['name']).'.jpg';
            $id = media_handle_sideload($f,0,sanitize_text_field($data['alt']));
            if (is_wp_error($id)) wp_send_json_error($id->get_error_message());
            update_post_meta($id,'_lux_blog_photo_hash',$hash);
            update_post_meta($id,'_wp_attachment_image_alt',sanitize_text_field($data['alt']));
        }
        wp_send_json_success($id);
    }
    if ($mode==='scores') {
        $out=[];
        foreach ($data as $id) {
            $id=absint($id);
            lux_pair_require(current_user_can('edit_post',$id) && get_post_meta($id,'_luxureat_kind',true)==='blog','Not a blog');
            $out[$id]=[get_post_meta($id,'_yoast_wpseo_linkdex',true),get_post_meta($id,'_yoast_wpseo_content_score',true),get_post_status($id),get_permalink($id)];
        }
        wp_send_json_success($out);
    }
    $slug = $data['slug'];
    lux_pair_require(preg_match('/^[a-z0-9-]{2,130}$/D',$slug) && in_array($mode,['check','save'],true),'Invalid slug');
    $ids = $meta = $args = [];
    foreach (['zh','en'] as $lang) {
        $row = $data[$lang];
        [$id,$meta[$lang]] = lux_pair_id($row,$lang,$slug);
        $ids[$lang]=$id;
        $ref=absint($row['ref']);
        lux_pair_require(get_post_meta($ref,'_luxureat_kind',true)==='blog' && get_post_meta($ref,'_luxureat_lang',true)===$lang && wp_get_post_categories($ref),'Check category');
        if ($mode==='check') continue;
        lux_pair_require(!$id || !wp_check_post_lock($id),"Post locked $id");
        $body = $row['body'];
        foreach ($row['photos'] as $k=>$h) {
            $mid = lux_pair_photo($h);
            lux_pair_require($mid && wp_get_attachment_url($mid),'Missing photo');
            if (!$k) $meta[$lang]['_thumbnail_id']=$mid;
            else $body=str_replace('LUXPHOTO'.$k.'END',esc_url_raw(wp_get_attachment_url($mid)),$body);
        }
        lux_pair_require(!empty($meta[$lang]['_thumbnail_id']) && strpos($body,'LUXPHOTO')===false && strpos($body,'<img ')!==false && !empty($row['title']) && !empty($row['desc']) && !empty($row['focus']),'Incomplete post');
        $blog = $id ? json_decode(get_post_meta($id,'_luxureat_blog_data',true),true) : [];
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
    if ($mode==='check') wp_send_json_success($ids);
    foreach ($ids as $lang=>$id) {
        if ($id) continue;
        $source=$meta[$lang]['_luxureat_source_id'];
        $new=wp_insert_post(wp_slash($args[$lang]+['post_type'=>'post','post_name'=>$source,'post_status'=>'draft','meta_input'=>$meta[$lang]+['_lux_pair_created'=>$source]]),true);
        if (is_wp_error($new)) wp_send_json_error($new->get_error_message());
        $ids[$lang]=$new;
    }
    foreach ($ids as $lang=>$id) {
        $meta[$lang]['_luxureat_translation_id']=$ids[$lang==='zh'?'en':'zh'];
        $done=wp_update_post(wp_slash($args[$lang]+['ID'=>$id,'post_status'=>'publish','meta_input'=>$meta[$lang]]),true);
        if (is_wp_error($done)) wp_send_json_error($done->get_error_message());
        lux_pair_require(get_post_status($id)==='publish' && (int)get_post_thumbnail_id($id)===$meta[$lang]['_thumbnail_id'],"Verify $id");
    }
    wp_send_json_success($ids);
});
function lux_pairs_screen() {
    if (!current_user_can('manage_options')) return;
    ?>
    <div class="wrap"><h1>Blog pairs</h1>
    <input id="pairFile" type="file" accept=".json">
    <button id="linkPairs" class="button">Update related reading only</button>
    <button id="reviewPairs" class="button">Check identities</button>
    <button id="savePairs" class="button" disabled>Upload and publish checked pairs</button>
    <p>WordPress post IDs <input id="pairIds" class="large-text"></p>
    <button id="analysePairs" class="button">Run Yoast and save in editor</button>
    <button id="readPairs" class="button">Read saved results</button>
    <pre id="pairProgress"></pre><div id="pairEditors"></div></div>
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
            const buttons=document.querySelectorAll('.wrap button.button');
            buttons.forEach(b=>b.disabled=true);
            try{await fn();log('Complete '+id)}catch(e){ log('Check '+e.message) }
            finally{buttons.forEach(b=>b.disabled=false);el('savePairs').disabled=!ready;}
        };
        el('pairFile').onchange=()=>{ready=false;el('savePairs').disabled=true};
        bind('linkPairs',async()=>{
            const links=JSON.parse(await el('pairFile').files[0].text()).links;
            if(!Array.isArray(links)||!links.length)throw Error('Missing links');
            log('Linked '+JSON.stringify(await request('links',links)));
        });
        bind('reviewPairs',async()=>{
            ready=false;
            batch=JSON.parse(await el('pairFile').files[0].text());
            const slugs=batch.pairs.map(p=>p.slug);
            if(!slugs.length || new Set(slugs).size!==slugs.length)throw Error('Duplicate slugs');
            await pool(batch.pairs,3,async p=>{
                const ids=await request('check',p);
                p.zh.id=ids.zh;p.en.id=ids.en;
                log(p.slug+' '+JSON.stringify(ids));
            });
            ready=true;log(batch.pairs.length+' pairs / '+batch.media.length+' photos');
        });
        bind('savePairs',async()=>{
            ready=false;
            await pool(batch.media,2,async ({bytes,...m})=>{
                const img=new Blob([Uint8Array.from(atob(bytes),c=>c.charCodeAt(0))],{type:'image/jpeg'});
                log(m.name+' '+await request('media',m,img));
            });
            el('pairIds').value='';
            for(const p of batch.pairs){
                const ids=await request('save',p);
                log(p.slug+' '+JSON.stringify(ids));
                el('pairIds').value+=ids.zh+' '+ids.en+' ';
            }
        });
        const ids=()=>el('pairIds').value.match(/\d+/g)?.map(Number)||[];
        bind('readPairs',async()=>log(JSON.stringify(await request('scores',ids()))));
        bind('analysePairs',async()=>{
            const records=await request('scores',ids());
            const queue=Object.keys(records).filter(id=>records[id][2]==='publish');
            if(!queue.length)return;
            sessionStorage.setItem('lux-pair-review',JSON.stringify({queue,done:[],until:Date.now()+3600000}));
            location.assign('post.php?post='+queue[0]+'&action=edit#lux-pair-review');
        });
        const last=sessionStorage.getItem('lux-pair-report');
        if(last){
            sessionStorage.removeItem('lux-pair-report');
            el('pairIds').value=last;
            log('Reviewed '+last);
        }
    })();
    </script>
    <?php
}

add_action('admin_footer-post.php',function(){
    global $post;
    if (!$post || !current_user_can('manage_options') || !current_user_can('edit_post',$post->ID) || get_post_meta($post->ID,'_luxureat_kind',true)!=='blog' || $post->post_status!=='publish') return;
    ?>
    <script>
    (async()=>{
        if(location.hash!=='#lux-pair-review')return;
        const key='lux-pair-review', id='<?php echo (int)$post->ID; ?>';
        const state=JSON.parse(sessionStorage.getItem(key)||'null');
        if(!state || Date.now()>state.until || state.queue[0]!==id)return;
        sessionStorage.removeItem(key);
        const pause=ms=>new Promise(r=>setTimeout(r,ms));
        const banner=document.createElement('button');
        banner.style='position:fixed;bottom:15px;right:15px;z-index:1000000;background:#fff;padding:10px';
        banner.textContent='Yoast · '+id+' · '+state.queue.length+' remaining · Stop';
        document.body.append(banner);
        let stopped=false;
        banner.onclick=()=>{stopped=true;banner.textContent='Stopped'};
        try {
            for(let i=0;i<60&&(!window.YoastSEO?.app || !window.wp?.data?.select('core/editor')?.getCurrentPostId());i++)await pause(500);
            const editor=wp.data.select('core/editor');
            if(!window.YoastSEO?.app || editor.getCurrentPostId()!=id)throw Error('Check editor');
            window.YoastSEO.app.refresh();
            await pause(5000);
            if(stopped)return;
            if(editor.isPostSavingLocked() || !editor.isEditedPostSaveable() || editor.getEditedPostAttribute('status')!=='publish')throw Error('Check post');
            await wp.data.dispatch('core/editor').savePost();
            for(let i=0;i<120 && editor.isSavingPost();i++)await pause(500);
            if(stopped)return;
            if(!editor.didPostSaveRequestSucceed() || editor.isSavingPost())throw Error('Check editor save');
            state.done.push(state.queue.shift());
            if(!state.queue.length){
                sessionStorage.setItem('lux-pair-report',state.done.join(' '));
                location.assign('tools.php?page=lux-blog-pairs');
            }else{
                sessionStorage.setItem(key,JSON.stringify(state));
                location.assign('post.php?post='+Number(state.queue[0])+'&action=edit#lux-pair-review');
            }
        }catch(e){banner.textContent=id+' '+e.message;}
    })();
    </script>
    <?php
});
