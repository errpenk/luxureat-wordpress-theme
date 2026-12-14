<?php
defined('ABSPATH') || exit;

// Keep customer data out of posts, search, feeds, REST, and content exports.
function luxureat_inquiry_table() {
    global $wpdb;
    return $wpdb->prefix . 'luxureat_inquiries';
}

// Use a site-specific, non-autoloaded key independent of rotating login salts.
// Back up this option with the archive. It does not protect a full database dump.
function luxureat_inquiry_key() {
    global $wpdb;
    if (!function_exists('sodium_crypto_secretbox') || !function_exists('sodium_crypto_secretbox_open')) return false;
    $key = get_option('luxureat_inquiry_key_v1', '');
    if (get_option('luxureat_inquiry_schema') !== '1') {
        $table = luxureat_inquiry_table();
        $result = $wpdb->query("CREATE TABLE IF NOT EXISTS `$table` (
            ref varchar(24) NOT NULL PRIMARY KEY,
            created_gmt datetime NOT NULL,
            form_kind varchar(12) NOT NULL,
            lang varchar(4) NOT NULL,
            payload longtext NOT NULL,
            transport varchar(12) NOT NULL,
            receipt varchar(12) NOT NULL,
            checked_gmt datetime NULL,
            checked_by bigint unsigned NULL,
            KEY created_ref (created_gmt,ref)
        ) " . $wpdb->get_charset_collate());
        if ($result === false) return false;
        if (!$key) {
            if ((string) $wpdb->get_var("SELECT COUNT(*) FROM `$table`") !== '0') return false;
            add_option('luxureat_inquiry_key_v1', bin2hex(random_bytes(32)), '', false);
            $key = get_option('luxureat_inquiry_key_v1', '');
        }
        if ($key) update_option('luxureat_inquiry_schema', '1', false);
    }
    return is_string($key) && preg_match('/^[a-f0-9]{64}$/D', $key) ? hex2bin($key) : false;
}

function luxureat_inquiry_warning() {
    update_option('luxureat_inquiry_last_error', gmdate('Y-m-d H:i:s'), false);
}

// Store only coarse, consented attribution inside the existing encrypted record.
// These are client-supplied hints, never authorization or delivery evidence.
function luxureat_inquiry_attribution($quote) {
    $cookie = $_COOKIE['luxureat_cookie_consent'] ?? '';
    if (!is_string($cookie)) return array();
    $consent = json_decode(wp_unslash($cookie), true);
    if (!is_array($consent) || ($consent['value'] ?? '') !== 'analytics'
        || !is_numeric($consent['expires'] ?? null) || (float) $consent['expires'] <= microtime(true) * 1000) return array();

    $read = static function ($key) {
        $raw = $_POST[$key] ?? '';
        return is_string($raw) && strlen($raw) <= 100 ? wp_unslash($raw) : '';
    };
    $source = $read('inquiry_source');
    if (!isset(luxureat_inquiry_sources()[$source])) return array();
    $fields = array('inquiry_source' => $source);
    $placement = $read('cta_location');
    if (in_array($placement, array('product_page', 'product_dialog', 'related_products', 'contact_page', 'content', 'navigation', 'footer', 'page'), true)) {
        $fields['cta_location'] = $placement;
    }
    $product = $read('inquiry_product');
    if (preg_match('/^[a-z0-9][a-z0-9_-]{0,79}$/iD', $product) && !preg_match('/^[0-9]{7,}$/D', $product)) $fields['inquiry_product'] = $product;
    if ($quote) {
        $sku = $read('product_sku');
        if (preg_match('/^[a-z0-9][a-z0-9._-]{0,79}$/iD', $sku) && !preg_match('/^[0-9]{7,}$/D', $sku)) $fields['product_sku'] = $sku;
        $format = $read('product_format');
        if (preg_match('/^(?:[0-9]{1,3} *[x×] *)?[0-9]{1,5}(?:[.,][0-9]{1,3})? *(?:mg|kg|g|ml|l|oz|克|千克|公斤|毫升|升)$/iuD', $format)) $fields['product_format'] = $format;
    }
    return $fields;
}

function luxureat_inquiry_sources() {
    return array(
        'baidu' => '百度', 'google' => 'Google', 'wechat' => '微信链接',
        'wechat_browser' => '微信内打开（渠道未确认）', 'other_campaign' => '其他推广标记',
        'other_referral' => '其他外部引荐', 'direct_unknown' => '直接访问或未知',
    );
}

