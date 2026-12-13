<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 2.14.4: security and bugfix release (combination stock double-counting fix,
 * multistore shop isolation, ONLY_FULL_GROUP_BY fix, OAuth SSRF IPv4 pinning
 * and orphan client cleanup). No schema or settings migration.
 */
function upgrade_module_2_14_4($module): bool
{
    return true;
}
