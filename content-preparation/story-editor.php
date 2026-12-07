<?php
defined('ABSPATH') || exit;

function luxureat_prepare_story_editor_fields() {
    return array('order'=>'排列顺序', 'eyebrow'=>'故事眉题', 'meta'=>'刊物 / 期号', 'archive'=>'系列名称', 'archiveGroup'=>'往期随笔分组（留空不列入）', 'coverPosition'=>'主图位置', 'cardPosition'=>'卡片图片位置', 'cardEyebrow'=>'独立卡片眉题', 'cardTitle'=>'独立卡片标题', 'cardText'=>'独立卡片简介');
}

luxureat_preparation_ignore_hook('add_meta_boxes_post', function ($post) {
    if (get_post_meta($post->ID, '_luxureat_kind', true) !== 'story') return;
    add_meta_box('luxureat-story-presentation', 'LuxurEat 品牌故事与媒体', function ($post) {
        $raw=get_post_meta($post->ID, '_luxureat_story_data', true); $data=json_decode($raw,true);
        if (!is_array($data)) { echo '<p>故事展示字段无法读取，原内容已保留。</p>'; return; }
        wp_nonce_field('luxureat-story-editor','luxureat_story_nonce');
        echo '<div id="luxureat-story-editor" data-editor-prefix="luxureat_story"><input type="hidden" name="luxureat_story[version]" value="'.esc_attr(hash('sha256',$raw)).'"><p>标题、摘要、正文段落、章节、章节图片 / ALT、引用和特色图片使用原有编辑栏。独立卡片及以下展示字段只影响当前故事。</p>';
        foreach (array_merge(luxureat_prepare_story_editor_fields(),array('tocLabels'=>'目录简称（每行一项）','related'=>'相关阅读故事 ID（每行一项）')) as $key=>$label) {
            $value=in_array($key,array('tocLabels','related'),true)?implode("\n",$data[$key]??array()):($data[$key]??'');
            echo '<p><label>'.esc_html($label).'<br><textarea class="widefat" rows="'.($key==='cardText'?5:2).'" name="luxureat_story['.esc_attr($key).']">'.esc_textarea($value).'</textarea></label></p>';
        }
        luxureat_prepare_product_editor_row('cardImage',0,array('_mime'=>'image','src'=>$data['cardImageId']??''),array('src'=>'独立卡片图片（清空则跟随特色图片）'),'luxureat_story');
        if (isset($data['aboutPresentation'])) {
            $about=$data['aboutPresentation']; echo '<details><summary><strong>关于我们：额外媒体与介绍</strong></summary>';
            foreach (array('kicker'=>'区块眉题','title'=>'区块标题','journal'=>'刊物名称','story'=>'故事标签','madeIn'=>'产地标签','portrait'=>'主图此处 ALT') as $key=>$label) echo '<p><label>'.esc_html($label).'<br><input class="widefat" name="luxureat_story[about][labels]['.esc_attr($key).']" value="'.esc_attr($about['labels'][$key]??'').'"></label></p>';
            foreach (array('divider'=>array('alt'=>'分隔图片此处 ALT','section'=>'分隔图前的章节序号（从 0 开始）'),'tour'=>array('url'=>'VR 网址','title'=>'VR 标题','caption'=>'VR 图注','linkLabel'=>'VR 链接文字','section'=>'VR 前的章节序号（从 0 开始）')) as $group=>$fields) foreach ($fields as $key=>$label) echo '<p><label>'.esc_html($label).'<br><input class="widefat" name="luxureat_story[about]['.esc_attr($group).']['.esc_attr($key).']" value="'.esc_attr($about[$group][$key]??'').'"></label></p>';
            luxureat_prepare_product_editor_row('divider',0,array('_mime'=>'image','src'=>$about['divider']['attachmentId']??''),array('src'=>'关于我们：独立分隔图片'),'luxureat_story'); echo '</details>';
        }
        echo '</div>';
    },'post','normal');
});
luxureat_preparation_ignore_hook('admin_enqueue_scripts',function($hook){
    if (!in_array($hook,array('post.php','post-new.php'),true)) return;
    $post=get_post(); if (!$post || get_post_meta($post->ID,'_luxureat_kind',true)!=='story') return;
    wp_enqueue_media(array('post'=>$post->ID)); wp_enqueue_script('luxureat-product-editor',get_template_directory_uri().'/assets/js/product-editor.js',array('media-editor'),filemtime(__DIR__.'/assets/js/product-editor.js'),true);
});

