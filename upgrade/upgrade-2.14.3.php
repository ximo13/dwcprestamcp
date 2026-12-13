<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

/** Adds the read-only SEO and GeoIP tools; no schema or settings migration. */
function upgrade_module_2_14_3($module): bool
{
    return true;
}
