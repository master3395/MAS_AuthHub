{* MAMS Change Settings: connect / unlink SSO providers. *}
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
.mas-authhub-connected .mas-authhub-sso-btn__icon {
	display: inline-flex;
	width: 1.1rem;
	height: 1.1rem;
}
.mas-authhub-connected .mas-authhub-sso-btn__icon svg {
	display: block;
	width: 100%;
	height: 100%;
	fill: currentColor;
}
.mas-authhub-connected .mas-authhub-linked-chip {
	cursor: default;
	pointer-events: none;
}
.mas-authhub-connected .mas-authhub-linked-email {
	font-weight: 500;
	opacity: 0.92;
}
{$mas_ah_brand_css|default:'' nofilter}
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
			{assign var=brand value=$pr.brand|default:''}
			<li>
				<span class="mas-authhub-sso-btn mas-authhub-linked-chip{if $brand ne ''} mas-authhub-sso-btn--{$brand|escape:'html'}{/if}"{if $brand ne ''} data-provider="{$brand|escape:'html'}" data-mode="linked"{/if}>
					{if isset($pr.icon_html) && $pr.icon_html ne ''}
					<span class="mas-authhub-sso-btn__icon" aria-hidden="true">{$pr.icon_html nofilter}</span>
					{/if}
					<span class="mas-authhub-linked-label">{$pr.name|escape:'html'}</span>
					{if $pr.email ne ''}<span class="mas-authhub-linked-email">({$pr.email|escape:'html'})</span>{/if}
				</span>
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
				<a class="mas-authhub-sso-btn{if $brand ne ''} mas-authhub-sso-btn--{$brand|escape:'html'}{/if}" href="{$pr.url|escape:'html'}"{if $brand ne ''} data-provider="{$brand|escape:'html'}" data-mode="link"{/if}>
					{if isset($pr.icon_html) && $pr.icon_html ne ''}
					<span class="mas-authhub-sso-btn__icon" aria-hidden="true">{$pr.icon_html nofilter}</span>
					{/if}
					<span>{$mod->Lang('mams_connect_named', $pr.name)|escape:'html'}</span>
				</a>
			</li>
		{/foreach}
		</ul>
	{elseif $mas_ah_connected_providers|@count == 0}
		<p>{$mod->Lang('mams_no_sso_providers')|escape:'html'}</p>
	{/if}
</div>
