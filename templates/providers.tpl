<style type="text/css">
button.mas-ah-textbtn { background: none; border: 0; padding: 0; margin: 0 0.2rem; color: #1d4ed8; cursor: pointer; font: inherit; text-decoration: underline; }
#mas-ah-provider-dialog { width: min(42rem, 96vw); max-height: 90vh; overflow: auto; border: 1px solid #cbd5e1; border-radius: 8px; padding: 1rem 1.25rem; }
#mas-ah-provider-dialog::backdrop { background: rgba(15, 23, 42, 0.45); }
#mas-ah-provider-dialog:not([open]) { display: none; }
#mas-ah-provider-dialog label { display: block; margin-top: 0.6rem; }
#mas-ah-provider-dialog input[type="text"],
#mas-ah-provider-dialog input[type="password"],
#mas-ah-provider-dialog select { width: 100%; max-width: 100%; box-sizing: border-box; }
</style>
<h3>{$mod->Lang('tab_providers')|escape:'html'}</h3>
<p class="page_help">{$provider_scope_help|escape:'html'}</p>
<p class="page_help">{$provider_admin_optin_help|escape:'html'}</p>
<p>
<button type="button" class="mas-ah-add-provider">{$mod->Lang('provider_add')|escape:'html'}</button>
</p>
{if $pending_delete > 0}
<div class="pagewarning" style="margin:0.75rem 0;padding:0.75rem;">
<p>{$mod->Lang('provider_delete_confirm')|escape:'html'}</p>
{$delete_confirm_start}
<button type="submit">{$mod->Lang('confirm')|escape:'html'}</button>
{$delete_confirm_end}
<a href="{$providers_cancel_url|escape:'html'}">{$mod->Lang('cancel')|escape:'html'}</a>
</div>
{/if}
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
<button type="button" class="mas-ah-textbtn mas-ah-edit-provider" data-provider-id="{$p.id|escape:'html'}">{$mod->Lang('provider_edit')|escape:'html'}</button>
<button type="button" class="mas-ah-textbtn mas-ah-js-confirm" data-form="{$delete_form_id|escape:'html'}" data-field="delete_provider" data-value="{$p.id|escape:'html'}" data-actionid="{$actionid|escape:'html'}" data-confirm-msg="{$mod->Lang('provider_delete_confirm')|escape:'html'}" data-confirm-yes="{$mod->Lang('confirm')|escape:'html'}" data-confirm-no="{$mod->Lang('cancel')|escape:'html'}">{$mod->Lang('provider_delete')|escape:'html'}</button>
</td>
</tr>
{foreachelse}
<tr><td colspan="7">{$mod->Lang('providers_empty')|escape:'html'}</td></tr>
{/foreach}
</tbody>
</table>
<script type="application/json" id="mas-ah-provider-data">{$providers_json}</script>
<dialog id="mas-ah-provider-dialog" data-actionid="{$actionid|escape:'html'}" data-open-id="{if $edit_provider}{$edit_provider.id|escape:'html'}{else}0{/if}" data-title-add="{$mod->Lang('provider_add')|escape:'html'}" data-title-edit="{$mod->Lang('provider_edit')|escape:'html'}">
<h4 id="mas-ah-provider-title">{$mod->Lang('provider_edit')|escape:'html'}</h4>
{$formstart}
<input type="hidden" id="mas-ah-provider-id" name="{$actionid}provider_id" value="">
<p>
<label for="{$actionid}preset">{$mod->Lang('provider_preset')|escape:'html'}</label>
<select id="{$actionid}preset" name="{$actionid}preset">
{foreach from=$preset_options key=pkey item=plabel}
<option value="{$pkey|escape:'html'}">{$plabel|escape:'html'}</option>
{/foreach}
</select>
</p>
<p>
<label for="{$actionid}name">{$mod->Lang('provider_name')|escape:'html'}</label>
<input id="{$actionid}name" type="text" name="{$actionid}name" value="">
</p>
<p>
<label for="{$actionid}driver">{$mod->Lang('provider_driver')|escape:'html'}</label>
<select id="{$actionid}driver" name="{$actionid}driver">
{foreach from=$drivers item=d}
<option value="{$d|escape:'html'}">{$d|escape:'html'}</option>
{/foreach}
</select>
</p>
<p>
<label for="{$actionid}login_scope">{$mod->Lang('provider_login_scope')|escape:'html'}</label>
<select id="{$actionid}login_scope" name="{$actionid}login_scope">
{foreach from=$scope_options key=skey item=slabel}
<option value="{$skey|escape:'html'}">{$slabel|escape:'html'}</option>
{/foreach}
</select>
</p>
<p>
<label for="{$actionid}provider_key">{$mod->Lang('provider_key')|escape:'html'}</label>
<input id="{$actionid}provider_key" type="text" name="{$actionid}provider_key" value="">
</p>
<p>
<label for="{$actionid}client_id">{$mod->Lang('client_id')|escape:'html'}</label>
<input id="{$actionid}client_id" type="text" name="{$actionid}client_id" value="">
</p>
<p>
<label for="{$actionid}client_secret">{$mod->Lang('client_secret')|escape:'html'}</label>
<input id="{$actionid}client_secret" type="password" name="{$actionid}client_secret" value="" autocomplete="new-password">
<span class="page_help">{$mod->Lang('provider_secret_blank_keep')|escape:'html'}</span>
<p id="mas-ah-provider-secret-hint" class="page_help" style="display:none;">{$mod->Lang('provider_secret_configured')|escape:'html'}</p>
</p>
<p>
<label for="{$actionid}authorize_url">{$mod->Lang('provider_authorize_url')|escape:'html'}</label>
<input id="{$actionid}authorize_url" type="text" name="{$actionid}authorize_url" value="">
</p>
<p>
<label for="{$actionid}token_url">{$mod->Lang('provider_token_url')|escape:'html'}</label>
<input id="{$actionid}token_url" type="text" name="{$actionid}token_url" value="">
</p>
<p>
<label for="{$actionid}userinfo_url">{$mod->Lang('provider_userinfo_url')|escape:'html'}</label>
<input id="{$actionid}userinfo_url" type="text" name="{$actionid}userinfo_url" value="">
</p>
<p>
<label for="{$actionid}scope">{$mod->Lang('provider_oauth_scope')|escape:'html'}</label>
<input id="{$actionid}scope" type="text" name="{$actionid}scope" value="openid profile email">
</p>
<p>
<label for="{$actionid}token_auth">{$mod->Lang('provider_token_auth')|escape:'html'}</label>
<select id="{$actionid}token_auth" name="{$actionid}token_auth">
<option value="body">{$mod->Lang('provider_token_auth_body')|escape:'html'}</option>
<option value="basic">{$mod->Lang('provider_token_auth_basic')|escape:'html'}</option>
</select>
</p>
<p>
<label for="{$actionid}idp_sso_url">{$mod->Lang('provider_idp_sso_url')|escape:'html'}</label>
<input id="{$actionid}idp_sso_url" type="text" name="{$actionid}idp_sso_url" value="">
</p>
<p>
<label><input id="mas-ah-provider-enabled" type="checkbox" name="{$actionid}enabled" value="1" checked="checked"> {$mod->Lang('provider_enabled')|escape:'html'}</label>
</p>
<p>
<button type="submit">{$mod->Lang('submit')|escape:'html'}</button>
<button type="button" class="mas-ah-provider-cancel">{$mod->Lang('cancel')|escape:'html'}</button>
</p>
{$formend}
</dialog>
<div style="display:none;" aria-hidden="true">
{$delete_form_start}
<input type="hidden" name="{$actionid}delete_provider" value="">
<input type="hidden" class="mas-ah-confirm-flag" name="{$actionid}confirm" value="">
{$delete_form_end}
</div>
<script type="text/javascript">
{literal}
(function () {
  var dataEl = document.getElementById('mas-ah-provider-data');
  var dialog = document.getElementById('mas-ah-provider-dialog');
  if (!dataEl || !dialog) {
    return;
  }
  var rows = [];
  try {
    rows = JSON.parse(dataEl.textContent || '[]');
  } catch (e) {
    rows = [];
  }
  if (!rows || !rows.length) {
    rows = [];
  }
  function byId(id) {
    var want = String(id);
    var i;
    for (i = 0; i < rows.length; i++) {
      if (String(rows[i].id) === want) {
        return rows[i];
      }
    }
    return null;
  }
  function setVal(fieldId, value) {
    var el = document.getElementById(fieldId);
    if (!el) {
      return;
    }
    el.value = value == null ? '' : String(value);
  }
  function fill(row) {
    var prefix = dialog.getAttribute('data-actionid') || '';
    var cfg = row && row.config ? row.config : {};
    setVal('mas-ah-provider-id', row ? row.id : '');
    setVal(prefix + 'name', row ? row.name : '');
    setVal(prefix + 'driver', row ? row.driver : (document.getElementById(prefix + 'driver') ? document.getElementById(prefix + 'driver').options[0].value : ''));
    setVal(prefix + 'preset', cfg.preset || 'custom');
    setVal(prefix + 'login_scope', cfg.login_scope || 'both');
    setVal(prefix + 'provider_key', cfg.provider_key || '');
    setVal(prefix + 'client_id', cfg.client_id || '');
    setVal(prefix + 'client_secret', '');
    var secretHint = document.getElementById('mas-ah-provider-secret-hint');
    if (secretHint) {
      secretHint.style.display = row && row.has_client_secret ? '' : 'none';
    }
    setVal(prefix + 'authorize_url', cfg.authorize_url || '');
    setVal(prefix + 'token_url', cfg.token_url || '');
    setVal(prefix + 'userinfo_url', cfg.userinfo_url || '');
    setVal(prefix + 'scope', cfg.scope || 'openid profile email');
    setVal(prefix + 'token_auth', cfg.token_auth || 'body');
    setVal(prefix + 'idp_sso_url', cfg.idp_sso_url || '');
    var en = document.getElementById('mas-ah-provider-enabled');
    if (en) {
      en.checked = !row || String(row.enabled) === '1';
    }
    var title = document.getElementById('mas-ah-provider-title');
    if (title) {
      title.textContent = row ? (dialog.getAttribute('data-title-edit') + ' #' + row.id) : (dialog.getAttribute('data-title-add') || 'Add provider');
    }
  }
  function openDialog(id) {
    fill(id ? byId(id) : null);
    if (dialog.parentNode !== document.body) {
      document.body.appendChild(dialog);
    }
    if (typeof dialog.showModal === 'function') {
      if (!dialog.open) {
        dialog.showModal();
      }
    } else {
      dialog.setAttribute('open', 'open');
    }
  }
  function closeDialog() {
    if (typeof dialog.close === 'function' && dialog.open) {
      dialog.close();
    } else {
      dialog.removeAttribute('open');
    }
  }
  document.addEventListener('click', function (ev) {
    var t = ev.target;
    if (!t || !t.closest) {
      return;
    }
    var edit = t.closest('.mas-ah-edit-provider');
    if (edit) {
      ev.preventDefault();
      ev.stopPropagation();
      openDialog(edit.getAttribute('data-provider-id'));
      return;
    }
    var add = t.closest('.mas-ah-add-provider');
    if (add) {
      ev.preventDefault();
      ev.stopPropagation();
      openDialog('');
      return;
    }
    if (t.closest('.mas-ah-provider-cancel')) {
      ev.preventDefault();
      ev.stopPropagation();
      closeDialog();
    }
  }, true);
  var openId = dialog.getAttribute('data-open-id') || '';
  if (openId && openId !== '0') {
    openDialog(openId);
  }
})();
{/literal}
</script>
