<?php
/**
 * Admin list helpers: paging, search state, readable times, confirm gate.
 * CMSMSExt date formatting is used only when that optional module exposes it.
 */
if (!defined('CMS_VERSION')) {
    exit;
}

final class Mas_Ah_AdminList
{
    const PER_PAGE = 10;

    /**
     * Admin module links must use an empty return id.
     * return id "0" is not empty in PHP string compare, so CMSMS create_url
     * targets admin/index.php (the home page) instead of moduleinterface.php.
     *
     * @param mixed $returnid
     * @return string
     */
    public static function adminReturnId($returnid)
    {
        if ($returnid === null || $returnid === '' || $returnid === 0 || $returnid === '0') {
            return '';
        }
        return (string) $returnid;
    }

    /**
     * Destructive actions run only after an explicit confirm flag on POST.
     *
     * @param array<string,mixed> $params
     */
    public static function confirmedPost(array $params)
    {
        if (!isset($params['confirm']) || (string) $params['confirm'] !== '1') {
            return false;
        }
        $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : '';
        return $method === 'POST';
    }

    /**
     * @param array<string,mixed> $params
     * @return array{q:string,page:int,q_key:string,page_key:string}
     */
    public static function readState(array $params, $prefix)
    {
        $prefix = preg_replace('/[^a-z0-9_]/i', '', (string) $prefix);
        $qKey = $prefix . '_q';
        $pageKey = $prefix . '_page';
        $q = isset($params[$qKey]) ? trim((string) $params[$qKey]) : '';
        if (strlen($q) > 120) {
            $q = substr($q, 0, 120);
        }
        $page = isset($params[$pageKey]) ? (int) $params[$pageKey] : 1;
        if ($page < 1) {
            $page = 1;
        }
        if ($page > 100000) {
            $page = 100000;
        }
        return array(
            'q' => $q,
            'page' => $page,
            'q_key' => $qKey,
            'page_key' => $pageKey,
        );
    }

    public static function like($q)
    {
        $q = str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), (string) $q);
        return '%' . $q . '%';
    }

    /**
     * @return int[]
     */
    public static function pageWindow($current, $pages, $radius = 2)
    {
        $current = (int) $current;
        $pages = (int) $pages;
        if ($pages < 1) {
            $pages = 1;
        }
        if ($current < 1) {
            $current = 1;
        }
        if ($current > $pages) {
            $current = $pages;
        }
        $set = array(1, $pages, $current);
        $radius = max(0, (int) $radius);
        for ($i = $current - $radius; $i <= $current + $radius; $i++) {
            if ($i >= 1 && $i <= $pages) {
                $set[] = $i;
            }
        }
        $set = array_values(array_unique($set));
        sort($set, SORT_NUMERIC);
        return $set;
    }

    public static function formatUnix($unix)
    {
        $unix = (int) $unix;
        if ($unix < 1) {
            return '';
        }
        if (class_exists('xt_utils') && method_exists('xt_utils', 'format_datetime')) {
            try {
                $out = xt_utils::format_datetime($unix);
                if (is_string($out) && $out !== '') {
                    return $out;
                }
            } catch (Throwable $e) {
                // Optional CMSMSExt helper failed; use the local formatter.
            } catch (Exception $e) {
                // PHP 5-style engines never reach this; kept for older CMSMS error types.
            }
        }
        try {
            $tzName = date_default_timezone_get();
            if (!is_string($tzName) || $tzName === '') {
                $tzName = 'UTC';
            }
            $dt = new DateTimeImmutable('@' . $unix);
            return $dt->setTimezone(new DateTimeZone($tzName))->format('Y-m-d H:i:s');
        } catch (Exception $e) {
            return gmdate('Y-m-d H:i:s', $unix) . ' UTC';
        }
    }

    /**
     * @param array<string,mixed> $keep Extra list params to keep in links (other pager on the same tab).
     */
    public static function pagerHtml(CMSModule $mod, $id, $tab, $qKey, $q, $pageKey, $page, $total, array $keep = array())
    {
        $perPage = self::PER_PAGE;
        $total = max(0, (int) $total);
        $pages = $total > 0 ? (int) ceil($total / $perPage) : 1;
        $page = (int) $page;
        if ($page < 1) {
            $page = 1;
        }
        if ($page > $pages) {
            $page = $pages;
        }
        $from = $total > 0 ? (($page - 1) * $perPage) + 1 : 0;
        $to = $total > 0 ? min($total, $page * $perPage) : 0;
        $q = (string) $q;
        $html = '<div class="pageoptions mas-ah-pager">';
        $html .= '<span class="mas-ah-pager-meta">' . self::h($mod->Lang('pager_showing', (string) $from, (string) $to, (string) $total)) . '</span> ';
        if ($page > 1) {
            $html .= '<a href="' . self::pageUrl($mod, $id, $tab, $qKey, $q, $pageKey, $page - 1, $keep) . '">' . self::h($mod->Lang('pager_prev')) . '</a> ';
        } else {
            $html .= '<span>' . self::h($mod->Lang('pager_prev')) . '</span> ';
        }
        $prevN = 0;
        foreach (self::pageWindow($page, $pages, 2) as $n) {
            if ($prevN && $n > $prevN + 1) {
                $html .= '<span>...</span> ';
            }
            if ((int) $n === $page) {
                $html .= '<strong>' . (int) $n . '</strong> ';
            } else {
                $html .= '<a href="' . self::pageUrl($mod, $id, $tab, $qKey, $q, $pageKey, (int) $n, $keep) . '">' . (int) $n . '</a> ';
            }
            $prevN = (int) $n;
        }
        if ($page < $pages) {
            $html .= '<a href="' . self::pageUrl($mod, $id, $tab, $qKey, $q, $pageKey, $page + 1, $keep) . '">' . self::h($mod->Lang('pager_next')) . '</a> ';
        } else {
            $html .= '<span>' . self::h($mod->Lang('pager_next')) . '</span> ';
        }
        $formParams = array('activetab' => (string) $tab);
        if ($q !== '') {
            $formParams[$qKey] = $q;
        }
        foreach ($keep as $k => $v) {
            $formParams[$k] = $v;
        }
        $html .= ' ' . $mod->CreateFormStart($id, 'defaultadmin', '', 'post', '', false, '', $formParams);
        $html .= '<label>' . self::h($mod->Lang('pager_go')) . ' ';
        $html .= '<input type="number" min="1" max="' . (int) $pages . '" name="' . self::h($id . $pageKey) . '" value="' . (int) $page . '" style="width:5em;">';
        $html .= '</label> ';
        $html .= '<button type="submit">' . self::h($mod->Lang('pager_go')) . '</button>';
        $html .= $mod->CreateFormEnd();
        $html .= '</div>';
        return $html;
    }

    public static function tabUrl(CMSModule $mod, $id, $tab, array $extra = array())
    {
        $params = array_merge(array('activetab' => (string) $tab), $extra);
        return $mod->create_url($id, 'defaultadmin', '', $params);
    }

    /**
     * @param array<string,mixed> $keep
     */
    private static function pageUrl(CMSModule $mod, $id, $tab, $qKey, $q, $pageKey, $page, array $keep)
    {
        $params = array('activetab' => (string) $tab, $pageKey => (int) $page);
        if ((string) $q !== '') {
            $params[$qKey] = (string) $q;
        }
        foreach ($keep as $k => $v) {
            $params[$k] = $v;
        }
        return $mod->create_url($id, 'defaultadmin', '', $params);
    }

    private static function h($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
