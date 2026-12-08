<?php
if (!defined('CMS_VERSION')) {
    exit;
}

final class Mas_Ah_TokenStore
{
    public static function store(CMSModule $mod, array $row)
    {
        $enc = Mas_Ah_Crypto::encrypt($mod, (string) ($row['token'] ?? ''));
        if ($enc === '') {
            return 0;
        }
        $db = $mod->GetDb();
        $db->Execute(
            'INSERT INTO ' . Mas_Ah_Tables::tokens()
            . ' (token_type, token_enc, scopes, expires_at, provider_id, cms_user_id, mams_user_id, created)'
            . ' VALUES (?,?,?,?,?,?,?,?)',
            array(
                substr((string) ($row['token_type'] ?? 'access'), 0, 16),
                $enc,
                substr((string) ($row['scopes'] ?? ''), 0, 255),
                (int) ($row['expires_at'] ?? 0),
                (int) ($row['provider_id'] ?? 0),
                (int) ($row['cms_user_id'] ?? 0),
                (int) ($row['mams_user_id'] ?? 0),
                time(),
            )
        );
        return (int) $db->Insert_ID();
    }

    public static function revoke(CMSModule $mod, $tokenId)
    {
        $mod->GetDb()->Execute(
            'DELETE FROM ' . Mas_Ah_Tables::tokens() . ' WHERE id = ?',
            array((int) $tokenId)
        );
    }

    public static function listForUser(CMSModule $mod, $cmsUserId = 0, $mamsUserId = 0, $limit = 50)
    {
        $limit = max(1, min(200, (int) $limit));
        $db = $mod->GetDb();
        if ($cmsUserId > 0) {
            $sql = 'SELECT id, token_type, scopes, expires_at, provider_id, created FROM '
                . Mas_Ah_Tables::tokens() . ' WHERE cms_user_id = ? ORDER BY id DESC LIMIT ' . $limit;
            return $db->GetArray($sql, array((int) $cmsUserId));
        }
        if ($mamsUserId > 0) {
            $sql = 'SELECT id, token_type, scopes, expires_at, provider_id, created FROM '
                . Mas_Ah_Tables::tokens() . ' WHERE mams_user_id = ? ORDER BY id DESC LIMIT ' . $limit;
            return $db->GetArray($sql, array((int) $mamsUserId));
        }
        $sql = 'SELECT id, token_type, scopes, expires_at, provider_id, cms_user_id, mams_user_id, created FROM '
            . Mas_Ah_Tables::tokens() . ' ORDER BY id DESC LIMIT ' . $limit;
        return $db->GetArray($sql);
    }

    /**
     * Record expiry and user linkage without storing an access or refresh secret.
     */
    public static function storeMeta(CMSModule $mod, array $row)
    {
        $db = $mod->GetDb();
        $ok = $db->Execute(
            'INSERT INTO ' . Mas_Ah_Tables::tokens()
            . ' (token_type, token_enc, scopes, expires_at, provider_id, cms_user_id, mams_user_id, created)'
            . ' VALUES (?,?,?,?,?,?,?,?)',
            array(
                substr((string) ($row['token_type'] ?? 'hub'), 0, 16),
                'metadata-only',
                substr((string) ($row['scopes'] ?? ''), 0, 255),
                (int) ($row['expires_at'] ?? 0),
                (int) ($row['provider_id'] ?? 0),
                (int) ($row['cms_user_id'] ?? 0),
                (int) ($row['mams_user_id'] ?? 0),
                (int) ($row['created'] ?? time()),
            )
        );
        if ($ok === false) {
            Mas_Ah_Audit::log($mod, 'token.meta_store_failed', 'error', array(
                'db' => substr(preg_replace('/\s+/', ' ', (string) $db->ErrorMsg()), 0, 160),
            ), (int) ($row['cms_user_id'] ?? 0), (int) ($row['provider_id'] ?? 0));
            return 0;
        }
        return (int) $db->Insert_ID();
    }

