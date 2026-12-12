<?php
/**
 * Reads the Cross-selling module's recommendations for the cart carousel. The module caches
 * the same markup for a product page and a cart containing only that product, so the cart
 * reads the widget data and renders its own layout.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

class KsOriginCartCrossSelling
{
    public const WIDGET_HOOK = 'ksOriginCartCrossSelling';

    public static function getVariables(Context $context): array
    {
        $hook = 'displayShoppingCartFooter';
        foreach (Hook::getHookModuleExecList($hook) ?: [] as $registration) {
            if ($registration['module'] !== 'ps_crossselling') {
                continue;
            }

            $exceptions = Module::getExceptionsStatic($registration['id_module'], $registration['id_hook']);
            if (in_array('cart', $exceptions, true)) {
                break;
            }

            $module = Module::getInstanceByName('ps_crossselling');
            if ($module instanceof WidgetInterface) {
                $variables = $module->getWidgetVariables($hook, ['cart' => $context->cart]);

                return ['cart_crossselling_products' => $variables['products'] ?? []];
            }
        }

        return ['cart_crossselling_products' => []];
    }
}
