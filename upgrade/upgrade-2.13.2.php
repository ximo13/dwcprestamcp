<?php
/**
 * DWC PrestaShop MCP - upgrade to 2.13.2: refresh the root .htaccess OAuth rules for the new issuer (oauth.php)
 *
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
function upgrade_module_2_13_2($module): bool
{
    Dwcprestamcp::updateRootHtaccess(true);

    return true;
}
