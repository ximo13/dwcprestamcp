<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 2.16.0: Adds 6 permission switches for private read-only queries and write
 * tools (disabled by default for least privilege) plus security hardening.
 */
function upgrade_module_2_16_0($module): bool
{
    $autoload = dirname(__DIR__) . '/vendor/autoload.php';
    if (is_file($autoload)) {
        require_once $autoload;
    }

    if (class_exists(\DWC\PrestaMcp\Security\ToolPermissions::class)) {
        return \DWC\PrestaMcp\Security\ToolPermissions::installDefaults();
    }

    $ok = true;
    foreach ([
        'DWCPRESTAMCP_PRIV_CUSTOMERS',
        'DWCPRESTAMCP_PRIV_SALES',
        'DWCPRESTAMCP_PRIV_SYSTEM',
        'DWCPRESTAMCP_WRITE_CONTENT',
        'DWCPRESTAMCP_WRITE_CATALOG',
        'DWCPRESTAMCP_WRITE_MODULES',
    ] as $key) {
        $existing = Configuration::get($key);
        if ($existing === false || $existing === null || $existing === '') {
            $ok = Configuration::updateValue($key, 0) && $ok;
        }
    }

    return $ok;
}
