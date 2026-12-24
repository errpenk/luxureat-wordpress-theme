<?php
defined('ABSPATH') || exit;

require_once __DIR__ . '/collection-film.php';

// Virtual collections share the parent page ID and cannot use its excerpt.
// Map only the routes whose introductions are managed as synced patterns.
const LUXUREAT_CATEGORY_INTROS = array(
    'caviar' => 'LuxurEat Caviar Intro ZH',
    'en/caviar' => 'LuxurEat Caviar Intro EN',
);

// Public URL contract only. The WordPress catalogue defines labels and membership.
function luxureat_category_slugs() {
    return array('caviar'=>'caviar', 'truffle'=>'truffle', 'truffelixir'=>'flavoured-syrups',
        'olive-oil'=>'olive-oil', 'pasta'=>'pasta', 'packaging'=>'packaging');
}

function luxureat_category_route($lang, $key) {
    $slug = luxureat_category_slugs()[$key] ?? '';
    return $slug ? ($lang === 'en' ? 'en/' : '') . $slug : '';
}

function luxureat_category_buttons($html, $callback) {
    return preg_replace_callback('~<button\b(?=[^>]*\bdata-caviar-filter-group=["\x27]category["\x27])[^>]*\bdata-caviar-filter=["\x27]([a-z0-9-]+)["\x27][^>]*>(.*?)</button>~is', $callback, $html);
}

