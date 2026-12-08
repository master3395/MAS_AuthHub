{* Explicit consent when Discord verified email matches an existing MAMS member. *}
<style type="text/css">
.mas-authhub-merge {
	max-width: 32rem;
	margin: 2rem auto;
	padding: 1.25rem;
	border: 1px solid #ccc;
	border-radius: 6px;
	background: rgba(0, 0, 0, 0.03);
	box-sizing: border-box;
}
.mas-authhub-merge h1 {
	margin: 0 0 0.75rem;
	font-size: 1.25rem;
}
.mas-authhub-merge p {
	margin: 0 0 0.75rem;
	line-height: 1.45;
}
.mas-authhub-merge .mas-authhub-actions {
	display: flex;
	flex-wrap: wrap;
	gap: 0.5rem;
	margin-top: 1rem;
}
.mas-authhub-merge .mas-authhub-btn {
	display: inline-block;
	padding: 0.5rem 1rem;
	border-radius: 4px;
	border: 1px solid #333;
	background: #333;
	color: #fff !important;
	font-weight: 600;
	text-decoration: none !important;
}
.mas-authhub-merge .mas-authhub-btn--primary {
	border-color: #5865F2;
	background: #5865F2;
}
.mas-authhub-merge .mas-authhub-btn--secondary {
	border-color: #838282;
	background: #838282;
}
.mas-authhub-merge .mas-authhub-btn--quiet {
	border-color: transparent;
	background: transparent;
	color: inherit !important;
	font-weight: 500;
	text-decoration: underline !important;
}
</style>
<div class="mas-authhub-merge" role="main">
	<h1>{$mod->Lang('mams_merge_title')|escape:'html'}</h1>
	<p>{$mod->Lang('mams_merge_intro')|escape:'html'}</p>
	{if $mas_ah_merge_email ne ''}
		<p><strong>{$mod->Lang('mams_merge_email_label')|escape:'html'}:</strong> {$mas_ah_merge_email|escape:'html'}</p>
	{/if}
	{if $mas_ah_merge_provider ne ''}
		<p><strong>{$mod->Lang('mams_merge_provider_label')|escape:'html'}:</strong> {$mas_ah_merge_provider|escape:'html'}</p>
	{/if}
	<p>{$mod->Lang('mams_merge_consent_help')|escape:'html'}</p>
	<div class="mas-authhub-actions">
		<a class="mas-authhub-btn mas-authhub-btn--primary" href="{$mas_ah_confirm_url|escape:'html'}">{$mod->Lang('mams_merge_confirm')|escape:'html'}</a>
		<a class="mas-authhub-btn mas-authhub-btn--secondary" href="{$mas_ah_create_url|escape:'html'}">{$mod->Lang('mams_merge_create_separate')|escape:'html'}</a>
		<a class="mas-authhub-btn mas-authhub-btn--quiet" href="{$mas_ah_cancel_url|escape:'html'}">{$mod->Lang('mams_merge_cancel')|escape:'html'}</a>
	</div>
</div>
