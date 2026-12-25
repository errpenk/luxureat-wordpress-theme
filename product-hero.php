<?php
defined('ABSPATH') || exit;

// Re-encode the exact WordPress large rendition. Leave the framing to the
// existing background-size:cover rules, including landscape phone rotation.
function luxureat_product_phone_hero($attachment_id, $fallback_url) {
    $id = (int) $attachment_id;
    if ($id <= 0 || !$fallback_url || is_admin() || isset($_GET['preview']) || isset($_GET['luxureat_migration_preview'])) return $fallback_url;

    $uploads = wp_get_upload_dir();
    $meta = wp_get_attachment_metadata($id);
    if (!empty($uploads['error']) || empty($meta['file']) || empty($meta['sizes']['large']['file'])) return $fallback_url;
    $original = $meta['file'];
    $large = $meta['sizes']['large']['file'];
    if (!preg_match('~^\d{4}/\d{2}/[\w.-]+\.(?:jpe?g|png|webp)$~iD', $original) ||
        !preg_match('~^[\w.-]+\.(?:jpe?g|png)$~iD', $large)) return $fallback_url;

    $relative = dirname($original) . '/';
    $url = $uploads['baseurl'] . '/' . $relative;
    if ($url . $large !== luxureat_origin_upload_images($fallback_url)) return $fallback_url;
    $root = realpath($uploads['basedir']);
    if (!$root || !is_file($root . '/' . $original)) return $fallback_url;
    $directory = $root . '/' . $relative;
    $source = $directory . $large;
    if (realpath($source) !== $source || !is_file($source) || !is_readable($source)) return $fallback_url;

    $size = @getimagesize($source);
    $bytes = @filesize($source);
    if (!$size || !$bytes || $size[0] > 1600 || $size[1] > 1600 || !in_array($size[2], array(IMAGETYPE_JPEG, IMAGETYPE_PNG), true)) return $fallback_url;
    $hash = @hash_file('sha256', $source);
    if (!$hash) return $fallback_url;
    $quality = 68;
    $name = 'lux-phone-' . $id . '-q' . $quality . '-' . substr($hash, 0, 16) . '.webp';
    $target = $directory . $name;
    $usable = static function ($file) use ($size, $bytes) {
        if (is_link($file) || !is_file($file) || !is_readable($file)) return false;
        $actual = @getimagesize($file);
        return $actual && $actual[2] === IMAGETYPE_WEBP && $actual[0] === $size[0] &&
            $actual[1] === $size[1] && @filesize($file) < $bytes;
    };
    if ($usable($target)) return $url . $name;
    if (file_exists($target) || is_link($target) || !is_writable($directory)) return $fallback_url;

    // Lock the input read-only. A competing render can serve the original
    // immediately. Never publish a partial file or alter attachment metadata.
    $lock = @fopen($source, 'rb');
    if (!$lock) return $fallback_url;
    $temporary = null;
    try {
        if (!flock($lock, LOCK_EX | LOCK_NB)) return $fallback_url;
        clearstatcache(true, $target);
        if ($usable($target)) return $url . $name;
        $editor = wp_get_image_editor($source, array('output_mime_type' => 'image/webp'));
        if (is_wp_error($editor) || !$editor->supports_mime_type('image/webp') || is_wp_error($editor->set_quality($quality))) return $fallback_url;
        $temporary = $directory . 'lux-tmp-' . bin2hex(random_bytes(12)) . '.webp';
        $result = $editor->save($temporary, 'image/webp');
        if (is_wp_error($result) || ($result['path'] ?? '') !== $temporary || !$usable($temporary) ||
            @hash_file('sha256', $source) !== $hash || !@rename($temporary, $target)) return $fallback_url;
        return $url . $name;
    } catch (Throwable $e) {
        return $fallback_url;
    } finally {
        if ($temporary && is_file($temporary)) @unlink($temporary);
        fclose($lock);
    }
}
