<?php
if (!defined('CMS_VERSION')) {
    exit;
}

final class Mas_Ah_UserLink
{
    public static function findById(CMSModule $mod, $linkId)
    {
        $linkId = (int) $linkId;
        if ($linkId < 1) {
            return null;
        }
        $db = $mod->GetDb();
        $sql = 'SELECT ul.*, p.name AS provider_name FROM ' . Mas_Ah_Tables::userLinks() . ' ul'
            . ' LEFT JOIN ' . Mas_Ah_Tables::providers() . ' p ON p.id = ul.provider_id'
            . ' WHERE ul.id = ? LIMIT 1';
        $row = $db->GetRow($sql, array($linkId));
        return is_array($row) ? $row : null;
    }

    public static function findByExternal(CMSModule $mod, $providerId, $externalSub)
    {
        $db = $mod->GetDb();
        $sql = 'SELECT * FROM ' . Mas_Ah_Tables::userLinks()
            . ' WHERE provider_id = ? AND external_sub = ? LIMIT 1';
        $row = $db->GetRow($sql, array((int) $providerId, (string) $externalSub));
        return is_array($row) ? $row : null;
    }

    public static function findByEmail(CMSModule $mod, $email, $providerId = 0)
    {
        $email = strtolower(trim((string) $email));
        if ($email === '') {
            return null;
        }
        $db = $mod->GetDb();
        if ($providerId > 0) {
            $sql = 'SELECT * FROM ' . Mas_Ah_Tables::userLinks() . ' WHERE email = ? AND provider_id = ? LIMIT 1';
            $row = $db->GetRow($sql, array($email, (int) $providerId));
        } else {
            $sql = 'SELECT * FROM ' . Mas_Ah_Tables::userLinks() . ' WHERE email = ? LIMIT 1';
            $row = $db->GetRow($sql, array($email));
        }
        return is_array($row) ? $row : null;
    }

