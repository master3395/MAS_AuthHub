{* Admin login federated SSO buttons (injected after password form). *}
<style type="text/css">
.mas-authhub-admin-sso {
	margin: 1em 0;
	padding: 1em;
	border: 1px solid #ccc;
	border-radius: 6px;
	background: rgba(0, 0, 0, 0.03);
	box-sizing: border-box;
}
.mas-authhub-admin-sso .mas-authhub-sso-heading {
	margin: 0 0 0.75em;
	font-size: 1em;
}
.mas-authhub-admin-sso ul {
	list-style: none;
	padding: 0;
	margin: 0;
}
.mas-authhub-admin-sso li {
	margin: 0.5em 0;
}
.mas-authhub-sso-btn {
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
.mas-authhub-sso-btn:hover,
.mas-authhub-sso-btn:focus {
	border-color: #666;
	background: #6f6f6f;
	color: #fff !important;
	outline: none;
	box-shadow: 0 0 0 2px rgba(88, 101, 242, 0.25);
}
.mas-authhub-sso-btn:focus-visible {
	box-shadow: 0 0 0 3px rgba(88, 101, 242, 0.45);
}
.mas-authhub-sso-btn__icon {
	display: inline-flex;
	flex: 0 0 auto;
	width: 1.25rem;
	height: 1.25rem;
}
.mas-authhub-sso-btn__icon svg {
	display: block;
	width: 100%;
	height: 100%;
	fill: currentColor;
}
.mas-authhub-sso-btn__label {
	flex: 0 1 auto;
}
.mas-authhub-sso-btn--discord {
	border-color: #5865F2;
	background: #5865F2;
}
.mas-authhub-sso-btn--discord:hover,
.mas-authhub-sso-btn--discord:focus {
	border-color: #4752C4;
	background: #4752C4;
}
html.nt-theme-dark .mas-authhub-admin-sso,
body.nt-theme-dark .mas-authhub-admin-sso {
	border-color: #4a4a55;
	background: rgba(255, 255, 255, 0.04);
}
html.nt-theme-dark .mas-authhub-sso-btn:not(.mas-authhub-sso-btn--discord),
body.nt-theme-dark .mas-authhub-sso-btn:not(.mas-authhub-sso-btn--discord) {
	border-color: #5c5c68;
	background: #5c5c68;
}
@media (min-width: 420px) {
	.mas-authhub-sso-btn {
		width: auto;
		min-width: 12rem;
	}
}
</style>
<div class="mas-authhub-admin-sso" role="navigation" aria-label="{$mas_ah_sso_heading|default:$mod->Lang('sso_login_with')|escape:'html'}">
	<p class="mas-authhub-sso-heading"><strong>{$mas_ah_sso_heading|default:$mod->Lang('sso_login_with')|escape:'html'}</strong></p>
	<ul>
	{foreach from=$mas_ah_providers item=pr}
		{assign var=brand value=$pr.brand|default:''}
		<li>
			<a class="mas-authhub-sso-btn{if $brand == 'discord'} mas-authhub-sso-btn--discord{/if}" href="{$pr.url|escape:'html'}"{if $brand == 'discord'} data-provider="discord"{/if}>
				{if $brand == 'discord'}
				<span class="mas-authhub-sso-btn__icon" aria-hidden="true">
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 127.14 96.36" focusable="false">
						<path d="M107.7 8.07A105.15 105.15 0 0 0 81.47 0a72.06 72.06 0 0 0-3.36 6.83 98.68 98.68 0 0 0-29.11 0A72.37 72.37 0 0 0 45.64 0 105.89 105.89 0 0 0 19.39 8.09C2.79 32.65-1.71 56.6.54 80.21a105.73 105.73 0 0 0 32.17 16.15 77.7 77.7 0 0 0 6.89-11.11 68.42 68.42 0 0 1-10.85-5.18c.91-.66 1.8-1.35 2.66-2a75.57 75.57 0 0 0 64.32 0c.87.71 1.76 1.39 2.66 2a68.68 68.68 0 0 1-10.87 5.19 77 77 0 0 0 6.89 11.1 105.25 105.25 0 0 0 32.19-16.14c2.64-27.38-4.51-51.09-18.87-72.18ZM42.45 65.69c-6.23 0-11.37-5.66-11.37-12.61s5-12.58 11.37-12.58 11.47 5.67 11.37 12.58c.01 6.95-5.04 12.61-11.37 12.61Zm42.24 0c-6.23 0-11.37-5.66-11.37-12.61s5-12.58 11.37-12.58 11.47 5.67 11.37 12.58c0 6.95-5.04 12.61-11.37 12.61Z"/>
					</svg>
				</span>
				{/if}
				<span class="mas-authhub-sso-btn__label">{$pr.name|escape:'html'}</span>
			</a>
		</li>
	{/foreach}
	</ul>
</div>
