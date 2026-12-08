<?php
/**
 * SSO button brand keys, icons, and shared CSS for known providers.
 */
if (!defined('CMS_VERSION')) {
    exit;
}

final class Mas_Ah_ProviderBrand
{
    /**
     * @param string $name
     * @param string $driver
     * @param array<string,mixed>|null $config
     * @return string
     */
    public static function key($name, $driver = '', $config = null)
    {
        if (is_array($config)) {
            $explicit = strtolower(trim((string) ($config['brand'] ?? $config['preset'] ?? '')));
            if ($explicit === 'x') {
                return 'twitter';
            }
            if (in_array($explicit, array('discord', 'facebook', 'google', 'roblox', 'twitter'), true)) {
                return $explicit;
            }
        }
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '', (string) $name));
        if ($slug !== '') {
            if (strpos($slug, 'discord') !== false) {
                return 'discord';
            }
            if (strpos($slug, 'facebook') !== false || $slug === 'fb' || strpos($slug, 'meta') !== false) {
                return 'facebook';
            }
            if (strpos($slug, 'google') !== false) {
                return 'google';
            }
            if (strpos($slug, 'roblox') !== false) {
                return 'roblox';
            }
            if (strpos($slug, 'twitter') !== false || $slug === 'x' || strpos($slug, 'twitterx') !== false) {
                return 'twitter';
            }
        }
        $driver = strtolower(trim((string) $driver));
        if (in_array($driver, array('discord', 'facebook', 'google', 'roblox', 'twitter'), true)) {
            return $driver;
        }
        return $driver !== '' ? preg_replace('/[^a-z0-9_-]/i', '', $driver) : 'sso';
    }

    /**
     * @param string $brand
     * @return bool
     */
    public static function isDiscord($brand)
    {
        return self::normalize($brand) === 'discord';
    }

    /**
     * @param string $brand
     * @return string
     */
    public static function normalize($brand)
    {
        $brand = strtolower(trim((string) $brand));
        if ($brand === 'x') {
            return 'twitter';
        }
        return $brand;
    }

    /**
     * Inline SVG mark for a brand (currentColor fill where applicable).
     *
     * @param string $brand
     * @return string
     */
    public static function svg($brand)
    {
        $brand = self::normalize($brand);
        switch ($brand) {
            case 'discord':
                return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 127.14 96.36" aria-hidden="true" focusable="false">'
                    . '<path d="M107.7 8.07A105.15 105.15 0 0 0 81.47 0a72.06 72.06 0 0 0-3.36 6.83 98.68 98.68 0 0 0-29.11 0A72.37 72.37 0 0 0 45.64 0 105.89 105.89 0 0 0 19.39 8.09C2.79 32.65-1.71 56.6.54 80.21a105.73 105.73 0 0 0 32.17 16.15 77.7 77.7 0 0 0 6.89-11.11 68.42 68.42 0 0 1-10.85-5.18c.91-.66 1.8-1.35 2.66-2a75.57 75.57 0 0 0 64.32 0c.87.71 1.76 1.39 2.66 2a68.68 68.68 0 0 1-10.87 5.19 77 77 0 0 0 6.89 11.1 105.25 105.25 0 0 0 32.19-16.14c2.64-27.38-4.51-51.09-18.87-72.18ZM42.45 65.69c-6.23 0-11.37-5.66-11.37-12.61s5-12.58 11.37-12.58 11.47 5.67 11.37 12.58c.01 6.95-5.04 12.61-11.37 12.61Zm42.24 0c-6.23 0-11.37-5.66-11.37-12.61s5-12.58 11.37-12.58 11.47 5.67 11.37 12.58c0 6.95-5.04 12.61-11.37 12.61Z"/>'
                    . '</svg>';
            case 'facebook':
                return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false">'
                    . '<path d="M22 12.07C22 6.48 17.52 2 11.93 2S1.86 6.48 1.86 12.07c0 5.02 3.66 9.18 8.44 9.93v-7.03H7.9v-2.9h2.4V9.84c0-2.37 1.41-3.68 3.56-3.68 1.03 0 2.11.18 2.11.18v2.32h-1.19c-1.17 0-1.54.73-1.54 1.48v1.78h2.62l-.42 2.9h-2.2V22c4.78-.75 8.44-4.91 8.44-9.93z"/>'
                    . '</svg>';
            case 'google':
                return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" aria-hidden="true" focusable="false">'
                    . '<path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.3 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3 0 5.8 1.1 7.9 3l5.7-5.7C34 5.1 29.3 3 24 3 12.3 3 3 12.3 3 24s9.3 21 21 21c10.5 0 20-7.6 20-21 0-1.3-.1-2.3-.4-3.5z"/>'
                    . '<path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.6 16 19 13 24 13c3 0 5.8 1.1 7.9 3l5.7-5.7C34 5.1 29.3 3 24 3 16.1 3 9.2 7.5 6.3 14.7z"/>'
                    . '<path fill="#4CAF50" d="M24 45c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.3 36 26.8 37 24 37c-5.3 0-9.7-3.3-11.3-7.9l-6.5 5C9.1 40.4 16 45 24 45z"/>'
                    . '<path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.3 4.1-4.2 5.4l.1.1 6.2 5.2C39.2 36.3 43 31.2 43 24c0-1.3-.1-2.3-.4-3.5z"/>'
                    . '</svg>';
            case 'roblox':
                return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false">'
                    . '<path d="M18.86 3.14L3.14 7.73l4.59 15.13 15.72-4.59L18.86 3.14zm-7.1 10.36l-2.12-7 7 2.12-4.88 4.88z"/>'
                    . '</svg>';
            case 'twitter':
                return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false">'
                    . '<path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-4.714-6.231-5.401 6.231H2.744l7.727-8.852L1.99 2.25H8.08l4.253 5.622L18.244 2.25zm-1.161 17.52h1.833L7.084 4.126H5.117L17.083 19.77z"/>'
                    . '</svg>';
            default:
                return '';
        }
    }

    /**
     * Shared brand button CSS (admin + frontend templates).
     *
     * @param string $rootSelector e.g. .mas-authhub-admin-sso
     * @return string
     */
    public static function buttonCss($rootSelector)
    {
        $root = trim((string) $rootSelector);
        if ($root === '') {
            $root = '.mas-authhub-sso';
        }
        return $root . ' .mas-authhub-sso-btn--discord{border-color:#5865F2;background:#5865F2;}'
            . $root . ' .mas-authhub-sso-btn--discord:hover,'
            . $root . ' .mas-authhub-sso-btn--discord:focus{border-color:#4752C4;background:#4752C4;}'
            . $root . ' .mas-authhub-sso-btn--facebook{border-color:#1877F2;background:#1877F2;}'
            . $root . ' .mas-authhub-sso-btn--facebook:hover,'
            . $root . ' .mas-authhub-sso-btn--facebook:focus{border-color:#0f65d8;background:#0f65d8;}'
            . $root . ' .mas-authhub-sso-btn--google{border-color:#dadce0;background:#fff;color:#3c4043 !important;}'
            . $root . ' .mas-authhub-sso-btn--google:hover,'
            . $root . ' .mas-authhub-sso-btn--google:focus{border-color:#c6c9ce;background:#f8f9fa;color:#202124 !important;}'
            . $root . ' .mas-authhub-sso-btn--google .mas-authhub-sso-btn__icon svg{fill:none;}'
            . $root . ' .mas-authhub-sso-btn--roblox{border-color:#000;background:#000;}'
            . $root . ' .mas-authhub-sso-btn--roblox:hover,'
            . $root . ' .mas-authhub-sso-btn--roblox:focus{border-color:#222;background:#222;}'
            . $root . ' .mas-authhub-sso-btn--twitter{border-color:#000;background:#000;}'
            . $root . ' .mas-authhub-sso-btn--twitter:hover,'
            . $root . ' .mas-authhub-sso-btn--twitter:focus{border-color:#222;background:#222;}'
            . 'html.nt-theme-dark ' . $root . ' .mas-authhub-sso-btn--google,'
            . 'body.nt-theme-dark ' . $root . ' .mas-authhub-sso-btn--google{border-color:#5c5c68;background:#2a2a32;color:#f1f1f3 !important;}';
    }
}
