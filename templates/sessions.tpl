<h3>{$mod->Lang('tab_sessions')|escape:'html'}</h3>
<p class="page_help">{$mod->Lang('sessions_help')|escape:'html'}</p>
<h4>{$mod->Lang('sessions_heading')|escape:'html'}</h4>
{$sess_search_start}
<p>
<label for="{$actionid}sess_q">{$mod->Lang('audit_search')|escape:'html'}</label>
<input id="{$actionid}sess_q" type="text" name="{$actionid}sess_q" value="{$sess_q|escape:'html'}" placeholder="{$mod->Lang('sessions_search_placeholder')|escape:'html'}" style="width:min(36rem,100%);">
<button type="submit">{$mod->Lang('audit_search')|escape:'html'}</button>
</p>
{$sess_search_end}
{if $pending_revoke_sid != ''}
<div class="pagewarning" style="margin:0.75rem 0;padding:0.75rem;">
<p>{$mod->Lang('session_revoke_confirm')|escape:'html'}</p>
{$revoke_sid_confirm_start}
<button type="submit">{$mod->Lang('confirm')|escape:'html'}</button>
{$revoke_sid_confirm_end}
<a href="{$sessions_cancel_url|escape:'html'}">{$mod->Lang('cancel')|escape:'html'}</a>
</div>
{/if}
<table class="pagetable" style="width:100%;">
<thead><tr>
<th>{$mod->Lang('col_session')|escape:'html'}</th>
<th>{$mod->Lang('col_cms_user')|escape:'html'}</th>
<th>{$mod->Lang('col_mams_user')|escape:'html'}</th>
<th>{$mod->Lang('col_expires')|escape:'html'}</th>
<th>{$mod->Lang('col_status')|escape:'html'}</th>
<th></th>
</tr></thead>
<tbody>
{foreach from=$sessions item=s}
<tr>
<td style="word-break:break-all;">{$s.session_id|escape:'html'}</td>
<td>{$s.cms_user_id|escape:'html'}</td>
<td>{$s.mams_user_id|escape:'html'}</td>
<td>{$s.expires_display|escape:'html'}</td>
<td>{$s.status_label|escape:'html'}</td>
<td>
<button type="button" class="mas-ah-js-confirm" data-form="{$revoke_session_form_id|escape:'html'}" data-field="revoke_sid" data-value="{$s.session_id|escape:'html'}" data-actionid="{$actionid|escape:'html'}" data-confirm-msg="{$mod->Lang('session_revoke_confirm')|escape:'html'}" data-confirm-yes="{$mod->Lang('confirm')|escape:'html'}" data-confirm-no="{$mod->Lang('cancel')|escape:'html'}">{$mod->Lang('revoke_session')|escape:'html'}</button>
</td>
</tr>
{foreachelse}
<tr><td colspan="6">{$mod->Lang('sessions_empty')|escape:'html'}</td></tr>
{/foreach}
</tbody>
</table>
{$sess_pager_html}
<div style="display:none;" aria-hidden="true">
{$revoke_session_start}
<input type="hidden" name="{$actionid}revoke_sid" value="">
<input type="hidden" class="mas-ah-confirm-flag" name="{$actionid}confirm" value="">
{$revoke_session_end}
</div>

<h4>{$mod->Lang('tokens_heading')|escape:'html'}</h4>
<p class="page_help">{$mod->Lang('tokens_help')|escape:'html'}</p>
{$tok_search_start}
<p>
<label for="{$actionid}tok_q">{$mod->Lang('audit_search')|escape:'html'}</label>
<input id="{$actionid}tok_q" type="text" name="{$actionid}tok_q" value="{$tok_q|escape:'html'}" placeholder="{$mod->Lang('tokens_search_placeholder')|escape:'html'}" style="width:min(36rem,100%);">
<button type="submit">{$mod->Lang('audit_search')|escape:'html'}</button>
</p>
{$tok_search_end}
{if $pending_revoke_token > 0}
<div class="pagewarning" style="margin:0.75rem 0;padding:0.75rem;">
<p>{$mod->Lang('token_revoke_confirm')|escape:'html'}</p>
{$revoke_token_confirm_start}
<button type="submit">{$mod->Lang('confirm')|escape:'html'}</button>
{$revoke_token_confirm_end}
<a href="{$sessions_cancel_url|escape:'html'}">{$mod->Lang('cancel')|escape:'html'}</a>
</div>
{/if}
<table class="pagetable" style="width:100%;">
<thead><tr>
<th>ID</th>
<th>{$mod->Lang('col_type')|escape:'html'}</th>
<th>{$mod->Lang('col_cms_user')|escape:'html'}</th>
<th>{$mod->Lang('col_mams_user')|escape:'html'}</th>
<th>{$mod->Lang('col_expires')|escape:'html'}</th>
<th></th>
</tr></thead>
<tbody>
{foreach from=$tokens item=t}
<tr>
<td>{$t.id|escape:'html'}</td>
<td>{$t.type_label|escape:'html'}</td>
<td>{$t.cms_user_id|escape:'html'}</td>
<td>{$t.mams_user_id|escape:'html'}</td>
<td>{$t.expires_display|escape:'html'}</td>
<td>
<button type="button" class="mas-ah-js-confirm" data-form="{$revoke_token_form_id|escape:'html'}" data-field="revoke_token" data-value="{$t.id|escape:'html'}" data-actionid="{$actionid|escape:'html'}" data-confirm-msg="{$mod->Lang('token_revoke_confirm')|escape:'html'}" data-confirm-yes="{$mod->Lang('confirm')|escape:'html'}" data-confirm-no="{$mod->Lang('cancel')|escape:'html'}">{$mod->Lang('revoke_session')|escape:'html'}</button>
</td>
</tr>
{foreachelse}
<tr><td colspan="6">{$mod->Lang('tokens_empty')|escape:'html'}</td></tr>
{/foreach}
</tbody>
</table>
{$tok_pager_html}
<div style="display:none;" aria-hidden="true">
{$revoke_token_start}
<input type="hidden" name="{$actionid}revoke_token" value="">
<input type="hidden" class="mas-ah-confirm-flag" name="{$actionid}confirm" value="">
{$revoke_token_end}
</div>