function luxureat_prepare_story_editor_data($post,$input) {
    $data=json_decode(get_post_meta($post->ID,'_luxureat_story_data',true),true);$lang=get_post_meta($post->ID,'_luxureat_lang',true);
    if (!is_array($data)||!is_array($input)) return new WP_Error('luxureat_story_fields','Invalid story fields.');
    foreach(luxureat_prepare_story_editor_fields() as$key=>$label) if(array_key_exists($key,$input)) {
        if(!is_string($input[$key])) return new WP_Error('luxureat_story_fields','Invalid story text.');
        $value=sanitize_textarea_field($input[$key]);
        if($key==='order') { if(!preg_match('/^-?\d+$/',$value)||abs((float)$value)>2147483647) return new WP_Error('luxureat_story_fields','Invalid story order.');$value=(int)$value; }
        $data[$key]=$value;
    }
    foreach(array('tocLabels','related')as$key) if(array_key_exists($key,$input)) {
        if(!is_string($input[$key])) return new WP_Error('luxureat_story_fields','Invalid story references.');
        $text=sanitize_textarea_field($input[$key]);$values=$text===''?array():array_map('trim',preg_split('/\r\n|\r|\n/',$text));
        if($key==='related') foreach($values as$id) if(!preg_match('/^'.$lang.'-[a-z0-9-]+$/',$id)||!luxureat_prepare_cms_post($id,$lang,'story')) return new WP_Error('luxureat_story_fields','Invalid same-language related story.');
        $data[$key]=$values;
    }
    foreach(array('cardImage','divider')as$key) if(array_key_exists($key,$input)) {
        $row=$input[$key][0]??null;if(!is_array($row)||!is_string($row['src']??null)) return new WP_Error('luxureat_story_fields','Invalid story image.');
        if($row['src']===''&&$key==='cardImage') { unset($data['cardImage'],$data['cardImageId']);continue; }
        $url=luxureat_prepare_product_attachment_url($row['src'],'image');if(is_wp_error($url))return$url;
        if($key==='cardImage'){$data['cardImage']=$url;$data['cardImageId']=(int)$row['src'];}
        else {if(!isset($data['aboutPresentation']))return new WP_Error('luxureat_story_fields','Not an about story.');$data['aboutPresentation']['divider']['src']=$url;$data['aboutPresentation']['divider']['attachmentId']=(int)$row['src'];}
    }
    if(isset($input['about'])) {
        if(!isset($data['aboutPresentation'])||!is_array($input['about']))return new WP_Error('luxureat_story_fields','Invalid about fields.');
        foreach(array('labels'=>array('kicker','title','journal','story','madeIn','portrait'),'divider'=>array('alt','section'),'tour'=>array('url','title','caption','linkLabel','section'))as$group=>$keys) {
            if(!isset($input['about'][$group]))continue;
            if(!is_array($input['about'][$group]))return new WP_Error('luxureat_story_fields','Invalid about group.');
            foreach($keys as$key)if(array_key_exists($key,$input['about'][$group])) {
                $value=$input['about'][$group][$key];if(!is_string($value))return new WP_Error('luxureat_story_fields','Invalid about text.');
                if($key==='section'){if(!ctype_digit($value)||(int)$value>100)return new WP_Error('luxureat_story_fields','Invalid section position.');$value=(int)$value;}
                elseif($key==='url'){if(!preg_match('~^https?://~i',$value)||preg_match('/[\x00-\x20\\\\]/',$value))return new WP_Error('luxureat_story_fields','Invalid tour URL.');$value=esc_url_raw($value,array('http','https'));if($value==='')return new WP_Error('luxureat_story_fields','Invalid tour URL.');}
                else $value=sanitize_text_field($value);
                $data['aboutPresentation'][$group][$key]=$value;
            }
        }
    }
    return $data;
}
luxureat_preparation_ignore_hook('save_post_post',function($id,$post){
    if(get_post_meta($id,'_luxureat_kind',true)!=='story'||wp_is_post_revision($id)||wp_is_post_autosave($id)||!current_user_can('edit_post',$id))return;
    $nonce=$_POST['luxureat_story_nonce']??'';if(!is_string($nonce)||!wp_verify_nonce(wp_unslash($nonce),'luxureat-story-editor')||!isset($_POST['luxureat_story']))return;
    $input=wp_unslash($_POST['luxureat_story']);$before=get_post_meta($id,'_luxureat_story_data',true);
    $valid=is_array($input)&&is_string($input['version']??null)&&hash_equals(hash('sha256',$before),$input['version']);
    $data=$valid?luxureat_prepare_story_editor_data($post,$input):new WP_Error('luxureat_story_changed','Story changed while editing.');
    if(!is_wp_error($data)){$after=wp_json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);if($after===$before||update_post_meta($id,'_luxureat_story_data',wp_slash($after),$before))return;}
    luxureat_preparation_filter('redirect_post_location',function($url){return add_query_arg('luxureat_story_error','1',$url);});
},10,2);
luxureat_preparation_ignore_hook('admin_notices',function(){if(($_GET['luxureat_story_error']??'')==='1')echo '<div class="notice notice-error"><p>品牌故事展示字段未保存：请检查顺序、同语言关联、媒体和 VR 网址，或重新载入其他窗口已修改的记录。原展示字段已保留。</p></div>';});
