<?php
/**
 * Frontend profile hub (/profile): Security tab URL and CMS content heal.
 */
if (!defined('CMS_VERSION')) {
    exit;
}

final class Mas_Ah_MamsProfile
{
    /**
     * MAMS profile / change-settings page alias.
     */
    public static function profilePageAlias()
    {
        $mams = cms_utils::get_module('MAMS');
        if ($mams) {
            $cs = trim((string) $mams->GetPreference('pageid_changesettings', ''));
            if ($cs !== '') {
                return $cs;
            }
            $login = trim((string) $mams->GetPreference('pageid_login', ''));
            if ($login !== '') {
                return $login;
            }
        }
        return 'profile';
    }

    /**
     * Pretty profile URL with ?tab=security for SSO connect/disconnect return.
     */
    public static function profileSecurityTabUrl()
    {
        $alias = self::profilePageAlias();
        $contentops = cmsms()->GetContentOperations();
        $pageId = (int) $contentops->GetPageIDFromAlias($alias);
        $url = '';
        if ($pageId > 0) {
            try {
                if (method_exists($contentops, 'CreateFriendlyURL')) {
                    $url = (string) $contentops->CreateFriendlyURL($pageId);
                } elseif (method_exists($contentops, 'CreateFriendlyLink')) {
                    $url = (string) $contentops->CreateFriendlyLink($pageId);
                }
            } catch (Throwable $e) {
                $url = '';
            } catch (Exception $e) {
                $url = '';
            }
        }
        if ($url === '') {
            $config = cms_utils::get_config();
            $url = rtrim((string) ($config['root_url'] ?? ''), '/') . '/' . ltrim($alias, '/');
        }
        $sep = (strpos($url, '?') !== false) ? '&' : '?';
        return $url . $sep . 'tab=security';
    }

    public static function redirectToProfileSecurityTab()
    {
        redirect(self::profileSecurityTabUrl(), true);
    }

    /**
     * Add Security tab + MAS_AuthHub panel to nt-profile hub content when missing.
     */
    public static function healProfileHubTabs(CMSModule $mod)
    {
        try {
            $alias = self::profilePageAlias();
            $contentops = cmsms()->GetContentOperations();
            $contentId = (int) $contentops->GetPageIDFromAlias($alias);
            if ($contentId < 1) {
                return false;
            }
            $db = cmsms()->GetDb();
            $rows = $db->GetArray(
                'SELECT prop_name, content FROM ' . CMS_DB_PREFIX . 'content_props'
                . ' WHERE content_id = ? AND prop_name LIKE ?',
                array($contentId, 'content%')
            );
            if (!is_array($rows) || count($rows) < 1) {
                return false;
            }
            $changed = false;
            foreach ($rows as $row) {
                $html = (string) ($row['content'] ?? '');
                if ($html === '' || strpos($html, 'data-nt-profile') === false) {
                    continue;
                }
                if (strpos($html, 'data-nt-tab="security"') !== false) {
                    continue;
                }
                $patched = self::injectSecurityTab($html, $mod);
                if ($patched === $html) {
                    continue;
                }
                $db->Execute(
                    'UPDATE ' . CMS_DB_PREFIX . 'content_props SET content = ? WHERE content_id = ? AND prop_name = ?',
                    array($patched, $contentId, (string) $row['prop_name'])
                );
                $changed = true;
            }
            if ($changed) {
                audit(0, $mod->GetName(), 'Profile hub: added Security tab for SSO');
            }
            return $changed;
        } catch (Throwable $e) {
            audit(0, $mod->GetName(), 'Profile hub heal failed: ' . $e->getMessage());
            return false;
        } catch (Exception $e) {
            audit(0, $mod->GetName(), 'Profile hub heal failed: ' . $e->getMessage());
            return false;
        }
    }

    private static function injectSecurityTab($html, CMSModule $mod)
    {
        $label = $mod->Lang('mams_profile_security_tab');
        if ($label === '') {
            $label = 'Security';
        }
        $tab = '    <a class="nt-profile__tab" role="tab" id="nt-profile-tab-security" href="/profile?tab=security"'
            . ' data-nt-tab="security" aria-controls="nt-profile-panel-security" aria-selected="false">'
            . htmlspecialchars($label, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '</a>' . "\n";
        $panel = '  <div class="nt-profile__panel" role="tabpanel" id="nt-profile-panel-security" data-nt-panel="security"'
            . ' aria-labelledby="nt-profile-tab-security" hidden>' . "\n"
            . '{MAS_AuthHub action=mams_security}' . "\n"
            . '  </div>' . "\n";

        if (strpos($html, 'nt-profile-tab-activity') !== false) {
            $html = preg_replace(
                '/(\s*<a\s+class="nt-profile__tab"[^>]*id="nt-profile-tab-activity"[^>]*>)/',
                "\n" . $tab . '$1',
                $html,
                1
            );
            $html = preg_replace(
                '/(\s*<div\s+class="nt-profile__panel"[^>]*data-nt-panel="activity"[^>]*hidden>)/',
                "\n" . $panel . '$1',
                $html,
                1
            );
            return is_string($html) ? $html : '';
        }
        if (strpos($html, 'data-nt-panel="settings"') !== false) {
            $html = preg_replace(
                '/(<\/div>\s*)(<div\s+class="nt-profile__panel"[^>]*data-nt-panel="activity")/s',
                '$1' . $panel . '$2',
                $html,
                1
            );
            $html = preg_replace(
                '/(<nav\s+class="nt-profile__tabs"[^>]*>.*?)(<\/nav>)/s',
                '$1' . $tab . '$2',
                $html,
                1
            );
            return is_string($html) ? $html : '';
        }
        return $html;
    }
}