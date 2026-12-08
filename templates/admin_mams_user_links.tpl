<div class="mas-ah-admin-connected" style="margin:18px 0;padding:12px;border:1px solid #ccc;border-radius:4px;background:#fafafa;">
  <h3 style="margin-top:0;">{$mod->Lang('connected_accounts')|escape:'html'}</h3>
  <p class="help">{$mod->Lang('connected_accounts_help')|escape:'html'} {$mas_ah_hub_links_url}</p>

  {if isset($mas_ah_admin_links) && $mas_ah_admin_links|@count > 0}
  <table class="pagetable">
    <thead>
      <tr>
        <th>{$mod->Lang('user_links_col_provider')|escape:'html'}</th>
        <th>{$mod->Lang('user_links_col_external')|escape:'html'}</th>
        <th>{$mod->Lang('user_links_col_email')|escape:'html'}</th>
        <th>{$mod->Lang('reassign_heading')|escape:'html'}</th>
      </tr>
    </thead>
    <tbody>
    {foreach from=$mas_ah_admin_links item=row}
      <tr class="{cycle values='row1,row2'}">
        <td>{$row.provider_name|default:''|escape:'html'}</td>
        <td><code>{$row.external_sub|escape:'html'}</code></td>
        <td>{$row.email|default:''|escape:'html'}</td>
        <td>
          {$row.reassign_form}
            <label>{$mod->Lang('reassign_target_label')|escape:'html'}</label>
            <input type="text" name="{$id}target_mams" value="" size="24" maxlength="128"
                   placeholder="{$mod->Lang('reassign_target_ph')|escape:'html'}" required/>
            <label style="display:inline-block;margin-left:8px;">
              <input type="checkbox" name="{$id}confirm_reassign" value="1"/>
              {$mod->Lang('reassign_confirm_label')|escape:'html'}
            </label>
            <input type="submit" value="{$mod->Lang('reassign_submit')|escape:'html'}"
                   onclick="return confirm('{$mod->Lang('reassign_confirm_js')|escape:'javascript'}');"/>
          {$form_end}
        </td>
      </tr>
    {/foreach}
    </tbody>
  </table>
  {else}
  <p>{$mod->Lang('connected_accounts_none')|escape:'html'}</p>
  {/if}
</div>
