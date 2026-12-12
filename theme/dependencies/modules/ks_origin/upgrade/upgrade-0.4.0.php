<?php
/**
 * Add the product listing settings (product count, filters, and sort shown) to existing shops.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_0_4_0($module)
{
    KsOriginProductListingSettings::installDefaults();

    return Configuration::hasKey('KS_ORIGIN_LISTING_SHOW_SORT');
}
