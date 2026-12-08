<?php
/**
 * Module icon/banner generation for MAS admin UI.
 *
 * @package MAS_Common
 */
if (!defined('MAS_ADMIN_BRANDING_LOADED')) {
    define('MAS_ADMIN_BRANDING_LOADED', true);
}

final class Mas_Admin_Branding
{
    /**
     * @param CMSModule $mod
     * @return string
     */
    private static function modulePath($mod)
    {
        return cms_join_path($mod->GetModulePath());
    }

    /**
     * Create images/icon.gif from icon.png when missing (requires ImageMagick convert).
     *
     * @param CMSModule $mod
     * @return bool
     */
    public static function ensureIconGif($mod)
    {
        $imagesDir = cms_join_path(self::modulePath($mod), 'images');
        $gif = $imagesDir . DIRECTORY_SEPARATOR . 'icon.gif';
        if (!is_dir($imagesDir)) {
            mkdir($imagesDir, 0755, true);
        }
        $sources = array(
            cms_join_path($imagesDir, 'icon-512.png'),
            cms_join_path($imagesDir, 'icon-192.png'),
            cms_join_path($imagesDir, 'Icon.png'),
            cms_join_path($imagesDir, 'icon.png'),
            cms_join_path(self::modulePath($mod), 'icon.png'),
            cms_join_path(self::modulePath($mod), 'icons', 'icon.png'),
        );
        $src = '';
        foreach ($sources as $c) {
            if (is_file($c)) {
                $src = $c;
                break;
            }
        }
        if ($src === '' && is_file($gif)) {
            return true;
        }
        if ($src === '') {
            return false;
        }
        if (is_file($gif)) {
            $size = @getimagesize($gif);
            $validSize = is_array($size) && $size[0] >= 16 && $size[0] <= 48 && $size[1] >= 16 && $size[1] <= 48
                && abs($size[0] - $size[1]) <= 4;
            $srcMtime = (int) @filemtime($src);
            $gifMtime = (int) @filemtime($gif);
            if ($validSize && $gifMtime >= $srcMtime) {
                return true;
            }
            unlink($gif);
        }
        require_once __DIR__ . '/mas_forge_assets.php';
        $bg = Mas_Forge_Assets::detectImageBackgroundColor($src);
        $cmd = 'convert ' . escapeshellarg($src)
            . ' -background ' . escapeshellarg($bg)
            . ' -resize 32x32^ -gravity center -extent 32x32'
            . ' -alpha off '
            . escapeshellarg($gif) . ' 2>/dev/null';
        @exec($cmd, $out, $code);
        if ($code !== 0 || !is_file($gif)) {
            copy($src, $gif);
        }
        if (is_file($gif)) {
            chmod($gif, 0644);
            @chown($gif, 'newst3922');
            @chgrp($gif, 'newst3922');
            return true;
        }
        return false;
    }

    /**
     * Resize images/banner.png to 600x120 when file exists.
     *
     * @param CMSModule $mod
     * @return bool
     */
    public static function ensureBanner($mod)
    {
        $imagesDir = cms_join_path(self::modulePath($mod), 'images');
        if (!is_dir($imagesDir)) {
            mkdir($imagesDir, 0755, true);
        }
        $banner = $imagesDir . DIRECTORY_SEPARATOR . 'banner.png';
        $sources = array(
            cms_join_path($imagesDir, 'Banner.png'),
            cms_join_path($imagesDir, 'banner1.png'),
            $banner,
        );
        $src = '';
        foreach ($sources as $c) {
            if (is_file($c)) {
                $src = $c;
                break;
            }
        }
        if ($src === '') {
            return false;
        }
        $tmp = $banner . '.tmp.png';
        require_once __DIR__ . '/mas_forge_assets.php';
        $bg = Mas_Forge_Assets::detectImageBackgroundColor($src);
        $cmd = 'convert ' . escapeshellarg($src)
            . ' -background ' . escapeshellarg($bg)
            . ' -resize 600x120^ -gravity center -extent 600x120 '
            . ' -alpha off '
            . escapeshellarg($tmp) . ' 2>/dev/null';
        @exec($cmd, $out, $code);
        if ($code === 0 && is_file($tmp)) {
            @rename($tmp, $banner);
        } elseif (!is_file($banner) && $src !== $banner) {
            copy($src, $banner);
        }
        if (is_file($banner)) {
            chmod($banner, 0644);
            @chown($banner, 'newst3922');
            @chgrp($banner, 'newst3922');
            return true;
        }
        return false;
    }
}