function luxureat_inquiry_save($quote, $zh, $fields) {
    global $wpdb;
    try {
        $key = luxureat_inquiry_key();
        if ($key) {
            $ref = 'LX-' . strtoupper(bin2hex(random_bytes(8)));
            $nonce = random_bytes(24);
            $json = wp_json_encode(array('ref' => $ref, 'fields' => $fields));
            if ($json !== false && $wpdb->insert(luxureat_inquiry_table(), array(
                'ref' => $ref, 'created_gmt' => gmdate('Y-m-d H:i:s'),
                'form_kind' => $quote ? 'quote' : 'contact', 'lang' => $zh ? 'zh' : 'en',
                'payload' => base64_encode($nonce . sodium_crypto_secretbox($json, $nonce, $key)),
                'transport' => 'unknown', 'receipt' => 'unverified',
            )) === 1) return $ref;
        }
    } catch (Throwable $e) {
        // A storage fault must not interrupt the existing notification path.
    }
    luxureat_inquiry_warning();
    return '';
}

function luxureat_inquiry_transport($ref, $accepted) {
    global $wpdb;
    if (!$ref) return;
    try {
        if ($wpdb->update(luxureat_inquiry_table(), array('transport' => $accepted ? 'accepted' : 'failed'), array('ref' => $ref)) === 1) return;
    } catch (Throwable $e) {
        // Leave the original row intact with unknown transport status.
    }
    luxureat_inquiry_warning();
}

function luxureat_inquiry_allowed() {
    return current_user_can('manage_options') && in_array('administrator', (array) wp_get_current_user()->roles, true);
}

function luxureat_inquiry_fields($row, $key) {
    if (!luxureat_inquiry_allowed() || !$key) return false;
    $blob = base64_decode($row->payload, true);
    if ($blob === false || strlen($blob) < 40) return false;
    $plain = sodium_crypto_secretbox_open(substr($blob, 24), substr($blob, 0, 24), $key);
    if ($plain === false) return false;
    $data = json_decode($plain, true);
    return ($data['ref'] ?? '') === $row->ref && is_array($data['fields'] ?? null) ? $data['fields'] : false;
}

function luxureat_inquiry_receipts() {
    return array('unverified' => '未核实', 'received' => '已人工核实收件', 'bounced' => '已人工核实退信');
}

function luxureat_inquiry_url($ref = '') {
    return admin_url('tools.php?page=luxureat-inquiries' . ($ref ? '&ref=' . rawurlencode($ref) : ''));
}

function luxureat_inquiry_review() {
    global $wpdb;
    if (!luxureat_inquiry_allowed() || $_SERVER['REQUEST_METHOD'] !== 'POST') wp_die('无权操作。', '', array('response' => 403));
    $ref = sanitize_text_field(wp_unslash($_POST['ref'] ?? ''));
    $receipt = sanitize_key(wp_unslash($_POST['receipt'] ?? ''));
    if (!preg_match('/^LX-[A-F0-9]{16}$/D', $ref) || !isset(luxureat_inquiry_receipts()[$receipt])) wp_die('请检查编号和收件状态。');
    check_admin_referer('luxureat-inquiry-' . $ref);
    $updated = $wpdb->update(luxureat_inquiry_table(), array(
        'receipt' => $receipt, 'checked_gmt' => gmdate('Y-m-d H:i:s'), 'checked_by' => get_current_user_id(),
    ), array('ref' => $ref));
    if ($updated === false) wp_die('状态保存失败，请重试。');
    wp_safe_redirect(luxureat_inquiry_url($ref));
    exit;
}
add_action('admin_post_luxureat_inquiry_review', 'luxureat_inquiry_review');

