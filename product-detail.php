<?php
defined('ABSPATH') || exit;

function luxureat_product_document_suffix($product, $key, $lang) {
    $language = $product['documentLanguages'][$key] ?? '';
    if ($language === $lang || !in_array($language, array('zh', 'en'), true)) return '';
    return $lang === 'zh' ? '（英文）' : ' (Chinese)';
}

function luxureat_product_prose_html($html) {
    if ($html === '') return '';
    $document = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    try { $document->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET); }
    finally { libxml_clear_errors(); libxml_use_internal_errors($previous); }
    $body = $document->getElementsByTagName('body')->item(0);
    if (!$body || !$body->getElementsByTagName('h2')->length) return $html;
    $result = '<div class="lux-caviar-description">'; $section = false;
    foreach ($body->childNodes as $node) {
        if ($node->nodeName === 'h2') {
            if ($section) $result .= '</section>';
            $section = true;
            $heading = $document->createElement('h3');
            foreach ($node->attributes as $attribute) $heading->setAttribute($attribute->name, $attribute->value);
            foreach (iterator_to_array($node->childNodes) as $child) $heading->appendChild($child->cloneNode(true));
            $result .= '<section>' . $document->saveHTML($heading);
        } else $result .= $document->saveHTML($node);
    }
    return $result . ($section ? '</section>' : '') . '</div>';
}

function luxureat_product_detail_media($items, $product, $lang, $story = false) {
    foreach ($items as $index => $media) {
        $ratio = wp_json_encode((float) $media['ratio']);
        $style = $story ? '' : '--lux-media-ratio: ' . $ratio . '; flex-grow: ' . $ratio . '; aspect-ratio: ' . $ratio;
        $label = $media['alt'] ?? ($product['title'] . ' ' . ($lang === 'zh' ? '风味示意' : 'flavour inspiration') . ' ' . ($index + 1));
        if ($media['type'] === 'image') {
            if ($story) echo '<button type="button" class="lux-product-story-image" data-partnership-image>';
            echo '<img style="' . esc_attr($style) . '" src="' . esc_url($media['src']) . '" alt="' . esc_attr($label) . '" loading="lazy" decoding="async">';
            if ($story) echo '</button>';
        } else echo '<video style="' . esc_attr($style) . '" data-lux-autoplay muted loop playsinline webkit-playsinline preload="none" poster="' . esc_url($media['poster'] ?? '') . '" aria-label="' . esc_attr($label) . '"><source data-src="' . esc_url($media['src']) . '" type="' . esc_attr($product['mediaMimeTypes'][$media['src']] ?? 'video/mp4') . '"></video>';
    }
}

