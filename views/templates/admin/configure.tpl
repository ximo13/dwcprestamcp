{*
 * DWC PrestaShop MCP - configuration screen.
 * @license MIT
 *}
<div class="panel">
    <h3><i class="icon icon-plug"></i> {l s='DWC PrestaShop MCP' d='Modules.Dwcprestamcp.Admin'}</h3>

    <ul class="nav nav-tabs" id="dwcTabs">
        <li class="active">
            <a href="#dwc-config" data-toggle="tab">
                <i class="icon icon-cogs"></i> {l s='Configuration' d='Modules.Dwcprestamcp.Admin'}
            </a>
        </li>
        <li>
            <a href="#dwc-manual" data-toggle="tab">
                <i class="icon icon-book"></i> {l s='Manual' d='Modules.Dwcprestamcp.Admin'}
            </a>
        </li>
    </ul>

    <div class="tab-content" style="padding-top: 20px;">
        <div class="tab-pane active" id="dwc-config">
            <p>{l s='This module runs its own MCP server. Point your AI client (Claude, ChatGPT, Gemini, MCP Inspector) at the endpoint below using the Bearer token.' d='Modules.Dwcprestamcp.Admin'}</p>

            <div class="form-group">
                <label>{l s='MCP endpoint URL' d='Modules.Dwcprestamcp.Admin'}</label>
                <div class="input-group"><input type="text" class="form-control" readonly onclick="this.select()" value="{$dwc_endpoint|escape:'html':'UTF-8'}"><span class="input-group-btn"><button type="button" class="btn btn-default dwc-copy"><i class="icon icon-copy"></i> {l s='Copy' d='Modules.Dwcprestamcp.Admin'}</button></span></div>
            </div>

            <div class="form-group">
                <label>{l s='Access token (Bearer)' d='Modules.Dwcprestamcp.Admin'}</label>
                <div class="input-group"><input type="text" class="form-control" readonly onclick="this.select()" value="{$dwc_token|escape:'html':'UTF-8'}"><span class="input-group-btn"><button type="button" class="btn btn-default dwc-copy"><i class="icon icon-copy"></i> {l s='Copy' d='Modules.Dwcprestamcp.Admin'}</button></span></div>
                <p class="help-block">{l s='Keep this secret. Anyone with this token can call your store tools.' d='Modules.Dwcprestamcp.Admin'}</p>
            </div>

            <div class="form-group">
                <label>{l s='Client configuration (example)' d='Modules.Dwcprestamcp.Admin'}</label>
                <textarea class="form-control" rows="9" readonly onclick="this.select()">{$dwc_client_snippet|escape:'html':'UTF-8'}</textarea>
                <button type="button" class="btn btn-default dwc-copy" style="margin-top: 6px;"><i class="icon icon-copy"></i> {l s='Copy' d='Modules.Dwcprestamcp.Admin'}</button>
            </div>

            <hr>
            <h4>{l s='Connect with OAuth (Claude.ai, ChatGPT…)' d='Modules.Dwcprestamcp.Admin'}</h4>
            <p>{l s='In your AI client, add a connector with the endpoint URL above and choose OAuth authentication. A page of your store will open: paste the access token there to allow the connection.' d='Modules.Dwcprestamcp.Admin'}</p>
            {if $dwc_oauth_clients}
                <table class="table">
                    <thead><tr>
                        <th>{l s='Connected application' d='Modules.Dwcprestamcp.Admin'}</th>
                        <th>{l s='Last authorization' d='Modules.Dwcprestamcp.Admin'}</th>
                        <th></th>
                    </tr></thead>
                    <tbody>
                    {foreach $dwc_oauth_clients as $client}
                        <tr>
                            <td>{$client.client_name|escape:'html':'UTF-8'}</td>
                            <td>{$client.last_token|escape:'html':'UTF-8'}</td>
                            <td class="text-right">
                                <form method="post" action="{$dwc_regenerate_action|escape:'html':'UTF-8'}" onsubmit="return confirm('{l s='Revoke access for this application?' d='Modules.Dwcprestamcp.Admin' js=1}');">
                                    <input type="hidden" name="dwc_client_id" value="{$client.client_id|escape:'html':'UTF-8'}">
                                    <button type="submit" name="submitDwcRevokeOAuth" class="btn btn-default btn-sm"><i class="icon icon-ban"></i> {l s='Revoke' d='Modules.Dwcprestamcp.Admin'}</button>
                                </form>
                            </td>
                        </tr>
                    {/foreach}
                    </tbody>
                </table>
            {else}
                <p class="help-block">{l s='No application is connected with OAuth.' d='Modules.Dwcprestamcp.Admin'}</p>
            {/if}

            <hr>
            <h4>{l s='Clients without custom headers (ChatGPT)' d='Modules.Dwcprestamcp.Admin'}</h4>
            <p>{l s='Alternative to OAuth for clients that cannot send the Authorization header. Enable this to also accept the token in the URL, then use the URL below with "No authentication".' d='Modules.Dwcprestamcp.Admin'}</p>
            <div class="alert alert-warning">{l s='The token will be part of the URL and may end up in server logs. Keep it disabled if you do not need it, and regenerate the token if the URL is ever exposed.' d='Modules.Dwcprestamcp.Admin'}</div>
            <form method="post" action="{$dwc_regenerate_action|escape:'html':'UTF-8'}" class="form-inline" style="margin-bottom: 15px;">
                <input type="hidden" name="dwc_url_token" value="{if $dwc_url_token_enabled}0{else}1{/if}">
                <button type="submit" name="submitDwcUrlToken" class="btn {if $dwc_url_token_enabled}btn-default{else}btn-primary{/if}">
                    {if $dwc_url_token_enabled}{l s='Disable token in URL' d='Modules.Dwcprestamcp.Admin'}{else}{l s='Enable token in URL' d='Modules.Dwcprestamcp.Admin'}{/if}
                </button>
                <span class="label {if $dwc_url_token_enabled}label-success{else}label-default{/if}" style="margin-left: 10px;">
                    {if $dwc_url_token_enabled}{l s='Enabled' d='Modules.Dwcprestamcp.Admin'}{else}{l s='Disabled' d='Modules.Dwcprestamcp.Admin'}{/if}
                </span>
            </form>
            {if $dwc_url_token_enabled}
                <div class="form-group">
                    <label>{l s='MCP endpoint URL with token (for ChatGPT)' d='Modules.Dwcprestamcp.Admin'}</label>
                    <div class="input-group"><input type="text" class="form-control" readonly onclick="this.select()" value="{$dwc_endpoint_with_key|escape:'html':'UTF-8'}"><span class="input-group-btn"><button type="button" class="btn btn-default dwc-copy"><i class="icon icon-copy"></i> {l s='Copy' d='Modules.Dwcprestamcp.Admin'}</button></span></div>
                </div>
            {/if}
            <hr>

            <form method="post" action="{$dwc_regenerate_action|escape:'html':'UTF-8'}" onsubmit="return confirm('{l s='Regenerate the token? The old token will stop working immediately.' d='Modules.Dwcprestamcp.Admin' js=1}');">
                <button type="submit" name="submitDwcRegenerateToken" class="btn btn-warning">
                    <i class="icon icon-refresh"></i> {l s='Regenerate token' d='Modules.Dwcprestamcp.Admin'}
                </button>
            </form>
        </div>

        <div class="tab-pane" id="dwc-manual">
            {include file="./manual.tpl"}
        </div>
    </div>
</div>

<script>
document.addEventListener('click', function (ev) {
    var btn = ev.target.closest ? ev.target.closest('.dwc-copy') : null;
    if (!btn) {
        return;
    }
    var group = btn.closest('.form-group');
    var field = group ? group.querySelector('input, textarea') : null;
    if (!field) {
        return;
    }
    var label = btn.innerHTML;
    var done = function () {
        btn.innerHTML = '<i class="icon icon-check"></i> {l s='Copied' d='Modules.Dwcprestamcp.Admin' js=1}';
        btn.classList.add('btn-success');
        setTimeout(function () {
            btn.innerHTML = label;
            btn.classList.remove('btn-success');
        }, 2000);
    };
    var fallback = function () {
        field.focus();
        field.select();
        try {
            if (document.execCommand('copy')) {
                done();
            }
        } catch (e) {}
    };
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(field.value).then(done, fallback);
    } else {
        fallback();
    }
});
</script>
