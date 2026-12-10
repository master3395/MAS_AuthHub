{* Profile Security tab: update MAMS password (separate from Settings fields). *}
<style type="text/css">
.mas-authhub-password {
	margin: 1.25em 0;
	padding: 1em;
	border: 1px solid #ccc;
	border-radius: 6px;
	background: rgba(0, 0, 0, 0.03);
	box-sizing: border-box;
	max-width: 36rem;
	color: inherit;
}
.mas-authhub-password h3 {
	margin: 0 0 0.5em;
	font-size: 1.05em;
	color: inherit;
}
.mas-authhub-password p.mas-authhub-help {
	margin: 0 0 0.75em;
	opacity: 0.9;
	color: inherit;
}
.mas-authhub-password .mas-authhub-msg {
	margin: 0 0 0.75em;
	padding: 0.5em 0.75em;
	border-radius: 4px;
	background: #e8f5e9;
	border: 1px solid #a5d6a7;
}
.mas-authhub-password .mas-authhub-error {
	margin: 0 0 0.75em;
	padding: 0.5em 0.75em;
	border-radius: 4px;
	background: #ffebee;
	border: 1px solid #ef9a9a;
}
.mas-authhub-password label,
.mas-authhub-password .mas-authhub-password__label {
	display: block;
	margin: 0.65em 0 0.25em;
	font-weight: 600;
	color: inherit;
}
[data-nt-profile] .mas-authhub-password label,
[data-nt-profile] .mas-authhub-password .mas-authhub-password__label {
	color: rgba(255, 255, 255, 0.92);
}
.mas-authhub-password input[type="password"] {
	width: 100%;
	max-width: 20rem;
	box-sizing: border-box;
}
.mas-authhub-password .mas-authhub-submit {
	margin-top: 1em;
}
</style>
<div class="mas-authhub-password" id="mas-authhub-change-password">
	<h3>{$mod->Lang('mams_change_password_heading')|escape:'html'}</h3>
	<p class="mas-authhub-help">{$mod->Lang('mams_change_password_help')|escape:'html'}</p>
	{if $mas_ah_password_msg ne ''}
		<p class="mas-authhub-msg" role="status">{$mas_ah_password_msg|escape:'html'}</p>
	{/if}
	{if $mas_ah_password_error ne ''}
		<p class="mas-authhub-error" role="alert">{$mas_ah_password_error|escape:'html'}</p>
	{/if}
	{$mas_ah_password_form_start}
		<label class="mas-authhub-password__label" for="mas_ah_mams_input_password">
			{if $mas_ah_password_force}{* required *}* {/if}{$mams_mod->Lang('password')|escape:'html'}
		</label>
		<input type="password" class="form-control" id="mas_ah_mams_input_password" name="mams_input_password"
			size="{$mas_ah_password_len}" maxlength="{$mas_ah_password_max}" autocomplete="new-password"
			{if $mas_ah_password_force}required="required"{/if} />
		<p class="mas-authhub-help">{$mams_mod->Lang('info_emptypasswordfield')|escape:'html'}</p>
		<label class="mas-authhub-password__label" for="mas_ah_mams_input_repeatpassword">
			{if $mas_ah_password_force}* {/if}{$mams_mod->Lang('repeatpassword')|escape:'html'}
		</label>
		<input type="password" class="form-control" id="mas_ah_mams_input_repeatpassword" name="mams_input_repeatpassword"
			size="{$mas_ah_password_len}" maxlength="{$mas_ah_password_max}" autocomplete="new-password"
			{if $mas_ah_password_force}required="required"{/if} />
		<div class="mas-authhub-submit">
			<input type="submit" class="btn btn-primary" name="{$mod->actionId}submit" value="{$mod->Lang('mams_change_password_submit')|escape:'html'}" />
		</div>
	{$mas_ah_password_form_end}
</div>