<h3>{$mod->Lang('tab_audit')|escape:'html'}</h3>
<p class="page_help">{$mod->Lang('audit_export_help')|escape:'html'}</p>
<p>
<a href="{$export_url|escape:'html'}">{$mod->Lang('audit_export')|escape:'html'}</a>
</p>
{$audit_search_start}
<p>
<label for="{$actionid}audit_q">{$mod->Lang('audit_search')|escape:'html'}</label>
<input id="{$actionid}audit_q" type="text" name="{$actionid}audit_q" value="{$audit_q|escape:'html'}" placeholder="{$mod->Lang('audit_search_placeholder')|escape:'html'}" style="width:min(36rem,100%);">
<button type="submit">{$mod->Lang('audit_search')|escape:'html'}</button>
</p>
{$audit_search_end}
{$audit_clear_start}
<input type="hidden" class="mas-ah-confirm-flag" name="{$actionid}confirm" value="">
<button type="button" class="mas-ah-js-confirm" data-confirm-msg="{$mod->Lang('audit_clear_confirm')|escape:'html'}" data-confirm-yes="{$mod->Lang('confirm')|escape:'html'}" data-confirm-no="{$mod->Lang('cancel')|escape:'html'}">{$mod->Lang('audit_clear')|escape:'html'}</button>
<noscript><button type="submit">{$mod->Lang('audit_clear')|escape:'html'}</button></noscript>
{$audit_clear_end}
{if $audit_pending_clear}
<div class="pagewarning" style="margin:0.75rem 0;padding:0.75rem;">
<p>{$mod->Lang('audit_clear_confirm')|escape:'html'}</p>
{$audit_confirm_start}
<button type="submit">{$mod->Lang('confirm')|escape:'html'}</button>
{$audit_confirm_end}
<a href="{$audit_cancel_url|escape:'html'}">{$mod->Lang('cancel')|escape:'html'}</a>
</div>
{/if}
<table class="pagetable" style="width:100%;">
<thead><tr>
<th>ID</th>
<th>{$mod->Lang('col_time')|escape:'html'}</th>
<th>{$mod->Lang('col_event')|escape:'html'}</th>
<th>{$mod->Lang('col_severity')|escape:'html'}</th>
<th>{$mod->Lang('col_user')|escape:'html'}</th>
</tr></thead>
<tbody>
{foreach from=$rows item=r}
<tr>
<td>{$r.id|escape:'html'}</td>
<td>{$r.created_display|escape:'html'}</td>
<td>{$r.event|escape:'html'}</td>
<td>{$r.severity|escape:'html'}</td>
<td>{$r.user_id|escape:'html'}</td>
</tr>
{foreachelse}
<tr><td colspan="5">{$mod->Lang('audit_empty')|escape:'html'}</td></tr>
{/foreach}
</tbody>
</table>
{$audit_pager_html}
