<?php
defined('ABSPATH') || exit;
// Temporary supervised update. No payload or automatic run in the theme.
add_action('admin_menu', function () {
    add_management_page('Blog pairs','Blog pairs','manage_options','lux-blog-pairs','lux_pair_screen');
});
function lux_pair_require($ok, $why) {
    if (!$ok) wp_send_json_error($why);
}
function lux_pair_state($id) {
    $post = get_post($id);
    $prior = [];
    foreach (['_thumbnail_id','_luxureat_topic_intros','_yoast_wpseo_focuskw','_luxureat_blog_data','_yoast_wpseo_title','_yoast_wpseo_metadesc'] as $field) $prior[$field]=get_post_meta($id,$field,true);
    return [$post->post_modified_gmt,$post->post_title,$post->post_excerpt,$post->post_content,$prior];
}
add_action('wp_ajax_lux_blog_pairs', function () {
    check_ajax_referer('lux_blog_pairs');
    lux_pair_require(current_user_can('manage_options') && current_user_can('publish_posts') && current_user_can('upload_files') && current_user_can('unfiltered_html'),'Access denied');
    $mode = $_POST['mode'] ?? '';
    $data = json_decode(wp_unslash($_POST['payload'] ?? ''), true);
    $slug = $data['slug'] ?? '';
    lux_pair_require(preg_match('/^[a-z0-9-]{2,130}$/D',$slug) && in_array($mode,['check','save'],true),'Invalid slug');
    $args = $versions = $ids = $before = [];
    foreach (['zh','en'] as $lang) {
        $row = $data[$lang];
        $pages = luxureat_migration_pages();
        $isPage = in_array($slug,['intros','collection'],true);
        $route = $slug==='intros' ? "$lang/blog" : ($lang==='zh' ? '' : 'en/').'blog/'.($slug==='collection'?'tartare':$slug);
        $id = $ids[$lang] = $isPage ? ($pages[$route]->ID ?? 0) : absint($row['id']);
        $post = get_post($id);
        lux_pair_require($id && $post && $post->post_type===($isPage?'page':'post') && $post->post_status==='publish' && $post->post_password==='' && current_user_can('edit_post',$id) && !wp_check_post_lock($id),"Post status or lock $route $id");
        $before[$lang]=lux_pair_state($id);
        $versions[$lang]=hash('sha256',serialize([$id,$before[$lang]]));
        if ($mode==='save') lux_pair_require(hash_equals($versions[$lang],$data['versions'][$lang] ?? ''),"Stale $id");
        if ($slug==='intros') {
            $rows=[];
            foreach ($row as $key=>$fields) {
                lux_pair_require(preg_match('/^[a-z][a-z0-9-]*$/D',$key) && is_array($fields) && count($fields)===3,"Topic $key");
                $rows[$key]=array_map('sanitize_text_field',array_values($fields));
                lux_pair_require(!in_array('',$rows[$key],true),"Empty $key");
            }
            lux_pair_require(isset($rows['all']),"Missing default");
            $args[$lang]=['_luxureat_topic_intros'=>$rows];
            continue;
        }
        $meta=[];
        foreach (['title'=>'seo','metadesc'=>'desc'] as $key=>$field) $meta['_yoast_wpseo_'.$key]=sanitize_text_field($row[$field]);
        if ($slug==='collection') {
            $body=preg_replace_callback('~(<h1\b[^>]*>).*?(</h1>.*?<p\b[^>]*>).*?</p>~s',function($m)use($row){
                return $m[1].esc_html($row['title']).$m[2].wp_kses_post($row['intro']).'</p>';
            },$post->post_content,1,$count);
            lux_pair_require($count===1 && strpos($body,'<!-- lux:collection-items -->')!==false,"Collection structure $id");
            $args[$lang]=['ID'=>$id,'post_content'=>$body,'meta_input'=>$meta];
            continue;
        }
        foreach (['_luxureat_lang'=>$lang,'_luxureat_kind'=>'blog','_luxureat_source_id'=>"$lang-academy-$slug",'_luxureat_route'=>$route] as $k=>$v) lux_pair_require(get_post_meta($id,$k,true)===$v,"Identity $id $k");
        $blog=json_decode(get_post_meta($id,'_luxureat_blog_data',true),true);
        lux_pair_require(is_array($blog) && $blog['slug']===$slug && $blog['topic']==='tartare' && get_post_thumbnail_id($id),"Category $id");
        $blog['keyword']=$meta['_yoast_wpseo_focuskw']=sanitize_text_field($row['focus']);
        $blog['asideSummary']=sanitize_text_field($row['desc']);
        $blog['relatedSlugs']=array_map('sanitize_key',$row['related']);
        $blog['related']=array_map(function($s)use($lang){return "$lang-academy-$s";},$blog['relatedSlugs']);
        $meta['_luxureat_blog_data']=wp_json_encode($blog,JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $body=wp_kses_post($row['body']);
        lux_pair_require(strlen($body)>900 && substr_count($body,'<figure')===substr_count($post->post_content,'<figure'),"Body $id");
        $args[$lang]=['ID'=>$id,'post_title'=>sanitize_text_field($row['title']),'post_content'=>$body,'post_excerpt'=>$blog['asideSummary'],'meta_input'=>$meta];
    }
    if ($mode==='check') wp_send_json_success($versions);
    foreach ($args as $lang=>$item) {
        $id=$ids[$lang];
        add_post_meta($id,'_lux_before_topic_edit',wp_slash($before[$lang]),true);
        if ($slug==='intros') {
            update_post_meta($id,'_luxureat_topic_intros',wp_slash($item['_luxureat_topic_intros']));
            lux_pair_require(luxureat_blog_intros($id)===$item['_luxureat_topic_intros'],"Summary $id");
            clean_post_cache($id);
        } else {
            $done=wp_update_post(wp_slash($item),true);
            if (is_wp_error($done)) wp_send_json_error($done->get_error_message());
        }
    }
    wp_send_json_success($ids);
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
            ready=true;log(batch.pairs.length+' pairs / '+'checked');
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
