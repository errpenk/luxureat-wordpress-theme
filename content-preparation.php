<?php
defined('ABSPATH') || exit;

// Only the explicitly submitted admin batch loads migration code; public requests keep the current renderer.
function luxureat_preparation_ignore_hook(...$args) {}
function luxureat_preparation_filter($hook, ...$args) { if ($hook === 'big_image_size_threshold') return add_filter($hook, ...$args); }
function luxureat_preparation_remove_filter($hook, ...$args) { if ($hook === 'big_image_size_threshold') return remove_filter($hook, ...$args); }
function luxureat_preparation_steps() {
    return array('blog_presentation','gallery_presentation','news_presentation','product_originals','product_media','product_presentation','product_facts','recipe_originals','recipe_presentation','event_presentation','story_format','story_presentation','page_originals','page_controls','page_media','background_originals','page_backgrounds','shared_originals','shared_content','collection_pages','seo','legacy_media');
}
function luxureat_preparation_legacy_media() {
    luxureat_prepare_seed_acquire_lock(); $log=array();
    try {
        $manifest=json_decode(file_get_contents(__DIR__.'/content-preparation/legacy-media-manifest.json'),true);
        if (!is_array($manifest['assets'] ?? null) || !is_array($manifest['originals'] ?? null)) throw new RuntimeException('Invalid audited legacy media manifest.');
        $index=luxureat_prepare_seed_hash_index(); $paths=array();
        foreach ($manifest['assets'] as $path=>$hash) {
            $matches=$index[$hash] ?? array();
            if (!$matches && isset($manifest['originals'][$path], $manifest['assets'][$manifest['originals'][$path]])) $matches=$index[$manifest['assets'][$manifest['originals'][$path]]] ?? array();
            if (!$matches) continue;
            sort($matches,SORT_NUMERIC); $paths[(int)$matches[0]][]=$path;
        }
        foreach ($paths as $id=>$added) {
            $before=get_post_meta($id,'_luxureat_legacy_paths',true);
            if ($before !== '' && !is_array($before)) throw new RuntimeException('Invalid existing legacy media aliases.');
            $after=array_values(array_unique(array_merge(is_array($before)?$before:array(),$added))); sort($after);
            if ($after === $before) continue;
            if (!update_post_meta($id,'_luxureat_legacy_paths',$after,$before)) throw new RuntimeException('Legacy media aliases changed while preparing.');
            $log[]=array('action'=>'legacy_media_aliases','id'=>$id,'paths'=>count($after));
            if (count($log)>=10) break;
        }
        return $log;
    } finally { delete_option('luxureat_seed_lock'); }
}
function luxureat_preparation_form($continue = false) {
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="luxureat_native_prepare">';
    wp_nonce_field('luxureat-native-prepare');
    submit_button($continue ? '继续分批迁移' : '开始分批迁移', 'primary', 'submit');
    echo '</form>';
}
add_action('admin_menu', function () {
    add_management_page('LuxurEat 生产迁移', 'LuxurEat 生产迁移', 'manage_options', 'luxureat-native-prepare', function () {
        echo '<div class="wrap"><h1>LuxurEat 生产迁移</h1><p>补齐本次已核对的公开内容、原图、媒体角色、语言关联和 SEO；保留原草稿、已有正文与已有设置。每次请求只执行一个有数量上限的批次，出错立即停止。</p>';
        $progress = get_option('luxureat_native_prepare_progress', array('step'=>0,'batches'=>0,'changes'=>0));
        echo '<p>阶段 ' . (int) $progress['step'] . '/22；已执行批次 ' . (int) $progress['batches'] . '；已记录变更 ' . (int) $progress['changes'] . '。</p>';
        luxureat_preparation_form(); echo '</div>';
    });
});
add_action('admin_post_luxureat_native_prepare', function () {
    if (!current_user_can('manage_options') || !current_user_can('upload_files') || !current_user_can('unfiltered_html')) wp_die('Permission denied.', '', array('response'=>403));
    check_admin_referer('luxureat-native-prepare');
    if (get_stylesheet() !== 'luxureat-wordpress-theme') wp_die('Unexpected active theme.');
    if (!add_option('luxureat_native_prepare_request_lock', time(), '', false)) wp_die('Another production batch is still running.');
    $progress = get_option('luxureat_native_prepare_progress', array('step'=>0,'batches'=>0,'changes'=>0));
    $steps = luxureat_preparation_steps(); $error = ''; $log = array();
    try {
        require_once __DIR__ . '/content-preparation/functions.php';
        $step = $steps[$progress['step']] ?? '';
        if ($step !== '') {
            if (in_array($step, array('recipe_originals','recipe_presentation'), true)) $log = luxureat_prepare_seed_recipe_presentation($step === 'recipe_originals');
            elseif (in_array($step, array('page_originals','page_media'), true)) $log = luxureat_prepare_seed_page_media($step === 'page_originals');
            elseif (in_array($step, array('background_originals','page_backgrounds'), true)) $log = luxureat_prepare_seed_page_backgrounds($step === 'background_originals');
            elseif (in_array($step, array('shared_originals','shared_content'), true)) $log = luxureat_prepare_seed_shared_content($step === 'shared_originals');
            elseif ($step === 'legacy_media') $log = luxureat_preparation_legacy_media();
            else { $callback = 'luxureat_prepare_seed_' . $step; if (!function_exists($callback)) throw new RuntimeException('Unknown preparation step.'); $log = $callback(); }
            if (!is_array($log) || count($log) > 10) throw new RuntimeException('Invalid bounded batch result.');
            if (!$log) $progress['step']++;
            $progress['batches']++; $progress['changes'] += count($log);
            $history = get_option('luxureat_native_prepare_log', array()); $history[] = array('at'=>gmdate('c'),'step'=>$step,'records'=>$log); update_option('luxureat_native_prepare_log', $history, false);
            update_option('luxureat_native_prepare_progress', $progress, false);
        }
        if (function_exists('wp_cache_clear_cache')) wp_cache_clear_cache();
    } catch (Throwable $failure) { $error = $failure->getMessage(); }
    finally { delete_option('luxureat_native_prepare_request_lock'); }
    nocache_headers();
    if ($error !== '') status_header(500);
    echo '<!doctype html><html lang="zh"><meta charset="utf-8"><title>LuxurEat 生产迁移</title><body style="font:18px/1.7 system-ui;max-width:900px;margin:50px auto"><h1>LuxurEat 生产迁移</h1>';
    echo '<p>阶段 ' . (int) $progress['step'] . '/22；批次 ' . (int) $progress['batches'] . '；已记录变更 ' . (int) $progress['changes'] . '。</p>';
    if ($error !== '') { echo '<p role="alert">迁移已停止：' . esc_html($error) . '</p>'; }
    elseif ($progress['step'] >= count($steps)) echo '<p role="status">受控生产数据准备已完成。现有前端仍保持运行，可以切换 WordPress 原生读取版本。</p>';
    else { echo '<p role="status">当前阶段：' . esc_html($steps[$progress['step']]) . '；上批 ' . count($log) . ' 条变更。</p>'; luxureat_preparation_form(true); echo '<script>setTimeout(function(){document.querySelector("form").requestSubmit()},800)</script>'; }
    echo '</body></html>'; exit;
});
