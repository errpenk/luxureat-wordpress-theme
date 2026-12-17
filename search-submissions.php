<?php
defined('ABSPATH') || exit;

add_action('init', function () {
    global $wp_filter;
    foreach ($wp_filter['transition_post_status']->callbacks ?? array() as $priority=>$callbacks) foreach ($callbacks as $callback) {
        $handler = $callback['function'];
        if (!is_array($handler) || !($handler[0] instanceof BWT_IndexNow_Admin) || $handler[1] !== 'on_post_published') continue;
        $updates = array();
        remove_action('transition_post_status', $handler, $priority);
        add_action('transition_post_status', function ($new, $old, $post) use (&$updates) {
            if (!isset($updates[$post->ID])) $updates[$post->ID] = array('old'=>$old);
            $updates[$post->ID]['new'] = $new;
        }, $priority, 3);
        // Yoast and native route fields may be saved after the status transition.
        add_action('shutdown', function () use (&$updates, $handler) {
            foreach ($updates as $id=>$state) {
                $post = get_post($id);
                if ($post) call_user_func($handler, $state['new'], $state['old'], $post);
            }
        }, 20);
    }
}, 99);

function luxureat_baidu_update_url($id) {
    $post = get_post($id);
    if (!$post || !in_array($post->post_type, array('post', 'page'), true) || $post->post_status !== 'publish'
        || $post->post_password !== '' || (string) get_option('blog_public', '1') === '0'
        || get_post_meta($id, '_yoast_wpseo_meta-robots-noindex', true) === '1') return '';
    $canonical = trim((string) get_post_meta($id, '_yoast_wpseo_canonical', true));
    $url = explode('#', $canonical ?: get_permalink($post), 2)[0];
    if (wp_parse_url($url, PHP_URL_HOST) !== wp_parse_url(home_url('/'), PHP_URL_HOST)) return '';
    foreach (luxureat_static_seo_catalog(false) as $route=>$meta) {
        if ($url === luxureat_static_url($route) && $meta['indexable'] && luxureat_content_route_available($route)) return $url;
    }
    return '';
}

function luxureat_baidu_updates_paused() {
    return get_option('baiduseo_bd_chao') === current_time('Y-m-d') || get_transient('luxureat_baidu_update_backoff');
}

function luxureat_process_baidu_updates() {
    global $wpdb;
    if (luxureat_baidu_updates_paused() || !baiduseo_kp::baiduseo_wzt_log()) return;
    $name = 'baiduseo_my_minute_task';
    $snapshot = $wpdb->get_row($wpdb->prepare("SELECT option_id, option_value FROM {$wpdb->options} WHERE option_name = %s", $name), ARRAY_A);
    if (!$snapshot) return;
    $tasks = maybe_unserialize($snapshot['option_value']);
    if (!is_array($tasks)) $tasks = json_decode($snapshot['option_value'], true);
    if (!is_array($tasks)) return;
    // Claim only this snapshot; concurrent editor saves must remain in the queue.
    if ($wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_id = %d AND option_name = %s AND BINARY option_value = %s", $snapshot['option_id'], $name, $snapshot['option_value'])) !== 1) return;
    wp_cache_delete($name, 'options'); wp_cache_delete('alloptions', 'options');
    $settings = get_option('baiduseo_zz', array());
    $endpoint = str_replace('&#038;', '&', $settings['zz_link'] ?? '');
    $sent = array(); $attempts = 0;
    foreach ($tasks as $id) {
        $id = is_scalar($id) ? (int) $id : 0;
        $url = $id > 0 ? luxureat_baidu_update_url($id) : '';
        if ($url === '' || !empty($sent[$url])) continue;
        if ($attempts >= 5 || array_key_exists($url, $sent) || luxureat_baidu_updates_paused()) {
            baiduseo_cron_ts::enqueue($id); continue;
        }
        $attempts++;
        $response = null;
        $capture = function ($result, $context, $transport, $args, $request_url) use (&$response, $endpoint) {
            if ($context === 'response' && $request_url === $endpoint) $response = $result;
        };
        add_action('http_api_debug', $capture, 10, 5);
        try {
            baiduseo_zz::bdts(array($url));
        } catch (Throwable $error) {
            $response = new WP_Error('luxureat_baidu_submission', 'Submission failed.');
        } finally {
            remove_action('http_api_debug', $capture, 10);
        }
        $body = !is_wp_error($response) && is_array($response) ? json_decode(wp_remote_retrieve_body($response), true) : null;
        $sent[$url] = is_array($body) && !isset($body['error']) && (int) ($body['success'] ?? 0) > 0;
        if ($sent[$url]) {
            if (isset($body['remain']) && (int) $body['remain'] === 0) update_option('baiduseo_bd_chao', current_time('Y-m-d'), false);
            continue;
        }
        baiduseo_cron_ts::enqueue($id);
        if (($body['message'] ?? '') === 'over quota') update_option('baiduseo_bd_chao', current_time('Y-m-d'), false);
        else set_transient('luxureat_baidu_update_backoff', true, 15 * MINUTE_IN_SECONDS);
    }
}

add_action('init', function () {
    global $wp_filter;
    $settings = get_option('baiduseo_zz', array());
    if (!class_exists('baiduseo_cron_ts') || !class_exists('baiduseo_zz') || ($settings['pingtai'] ?? '') !== '1'
        || strpos((string) ($settings['status'] ?? ''), '1') === false) return;
    foreach ($wp_filter['baiduseo_my_minute_task_hook']->callbacks ?? array() as $priority=>$callbacks) foreach ($callbacks as $callback) {
        $handler = $callback['function'];
        if (is_array($handler) && $handler[0] instanceof baiduseo_cron_ts && $handler[1] === 'baiduseo_my_minute_task') {
            remove_action('baiduseo_my_minute_task_hook', $handler, $priority);
            add_action('baiduseo_my_minute_task_hook', 'luxureat_process_baidu_updates');
            $GLOBALS['luxureat_baidu_updates_active'] = true;
        }
    }
}, 99);

add_action('admin_notices', function () {
    if (empty($GLOBALS['luxureat_baidu_updates_active']) || !current_user_can('manage_options') || ($_GET['page'] ?? '') !== 'baiduseo') return;
    $tasks = get_option('baiduseo_my_minute_task', array());
    if (is_string($tasks)) $tasks = json_decode($tasks, true);
    $count = is_array($tasks) ? count($tasks) : 0;
    $message = '百度自动提交：文章和页面保存后自动入队；当前待处理更新 ' . $count . ' 条。';
    if (get_option('baiduseo_bd_chao') === current_time('Y-m-d')) $message .= ' 今日额度已用尽，队列已保留，日期切换后自动重试。';
    elseif (get_transient('luxureat_baidu_update_backoff')) $message .= ' 接口暂时失败，稍后自动重试。';
    echo '<div class="notice notice-info"><p>' . esc_html($message) . '</p></div>';
});
