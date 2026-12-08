<?php
if (!defined('CMS_VERSION')) {
    exit;
}

/**
 * Admin HTML panel for connected AuthHub accounts on a MAMS user (soft dependency helper).
 */
final class Mas_Ah_AdminMamsLinksUi
{
    /**
     * @param CMSModule $mod MAS_AuthHub instance
     * @param int $mamsUserId
     * @param string $actionId CMSMS action id prefix (usually m1_)
     * @param int|string $returnid
     * @return string
     */
    public static function renderForMamsUser(CMSModule $mod, $mamsUserId, $actionId = 'm1_', $returnid = '')
    {
        $mamsUserId = (int) $mamsUserId;
        if ($mamsUserId < 1 || !$mod->CheckPermission(MAS_AuthHub::PERM_MANAGE)) {
            return '';
        }
        $rows = Mas_Ah_UserLink::listForMamsUser($mod, $mamsUserId);
        $smarty = cms_utils::get_smarty();
        if (!$smarty) {
            return '';
        }
        $enriched = array();
        foreach ($rows as $row) {
            $row['reassign_form'] = $mod->CreateFormStart($actionId, 'admin_reassign_link', $returnid, 'post', '', false, '', array(
                'link_id' => (int) $row['id'],
                'from_mams_user_id' => $mamsUserId,
                'return_mams_user_id' => $mamsUserId,
                'activetab' => 'user_links',
            ));
            $enriched[] = $row;
        }
        $hubUrl = $mod->CreateLink(
            $actionId,
            'defaultadmin',
            $returnid,
            $mod->Lang('user_links_open_hub'),
            array('activetab' => 'user_links', 'filter_mams_user_id' => $mamsUserId)
        );
        $smarty->assign('mod', $mod);
        $smarty->assign('id', $actionId);
        $smarty->assign('form_end', $mod->CreateFormEnd());
        $smarty->assign('mas_ah_admin_links', $enriched);
        $smarty->assign('mas_ah_hub_links_url', $hubUrl);
        $smarty->assign('mas_ah_mams_user_id', $mamsUserId);
        return $mod->ProcessTemplate('admin_mams_user_links.tpl');
    }
}
