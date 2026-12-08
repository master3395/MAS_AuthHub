<style type="text/css">
textarea.mas-ah-redirect-uris {
  display: block;
  width: 100% !important;
  max-width: 42rem;
  min-width: 16rem;
  height: auto !important;
  min-height: 6.5em;
  max-height: 10em;
  box-sizing: border-box;
  resize: vertical;
}
</style>
<h3>{$mod->Lang('tab_oauth_clients')|escape:'html'}</h3>
<p>OIDC discovery: <code>{$discovery_url|escape:'html'}</code></p>
<table class="pagetable"><thead><tr><th>ID</th><th>{$mod->Lang('client_id')|escape:'html'}</th><th>Name</th></tr></thead>
<tbody>{foreach from=$clients item=c}<tr><td>{$c.id}</td><td>{$c.client_id|escape:'html'}</td><td>{$c.name|escape:'html'}</td></tr>{foreachelse}<tr><td colspan="3">{$mod->Lang('oauth_clients_empty')|escape:'html'}</td></tr>{/foreach}</tbody></table>
<h4>{$mod->Lang('oauth_client_add')|escape:'html'}</h4>
{$formstart}
<p><label for="{$actionid}oauth_client_name">Name</label> {$oauth_client_name}</p>
<p><label for="{$actionid}oauth_client_id">{$mod->Lang('client_id')|escape:'html'}</label> {$oauth_client_id}</p>
<p><label for="{$actionid}oauth_client_secret">Secret</label> {$oauth_client_secret}</p>
<p>
<label for="{$actionid}redirect_uris">{$mod->Lang('redirect_uris')|escape:'html'}</label>
<textarea class="mas-ah-redirect-uris" id="{$actionid}redirect_uris" name="{$actionid}redirect_uris" rows="4" cols="60" placeholder="{$mod->Lang('redirect_uris_placeholder')|escape:'html'}"></textarea>
</p>
<p><label for="{$actionid}oauth_scopes">Scopes</label> {$oauth_scopes}</p>
<p>{$submit_client}</p>
{$formend}
