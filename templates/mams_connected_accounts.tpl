{* MAMS Change Settings: connect / unlink Discord (and other SSO providers). *}
<style type="text/css">
.mas-authhub-connected {
	margin: 1.25em 0;
	padding: 1em;
	border: 1px solid #ccc;
	border-radius: 6px;
	background: rgba(0, 0, 0, 0.03);
	box-sizing: border-box;
}
.mas-authhub-connected h3 {
	margin: 0 0 0.5em;
	font-size: 1.05em;
}
.mas-authhub-connected p.mas-authhub-help {
	margin: 0 0 0.75em;
	opacity: 0.9;
}
.mas-authhub-connected .mas-authhub-msg {
	margin: 0 0 0.75em;
	padding: 0.5em 0.75em;
	border-radius: 4px;
	background: #e8f5e9;
	border: 1px solid #a5d6a7;
}
.mas-authhub-connected ul {
	list-style: none;
	padding: 0;
	margin: 0 0 0.75em;
}
.mas-authhub-connected li {
	margin: 0.5em 0;
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 0.5rem 0.75rem;
}
.mas-authhub-connected .mas-authhub-sso-btn {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	gap: 0.55rem;
	box-sizing: border-box;
	min-height: 2.35rem;
	padding: 0.4rem 0.95rem;
	border-radius: 4px;
	border: 1px solid #838282;
	background: #838282;
	color: #fff !important;
	font-weight: 600;
	font-size: 0.95em;
	text-decoration: none !important;
}
.mas-authhub-connected .mas-authhub-sso-btn--discord {
	border-color: #5865F2;
	background: #5865F2;
}
.mas-authhub-connected .mas-authhub-sso-btn--discord:hover,
.mas-authhub-connected .mas-authhub-sso-btn--discord:focus {
	border-color: #4752C4;
	background: #4752C4;
	color: #fff !important;
}
.mas-authhub-connected .mas-authhub-unlink {
	font-size: 0.9em;
}
.mas-authhub-connected .mas-authhub-linked-label {
	font-weight: 600;
}
</style>
<div class="mas-authhub-connected" id="mas-authhub-connected-accounts">
	<h3>{$mod->Lang('mams_connected_accounts')|escape:'html'}</h3>
	<p class="mas-authhub-help">{$mod->Lang('mams_connected_accounts_help')|escape:'html'}</p>
	{if $mas_ah_settings_msg ne ''}
		<p class="mas-authhub-msg" role="status">{$mas_ah_settings_msg|escape:'html'}</p>
	{/if}

	{if $mas_ah_connected_providers|@count > 0}
		<p><strong>{$mod->Lang('mams_linked_providers')|escape:'html'}</strong></p>
		<ul>
		{foreach from=$mas_ah_connected_providers item=pr}
			<li>
				<span class="mas-authhub-linked-label">{$pr.name|escape:'html'}</span>
				{if $pr.email ne ''}<span>({$pr.email|escape:'html'})</span>{/if}
				<a class="mas-authhub-unlink" href="{$pr.unlink_url|escape:'html'}">{$mod->Lang('mams_unlink_provider')|escape:'html'}</a>
			</li>
		{/foreach}
		</ul>
	{/if}

	{if $mas_ah_connect_providers|@count > 0}
		<p><strong>{$mod->Lang('mams_connect_provider')|escape:'html'}</strong></p>
		<ul>
		{foreach from=$mas_ah_connect_providers item=pr}
			{assign var=brand value=$pr.brand|default:''}
			<li>
				<a class="mas-authhub-sso-btn{if $brand == 'discord'} mas-authhub-sso-btn--discord{/if}" href="{$pr.url|escape:'html'}"{if $brand == 'discord'} data-provider="discord" data-mode="link"{/if}>
					{if $brand == 'discord'}
					<span class="mas-authhub-sso-btn__icon" aria-hidden="true">
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 127.14 96.36" width="18" height="14" focusable="false">
							<path fill="currentColor" d="M107.7 8.07A105.15 105.15 0 0 0 81.47 0a72.06 72.06 0 0 0-3.36 6.83 98.68 98.68 0 0 0-29.11 0A72.37 72.37 0 0 0 45.64 0 105.89 105.89 0 0 0 19.39 8.09C2.79 32.65-1.71 56.6.54 80.21a105.73 105.73 0 0 0 32.17 16.15 77.7 77.7 0 0 0 6.89-11.11 68.42 68.42 0 0 1-10.85-5.18c.91-.66 1.8-1.35 2.66-2a75.57 75.57 0 0 0 64.32 0c.87.71 1.76 1.39 2.66 2a68.68 68.68 0 0 1-10.87 5.19 77 77 0 0 0 6.89 11.1 105.25 105.25 0 0 0 32.19-16.14c2.64-27.38-4.51-51.09-18.87-72.18ZM42.45 65.69c-6.23 0-11.37-5.66-11.37-12.61s5-12.58 11.37-12.58 11.47 5.67 11.37 12.58c.01 6.95-5.04 12.61-11.37 12.61Zm42.24 0c-6.23 0-11.37-5.66-11.37-12.61s5-12.58 11.37-12.58 11.47 5.67 11.37 12.58c0 6.95-5.04 12.61-11.37 12.61Z"/>
						</svg>
					</span>
					{/if}
					<span>{if $brand == 'discord'}{$mod->Lang('mams_connect_discord')|escape:'html'}{else}{$mod->Lang('mams_connect_provider')|escape:'html'}: {$pr.name|escape:'html'}{/if}</span>
				</a>
			</li>
		{/foreach}
		</ul>
	{elseif $mas_ah_connected_providers|@count == 0}
		<p>{$mod->Lang('mams_no_sso_providers')|escape:'html'}</p>
	{/if}
</div>
