<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 2.15.0: Adds module inspection and safe configuration-only tools
 * (dwc_list_modules, dwc_get_module_info, dwc_get_module_config,
 * dwc_update_module_config). No schema or settings migration.
 */
function upgrade_module_2_15_0($module): bool
{
    return true;
}
