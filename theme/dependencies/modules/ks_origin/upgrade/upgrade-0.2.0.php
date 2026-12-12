<?php
/**
 * Upgrade to 0.2.0: registers actionFrontControllerInitBefore, on which the module checks the
 * ratings of Product Comments review posts (KsOriginProductReviews).
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_0_2_0($module)
{
    return $module->registerHook('actionFrontControllerInitBefore');
}
