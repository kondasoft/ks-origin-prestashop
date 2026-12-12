<?php
/**
 * Enable Quick View on existing shops, keeping any saved product card settings.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_0_5_0($module)
{
    KsOriginProductCardSettings::installDefaults();

    return Configuration::hasKey('KS_ORIGIN_PRODUCT_CARD_QUICK_VIEW');
}