function luxureat_render_product_detail($id, $lang) {
    $response = luxureat_content_body(array('kind' => 'product', 'source' => $id, 'lang' => $lang));
    if (is_wp_error($response)) {
        echo '<main class="lux-article-page"><p role="status">' . esc_html($lang === 'zh' ? '内容暂时无法加载，请稍后重试。' : 'Content is temporarily unavailable. Please try again.') . '</p></main>';
        return false;
    }
    $product = $response->data['product'];
    $copy = function ($zh, $en) use ($lang) { return $lang === 'zh' ? $zh : $en; };
    $parent = luxureat_static_url($lang . '/product');
    $post = luxureat_cms_post($id, $lang, 'product');
    $image = $product['image'];
    $prose = luxureat_product_prose_html($product['bodySlots']['proseHtml']);
    $summary_link = !empty($product['bodySlots']['summaryHtml']) ? '<a href="#lux-product-information">' . esc_html($copy('查看产品信息表格', 'View Product Overview Table')) . '</a>' : '';
    if (strpos($product['bodySlots']['summaryHtml'] ?? '', 'id="lux-product-label"') !== false) $summary_link .= '<a href="#lux-product-label">' . esc_html($copy('查看产品标签', 'View Product Label')) . '</a>';
    $showcase = $product['showcaseMedia'] ?? array();
    $showcase_videos = $product['showcaseVideoUrls'] ?? array();
    $story = $product['storyMedia'] ?? array();
    $storage = $product['storageImages'] ?? array();
    $quote_product = implode(' · ', array_filter(array($product['title'], empty($product['sku']) ? '' : 'SKU: ' . $product['sku'])));
    $quote_format = $product['unit'] ?? '';
    foreach ($product['formats'] ?? array() as $format) if ($format['id'] === $product['defaultFormat']) $quote_format = $format['label'];
    $quote_context = $quote_product . ($quote_format !== '' ? ' · ' . $quote_format : '');
    $quote_href = luxureat_static_url($lang . '/cooperation') . '#inquiry&product=' . rawurlencode($quote_context);
    if (!empty($product['sku'])) $quote_href .= '&sku=' . rawurlencode($product['sku']);
    if ($quote_format !== '') $quote_href .= '&format=' . rawurlencode($quote_format);
    ob_start();
    ?>
    <main class="lux-reader" data-product-page-reader>
    <div class="lux-reader-backdrop" data-product-page-dismiss></div>
    <section class="lux-reader-panel is-at-top" role="dialog" aria-modal="true" aria-labelledby="lux-reader-title">
    <header class="lux-reader-header">
        <button type="button" class="lux-reader-back" data-product-page-back hidden><?php echo esc_html($copy('返回', 'Back')); ?></button>
        <div class="lux-reader-header-share" data-product-share data-share-ui></div>
        <a class="lux-reader-close" data-product-page-dismiss href="<?php echo esc_url($parent); ?>"><?php echo esc_html($copy('关闭', 'Close')); ?></a>
    </header>
    <div class="lux-reader-body" tabindex="-1">
    <article class="lux-reader-layout lux-product-seo-page<?php echo ($product['series'] ?? '') === 'TrufflElixir' ? ' is-elixir' : (($product['category'] ?? '') === 'caviar' ? ' is-caviar' : ''); ?>"><div class="lux-reader-rule"></div>
    <section class="lux-reader-hero"><div class="lux-reader-hero-copy"><div class="lux-reader-meta-grid"><span><?php echo esc_html($product['eyebrow'] ?? ''); ?></span><span><?php echo esc_html($product['unit'] ?? ''); ?></span><span><?php echo esc_html($product['manufacturer'] ?? ''); ?></span></div><h1 id="lux-reader-title"><?php echo esc_html($product['title']); ?></h1><p class="lux-reader-summary"><?php echo esc_html($product['desc']); ?></p>
    </div><figure class="lux-reader-cover"><?php if ($image) echo luxureat_origin_upload_images(wp_get_attachment_image(get_post_thumbnail_id($post->ID), 'full', false, array('class' => '', 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async', 'alt' => $product['imageAlt'] ?: $product['title']))); ?></figure></section>
    <div class="lux-product-reader-actions">
    <?php if (!empty($product['formats'])): ?><p class="lux-product-price"><?php echo esc_html($copy('价格请询价', 'Price on request')); ?></p><div class="lux-product-formats" data-product-formats><label><?php echo esc_html($copy('规格', 'Format')); ?><select data-product-format><?php foreach ($product['formats'] as $format): ?><option value="<?php echo esc_attr($format['id']); ?>" data-details="<?php echo esc_attr($format['details']); ?>"<?php echo selected($format['id'], $product['defaultFormat'], false); ?>><?php echo esc_html($format['label']); ?></option><?php endforeach; ?></select></label><p data-format-details><?php foreach ($product['formats'] as $format) if ($format['id'] === $product['defaultFormat']) echo esc_html($format['details']); ?></p><nav class="lux-product-downloads"><a href="<?php echo esc_url($product['specificationPdf']); ?>" download><?php echo esc_html($copy('下载包装规格表 PDF', 'Download the Packing Specification PDF') . luxureat_product_document_suffix($product, 'specificationPdf', $lang)); ?></a><a href="<?php echo esc_url($product['cataloguePdf']); ?>" download><?php echo esc_html($copy('下载 TinCaviar 产品目录 PDF', 'Download the TinCaviar Product Catalogue PDF') . luxureat_product_document_suffix($product, 'cataloguePdf', $lang)); ?></a><?php echo $summary_link; ?></nav></div><?php elseif (!empty($product['cataloguePdf'])): ?><nav class="lux-product-downloads"><a href="<?php echo esc_url($product['cataloguePdf']); ?>" download><?php echo esc_html($copy('下载产品目录 PDF', 'Download the Product Catalogue PDF') . luxureat_product_document_suffix($product, 'cataloguePdf', $lang)); ?></a><?php echo $summary_link; ?></nav><?php elseif ($summary_link): ?><nav class="lux-product-downloads"><?php echo $summary_link; ?></nav><?php endif; ?>
    <?php if (!empty($product['bodySlots']['summaryHtml'])): ?><div class="lux-product-compare-action"><button type="button" class="lux-compare-toggle" data-product-compare="<?php echo esc_attr($id); ?>" aria-pressed="false"><?php echo esc_html($copy('加入对比', 'Add to Compare')); ?></button><button type="button" class="lux-compare-toggle" data-compare-open data-compare-inline-open hidden><?php echo esc_html($copy('查看', 'View')); ?></button></div><?php endif; ?>
    <div class="lux-product-purchase"><?php if (($product['available'] ?? true) === false): ?><button type="button" disabled><?php echo esc_html($copy('暂时无货', 'Out of Stock')); ?></button><?php else: ?><button type="button" class="lux-product-buy-link" data-buy-soon><?php echo esc_html($copy('立即购买', 'Buy Now')); ?></button><a class="lux-product-quote-link" data-quote-location="product_page" data-product-quote="<?php echo esc_attr($quote_product); ?>" href="<?php echo esc_url($quote_href); ?>"><?php echo esc_html($copy('企业报价', 'Business Quote')); ?></a><?php endif; ?></div>
    </div>
    <section class="lux-reader-content"><aside class="lux-reader-aside"><a href="<?php echo esc_url($parent); ?>"><?php echo esc_html($copy('返回产品系列', 'Back to Products')); ?></a></aside><div class="lux-reader-copy"><section class="lux-reader-section"><h2><?php echo esc_html($copy('产品信息', 'Product information')); ?></h2>
    <?php if (!empty($product['brochure']) && !empty($product['gallery'][1])): ?><figure><img loading="lazy" src="<?php echo esc_url($product['gallery'][1]); ?>" alt="<?php echo esc_attr($product['galleryAlts'][1] ?? $product['title']); ?>"></figure><?php endif; ?>
    <?php if (($product['category'] ?? '') === 'packaging'): ?><div class="lux-packaging-gallery"><?php foreach ($product['gallery'] as $index => $src): ?><button type="button" data-partnership-image><img loading="lazy" src="<?php echo esc_url($src); ?>" alt="<?php echo esc_attr($product['galleryAlts'][$index] ?? ($product['title'] . ' ' . ($index + 1))); ?>"></button><?php endforeach; ?></div><?php endif; ?>
    <?php if ($showcase || $showcase_videos): ?><div class="lux-product-showcase-videos<?php echo count($showcase ?: $showcase_videos) === 5 ? ' has-five' : ''; echo $showcase ? ' is-mixed-media' : (($product['showcaseLayout'] ?? '') === 'portrait' ? ' is-portrait' : ''); ?>" aria-label="<?php echo esc_attr($copy('产品影像', 'Product media')); ?>"><?php if ($showcase) luxureat_product_detail_media($showcase, $product, $lang); else foreach ($showcase_videos as $index => $src): $ratio = wp_json_encode((float) $product['showcaseVideoRatios'][$index]); ?><video style="--lux-media-ratio: <?php echo $ratio; ?>; flex-grow: <?php echo $ratio; ?>; aspect-ratio: <?php echo $ratio; ?>" data-lux-autoplay muted loop playsinline webkit-playsinline preload="none" poster="<?php echo esc_url($product['videoPosters'][$src] ?? ''); ?>" aria-label="<?php echo esc_attr($product['title'] . ' ' . $copy('视频', 'video') . ' ' . ($index + 1)); ?>"><source data-src="<?php echo esc_url($src); ?>" type="<?php echo esc_attr($product['mediaMimeTypes'][$src] ?? 'video/mp4'); ?>"></video><?php endforeach; ?></div><?php endif; ?>
    <dl class="lux-seo-facts"><?php foreach ($product['bodySlots']['facts'] as $fact): ?><div<?php echo !empty($fact['nutrition']) ? ' class="lux-product-nutrition"' : ''; ?>><dt><?php echo $fact['labelHtml']; ?></dt><dd><?php echo $fact['valueHtml']; ?></dd></div><?php endforeach; ?></dl></section>
    <section class="lux-reader-section lux-product-story-media"><h2><?php echo esc_html($copy('产品说明', 'Product Information')); ?></h2><?php echo $prose; ?>
    <?php if ($story): ?><div class="lux-product-videos lux-elixir-story-videos"><?php luxureat_product_detail_media($story, $product, $lang, true); ?></div><?php endif; ?>
    <?php if (!empty($product['videoUrls'])): ?><div class="lux-product-videos" aria-label="<?php echo esc_attr($copy('产品视频', 'Product videos')); ?>"><?php foreach ($product['videoUrls'] as $index => $src): ?><video data-lux-autoplay muted loop playsinline webkit-playsinline preload="none" poster="<?php echo esc_url($product['videoPosters'][$src] ?? ''); ?>" aria-label="<?php echo esc_attr($product['title'] . ' ' . $copy('视频', 'video') . ' ' . ($index + 1)); ?>"><source data-src="<?php echo esc_url($src); ?>" type="<?php echo esc_attr($product['mediaMimeTypes'][$src] ?? 'video/mp4'); ?>"></video><?php endforeach; ?></div><?php endif; ?>
    <?php if (!empty($product['videoNotes'])): ?><div class="lux-product-video-notes"><?php foreach (preg_split('/\n\s*\n/', $product['videoNotes']) as $paragraph): ?><p><?php echo esc_html($paragraph); ?></p><?php endforeach; ?></div><?php endif; ?>
    <?php if ($storage): ?><div class="lux-product-storage-gallery<?php echo ($product['category'] ?? '') === 'caviar' ? ' is-caviar' : ''; echo in_array('video', array_column($storage, 'type'), true) ? ' has-videos' : ''; ?>" style="--lux-storage-count: <?php echo count($storage); ?>"><?php foreach ($storage as $index => $media): ?><?php if (($media['type'] ?? '') === 'video'): ?><div data-storage-image="<?php echo (int) $index; ?>" class="<?php echo $index === 0 ? 'is-active' : ''; ?>"><video data-lux-autoplay muted loop playsinline webkit-playsinline preload="none" poster="<?php echo esc_url($media['poster']); ?>" aria-label="<?php echo esc_attr($product['title'] . ' ' . ($index + 1)); ?>"><source data-src="<?php echo esc_url($media['src']); ?>" type="<?php echo esc_attr($product['mediaMimeTypes'][$media['src']] ?? 'video/mp4'); ?>"></video></div><?php else: ?><picture data-storage-image="<?php echo (int) $index; ?>" class="<?php echo $index === 0 ? 'is-active' : ''; ?>"><source media="(max-width: 720px)" srcset="<?php echo esc_url($media['mobileSrc']); ?>"><img width="1200" height="675" loading="lazy" decoding="async" src="<?php echo esc_url($media['src']); ?>" alt="<?php echo esc_attr($media['alt'] ?? ($product['title'] . ' · ' . $copy('料理应用参考', 'Serving inspiration') . ' ' . ($index + 1))); ?>"></picture><?php endif; ?><?php endforeach; ?><div class="lux-product-storage-thumbs"><?php foreach ($storage as $index => $media): ?><button type="button" data-storage-index="<?php echo (int) $index; ?>" aria-pressed="<?php echo $index === 0 ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr($product['title'] . ' · ' . $copy('料理应用参考', 'Serving inspiration') . ' ' . ($index + 1)); ?>"><img width="120" height="120" loading="lazy" decoding="async" src="<?php echo esc_url($media['poster'] ?? $media['thumbSrc'] ?? $media['mobileSrc']); ?>" alt=""></button><?php endforeach; ?></div></div><?php endif; ?>
    <?php if (!empty($product['storageNotes'])): ?><div class="lux-product-storage-notes"><?php foreach (preg_split('/\n\s*\n/', $product['storageNotes']) as $paragraph): ?><p><?php echo esc_html($paragraph); ?></p><?php endforeach; ?></div><?php endif; ?>
    <?php if (!empty($product['bodySlots']['summaryHtml'])): ?><hr class="lux-product-summary-rule"><?php echo $product['bodySlots']['summaryHtml']; ?><?php endif; ?>
    <?php if (!empty($product['brochure'])): ?><nav class="lux-reader-article-links"><a class="lux-recipe-product-link" href="<?php echo esc_url(luxureat_static_url(($lang === 'en' ? 'en/' : '') . 'blog/caviar-after-opening')); ?>"><?php echo esc_html($copy('鱼子酱开封后的保存方法', 'How to Store Caviar After Opening')); ?><svg class="lux-lucide" aria-hidden="true" viewBox="0 0 24 24"><path d="M7 17 17 7M7 7h10v10"/></svg></a><a class="lux-recipe-product-link" href="<?php echo esc_url($product['brochure']); ?>" target="_blank" rel="noopener"><?php echo esc_html($copy('阅读 LuxurEat 产品目录', 'Read the LuxurEat product brochure') . luxureat_product_document_suffix($product, 'brochure', $lang)); ?><svg class="lux-lucide" aria-hidden="true" viewBox="0 0 24 24"><path d="M7 17 17 7M7 7h10v10"/></svg></a></nav><?php endif; ?>
    <?php if (!empty($product['relatedContent']['links'])): ?><nav class="lux-reader-article-links" aria-label="<?php echo esc_attr($product['relatedContent']['title'] ?? $copy('相关食谱与知识', 'Related recipes and knowledge')); ?>"><?php foreach ($product['relatedContent']['links'] as $link): ?><a class="lux-recipe-product-link" href="<?php echo esc_url($link[1]); ?>"><?php echo esc_html($link[0]); ?> ↗</a><?php endforeach; ?></nav><?php endif; ?>
    <?php if (!empty($product['relatedLinks'])): ?><nav class="lux-reader-article-links"><?php foreach ($product['relatedLinks'] as $link): ?><a class="lux-recipe-product-link" href="<?php echo esc_url($link['href']); ?>"><?php echo esc_html($link['label']); ?> ↗</a><?php endforeach; ?></nav><?php endif; ?>
    </section></div></section></article></div></section></main>
    <?php
    echo luxureat_cms_responsive_images(ob_get_clean());
    return true;
}
