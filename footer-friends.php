<?php
defined('ABSPATH') || exit;

// SEO 合集 verifies the home page even before an exchange has been approved.
// Keep the plugin's verification marker, but not its global CSS, JS or placeholder.
function luxureat_footer_friends() {
    if (!is_callable(array('baiduseo_seo', 'baiduseo_friends_hh')) ||
        !is_callable(array('baiduseo_common', 'baiduseo_url'))) return '';

    ob_start();
    try {
        // Use the plugin's site-specific key, just as its native shortcode does.
        $key = md5(baiduseo_common::baiduseo_url(0));
        baiduseo_seo::baiduseo_friends_hh($key);
        $html = ob_get_contents();
    } catch (Throwable $e) {
        return '';
    } finally {
        ob_end_clean();
    }
    if (strpos($html, $key) === false) return '';
    $marker = '<span hidden>' . esc_html($key) . '</span>';
    // Both plugin layouts output plain text anchors. The no-match fallback
    // points back to "/" and must not create a visible empty footer section.
    preg_match_all('~<a href="([^"]+)" target="_blank">([^<]+)</a>~i', $html, $rows, PREG_SET_ORDER);
    $links = array();
    foreach ($rows as $row) {
        $url = html_entity_decode($row[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (!preg_match('~^https?://~i', $url) || !wp_parse_url($url, PHP_URL_HOST)) continue;
        $href = esc_url($url, array('http','https'));
        $text = trim(html_entity_decode($row[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($href === '' || $text === '') continue;
        $links[$href] = '<a href="' . $href . '" target="_blank" rel="noopener">' . esc_html($text) . '</a>';
    }
    if (!$links) return $marker;
    return $marker . '<div class="lux-footer-friends baiduseo_linkhh_box"><span>友情链接</span>'
        . implode('', $links) . '</div>';
}