    /**
     * One hub metadata row per stored SSO session. Idempotent. No secrets copied.
     */
    public static function backfillHubFromSessions(CMSModule $mod)
    {
        $db = $mod->GetDb();
        $sql = 'INSERT INTO ' . Mas_Ah_Tables::tokens()
            . ' (token_type, token_enc, scopes, expires_at, provider_id, cms_user_id, mams_user_id, created)'
            . " SELECT 'hub', 'metadata-only', CONCAT('hub:', s.session_id), s.expires_at, s.provider_id, s.cms_user_id, s.mams_user_id, s.created"
            . ' FROM ' . Mas_Ah_Tables::sessions() . ' s'
            . ' WHERE NOT EXISTS (SELECT 1 FROM ' . Mas_Ah_Tables::tokens() . " t WHERE t.token_type = 'hub' AND t.scopes = CONCAT('hub:', s.session_id))";
        $ok = $db->Execute($sql);
        return $ok !== false;
    }

    /**
     * Admin list. Never selects token_enc.
     *
     * @return array{ok:bool,rows:array,total:int,page:int,pages:int}
     */
    public static function queryAdmin(CMSModule $mod, $q, $page)
    {
        $db = $mod->GetDb();
        $table = Mas_Ah_Tables::tokens();
        $built = self::adminWhere($q);
        $where = $built['where'];
        $args = $built['args'];
        $countSql = 'SELECT COUNT(*) FROM ' . $table . ' WHERE ' . $where;
        $totalRaw = count($args) ? $db->GetOne($countSql, $args) : $db->GetOne($countSql);
        if ($totalRaw === false || $totalRaw === null) {
            return array('ok' => false, 'rows' => array(), 'total' => 0, 'page' => 1, 'pages' => 1);
        }
        $total = (int) $totalRaw;
        $perPage = Mas_Ah_AdminList::PER_PAGE;
        $pages = $total > 0 ? (int) ceil($total / $perPage) : 1;
        $page = max(1, (int) $page);
        if ($page > $pages) {
            $page = $pages;
        }
        $offset = ($page - 1) * $perPage;
        $sql = 'SELECT id, token_type, expires_at, provider_id, cms_user_id, mams_user_id, created FROM ' . $table
            . ' WHERE ' . $where . ' ORDER BY id DESC LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset;
        $rows = count($args) ? $db->GetArray($sql, $args) : $db->GetArray($sql);
        if ($rows === false || $rows === null) {
            return array('ok' => false, 'rows' => array(), 'total' => 0, 'page' => 1, 'pages' => 1);
        }
        if (!is_array($rows)) {
            $rows = array();
        }
        foreach ($rows as $i => $row) {
            $type = isset($row['token_type']) ? (string) $row['token_type'] : '';
            $rows[$i]['type_label'] = self::typeLabel($mod, $type);
            $rows[$i]['expires_display'] = Mas_Ah_AdminList::formatUnix(isset($row['expires_at']) ? $row['expires_at'] : 0);
        }
        return array('ok' => true, 'rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages);
    }

    private static function typeLabel(CMSModule $mod, $type)
    {
        $type = strtolower(trim((string) $type));
        if ($type === 'hub') {
            return $mod->Lang('token_type_hub');
        }
        if ($type === 'access') {
            return $mod->Lang('token_type_access');
        }
        if ($type === 'refresh') {
            return $mod->Lang('token_type_refresh');
        }
        return $type;
    }

    /**
     * @return array{where:string,args:array}
     */
    private static function adminWhere($q)
    {
        $q = trim((string) $q);
        if ($q === '') {
            return array('where' => '1=1', 'args' => array());
        }
        $like = Mas_Ah_AdminList::like($q);
        $parts = array(
            'token_type LIKE ?',
            'CAST(id AS CHAR) LIKE ?',
            'CAST(cms_user_id AS CHAR) LIKE ?',
            'CAST(mams_user_id AS CHAR) LIKE ?',
            'FROM_UNIXTIME(expires_at) LIKE ?',
        );
        $args = array($like, $like, $like, $like, $like);
        if (ctype_digit($q)) {
            $parts[] = 'id = ?';
            $parts[] = 'cms_user_id = ?';
            $parts[] = 'mams_user_id = ?';
            $args[] = (int) $q;
            $args[] = (int) $q;
            $args[] = (int) $q;
        }
        $label = strtolower($q);
        if ($label === 'sso session' || $label === 'sso') {
            $parts[] = "token_type = 'hub'";
        }
        return array('where' => '(' . implode(' OR ', $parts) . ')', 'args' => $args);
    }
}
