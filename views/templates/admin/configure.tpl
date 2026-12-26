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
            <a href="#dwc-permissions" data-toggle="tab">
                <i class="icon icon-shield"></i> {l s='Permissions & Privacy' d='Modules.Dwcprestamcp.Admin'}
                <span class="badge">{$dwc_active_tool_count|intval}</span>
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

            <div class="alert alert-info">
                <strong>{l s='Active MCP tools:' d='Modules.Dwcprestamcp.Admin'} {$dwc_active_tool_count|intval}</strong>
                — {l s='By default, only public/catalog read-only tools are exposed. Use the "Permissions & Privacy" tab to enable private queries (customers, orders/revenue, modules) or modification tools.' d='Modules.Dwcprestamcp.Admin'}
            </div>

            <div class="form-group">
                <label>{l s='MCP endpoint URL' d='Modules.Dwcprestamcp.Admin'}</label>
                <div class="input-group"><input type="text" class="form-control" readonly onclick="this.select()" value="{$dwc_endpoint|escape:'html':'UTF-8'}"><span class="input-group-btn"><button type="button" class="btn btn-default dwc-copy"><i class="icon icon-copy"></i> {l s='Copy' d='Modules.Dwcprestamcp.Admin'}</button></span></div>
            </div>

            <div class="form-group">
                <label>{l s='Access token (Bearer)' d='Modules.Dwcprestamcp.Admin'}</label>
                <div class="input-group"><input type="text" class="form-control" readonly onclick="this.select()" value="{$dwc_token|escape:'html':'UTF-8'}"><span class="input-group-btn"><button type="button" class="btn btn-default dwc-copy"><i class="icon icon-copy"></i> {l s='Copy' d='Modules.Dwcprestamcp.Admin'}</button></span></div>
                <p class="help-block">{l s='Keep this secret. Anyone with this token can call your enabled store tools.' d='Modules.Dwcprestamcp.Admin'}</p>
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
                {if $dwc_oauth_clients}
                    <div class="checkbox" style="margin-bottom: 10px;">
                        <label>
                            <input type="checkbox" name="dwc_revoke_all_oauth" value="1" checked="checked">
                            {l s='Also revoke all active OAuth connections' d='Modules.Dwcprestamcp.Admin'}
                        </label>
                    </div>
                {/if}
                <button type="submit" name="submitDwcRegenerateToken" class="btn btn-warning">
                    <i class="icon icon-refresh"></i> {l s='Regenerate token' d='Modules.Dwcprestamcp.Admin'}
                </button>
            </form>
        </div>

        <div class="tab-pane" id="dwc-permissions">
            <form method="post" action="{$dwc_regenerate_action|escape:'html':'UTF-8'}#dwc-permissions" class="form-horizontal">
                <div class="alert alert-info">
                    <i class="icon icon-info-circle"></i>
                    {l s='Base catalog read-only tools (%d tools: product search, stock, categories, brands, attributes, features, SEO audit) are always active while the module is enabled. Disabled switches completely hide and block their tools from AI clients.' sprintf=[$dwc_base_tool_count] d='Modules.Dwcprestamcp.Admin'}
                </div>

                <h4><i class="icon icon-eye"></i> {l s='Private Read-Only Queries' d='Modules.Dwcprestamcp.Admin'}</h4>
                <p class="help-block">{l s='Control whether connected AI agents can query personal customer data, commercial revenue/costs, or internal system reports.' d='Modules.Dwcprestamcp.Admin'}</p>

                <div class="form-group">
                    <label class="control-label col-lg-4">{l s='Customers & personal data (GDPR)' d='Modules.Dwcprestamcp.Admin'}</label>
                    <div class="col-lg-8">
                        <span class="switch prestashop-switch fixed-width-lg">
                            <input type="radio" name="DWCPRESTAMCP_PRIV_CUSTOMERS" id="DWCPRESTAMCP_PRIV_CUSTOMERS_on" value="1" {if !empty($dwc_permissions.DWCPRESTAMCP_PRIV_CUSTOMERS)}checked="checked"{/if}>
                            <label for="DWCPRESTAMCP_PRIV_CUSTOMERS_on">{l s='Yes' d='Admin.Global'}</label>
                            <input type="radio" name="DWCPRESTAMCP_PRIV_CUSTOMERS" id="DWCPRESTAMCP_PRIV_CUSTOMERS_off" value="0" {if empty($dwc_permissions.DWCPRESTAMCP_PRIV_CUSTOMERS)}checked="checked"{/if}>
                            <label for="DWCPRESTAMCP_PRIV_CUSTOMERS_off">{l s='No' d='Admin.Global'}</label>
                            <a class="slide-button btn"></a>
                        </span>
                        <p class="help-block">
                            {l s='Allows querying registered customers (names, emails, newsletter status) and abandoned carts.' d='Modules.Dwcprestamcp.Admin'}
                            <br><code>dwc_get_customers</code>, <code>dwc_get_abandoned_carts</code>
                        </p>
                    </div>
                </div>

                <div class="form-group">
                    <label class="control-label col-lg-4">{l s='Orders, revenue & wholesale costs' d='Modules.Dwcprestamcp.Admin'}</label>
                    <div class="col-lg-8">
                        <span class="switch prestashop-switch fixed-width-lg">
                            <input type="radio" name="DWCPRESTAMCP_PRIV_SALES" id="DWCPRESTAMCP_PRIV_SALES_on" value="1" {if !empty($dwc_permissions.DWCPRESTAMCP_PRIV_SALES)}checked="checked"{/if}>
                            <label for="DWCPRESTAMCP_PRIV_SALES_on">{l s='Yes' d='Admin.Global'}</label>
                            <input type="radio" name="DWCPRESTAMCP_PRIV_SALES" id="DWCPRESTAMCP_PRIV_SALES_off" value="0" {if empty($dwc_permissions.DWCPRESTAMCP_PRIV_SALES)}checked="checked"{/if}>
                            <label for="DWCPRESTAMCP_PRIV_SALES_off">{l s='No' d='Admin.Global'}</label>
                            <a class="slide-button btn"></a>
                        </span>
                        <p class="help-block">
                            {l s='Allows reading recent orders, sales revenue by date range, top-selling revenue, plus product wholesale cost and supplier in product details.' d='Modules.Dwcprestamcp.Admin'}
                            <br><code>dwc_get_orders_by_status</code>, <code>dwc_get_sales_by_date_range</code>, <code>dwc_get_top_selling_products</code>
                        </p>
                    </div>
                </div>

                <div class="form-group">
                    <label class="control-label col-lg-4">{l s='System, modules & internal reports (SEO / GeoIP)' d='Modules.Dwcprestamcp.Admin'}</label>
                    <div class="col-lg-8">
                        <span class="switch prestashop-switch fixed-width-lg">
                            <input type="radio" name="DWCPRESTAMCP_PRIV_SYSTEM" id="DWCPRESTAMCP_PRIV_SYSTEM_on" value="1" {if !empty($dwc_permissions.DWCPRESTAMCP_PRIV_SYSTEM)}checked="checked"{/if}>
                            <label for="DWCPRESTAMCP_PRIV_SYSTEM_on">{l s='Yes' d='Admin.Global'}</label>
                            <input type="radio" name="DWCPRESTAMCP_PRIV_SYSTEM" id="DWCPRESTAMCP_PRIV_SYSTEM_off" value="0" {if empty($dwc_permissions.DWCPRESTAMCP_PRIV_SYSTEM)}checked="checked"{/if}>
                            <label for="DWCPRESTAMCP_PRIV_SYSTEM_off">{l s='No' d='Admin.Global'}</label>
                            <a class="slide-button btn"></a>
                        </span>
                        <p class="help-block">
                            {l s='Allows listing installed modules, hooks, non-sensitive module settings, exact PHP/PrestaShop versions, and DWC SEO / GeoIP Security reports.' d='Modules.Dwcprestamcp.Admin'}
                            <br><code>dwc_list_modules</code>, <code>dwc_get_module_info</code>, <code>dwc_get_module_config</code>, <code>dwc_get_seo_report</code>, <code>dwc_get_geoip_security_report</code>
                        </p>
                    </div>
                </div>

                <hr>
                <h4><i class="icon icon-pencil"></i> {l s='Modification Tools (Live Store Write Access)' d='Modules.Dwcprestamcp.Admin'}</h4>
                <div class="alert alert-warning">
                    {l s='Enabling write switches lets authenticated AI clients modify live store data. Keep disabled any group you do not actively need.' d='Modules.Dwcprestamcp.Admin'}
                </div>

                <div class="form-group">
                    <label class="control-label col-lg-4">{l s='Catalog content, SEO & taxonomy' d='Modules.Dwcprestamcp.Admin'}</label>
                    <div class="col-lg-8">
                        <span class="switch prestashop-switch fixed-width-lg">
                            <input type="radio" name="DWCPRESTAMCP_WRITE_CONTENT" id="DWCPRESTAMCP_WRITE_CONTENT_on" value="1" {if !empty($dwc_permissions.DWCPRESTAMCP_WRITE_CONTENT)}checked="checked"{/if}>
                            <label for="DWCPRESTAMCP_WRITE_CONTENT_on">{l s='Yes' d='Admin.Global'}</label>
                            <input type="radio" name="DWCPRESTAMCP_WRITE_CONTENT" id="DWCPRESTAMCP_WRITE_CONTENT_off" value="0" {if empty($dwc_permissions.DWCPRESTAMCP_WRITE_CONTENT)}checked="checked"{/if}>
                            <label for="DWCPRESTAMCP_WRITE_CONTENT_off">{l s='No' d='Admin.Global'}</label>
                            <a class="slide-button btn"></a>
                        </span>
                        <p class="help-block">
                            {l s='Allows updating product descriptions (HTML sanitized), SEO meta titles/descriptions, image alt texts/cover, tags, brand, categories and features.' d='Modules.Dwcprestamcp.Admin'}
                            <br><code>dwc_update_product_description</code>, <code>dwc_update_product_meta</code>, <code>dwc_update_product_images</code>, <code>dwc_update_product_tags</code>, <code>dwc_update_product_categories</code>, <code>dwc_set_product_brand</code>, <code>dwc_update_product_features</code>
                        </p>
                    </div>
                </div>

                <div class="form-group">
                    <label class="control-label col-lg-4">{l s='Prices, stock, combinations, discounts & bulk edits' d='Modules.Dwcprestamcp.Admin'}</label>
                    <div class="col-lg-8">
                        <span class="switch prestashop-switch fixed-width-lg">
                            <input type="radio" name="DWCPRESTAMCP_WRITE_CATALOG" id="DWCPRESTAMCP_WRITE_CATALOG_on" value="1" {if !empty($dwc_permissions.DWCPRESTAMCP_WRITE_CATALOG)}checked="checked"{/if}>
                            <label for="DWCPRESTAMCP_WRITE_CATALOG_on">{l s='Yes' d='Admin.Global'}</label>
                            <input type="radio" name="DWCPRESTAMCP_WRITE_CATALOG" id="DWCPRESTAMCP_WRITE_CATALOG_off" value="0" {if empty($dwc_permissions.DWCPRESTAMCP_WRITE_CATALOG)}checked="checked"{/if}>
                            <label for="DWCPRESTAMCP_WRITE_CATALOG_off">{l s='No' d='Admin.Global'}</label>
                            <a class="slide-button btn"></a>
                        </span>
                        <p class="help-block">
                            {l s='Allows updating product prices, stock, active state, combinations, discounts (specific prices), and two-step bulk price/status changes.' d='Modules.Dwcprestamcp.Admin'}
                            <br><code>dwc_update_product</code>, <code>dwc_create_combination</code>, <code>dwc_update_combination</code>, <code>dwc_update_combination_stock</code>, <code>dwc_create_product_discount</code>, <code>dwc_update_product_discount</code>, <code>dwc_delete_product_discount</code>, <code>dwc_bulk_update_prices</code>, <code>dwc_bulk_set_products_active</code>
                        </p>
                    </div>
                </div>

                <div class="form-group">
                    <label class="control-label col-lg-4">{l s='Installed module settings' d='Modules.Dwcprestamcp.Admin'}</label>
                    <div class="col-lg-8">
                        <span class="switch prestashop-switch fixed-width-lg">
                            <input type="radio" name="DWCPRESTAMCP_WRITE_MODULES" id="DWCPRESTAMCP_WRITE_MODULES_on" value="1" {if !empty($dwc_permissions.DWCPRESTAMCP_WRITE_MODULES)}checked="checked"{/if}>
                            <label for="DWCPRESTAMCP_WRITE_MODULES_on">{l s='Yes' d='Admin.Global'}</label>
                            <input type="radio" name="DWCPRESTAMCP_WRITE_MODULES" id="DWCPRESTAMCP_WRITE_MODULES_off" value="0" {if empty($dwc_permissions.DWCPRESTAMCP_WRITE_MODULES)}checked="checked"{/if}>
                            <label for="DWCPRESTAMCP_WRITE_MODULES_off">{l s='No' d='Admin.Global'}</label>
                            <a class="slide-button btn"></a>
                        </span>
                        <p class="help-block">
                            {l s='Allows updating non-sensitive ps_configuration keys belonging strictly to the target module (two-step preview; payment gateways, secrets and core settings are blocked).' d='Modules.Dwcprestamcp.Admin'}
                            <br><code>dwc_update_module_config</code>
                        </p>
                    </div>
                </div>

                <div class="panel-footer">
                    <button type="submit" name="submitDwcPermissions" class="btn btn-default pull-right">
                        <i class="process-icon-save"></i> {l s='Save permissions' d='Modules.Dwcprestamcp.Admin'}
                    </button>
                </div>
            </form>
        </div>

        <div class="tab-pane" id="dwc-manual">
            {include file="./manual.tpl"}
        </div>
    </div>
</div>

<script>
if (window.location.hash === '#dwc-permissions' || window.location.hash === '#dwc-manual') {
    var tabLink = document.querySelector('#dwcTabs a[href="' + window.location.hash + '"]');
    if (tabLink && window.jQuery) {
        window.jQuery(tabLink).tab('show');
    }
}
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
