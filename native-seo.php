<?php
defined('ABSPATH') || exit;

function luxureat_seo_text($post, $key, $default = '') {
    $text = metadata_exists('post', $post->ID, $key) ? get_post_meta($post->ID, $key, true) : $default;
    if (!is_string($text)) return '';
    if (function_exists('wpseo_replace_vars')) $text = wpseo_replace_vars($text, $post);
    return trim(html_entity_decode(wp_strip_all_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

// Routing, availability and sitemaps only need identities. Keep the full
// catalog for metadata exports and callers that expect the original API.
function luxureat_static_seo_catalog($with_text = true) {
    $catalog = luxureat_route_index();
    if ($with_text) {
        foreach ($catalog as $route => $meta) {
            $catalog[$route] += luxureat_route_seo_text($route);
            unset($catalog[$route]['seo_text']);
        }
    }
    return $catalog;
}

function luxureat_route_seo_text($route) {
    global $luxureat_seo_catalog;
    if (!isset($luxureat_seo_catalog[$route])) return array();
    // Memoize in the same request-local index so edits invalidate both together.
    if (!isset($luxureat_seo_catalog[$route]['seo_text'])) {
        if (isset($luxureat_seo_catalog[$route]['group'])) {
            return $luxureat_seo_catalog[$route]['seo_text'] = luxureat_category_text($luxureat_seo_catalog[$route]);
        }
        $post = get_post($luxureat_seo_catalog[$route]['native_id']);
        if (!$post) return array('title'=>'', 'description'=>'');
        $luxureat_seo_catalog[$route]['seo_text'] = array(
            'title'=>luxureat_seo_text($post, '_yoast_wpseo_title', $post->post_title),
            'description'=>luxureat_seo_text($post, '_yoast_wpseo_metadesc', $post->post_excerpt),
        );
    }
    return $luxureat_seo_catalog[$route]['seo_text'];
}

function luxureat_route_index() {
    global $luxureat_seo_catalog;
    $catalog = &$luxureat_seo_catalog;
    if ($catalog !== null) return $catalog;
    $catalog = array(); $ids = array();
    // Route identities use post meta only. Fetch tags for the current page on demand.
    $posts = get_posts(array('update_post_term_cache'=>false, 'post_type'=>array('post', 'page'), 'post_status'=>array_keys(get_post_stati()), 'numberposts'=>-1,
        'meta_query'=>array('relation'=>'OR', array('key'=>'_luxureat_kind', 'compare'=>'EXISTS'), array('key'=>'_luxureat_migration_route', 'compare'=>'EXISTS'))));
    foreach ($posts as $post) {
        $page = $post->post_type === 'page';
        $kind = $page ? 'page' : get_post_meta($post->ID, '_luxureat_kind', true);
        if (!in_array($kind, array('page', 'blog', 'news', 'product', 'recipe'), true)) continue;
        $route = get_post_meta($post->ID, $page ? '_luxureat_migration_route' : '_luxureat_route', true);
        $lang = get_post_meta($post->ID, '_luxureat_lang', true);
        if (!in_array($lang, array('zh', 'en'), true) || !is_string($route) || !preg_match('~^[a-z0-9]+(?:[/-][a-z0-9]+)*$~', $route)) continue;
        // Duplicate native identities must not pick an arbitrary page's SEO.
        if (array_key_exists($route, $catalog)) { $catalog[$route] = null; continue; }
        $type = array('blog'=>'Article', 'news'=>'NewsArticle', 'recipe'=>'Recipe')[$kind] ?? 'WebPage';
        if ($page && metadata_exists('post', $post->ID, '_luxureat_collection')) $type = 'CollectionPage';
        $meta = array('native_id'=>$post->ID, 'cms_source'=>$page ? $route : get_post_meta($post->ID, '_luxureat_source_id', true),
            'cms_kind'=>$kind, 'lang'=>$lang, 'type'=>$type, 'alternate'=>'',
            'indexable'=>get_post_meta($post->ID, '_yoast_wpseo_meta-robots-noindex', true) !== '1');
        if ($kind === 'product') {
            $data = json_decode(get_post_meta($post->ID, '_luxureat_product_data', true), true);
            $meta['product_layout'] = ($data['category'] ?? '') === 'caviar' ? 'product-caviar' : 'product';
            $meta += array('contentType'=>'Product', 'sku'=>$data['sku'] ?? '', 'brand'=>$data['brand'] ?? '', 'category'=>$data['eyebrow'] ?? '');
        }
        if ($kind === 'news') {
            $data = json_decode(get_post_meta($post->ID, '_luxureat_news_data', true), true);
            if (is_string($data['author'] ?? null)) $meta['author'] = $data['author'];
        }
        $catalog[$route] = $meta; $ids[$post->ID] = $route;
    }
    $catalog = array_filter($catalog);
    foreach ($catalog as $route=>&$meta) {
        $other = (int) get_post_meta($meta['native_id'], '_luxureat_translation_id', true);
        $peer = isset($ids[$other]) ? ($catalog[$ids[$other]] ?? null) : null;
        if ($peer && $peer['lang'] !== $meta['lang'] && $peer['cms_kind'] === $meta['cms_kind']) $meta['alternate'] = $ids[$other];
    }
    unset($meta, $GLOBALS['luxureat_resolved_routes']);
    if (function_exists('luxureat_add_category_routes')) luxureat_add_category_routes($catalog, $posts);
    return $catalog;
}

function luxureat_post_keywords($id) {
    $tags = wp_get_post_terms($id, 'post_tag', array('fields' => 'names'));
    return is_wp_error($tags) ? null : $tags;
}

function luxureat_cms_seo_overrides($route, $include_keywords = true) {
    $catalog = luxureat_static_seo_catalog(false); $meta = $catalog[$route] ?? null;
    if (!$meta || !luxureat_content_route_available($route)) return array();
    $fields = luxureat_route_seo_text($route);
    if ($include_keywords && $meta['cms_kind'] !== 'page') {
        $keywords = luxureat_post_keywords($meta['native_id']);
        if ($keywords !== null) $fields['keywords'] = $keywords;
    }
    return $fields;
}

function luxureat_static_seo_value($field, $unused = '') {
    $path = luxureat_static_current_path(); $aliases = luxureat_static_aliases();
    $route = $path === '' || $path === '__home' ? 'zh' : ($aliases[$path] ?? $path);
    return luxureat_cms_seo_overrides($route, $field === 'keywords')[$field] ?? '';
}

function luxureat_seo_robots($robots) {
    $route = luxureat_current_route();
    $meta = luxureat_static_seo_catalog(false)[$route] ?? null;
    if (!$meta || !luxureat_content_route_available($route)) return $robots;
    if (!$meta['indexable'] || (in_array($route, array('zh/product', 'en/product'), true) && isset($_GET['category']))) $robots['noindex'] = true;
    if (get_post_meta($meta['native_id'], '_yoast_wpseo_meta-robots-nofollow', true) === '1') $robots['nofollow'] = true;
    foreach (explode(',', (string) get_post_meta($meta['native_id'], '_yoast_wpseo_meta-robots-adv', true)) as $token) {
        $token = trim($token);
        if (in_array($token, array('noimageindex', 'noarchive', 'nosnippet'), true)) $robots[$token] = true;
    }
    if (!empty($robots['noindex'])) unset($robots['index']);
    if (!empty($robots['nofollow'])) unset($robots['follow']);
    return $robots;
}
// Yoast adds its directives at PHP_INT_MAX - 10; merge route restrictions into the same tag.
add_filter('wp_robots', 'luxureat_seo_robots', PHP_INT_MAX);

function luxureat_seo_image($post, $network = 'opengraph') {
    $key = '_yoast_wpseo_' . $network . '-image';
    if (metadata_exists('post', $post->ID, $key)) return esc_url_raw(get_post_meta($post->ID, $key, true), array('http','https'));
    if (metadata_exists('post', $post->ID, $key . '-id')) {
        $id = (int) get_post_meta($post->ID, $key . '-id', true);
        return $id ? luxureat_origin_upload_images(wp_get_attachment_image_url($id, 'full') ?: '') : '';
    }
    return luxureat_origin_upload_images(get_the_post_thumbnail_url($post->ID, 'full') ?: '');
}

// Keep a content date across metadata-only saves. Older posts start with their current WordPress date.
function luxureat_blog_modified_date($post) {
    $date = get_post_meta($post->ID, '_luxureat_editorial_modified', true);
    return $date ?: get_the_modified_date('c', $post);
}

add_action('post_updated', function ($id, $after, $before) {
    if ($after->post_type !== 'post' || get_post_meta($id, '_luxureat_kind', true) !== 'blog') return;
    if ($before->post_content !== $after->post_content || $before->post_title !== $after->post_title ||
        $before->post_excerpt !== $after->post_excerpt || ($before->post_status !== 'publish' && $after->post_status === 'publish')) {
        update_post_meta($id, '_luxureat_editorial_modified', get_the_modified_date('c', $after));
    } else {
        add_post_meta($id, '_luxureat_editorial_modified', get_the_modified_date('c', $before), true);
    }
}, 10, 3);

function luxureat_schema_page_node_key($nodes, $type, $url) {
    foreach ($nodes as $key => $node) {
        if (($node['@type'] ?? '') === $type && ($node['url'] ?? '') === $url) return $key;
    }
    return null;
}

// Align only case variants of this site's name with the WordPress value used by og:site_name.
function luxureat_geo_website_name($schema) {
    $nodes = $schema['@graph'] ?? array($schema);
    if (!is_array($nodes)) return $schema;
    $home = luxureat_static_url('zh');
    $site = get_option('wpseo_titles', array())['website_name'] ?? get_bloginfo('name');
    if (!is_string($site) || trim($site) === '' || !wp_parse_url($home, PHP_URL_HOST)) return $schema;
    foreach ($nodes as $key => $node) {
        if (($node['@type'] ?? '') !== 'WebSite' || ($node['@id'] ?? '') !== $home . '#website'
            || ($node['url'] ?? '') !== $home || !is_string($node['name'] ?? null)
            || $node['name'] === $site || !preg_match('/\A' . preg_quote($site, '/') . '\z/iu', $node['name'])) continue;
        if (isset($schema['@graph'])) $schema['@graph'][$key]['name'] = $site;
        else $schema['name'] = $site;
    }
    return $schema;
}

// Custom graphs repeat the site organization. Only sync an existing postal
// field for the same office, leaving other organizations and places alone.
function luxureat_geo_office_postcode($schema, $form) {
    if (!is_array($schema['@graph'] ?? null) || !is_string($form['postalCode'] ?? null)
        || !is_string($form['companyAddress'] ?? null) || trim($form['companyAddress']) === '') return $schema;
    $organization = luxureat_static_url('zh') . '#organization';
    $postcode = trim($form['postalCode']);
    foreach ($schema['@graph'] as $key => $node) {
        if (($node['@type'] ?? '') !== 'Organization' || ($node['@id'] ?? '') !== $organization) continue;
        $address = $node['address'] ?? null;
        if (($address['@type'] ?? '') !== 'PostalAddress' || ($address['streetAddress'] ?? '') !== $form['companyAddress']
            || !is_string($address['postalCode'] ?? null) || trim($address['postalCode']) === '') continue;
        if ($postcode === '') unset($schema['@graph'][$key]['address']['postalCode']);
        else $schema['@graph'][$key]['address']['postalCode'] = $postcode;
    }
    return $schema;
}

function luxureat_seo_geo_schema($object, $route = '') {
    if (!class_exists('baiduseo_common') || !$object) return null;
    if (isset($object->taxonomy)) {
        if ($object->taxonomy !== 'category') return null;
        $config = get_option('baiduseo_geo_cate_' . $object->term_id, array());
    } else {
        if (($object->post_status ?? '') !== 'publish' || ($object->post_password ?? '') !== '') return null;
        $config = $route === 'zh' ? get_option('baiduseo_geo_home', array())
            : get_post_meta($object->ID, $object->post_type === 'page' ? 'baiduseo_geo_page' : 'baiduseo_geo_post', true);
    }
    $common = get_option('baiduseo_geo_common', array());
    if (isset($common['switchState']['schema']) && !$common['switchState']['schema']) return array();
    if (!is_array($config) || !$config) return null;
    if (array_key_exists('enabled', $config) && !$config['enabled']) return array();
    if (($config['activeSchemaMode'] ?? '') !== 'custom') return null;
    $json = $config['form']['customSchemaJson'] ?? '';
    if (!is_string($json)) return null;
    $schema = json_decode($json, true);
    if (!is_array($schema) || !isset($schema['@context']) || (empty($schema['@type']) && empty($schema['@graph']))) return null;
    if (($object->post_type ?? '') === 'post' && get_post_meta($object->ID, '_luxureat_kind', true) === 'blog') {
        $url = luxureat_static_url(get_post_meta($object->ID, '_luxureat_route', true));
        $nodes = $schema['@graph'] ?? array($schema);
        $key = is_array($nodes) ? luxureat_schema_page_node_key($nodes, 'Article', $url) : null;
        if ($key !== null) {
            $node = $nodes[$key];
            $node['dateModified'] = luxureat_blog_modified_date($object);
            $node['name'] = $node['headline'] = luxureat_seo_text($object, '_yoast_wpseo_title', $object->post_title);
            $node['description'] = luxureat_seo_text($object, '_yoast_wpseo_metadesc', $object->post_excerpt);
            $image = luxureat_seo_image($object);
            if ($image !== '') $node['image'] = $image;
            else unset($node['image']);
            if (isset($schema['@graph'])) $schema['@graph'][$key] = $node;
            else $schema = $node;
        }
    }
    // Opt in per recipe in WordPress. Never replace another recipe's graph or its other properties.
    if (($object->post_type ?? '') === 'post' && strpos($object->post_content ?? '', 'data-lux-recipe-schema="1"') !== false
        && get_post_meta($object->ID, '_luxureat_kind', true) === 'recipe') {
        $url = luxureat_static_url(get_post_meta($object->ID, '_luxureat_route', true));
        $nodes = $schema['@graph'] ?? array($schema);
        $key = is_array($nodes) ? luxureat_schema_page_node_key($nodes, 'Recipe', $url) : null;
        if ($key !== null) {
            $slots = luxureat_recipe_body_slots($object->post_content, $object->post_excerpt, $object->post_title);
            if (is_wp_error($slots)) return null;
            $facts = luxureat_recipe_seo(array('bodySlots' => $slots));
            $node = $nodes[$key];
            $node['description'] = luxureat_seo_text($object, '_yoast_wpseo_metadesc', $object->post_excerpt);
            $node['recipeIngredient'] = $facts['ingredients'];
            $node['recipeInstructions'] = array_map(function ($text) {
                return array('@type' => 'HowToStep', 'text' => $text);
            }, $facts['instructions']);
            $node['totalTime'] = $facts['totalTime'];
            $node['recipeYield'] = $facts['yield'];
            foreach (array('description', 'recipeIngredient', 'recipeInstructions', 'totalTime', 'recipeYield') as $field) {
                if ($node[$field] === '' || $node[$field] === array()) unset($node[$field]);
            }
            if (isset($schema['@graph'])) $schema['@graph'][$key] = $node;
            else $schema = $node;
        }
    }
    $schema = luxureat_geo_website_name($schema);
    return luxureat_geo_office_postcode($schema, $common['form'] ?? array());
}

function luxureat_seo_geo_yoast_graph($graph) {
    $schema = luxureat_seo_geo_schema(get_queried_object());
    if ($schema === null) return $graph;
    return $schema ? ($schema['@graph'] ?? array($schema)) : array();
}
add_filter('wpseo_schema_graph', 'luxureat_seo_geo_yoast_graph', 20);

function luxureat_seo_geo_category_field($value, $field, $yoast_field = '') {
    $object = get_queried_object();
    if (!class_exists('baiduseo_common') || ($object->taxonomy ?? '') !== 'category') return $value;
    if (class_exists('WPSEO_Taxonomy_Meta')) {
        $yoast = WPSEO_Taxonomy_Meta::get_term_meta($object, 'category');
        $primary = $field === 'seoTitle' ? 'wpseo_title' : 'wpseo_desc';
        $text = ($yoast['wpseo_' . $yoast_field] ?? '') ?: ($yoast[$primary] ?? '');
        if (is_string($text) && $text !== '') return trim(html_entity_decode(wp_strip_all_tags(wpseo_replace_vars($text, $object)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
    $config = get_option('baiduseo_geo_cate_' . $object->term_id, array());
    if (empty($config['enabled']) || !is_string($config['form'][$field] ?? null)) return $value;
    return wp_strip_all_tags($config['form'][$field]);
}
foreach (array('wpseo_title'=>array('seoTitle','title'), 'wpseo_opengraph_title'=>array('seoTitle','opengraph-title'),
    'wpseo_twitter_title'=>array('seoTitle','twitter-title'), 'wpseo_metadesc'=>array('seoDesc','desc'),
    'wpseo_opengraph_desc'=>array('seoDesc','opengraph-description'), 'wpseo_twitter_description'=>array('seoDesc','twitter-description')) as $hook=>$fields) {
    add_filter($hook, function ($value) use ($fields) { return luxureat_seo_geo_category_field($value, ...$fields); }, 20);
}

add_action('pre_get_posts', function ($query) {
    if (!is_admin() && $query->is_main_query() && $query->is_category()) {
        $query->set('post_status', 'publish');
        $query->set('has_password', false);
    }
});

function luxureat_seo_canonical($post, $route) {
    if (isset($GLOBALS['luxureat_seo_catalog'][$route]['group'])) return luxureat_static_url($route);
    $url = trim((string) get_post_meta($post->ID, '_yoast_wpseo_canonical', true));
    return ($url !== '' ? esc_url_raw($url, array('http', 'https')) : '') ?: luxureat_static_url($route);
}


add_action('add_meta_boxes', function ($type, $post) {
    if (!in_array($type, array('post', 'page'), true) || (!$post || (!get_post_meta($post->ID, '_luxureat_kind', true) && !get_post_meta($post->ID, '_luxureat_migration_route', true)))) return;
    add_meta_box('luxureat-translation', 'LuxurEat 语言关联', function ($post) {
        $value = get_post_meta($post->ID, '_luxureat_translation_id', true);
        wp_nonce_field('luxureat-translation', 'luxureat_translation_nonce');
        echo '<input type="hidden" name="luxureat_translation_version" value="' . esc_attr(hash('sha256', serialize($value))) . '">';
        echo '<p>当前语言：' . esc_html(get_post_meta($post->ID, '_luxureat_lang', true)) . '</p><p><label for="lux-translation">另一语种的文章或页面 ID</label><br><input id="lux-translation" name="luxureat_translation_id" type="number" min="0" value="' . (int) $value . '"></p><p>填 0 可取消关联；未公开内容不会进入公开语言链接。</p>';
    }, $type, 'side');
}, 10, 2);

add_action('save_post', function ($id, $post) {
    if (wp_is_post_revision($id) || wp_is_post_autosave($id) || !current_user_can('edit_post', $id)) return;
    $nonce = $_POST['luxureat_translation_nonce'] ?? '';
    if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'luxureat-translation') || !isset($_POST['luxureat_translation_id'])) return;
    $input = $_POST['luxureat_translation_id']; $version = $_POST['luxureat_translation_version'] ?? '';
    $before = get_post_meta($id, '_luxureat_translation_id', true);
    $valid = is_string($input) && preg_match('/^\d+$/D', $input) && is_string($version) && hash_equals(hash('sha256', serialize($before)), $version);
    $other = $valid ? (int) $input : 0; $peer = $other ? get_post($other) : null;
    $page = $post->post_type === 'page'; $kind = $page ? 'page' : get_post_meta($id, '_luxureat_kind', true);
    $lang = get_post_meta($id, '_luxureat_lang', true);
    $valid = $valid && in_array($kind, array('page', 'blog', 'news', 'product', 'recipe', 'gallery', 'event', 'story'), true) && in_array($lang, array('zh', 'en'), true)
        && (!$other || ($peer && $peer->post_type === $post->post_type && get_post_meta($other, '_luxureat_lang', true) === ($lang === 'zh' ? 'en' : 'zh')
            && ($page ? get_post_meta($other, '_luxureat_migration_route', true) !== '' : get_post_meta($other, '_luxureat_kind', true) === $kind)));
    if ($valid && ((string) $other === (string) $before || update_post_meta($id, '_luxureat_translation_id', $other, $before))) return;
    add_filter('redirect_post_location', function ($url) { return add_query_arg('luxureat_translation_error', '1', $url); });
}, 10, 2);
add_action('admin_notices', function () {
    if (($_GET['luxureat_translation_error'] ?? '') === '1') echo '<div class="notice notice-error"><p>语言关联未保存：请选择另一语种的同类内容，或重新载入已被其他窗口修改的页面。原关联已保留。</p></div>';
});

// Use the same public routes for the root XML and WordPress's post/page maps.
// The native database also contains modal anchors and utility pages.
function luxureat_sitemap_routes() {
    $rows = array();
    $host = wp_parse_url(home_url(), PHP_URL_HOST);
    foreach (luxureat_static_seo_catalog(false) as $route => $meta) {
        if (!$meta['indexable'] || !luxureat_content_route_available($route)) continue;
        $post = get_post($meta['native_id']);
        if (!$post) continue;
        $url = luxureat_seo_canonical($post, $route);
        if (!$url || strpos($url, '#') !== false || wp_parse_url($url, PHP_URL_HOST) !== $host || isset($rows[$url])) continue;
        $modified = get_the_modified_date('c', $post);
        if (isset($meta['group'])) {
            $catalog = luxureat_static_seo_catalog(false);
            foreach ($meta['members'] as $member=>$order) {
                $modified = max($modified, get_the_modified_date('c', get_post($catalog[$member]['native_id'])));
            }
        }
        $rows[$url] = array('route'=>$route, 'type'=>$post->post_type, 'lastmod'=>$modified);
    }
    ksort($rows);
    return $rows;
}

add_filter('wp_sitemaps_post_types', function ($types) {
    unset($types['mailpoet_page']);
    return $types;
});
add_filter('wp_sitemaps_taxonomies', function ($types) {
    // The theme renders category.php, but has no tag or format archives.
    unset($types['post_tag'], $types['post_format']);
    return $types;
});

// Keep category archives available to readers, but don't submit a second
// URL when the editor has explicitly designated another canonical.
add_filter('wp_sitemaps_taxonomies_query_args', function ($args, $taxonomy) {
    if ($taxonomy !== 'category' || !class_exists('WPSEO_Taxonomy_Meta')) return $args;
    $options = get_option('wpseo_taxonomy_meta', array());
    $exclude = array();
    foreach (($options['category'] ?? array()) as $id => $settings) {
        $canonical = trim((string) ($settings['wpseo_canonical'] ?? ''));
        if (!$canonical || !wp_parse_url($canonical, PHP_URL_HOST)) continue;
        $archive = get_term_link((int) $id, 'category');
        if (is_wp_error($archive)) continue;
        if (rawurldecode($archive) !== rawurldecode($canonical)) $exclude[] = (int) $id;
    }
    if ($exclude) {
        $args['exclude'] = array_unique(array_merge(wp_parse_id_list($args['exclude'] ?? array()), $exclude));
    }
    return $args;
}, 10, 2);

function luxureat_core_sitemap_entries($type) {
    $entries = array();
    foreach (luxureat_sitemap_routes() as $url => $row) {
        if ($row['type'] === $type) $entries[] = array('loc' => $url, 'lastmod' => $row['lastmod']);
    }
    return $entries;
}

add_filter('wp_sitemaps_posts_pre_max_num_pages', function ($pages, $type) {
    if ($pages !== null || !in_array($type, array('post', 'page'), true)) return $pages;
    return (int) ceil(count(luxureat_core_sitemap_entries($type)) / max(1, wp_sitemaps_get_max_urls('post')));
}, 10, 2);

add_filter('wp_sitemaps_posts_pre_url_list', function ($urls, $type, $page) {
    if ($urls !== null || !in_array($type, array('post', 'page'), true)) return $urls;
    if ($page < 1) return array();
    $limit = max(1, wp_sitemaps_get_max_urls('post'));
    $entries = luxureat_core_sitemap_entries($type);
    if ($page > ceil(count($entries) / $limit)) return array();
    return array_slice($entries, ($page - 1) * $limit, $limit);
}, 10, 3);

function luxureat_seo_sitemap() {
    $catalog = luxureat_static_seo_catalog(false); $rows = array();
    $routes = luxureat_sitemap_routes();
    $by_route = array();
    foreach ($routes as $url => $row) $by_route[$row['route']] = $url;
    foreach ($routes as $url => $row) {
        $route = $row['route'];
        $meta = $catalog[$route];
        $xml = '<url><loc>' . esc_xml($url) . '</loc><lastmod>' . esc_xml($row['lastmod']) . '</lastmod>';
        foreach (array($route, $meta['alternate']) as $peer_route) {
            if (!isset($by_route[$peer_route])) continue;
            $peer = $catalog[$peer_route];
            $peer_url = $by_route[$peer_route];
            $xml .= '<xhtml:link rel="alternate" hreflang="' . ($peer['lang'] === 'zh' ? 'zh-CN' : 'en') . '" href="' . esc_xml($peer_url) . '"/>';
        }
        $rows[$url] = $xml . '</url>';
    }
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . implode("\n", $rows) . '</urlset>' . "\n";
}
