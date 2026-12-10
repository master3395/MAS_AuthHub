<?php
/**
 * Built-in OAuth/OIDC endpoint presets for known social providers.
 */
if (!defined('CMS_VERSION')) {
    exit;
}

final class Mas_Ah_ProviderPresets
{
    /**
     * @return array<string,array<string,mixed>>
     */
    public static function all()
    {
        return array(
            'discord' => array(
                'label' => 'Discord',
                'brand' => 'discord',
                'driver' => 'oauth2',
                'provider_key' => 'discord',
                'authorize_url' => 'https://discord.com/api/oauth2/authorize',
                'token_url' => 'https://discord.com/api/oauth2/token',
                'userinfo_url' => 'https://discord.com/api/users/@me',
                'scope' => 'identify email',
                'token_auth' => 'body',
                'prompt_none' => true,
            ),
            'facebook' => array(
                'label' => 'Facebook',
                'brand' => 'facebook',
                'driver' => 'oauth2',
                'provider_key' => 'facebook',
                'authorize_url' => 'https://www.facebook.com/v21.0/dialog/oauth',
                'token_url' => 'https://graph.facebook.com/v21.0/oauth/access_token',
                'userinfo_url' => 'https://graph.facebook.com/me?fields=id,name,email',
                'scope' => 'email public_profile',
                'token_auth' => 'body',
                'prompt_none' => false,
                'use_pkce' => false,
            ),
            'google' => array(
                'label' => 'Google',
                'brand' => 'google',
                'driver' => 'oidc',
                'provider_key' => 'google',
                'authorize_url' => 'https://accounts.google.com/o/oauth2/v2/auth',
                'token_url' => 'https://oauth2.googleapis.com/token',
                'userinfo_url' => 'https://openidconnect.googleapis.com/userinfo',
                'scope' => 'openid email profile',
                'token_auth' => 'body',
                'prompt_none' => false,
            ),
            'roblox' => array(
                'label' => 'Roblox',
                'brand' => 'roblox',
                'driver' => 'oidc',
                'provider_key' => 'roblox',
                'authorize_url' => 'https://apis.roblox.com/oauth/v1/authorize',
                'token_url' => 'https://apis.roblox.com/oauth/v1/token',
                'userinfo_url' => 'https://apis.roblox.com/oauth/v1/userinfo',
                'scope' => 'openid profile',
                'token_auth' => 'body',
                'prompt_none' => false,
            ),
            'twitter' => array(
                'label' => 'Twitter / X',
                'brand' => 'twitter',
                'driver' => 'oauth2',
                'provider_key' => 'twitter',
                'authorize_url' => 'https://twitter.com/i/oauth2/authorize',
                'token_url' => 'https://api.twitter.com/2/oauth2/token',
                'userinfo_url' => 'https://api.twitter.com/2/users/me',
                'scope' => 'users.read tweet.read offline.access',
                'token_auth' => 'basic',
                'prompt_none' => false,
            ),
        );
    }

    /**
     * @param string $key
     * @return array<string,mixed>|null
     */
    public static function get($key)
    {
        $key = strtolower(trim((string) $key));
        if ($key === 'x') {
            $key = 'twitter';
        }
        $all = self::all();
        return isset($all[$key]) ? $all[$key] : null;
    }

    /**
     * Merge preset endpoints into a provider config (does not overwrite non-empty fields).
     *
     * @param array<string,mixed> $cfg
     * @param string $presetKey
     * @param bool $force
     * @return array<string,mixed>
     */
    public static function applyToConfig(array $cfg, $presetKey, $force = false)
    {
        $preset = self::get($presetKey);
        if (!$preset) {
            return $cfg;
        }
        $cfg['brand'] = (string) $preset['brand'];
        $cfg['preset'] = strtolower((string) $presetKey) === 'x' ? 'twitter' : strtolower((string) $presetKey);
        foreach (array('authorize_url', 'token_url', 'userinfo_url', 'scope', 'token_auth', 'provider_key') as $field) {
            $cur = isset($cfg[$field]) ? trim((string) $cfg[$field]) : '';
            if ($force || $cur === '') {
                $cfg[$field] = (string) $preset[$field];
            }
        }
        if (array_key_exists('use_pkce', $preset) && ($force || !array_key_exists('use_pkce', $cfg))) {
            $cfg['use_pkce'] = !empty($preset['use_pkce']);
        }
        if (!empty($preset['prompt_none'])) {
            if ($force || !isset($cfg['prompt'])) {
                $cfg['prompt'] = 'none';
            }
        } elseif ($force) {
            unset($cfg['prompt']);
        }
        return $cfg;
    }
}