// Derive first-class collection routes from the same public posts as the cards.
// Do not create, update or republish any CMS record at deployment.
function luxureat_add_category_routes(&$catalog, $posts) {
    $parents = array();
    foreach (array('zh','en') as $lang) {
        $base = $lang . '/product';
        if (!isset($catalog[$base]) || $catalog[$base]['cms_kind'] !== 'page') continue;
        $parents[$catalog[$base]['native_id']] = $base;
    }
    if (!$parents) return;
    $groups = array();
    foreach ($posts as $post) {
        if (!isset($parents[$post->ID]) || $post->post_status !== 'publish' || $post->post_password !== '') continue;
        $base = $parents[$post->ID];
        if (strpos($post->post_content, '<?') !== false || !in_array($base, (array)get_option('luxureat_migration_enabled', array()), true)) continue;
        $parent = $catalog[$base];
        luxureat_category_buttons($post->post_content, function ($m) use ($base, $parent, &$groups) {
            $route = luxureat_category_route($parent['lang'], $m[1]);
            $label = trim(html_entity_decode(wp_strip_all_tags($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($route && $label !== '') {
                $groups[$route] = array('native_id'=>$parent['native_id'], 'cms_kind'=>'page', 'cms_source'=>$base,
                    'lang'=>$parent['lang'], 'type'=>'CollectionPage', 'alternate'=>'', 'indexable'=>$parent['indexable'],
                    'group'=>$m[1], 'label'=>$label, 'members'=>array());
            }
            return $m[0];
        });
    }
    if (!$groups) return;
    foreach ($posts as $post) {
        if ($post->post_type !== 'post' || $post->post_status !== 'publish' || $post->post_password !== '') continue;
        $route = get_post_meta($post->ID, '_luxureat_route', true);
        $meta = is_string($route) ? ($catalog[$route] ?? null) : null;
        if (!$meta || $meta['cms_kind'] !== 'product' || $meta['native_id'] !== $post->ID || !$meta['indexable']) continue;
        $data = luxureat_validated_product_data($post);
        if (!is_numeric($data['order'] ?? null) || trim($post->post_title) === '') continue;
        foreach ((array)($data['categories'] ?? array($data['category'] ?? '')) as $key) {
            if (!is_string($key)) continue;
            $target = luxureat_category_route($meta['lang'], $key);
            if (isset($groups[$target])) $groups[$target]['members'][$route] = (int)$data['order'];
        }
    }
    foreach ($groups as $route=>$meta) {
        if (!$meta['members'] || isset($catalog[$route])) continue;
        asort($meta['members'], SORT_NUMERIC);
        if (isset(LUXUREAT_CATEGORY_INTROS[$route])) $meta['intro_pattern'] = LUXUREAT_CATEGORY_INTROS[$route];
        $peer = luxureat_category_route($meta['lang']==='en' ? 'zh':'en', $meta['group']);
        if (!empty($groups[$peer]['members'])) $meta['alternate'] = $peer;
        $catalog[$route] = $meta;
    }
}

// One public path for both the visible navigation and BreadcrumbList.
// The primary WordPress category wins even when a product appears in multiple lists.
function luxureat_catalogue_trail($route) {
    $catalog = luxureat_static_seo_catalog(false);
    $meta = $catalog[$route] ?? array();
    $product = ($meta['cms_kind'] ?? '') === 'product';
    if (!$product && !isset($meta['group'])) return array();
    $post = get_post($meta['native_id']);
    if (!$post || $post->post_status !== 'publish' || $post->post_password !== '') return array();
    $lang = $meta['lang'];
    $base = $lang . '/product';
    $items = array();
    $add = function ($name, $url) use (&$items) {
        $items[] = array('@type'=>'ListItem', 'position'=>count($items)+1, 'name'=>$name, 'item'=>$url);
    };
    $add($lang === 'zh' ? '首页' : 'Home', luxureat_static_url($lang));
    if (luxureat_content_route_available($base)) {
        $add($lang === 'zh' ? '我们的产品' : 'Products', luxureat_static_url($base));
    }
    if ($product) {
        $data = luxureat_validated_product_data($post);
        $primary = $data['category'] ?? '';
        $collection = is_string($primary) ? luxureat_category_route($lang, $primary) : '';
        $group = $catalog[$collection] ?? array();
        if (isset($group['members'][$route]) && $group['indexable'] && luxureat_content_route_available($collection)) {
            $add($group['label'], luxureat_static_url($collection));
        }
        $title = trim(html_entity_decode(wp_strip_all_tags($post->post_title), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    } else {
        $title = $meta['label'];
    }
    if ($title === '') return array();
    $add($title, luxureat_seo_canonical($post, $route));
    return $items;
}

function luxureat_catalogue_trail_html($route) {
    $items = luxureat_catalogue_trail($route);
    if (!$items) return '';
    $lang = luxureat_static_seo_catalog(false)[$route]['lang'];
    $html = '<nav class="lux-catalogue-trail" aria-label="' . ($lang === 'zh' ? '面包屑导航' : 'Breadcrumb') . '">';
    foreach ($items as $item) {
        if ($item['position'] > 1) $html .= '<span aria-hidden="true">/</span>';
        $name = esc_html($item['name']);
        $html .= $item['position'] === count($items)
            ? '<span aria-current="page">' . $name . '</span>'
            : '<a href="' . esc_url($item['item']) . '">' . $name . '</a>';
    }
    return $html . '</nav>';
}

function luxureat_category_items($meta) {
    $catalog = luxureat_static_seo_catalog(false);
    $links = array();
    foreach ($meta['members'] as $route=>$order) {
        $post = get_post($catalog[$route]['native_id']);
        if (!$post || $post->post_status !== 'publish' || $post->post_password !== '') continue;
        $links[] = array('@type'=>'ListItem', 'position'=>count($links)+1,
            'name'=>html_entity_decode(wp_strip_all_tags($post->post_title), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'url'=>luxureat_static_url($route));
    }
    return $links;
}

function luxureat_category_intro($name, $count) {
    $matches = get_posts(array(
        'post_type'=>'wp_block', 'title'=>$name, 'post_status'=>array_keys(get_post_stati()),
        'numberposts'=>2, 'update_post_term_cache'=>false, 'update_post_meta_cache'=>false,
    ));
    if (count($matches) !== 1) return '';
    $post = $matches[0];
    if ($post->post_status !== 'publish' || $post->post_password !== '' || strpos($post->post_content, '<?') !== false) return '';
    $text = trim(html_entity_decode(wp_strip_all_tags($post->post_content, true), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    return str_replace('{count}', (string) $count, $text);
}

// Renaming or removing the pattern also changes page, search and metadata output.
function luxureat_category_intro_changed($id, $post, $update = false, $before = null) {
    if ($post->post_type !== 'wp_block') return;
    if (!in_array($post->post_title, LUXUREAT_CATEGORY_INTROS, true) &&
        !in_array($before->post_title ?? '', LUXUREAT_CATEGORY_INTROS, true)) return;
    $GLOBALS['luxureat_seo_catalog'] = null;
    if (function_exists('luxureat_queue_root_metadata')) luxureat_queue_root_metadata();
    if (function_exists('wp_cache_clear_cache')) wp_cache_clear_cache();
}
add_action('wp_after_insert_post', 'luxureat_category_intro_changed', 10, 4);
add_action('deleted_post', 'luxureat_category_intro_changed', 10, 2);

function luxureat_category_text($meta) {
    $zh = $meta['lang'] === 'zh';
    $label = $meta['label'];
    $items = luxureat_category_items($meta);
    $count = count($items);
    $site = get_option('wpseo_titles', array())['website_name'] ?? get_bloginfo('name');
    $title = $label . ($zh ? '｜' : ' | ') . $site;
    if ($count < 1) return array('title'=>$title, 'description'=>'');
    if (isset($meta['intro_pattern'])) {
        $description = luxureat_category_intro($meta['intro_pattern'], $count);
    } elseif ($count === 1) {
        $catalog = luxureat_static_seo_catalog(false);
        $post = get_post($catalog[array_key_first($meta['members'])]['native_id']);
        $description = luxureat_search_summary($post);
    } else {
        $names = array(); $units = array();
        $catalog = luxureat_static_seo_catalog(false);
        foreach ($meta['members'] as $member=>$order) {
            $data = json_decode(get_post_meta($catalog[$member]['native_id'], '_luxureat_product_data', true), true);
            $unit = $data['unit'] ?? '';
            if (is_string($unit) && preg_match('~^[0-9]+(?:[.,][0-9]+)?\s*(?:ml|g|kg|l)$~iD', $unit)) $units[$unit] = $unit;
        }
        foreach ($items as $item) {
            $name = preg_split('~\s+·\s+~u', $item['name'])[0];
            if (!$zh) $name = preg_replace('~\s+\([^()]+\)$~u', '', $name);
            if ($name !== '') $names[$name] = $name;
        }
        $names = $names ? array_values($names) : array($label);
        $examples = array_unique(array($names[0], $names[(int)floor(count($names)/3)], $names[(int)floor(count($names)*2/3)]));
        $last = array_pop($examples);
        $list = $examples ? implode($zh ? '、' : ', ', $examples) . ($zh ? '和' : ' and ') . $last : $last;
        $description = $zh ? "共 {$count} 款{$label}产品，包括{$list}。" : "Explore {$count} products including {$list}.";
        if ($units && count($units) <= 2) {
            $sizes = implode($zh ? '、' : ' and ', $units);
            $description .= $zh ? "可选规格为 {$sizes}，点击产品查看配料与询价方式。" : " Available in {$sizes}. See product details for ingredients and enquiries.";
        } else {
            $description .= $zh ? "点击产品查看包装规格与询价方式。" : " Select a product for pack sizes and enquiries.";
        }
    }
    return array('title'=>$title, 'description'=>$description);
}

// Recommend a published guide by the number of distinct product references.
// Reciprocal product links break ties; no stored catalogue snapshots or URLs.
function luxureat_category_guide($meta) {
    $catalog = luxureat_static_seo_catalog(false);
    $votes = array();
    foreach ($meta['members'] as $route=>$order) {
        $post = get_post($catalog[$route]['native_id']);
        preg_match_all('~/(?:en/)?blog/([a-z0-9-]+)/~', $post->post_content, $links);
        foreach (array_unique($links[1]) as $slug) $votes[$slug] = 1 + ($votes[$slug] ?? 0);
    }
    $best = null; $score = 0;
    foreach ($catalog as $route=>$article) {
        if ($article['cms_kind'] !== 'blog' || $article['lang'] !== $meta['lang'] || !$article['indexable']) continue;
        $post = get_post($article['native_id']);
        if (!$post || $post->post_status !== 'publish' || $post->post_password !== '') continue;
        preg_match_all('~/(?:en/)?product/([a-z0-9-]+)/~', $post->post_content, $links);
        $hits = 0;
        foreach (array_unique($links[1]) as $id) {
            $key = ($meta['lang']==='en'?'en/':'') . 'product/' . $id;
            if (isset($meta['members'][$key]) || isset($meta['members']['zh/'.$key])) $hits++;
        }
        if (!$hits) continue;
        $rank = $hits * 100 + ($votes[basename($route)] ?? 0);
        if ($rank <= $score || !luxureat_content_route_available($route)) continue;
        $summary = luxureat_search_summary($post);
        if ($summary === '' || trim($post->post_title)==='') continue;
        $best = array('title'=>$post->post_title, 'excerpt'=>$summary, 'url'=>luxureat_static_url($route),
            'image'=>luxureat_seo_image($post));
        $score = $rank;
    }
    return $best;
}

function luxureat_category_content($content, $lang, $route) {
    $catalog = luxureat_static_seo_catalog(false);
    $meta = $catalog[$route] ?? array();
    $current = $meta['group'] ?? 'all';
    $content = luxureat_category_buttons($content, function ($m) use ($lang, $current, $catalog) {
        $key = $m[1];
        $dest = $key === 'all' ? $lang.'/product' : luxureat_category_route($lang, $key);
        if (!$dest || !isset($catalog[$dest])) return $m[0];
        $active = $key === $current ? ' aria-current="page"' : '';
        return '<a data-product-category="' . esc_attr($key) . '"' . $active . ' href="' . esc_url(luxureat_static_url($dest, '#product-catalogue')) . '">' . $m[2] . '</a>';
    }, $content);
    if ($current === 'all') return $content;
    $fields = luxureat_route_seo_text($route);
    $guide = luxureat_category_guide($meta);
    $GLOBALS['luxureat_category_image'][$route] = $guide['image'] ?? '';
    $content = preg_replace_callback('~(<h1\b[^>]*>).*?(</h1>)~is', function ($m) use ($meta, $route) {
        return luxureat_catalogue_trail_html($route).$m[1].esc_html($meta['label']).$m[2];
    }, $content, 1);
    $content = preg_replace_callback('~(<p\b[^>]*\blux-page-hero-subtitle\b[^>]*>).*?(</p>)~is', function ($m) use ($fields, $meta) {
        $class = isset($meta['intro_pattern']) ? 'block lux-category-intro' : 'block';
        return $m[1].'<span class="'.$class.'">'.esc_html($fields['description']).'</span>'.$m[2];
    }, $content, 1);
    $content = preg_replace_callback('~(<strong\b[^>]*data-caviar-count[^>]*>).*?</strong>~is', function ($m) use ($meta) {
        return $m[1].count($meta['members']).'</strong>';
    }, $content, 1);
    if ($current !== 'caviar') {
        $image = $guide['image'] ?? '';
        $content = preg_replace_callback('~<div\b[^>]*\blux-dark-photo-bg\b[^>]*>~i', function () use ($image) {
            return '<div class="lux-dark-photo-bg"'.($image ? ' style="background-image:url(&quot;'.esc_url($image).'&quot;)"' : '').'>';
        }, $content, 1);
    }
    $content = preg_replace_callback('~<section\b[^>]*\blux-promo-banner\b[^>]*>.*?</section>~is', function ($m) use ($guide,$lang) {
        if (!$guide) return '';
        return preg_replace_callback('~(<h3\b[^>]*>).*?</h3>\s*(<p\b[^>]*>).*?</p>\s*<a\b[^>]*class="([^"]*)"[^>]*>.*?</a>~is', function ($parts) use ($guide,$lang) {
            return $parts[1].esc_html($guide['title']).'</h3>'.$parts[2].esc_html($guide['excerpt']).'</p><a class="'.esc_attr($parts[3]).'" href="'.esc_url($guide['url']).'">'.($lang==='zh'?'阅读指南':'Read the guide').'</a>';
        }, $m[0], 1);
    }, $content, 1);
    return luxureat_collection_film_hero($content, $current, $lang, $meta['label']);
}

function luxureat_category_redirect() {
    if (!isset($_GET['category']) || !is_string($_GET['category']) || isset($_GET['brand']) ||
        !in_array($_SERVER['REQUEST_METHOD'] ?? '', array('GET','HEAD'), true)) return;
    $route = luxureat_current_route();
    if (!in_array($route, array('zh/product','en/product'), true)) return;
    $lang = substr($route,0,2);
    $key = wp_unslash($_GET['category']);
    $dest = $key === 'all' ? $route : luxureat_category_route($lang, $key);
    if (!$dest || !luxureat_content_route_available($dest)) return;
    $args = wp_unslash($_GET);
    unset($args['category']);
    foreach ($args as $k=>$v) {
        if (!is_string($v) || !luxureat_static_is_allowed_public_query((string)$k, $dest)) return;
        $args[$k] = rawurlencode($v);
    }
    $url = luxureat_static_url($dest);
    wp_safe_redirect($args ? add_query_arg($args, $url) : $url, 301);
    exit;
}
add_action('template_redirect', 'luxureat_category_redirect', -180);

// Upgrade only first-party, single-filter links. Preserve compound filters.
function luxureat_category_links($html) {
    if (strpos($html, '?category=') === false) return $html;
    $tags = new WP_HTML_Tag_Processor($html);
    $catalog = luxureat_static_seo_catalog(false);
    while ($tags->next_tag('A')) {
        $href = $tags->get_attribute('href');
        if (!is_string($href) || strpos($href, '?category=') === false) continue;
        $url = wp_parse_url($href);
        if (!$url || (isset($url['host']) && $url['host'] !== wp_parse_url(home_url(), PHP_URL_HOST))) continue;
        if (!preg_match('~^/(en/)?product/?$~D', $url['path'] ?? '', $match) ||
            !preg_match('~^category=([a-z0-9-]+)$~D', $url['query'] ?? '', $filter)) continue;
        $route = luxureat_category_route(empty($match[1]) ? 'zh':'en', $filter[1]);
        if (isset($catalog[$route]['group'])) {
            $tags->set_attribute('href', luxureat_static_url($route, isset($url['fragment']) ? '#'.$url['fragment'] : ''));
        }
    }
    return $tags->get_updated_html();
}

// Do not let WP guess an attachment or a longer product slug for a live collection.
add_filter('redirect_canonical', function ($redirect) {
    $route = luxureat_current_route();
    if (!isset(luxureat_static_seo_catalog(false)[$route]['group'])) return $redirect;
    $path = wp_parse_url(wp_unslash($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    if ($path === wp_parse_url(luxureat_static_url($route), PHP_URL_PATH)) return false;
    return $redirect;
});