    public static function upsert(CMSModule $mod, array $data)
    {
        $providerId = (int) ($data['provider_id'] ?? 0);
        $externalSub = (string) ($data['external_sub'] ?? '');
        $cmsUserId = isset($data['cms_user_id']) ? (int) $data['cms_user_id'] : null;
        $mamsUserId = isset($data['mams_user_id']) ? (int) $data['mams_user_id'] : null;
        if ($cmsUserId === null && $mamsUserId === null) {
            return false;
        }
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $attrs = isset($data['attrs_json']) ? $data['attrs_json'] : array();
        if (!is_string($attrs)) {
            $attrs = json_encode($attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        $existing = self::findByExternal($mod, $providerId, $externalSub);
        $db = $mod->GetDb();
        $now = time();
        if ($existing) {
            $attrs = self::mergeAttrsJson((string) ($existing['attrs_json'] ?? ''), $attrs);
            if ($email === '') {
                $email = strtolower(trim((string) ($existing['email'] ?? '')));
            }
            if ($email === '') {
                $decoded = json_decode($attrs, true);
                if (is_array($decoded) && !empty($decoded['email'])) {
                    $email = strtolower(trim((string) $decoded['email']));
                }
            }
            $sql = 'UPDATE ' . Mas_Ah_Tables::userLinks()
                . ' SET cms_user_id = COALESCE(?, cms_user_id), mams_user_id = COALESCE(?, mams_user_id),'
                . ' email = ?, attrs_json = ?, updated = ? WHERE id = ?';
            $db->Execute($sql, array(
                $cmsUserId,
                $mamsUserId,
                $email,
                $attrs,
                $now,
                (int) $existing['id'],
            ));
            return (int) $existing['id'];
        }
        $sql = 'INSERT INTO ' . Mas_Ah_Tables::userLinks()
            . ' (provider_id, external_sub, cms_user_id, mams_user_id, email, attrs_json, created, updated)'
            . ' VALUES (?,?,?,?,?,?,?,?)';
        $db->Execute($sql, array(
            $providerId,
            $externalSub,
            $cmsUserId,
            $mamsUserId,
            $email,
            $attrs,
            $now,
            $now,
        ));
        return (int) $db->Insert_ID();
    }

    public static function listRecent(CMSModule $mod, $limit = 50)
    {
        $limit = max(1, min(500, (int) $limit));
        $db = $mod->GetDb();
        $sql = 'SELECT ul.*, p.name AS provider_name FROM ' . Mas_Ah_Tables::userLinks() . ' ul'
            . ' LEFT JOIN ' . Mas_Ah_Tables::providers() . ' p ON p.id = ul.provider_id'
            . ' ORDER BY ul.updated DESC LIMIT ' . $limit;
        return $db->GetArray($sql);
    }

    public static function listForMamsUser(CMSModule $mod, $mamsUserId)
    {
        $mamsUserId = (int) $mamsUserId;
        if ($mamsUserId < 1) {
            return array();
        }
        $db = $mod->GetDb();
        $sql = 'SELECT ul.*, p.name AS provider_name FROM ' . Mas_Ah_Tables::userLinks() . ' ul'
            . ' LEFT JOIN ' . Mas_Ah_Tables::providers() . ' p ON p.id = ul.provider_id'
            . ' WHERE ul.mams_user_id = ? ORDER BY ul.updated DESC';
        $rows = $db->GetArray($sql, array($mamsUserId));
        return is_array($rows) ? $rows : array();
    }

    /**
     * Linked SSO providers for a CMSMS admin user (cms_user_id).
     *
     * @return array
     */
    public static function listForCmsUser(CMSModule $mod, $cmsUserId)
    {
        $cmsUserId = (int) $cmsUserId;
        if ($cmsUserId < 1) {
            return array();
        }
        $db = $mod->GetDb();
        $sql = 'SELECT ul.*, p.name AS provider_name, p.driver AS provider_driver, p.config_json AS provider_config_json,'
            . ' p.enabled AS provider_enabled FROM ' . Mas_Ah_Tables::userLinks() . ' ul'
            . ' LEFT JOIN ' . Mas_Ah_Tables::providers() . ' p ON p.id = ul.provider_id'
            . ' WHERE ul.cms_user_id = ? ORDER BY ul.updated DESC';
        $rows = $db->GetArray($sql, array($cmsUserId));
        return is_array($rows) ? $rows : array();
    }

    /**
     * Provider ids that at least one active, SSO-opted-in admin has connected.
     *
     * @return int[]
     */
    public static function providerIdsLinkedForAdminLogin(CMSModule $mod)
    {
        try {
            $db = $mod->GetDb();
            $prefix = \CmsApp::get_instance()->GetDbPrefix();
            $sql = 'SELECT DISTINCT ul.provider_id FROM ' . Mas_Ah_Tables::userLinks() . ' ul'
                . ' INNER JOIN ' . $prefix . 'users u ON u.user_id = ul.cms_user_id AND u.active = 1'
                . ' INNER JOIN ' . $prefix . 'userprefs up ON up.user_id = ul.cms_user_id'
                . ' WHERE ul.cms_user_id IS NOT NULL AND ul.cms_user_id > 0'
                . ' AND up.preference = ? AND up.value = ?';
            $rows = $db->GetCol($sql, array(Mas_Ah_Policy::PREF_ADMIN_SSO, '1'));
            if (!is_array($rows)) {
                return array();
            }
            $out = array();
            foreach ($rows as $pid) {
                $pid = (int) $pid;
                if ($pid > 0) {
                    $out[$pid] = $pid;
                }
            }
            return array_values($out);
        } catch (Throwable $e) {
            return array();
        } catch (Exception $e) {
            return array();
        }
    }

    public static function unlinkForCmsUser(CMSModule $mod, $cmsUserId, $providerId)
    {
        $cmsUserId = (int) $cmsUserId;
        $providerId = (int) $providerId;
        if ($cmsUserId < 1 || $providerId < 1) {
            return false;
        }
        $db = $mod->GetDb();
        $rows = $db->GetArray(
            'SELECT * FROM ' . Mas_Ah_Tables::userLinks() . ' WHERE cms_user_id = ? AND provider_id = ?',
            array($cmsUserId, $providerId)
        );
        if (!is_array($rows) || count($rows) < 1) {
            return false;
        }
        foreach ($rows as $row) {
            $mamsUid = (int) ($row['mams_user_id'] ?? 0);
            if ($mamsUid > 0) {
                // Keep the MAMS side of a shared row; clear only the admin binding.
                $db->Execute(
                    'UPDATE ' . Mas_Ah_Tables::userLinks()
                    . ' SET cms_user_id = NULL, updated = ? WHERE id = ? AND cms_user_id = ?',
                    array(time(), (int) $row['id'], $cmsUserId)
                );
            } else {
                $db->Execute(
                    'DELETE FROM ' . Mas_Ah_Tables::userLinks() . ' WHERE id = ? AND cms_user_id = ?',
                    array((int) $row['id'], $cmsUserId)
                );
            }
        }
        return true;
    }

    /**
     * Admin search: mams user id, username fragment, external_sub, or email.
     *
     * @return array
     */
    public static function searchForAdmin(CMSModule $mod, $term, $limit = 50)
    {
        $term = trim((string) $term);
        $limit = max(1, min(200, (int) $limit));
        $db = $mod->GetDb();
        $base = 'SELECT ul.*, p.name AS provider_name FROM ' . Mas_Ah_Tables::userLinks() . ' ul'
            . ' LEFT JOIN ' . Mas_Ah_Tables::providers() . ' p ON p.id = ul.provider_id';
        if ($term === '') {
            $sql = $base . ' ORDER BY ul.updated DESC LIMIT ' . $limit;
            $rows = $db->GetArray($sql);
            return is_array($rows) ? $rows : array();
        }
        if (ctype_digit($term)) {
            $uid = (int) $term;
            $sql = $base . ' WHERE ul.mams_user_id = ? OR ul.id = ? OR ul.external_sub = ?'
                . ' ORDER BY ul.updated DESC LIMIT ' . $limit;
            $rows = $db->GetArray($sql, array($uid, $uid, $term));
            return is_array($rows) ? $rows : array();
        }
        $like = '%' . str_replace(array('%', '_'), array('\\%', '\\_'), strtolower($term)) . '%';
        $mamsIds = self::resolveMamsUserIdsByUsername($term, 25);
        $params = array($like, $like);
        $sql = $base . ' WHERE LOWER(ul.external_sub) LIKE ? OR LOWER(ul.email) LIKE ?';
        if (!empty($mamsIds)) {
            $placeholders = implode(',', array_fill(0, count($mamsIds), '?'));
            $sql .= ' OR ul.mams_user_id IN (' . $placeholders . ')';
            foreach ($mamsIds as $mid) {
                $params[] = $mid;
            }
        }
        $sql .= ' ORDER BY ul.updated DESC LIMIT ' . $limit;
        $rows = $db->GetArray($sql, $params);
        return is_array($rows) ? $rows : array();
    }

    public static function unlinkForMamsUser(CMSModule $mod, $mamsUserId, $providerId)
    {
        $mamsUserId = (int) $mamsUserId;
        $providerId = (int) $providerId;
        if ($mamsUserId < 1 || $providerId < 1) {
            return false;
        }
        $db = $mod->GetDb();
        $rows = $db->GetArray(
            'SELECT * FROM ' . Mas_Ah_Tables::userLinks() . ' WHERE mams_user_id = ? AND provider_id = ?',
            array($mamsUserId, $providerId)
        );
        $db->Execute(
            'DELETE FROM ' . Mas_Ah_Tables::userLinks() . ' WHERE mams_user_id = ? AND provider_id = ?',
            array($mamsUserId, $providerId)
        );
        if (is_array($rows)) {
            foreach ($rows as $row) {
                self::clearConnectingPropertyIfMatch(
                    $mod,
                    $mamsUserId,
                    $providerId,
                    (string) ($row['external_sub'] ?? '')
                );
            }
        }
        return true;
    }

    /**
     * Move a provider link to another MAMS user. Ensures a single owner of external_sub.
     *
     * @return array{ok:bool,error?:string,link?:array,from_uid?:int,to_uid?:int,displaced?:array}
     */
    public static function reassignMamsUser(CMSModule $mod, $linkId, $toMamsUserId, $fromMamsUserId = 0)
    {
        $linkId = (int) $linkId;
        $toUid = (int) $toMamsUserId;
        $expectedFrom = (int) $fromMamsUserId;
        if ($linkId < 1 || $toUid < 1) {
            return array('ok' => false, 'error' => 'invalid_args');
        }
        $link = self::findById($mod, $linkId);
        if (!$link) {
            return array('ok' => false, 'error' => 'link_not_found');
        }
        $fromUid = (int) ($link['mams_user_id'] ?? 0);
        if ($expectedFrom > 0 && $fromUid !== $expectedFrom) {
            return array('ok' => false, 'error' => 'from_mismatch');
        }
        if ($fromUid === $toUid) {
            return array('ok' => true, 'link' => $link, 'from_uid' => $fromUid, 'to_uid' => $toUid, 'displaced' => array());
        }
        if (!self::mamsUserExists($toUid)) {
            return array('ok' => false, 'error' => 'target_not_found');
        }

        $providerId = (int) $link['provider_id'];
        $externalSub = (string) $link['external_sub'];
        $db = $mod->GetDb();
        $displaced = array();

        // Target may already have a different external account for this provider: remove it.
        $existingOnTarget = $db->GetArray(
            'SELECT * FROM ' . Mas_Ah_Tables::userLinks()
            . ' WHERE mams_user_id = ? AND provider_id = ? AND id <> ?',
            array($toUid, $providerId, $linkId)
        );
        if (is_array($existingOnTarget) && count($existingOnTarget) > 0) {
            foreach ($existingOnTarget as $row) {
                $displaced[] = array(
                    'id' => (int) $row['id'],
                    'external_sub' => (string) $row['external_sub'],
                    'email' => (string) ($row['email'] ?? ''),
                );
                self::clearConnectingPropertyIfMatch(
                    $mod,
                    $toUid,
                    $providerId,
                    (string) $row['external_sub']
                );
            }
            $db->Execute(
                'DELETE FROM ' . Mas_Ah_Tables::userLinks()
                . ' WHERE mams_user_id = ? AND provider_id = ? AND id <> ?',
                array($toUid, $providerId, $linkId)
            );
        }

        $now = time();
        $ok = $db->Execute(
            'UPDATE ' . Mas_Ah_Tables::userLinks()
            . ' SET mams_user_id = ?, updated = ? WHERE id = ? AND external_sub = ? AND provider_id = ?',
            array($toUid, $now, $linkId, $externalSub, $providerId)
        );
        if ($ok === false) {
            return array('ok' => false, 'error' => 'db_update_failed');
        }

        if ($fromUid > 0) {
            self::clearConnectingPropertyIfMatch($mod, $fromUid, $providerId, $externalSub);
        }
        self::setConnectingProperty($mod, $toUid, $providerId, $externalSub);

        $fresh = self::findById($mod, $linkId);
        return array(
            'ok' => true,
            'link' => $fresh ? $fresh : $link,
            'from_uid' => $fromUid,
            'to_uid' => $toUid,
            'displaced' => $displaced,
        );
    }

    /**
     * Resolve MAMS user id from numeric id or exact/partial username.
     *
     * @return int
     */
    public static function resolveMamsUserId($raw)
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return 0;
        }
        if (ctype_digit($raw)) {
            $uid = (int) $raw;
            return self::mamsUserExists($uid) ? $uid : 0;
        }
        $mams = cms_utils::get_module('MAMS');
        if (is_object($mams) && is_callable(array($mams, 'GetUserID'))) {
            $uid = (int) $mams->GetUserID($raw);
            if ($uid > 0) {
                return $uid;
            }
        }
        $ids = self::resolveMamsUserIdsByUsername($raw, 2);
        if (count($ids) === 1) {
            return (int) $ids[0];
        }
        return 0;
    }

