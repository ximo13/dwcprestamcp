<?php
/**
 * DWC PrestaShop MCP - upgrade to 2.13.0: longer OAuth client ids, needed for
 * Client ID Metadata Documents (the client id is a URL).
 *
 * @author  DWC
 * @license MIT
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * @param Dwcprestamcp $module
 */
function upgrade_module_2_13_0($module): bool
{
    return DWC\PrestaMcp\OAuth\OAuthStore::widenClientId();
}
