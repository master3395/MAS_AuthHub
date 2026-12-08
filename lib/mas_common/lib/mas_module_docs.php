<?php
/**
 * Tabbed Help / About for MAS_* modules (LogWatch-style, shared shell).
 *
 * @package MAS_Common
 */
if (!defined('MAS_MODULE_DOCS_LOADED')) {
    define('MAS_MODULE_DOCS_LOADED', true);
}

require_once __DIR__ . '/mas_admin_ui.php';

final class Mas_Module_Docs
{
    /**
     * @param CMSModule $mod
     * @param array<int,array<string,string>>|null $tabs Each: id, lang, optional include (Smarty include path)
     * @param array<string,mixed> $extraAssign
     * @return string
     */
    public static function fetchTabbedHelp(CMSModule $mod, $tabs = null, array $extraAssign = array())
    {
        if ($tabs === null) {
            $tabs = self::defaultHelpTabs($mod);
        }
        return self::fetchTabbed($mod, 'help', $tabs, $extraAssign);
    }

    /**
     * @param CMSModule $mod
     * @param array<int,array<string,string>>|null $tabs
     * @param array<string,mixed> $extraAssign
     * @return string
     */
    public static function fetchTabbedAbout(CMSModule $mod, $tabs = null, array $extraAssign = array())
    {
        if ($tabs === null) {
            $tabs = self::defaultAboutTabs($mod);
        }
        if (!isset($extraAssign['mas_changelog_html'])) {
            $extraAssign['mas_changelog_html'] = self::changelogHtml($mod);
        }
        if (!isset($extraAssign['mas_about_dependencies'])) {
            $extraAssign['mas_about_dependencies'] = self::dependenciesHtml($mod);
        }
        return self::fetchTabbed($mod, 'about', $tabs, $extraAssign);
    }

    /**
     * @param CMSModule $mod
     * @return string HTML
     */
    /**
     * @param CMSModule $mod
     * @return string HTML list or empty
     */
    public static function dependenciesHtml(CMSModule $mod)
    {
        $deps = $mod->GetDependencies();
        if (!is_array($deps) || count($deps) === 0) {
            return '';
        }
        $out = array('<ul>');
        foreach ($deps as $name => $ver) {
            $out[] = '<li><strong>' . cms_htmlentities((string) $name) . '</strong> &gt;= '
                . cms_htmlentities((string) $ver) . '</li>';
        }
        $out[] = '</ul>';
        return implode("\n", $out);
    }

    /**
     * @param CMSModule $mod
     * @return string HTML
     */
    public static function changelogHtml(CMSModule $mod)
    {
        if (method_exists($mod, 'GetChangeLog')) {
            $html = (string) $mod->GetChangeLog();
            if ($html !== '') {
                return $html;
            }
        }
        $baseDir = realpath(Mas_Admin_Ui::modulePath($mod));
        if (!$baseDir) {
            return '';
        }
        $file = realpath(Mas_Admin_Ui::modulePath($mod) . DIRECTORY_SEPARATOR . 'CHANGELOG.md');
        if (!$file || !is_file($file) || !is_readable($file) || strpos($file, $baseDir) !== 0) {
            return '';
        }
        $markdown = ((is_readable($file)) ? file_get_contents($file) : false);
        if ($markdown === false || $markdown === '') {
            return '';
        }
        return '<div class="mas-doc-changelog">' . nl2br(cms_htmlentities((string) $markdown)) . '</div>';
    }

    /**
     * @param CMSModule $mod
     * @return array<int,array<string,string>>
     */
    public static function defaultHelpTabs(CMSModule $mod)
    {
        $name = $mod->GetName();
        return array(
            array('id' => 'general', 'lang' => 'help_general'),
            array('id' => 'configuration', 'lang' => 'help_configuration'),
            array('id' => 'troubleshooting', 'lang' => 'help_troubleshooting'),
        );
    }

