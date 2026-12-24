<?php
defined('ABSPATH') || exit;

function luxureat_shared_roles() {
    return array('header-logo', 'footer-brand', 'footer-social', 'footer-contact', 'footer-bottom', 'privacy', 'cookie', 'terms', 'shipping', 'wechat', 'product-wechat', 'cookie-banner', 'event-atlas', 'newsletter', 'seasonal-welcome', 'purchase-guide');
}

// Front-end templates need several roles. Keep isolated REST and editor
// lookups narrow and never cache rendered blocks or public access decisions.
function luxureat_prime_shared_blocks($lang) {
    if (isset($GLOBALS['luxureat_shared_index'][$lang]) || !in_array($lang, array('zh', 'en'), true)) return;
    $roles = array('header-logo', 'footer-brand', 'footer-social', 'footer-contact', 'footer-bottom', 'newsletter', 'cookie-banner', 'product-wechat', 'seasonal-welcome');
    $posts = get_posts(array(
        'post_type' => 'wp_block', 'post_status' => array_keys(get_post_stati()),
        'numberposts' => -1, 'update_post_term_cache' => false,
        'meta_query' => array(
            array('key' => '_luxureat_shared_role', 'value' => $roles, 'compare' => 'IN'),
            array('key' => '_luxureat_lang', 'value' => $lang),
        ),
    ));
    $index = array_fill_keys($roles, array());
    foreach ($posts as $post) {
        $keys = get_post_meta($post->ID, '_luxureat_shared_role', false);
        // Fall back to the original per-role query for noncanonical identities.
        if (count($keys) !== 1 || !in_array($keys[0], $roles, true) || get_post_meta($post->ID, '_luxureat_lang', false) !== array($lang)) return;
        $index[$keys[0]][] = $post;
    }
    $GLOBALS['luxureat_shared_index'][$lang] = $index;
}

function luxureat_shared_post($role, $lang, $public = true) {
    if ($role === 'purchase-guide') return luxureat_purchase_pattern($lang, $public);
    if (!in_array($role, luxureat_shared_roles(), true) || !in_array($lang, array('zh', 'en'), true)) return null;
    if (isset($GLOBALS['luxureat_shared_index'][$lang][$role])) {
        $matches = $GLOBALS['luxureat_shared_index'][$lang][$role];
    } else {
        $matches = get_posts(array('post_type'=>'wp_block', 'post_status'=>array_keys(get_post_stati()), 'numberposts'=>2, 'meta_query'=>array('relation'=>'AND', array('key'=>'_luxureat_shared_role', 'value'=>$role), array('key'=>'_luxureat_lang', 'value'=>$lang))));
    }
    if (count($matches) !== 1) return null;
    $post = $matches[0];
    if (strpos($post->post_content, '<?') !== false || ($public && ($post->post_status !== 'publish' || $post->post_password !== ''))) return null;
    return $post;
}

function luxureat_shared_html($role, $lang) {
    $post = luxureat_shared_post($role, $lang);
    $html = $post ? do_blocks($post->post_content) : '';
    if ($role !== 'newsletter' && strpos($role, 'footer-') !== 0) return $html;
    if (stripos($html, '<img') === false) return $html;

    // Keep src intact for the welcome dialog and guide that reuse social icons.
    $tags = new WP_HTML_Tag_Processor($html);
    while ($tags->next_tag('IMG')) {
        $tags->set_attribute('loading', 'lazy');
        $tags->set_attribute('fetchpriority', 'low');
        $tags->set_attribute('decoding', 'async');
        if ($role !== 'footer-brand' || $tags->get_attribute('srcset')) continue;
        $attrs = luxureat_native_image_attributes($tags->get_attribute('src'));
        if (!empty($attrs['srcset'])) {
            $tags->set_attribute('srcset', $attrs['srcset']);
            $tags->set_attribute('sizes', 'auto, 112px');
        }
    }
    return $tags->get_updated_html();
}

function luxureat_shared_logo_url($lang) {
    $html = new WP_HTML_Tag_Processor(luxureat_shared_html('footer-brand', $lang));
    return $html->next_tag('IMG') ? (string) $html->get_attribute('src') : '';
}

function luxureat_shared_payload($lang) {
    luxureat_prime_shared_blocks($lang);
    return array(
        'welcomeHtml' => luxureat_shared_html('seasonal-welcome', $lang),
        'cookieHtml' => luxureat_shared_html('cookie-banner', $lang),
        'productWechatHtml' => luxureat_shared_html('product-wechat', $lang),
        'endpoint' => rest_url('luxureat/v1/shared/' . $lang . '/'),
        'catalogEndpoint' => rest_url('luxureat/v1/catalog/' . $lang . '/'),
    );
}

