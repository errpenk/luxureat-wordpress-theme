<?php
defined('ABSPATH') || exit;
$term = get_queried_object();
if (!$term || is_wp_error($term) || ($term->taxonomy ?? '') !== 'category') {
    include __DIR__ . '/index.php';
    return;
}
$title = luxureat_seo_geo_category_field($term->name, 'seoTitle');
$description = luxureat_seo_geo_category_field(wp_strip_all_tags($term->description), 'seoDesc');
ob_start();
?>
<main class="lux-article-page" id="main">
<section class="lux-academy-shell">
    <header class="lux-academy-intro"><h1 class="font-headline-lg text-headline-lg"><?php echo esc_html($term->name); ?></h1><?php if ($description !== ''): ?><p><?php echo esc_html($description); ?></p><?php endif; ?></header>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
    <?php $visible = false; while (have_posts()): the_post(); $record = get_post();
        if (!$record || $record->post_status !== 'publish' || $record->post_password !== '') continue;
        $visible = true;
    ?>
        <article class="lux-academy-card">
            <a href="<?php echo esc_url(get_permalink($record)); ?>">
                <?php $thumbnail = get_the_post_thumbnail($record->ID, 'medium_large', array('class'=>'w-full h-auto', 'loading'=>'lazy', 'decoding'=>'async'));
                if ($thumbnail) echo '<div class="lux-academy-card-media">' . $thumbnail . '</div>'; ?>
                <div class="lux-academy-card-copy"><h2 class="font-headline-lg text-headline-lg mb-4"><?php echo esc_html(luxureat_seo_text($record, 'title', get_the_title($record))); ?></h2>
                <p><?php echo esc_html(wp_html_excerpt(wp_strip_all_tags(get_the_excerpt($record)), 180, '…')); ?></p></div>
            </a>
        </article>
    <?php endwhile; ?>
    </div>
    <?php if (!$visible): ?><p role="status"><?php esc_html_e('此分类暂无公开内容。', 'luxureat-static'); ?></p><?php endif; ?>
    <nav class="lux-academy-pagination" aria-label="<?php esc_attr_e('分页导航', 'luxureat-static'); ?>"><?php echo wp_kses_post(paginate_links(array('show_all' => true, 'prev_next' => false))); ?></nav>
</section>
</main>
<?php
$content = ob_get_clean();
// Reuse the current page shell so archive navigation, fonts and footer stay consistent.
ob_start(function ($html) use ($content, $title, $description) {
    $html = preg_replace_callback('~<title>.*?</title>~s', fn()=>'<title>' . esc_html($title) . '</title>', $html, 1);
    $html = preg_replace_callback('~<meta name="description" content="[^"]*">~', fn()=>function_exists('YoastSEO') ? '' : '<meta name="description" content="' . esc_attr($description) . '">', $html, 1);
    $html = str_replace('<header class="lux-header">', '<header class="lux-header" style="background:rgba(8,8,8,.9)">', $html);
    $html = str_replace('class="lux-academy-page"', 'class="lux-academy-page lux-category-page"', $html);
    $html = str_replace('</head>', '<style>
html[lang] body.lux-category-page .lux-header :is(.lux-brand, .lux-nav > a, .lux-nav-item > a, .lux-icon-action, .lux-menu, .lux-lang > a, .lux-lang > span) { color:#fff !important; mix-blend-mode:normal !important; }
html[lang] body.lux-category-page .lux-header .lux-brand img { filter:brightness(0) invert(1) !important; }
</style></head>', $html);

    return luxureat_migration_replace($html, $content);
});
include __DIR__ . '/pages/zh/blog.php';
ob_end_flush();
