<h3>{$mod->Lang('tab_providers')|escape:'html'}</h3>
<p class="page_help">{$provider_scope_help|escape:'html'}</p>
<p class="page_help">{$provider_admin_optin_help|escape:'html'}</p>
<table class="pagetable" style="width:100%;">
<thead>
<tr>
<th>ID</th>
<th>{$mod->Lang('provider_name')|escape:'html'}</th>
<th>{$mod->Lang('provider_driver')|escape:'html'}</th>
<th>{$mod->Lang('provider_brand')|escape:'html'}</th>
<th>{$mod->Lang('provider_login_scope')|escape:'html'}</th>
<th>{$mod->Lang('provider_enabled')|escape:'html'}</th>
<th></th>
</tr>
</thead>
<tbody>
{foreach from=$providers item=p}
<tr>
<td>{$p.id|escape}</td>
<td>{$p.name|escape:'html'}</td>
<td>{$p.driver|escape:'html'}</td>
<td>{$p.brand|escape:'html'}</td>
<td>{$p.login_scope_label|escape:'html'}</td>
<td>{if $p.enabled}yes{else}no{/if}</td>
<td>
<a href="{$p.edit_url|escape:'html'}">{$mod->Lang('provider_edit')|escape:'html'}</a>
|
<a href="{$p.delete_url|escape:'html'}">{$mod->Lang('provider_delete')|escape:'html'}</a>
</td>
</tr>
{/foreach}
</tbody>
</table>

{if $edit_provider}
<h4>{$mod->Lang('provider_edit')|escape:'html'} #{$edit_provider.id|escape}</h4>
{assign var=ecfg value=$edit_provider.config}
{else}
<h4>{$mod->Lang('provider_add')|escape:'html'}</h4>
{assign var=ecfg value=null}
{/if}
{$formstart}
<p>
<label for="{$actionid}preset">{$mod->Lang('provider_preset')|escape:'html'}</label>
<select id="{$actionid}preset" name="{$actionid}preset">
{foreach from=$preset_options key=pkey item=plabel}
<option value="{$pkey|escape:'html'}"{if $ecfg && isset($ecfg.preset) && $ecfg.preset == $pkey} selected="selected"{elseif !$ecfg && $pkey == 'custom'} selected="selected"{/if}>{$plabel|escape:'html'}</option>
{/foreach}
</select>
</p>
<p>
<label for="{$actionid}name">{$mod->Lang('provider_name')|escape:'html'}</label>
<input id="{$actionid}name" type="text" name="{$actionid}name" value="{if $edit_provider}{$edit_provider.name|escape:'html'}{/if}">
</p>
<p>
<label for="{$actionid}driver">{$mod->Lang('provider_driver')|escape:'html'}</label>
<select id="{$actionid}driver" name="{$actionid}driver">
{foreach from=$drivers item=d}
<option value="{$d|escape:'html'}"{if $edit_provider && $edit_provider.driver == $d} selected="selected"{/if}>{$d|escape:'html'}</option>
{/foreach}
</select>
</p>
<p>
<label for="{$actionid}login_scope">{$mod->Lang('provider_login_scope')|escape:'html'}</label>
<select id="{$actionid}login_scope" name="{$actionid}login_scope">
{foreach from=$scope_options key=skey item=slabel}
{assign var=curr_scope value='both'}
{if $ecfg && isset($ecfg.login_scope)}{assign var=curr_scope value=$ecfg.login_scope}{/if}
<option value="{$skey|escape:'html'}"{if $curr_scope == $skey} selected="selected"{/if}>{$slabel|escape:'html'}</option>
{/foreach}
</select>
</p>
<p>
<label for="{$actionid}provider_key">{$mod->Lang('provider_key')|escape:'html'}</label>
<input id="{$actionid}provider_key" type="text" name="{$actionid}provider_key" value="{if $ecfg && isset($ecfg.provider_key)}{$ecfg.provider_key|escape:'html'}{/if}">
</p>
<p>
<label for="{$actionid}client_id">{$mod->Lang('client_id')|escape:'html'}</label>
<input id="{$actionid}client_id" type="text" name="{$actionid}client_id" value="{if $ecfg && isset($ecfg.client_id)}{$ecfg.client_id|escape:'html'}{/if}" style="width:60%;">
</p>
<p>
<label for="{$actionid}client_secret">{$mod->Lang('client_secret')|escape:'html'}</label>
<input id="{$actionid}client_secret" type="password" name="{$actionid}client_secret" value="" autocomplete="new-password">
<span class="page_help">{$mod->Lang('provider_secret_blank_keep')|escape:'html'}</span>
</p>
<p>
<label for="{$actionid}authorize_url">{$mod->Lang('provider_authorize_url')|escape:'html'}</label>
<input id="{$actionid}authorize_url" type="text" name="{$actionid}authorize_url" value="{if $ecfg && isset($ecfg.authorize_url)}{$ecfg.authorize_url|escape:'html'}{/if}" style="width:80%;">
</p>
<p>
<label for="{$actionid}token_url">{$mod->Lang('provider_token_url')|escape:'html'}</label>
<input id="{$actionid}token_url" type="text" name="{$actionid}token_url" value="{if $ecfg && isset($ecfg.token_url)}{$ecfg.token_url|escape:'html'}{/if}" style="width:80%;">
</p>
<p>
<label for="{$actionid}userinfo_url">{$mod->Lang('provider_userinfo_url')|escape:'html'}</label>
<input id="{$actionid}userinfo_url" type="text" name="{$actionid}userinfo_url" value="{if $ecfg && isset($ecfg.userinfo_url)}{$ecfg.userinfo_url|escape:'html'}{/if}" style="width:80%;">
</p>
<p>
<label for="{$actionid}scope">{$mod->Lang('provider_oauth_scope')|escape:'html'}</label>
<input id="{$actionid}scope" type="text" name="{$actionid}scope" value="{if $ecfg && isset($ecfg.scope)}{$ecfg.scope|escape:'html'}{else}openid profile email{/if}" style="width:60%;">
</p>
<p>
<label for="{$actionid}token_auth">{$mod->Lang('provider_token_auth')|escape:'html'}</label>
<select id="{$actionid}token_auth" name="{$actionid}token_auth">
{assign var=ta value='body'}
{if $ecfg && isset($ecfg.token_auth)}{assign var=ta value=$ecfg.token_auth}{/if}
<option value="body"{if $ta != 'basic'} selected="selected"{/if}>{$mod->Lang('provider_token_auth_body')|escape:'html'}</option>
<option value="basic"{if $ta == 'basic'} selected="selected"{/if}>{$mod->Lang('provider_token_auth_basic')|escape:'html'}</option>
</select>
</p>
<p>
<label for="{$actionid}idp_sso_url">{$mod->Lang('provider_idp_sso_url')|escape:'html'}</label>
<input id="{$actionid}idp_sso_url" type="text" name="{$actionid}idp_sso_url" value="{if $ecfg && isset($ecfg.idp_sso_url)}{$ecfg.idp_sso_url|escape:'html'}{/if}" style="width:80%;">
</p>
<p>
<label><input type="checkbox" name="{$actionid}enabled" value="1"{if !$edit_provider || $edit_provider.enabled} checked="checked"{/if}> {$mod->Lang('provider_enabled')|escape:'html'}</label>
</p>
<p><input type="submit" value="{$mod->Lang('submit')|escape:'html'}"></p>
{$formend}
