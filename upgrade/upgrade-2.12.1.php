<?php
/**
 * DWC PrestaShop MCP - upgrade to 2.12.1: move the OAuth discovery rewrite
 * from the module .htaccess (rejected by some hosts with a 500) to the root one.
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
function upgrade_module_2_12_1($module): bool
{
    Dwcprestamcp::updateRootHtaccess(true);

    return true;
}
