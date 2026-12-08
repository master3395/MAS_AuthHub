<h3>{$mod->Lang('about_tab_compat')|escape:'html'}</h3>

<p><strong>{$mod->Lang('about_min_cms')|escape:'html'}</strong> {$mod->MinimumCMSVersion()|escape:'html'}</p>
<p><strong>{$mod->Lang('about_min_php')|escape:'html'}</strong> {$mod->GetMinimumPHPVersion()|escape:'html'}</p>

<h4>{$mod->Lang('about_dependencies_heading')|escape:'html'}</h4>
{if $mas_about_dependencies|default:'' != ''}
  {$mas_about_dependencies nofilter}
{else}
  <p>{$mod->Lang('about_dependencies_none')|escape:'html'}</p>
{/if}
