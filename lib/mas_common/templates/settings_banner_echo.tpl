<div class="pageoverflow">
  {if $mas_banner_url|default:'' != ''}
  <img src="{$mas_banner_url|escape:'html'}" alt="" width="600" height="120" style="max-width:100%;height:auto;border-radius:6px;margin-bottom:12px;">
  {/if}
  <h2>{$mas_module_name|escape:'html'} <span style="font-weight:normal;font-size:12px;">v{$mas_module_version|escape:'html'}</span></h2>
  {if $mas_description_html|default:'' != ''}
  <p class="pagetext">{$mas_description_html nofilter}</p>
  {/if}
</div>
