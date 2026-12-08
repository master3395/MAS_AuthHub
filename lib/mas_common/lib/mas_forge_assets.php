<?php
/**
 * CMSMS Forge listing assets (assets/icon-*.png, banner-*.png, screenshot-*.png).
 * Not loaded at runtime; packaged for Forge project pages only.
 *
 * @package MAS_Common
 */

if (!defined('MAS_FORGE_ASSETS_LOADED')) {
    define('MAS_FORGE_ASSETS_LOADED', true);
}

require_once __DIR__ . '/mas_forge_asset_images.php';

final class Mas_Forge_Assets
{
    /** @var string[] */
    public static $publishableModules = array(
        'MAS_Accessibility',
        'MAS_AIAssistant',
        'MAS_AuthHub',
        'MAS_Bulletin',
        'MAS_Cart',
        'MAS_CGBlogToLISE',
        'MAS_CSR',
        'MAS_Disqus',
        'MAS_MultiDash',
        'MAS_NotificationCenter',
        'MAS_OpenStreetMap',
        'MAS_Payment',
        'MAS_Paypal',
        'MAS_ReferralSystem',
        'MAS_Security',
        'MAS_Shop',
        'MAS_Socials',
    );

    /**
     * @return string[]
     */
    public static function publishableModules()
    {
        return self::$publishableModules;
    }

    /**
     * Generate runtime + Forge assets for a module.
     *
     * @param $mod
     * @param array<string,mixed> $options skip_runtime, skip_forge, skip_screenshots
     * @return array<string,mixed>
     */
    public static function ensureForgeAssets($mod, array $options = array())
    {
        $result = array(
            'module' => $mod->GetName(),
            'runtime_icon' => false,
            'runtime_banner' => false,
            'forge_icons' => false,
            'forge_banners' => false,
            'errors' => array(),
        );

        if (empty($options['skip_runtime'])) {
            $result['runtime_icon'] = Mas_Admin_Ui::ensureIconGif($mod);
            $result['runtime_banner'] = Mas_Admin_Ui::ensureBanner($mod);
        }

        if (!empty($options['skip_forge'])) {
            return $result;
        }

        $modulePath = Mas_Admin_Ui::modulePath($mod);
        $assetsDir = cms_join_path($modulePath, 'assets');
        if (!is_dir($assetsDir)) {
            mkdir($assetsDir, 0755, true);
        }

        $iconSrc = self::resolveIconSource($modulePath);
        if ($iconSrc !== '') {
            $result['forge_icons'] = Mas_Forge_AssetImages::generateForgeIcons($assetsDir, $iconSrc, $result['errors']);
            Mas_Forge_AssetImages::copySvgIfPresent($modulePath, $assetsDir);
        } else {
            $result['errors'][] = 'No icon source PNG found';
        }

        $bannerSrc = self::resolveBannerSource($modulePath);
        if ($bannerSrc !== '') {
            $result['forge_banners'] = Mas_Forge_AssetImages::generateForgeBanners($assetsDir, $bannerSrc, $result['errors']);
        } else {
            $result['errors'][] = 'No banner source found';
        }

        return $result;
    }

