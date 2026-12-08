<?php
/**
 * Per-provider Admin vs Frontend (member) login scope.
 */
if (!defined('CMS_VERSION')) {
    exit;
}

final class Mas_Ah_ProviderScope
{
    public const OFF = 'off';
    public const ADMIN = 'admin';
    public const FRONTEND = 'frontend';
    public const BOTH = 'both';

    /**
     * @return string[]
     */
    public static function allowed()
    {
        return array(self::OFF, self::ADMIN, self::FRONTEND, self::BOTH);
    }

    /**
     * Decode provider row config (supports raw DB rows with config_json).
     *
     * @param array<string,mixed> $provider
     * @return array<string,mixed>
     */
    public static function configOf(array $provider)
    {
        if (isset($provider['config']) && is_array($provider['config'])) {
            return $provider['config'];
        }
        $raw = isset($provider['config_json']) ? (string) $provider['config_json'] : '';
        if ($raw === '') {
            return array();
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : array();
    }

    /**
     * Normalize login_scope. Missing/legacy enabled providers default to both.
     *
     * @param array<string,mixed> $provider
     * @return string
     */
    public static function of(array $provider)
    {
        $cfg = self::configOf($provider);
        $scope = strtolower(trim((string) ($cfg['login_scope'] ?? self::BOTH)));
        if (!in_array($scope, self::allowed(), true)) {
            return self::BOTH;
        }
        return $scope;
    }

    /**
     * @param string $raw
     * @return string
     */
    public static function normalize($raw)
    {
        $scope = strtolower(trim((string) $raw));
        if (!in_array($scope, self::allowed(), true)) {
            return self::BOTH;
        }
        return $scope;
    }

    /**
     * @param array<string,mixed> $provider
     * @return bool
     */
    public static function allowsAdmin(array $provider)
    {
        $scope = self::of($provider);
        return $scope === self::ADMIN || $scope === self::BOTH;
    }

    /**
     * @param array<string,mixed> $provider
     * @return bool
     */
    public static function allowsFrontend(array $provider)
    {
        $scope = self::of($provider);
        return $scope === self::FRONTEND || $scope === self::BOTH;
    }

    /**
     * Human label for admin UI.
     *
     * @param CMSModule $mod
     * @param string $scope
     * @return string
     */
    public static function label(CMSModule $mod, $scope)
    {
        $scope = self::normalize($scope);
        $key = 'provider_scope_' . $scope;
        $label = $mod->Lang($key);
        if ($label !== '' && $label !== $key) {
            return $label;
        }
        return $scope;
    }
}
