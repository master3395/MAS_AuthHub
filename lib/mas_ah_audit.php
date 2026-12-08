<?php
if (!defined('CMS_VERSION')) {
    exit;
}

final class Mas_Ah_Audit
{
    public static function log(CMSModule $mod, $event, $severity, array $context = array(), $userId = 0, $providerId = 0)
    {
        $severity = in_array($severity, array('info', 'warning', 'error'), true) ? $severity : 'info';
        $event = substr(preg_replace('/[^a-z0-9_\.\:]/i', '', (string) $event), 0, 128);
        $json = json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            $json = '{}';
        }
        $ip = '';
        if (function_exists('cms_utils::get_real_ip')) {
            $ip = (string) cms_utils::get_real_ip();
        }
        $db = $mod->GetDb();
        $sql = 'INSERT INTO ' . Mas_Ah_Tables::auditLog()
            . ' (created, event, severity, user_id, provider_id, ip_hash, context_json)'
            . ' VALUES (?,?,?,?,?,?,?)';
        $db->Execute($sql, array(
            time(),
            $event,
            $severity,
            (int) $userId,
            (int) $providerId,
            Mas_Ah_Crypto::hashIp($ip),
            $json,
        ));
    }

    /**
     * Admin list or CSV export. Never selects context_json.
     * When $exportLimit is null, one page of 10 rows is returned.
     *
     * @return array{ok:bool,rows:array,total:int,page:int,pages:int}
     */
    public static function queryAdmin(CMSModule $mod, $q, $page, $exportLimit = null)
    {
        $db = $mod->GetDb();
        $table = Mas_Ah_Tables::auditLog();
        $built = self::where($q);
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
        if ($exportLimit === null) {
            if ($page > $pages) {
                $page = $pages;
            }
            $fetch = $perPage;
            $offset = ($page - 1) * $perPage;
        } else {
            $page = 1;
            $fetch = max(1, min(5000, (int) $exportLimit));
            $offset = 0;
        }
        $sql = 'SELECT id, created, event, severity, user_id, provider_id FROM ' . $table
            . ' WHERE ' . $where . ' ORDER BY id DESC LIMIT ' . (int) $fetch . ' OFFSET ' . (int) $offset;
        $rows = count($args) ? $db->GetArray($sql, $args) : $db->GetArray($sql);
        if ($rows === false || $rows === null) {
            return array('ok' => false, 'rows' => array(), 'total' => 0, 'page' => 1, 'pages' => 1);
        }
        if (!is_array($rows)) {
            $rows = array();
        }
        foreach ($rows as $i => $row) {
            $rows[$i]['created_display'] = Mas_Ah_AdminList::formatUnix(isset($row['created']) ? $row['created'] : 0);
        }
        return array(
            'ok' => true,
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        );
    }

    public static function clearAll(CMSModule $mod)
    {
        $ok = $mod->GetDb()->Execute('DELETE FROM ' . Mas_Ah_Tables::auditLog());
        return $ok !== false;
    }

    /**
     * @return array{where:string,args:array}
     */
    private static function where($q)
    {
        $q = trim((string) $q);
        if ($q === '') {
            return array('where' => '1=1', 'args' => array());
        }
        $like = Mas_Ah_AdminList::like($q);
        $parts = array(
            'event LIKE ?',
            'severity LIKE ?',
            'CAST(user_id AS CHAR) LIKE ?',
            'FROM_UNIXTIME(created) LIKE ?',
        );
        $args = array($like, $like, $like, $like);
        if (ctype_digit($q)) {
            $parts[] = 'user_id = ?';
            $parts[] = 'id = ?';
            $args[] = (int) $q;
            $args[] = (int) $q;
        }
        return array('where' => '(' . implode(' OR ', $parts) . ')', 'args' => $args);
    }
}
