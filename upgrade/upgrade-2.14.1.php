<?php
/**
 * DWC PrestaShop MCP - upgrade to 2.14.1: keep the root .htaccess OAuth rules
 * in place when PrestaShop regenerates the file, and rewrite them now.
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
function upgrade_module_2_14_1($module): bool
{
    $module->registerHook('actionHtaccessCreate');
    Dwcprestamcp::updateRootHtaccess(true);

    return true;
}
