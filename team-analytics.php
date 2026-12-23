<?php
defined('ABSPATH') || exit;

// Never infer staff from country, source, device type or a shared IP.
function luxureat_analytics_staff() {
    return is_user_logged_in() && (current_user_can('edit_posts') || current_user_can('manage_options'));
}
add_action('wp_head', function () {
    if (luxureat_analytics_staff()) echo '<meta name="lux-analytics-staff" content="1">';
}, 0);

// Opt out only in this browser profile. Visiting the URL cannot opt anyone in or out.
add_action('template_redirect', function () {
    if (luxureat_static_current_path() !== 'team-analytics' ||
        !in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', array('GET', 'HEAD'), true)) return;
    if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
    nocache_headers();
    status_header(200);
    header('X-Robots-Tag: noindex, nofollow');
    header('Content-Type: text/html; charset=UTF-8');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') exit;
    ?><!doctype html>
<html lang="zh-CN"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>团队测试流量设置 · LuxurEat</title>
<style>body{font:17px/1.7 system-ui,sans-serif;max-width:35rem;margin:10vh auto;padding:0 6vw;background:#131313;color:#eee}h1{font-size:1.55rem}button{padding:.75em 1em;margin:.4em .5em .4em 0;font:inherit;border:1px solid #9df5ec;background:transparent;color:#9df5ec;cursor:pointer}button:disabled{opacity:.5;cursor:default}#status{color:#9df5ec}</style></head>
<body><main><h1>LuxurEat 团队测试流量设置</h1>
<p role="status" id="status">请启用 JavaScript 查看此浏览器的设置。</p>
<?php if (luxureat_analytics_staff()) : ?><p>当前已登录团队账号，登录期间自动排除。下方设置也适用于退出登录后的浏览。</p><?php endif; ?>
<button type="button" id="exclude" disabled>排除此浏览器的测试流量</button>
<button type="button" id="restore" disabled>恢复按 Cookie 偏好统计</button>
<p>仅对当前设备的这个浏览器生效，不改变 Cookie 偏好。设置后请刷新其他已经打开的本站页面。清除网站数据或使用其他浏览器时需要重新设置。</p>
<p>表单仍会真实发送，请勿提交测试询盘。</p></main>
<script>
(() => {
  const key = 'luxureat_team_exclude_v1';
  const status = document.getElementById('status');
  const exclude = document.getElementById('exclude');
  const restore = document.getElementById('restore');
  const sync = (change) => {
    try {
      if (change === true) localStorage.setItem(key, '1');
      if (change === false) localStorage.removeItem(key);
      const active = localStorage.getItem(key) === '1';
      if (change !== undefined && change !== active) throw Error();
      if (active) { try { sessionStorage.removeItem('lux_inquiry_visit_v1'); } catch {} }
      status.textContent = active ? '已排除本浏览器的测试流量' : '此浏览器尚未设置测试流量排除';
      exclude.disabled = active;
      restore.disabled = !active;
    } catch { status.textContent = '无法读写本地存储，设置未确认。请允许本站使用本地存储后重试。'; }
  };
  exclude.onclick = () => sync(true);
  restore.onclick = () => sync(false);
  window.addEventListener('pageshow', () => sync());
  window.addEventListener('storage', () => sync());
  sync();
})();
</script></body></html><?php
    exit;
}, -210);