    private static function resolveMamsUserIdsByUsername($term, $limit = 10)
    {
        $term = trim((string) $term);
        if ($term === '' || !cms_utils::module_available('MAMS')) {
            return array();
        }
        $db = cmsms()->GetDb();
        $like = '%' . str_replace(array('%', '_'), array('\\%', '\\_'), $term) . '%';
        $rows = $db->GetCol(
            'SELECT id FROM ' . CMS_DB_PREFIX . 'module_mams_users WHERE username LIKE ? ORDER BY username ASC LIMIT '
            . max(1, min(50, (int) $limit)),
            array($like)
        );
        if (!is_array($rows)) {
            return array();
        }
        return array_map('intval', $rows);
    }

    private static function mamsUserExists($uid)
    {
        $uid = (int) $uid;
        if ($uid < 1) {
            return false;
        }
        $mams = cms_utils::get_module('MAMS');
        if (is_object($mams) && is_callable(array($mams, 'GetUserInfo'))) {
            $info = $mams->GetUserInfo($uid);
            if (is_array($info) && !empty($info[0])) {
                return true;
            }
            // Some builds return the row directly.
            if (is_array($info) && isset($info['id']) && (int) $info['id'] === $uid) {
                return true;
            }
        }
        $db = cmsms()->GetDb();
        $found = (int) $db->GetOne(
            'SELECT id FROM ' . CMS_DB_PREFIX . 'module_mams_users WHERE id = ? LIMIT 1',
            array($uid)
        );
        return $found > 0;
    }

