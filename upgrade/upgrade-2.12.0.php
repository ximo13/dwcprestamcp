<?php
/**
 * DWC PrestaShop MCP - upgrade to 2.12.0: OAuth tables and discovery rules.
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
function upgrade_module_2_12_0($module): bool
{
    if (!class_exists(DWC\PrestaMcp\OAuth\OAuthStore::class)) {
        return false;
    }
    Dwcprestamcp::updateRootHtaccess(true);

    return DWC\PrestaMcp\OAuth\OAuthStore::install();
}
