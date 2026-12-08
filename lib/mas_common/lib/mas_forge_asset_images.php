<?php
/**
 * Image generation helpers for Mas_Forge_Assets (Forge icons, banners, screenshots).
 *
 * @package MAS_Common
 */

if (!defined('MAS_FORGE_ASSET_IMAGES_LOADED')) {
    define('MAS_FORGE_ASSET_IMAGES_LOADED', true);
}

final class Mas_Forge_AssetImages
{
    /**
     * Detect a solid background color from opaque pixels (rounded icons on transparency).
     *
     * @param string $imageSrc
     * @return string CSS hex color
     */
    public static function detectImageBackgroundColor($imageSrc)
    {
        $size = @getimagesize($imageSrc);
        if (!is_array($size) || empty($size[0]) || empty($size[1])) {
            return '#ffffff';
        }
        $w = (int) $size[0];
        $h = (int) $size[1];
        $points = array(
            array((int) round($w * 0.12), (int) round($h * 0.50)),
            array((int) round($w * 0.50), (int) round($h * 0.12)),
            array((int) round($w * 0.88), (int) round($h * 0.50)),
            array((int) round($w * 0.50), (int) round($h * 0.88)),
            array((int) round($w * 0.18), (int) round($h * 0.18)),
            array((int) round($w * 0.82), (int) round($h * 0.18)),
            array((int) round($w * 0.18), (int) round($h * 0.82)),
            array((int) round($w * 0.82), (int) round($h * 0.82)),
        );
        foreach ($points as $pt) {
            $x = (int) $pt[0];
            $y = (int) $pt[1];
            if ($x < 0 || $y < 0 || $x >= $w || $y >= $h) {
                continue;
            }
            $alphaCmd = 'convert ' . escapeshellarg($imageSrc)
                . ' -format "%[fx:u.p{' . $x . ',' . $y . '}.a]" info: 2>/dev/null';
            $alphaOut = array();
            @exec($alphaCmd, $alphaOut, $alphaCode);
            $alpha = ($alphaCode === 0 && isset($alphaOut[0])) ? (float) $alphaOut[0] : 0.0;
            if ($alpha < 0.5) {
                continue;
            }
            $colorCmd = 'convert ' . escapeshellarg($imageSrc)
                . ' -format "%[hex:u.p{' . $x . ',' . $y . '}]" info: 2>/dev/null';
            $colorOut = array();
            @exec($colorCmd, $colorOut, $colorCode);
            if ($colorCode !== 0 || empty($colorOut[0])) {
                continue;
            }
            $hex = strtolower(ltrim((string) $colorOut[0], '#'));
            if (strlen($hex) === 8) {
                return '#' . substr($hex, 0, 6);
            }
            if (strlen($hex) === 6) {
                return '#' . $hex;
            }
        }
        return '#ffffff';
    }

    /**
     * @param string $assetsDir
     * @param string $iconSrc
     * @param array<int,string> $errors
     * @return bool
     */
    public static function generateForgeIcons($assetsDir, $iconSrc, array &$errors)
    {
        $ok = true;
        $targets = array(
            'icon-128x128.png' => '128x128',
            'icon-256x256.png' => '256x256',
        );
        foreach ($targets as $file => $dim) {
            $dest = cms_join_path($assetsDir, $file);
            if (!self::flattenResizeToGeometry($iconSrc, $dim, $dest)) {
                $errors[] = 'Failed to generate ' . $file;
                $ok = false;
            }
        }
        return $ok;
    }

    /**
     * @param string $assetsDir
     * @param string $bannerSrc
     * @param array<int,string> $errors
     * @return bool
     */
    public static function generateForgeBanners($assetsDir, $bannerSrc, array &$errors)
    {
        $ok = true;
        $standard = cms_join_path($assetsDir, 'banner-772x250.png');
        if (!self::flattenResizeToGeometry($bannerSrc, '772x250', $standard)) {
            $errors[] = 'Failed to generate banner-772x250.png';
            $ok = false;
        }

        $retina = cms_join_path($assetsDir, 'banner-1544x500.png');
        $srcForRetina = is_file($standard) ? $standard : $bannerSrc;
        if (!self::flattenResizeToGeometry($srcForRetina, '1544x500', $retina)) {
            $errors[] = 'Failed to generate banner-1544x500.png';
            $ok = false;
        }

        return $ok;
    }

    /**
     * @param string $modulePath
     * @param string $assetsDir
     */
    public static function copySvgIfPresent($modulePath, $assetsDir)
    {
        $dest = cms_join_path($assetsDir, 'icon.svg');
        if (is_file($dest)) {
            self::finalizeFile($dest);
            return;
        }
        $candidates = array(
            cms_join_path($modulePath, 'images', 'icon.svg'),
        );
        foreach ($candidates as $path) {
            if (is_file($path)) {
                copy($path, $dest);
                self::finalizeFile($dest);
                break;
            }
        }
    }

