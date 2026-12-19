<?php
defined('ABSPATH') || exit;
// Temporary supervised update. No payload or automatic run in the theme.
add_action('admin_menu', function () {
    add_management_page('Blog pairs','Blog pairs','manage_options','lux-blog-pairs','lux_pairs_screen');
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
    foreach (['baiduseo_geo_post','_thumbnail_id','_luxureat_blog_data','_yoast_wpseo_title','_yoast_wpseo_metadesc'] as $field) $prior[$field]=get_post_meta($id,$field,true);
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
    if ($mode==='scores') {
        $out=[];
        foreach ($data as $id) {
            $id=absint($id);
            lux_pair_require(current_user_can('edit_post',$id) && get_post_meta($id,'_luxureat_kind',true)==='blog','Not a blog');
            $out[$id]=[get_post_meta($id,'_yoast_wpseo_linkdex',true),get_post_meta($id,'_yoast_wpseo_content_score',true),get_post_status($id),get_permalink($id)];
        }
        wp_send_json_success($out);
    }
    lux_pair_require(count($data)<=90,'Batch size');
    $result=[];
    foreach ($data as $pair) $result[$pair['slug']]=lux_checked_blog_pair($pair,$mode);
    wp_send_json_success($result);
});
function lux_checked_blog_pair($data,$mode) {
    $slug=$data['slug'] ?? '';
    lux_pair_require(preg_match('/^[a-z0-9-]{2,130}$/D',$slug) && in_array($mode,['check','save'],true),'Invalid slug');
    $posts=luxureat_cms_posts('blog');
    $plan=$versions=$ids=[];
    foreach (['zh','en'] as $lang) {
        $key="$lang-academy-$slug";
        $post=$posts["$key:$lang"]??null;
        $id=$ids[$lang]=$post->ID??0;
        lux_pair_require($id && $post->post_status==='publish' && $post->post_password==='' && current_user_can('edit_post',$id) && !wp_check_post_lock($id),"Post or lock $key");
        $row=$data[$lang]??[];
        $before=lux_pair_state($id);
        $versions[$lang]=hash('sha256',serialize([$id,$before]));
        if ($mode==='save' && !hash_equals($versions[$lang],$data['versions'][$lang]??'')) {
            lux_pair_require(get_post_meta($id,'_lux_pair_saved_version',true)===($data['versions'][$lang]??'!').$versions[$lang],"Stale $id");
            continue;
        }
        $blog=json_decode($before[4]['_luxureat_blog_data'],true);
        lux_pair_require(($blog['slug']??'')===$slug && (int)get_post_thumbnail_id($id)>0,"Identity $id");
        $meta=[];
        $body=$post->post_content;
        if (isset($row['seo'])) {
            $meta['_yoast_wpseo_title']=sanitize_text_field($row['seo']);
            if (isset($row['description'])) $meta['_yoast_wpseo_metadesc']=sanitize_text_field($row['description']);
        }
        if (!empty($data['schema'])) {
            $raw=$before[4]['baiduseo_geo_post'];
            $json=json_decode($raw['form']['customSchemaJson']??'');
            $url=luxureat_static_url(get_post_meta($id,'_luxureat_route',true));
            $found=0;
            foreach (($json->{'@graph'}??[$json]) as $node) {
                if (($node->{'@type'}??'')!=='Article'||($node->url??'')!==$url) continue;
                $found++;
                $node->name=$node->headline=$meta['_yoast_wpseo_title']??luxureat_seo_text($post,'_yoast_wpseo_title',$post->post_title);
                $node->description=$meta['_yoast_wpseo_metadesc']??luxureat_seo_text($post,'_yoast_wpseo_metadesc',$post->post_excerpt);
                $node->image=luxureat_seo_image($post);
                $node->dateModified=luxureat_blog_modified_date($post);
            }
            lux_pair_require($found===1,"Graph $id");
            $raw['form']['customSchemaJson']=wp_json_encode($json,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
            $meta['baiduseo_geo_post']=$raw;
        }
        if (isset($row['alt'])) {
            lux_pair_require(trim($row['alt'])!=='',"Cover $id");
            $blog['coverAlt']=sanitize_text_field($row['alt']);
            $meta['_luxureat_blog_data']=wp_json_encode($blog,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        }
        if (!empty($row['figs'])) {
            $idx=0;
            $body=preg_replace_callback('~<figure\b[^>]*>.*?</figure>~is',function($m)use(&$idx,$row,$id) {
                $fig=$m[0];
                $f=$row['figs'][$idx++]??[];
                lux_pair_require(!empty($f['cap']) && strpos($fig,'<img')!==false && strpos($fig,'<figcaption')===false,"Caption $id");
                if (!empty($f['alt'])) {
                    $fig=preg_replace_callback('~\balt="[^"]*"~',static fn()=>'alt="'.esc_attr($f['alt']).'"',$fig,1,$num);
                    lux_pair_require($num===1,"Inline alt $id");
                }
                return str_replace('</figure>','<figcaption>'.esc_html($f['cap']).'</figcaption></figure>',$fig);
            },$body);
            lux_pair_require($idx===count($row['figs']),"Figures $id $idx");
        }
        if (!empty($data['replace'])) {
            $old=$data['replace'];
            $photo=lux_pair_photo($data['hash']);
            lux_pair_require(substr_count($body,$old)===1,"Source $id");
            if ($mode==='save') {
                lux_pair_require($photo && wp_get_attachment_url($photo),"Photo $id");
                $attr=wp_get_attachment_metadata($photo);
                $img=sprintf('<img src="%s" width="%d" height="%d" loading="lazy" alt="%s" />',esc_url(wp_get_attachment_url($photo)),(int)$attr['width'],(int)$attr['height'],esc_attr($row['inline']));
                $body=preg_replace_callback('~<img\b[^>]*src="'.preg_quote($old,'~').'"[^>]*>~',static fn()=>$img,$body,1,$num);
                lux_pair_require($num===1,"Image $id");
            }
        } elseif (!empty($data['hash'])) {
            $photo=lux_pair_photo($data['hash']);
            $n=(int)$row['before'];
            preg_match_all('~(?:<!-- wp:heading\b.*?-->\s*)?<h2\b~i',$body,$matches,PREG_OFFSET_CAPTURE);
            $offset=$matches[0][$n-1][1]??0;
            lux_pair_require($offset && !empty($row['inline']) && !empty($row['cap']),"Anchor $id");
            if (strpos($body,'<img')===false) {
                if ($mode==='save') {
                    lux_pair_require($photo && wp_get_attachment_url($photo),"Photo $id");
                    $attr=wp_get_attachment_metadata($photo);
                    $fig=sprintf('<figure class="wp-block-image size-full"><img src="%s" width="%d" height="%d" loading="lazy" alt="%s" /><figcaption>%s</figcaption></figure>',esc_url(wp_get_attachment_url($photo)),(int)$attr['width'],(int)$attr['height'],esc_attr($row['inline']),esc_html($row['cap']));
                    if (substr($body,$offset,4)==='<!--') $fig="<!-- wp:html -->\n".$fig."\n<!-- /wp:html -->";
                    $body=substr_replace($body,"\n".$fig."\n",$offset,0);
                }
            } else lux_pair_require($photo && strpos($body,wp_get_attachment_url($photo))!==false,"Already illustrated $id");
        }
        $plan[$id]=[$before,$body,$meta];
    }
    lux_pair_require((int)get_post_meta($ids['zh'],'_luxureat_translation_id',true)===$ids['en'],"Pair $slug");
    if ($mode==='check') return $versions;
    foreach ($plan as $id=>[$before,$body,$meta]) {
        $changes=array_filter($meta,fn($v,$k)=>$v!==$before[4][$k],ARRAY_FILTER_USE_BOTH);
        if (!$changes && $body===$before[3]) continue;
        add_post_meta($id,'_lux_before_schema_illustrations',wp_slash($before),true);
        if ($body!==$before[3]) {
            $done=wp_update_post(wp_slash(['ID'=>$id,'post_content'=>$body,'meta_input'=>$changes]),true);
            if (is_wp_error($done)) wp_send_json_error($done->get_error_message());
            lux_pair_require(get_post($id)->post_content===$body,"Body readback $id");
        } else {
            foreach ($changes as $k=>$v) update_post_meta($id,$k,wp_slash($v));
            clean_post_cache($id);
        }
        $final=hash('sha256',serialize([$id,lux_pair_state($id)]));
        update_post_meta($id,'_lux_pair_saved_version',hash('sha256',serialize([$id,$before])).$final);
        foreach ($changes as $k=>$v) lux_pair_require(get_post_meta($id,$k,true)===$v,"Readback $id $k");
    }
    return $ids;
}

function lux_pairs_screen() {
    if (!current_user_can('manage_options')) return;
    ?>
    <div class="wrap"><h1>Blog pairs</h1>
    <input id="pairFile" type="file" accept=".json">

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
            let j;
            for(let attempt=0;attempt<5;attempt++){
                try {
                    const r=await fetch(ajaxurl,{method:'POST',body:fd});
                    j=await r.json();
                    break;
                }catch(e){
                    if(attempt===4)throw e;
                    await new Promise(resolve=>setTimeout(resolve,2000*(attempt+1)));
                }
            }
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
        bind('reviewPairs',async()=>{
            ready=false;
            el('pairProgress').textContent='';
            batch=JSON.parse(await el('pairFile').files[0].text());
            const versions=await request('check',batch.pairs);
            for (const p of batch.pairs) {
                if(!versions[p.slug])throw Error(p.slug);
                p.versions=versions[p.slug];
                log('Checked '+p.slug);
            }
            ready=true;log(batch.pairs.length+' pairs checked');
        });
        bind('savePairs',async()=>{
            if(!ready)return;
            ready=false;
            await pool(batch.media||[],2,async ({bytes,...m})=>{
                const img=new Blob([Uint8Array.from(atob(bytes),c=>c.charCodeAt(0))],{type:'image/jpeg'});
                log(m.name+' '+await request('media',m,img));
            });
            const step=batch.media?.length?4:24;
            for(let i=0;i<batch.pairs.length;i+=step){
                const result=await request('save',batch.pairs.slice(i,i+step));
                for (const [slug,ids] of Object.entries(result)) log('Saved '+slug+' '+JSON.stringify(ids));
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
