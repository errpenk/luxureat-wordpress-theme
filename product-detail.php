<?php
defined('ABSPATH') || exit;

function luxureat_product_document_suffix($product, $key, $lang) {
    $language = $product['documentLanguages'][$key] ?? '';
    if ($language === $lang || !in_array($language, array('zh', 'en'), true)) return '';
    return $lang === 'zh' ? '（英文）' : ' (Chinese)';
}

// Consume the optional row only when two complete sections can surround it.
// Short or unstructured descriptions keep the original media position.
function luxureat_product_prose_html($html, &$middle_row = '') {
    if ($html === '') return '';
    $document = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    try { $document->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET); }
    finally { libxml_clear_errors(); libxml_use_internal_errors($previous); }
    $body = $document->getElementsByTagName('body')->item(0);
    if (!$body || !$body->getElementsByTagName('h2')->length) return $html;
    $headings = 0;
    foreach ($body->childNodes as $node) {
        if ($node->nodeName === 'h2') $headings++;
    }
    $split = (int) ceil($headings / 2);
    $result = '<div class="lux-caviar-description">';
    $section = 0;
    foreach ($body->childNodes as $node) {
        if ($node->nodeName === 'h2') {
            if ($section) $result .= '</section>';
            if ($section === $split && $middle_row !== '') {
                $result .= $middle_row;
                $middle_row = '';
            }
            $section++;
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
        $zoom = !$story && ($product['category'] ?? '') === 'caviar';
        $wrap = $zoom || ($story && $media['type'] === 'image');
        if ($wrap) {
            echo '<button type="button" class="' . ($story ? 'lux-product-story-image' : 'lux-product-showcase-zoom') . '" data-product-image-zoom style="' . esc_attr($style) . '" aria-label="' . esc_attr(($lang === 'zh' ? '放大查看 ' : 'Enlarge ') . $label) . '">';
            $style = '';
        }
        if ($media['type'] === 'image') {
            echo '<img style="' . esc_attr($style) . '" src="' . esc_url($media['src']) . '" alt="' . esc_attr($label) . '" loading="lazy" decoding="async">';
        } else echo '<video style="' . esc_attr($style) . '" data-lux-autoplay muted loop playsinline webkit-playsinline preload="none" poster="' . esc_url($media['poster'] ?? '') . '" aria-label="' . esc_attr($label) . '"><source data-src="' . esc_url($media['src']) . '" type="' . esc_attr($product['mediaMimeTypes'][$media['src']] ?? 'video/mp4') . '"></video>';
        if ($wrap) echo '</button>';
    }
}

