<?php
if (!defined('CMS_VERSION')) {
    exit;
}

final class Mas_Ah_Session
{
    public static function startHubSession(CMSModule $mod, array $data)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $sid = bin2hex(random_bytes(24));
        $now = time();
        $expires = $now + (int) $mod->GetPreference('mas_ah_session_ttl', '3600');
        $ip = function_exists('cms_utils::get_real_ip') ? cms_utils::get_real_ip() : '';
        $ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
        $cmsUserId = (int) ($data['cms_user_id'] ?? 0);
        $mamsUserId = (int) ($data['mams_user_id'] ?? 0);
        $providerId = (int) ($data['provider_id'] ?? 0);
        $db = $mod->GetDb();
        $ok = $db->Execute(
            'INSERT INTO ' . Mas_Ah_Tables::sessions()
            . ' (session_id, cms_user_id, mams_user_id, provider_id, ip_hash, ua_hash, expires_at, revoked, created)'
            . ' VALUES (?,?,?,?,?,?,?,0,?)',
            array(
                $sid,
                $cmsUserId,
                $mamsUserId,
                $providerId,
                Mas_Ah_Crypto::hashIp($ip),
                hash('sha256', $ua),
                $expires,
                $now,
            )
        );
        if ($ok === false) {
            Mas_Ah_Audit::log($mod, 'session.store_failed', 'error', array(
                'db' => substr(preg_replace('/\s+/', ' ', (string) $db->ErrorMsg()), 0, 160),
            ), $cmsUserId, $providerId);
            return '';
        }
        Mas_Ah_TokenStore::storeMeta($mod, array(
            'token_type' => 'hub',
            'scopes' => 'hub:' . $sid,
            'expires_at' => $expires,
            'provider_id' => $providerId,
            'cms_user_id' => $cmsUserId,
            'mams_user_id' => $mamsUserId,
            'created' => $now,
        ));
        $_SESSION['mas_ah_sid'] = $sid;
        return $sid;
    }

    public static function revoke(CMSModule $mod, $sessionId)
    {
        $mod->GetDb()->Execute(
            'UPDATE ' . Mas_Ah_Tables::sessions() . ' SET revoked = 1 WHERE session_id = ?',
            array((string) $sessionId)
        );
        if (isset($_SESSION['mas_ah_sid']) && $_SESSION['mas_ah_sid'] === $sessionId) {
            unset($_SESSION['mas_ah_sid']);
        }
    }

    public static function revokeAllForUser(CMSModule $mod, $cmsUserId = 0, $mamsUserId = 0)
    {
        if ($cmsUserId > 0) {
            $mod->GetDb()->Execute(
                'UPDATE ' . Mas_Ah_Tables::sessions() . ' SET revoked = 1 WHERE cms_user_id = ?',
                array((int) $cmsUserId)
            );
        }
        if ($mamsUserId > 0) {
            $mod->GetDb()->Execute(
                'UPDATE ' . Mas_Ah_Tables::sessions() . ' SET revoked = 1 WHERE mams_user_id = ?',
                array((int) $mamsUserId)
            );
        }
    }

    public static function listActive(CMSModule $mod, $limit = 100)
    {
        $limit = max(1, min(500, (int) $limit));
        $now = time();
        $sql = 'SELECT * FROM ' . Mas_Ah_Tables::sessions()
            . ' WHERE revoked = 0 AND expires_at > ' . (int) $now
            . ' ORDER BY created DESC LIMIT ' . $limit;
        return $mod->GetDb()->GetArray($sql);
    }

    /**
     * All hub sessions (active, expired, revoked), 10 per page.
     * Does not select ip_hash or ua_hash.
     *
     * @return array{ok:bool,rows:array,total:int,page:int,pages:int}
     */
    public static function queryAdmin(CMSModule $mod, $q, $page)
    {
        $db = $mod->GetDb();
        $table = Mas_Ah_Tables::sessions();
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
        $sql = 'SELECT session_id, cms_user_id, mams_user_id, provider_id, expires_at, revoked, created FROM ' . $table
            . ' WHERE ' . $where . ' ORDER BY id DESC LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset;
        $rows = count($args) ? $db->GetArray($sql, $args) : $db->GetArray($sql);
        if ($rows === false || $rows === null) {
            return array('ok' => false, 'rows' => array(), 'total' => 0, 'page' => 1, 'pages' => 1);
        }
        if (!is_array($rows)) {
            $rows = array();
        }
        $now = time();
        foreach ($rows as $i => $row) {
            $revoked = (int) (isset($row['revoked']) ? $row['revoked'] : 0) === 1;
            $exp = (int) (isset($row['expires_at']) ? $row['expires_at'] : 0);
            if ($revoked) {
                $status = 'revoked';
            } elseif ($exp > $now) {
                $status = 'active';
            } else {
                $status = 'expired';
            }
            $rows[$i]['status'] = $status;
            $rows[$i]['status_label'] = $mod->Lang('session_status_' . $status);
            $rows[$i]['expires_display'] = Mas_Ah_AdminList::formatUnix($exp);
            $rows[$i]['created_display'] = Mas_Ah_AdminList::formatUnix(isset($row['created']) ? $row['created'] : 0);
        }
        return array('ok' => true, 'rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages);
    }

    /**
     * @return array{where:string,args:array}
     */
    private static function adminWhere($q)
    {
        $q = strtolower(trim((string) $q));
        $now = time();
        if ($q === 'revoked') {
            return array('where' => 'revoked = 1', 'args' => array());
        }
        if ($q === 'active') {
            return array('where' => 'revoked = 0 AND expires_at > ' . (int) $now, 'args' => array());
        }
        if ($q === 'expired') {
            return array('where' => 'revoked = 0 AND expires_at <= ' . (int) $now, 'args' => array());
        }
        if ($q === '') {
            return array('where' => '1=1', 'args' => array());
        }
        $like = Mas_Ah_AdminList::like($q);
        $parts = array(
            'session_id LIKE ?',
            'CAST(cms_user_id AS CHAR) LIKE ?',
            'CAST(mams_user_id AS CHAR) LIKE ?',
            'FROM_UNIXTIME(expires_at) LIKE ?',
            'FROM_UNIXTIME(created) LIKE ?',
        );
        $args = array($like, $like, $like, $like, $like);
        if (ctype_digit($q)) {
            $parts[] = 'cms_user_id = ?';
            $parts[] = 'mams_user_id = ?';
            $args[] = (int) $q;
            $args[] = (int) $q;
        }
        return array('where' => '(' . implode(' OR ', $parts) . ')', 'args' => $args);
    }

    public static function clearOAuthState()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        unset(
            $_SESSION['mas_ah_oauth_state'],
            $_SESSION['mas_ah_oauth_pkce'],
            $_SESSION['mas_ah_oauth_provider'],
            $_SESSION['mas_ah_oauth_redirect_uri'],
            $_SESSION['mas_ah_return_type']
        );
    }
}