    /**
     * @param CMSModule $mod
     * @return array<int,array<string,string>>
     */
    public static function defaultAboutTabs(CMSModule $mod)
    {
        return array(
            array('id' => 'module', 'lang' => 'about_tab_module'),
            array('id' => 'compat', 'lang' => 'about_tab_compat'),
            array('id' => 'summary', 'lang' => 'about_tab_summary'),
            array('id' => 'changelog', 'lang' => 'about_tab_changelog'),
        );
    }

    /**
     * @param CMSModule $mod
     * @param string $kind help|about
     * @param array<int,array<string,string>> $tabs
     * @param array<string,mixed> $extraAssign
     * @return string
     */
    private static function fetchTabbed(CMSModule $mod, $kind, array $tabs, array $extraAssign)
    {
        $smarty = cms_utils::get_smarty();
        if (!$smarty) {
            return $kind === 'help' ? (string) $mod->Lang('help') : '';
        }
        Mas_Admin_Ui::registerSmartySecureDirs($smarty);
        $modName = $mod->GetName();
        $prefix = preg_replace('/[^a-zA-Z0-9_-]/', '', $modName) . '-' . $kind;
        $tabRows = array();
        foreach ($tabs as $tab) {
            $id = isset($tab['id']) ? (string) $tab['id'] : 'tab';
            $langKey = isset($tab['lang']) ? (string) $tab['lang'] : $id;
            $include = isset($tab['include']) ? (string) $tab['include'] : '';
            if ($include === '') {
                $include = self::resolveTabInclude($mod, $kind, $id);
            }
            $label = $mod->Lang($langKey);
            if ($label === '' || $label === $langKey) {
                $label = ucfirst(str_replace('_', ' ', $langKey));
            }
            $tabRows[] = array(
                'id' => $prefix . '-' . $id,
                'label' => $label,
                'include' => $include,
            );
        }
        $tplPath = Mas_Admin_Ui::commonPath() . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'mas_tabbed_docs.tpl';
        if (!is_file($tplPath)) {
            return $kind === 'help' ? (string) $mod->Lang('help') : '';
        }
        $tpl = $smarty->createTemplate($tplPath);
        $tpl->assign('mod', $mod);
        $tpl->assign('mas_doc_kind', $kind);
        $tpl->assign('mas_doc_tabs', $tabRows);
        foreach ($extraAssign as $key => $val) {
            $tpl->assign($key, $val);
        }
        $smarty->assign('mod', $mod);
        return (string) $tpl->fetch();
    }

    /**
     * Prefer module tab tpl, then MAS_Common default.
     *
     * @param CMSModule $mod
     * @param string $kind help|about
     * @param string $id Tab id
     * @return string Smarty include path
     */
    private static function resolveTabInclude(CMSModule $mod, $kind, $id)
    {
        $modName = $mod->GetName();
        $moduleTpl = 'help_' . $id . '_tab.tpl';
        if ($kind === 'about') {
            $moduleTpl = 'about_' . $id . '_tab.tpl';
        }
        $modulePath = cms_join_path(Mas_Admin_Ui::modulePath($mod), 'templates', $moduleTpl);
        if (is_file($modulePath)) {
            return 'module_file_tpl:' . $modName . ';' . $moduleTpl;
        }
        $commonTpl = ($kind === 'about' ? 'about_' : 'help_') . $id . '_tab.tpl';
        $commonPath = cms_join_path(Mas_Admin_Ui::commonPath(), 'templates', $commonTpl);
        if (is_file($commonPath)) {
            return $commonPath;
        }
        $fallbackPath = cms_join_path(Mas_Admin_Ui::commonPath(), 'templates', 'help_fallback_tab.tpl');
        if (is_file($fallbackPath)) {
            return $fallbackPath;
        }
        return 'module_file_tpl:' . $modName . ';help_general_tab.tpl';
    }
}