function luxureat_inquiry_admin() {
    global $wpdb;
    if (!luxureat_inquiry_allowed()) wp_die('无权查看。', '', array('response' => 403));
    $key = luxureat_inquiry_key();
    $table = luxureat_inquiry_table();
    $transport = array('unknown' => '结果未知', 'accepted' => '接口已受理', 'failed' => '接口失败');
    $receipts = luxureat_inquiry_receipts();
    $base = luxureat_inquiry_url();
    $ref = strtoupper(trim(sanitize_text_field(wp_unslash($_GET['ref'] ?? ''))));
    $page = max(1, absint($_GET['paged'] ?? 1));
    echo '<div class="wrap"><h1>询价记录</h1><p>仅管理员可查 · 长期保留 · 只记录通过校验的表单提交。邮件接口受理后，请在收件箱中搜索询价编号，核实后再更新状态。</p>';
    echo '<p>点开编号可查看访问来源和产品入口。仅在访客同意分析统计且有相应信息时记录。入口产品与客户最终填写的需求可能不同。</p>';
    $last = get_option('luxureat_inquiry_last_error', '');
    if ($last) echo '<div class="notice notice-error"><p>最近一次留档或状态写入异常发生于 ' . esc_html(get_date_from_gmt($last)) . '，对应记录可能不完整。</p></div>';
    if (!$key) {
        echo '<div class="notice notice-error"><p>无法打开询价存档，请检查数据库、加密支持及原存档密钥。</p></div></div>';
        return;
    }
    echo '<form method="get" action="' . esc_url(admin_url('tools.php')) . '"><input type="hidden" name="page" value="luxureat-inquiries">';
    echo '<label>询价编号 <input name="ref" maxlength="19" placeholder="LX-…" value="' . esc_attr($ref) . '"></label> <button class="button">查找</button> <a class="button" href="' . esc_url($base) . '">全部记录</a></form><br>';
    if ($ref) {
        $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM `$table` WHERE ref = %s", $ref));
    } else {
        $rows = $wpdb->get_results($wpdb->prepare("SELECT ref, created_gmt, form_kind, lang, transport, receipt FROM `$table` ORDER BY created_gmt DESC, ref DESC LIMIT 26 OFFSET %d", ($page - 1) * 25));
    }
    if ($wpdb->last_error) {
        echo '<p>暂时无法读取询价，请检查存档表。</p></div>';
        return;
    }
    echo '<table class="widefat striped"><thead><tr><th>编号</th><th>提交时间（站点时间）</th><th>表单</th><th>发信接口</th><th>收件核对</th></tr></thead><tbody>';
    if (!$rows) echo '<tr><td colspan="5">暂无匹配的询价记录。</td></tr>';
    foreach (array_slice($rows, 0, 25) as $row) {
        $kind = ($row->lang === 'zh' ? '中文' : '英文') . ($row->form_kind === 'quote' ? '企业报价' : '普通咨询');
        echo '<tr><td><a href="' . esc_url(luxureat_inquiry_url($row->ref)) . '">' . esc_html($row->ref) . '</a></td><td>' . esc_html(get_date_from_gmt($row->created_gmt)) . '</td><td>' . esc_html($kind) . '</td><td>' . esc_html($transport[$row->transport] ?? '结果未知') . '</td><td>' . esc_html($receipts[$row->receipt] ?? '未核实') . '</td></tr>';
    }
    echo '</tbody></table>';
    if (!$ref) {
        if ($page > 1) echo '<a class="button" href="' . esc_url(add_query_arg('paged', $page - 1, $base)) . '">上一页</a> ';
        if (count($rows) > 25) echo '<a class="button" href="' . esc_url(add_query_arg('paged', $page + 1, $base)) . '">下一页</a>';
    } elseif ($rows) {
        $row = $rows[0];
        $fields = luxureat_inquiry_fields($row, $key);
        if (!$fields) {
            echo '<p>无法解密此条询价，请检查原存档密钥及记录完整性。</p></div>';
            return;
        }
        echo '<h2>询价详情</h2><table class="widefat striped"><tbody>';
        $labels = array('recipient'=>'提交时的目标邮箱', 'inquiry_type'=>'咨询类别', 'name'=>'姓名', 'company'=>'公司', 'product_industry'=>'产品或行业', 'estimated_quantity'=>'预计数量', 'delivery_market'=>'交付市场', 'target_date'=>'期望日期', 'phone'=>'电话或微信', 'email'=>'电子邮箱', 'message'=>'留言');
        $labels += array('inquiry_source'=>'访问来源（推断）', 'inquiry_product'=>'进入询价的产品标识', 'cta_location'=>'进入询价的位置', 'product_sku'=>'未改写的预填 SKU', 'product_format'=>'预填规格');
        $fields['inquiry_source'] = luxureat_inquiry_sources()[$fields['inquiry_source'] ?? ''] ?? '未记录';
        foreach ($labels as $field => $label) {
            if (!isset($fields[$field]) || $fields[$field] === '') continue;
            echo '<tr><th style="width:12em">' . esc_html($label) . '</th><td style="overflow-wrap:anywhere;white-space:pre-wrap">' . esc_html($fields[$field]) . '</td></tr>';
        }
        echo '</tbody></table><h2>核对收件</h2>';
        if ($row->checked_gmt) echo '<p>上次核对时间 ' . esc_html(get_date_from_gmt($row->checked_gmt)) . ' · 管理员 ID ' . (int) $row->checked_by . '</p>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field('luxureat-inquiry-' . $row->ref);
        echo '<input type="hidden" name="action" value="luxureat_inquiry_review"><input type="hidden" name="ref" value="' . esc_attr($row->ref) . '">';
        echo '<label>邮箱核对结果 <select name="receipt">';
        foreach ($receipts as $value => $label) echo '<option value="' . esc_attr($value) . '" ' . selected($row->receipt, $value, false) . '>' . esc_html($label) . '</option>';
        echo '</select></label> <button class="button button-primary">保存核对结果</button> 仅记录状态，不会发送或重发邮件。</form>';
    }
    echo '</div>';
}

add_action('admin_menu', function () {
    if (!luxureat_inquiry_allowed()) return;
    $hook = add_management_page('询价记录', '询价记录', 'manage_options', 'luxureat-inquiries', 'luxureat_inquiry_admin');
    add_action('load-' . $hook, 'nocache_headers');
});