    /**
     * Create Forge screenshots from banner + module label when live capture is unavailable.
     *
     * @param $mod
     * @param array<int,string> $labels
     * @return bool
     */
    public static function ensurePlaceholderScreenshots($mod, array $labels = array())
    {
        $modulePath = Mas_Admin_Ui::modulePath($mod);
        $assetsDir = cms_join_path($modulePath, 'assets');
        if (!is_dir($assetsDir)) {
            mkdir($assetsDir, 0755, true);
        }

        $bannerSrc = Mas_Forge_Assets::resolveBannerSource($modulePath);
        if ($bannerSrc === '' && is_file(cms_join_path($assetsDir, 'banner-772x250.png'))) {
            $bannerSrc = cms_join_path($assetsDir, 'banner-772x250.png');
        }
        if ($bannerSrc === '') {
            return false;
        }

        if (count($labels) < 3) {
            $labels = array(
                self::defaultScreenshotLabel($mod, 1),
                self::defaultScreenshotLabel($mod, 2),
                self::defaultScreenshotLabel($mod, 3),
            );
        }

        $name = $mod->GetFriendlyName();
        if ($name === '') {
            $name = $mod->GetName();
        }
        $ok = true;
        for ($i = 1; $i <= 3; $i++) {
            $dest = cms_join_path($assetsDir, 'screenshot-' . $i . '.png');
            if (is_file($dest)) {
                $dims = @getimagesize($dest);
                if (is_array($dims) && $dims[0] >= 800 && $dims[0] <= 1920) {
                    continue;
                }
            }
            $label = isset($labels[$i - 1]) ? (string) $labels[$i - 1] : ('Screenshot ' . $i);
            $tmp = $dest . '.tmp.png';
            $cmd = 'convert -size 1200x675 canvas:#f4f6f8 '
                . escapeshellarg($bannerSrc) . ' -gravity north -geometry +0+40 -composite '
                . '-gravity center -pointsize 28 -fill "#222222" -annotate +0+120 '
                . escapeshellarg($name)
                . ' -gravity south -pointsize 22 -fill "#555555" -annotate +0+80 '
                . escapeshellarg($label)
                . ' ' . escapeshellarg($tmp) . ' 2>/dev/null';
            @exec($cmd, $out, $code);
            if ($code !== 0 || !is_file($tmp)) {
                $cmd2 = 'convert ' . escapeshellarg($bannerSrc)
                    . ' -resize 1200x -background "#f4f6f8" -gravity center -extent 1200x675 '
                    . escapeshellarg($tmp) . ' 2>/dev/null';
                @exec($cmd2, $out2, $code2);
                if ($code2 !== 0 || !is_file($tmp)) {
                    $ok = false;
                    continue;
                }
            }
            @rename($tmp, $dest);
            self::finalizeFile($dest);
        }
        return $ok;
    }

    /**
     * Generate default accessibility module masters (icon + banner).
     *
     * @param $mod
     * @return bool
     */
    public static function ensureAccessibilityMasters($mod)
    {
        if ($mod->GetName() !== 'MAS_Accessibility') {
            return false;
        }
        $imagesDir = cms_join_path(Mas_Admin_Ui::modulePath($mod), 'images');
        if (!is_dir($imagesDir)) {
            mkdir($imagesDir, 0755, true);
        }
        $icon512 = cms_join_path($imagesDir, 'icon-512.png');
        $banner = cms_join_path($imagesDir, 'Banner.png');

        if (!is_file($icon512)) {
            $tmp = $icon512 . '.tmp.png';
            $cmd = 'convert -size 512x512 xc:"#2563eb" '
                . '-fill white -pointsize 220 -gravity center -annotate +0-30 "A11y" '
                . '-fill white -pointsize 72 -gravity center -annotate +0+120 "MAS" '
                . escapeshellarg($tmp) . ' 2>/dev/null';
            @exec($cmd, $out, $code);
            if ($code !== 0 || !is_file($tmp)) {
                return false;
            }
            @rename($tmp, $icon512);
            self::finalizeFile($icon512);
        }

        if (!is_file($banner)) {
            $tmp = $banner . '.tmp.png';
            $cmd = 'convert -size 1536x384 gradient:#1d4ed8-#3b82f6 '
                . '-fill white -pointsize 72 -gravity west -annotate +80+0 "MAS Accessibility" '
                . '-fill "#dbeafe" -pointsize 36 -gravity west -annotate +80+90 "Widget, audits, and frontend accessibility tools" '
                . escapeshellarg($tmp) . ' 2>/dev/null';
            @exec($cmd, $out, $code);
            if ($code !== 0 || !is_file($tmp)) {
                return false;
            }
            @rename($tmp, $banner);
            self::finalizeFile($banner);
        }

        return is_file($icon512) && is_file($banner);
    }

    /**
     * @param string $imageSrc
     * @param string $geometry
     * @param string $dest
     * @return bool
     */
    private static function flattenResizeToGeometry($imageSrc, $geometry, $dest)
    {
        $bg = self::detectImageBackgroundColor($imageSrc);
        $tmp = $dest . '.tmp.png';
        $cmd = 'convert ' . escapeshellarg($imageSrc)
            . ' -background ' . escapeshellarg($bg)
            . ' -resize ' . $geometry . '^ -gravity center -extent ' . $geometry
            . ' -alpha off '
            . escapeshellarg($tmp) . ' 2>/dev/null';
        @exec($cmd, $out, $code);
        if ($code !== 0 || !is_file($tmp)) {
            return false;
        }
        @rename($tmp, $dest);
        self::finalizeFile($dest);
        return true;
    }

    /**
     * @param $mod
     * @param int $index
     * @return string
     */
    private static function defaultScreenshotLabel($mod, $index)
    {
        $keys = array(
            1 => 'Settings tab with module banner and options',
            2 => 'Primary admin view',
            3 => 'Edit form or frontend output',
        );
        $key = 'screenshot_' . (int) $index;
        $v = $mod->Lang($key);
        if ($v !== '' && $v !== $key) {
            return $v;
        }
        return isset($keys[$index]) ? $keys[$index] : ('Screenshot ' . $index);
    }

    /**
     * @param string $path
     */
    private static function finalizeFile($path)
    {
        if (!is_file($path)) {
            return;
        }
        chmod($path, 0644);
        if (function_exists('posix_getpwuid') && posix_geteuid() === 0) {
            @chown($path, 'newst3922');
            @chgrp($path, 'newst3922');
        }
    }
}
