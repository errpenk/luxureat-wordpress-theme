<?php
defined('ABSPATH') || exit;
$presentation = $story['aboutPresentation'];
$labels = $presentation['labels'] ?? array();
$divider = $presentation['divider'] ?? null;
$tour = $presentation['tour'] ?? null;
$zh = $lang === 'zh';
$view = $zh ? '查看大图' : 'View Full Size';
$title = explode('｜', $story['title'], 2);
// Rich fragments have already passed through WordPress the_content filters.
$paragraphs = function ($items) {
    foreach ($items as $item) echo $item['html'];
};
$image_button = function ($url, $alt, $html) use ($view) {
    if (!$url) return;
    ?>
    <button type="button" class="lux-about-image-button" data-about-image="<?php echo esc_url($url); ?>" data-about-image-alt="<?php echo esc_attr($alt); ?>" aria-label="<?php echo esc_attr($view . ': ' . $alt); ?>">
      <?php echo $html; ?>
      <span><?php echo esc_html($view); ?></span>
    </button>
    <?php
};
$arrow = function ($next) use ($zh) {
    $label = $next ? ($zh ? '查看下一张图片' : 'View next image') : ($zh ? '查看上一张图片' : 'View previous image');
    ?>
    <button type="button" class="lux-about-carousel-arrow is-<?php echo $next ? 'next' : 'prev'; ?>" data-about-carousel-step="<?php echo $next ? '1' : '-1'; ?>" aria-label="<?php echo esc_attr($label); ?>"><svg class="lux-lucide" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?php echo $next ? 'm9 18 6-6-6-6' : 'm15 18-6-6 6-6'; ?>"/></svg></button>
    <?php
};
?>
<div class="lux-recent-events-inner">
  <header class="lux-recent-events-head">
    <span><?php echo esc_html($labels['kicker'] ?? ''); ?></span>
    <h2><?php echo esc_html($labels['title'] ?? ''); ?></h2>
  </header>
</div>
<article class="lux-reader-layout" data-about-rendered>
  <section class="lux-reader-hero">
    <div class="lux-reader-hero-copy">
      <div class="lux-reader-meta-grid"><?php foreach (array('journal', 'title', 'story', 'madeIn') as $key): ?><span><?php echo esc_html($labels[$key] ?? ''); ?></span><?php endforeach; ?></div>
      <h2><?php if (isset($title[1])): ?><span class="lux-about-title-brand"><?php echo esc_html($title[0]); ?>｜</span><?php endif; ?><?php echo esc_html(end($title)); ?></h2>
      <p class="lux-reader-summary"><?php echo esc_html($story['intro']); ?></p>
    </div>
    <?php if ($story['imageHtml']): ?>
    <figure class="lux-reader-cover"><?php $image_button($story['image'], $labels['portrait'] ?? $story['imageAlt'], $story['imageHtml']); ?></figure>
    <?php endif; ?>
  </section>
  <section class="lux-reader-content lux-about-content">
    <div class="lux-reader-copy">
      <section class="lux-reader-section lux-reader-section-opening"><?php $paragraphs($story['opening']); ?></section>
      <?php foreach ($story['sections'] as $index => $section):
          $carousel = $index === count($story['sections']) - 1;
          if ($divider && $index === ($divider['section'] ?? null)): ?>
        <figure class="lux-about-section-divider"><?php echo $divider['imageHtml']; ?></figure>
        <?php endif;
        if (!empty($tour['url']) && $index === ($tour['section'] ?? null)): ?>
        <figure class="lux-about-vr">
          <iframe loading="lazy" src="<?php echo esc_url($tour['url']); ?>" title="<?php echo esc_attr($tour['title'] ?? ''); ?>" allow="fullscreen; accelerometer; gyroscope" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
          <figcaption><span><?php echo esc_html($tour['caption'] ?? ''); ?></span><a href="<?php echo esc_url($tour['url']); ?>" target="_blank" rel="noopener"><?php echo esc_html($tour['linkLabel'] ?? ''); ?><svg class="lux-lucide" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg></a></figcaption>
        </figure>
        <?php endif; ?>
        <section class="lux-reader-section" id="lux-about-section-<?php echo (int) $index; ?>">
          <h3><?php echo $section[2]; ?></h3>
          <?php $paragraphs($section[1]); ?>
          <?php if ($carousel): ?>
          <div class="lux-about-carousel" data-about-carousel data-carousel-hint="<?php echo $zh ? '左右滑动查看' : 'Slide left or right'; ?>">
            <?php $arrow(false); ?>
          <?php endif; ?>
          <div class="<?php echo $carousel ? 'lux-about-carousel-track' : 'lux-reader-section-media'; ?>">
            <?php foreach ($story['sectionMedia'][$index] as $media): ?>
            <figure><?php $image_button($media['src'], $media['alt'], $media['imageHtml']); ?></figure>
            <?php endforeach; ?>
          </div>
          <?php if ($carousel): $arrow(true); ?></div><?php endif; ?>
        </section>
      <?php endforeach; ?>
      <?php if ($story['quote'] !== ''): ?><blockquote class="lux-reader-quote"><?php echo $story['quoteHtml']; ?></blockquote><?php endif; ?>
    </div>
  </section>
</article>