    /**
     * @param $mod
     * @param bool $requireScreenshots
     * @return array<string,mixed>
     */
    public static function validateForgeAssets($mod, $requireScreenshots = true)
    {
        $modulePath = Mas_Admin_Ui::modulePath($mod);
        $assetsDir = cms_join_path($modulePath, 'assets');
        $report = array(
            'module' => $mod->GetName(),
            'ok' => true,
            'issues' => array(),
            'files' => array(),
        );

        $specs = array(
            'icon-128x128.png' => array('w' => 128, 'h' => 128, 'max' => 1048576, 'required' => true),
            'icon-256x256.png' => array('w' => 256, 'h' => 256, 'max' => 1048576, 'required' => true),
            'banner-772x250.png' => array('w' => 772, 'h' => 250, 'max' => 4194304, 'required' => true),
            'banner-1544x500.png' => array('w' => 1544, 'h' => 500, 'max' => 4194304, 'required' => true),
        );

        if ($requireScreenshots) {
            for ($i = 1; $i <= 3; $i++) {
                $specs['screenshot-' . $i . '.png'] = array(
                    'min_w' => 800,
                    'max_w' => 1920,
                    'max' => 2097152,
                    'required' => true,
                );
            }
        }

        foreach ($specs as $name => $spec) {
            $path = cms_join_path($assetsDir, $name);
            if (!is_file($path)) {
                if (!empty($spec['required'])) {
                    $report['ok'] = false;
                    $report['issues'][] = 'Missing ' . $name;
                }
                continue;
            }
            $size = @filesize($path);
            if ($size !== false && $size > (int) $spec['max']) {
                $report['ok'] = false;
                $report['issues'][] = $name . ' exceeds max size (' . $size . ' bytes)';
            }
            $dims = @getimagesize($path);
            if (!is_array($dims)) {
                $report['ok'] = false;
                $report['issues'][] = $name . ' is not a readable image';
                continue;
            }
            if (isset($spec['w']) && ($dims[0] !== (int) $spec['w'] || $dims[1] !== (int) $spec['h'])) {
                $report['ok'] = false;
                $report['issues'][] = $name . ' expected ' . $spec['w'] . 'x' . $spec['h'] . ', got ' . $dims[0] . 'x' . $dims[1];
            }
            if (isset($spec['min_w']) && $dims[0] < (int) $spec['min_w']) {
                $report['ok'] = false;
                $report['issues'][] = $name . ' width ' . $dims[0] . ' below minimum ' . $spec['min_w'];
            }
            if (isset($spec['max_w']) && $dims[0] > (int) $spec['max_w']) {
                $report['ok'] = false;
                $report['issues'][] = $name . ' width ' . $dims[0] . ' above maximum ' . $spec['max_w'];
            }
            $report['files'][$name] = $dims[0] . 'x' . $dims[1];
        }

        $svg = cms_join_path($assetsDir, 'icon.svg');
        if (is_file($svg) && !is_file(cms_join_path($assetsDir, 'icon-128x128.png'))) {
            $report['ok'] = false;
            $report['issues'][] = 'icon.svg present but icon-128x128.png missing (Forge requires PNG fallback)';
        }

        $gif = cms_join_path($modulePath, 'images', 'icon.gif');
        if (is_file($gif)) {
            $g = @getimagesize($gif);
            if (!is_array($g) || $g[0] < 16 || $g[0] > 48 || $g[1] < 16 || $g[1] > 48) {
                $report['ok'] = false;
                $report['issues'][] = 'Runtime icon.gif invalid size: ' . (is_array($g) ? $g[0] . 'x' . $g[1] : 'unreadable');
            }
        }

        return $report;
    }

    /**
     * @param string $modulePath
     * @return string
     */
    public static function resolveIconSource($modulePath)
    {
        $imagesDir = cms_join_path($modulePath, 'images');
        $assetsDir = cms_join_path($modulePath, 'assets');
        $candidates = array(
            cms_join_path($imagesDir, 'icon-512.png'),
            cms_join_path($imagesDir, 'icon-192.png'),
            cms_join_path($imagesDir, 'Icon.png'),
            cms_join_path($imagesDir, 'icon.png'),
            cms_join_path($modulePath, 'icon.png'),
            cms_join_path($modulePath, 'icons', 'icon.png'),
            cms_join_path($imagesDir, 'icon.gif'),
            cms_join_path($assetsDir, 'icon-256x256.png'),
            cms_join_path($assetsDir, 'icon-128x128.png'),
        );
        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }
        return '';
    }

    /**
     * @param string $modulePath
     * @return string
     */
    public static function resolveBannerSource($modulePath)
    {
        $imagesDir = cms_join_path($modulePath, 'images');
        $candidates = array(
            cms_join_path($imagesDir, 'Banner.png'),
            cms_join_path($imagesDir, 'banner1.png'),
            cms_join_path($imagesDir, 'banner.png'),
        );
        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }
        return '';
    }

    public static function detectImageBackgroundColor($imageSrc)
    {
        return Mas_Forge_AssetImages::detectImageBackgroundColor($imageSrc);
    }

    public static function ensurePlaceholderScreenshots($mod, array $labels = array())
    {
        return Mas_Forge_AssetImages::ensurePlaceholderScreenshots($mod, $labels);
    }

    public static function ensureAccessibilityMasters($mod)
    {
        return Mas_Forge_AssetImages::ensureAccessibilityMasters($mod);
    }
}