    /**
     * Merge prior attrs_json with a new OAuth profile payload (keep non-empty identity fields).
     */
    private static function mergeAttrsJson($existingJson, $incoming)
    {
        $existing = array();
        if (is_string($existingJson) && trim($existingJson) !== '') {
            $decoded = json_decode($existingJson, true);
            if (is_array($decoded)) {
                $existing = $decoded;
            }
        }
        $incomingArr = array();
        if (is_string($incoming) && trim($incoming) !== '') {
            $decodedIn = json_decode($incoming, true);
            if (is_array($decodedIn)) {
                $incomingArr = $decodedIn;
            }
        } elseif (is_array($incoming)) {
            $incomingArr = $incoming;
        }
        if ($incomingArr === array()) {
            return is_string($incoming) ? $incoming : json_encode($existing, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        $merged = array_merge($existing, $incomingArr);
        foreach (array('email', 'name', 'username', 'sub', 'verified') as $key) {
            if (array_key_exists($key, $incomingArr) && $incomingArr[$key] !== '' && $incomingArr[$key] !== null) {
                $merged[$key] = $incomingArr[$key];
            }
        }
        return json_encode($merged, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private static function connectingPropertyName(CMSModule $mod, $providerId)
    {
        $providerId = (int) $providerId;
        if ($providerId > 0) {
            $provider = Mas_Ah_DriverRegistry::getProvider($mod, $providerId);
            if (is_array($provider)) {
                $cfg = isset($provider['config']) && is_array($provider['config']) ? $provider['config'] : array();
                if (!empty($cfg['mams_connecting_property'])) {
                    return (string) $cfg['mams_connecting_property'];
                }
            }
        }
        $pref = trim((string) $mod->GetPreference('mas_ah_default_connecting_property', 'authhub_sub'));
        return $pref !== '' ? $pref : 'authhub_sub';
    }

    private static function setConnectingProperty(CMSModule $mod, $mamsUid, $providerId, $sub)
    {
        $mams = cms_utils::get_module('MAMS');
        if (!is_object($mams) || !is_callable(array($mams, 'SetUserPropertyFull'))) {
            return;
        }
        $prop = self::connectingPropertyName($mod, $providerId);
        $mams->SetUserPropertyFull($prop, (string) $sub, (int) $mamsUid);
    }

    private static function clearConnectingPropertyIfMatch(CMSModule $mod, $mamsUid, $providerId, $sub)
    {
        $mams = cms_utils::get_module('MAMS');
        if (!is_object($mams)) {
            return;
        }
        $prop = self::connectingPropertyName($mod, $providerId);
        $mamsUid = (int) $mamsUid;
        $sub = (string) $sub;
        $current = '';
        if (is_callable(array($mams, 'GetUserPropertyFull'))) {
            $current = (string) $mams->GetUserPropertyFull($prop, $mamsUid, '');
        }
        if ($current !== '' && $sub !== '' && $current !== $sub) {
            return;
        }
        if (is_callable(array($mams, 'DeleteUserPropertyFull'))) {
            $mams->DeleteUserPropertyFull($prop, $mamsUid, false);
        } elseif (is_callable(array($mams, 'SetUserPropertyFull'))) {
            $mams->SetUserPropertyFull($prop, '', $mamsUid);
        }
    }
}
