<?php
/**
 * Resolve and mask linked-provider identity for Connected chips (MAMS + admin SSO).
 */
if (!defined('CMS_VERSION')) {
    exit;
}

final class Mas_Ah_LinkIdentity
{
    /**
     * Build template fields from a user_links row (email column + attrs_json profile).
     *
     * @return array{identity_value:string,identity_masked:string,identity_is_email:bool,identity_kind:string}
     */
    public static function fromUserLinkRow(array $row)
    {
        $attrs = self::decodeAttrs($row);
        $emailCol = strtolower(trim((string) ($row['email'] ?? '')));
        $email = $emailCol !== '' ? $emailCol : strtolower(trim((string) ($attrs['email'] ?? '')));
        $username = trim((string) ($attrs['username'] ?? ''));
        $name = trim((string) ($attrs['name'] ?? ''));
        self::enrichFromStoredProfile($attrs, $email, $username, $name);
        $sub = trim((string) ($row['external_sub'] ?? ''));
        if ($sub === '' && isset($attrs['sub'])) {
            $sub = trim((string) $attrs['sub']);
        }

        $kind = '';
        $value = '';
        if ($email !== '') {
            $kind = 'email';
            $value = $email;
        } elseif ($username !== '') {
            $kind = 'username';
            $value = $username;
        } elseif ($name !== '') {
            $kind = 'name';
            $value = $name;
        } elseif ($sub !== '') {
            $kind = 'sub';
            $value = self::shortExternalId($sub);
        }

        $isEmail = ($kind === 'email');
        $masked = $isEmail ? self::maskEmail($value) : $value;

        $display = $isEmail ? ($masked !== '' ? $masked : self::maskEmail($value)) : $value;

        return array(
            'identity_value' => $value,
            'identity_masked' => $masked !== '' ? $masked : $value,
            'identity_display' => $display,
            'identity_is_email' => $isEmail,
            'identity_kind' => $kind,
        );
    }

    /**
     * @param array<string,mixed> $connected Partial connected-provider array from UI builders.
     * @param array<string,mixed> $linkRow   user_links row.
     *
     * @return array<string,mixed>
     */
    public static function augmentConnectedRow(array $connected, array $linkRow)
    {
        return array_merge($connected, self::fromUserLinkRow($linkRow));
    }

    /**
     * @return array<string,mixed>
     */
    private static function decodeAttrs(array $row)
    {
        $raw = $row['attrs_json'] ?? '';
        if (is_array($raw)) {
            return $raw;
        }
        if (!is_string($raw) || trim($raw) === '') {
            return array();
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : array();
    }

    public static function maskEmail($email)
    {
        $email = strtolower(trim((string) $email));
        if ($email === '' || strpos($email, '@') === false) {
            return '';
        }
        $parts = explode('@', $email, 2);
        $local = (string) $parts[0];
        $domain = (string) $parts[1];
        $localMask = $local !== '' ? substr($local, 0, 1) . '***' : '***';
        $dot = strpos($domain, '.');
        if ($dot !== false && $dot > 0) {
            $domainMask = substr($domain, 0, 1) . '***' . substr($domain, $dot);
        } else {
            $domainMask = $domain !== '' ? substr($domain, 0, 1) . '***' : '***';
        }
        return $localMask . '@' . $domainMask;
    }

    /**
     * Use fields nested in attrs_json (id_token, token.id_token) when top-level profile keys are empty.
     */
    private static function enrichFromStoredProfile(array $attrs, &$email, &$username, &$name)
    {
        $payloads = array();
        if (!empty($attrs['id_token']) && is_string($attrs['id_token'])) {
            $decoded = self::decodeJwtPayload($attrs['id_token']);
            if (is_array($decoded)) {
                $payloads[] = $decoded;
            }
        }
        if (!empty($attrs['token']) && is_array($attrs['token']) && !empty($attrs['token']['id_token'])) {
            $decoded = self::decodeJwtPayload((string) $attrs['token']['id_token']);
            if (is_array($decoded)) {
                $payloads[] = $decoded;
            }
        }
        foreach ($payloads as $payload) {
            if ($email === '' && !empty($payload['email'])) {
                $email = strtolower(trim((string) $payload['email']));
            }
            if ($username === '' && !empty($payload['preferred_username'])) {
                $username = trim((string) $payload['preferred_username']);
            }
            if ($username === '' && !empty($payload['username'])) {
                $username = trim((string) $payload['username']);
            }
            if ($name === '' && !empty($payload['name'])) {
                $name = trim((string) $payload['name']);
            }
        }
    }

    /**
     * @return array<string,mixed>|null
     */
    private static function decodeJwtPayload($jwt)
    {
        $parts = explode('.', (string) $jwt);
        if (count($parts) < 2) {
            return null;
        }
        $raw = base64_decode(strtr($parts[1], '-_', '+/'), true);
        if ($raw === false || $raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }

    private static function shortExternalId($sub)
    {
        $sub = trim((string) $sub);
        if ($sub === '') {
            return '';
        }
        if (strlen($sub) <= 12) {
            return $sub;
        }
        return substr($sub, 0, 4) . '…' . substr($sub, -4);
    }
}