// Render once, so the preload uses the final WordPress image and responsive
// candidates, including a changed gallery order or an intentionally empty one.
function luxureat_product_view($lang) {
    $route = luxureat_current_route();
    $meta = luxureat_static_seo_catalog(false)[$route] ?? null;
    if (!$meta || !luxureat_content_route_available($route)) {
        return '<main class="lux-article-page"><p role="status">' . esc_html($lang === 'zh' ? '内容暂时无法访问，请稍后重试。' : 'Content is unavailable. Please try again later.') . '</p></main>';
    }
    ob_start();
    if ($meta['cms_kind'] === 'product') luxureat_render_product_detail($meta['cms_source'], $meta['lang']);
    else luxureat_cms_detail($meta['cms_source'], $meta['lang'], $meta['cms_kind']);
    return ob_get_clean();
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
    if (function_exists('luxureat_category_route')) {
        $collection = luxureat_category_route($lang, $product['category'] ?? '');
        if ($collection && luxureat_content_route_available($collection)) $parent = luxureat_static_url($collection, '#product-catalogue');
    }
    $gallery = array();
    foreach ($product['gallery'] ?? array() as $index => $src) {
        if ($src && !isset($gallery[$src])) $gallery[$src] = ($product['galleryAlts'][$index] ?? '') ?: $product['title'];
    }
    if (!$gallery && !empty($product['image'])) $gallery[$product['image']] = ($product['imageAlt'] ?? '') ?: $product['title'];
    $elixir = ($product['series'] ?? '') === 'TrufflElixir';
    $jump = static function ($target, $full, $short) {
        return '<a href="#lux-product-' . esc_attr($target) . '"><span>' . esc_html($full) . '</span><span>' . esc_html($short) . '</span></a>';
    };
    $summary_link = !empty($product['bodySlots']['summaryHtml']) ? $jump('information', $copy('查看产品信息表格', 'View Product Overview Table'), $copy('信息表格', 'Overview')) : '';
    if (strpos($product['bodySlots']['summaryHtml'] ?? '', 'id="lux-product-label"') !== false) $summary_link .= $jump('label', $copy('查看产品标签', 'View Product Label'), $copy('产品标签', 'Label'));
    if (!empty($product['bodySlots']['faqHtml'])) $summary_link .= $jump('faq', $copy('产品常见问题', 'Product FAQs'), $copy('常见问题', 'FAQs'));
    if ($summary_link) $summary_link = '<div class="lux-product-jumps">' . $summary_link . '</div>';
    $showcase = $product['showcaseMedia'] ?? array();
    $showcase_videos = $product['showcaseVideoUrls'] ?? array();
    $story = $product['storyMedia'] ?? array();
    $story_row = '';
    if ($story) {
        ob_start();
        luxureat_product_detail_media($story, $product, $lang, true);
        $story_row = '<div class="lux-product-videos lux-elixir-story-videos">' . ob_get_clean() . '</div>';
    }
    $caviar = ($product['category'] ?? '') === 'caviar';
    $pair = $caviar && count($story) === 2 && array_column($story, 'type') === array('image', 'image');
    $prose = $pair ? luxureat_product_prose_html($product['bodySlots']['proseHtml'], $story_row)
                   : luxureat_product_prose_html($product['bodySlots']['proseHtml']);
    $storage = $product['storageImages'] ?? array();
    $uniform_gallery = $storage && !array_filter($storage, function ($image) {
        return ($image['thumbSrc'] ?? '') !== $image['src'];
    });
    $quote_format = $product['unit'] ?? '';
    foreach ($product['formats'] ?? array() as $format) if ($format['id'] === $product['defaultFormat']) $quote_format = $format['label'];
    $quote_title = preg_replace('/\s+/u', ' ', $product['title']);
    $quote_suffix = ' · ' . preg_replace('/\s+/u', ' ', $quote_format);
    $has_format = $quote_format !== '' && substr($quote_title, -strlen($quote_suffix)) === $quote_suffix;
    $quote_sku = empty($product['sku']) ? '' : ' · SKU: ' . $product['sku'];
    // Shorten the alternate name only when the original prefill would exceed the form limit.
    if ($has_format && preg_match('/^.{121}/us', $quote_title . $quote_sku . $quote_suffix)) {
        $quote_title = preg_replace('/ \([^()]+\)(?= · )/u', '', $quote_title, 1);
    }
    $quote_product = $quote_title . $quote_sku;
    $quote_context = $quote_product . ($has_format || $quote_format === '' ? '' : $quote_suffix);
    $quote_href = luxureat_static_url($lang . '/cooperation') . '#inquiry&product=' . rawurlencode($quote_context);
    if (!empty($product['sku'])) $quote_href .= '&sku=' . rawurlencode($product['sku']);
    if ($quote_format !== '') $quote_href .= '&format=' . rawurlencode($quote_format);
    ob_start();
    ?>
    <main class="lux-product-detail lux-reader" data-product-page-reader data-product-source="<?php echo esc_attr($id); ?>">
    <div class="lux-reader-backdrop" data-product-page-dismiss></div>
    <section class="lux-reader-panel lux-product-panel is-at-top" role="dialog" aria-modal="true" aria-labelledby="lux-product-title">
    <header class="lux-reader-header">
        <div class="lux-reader-header-share" data-product-share data-share-ui></div>
        <button type="button" class="lux-reader-back" data-product-page-back hidden><?php echo esc_html($copy('返回', 'Back')); ?></button>
        <a class="lux-reader-close" data-product-page-dismiss href="<?php echo esc_url($parent); ?>"><?php echo esc_html($copy('关闭', 'Close')); ?></a>
    </header>
    <div class="lux-reader-body lux-product-body" tabindex="-1">
    <article>
    <section class="lux-product-hero">
    <?php echo $product['trailHtml']; ?>
    <div class="lux-product-gallery<?php echo $elixir ? ' is-elixir' : (($product['category'] ?? '') === 'caviar' ? ' is-caviar' : ''); ?>">
        <?php if ($gallery): ?>
        <?php if (!empty($product['collectionFilm'])): ?>
        <span hidden data-collection-clip="<?php echo esc_url($product['collectionFilm']['src']); ?>" data-cover="<?php echo esc_url($product['collectionFilm']['poster']); ?>"></span>
        <?php endif; ?>
        <div class="lux-product-thumbs" aria-label="<?php echo esc_attr($copy('产品图片', 'Product images')); ?>">
            <?php foreach (array_keys($gallery) as $index => $src): ?>
            <button type="button" class="lux-product-thumb<?php if (!$index) echo ' is-active'; ?>" data-product-gallery="<?php echo $index; ?>" aria-label="<?php echo esc_attr($product['title'] . ' ' . ($index + 1)); ?>">
                <img loading="lazy" decoding="async" sizes="90px" src="<?php echo esc_url($src); ?>" alt="<?php echo esc_attr($gallery[$src]); ?>">
            </button>
            <?php endforeach; ?>
        </div>
        <button type="button" class="lux-product-image" data-product-image-zoom aria-label="<?php echo esc_attr($copy('放大查看：', 'Enlarge: ') . $product['title']); ?>">
            <img loading="eager" fetchpriority="high" decoding="async" sizes="(max-width: 767px) calc(100vw - 56px), 50vw" data-product-main-image src="<?php echo esc_url(array_key_first($gallery)); ?>" alt="<?php echo esc_attr(reset($gallery)); ?>">
        </button>
        <?php endif; ?>
    </div>
    <div class="lux-product-summary">
    <span><?php echo esc_html(implode(' · ', array_filter(array($product['eyebrow'] ?? '', $product['unit'] ?? '', $product['manufacturer'] ?? '')))); ?></span>
    <h1 id="lux-product-title"><?php echo preg_replace('~\d+(?:[.,]\d+)?[\s\x{a0}]*(?:kg|g|ml)\b~iu', '<span class="lux-quantity">$0</span>', esc_html($product['title'])); ?></h1>
    <p><?php echo esc_html($product['desc']); ?></p>
    <?php if (!empty($product['catalogOnly']) || !empty($product['formats'])): ?><strong class="lux-product-price is-inquiry"><?php echo esc_html($copy('价格请询价', 'Price on request')); ?></strong><?php endif; ?>
    <?php if (!empty($product['formats'])): ?><div class="lux-product-formats" data-product-formats><label><?php echo esc_html($copy('规格', 'Format')); ?><select data-product-format><?php foreach ($product['formats'] as $format): ?><option value="<?php echo esc_attr($format['id']); ?>" data-details="<?php echo esc_attr($format['details']); ?>"<?php echo selected($format['id'], $product['defaultFormat'], false); ?>><?php echo esc_html($format['label']); ?></option><?php endforeach; ?></select></label><p data-format-details><?php foreach ($product['formats'] as $format) if ($format['id'] === $product['defaultFormat']) echo esc_html($format['details']); ?></p></div><?php endif; ?>
    <div class="lux-product-purchase"><?php if (($product['available'] ?? true) === false): ?><button type="button" disabled><?php echo esc_html($copy('暂时无货', 'Out of Stock')); ?></button><?php else: ?><button type="button" class="lux-product-buy-link" data-buy-soon><?php echo esc_html($copy('立即购买', 'Buy Now')); ?></button><a class="lux-product-quote-link" data-quote-location="product_page" data-product-quote="<?php echo esc_attr($quote_product); ?>" href="<?php echo esc_url($quote_href); ?>"><?php echo esc_html($copy('企业报价', 'Business Quote')); ?></a><?php endif; ?></div>
    <?php if (!empty($product['specificationPdf']) && !empty($product['cataloguePdf'])): ?>
        <nav class="lux-product-downloads"><a href="<?php echo esc_url($product['specificationPdf']); ?>" download><?php echo esc_html($copy('下载包装规格表 PDF', 'Download the Packing Specification PDF') . luxureat_product_document_suffix($product, 'specificationPdf', $lang)); ?></a><a href="<?php echo esc_url($product['cataloguePdf']); ?>" download><?php echo esc_html($copy('下载 TinCaviar 产品目录 PDF', 'Download the TinCaviar Product Catalogue PDF') . luxureat_product_document_suffix($product, 'cataloguePdf', $lang)); ?></a><?php echo $summary_link; ?></nav>
    <?php elseif (!empty($product['cataloguePdf'])): ?>
        <nav class="lux-product-downloads"><a href="<?php echo esc_url($product['cataloguePdf']); ?>" download><?php echo esc_html($copy('下载产品目录 PDF', 'Download the Product Catalogue PDF') . luxureat_product_document_suffix($product, 'cataloguePdf', $lang)); ?></a><?php echo $summary_link; ?></nav>
    <?php elseif ($summary_link): ?>
        <nav class="lux-product-downloads"><?php echo $summary_link; ?></nav>
    <?php endif; ?>
    </div>
    <div class="lux-product-summary lux-product-after-purchase">
    <?php if (!empty($product['bodySlots']['summaryHtml'])): ?><div class="lux-product-compare-action"><button type="button" class="lux-compare-toggle" data-product-compare="<?php echo esc_attr($id); ?>" aria-pressed="false"><?php echo esc_html($copy('加入对比', 'Add to Compare')); ?></button><button type="button" class="lux-compare-toggle" data-compare-open data-compare-inline-open hidden><?php echo esc_html($copy('查看', 'View')); ?></button></div><?php endif; ?>
    <?php echo luxureat_shared_html('product-wechat', $lang); ?>
    </div>
    </section>
    <?php if ($showcase || $showcase_videos): ?><div class="lux-product-showcase-videos<?php echo count($showcase ?: $showcase_videos) === 5 ? ' has-five' : ''; echo $showcase ? ' is-mixed-media' : (($product['showcaseLayout'] ?? '') === 'portrait' ? ' is-portrait' : ''); ?>" aria-label="<?php echo esc_attr($copy('产品影像', 'Product media')); ?>"><?php if ($showcase) luxureat_product_detail_media($showcase, $product, $lang); else foreach ($showcase_videos as $index => $src): $ratio = wp_json_encode((float) $product['showcaseVideoRatios'][$index]); ?><video style="--lux-media-ratio: <?php echo $ratio; ?>; flex-grow: <?php echo $ratio; ?>; aspect-ratio: <?php echo $ratio; ?>" data-lux-autoplay muted loop playsinline webkit-playsinline preload="none" poster="<?php echo esc_url($product['videoPosters'][$src] ?? ''); ?>" aria-label="<?php echo esc_attr($product['title'] . ' ' . $copy('视频', 'video') . ' ' . ($index + 1)); ?>"><source data-src="<?php echo esc_url($src); ?>" type="<?php echo esc_attr($product['mediaMimeTypes'][$src] ?? 'video/mp4'); ?>"></video><?php endforeach; ?></div><?php endif; ?>
    <?php if ($product['bodySlots']['facts']): ?>
    <section class="lux-product-specs<?php if (!empty($product['details'])) echo ' has-label-details'; if ($elixir) echo ' is-elixir'; ?>">
        <?php foreach ($product['bodySlots']['facts'] as $fact): ?>
        <div<?php if (!empty($fact['nutrition'])) echo ' class="lux-product-nutrition"'; ?>><span><?php echo $fact['labelHtml']; ?></span><strong><?php echo $fact['valueHtml']; ?></strong></div>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>
    <section class="lux-product-story<?php if ($uniform_gallery) echo ' has-uniform-gallery'; ?>"><h2><?php echo esc_html($copy('产品说明', 'Product Information')); ?></h2><?php echo $prose; ?>
    <?php if (!$caviar) echo $story_row; ?>
    <?php if (!empty($product['videoUrls'])): ?><div class="lux-product-videos" aria-label="<?php echo esc_attr($copy('产品视频', 'Product videos')); ?>"><?php foreach ($product['videoUrls'] as $index => $src): ?><video data-lux-autoplay muted loop playsinline webkit-playsinline preload="none" poster="<?php echo esc_url($product['videoPosters'][$src] ?? ''); ?>" aria-label="<?php echo esc_attr($product['title'] . ' ' . $copy('视频', 'video') . ' ' . ($index + 1)); ?>"><source data-src="<?php echo esc_url($src); ?>" type="<?php echo esc_attr($product['mediaMimeTypes'][$src] ?? 'video/mp4'); ?>"></video><?php endforeach; ?></div><?php endif; ?>
    <?php if (!empty($product['videoNotes'])): ?><div class="lux-product-video-notes"><?php foreach (preg_split('/\n\s*\n/', $product['videoNotes']) as $paragraph): ?><p><?php echo esc_html($paragraph); ?></p><?php endforeach; ?></div><?php endif; ?>
    <?php if ($storage): ?><div class="lux-product-storage-gallery<?php echo ($product['category'] ?? '') === 'caviar' ? ' is-caviar' : ''; echo in_array('video', array_column($storage, 'type'), true) ? ' has-videos' : ''; ?>" style="--lux-storage-count: <?php echo count($storage); ?>"><?php foreach ($storage as $index => $media): ?><?php if (($media['type'] ?? '') === 'video'): ?><div data-storage-image="<?php echo (int) $index; ?>" class="<?php echo $index === 0 ? 'is-active' : ''; ?>"><video data-lux-autoplay muted loop playsinline webkit-playsinline preload="none" poster="<?php echo esc_url($media['poster']); ?>" aria-label="<?php echo esc_attr($product['title'] . ' ' . ($index + 1)); ?>"><source data-src="<?php echo esc_url($media['src']); ?>" type="<?php echo esc_attr($product['mediaMimeTypes'][$media['src']] ?? 'video/mp4'); ?>"></video></div><?php else: ?><picture data-storage-image="<?php echo (int) $index; ?>" class="<?php echo $index === 0 ? 'is-active' : ''; ?>"><source media="(max-width: 720px)" srcset="<?php echo esc_url($media['mobileSrc']); ?>"><img width="1200" height="675" loading="lazy" decoding="async" src="<?php echo esc_url($media['src']); ?>" alt="<?php echo esc_attr($media['alt'] ?? ($product['title'] . ' · ' . $copy('料理应用参考', 'Serving inspiration') . ' ' . ($index + 1))); ?>"></picture><?php endif; ?><?php endforeach; ?><div class="lux-product-storage-thumbs"><?php foreach ($storage as $index => $media): ?><button type="button" data-storage-index="<?php echo (int) $index; ?>" aria-pressed="<?php echo $index === 0 ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr($product['title'] . ' · ' . $copy('料理应用参考', 'Serving inspiration') . ' ' . ($index + 1)); ?>"><img width="120" height="120" sizes="230px" loading="lazy" decoding="async" src="<?php echo esc_url($media['poster'] ?? $media['thumbSrc'] ?? $media['mobileSrc']); ?>" alt=""></button><?php endforeach; ?></div></div><?php endif; ?>
    <?php if (!empty($product['storageNotes'])): ?><div class="lux-product-storage-notes"><?php foreach (preg_split('/\n\s*\n/', $product['storageNotes']) as $paragraph): ?><p><?php echo esc_html($paragraph); ?></p><?php endforeach; ?></div><?php endif; ?>
    <?php if ($caviar) echo $story_row; ?>
    <?php if (!empty($product['brochure'])): ?><nav class="lux-reader-article-links"><a class="lux-recipe-product-link" href="<?php echo esc_url(luxureat_static_url(($lang === 'en' ? 'en/' : '') . 'blog/caviar-after-opening')); ?>"><?php echo esc_html($copy('鱼子酱开封后的保存方法', 'How to Store Caviar After Opening')); ?><svg class="lux-lucide" aria-hidden="true" viewBox="0 0 24 24"><path d="M7 17 17 7M7 7h10v10"/></svg></a><a class="lux-recipe-product-link" href="<?php echo esc_url($product['brochure']); ?>" target="_blank" rel="noopener"><?php echo esc_html($copy('阅读 LuxurEat 产品目录', 'Read the LuxurEat product brochure') . luxureat_product_document_suffix($product, 'brochure', $lang)); ?><svg class="lux-lucide" aria-hidden="true" viewBox="0 0 24 24"><path d="M7 17 17 7M7 7h10v10"/></svg></a></nav><?php endif; ?>
    <?php if (!empty($product['relatedContent']['links'])): ?><nav class="lux-reader-article-links" aria-label="<?php echo esc_attr($product['relatedContent']['title'] ?? $copy('相关食谱与知识', 'Related recipes and knowledge')); ?>"><?php foreach ($product['relatedContent']['links'] as $link): ?><a class="lux-recipe-product-link" href="<?php echo esc_url($link[1]); ?>"><?php echo esc_html($link[0]); ?> ↗</a><?php endforeach; ?></nav><?php endif; ?>
    <?php if (!empty($product['relatedLinks'])): ?><nav class="lux-reader-article-links"><?php foreach ($product['relatedLinks'] as $link): ?><a class="lux-recipe-product-link" href="<?php echo esc_url($link['href']); ?>"><?php echo esc_html($link['label']); ?> ↗</a><?php endforeach; ?></nav><?php endif; ?>
    </section>
    <?php foreach (array('summaryHtml', 'faqHtml') as $slot): ?>
    <?php if (!empty($product['bodySlots'][$slot])): ?>
    <?php if ($slot === 'summaryHtml'): ?><hr class="lux-product-summary-rule"><?php endif; ?>
    <section class="lux-product-summary-block"><?php echo $product['bodySlots'][$slot]; ?></section>
    <?php endif; ?>
    <?php endforeach; ?>
    </article></div></section></main>
    <?php
    echo luxureat_cms_responsive_images(ob_get_clean());
    return true;
}
