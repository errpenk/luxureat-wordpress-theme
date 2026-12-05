<?php
if (!defined('ABSPATH')) {
    exit;
}

function luxureat_origin_upload_images($content) {
    return preg_replace('~https?://i[0-9]+\.wp\.com/luxureat\.cn/wp-content/uploads/~', 'https://luxureat.cn/wp-content/uploads/', $content);
}
add_filter('the_content', 'luxureat_origin_upload_images', PHP_INT_MAX);

function luxureat_cms_responsive_images($content) {
    $tags = new WP_HTML_Tag_Processor(luxureat_origin_upload_images($content));
    while ($tags->next_tag('IMG')) {
        $src = $tags->get_attribute('src');
        if (!is_string($src) || strpos($src, home_url('/wp-content/uploads/')) !== 0) continue;
        $id = attachment_url_to_postid(strtok($src, '?'));
        if (!$id) continue;
        $meta = wp_get_attachment_metadata($id);
        if (!$meta || empty($meta['width']) || empty($meta['height'])) continue;
        if (!$tags->get_attribute('width')) $tags->set_attribute('width', $meta['width']);
        if (!$tags->get_attribute('height')) $tags->set_attribute('height', $meta['height']);
        if (!$tags->get_attribute('srcset')) {
            $srcset = wp_get_attachment_image_srcset($id, 'full', $meta);
            if ($srcset) {
                $tags->set_attribute('srcset', $srcset);
                $tags->set_attribute('sizes', '(max-width: 767px) 100vw, 960px');
            }
        }
        if ($tags->get_attribute('alt') === null) $tags->set_attribute('alt', get_post_meta($id, '_wp_attachment_image_alt', true));
        if (!$tags->get_attribute('loading')) $tags->set_attribute('loading', 'lazy');
        if ($tags->get_attribute('loading') === 'lazy' && $tags->get_attribute('srcset')) {
            $sizes = $tags->get_attribute('sizes') ?: '100vw';
            if (strpos($sizes, 'auto') !== 0) $tags->set_attribute('sizes', 'auto, ' . $sizes);
        }
        $tags->set_attribute('decoding', 'async');
    }
    return $tags->get_updated_html();
}
add_filter('the_content', 'luxureat_cms_responsive_images', PHP_INT_MAX);
require_once __DIR__ . '/page-migration.php';
require_once __DIR__ . '/news-migration.php';
require_once __DIR__ . '/catalog-sync.php';
require_once __DIR__ . '/editorial-maintenance.php';

function luxureat_static_routes() {
    $routes = require get_template_directory() . '/routes.php';
    return is_array($routes) ? $routes : array();
}

function luxureat_cms_posts($kind) {
    static $cache = array();
    if (isset($cache[$kind])) return $cache[$kind];
    $posts = get_posts(array(
        'post_type' => 'post', 'post_status' => array('publish', 'draft'),
        'numberposts' => -1, 'meta_key' => '_luxureat_kind', 'meta_value' => $kind,
    ));
    $result = array();
    foreach ($posts as $post) {
        $source_id = get_post_meta($post->ID, '_luxureat_source_id', true);
        if (!$source_id) continue;
        $result[$source_id . ':' . get_post_meta($post->ID, '_luxureat_lang', true)] = $post;
    }
    return $cache[$kind] = $result;
}

function luxureat_cms_post($source_id, $lang, $kind) {
    static $cache = array();
    if (!isset($cache[$kind])) $cache[$kind] = luxureat_cms_posts($kind);
    return isset($cache[$kind][$source_id . ':' . $lang]) ? $cache[$kind][$source_id . ':' . $lang] : null;
}

function luxureat_cms_payload($kind, $language = '') {
    $result = array();
    foreach (luxureat_cms_posts($kind) as $post) {
        $id = get_post_meta($post->ID, '_luxureat_source_id', true);
        $lang = get_post_meta($post->ID, '_luxureat_lang', true);
        if ($language !== '' && $lang !== $language) continue;
        $image = get_the_post_thumbnail_url($post->ID, 'medium_large');
        $record = array(
            'title' => html_entity_decode(get_the_title($post), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'intro' => html_entity_decode(get_the_excerpt($post), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'image' => $image ? luxureat_origin_upload_images($image) : '',
        );
        if ($kind !== 'blog') {
            $record['cmsHtml'] = apply_filters('the_content', $post->post_content);
        }
        if ($kind === 'blog') $record['date'] = get_the_date('Y-m-d H:i:s', $post);
        if ($kind === 'news') $record['date'] = get_the_date('Y-m-d', $post);
        if ($kind === 'news') $record['category'] = get_post_meta($post->ID, '_luxureat_news_category', true);
        if ($kind === 'gallery') {
            $video_id = (int) get_post_meta($post->ID, '_luxureat_video_attachment_id', true);
            $video_url = $video_id ? wp_get_attachment_url($video_id) : '';
            if (preg_match('/<video\b[^>]*\bsrc=["\']([^"\']+)/i', $post->post_content, $video_match)) {
                $video_url = esc_url_raw(html_entity_decode($video_match[1], ENT_QUOTES));
            }
            $record['src'] = $video_url ? $video_url : '';
            $poster_url = $record['image'];
            if (preg_match('/<video\b[^>]*\bposter=["\']([^"\']+)/i', $post->post_content, $poster_match)) {
                $poster_url = esc_url_raw(html_entity_decode($poster_match[1], ENT_QUOTES));
            }
            $record['poster'] = $poster_url;
            $record['eventId'] = get_post_meta($post->ID, '_luxureat_event_id', true);
            $record['date'] = get_post_meta($post->ID, '_luxureat_date', true);
            $record['lang'] = $lang;
        }
        $result[$id . ':' . $lang] = $record;
    }
    return $result;
}

function luxureat_cms_recipe_media($source_id, $image) {
    $videos = array(
        'zh-recipe-truffle-eggs' => array('slug' => 'truffle-eggs', 'lang' => 'zh', 'description' => '金黄煎蛋与柔嫩蛋黄，为松露鸡蛋开启香气四溢的早晨。', 'note' => '', 'ratios' => array(0.563889, 1.777778, 0.563889), 'extras' => array('/assets/media/recipes/family-zucchini-frittata.mp4', '/assets/media/products/videos/scene-19905874.mp4', '/assets/media/recipes/olive-pasta.mp4')),
        'zh-recipe-truffle-toast' => array('slug' => 'truffle-toast', 'lang' => 'zh', 'description' => '轻轻切开水波蛋，流动的蛋黄为松露吐司带来丰盈灵感。', 'note' => '', 'ratios' => array(1.773399, 0.563889, 1.777778), 'extras' => array('/assets/media/recipes/truffle-eggs.mp4', '/assets/media/recipes/olive-bruschetta.mp4', '/assets/media/products/videos/scene-19905874.mp4')),
        'zh-recipe-truffle-tagliolini' => array('slug' => 'truffle-tagliolini', 'lang' => 'zh', 'description' => '从面粉到鲜面，手作的细致为松露意面铺垫风味。', 'note' => '', 'ratios' => array(0.5625, 0.527859, 1.777778), 'extras' => array('/assets/media/products/videos/scene-13636685.mp4', '/assets/media/products/videos/scene-4253138.mp4', '/assets/media/products/videos/scene-19905874.mp4')),
        'zh-recipe-truffle-ravioli' => array('slug' => 'truffle-ravioli', 'lang' => 'zh', 'description' => '厨师细心制作意式馄饨，期待松露点亮最后一口。', 'note' => '', 'ratios' => array(0.563889, 0.5625, 1.777778), 'extras' => array('/assets/media/recipes/truffle-tagliolini.mp4', '/assets/media/products/videos/scene-13636685.mp4', '/assets/media/products/videos/scene-19905874.mp4')),
        'zh-recipe-black-truffle-risotto' => array('slug' => 'black-truffle-risotto', 'lang' => 'zh', 'description' => '一盘细腻烩饭，映衬黑松露料理的优雅餐桌。', 'note' => '', 'ratios' => array(1.777778, 0.527473, 0.563889), 'extras' => array('/assets/media/products/videos/scene-19905874.mp4', '/assets/media/products/videos/truffle-oil-pour-portrait.mp4', '/assets/media/recipes/olive-pasta.mp4')),
        'zh-recipe-mushroom-soup' => array('slug' => 'mushroom-soup', 'lang' => 'zh', 'description' => '一碗蘑菇浓汤端上桌，让温暖与鲜香慢慢展开。', 'note' => '', 'ratios' => array(0.5625, 0.5625, 1.777778, 1.777778), 'extras' => array('/assets/media/products/videos/scene-5950767.mp4', '/assets/media/products/videos/scene-14477476.mp4', '/assets/media/products/videos/refresh-4253150.mp4', '/assets/media/products/videos/refresh-4253330.mp4')),
        'zh-recipe-beef-carpaccio-scallop-truffle' => array('slug' => 'beef-carpaccio-scallop-truffle', 'lang' => 'zh', 'description' => '鲜嫩牛肉被细心切制，为精致的牛肉薄片料理揭开序幕。', 'note' => '', 'ratios' => array(0.5625, 1.777778, 0.563889), 'extras' => array('/assets/media/products/videos/scene-15064649.mp4', '/assets/media/products/videos/scene-19905874.mp4', '/assets/media/recipes/olive-pasta.mp4')),
        'zh-recipe-shrimp-tartare-truffle' => array('slug' => 'shrimp-tartare-truffle', 'lang' => 'zh', 'description' => '柠檬点亮海鲜的鲜美，也为松露虾塔塔带来清爽灵感。', 'note' => '', 'ratios' => array(1.777778, 0.527473, 0.563889), 'extras' => array('/assets/media/products/videos/scene-19905874.mp4', '/assets/media/products/videos/truffle-oil-pour-portrait.mp4', '/assets/media/recipes/olive-pasta.mp4')),
        'zh-recipe-sweet-bread-butter-caviar' => array('slug' => 'sweet-bread-butter-caviar', 'lang' => 'zh', 'description' => '鱼子酱点亮精致的一口，启发奶油鱼子酱吐司的摆盘美学。', 'note' => '', 'ratios' => array(0.5625, 0.5625, 1.773399), 'extras' => array('/assets/media/recipes/extra-caviar-service.mp4', '/assets/media/recipes/extra-caviar-detail.mp4', '/assets/media/recipes/truffle-summer-crostini.mp4')),
        'zh-recipe-truffle-tiramisu' => array('slug' => 'truffle-tiramisu', 'lang' => 'zh', 'description' => '层层制作的提拉米苏，承载意式甜点的柔软与惊喜。', 'note' => '', 'ratios' => array(1.777778, 0.527473, 1.777778), 'extras' => array('/assets/media/products/videos/scene-19905874.mp4', '/assets/media/products/videos/truffle-oil-pour-portrait.mp4', '/assets/media/products/videos/refresh-19551103.mp4')),
        'zh-recipe-olive-bruschetta' => array('slug' => 'olive-bruschetta', 'lang' => 'zh', 'description' => '番茄与香草落在酥脆面包上，意式开胃时刻从这里开始。', 'note' => '实际结果会因面包品牌、番茄品种及实际调味量而变化。', 'ratios' => array(1.773399, 0.5625, 0.527473), 'extras' => array('/assets/media/recipes/olive-panzanella.mp4', '/assets/media/products/videos/scene-6221669.mp4', '/assets/media/products/videos/truffle-oil-bottles-portrait.mp4')),
        'zh-recipe-olive-pasta' => array('slug' => 'olive-pasta', 'lang' => 'zh', 'description' => '橄榄油缓缓裹住意大利面，让每一口都带着地中海风味。', 'note' => '煮面水中的盐不会全部进入最终成品。', 'ratios' => array(0.5625, 0.5625, 0.527473, 0.563889, 1.777778), 'extras' => array('/assets/media/products/videos/scene-13636685.mp4', '/assets/media/products/videos/scene-6221664.mp4', '/assets/media/products/videos/truffle-oil-pour-portrait.mp4', '/assets/media/recipes/truffle-tagliolini.mp4', '/assets/media/products/videos/10054735.mp4')),
        'zh-recipe-pizza-margherita' => array('slug' => 'pizza-margherita', 'lang' => 'zh', 'description' => '一片罗勒落在玛格丽特披萨上，经典意式风味就此鲜活。', 'note' => '', 'ratios' => array(0.527473, 0.527473, 0.527473, 0.566038, 1.777778), 'extras' => array('/assets/media/products/videos/truffle-oil-pizza-portrait.mp4', '/assets/media/products/videos/truffle-oil-bottles-portrait.mp4', '/assets/media/products/videos/truffle-oil-pour-portrait.mp4', '/assets/media/new-arrivals/editorial-mosaic/mosaic-pizza-video-01.mp4', '/assets/media/products/videos/4109923.mp4')),
        'zh-recipe-gelato-classic' => array('slug' => 'gelato-classic', 'lang' => 'zh', 'description' => '一勺细腻意式冰淇淋，为餐桌留下甜蜜余韵。', 'note' => '', 'ratios' => array(1.893491, 1.893491), 'extras' => array('/assets/media/recipes/extra-gelato-mix.mp4', '/assets/media/recipes/extra-gelato-scoop.mp4')),
        'en-recipe-truffle-eggs' => array('slug' => 'truffle-eggs', 'lang' => 'en', 'description' => 'Golden fried eggs and a tender yolk set the scene for a fragrant truffle breakfast.', 'note' => '', 'ratios' => array(0.563889, 1.777778, 0.563889), 'extras' => array('/assets/media/recipes/family-zucchini-frittata.mp4', '/assets/media/products/videos/scene-19905874.mp4', '/assets/media/recipes/olive-pasta.mp4')),
        'en-recipe-truffle-toast' => array('slug' => 'truffle-toast', 'lang' => 'en', 'description' => 'A poached egg breaks open over toast, inspiring a rich and inviting truffle toast.', 'note' => '', 'ratios' => array(1.773399, 0.563889, 1.777778), 'extras' => array('/assets/media/recipes/truffle-eggs.mp4', '/assets/media/recipes/olive-bruschetta.mp4', '/assets/media/products/videos/scene-19905874.mp4')),
        'en-recipe-truffle-tagliolini' => array('slug' => 'truffle-tagliolini', 'lang' => 'en', 'description' => 'From flour to fresh pasta, careful hands set the stage for truffle tagliolini.', 'note' => '', 'ratios' => array(0.5625, 0.527859, 1.777778), 'extras' => array('/assets/media/products/videos/scene-13636685.mp4', '/assets/media/products/videos/scene-4253138.mp4', '/assets/media/products/videos/scene-19905874.mp4')),
        'en-recipe-truffle-ravioli' => array('slug' => 'truffle-ravioli', 'lang' => 'en', 'description' => 'A chef shapes ravioli with care, ready for the finishing touch of truffle.', 'note' => '', 'ratios' => array(0.563889, 0.5625, 1.777778), 'extras' => array('/assets/media/recipes/truffle-tagliolini.mp4', '/assets/media/products/videos/scene-13636685.mp4', '/assets/media/products/videos/scene-19905874.mp4')),
        'en-recipe-black-truffle-risotto' => array('slug' => 'black-truffle-risotto', 'lang' => 'en', 'description' => 'A beautifully plated risotto sets an elegant table for black truffle.', 'note' => '', 'ratios' => array(1.777778, 0.527473, 0.563889), 'extras' => array('/assets/media/products/videos/scene-19905874.mp4', '/assets/media/products/videos/truffle-oil-pour-portrait.mp4', '/assets/media/recipes/olive-pasta.mp4')),
        'en-recipe-mushroom-soup' => array('slug' => 'mushroom-soup', 'lang' => 'en', 'description' => 'A bowl of mushroom soup arrives at the table, bringing warmth and savory comfort.', 'note' => '', 'ratios' => array(0.5625, 0.5625, 1.777778, 1.777778), 'extras' => array('/assets/media/products/videos/scene-5950767.mp4', '/assets/media/products/videos/scene-14477476.mp4', '/assets/media/products/videos/refresh-4253150.mp4', '/assets/media/products/videos/refresh-4253330.mp4')),
        'en-recipe-beef-carpaccio-scallop-truffle' => array('slug' => 'beef-carpaccio-scallop-truffle', 'lang' => 'en', 'description' => 'Carefully sliced beef sets the stage for an elegant carpaccio.', 'note' => '', 'ratios' => array(0.5625, 1.777778, 0.563889), 'extras' => array('/assets/media/products/videos/scene-15064649.mp4', '/assets/media/products/videos/scene-19905874.mp4', '/assets/media/recipes/olive-pasta.mp4')),
        'en-recipe-shrimp-tartare-truffle' => array('slug' => 'shrimp-tartare-truffle', 'lang' => 'en', 'description' => 'A squeeze of lemon brightens seafood and inspires a fresh truffle shrimp tartare.', 'note' => '', 'ratios' => array(1.777778, 0.527473, 0.563889), 'extras' => array('/assets/media/products/videos/scene-19905874.mp4', '/assets/media/products/videos/truffle-oil-pour-portrait.mp4', '/assets/media/recipes/olive-pasta.mp4')),
        'en-recipe-sweet-bread-butter-caviar' => array('slug' => 'sweet-bread-butter-caviar', 'lang' => 'en', 'description' => 'A touch of caviar elevates a delicate bite and inspires the presentation of caviar toast.', 'note' => '', 'ratios' => array(0.5625, 0.5625, 1.773399), 'extras' => array('/assets/media/recipes/extra-caviar-service.mp4', '/assets/media/recipes/extra-caviar-detail.mp4', '/assets/media/recipes/truffle-summer-crostini.mp4')),
        'en-recipe-truffle-tiramisu' => array('slug' => 'truffle-tiramisu', 'lang' => 'en', 'description' => 'Layer by layer, tiramisu comes together with the soft charm of an Italian dessert.', 'note' => '', 'ratios' => array(1.777778, 0.527473, 1.777778), 'extras' => array('/assets/media/products/videos/scene-19905874.mp4', '/assets/media/products/videos/truffle-oil-pour-portrait.mp4', '/assets/media/products/videos/refresh-19551103.mp4')),
        'en-recipe-olive-bruschetta' => array('slug' => 'olive-bruschetta', 'lang' => 'en', 'description' => 'Tomato and herbs meet crisp bread, opening an inviting Italian aperitivo.', 'note' => 'Bread brand, tomato variety and actual seasoning will change the result.', 'ratios' => array(1.773399, 0.5625, 0.527473), 'extras' => array('/assets/media/recipes/olive-panzanella.mp4', '/assets/media/products/videos/scene-6221669.mp4', '/assets/media/products/videos/truffle-oil-bottles-portrait.mp4')),
        'en-recipe-olive-pasta' => array('slug' => 'olive-pasta', 'lang' => 'en', 'description' => 'Olive oil coats fresh pasta, bringing Mediterranean flavor to every bite.', 'note' => 'Not all salt added to the cooking water enters the finished dish.', 'ratios' => array(0.5625, 0.5625, 0.527473, 0.563889, 1.777778), 'extras' => array('/assets/media/products/videos/scene-13636685.mp4', '/assets/media/products/videos/scene-6221664.mp4', '/assets/media/products/videos/truffle-oil-pour-portrait.mp4', '/assets/media/recipes/truffle-tagliolini.mp4', '/assets/media/products/videos/10054735.mp4')),
        'en-recipe-pizza-margherita' => array('slug' => 'pizza-margherita', 'lang' => 'en', 'description' => 'Fresh basil lands on a Margherita pizza, bringing an Italian classic to life.', 'note' => '', 'ratios' => array(0.527473, 0.527473, 0.527473, 0.566038, 1.777778), 'extras' => array('/assets/media/products/videos/truffle-oil-pizza-portrait.mp4', '/assets/media/products/videos/truffle-oil-bottles-portrait.mp4', '/assets/media/products/videos/truffle-oil-pour-portrait.mp4', '/assets/media/new-arrivals/editorial-mosaic/mosaic-pizza-video-01.mp4', '/assets/media/products/videos/4109923.mp4')),
        'en-recipe-gelato-classic' => array('slug' => 'gelato-classic', 'lang' => 'en', 'description' => 'A scoop of creamy gelato leaves a sweet Italian finish at the table.', 'note' => '', 'ratios' => array(1.893491, 1.893491), 'extras' => array('/assets/media/recipes/extra-gelato-mix.mp4', '/assets/media/recipes/extra-gelato-scoop.mp4')),
        'zh-recipe-olive-panzanella' => array('slug' => 'olive-panzanella', 'lang' => 'zh', 'description' => '番茄与香草的鲜亮色彩，呼应意式面包沙拉的夏日灵感。', 'note' => '实际结果会随面包种类、面包含盐量及实际调味量变化。', 'ratios' => array(0.563889, 0.563889, 0.527473, 1.773399), 'extras' => array('/assets/media/recipes/olive-bruschetta.mp4', '/assets/media/recipes/olive-pinzimonio.mp4', '/assets/media/products/videos/truffle-oil-bottles-portrait.mp4', '/assets/media/recipes/truffle-summer-crostini.mp4')),
        'en-recipe-olive-panzanella' => array('slug' => 'olive-panzanella', 'lang' => 'en', 'description' => 'Bright tomato and herbs echo the summer spirit of an Italian bread salad.', 'note' => 'Bread type, bread salt and actual seasoning will affect the result.', 'ratios' => array(0.563889, 0.563889, 0.527473, 1.773399), 'extras' => array('/assets/media/recipes/olive-bruschetta.mp4', '/assets/media/recipes/olive-pinzimonio.mp4', '/assets/media/products/videos/truffle-oil-bottles-portrait.mp4', '/assets/media/recipes/truffle-summer-crostini.mp4')),
        'zh-recipe-olive-pinzimonio' => array('slug' => 'olive-pinzimonio', 'lang' => 'zh', 'description' => '新鲜蔬菜展现自然色彩，等待一滴好橄榄油点亮。', 'note' => '实际结果会随蔬菜种类、橄榄油实际食用量和调味量变化。', 'ratios' => array(1.773399, 0.527473, 0.563889), 'extras' => array('/assets/media/recipes/light-grilled-zucchini.mp4', '/assets/media/products/videos/truffle-oil-bottles-portrait.mp4', '/assets/media/recipes/olive-pasta.mp4')),
        'en-recipe-olive-pinzimonio' => array('slug' => 'olive-pinzimonio', 'lang' => 'en', 'description' => 'Fresh vegetables show their natural colors, ready for a drizzle of fine olive oil.', 'note' => 'Vegetable selection, the amount of oil actually eaten and seasoning will change the result.', 'ratios' => array(1.773399, 0.527473, 0.563889), 'extras' => array('/assets/media/recipes/light-grilled-zucchini.mp4', '/assets/media/products/videos/truffle-oil-bottles-portrait.mp4', '/assets/media/recipes/olive-pasta.mp4')),
        'zh-recipe-light-fennel-orange-salad' => array('slug' => 'light-fennel-orange-salad', 'lang' => 'zh', 'description' => '新鲜橙片的明亮香气，为茴香橙子沙拉注入清爽节奏。', 'note' => '实际结果会随橙子、橄榄及调味量变化。', 'ratios' => array(0.563889, 0.527473, 1.777778), 'extras' => array('/assets/media/recipes/olive-pinzimonio.mp4', '/assets/media/products/videos/truffle-oil-bottles-portrait.mp4', '/assets/media/products/videos/4109923.mp4')),
        'en-recipe-light-fennel-orange-salad' => array('slug' => 'light-fennel-orange-salad', 'lang' => 'en', 'description' => 'Fresh orange slices bring a bright, refreshing note to fennel and orange salad.', 'note' => 'Oranges, olives and seasoning will affect the result.', 'ratios' => array(0.563889, 0.527473, 1.777778), 'extras' => array('/assets/media/recipes/olive-pinzimonio.mp4', '/assets/media/products/videos/truffle-oil-bottles-portrait.mp4', '/assets/media/products/videos/4109923.mp4')),
        'zh-recipe-light-grilled-zucchini' => array('slug' => 'light-grilled-zucchini', 'lang' => 'zh', 'description' => '蔬菜在烤架上轻轻上色，唤醒节瓜料理的烟火香气。', 'note' => '', 'ratios' => array(0.563889, 0.527473, 0.563889, 1.777778), 'extras' => array('/assets/media/recipes/family-zucchini-frittata.mp4', '/assets/media/products/videos/truffle-oil-bottles-portrait.mp4', '/assets/media/recipes/olive-pasta.mp4', '/assets/media/products/videos/4109923.mp4')),
        'en-recipe-light-grilled-zucchini' => array('slug' => 'light-grilled-zucchini', 'lang' => 'en', 'description' => 'Vegetables take on color over the grill, inspiring the smoky warmth of grilled zucchini.', 'note' => '', 'ratios' => array(0.563889, 0.527473, 0.563889, 1.777778), 'extras' => array('/assets/media/recipes/family-zucchini-frittata.mp4', '/assets/media/products/videos/truffle-oil-bottles-portrait.mp4', '/assets/media/recipes/olive-pasta.mp4', '/assets/media/products/videos/4109923.mp4')),
        'zh-recipe-light-sea-bass-acqua-pazza' => array('slug' => 'light-sea-bass-acqua-pazza', 'lang' => 'zh', 'description' => '鲜鱼与香草在锅中相遇，勾勒出意式海鲜料理的鲜美。', 'note' => '葡萄酒是否使用会影响结果。', 'ratios' => array(1.773399, 0.562061, 0.563889), 'extras' => array('/assets/media/recipes/truffle-trout.mp4', '/assets/media/products/videos/truffle-oil-salmon-portrait.mp4', '/assets/media/recipes/olive-pasta.mp4')),
        'en-recipe-light-sea-bass-acqua-pazza' => array('slug' => 'light-sea-bass-acqua-pazza', 'lang' => 'en', 'description' => 'Fish and fresh herbs meet in the pan, capturing the appeal of Italian seafood.', 'note' => 'Using wine will affect the result.', 'ratios' => array(1.773399, 0.562061, 0.563889), 'extras' => array('/assets/media/recipes/truffle-trout.mp4', '/assets/media/products/videos/truffle-oil-salmon-portrait.mp4', '/assets/media/recipes/olive-pasta.mp4')),
        'zh-recipe-family-spaghetti-pomodoro' => array('slug' => 'family-spaghetti-pomodoro', 'lang' => 'zh', 'description' => '番茄与罗勒拥抱意大利面，简单食材也能成为餐桌主角。', 'note' => '', 'ratios' => array(0.5625, 0.5625, 0.5625, 0.563889, 1.777778), 'extras' => array('/assets/media/products/videos/scene-15432510.mp4', '/assets/media/products/videos/scene-6222170.mp4', '/assets/media/products/videos/scene-13636685.mp4', '/assets/media/recipes/olive-pasta.mp4', '/assets/media/products/videos/10054735.mp4')),
        'en-recipe-family-spaghetti-pomodoro' => array('slug' => 'family-spaghetti-pomodoro', 'lang' => 'en', 'description' => 'Tomato and basil embrace spaghetti, letting simple ingredients shine.', 'note' => '', 'ratios' => array(0.5625, 0.5625, 0.5625, 0.563889, 1.777778), 'extras' => array('/assets/media/products/videos/scene-15432510.mp4', '/assets/media/products/videos/scene-6222170.mp4', '/assets/media/products/videos/scene-13636685.mp4', '/assets/media/recipes/olive-pasta.mp4', '/assets/media/products/videos/10054735.mp4')),
        'zh-recipe-family-zucchini-frittata' => array('slug' => 'family-zucchini-frittata', 'lang' => 'zh', 'description' => '切开松软烘蛋，让家常节瓜料理多一份温暖。', 'note' => '', 'ratios' => array(1.773399, 1.773399), 'extras' => array('/assets/media/recipes/truffle-eggs.mp4', '/assets/media/recipes/light-grilled-zucchini.mp4')),
        'en-recipe-family-zucchini-frittata' => array('slug' => 'family-zucchini-frittata', 'lang' => 'en', 'description' => 'A tender omelette is sliced open, bringing warmth to a family zucchini frittata.', 'note' => '', 'ratios' => array(1.773399, 1.773399), 'extras' => array('/assets/media/recipes/truffle-eggs.mp4', '/assets/media/recipes/light-grilled-zucchini.mp4')),
        'zh-recipe-family-chicken-cacciatora' => array('slug' => 'family-chicken-cacciatora', 'lang' => 'zh', 'description' => '鸡肉在锅中慢慢炖煮，家的味道随香气一点点展开。', 'note' => '', 'ratios' => array(0.5625, 0.527473, 0.563889, 1.777778), 'extras' => array('/assets/media/products/videos/scene-6222170.mp4', '/assets/media/products/videos/truffle-oil-bottles-portrait.mp4', '/assets/media/recipes/family-spaghetti-pomodoro.mp4', '/assets/media/products/videos/4109923.mp4')),
        'en-recipe-family-chicken-cacciatora' => array('slug' => 'family-chicken-cacciatora', 'lang' => 'en', 'description' => 'Chicken simmers gently in the pot as the comforting aroma of home unfolds.', 'note' => '', 'ratios' => array(0.5625, 0.527473, 0.563889, 1.777778), 'extras' => array('/assets/media/products/videos/scene-6222170.mp4', '/assets/media/products/videos/truffle-oil-bottles-portrait.mp4', '/assets/media/recipes/family-spaghetti-pomodoro.mp4', '/assets/media/products/videos/4109923.mp4')),
        'zh-recipe-truffle-summer-crostini' => array('slug' => 'truffle-summer-crostini', 'lang' => 'zh', 'description' => '面包蘸入橄榄油的瞬间，为夏日松露烤面包开启酥香序曲。', 'note' => '', 'ratios' => array(0.563889, 1.777778, 0.527473), 'extras' => array('/assets/media/recipes/olive-bruschetta.mp4', '/assets/media/products/videos/scene-19905874.mp4', '/assets/media/products/videos/truffle-oil-pour-portrait.mp4')),
        'en-recipe-truffle-summer-crostini' => array('slug' => 'truffle-summer-crostini', 'lang' => 'en', 'description' => 'Bread dipped in olive oil begins the crisp, fragrant story of summer truffle crostini.', 'note' => '', 'ratios' => array(0.563889, 1.777778, 0.527473), 'extras' => array('/assets/media/recipes/olive-bruschetta.mp4', '/assets/media/products/videos/scene-19905874.mp4', '/assets/media/products/videos/truffle-oil-pour-portrait.mp4')),
        'zh-recipe-truffle-trout' => array('slug' => 'truffle-trout', 'lang' => 'zh', 'description' => '柠檬与香草陪伴烤鳟鱼，呈现清爽又丰盛的一餐。', 'note' => '', 'ratios' => array(0.562061, 0.563889, 1.777778), 'extras' => array('/assets/media/products/videos/truffle-oil-salmon-portrait.mp4', '/assets/media/recipes/light-sea-bass-acqua-pazza.mp4', '/assets/media/products/videos/scene-19905874.mp4')),
        'en-recipe-truffle-trout' => array('slug' => 'truffle-trout', 'lang' => 'en', 'description' => 'Lemon and herbs bring freshness to grilled trout and an inviting meal.', 'note' => '', 'ratios' => array(0.562061, 0.563889, 1.777778), 'extras' => array('/assets/media/products/videos/truffle-oil-salmon-portrait.mp4', '/assets/media/recipes/light-sea-bass-acqua-pazza.mp4', '/assets/media/products/videos/scene-19905874.mp4')),
        'zh-recipe-truffle-lamb' => array('slug' => 'truffle-lamb', 'lang' => 'zh', 'description' => '一锅羊肉慢炖出浓郁香气，为松露羊肉料理增添灵感。', 'note' => '', 'ratios' => array(1.777778, 0.527473, 1.777778), 'extras' => array('/assets/media/products/videos/scene-19905874.mp4', '/assets/media/products/videos/truffle-oil-pour-portrait.mp4', '/assets/media/products/videos/refresh-19551103.mp4')),
        'en-recipe-truffle-lamb' => array('slug' => 'truffle-lamb', 'lang' => 'en', 'description' => 'A pan of slow-cooked lamb builds rich aroma and inspires a truffle lamb dish.', 'note' => '', 'ratios' => array(1.777778, 0.527473, 1.777778), 'extras' => array('/assets/media/products/videos/scene-19905874.mp4', '/assets/media/products/videos/truffle-oil-pour-portrait.mp4', '/assets/media/products/videos/refresh-19551103.mp4')),
    );
    if (!isset($videos[$source_id])) return '';
    $video = $videos[$source_id];
    $src = get_template_directory_uri() . '/assets/media/recipes/' . $video['slug'] . '.mp4';
    $extras = '<div class="lux-recipe-extra-videos">';
    foreach ($video['extras'] as $index => $extra) {
        $extras .= '<video style="flex-grow: ' . (float) $video['ratios'][$index] . '; aspect-ratio: ' . (float) $video['ratios'][$index] . '" data-lux-autoplay muted loop playsinline preload="none" controls><source data-src="' . esc_url(get_template_directory_uri() . $extra) . '" type="video/mp4"></video>';
    }
    $extras .= '</div>';
    return array(
        'video' => '<figure class="lux-recipe-video"><video controls playsinline preload="none" poster="' . esc_url($image) . '" aria-label="' . esc_attr($video['description']) . '"><source src="' . esc_url($src) . '" type="video/mp4"></video><figcaption>' . esc_html($video['description']) . '</figcaption></figure>' . $extras,
        'note' => $video['note'],
    );
}

function luxureat_cms_recipe_content($content, $source_id, $image) {
    $media = luxureat_cms_recipe_media($source_id, $image);
    if (!$media) return $content;
    $note = $media['note'] ? '<p class="lux-recipe-nutrition-note">' . esc_html($media['note']) . '</p>' : '';
    $pattern = '~(<h[2-4]\b[^>]*>\s*(?:每份的估计营养成分|Estimated nutrition per serving)\s*</h[2-4]>)(\s*<dl\b[^>]*>.*?</dl>)(?:\s*<p>\s*(?:<strong>)?\s*(?:营养说明|Nutrition note).*?</p>)?~su';
    if (preg_match($pattern, $content)) {
        return preg_replace_callback($pattern, function ($match) use ($note, $media) {
            return '<section class="lux-cms-recipe-nutrition">' . $match[1] . $note . $match[2] . $media['video'] . '</section>';
        }, $content, 1);
    }
    return $content . '<section class="lux-cms-recipe-nutrition">' . $note . $media['video'] . '</section>';
}
function luxureat_cms_detail($source_id, $lang, $kind) {
    $post = luxureat_cms_post($source_id, $lang, $kind);
    if (!$post) return false;
    if ($kind === 'news') {
        $image = get_the_post_thumbnail_url($post->ID, 'full');
        $title = get_the_title($post);
        $parent_url = luxureat_static_url($lang . '/brand');
        $category = get_post_meta($post->ID, '_luxureat_news_category', true);
        echo '<main class="lux-article-page"><nav class="lux-breadcrumb"><a href="' . esc_url($parent_url) . '">' . esc_html($lang === 'zh' ? '品牌新闻' : 'Brand News') . '</a><span> / </span><span>' . esc_html($title) . '</span></nav><article class="lux-brand-news-reader lux-brand-news-seo-page">';
        if ($image) echo '<figure class="lux-brand-news-hero">' . luxureat_origin_upload_images(wp_get_attachment_image(get_post_thumbnail_id($post->ID), 'large', false, array('alt' => $title, 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async', 'sizes' => '(max-width: 760px) 100vw, 1100px'))) . '</figure>';
        echo '<div class="lux-brand-news-sheet"><header><p class="lux-brand-news-meta"><span>' . esc_html(get_the_date($lang === 'zh' ? 'Y年n月j日' : 'F j, Y', $post)) . '</span><span>' . esc_html($category) . '</span><span>LuxurEat</span></p><h1 id="lux-reader-title">' . esc_html($title) . '</h1><p class="lux-brand-news-intro">' . esc_html(get_the_excerpt($post)) . '</p></header><div class="lux-brand-news-copy lux-cms-prose">' . luxureat_origin_upload_images(apply_filters('the_content', $post->post_content)) . '</div></div></article></main>';
        return true;
    }
    $title = get_the_title($post);
    $image = get_the_post_thumbnail_url($post->ID, 'full');
    $parent = $kind === 'recipe' ? ($lang === 'zh' ? '食谱艺术' : 'Recipes') : ($lang === 'zh' ? '知识博客' : 'Knowledge Blog');
    $parent_url = luxureat_static_url($lang . '/' . ($kind === 'recipe' ? 'recipe' : 'blog'));
    echo '<main class="lux-article-page"><nav class="lux-breadcrumb"><a href="' . esc_url($parent_url) . '">' . esc_html($parent) . '</a><span> / </span><span>' . esc_html($title) . '</span></nav>';
    echo '<article class="lux-reader-layout lux-academy-reader"><section class="lux-reader-hero"><div class="lux-reader-hero-copy"><h1 id="lux-reader-title">' . esc_html($title) . '</h1><p class="lux-reader-summary">' . esc_html(get_the_excerpt($post)) . '</p></div>';
    if ($image) echo '<figure class="lux-reader-cover">' . luxureat_origin_upload_images(wp_get_attachment_image(get_post_thumbnail_id($post->ID), 'large', false, array('loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async', 'sizes' => '(max-width: 708px) calc(100vw - 28px), (max-width: 840px) 680px, (max-width: 1220px) calc(42.5vw - 34px), 485px'))) . '</figure>';
    $content = luxureat_origin_upload_images(apply_filters('the_content', $post->post_content));
    if ($kind === 'recipe') $content = luxureat_cms_recipe_content($content, $source_id, $image);
    echo '</section><section class="lux-reader-content"><aside class="lux-reader-aside"><a href="' . esc_url($parent_url) . '">' . esc_html($lang === 'zh' ? '返回' . $parent : 'Back to ' . $parent) . '</a></aside><div class="lux-reader-copy lux-cms-prose">' . $content . '</div></section></article></main>';
    return true;
}

function luxureat_static_aliases() {
    return array(
        'index.html' => 'zh',
        'zh/index.html' => 'zh',
        'en/index.html' => 'en',
        'zh/about-us' => 'zh/about-us',
        'zh/about-us.html' => 'zh/about-us',
        'zh/product' => 'zh/product',
        'zh/product.html' => 'zh/product',
        'zh/recipe' => 'zh/recipe',
        'zh/recipe.html' => 'zh/recipe',
        'zh/brand' => 'zh/brand',
        'zh/brand.html' => 'zh/brand',
        'zh/gallery' => 'zh/gallery',
        'zh/gallery.html' => 'zh/gallery',
        'zh/blog' => 'zh/blog',
        'zh/blog.html' => 'zh/blog',
        'zh/new' => 'zh/new',
        'zh/new.html' => 'zh/new',
        'zh/cooperation' => 'zh/cooperation',
        'zh/cooperation.html' => 'zh/cooperation',
        'zh/certification' => 'zh/certification',
        'zh/certification.html' => 'zh/certification',
        'zh/china-market-insights' => 'zh/china-market-insights',
        'zh/china-market-insights.html' => 'zh/china-market-insights',
        'zh/import-export-services' => 'zh/import-export-services',
        'zh/import-export-services.html' => 'zh/import-export-services',
        'zh/contact' => 'zh/contact',
        'zh/contact.html' => 'zh/contact',
        'en/about-us.html' => 'en/about-us',
        'en/product.html' => 'en/product',
        'en/recipe.html' => 'en/recipe',
        'en/brand.html' => 'en/brand',
        'en/gallery.html' => 'en/gallery',
        'en/blog.html' => 'en/blog',
        'en/cooperation.html' => 'en/cooperation',
        'en/certification.html' => 'en/certification',
        'en/contact.html' => 'en/contact',
        'about-us' => 'zh/about-us',
        'about-us.html' => 'zh/about-us',
        'journal' => 'zh/about-us',
        'journal.html' => 'zh/about-us',
        'product' => 'zh/product',
        'product.html' => 'zh/product',
        'caviar' => 'zh/product',
        'caviar.html' => 'zh/product',
        'recipe' => 'zh/recipe',
        'recipe.html' => 'zh/recipe',
        'rituals' => 'zh/recipe',
        'rituals.html' => 'zh/recipe',
        'brand' => 'zh/brand',
        'brand.html' => 'zh/brand',
        'gallery' => 'zh/gallery',
        'gallery.html' => 'zh/gallery',
        'news' => 'zh/brand',
        'news.html' => 'zh/brand',
        'blog' => 'zh/blog',
        'blog.html' => 'zh/blog',
        'new' => 'zh/new',
        'new.html' => 'zh/new',
        'cooperation' => 'zh/cooperation',
        'cooperation.html' => 'zh/cooperation',
        'gifting' => 'zh/cooperation',
        'gifting.html' => 'zh/cooperation',
        'china-market-insights' => 'zh/china-market-insights',
        'china-market-insights.html' => 'zh/china-market-insights',
        'import-export-services' => 'zh/import-export-services',
        'import-export-services.html' => 'zh/import-export-services',
        'certification' => 'zh/certification',
        'certification.html' => 'zh/certification',
        'contact' => 'zh/contact',
        'contact.html' => 'zh/contact',
        'en/journal' => 'en/about-us',
        'en/journal.html' => 'en/about-us',
        'en/products' => 'en/product',
        'en/products.html' => 'en/product',
        'en/caviar' => 'en/product',
        'en/caviar.html' => 'en/product',
        'en/rituals' => 'en/recipe',
        'en/rituals.html' => 'en/recipe',
        'en/news' => 'en/brand',
        'en/news.html' => 'en/brand',
        'en/new.html' => 'en/new',
        'en/gifting' => 'en/cooperation',
        'en/gifting.html' => 'en/cooperation',
        'en/private' => 'en/cooperation',
        'en/private.html' => 'en/cooperation',
        'en/china-market-insights.html' => 'en/china-market-insights',
        'en/import-export-services.html' => 'en/import-export-services',
        'private-selection' => 'en/cooperation',
        'private-selection.html' => 'en/cooperation',
        'product-imperial-beluga' => 'zh/product',
        'product-imperial-beluga.html' => 'zh/product',
        'trufflelixir-where-truffle-meets-the-world-of-sweets' => 'en/news/truffelixir-sweet-world',
    );
}

function luxureat_static_normalize_path($path) {
    $path = is_string($path) ? $path : '';
    $path = trim($path);
    $path = trim($path, '/');
    $path = preg_replace('#/+#', '/', $path);
    return $path ? $path : '';
}

function luxureat_static_pretty_paths() {
    return array(
        'zh' => '/',
        'zh/product' => '/product/',
        'zh/recipe' => '/recipe/',
        'zh/about-us' => '/about-us/',
        'zh/brand' => '/brand/',
        'zh/gallery' => '/gallery/',
        'zh/blog' => '/blog/',
        'zh/new' => '/new/',
        'zh/cooperation' => '/cooperation/',
        'zh/certification' => '/certification/',
        'zh/china-market-insights' => '/china-market-insights/',
        'zh/import-export-services' => '/import-export-services/',
        'zh/contact' => '/contact/',
        'en' => '/en/',
        'en/product' => '/en/product/',
        'en/recipe' => '/en/recipe/',
        'en/about-us' => '/en/about-us/',
        'en/brand' => '/en/brand/',
        'en/gallery' => '/en/gallery/',
        'en/blog' => '/en/blog/',
        'en/new' => '/en/new/',
        'en/cooperation' => '/en/cooperation/',
        'en/certification' => '/en/certification/',
        'en/china-market-insights' => '/en/china-market-insights/',
        'en/import-export-services' => '/en/import-export-services/',
        'en/contact' => '/en/contact/',
    );
}

function luxureat_static_url($path = 'zh', $suffix = '') {
    $path = luxureat_static_normalize_path($path);
    $suffix = is_string($suffix) ? $suffix : '';
    $pretty_paths = luxureat_static_pretty_paths();
    $home = untrailingslashit((string) get_option('home'));

    $route = isset($pretty_paths[$path])
        ? $pretty_paths[$path]
        : '/' . $path . '/';
    $url = $home . $route;

    return $url . $suffix;
}

function luxureat_static_current_path() {
    $query_path = get_query_var('luxureat_path');
    if (is_string($query_path) && $query_path !== '') {
        return luxureat_static_normalize_path($query_path);
    }

    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/';
    $request_path = parse_url($request_uri, PHP_URL_PATH);
    $home_path = parse_url((string) get_option('home'), PHP_URL_PATH);

    $request_path = is_string($request_path) ? $request_path : '/';
    $home_path = is_string($home_path) ? $home_path : '/';

    if ($home_path !== '/' && strpos($request_path, $home_path) === 0) {
        $request_path = substr($request_path, strlen($home_path));
    }

    return luxureat_static_normalize_path($request_path);
}

function luxureat_static_is_allowed_public_query($key, $route) {
    if (strpos($key, 'utm_') === 0 || strpos($key, 'attribute_') === 0) {
        return true;
    }

    if (in_array($key, array('gclid', 'dclid', 'fbclid', 'msclkid', '_gl'), true)) {
        return true;
    }

    return in_array($route, array('zh/product', 'en/product'), true) && $key === 'category';
}

function luxureat_static_reject_noncanonical_requests() {
    if (
        is_admin()
        || is_user_logged_in()
        || (function_exists('wp_doing_ajax') && wp_doing_ajax())
        || (function_exists('wp_doing_cron') && wp_doing_cron())
    ) {
        return;
    }

    $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
    if (!in_array($method, array('GET', 'HEAD'), true)) {
        return;
    }

    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/';
    $request_path = parse_url($request_uri, PHP_URL_PATH);
    $request_path = luxureat_static_normalize_path(is_string($request_path) ? $request_path : '');
    $gone_paths = array('product-category/uncategorized');
    $gone = in_array($request_path, $gone_paths, true);

    $route = $request_path === '' ? 'zh' : $request_path;
    $aliases = luxureat_static_aliases();
    if (isset($aliases[$route])) {
        $route = $aliases[$route];
    }
    $public_route = isset(luxureat_static_routes()[$route]);

    $raw_query = parse_url($request_uri, PHP_URL_QUERY);
    if (!$gone && $public_route && is_string($raw_query) && $raw_query !== '') {
        $decoded_query = rawurldecode($raw_query);
        $gone = preg_match('/^[A-Za-z]=[0-9]{7,}$/', $decoded_query) === 1
            || preg_match('#^[^=&]+/[^=&]+\.html(?:&.*)?$#i', $decoded_query) === 1;

        if (!$gone) {
            $query = array();
            wp_parse_str($raw_query, $query);
            foreach (array_keys($query) as $key) {
                if (!luxureat_static_is_allowed_public_query((string) $key, $route)) {
                    $gone = true;
                    break;
                }
            }
        }
    }

    if (!$gone) {
        return;
    }

    // WP Super Cache does not recognize 410 and can replay its cached body as HTTP 200.
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }
    status_header(410);
    nocache_headers();
    header('X-Robots-Tag: noindex, nofollow', true);
    header('Content-Type: text/html; charset=UTF-8');
    if ($method !== 'HEAD') {
        echo '<!doctype html><html><head><meta charset="utf-8"><meta name="robots" content="noindex,nofollow"><title>Gone</title></head><body><h1>410 Gone</h1></body></html>';
    }
    exit;
}
add_action('template_redirect', 'luxureat_static_reject_noncanonical_requests', -200);

function luxureat_static_redirect_legacy_aliases() {
    if (is_admin() || (function_exists('wp_doing_ajax') && wp_doing_ajax())) {
        return;
    }

    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/';
    $request_path = parse_url($request_uri, PHP_URL_PATH);
    $request_path = luxureat_static_normalize_path(is_string($request_path) ? $request_path : '');
    if (preg_match('#^(en/)?events/([a-z0-9-]+)$#', $request_path, $matches) && in_array($matches[2], array('sial-paris-2026', 'roma-bar-show-2026', 'fhc-shanghai-2026', 'cifie-changsha-2026', 'marca-china-2026', 'sial-guangzhou-2026'), true)) {
        $brand_route = empty($matches[1]) ? 'zh/brand' : 'en/brand';
        wp_safe_redirect(luxureat_static_url($brand_route, '#event-' . rawurlencode($matches[2])), 301);
        exit;
    }
    $aliases = luxureat_static_aliases();

    if (isset($aliases[$request_path])) {
        $target_path = $aliases[$request_path];
        $pretty_paths = luxureat_static_pretty_paths();
        $canonical_request_path = isset($pretty_paths[$target_path])
            ? trim($pretty_paths[$target_path], '/')
            : '';
        if ($canonical_request_path === $request_path) {
            return;
        }
        wp_safe_redirect(luxureat_static_url($target_path), 301);
        exit;
    }
}
add_action('template_redirect', 'luxureat_static_redirect_legacy_aliases', -150);

function luxureat_static_disable_consumer_commerce() {
    if (is_admin() || (function_exists('wp_doing_ajax') && wp_doing_ajax())) {
        return;
    }
    $path = luxureat_static_current_path();
    $is_consumer_page = in_array($path, array('cart', 'checkout', 'my-account', 'en/cart', 'en/checkout', 'en/my-account'), true)
        || (function_exists('is_cart') && is_cart())
        || (function_exists('is_checkout') && is_checkout())
        || (function_exists('is_account_page') && is_account_page());
    if (!$is_consumer_page) {
        return;
    }
    $language = $path === 'en' || strpos($path, 'en/') === 0 ? 'en' : 'zh';
    wp_safe_redirect(luxureat_static_url($language . '/product'), 301);
    exit;
}
add_action('template_redirect', 'luxureat_static_disable_consumer_commerce', -50);

function luxureat_static_publish_root_metadata() {
    if (!is_writable(ABSPATH)) {
        return;
    }

    foreach (array('robots.txt', 'llms.txt', 'sitemap.xml', '.well-known/ard.json') as $filename) {
        $source = get_template_directory() . '/' . $filename;
        $target = trailingslashit(ABSPATH) . $filename;
        if (!is_readable($source)) {
            continue;
        }

        $contents = file_get_contents($source);
        $target_hash = is_readable($target) ? hash_file('sha256', $target) : false;
        if ($contents === false || (is_string($target_hash) && hash_equals(hash('sha256', $contents), $target_hash))) {
            continue;
        }

        if (strpos($filename, '/') !== false && !is_dir(dirname($target))) {
            wp_mkdir_p(dirname($target));
        }
        $temporary = $target . '.luxureat.tmp';
        if (file_put_contents($temporary, $contents, LOCK_EX) !== false) {
            @chmod($temporary, 0644);
            @rename($temporary, $target);
        }
        if (is_file($temporary)) {
            @unlink($temporary);
        }
    }
}
add_action('after_setup_theme', 'luxureat_static_publish_root_metadata', 1);

function luxureat_static_search_metadata_endpoint() {
    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
    $request_path = parse_url($request_uri, PHP_URL_PATH);
    $files = array(
        '/google053137c136af2773.html' => array('google053137c136af2773.html', 'text/html; charset=UTF-8'),
        '/robots.txt' => array('robots.txt', 'text/plain; charset=UTF-8'),
        '/llms.txt' => array('llms.txt', 'text/plain; charset=UTF-8'),
        '/.well-known/ard.json' => array('.well-known/ard.json', 'application/ard+json; charset=UTF-8'),
        '/sitemap.xml' => array('sitemap.xml', 'application/xml; charset=UTF-8'),
        '/catalogues/tin-caviar-brochure.pdf' => array('assets/documents/tin-caviar-brochure.pdf', 'application/pdf'),
        '/catalogues/luxureat-brochure.pdf' => array('assets/documents/luxureat-brochure.pdf', 'application/pdf'),
    );

    if (!isset($files[$request_path])) {
        return;
    }

    $file = get_template_directory() . '/' . $files[$request_path][0];
    if (!is_file($file) || !is_readable($file)) {
        return;
    }

    if ($files[$request_path][1] === 'application/pdf') {
        wp_safe_redirect(get_template_directory_uri() . '/' . $files[$request_path][0], 302);
        exit;
    }
    status_header(200);
    header_remove('X-Robots-Tag');
    header_remove('X-Powered-By');
    header_remove('Set-Cookie');
    header_remove('Pragma');
    header_remove('Expires');
    header_remove('Vary');
    header('Content-Type: ' . $files[$request_path][1], true);
    header('Cache-Control: public, max-age=3600, stale-while-revalidate=86400', true);
    header('Expires: ' . gmdate('D, d M Y H:i:s', time() + HOUR_IN_SECONDS) . ' GMT', true);
    header('Vary: Accept-Encoding', true);
    header('X-Content-Type-Options: nosniff', true);
    if (!isset($_SERVER['REQUEST_METHOD']) || strtoupper((string) $_SERVER['REQUEST_METHOD']) !== 'HEAD') {
        readfile($file);
    }
    exit;
}
add_action('init', 'luxureat_static_search_metadata_endpoint', -100);

function luxureat_static_search_dates_endpoint() {
    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
    if (parse_url($request_uri, PHP_URL_PATH) !== '/luxureat-search-dates.json') return;
    $dates = array();
    foreach (luxureat_cms_posts('blog') as $post) {
        $id = get_post_meta($post->ID, '_luxureat_source_id', true);
        if ($id) $dates[$id] = get_the_date('Y-m-d H:i:s', $post);
    }
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: public, max-age=300, stale-while-revalidate=300');
    echo wp_json_encode($dates);
    exit;
}
add_action('init', 'luxureat_static_search_dates_endpoint', -99);

function luxureat_sogou_site_verification() {
    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
    if (parse_url($request_uri, PHP_URL_PATH) !== '/sogousiteverification.txt') {
        return;
    }

    $file = get_template_directory() . '/sogousiteverification.txt';
    if (!is_file($file) || !is_readable($file)) {
        return;
    }

    status_header(200);
    nocache_headers();
    header('Content-Type: text/plain; charset=UTF-8');
    readfile($file);
    exit;
}
add_action('template_redirect', 'luxureat_sogou_site_verification', -100);

function luxureat_baidu_site_verification() {
    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
    if (parse_url($request_uri, PHP_URL_PATH) !== '/baidu_verify_codeva-unoYAk5W8p.html') {
        return;
    }

    status_header(200);
    nocache_headers();
    header('Content-Type: text/html; charset=UTF-8');
    echo '6c9c028426f2f70621969ba37ffb0ae3';
    exit;
}
add_action('template_redirect', 'luxureat_baidu_site_verification', -100);

function luxureat_static_seo_catalog() {
    return array(
        'zh' => array('title' => 'LuxurEat（露意膳） | 意大利高端美食与品牌合作', 'description' => 'LuxurEat（露意膳）专注于意大利高端食品在中国市场的供应与品牌推广，主营松露、松露制品、鱼子酱、意大利面、特色调味品及橄榄油，为餐饮企业、酒店、进口商、经销商及零售渠道提供产品采购、进出口贸易及中国市场拓展服务。', 'lang' => 'zh', 'alternate' => 'en', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'zh', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'zh/about-us' => array('title' => '关于我们 | LuxurEat（露意膳）', 'description' => '认识 LuxurEat（露意膳）的品牌传承与意大利产地故事。了解我们如何甄选松露、鱼子酱等高端食材，以品质、安全和真实风味连接意大利生产者与中国市场。', 'lang' => 'zh', 'alternate' => 'en/about-us', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'zh/about-us', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'zh/product' => array('title' => '我们的产品 | LuxurEat（露意膳）', 'description' => '探索 LuxurEat（露意膳）精选意大利高端食材，浏览松露、鱼子酱及意式美食系列。按产品分类了解风味、规格与使用场景，为餐饮选品和品牌合作寻找灵感。', 'lang' => 'zh', 'alternate' => 'en/product', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'zh/product', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'zh/new' => array('title' => '热门新品 | LuxurEat（露意膳）', 'description' => '发现 LuxurEat（露意膳）的意大利橄榄油、披萨与意式手工冰淇淋等热门新品。', 'lang' => 'zh', 'alternate' => 'en/new', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'zh/new', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'zh/recipe' => array('title' => '食谱艺术 | LuxurEat（露意膳）', 'description' => '从意大利地域风味到家庭餐桌，探索 LuxurEat（露意膳）的中英文食谱与烹饪灵感。', 'lang' => 'zh', 'alternate' => 'en/recipe', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'zh/recipe', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'zh/brand' => array('title' => '品牌新闻 | LuxurEat（露意膳）', 'description' => '查看 LuxurEat（露意膳）最新品牌活动、行业展会、合作动态与现场故事。', 'lang' => 'zh', 'alternate' => 'en/brand', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'zh/brand', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'zh/gallery' => array('title' => '企业画廊 | LuxurEat（露意膳）', 'description' => '按时间、地点、展会与名称浏览 LuxurEat（露意膳）的现场图片和视频。', 'lang' => 'zh', 'alternate' => 'en/gallery', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'zh/gallery', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'zh/blog' => array('title' => '知识博客 | LuxurEat（露意膳）', 'description' => '系统探索海鲜、鱼肉与肉类塔塔料理、松露学院、意大利美食词典、生产者与产地故事，以及鱼子酱、橄榄油等意大利食材知识。', 'lang' => 'zh', 'alternate' => 'en/blog', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'zh/blog', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'zh/certification' => array('title' => '品质认证 | LuxurEat（露意膳）', 'description' => '了解 LuxurEat（露意膳）的产地证明、质量体系、认证文件、责任贸易与合作项目。', 'lang' => 'zh', 'alternate' => 'en/certification', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'zh/certification', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'zh/cooperation' => array('title' => '商务合作 | LuxurEat（露意膳）', 'description' => '探索 LuxurEat（露意膳）的国际市场定制、品牌合作、渠道方案与中国市场服务。', 'lang' => 'zh', 'alternate' => 'en/cooperation', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'zh/cooperation', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'zh/china-market-insights' => array('title' => '中国市场洞察 | LuxurEat（露意膳）', 'description' => '了解中国市场规模、城市与经济中心、意中贸易，以及意大利食品、饮料和葡萄酒的市场数据。', 'lang' => 'zh', 'alternate' => 'en/china-market-insights', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'zh/china-market-insights', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'zh/import-export-services' => array('title' => '中国进出口与市场服务 | LuxurEat（露意膳）', 'description' => '了解 LuxurEat China 的进口中国、中国采购与出口、市场落地、品牌数字化与商务拓展服务。', 'lang' => 'zh', 'alternate' => 'en/import-export-services', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'zh/import-export-services', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'zh/contact' => array('title' => '联系我们 | LuxurEat（露意膳）', 'description' => '联系 LuxurEat（露意膳）团队，咨询意大利松露、鱼子酱等高端食材的产品供应、渠道合作、品牌推广与中国市场服务。通过页面表单或电子邮件告诉我们您的需求。', 'lang' => 'zh', 'alternate' => 'en/contact', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'zh/contact', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'en' => array('title' => 'LuxurEat Group | Premium Italian Food & Brand Partnerships', 'description' => 'LuxurEat specializes in supplying and promoting premium Italian foods in China, including truffles, truffle products, caviar, pasta, specialty condiments and olive oil. We help restaurants, hotels, importers, distributors and retailers with product sourcing, import and export trade, and China market development.', 'lang' => 'en', 'alternate' => 'zh', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'en', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'en/about-us' => array('title' => 'About Us | LuxurEat', 'description' => 'Meet LuxurEat and the Italian producers behind our premium food selection. Explore our brand story, approach to quality and safety, and work connecting authentic regional flavours with China.', 'lang' => 'en', 'alternate' => 'zh/about-us', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'en/about-us', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'en/product' => array('title' => 'Our Products | LuxurEat', 'description' => 'Browse LuxurEat\'s selected premium Italian foods, truffle products, caviar and culinary collections.', 'lang' => 'en', 'alternate' => 'zh/product', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'en/product', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'en/new' => array('title' => 'New Arrivals | LuxurEat', 'description' => 'Discover new Italian olive oil, pizza and artisan Gelato selections from LuxurEat.', 'lang' => 'en', 'alternate' => 'zh/new', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'en/new', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'en/recipe' => array('title' => 'Recipe Art | LuxurEat', 'description' => 'Explore bilingual Italian recipes, regional flavours and practical inspiration for the family table from LuxurEat.', 'lang' => 'en', 'alternate' => 'zh/recipe', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'en/recipe', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'en/brand' => array('title' => 'Brand News | LuxurEat（露意膳）', 'description' => 'Read LuxurEat（露意膳） brand news from Italian food exhibitions and trade events, including product launches, producer stories and partnerships connecting premium Italian gastronomy with China.', 'lang' => 'en', 'alternate' => 'zh/brand', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'en/brand', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'en/gallery' => array('title' => 'Company Gallery | LuxurEat', 'description' => 'Explore LuxurEat exhibition photos and videos by date, location, event and name.', 'lang' => 'en', 'alternate' => 'zh/gallery', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'en/gallery', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'en/blog' => array('title' => 'Knowledge Blog | LuxurEat', 'description' => 'Explore seafood, fish and meat tartare, the Truffle Academy, Italian Food Dictionary, producers and stories of place, caviar, olive oil and Italian craft.', 'lang' => 'en', 'alternate' => 'zh/blog', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'en/blog', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'en/certification' => array('title' => 'Quality & Certification | LuxurEat', 'description' => 'Explore LuxurEat\'s origin records, quality systems, certification documents, responsible trade and partnership projects.', 'lang' => 'en', 'alternate' => 'zh/certification', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'en/certification', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'en/cooperation' => array('title' => 'Cooperation | LuxurEat', 'description' => 'Explore LuxurEat private label, brand partnerships, channel solutions and services for the China market.', 'lang' => 'en', 'alternate' => 'zh/cooperation', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'en/cooperation', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'en/china-market-insights' => array('title' => 'China Market Insights | LuxurEat', 'description' => 'Explore China\'s market scale, cities and economic centres, Italy–China trade, and market data for Italian food, beverages and wine.', 'lang' => 'en', 'alternate' => 'zh/china-market-insights', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'en/china-market-insights', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'en/import-export-services' => array('title' => 'China Import, Export & Market Services | LuxurEat', 'description' => 'Explore LuxurEat China services for importing into China, sourcing and export, market entry, brand digitalisation and business development.', 'lang' => 'en', 'alternate' => 'zh/import-export-services', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'en/import-export-services', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'en/contact' => array('title' => 'Contact | LuxurEat', 'description' => 'Contact LuxurEat for brand, product, distribution and business partnership enquiries.', 'lang' => 'en', 'alternate' => 'zh/contact', 'indexable' => true, 'type' => 'WebPage', 'cms_kind' => 'page', 'cms_source' => 'en/contact', 'image' => 'media/brand/home-hero-truffle-poster.webp'),
        'blog/caviar-after-opening' => array('title' => '鱼子酱开封后的保存方法 | LuxurEat', 'description' => '鱼子酱已经开封，但一次吃不完？以下是保持其最佳品质的方法。', 'lang' => 'zh', 'alternate' => 'en/blog/caviar-after-opening', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-caviar-after-opening', 'image' => 'media/academy/caviar-after-opening-cover.webp', 'author' => 'LuxurEat'),
        'en/blog/caviar-after-opening' => array('title' => 'How to Keep Your Caviar at Its Best After Opening | LuxurEat', 'description' => 'Opened your caviar but can’t finish it? Here’s how to keep it at its best.', 'lang' => 'en', 'alternate' => 'blog/caviar-after-opening', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-caviar-after-opening', 'image' => 'media/academy/caviar-after-opening-cover.webp', 'author' => 'LuxurEat'),
        'blog/baerii-caviar' => array('title' => '贝氏鲟鱼子酱 | LuxurEat', 'description' => '贝氏鲟鱼子酱取自西伯利亚鲟（Acipenser baerii），以灰棕色小颗粒和带有轻柔碘感的细腻风味著称。', 'lang' => 'zh', 'alternate' => 'en/blog/baerii-caviar', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-baerii-caviar', 'image' => 'media/academy/baerii-caviar-cover-page-bg.png', 'author' => 'LuxurEat'),
        'en/blog/baerii-caviar' => array('title' => 'Baerii Caviar | LuxurEat', 'description' => 'Baerii caviar, obtained from the Acipenser baerii sturgeon, is appreciated for its small grey-brown eggs and delicate flavor with light iodine notes.', 'lang' => 'en', 'alternate' => 'blog/baerii-caviar', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-baerii-caviar', 'image' => 'media/academy/baerii-caviar-cover-page-bg.png', 'author' => 'LuxurEat'),
        'blog/beluga-caviar' => array('title' => '贝鲁迦鱼子酱 | LuxurEat', 'description' => '贝鲁迦鱼子酱（Beluga caviar）被视为最奢华、最稀有的鱼子酱之一，取自欧鳇（Beluga sturgeon，Huso huso），以硕大的灰色颗粒和细腻、奶油般的口感闻名。', 'lang' => 'zh', 'alternate' => 'en/blog/beluga-caviar', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-beluga-caviar', 'image' => 'media/academy/beluga-caviar-cover-new-page-bg.png', 'author' => 'LuxurEat'),
        'en/blog/beluga-caviar' => array('title' => 'Beluga Caviar | LuxurEat', 'description' => 'Beluga caviar, considered the most luxurious and rare, comes from the Huso huso sturgeon and is known for its large grey eggs and delicate, buttery taste.', 'lang' => 'en', 'alternate' => 'blog/beluga-caviar', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-beluga-caviar', 'image' => 'media/academy/beluga-caviar-cover-new-page-bg.png', 'author' => 'LuxurEat'),
        'blog/kaluga-amur-caviar' => array('title' => '卡露伽与阿穆尔鱼子酱 | LuxurEat', 'description' => '卡露伽与阿穆尔鱼子酱被视为珍贵贝鲁迦鱼子酱（Beluga caviar）的优质替代选择，主要优势在于价格更亲民。卡露伽鲟仅栖息于中俄之间的黑龙江及其支流。', 'lang' => 'zh', 'alternate' => 'en/blog/kaluga-amur-caviar', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-kaluga-amur-caviar', 'image' => 'media/academy/kaluga-amur-caviar-cover-page-bg.png', 'author' => 'LuxurEat'),
        'en/blog/kaluga-amur-caviar' => array('title' => 'Kaluga and Amur Caviar | LuxurEat', 'description' => 'Kaluga and Amur caviar is considered a fine alternative to the prestigious Beluga, distinguished mainly by its lower cost. The Kaluga sturgeon inhabits only the Amur River and its tributaries, located between Russia and China.', 'lang' => 'en', 'alternate' => 'blog/kaluga-amur-caviar', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-kaluga-amur-caviar', 'image' => 'media/academy/kaluga-amur-caviar-cover-page-bg.png', 'author' => 'LuxurEat'),
        'blog/oscetra-caviar' => array('title' => '奥西特拉鱼子酱 | LuxurEat', 'description' => '奥西特拉鱼子酱的颗粒色泽从灰色延伸至金色，质地丝滑，风味优雅，并带有榛子与黄油气息。', 'lang' => 'zh', 'alternate' => 'en/blog/oscetra-caviar', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-oscetra-caviar', 'image' => 'media/academy/oscetra-caviar-cover.png', 'author' => 'LuxurEat'),
        'en/blog/oscetra-caviar' => array('title' => 'Oscetra Caviar | LuxurEat', 'description' => 'Oscetra caviar is distinguished by its eggs ranging in color from grey to golden, with a silky texture and an elegant flavor featuring notes of hazelnut and butter.', 'lang' => 'en', 'alternate' => 'blog/oscetra-caviar', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-oscetra-caviar', 'image' => 'media/academy/oscetra-caviar-cover.png', 'author' => 'LuxurEat'),
        'blog/sevruga-caviar' => array('title' => '闪光鲟鱼子酱 | LuxurEat', 'description' => '闪光鲟鱼子酱（Sevruga caviar）取自闪光鲟（stellate sturgeon，Acipenser stellatus），其鱼卵是主要鱼子酱品种中最小的，直径约2毫米，色泽均匀、质地紧实、风味浓郁。', 'lang' => 'zh', 'alternate' => 'en/blog/sevruga-caviar', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-sevruga-caviar', 'image' => 'media/academy/sevruga-caviar-cover-page-bg.png', 'author' => 'LuxurEat'),
        'en/blog/sevruga-caviar' => array('title' => 'Sevruga Caviar (Acipenser stellatus) | LuxurEat', 'description' => 'Sevruga sturgeon roe are the smallest among all caviar varieties, with a diameter of about 2 mm. They feature a uniform color, compact texture, and intense flavor.', 'lang' => 'en', 'alternate' => 'blog/sevruga-caviar', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-sevruga-caviar', 'image' => 'media/academy/sevruga-caviar-cover-page-bg.png', 'author' => 'LuxurEat'),
        'blog/white-sturgeon-caviar' => array('title' => '白鲟鱼子酱 | LuxurEat', 'description' => '白鲟原生于北美西海岸，其鱼子酱以较大颗粒、奶油般质地和细腻风味受到珍视。', 'lang' => 'zh', 'alternate' => 'en/blog/white-sturgeon-caviar', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-white-sturgeon-caviar', 'image' => 'media/academy/white-sturgeon-caviar-cover-page-bg.png', 'author' => 'LuxurEat'),
        'en/blog/white-sturgeon-caviar' => array('title' => 'White Sturgeon Caviar | LuxurEat', 'description' => 'White sturgeon caviar, native to the west coast of North America, is prized for its large eggs, creamy texture, and delicate flavor.', 'lang' => 'en', 'alternate' => 'blog/white-sturgeon-caviar', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-white-sturgeon-caviar', 'image' => 'media/academy/white-sturgeon-caviar-cover-page-bg.png', 'author' => 'LuxurEat'),
        'blog/history-of-caviar' => array('title' => '鱼子酱的历史 | LuxurEat', 'description' => '鱼子酱的历史可追溯至古代波斯与俄罗斯。“caviar”一词源自波斯语“khavyar”，意为“鱼卵”。', 'lang' => 'zh', 'alternate' => 'en/blog/history-of-caviar', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-history-of-caviar', 'image' => 'media/academy/history-of-caviar-cover.webp', 'author' => 'LuxurEat'),
        'en/blog/history-of-caviar' => array('title' => 'History of Caviar | LuxurEat', 'description' => 'The history of caviar traces back to ancient Persia and Russia. The word “caviar” comes from the Persian “khavyar”, meaning “egg.”', 'lang' => 'en', 'alternate' => 'blog/history-of-caviar', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-history-of-caviar', 'image' => 'media/academy/history-of-caviar-cover.webp', 'author' => 'LuxurEat'),
        'blog/main-types-of-caviar' => array('title' => '鱼子酱的主要种类 | LuxurEat', 'description' => '主要鱼子酱品种包括欧鳇、奥西特拉、贝氏鲟、卡露伽、闪光鲟与白鲟，它们各自拥有不同的产地与感官特点。', 'lang' => 'zh', 'alternate' => 'en/blog/main-types-of-caviar', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-main-types-of-caviar', 'image' => 'media/academy/main-types-of-caviar-cover.webp', 'author' => 'LuxurEat'),
        'en/blog/main-types-of-caviar' => array('title' => 'Main Types of Caviar | LuxurEat', 'description' => 'The main types of caviar include Beluga, Oscetra, Baerii, Kaluga, Sevruga, and White Sturgeon, each with distinct characteristics and origins.', 'lang' => 'en', 'alternate' => 'blog/main-types-of-caviar', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-main-types-of-caviar', 'image' => 'media/academy/main-types-of-caviar-cover.webp', 'author' => 'LuxurEat'),
        'blog/caviar-processing' => array('title' => '鱼子酱加工工艺 | LuxurEat', 'description' => '鱼子酱加工全程以手工完成，从鱼卵甄选、Malossol轻盐法，到装罐与熟成都需要精确控制。', 'lang' => 'zh', 'alternate' => 'en/blog/caviar-processing', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-caviar-processing', 'image' => 'media/academy/caviar-processing-cover.webp', 'author' => 'LuxurEat'),
        'en/blog/caviar-processing' => array('title' => 'Caviar Processing | LuxurEat', 'description' => 'Caviar processing is carried out by hand — from the selection of roe to the Malossol salting method, followed by packaging and maturation.', 'lang' => 'en', 'alternate' => 'blog/caviar-processing', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-caviar-processing', 'image' => 'media/academy/caviar-processing-cover.webp', 'author' => 'LuxurEat'),
        'blog/olive-oil-basics' => array('title' => '什么是特级初榨橄榄油？ | LuxurEat', 'description' => '从法定等级、机械加工、感官评价到日常使用，建立判断特级初榨橄榄油的完整基础。', 'lang' => 'zh', 'alternate' => 'en/blog/olive-oil-basics', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-olive-oil-basics', 'image' => 'media/academy/olive-cover-01.webp', 'author' => 'LuxurEat'),
        'blog/olive-regions' => array('title' => '从产区到风味：意大利橄榄油的区域差异 | LuxurEat', 'description' => '从气候、地形与本地品种出发，理解意大利橄榄油为何不存在一种统一的“标准味道”。', 'lang' => 'zh', 'alternate' => 'en/blog/olive-regions', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-olive-regions', 'image' => 'media/academy/olive-cover-02.webp', 'author' => 'LuxurEat'),
        'blog/olive-tasting' => array('title' => '如何品鉴、保存和使用橄榄油 | LuxurEat', 'description' => '用可重复的闻香、入口与记录方法品鉴橄榄油，并把保存和烹饪纳入同一套判断。', 'lang' => 'zh', 'alternate' => 'en/blog/olive-tasting', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-olive-tasting', 'image' => 'media/academy/olive-cover-03.webp', 'author' => 'LuxurEat'),
        'blog/gelato-vs-ice-cream' => array('title' => '意式手工冰淇淋与普通冰淇淋：从名字到口感的区别 | LuxurEat', 'description' => '从配方、空气、冻结、服务温度与门店文化，理解意式手工冰淇淋和普通冰淇淋的常见差异。', 'lang' => 'zh', 'alternate' => 'en/blog/gelato-vs-ice-cream', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-gelato-vs-ice-cream', 'image' => 'media/academy/gelato-cover-01.webp', 'author' => 'LuxurEat'),
        'blog/gelato-history' => array('title' => '意式手工冰淇淋：从城市传统到现代工艺 | LuxurEat', 'description' => '从意大利冷冻甜品传统、城市门店到现代设备，理解意式手工冰淇淋如何成为日常文化与专业工艺。', 'lang' => 'zh', 'alternate' => 'en/blog/gelato-history', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-gelato-history', 'image' => 'media/academy/gelato-cover-02.webp', 'author' => 'LuxurEat'),
        'blog/ugolini-gelato-mix' => array('title' => '新品：Luxureat（露意膳）意式手工冰淇淋粉末基底即将上线 | LuxurEat', 'description' => 'Luxureat（露意膳）全新意式手工冰淇淋粉末基底系列即将推出，面向家庭、店铺及食品业客户，提供更灵活、便捷的意式冰淇淋制作选择。具体口味、规格及上市信息，请以最终产品资料为准。', 'lang' => 'zh', 'alternate' => 'en/blog/ugolini-gelato-mix', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-ugolini-gelato-mix', 'image' => 'media/academy/gelato-cover-03.webp', 'author' => 'LuxurEat'),
        'en/blog/olive-oil-basics' => array('title' => 'What is extra virgin olive oil? | LuxurEat', 'description' => 'From legal grade, mechanical processing, sensory evaluation to daily use, establish a complete basis for judging extra virgin olive oil.', 'lang' => 'en', 'alternate' => 'blog/olive-oil-basics', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-olive-oil-basics', 'image' => 'media/academy/olive-cover-01.webp', 'author' => 'LuxurEat'),
        'en/blog/olive-regions' => array('title' => 'From Region to Flavour: Italy\'s Olive-Oil Landscapes | LuxurEat', 'description' => 'Starting from the climate, topography and local varieties, understand why there is no unified "standard taste" for Italian olive oil.', 'lang' => 'en', 'alternate' => 'blog/olive-regions', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-olive-regions', 'image' => 'media/academy/olive-cover-02.webp', 'author' => 'LuxurEat'),
        'en/blog/olive-tasting' => array('title' => 'How to Taste, Store and Use Olive Oil | LuxurEat', 'description' => 'Taste olive oil with repeatable methods of smelling, tasting and recording, and integrating preservation and cooking into the same set of judgments.', 'lang' => 'en', 'alternate' => 'blog/olive-tasting', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-olive-tasting', 'image' => 'media/academy/olive-cover-03.webp', 'author' => 'LuxurEat'),
        'en/blog/gelato-vs-ice-cream' => array('title' => 'Italian Gelato vs Ice Cream: From Definition to Texture | LuxurEat', 'description' => 'Understand the common differences between Italian gelato and regular ice cream from recipe, air, freezing, serving temperature and store culture.', 'lang' => 'en', 'alternate' => 'blog/gelato-vs-ice-cream', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-gelato-vs-ice-cream', 'image' => 'media/academy/gelato-cover-01.webp', 'author' => 'LuxurEat'),
        'en/blog/gelato-history' => array('title' => 'Italian Gelato: From Urban Tradition to Modern Craft | LuxurEat', 'description' => 'From Italian frozen dessert traditions to urban stores to modern equipment, understand how Italian gelato has become an everyday culture and a professional craft.', 'lang' => 'en', 'alternate' => 'blog/gelato-history', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-gelato-history', 'image' => 'media/academy/gelato-cover-02.webp', 'author' => 'LuxurEat'),
        'en/blog/ugolini-gelato-mix' => array('title' => 'Coming Soon: LuxurEat (露意膳) Italian Gelato Base Mix | LuxurEat', 'description' => 'LuxurEat (露意膳)\'s new Italian gelato powder base series will be launched soon, providing more flexible and convenient gelato making options for households, shops and food industry customers. For specific flavours, specifications and listing information, please refer to the final product information.', 'lang' => 'en', 'alternate' => 'blog/ugolini-gelato-mix', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-ugolini-gelato-mix', 'image' => 'media/academy/gelato-cover-03.webp', 'author' => 'LuxurEat'),
        'blog/italian-food-culture' => array('title' => '意大利美食，不止一种味道 | LuxurEat', 'description' => '从山地、平原、海岸与岛屿出发，理解意大利饮食为何始终与地域、季节、家庭和地方生产相连。', 'lang' => 'zh', 'alternate' => 'en/blog/italian-food-culture', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-italian-food-culture', 'image' => 'media/academy/culture-cover-01.webp', 'author' => 'LuxurEat'),
        'en/blog/italian-food-culture' => array('title' => 'Italian food is more than one flavour | LuxurEat', 'description' => 'A starting point for understanding Italy through climate, landscape, history and the family table.', 'lang' => 'en', 'alternate' => 'blog/italian-food-culture', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-italian-food-culture', 'image' => 'media/academy/culture-cover-01.webp', 'author' => 'LuxurEat'),
        'blog/italy-regions' => array('title' => '意大利二十个大区：一张餐桌地图 | LuxurEat', 'description' => '从阿尔卑斯山到地中海岛屿，用二十个大区建立餐桌坐标，而不是用简单的南北二分概括意大利。', 'lang' => 'zh', 'alternate' => 'en/blog/italy-regions', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-italy-regions', 'image' => 'media/academy/culture-cover-02.webp', 'author' => 'LuxurEat'),
        'en/blog/italy-regions' => array('title' => 'Italy\'s twenty regions: a map of the table | LuxurEat', 'description' => 'From Piedmont to Sicily, twenty regions carry distinct climates, ingredients, traditions and table languages.', 'lang' => 'en', 'alternate' => 'blog/italy-regions', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-italy-regions', 'image' => 'media/academy/culture-cover-02.webp', 'author' => 'LuxurEat'),
        'blog/regional-traditions' => array('title' => '地方风味：传统如何留在日常餐桌 | LuxurEat', 'description' => '从季节、保存、节庆和家庭实践出发，理解地方传统为何会变化，却仍能保持清晰的文化连续性。', 'lang' => 'zh', 'alternate' => 'en/blog/regional-traditions', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-regional-traditions', 'image' => 'media/academy/culture-cover-03.webp', 'author' => 'LuxurEat'),
        'en/blog/regional-traditions' => array('title' => 'Regional flavour: how tradition stays on the table | LuxurEat', 'description' => 'Italian food is not only a list of dishes; festivals, seasons and family habits shape how flavour is made and shared.', 'lang' => 'en', 'alternate' => 'blog/regional-traditions', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-regional-traditions', 'image' => 'media/academy/culture-cover-03.webp', 'author' => 'LuxurEat'),
        'blog/ingredients-territory' => array('title' => '从产地到餐桌：读懂一份意大利食材 | LuxurEat', 'description' => '用产地、品种、生产、标签、保存和使用六组信息，建立一套可核对的意大利食材阅读方法。', 'lang' => 'zh', 'alternate' => 'en/blog/ingredients-territory', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-ingredients-territory', 'image' => 'media/academy/culture-cover-04.webp', 'author' => 'LuxurEat'),
        'en/blog/ingredients-territory' => array('title' => 'From territory to table: reading an Italian ingredient | LuxurEat', 'description' => 'A useful ingredient profile connects origin, variety, processing, storage, flavour and use.', 'lang' => 'en', 'alternate' => 'blog/ingredients-territory', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-ingredients-territory', 'image' => 'media/academy/culture-cover-04.webp', 'author' => 'LuxurEat'),
        'blog/table-etiquette' => array('title' => '意大利餐桌礼仪：慢下来，分享风味 | LuxurEat', 'description' => '餐桌礼仪不是僵硬规则，而是通过节奏、份量、分享和交谈，让食物与共同用餐得到应有的注意。', 'lang' => 'zh', 'alternate' => 'en/blog/table-etiquette', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-table-etiquette', 'image' => 'media/academy/culture-cover-05.webp', 'author' => 'LuxurEat'),
        'en/blog/table-etiquette' => array('title' => 'Italian table culture: slow down and share flavour | LuxurEat', 'description' => 'Table etiquette is not about distance; it gives food, time and conversation the attention they deserve.', 'lang' => 'en', 'alternate' => 'blog/table-etiquette', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-table-etiquette', 'image' => 'media/academy/culture-cover-05.webp', 'author' => 'LuxurEat'),
        'blog/cooking-techniques' => array('title' => '意大利料理的基础技法 | LuxurEat', 'description' => '从火候、乳化、烘烤和静置理解基础技法：少依赖堆叠调味，多观察原料在温度与时间中的变化。', 'lang' => 'zh', 'alternate' => 'en/blog/cooking-techniques', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-cooking-techniques', 'image' => 'media/academy/culture-cover-06.webp', 'author' => 'LuxurEat'),
        'en/blog/cooking-techniques' => array('title' => 'Fundamental techniques of Italian cooking | LuxurEat', 'description' => 'Temperature, emulsion, reduction and resting determine whether an ingredient keeps a clear flavour.', 'lang' => 'en', 'alternate' => 'blog/cooking-techniques', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-cooking-techniques', 'image' => 'media/academy/culture-cover-06.webp', 'author' => 'LuxurEat'),
        'blog/pasta-academy' => array('title' => '意大利面：形状、酱汁与火候 | LuxurEat', 'description' => '从原料与形状出发，理解煮面水、酱汁浓度和锅中收尾如何共同决定一盘意大利面的完整度。', 'lang' => 'zh', 'alternate' => 'en/blog/pasta-academy', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-pasta-academy', 'image' => 'media/academy/culture-cover-07.webp', 'author' => 'LuxurEat'),
        'en/blog/pasta-academy' => array('title' => 'Pasta: shape, sauce and timing | LuxurEat', 'description' => 'Pasta is not one product; shape, dough, sauce and cooking method together define the final bite.', 'lang' => 'en', 'alternate' => 'blog/pasta-academy', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-pasta-academy', 'image' => 'media/academy/culture-cover-07.webp', 'author' => 'LuxurEat'),
        'blog/pairings-class' => array('title' => '风味搭配：从质地到味觉的平衡 | LuxurEat', 'description' => '真正出色的搭配，不在于堆叠昂贵食材，而在于让香气、质地、酸度、盐度与温度彼此协调，相互成就。', 'lang' => 'zh', 'alternate' => 'en/blog/pairings-class', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-pairings-class', 'image' => 'media/academy/culture-cover-08.webp', 'author' => 'LuxurEat'),
        'en/blog/pairings-class' => array('title' => 'Pairing: start with texture, then intensity | LuxurEat', 'description' => 'Good pairing is not stacking expensive ingredients; it balances aroma, texture, acidity, salt, sweetness and temperature.', 'lang' => 'en', 'alternate' => 'blog/pairings-class', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-pairings-class', 'image' => 'media/academy/culture-cover-08.webp', 'author' => 'LuxurEat'),
        'blog/olive-nutrition' => array('title' => '橄榄油的营养价值：从份量到饮食搭配 | LuxurEat', 'description' => '认识橄榄油中的脂肪类型与能量密度，把营养数字放回份量、替代关系和整体饮食。', 'lang' => 'zh', 'alternate' => 'en/blog/olive-nutrition', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-olive-nutrition', 'image' => 'media/academy/olive-cover-04.webp', 'author' => 'LuxurEat'),
        'en/blog/olive-nutrition' => array('title' => 'Olive-Oil Nutrition: From Portions to a Balanced Diet | LuxurEat', 'description' => 'Understand the fat types and energy density in olive oil, and put the nutritional numbers back into portion sizes, substitution relationships, and the overall diet.', 'lang' => 'en', 'alternate' => 'blog/olive-nutrition', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-olive-nutrition', 'image' => 'media/academy/olive-cover-04.webp', 'author' => 'LuxurEat'),
        'blog/olive-cultivars' => array('title' => '品种如何改变橄榄油的香气 | LuxurEat', 'description' => '从品种差异理解青草、番茄、果仁与辛香的来源，同时避免把品种名称当成固定风味公式。', 'lang' => 'zh', 'alternate' => 'en/blog/olive-cultivars', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-olive-cultivars', 'image' => 'media/academy/olive-cover-05.webp', 'author' => 'LuxurEat'),
        'en/blog/olive-cultivars' => array('title' => 'How Cultivars Shape Olive-Oil Aroma | LuxurEat', 'description' => 'Understand the origins of grass, tomatoes, nuts and spices from variety differences, and avoid using variety names as fixed flavour formulas.', 'lang' => 'en', 'alternate' => 'blog/olive-cultivars', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-olive-cultivars', 'image' => 'media/academy/olive-cover-05.webp', 'author' => 'LuxurEat'),
        'blog/olive-how-to-choose' => array('title' => '买橄榄油时，先看这些信息 | LuxurEat', 'description' => '把等级、产地、日期、包装与用途放进同一张检查清单，减少只看价格和营销词的误判。', 'lang' => 'zh', 'alternate' => 'en/blog/olive-how-to-choose', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-olive-how-to-choose', 'image' => 'media/academy/olive-cover-06.webp', 'author' => 'LuxurEat'),
        'en/blog/olive-how-to-choose' => array('title' => 'Choosing Olive Oil: What to Check First | LuxurEat', 'description' => 'Put grade, origin, date, packaging and use into the same checklist to reduce misjudgments based only on price and marketing words.', 'lang' => 'en', 'alternate' => 'blog/olive-how-to-choose', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-olive-how-to-choose', 'image' => 'media/academy/olive-cover-06.webp', 'author' => 'LuxurEat'),
        'blog/olive-storage' => array('title' => '让橄榄油保持风味：光、热与时间 | LuxurEat', 'description' => '理解光、热、氧与时间如何削弱橄榄油风味，并为家庭和餐饮场景建立可执行的保存方法。', 'lang' => 'zh', 'alternate' => 'en/blog/olive-storage', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-olive-storage', 'image' => 'media/academy/olive-cover-07.webp', 'author' => 'LuxurEat'),
        'en/blog/olive-storage' => array('title' => 'Keeping Olive Oil Fresh: Light, Heat and Time | LuxurEat', 'description' => 'Understand how light, heat, oxygen, and time weaken olive oil flavour and establish actionable preservation methods for home and restaurant settings.', 'lang' => 'en', 'alternate' => 'blog/olive-storage', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-olive-storage', 'image' => 'media/academy/olive-cover-07.webp', 'author' => 'LuxurEat'),
        'blog/olive-fasting' => array('title' => '空腹喝橄榄油：营养价值、正确方法与常见误区 | LuxurEat', 'description' => '从能量、耐受性与饮食结构解释空腹喝橄榄油，区分个人习惯、营养事实和未经证实的功效。', 'lang' => 'zh', 'alternate' => 'en/blog/olive-fasting', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-olive-fasting', 'image' => 'media/academy/olive-cover-08.webp', 'author' => 'LuxurEat'),
        'en/blog/olive-fasting' => array('title' => 'Olive Oil on an Empty Stomach: Facts and Myths | LuxurEat', 'description' => 'Explain drinking olive oil on an empty stomach from the perspective of energy, tolerance and dietary structure, distinguishing personal habits, nutritional facts and unproven effects.', 'lang' => 'en', 'alternate' => 'blog/olive-fasting', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-olive-fasting', 'image' => 'media/academy/olive-cover-08.webp', 'author' => 'LuxurEat'),
        'blog/olive-myths' => array('title' => '关于橄榄油，先放下这几种误区 | LuxurEat', 'description' => '澄清酸度、颜色、加热、苦辣和产地等常见误区，用可验证信息替代简单口号。', 'lang' => 'zh', 'alternate' => 'en/blog/olive-myths', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-olive-myths', 'image' => 'media/academy/olive-cover-09.webp', 'author' => 'LuxurEat'),
        'en/blog/olive-myths' => array('title' => 'Olive Oil: Six Myths to Leave Behind | LuxurEat', 'description' => 'Clarify common myths about acidity, colour, heating, bitterness and origin, and replace simple slogans with verifiable information.', 'lang' => 'en', 'alternate' => 'blog/olive-myths', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-olive-myths', 'image' => 'media/academy/olive-cover-09.webp', 'author' => 'LuxurEat'),
        'blog/olive-recipes-guide' => array('title' => '橄榄油进入日常：从面包到意面 | LuxurEat', 'description' => '从面包、沙拉、豆类到意面和烤制，理解橄榄油在调味、传热、乳化与完成菜中的不同角色。', 'lang' => 'zh', 'alternate' => 'en/blog/olive-recipes-guide', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-olive-recipes-guide', 'image' => 'media/academy/choose-use-store-evo.webp', 'author' => 'LuxurEat'),
        'en/blog/olive-recipes-guide' => array('title' => 'Olive Oil in Everyday Cooking: From Bread to Pasta | LuxurEat', 'description' => 'From breads, salads, and beans to pasta and grilling, understand the different roles olive oil plays in seasoning, transferring heat, emulsifying, and finishing dishes.', 'lang' => 'en', 'alternate' => 'blog/olive-recipes-guide', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-olive-recipes-guide', 'image' => 'media/academy/choose-use-store-evo.webp', 'author' => 'LuxurEat'),
        'blog/pizza-fundamentals' => array('title' => '一张意式披萨，从面团开始 | LuxurEat', 'description' => '从面粉、含水、发酵、整形到炉温，理解一张意式披萨如何获得轻盈饼边、柔韧中心与清晰配料。', 'lang' => 'zh', 'alternate' => 'en/blog/pizza-fundamentals', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-pizza-fundamentals', 'image' => 'media/academy/pizza-cover-01.webp', 'author' => 'LuxurEat'),
        'en/blog/pizza-fundamentals' => array('title' => 'Italian Pizza Begins with the Dough | LuxurEat', 'description' => 'From flour, water content, fermentation, shaping to oven temperature, understand how an Italian pizza obtains light edges, a flexible center and clear toppings.', 'lang' => 'en', 'alternate' => 'blog/pizza-fundamentals', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-pizza-fundamentals', 'image' => 'media/academy/pizza-cover-01.webp', 'author' => 'LuxurEat'),
        'blog/gelato-flavours' => array('title' => '经典口味：意式手工冰淇淋如何表达原料 | LuxurEat', 'description' => '从牛奶、香草、巧克力、咖啡、榛子、开心果和水果出发，理解不同原料如何改变甜度、质地与香气。', 'lang' => 'zh', 'alternate' => 'en/blog/gelato-flavours', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-gelato-flavours', 'image' => 'media/academy/gelato-cover-04.webp', 'author' => 'LuxurEat'),
        'en/blog/gelato-flavours' => array('title' => 'Classic Italian Gelato Flavours and Ingredients | LuxurEat', 'description' => 'Start with milk, vanilla, chocolate, coffee, hazelnuts, pistachios and fruits to understand how different ingredients change sweetness, texture and aroma.', 'lang' => 'en', 'alternate' => 'blog/gelato-flavours', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-gelato-flavours', 'image' => 'media/academy/gelato-cover-04.webp', 'author' => 'LuxurEat'),
        'blog/nutrition-labels' => array('title' => '读懂一张食品配料表 | LuxurEat', 'description' => '按食品名称、配料、营养、致敏物质、日期、储存与责任主体的顺序，读懂一张预包装食品标签。', 'lang' => 'zh', 'alternate' => 'en/blog/nutrition-labels', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-nutrition-labels', 'image' => 'media/academy/nutrition-cover-01.webp', 'author' => 'LuxurEat'),
        'en/blog/nutrition-labels' => array('title' => 'How to Read a Food Ingredient List | LuxurEat', 'description' => 'Read a prepackaged food label in the order of food name, ingredients, nutrition, allergens, date, storage and responsible party.', 'lang' => 'en', 'alternate' => 'blog/nutrition-labels', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-nutrition-labels', 'image' => 'media/academy/nutrition-cover-01.webp', 'author' => 'LuxurEat'),
        'blog/allergens-guide' => array('title' => '过敏原信息：按产品逐项确认 | LuxurEat', 'description' => '区分配方含有、交叉接触与个人风险，按产品和批次核对致敏物质，而不是用全系列口号代替标签。', 'lang' => 'zh', 'alternate' => 'en/blog/allergens-guide', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-allergens-guide', 'image' => 'media/academy/nutrition-cover-02.webp', 'author' => 'LuxurEat'),
        'en/blog/allergens-guide' => array('title' => 'Allergen Information: Verify Product by Product | LuxurEat', 'description' => 'Distinguish between formula content, cross-contact and individual risks, and check allergens by product and batch, rather than replacing labels with a full range of slogans.', 'lang' => 'en', 'alternate' => 'blog/allergens-guide', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-allergens-guide', 'image' => 'media/academy/nutrition-cover-02.webp', 'author' => 'LuxurEat'),
        'blog/clean-label' => array('title' => '无添加标签：先问清楚没有添加什么 | LuxurEat', 'description' => '“无添加”只有在对象、范围和证据明确时才有意义，它不自动等于更天然、更安全或营养更好。', 'lang' => 'zh', 'alternate' => 'en/blog/clean-label', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-clean-label', 'image' => 'media/academy/nutrition-cover-03.webp', 'author' => 'LuxurEat'),
        'en/blog/clean-label' => array('title' => 'No-Additives Claims: First Ask What Is Not Added | LuxurEat', 'description' => '“No-additives” only makes sense when the object, scope and evidence are clear; it does not automatically equate to more natural, safer or nutritionally better.', 'lang' => 'en', 'alternate' => 'blog/clean-label', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-clean-label', 'image' => 'media/academy/nutrition-cover-03.webp', 'author' => 'LuxurEat'),
        'blog/nutrition-myths' => array('title' => '营养信息：把事实、个人感受和宣传分开 | LuxurEat', 'description' => '用份量、证据等级、适用人群和整体饮食审视营养信息，避免把个人体验或营销语言当成普遍事实。', 'lang' => 'zh', 'alternate' => 'en/blog/nutrition-myths', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-nutrition-myths', 'image' => 'media/academy/nutrition-cover-04.webp', 'author' => 'LuxurEat'),
        'en/blog/nutrition-myths' => array('title' => 'Nutrition Facts, Myths and Marketing Claims | LuxurEat', 'description' => 'Review nutritional information in terms of portion size, level of evidence, intended populations and the overall diet, and avoid taking personal experience or marketing language as universal truth.', 'lang' => 'en', 'alternate' => 'blog/nutrition-myths', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-nutrition-myths', 'image' => 'media/academy/nutrition-cover-04.webp', 'author' => 'LuxurEat'),
        'en/blog/italian-gelato-vs-ice-cream' => array('title' => 'Italian Gelato vs Ice Cream: Key Differences | LuxurEat', 'description' => 'Gelato and ice cream belong to the same broad family of frozen desserts, but traditional Italian gelato is shaped by a different balance of air, fat, serving temperature and flavour. The result is not simply a different recipe, but a different way of experiencing a frozen dessert.', 'lang' => 'en', 'alternate' => 'blog/italian-gelato-vs-ice-cream', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-italian-gelato-vs-ice-cream', 'image' => 'media/academy/italian-gelato-vs-ice-cream.webp', 'author' => 'LuxurEat'),
        'en/blog/story-of-italian-gelato' => array('title' => 'The History of Italian Gelato | LuxurEat', 'description' => 'The history of gelato is not the story of a single invention. It is a gradual evolution in which older frozen preparations, Italian court culture, technical experimentation and artisan practice eventually came together in the modern gelateria.', 'lang' => 'en', 'alternate' => 'blog/story-of-italian-gelato', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-story-of-italian-gelato', 'image' => 'media/academy/story-of-italian-gelato.webp', 'author' => 'LuxurEat'),
        'en/blog/truffle-meets-dessert' => array('title' => 'Truffle Beyond Savoury Cuisine: When Truffle Meets Dessert | LuxurEat', 'description' => 'Truffle is usually associated with pasta, risotto, eggs and cheese. Yet truffle is above all an aromatic ingredient, and aroma can interact with sweetness, dairy, chocolate and other dessert elements in surprisingly coherent ways.', 'lang' => 'en', 'alternate' => 'blog/truffle-meets-dessert', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-truffle-meets-dessert', 'image' => 'media/academy/truffle-meets-dessert.webp', 'author' => 'LuxurEat'),
        'en/blog/evo-vs-common-cooking-oil' => array('title' => 'Extra Virgin Olive Oil vs Common Cooking Oil | LuxurEat', 'description' => '“Olive oil” is not one single product category. Extra Virgin Olive Oil (EVO) is defined by how it is obtained and by chemical and sensory criteria, while refined oils and olive-pomace oils are produced through different processes and have different characteristics.', 'lang' => 'en', 'alternate' => 'blog/evo-vs-common-cooking-oil', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-evo-vs-common-cooking-oil', 'image' => 'media/academy/evo-vs-common-cooking-oil.webp', 'author' => 'LuxurEat'),
        'en/blog/story-of-italian-evo' => array('title' => 'Italian Extra Virgin Olive Oil: History and Regional Craft | LuxurEat', 'description' => 'Olive oil predates modern Italy by centuries, but the Italian peninsula developed an unusually rich regional culture around olive growing, milling, cooking and tasting. Today’s EVO is the modern expression of that long agricultural and culinary history.', 'lang' => 'en', 'alternate' => 'blog/story-of-italian-evo', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-story-of-italian-evo', 'image' => 'media/academy/story-of-italian-evo.webp', 'author' => 'LuxurEat'),
        'en/blog/evo-chocolate-dessert' => array('title' => 'Extra Virgin Olive Oil with Chocolate and Desserts | LuxurEat', 'description' => 'Extra Virgin Olive Oil is usually introduced through savoury dishes, but its fruitiness, bitterness and aroma can also create sophisticated contrasts with chocolate, cake and gelato. The key is choosing the right oil and using it with restraint.', 'lang' => 'en', 'alternate' => 'blog/evo-chocolate-dessert', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-evo-chocolate-dessert', 'image' => 'media/academy/evo-chocolate-dessert.webp', 'author' => 'LuxurEat'),
        'en/blog/choose-use-store-evo' => array('title' => 'How to Choose, Use and Store Extra Virgin Olive Oil | LuxurEat', 'description' => 'Choosing a good EVO does not require professional tasting training. A few practical habits - reading the category correctly, checking origin information, protecting the oil from light and heat, and matching intensity to the dish - make a much bigger difference than judging the bottle by colour alone.', 'lang' => 'en', 'alternate' => 'blog/choose-use-store-evo', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-choose-use-store-evo', 'image' => 'media/academy/olive-cover-10.webp', 'author' => 'LuxurEat'),
        'en/blog/neapolitan-roman-pizza-styles' => array('title' => 'Neapolitan vs Roman Pizza: Italian Styles Explained | LuxurEat', 'description' => 'Outside Italy, pizza is often treated as one universal dish. Inside Italy, dough texture, baking method, shape and eating occasion can change dramatically from one city and style to another. Naples and Rome offer two of the clearest examples.', 'lang' => 'en', 'alternate' => 'blog/neapolitan-roman-pizza-styles', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-neapolitan-roman-pizza-styles', 'image' => 'media/academy/neapolitan-roman-pizza-styles.webp', 'author' => 'LuxurEat'),
        'en/blog/story-of-italian-pizza' => array('title' => 'The Story of Italian Pizza: From Naples to a Global Icon | LuxurEat', 'description' => 'Pizza became one of the world’s most recognisable foods, but its modern identity is rooted in Naples and in the everyday food culture of the eighteenth and nineteenth centuries. Its global success came later - through migration, adaptation and the international appeal of a simple, flexible format.', 'lang' => 'en', 'alternate' => 'blog/story-of-italian-pizza', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-story-of-italian-pizza', 'image' => 'media/academy/story-of-italian-pizza.webp', 'author' => 'LuxurEat'),
        'en/blog/modern-pinsa-romana' => array('title' => 'Beyond Classic Pizza: Discovering Modern Pinsa Romana | LuxurEat', 'description' => 'Pinsa Romana is best understood as a modern Roman baking innovation rather than an ancient recipe revived unchanged from antiquity. Its identity comes from a distinctive dough concept, an elongated shape and a texture that sits somewhere between familiar pizza expectations and contemporary bakery technique.', 'lang' => 'en', 'alternate' => 'blog/modern-pinsa-romana', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-modern-pinsa-romana', 'image' => 'media/academy/modern-pinsa-romana.webp', 'author' => 'LuxurEat'),
        'en/blog/truffle-gelato-at-home' => array('title' => 'How to Prepare Italian-Inspired Truffle Gelato at Home | LuxurEat', 'description' => 'Truffle Gelato is an unusual dessert, but the preparation experience does not need to be complicated. The LuxurEat (露意膳) concept uses a powdered mix to move the technically difficult part - formulation - away from the consumer and make the final dessert easier to prepare close to the moment it will be served.', 'lang' => 'en', 'alternate' => 'blog/truffle-gelato-at-home', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-truffle-gelato-at-home', 'image' => 'media/academy/truffle-gelato-at-home.webp', 'author' => 'LuxurEat'),
        'en/blog/pizza-pinsa-at-home' => array('title' => 'How to Make Italian-Style Pizza and Pinsa at Home | LuxurEat', 'description' => 'A domestic oven cannot reproduce every condition of a professional pizzeria, but home cooks can get much closer to Italian-style results by matching the dough, heat and toppings to the style they want to make.', 'lang' => 'en', 'alternate' => 'blog/pizza-pinsa-at-home', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-pizza-pinsa-at-home', 'image' => 'media/academy/pizza-pinsa-at-home.webp', 'author' => 'LuxurEat'),
        'en/blog/china-italian-gelato' => array('title' => 'Why China Is Discovering Italian Gelato | LuxurEat', 'description' => 'China already has a sophisticated frozen-dessert market. The opportunity for Italian gelato is therefore not to introduce the idea of ice cream from zero, but to explain why gelato can represent a different combination of craft, flavour, texture and Italian food culture.', 'lang' => 'en', 'alternate' => 'blog/china-italian-gelato', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-china-italian-gelato', 'image' => 'media/academy/china-italian-gelato.webp', 'author' => 'LuxurEat'),
        'en/blog/china-italian-evo' => array('title' => 'Why China Is Discovering Italian Extra Virgin Olive Oil | LuxurEat', 'description' => 'Olive oil is no longer presented in China only as an imported health-oriented product. As consumers become more familiar with international cooking, EVO has more room to be understood as a flavour ingredient with regional identity, culinary applications and measurable production standards.', 'lang' => 'en', 'alternate' => 'blog/china-italian-evo', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-china-italian-evo', 'image' => 'media/academy/china-italian-evo.webp', 'author' => 'LuxurEat'),
        'en/blog/china-pizza-pinsa' => array('title' => 'Italian Pizza and Pinsa: New Opportunities in China | LuxurEat', 'description' => 'Pizza is already widely known in China, which changes the challenge completely. The opportunity is not to introduce pizza itself, but to move the conversation from generic fast food toward regional styles, dough technique, ingredient quality and newer Italian formats such as Pinsa.', 'lang' => 'en', 'alternate' => 'blog/china-pizza-pinsa', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-china-pizza-pinsa', 'image' => 'media/academy/china-pizza-pinsa.webp', 'author' => 'LuxurEat'),
        'blog/italian-gelato-vs-ice-cream' => array('title' => '意式手工冰淇淋与普通冰淇淋：意大利传统究竟有何不同？ | LuxurEat', 'description' => '意式手工冰淇淋和普通冰淇淋都属于冷冻甜品，但传统意式手工冰淇淋在空气含量、脂肪比例、食用温度和风味表达之间形成了不同的平衡。因此，差别并不只是“配方不同”，而是带来了一种不同的冷冻甜品体验。', 'lang' => 'zh', 'alternate' => 'en/blog/italian-gelato-vs-ice-cream', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-italian-gelato-vs-ice-cream', 'image' => 'media/academy/italian-gelato-vs-ice-cream.webp', 'author' => 'LuxurEat'),
        'blog/story-of-italian-gelato' => array('title' => '意式手工冰淇淋的故事：从早期冷冻甜品到手工冰淇淋专卖店 | LuxurEat', 'description' => '意式手工冰淇淋的历史并不是某一次“发明”的故事，而是一段逐渐演变的过程：早期冷冻甜品、意大利宫廷文化、技术实验与手工艺传统，最终共同塑造了今天我们熟悉的手工冰淇淋专卖店。', 'lang' => 'zh', 'alternate' => 'en/blog/story-of-italian-gelato', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-story-of-italian-gelato', 'image' => 'media/academy/story-of-italian-gelato.webp', 'author' => 'LuxurEat'),
        'blog/truffle-meets-dessert' => array('title' => '松露不只属于咸味料理：当松露遇见甜点 | LuxurEat', 'description' => '提到松露，人们通常想到意面、烩饭、鸡蛋和奶酪。但松露首先是一种以香气见长的食材，而香气完全可以与甜味、乳制品、巧克力以及其他甜点元素形成出人意料却协调的组合。', 'lang' => 'zh', 'alternate' => 'en/blog/truffle-meets-dessert', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-truffle-meets-dessert', 'image' => 'media/academy/truffle-meets-dessert.webp', 'author' => 'LuxurEat'),
        'blog/evo-vs-common-cooking-oil' => array('title' => '意大利特级初榨橄榄油与普通食用油：特级初榨橄榄油到底有什么不同？ | LuxurEat', 'description' => '“橄榄油”并不是一个单一产品类别。特级初榨橄榄油（特级初榨橄榄油）由其取得方式以及化学和感官标准共同定义；精炼橄榄油和橄榄果渣油则采用不同工艺生产，因此也具有不同特征。', 'lang' => 'zh', 'alternate' => 'en/blog/evo-vs-common-cooking-oil', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-evo-vs-common-cooking-oil', 'image' => 'media/academy/evo-vs-common-cooking-oil.webp', 'author' => 'LuxurEat'),
        'blog/story-of-italian-evo' => array('title' => '意大利特级初榨橄榄油的故事：从地中海日常食材到地域手工传统 | LuxurEat', 'description' => '橄榄油的历史远早于现代意大利国家的形成，但意大利半岛围绕橄榄种植、压榨、烹饪与品鉴发展出了极其丰富的地域文化。今天的特级初榨橄榄油，正是这段漫长农业与饮食历史的现代延续。', 'lang' => 'zh', 'alternate' => 'en/blog/story-of-italian-evo', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-story-of-italian-evo', 'image' => 'media/academy/story-of-italian-evo.webp', 'author' => 'LuxurEat'),
        'blog/evo-chocolate-dessert' => array('title' => '特级初榨橄榄油不只拌沙拉：当特级初榨橄榄油遇见巧克力和甜点 | LuxurEat', 'description' => '特级初榨橄榄油通常通过咸味料理被认识，但它的果香、苦味和芳香同样可以与巧克力、蛋糕和意式手工冰淇淋形成细腻的对比。关键在于选择合适的油，并控制使用量。', 'lang' => 'zh', 'alternate' => 'en/blog/evo-chocolate-dessert', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-evo-chocolate-dessert', 'image' => 'media/academy/evo-chocolate-dessert.webp', 'author' => 'LuxurEat'),
        'blog/choose-use-store-evo' => array('title' => '在家如何选择、使用和保存意大利特级初榨橄榄油 | LuxurEat', 'description' => '挑选一瓶好的特级初榨橄榄油并不需要专业品油师训练。正确读懂产品类别、查看产地信息、避光避热保存，并根据菜肴选择合适的风味强度，这些实用习惯远比单纯看油的颜色更重要。', 'lang' => 'zh', 'alternate' => 'en/blog/choose-use-store-evo', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-choose-use-store-evo', 'image' => 'media/academy/olive-cover-10.webp', 'author' => 'LuxurEat'),
        'blog/neapolitan-roman-pizza-styles' => array('title' => '那不勒斯披萨与罗马披萨：为什么“意大利披萨”并不是一种东西 | LuxurEat', 'description' => '在意大利以外，披萨常被当成一种统一菜式。但在意大利，不同城市和不同风格之间，面团质地、烘烤方式、形状甚至食用场景都可能发生巨大变化。那不勒斯和罗马就是最清楚的两个例子。', 'lang' => 'zh', 'alternate' => 'en/blog/neapolitan-roman-pizza-styles', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-neapolitan-roman-pizza-styles', 'image' => 'media/academy/neapolitan-roman-pizza-styles.webp', 'author' => 'LuxurEat'),
        'blog/story-of-italian-pizza' => array('title' => '意大利披萨的故事：从那不勒斯走向世界 | LuxurEat', 'description' => '披萨如今是全球最容易识别的食物之一，但现代披萨的身份根植于那不勒斯，以及 18、19 世纪的城市日常饮食文化。它后来才通过移民、地方化改造和简洁灵活的形式，成为全球性食物。', 'lang' => 'zh', 'alternate' => 'en/blog/story-of-italian-pizza', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-story-of-italian-pizza', 'image' => 'media/academy/story-of-italian-pizza.webp', 'author' => 'LuxurEat'),
        'blog/modern-pinsa-romana' => array('title' => '经典披萨之外：认识现代罗马品萨 | LuxurEat', 'description' => '更准确的理解方式，是把罗马品萨看成一种现代罗马烘焙创新，而不是一份从古罗马时代原封不动流传下来的古老配方。它的身份来自独特的面团思路、细长形状，以及介于熟悉披萨印象与现代烘焙技术之间的质地。', 'lang' => 'zh', 'alternate' => 'en/blog/modern-pinsa-romana', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-modern-pinsa-romana', 'image' => 'media/academy/modern-pinsa-romana.webp', 'author' => 'LuxurEat'),
        'blog/truffle-gelato-at-home' => array('title' => '在家如何制作意大利风格松露意式手工冰淇淋 | LuxurEat', 'description' => '松露意式手工冰淇淋是一种不常见的甜品，但制作体验本身并不需要复杂。LuxurEat（露意膳） 的思路是用粉末基底把配方平衡这一技术难度从消费者端移走，让最终甜品能够更方便地在接近食用时间时完成。', 'lang' => 'zh', 'alternate' => 'en/blog/truffle-gelato-at-home', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-truffle-gelato-at-home', 'image' => 'media/academy/truffle-gelato-at-home.webp', 'author' => 'LuxurEat'),
        'blog/pizza-pinsa-at-home' => array('title' => '在家如何制作意大利风格披萨与品萨 | LuxurEat', 'description' => '家用烤箱无法复制专业披萨店的全部条件，但只要让面团、热量和配料与目标风格匹配，家庭用户仍然可以明显接近意大利风格的成品。', 'lang' => 'zh', 'alternate' => 'en/blog/pizza-pinsa-at-home', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-pizza-pinsa-at-home', 'image' => 'media/academy/pizza-pinsa-at-home.webp', 'author' => 'LuxurEat'),
        'blog/china-italian-gelato' => array('title' => '为什么中国正在重新认识意式手工冰淇淋 | LuxurEat', 'description' => '中国已经拥有成熟的冷冻甜品市场。因此，意式手工冰淇淋的机会并不是从零向消费者解释“什么是冰淇淋”，而是让人理解意式手工冰淇淋为什么能代表一种不同的工艺、风味、质地与意大利饮食文化组合。', 'lang' => 'zh', 'alternate' => 'en/blog/china-italian-gelato', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-china-italian-gelato', 'image' => 'media/academy/china-italian-gelato.webp', 'author' => 'LuxurEat'),
        'blog/china-italian-evo' => array('title' => '为什么中国正在重新认识意大利特级初榨橄榄油 | LuxurEat', 'description' => '在中国，橄榄油正在逐步摆脱“进口健康油”这一单一形象。随着消费者越来越熟悉国际烹饪，特级初榨橄榄油有更多机会被理解为一种具有地域身份、烹饪用途和明确生产标准的风味食材。', 'lang' => 'zh', 'alternate' => 'en/blog/china-italian-evo', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-china-italian-evo', 'image' => 'media/academy/china-italian-evo.webp', 'author' => 'LuxurEat'),
        'blog/china-pizza-pinsa' => array('title' => '为什么中国正在进一步理解意大利披萨——以及品萨如何创造新的入口 | LuxurEat', 'description' => '披萨在中国已经拥有很高认知度，因此挑战完全不同。机会不在于再次介绍“什么是披萨”，而在于把讨论从泛化的快餐概念，带向地域风格、面团技术、食材品质，以及品萨这类更新的意大利形式。', 'lang' => 'zh', 'alternate' => 'en/blog/china-pizza-pinsa', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-china-pizza-pinsa', 'image' => 'media/academy/china-pizza-pinsa.webp', 'author' => 'LuxurEat'),
        'blog/dictionary-spaghetti-history' => array('title' => '谁发明了意大利面？从西西里、那不勒斯到中国传说的意大利饮食史 | LuxurEat', 'description' => '从中世纪地中海的干制面食，到那不勒斯的日常餐桌，再到风靡世界：意大利面的起源，比任何传奇故事都更加精彩。', 'lang' => 'zh', 'alternate' => 'en/blog/dictionary-spaghetti-history', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-dictionary-spaghetti-history', 'image' => 'media/academy/spaghetti-history-cover.webp', 'author' => 'LuxurEat'),
        'en/blog/dictionary-spaghetti-history' => array('title' => 'Who Invented Spaghetti? Its Italian History | LuxurEat', 'description' => 'From the dried pasta of the medieval Mediterranean to the tables of Naples and its international success, the origins of spaghetti tell a story more fascinating than any legend.', 'lang' => 'en', 'alternate' => 'blog/dictionary-spaghetti-history', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-dictionary-spaghetti-history', 'image' => 'media/academy/spaghetti-history-cover.webp', 'author' => 'LuxurEat'),
        'blog/caviar-nutrition' => array('title' => '鱼子酱的营养成分 | LuxurEat', 'description' => '鱼子酱由鲟鱼卵制成。每一颗鱼子都含有蛋白质和脂质。不同鲟鱼品种的鱼子酱，在氨基酸和脂肪酸组成上各有特点。', 'lang' => 'zh', 'alternate' => 'en/blog/caviar-nutrition', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-caviar-nutrition', 'image' => 'media/academy/caviar-nutrition-cover.webp', 'author' => 'LuxurEat'),
        'blog/caviar-omega-3' => array('title' => '鱼子酱与 Omega‑3：一颗鱼子里有什么？ | LuxurEat', 'description' => '品尝鱼子酱时，我们最先感受到的是鱼子在舌尖轻轻破开的口感，随后是咸鲜与余味。这一颗小小的鱼子，也有值得了解的营养成分。', 'lang' => 'zh', 'alternate' => 'en/blog/caviar-omega-3', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-caviar-omega-3', 'image' => 'media/academy/caviar-omega-3-cover.webp', 'author' => 'LuxurEat'),
        'en/blog/caviar-nutrition' => array('title' => 'Nutritional Composition of Caviar | LuxurEat', 'description' => 'Caviar is made from sturgeon roe. Each egg contains proteins and lipids. Caviar from different sturgeon species has its own amino acid and fatty acid profile.', 'lang' => 'en', 'alternate' => 'blog/caviar-nutrition', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-caviar-nutrition', 'image' => 'media/academy/caviar-nutrition-cover.webp', 'author' => 'LuxurEat'),
        'en/blog/caviar-omega-3' => array('title' => 'Caviar and Omega-3: What Is Inside a Single Egg? | LuxurEat', 'description' => 'When tasting caviar, we first notice the gentle burst of each egg on the tongue, followed by its savoury flavour and lingering finish. That tiny egg also has a nutritional composition worth exploring.', 'lang' => 'en', 'alternate' => 'blog/caviar-omega-3', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-caviar-omega-3', 'image' => 'media/academy/caviar-omega-3-cover.webp', 'author' => 'LuxurEat'),
        'blog/truffle-what-is-truffle' => array('title' => '什么是松露？为什么它会生长在地下？ | LuxurEat', 'description' => '提到松露，很多人首先想到的是“昂贵”“稀有”或“高级餐厅”。但如果真正想理解这种食材，最好的起点并不是价格，而是先弄清楚一件事：松露究竟是什么？松露是一类在地下形成子实体的真菌。与我们平时在地面上看到的蘑菇不同，成熟松露隐藏在土壤之中，因此仅靠肉眼很难发现。', 'lang' => 'zh', 'alternate' => 'en/blog/truffle-what-is-truffle', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-truffle-what-is-truffle', 'image' => 'media/academy/truffle-what-is-truffle.webp', 'author' => 'LuxurEat'),
        'blog/truffle-truffle-types' => array('title' => '白松露、黑松露、夏季松露：它们到底有什么区别？ | LuxurEat', 'description' => '第一次接触松露时，最容易产生的误解之一就是：“松露不都是一样的吗，只是颜色不同？”实际上，白松露、珍贵黑松露、夏季黑松露等属于不同种类，它们的成熟时期、香气特点、市场定位和料理方法都存在差异。', 'lang' => 'zh', 'alternate' => 'en/blog/truffle-truffle-types', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-truffle-truffle-types', 'image' => 'media/academy/truffle-truffle-types.webp', 'author' => 'LuxurEat'),
        'blog/truffle-italian-truffle-map' => array('title' => '意大利松露地图：主要产地不只有阿尔巴 | LuxurEat', 'description' => '说到意大利松露，很多人首先想到的是阿尔巴。这并不奇怪。皮埃蒙特的白松露文化拥有极高的国际知名度，阿尔巴也长期成为意大利白松露最具象征性的名字之一。但如果把“意大利松露”等同于“阿尔巴松露”，就会错过意大利松露文化真正有趣的部分：它从来不是单一产区的故事。', 'lang' => 'zh', 'alternate' => 'en/blog/truffle-italian-truffle-map', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-truffle-italian-truffle-map', 'image' => 'media/academy/truffle-italian-truffle-map.webp', 'author' => 'LuxurEat'),
        'blog/truffle-truffle-aroma-pairing' => array('title' => '为什么松露只需要一点？理解松露的香气与风味搭配 | LuxurEat', 'description' => '很多人在第一次购买松露产品时都会有一种很自然的想法：既然松露这么珍贵，是不是放得越多越好？答案并不是这样。', 'lang' => 'zh', 'alternate' => 'en/blog/truffle-truffle-aroma-pairing', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-truffle-truffle-aroma-pairing', 'image' => 'media/academy/truffle-truffle-aroma-pairing.jpg', 'author' => 'LuxurEat'),
        'blog/truffle-buying-truffle-products' => array('title' => '新鲜松露、松露酱、松露调味油：购买松露产品时到底应该看什么？ | LuxurEat', 'description' => '松露产品的世界远比“新鲜松露”复杂。走进一家意大利食品店，可以看到新鲜松露、松露酱、奶油类松露酱、松露调味油、松露盐、松露蜂蜜以及各种含松露的加工食品。它们都可以与松露有关，但它们显然不是同一种产品。', 'lang' => 'zh', 'alternate' => 'en/blog/truffle-buying-truffle-products', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-truffle-buying-truffle-products', 'image' => 'media/academy/truffle-buying-truffle-products.webp', 'author' => 'LuxurEat'),
        'en/blog/truffle-what-is-truffle' => array('title' => 'What Is a Truffle, and Why Does It Grow Underground? | LuxurEat', 'description' => 'When people first hear the word truffle, they often think of rarity, high prices, or fine dining. But the best way to understand this ingredient is not to begin with its price.', 'lang' => 'en', 'alternate' => 'blog/truffle-what-is-truffle', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-truffle-what-is-truffle', 'image' => 'media/academy/truffle-what-is-truffle.webp', 'author' => 'LuxurEat'),
        'en/blog/truffle-truffle-types' => array('title' => 'White, Black and Summer Truffles: Key Differences | LuxurEat', 'description' => 'One of the most common misunderstandings among people discovering truffles for the first time is simple: Aren’t all truffles basically the same, apart from the colour?', 'lang' => 'en', 'alternate' => 'blog/truffle-truffle-types', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-truffle-truffle-types', 'image' => 'media/academy/truffle-truffle-types.webp', 'author' => 'LuxurEat'),
        'en/blog/truffle-italian-truffle-map' => array('title' => 'Italian Truffle Regions: Beyond Alba | LuxurEat', 'description' => 'Ask someone to name an Italian truffle destination and one answer appears more frequently than almost any other: Alba. The association is understandable.', 'lang' => 'en', 'alternate' => 'blog/truffle-italian-truffle-map', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-truffle-italian-truffle-map', 'image' => 'media/academy/truffle-italian-truffle-map.webp', 'author' => 'LuxurEat'),
        'en/blog/truffle-truffle-aroma-pairing' => array('title' => 'Truffle Aroma, Portions and Food Pairings | LuxurEat', 'description' => 'When people buy truffle or truffle products for the first time, a very natural question often appears: If truffle is so precious, shouldn\'t we use more of it?', 'lang' => 'en', 'alternate' => 'blog/truffle-truffle-aroma-pairing', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-truffle-truffle-aroma-pairing', 'image' => 'media/academy/truffle-truffle-aroma-pairing.jpg', 'author' => 'LuxurEat'),
        'en/blog/truffle-buying-truffle-products' => array('title' => 'Buying Fresh Truffles, Truffle Sauce and Flavoured Oil | LuxurEat', 'description' => 'The world of truffle products is much broader than fresh truffle. An Italian food shop may offer fresh truffle, truffle sauces, creamy truffle spreads, truffle-flavoured oils, truffle salt, truffle honey, cheeses, condiments, and many other processed products.', 'lang' => 'en', 'alternate' => 'blog/truffle-buying-truffle-products', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-truffle-buying-truffle-products', 'image' => 'media/academy/truffle-buying-truffle-products.webp', 'author' => 'LuxurEat'),
        'blog/dictionary-italian-menu' => array('title' => '看懂意大利菜单：从前菜到甜点，常见菜单词是什么意思？ | LuxurEat', 'description' => '第一次打开意大利餐厅菜单时，即使认识“披萨”和“意面”，很多人仍然会被菜单结构弄得有些困惑。为什么“第一道菜”里没有前菜？为什么意面属于“第一道”，肉和鱼却属于“第二道”？', 'lang' => 'zh', 'alternate' => 'en/blog/dictionary-italian-menu', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-dictionary-italian-menu', 'image' => 'media/academy/dictionary-italian-menu.webp', 'author' => 'LuxurEat'),
        'blog/dictionary-pasta-risotto' => array('title' => '意面与烩饭词典：这些意大利词到底是在说形状、酱汁还是做法？ | LuxurEat', 'description' => '意大利意面的名字非常多。对于第一次接触的人来说，它们很容易全部变成一个模糊概念：反正都是意面。', 'lang' => 'zh', 'alternate' => 'en/blog/dictionary-pasta-risotto', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-dictionary-pasta-risotto', 'image' => 'media/academy/dictionary-pasta-risotto.webp', 'author' => 'LuxurEat'),
        'blog/dictionary-cheese-cured-meat' => array('title' => '奶酪与意大利腌肉词典：帕尔马干酪、莫扎里拉和火腿到底有什么区别？ | LuxurEat', 'description' => '意大利奶酪和腌肉拥有大量地方名称。这些名字并不只是“不同品牌”。很多时候，它们分别代表不同原料、生产方式、成熟时间和地域传统。', 'lang' => 'zh', 'alternate' => 'en/blog/dictionary-cheese-cured-meat', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-dictionary-cheese-cured-meat', 'image' => 'media/academy/dictionary-cheese-cured-meat.webp', 'author' => 'LuxurEat'),
        'blog/dictionary-cooking-methods' => array('title' => '意大利烹饪方法词典：煎、烤、炖、焗在意大利菜单上怎么说？ | LuxurEat', 'description' => '看懂一道菜，不只是看懂食材。菜单上的烹饪方法同样会直接告诉我们一道菜大概是什么口感。', 'lang' => 'zh', 'alternate' => 'en/blog/dictionary-cooking-methods', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-dictionary-cooking-methods', 'image' => 'media/academy/dictionary-cooking-methods.webp', 'author' => 'LuxurEat'),
        'blog/dictionary-food-labels' => array('title' => '意大利食品标签词典：原产地保护、有机、特级初榨到底代表什么？ | LuxurEat', 'description' => '意大利食品包装上经常出现很多看起来很“高级”的词。但真正重要的不是这些词看起来有多专业，而是理解：哪些属于正式食品分类或认证，哪些只是普通营销表达。', 'lang' => 'zh', 'alternate' => 'en/blog/dictionary-food-labels', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-dictionary-food-labels', 'image' => 'media/academy/dictionary-food-labels.webp', 'author' => 'LuxurEat'),
        'en/blog/dictionary-italian-menu' => array('title' => 'Understanding an Italian Menu: From Antipasto to Dolce | LuxurEat', 'description' => 'Opening an Italian restaurant menu for the first time can be confusing even if words such as pizza and pasta are already familiar. Why does the “first course” come after the starter?', 'lang' => 'en', 'alternate' => 'blog/dictionary-italian-menu', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-dictionary-italian-menu', 'image' => 'media/academy/dictionary-italian-menu.webp', 'author' => 'LuxurEat'),
        'en/blog/dictionary-pasta-risotto' => array('title' => 'Pasta and Risotto: Shapes, Sauces and Cooking Methods | LuxurEat', 'description' => 'Italy has an enormous variety of pasta names. For someone discovering Italian cuisine for the first time, they can easily become one vague category: pasta is pasta.', 'lang' => 'en', 'alternate' => 'blog/dictionary-pasta-risotto', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-dictionary-pasta-risotto', 'image' => 'media/academy/dictionary-pasta-risotto.webp', 'author' => 'LuxurEat'),
        'en/blog/dictionary-cheese-cured-meat' => array('title' => 'Italian Cheese and Cured Meat Dictionary | LuxurEat', 'description' => 'Italian cheeses and cured meats carry many regional names. These names are not simply brands. They can describe different ingredients, production methods, ageing periods, and territories.', 'lang' => 'en', 'alternate' => 'blog/dictionary-cheese-cured-meat', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-dictionary-cheese-cured-meat', 'image' => 'media/academy/dictionary-cheese-cured-meat.webp', 'author' => 'LuxurEat'),
        'en/blog/dictionary-cooking-methods' => array('title' => 'Italian Cooking Method Dictionary | LuxurEat', 'description' => 'Understanding ingredients is only one part of reading an Italian menu. Cooking terminology can immediately tell us what texture and preparation style to expect.', 'lang' => 'en', 'alternate' => 'blog/dictionary-cooking-methods', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-dictionary-cooking-methods', 'image' => 'media/academy/dictionary-cooking-methods.webp', 'author' => 'LuxurEat'),
        'en/blog/dictionary-food-labels' => array('title' => 'Italian Food Labels: PDO, PGI, Organic and Extra Virgin | LuxurEat', 'description' => 'Italian food packaging often contains terms and symbols that can appear highly technical. The important question is not how premium they look. It is what they actually mean.', 'lang' => 'en', 'alternate' => 'blog/dictionary-food-labels', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-dictionary-food-labels', 'image' => 'media/academy/dictionary-food-labels.webp', 'author' => 'LuxurEat'),
        'blog/producers-truffle-hunters' => array('title' => '森林里的大师：意大利松露采集者如何读懂地下世界？ | LuxurEat', 'description' => '松露抵达餐桌之前，并不存在整齐排列的果园，也没有一条能够准确预测每一颗松露位置的生产线。真正的故事往往从森林开始。意大利传统松露采集者被称为 tartufai。他们的工作不是简单地“找到昂贵食材”，而是理解树木、土壤、湿度、季节和动物之间复杂的关系。', 'lang' => 'zh', 'alternate' => 'en/blog/producers-truffle-hunters', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-producers-truffle-hunters', 'image' => 'media/academy/producers-truffle-hunters.jpg', 'author' => 'LuxurEat'),
        'blog/producers-parmigiano-cheesemakers' => array('title' => '奶酪工坊的清晨：帕尔马干酪制酪师与艾米利亚的土地 | LuxurEat', 'description' => '制作帕尔马干酪的工作，很早就开始了。在传统奶酪工坊里，制酪师面对的不是一条完全自动化的配方，而是每天都会略有变化的牛奶、温度、时间和凝乳状态。这种职业在意大利被称为 casaro——制酪师。', 'lang' => 'zh', 'alternate' => 'en/blog/producers-parmigiano-cheesemakers', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-producers-parmigiano-cheesemakers', 'image' => 'media/academy/producers-parmigiano-cheesemakers.webp', 'author' => 'LuxurEat'),
        'blog/producers-modena-acetaia' => array('title' => '屋顶下的时间：摩德纳传统香醋与一座家庭醋坊 | LuxurEat', 'description' => '有些意大利食品靠火候完成。有些靠发酵。而摩德纳传统香醋最重要的原料之一，是时间。', 'lang' => 'zh', 'alternate' => 'en/blog/producers-modena-acetaia', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-producers-modena-acetaia', 'image' => 'media/academy/producers-modena-acetaia.webp', 'author' => 'LuxurEat'),
        'blog/producers-neapolitan-pizzaiuolo' => array('title' => '那不勒斯披萨师：为什么做披萨也可以是一门文化遗产？ | LuxurEat', 'description' => '在全世界，披萨已经变得极其普遍。但在那不勒斯，“披萨师”并不仅仅意味着一个负责把面团送进烤炉的人。真正的传统职业叫做：pizzaiuolo。', 'lang' => 'zh', 'alternate' => 'en/blog/producers-neapolitan-pizzaiuolo', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-producers-neapolitan-pizzaiuolo', 'image' => 'media/academy/producers-neapolitan-pizzaiuolo.webp', 'author' => 'LuxurEat'),
        'blog/producers-modern-gelatiere' => array('title' => '意式冰淇淋师：从经验手艺到现代配方技术 | LuxurEat', 'description' => '站在意式冰淇淋柜台前，我们看到的是一排颜色、口味和柔软质地。但柜台后面的工作远比“把牛奶和糖冻起来”复杂。制作意式手工冰淇淋的专业人员被称为 gelatiere。', 'lang' => 'zh', 'alternate' => 'en/blog/producers-modern-gelatiere', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-producers-modern-gelatiere', 'image' => 'media/academy/producers-modern-gelatiere.webp', 'author' => 'LuxurEat'),
        'en/blog/producers-truffle-hunters' => array('title' => 'Italian Truffle Hunters: Masters of the Forest | LuxurEat', 'description' => 'Before a truffle reaches the table, there is no perfectly organised orchard and no production line capable of predicting the exact position of every truffle.', 'lang' => 'en', 'alternate' => 'blog/producers-truffle-hunters', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-producers-truffle-hunters', 'image' => 'media/academy/producers-truffle-hunters.jpg', 'author' => 'LuxurEat'),
        'en/blog/producers-parmigiano-cheesemakers' => array('title' => 'Parmigiano Reggiano: Cheesemakers and the Land of Emilia | LuxurEat', 'description' => 'Parmigiano Reggiano production begins early in the day. Inside a traditional dairy, the cheesemaker is not simply following an entirely automated formula.', 'lang' => 'en', 'alternate' => 'blog/producers-parmigiano-cheesemakers', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-producers-parmigiano-cheesemakers', 'image' => 'media/academy/producers-parmigiano-cheesemakers.webp', 'author' => 'LuxurEat'),
        'en/blog/producers-modena-acetaia' => array('title' => 'Traditional Balsamic Vinegar and the Acetaia of Modena | LuxurEat', 'description' => 'Some Italian foods depend primarily on heat. Others depend on fermentation. For Traditional Balsamic Vinegar of Modena, one of the most important ingredients is simply: time.', 'lang' => 'en', 'alternate' => 'blog/producers-modena-acetaia', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-producers-modena-acetaia', 'image' => 'media/academy/producers-modena-acetaia.webp', 'author' => 'LuxurEat'),
        'en/blog/producers-neapolitan-pizzaiuolo' => array('title' => 'Neapolitan Pizza Makers and Their Cultural Heritage | LuxurEat', 'description' => 'Pizza has become one of the world\'s most common foods. In Naples, however, a pizzaiuolo is more than someone whose job is to place dough in an oven. In 2017, the Art of the Neapolitan Pizzaiuolo was inscribed on UNESCO\'s Representative List of the Intangible Cultural Heritage of Humanity.', 'lang' => 'en', 'alternate' => 'blog/producers-neapolitan-pizzaiuolo', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-producers-neapolitan-pizzaiuolo', 'image' => 'media/academy/producers-neapolitan-pizzaiuolo.webp', 'author' => 'LuxurEat'),
        'en/blog/producers-modern-gelatiere' => array('title' => 'The Gelatiere: Artisan Craft and Modern Techniques | LuxurEat', 'description' => 'At a Gelateria, customers see colour, flavour, and smooth texture. Behind the counter, the work is far more complex than simply freezing milk and sugar.', 'lang' => 'en', 'alternate' => 'blog/producers-modern-gelatiere', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-producers-modern-gelatiere', 'image' => 'media/academy/producers-modern-gelatiere.webp', 'author' => 'LuxurEat'),
        'blog/luxureat-seafood-tartare-professional-table' => array('title' => 'LuxurEat（露意膳）海鲜塔塔：从原料选择到专业餐桌 | LuxurEat', 'description' => '以鲜虾、金枪鱼、海螯虾等食材为起点，认识 LuxurEat（露意膳）的海鲜塔塔系列，探索适合餐厅前菜、品鉴菜单与小份餐桌呈现的风味思路。', 'lang' => 'zh', 'alternate' => 'en/blog/luxureat-seafood-tartare-professional-table', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-luxureat-seafood-tartare-professional-table', 'image' => 'media/academy/tartare/seafood-tartare-cover.webp', 'author' => 'LuxurEat'),
        'en/blog/luxureat-seafood-tartare-professional-table' => array('title' => 'LuxurEat Seafood Tartare for Professional Tables | LuxurEat', 'description' => 'Discover the LuxurEat fish tartare range and ideas for restaurant starters, tasting menus and small-format presentation.', 'lang' => 'en', 'alternate' => 'blog/luxureat-seafood-tartare-professional-table', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-luxureat-seafood-tartare-professional-table', 'image' => 'media/academy/tartare/seafood-tartare-cover.webp', 'author' => 'LuxurEat'),
        'blog/ugolini-luxureat-tartare-presentation' => array('title' => 'Ugolini Group 与 LuxurEat（露意膳）：鱼肉和肉类塔塔的呈现思路 | LuxurEat', 'description' => '从风味搭配到小份装呈，围绕鱼肉与肉类塔塔，探索专业餐桌上的份量、器皿与食材组合。', 'lang' => 'zh', 'alternate' => 'en/blog/ugolini-luxureat-tartare-presentation', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'zh-academy-ugolini-luxureat-tartare-presentation', 'image' => 'media/academy/tartare/meat-tartare-cover.webp', 'author' => 'LuxurEat'),
        'en/blog/ugolini-luxureat-tartare-presentation' => array('title' => 'Ugolini Group & LuxurEat: Fish and Meat Tartare | LuxurEat', 'description' => 'Explore portion size, serving vessels and flavour combinations for professional fish and meat tartare dishes.', 'lang' => 'en', 'alternate' => 'blog/ugolini-luxureat-tartare-presentation', 'indexable' => true, 'type' => 'Article', 'cms_kind' => 'blog', 'cms_source' => 'en-academy-ugolini-luxureat-tartare-presentation', 'image' => 'media/academy/tartare/meat-tartare-cover.webp', 'author' => 'LuxurEat'),
        'product/beluga' => array('title' => '鳇鱼鱼子酱 | LuxurEat', 'description' => '意大利养殖鳇鱼（Huso huso）鱼子酱，鱼卵硕大细腻，珍珠灰色至近黑色，带大理石纹理光泽。', 'lang' => 'zh', 'alternate' => 'en/product/beluga', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'beluga', 'image' => 'media/products/caviar/beluga-cover.webp', 'sku' => 'beluga', 'brand' => 'LuxurEat', 'category' => '鱼子酱'),
        'en/product/beluga' => array('title' => 'Beluga (Huso huso) | LuxurEat', 'description' => 'Beluga caviar (Huso huso) from Italian farms features large, delicate eggs in pearly grey shades, from light grey to almost black, with marbled reflections.', 'lang' => 'en', 'alternate' => 'product/beluga', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'beluga', 'image' => 'media/products/caviar/beluga-cover.webp', 'sku' => 'beluga', 'brand' => 'LuxurEat', 'category' => 'Caviar'),
        'product/amur' => array('title' => '阿穆尔鱼子酱 | LuxurEat', 'description' => '阿穆尔鱼子酱来自卡露伽鲟与阿穆尔鲟杂交品种（Huso dauricus × Acipenser schrenkii），选自水产养殖至少 12 年的成熟鲟鱼，是珍贵的高品质鱼子酱。', 'lang' => 'zh', 'alternate' => 'en/product/amur', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'amur', 'image' => 'media/products/caviar/amur-cover.webp', 'sku' => 'amur', 'brand' => 'LuxurEat', 'category' => '鱼子酱'),
        'en/product/amur' => array('title' => 'Amur | LuxurEat', 'description' => 'Amur caviar comes from aquaculture-farmed Kaluga × Amur hybrid sturgeon (Huso dauricus × Acipenser schrenkii), selected from mature fish aged at least 12 years. It is a rare, prestigious and highly prized variety.', 'lang' => 'en', 'alternate' => 'product/amur', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'amur', 'image' => 'media/products/caviar/amur-cover.webp', 'sku' => 'amur', 'brand' => 'LuxurEat', 'category' => 'Caviar'),
        'product/royal-baerii' => array('title' => '皇家西伯利亚鲟鱼子酱 | LuxurEat', 'description' => '皇家西伯利亚鲟鱼子酱来自西伯利亚鲟（Acipenser baerii），采用受控水产养殖，选自 7 年以上成熟鲟鱼。西伯利亚鲟属于体型较小的鲟鱼品种，通常体重不超过 10 公斤。', 'lang' => 'zh', 'alternate' => 'en/product/royal-baerii', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'royal-baerii', 'image' => 'media/products/caviar/royal-baerii-cover.webp', 'sku' => 'royal-baerii', 'brand' => 'LuxurEat', 'category' => '鱼子酱'),
        'en/product/royal-baerii' => array('title' => 'Royal Baerii | LuxurEat', 'description' => 'Royal Baerii caviar comes from Siberian sturgeon (Acipenser baerii) raised in controlled aquaculture and harvested after more than 7 years of maturation. This is one of the smaller sturgeon species, generally weighing no more than 10 kg.', 'lang' => 'en', 'alternate' => 'product/royal-baerii', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'royal-baerii', 'image' => 'media/products/caviar/royal-baerii-cover.webp', 'sku' => 'royal-baerii', 'brand' => 'LuxurEat', 'category' => 'Caviar'),
        'product/russian-oscetra' => array('title' => '俄罗斯奥西特拉鱼子酱 | LuxurEat', 'description' => '俄罗斯奥西特拉鱼子酱来自俄罗斯鲟（Acipenser gueldenstaedtii）。这一珍贵品种原生于里海与黑海，约经 10 年成熟后采卵，形成优雅而持久的风味。', 'lang' => 'zh', 'alternate' => 'en/product/russian-oscetra', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'russian-oscetra', 'image' => 'media/products/caviar/russian-oscetra-cover.webp', 'sku' => 'russian-oscetra', 'brand' => 'LuxurEat', 'category' => '鱼子酱'),
        'en/product/russian-oscetra' => array('title' => 'Russian Oscetra | LuxurEat', 'description' => 'Russian Oscetra caviar comes from Russian sturgeon (Acipenser gueldenstaedtii), a prized species native to the Caspian and Black Seas. Harvested after about 10 years of maturation, it develops a rich, elegant and persistent flavour.', 'lang' => 'en', 'alternate' => 'product/russian-oscetra', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'russian-oscetra', 'image' => 'media/products/caviar/russian-oscetra-cover.webp', 'sku' => 'russian-oscetra', 'brand' => 'LuxurEat', 'category' => 'Caviar'),
        'product/royal-kaluga' => array('title' => '皇家卡露伽鱼子酱 | LuxurEat', 'description' => '皇家卡露伽鱼子酱来自水产养殖的卡露伽鲟与阿穆尔鲟杂交品种（Huso dauricus × Acipenser schrenkii），选自养殖至少 12 年的成熟鲟鱼。', 'lang' => 'zh', 'alternate' => 'en/product/royal-kaluga', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'royal-kaluga', 'image' => 'media/products/caviar/royal-kaluga-cover.webp', 'sku' => 'royal-kaluga', 'brand' => 'LuxurEat', 'category' => '鱼子酱'),
        'en/product/royal-kaluga' => array('title' => 'Royal Kaluga | LuxurEat', 'description' => 'Royal Kaluga caviar comes from aquaculture-farmed Kaluga × Amur hybrid sturgeon (Huso dauricus × Acipenser schrenkii), harvested from mature fish aged at least 12 years.', 'lang' => 'en', 'alternate' => 'product/royal-kaluga', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'royal-kaluga', 'image' => 'media/products/caviar/royal-kaluga-cover.webp', 'sku' => 'royal-kaluga', 'brand' => 'LuxurEat', 'category' => 'Caviar'),
        'product/royal-oscetra' => array('title' => '皇家奥西特拉鱼子酱 | LuxurEat', 'description' => '皇家奥西特拉鱼子酱选自至少 12 年的成熟鲟鱼，是精致的鱼子酱品种。鱼卵质地柔软，如丝般细滑，入口轻柔。', 'lang' => 'zh', 'alternate' => 'en/product/royal-oscetra', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'royal-oscetra', 'image' => 'media/products/caviar/royal-oscetra-cover.webp', 'sku' => 'royal-oscetra', 'brand' => 'LuxurEat', 'category' => '鱼子酱'),
        'en/product/royal-oscetra' => array('title' => 'Royal Oscetra | LuxurEat', 'description' => 'Royal Oscetra caviar is a refined variety harvested from mature sturgeon aged at least 12 years. Its eggs are soft and velvety, melting delicately in the mouth.', 'lang' => 'en', 'alternate' => 'product/royal-oscetra', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'royal-oscetra', 'image' => 'media/products/caviar/royal-oscetra-cover.webp', 'sku' => 'royal-oscetra', 'brand' => 'LuxurEat', 'category' => 'Caviar'),
        'product/white-truffle-oil-60ml' => array('title' => '白松露风味油 · 60 ml | LuxurEat', 'description' => '以橄榄油和食用香料调制的白松露风味油，适合为意面、烩饭、蛋料理与冷盘增添松露香气。 产品规格为 60 ml。', 'lang' => 'zh', 'alternate' => 'en/product/white-truffle-oil-60ml', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'white-truffle-oil-60ml', 'image' => 'media/products/appennino/white-truffle-oil-60ml.webp', 'sku' => 'white-truffle-oil-60ml', 'brand' => 'LuxurEat', 'category' => '调味油'),
        'en/product/white-truffle-oil-60ml' => array('title' => 'Olio aromatizzato al tartufo bianco · 60 ml | LuxurEat', 'description' => 'A white-truffle-flavoured olive oil for finishing pasta, risotto, egg dishes and cold plates. Format: 60 ml.', 'lang' => 'en', 'alternate' => 'product/white-truffle-oil-60ml', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'white-truffle-oil-60ml', 'image' => 'media/products/appennino/white-truffle-oil-60ml.webp', 'sku' => 'white-truffle-oil-60ml', 'brand' => 'LuxurEat', 'category' => 'Seasoning Oil'),
        'product/white-truffle-oil-250ml' => array('title' => '白松露风味油 · 250 ml | LuxurEat', 'description' => '以橄榄油和食用香料调制的白松露风味油，适合为意面、烩饭、蛋料理与冷盘增添松露香气。 产品规格为 250 ml。', 'lang' => 'zh', 'alternate' => 'en/product/white-truffle-oil-250ml', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'white-truffle-oil-250ml', 'image' => 'media/products/appennino/product-01.webp', 'sku' => 'white-truffle-oil-250ml', 'brand' => 'LuxurEat', 'category' => '调味油'),
        'en/product/white-truffle-oil-250ml' => array('title' => 'Olio aromatizzato al tartufo bianco · 250 ml | LuxurEat', 'description' => 'A white-truffle-flavoured olive oil for finishing pasta, risotto, egg dishes and cold plates. Format: 250 ml.', 'lang' => 'en', 'alternate' => 'product/white-truffle-oil-250ml', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'white-truffle-oil-250ml', 'image' => 'media/products/appennino/product-01.webp', 'sku' => 'white-truffle-oil-250ml', 'brand' => 'LuxurEat', 'category' => 'Seasoning Oil'),
        'product/white-truffle-evoo-60ml' => array('title' => '白松露特级初榨橄榄油 · 60 ml | LuxurEat', 'description' => '以特级初榨橄榄油、0.2%春季白松露干和食用香料调制，兼具橄榄油果香与白松露香气。 产品规格为 60 ml。', 'lang' => 'zh', 'alternate' => 'en/product/white-truffle-evoo-60ml', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'white-truffle-evoo-60ml', 'image' => 'media/products/appennino/product-04.webp', 'sku' => 'white-truffle-evoo-60ml', 'brand' => 'LuxurEat', 'category' => '调味油'),
        'en/product/white-truffle-evoo-60ml' => array('title' => 'Olio extravergine al tartufo bianco · 60 ml | LuxurEat', 'description' => 'Extra virgin olive oil blended with 0.2% dried spring white truffle and flavouring for a rounded truffle finish. Format: 60 ml.', 'lang' => 'en', 'alternate' => 'product/white-truffle-evoo-60ml', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'white-truffle-evoo-60ml', 'image' => 'media/products/appennino/product-04.webp', 'sku' => 'white-truffle-evoo-60ml', 'brand' => 'LuxurEat', 'category' => 'Seasoning Oil'),
        'product/white-truffle-evoo-250ml' => array('title' => '白松露特级初榨橄榄油 · 250 ml | LuxurEat', 'description' => '以特级初榨橄榄油、0.2%春季白松露干和食用香料调制，兼具橄榄油果香与白松露香气。 产品规格为 250 ml。', 'lang' => 'zh', 'alternate' => 'en/product/white-truffle-evoo-250ml', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'white-truffle-evoo-250ml', 'image' => 'media/products/appennino/product-03.webp', 'sku' => 'white-truffle-evoo-250ml', 'brand' => 'LuxurEat', 'category' => '调味油'),
        'en/product/white-truffle-evoo-250ml' => array('title' => 'Olio extravergine al tartufo bianco · 250 ml | LuxurEat', 'description' => 'Extra virgin olive oil blended with 0.2% dried spring white truffle and flavouring for a rounded truffle finish. Format: 250 ml.', 'lang' => 'en', 'alternate' => 'product/white-truffle-evoo-250ml', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'white-truffle-evoo-250ml', 'image' => 'media/products/appennino/product-03.webp', 'sku' => 'white-truffle-evoo-250ml', 'brand' => 'LuxurEat', 'category' => 'Seasoning Oil'),
        'product/summer-truffle-slices-50g' => array('title' => '夏季黑松露片 · 50 g | LuxurEat', 'description' => '精选夏季黑松露切片，以橄榄油、食用盐和食用香料调制，适合直接点缀主菜、意面与烩饭。 产品规格为 50 g。', 'lang' => 'zh', 'alternate' => 'en/product/summer-truffle-slices-50g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'summer-truffle-slices-50g', 'image' => 'media/products/appennino/product-06.webp', 'sku' => 'summer-truffle-slices-50g', 'brand' => 'LuxurEat', 'category' => '食用菌罐头'),
        'en/product/summer-truffle-slices-50g' => array('title' => 'Fette tartufo nero estate · 50 g | LuxurEat', 'description' => 'Slices of summer black truffle preserved in olive oil, ready for garnishing mains, pasta and risotto. Format: 50 g.', 'lang' => 'en', 'alternate' => 'product/summer-truffle-slices-50g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'summer-truffle-slices-50g', 'image' => 'media/products/appennino/product-06.webp', 'sku' => 'summer-truffle-slices-50g', 'brand' => 'LuxurEat', 'category' => 'Canned Edible Fungi'),
        'product/summer-truffle-slices-80g' => array('title' => '夏季黑松露片 · 80 g | LuxurEat', 'description' => '精选夏季黑松露切片，以橄榄油、食用盐和食用香料调制，适合直接点缀主菜、意面与烩饭。 产品规格为 80 g。', 'lang' => 'zh', 'alternate' => 'en/product/summer-truffle-slices-80g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'summer-truffle-slices-80g', 'image' => 'media/products/appennino/product-07.webp', 'sku' => 'summer-truffle-slices-80g', 'brand' => 'LuxurEat', 'category' => '食用菌罐头'),
        'en/product/summer-truffle-slices-80g' => array('title' => 'Fette tartufo nero estate · 80 g | LuxurEat', 'description' => 'Slices of summer black truffle preserved in olive oil, ready for garnishing mains, pasta and risotto. Format: 80 g.', 'lang' => 'en', 'alternate' => 'product/summer-truffle-slices-80g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'summer-truffle-slices-80g', 'image' => 'media/products/appennino/product-07.webp', 'sku' => 'summer-truffle-slices-80g', 'brand' => 'LuxurEat', 'category' => 'Canned Edible Fungi'),
        'product/summer-truffle-slices-180g' => array('title' => '夏季黑松露片 · 180 g | LuxurEat', 'description' => '精选夏季黑松露切片，以橄榄油、食用盐和食用香料调制，适合直接点缀主菜、意面与烩饭。 产品规格为 180 g。', 'lang' => 'zh', 'alternate' => 'en/product/summer-truffle-slices-180g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'summer-truffle-slices-180g', 'image' => 'media/products/appennino/product-05.webp', 'sku' => 'summer-truffle-slices-180g', 'brand' => 'LuxurEat', 'category' => '食用菌罐头'),
        'en/product/summer-truffle-slices-180g' => array('title' => 'Fette tartufo nero estate · 180 g | LuxurEat', 'description' => 'Slices of summer black truffle preserved in olive oil, ready for garnishing mains, pasta and risotto. Format: 180 g.', 'lang' => 'en', 'alternate' => 'product/summer-truffle-slices-180g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'summer-truffle-slices-180g', 'image' => 'media/products/appennino/product-05.webp', 'sku' => 'summer-truffle-slices-180g', 'brand' => 'LuxurEat', 'category' => 'Canned Edible Fungi'),
        'product/summer-truffle-slices-water-350g' => array('title' => '水浸夏季黑松露片 · 350 g | LuxurEat', 'description' => '水浸夏季黑松露片保留食材本味与清晰质感，适合厨房按需调味和二次加工。 产品规格为 350 g。', 'lang' => 'zh', 'alternate' => 'en/product/summer-truffle-slices-water-350g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'summer-truffle-slices-water-350g', 'image' => 'media/products/appennino/product-08.webp', 'sku' => 'summer-truffle-slices-water-350g', 'brand' => 'LuxurEat', 'category' => '食用菌罐头'),
        'en/product/summer-truffle-slices-water-350g' => array('title' => 'Fette tartufo nero estate in acqua · 350 g | LuxurEat', 'description' => 'Summer black truffle slices preserved in water for a clean flavour and flexible professional-kitchen use. Format: 350 g.', 'lang' => 'en', 'alternate' => 'product/summer-truffle-slices-water-350g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'summer-truffle-slices-water-350g', 'image' => 'media/products/appennino/product-08.webp', 'sku' => 'summer-truffle-slices-water-350g', 'brand' => 'LuxurEat', 'category' => 'Canned Edible Fungi'),
        'product/summer-truffle-slices-oil-350g' => array('title' => '葵花籽油浸夏季黑松露片 · 350 g | LuxurEat', 'description' => '夏季黑松露含量40%，以葵花籽油浸渍，风味柔和，适合餐饮批量应用与成品装饰。 产品规格为 350 g。', 'lang' => 'zh', 'alternate' => 'en/product/summer-truffle-slices-oil-350g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'summer-truffle-slices-oil-350g', 'image' => 'media/products/appennino/product-09.webp', 'sku' => 'summer-truffle-slices-oil-350g', 'brand' => 'LuxurEat', 'category' => '食用菌罐头'),
        'en/product/summer-truffle-slices-oil-350g' => array('title' => 'Fette tartufo nero estate in olio di girasole · 350 g | LuxurEat', 'description' => 'Summer black truffle slices at 40%, preserved in sunflower oil for balanced flavour and food-service use. Format: 350 g.', 'lang' => 'en', 'alternate' => 'product/summer-truffle-slices-oil-350g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'summer-truffle-slices-oil-350g', 'image' => 'media/products/appennino/product-09.webp', 'sku' => 'summer-truffle-slices-oil-350g', 'brand' => 'LuxurEat', 'category' => 'Canned Edible Fungi'),
        'product/truffle-honey-50g' => array('title' => '松露蜂蜜 · 50 g | LuxurEat', 'description' => '以99%洋槐蜜融合白松露风味，适合搭配奶酪、烤肉、甜点与礼赠组合。 产品规格为 50 g。', 'lang' => 'zh', 'alternate' => 'en/product/truffle-honey-50g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'truffle-honey-50g', 'image' => 'media/products/appennino/product-11.webp', 'sku' => 'truffle-honey-50g', 'brand' => 'LuxurEat', 'category' => '复合调味品'),
        'en/product/truffle-honey-50g' => array('title' => 'Miele al tartufo · 50 g | LuxurEat', 'description' => 'Acacia honey at 99% with white truffle character, designed for cheese, roasted meats, desserts and gifting. Format: 50 g.', 'lang' => 'en', 'alternate' => 'product/truffle-honey-50g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'truffle-honey-50g', 'image' => 'media/products/appennino/product-11.webp', 'sku' => 'truffle-honey-50g', 'brand' => 'LuxurEat', 'category' => 'Compound Condiment'),
        'product/truffle-honey-170g' => array('title' => '松露蜂蜜 · 170 g | LuxurEat', 'description' => '以99%洋槐蜜融合白松露风味，适合搭配奶酪、烤肉、甜点与礼赠组合。 产品规格为 170 g。', 'lang' => 'zh', 'alternate' => 'en/product/truffle-honey-170g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'truffle-honey-170g', 'image' => 'media/products/appennino/product-10.webp', 'sku' => 'truffle-honey-170g', 'brand' => 'LuxurEat', 'category' => '复合调味品'),
        'en/product/truffle-honey-170g' => array('title' => 'Miele al tartufo · 170 g | LuxurEat', 'description' => 'Acacia honey at 99% with white truffle character, designed for cheese, roasted meats, desserts and gifting. Format: 170 g.', 'lang' => 'en', 'alternate' => 'product/truffle-honey-170g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'truffle-honey-170g', 'image' => 'media/products/appennino/product-10.webp', 'sku' => 'truffle-honey-170g', 'brand' => 'LuxurEat', 'category' => 'Compound Condiment'),
        'product/white-truffle-sauce-80g' => array('title' => '白松露酱 · 80 g | LuxurEat', 'description' => '以双孢蘑菇、橄榄油和1%意大利白松露制成的细腻复合酱料，可用于意面、烩饭、肉类和酱汁调配。 产品规格为 80 g。', 'lang' => 'zh', 'alternate' => 'en/product/white-truffle-sauce-80g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'white-truffle-sauce-80g', 'image' => 'media/products/appennino/product-13.webp', 'sku' => 'white-truffle-sauce-80g', 'brand' => 'LuxurEat', 'category' => '复合调味品'),
        'en/product/white-truffle-sauce-80g' => array('title' => 'Salsa al tartufo bianco · 80 g | LuxurEat', 'description' => 'A smooth sauce of button mushrooms, olive oil and 1% Italian white truffle for pasta, risotto, meats and sauces. Format: 80 g.', 'lang' => 'en', 'alternate' => 'product/white-truffle-sauce-80g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'white-truffle-sauce-80g', 'image' => 'media/products/appennino/product-13.webp', 'sku' => 'white-truffle-sauce-80g', 'brand' => 'LuxurEat', 'category' => 'Compound Condiment'),
        'product/white-truffle-sauce-500g' => array('title' => '白松露酱 · 500 g | LuxurEat', 'description' => '以双孢蘑菇、橄榄油和1%意大利白松露制成的细腻复合酱料，可用于意面、烩饭、肉类和酱汁调配。 产品规格为 500 g。', 'lang' => 'zh', 'alternate' => 'en/product/white-truffle-sauce-500g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'white-truffle-sauce-500g', 'image' => 'media/products/appennino/product-12.webp', 'sku' => 'white-truffle-sauce-500g', 'brand' => 'LuxurEat', 'category' => '复合调味品'),
        'en/product/white-truffle-sauce-500g' => array('title' => 'Salsa al tartufo bianco · 500 g | LuxurEat', 'description' => 'A smooth sauce of button mushrooms, olive oil and 1% Italian white truffle for pasta, risotto, meats and sauces. Format: 500 g.', 'lang' => 'en', 'alternate' => 'product/white-truffle-sauce-500g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'white-truffle-sauce-500g', 'image' => 'media/products/appennino/product-12.webp', 'sku' => 'white-truffle-sauce-500g', 'brand' => 'LuxurEat', 'category' => 'Compound Condiment'),
        'product/black-truffle-sauce-80g' => array('title' => '黑松露酱 · 80 g | LuxurEat', 'description' => '以双孢蘑菇、橄榄油、夏季黑松露和黑橄榄调制的浓郁松露酱，适合热菜、酱汁与烘焙馅料。 产品规格为 80 g。', 'lang' => 'zh', 'alternate' => 'en/product/black-truffle-sauce-80g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'black-truffle-sauce-80g', 'image' => 'media/products/appennino/product-16.webp', 'sku' => 'black-truffle-sauce-80g', 'brand' => 'LuxurEat', 'category' => '复合调味品'),
        'en/product/black-truffle-sauce-80g' => array('title' => 'Salsa al tartufo nero · 80 g | LuxurEat', 'description' => 'A rich sauce of button mushrooms, olive oil, summer black truffle and black olives for hot dishes, sauces and savoury fillings. Format: 80 g.', 'lang' => 'en', 'alternate' => 'product/black-truffle-sauce-80g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'black-truffle-sauce-80g', 'image' => 'media/products/appennino/product-16.webp', 'sku' => 'black-truffle-sauce-80g', 'brand' => 'LuxurEat', 'category' => 'Compound Condiment'),
        'product/black-truffle-sauce-180g' => array('title' => '黑松露酱 · 180 g | LuxurEat', 'description' => '以双孢蘑菇、橄榄油、夏季黑松露和黑橄榄调制的浓郁松露酱，适合热菜、酱汁与烘焙馅料。 产品规格为 180 g。', 'lang' => 'zh', 'alternate' => 'en/product/black-truffle-sauce-180g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'black-truffle-sauce-180g', 'image' => 'media/products/appennino/product-14.webp', 'sku' => 'black-truffle-sauce-180g', 'brand' => 'LuxurEat', 'category' => '复合调味品'),
        'en/product/black-truffle-sauce-180g' => array('title' => 'Salsa al tartufo nero · 180 g | LuxurEat', 'description' => 'A rich sauce of button mushrooms, olive oil, summer black truffle and black olives for hot dishes, sauces and savoury fillings. Format: 180 g.', 'lang' => 'en', 'alternate' => 'product/black-truffle-sauce-180g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'black-truffle-sauce-180g', 'image' => 'media/products/appennino/product-14.webp', 'sku' => 'black-truffle-sauce-180g', 'brand' => 'LuxurEat', 'category' => 'Compound Condiment'),
        'product/black-truffle-sauce-500g' => array('title' => '黑松露酱 · 500 g | LuxurEat', 'description' => '以双孢蘑菇、橄榄油、夏季黑松露和黑橄榄调制的浓郁松露酱，适合热菜、酱汁与烘焙馅料。 产品规格为 500 g。', 'lang' => 'zh', 'alternate' => 'en/product/black-truffle-sauce-500g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'black-truffle-sauce-500g', 'image' => 'media/products/appennino/product-15.webp', 'sku' => 'black-truffle-sauce-500g', 'brand' => 'LuxurEat', 'category' => '复合调味品'),
        'en/product/black-truffle-sauce-500g' => array('title' => 'Salsa al tartufo nero · 500 g | LuxurEat', 'description' => 'A rich sauce of button mushrooms, olive oil, summer black truffle and black olives for hot dishes, sauces and savoury fillings. Format: 500 g.', 'lang' => 'en', 'alternate' => 'product/black-truffle-sauce-500g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'black-truffle-sauce-500g', 'image' => 'media/products/appennino/product-15.webp', 'sku' => 'black-truffle-sauce-500g', 'brand' => 'LuxurEat', 'category' => 'Compound Condiment'),
        'product/whole-summer-truffles-35g' => array('title' => '整颗夏季黑松露 · 35 g | LuxurEat', 'description' => '整颗夏季黑松露以水和食用盐保存，便于切片、刨削或加入酱汁，保留完整食材形态。 产品规格为 35 g。', 'lang' => 'zh', 'alternate' => 'en/product/whole-summer-truffles-35g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'whole-summer-truffles-35g', 'image' => 'media/products/appennino/product-18.webp', 'sku' => 'whole-summer-truffles-35g', 'brand' => 'LuxurEat', 'category' => '食用菌罐头'),
        'en/product/whole-summer-truffles-35g' => array('title' => 'Tartufi estivi naturali · 35 g | LuxurEat', 'description' => 'Whole summer black truffles preserved in water and salt, ready for slicing, shaving or sauce preparation. Format: 35 g.', 'lang' => 'en', 'alternate' => 'product/whole-summer-truffles-35g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'whole-summer-truffles-35g', 'image' => 'media/products/appennino/product-18.webp', 'sku' => 'whole-summer-truffles-35g', 'brand' => 'LuxurEat', 'category' => 'Canned Edible Fungi'),
        'product/whole-summer-truffles-55g' => array('title' => '整颗夏季黑松露 · 55 g | LuxurEat', 'description' => '整颗夏季黑松露以水和食用盐保存，便于切片、刨削或加入酱汁，保留完整食材形态。 产品规格为 55 g。', 'lang' => 'zh', 'alternate' => 'en/product/whole-summer-truffles-55g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'whole-summer-truffles-55g', 'image' => 'media/products/appennino/product-19.webp', 'sku' => 'whole-summer-truffles-55g', 'brand' => 'LuxurEat', 'category' => '食用菌罐头'),
        'en/product/whole-summer-truffles-55g' => array('title' => 'Tartufi estivi naturali · 55 g | LuxurEat', 'description' => 'Whole summer black truffles preserved in water and salt, ready for slicing, shaving or sauce preparation. Format: 55 g.', 'lang' => 'en', 'alternate' => 'product/whole-summer-truffles-55g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'whole-summer-truffles-55g', 'image' => 'media/products/appennino/product-19.webp', 'sku' => 'whole-summer-truffles-55g', 'brand' => 'LuxurEat', 'category' => 'Canned Edible Fungi'),
        'product/whole-summer-truffles-110g' => array('title' => '整颗夏季黑松露 · 110 g | LuxurEat', 'description' => '整颗夏季黑松露以水和食用盐保存，便于切片、刨削或加入酱汁，保留完整食材形态。 产品规格为 110 g。', 'lang' => 'zh', 'alternate' => 'en/product/whole-summer-truffles-110g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'whole-summer-truffles-110g', 'image' => 'media/products/appennino/product-20.webp', 'sku' => 'whole-summer-truffles-110g', 'brand' => 'LuxurEat', 'category' => '食用菌罐头'),
        'en/product/whole-summer-truffles-110g' => array('title' => 'Tartufi estivi naturali · 110 g | LuxurEat', 'description' => 'Whole summer black truffles preserved in water and salt, ready for slicing, shaving or sauce preparation. Format: 110 g.', 'lang' => 'en', 'alternate' => 'product/whole-summer-truffles-110g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'whole-summer-truffles-110g', 'image' => 'media/products/appennino/product-20.webp', 'sku' => 'whole-summer-truffles-110g', 'brand' => 'LuxurEat', 'category' => 'Canned Edible Fungi'),
        'product/whole-summer-truffles-275g' => array('title' => '整颗夏季黑松露 · 275 g | LuxurEat', 'description' => '整颗夏季黑松露以水和食用盐保存，便于切片、刨削或加入酱汁，保留完整食材形态。 产品规格为 275 g。', 'lang' => 'zh', 'alternate' => 'en/product/whole-summer-truffles-275g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'whole-summer-truffles-275g', 'image' => 'media/products/appennino/product-17.webp', 'sku' => 'whole-summer-truffles-275g', 'brand' => 'LuxurEat', 'category' => '食用菌罐头'),
        'en/product/whole-summer-truffles-275g' => array('title' => 'Tartufi estivi naturali · 275 g | LuxurEat', 'description' => 'Whole summer black truffles preserved in water and salt, ready for slicing, shaving or sauce preparation. Format: 275 g.', 'lang' => 'en', 'alternate' => 'product/whole-summer-truffles-275g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'whole-summer-truffles-275g', 'image' => 'media/products/appennino/product-17.webp', 'sku' => 'whole-summer-truffles-275g', 'brand' => 'LuxurEat', 'category' => 'Canned Edible Fungi'),
        'product/winter-black-truffle-sauce-80g' => array('title' => '冬季黑松露酱 · 80 g | LuxurEat', 'description' => '含2.9%冬季黑松露与5%黑喇叭菌，层次深沉且不含麸质，适合精细餐饮调味。 产品规格为 80 g。', 'lang' => 'zh', 'alternate' => 'en/product/winter-black-truffle-sauce-80g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'winter-black-truffle-sauce-80g', 'image' => 'media/products/appennino/product-23.webp', 'sku' => 'winter-black-truffle-sauce-80g', 'brand' => 'LuxurEat', 'category' => '复合调味品'),
        'en/product/winter-black-truffle-sauce-80g' => array('title' => 'Salsa al tartufo nero invernale · 80 g | LuxurEat', 'description' => 'A gluten-free sauce with 2.9% winter black truffle and 5% black trumpet mushrooms for refined savoury applications. Format: 80 g.', 'lang' => 'en', 'alternate' => 'product/winter-black-truffle-sauce-80g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'winter-black-truffle-sauce-80g', 'image' => 'media/products/appennino/product-23.webp', 'sku' => 'winter-black-truffle-sauce-80g', 'brand' => 'LuxurEat', 'category' => 'Compound Condiment'),
        'product/winter-black-truffle-sauce-180g' => array('title' => '冬季黑松露酱 · 180 g | LuxurEat', 'description' => '含2.9%冬季黑松露与5%黑喇叭菌，层次深沉且不含麸质，适合精细餐饮调味。 产品规格为 180 g。', 'lang' => 'zh', 'alternate' => 'en/product/winter-black-truffle-sauce-180g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'winter-black-truffle-sauce-180g', 'image' => 'media/products/appennino/product-21.webp', 'sku' => 'winter-black-truffle-sauce-180g', 'brand' => 'LuxurEat', 'category' => '复合调味品'),
        'en/product/winter-black-truffle-sauce-180g' => array('title' => 'Salsa al tartufo nero invernale · 180 g | LuxurEat', 'description' => 'A gluten-free sauce with 2.9% winter black truffle and 5% black trumpet mushrooms for refined savoury applications. Format: 180 g.', 'lang' => 'en', 'alternate' => 'product/winter-black-truffle-sauce-180g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'winter-black-truffle-sauce-180g', 'image' => 'media/products/appennino/product-21.webp', 'sku' => 'winter-black-truffle-sauce-180g', 'brand' => 'LuxurEat', 'category' => 'Compound Condiment'),
        'product/winter-black-truffle-sauce-500g' => array('title' => '冬季黑松露酱 · 500 g | LuxurEat', 'description' => '含2.9%冬季黑松露与5%黑喇叭菌，层次深沉且不含麸质，适合精细餐饮调味。 产品规格为 500 g。', 'lang' => 'zh', 'alternate' => 'en/product/winter-black-truffle-sauce-500g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'winter-black-truffle-sauce-500g', 'image' => 'media/products/appennino/product-22.webp', 'sku' => 'winter-black-truffle-sauce-500g', 'brand' => 'LuxurEat', 'category' => '复合调味品'),
        'en/product/winter-black-truffle-sauce-500g' => array('title' => 'Salsa al tartufo nero invernale · 500 g | LuxurEat', 'description' => 'A gluten-free sauce with 2.9% winter black truffle and 5% black trumpet mushrooms for refined savoury applications. Format: 500 g.', 'lang' => 'en', 'alternate' => 'product/winter-black-truffle-sauce-500g', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'winter-black-truffle-sauce-500g', 'image' => 'media/products/appennino/product-22.webp', 'sku' => 'winter-black-truffle-sauce-500g', 'brand' => 'LuxurEat', 'category' => 'Compound Condiment'),
        'product/winter-black-truffle-juice-350ml' => array('title' => '冬季黑松露汁 · 350 ml | LuxurEat', 'description' => '以99.5%冬季黑松露汁制成的不含麸质复合调味汁，适合强化高汤、酱汁与烩饭的松露风味。 产品规格为 350 ml。', 'lang' => 'zh', 'alternate' => 'en/product/winter-black-truffle-juice-350ml', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'winter-black-truffle-juice-350ml', 'image' => 'media/products/appennino/product-24.webp', 'sku' => 'winter-black-truffle-juice-350ml', 'brand' => 'LuxurEat', 'category' => '复合调味汁'),
        'en/product/winter-black-truffle-juice-350ml' => array('title' => 'Succo di tartufo nero pregiato · 350 ml | LuxurEat', 'description' => 'A gluten-free seasoning sauce made with 99.5% winter black truffle juice for enriching stocks, sauces and risotto. Format: 350 ml.', 'lang' => 'en', 'alternate' => 'product/winter-black-truffle-juice-350ml', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'winter-black-truffle-juice-350ml', 'image' => 'media/products/appennino/product-24.webp', 'sku' => 'winter-black-truffle-juice-350ml', 'brand' => 'LuxurEat', 'category' => 'Compound Seasoning Sauce'),
        'product/maccheroncini-di-campofilone-pgi' => array('title' => '坎波菲洛内细面（原产地认证） · 250 g | LuxurEat', 'description' => '源自坎波菲洛内的经典鸡蛋面，以意大利硬质小麦粗面粉与新鲜鸡蛋制成。面体极细，经过低温缓慢干燥后呈现粗糙多孔的质地，既能充分吸附酱汁，又保持细腻轻盈的口感。2013 年获得欧盟地理标志保护（PGI）认证，并严格限定于坎波菲洛内当地生产。', 'lang' => 'zh', 'alternate' => 'en/product/maccheroncini-di-campofilone-pgi', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'maccheroncini-di-campofilone-pgi', 'image' => 'media/products/pasta/maccheroncini-di-campofilone-pgi.webp', 'sku' => 'M0001', 'brand' => 'LuxurEat', 'category' => '面食'),
        'en/product/maccheroncini-di-campofilone-pgi' => array('title' => 'Maccheroncini di Campofilone PGI · 250 g | LuxurEat', 'description' => 'A classic egg pasta from Campofilone, made with Italian durum wheat semolina and fresh eggs. Its exceptionally thin strands are slowly dried at low temperature, creating a rough and porous texture with a delicate taste and excellent cooking yield. In 2013, Maccheroncini di Campofilone received European Protected Geographical Indication (PGI) recognition and can only be produced in the municipality of Campofilone.', 'lang' => 'en', 'alternate' => 'product/maccheroncini-di-campofilone-pgi', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'maccheroncini-di-campofilone-pgi', 'image' => 'media/products/pasta/maccheroncini-di-campofilone-pgi.webp', 'sku' => 'M0001', 'brand' => 'LuxurEat', 'category' => 'Pasta'),
        'product/linguine-di-campofilone' => array('title' => '坎波菲洛内细扁面 · 250 g | LuxurEat', 'description' => '以意大利硬质小麦粗面粉和新鲜鸡蛋制成，延续坎波菲洛内传统鸡蛋面的轻薄特色。低温慢干赋予面体粗糙多孔的表面，更易与酱汁融合，同时保留细腻口感。', 'lang' => 'zh', 'alternate' => 'en/product/linguine-di-campofilone', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'linguine-di-campofilone', 'image' => 'media/products/pasta/linguine-di-campofilone.webp', 'sku' => 'M0002', 'brand' => 'LuxurEat', 'category' => '面食'),
        'en/product/linguine-di-campofilone' => array('title' => 'Linguine di Campofilone · 250 g | LuxurEat', 'description' => 'Made with Italian durum wheat semolina and fresh eggs, this pasta reflects the thin and delicate character of traditional Campofilone egg pasta. Slow drying at low temperature gives it a rough and porous surface, ideal for blending with sauces while preserving a delicate texture.', 'lang' => 'en', 'alternate' => 'product/linguine-di-campofilone', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'linguine-di-campofilone', 'image' => 'media/products/pasta/linguine-di-campofilone.webp', 'sku' => 'M0002', 'brand' => 'LuxurEat', 'category' => 'Pasta'),
        'product/fettuccine-di-campofilone' => array('title' => '坎波菲洛内宽面 · 250 g | LuxurEat', 'description' => '精选意大利硬质小麦粗面粉与新鲜鸡蛋，以传统工艺制成。宽而轻薄的面体经过低温慢干，形成粗糙多孔的表面，能够充分承载酱汁。', 'lang' => 'zh', 'alternate' => 'en/product/fettuccine-di-campofilone', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'fettuccine-di-campofilone', 'image' => 'media/products/pasta/fettuccine-di-campofilone.webp', 'sku' => 'M0003', 'brand' => 'LuxurEat', 'category' => '面食'),
        'en/product/fettuccine-di-campofilone' => array('title' => 'Fettuccine di Campofilone · 250 g | LuxurEat', 'description' => 'Made with Italian durum wheat semolina and fresh eggs according to traditional methods. The wide, thin strands are slowly dried at low temperature, creating a rough and porous surface that blends well with sauces.', 'lang' => 'en', 'alternate' => 'product/fettuccine-di-campofilone', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'fettuccine-di-campofilone', 'image' => 'media/products/pasta/fettuccine-di-campofilone.webp', 'sku' => 'M0003', 'brand' => 'LuxurEat', 'category' => 'Pasta'),
        'product/tagliatelle-di-campofilone' => array('title' => '坎波菲洛内宽扁面 · 250 g | LuxurEat', 'description' => '采用意大利硬质小麦粗面粉与新鲜鸡蛋制作，宽扁面体经低温缓慢干燥，口感细腻而富有韧性，粗糙多孔的表面能够充分包裹酱汁。', 'lang' => 'zh', 'alternate' => 'en/product/tagliatelle-di-campofilone', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'tagliatelle-di-campofilone', 'image' => 'media/products/pasta/tagliatelle-di-campofilone.webp', 'sku' => 'M0004', 'brand' => 'LuxurEat', 'category' => '面食'),
        'en/product/tagliatelle-di-campofilone' => array('title' => 'Tagliatelle di Campofilone · 250 g | LuxurEat', 'description' => 'Made with Italian durum wheat semolina and fresh eggs. The wide, flat strands are slowly dried at low temperature, giving the pasta a delicate texture and a rough, porous surface that holds sauces well.', 'lang' => 'en', 'alternate' => 'product/tagliatelle-di-campofilone', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'tagliatelle-di-campofilone', 'image' => 'media/products/pasta/tagliatelle-di-campofilone.webp', 'sku' => 'M0004', 'brand' => 'LuxurEat', 'category' => 'Pasta'),
        'product/chitarrine-di-campofilone' => array('title' => '坎波菲洛内干长面 · 250 g | LuxurEat', 'description' => '以意大利硬质小麦粗面粉和新鲜鸡蛋制成，细长面体兼具轻盈与质感。传统工艺和低温慢干形成粗糙多孔的表面，让酱汁均匀附着。', 'lang' => 'zh', 'alternate' => 'en/product/chitarrine-di-campofilone', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'chitarrine-di-campofilone', 'image' => 'media/products/pasta/chitarrine-di-campofilone.webp', 'sku' => 'M0005', 'brand' => 'LuxurEat', 'category' => '面食'),
        'en/product/chitarrine-di-campofilone' => array('title' => 'Chitarrine di Campofilone · 250 g | LuxurEat', 'description' => 'Made with Italian durum wheat semolina and fresh eggs. The fine, long strands combine a delicate texture with the rough, porous surface created by traditional processing and slow low-temperature drying.', 'lang' => 'en', 'alternate' => 'product/chitarrine-di-campofilone', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'chitarrine-di-campofilone', 'image' => 'media/products/pasta/chitarrine-di-campofilone.webp', 'sku' => 'M0005', 'brand' => 'LuxurEat', 'category' => 'Pasta'),
        'product/pappardelle-di-campofilone' => array('title' => '坎波菲洛内平扁面 · 250 g | LuxurEat', 'description' => '宽阔的面体带来更饱满的咀嚼感。精选意大利硬质小麦粗面粉和新鲜鸡蛋，经传统工艺制作并低温缓慢干燥，面体粗糙多孔，适合承载浓郁酱汁。', 'lang' => 'zh', 'alternate' => 'en/product/pappardelle-di-campofilone', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'pappardelle-di-campofilone', 'image' => 'media/products/pasta/pappardelle-di-campofilone.webp', 'sku' => 'M0009', 'brand' => 'LuxurEat', 'category' => '面食'),
        'en/product/pappardelle-di-campofilone' => array('title' => 'Pappardelle di Campofilone · 250 g | LuxurEat', 'description' => 'Its broad strands provide a fuller texture. Made with Italian durum wheat semolina and fresh eggs using traditional methods, the pasta is slowly dried at low temperature to achieve a rough and porous surface.', 'lang' => 'en', 'alternate' => 'product/pappardelle-di-campofilone', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'pappardelle-di-campofilone', 'image' => 'media/products/pasta/pappardelle-di-campofilone.webp', 'sku' => 'M0009', 'brand' => 'LuxurEat', 'category' => 'Pasta'),
        'product/sfoglia-di-campofilone' => array('title' => '坎波菲洛内鸡蛋面皮 · 250 g | LuxurEat', 'description' => '以意大利硬质小麦粗面粉与新鲜鸡蛋制成的传统鸡蛋面皮，质地薄而细腻，经过低温缓慢干燥，兼具良好的烹饪表现与可塑性。', 'lang' => 'zh', 'alternate' => 'en/product/sfoglia-di-campofilone', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'sfoglia-di-campofilone', 'image' => 'media/products/pasta/sfoglia-di-campofilone.webp', 'sku' => 'M0006', 'brand' => 'LuxurEat', 'category' => '面食'),
        'en/product/sfoglia-di-campofilone' => array('title' => 'Sfoglia di Campofilone · 250 g | LuxurEat', 'description' => 'Traditional egg pasta sheets made with Italian durum wheat semolina and fresh eggs. Thin and delicate, they are slowly dried at low temperature for excellent cooking performance.', 'lang' => 'en', 'alternate' => 'product/sfoglia-di-campofilone', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'sfoglia-di-campofilone', 'image' => 'media/products/pasta/sfoglia-di-campofilone.webp', 'sku' => 'M0006', 'brand' => 'LuxurEat', 'category' => 'Pasta'),
        'product/saffron-fettuccine' => array('title' => '藏红花宽面 · 250 g | LuxurEat', 'description' => '在传统坎波菲洛内鸡蛋面中加入 0.2% 藏红花，带来优雅香气与鲜明色泽。以硬质小麦粗面粉和鸡蛋为基础，经低温缓慢干燥形成粗糙多孔的面体。', 'lang' => 'zh', 'alternate' => 'en/product/saffron-fettuccine', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'saffron-fettuccine', 'image' => 'media/products/pasta/saffron-fettuccine.webp', 'sku' => 'M0070', 'brand' => 'LuxurEat', 'category' => '面食'),
        'en/product/saffron-fettuccine' => array('title' => 'Saffron Fettuccine · 250 g | LuxurEat', 'description' => 'Traditional Campofilone egg pasta enriched with 0.2% saffron, giving it a distinctive aroma and colour. Made with durum wheat semolina and eggs, it is slowly dried to create a rough and porous texture.', 'lang' => 'en', 'alternate' => 'product/saffron-fettuccine', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'saffron-fettuccine', 'image' => 'media/products/pasta/saffron-fettuccine.webp', 'sku' => 'M0070', 'brand' => 'LuxurEat', 'category' => 'Pasta'),
        'product/truffle-fettuccine' => array('title' => '松露宽面 · 250 g | LuxurEat', 'description' => '以硬质小麦粗面粉为基础，加入鸡蛋 23%、松露 3.6% 及香料，突出松露特有的馥郁香气。粗糙多孔的面体经过低温慢干，更易与酱汁融合。', 'lang' => 'zh', 'alternate' => 'en/product/truffle-fettuccine', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'truffle-fettuccine', 'image' => 'media/products/pasta/truffle-fettuccine.webp', 'sku' => 'M0071', 'brand' => 'LuxurEat', 'category' => '面食'),
        'en/product/truffle-fettuccine' => array('title' => 'Truffle Fettuccine · 250 g | LuxurEat', 'description' => 'Made with durum wheat semolina, 23% eggs, 3.6% truffle and flavourings, highlighting the distinctive aroma of truffle. The rough and porous pasta is slowly dried at low temperature.', 'lang' => 'en', 'alternate' => 'product/truffle-fettuccine', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'truffle-fettuccine', 'image' => 'media/products/pasta/truffle-fettuccine.webp', 'sku' => 'M0071', 'brand' => 'LuxurEat', 'category' => 'Pasta'),
        'product/porcini-mushroom-fettuccine' => array('title' => '牛肝菌宽面 · 250 g | LuxurEat', 'description' => '在鸡蛋面中加入 5.6% 牛肝菌，赋予面体浓郁而自然的菌菇香气。采用硬质小麦粗面粉和鸡蛋制作，并经低温慢干保持粗糙多孔的质地。', 'lang' => 'zh', 'alternate' => 'en/product/porcini-mushroom-fettuccine', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'porcini-mushroom-fettuccine', 'image' => 'media/products/pasta/porcini-mushroom-fettuccine.webp', 'sku' => 'M0011', 'brand' => 'LuxurEat', 'category' => '面食'),
        'en/product/porcini-mushroom-fettuccine' => array('title' => 'Porcini Mushroom Fettuccine · 250 g | LuxurEat', 'description' => 'Egg pasta with 5.6% porcini mushrooms, giving the pasta a rich, natural mushroom aroma. Made with durum wheat semolina and eggs and slowly dried at low temperature to maintain its rough and porous texture.', 'lang' => 'en', 'alternate' => 'product/porcini-mushroom-fettuccine', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'porcini-mushroom-fettuccine', 'image' => 'media/products/pasta/porcini-mushroom-fettuccine.webp', 'sku' => 'M0011', 'brand' => 'LuxurEat', 'category' => 'Pasta'),
        'product/squid-ink-fettuccine' => array('title' => '鱿鱼墨汁宽面 · 250 g | LuxurEat', 'description' => '加入 2% 鱿鱼墨的鸡蛋宽面，拥有醒目的深色外观与鲜明海洋风味。以硬质小麦粗面粉和鸡蛋制成，经低温慢干形成适合挂汁的粗糙表面。', 'lang' => 'zh', 'alternate' => 'en/product/squid-ink-fettuccine', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'squid-ink-fettuccine', 'image' => 'media/products/pasta/squid-ink-fettuccine.webp', 'sku' => 'M0012', 'brand' => 'LuxurEat', 'category' => '面食'),
        'en/product/squid-ink-fettuccine' => array('title' => 'Squid Ink Fettuccine · 250 g | LuxurEat', 'description' => 'Egg fettuccine with 2% squid ink, distinguished by its dark colour and characteristic marine flavour. Made with durum wheat semolina and eggs, it is slowly dried at low temperature to create a rough surface.', 'lang' => 'en', 'alternate' => 'product/squid-ink-fettuccine', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'squid-ink-fettuccine', 'image' => 'media/products/pasta/squid-ink-fettuccine.webp', 'sku' => 'M0012', 'brand' => 'LuxurEat', 'category' => 'Pasta'),
        'product/chili-pepper-fettuccine' => array('title' => '辣椒宽面 · 250 g | LuxurEat', 'description' => '在传统鸡蛋宽面中加入 3.6% 辣椒，带来鲜明而有层次的辛香。面体经低温缓慢干燥，保持粗糙多孔的质感。', 'lang' => 'zh', 'alternate' => 'en/product/chili-pepper-fettuccine', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'chili-pepper-fettuccine', 'image' => 'media/products/pasta/chili-pepper-fettuccine.webp', 'sku' => 'M0013', 'brand' => 'LuxurEat', 'category' => '面食'),
        'en/product/chili-pepper-fettuccine' => array('title' => 'Chili Pepper Fettuccine · 250 g | LuxurEat', 'description' => 'Traditional egg fettuccine with 3.6% chili pepper, giving the pasta a distinctive spicy character. Slow low-temperature drying preserves its rough and porous texture.', 'lang' => 'en', 'alternate' => 'product/chili-pepper-fettuccine', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'chili-pepper-fettuccine', 'image' => 'media/products/pasta/chili-pepper-fettuccine.webp', 'sku' => 'M0013', 'brand' => 'LuxurEat', 'category' => 'Pasta'),
        'product/sage-fettuccine' => array('title' => '鼠尾草宽面 · 250 g | LuxurEat', 'description' => '加入 2.3% 鼠尾草的鸡蛋宽面，自带清新而富有辨识度的草本香气。采用硬质小麦粗面粉与鸡蛋制成，并经低温慢干。', 'lang' => 'zh', 'alternate' => 'en/product/sage-fettuccine', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'sage-fettuccine', 'image' => 'media/products/pasta/sage-fettuccine.webp', 'sku' => 'M0015', 'brand' => 'LuxurEat', 'category' => '面食'),
        'en/product/sage-fettuccine' => array('title' => 'Sage Fettuccine · 250 g | LuxurEat', 'description' => 'Egg fettuccine with 2.3% sage, offering a distinctive herbal aroma. Made with durum wheat semolina and eggs and slowly dried at low temperature.', 'lang' => 'en', 'alternate' => 'product/sage-fettuccine', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'sage-fettuccine', 'image' => 'media/products/pasta/sage-fettuccine.webp', 'sku' => 'M0015', 'brand' => 'LuxurEat', 'category' => 'Pasta'),
        'product/spinach-fettuccine' => array('title' => '菠菜宽面 · 250 g | LuxurEat', 'description' => '在鸡蛋宽面中加入 1.9% 菠菜，呈现自然色泽与清新的蔬菜风味。面体粗糙多孔，能够很好地承载酱汁。', 'lang' => 'zh', 'alternate' => 'en/product/spinach-fettuccine', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'spinach-fettuccine', 'image' => 'media/products/pasta/spinach-fettuccine.webp', 'sku' => 'M0016', 'brand' => 'LuxurEat', 'category' => '面食'),
        'en/product/spinach-fettuccine' => array('title' => 'Spinach Fettuccine · 250 g | LuxurEat', 'description' => 'Egg fettuccine with 1.9% spinach, giving the pasta a natural colour and delicate vegetable character. Its rough and porous surface blends well with sauces.', 'lang' => 'en', 'alternate' => 'product/spinach-fettuccine', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'spinach-fettuccine', 'image' => 'media/products/pasta/spinach-fettuccine.webp', 'sku' => 'M0016', 'brand' => 'LuxurEat', 'category' => 'Pasta'),
        'product/nettle-fettuccine' => array('title' => '荨麻宽面 · 250 g | LuxurEat', 'description' => '加入 3.2% 荨麻的鸡蛋宽面，具有独特的草本风味与自然色泽。以硬质小麦粗面粉和鸡蛋为基础，经低温缓慢干燥。', 'lang' => 'zh', 'alternate' => 'en/product/nettle-fettuccine', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'nettle-fettuccine', 'image' => 'media/products/pasta/nettle-fettuccine.webp', 'sku' => 'M0018', 'brand' => 'LuxurEat', 'category' => '面食'),
        'en/product/nettle-fettuccine' => array('title' => 'Nettle Fettuccine · 250 g | LuxurEat', 'description' => 'Egg fettuccine with 3.2% nettle, characterized by a distinctive herbal flavour and natural colour. Made with durum wheat semolina and eggs and slowly dried at low temperature.', 'lang' => 'en', 'alternate' => 'product/nettle-fettuccine', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'nettle-fettuccine', 'image' => 'media/products/pasta/nettle-fettuccine.webp', 'sku' => 'M0018', 'brand' => 'LuxurEat', 'category' => 'Pasta'),
        'product/lemon-fettuccine' => array('title' => '柠檬宽面 · 250 g | LuxurEat', 'description' => '加入 5.3% 柠檬的鸡蛋宽面，带来清新明亮的柑橘香气。粗糙多孔的面体能够与酱汁充分融合，同时保留轻盈风味。', 'lang' => 'zh', 'alternate' => 'en/product/lemon-fettuccine', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'lemon-fettuccine', 'image' => 'media/products/pasta/lemon-fettuccine.webp', 'sku' => 'M0081', 'brand' => 'LuxurEat', 'category' => '面食'),
        'en/product/lemon-fettuccine' => array('title' => 'Lemon Fettuccine · 250 g | LuxurEat', 'description' => 'Egg fettuccine with 5.3% lemon, offering a fresh citrus aroma. Its rough and porous texture blends well with sauces while preserving a delicate character.', 'lang' => 'en', 'alternate' => 'product/lemon-fettuccine', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'lemon-fettuccine', 'image' => 'media/products/pasta/lemon-fettuccine.webp', 'sku' => 'M0081', 'brand' => 'LuxurEat', 'category' => 'Pasta'),
        'product/rigatoni' => array('title' => '粗通心粉 · 6 × 500 g | LuxurEat', 'description' => '选用 100% 意大利硬质小麦粗面粉与大萨索山和蒙蒂德拉拉加国家公园附近的纯净泉水制作。经青铜模具拉制形成粗糙多孔的表面，并在 40–45°C 下低温慢干 24–48 小时。', 'lang' => 'zh', 'alternate' => 'en/product/rigatoni', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'rigatoni', 'image' => 'media/products/pasta/rigatoni.webp', 'sku' => 'ST018', 'brand' => 'LuxurEat', 'category' => '面食'),
        'en/product/rigatoni' => array('title' => 'Rigatoni · 6 × 500 g | LuxurEat', 'description' => 'Made with 100% Italian durum wheat semolina and pure water from springs near the Gran Sasso and Monti della Laga National Park. Bronze drawing creates a rough and porous surface, followed by slow drying for 24–48 hours at 40–45°C.', 'lang' => 'en', 'alternate' => 'product/rigatoni', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'rigatoni', 'image' => 'media/products/pasta/rigatoni.webp', 'sku' => 'ST018', 'brand' => 'LuxurEat', 'category' => 'Pasta'),
        'product/penne-triangolari' => array('title' => '斜管面 · 10 × 500 g | LuxurEat', 'description' => '独特的三角管状造型兼具辨识度与挂汁能力。采用 100% 意大利硬质小麦粗面粉和当地纯净泉水，经青铜模具拉制并在 40–45°C 下低温慢干 24–48 小时。', 'lang' => 'zh', 'alternate' => 'en/product/penne-triangolari', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'penne-triangolari', 'image' => 'media/products/pasta/penne-triangolari.webp', 'sku' => 'ST021', 'brand' => 'LuxurEat', 'category' => '面食'),
        'en/product/penne-triangolari' => array('title' => 'Penne Triangolari · 10 × 500 g | LuxurEat', 'description' => 'Its distinctive triangular tubular shape offers a characteristic appearance and a surface well suited to sauces. Made with 100% Italian durum wheat semolina and pure local spring water, bronze-drawn and slowly dried for 24–48 hours at 40–45°C.', 'lang' => 'en', 'alternate' => 'product/penne-triangolari', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'penne-triangolari', 'image' => 'media/products/pasta/penne-triangolari.webp', 'sku' => 'ST021', 'brand' => 'LuxurEat', 'category' => 'Pasta'),
        'product/mezze-maniche' => array('title' => '袖筒面 · 6 × 500 g | LuxurEat', 'description' => '经典短管造型带来饱满的咀嚼感。采用 100% 意大利硬质小麦粗面粉与当地纯净泉水，经青铜模具拉制形成粗糙多孔的表面，并在 40–45°C 下低温慢干 24–48 小时。', 'lang' => 'zh', 'alternate' => 'en/product/mezze-maniche', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'mezze-maniche', 'image' => 'media/products/pasta/mezze-maniche.webp', 'sku' => 'ST017', 'brand' => 'LuxurEat', 'category' => '面食'),
        'en/product/mezze-maniche' => array('title' => 'Mezze Maniche · 6 × 500 g | LuxurEat', 'description' => 'A classic short tubular shape with a substantial texture. Made with 100% Italian durum wheat semolina and pure local spring water, bronze-drawn for a rough and porous surface and slowly dried for 24–48 hours at 40–45°C.', 'lang' => 'en', 'alternate' => 'product/mezze-maniche', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'mezze-maniche', 'image' => 'media/products/pasta/mezze-maniche.webp', 'sku' => 'ST017', 'brand' => 'LuxurEat', 'category' => 'Pasta'),
        'product/fusilloni' => array('title' => '螺旋粉 · 6 × 350 g | LuxurEat', 'description' => '宽大的螺旋结构能够将酱汁充分卷入面体。采用 100% 意大利硬质小麦粗面粉与当地纯净泉水制作，经青铜模具拉制和 40–45°C 低温慢干 24–48 小时。', 'lang' => 'zh', 'alternate' => 'en/product/fusilloni', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'fusilloni', 'image' => 'media/products/pasta/fusilloni.webp', 'sku' => 'ST023', 'brand' => 'LuxurEat', 'category' => '面食'),
        'en/product/fusilloni' => array('title' => 'Fusilloni · 6 × 350 g | LuxurEat', 'description' => 'The large spiral shape is designed to hold sauces effectively. Made with 100% Italian durum wheat semolina and pure local spring water, bronze-drawn and slowly dried for 24–48 hours at 40–45°C.', 'lang' => 'en', 'alternate' => 'product/fusilloni', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'fusilloni', 'image' => 'media/products/pasta/fusilloni.webp', 'sku' => 'ST023', 'brand' => 'LuxurEat', 'category' => 'Pasta'),
        'product/spaghetti-ad-archetto' => array('title' => 'U型长面 · 12 × 500 g | LuxurEat', 'description' => '采用 100% 意大利硬质小麦粗面粉和当地纯净泉水制成，保留传统 U 型长面造型。青铜模具拉制赋予面体粗糙多孔的表面，并经 40–45°C 低温慢干 24–48 小时。', 'lang' => 'zh', 'alternate' => 'en/product/spaghetti-ad-archetto', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'spaghetti-ad-archetto', 'image' => 'media/products/pasta/spaghetti-ad-archetto.webp', 'sku' => 'ST016', 'brand' => 'LuxurEat', 'category' => '面食'),
        'en/product/spaghetti-ad-archetto' => array('title' => 'Spaghetti ad Archetto · 12 × 500 g | LuxurEat', 'description' => 'Made with 100% Italian durum wheat semolina and pure local spring water in the traditional U-shaped long-pasta format. Bronze drawing gives the pasta a rough and porous surface, followed by slow drying for 24–48 hours at 40–45°C.', 'lang' => 'en', 'alternate' => 'product/spaghetti-ad-archetto', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'spaghetti-ad-archetto', 'image' => 'media/products/pasta/spaghetti-ad-archetto.webp', 'sku' => 'ST016', 'brand' => 'LuxurEat', 'category' => 'Pasta'),
        'product/spaghetti-quadrati-ad-archetto' => array('title' => '方形粗面 · 12 × 500 g | LuxurEat', 'description' => '方形截面带来更鲜明的咀嚼感与酱汁承载力。选用 100% 意大利硬质小麦粗面粉和当地纯净泉水，经青铜模具拉制并在 40–45°C 下低温慢干 24–48 小时。', 'lang' => 'zh', 'alternate' => 'en/product/spaghetti-quadrati-ad-archetto', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'spaghetti-quadrati-ad-archetto', 'image' => 'media/products/pasta/spaghetti-quadrati-ad-archetto.webp', 'sku' => 'ST022', 'brand' => 'LuxurEat', 'category' => '面食'),
        'en/product/spaghetti-quadrati-ad-archetto' => array('title' => 'Spaghetti Quadrati ad Archetto · 12 × 500 g | LuxurEat', 'description' => 'The square cross-section gives this pasta a distinctive texture and excellent sauce-holding capacity. Made with 100% Italian durum wheat semolina and pure local spring water, bronze-drawn and slowly dried for 24–48 hours at 40–45°C.', 'lang' => 'en', 'alternate' => 'product/spaghetti-quadrati-ad-archetto', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'spaghetti-quadrati-ad-archetto', 'image' => 'media/products/pasta/spaghetti-quadrati-ad-archetto.webp', 'sku' => 'ST022', 'brand' => 'LuxurEat', 'category' => 'Pasta'),
        'product/bucatini-ad-archetto' => array('title' => 'U型细管面 · 10 × 500 g | LuxurEat', 'description' => '经典中空细管结构让酱汁同时附着于表面并进入面体内部。采用 100% 意大利硬质小麦粗面粉与当地纯净泉水，经青铜模具拉制并在 40–45°C 下低温慢干 24–48 小时。', 'lang' => 'zh', 'alternate' => 'en/product/bucatini-ad-archetto', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'bucatini-ad-archetto', 'image' => 'media/products/pasta/bucatini-ad-archetto.webp', 'sku' => 'ST019', 'brand' => 'LuxurEat', 'category' => '面食'),
        'en/product/bucatini-ad-archetto' => array('title' => 'Bucatini ad Archetto · 10 × 500 g | LuxurEat', 'description' => 'The classic hollow shape allows sauces to coat the surface and enter the pasta. Made with 100% Italian durum wheat semolina and pure local spring water, bronze-drawn and slowly dried for 24–48 hours at 40–45°C.', 'lang' => 'en', 'alternate' => 'product/bucatini-ad-archetto', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'bucatini-ad-archetto', 'image' => 'media/products/pasta/bucatini-ad-archetto.webp', 'sku' => 'ST019', 'brand' => 'LuxurEat', 'category' => 'Pasta'),
        'product/truffelixir-dark-chocolate-100ml' => array('title' => 'TrufflElixir 黑巧克力风味糖浆 · 100 ml | LuxurEat', 'description' => 'TrufflElixir 黑巧克力风味糖浆，含天然松露香料，意大利制造，净含量 100 ml。', 'lang' => 'zh', 'alternate' => 'en/product/truffelixir-dark-chocolate-100ml', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'truffelixir-dark-chocolate-100ml', 'image' => 'media/products/truffelixir/dark-chocolate.webp', 'sku' => 'TE-ELX-100-023', 'brand' => 'LuxurEat', 'category' => '风味糖浆'),
        'en/product/truffelixir-dark-chocolate-100ml' => array('title' => 'TrufflElixir Dark Chocolate · 100 ml | LuxurEat', 'description' => 'TrufflElixir dark chocolate syrup with natural truffle flavoring, made in Italy. Net content: 100 ml.', 'lang' => 'en', 'alternate' => 'product/truffelixir-dark-chocolate-100ml', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'truffelixir-dark-chocolate-100ml', 'image' => 'media/products/truffelixir/dark-chocolate.webp', 'sku' => 'TE-ELX-100-023', 'brand' => 'LuxurEat', 'category' => 'Flavoured syrup'),
        'product/truffelixir-strawberry-100ml' => array('title' => 'TrufflElixir 草莓风味糖浆 · 100 ml | LuxurEat', 'description' => 'TrufflElixir 草莓风味糖浆，含天然松露香料，意大利制造，净含量 100 ml。', 'lang' => 'zh', 'alternate' => 'en/product/truffelixir-strawberry-100ml', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'truffelixir-strawberry-100ml', 'image' => 'media/products/truffelixir/strawberry.webp', 'sku' => 'TE-ELX-100-009', 'brand' => 'LuxurEat', 'category' => '风味糖浆'),
        'en/product/truffelixir-strawberry-100ml' => array('title' => 'TrufflElixir Strawberry · 100 ml | LuxurEat', 'description' => 'TrufflElixir strawberry syrup with natural truffle flavoring, made in Italy. Net content: 100 ml.', 'lang' => 'en', 'alternate' => 'product/truffelixir-strawberry-100ml', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'truffelixir-strawberry-100ml', 'image' => 'media/products/truffelixir/strawberry.webp', 'sku' => 'TE-ELX-100-009', 'brand' => 'LuxurEat', 'category' => 'Flavoured syrup'),
        'product/truffelixir-spicy-mango-100ml' => array('title' => 'TrufflElixir 香辣芒果风味糖浆 · 100 ml | LuxurEat', 'description' => 'TrufflElixir 香辣芒果风味糖浆，含天然松露香料，意大利制造，净含量 100 ml。', 'lang' => 'zh', 'alternate' => 'en/product/truffelixir-spicy-mango-100ml', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'truffelixir-spicy-mango-100ml', 'image' => 'media/products/truffelixir/spicy-mango.webp', 'sku' => 'TE-ELX-100-015', 'brand' => 'LuxurEat', 'category' => '风味糖浆'),
        'en/product/truffelixir-spicy-mango-100ml' => array('title' => 'TrufflElixir Spicy Mango · 100 ml | LuxurEat', 'description' => 'TrufflElixir spicy mango syrup with natural truffle flavoring, made in Italy. Net content: 100 ml.', 'lang' => 'en', 'alternate' => 'product/truffelixir-spicy-mango-100ml', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'truffelixir-spicy-mango-100ml', 'image' => 'media/products/truffelixir/spicy-mango.webp', 'sku' => 'TE-ELX-100-015', 'brand' => 'LuxurEat', 'category' => 'Flavoured syrup'),
        'product/truffelixir-pistachio-100ml' => array('title' => 'TrufflElixir 开心果风味糖浆 · 100 ml | LuxurEat', 'description' => 'TrufflElixir 开心果风味糖浆，含天然松露香料，意大利制造，净含量 100 ml。', 'lang' => 'zh', 'alternate' => 'en/product/truffelixir-pistachio-100ml', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'truffelixir-pistachio-100ml', 'image' => 'media/products/truffelixir/pistachio.webp', 'sku' => 'TE-ELX-100-003', 'brand' => 'LuxurEat', 'category' => '风味糖浆'),
        'en/product/truffelixir-pistachio-100ml' => array('title' => 'TrufflElixir Pistachio · 100 ml | LuxurEat', 'description' => 'TrufflElixir pistachio syrup with natural truffle flavoring, made in Italy. Net content: 100 ml.', 'lang' => 'en', 'alternate' => 'product/truffelixir-pistachio-100ml', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'truffelixir-pistachio-100ml', 'image' => 'media/products/truffelixir/pistachio.webp', 'sku' => 'TE-ELX-100-003', 'brand' => 'LuxurEat', 'category' => 'Flavoured syrup'),
        'product/truffelixir-tamarind-100ml' => array('title' => 'TrufflElixir 罗望子风味糖浆 · 100 ml | LuxurEat', 'description' => 'TrufflElixir 罗望子风味糖浆，含天然松露香料，意大利制造，净含量 100 ml。', 'lang' => 'zh', 'alternate' => 'en/product/truffelixir-tamarind-100ml', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'truffelixir-tamarind-100ml', 'image' => 'media/products/truffelixir/tamarind.webp', 'sku' => 'TE-ELX-100-026', 'brand' => 'LuxurEat', 'category' => '风味糖浆'),
        'en/product/truffelixir-tamarind-100ml' => array('title' => 'TrufflElixir Tamarind · 100 ml | LuxurEat', 'description' => 'TrufflElixir tamarind syrup with natural truffle flavoring, made in Italy. Net content: 100 ml.', 'lang' => 'en', 'alternate' => 'product/truffelixir-tamarind-100ml', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'truffelixir-tamarind-100ml', 'image' => 'media/products/truffelixir/tamarind.webp', 'sku' => 'TE-ELX-100-026', 'brand' => 'LuxurEat', 'category' => 'Flavoured syrup'),
        'product/truffelixir-madagascar-vanilla-100ml' => array('title' => 'TrufflElixir 马达加斯加香草风味糖浆 · 100 ml | LuxurEat', 'description' => 'TrufflElixir 马达加斯加香草风味糖浆，含天然松露香料，意大利制造，净含量 100 ml。', 'lang' => 'zh', 'alternate' => 'en/product/truffelixir-madagascar-vanilla-100ml', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'truffelixir-madagascar-vanilla-100ml', 'image' => 'media/products/truffelixir/madagascar-vanilla.webp', 'sku' => 'TE-ELX-100-005', 'brand' => 'LuxurEat', 'category' => '风味糖浆'),
        'en/product/truffelixir-madagascar-vanilla-100ml' => array('title' => 'TrufflElixir Madagascar Vanilla · 100 ml | LuxurEat', 'description' => 'TrufflElixir madagascar vanilla syrup with natural truffle flavoring, made in Italy. Net content: 100 ml.', 'lang' => 'en', 'alternate' => 'product/truffelixir-madagascar-vanilla-100ml', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'truffelixir-madagascar-vanilla-100ml', 'image' => 'media/products/truffelixir/madagascar-vanilla.webp', 'sku' => 'TE-ELX-100-005', 'brand' => 'LuxurEat', 'category' => 'Flavoured syrup'),
        'product/tincaviar-packaging' => array('title' => 'TinCaviar 鱼子酱空罐与包装配件 | LuxurEat', 'description' => '面向鱼子酱专业分装、分销与零售的空罐及包装配件。14 种规格可选，提供罐体尺寸、每箱数量和纸箱尺寸信息。', 'lang' => 'zh', 'alternate' => 'en/product/tincaviar-packaging', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'tincaviar-packaging', 'image' => 'media/products/tincaviar/packaging-04.webp', 'sku' => 'TIN-CAVIAR-PACKAGING', 'brand' => 'TinCaviar', 'category' => '包装与配件'),
        'en/product/tincaviar-packaging' => array('title' => 'TinCaviar Empty Caviar Tins and Packaging Accessories | LuxurEat', 'description' => 'Empty tins and packaging accessories for professional caviar repacking, distribution and retail. Choose from 14 formats with tin dimensions, carton quantities and carton dimensions.', 'lang' => 'en', 'alternate' => 'product/tincaviar-packaging', 'indexable' => true, 'type' => 'WebPage', 'contentType' => 'Product', 'cms_kind' => 'product', 'cms_source' => 'tincaviar-packaging', 'image' => 'media/products/tincaviar/packaging-04.webp', 'sku' => 'TIN-CAVIAR-PACKAGING', 'brand' => 'TinCaviar', 'category' => 'Packaging & Accessories'),
        'recipe/truffle-eggs' => array('title' => '松露鸡蛋 | LuxurEat', 'description' => '松露鸡蛋是一道美味佳肴，它将新鲜鸡蛋的清爽与松露浓郁的香气完美融合。无论是早餐、早午餐，还是作为精致的开胃菜，这道菜都堪称完美之选。做法简单快捷，其香气和精致口感定会让您爱不释手。', 'lang' => 'zh', 'alternate' => 'en/recipe/truffle-eggs', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-truffle-eggs', 'image' => 'media/journal/recipe-truffle-eggs.webp', 'category' => '早餐食谱', 'totalTime' => 'PT10M', 'yield' => '1人份', 'ingredients' => array('2个新鲜鸡蛋', '1茶匙特级初榨橄榄油或一小块黄油', '4-5片薄薄的黑松露片', '几片新鲜欧芹叶（可选）'), 'instructions' => array('在不粘锅中倒入少许油或一小块黄油，加热。', '轻轻敲开鸡蛋，用中小火煮，使蛋黄保持柔软。', '加少许盐和胡椒粉。', '鸡蛋快熟时，将松露片放在鸡蛋上，让热气释放松露的香气。'), 'nutrition' => '能量: 950千焦（约225千卡）; 饱和脂肪: 5克（25%）; 碳水化合物（糖类）: 1克; 蛋白质: 12克'),
        'recipe/truffle-toast' => array('title' => '水煮蛋配松露烤面包片 | LuxurEat', 'description' => '烤面包片配水煮蛋和松露，是一道精致的餐桌小点，非常适合招待客人或打造优雅的周日早午餐。金黄酥脆的面包与绵密的鸡蛋和浓郁的松露香气完美融合，带来令人难以抗拒的美味和口感。', 'lang' => 'zh', 'alternate' => 'en/recipe/truffle-toast', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-truffle-toast', 'image' => 'media/journal/recipe-truffle-toast.webp', 'category' => '早餐食谱', 'totalTime' => 'PT15M', 'yield' => '2人份', 'ingredients' => array('4片乡村面包或法棍面包', '2个新鲜鸡蛋', '1汤匙白醋', '2汤匙新鲜涂抹型奶酪（例如罗比奥拉奶酪或里科塔奶酪）', '5-6片薄薄的黑松露片', '1茶匙刺山柑（可选）', '新鲜罗勒叶', '适量特级初榨橄榄油', '盐和胡椒粉适量'), 'instructions' => array('将面包片烤至酥脆，加热烤盘或不粘锅。', '准备水煮蛋：将一锅水和一汤匙醋烧开。用勺子在水面上搅出一个漩涡，然后轻轻地将鸡蛋打入漩涡中心。煮2-3分钟，直到蛋白凝固但蛋黄仍然溏心。', '组装烤面包片：在面包片上涂抹奶油奶酪，放上水煮蛋，最后放上几片松露。', '装饰：淋上少许橄榄油，撒上刺山柑（可选）和几片新鲜罗勒叶。用少许盐和胡椒粉调味。'), 'nutrition' => '能量: 1300千焦（约310千卡）; 饱和脂肪: 6克（30%）; 碳水化合物（糖类）: 3克; 蛋白质: 12克'),
        'recipe/truffle-tagliolini' => array('title' => '白松露或黑松露细面 | LuxurEat', 'description' => '精致而令人回味无穷的头盘，是庆祝特殊场合的完美之选。新鲜的鸡蛋细面拌入黄油和帕玛森奶酪，再撒上大量的白松露或黑松露碎，带来令人难忘的香气体验。', 'lang' => 'zh', 'alternate' => 'en/recipe/truffle-tagliolini', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-truffle-tagliolini', 'image' => 'media/journal/recipe-truffle-tagliolini.webp', 'category' => '意式主食', 'totalTime' => 'PT25M', 'yield' => '2人份', 'ingredients' => array('250克意大利饺子（奶酪馅或蘑菇馅）', '30克黄油', '2汤匙鲜奶油', '4-5片新鲜黑松露', '1汤匙磨碎的帕玛森干酪', '新鲜切碎的欧芹适量', '盐和胡椒粉适量'), 'instructions' => array('煮馄饨：将一锅加盐的水烧开，然后按照包装上的说明煮馄饨（如果是新鲜的，则煮3-4分钟）。', '准备酱汁。在平底锅中，用小火融化黄油，加入奶油和一汤匙煮馄饨的水。搅拌至酱汁浓稠顺滑。', '将馄饨轻轻沥干水分，倒入盛有酱汁的锅中。加入帕玛森奶酪，翻炒1-2分钟。', '装饰盘子，最后放上几片新鲜黑松露和少许切碎的欧芹。'), 'nutrition' => '能量: 1750千焦（约420千卡）; 饱和脂肪: 9克（45%）; 碳水化合物（糖类）: 3克; 蛋白质: 14克'),
        'recipe/truffle-ravioli' => array('title' => '松露奶油酱馄饨 | LuxurEat', 'description' => '松露奶油酱汁馄饨，将新鲜意面的细腻口感与松露独特的香气完美融合。', 'lang' => 'zh', 'alternate' => 'en/recipe/truffle-ravioli', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-truffle-ravioli', 'image' => 'media/journal/recipe-truffle-ravioli.webp', 'category' => '意式主食', 'totalTime' => 'PT25M', 'yield' => '2人份', 'ingredients' => array('250克意大利饺子（奶酪馅或蘑菇馅）', '30克黄油', '2汤匙鲜奶油', '4-5片新鲜黑松露', '1汤匙磨碎的帕玛森干酪', '新鲜切碎的欧芹适量', '盐和胡椒粉适量'), 'instructions' => array('煮馄饨：将一锅加盐的水烧开，然后按照包装上的说明煮馄饨（如果是新鲜的，则煮3-4分钟）。', '准备酱汁。在平底锅中，用小火融化黄油，加入奶油和一汤匙煮馄饨的水。搅拌至酱汁浓稠顺滑。', '将馄饨轻轻沥干水分，倒入盛有酱汁的锅中。加入帕玛森奶酪，翻炒1-2分钟。', '装饰盘子，最后放上几片新鲜黑松露和少许切碎的欧芹。'), 'nutrition' => '能量: 1750千焦（约420千卡）; 饱和脂肪: 9克（45%）; 碳水化合物（糖类）: 3克; 蛋白质: 14克'),
        'recipe/black-truffle-risotto' => array('title' => '黑松露烩饭 | LuxurEat', 'description' => '黑松露烩饭将奶油米饭的香滑口感与松露的浓郁风味完美结合，成就了一道制作简单却又精致美味的佳肴。', 'lang' => 'zh', 'alternate' => 'en/recipe/black-truffle-risotto', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-black-truffle-risotto', 'image' => 'media/journal/recipe-black-truffle-risotto.webp', 'category' => '意式主食', 'totalTime' => 'PT30M', 'yield' => '2人份', 'ingredients' => array('160克卡纳罗利米', '20克黄油', '1汤匙特级初榨橄榄油', '30克磨碎的帕玛森干酪', '半个小洋葱（或青葱）', '50毫升干白葡萄酒', '4-5片新鲜黑松露薄片', '盐和胡椒粉适量'), 'instructions' => array('将洋葱切碎，放入平底锅中，加入黄油和少许油，用小火炒至变色。', '烘烤：加入卡纳罗利米，翻炒2-3分钟，直至米粒变得透明。', '脱釉：倒入白葡萄酒，让其完全蒸发。', '烹煮时，逐渐加入热肉汤，一次一勺，并不断搅拌。继续烹煮约15-18分钟。', '关火后，加入磨碎的帕玛森奶酪和一小块黄油，搅拌至顺滑浓稠。', '装饰盘子，最后撒上新鲜黑松露碎屑和少许胡椒粉。'), 'nutrition' => '能量: 1800千焦（约430千卡）; 饱和脂肪: 8克（40%）; 碳水化合物（糖类）: 2克; 蛋白质: 10克'),
        'recipe/mushroom-soup' => array('title' => '奶油蘑菇浓汤 | LuxurEat', 'description' => '一道温暖舒适的开胃菜，非常适合秋日享用。这款奶油蘑菇汤口感顺滑，散发着浓郁的森林香气，搭配金黄酥脆的烤面包丁或淋上少许松露油，风味更佳。', 'lang' => 'zh', 'alternate' => 'en/recipe/mushroom-soup', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-mushroom-soup', 'image' => 'media/journal/recipe-mushroom-soup.webp', 'category' => '意式主食', 'totalTime' => 'PT35M', 'yield' => '2人份', 'ingredients' => array('300克混合新鲜蘑菇（香菇、牛肝菌或小菇）', '1个中等大小的土豆', '半个洋葱', '1瓣大蒜', '2汤匙特级初榨橄榄油', '400毫升热蔬菜汤', '2汤匙鲜奶油（可选）', '盐和胡椒粉适量', '新鲜欧芹碎，用于装饰', '烤面包丁，用于佐餐'), 'instructions' => array('准备食材。用湿布擦拭蘑菇，然后切片。土豆去皮，切成小丁。洋葱和大蒜切碎。', '翻炒。在平底锅中加热橄榄油，将洋葱和大蒜翻炒2-3分钟。加入蘑菇和土豆，继续翻炒约5分钟，让各种食材的味道融合。', '烹煮。倒入热蔬菜汤，盖上盖子，用中火慢炖约20分钟，直到蔬菜变软。', '搅拌。离火，用手持搅拌机将所有食材搅拌至顺滑浓稠。如果想要更浓郁的口感，可以加入奶油并搅拌均匀。', '调整口味后即可享用。用盐和胡椒调味，撒上切碎的欧芹装饰，趁热配上金黄酥脆的面包丁或淋上少许松露油。'), 'nutrition' => '能量: 870千焦（约210千卡）; 饱和脂肪: 2克（10%）; 碳水化合物（糖类）: 14克（其中4克为西葫芦）; 蛋白质: 6克'),
        'recipe/beef-carpaccio-scallop-truffle' => array('title' => '扇贝松露牛肉薄片 | LuxurEat', 'description' => '牛肉薄片配扇贝和松露，将生牛肉的浓郁、扇贝的鲜嫩与黑松露的馥郁香气完美融合，是一道优雅而赏心悦目的菜肴。', 'lang' => 'zh', 'alternate' => 'en/recipe/beef-carpaccio-scallop-truffle', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-beef-carpaccio-scallop-truffle', 'image' => 'media/journal/recipe-beef-carpaccio-scallop-truffle.webp', 'category' => '第二道主食', 'totalTime' => 'PT15M', 'yield' => '2人份', 'ingredients' => array('120克牛肉薄片（极薄片）', '4个新鲜扇贝', '4-5片黑松露', '1汤匙特级初榨橄榄油', '1茶匙柠檬汁', '盐和胡椒粉适量', '几片混合沙拉蔬菜叶（例如混合蔬菜或芝麻菜）', '几滴绿色酱汁（可选）'), 'instructions' => array('准备扇贝：在不粘锅中倒入少许油，轻轻加热，将扇贝两面各煎1分钟，保持中心柔软。', '将牛肉薄片均匀地铺在平盘上，形成一层。', '将扇贝放在生牛肉片的中央。', '淋上少许橄榄油和柠檬汁，撒上盐和胡椒粉。最后以黑松露碎屑和沙拉叶装饰，如有需要，再加几滴青莎莎酱或豌豆奶油点缀。'), 'nutrition' => '能量: 850千焦（约200千卡）; 饱和脂肪: 2克（10%）; 碳水化合物（糖类）: 1克; 蛋白质: 22克'),
        'recipe/shrimp-tartare-truffle' => array('title' => '脆爽蔬菜松露虾仁鞑靼 | LuxurEat', 'description' => '一道清新精致的菜肴，生虾的鲜甜与蔬菜的爽脆、松露的浓郁香气完美融合，兼具视觉美感和味觉享受。', 'lang' => 'zh', 'alternate' => 'en/recipe/shrimp-tartare-truffle', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-shrimp-tartare-truffle', 'image' => 'media/journal/recipe-shrimp-tartare-truffle.webp', 'category' => '第二道主食', 'totalTime' => 'PT20M', 'yield' => '2人份', 'ingredients' => array('200克新鲜红虾，去壳冷冻', '4-5片新鲜黑松露', '6个樱桃番茄', '半根黄瓜', '¼个黄甜椒', '半个酸橙', '1汤匙特级初榨橄榄油', '盐和胡椒粉适量', '几片沙拉叶和一些可食用花卉（用于装饰）'), 'instructions' => array('准备虾仁：用刀将虾仁切碎，直至达到细腻但不过于浓稠的状态。用橄榄油、青柠汁、盐和胡椒粉调味。', '将黄瓜、小番茄和甜椒切成非常小的丁，拌成色彩鲜艳、口感爽脆的混合蔬菜。', '用糕点切割器组装：底部放上蔬菜，然后将虾仁鞑靼放在上面。', '用松露片、可食用花卉、少许油和几滴香醋浓缩汁或绿色乳液（可选）进行装饰。'), 'nutrition' => '能量: 600千焦（约145千卡）; 饱和脂肪: 1克（5%）; 碳水化合物（糖类）: 2克; 蛋白质: 14克'),
        'recipe/sweet-bread-butter-caviar' => array('title' => '甜面包配黄油和鱼子酱 | LuxurEat', 'description' => '甜面包配黄油和鱼子酱是一种优雅的小食，柔软香甜的奶油蛋卷面包、醇厚的黄油与鱼子酱的鲜美风味完美融合。', 'lang' => 'zh', 'alternate' => 'en/recipe/sweet-bread-butter-caviar', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-sweet-bread-butter-caviar', 'image' => 'media/journal/recipe-sweet-bread-butter-caviar.webp', 'category' => '甜点食谱', 'totalTime' => 'PT10M', 'yield' => '4人份', 'ingredients' => array('4块甜面包，例如奶油蛋卷面包', '40克优质黄油（最好是无盐黄油）', '20克鱼子酱（例如鲟鱼子酱或Beluga鱼子酱）', '少许糖粉（可选，用于装饰）'), 'instructions' => array('将奶油蛋卷面包切成4块立方体或厚片，保持面包柔软。', '将黄油在室温下软化，然后均匀涂抹在面包上。', '将鱼子酱轻轻放在每块涂了黄油的面包上。', '置于优雅的盘子上。如果想增强对比度，可以轻轻撒上糖粉。'), 'nutrition' => '能量: 720千焦（约170千卡）; 饱和脂肪: 5克（25%）; 碳水化合物（糖类）: 10克; 蛋白质: 5克'),
        'recipe/truffle-tiramisu' => array('title' => '松露提拉米苏 | LuxurEat', 'description' => '松露提拉米苏是传统甜点的精致演绎，将经典提拉米苏的绵密奶香与松露的浓郁香气融合，呈现独特而优雅的风味。', 'lang' => 'zh', 'alternate' => 'en/recipe/truffle-tiramisu', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-truffle-tiramisu', 'image' => 'media/journal/recipe-truffle-tiramisu.webp', 'category' => '甜点食谱', 'totalTime' => 'PT30M', 'yield' => '4人份', 'ingredients' => array('250克马斯卡彭奶酪', '2个新鲜鸡蛋（蛋黄和蛋白分开）', '60克糖', '100克手指饼干', '100毫升浓缩咖啡', '1汤匙咖啡利口酒（可选）', '5-6片薄薄的黑松露片', '1茶匙松露油（可选，用于增强香气）', '适量无糖可可粉', '饼干或巧克力片，用于装饰'), 'instructions' => array('准备咖啡：将咖啡煮好后放凉。如果需要，可以加入利口酒。', '制作马斯卡彭松露奶油：将蛋黄和糖打发至颜色变浅，加入马斯卡彭奶酪并轻轻搅拌。另将蛋白打发至硬性发泡，从底部向上拌入蛋黄混合物，最后淋上少许松露油。', '将浸泡过咖啡的手指饼干和马斯卡彭奶油交替铺在模具或糕点圈中，并在每层之间放入薄薄的松露片。', '最后铺上一层奶油，撒上无糖可可粉，再用松露碎屑和酥脆饼干屑装饰。', '放入冰箱冷藏至少2小时后再食用。'), 'nutrition' => '能量: 1300千焦（约310千卡）; 饱和脂肪: 7克（35%）; 碳水化合物（糖类）: 20克; 蛋白质: 7克'),
        'recipe/olive-bruschetta' => array('title' => '番茄罗勒意式烤面包 | LuxurEat', 'description' => '成熟番茄、烤面包、蒜与特级初榨橄榄油构成最经典的意式前菜之一。重点在于面包的酥脆、番茄的新鲜度，以及出餐前加入的橄榄油果香。', 'lang' => 'zh', 'alternate' => 'en/recipe/olive-bruschetta', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-olive-bruschetta', 'image' => 'media/journal/recipe-olive-bruschetta.webp', 'category' => '橄榄油食谱', 'totalTime' => 'PT15M', 'yield' => '4人份', 'ingredients' => array('乡村面包160克，切4片', '成熟番茄400克', '特级初榨橄榄油30克（约33毫升）', '蒜1瓣（约5克）', '新鲜罗勒8克', '细盐2克', '现磨黑胡椒适量'), 'instructions' => array('番茄洗净、擦干并切成约1厘米小丁。加入20克橄榄油、盐和撕碎的罗勒，轻轻拌匀后静置10分钟。', '面包在烤箱、烤架或干燥平底锅中烤至两面金黄且表面酥脆。', '趁热用切开的蒜瓣轻擦面包表面，不要反复摩擦，以免蒜味压过番茄和橄榄油。', '将番茄沥去过多汁液后铺在面包上，淋剩余10克橄榄油，磨少量黑胡椒，立即上桌。'), 'nutrition' => '能量: 约850千焦 / 205千卡; 脂肪: 约9克; 其中饱和脂肪: 约1.5克; 碳水化合物: 约24克; 其中糖: 约4克; 蛋白质: 约5克; 膳食纤维: 约2.5克; 钠: 约390毫克'),
        'recipe/olive-pasta' => array('title' => '蒜香辣椒橄榄油意面 | LuxurEat', 'description' => '经典的 蒜香辣椒橄榄油意面 依靠蒜、辣椒、特级初榨橄榄油和富含淀粉的面水形成轻薄乳化，而不是用大量油把意面浸湿。', 'lang' => 'zh', 'alternate' => 'en/recipe/olive-pasta', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-olive-pasta', 'image' => 'media/journal/recipe-olive-aglio-olio.webp', 'category' => '橄榄油食谱', 'totalTime' => 'PT20M', 'yield' => '4人份', 'ingredients' => array('干意大利细面 320克', '特级初榨橄榄油60克（约66毫升）', '蒜4瓣（约20克），切薄片', '干辣椒1–2个，或辣椒碎1–2克', '新鲜欧芹12克，切碎，可选但推荐', '细盐约6克，用于煮面水', '保留煮面水约150毫升'), 'instructions' => array('在充足沸水中加盐，放入意面，煮至比包装标示的最佳嚼劲时间少约1分钟，舀出约150毫升面水备用。', '冷锅加入橄榄油和蒜片，以中低火缓慢加热。蒜应逐渐释放香气并变成浅金色，不要炸至深褐。', '加入辣椒，继续低火加热数十秒。', '将意面直接转入锅中，加入约80毫升面水，以中火快速翻拌。', '根据需要少量补充面水，使橄榄油和淀粉水形成乳化，并均匀附着在面条表面。', '当意面达到理想嚼劲、锅底几乎没有游离水分时关火，加入欧芹，翻拌后立即装盘。'), 'nutrition' => '能量: 约1810千焦 / 435千卡; 脂肪: 约16克; 其中饱和脂肪: 约2.5克; 碳水化合物: 约59克; 其中糖: 约3克; 蛋白质: 约11克; 膳食纤维: 约3克; 钠: 取决于煮面水盐度和沥水程度'),
        'recipe/pizza-margherita' => array('title' => '经典玛格丽特披萨 | LuxurEat', 'description' => '以耐心发酵的面团、番茄、马苏里拉奶酪与罗勒，完成一张配料克制、饼边轻盈的经典披萨。', 'lang' => 'zh', 'alternate' => 'en/recipe/pizza-margherita', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-pizza-margherita', 'image' => 'media/journal/recipe-pizza-margherita.webp', 'category' => '披萨学院', 'totalTime' => 'PT30M', 'yield' => '2张小披萨', 'ingredients' => array('500克披萨面粉', '325克水', '10克盐', '1克干酵母', '250克番茄碎', '200克马苏里拉奶酪', '罗勒与特级初榨橄榄油'), 'instructions' => array('混合面粉、水和酵母，静置20分钟后加入盐，揉至面团光滑。', '室温发酵后分割成两份，冷藏熟成8—24小时。', '回温后轻柔展开面团，保留饼边气泡，铺上番茄与奶酪。', '以烤箱可达到的最高温度烘烤至饼边膨起上色，出炉后加入罗勒与橄榄油。'), 'nutrition' => '能量: 约2850千焦（约680千卡/张）; 脂肪: 约19克; 碳水化合物: 约98克; 蛋白质: 约28克'),
        'recipe/gelato-classic' => array('title' => '经典意式手工冰淇淋 | LuxurEat', 'description' => '以均衡甜度、细腻质地与清晰风味呈现经典意式手工冰淇淋。', 'lang' => 'zh', 'alternate' => 'en/recipe/gelato-classic', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-gelato-classic', 'image' => 'media/journal/recipe-gelato-classic.webp', 'category' => '意式手工冰淇淋', 'totalTime' => 'PT35M', 'yield' => '6人份', 'ingredients' => array('550克全脂牛奶', '150克淡奶油', '100克糖', '30克脱脂奶粉', '一小撮盐'), 'instructions' => array('混合糖与奶粉，缓慢加入牛奶和淡奶油并搅匀。', '加热至82°C左右后离火，加入盐并充分乳化。', '快速降温并冷藏至少4小时，让基底成熟。', '倒入冰淇淋机搅冻，完成后短时冷冻定型；食用前稍微回温。'), 'nutrition' => '能量: 约870千焦（约208千卡/份）; 脂肪: 约12克; 碳水化合物: 约20克; 蛋白质: 约6克'),
        'en/recipe/truffle-eggs' => array('title' => 'Truffle Eggs | LuxurEat', 'description' => 'Truffle eggs bring together the freshness of eggs and the unmistakable aroma of truffle. Ideal for breakfast, brunch, or a refined appetizer, this quick recipe delivers an elegant texture and deeply fragrant finish.', 'lang' => 'en', 'alternate' => 'recipe/truffle-eggs', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-truffle-eggs', 'image' => 'media/journal/recipe-truffle-eggs.webp', 'category' => 'Breakfast Recipe', 'totalTime' => 'PT10M', 'yield' => '1 serving', 'ingredients' => array('2 fresh eggs', '1 teaspoon extra-virgin olive oil or a small knob of butter', '4–5 thin slices of black truffle', 'A few fresh parsley leaves (optional)'), 'instructions' => array('Heat a little oil or a small knob of butter in a non-stick pan.', 'Crack in the eggs gently and cook over medium-low heat, keeping the yolks soft.', 'Season with a little salt and pepper.', 'Just before the eggs are ready, arrange the truffle slices on top and let the heat release their aroma.'), 'nutrition' => 'Energy: 950 kJ (about 225 kcal); Saturated fat: 5 g (25%); Carbohydrates (sugars): 1 g; Protein: 12 g'),
        'en/recipe/truffle-toast' => array('title' => 'Poached Egg and Truffle Toast | LuxurEat', 'description' => 'Crisp toast with poached egg and truffle is a refined table bite, perfect for entertaining or an elegant Sunday brunch. Golden bread, silky egg, and deep truffle aroma create an irresistible balance of flavor and texture.', 'lang' => 'en', 'alternate' => 'recipe/truffle-toast', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-truffle-toast', 'image' => 'media/journal/recipe-truffle-toast.webp', 'category' => 'Breakfast Recipe', 'totalTime' => 'PT15M', 'yield' => '2 servings', 'ingredients' => array('4 slices country bread or baguette', '2 fresh eggs', '1 tablespoon white vinegar', '2 tablespoons fresh spreadable cheese, such as robiola or ricotta', '5–6 thin slices of black truffle', '1 teaspoon capers (optional)', 'Fresh basil leaves', 'Extra-virgin olive oil, as needed', 'Salt and pepper, to taste'), 'instructions' => array('Toast the bread until crisp in a hot grill pan or non-stick pan.', 'Poach the eggs: bring a pan of water and the vinegar to a gentle boil. Stir the water into a whirlpool, slide an egg into the center, and cook for 2–3 minutes until the white is set and the yolk remains soft.', 'Assemble the toast: spread the cheese over each slice, add the poached egg, and finish with the truffle slices.', 'Garnish with a little olive oil, capers if using, and fresh basil. Season lightly with salt and pepper.'), 'nutrition' => 'Energy: 1,300 kJ (about 310 kcal); Saturated fat: 6 g (30%); Carbohydrates (sugars): 3 g; Protein: 12 g'),
        'en/recipe/truffle-tagliolini' => array('title' => 'Tagliolini with White or Black Truffle | LuxurEat', 'description' => 'An elegant, memorable first course made for special occasions. Fresh egg pasta is tossed with butter and Parmesan, then finished generously with white or black truffle for an unforgettable aroma.', 'lang' => 'en', 'alternate' => 'recipe/truffle-tagliolini', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-truffle-tagliolini', 'image' => 'media/journal/recipe-truffle-tagliolini.webp', 'category' => 'First Courses', 'totalTime' => 'PT25M', 'yield' => '2 servings', 'ingredients' => array('250 g filled pasta, with cheese or mushroom filling', '30 g butter', '2 tablespoons fresh cream', '4–5 slices fresh black truffle', '1 tablespoon grated Parmesan', 'Fresh chopped parsley, as needed', 'Salt and pepper, to taste'), 'instructions' => array('Bring a pan of salted water to the boil and cook the pasta according to the package directions, or for 3–4 minutes if fresh.', 'Melt the butter over low heat. Add the cream and one tablespoon of pasta water, stirring until smooth and thickened.', 'Drain the pasta gently and add it to the sauce. Stir in the Parmesan and toss for 1–2 minutes.', 'Plate and finish with fresh black truffle slices and a little chopped parsley.'), 'nutrition' => 'Energy: 1,750 kJ (about 420 kcal); Saturated fat: 9 g (45%); Carbohydrates (sugars): 3 g; Protein: 14 g'),
        'en/recipe/truffle-ravioli' => array('title' => 'Ravioli with Truffle Cream Sauce | LuxurEat', 'description' => 'Ravioli with truffle cream sauce brings together the delicacy of fresh pasta and the unmistakable aroma of truffle.', 'lang' => 'en', 'alternate' => 'recipe/truffle-ravioli', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-truffle-ravioli', 'image' => 'media/journal/recipe-truffle-ravioli.webp', 'category' => 'First Courses', 'totalTime' => 'PT25M', 'yield' => '2 servings', 'ingredients' => array('250 g ravioli, with cheese or mushroom filling', '30 g butter', '2 tablespoons fresh cream', '4–5 slices fresh black truffle', '1 tablespoon grated Parmesan', 'Fresh chopped parsley, as needed', 'Salt and pepper, to taste'), 'instructions' => array('Bring a pan of salted water to the boil and cook the ravioli according to the package directions, or for 3–4 minutes if fresh.', 'Melt the butter over low heat. Add the cream and one tablespoon of pasta water, stirring until smooth and thickened.', 'Drain the ravioli gently and add them to the sauce. Stir in the Parmesan and toss for 1–2 minutes.', 'Plate and finish with fresh black truffle slices and a little chopped parsley.'), 'nutrition' => 'Energy: 1,750 kJ (about 420 kcal); Saturated fat: 9 g (45%); Carbohydrates (sugars): 3 g; Protein: 14 g'),
        'en/recipe/black-truffle-risotto' => array('title' => 'Black Truffle Risotto | LuxurEat', 'description' => 'Black truffle risotto combines the silky richness of creamy rice with the intense flavor of truffle in a dish that is simple to make yet refined.', 'lang' => 'en', 'alternate' => 'recipe/black-truffle-risotto', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-black-truffle-risotto', 'image' => 'media/journal/recipe-black-truffle-risotto.webp', 'category' => 'First Courses', 'totalTime' => 'PT30M', 'yield' => '2 servings', 'ingredients' => array('160 g Carnaroli rice', '20 g butter', '1 tablespoon extra-virgin olive oil', '30 g grated Parmesan', '½ small onion or shallot', '50 ml dry white wine', '4–5 thin slices fresh black truffle', 'Salt and pepper, to taste'), 'instructions' => array('Finely chop the onion and soften it over low heat with the butter and a little oil.', 'Add the rice and toast for 2–3 minutes, until the grains become translucent.', 'Pour in the white wine and let it evaporate completely.', 'Add hot stock gradually, one ladle at a time, stirring continuously. Cook for about 15–18 minutes.', 'Remove from the heat and stir in the Parmesan and a small knob of butter until smooth and creamy.', 'Plate and finish with fresh black truffle and a little pepper.'), 'nutrition' => 'Energy: 1,800 kJ (about 430 kcal); Saturated fat: 8 g (40%); Carbohydrates (sugars): 2 g; Protein: 10 g'),
        'en/recipe/mushroom-soup' => array('title' => 'Creamy Mushroom Soup | LuxurEat', 'description' => 'A warm and comforting first course for autumn. This silky mushroom soup carries deep woodland aromas and is especially good with golden croutons or a drizzle of truffle oil.', 'lang' => 'en', 'alternate' => 'recipe/mushroom-soup', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-mushroom-soup', 'image' => 'media/journal/recipe-mushroom-soup.webp', 'category' => 'First Courses', 'totalTime' => 'PT35M', 'yield' => '2 servings', 'ingredients' => array('300 g mixed fresh mushrooms, such as shiitake, porcini, or button mushrooms', '1 medium potato', '½ onion', '1 garlic clove', '2 tablespoons extra-virgin olive oil', '400 ml hot vegetable stock', '2 tablespoons fresh cream (optional)', 'Salt and pepper, to taste', 'Fresh chopped parsley, to garnish', 'Croutons, to serve'), 'instructions' => array('Wipe the mushrooms with a damp cloth and slice them. Peel and dice the potato; finely chop the onion and garlic.', 'Heat the olive oil and sauté the onion and garlic for 2–3 minutes. Add the mushrooms and potato and cook for about 5 minutes.', 'Pour in the hot vegetable stock, cover, and simmer over medium heat for about 20 minutes, until tender.', 'Remove from the heat and blend until smooth. Stir in the cream for a richer texture, if desired.', 'Season with salt and pepper, garnish with parsley, and serve hot with golden croutons or a drizzle of truffle oil.'), 'nutrition' => 'Energy: 870 kJ (about 210 kcal); Saturated fat: 2 g (10%); Carbohydrates (sugars): 14 g (including 4 g sugars); Protein: 6 g'),
        'en/recipe/beef-carpaccio-scallop-truffle' => array('title' => 'Beef Carpaccio with Scallops and Truffle | LuxurEat', 'description' => 'An elegant dish that brings together the rich flavor of thinly sliced beef, the tenderness of scallops, and the unmistakable fragrance of black truffle.', 'lang' => 'en', 'alternate' => 'recipe/beef-carpaccio-scallop-truffle', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-beef-carpaccio-scallop-truffle', 'image' => 'media/journal/recipe-beef-carpaccio-scallop-truffle.webp', 'category' => 'Main Courses', 'totalTime' => 'PT15M', 'yield' => '2 servings', 'ingredients' => array('120 g very thinly sliced beef carpaccio', '4 fresh scallops', '4–5 slices black truffle', '1 tablespoon extra-virgin olive oil', '1 teaspoon lemon juice', 'Salt and pepper, to taste', 'A few mixed salad leaves, such as mesclun or rocket', 'A few drops green sauce (optional)'), 'instructions' => array('Warm a little oil in a non-stick pan and sear the scallops for 1 minute on each side, keeping the centers tender.', 'Arrange the beef slices evenly in a single layer on a flat plate.', 'Place the scallops in the center of the beef carpaccio.', 'Drizzle with olive oil and lemon juice, then season with salt and pepper. Finish with black truffle, salad leaves, and, if desired, a few drops of green sauce or pea cream.'), 'nutrition' => 'Energy: 850 kJ (about 200 kcal); Saturated fat: 2 g (10%); Carbohydrates (sugars): 1 g; Protein: 22 g'),
        'en/recipe/shrimp-tartare-truffle' => array('title' => 'Shrimp Tartare with Crisp Vegetables and Truffle | LuxurEat', 'description' => 'A fresh, refined dish in which the sweetness of raw shrimp meets crisp vegetables and the deep aroma of truffle, balancing visual elegance with bright flavor.', 'lang' => 'en', 'alternate' => 'recipe/shrimp-tartare-truffle', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-shrimp-tartare-truffle', 'image' => 'media/journal/recipe-shrimp-tartare-truffle.webp', 'category' => 'Main Courses', 'totalTime' => 'PT20M', 'yield' => '2 servings', 'ingredients' => array('200 g fresh red shrimp, peeled and frozen', '4–5 slices fresh black truffle', '6 cherry tomatoes', '½ cucumber', '¼ yellow bell pepper', '½ lime', '1 tablespoon extra-virgin olive oil', 'Salt and pepper, to taste', 'Salad leaves and edible flowers, to garnish'), 'instructions' => array('Finely chop the shrimp with a knife until delicate but not pasty. Season with olive oil, lime juice, salt, and pepper.', 'Cut the cucumber, cherry tomatoes, and yellow pepper into very small dice, creating a colorful, crisp vegetable mixture.', 'Use a ring mould to assemble the tartare, placing the vegetables at the base and the shrimp tartare on top.', 'Finish with truffle slices, edible flowers, a little oil, and, if desired, a few drops of balsamic reduction or green emulsion.'), 'nutrition' => 'Energy: 600 kJ (about 145 kcal); Saturated fat: 1 g (5%); Carbohydrates (sugars): 2 g; Protein: 14 g'),
        'en/recipe/sweet-bread-butter-caviar' => array('title' => 'Sweet Bread with Butter and Caviar | LuxurEat', 'description' => 'Sweet bread with butter and caviar is an elegant bite in which soft brioche, rich butter, and savory caviar create a distinctive contrast of sweetness and salinity.', 'lang' => 'en', 'alternate' => 'recipe/sweet-bread-butter-caviar', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-sweet-bread-butter-caviar', 'image' => 'media/journal/recipe-sweet-bread-butter-caviar.webp', 'category' => 'Dessert Recipe', 'totalTime' => 'PT10M', 'yield' => '4 servings', 'ingredients' => array('4 pieces sweet bread, such as brioche', '40 g high-quality butter, preferably unsalted', '20 g caviar, such as sturgeon or Beluga caviar', 'A little icing sugar, optional, to garnish'), 'instructions' => array('Cut the brioche into 4 cubes or thick slices, keeping the bread soft.', 'Soften the butter at room temperature and spread it evenly over the bread.', 'Gently place the caviar over each buttered piece of bread.', 'Arrange on an elegant plate and, for a stronger sweet-salty contrast, finish with a very light dusting of icing sugar.'), 'nutrition' => 'Energy: 720 kJ (about 170 kcal); Saturated fat: 5 g (25%); Carbohydrates (sugars): 10 g; Protein: 5 g'),
        'en/recipe/truffle-tiramisu' => array('title' => 'Truffle Tiramisu | LuxurEat', 'description' => 'Truffle tiramisu is a refined interpretation of the traditional dessert, combining silky mascarpone with the deep aroma of truffle for an unexpected, elegant finish.', 'lang' => 'en', 'alternate' => 'recipe/truffle-tiramisu', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-truffle-tiramisu', 'image' => 'media/journal/recipe-truffle-tiramisu.webp', 'category' => 'Dessert Recipe', 'totalTime' => 'PT30M', 'yield' => '4 servings', 'ingredients' => array('250 g mascarpone', '2 fresh eggs, yolks and whites separated', '60 g sugar', '100 g ladyfingers', '100 ml espresso', '1 tablespoon coffee liqueur, optional', '5–6 thin slices black truffle', '1 teaspoon truffle oil, optional, to intensify the aroma', 'Unsweetened cocoa powder, as needed', 'Biscuits or chocolate shards, to decorate'), 'instructions' => array('Prepare the coffee and leave it to cool. Add the liqueur if desired.', 'Beat the egg yolks with the sugar until pale, then gently mix in the mascarpone. In a separate bowl, whisk the egg whites to stiff peaks and fold them into the mascarpone mixture from the bottom upward. Finish with a little truffle oil.', 'Alternate coffee-soaked ladyfingers and mascarpone cream in a mould or pastry ring, adding thin truffle slices between the layers.', 'Finish with a layer of cream and unsweetened cocoa, then decorate with truffle shavings and crisp biscuit crumbs.', 'Refrigerate for at least 2 hours before serving.'), 'nutrition' => 'Energy: 1,300 kJ (about 310 kcal); Saturated fat: 7 g (35%); Carbohydrates (sugars): 20 g; Protein: 7 g'),
        'en/recipe/olive-bruschetta' => array('title' => 'Tomato and Basil Bruschetta | LuxurEat', 'description' => 'Ripe tomatoes, toasted bread, garlic and extra-virgin olive oil make one of Italy’s classic antipasti. Crisp bread, fresh tomato and the fruitiness of the finishing oil are the essentials.', 'lang' => 'en', 'alternate' => 'recipe/olive-bruschetta', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-olive-bruschetta', 'image' => 'media/journal/recipe-olive-bruschetta.webp', 'category' => 'Olive Oil Recipes', 'totalTime' => 'PT15M', 'yield' => 'Serves 4', 'ingredients' => array('160 g country bread, cut into 4 slices', '400 g ripe tomatoes', '30 g extra-virgin olive oil (about 33 ml)', '1 garlic clove (about 5 g)', '8 g fresh basil', '2 g fine salt', 'Freshly ground black pepper'), 'instructions' => array('Wash and dry the tomatoes, then cut into 1 cm dice. Mix gently with 20 g of the oil, the salt and torn basil; rest for 10 minutes.', 'Toast the bread in an oven, on a grill or in a dry frying pan until golden and crisp on both sides.', 'While hot, rub each slice lightly with the cut garlic. Do not over-rub or the garlic will dominate.', 'Drain excess tomato juice, spoon the mixture over the bread, drizzle with the remaining 10 g oil, add black pepper and serve immediately.'), 'nutrition' => 'Energy: About 850 kJ / 205 kcal; Fat: About 9 g; of which saturates: About 1.5 g; Carbohydrate: About 24 g; of which sugars: About 4 g; Protein: About 5 g; Fibre: About 2.5 g; Sodium: About 390 mg'),
        'en/recipe/olive-pasta' => array('title' => 'Spaghetti with Garlic, Olive Oil and Chilli | LuxurEat', 'description' => 'Classic Aglio, Olio e Peperoncino uses garlic, chilli, extra-virgin olive oil and starchy pasta water to form a light emulsion rather than soaking the pasta in oil.', 'lang' => 'en', 'alternate' => 'recipe/olive-pasta', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-olive-pasta', 'image' => 'media/journal/recipe-olive-aglio-olio.webp', 'category' => 'Olive Oil Recipes', 'totalTime' => 'PT20M', 'yield' => 'Serves 4', 'ingredients' => array('320 g dried spaghetti', '60 g extra-virgin olive oil (about 66 ml)', '4 garlic cloves (about 20 g), thinly sliced', '1–2 dried chillies, or 1–2 g chilli flakes', '12 g fresh parsley, chopped, optional but recommended', 'About 6 g fine salt for the pasta water', 'About 150 ml reserved pasta water'), 'instructions' => array('Cook the pasta in plenty of salted boiling water until about 1 minute short of the package’s al dente time. Reserve about 150 ml pasta water.', 'Add the oil and garlic to a cold pan and warm slowly over medium-low heat. Let the garlic become pale gold, never dark brown.', 'Add the chilli and cook over low heat for a few seconds.', 'Transfer the pasta directly to the pan, add about 80 ml pasta water and toss briskly over medium heat.', 'Add small amounts of pasta water as needed so the oil and starch emulsify and coat the spaghetti.', 'When the pasta is al dente and almost no free liquid remains, turn off the heat, add parsley, toss and serve immediately.'), 'nutrition' => 'Energy: About 1,810 kJ / 435 kcal; Fat: About 16 g; of which saturates: About 2.5 g; Carbohydrate: About 59 g; of which sugars: About 3 g; Protein: About 11 g; Fibre: About 3 g; Sodium: Depends on pasta-water salinity and draining'),
        'en/recipe/pizza-margherita' => array('title' => 'Classic Margherita pizza | LuxurEat', 'description' => 'Patiently fermented dough, tomato, mozzarella and basil make a restrained classic with an airy rim and clear wheat flavour.', 'lang' => 'en', 'alternate' => 'recipe/pizza-margherita', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-pizza-margherita', 'image' => 'media/journal/recipe-pizza-margherita.webp', 'category' => 'Pizza Academy', 'totalTime' => 'PT30M', 'yield' => '2 small pizzas', 'ingredients' => array('500 g pizza flour', '325 g water', '10 g salt', '1 g dry yeast', '250 g crushed tomato', '200 g mozzarella', 'Basil and extra-virgin olive oil'), 'instructions' => array('Mix flour, water and yeast; rest for 20 minutes, add salt and knead until smooth.', 'Bulk-ferment, divide into two balls and cold-proof for 8–24 hours.', 'Bring to room temperature, open gently while preserving the rim, then add tomato and mozzarella.', 'Bake at the oven\'s highest temperature until risen and charred; finish with basil and olive oil.'), 'nutrition' => 'Energy: About 2,850 kJ (680 kcal) per pizza; Fat: About 19 g; Carbohydrate: About 98 g; Protein: About 28 g'),
        'en/recipe/gelato-classic' => array('title' => 'Classic artisan Gelato | LuxurEat', 'description' => 'Balanced sweetness, fine texture and clear flavour define this classic artisan Gelato.', 'lang' => 'en', 'alternate' => 'recipe/gelato-classic', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-gelato-classic', 'image' => 'media/journal/recipe-gelato-classic.webp', 'category' => 'Artisan Gelato', 'totalTime' => 'PT35M', 'yield' => '6 servings', 'ingredients' => array('550 g whole milk', '150 g cream', '100 g sugar', '30 g skimmed milk powder', 'A small pinch of salt'), 'instructions' => array('Combine sugar and milk powder, then whisk gradually into the milk and cream.', 'Heat to about 82°C, remove from the heat and emulsify with salt.', 'Cool rapidly and mature in the refrigerator for at least 4 hours.', 'Churn, freeze briefly to set and temper slightly before serving.'), 'nutrition' => 'Energy: About 870 kJ (208 kcal) per serving; Fat: About 12 g; Carbohydrate: About 20 g; Protein: About 6 g'),
        'recipe/olive-panzanella' => array('title' => '托斯卡纳面包沙拉 | LuxurEat', 'description' => '托斯卡纳面包沙拉 是托斯卡纳及意大利中部经典的陈面包沙拉。略微回软的面包吸收番茄、醋和特级初榨橄榄油的风味，形成清爽又保留结构感的夏季料理。', 'lang' => 'zh', 'alternate' => 'en/recipe/olive-panzanella', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-olive-panzanella', 'image' => 'media/journal/recipe-olive-panzanella.webp', 'category' => '橄榄油食谱', 'totalTime' => 'PT55M', 'yield' => '4人份', 'ingredients' => array('陈乡村面包240克', '成熟番茄500克', '黄瓜180克', '红洋葱80克', '新鲜罗勒12克', '特级初榨橄榄油40克（约44毫升）', '红酒醋20克', '冷饮用水约120毫升', '细盐3克', '现磨黑胡椒适量'), 'instructions' => array('面包切成约1厘米厚片或较大的块，均匀洒上冷水和约一半红酒醋。', '静置10–15分钟，使面包回软，但不要完全泡烂。', '番茄切块，黄瓜切片，红洋葱切薄片；洋葱过辣时可在冷水中浸泡10分钟后彻底沥干。', '轻轻挤去面包中过多水分，再用手撕成大小均匀的块。', '将面包、番茄、黄瓜、洋葱和罗勒混合。', '加入剩余红酒醋、橄榄油、盐和黑胡椒，轻轻拌匀。', '冷藏静置约30分钟。上桌前再次拌匀，并微调酸度和盐度。'), 'nutrition' => '能量: 约1160千焦 / 280千卡; 脂肪: 约12克; 其中饱和脂肪: 约2克; 碳水化合物: 约37克; 其中糖: 约7克; 蛋白质: 约7克; 膳食纤维: 约4克; 钠: 约530毫克'),
        'en/recipe/olive-panzanella' => array('title' => 'Tuscan Panzanella | LuxurEat', 'description' => 'Panzanella is Tuscany’s classic stale-bread salad. Softened bread absorbs tomato, vinegar and extra-virgin olive oil while retaining enough structure for a fresh summer dish.', 'lang' => 'en', 'alternate' => 'recipe/olive-panzanella', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-olive-panzanella', 'image' => 'media/journal/recipe-olive-panzanella.webp', 'category' => 'Olive Oil Recipes', 'totalTime' => 'PT55M', 'yield' => 'Serves 4', 'ingredients' => array('240 g stale country bread', '500 g ripe tomatoes', '180 g cucumber', '80 g red onion', '12 g fresh basil', '40 g extra-virgin olive oil (about 44 ml)', '20 g red-wine vinegar', 'About 120 ml cold potable water', '3 g fine salt', 'Freshly ground black pepper'), 'instructions' => array('Cut the bread into 1 cm slices or large pieces and sprinkle evenly with cold water and half the vinegar.', 'Rest for 10–15 minutes so the bread softens without becoming mushy.', 'Cut the tomatoes, slice the cucumber and thinly slice the onion. If the onion is too sharp, soak in cold water for 10 minutes and drain thoroughly.', 'Gently squeeze excess water from the bread and tear it into even pieces.', 'Combine bread, tomatoes, cucumber, onion and basil.', 'Add the remaining vinegar, oil, salt and pepper and toss gently.', 'Refrigerate for about 30 minutes. Toss again before serving and adjust acidity and salt.'), 'nutrition' => 'Energy: About 1,160 kJ / 280 kcal; Fat: About 12 g; of which saturates: About 2 g; Carbohydrate: About 37 g; of which sugars: About 7 g; Protein: About 7 g; Fibre: About 4 g; Sodium: About 530 mg'),
        'recipe/olive-pinzimonio' => array('title' => '意式生蔬菜配橄榄油蘸汁 | LuxurEat', 'description' => '意式生蔬菜配橄榄油蘸汁 以新鲜、脆爽的时令蔬菜搭配特级初榨橄榄油、盐、黑胡椒和少量柠檬汁，直接展现优质橄榄油的果香、苦味和辛香感。', 'lang' => 'zh', 'alternate' => 'en/recipe/olive-pinzimonio', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-olive-pinzimonio', 'image' => 'media/journal/recipe-olive-pinzimonio.webp', 'category' => '橄榄油食谱', 'totalTime' => 'PT20M', 'yield' => '4人份', 'ingredients' => array('胡萝卜160克', '西芹120克', '茴香球200克', '红甜椒150克', '小萝卜100克', '菊苣或红菊苣120克', '特级初榨橄榄油60克（约66毫升）', '新鲜柠檬汁20克', '细盐2克', '现磨黑胡椒适量'), 'instructions' => array('所有蔬菜在流动饮用水下充分洗净并彻底擦干。', '胡萝卜、西芹、茴香和甜椒切成长条，小萝卜对半切，菊苣分成适合手持的叶片。', '将橄榄油、柠檬汁、盐和黑胡椒放入小碗，用叉子快速搅拌形成暂时乳化的蘸汁。', '将蔬菜分类摆放在冷盘中，蘸汁按人数分装成小碗，现蘸现食。'), 'nutrition' => '能量: 约790千焦 / 190千卡; 脂肪: 约15克; 其中饱和脂肪: 约2克; 碳水化合物: 约13克; 其中糖: 约7克; 蛋白质: 约3克; 膳食纤维: 约5克; 钠: 约300毫克'),
        'en/recipe/olive-pinzimonio' => array('title' => 'Italian Raw Vegetables with Olive-Oil Dip | LuxurEat', 'description' => 'Pinzimonio pairs crisp seasonal vegetables with extra-virgin olive oil, salt, pepper and a little lemon, showing the oil’s fruit, bitterness and pepperiness with almost no cooking.', 'lang' => 'en', 'alternate' => 'recipe/olive-pinzimonio', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-olive-pinzimonio', 'image' => 'media/journal/recipe-olive-pinzimonio.webp', 'category' => 'Olive Oil Recipes', 'totalTime' => 'PT20M', 'yield' => 'Serves 4', 'ingredients' => array('160 g carrots', '120 g celery', '200 g fennel bulb', '150 g red sweet pepper', '100 g radishes', '120 g chicory or radicchio', '60 g extra-virgin olive oil (about 66 ml)', '20 g fresh lemon juice', '2 g fine salt', 'Freshly ground black pepper'), 'instructions' => array('Wash all vegetables thoroughly under potable running water and dry completely.', 'Cut carrots, celery, fennel and pepper into batons, halve the radishes and separate chicory into hand-held leaves.', 'Whisk the oil, lemon juice, salt and pepper with a fork to make a temporary emulsion.', 'Arrange the vegetables by type on a chilled platter, divide the dip into individual bowls and dip only when eating.'), 'nutrition' => 'Energy: About 790 kJ / 190 kcal; Fat: About 15 g; of which saturates: About 2 g; Carbohydrate: About 13 g; of which sugars: About 7 g; Protein: About 3 g; Fibre: About 5 g; Sodium: About 300 mg'),
        'recipe/light-fennel-orange-salad' => array('title' => '西西里茴香橙子黑橄榄沙拉 | LuxurEat', 'description' => '清脆茴香、鲜甜橙子与黑橄榄组成西西里风格沙拉，以橙汁和特级初榨橄榄油完成清爽调味。', 'lang' => 'zh', 'alternate' => 'en/recipe/light-fennel-orange-salad', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-light-fennel-orange-salad', 'image' => 'media/journal/recipe-light-fennel-orange-salad.webp', 'category' => '健康轻食', 'totalTime' => 'PT20M', 'yield' => '4人份', 'ingredients' => array('茴香球500克', '橙子400克（约3个，以去皮后重量计）', '去核黑橄榄80克', '特级初榨橄榄油25克（约28毫升）', '新鲜橙汁20克', '细盐1.5克', '现磨黑胡椒适量', '茴香叶少量，装饰用'), 'instructions' => array('茴香洗净并彻底擦干，保留少量茴香叶；球茎纵向切半后切成均匀薄片。', '橙子去皮并彻底去除白色筋膜，在碗上方切出果肉瓣并保留流出的果汁。', '黑橄榄对半切开。', '将20克橙汁、橄榄油、盐和黑胡椒搅拌成调味汁。', '茴香、橙子和橄榄轻轻混合，淋入调味汁再次拌匀。', '以茴香叶装饰并尽快上桌。'), 'nutrition' => '能量: 约640千焦 / 155千卡; 脂肪: 约9克; 其中饱和脂肪: 约1.5克; 碳水化合物: 约18克; 其中糖: 约12克; 蛋白质: 约3克; 膳食纤维: 约6克; 钠: 约260毫克'),
        'en/recipe/light-fennel-orange-salad' => array('title' => 'Sicilian Fennel, Orange and Black Olive Salad | LuxurEat', 'description' => 'Crisp fennel, sweet orange and black olives form a Sicilian-style salad finished with fresh orange juice and extra-virgin olive oil.', 'lang' => 'en', 'alternate' => 'recipe/light-fennel-orange-salad', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-light-fennel-orange-salad', 'image' => 'media/journal/recipe-light-fennel-orange-salad.webp', 'category' => 'Healthy Light Meals', 'totalTime' => 'PT20M', 'yield' => 'Serves 4', 'ingredients' => array('500 g fennel bulbs', '400 g oranges (about 3, peeled weight)', '80 g pitted black olives', '25 g extra-virgin olive oil (about 28 ml)', '20 g fresh orange juice', '1.5 g fine salt', 'Freshly ground black pepper', 'A few fennel fronds to garnish'), 'instructions' => array('Wash and dry the fennel, reserving a few fronds. Halve the bulbs lengthways and slice evenly and thinly.', 'Peel the oranges, remove all white pith and cut out the segments over a bowl, retaining the juice.', 'Halve the olives.', 'Whisk 20 g orange juice with the oil, salt and pepper.', 'Gently combine fennel, orange and olives, add the dressing and toss again.', 'Garnish with fennel fronds and serve promptly.'), 'nutrition' => 'Energy: About 640 kJ / 155 kcal; Fat: About 9 g; of which saturates: About 1.5 g; Carbohydrate: About 18 g; of which sugars: About 12 g; Protein: About 3 g; Fibre: About 6 g; Sodium: About 260 mg'),
        'recipe/light-grilled-zucchini' => array('title' => '香草柠檬腌烤西葫芦 | LuxurEat', 'description' => '薄切西葫芦经高温快速烤制，再以柠檬、薄荷、蒜与橄榄油短暂腌渍，保留清脆质地。', 'lang' => 'zh', 'alternate' => 'en/recipe/light-grilled-zucchini', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-light-grilled-zucchini', 'image' => 'media/journal/recipe-light-grilled-zucchini.webp', 'category' => '健康轻食', 'totalTime' => 'PT35M', 'yield' => '4人份', 'ingredients' => array('西葫芦700克', '特级初榨橄榄油30克（约33毫升）', '新鲜柠檬汁25克', '蒜1瓣（约5克），切末', '新鲜薄荷8克，或欧芹10克', '细盐2.5克', '现磨黑胡椒适量'), 'instructions' => array('西葫芦洗净擦干，纵向切成4–5毫米厚片。', '烤盘或烤架充分预热。', '西葫芦分批铺开，每面烤约1–2分钟至出现烤痕且刚刚变软，不要堆叠。', '橄榄油、柠檬汁、蒜、盐和黑胡椒混合，加入切碎薄荷。', '将温热西葫芦分层摆放，每层刷少量调味汁。', '静置约15分钟入味；若不立即食用，应冷藏保存。'), 'nutrition' => '能量: 约485千焦 / 115千卡; 脂肪: 约8克; 其中饱和脂肪: 约1克; 碳水化合物: 约7克; 其中糖: 约5克; 蛋白质: 约3克; 膳食纤维: 约2克; 钠: 约260毫克'),
        'en/recipe/light-grilled-zucchini' => array('title' => 'Marinated Grilled Zucchini | LuxurEat', 'description' => 'Thin courgette slices are grilled quickly, then briefly marinated with lemon, mint, garlic and olive oil to retain their bite.', 'lang' => 'en', 'alternate' => 'recipe/light-grilled-zucchini', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-light-grilled-zucchini', 'image' => 'media/journal/recipe-light-grilled-zucchini.webp', 'category' => 'Healthy Light Meals', 'totalTime' => 'PT35M', 'yield' => 'Serves 4', 'ingredients' => array('700 g courgettes', '30 g extra-virgin olive oil (about 33 ml)', '25 g fresh lemon juice', '1 garlic clove (about 5 g), minced', '8 g fresh mint, or 10 g parsley', '2.5 g fine salt', 'Freshly ground black pepper'), 'instructions' => array('Wash and dry the courgettes, then slice lengthways 4–5 mm thick.', 'Preheat a griddle or grill thoroughly.', 'Grill in uncrowded batches for 1–2 minutes per side, until marked and just tender.', 'Mix the oil, lemon juice, garlic, salt and pepper, then add chopped mint.', 'Layer the warm courgettes, brushing each layer with a little dressing.', 'Rest for about 15 minutes. Refrigerate if not serving immediately.'), 'nutrition' => 'Energy: About 485 kJ / 115 kcal; Fat: About 8 g; of which saturates: About 1 g; Carbohydrate: About 7 g; of which sugars: About 5 g; Protein: About 3 g; Fibre: About 2 g; Sodium: About 260 mg'),
        'recipe/light-sea-bass-acqua-pazza' => array('title' => '意式番茄水煮海鲈鱼 | LuxurEat', 'description' => '海鲈鱼在番茄、蒜、白葡萄酒和少量水构成的浅汤中轻柔煮熟，是坎帕尼亚经典的清淡鱼料理。', 'lang' => 'zh', 'alternate' => 'en/recipe/light-sea-bass-acqua-pazza', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-light-sea-bass-acqua-pazza', 'image' => 'media/journal/recipe-light-sea-bass-acqua-pazza.webp', 'category' => '健康轻食', 'totalTime' => 'PT30M', 'yield' => '4人份', 'ingredients' => array('去骨海鲈鱼排600克', '樱桃番茄350克，对半切', '水180毫升', '干白葡萄酒80毫升，可选', '特级初榨橄榄油25克', '蒜2瓣（约10克）', '新鲜欧芹15克', '细盐3克', '现磨黑胡椒适量'), 'instructions' => array('鱼排擦干，确认无残留鱼刺，以盐和黑胡椒轻调味。', '宽锅加入橄榄油和拍裂的蒜，以中低火加热至出香。', '加入番茄，中火翻炒约3分钟。', '倒入白葡萄酒并煮1分钟使酒精挥发；不用酒时直接加等量水。', '加入180毫升水，煮至轻微沸腾。', '鱼排皮面朝下放入浅汤，盖锅以小火煮约6–8分钟。', '根据厚度轻轻翻面，继续煮2–4分钟，中心温度达到63°C。', '取出鱼排，汤汁按需稍微收浓。', '加入欧芹，调整盐和黑胡椒。', '将番茄和浅汤浇在鱼排周围，立即上桌。'), 'nutrition' => '能量: 约1045千焦 / 250千卡; 脂肪: 约10克; 其中饱和脂肪: 约2克; 碳水化合物: 约5克; 其中糖: 约3克; 蛋白质: 约36克; 膳食纤维: 约1.5克; 钠: 约440毫克'),
        'en/recipe/light-sea-bass-acqua-pazza' => array('title' => 'Sea Bass all’Acqua Pazza | LuxurEat', 'description' => 'Sea bass cooks gently in a shallow broth of tomato, garlic, white wine and water in this light Campanian classic.', 'lang' => 'en', 'alternate' => 'recipe/light-sea-bass-acqua-pazza', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-light-sea-bass-acqua-pazza', 'image' => 'media/journal/recipe-light-sea-bass-acqua-pazza.webp', 'category' => 'Healthy Light Meals', 'totalTime' => 'PT30M', 'yield' => 'Serves 4', 'ingredients' => array('600 g boneless sea-bass fillets', '350 g cherry tomatoes, halved', '180 ml water', '80 ml dry white wine, optional', '25 g extra-virgin olive oil', '2 garlic cloves (about 10 g)', '15 g fresh parsley', '3 g fine salt', 'Freshly ground black pepper'), 'instructions' => array('Pat the fish dry, remove any pin bones and season lightly with salt and pepper.', 'Warm the oil and crushed garlic in a wide pan over medium-low heat.', 'Add the tomatoes and cook over medium heat for about 3 minutes.', 'Add the wine and boil for 1 minute; if omitting it, add the same volume of water.', 'Add 180 ml water and bring to a gentle simmer.', 'Place the fish skin-side down in the shallow broth, cover and cook gently for 6–8 minutes.', 'Depending on thickness, turn carefully and cook for another 2–4 minutes, to 63°C at the centre.', 'Remove the fish and reduce the broth slightly if needed.', 'Add parsley and adjust salt and pepper.', 'Spoon the tomatoes and broth around the fish and serve immediately.'), 'nutrition' => 'Energy: About 1,045 kJ / 250 kcal; Fat: About 10 g; of which saturates: About 2 g; Carbohydrate: About 5 g; of which sugars: About 3 g; Protein: About 36 g; Fibre: About 1.5 g; Sodium: About 440 mg'),
        'recipe/family-spaghetti-pomodoro' => array('title' => '经典番茄意面 | LuxurEat', 'description' => '以番茄、蒜、罗勒和橄榄油完成的意大利国民经典，材料容易获得，关键在于酱汁收浓与面水乳化。', 'lang' => 'zh', 'alternate' => 'en/recipe/family-spaghetti-pomodoro', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-family-spaghetti-pomodoro', 'image' => 'media/journal/recipe-family-spaghetti-pomodoro.webp', 'category' => '适合中国家庭的意大利菜', 'totalTime' => 'PT35M', 'yield' => '4人份', 'ingredients' => array('干意大利细面 320克', '番茄泥 500克', '特级初榨橄榄油30克', '蒜1瓣（约5克）', '新鲜罗勒12克', '细盐约7克（含煮面水）', '保留煮面水约150毫升'), 'instructions' => array('宽锅中加入橄榄油和拍裂的蒜，以中低火加热至出香，不要上色过深。', '加入番茄泥和少量盐，中小火煮约15–20分钟，期间偶尔搅拌。', '加入一半罗勒，继续煮至酱汁浓稠而仍有流动性。', '另锅烧足量水，加盐后放入意面。', '意面煮至比包装标示的最佳嚼劲时间少约1分钟，保留约150毫升面水。', '意面转入番茄酱锅，加入少量面水，中火翻拌约1分钟。', '按需要继续少量补充面水，使酱汁均匀包裹面条。', '关火，加入剩余罗勒并拌匀。', '装盘后可淋少量橄榄油，立即上桌。'), 'nutrition' => '能量: 约1530千焦 / 365千卡; 脂肪: 约9克; 其中饱和脂肪: 约1.5克; 碳水化合物: 约62克; 其中糖: 约7克; 蛋白质: 约12克; 膳食纤维: 约4克; 钠: 取决于煮面水盐度'),
        'en/recipe/family-spaghetti-pomodoro' => array('title' => 'Classic Spaghetti al Pomodoro | LuxurEat', 'description' => 'This Italian staple uses tomato, garlic, basil and olive oil. The ingredients are accessible; reducing the sauce and emulsifying with pasta water make the difference.', 'lang' => 'en', 'alternate' => 'recipe/family-spaghetti-pomodoro', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-family-spaghetti-pomodoro', 'image' => 'media/journal/recipe-family-spaghetti-pomodoro.webp', 'category' => 'Italian Food for Chinese Homes', 'totalTime' => 'PT35M', 'yield' => 'Serves 4', 'ingredients' => array('320 g dried spaghetti', '500 g tomato passata', '30 g extra-virgin olive oil', '1 garlic clove (about 5 g)', '12 g fresh basil', 'About 7 g fine salt, including pasta water', 'About 150 ml reserved pasta water'), 'instructions' => array('Warm the oil and crushed garlic over medium-low heat until aromatic, without deep browning.', 'Add the passata and a little salt; simmer for 15–20 minutes, stirring occasionally.', 'Add half the basil and cook until thick but still fluid.', 'Bring plenty of water to the boil in another pot, salt it and add the pasta.', 'Cook until about 1 minute short of the package’s al dente time and reserve 150 ml pasta water.', 'Transfer the pasta to the sauce, add a little pasta water and toss over medium heat for 1 minute.', 'Add more pasta water in small amounts until the sauce coats the spaghetti evenly.', 'Turn off the heat, add the remaining basil and toss.', 'Plate, finish with a little oil if desired and serve immediately.'), 'nutrition' => 'Energy: About 1,530 kJ / 365 kcal; Fat: About 9 g; of which saturates: About 1.5 g; Carbohydrate: About 62 g; of which sugars: About 7 g; Protein: About 12 g; Fibre: About 4 g; Sodium: Depends on pasta-water salinity'),
        'recipe/family-zucchini-frittata' => array('title' => '西葫芦意式煎蛋 | LuxurEat', 'description' => '先炒去西葫芦多余水分，再与鸡蛋和帕玛森凝固成柔嫩烘蛋，是适合家庭平底锅完成的意大利日常菜。', 'lang' => 'zh', 'alternate' => 'en/recipe/family-zucchini-frittata', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-family-zucchini-frittata', 'image' => 'media/journal/recipe-family-zucchini-frittata.webp', 'category' => '适合中国家庭的意大利菜', 'totalTime' => 'PT35M', 'yield' => '4人份', 'ingredients' => array('鸡蛋6个（约300克）', '西葫芦450克', '洋葱80克', '帕玛森奶酪30克，磨碎', '特级初榨橄榄油20克', '细盐2.5克', '现磨黑胡椒适量'), 'instructions' => array('西葫芦洗净擦干，切成薄片；洋葱切细丝。', '不粘平底锅加入一半橄榄油，中火炒洋葱至变软。', '加入西葫芦和少量盐，中高火炒至水分明显减少，约6–8分钟。', '鸡蛋打入大碗，加入帕玛森、剩余盐和黑胡椒，搅匀。', '将炒好的西葫芦稍微放凉后加入蛋液。', '擦净锅底，加入剩余橄榄油并以中低火加热。', '倒入蛋液，轻轻晃平。', '盖锅，以小火煮8–10分钟，直至边缘凝固、中心仍略湿。', '借助大盘翻面，或放入预热烤箱上火完成表面。', '继续加热3–5分钟，中心温度达到71°C。', '静置5分钟后切块上桌。'), 'nutrition' => '能量: 约990千焦 / 235千卡; 脂肪: 约17克; 其中饱和脂肪: 约5.5克; 碳水化合物: 约6克; 其中糖: 约4克; 蛋白质: 约16克; 膳食纤维: 约1.5克; 钠: 约500毫克'),
        'en/recipe/family-zucchini-frittata' => array('title' => 'Italian Zucchini Frittata | LuxurEat', 'description' => 'Courgettes are sautéed to remove excess moisture, then set with eggs and Parmigiano in an everyday Italian frittata suited to a home frying pan.', 'lang' => 'en', 'alternate' => 'recipe/family-zucchini-frittata', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-family-zucchini-frittata', 'image' => 'media/journal/recipe-family-zucchini-frittata.webp', 'category' => 'Italian Food for Chinese Homes', 'totalTime' => 'PT35M', 'yield' => 'Serves 4', 'ingredients' => array('6 eggs (about 300 g)', '450 g courgettes', '80 g onion', '30 g Parmigiano, grated', '20 g extra-virgin olive oil', '2.5 g fine salt', 'Freshly ground black pepper'), 'instructions' => array('Wash and dry the courgettes and slice thinly; thinly slice the onion.', 'Warm half the oil in a non-stick pan and soften the onion over medium heat.', 'Add courgettes and a little salt; cook over medium-high heat for 6–8 minutes until much of the moisture evaporates.', 'Beat the eggs with Parmigiano, remaining salt and pepper.', 'Cool the courgettes slightly and add them to the egg mixture.', 'Wipe the pan, add the remaining oil and warm over medium-low heat.', 'Pour in the egg mixture and level it gently.', 'Cover and cook over low heat for 8–10 minutes, until the edges set and the centre remains slightly moist.', 'Turn with a large plate, or finish the top under a preheated grill.', 'Cook for another 3–5 minutes, to 71°C at the centre.', 'Rest for 5 minutes, then slice and serve.'), 'nutrition' => 'Energy: About 990 kJ / 235 kcal; Fat: About 17 g; of which saturates: About 5.5 g; Carbohydrate: About 6 g; of which sugars: About 4 g; Protein: About 16 g; Fibre: About 1.5 g; Sodium: About 500 mg'),
        'recipe/family-chicken-cacciatora' => array('title' => '意式猎人烩鸡 | LuxurEat', 'description' => '鸡腿与洋葱、胡萝卜、西芹、番茄、白葡萄酒和香草慢炖，是中部意大利风格浓郁而适合家庭操作的主菜。', 'lang' => 'zh', 'alternate' => 'en/recipe/family-chicken-cacciatora', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-family-chicken-cacciatora', 'image' => 'media/journal/recipe-family-chicken-cacciatora.webp', 'category' => '适合中国家庭的意大利菜', 'totalTime' => 'PT1M', 'yield' => '4人份', 'ingredients' => array('带骨去皮鸡腿900克', '番茄泥400克', '洋葱100克', '胡萝卜80克', '西芹60克', '特级初榨橄榄油30克', '干白葡萄酒100毫升', '蒜1瓣（约5克）', '迷迭香1枝', '月桂叶1片', '细盐5克', '现磨黑胡椒适量'), 'instructions' => array('鸡腿擦干，以盐和黑胡椒调味。', '厚底锅加入橄榄油，中高火分批将鸡腿表面煎至金黄。', '鸡腿取出备用，锅中保留油脂。', '加入切碎的洋葱、胡萝卜和西芹，中火炒5–7分钟。', '加入蒜、迷迭香和月桂叶，炒至出香。', '倒入白葡萄酒，刮起锅底焦香物并煮至液体约减半。', '加入番茄泥并搅匀。', '鸡腿放回锅中，酱汁应覆盖鸡肉约一半。', '煮沸后转小火，半盖锅盖炖约30–35分钟。', '期间翻动鸡腿，并按需少量加水。', '确认鸡肉最厚处中心温度达到74°C。', '取出迷迭香和月桂叶。', '按需收浓酱汁并调整盐和黑胡椒。', '静置数分钟后上桌。'), 'nutrition' => '能量: 约1900千焦 / 455千卡; 脂肪: 约26克; 其中饱和脂肪: 约6克; 碳水化合物: 约11克; 其中糖: 约7克; 蛋白质: 约44克; 膳食纤维: 约3克; 钠: 约760毫克'),
        'en/recipe/family-chicken-cacciatora' => array('title' => 'Italian Hunter-Style Chicken | LuxurEat', 'description' => 'Chicken thighs braised with onion, carrot, celery, tomato, white wine and herbs make a deeply flavoured Central Italian-style main course for the home kitchen.', 'lang' => 'en', 'alternate' => 'recipe/family-chicken-cacciatora', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-family-chicken-cacciatora', 'image' => 'media/journal/recipe-family-chicken-cacciatora.webp', 'category' => 'Italian Food for Chinese Homes', 'totalTime' => 'PT1M', 'yield' => 'Serves 4', 'ingredients' => array('900 g bone-in, skinless chicken thighs', '400 g tomato passata', '100 g onion', '80 g carrot', '60 g celery', '30 g extra-virgin olive oil', '100 ml dry white wine', '1 garlic clove (about 5 g)', '1 rosemary sprig', '1 bay leaf', '5 g fine salt', 'Freshly ground black pepper'), 'instructions' => array('Pat the chicken dry and season with salt and pepper.', 'Heat the oil in a heavy pan and brown the chicken in batches over medium-high heat.', 'Remove the chicken, leaving the fat in the pan.', 'Add chopped onion, carrot and celery and cook for 5–7 minutes.', 'Add garlic, rosemary and bay and cook until aromatic.', 'Pour in the wine, scrape up the browned residue and reduce the liquid by about half.', 'Add the passata and stir.', 'Return the chicken; the sauce should come about halfway up the pieces.', 'Bring to the boil, reduce to low, partially cover and simmer for 30–35 minutes.', 'Turn the chicken during cooking and add a little water if needed.', 'Check that the thickest part reaches 74°C.', 'Remove rosemary and bay.', 'Reduce the sauce if needed and adjust salt and pepper.', 'Rest for a few minutes before serving.'), 'nutrition' => 'Energy: About 1,900 kJ / 455 kcal; Fat: About 26 g; of which saturates: About 6 g; Carbohydrate: About 11 g; of which sugars: About 7 g; Protein: About 44 g; Fibre: About 3 g; Sodium: About 760 mg'),
        'recipe/truffle-summer-crostini' => array('title' => '翁布里亚夏季黑松露烤面包 | LuxurEat', 'description' => '翁布里亚风格烤面包以蒜香橄榄油承接夏季松露，低温处理并在最后刨片，保留易挥发香气。', 'lang' => 'zh', 'alternate' => 'en/recipe/truffle-summer-crostini', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-truffle-summer-crostini', 'image' => 'media/journal/recipe-truffle-summer-crostini.webp', 'category' => '松露食谱', 'totalTime' => 'PT20M', 'yield' => '4人份', 'ingredients' => array('乡村面包200克，切8片', '夏季松露 夏季黑松露 30克', '特级初榨橄榄油50克', '蒜1瓣（约5克）', '细盐1.5克'), 'instructions' => array('松露以软刷彻底刷去泥土，快速冲洗后立即擦干。', '将20克松露细磨，剩余10克留作刨片。', '橄榄油与拍裂的蒜以极低火温热，不要让蒜上色。', '移除蒜并让油稍微降温，再拌入磨碎松露和盐。', '面包烤至两面金黄酥脆。', '趁热将松露油酱均匀涂在烤面包上。', '刨上剩余松露，立即上桌。'), 'nutrition' => '能量: 约1090千焦 / 260千卡; 脂肪: 约13克; 其中饱和脂肪: 约2克; 碳水化合物: 约26克; 其中糖: 约3克; 蛋白质: 约6克; 膳食纤维: 约2.5克; 钠: 约400毫克'),
        'en/recipe/truffle-summer-crostini' => array('title' => 'Umbrian Crostini with Summer Black Truffle | LuxurEat', 'description' => 'Umbrian-style crostini use garlic-scented olive oil to carry summer truffle, handled at low heat and shaved at the end to preserve its volatile aroma.', 'lang' => 'en', 'alternate' => 'recipe/truffle-summer-crostini', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-truffle-summer-crostini', 'image' => 'media/journal/recipe-truffle-summer-crostini.webp', 'category' => 'Truffle Recipes', 'totalTime' => 'PT20M', 'yield' => 'Serves 4', 'ingredients' => array('200 g country bread, cut into 8 slices', '30 g summer truffle (Tuber aestivum)', '50 g extra-virgin olive oil', '1 garlic clove (about 5 g)', '1.5 g fine salt'), 'instructions' => array('Brush all soil from the truffle, rinse briefly and dry immediately.', 'Finely grate 20 g truffle and reserve 10 g for shaving.', 'Warm the oil and crushed garlic over very low heat without browning the garlic.', 'Remove the garlic, let the oil cool slightly, then mix in the grated truffle and salt.', 'Toast the bread until golden and crisp on both sides.', 'Spread the warm toast evenly with the truffle oil mixture.', 'Shave over the remaining truffle and serve immediately.'), 'nutrition' => 'Energy: About 1,090 kJ / 260 kcal; Fat: About 13 g; of which saturates: About 2 g; Carbohydrate: About 26 g; of which sugars: About 3 g; Protein: About 6 g; Fibre: About 2.5 g; Sodium: About 400 mg'),
        'recipe/truffle-trout' => array('title' => '翁布里亚黑松露鳟鱼 | LuxurEat', 'description' => '来自翁布里亚 瓦尔内里纳 的传统搭配，以温和烹调的鳟鱼承接黑松露和蒜香橄榄油。', 'lang' => 'zh', 'alternate' => 'en/recipe/truffle-trout', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-truffle-trout', 'image' => 'media/journal/recipe-truffle-trout.webp', 'category' => '松露食谱', 'totalTime' => 'PT35M', 'yield' => '2人份', 'ingredients' => array('整条去内脏鳟鱼2条，每条约300克', '黑松露30克', '特级初榨橄榄油30克', '蒜1瓣（约5克）', '细盐3克', '新鲜欧芹5克，可选'), 'instructions' => array('鳟鱼清理干净，冲洗后彻底擦干。', '鱼腹和表面轻撒盐。', '烤箱预热至190°C，鳟鱼放入烤盘并淋少量橄榄油。', '烤约15–18分钟，至鱼肉刚熟、中心温度达到63°C。', '其余橄榄油与拍裂的蒜以低火温热，不要上色。', '移除蒜，加入20克细磨黑松露。', '鳟鱼去头、去骨并保持鱼肉完整。', '将松露油汁淋在鱼肉上。', '刨上剩余10克松露，可用欧芹点缀后立即上桌。'), 'nutrition' => '能量: 约2280千焦 / 545千卡; 脂肪: 约35克; 其中饱和脂肪: 约6克; 碳水化合物: 约1克; 其中糖: 少于1克; 蛋白质: 约63克; 膳食纤维: 约0.5克; 钠: 约730毫克'),
        'en/recipe/truffle-trout' => array('title' => 'Umbrian Trout with Black Truffle | LuxurEat', 'description' => 'A Valnerina tradition from Umbria, pairing gently cooked trout with black truffle and garlic-scented olive oil.', 'lang' => 'en', 'alternate' => 'recipe/truffle-trout', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-truffle-trout', 'image' => 'media/journal/recipe-truffle-trout.webp', 'category' => 'Truffle Recipes', 'totalTime' => 'PT35M', 'yield' => 'Serves 2', 'ingredients' => array('2 whole gutted trout, about 300 g each', '30 g black truffle', '30 g extra-virgin olive oil', '1 garlic clove (about 5 g)', '3 g fine salt', '5 g fresh parsley, optional'), 'instructions' => array('Clean the trout, rinse and dry thoroughly.', 'Season the cavities and surfaces lightly with salt.', 'Preheat the oven to 190°C, place the trout in a roasting dish and drizzle with a little oil.', 'Roast for 15–18 minutes, until just cooked and 63°C at the centre.', 'Warm the remaining oil and crushed garlic over low heat without browning.', 'Remove the garlic and add 20 g finely grated black truffle.', 'Remove the heads and bones while keeping the fillets intact.', 'Spoon over the truffle oil.', 'Shave over the remaining 10 g truffle, garnish with parsley if desired and serve immediately.'), 'nutrition' => 'Energy: About 2,280 kJ / 545 kcal; Fat: About 35 g; of which saturates: About 6 g; Carbohydrate: About 1 g; of which sugars: Less than 1 g; Protein: About 63 g; Fibre: About 0.5 g; Sodium: About 730 mg'),
        'recipe/truffle-lamb' => array('title' => '翁布里亚黑松露烩羊肉 | LuxurEat', 'description' => '翁布里亚 瓦尔内里纳 风格慢炖羊肉，以白葡萄酒、迷迭香和黑松露完成；松露在最后加入，避免香气流失。', 'lang' => 'zh', 'alternate' => 'en/recipe/truffle-lamb', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'zh-recipe-truffle-lamb', 'image' => 'media/journal/recipe-truffle-lamb.webp', 'category' => '松露食谱', 'totalTime' => 'PT1M', 'yield' => '6人份', 'ingredients' => array('去骨羊肩或羊腿肉1.2千克，切约4厘米块', '黑松露50克', '特级初榨橄榄油35克', '蒜2瓣（约10克）', '迷迭香2克', '干白葡萄酒180毫升', '低盐或无盐高汤约250毫升，按需', '细盐7克', '现磨黑胡椒适量'), 'instructions' => array('羊肉擦干，以盐和黑胡椒调味。', '厚底锅加入橄榄油，中高火分批将羊肉煎至表面金黄。', '羊肉取出备用。', '锅中加入拍裂的蒜和迷迭香，短暂炒香。', '羊肉放回锅中，倒入白葡萄酒。', '刮起锅底焦香物，煮至酒液约减半。', '加入足量高汤，使液体达到羊肉约一半高度。', '煮沸后转小火，半盖锅盖炖约60–75分钟。', '期间翻动并按需补充少量高汤，直至羊肉柔嫩。', '确认中心温度至少达到63°C并静置；慢炖通常会达到更高温度。', '关火，加入30克细磨黑松露拌入酱汁。', '装盘后刨上剩余20克松露，立即上桌。'), 'nutrition' => '能量: 约2130千焦 / 510千卡; 脂肪: 约25克; 其中饱和脂肪: 约8克; 碳水化合物: 约2克; 其中糖: 约1克; 蛋白质: 约57克; 膳食纤维: 少于1克; 钠: 约580毫克'),
        'en/recipe/truffle-lamb' => array('title' => 'Umbrian Lamb with Black Truffle | LuxurEat', 'description' => 'A Valnerina-style lamb braise with white wine, rosemary and black truffle; the truffle is added at the end to preserve its aroma.', 'lang' => 'en', 'alternate' => 'recipe/truffle-lamb', 'indexable' => true, 'type' => 'Recipe', 'cms_kind' => 'recipe', 'cms_source' => 'en-recipe-truffle-lamb', 'image' => 'media/journal/recipe-truffle-lamb.webp', 'category' => 'Truffle Recipes', 'totalTime' => 'PT1M', 'yield' => 'Serves 6', 'ingredients' => array('1.2 kg boneless lamb shoulder or leg, cut into 4 cm pieces', '50 g black truffle', '35 g extra-virgin olive oil', '2 garlic cloves (about 10 g)', '2 g rosemary', '180 ml dry white wine', 'About 250 ml low-salt or unsalted stock, as needed', '7 g fine salt', 'Freshly ground black pepper'), 'instructions' => array('Pat the lamb dry and season with salt and pepper.', 'Heat the oil in a heavy pan and brown the lamb in batches over medium-high heat.', 'Remove the lamb.', 'Briefly cook crushed garlic and rosemary in the pan.', 'Return the lamb and add the wine.', 'Scrape up the browned residue and reduce the wine by about half.', 'Add enough stock to come halfway up the lamb.', 'Bring to the boil, reduce to low, partially cover and braise for 60–75 minutes.', 'Turn the meat and add small amounts of stock as needed, until tender.', 'Ensure the centre reaches at least 63°C and rest; a braise normally reaches a higher temperature.', 'Turn off the heat and stir 30 g finely grated black truffle into the sauce.', 'Plate, shave over the remaining 20 g truffle and serve immediately.'), 'nutrition' => 'Energy: About 2,130 kJ / 510 kcal; Fat: About 25 g; of which saturates: About 8 g; Carbohydrate: About 2 g; of which sugars: About 1 g; Protein: About 57 g; Fibre: Less than 1 g; Sodium: About 580 mg'),
        'news/italian-truffle-meets-eastern-umami' => array('title' => '意大利松露与东方鲜味的融合｜LuxurEat 露意膳', 'description' => '探索LuxurEat松露芥末酱油、鱼子酱与海鲜的创新搭配，了解意大利高端食材在刺身、寿司及亚洲融合料理中的应用。', 'lang' => 'zh', 'alternate' => 'en/news/italian-truffle-meets-eastern-umami', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'italian-truffle-meets-eastern-umami', 'image' => 'media/brand-news/soy-wasabi-truffle-cover.webp', 'datePublished' => '2026-12-05', 'author' => 'LuxurEat（露意膳）'),
        'en/news/italian-truffle-meets-eastern-umami' => array('title' => 'Italian Truffle Meets Eastern Umami | LuxurEat', 'description' => 'Discover how LuxurEat Soy Wasabi Truffle, fine caviar and premium seafood inspire contemporary Asian fusion cuisine.', 'lang' => 'en', 'alternate' => 'news/italian-truffle-meets-eastern-umami', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'italian-truffle-meets-eastern-umami', 'image' => 'media/brand-news/soy-wasabi-truffle-cover.webp', 'datePublished' => '2026-12-05', 'author' => 'LuxurEat（露意膳）'),
        'news/fuyuan-sturgeon-caviar-origin' => array('title' => '从抚远鲟鱼养殖看鱼子酱原料来源与可追溯供应链 | LuxurEat（露意膳）', 'description' => '新华社镜头记录黑龙江抚远鲟鱼养殖与鱼子酱产品。以这一产地报道为起点，了解 LuxurEat（露意膳） 鱼子酱原料来源相关的养殖、加工与批次追溯。', 'lang' => 'zh', 'alternate' => 'en/news/fuyuan-sturgeon-caviar-origin', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'fuyuan-sturgeon-caviar-origin', 'image' => 'media/brand-news/fuyuan-sturgeon-farm-xinhua.webp', 'datePublished' => '2026-12-01', 'author' => 'LuxurEat（露意膳）'),
        'en/news/fuyuan-sturgeon-caviar-origin' => array('title' => 'Fuyuan Sturgeon Farming and Caviar Origins | LuxurEat（露意膳）', 'description' => 'Xinhua\'s images document sturgeon cultivation and caviar products in Fuyuan, Heilongjiang. The report offers a useful view of the region connected with caviar ingredient sourcing and traceability.', 'lang' => 'en', 'alternate' => 'news/fuyuan-sturgeon-caviar-origin', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'fuyuan-sturgeon-caviar-origin', 'image' => 'media/brand-news/fuyuan-sturgeon-farm-xinhua.webp', 'datePublished' => '2026-12-01', 'author' => 'LuxurEat（露意膳）'),
        'news/tincaviar-original-tins' => array('title' => 'TinCaviar 鱼子酱罐：从原装罐到专业分装与真空封装 | LuxurEat（露意膳）', 'description' => '金属罐为何成为鱼子酱的经典包装？TinCaviar 从原装罐、零售小罐、14 种规格到专业真空封装机，提供面向欧洲客户的包装方案。', 'lang' => 'zh', 'alternate' => 'en/news/tincaviar-original-tins', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'tincaviar-original-tins', 'image' => 'media/brand-news/tincaviar-tins.webp', 'datePublished' => '2026-11-28', 'author' => 'Roberto Ugolini'),
        'en/news/tincaviar-original-tins' => array('title' => 'TinCaviar Tins: Original and Retail Formats | LuxurEat（露意膳）', 'description' => 'Why is the metal tin the classic caviar package? TinCaviar explains original tins, ten retail formats and dedicated vacuum sealing equipment for European packers.', 'lang' => 'en', 'alternate' => 'news/tincaviar-original-tins', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'tincaviar-original-tins', 'image' => 'media/brand-news/tincaviar-tins.webp', 'datePublished' => '2026-11-28', 'author' => 'Roberto Ugolini'),
        'news/thai-durian-white-truffle' => array('title' => '泰国榴莲与意大利白松露：开启一天的惊喜风味 | LuxurEat（露意膳）', 'description' => '以两种来自不同传统的香气开启新一天，别有一番滋味。一边是泰国榴莲，果肉柔软细腻；另一边是意大利白松露，以优雅而独特的香气备受珍视。', 'lang' => 'zh', 'alternate' => 'en/news/thai-durian-white-truffle', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'thai-durian-white-truffle', 'image' => 'media/brand-news/durian-news-cover.webp', 'datePublished' => '2026-11-21', 'author' => 'LuxurEat（露意膳）'),
        'en/news/thai-durian-white-truffle' => array('title' => 'Thai Durian and Italian White Truffle | LuxurEat（露意膳）', 'description' => 'There is a special way to start the day: with the aromas of two distant traditions. On one side, Thai durian, a tropical fruit with soft, creamy flesh; on the other, Italian White Truffle, prized for its elegant, unmistakable aroma.', 'lang' => 'en', 'alternate' => 'news/thai-durian-white-truffle', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'thai-durian-white-truffle', 'image' => 'media/brand-news/durian-news-cover.webp', 'datePublished' => '2026-11-21', 'author' => 'LuxurEat（露意膳）'),
        'news/truffelixir-sweet-world' => array('title' => 'TrufflElixir：当松露邂逅甜蜜世界 | LuxurEat（露意膳）', 'description' => '提到松露，人们往往会联想到咸味菜肴和成人餐桌上的精致料理。而通过 TrufflElixir，我们希望开辟一条全新的道路：推出一款以甜点搭配为主要用途的松露风味糖浆，让松露独特的香气融入日常生活中的每一个简单时刻。', 'lang' => 'zh', 'alternate' => 'en/news/truffelixir-sweet-world', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'truffelixir-sweet-world', 'image' => 'media/brand-news/truffelixir-sweet-world.webp', 'datePublished' => '2026-11-10', 'author' => 'LuxurEat（露意膳）'),
        'en/news/truffelixir-sweet-world' => array('title' => 'TrufflElixir: Where Truffle Meets the World of Sweets | LuxurEat（露意膳）', 'description' => 'When we think of truffles, we often associate them with savory dishes and sophisticated adult cuisine. With TrufflElixir, we want to explore a new direction: a sweet truffle-infused syrup designed primarily for desserts, bringing the distinctive aroma of truffles into the simple moments of everyday life.', 'lang' => 'en', 'alternate' => 'news/truffelixir-sweet-world', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'truffelixir-sweet-world', 'image' => 'media/brand-news/truffelixir-sweet-world.webp', 'datePublished' => '2026-11-10', 'author' => 'LuxurEat（露意膳）'),
        'news/fhc-shanghai-2026-new-products' => array('title' => 'FHC 上海 2026｜让松露从早餐开始融入日常 | LuxurEat（露意膳）', 'description' => '我们将在上海带来一个全新的理念：让松露融入日常生活，从早餐开始。', 'lang' => 'zh', 'alternate' => 'en/news/fhc-shanghai-2026-new-products', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'fhc-shanghai-2026-new-products', 'image' => 'media/brand-news/fhc-shanghai-2026-booth.webp', 'datePublished' => '2026-10-29', 'author' => 'LuxurEat（露意膳）'),
        'en/news/fhc-shanghai-2026-new-products' => array('title' => 'FHC Shanghai 2026: Truffles for Everyday Breakfasts | LuxurEat（露意膳）', 'description' => 'In Shanghai, we will bring a new idea: making truffles part of everyday life, starting with breakfast.', 'lang' => 'en', 'alternate' => 'news/fhc-shanghai-2026-new-products', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'fhc-shanghai-2026-new-products', 'image' => 'media/brand-news/fhc-shanghai-2026-booth.webp', 'datePublished' => '2026-10-29', 'author' => 'LuxurEat（露意膳）'),
        'news/sial-paris-2026-lazio-global' => array('title' => '从拉齐奥到全球｜LuxurEat（露意膳） China 与 Ugolini Group 亮相 SIAL Paris 2026 | LuxurEat（露意膳）', 'description' => '2026 年巴黎国际食品展再次成为连接意大利优质食品与全球市场的重要舞台。', 'lang' => 'zh', 'alternate' => 'en/news/sial-paris-2026-lazio-global', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'sial-paris-2026-lazio-global', 'image' => 'media/brand-news/sial-paris-2026-lazio-cover.webp', 'datePublished' => '2026-10-26', 'author' => 'LuxurEat（露意膳）'),
        'en/news/sial-paris-2026-lazio-global' => array('title' => 'LuxurEat（露意膳） at SIAL Paris 2026 | LuxurEat（露意膳）', 'description' => 'SIAL Paris 2026 provided an international stage connecting Italian food excellence with global markets.', 'lang' => 'en', 'alternate' => 'news/sial-paris-2026-lazio-global', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'sial-paris-2026-lazio-global', 'image' => 'media/brand-news/sial-paris-2026-lazio-cover.webp', 'datePublished' => '2026-10-26', 'author' => 'LuxurEat（露意膳）'),
        'news/fhc-shanghai-2026-breakfast' => array('title' => 'LuxurEat（露意膳）亮相2026 FHC上海环球食品展：从早餐开始，探索意式风味 | LuxurEat（露意膳）', 'description' => '2026年11月10日至12日，上海新国际博览中心，N3馆 · N3A10展位，期待与您相见。', 'lang' => 'zh', 'alternate' => 'en/news/fhc-shanghai-2026-breakfast', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'fhc-shanghai-2026-breakfast', 'image' => 'media/brand-news/fhc-2026-food-industry.webp', 'datePublished' => '2026-10-24', 'author' => 'LuxurEat（露意膳）'),
        'en/news/fhc-shanghai-2026-breakfast' => array('title' => 'LuxurEat（露意膳） at FHC Shanghai 2026 | LuxurEat（露意膳）', 'description' => 'Meet us November 10–12, 2026, at Shanghai New International Expo Centre, Hall N3 · Booth N3A10.', 'lang' => 'en', 'alternate' => 'news/fhc-shanghai-2026-breakfast', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'fhc-shanghai-2026-breakfast', 'image' => 'media/brand-news/fhc-2026-food-industry.webp', 'datePublished' => '2026-10-24', 'author' => 'LuxurEat（露意膳）'),
        'news/fhc-shanghai-2026-pancakes' => array('title' => '早餐松饼上，除了枫糖浆，还可以淋上什么？ | LuxurEat（露意膳）', 'description' => '今年11月，LuxurEat（露意膳）将携TrufflElixir松露风味淋酱系列亮相2026 FHC上海环球食品展，为家庭早餐带来新的搭配灵感。', 'lang' => 'zh', 'alternate' => 'en/news/fhc-shanghai-2026-pancakes', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'fhc-shanghai-2026-pancakes', 'image' => 'media/brand-news/fhc-breakfast-pairings-2026.webp', 'datePublished' => '2026-10-24', 'author' => 'LuxurEat（露意膳）'),
        'en/news/fhc-shanghai-2026-pancakes' => array('title' => 'Breakfast Pancake Toppings Beyond Maple Syrup | LuxurEat（露意膳）', 'description' => 'This November, LuxurEat（露意膳） will bring its TrufflElixir range of truffle-flavoured drizzles to FHC Shanghai 2026, with fresh ideas for the family breakfast table.', 'lang' => 'en', 'alternate' => 'news/fhc-shanghai-2026-pancakes', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'fhc-shanghai-2026-pancakes', 'image' => 'media/brand-news/fhc-breakfast-pairings-2026.webp', 'datePublished' => '2026-10-24', 'author' => 'LuxurEat（露意膳）'),
        'news/sial-paris-2026-preview' => array('title' => 'LuxurEat（露意膳）、Truffleat、Caviareat 与 Ugolini Gourmet 携手亮相 SIAL Paris 2026 | LuxurEat（露意膳）', 'description' => '2026年10月17日至21日，四大品牌将齐聚巴黎，在这一全球食品行业的重要国际舞台上，呈现松露、鱼子酱及意大利特色美食。', 'lang' => 'zh', 'alternate' => 'en/news/sial-paris-2026-preview', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'sial-paris-2026-preview', 'image' => 'media/brand-news/sial-paris-2026-lemons.webp', 'datePublished' => '2026-10-06', 'author' => 'LuxurEat（露意膳）'),
        'en/news/sial-paris-2026-preview' => array('title' => 'LuxurEat（露意膳） Brands at SIAL Paris | LuxurEat（露意膳）', 'description' => 'From 17 to 21 October 2026, four brands will come together in Paris to present truffles, caviar and Italian gourmet specialties at one of the international food industry’s major global events.', 'lang' => 'en', 'alternate' => 'news/sial-paris-2026-preview', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'sial-paris-2026-preview', 'image' => 'media/brand-news/sial-paris-2026-lemons.webp', 'datePublished' => '2026-10-06', 'author' => 'LuxurEat（露意膳）'),
        'news/cifce-changsha-2026-spotlight' => array('title' => '展商推介｜TRUFFLE EAT S.R.L：携 LuxurEat（露意膳） 露意膳登陆长沙 | LuxurEat（露意膳）', 'description' => '第十一届中国国际食品餐饮博览会将于2026年9月18日至20日在长沙国际会展中心举行。TRUFFLE EAT S.R.L 将携 LuxurEat（露意膳）亮相 W2展馆 M10展位。', 'lang' => 'zh', 'alternate' => 'en/news/cifce-changsha-2026-spotlight', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'cifce-changsha-2026-spotlight', 'image' => 'media/brand-news/cifce-changsha-2026.webp', 'datePublished' => '2026-09-17', 'author' => 'CIFCE中国国际食品餐饮博览会'),
        'en/news/cifce-changsha-2026-spotlight' => array('title' => 'Truffleat and LuxurEat（露意膳） at CIFCE 2026 | LuxurEat（露意膳）', 'description' => 'The 11th China International Food & Catering Expo will take place from September 18 to 20, 2026, at the Changsha International Convention and Exhibition Center. TRUFFLE EAT S.R.L. will present LuxurEat（露意膳） at Booth M10 in Hall W2.', 'lang' => 'en', 'alternate' => 'news/cifce-changsha-2026-spotlight', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'cifce-changsha-2026-spotlight', 'image' => 'media/brand-news/cifce-changsha-2026.webp', 'datePublished' => '2026-09-17', 'author' => 'CIFCE – China International Food & Catering Expo'),
        'news/roma-bar-show-2026' => array('title' => 'LuxurEat（露意膳）携TRUFFLEAT与CAVIAREAT亮相Roma Bar Show | LuxurEat（露意膳）', 'description' => 'LuxurEat（露意膳）集团携旗下品牌 TRUFFLEAT 与 CAVIAREAT 亮相 Roma Bar Show，与饮品、调酒及餐饮行业的专业人士共同探索高品质食材在现代 Mixology 与国际餐饮场景中的更多可能。', 'lang' => 'zh', 'alternate' => 'en/news/roma-bar-show-2026', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'roma-bar-show-2026', 'image' => 'media/brand-news/roma-bar-show-2026-cover.webp', 'datePublished' => '2026-09-16', 'author' => 'arsial.lazio'),
        'en/news/roma-bar-show-2026' => array('title' => 'LuxurEat（露意膳） at Roma Bar Show 2026 | LuxurEat（露意膳）', 'description' => 'LuxurEat（露意膳） Group participated in the Roma Bar Show, presenting TRUFFLEAT and CAVIAREAT and exploring new possibilities for premium Italian ingredients within contemporary mixology and international hospitality.', 'lang' => 'en', 'alternate' => 'news/roma-bar-show-2026', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'roma-bar-show-2026', 'image' => 'media/brand-news/roma-bar-show-2026-cover.webp', 'datePublished' => '2026-09-16', 'author' => 'arsial.lazio'),
        'news/marca-china-2026-recap' => array('title' => '从广州出发，探索全球食品原料新体验——Truffleat、Luxureat 与 Ugolini 亮相 Marca China Private Label Fair 2026 | LuxurEat（露意膳）', 'description' => '9月8日至9日，Truffleat Thailand 团队前往广州参加 Marca China Private Label Fair 2026，并携四个品牌集中展示集团的产品实力。', 'lang' => 'zh', 'alternate' => 'en/news/marca-china-2026-recap', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'marca-china-2026-recap', 'image' => 'media/brand-news/marca-recap-hero.webp', 'datePublished' => '2026-09-14', 'author' => 'Truffleat Thailand'),
        'en/news/marca-china-2026-recap' => array('title' => 'LuxurEat（露意膳） at Marca China 2026 | LuxurEat（露意膳）', 'description' => 'From September 8 to 9, the Truffleat Thailand team travelled to Guangzhou for Marca China Private Label Fair 2026, bringing four group brands together in one exhibition space.', 'lang' => 'en', 'alternate' => 'news/marca-china-2026-recap', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'marca-china-2026-recap', 'image' => 'media/brand-news/marca-recap-hero.webp', 'datePublished' => '2026-09-14', 'author' => 'Truffleat Thailand'),
        'news/marca-china-2026-countdown' => array('title' => '倒计时7天｜爆品集结，抢先锁定下一款热卖单品！ | LuxurEat（露意膳）', 'description' => '广州国际自有品牌展汇聚食品、美容个护、家居日用、宠物用品等领域的优质展商，为零售商、品牌商、电商及渠道采购提供新的选品灵感。', 'lang' => 'zh', 'alternate' => 'en/news/marca-china-2026-countdown', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'marca-china-2026-countdown', 'image' => 'media/brand-news/marca-countdown-products.webp', 'datePublished' => '2026-09-01', 'author' => 'Marca China 广州国际自有品牌展'),
        'en/news/marca-china-2026-countdown' => array('title' => 'Marca China 2026: Seven Days to Discover New Products | LuxurEat（露意膳）', 'description' => 'The Guangzhou International Private Label Fair brings together quality exhibitors from food, beauty, household and pet sectors, offering retailers, brand owners, e-commerce businesses and buyers fresh sourcing inspiration.', 'lang' => 'en', 'alternate' => 'news/marca-china-2026-countdown', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'marca-china-2026-countdown', 'image' => 'media/brand-news/marca-countdown-products.webp', 'datePublished' => '2026-09-01', 'author' => 'Marca China – Guangzhou International Private Label Fair'),
        'news/marca-china-2026-italian-pavilion' => array('title' => '意大利国家展团首度亮相 Marca China 2026，携10家本土品牌集中呈现“意式制造”品质实力 | LuxurEat（露意膳）', 'description' => '意大利对外贸易委员会首次以国家展团形式参展，携10家意大利本土优质企业亮相 Marca China 2026。LuxurEat（露意膳） 展位号为 1D04。', 'lang' => 'zh', 'alternate' => 'en/news/marca-china-2026-italian-pavilion', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'marca-china-2026-italian-pavilion', 'image' => 'media/brand-news/marca-italian-pavilion.webp', 'datePublished' => '2026-08-27', 'author' => 'ITAGuangzhou'),
        'en/news/marca-china-2026-italian-pavilion' => array('title' => 'Marca China 2026: Italian Pavilion | LuxurEat（露意膳）', 'description' => 'The Italian Trade Agency will participate with an official Italian National Pavilion for the first time, bringing 10 Italian companies to Marca China 2026. LuxurEat（露意膳） will be at Booth 1D04.', 'lang' => 'en', 'alternate' => 'news/marca-china-2026-italian-pavilion', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'marca-china-2026-italian-pavilion', 'image' => 'media/brand-news/marca-italian-pavilion.webp', 'datePublished' => '2026-08-27', 'author' => 'ITAGuangzhou'),
        'news/marca-china-2026-taste-of-italy' => array('title' => '意大利好味道来了！一站式探索自有品牌食品的意式创新 | LuxurEat（露意膳）', 'description' => '当意大利悠久的美食传统遇见不断升级的消费需求，一场关于风味、品质与创新的碰撞正在发生。', 'lang' => 'zh', 'alternate' => 'en/news/marca-china-2026-taste-of-italy', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'marca-china-2026-taste-of-italy', 'image' => 'media/brand-news/marca-taste-italy.webp', 'datePublished' => '2026-08-18', 'author' => 'Marca China 广州国际自有品牌展'),
        'en/news/marca-china-2026-taste-of-italy' => array('title' => 'Marca China 2026: Italian Food Innovation | LuxurEat（露意膳）', 'description' => 'When Italy’s centuries-old culinary traditions meet evolving global consumer demand, an encounter between flavour, quality and innovation begins.', 'lang' => 'en', 'alternate' => 'news/marca-china-2026-taste-of-italy', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'marca-china-2026-taste-of-italy', 'image' => 'media/brand-news/marca-taste-italy.webp', 'datePublished' => '2026-08-18', 'author' => 'Marca China – Guangzhou International Private Label Fair'),
        'news/cicc-member-luxureat-2025' => array('title' => 'CICC会员企业介绍：LuxurEat（露意膳） | LuxurEat（露意膳）', 'description' => 'LuxurEat（露意膳） 由 Roberto Ugolini 创立，凝聚其超过25年的亚洲市场经验与深厚的意大利美食文化传统。', 'lang' => 'zh', 'alternate' => 'en/news/cicc-member-luxureat-2025', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'cicc-member-luxureat-2025', 'image' => 'media/brand-news/cicc-luxureat-logo.webp', 'datePublished' => '2025-09-29', 'author' => '中国意大利商会（CICC）'),
        'en/news/cicc-member-luxureat-2025' => array('title' => 'CICC Member Company Introduction: LuxurEat（露意膳） | LuxurEat（露意膳）', 'description' => 'Established by Roberto Ugolini, LuxurEat（露意膳） expresses more than 25 years of Asian-market experience combined with a deep Italian gastronomic heritage.', 'lang' => 'en', 'alternate' => 'news/cicc-member-luxureat-2025', 'indexable' => true, 'type' => 'NewsArticle', 'cms_kind' => 'news', 'cms_source' => 'cicc-member-luxureat-2025', 'image' => 'media/brand-news/cicc-luxureat-logo.webp', 'datePublished' => '2025-09-29', 'author' => 'China-Italy Chamber of Commerce (CICC)'),
        'blog/tartare' => array('title' => '塔塔料理：海鲜、鱼肉与肉类塔塔 | LuxurEat', 'description' => '探索 LuxurEat 与 Ugolini Group 的塔塔系列、食材选择、风味搭配与专业餐桌呈现。', 'lang' => 'zh', 'alternate' => 'en/blog/tartare', 'indexable' => true, 'type' => 'CollectionPage'),
        'en/blog/tartare' => array('title' => 'Tartare: Seafood, Fish and Meat | LuxurEat', 'description' => 'Explore LuxurEat and Ugolini Group tartare, ingredient selection, flavour pairings and professional presentation.', 'lang' => 'en', 'alternate' => 'blog/tartare', 'indexable' => true, 'type' => 'CollectionPage'),
    );
}

function luxureat_cms_seo_overrides($route) {
    static $cache = array();
    if (isset($cache[$route])) return $cache[$route];
    $cache[$route] = array();
    $catalog = luxureat_static_seo_catalog();
    if (!isset($catalog[$route])) return $cache[$route];
    $meta = $catalog[$route];
    $post = null;
    if (isset($meta['cms_source'], $meta['cms_kind'])) {
        if ($meta['cms_kind'] === 'page') {
            static $pages = null;
            if ($pages === null) $pages = function_exists('luxureat_migration_pages') ? luxureat_migration_pages() : array();
            if (in_array($route, (array) get_option('luxureat_migration_enabled', array()), true)) $post = $pages[$route] ?? null;
        } else {
            $post = luxureat_cms_post($meta['cms_source'], $meta['lang'], $meta['cms_kind']);
        }
    } elseif ($route === 'en/news/truffelixir-sweet-world') {
        $post = get_page_by_path('trufflelixir-where-truffle-meets-the-world-of-sweets', OBJECT, 'post');
    }
    // Imported blog/product drafts deliberately supply their existing public theme routes.
    if (!$post || ($post->post_status !== 'publish' && !in_array($meta['cms_kind'] ?? '', array('blog', 'product'), true))) return $cache[$route];
    foreach (array('title' => '_yoast_wpseo_title', 'description' => '_yoast_wpseo_metadesc') as $field => $key) {
        $value = get_post_meta($post->ID, $key, true);
        if (!is_string($value) || trim($value) === '') continue;
        if (function_exists('wpseo_replace_vars')) $value = wpseo_replace_vars($value, $post);
        $value = trim(wp_strip_all_tags($value));
        if ($field === 'description' && in_array($route, array('zh', 'zh/product', 'zh/about-us', 'zh/contact', 'en/brand', 'en/about-us'), true) && strlen($value) < strlen($meta['description'])) continue;
        if ($value !== '') $cache[$route][$field] = $value;
    }
    if (($meta['cms_kind'] ?? '') !== 'page') {
        $tags = wp_get_post_terms($post->ID, 'post_tag', array('fields' => 'names'));
        if (!is_wp_error($tags) && $tags) $cache[$route]['keywords'] = $tags;
    }
    return $cache[$route];
}

function luxureat_static_seo_value($field, $fallback) {
    $path = luxureat_static_current_path();
    $aliases = luxureat_static_aliases();
    $route = isset($aliases[$path]) ? $aliases[$path] : $path;
    if ($route === '' || $route === '__home') $route = 'zh';
    $values = luxureat_cms_seo_overrides($route);
    return isset($values[$field]) ? $values[$field] : html_entity_decode($fallback, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function luxureat_cms_canonical($canonical) {
    if (!is_singular('post') || is_preview()) return $canonical;
    $post = get_queried_object();
    if (!$post || $post->post_status !== 'publish') return $canonical;
    $source = get_post_meta($post->ID, '_luxureat_source_id', true);
    $lang = get_post_meta($post->ID, '_luxureat_lang', true);
    $kind = get_post_meta($post->ID, '_luxureat_kind', true);
    if (!$source || !$lang || !$kind) return $canonical;
    foreach (luxureat_static_seo_catalog() as $route => $meta) {
        if (($meta['cms_source'] ?? '') === $source && ($meta['cms_kind'] ?? '') === $kind && $meta['lang'] === $lang) {
            return luxureat_static_url($route);
        }
    }
    return $canonical;
}
add_filter('wpseo_canonical', 'luxureat_cms_canonical');
add_filter('wpseo_opengraph_url', 'luxureat_cms_canonical');

function luxureat_static_disable_yoast_output() {
    $path = luxureat_static_current_path();
    $path = $path === '' || $path === '__home' ? 'zh' : $path;
    $aliases = luxureat_static_aliases();
    $route = isset($aliases[$path]) ? $aliases[$path] : $path;
    if (!isset(luxureat_static_seo_catalog()[$route]) || !function_exists('YoastSEO')) {
        return;
    }

    $front_end = YoastSEO()->classes->get(Yoast\WP\SEO\Integrations\Front_End_Integration::class);
    remove_action('wpseo_head', array($front_end, 'present_head'), -9999);
}
add_action('template_redirect', 'luxureat_static_disable_yoast_output', -20);

function luxureat_static_public_plugin_output() {
    $path = luxureat_static_current_path();
    $path = $path === '' || $path === '__home' ? 'zh' : $path;
    $aliases = luxureat_static_aliases();
    $route = isset($aliases[$path]) ? $aliases[$path] : $path;
    if (!isset(luxureat_static_seo_catalog()[$route]) && !is_singular('post')) return;
    add_filter('jetpack_photon_skip_image', '__return_true');
    if (!is_user_logged_in() && in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', array('GET', 'HEAD'), true)) {
        // Newsletter proofs expire in 15 minutes, so cached HTML must stay younger.
        do_action('litespeed_control_set_ttl', 300);
    }
    global $wp_filter;
    foreach (array('wp' => 'baiduseo_init_session', 'wp_head' => 'baiduseo_mainpage') as $hook => $method) {
        if ($hook === 'wp' && (is_user_logged_in() || !in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', array('GET', 'HEAD'), true))) continue;
        if (!isset($wp_filter[$hook])) continue;
        // The theme owns public metadata; anonymous content needs no SEO-plugin session.
        foreach ($wp_filter[$hook]->callbacks as $priority => $callbacks) {
            foreach ($callbacks as $entry) {
                $callback = $entry['function'];
                if (is_array($callback) && $callback[0] instanceof baiduseo_common && $callback[1] === $method) {
                    remove_action($hook, $callback, $priority);
                }
            }
        }
    }
}
add_action('wp', 'luxureat_static_public_plugin_output', 0);

function luxureat_static_seo_head() {
    $path = luxureat_static_current_path();
    $path = $path === '' || $path === '__home' ? 'zh' : $path;
    $aliases = luxureat_static_aliases();
    $route = isset($aliases[$path]) ? $aliases[$path] : $path;
    $catalog = luxureat_static_seo_catalog();
    if (!isset($catalog[$route])) {
        return;
    }

    $meta = array_replace($catalog[$route], luxureat_cms_seo_overrides($route));
    if (!empty($meta['cms_source']) && ($meta['cms_kind'] ?? '') !== 'page') {
        $post = luxureat_cms_post($meta['cms_source'], $meta['lang'], $meta['cms_kind']);
        if ($post) {
            $meta['datePublished'] = get_the_date('c', $post);
            $meta['dateModified'] = get_the_modified_date('c', $post);
        }
    }
    $alternate = isset($catalog[$meta['alternate']]) ? $catalog[$meta['alternate']] : null;
    $zh_route = $meta['lang'] === 'zh' ? $route : $meta['alternate'];
    $canonical = luxureat_static_url($route);
    if (in_array($route, array('zh/product', 'en/product'), true) && isset($_GET['category'])) {
        echo '<meta name="robots" content="noindex, follow">' . "
";
    }
    $image = get_template_directory_uri() . '/assets/' . $meta['image'];
    echo '<link rel="canonical" href="' . esc_url($canonical) . '">' . "
";
    echo '<link rel="alternate" hreflang="zh-CN" href="' . esc_url(luxureat_static_url($zh_route)) . '">' . "
";
    if ($alternate) {
        $en_route = $meta['lang'] === 'en' ? $route : $meta['alternate'];
        echo '<link rel="alternate" hreflang="en" href="' . esc_url(luxureat_static_url($en_route)) . '">' . "
";
    }
    $content_type = isset($meta['contentType']) ? $meta['contentType'] : $meta['type'];
    $is_article = in_array($meta['type'], array('Article', 'NewsArticle'), true);
    $og_type = $is_article ? 'article' : ($content_type === 'Product' ? 'product' : 'website');
    echo '<meta property="og:type" content="' . esc_attr($og_type) . '">' . "
";
    echo '<meta property="og:site_name" content="LuxurEat">' . "
";
    echo '<meta property="og:locale" content="' . esc_attr($meta['lang'] === 'zh' ? 'zh_CN' : 'en_US') . '">' . "
";
    echo '<meta property="og:title" content="' . esc_attr($meta['title']) . '">' . "
";
    echo '<meta property="og:description" content="' . esc_attr($meta['description']) . '">' . "
";
    echo '<meta property="og:url" content="' . esc_url($canonical) . '">' . "
";
    echo '<meta property="og:image" content="' . esc_url($image) . '">' . "
";
    echo '<meta name="twitter:card" content="summary_large_image">' . "
";
    echo '<meta name="twitter:title" content="' . esc_attr($meta['title']) . '">' . "
";
    echo '<meta name="twitter:description" content="' . esc_attr($meta['description']) . '">' . "
";
    echo '<meta name="twitter:image" content="' . esc_url($image) . '">' . "
";
    $schema = array(
        '@context' => 'https://schema.org',
        '@type' => $content_type,
        'name' => $meta['title'],
        'headline' => $is_article ? $meta['title'] : null,
        'description' => $meta['description'],
        'keywords' => ($is_article || $meta['type'] === 'Recipe') && isset($meta['keywords']) ? $meta['keywords'] : null,
        'url' => $canonical,
        'image' => $image,
        'inLanguage' => $content_type === 'Product' ? null : ($meta['lang'] === 'zh' ? 'zh-CN' : 'en'),
        'isPartOf' => $content_type === 'Product' ? null : array('@type' => 'WebSite', 'name' => 'LuxurEat', 'url' => luxureat_static_url('zh')),
        'sku' => $content_type === 'Product' ? $meta['sku'] : null,
        'brand' => $content_type === 'Product' ? array('@type' => 'Brand', 'name' => $meta['brand']) : null,
        'category' => in_array($content_type, array('Product', 'Recipe'), true) ? $meta['category'] : null,
        'startDate' => $meta['type'] === 'Event' ? $meta['startDate'] : null,
        'endDate' => $meta['type'] === 'Event' ? $meta['endDate'] : null,
        'eventStatus' => $meta['type'] === 'Event' ? 'https://schema.org/EventScheduled' : null,
        'eventAttendanceMode' => $meta['type'] === 'Event' ? 'https://schema.org/OfflineEventAttendanceMode' : null,
        'location' => $meta['type'] === 'Event' ? array('@type' => 'Place', 'name' => $meta['location'], 'address' => array('@type' => 'PostalAddress', 'name' => $meta['location'], 'addressLocality' => $meta['city'], 'addressCountry' => $meta['country'])) : null,
        'organizer' => $meta['type'] === 'Event' ? array('@type' => 'Organization', 'name' => 'LuxurEat', 'url' => luxureat_static_url('zh')) : null,
        'totalTime' => $meta['type'] === 'Recipe' && $meta['totalTime'] ? $meta['totalTime'] : null,
        'recipeYield' => $meta['type'] === 'Recipe' ? $meta['yield'] : null,
        'recipeIngredient' => $meta['type'] === 'Recipe' ? $meta['ingredients'] : null,
        'recipeInstructions' => $meta['type'] === 'Recipe' ? array_map(function ($step) { return array('@type' => 'HowToStep', 'text' => $step); }, $meta['instructions']) : null,
        'nutrition' => $meta['type'] === 'Recipe' && $meta['nutrition'] ? array('@type' => 'NutritionInformation', 'description' => $meta['nutrition']) : null,
        'author' => $meta['type'] === 'Recipe' || $is_article ? array('@type' => 'Organization', 'name' => isset($meta['author']) ? $meta['author'] : 'LuxurEat', 'url' => luxureat_static_url('zh')) : null,
        'datePublished' => $is_article && !empty($meta['datePublished']) ? $meta['datePublished'] : null,
        'dateModified' => $is_article && !empty($meta['datePublished']) ? ($meta['dateModified'] ?? $meta['datePublished']) : null,
        'publisher' => $is_article || $content_type === 'WebPage' ? array('@type' => 'Organization', 'name' => 'LuxurEat', 'url' => luxureat_static_url('zh'), 'logo' => array('@type' => 'ImageObject', 'url' => get_template_directory_uri() . '/assets/media/brand/luxureat-logo.png')) : null,
    );
    $schema = array_filter($schema, function ($value) { return $value !== null; });
    echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "
";
    if ($route === 'zh') {
        echo '<script type="application/ld+json">' . wp_json_encode(array('@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => 'LuxurEat', 'alternateName' => array('LuxurEat China', '露意膳'), 'url' => luxureat_static_url('zh')), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "
";
    }
    $parent_slugs = array('Article' => 'blog', 'NewsArticle' => 'brand', 'Product' => 'product', 'Event' => 'brand', 'Recipe' => 'recipe');
    if (isset($parent_slugs[$content_type])) {
        $is_zh = $meta['lang'] === 'zh';
        $parent_route = ($is_zh ? 'zh/' : 'en/') . $parent_slugs[$content_type];
        $parent_names = array(
            'Article' => $is_zh ? '知识博客' : 'Knowledge Blog',
            'NewsArticle' => $is_zh ? '品牌新闻' : 'Brand News',
            'Product' => $is_zh ? '我们的产品' : 'Products',
            'Event' => $is_zh ? '品牌新闻' : 'Brand News',
            'Recipe' => $is_zh ? '食谱艺术' : 'Recipes',
        );
        $breadcrumb = array(
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array(
                array('@type' => 'ListItem', 'position' => 1, 'name' => $is_zh ? '首页' : 'Home', 'item' => luxureat_static_url($is_zh ? 'zh' : 'en')),
                array('@type' => 'ListItem', 'position' => 2, 'name' => $parent_names[$content_type], 'item' => luxureat_static_url($parent_route)),
                array('@type' => 'ListItem', 'position' => 3, 'name' => preg_replace('/ \| LuxurEat$/', '', $meta['title']), 'item' => $canonical),
            ),
        );
        echo '<script type="application/ld+json">' . wp_json_encode($breadcrumb, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "
";
    }
}
remove_action('wp_head', 'rel_canonical');
add_action('wp_head', 'luxureat_static_seo_head', 1);

function luxureat_static_assets() {
    $theme_dir = get_template_directory();
    $theme_uri = get_template_directory_uri();
    $path = luxureat_static_current_path();
    $path = $path === '' ? 'zh' : $path;
    $aliases = luxureat_static_aliases();
    $path = isset($aliases[$path]) ? $aliases[$path] : $path;

    wp_enqueue_style(
        'luxureat-integration',
        $theme_uri . '/integration.css',
        array(),
        filemtime($theme_dir . '/integration.css')
    );
    if (preg_match('~^(?:blog|zh/blog|en/blog)/~', $path)) {
        wp_enqueue_style('luxureat-reader-share', $theme_uri . '/assets/css/reader-share.css', array('luxureat-integration'), filemtime($theme_dir . '/assets/css/reader-share.css'));
    }

    $catalog = array(
        'image-variants' => array('src' => 'assets/data/image-variants.js', 'dependencies' => array()),
        'certification-ui' => array('src' => 'assets/js/certification-ui.js', 'dependencies' => array()),
        'market-insights-ui' => array('src' => 'assets/js/market-insights.js', 'dependencies' => array()),
        'import-export-ui' => array('src' => 'assets/js/import-export.js', 'dependencies' => array()),
        'product-data' => array('src' => 'assets/data/products.js', 'dependencies' => array()),
        'event-data' => array('src' => 'assets/data/events.js', 'dependencies' => array()),
        'gallery-data' => array('src' => 'assets/data/gallery.js', 'dependencies' => array()),
        'brand-news-data' => array('src' => 'assets/data/brand-news.js', 'dependencies' => array()),
        'journal-data' => array('src' => 'assets/data/journal.js', 'dependencies' => array()),
        'academy-index' => array('src' => 'assets/data/academy-index.js', 'dependencies' => array()),
        'brand-data' => array('src' => 'assets/data/brand.js', 'dependencies' => array()),
        'core' => array('src' => 'assets/js/core.js', 'dependencies' => array('image-variants')),
        'content-links' => array('src' => 'assets/js/content-links.js', 'dependencies' => array()),
        'search' => array('src' => 'assets/js/search.js', 'dependencies' => array()),
        'chat' => array('src' => 'assets/js/chat.js', 'dependencies' => array('core')),
        'home-interactions' => array('src' => 'assets/js/home-interactions.js', 'dependencies' => array()),
        'new-arrivals' => array('src' => 'assets/js/new-arrivals.js', 'dependencies' => array()),
        'reader-share' => array('src' => 'assets/js/reader-share.js', 'dependencies' => array('core')),
        'products' => array('src' => 'assets/js/products.js', 'dependencies' => array('product-data', 'reader-share')),
        'buy-soon' => array('src' => 'assets/js/buy-soon.js', 'dependencies' => array()),
        'events' => array('src' => 'assets/js/events.js', 'dependencies' => array('event-data')),
        'gallery' => array('src' => 'assets/js/gallery.js', 'dependencies' => array('event-data', 'gallery-data')),
        'journal' => array('src' => 'assets/js/journal.js', 'dependencies' => array('journal-data', 'reader-share')),
        'academy' => array('src' => 'assets/js/academy.js', 'dependencies' => array('academy-index', 'reader-share')),
        'brand' => array('src' => 'assets/js/brand.js', 'dependencies' => array('brand-data')),
    );
    $assets_by_path = array(
        'zh' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'home-interactions', 'buy-soon'),
        'zh/about-us' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'journal-data', 'reader-share', 'journal'),
        'zh/product' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'product-data', 'reader-share', 'products', 'buy-soon'),
        'zh/new' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'journal-data', 'reader-share', 'journal', 'new-arrivals'),
        'zh/recipe' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'journal-data', 'reader-share', 'journal'),
        'zh/brand' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'event-data', 'gallery-data', 'brand-news-data', 'journal-data', 'reader-share', 'journal'),
        'zh/gallery' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'event-data', 'gallery-data', 'brand-news-data', 'journal-data', 'gallery', 'reader-share', 'journal'),
        'zh/blog' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'academy-index', 'reader-share', 'academy'),
        'zh/certification' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'certification-ui'),
        'zh/cooperation' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'brand-data', 'brand'),
        'zh/china-market-insights' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'market-insights-ui'),
        'zh/import-export-services' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'import-export-ui'),
        'zh/contact' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'brand-data', 'brand'),
        'en' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'home-interactions', 'buy-soon'),
        'en/about-us' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'journal-data', 'reader-share', 'journal'),
        'en/product' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'product-data', 'reader-share', 'products', 'buy-soon'),
        'en/new' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'journal-data', 'reader-share', 'journal', 'new-arrivals'),
        'en/recipe' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'journal-data', 'reader-share', 'journal'),
        'en/brand' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'event-data', 'gallery-data', 'brand-news-data', 'journal-data', 'reader-share', 'journal'),
        'en/gallery' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'event-data', 'gallery-data', 'brand-news-data', 'journal-data', 'gallery', 'reader-share', 'journal'),
        'en/blog' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'academy-index', 'reader-share', 'academy'),
        'en/certification' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'certification-ui'),
        'en/cooperation' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'brand-data', 'brand'),
        'en/china-market-insights' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'market-insights-ui'),
        'en/import-export-services' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'import-export-ui'),
        'en/contact' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'brand-data', 'brand'),
        'blog/tartare' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'academy-index', 'reader-share', 'academy'),
        'en/blog/tartare' => array('image-variants', 'core', 'content-links', 'search', 'chat', 'academy-index', 'reader-share', 'academy'),
        'blog/caviar-after-opening' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/caviar-after-opening' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/baerii-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/baerii-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/beluga-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/beluga-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/kaluga-amur-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/kaluga-amur-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/oscetra-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/oscetra-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/sevruga-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/sevruga-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/white-sturgeon-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/white-sturgeon-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/history-of-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/history-of-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/main-types-of-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/main-types-of-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/caviar-processing' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/caviar-processing' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/olive-oil-basics' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/olive-regions' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/olive-tasting' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/gelato-vs-ice-cream' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/gelato-history' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/ugolini-gelato-mix' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/olive-oil-basics' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/olive-regions' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/olive-tasting' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/gelato-vs-ice-cream' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/gelato-history' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/ugolini-gelato-mix' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/italian-food-culture' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/italian-food-culture' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/italy-regions' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/italy-regions' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/regional-traditions' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/regional-traditions' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/ingredients-territory' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/ingredients-territory' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/table-etiquette' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/table-etiquette' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/cooking-techniques' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/cooking-techniques' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/pasta-academy' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/pasta-academy' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/pairings-class' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/pairings-class' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/olive-nutrition' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/olive-nutrition' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/olive-cultivars' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/olive-cultivars' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/olive-how-to-choose' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/olive-how-to-choose' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/olive-storage' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/olive-storage' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/olive-fasting' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/olive-fasting' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/olive-myths' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/olive-myths' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/olive-recipes-guide' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/olive-recipes-guide' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/pizza-fundamentals' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/pizza-fundamentals' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/gelato-flavours' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/gelato-flavours' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/nutrition-labels' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/nutrition-labels' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/allergens-guide' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/allergens-guide' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/clean-label' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/clean-label' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/nutrition-myths' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/nutrition-myths' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/italian-gelato-vs-ice-cream' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/story-of-italian-gelato' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/truffle-meets-dessert' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/evo-vs-common-cooking-oil' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/story-of-italian-evo' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/evo-chocolate-dessert' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/choose-use-store-evo' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/neapolitan-roman-pizza-styles' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/story-of-italian-pizza' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/modern-pinsa-romana' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/truffle-gelato-at-home' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/pizza-pinsa-at-home' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/china-italian-gelato' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/china-italian-evo' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/china-pizza-pinsa' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/italian-gelato-vs-ice-cream' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/story-of-italian-gelato' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/truffle-meets-dessert' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/evo-vs-common-cooking-oil' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/story-of-italian-evo' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/evo-chocolate-dessert' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/choose-use-store-evo' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/neapolitan-roman-pizza-styles' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/story-of-italian-pizza' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/modern-pinsa-romana' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/truffle-gelato-at-home' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/pizza-pinsa-at-home' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/china-italian-gelato' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/china-italian-evo' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/china-pizza-pinsa' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/dictionary-spaghetti-history' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/dictionary-spaghetti-history' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/caviar-nutrition' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/caviar-omega-3' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/caviar-nutrition' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/caviar-omega-3' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/truffle-what-is-truffle' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/truffle-truffle-types' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/truffle-italian-truffle-map' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/truffle-truffle-aroma-pairing' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/truffle-buying-truffle-products' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/truffle-what-is-truffle' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/truffle-truffle-types' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/truffle-italian-truffle-map' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/truffle-truffle-aroma-pairing' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/truffle-buying-truffle-products' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/dictionary-italian-menu' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/dictionary-pasta-risotto' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/dictionary-cheese-cured-meat' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/dictionary-cooking-methods' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/dictionary-food-labels' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/dictionary-italian-menu' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/dictionary-pasta-risotto' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/dictionary-cheese-cured-meat' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/dictionary-cooking-methods' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/dictionary-food-labels' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/producers-truffle-hunters' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/producers-parmigiano-cheesemakers' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/producers-modena-acetaia' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/producers-neapolitan-pizzaiuolo' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/producers-modern-gelatiere' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/producers-truffle-hunters' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/producers-parmigiano-cheesemakers' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/producers-modena-acetaia' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/producers-neapolitan-pizzaiuolo' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/producers-modern-gelatiere' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/luxureat-seafood-tartare-professional-table' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/luxureat-seafood-tartare-professional-table' => array('image-variants', 'core', 'content-links', 'search'),
        'blog/ugolini-luxureat-tartare-presentation' => array('image-variants', 'core', 'content-links', 'search'),
        'en/blog/ugolini-luxureat-tartare-presentation' => array('image-variants', 'core', 'content-links', 'search'),
        'product/beluga' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/beluga' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/amur' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/amur' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/royal-baerii' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/royal-baerii' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/russian-oscetra' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/russian-oscetra' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/royal-kaluga' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/royal-kaluga' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/royal-oscetra' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/royal-oscetra' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/white-truffle-oil-60ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/white-truffle-oil-60ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/white-truffle-oil-250ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/white-truffle-oil-250ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/white-truffle-evoo-60ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/white-truffle-evoo-60ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/white-truffle-evoo-250ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/white-truffle-evoo-250ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/summer-truffle-slices-50g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/summer-truffle-slices-50g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/summer-truffle-slices-80g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/summer-truffle-slices-80g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/summer-truffle-slices-180g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/summer-truffle-slices-180g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/summer-truffle-slices-water-350g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/summer-truffle-slices-water-350g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/summer-truffle-slices-oil-350g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/summer-truffle-slices-oil-350g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/truffle-honey-50g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/truffle-honey-50g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/truffle-honey-170g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/truffle-honey-170g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/white-truffle-sauce-80g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/white-truffle-sauce-80g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/white-truffle-sauce-500g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/white-truffle-sauce-500g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/black-truffle-sauce-80g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/black-truffle-sauce-80g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/black-truffle-sauce-180g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/black-truffle-sauce-180g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/black-truffle-sauce-500g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/black-truffle-sauce-500g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/whole-summer-truffles-35g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/whole-summer-truffles-35g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/whole-summer-truffles-55g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/whole-summer-truffles-55g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/whole-summer-truffles-110g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/whole-summer-truffles-110g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/whole-summer-truffles-275g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/whole-summer-truffles-275g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/winter-black-truffle-sauce-80g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/winter-black-truffle-sauce-80g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/winter-black-truffle-sauce-180g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/winter-black-truffle-sauce-180g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/winter-black-truffle-sauce-500g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/winter-black-truffle-sauce-500g' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/winter-black-truffle-juice-350ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/winter-black-truffle-juice-350ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/maccheroncini-di-campofilone-pgi' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/maccheroncini-di-campofilone-pgi' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/linguine-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/linguine-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/fettuccine-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/fettuccine-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/tagliatelle-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/tagliatelle-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/chitarrine-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/chitarrine-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/pappardelle-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/pappardelle-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/sfoglia-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/sfoglia-di-campofilone' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/saffron-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/saffron-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/truffle-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/truffle-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/porcini-mushroom-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/porcini-mushroom-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/squid-ink-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/squid-ink-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/chili-pepper-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/chili-pepper-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/sage-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/sage-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/spinach-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/spinach-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/nettle-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/nettle-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/lemon-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/lemon-fettuccine' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/rigatoni' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/rigatoni' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/penne-triangolari' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/penne-triangolari' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/mezze-maniche' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/mezze-maniche' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/fusilloni' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/fusilloni' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/spaghetti-ad-archetto' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/spaghetti-ad-archetto' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/spaghetti-quadrati-ad-archetto' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/spaghetti-quadrati-ad-archetto' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/bucatini-ad-archetto' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/bucatini-ad-archetto' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/truffelixir-dark-chocolate-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/truffelixir-dark-chocolate-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/truffelixir-strawberry-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/truffelixir-strawberry-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/truffelixir-spicy-mango-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/truffelixir-spicy-mango-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/truffelixir-pistachio-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/truffelixir-pistachio-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/truffelixir-tamarind-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/truffelixir-tamarind-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/truffelixir-madagascar-vanilla-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/truffelixir-madagascar-vanilla-100ml' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'product/tincaviar-packaging' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'en/product/tincaviar-packaging' => array('image-variants', 'core', 'content-links', 'search', 'buy-soon'),
        'recipe/truffle-eggs' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/truffle-toast' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/truffle-tagliolini' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/truffle-ravioli' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/black-truffle-risotto' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/mushroom-soup' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/beef-carpaccio-scallop-truffle' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/shrimp-tartare-truffle' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/sweet-bread-butter-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/truffle-tiramisu' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/olive-bruschetta' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/olive-pasta' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/pizza-margherita' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/gelato-classic' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/truffle-eggs' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/truffle-toast' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/truffle-tagliolini' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/truffle-ravioli' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/black-truffle-risotto' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/mushroom-soup' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/beef-carpaccio-scallop-truffle' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/shrimp-tartare-truffle' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/sweet-bread-butter-caviar' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/truffle-tiramisu' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/olive-bruschetta' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/olive-pasta' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/pizza-margherita' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/gelato-classic' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/olive-panzanella' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/olive-panzanella' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/olive-pinzimonio' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/olive-pinzimonio' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/light-fennel-orange-salad' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/light-fennel-orange-salad' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/light-grilled-zucchini' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/light-grilled-zucchini' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/light-sea-bass-acqua-pazza' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/light-sea-bass-acqua-pazza' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/family-spaghetti-pomodoro' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/family-spaghetti-pomodoro' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/family-zucchini-frittata' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/family-zucchini-frittata' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/family-chicken-cacciatora' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/family-chicken-cacciatora' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/truffle-summer-crostini' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/truffle-summer-crostini' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/truffle-trout' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/truffle-trout' => array('image-variants', 'core', 'content-links', 'search'),
        'recipe/truffle-lamb' => array('image-variants', 'core', 'content-links', 'search'),
        'en/recipe/truffle-lamb' => array('image-variants', 'core', 'content-links', 'search'),
        'news/italian-truffle-meets-eastern-umami' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/italian-truffle-meets-eastern-umami' => array('image-variants', 'core', 'content-links', 'search'),
        'news/fuyuan-sturgeon-caviar-origin' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/fuyuan-sturgeon-caviar-origin' => array('image-variants', 'core', 'content-links', 'search'),
        'news/tincaviar-original-tins' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/tincaviar-original-tins' => array('image-variants', 'core', 'content-links', 'search'),
        'news/thai-durian-white-truffle' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/thai-durian-white-truffle' => array('image-variants', 'core', 'content-links', 'search'),
        'news/truffelixir-sweet-world' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/truffelixir-sweet-world' => array('image-variants', 'core', 'content-links', 'search'),
        'news/fhc-shanghai-2026-new-products' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/fhc-shanghai-2026-new-products' => array('image-variants', 'core', 'content-links', 'search'),
        'news/sial-paris-2026-lazio-global' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/sial-paris-2026-lazio-global' => array('image-variants', 'core', 'content-links', 'search'),
        'news/fhc-shanghai-2026-breakfast' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/fhc-shanghai-2026-breakfast' => array('image-variants', 'core', 'content-links', 'search'),
        'news/fhc-shanghai-2026-pancakes' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/fhc-shanghai-2026-pancakes' => array('image-variants', 'core', 'content-links', 'search'),
        'news/sial-paris-2026-preview' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/sial-paris-2026-preview' => array('image-variants', 'core', 'content-links', 'search'),
        'news/cifce-changsha-2026-spotlight' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/cifce-changsha-2026-spotlight' => array('image-variants', 'core', 'content-links', 'search'),
        'news/roma-bar-show-2026' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/roma-bar-show-2026' => array('image-variants', 'core', 'content-links', 'search'),
        'news/marca-china-2026-recap' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/marca-china-2026-recap' => array('image-variants', 'core', 'content-links', 'search'),
        'news/marca-china-2026-countdown' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/marca-china-2026-countdown' => array('image-variants', 'core', 'content-links', 'search'),
        'news/marca-china-2026-italian-pavilion' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/marca-china-2026-italian-pavilion' => array('image-variants', 'core', 'content-links', 'search'),
        'news/marca-china-2026-taste-of-italy' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/marca-china-2026-taste-of-italy' => array('image-variants', 'core', 'content-links', 'search'),
        'news/cicc-member-luxureat-2025' => array('image-variants', 'core', 'content-links', 'search'),
        'en/news/cicc-member-luxureat-2025' => array('image-variants', 'core', 'content-links', 'search'),
    );

    foreach (isset($assets_by_path[$path]) ? $assets_by_path[$path] : array('image-variants', 'core', 'content-links') as $handle) {
        if (!isset($catalog[$handle])) {
            continue;
        }
        $script = $catalog[$handle];
        $source = $theme_dir . '/' . $script['src'];
        if (!is_file($source)) {
            continue;
        }
        $dependencies = array_map(function ($dependency) {
            return 'luxureat-' . $dependency;
        }, $script['dependencies']);
        wp_enqueue_script(
            'luxureat-' . $handle,
            $theme_uri . '/' . $script['src'],
            $dependencies,
            filemtime($source),
            true
        );
        $cms_kinds = array('journal-data' => 'recipe', 'academy-index' => 'blog', 'gallery-data' => 'gallery', 'brand-news-data' => 'news');
        if (isset($cms_kinds[$handle])) {
            $kind = $cms_kinds[$handle];
            wp_add_inline_script('luxureat-' . $handle,
                'window.LUXUREAT_CMS = window.LUXUREAT_CMS || {}; window.LUXUREAT_CMS[' . wp_json_encode($kind) . '] = ' . wp_json_encode(luxureat_cms_payload($kind, strpos($path, 'en') === 0 ? 'en' : 'zh'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';',
                'after');
        }
        if ($handle === 'core') {
            wp_localize_script('luxureat-core', 'LuxureatNewsletter', array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('luxureat_newsletter'),
                'botChallenge' => luxureat_static_bot_challenge(),
            ));
        }
        if ($handle === 'brand' && in_array($path, array('zh/contact', 'en/contact', 'zh/cooperation', 'en/cooperation'), true)) {
            wp_localize_script('luxureat-brand', 'LuxureatContact', array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('luxureat_contact'),
            ));
        }
    }
}
add_action('wp_enqueue_scripts', 'luxureat_static_assets');
// Use ordinary document navigation while investigating refresh-only blank pages.
add_filter('wp_speculation_rules_configuration', '__return_null');

function luxureat_static_trim_plugin_assets() {
    $path = luxureat_static_current_path();
    $aliases = luxureat_static_aliases();
    $path = isset($aliases[$path]) ? $aliases[$path] : ($path === '' ? 'zh' : $path);
    if (!isset(luxureat_static_routes()[$path])) {
        return;
    }

    foreach (array('woocommerce-layout', 'woocommerce-smallscreen', 'woocommerce-general', 'wc-blocks-style') as $handle) {
        wp_dequeue_style($handle);
    }
    foreach (array(
        'wc-jquery-blockui', 'wc-add-to-cart', 'wc-js-cookie', 'woocommerce',
        'woocommerce-analytics', 'woocommerce-analytics-client', 'sourcebuster-js',
        'wc-order-attribution', 'googlesitekit-events-provider-woocommerce',
        'jetpack-stats', 'jquery', 'jquery-core', 'jquery-migrate'
    ) as $handle) {
        wp_dequeue_script($handle);
    }
}
add_action('wp_enqueue_scripts', 'luxureat_static_trim_plugin_assets', 999);
add_action('wp_print_styles', 'luxureat_static_trim_plugin_assets', PHP_INT_MAX);
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('wp_enqueue_scripts', 'wp_enqueue_emoji_styles');
add_filter('emoji_svg_url', '__return_false');

function luxureat_static_resource_hints($urls, $relation_type) {
    if ($relation_type !== 'preconnect') {
        return $urls;
    }
    return array_values(array_filter($urls, function ($url) {
        $href = is_array($url) && isset($url['href']) ? $url['href'] : $url;
        return !preg_match('#^(?:(?:https?:)?//)?[ic]0\.wp\.com/?$#i', (string) $href);
    }));
}
add_filter('wp_resource_hints', 'luxureat_static_resource_hints', PHP_INT_MAX, 2);

function luxureat_static_filter_plugin_style($html, $handle) {
    $path = luxureat_static_current_path();
    $aliases = luxureat_static_aliases();
    $path = isset($aliases[$path]) ? $aliases[$path] : ($path === '' ? 'zh' : $path);
    if (isset(luxureat_static_routes()[$path]) && in_array($handle, array('wc-blocks-style', 'woocommerce-inline'), true)) {
        return '';
    }
    return $html;
}
add_filter('style_loader_tag', 'luxureat_static_filter_plugin_style', PHP_INT_MAX, 2);

function luxureat_static_delay_analytics($tag, $handle, $src) {
    $path = luxureat_static_current_path();
    $aliases = luxureat_static_aliases();
    $path = isset($aliases[$path]) ? $aliases[$path] : ($path === '' ? 'zh' : $path);
    if ($handle === 'google_gtagjs' && isset(luxureat_static_routes()[$path])) {
        return '<script data-lux-analytics-src="' . esc_url($src) . '"></script>';
    }
    return $tag;
}
add_filter('script_loader_tag', 'luxureat_static_delay_analytics', PHP_INT_MAX, 3);

function luxureat_static_bot_challenge() {
    $payload = time() . '.' . wp_generate_password(16, false, false);
    return $payload . '.' . hash_hmac('sha256', $payload, wp_salt('nonce'));
}

function luxureat_static_verify_bot_challenge() {
    $token = isset($_POST['bot_challenge']) ? sanitize_text_field(wp_unslash($_POST['bot_challenge'])) : '';
    $nonce = isset($_POST['bot_nonce']) ? sanitize_text_field(wp_unslash($_POST['bot_nonce'])) : '';
    $proof = isset($_POST['bot_proof']) ? sanitize_text_field(wp_unslash($_POST['bot_proof'])) : '';
    $parts = explode('.', $token);
    if (
        count($parts) !== 3 ||
        !ctype_digit($parts[0]) ||
        abs(time() - (int) $parts[0]) > 15 * MINUTE_IN_SECONDS ||
        !hash_equals(hash_hmac('sha256', $parts[0] . '.' . $parts[1], wp_salt('nonce')), $parts[2]) ||
        !preg_match('/^[a-f0-9]{32}$/', $nonce) ||
        !ctype_digit($proof) ||
        (int) $proof > 1000000 ||
        substr(hash('sha256', $token . ':' . $nonce . ':' . $proof), 0, 3) !== '000'
    ) {
        return false;
    }

    $replay_key = 'lux_bot_' . hash('sha256', $token . ':' . $nonce . ':' . $proof);
    if (get_transient($replay_key)) {
        return false;
    }
    set_transient($replay_key, 1, 15 * MINUTE_IN_SECONDS);
    return true;
}




function luxureat_static_mailpoet_subscribe($email) {
    if (!class_exists('\MailPoet\API\API')) {
        return new WP_Error('mailpoet_unavailable');
    }

    try {
        $api = \MailPoet\API\API::MP('v1');
        $lists = array_values(array_filter($api->getLists(), function ($list) {
            return isset($list['type']) && $list['type'] === 'default' && empty($list['deleted_at']);
        }));
        if (!$lists) {
            return new WP_Error('mailpoet_list_missing');
        }

        $preferred = array_values(array_filter($lists, function ($list) {
            return stripos($list['name'], 'LuxurEat') !== false;
        }));
        $list_id = (int) ($preferred ? $preferred[0]['id'] : $lists[0]['id']);
        $options = array('send_confirmation_email' => true, 'schedule_welcome_email' => true);
        try {
            $subscriber = $api->getSubscriber($email);
            $already_subscribed = isset($subscriber['status']) && $subscriber['status'] === 'subscribed';
            $api->subscribeToLists($subscriber['id'], array($list_id), $options);
            if ($already_subscribed) {
                return 'already_subscribed';
            }
        } catch (\MailPoet\API\MP\v1\APIException $error) {
            if ((int) $error->getCode() !== 4) {
                throw $error;
            }
            $api->addSubscriber(array('email' => $email), array($list_id), $options);
        }
        return 'confirmation_sent';
    } catch (\Throwable $error) {
        return new WP_Error('mailpoet_failed');
    }
}

function luxureat_static_newsletter_ajax() {
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'luxureat_newsletter')) {
        wp_send_json_error(array('message' => "请刷新页面后重试。
Please refresh the page and try again."), 403);
    }
    if (!empty($_POST['company']) || !luxureat_static_verify_bot_challenge()) {
        wp_send_json_error(array('message' => "安全验证失败，请刷新页面后重试。
Security verification failed. Please refresh the page and try again."), 403);
    }
    $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
    if (!is_email($email)) {
        wp_send_json_error(array('message' => "请输入正确的邮箱格式。
Please enter a valid email address."), 400);
    }
    $remote_address = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
    $rate_key = 'lux_newsletter_' . hash_hmac('sha256', strtolower($email) . '|' . $remote_address, wp_salt('nonce'));
    if (get_transient($rate_key)) {
        wp_send_json_error(array('message' => "确认邮件已经发送，请检查收件箱或垃圾邮件。
A confirmation email has already been sent. Please check your inbox or spam folder."), 429);
    }
    $subscribed = luxureat_static_mailpoet_subscribe($email);
    if (is_wp_error($subscribed)) {
        wp_send_json_error(array('message' => "订阅失败，请稍后再试。
Subscription failed. Please try again later."), 503);
    }
    set_transient($rate_key, '1', 10 * MINUTE_IN_SECONDS);
    wp_send_json_success(array('state' => 'confirmation_sent', 'message' => "如果该邮箱尚未订阅，确认邮件将会发送。请检查收件箱或垃圾邮件。
If this email is not already subscribed, a confirmation message will be sent. Please check your inbox or spam folder."));
}
add_action('wp_ajax_nopriv_luxureat_newsletter', 'luxureat_static_newsletter_ajax');
add_action('wp_ajax_luxureat_newsletter', 'luxureat_static_newsletter_ajax');


function luxureat_static_contact_ajax() {
    $is_zh = isset($_POST['lang']) && sanitize_key(wp_unslash($_POST['lang'])) === 'zh';
    $message = function ($zh, $en) use ($is_zh) { return $is_zh ? $zh : $en; };
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'luxureat_contact')) {
        wp_send_json_error(array('message' => $message('请刷新页面后重试。', 'Please refresh the page and try again.')), 403);
    }
    if (!empty($_POST['website'])) {
        wp_send_json_error(array('message' => $message('安全验证失败，请刷新页面后重试。', 'Security verification failed. Please refresh the page and try again.')), 403);
    }

    $name = isset($_POST['name']) ? trim(sanitize_text_field(wp_unslash($_POST['name']))) : '';
    $company = isset($_POST['company']) ? trim(sanitize_text_field(wp_unslash($_POST['company']))) : '';
    $product_industry = isset($_POST['product_industry']) ? trim(sanitize_text_field(wp_unslash($_POST['product_industry']))) : '';
    $estimated_quantity = isset($_POST['estimated_quantity']) ? trim(sanitize_text_field(wp_unslash($_POST['estimated_quantity']))) : '';
    $delivery_market = isset($_POST['delivery_market']) ? trim(sanitize_text_field(wp_unslash($_POST['delivery_market']))) : '';
    $target_date = isset($_POST['target_date']) ? trim(sanitize_text_field(wp_unslash($_POST['target_date']))) : '';
    $is_b2b_quote = isset($_POST['form_context']) && sanitize_key(wp_unslash($_POST['form_context'])) === 'b2b_quote';
    $phone = isset($_POST['phone']) ? trim(sanitize_text_field(wp_unslash($_POST['phone']))) : '';
    $raw_email = isset($_POST['email']) ? trim((string) wp_unslash($_POST['email'])) : '';
    $email = sanitize_email($raw_email);
    $inquiry_type = isset($_POST['inquiry_type']) ? trim(sanitize_text_field(wp_unslash($_POST['inquiry_type']))) : '';
    $content = isset($_POST['message']) ? trim(sanitize_textarea_field(wp_unslash($_POST['message']))) : '';
    $inquiry_labels = array(
        '产品与采购咨询' => 'Richieste su prodotti e acquisti',
        '经销及渠道合作' => 'Distribuzione e partnership commerciali',
        '酒店餐饮与专业供应' => 'Fornitura per hotel, ristorazione e professionisti',
        '自有品牌与私人定制' => 'Private label e personalizzazione su misura',
        '企业礼赠与项目合作' => 'Regali aziendali e collaborazioni di progetto',
        '品牌、媒体合作' => 'Collaborazioni con brand e media',
        '其他' => 'Altro',
        'Product & Purchasing Enquiries' => 'Richieste su prodotti e acquisti',
        'Distribution & Channel Partnerships' => 'Distribuzione e partnership commerciali',
        'Hospitality, Catering & Professional Supply' => 'Fornitura per hotel, ristorazione e professionisti',
        'Private Label & Bespoke Customisation' => 'Private label e personalizzazione su misura',
        'Corporate Gifting & Project Partnerships' => 'Regali aziendali e collaborazioni di progetto',
        'Brand & Media Partnerships' => 'Collaborazioni con brand e media',
        'Other' => 'Altro',
    );
    if ($name === '' || ($raw_email === '' && $phone === '') || (!$is_b2b_quote && $content === '') || !isset($inquiry_labels[$inquiry_type])) {
        wp_send_json_error(array('message' => $message('请填写所有必填信息。', 'Please complete all required fields.')), 400);
    }
    if ($is_b2b_quote && $product_industry === '') {
        wp_send_json_error(array('message' => $message('请填写所有必填报价信息。', 'Please complete all required quote details.')), 400);
    }
    if (strlen($name) > 240 || strlen($company) > 360 || strlen($product_industry) > 360 || strlen($estimated_quantity) > 240 || strlen($delivery_market) > 360 || strlen($target_date) > 120 || strlen($phone) > 120 || strlen($content) > 12000 || ($raw_email !== '' && !is_email($email))) {
        wp_send_json_error(array('message' => $message('请检查所填信息后重试。', 'Please check the information and try again.')), 400);
    }

    $remote_address = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
    $rate_key = 'lux_contact_' . hash_hmac('sha256', $remote_address, wp_salt('nonce'));
    if (get_transient($rate_key)) {
        wp_send_json_error(array('message' => $message('信息已提交，请稍后再试。', 'Your message was submitted. Please wait before trying again.')), 429);
    }

    $subject = $name . ' + ' . $inquiry_labels[$inquiry_type];
    $body = "Nome: " . $name . "
"
        . "Azienda: " . ($company ?: 'Non fornito') . "
"
        . "Prodotto / Settore: " . ($product_industry ?: 'Non fornito') . "
"
        . ($is_b2b_quote ? "Quantità stimata: " . $estimated_quantity . "
"
            . "Mercato di consegna: " . $delivery_market . "
"
            . "Data di consegna desiderata: " . ($target_date ?: 'Non fornito') . "
" : '')
        . "Telefono / WeChat: " . ($phone ?: 'Non fornito') . "
"
        . "E-mail: " . ($email ?: 'Non fornito') . "

"
        . "Messaggio:
" . $content;
    $headers = $email !== '' ? array('Reply-To: ' . $name . ' <' . $email . '>') : array();
    if (!wp_mail('roberto@ugolinigroup.com', $subject, $body, $headers)) {
        wp_send_json_error(array('message' => $message('暂时无法发送，请稍后再试。', 'Your message could not be sent. Please try again later.')), 500);
    }
    set_transient($rate_key, 1, 30);
    wp_send_json_success(array('message' => $message('信息已发送，我们会尽快与您联系。', 'Your message has been sent. We will be in touch soon.')));
}
add_action('wp_ajax_nopriv_luxureat_contact', 'luxureat_static_contact_ajax');
add_action('wp_ajax_luxureat_contact', 'luxureat_static_contact_ajax');



function luxureat_static_defer_scripts($tag, $handle) {
    if (strpos($handle, 'luxureat-') !== 0 || strpos($tag, ' defer') !== false) {
        return $tag;
    }

    return str_replace(' src=', ' defer src=', $tag);
}
add_filter('script_loader_tag', 'luxureat_static_defer_scripts', 10, 2);

function luxureat_static_cache_headers($headers) {
    $headers['Content-Security-Policy'] = "frame-ancestors 'self'; base-uri 'self'; object-src 'none'; upgrade-insecure-requests";
    $headers['Content-Security-Policy-Report-Only'] = "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'; script-src 'self' 'unsafe-inline' https://www.googletagmanager.com https://www.google-analytics.com; style-src 'self' 'unsafe-inline'; img-src 'self' data: https://*.openstreetmap.org https://*.wp.com; font-src 'self' data:; connect-src 'self' https://www.google-analytics.com https://*.google-analytics.com https://*.wp.com; frame-src 'self' https://trufflebar.com https://*.google.com; media-src 'self'; upgrade-insecure-requests";
    $headers['X-Frame-Options'] = 'SAMEORIGIN';
    $headers['X-Content-Type-Options'] = 'nosniff';
    $headers['Referrer-Policy'] = 'strict-origin-when-cross-origin';
    $headers['Permissions-Policy'] = 'camera=(), microphone=(), geolocation=()';
    $headers['Cross-Origin-Opener-Policy'] = 'same-origin-allow-popups';
    if (!is_admin() && !is_user_logged_in()) {
        $headers['Cache-Control'] = 'public, max-age=300, stale-while-revalidate=300';
    }

    return $headers;
}
add_filter('wp_headers', 'luxureat_static_cache_headers');

function luxureat_static_hide_server_version() {
    header_remove('X-Powered-By');
    if (!is_admin() && !is_user_logged_in()) {
        header('Cache-Control: public, max-age=300, s-maxage=300, stale-while-revalidate=300', true);
    }
}
add_action('send_headers', 'luxureat_static_hide_server_version', PHP_INT_MAX);
remove_action('wp_head', 'wp_generator');
remove_action('wp_head', 'rsd_link');
add_filter('the_generator', '__return_empty_string');

function luxureat_static_remove_xmlrpc_pingbacks($methods) {
    foreach (array('pingback.ping', 'pingback.extensions.getPingbacks') as $method) {
        unset($methods[$method]);
    }
    return $methods;
}
add_filter('xmlrpc_methods', 'luxureat_static_remove_xmlrpc_pingbacks', 999);

function luxureat_static_restrict_xmlrpc_request() {
    if (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST && (!isset($_GET['for']) || $_GET['for'] !== 'jetpack')) {
        status_header(403);
        nocache_headers();
        exit('XML-RPC is available only for Jetpack.');
    }
}
add_action('init', 'luxureat_static_restrict_xmlrpc_request', 0);

function luxureat_static_cookie_samesite_headers() {
    $cookies = array_values(array_filter(headers_list(), function ($header) {
        return stripos($header, 'Set-Cookie:') === 0;
    }));
    if (!$cookies) {
        return;
    }

    header_remove('Set-Cookie');
    foreach ($cookies as $cookie) {
        if (
            stripos($cookie, 'Set-Cookie: wordpress_') === 0 &&
            stripos($cookie, 'samesite=') === false
        ) {
            $cookie .= '; SameSite=Lax';
        }
        header($cookie, false);
    }
}

function luxureat_static_register_cookie_header_callback() {
    if (function_exists('header_register_callback')) {
        header_register_callback('luxureat_static_cookie_samesite_headers');
    }
}
add_action('init', 'luxureat_static_register_cookie_header_callback', 0);

function luxureat_static_register_routes() {
    foreach (array_keys(luxureat_static_routes()) as $route) {
        add_rewrite_rule('^' . preg_quote($route, '/') . '/?$', 'index.php?luxureat_path=' . $route, 'top');
    }

    foreach (array_keys(luxureat_static_aliases()) as $alias) {
        add_rewrite_rule('^' . preg_quote($alias, '/') . '/?$', 'index.php?luxureat_path=' . $alias, 'top');
    }

    add_rewrite_rule('^$', 'index.php?luxureat_path=__home', 'top');
}
add_action('init', 'luxureat_static_register_routes');

function luxureat_static_query_vars($vars) {
    $vars[] = 'luxureat_path';
    return $vars;
}
add_filter('query_vars', 'luxureat_static_query_vars');

function luxureat_static_template_include($template) {
    $path = luxureat_static_current_path();
    $routes = luxureat_static_routes();
    $aliases = luxureat_static_aliases();

    if ($path === '' || $path === '__home' || isset($routes[$path]) || isset($aliases[$path])) {
        return get_template_directory() . '/index.php';
    }

    return $template;
}
add_filter('template_include', 'luxureat_static_template_include');

function luxureat_static_flush_rewrites() {
    luxureat_static_register_routes();
    flush_rewrite_rules();
}
add_action('after_switch_theme', 'luxureat_static_flush_rewrites');
add_action('switch_theme', 'flush_rewrite_rules');

function luxureat_static_refresh_changed_routes() {
    $route_version = md5(wp_json_encode(array(luxureat_static_routes(), luxureat_static_aliases(), '9147b8fd37e27e1fae653ead4b040cee470a91a4')));
    if (get_option('luxureat_static_route_version') === $route_version) {
        return;
    }
    flush_rewrite_rules(false);
    if (function_exists('wp_cache_clear_cache')) {
        wp_cache_clear_cache();
    }
    if (function_exists('opcache_invalidate')) {
        opcache_invalidate(get_template_directory() . '/pages/zh/index.php', true);
        opcache_invalidate(get_template_directory() . '/pages/en/index.php', true);
    }
    do_action('litespeed_purge_all');
    update_option('luxureat_static_route_version', $route_version, false);
}
add_action('init', 'luxureat_static_refresh_changed_routes', 20);
