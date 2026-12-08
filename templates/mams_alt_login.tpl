{* Frontend / MAMS alternate login SSO buttons. *}
<style type="text/css">
.mas-authhub-alt-login {
	margin: 1em 0;
	padding: 1em;
	border: 1px solid #ccc;
	border-radius: 6px;
	background: rgba(0, 0, 0, 0.03);
	box-sizing: border-box;
}
.mas-authhub-alt-login .mas-authhub-sso-heading {
	margin: 0 0 0.75em;
	font-size: 1em;
}
.mas-authhub-alt-login ul {
	list-style: none;
	padding: 0;
	margin: 0;
}
.mas-authhub-alt-login li {
	margin: 0.5em 0;
}
.mas-authhub-alt-login .mas-authhub-sso-btn {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	gap: 0.55rem;
	box-sizing: border-box;
	min-height: 2.5rem;
	width: 100%;
	max-width: 100%;
	padding: 0.45rem 1rem;
	border-radius: 4px;
	border: 1px solid #838282;
	background: #838282;
	color: #fff !important;
	font-weight: 600;
	font-size: 0.95em;
	line-height: 1.2;
	text-decoration: none !important;
	text-align: center;
	transition: background 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
}
.mas-authhub-alt-login .mas-authhub-sso-btn:hover,
.mas-authhub-alt-login .mas-authhub-sso-btn:focus {
	border-color: #666;
	background: #6f6f6f;
	color: #fff !important;
	outline: none;
	box-shadow: 0 0 0 2px rgba(88, 101, 242, 0.25);
}
.mas-authhub-alt-login .mas-authhub-sso-btn:focus-visible {
	box-shadow: 0 0 0 3px rgba(88, 101, 242, 0.45);
}
.mas-authhub-alt-login .mas-authhub-sso-btn__icon {
	display: inline-flex;
	flex: 0 0 auto;
	width: 1.25rem;
	height: 1.25rem;
}
.mas-authhub-alt-login .mas-authhub-sso-btn__icon svg {
	display: block;
	width: 100%;
	height: 100%;
	fill: currentColor;
}
{$mas_ah_brand_css|default:'' nofilter}
@media (min-width: 420px) {
	.mas-authhub-alt-login .mas-authhub-sso-btn {
		width: auto;
		min-width: 12rem;
	}
}
</style>
<div class="mas-authhub-alt-login" role="navigation" aria-label="{$mod->Lang('sso_login_with')|default:'Sign in with'|escape:'html'}">
	<p class="mas-authhub-sso-heading"><strong>{$mod->Lang('sso_login_with')|default:'Sign in with'|escape:'html'}</strong></p>
	<ul>
	{foreach from=$mas_ah_providers item=pr}
		{assign var=brand value=$pr.brand|default:''}
		<li>
			<a class="mas-authhub-sso-btn{if $brand ne ''} mas-authhub-sso-btn--{$brand|escape:'html'}{/if}" href="{$pr.url|escape:'html'}"{if $brand ne ''} data-provider="{$brand|escape:'html'}"{/if}>
				{if isset($pr.icon_html) && $pr.icon_html ne ''}
				<span class="mas-authhub-sso-btn__icon" aria-hidden="true">{$pr.icon_html nofilter}</span>
				{/if}
				<span class="mas-authhub-sso-btn__label">{$pr.name|escape:'html'}</span>
			</a>
		</li>
	{/foreach}
	</ul>
</div>
