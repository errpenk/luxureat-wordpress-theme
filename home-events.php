<?php
defined('ABSPATH') || exit;
$count = count($active);
$zh = $lang === 'zh';
$brand = luxureat_static_url($zh ? 'zh/brand' : 'en/brand');
?>
<div class="lux-latest-event-carousel" role="region" aria-roledescription="carousel" aria-label="<?php echo $zh ? '最新活动轮播' : 'Latest events carousel'; ?>">
  <div class="lux-latest-event-viewport">
    <div class="lux-latest-event-track">
    <?php foreach ($active as $index => $event):
        $copy = $event[$lang];
        $poster = ($event['displayPoster'] ?? '') ?: ($event['poster'] ?? '');
        $href = $brand . '#event-' . rawurlencode($event['id']);
        $map = ($event['mapHref'] ?? '') ?: 'https://maps.apple.com/?q=' . rawurlencode($event['mapQuery'] ?? '');
        ?>
      <article class="lux-latest-event-slide" aria-roledescription="slide" aria-label="<?php echo ($index + 1) . ' / ' . $count; ?>"<?php if ($index) echo ' inert aria-hidden="true"'; ?>>
        <div class="lux-latest-event-inner">
          <?php if ($poster): ?>
          <figure class="lux-event-frame">
            <a href="<?php echo esc_url($href); ?>" data-event-open="<?php echo esc_attr($event['id']); ?>" aria-label="<?php echo esc_attr(($copy['detail'] ?? '') . ': ' . $copy['title']); ?>">
              <picture>
                <?php if (!empty($event['displayPosterMobile'])): ?>
                  <source <?php if (!$index) echo 'data-home-event-poster'; ?> media="(max-width: 440px)" srcset="<?php echo esc_url($event['displayPosterMobile']); ?>">
                <?php endif; ?>
                <img loading="<?php echo $index ? 'lazy' : 'eager'; ?>" decoding="async"
                  <?php if (!empty($event['displayWidth']) && !empty($event['displayHeight'])): ?>width="<?php echo (int) $event['displayWidth']; ?>" height="<?php echo (int) $event['displayHeight']; ?>"<?php endif; ?>
                  <?php if (!empty($event['displayPosterSrcset'])): ?>srcset="<?php echo esc_attr($event['displayPosterSrcset']); ?>" sizes="(max-width: 440px) calc(100vw - 44px), (max-width: 860px) 90vw, 520px"<?php endif; ?>
                  src="<?php echo esc_url($poster); ?>" alt="<?php echo esc_attr($copy['posterAlt'] ?? ''); ?>">
              </picture>
            </a>
          </figure>
          <?php endif; ?>
          <div class="lux-event-copy">
            <h2><?php echo esc_html($copy['title']); ?></h2>
            <?php foreach (($copy['paragraphs'] ?? array()) as $paragraph): ?>
              <p><?php echo preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', esc_html($paragraph)); ?></p>
            <?php endforeach; ?>
            <?php if (!empty($copy['location'])): ?><a class="lux-event-meta" href="<?php echo esc_url($map); ?>" target="_blank" rel="noopener" title="<?php echo esc_attr($copy['mapTitle'] ?? ''); ?>"><svg class="lux-lucide" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"></path><circle cx="12" cy="10" r="3"></circle></svg><?php echo esc_html($copy['location']); ?></a><?php endif; ?>
            <?php if (!empty($event['calendar']) && !empty($copy['date'])): ?><a class="lux-event-meta" href="<?php echo esc_url($event['calendar']); ?>" title="<?php echo esc_attr($copy['calendarTitle'] ?? ''); ?>"><svg class="lux-lucide" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v4"></path><path d="M16 2v4"></path><rect width="18" height="18" x="3" y="4" rx="2"></rect><path d="M3 10h18"></path></svg><?php echo esc_html($copy['date']); ?></a><?php endif; ?>
            <?php if (!empty($copy['tagline'])): ?><p><strong><?php echo esc_html($copy['tagline']); ?></strong></p><?php endif; ?>
            <?php if (!empty($copy['closing'])): ?><p><?php echo esc_html($copy['closing']); ?></p><?php endif; ?>
            <?php if (!empty($copy['detail'])): ?><a class="lux-narrative-link lux-event-detail-link" href="<?php echo esc_url($href); ?>"><?php echo esc_html($copy['detail']); ?><svg class="lux-lucide" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"></path><path d="m13 6 6 6-6 6"></path></svg></a><?php endif; ?>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
    </div>
    <?php if ($count > 1): ?>
    <div class="lux-event-carousel-controls">
      <button type="button" data-event-carousel-step="-1" aria-label="<?php echo $zh ? '上一个活动' : 'Previous event'; ?>"><svg class="lux-lucide" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg></button>
      <span aria-live="polite"><b>1</b> / <?php echo $count; ?></span>
      <button type="button" data-event-carousel-step="1" aria-label="<?php echo $zh ? '下一个活动' : 'Next event'; ?>"><svg class="lux-lucide" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></button>
    </div>
    <?php endif; ?>
  </div>
  <?php if ($count > 1): ?>
  <div class="lux-event-thumbnails" role="tablist" aria-label="<?php echo $zh ? '最新活动轮播' : 'Latest events carousel'; ?>">
    <?php foreach ($active as $index => $event):
        $thumb = ($event['thumbnail'] ?? '') ?: (($event['displayPoster'] ?? '') ?: ($event['poster'] ?? '')); ?>
      <button type="button" role="tab" data-event-carousel-index="<?php echo $index; ?>" aria-selected="<?php echo $index ? 'false' : 'true'; ?>" aria-label="<?php echo esc_attr(($zh ? '切换至' : 'Show') . ' ' . $event[$lang]['title']); ?>">
        <?php if ($thumb): ?><img width="160" height="163" loading="lazy" fetchpriority="low" decoding="async" src="<?php echo esc_url($thumb); ?>" alt=""><?php endif; ?>
      </button>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