// Home and catalog templates call this before blocking stylesheets. Other
// entry routes use wp_head. Keep a single localized payload in either case.
function luxureat_shared_head() {
    static $printed = false;
    if ($printed) return;
    $printed = true;
    $lang = strpos(luxureat_current_route(), 'en') === 0 ? 'en' : 'zh';
    $payload = luxureat_shared_payload($lang);
    // The header follows the inline listing styles. Start its actual logo
    // early, using only the same eager, non-art-directed image as the header.
    echo luxureat_first_view_image_preload(luxureat_shared_html('header-logo', $lang));
    $guide = luxureat_purchase_guide($lang);
    if ($guide) $payload['purchaseGuide'] = $guide;
    // Use the same native candidates for the hint and the displayed image.
    if ($payload['welcomeHtml'] !== '') {
        $tags = new WP_HTML_Tag_Processor($payload['welcomeHtml']);
        if ($tags->next_tag('IMG') && !$tags->get_attribute('srcset')) {
            $image = luxureat_native_image_attributes($tags->get_attribute('src'));
            if (!empty($image['srcset'])) {
                $tags->set_attribute('srcset', $image['srcset']);
                $tags->set_attribute('sizes', '(max-width: 720px) min(92vw, 420px), min(37vw, 376px)');
                $payload['welcomeHtml'] = $tags->get_updated_html();
            }
        }
    }
    $script = 'window.LUXUREAT_SHARED = ' . wp_json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';';
    if ($guide || $payload['welcomeHtml'] !== '') {
        $script .= "\n" . file_get_contents(__DIR__ . '/assets/js/welcome.js');
    }
    wp_print_inline_script_tag($script, array('id' => 'luxureat-shared-head'));
    if ($guide) {
        echo '<style id="lux-purchase-shell">html.lux-purchase-open,html.lux-purchase-open body{overflow:hidden!important;overscroll-behavior:contain}body:has(dialog[open],.lux-header.is-menu-open,.lux-footer-modal:not([hidden])) #purchase-tab{visibility:hidden;pointer-events:none}</style>';
        wp_print_script_tag(array('defer' => true, 'src' => get_template_directory_uri() . '/assets/js/purchase-guide.js?v=' . luxureat_asset_version(__DIR__ . '/assets/js/purchase-guide.js')));
    }
}
add_action('wp_head', 'luxureat_shared_head', 2);

add_action('rest_api_init', function () {
    register_rest_route('luxureat/v1', '/shared/(?P<lang>zh|en)/(?P<role>privacy|cookie|terms|shipping|wechat)', array(
        'methods'=>'GET', 'permission_callback'=>'__return_true',
        'callback'=>function ($request) {
            $post = luxureat_shared_post($request['role'], $request['lang']);
            $response = $post ? new WP_REST_Response(array('html'=>do_blocks($post->post_content))) : new WP_REST_Response(array('code'=>'luxureat_shared_unavailable', 'message'=>'Content unavailable.'), 404);
            $response->header('Cache-Control', 'no-store, max-age=0');
            return $response;
        },
    ));
});



add_action('admin_menu', function () {
    add_management_page('LuxurEat 共享内容', 'LuxurEat 共享内容', 'edit_pages', 'luxureat-shared-content', function () {
        if (!current_user_can('edit_pages')) return;
        echo '<div class="wrap"><h1>LuxurEat 共享内容</h1><p>各位置分别使用原生 WordPress 区块编辑；中英文分别保存。现有草稿和私密状态均予保留。</p><table class="widefat"><thead><tr><th>位置</th><th>语言</th><th>状态</th><th>编辑</th></tr></thead><tbody>';
        foreach (array('zh', 'en') as $lang) foreach (luxureat_shared_roles() as $role) {
            $post = luxureat_shared_post($role, $lang, false);
            echo '<tr><td>' . esc_html($role) . '</td><td>' . esc_html($lang) . '</td><td>' . esc_html($post ? $post->post_status : '未关联或身份冲突') . '</td><td>';
            if ($post && current_user_can('edit_post', $post->ID)) echo '<a href="' . esc_url(get_edit_post_link($post->ID)) . '">' . esc_html($post->post_title) . '</a>';
            echo '</td></tr>';
        }
        echo '</tbody></table>';
        echo '</div>';
    });
});
