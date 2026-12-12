<?php
/**
 * Add the search drawer settings to existing shops without replacing saved choices.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_0_6_0($module)
{
    KsOriginSearchSettings::installDefaults();

    return Configuration::hasKey('KS_ORIGIN_SEARCH_ENABLED');
}
