<?php
/**
 * Add the wishlist visibility settings to existing shops without replacing saved choices.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_0_7_0($module)
{
    KsOriginWishlistSettings::installDefaults();

    return Configuration::hasKey('KS_ORIGIN_WISHLIST_HEADER')
        && $module->registerHook('displayOverrideTemplate');
}
