<?php
/**
 * Fills two gaps of the Product Comments module (productcomments) for the storefront:
 * - checkPost() refuses a review whose ratings aren't whole numbers from 1 to 5, before the
 *   module's PostComment controller saves it. The module checks only that each criterion exists,
 *   so any number would go into the product's average rating, its stars, and its structured data.
 * - refreshCrossSellingCache(): product cards show each product's rating, drawn on the server,
 *   and the Cross-selling module (ps_crossselling) caches its row of cards on the product page
 *   while the Smarty cache is on. The Product Comments module fires no hook when a review is
 *   published, approved, or deleted, so on each product page this compares a fingerprint of the
 *   reviews (how many, how many approved, the newest) with the last one seen, and clears
 *   Cross-selling's cache when it changed.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class KsOriginProductReviews
{
    public const FINGERPRINT_KEY = 'KS_ORIGIN_REVIEWS_FINGERPRINT';

    private const POST_CONTROLLER = 'ProductCommentsPostCommentModuleFrontController';

    /**
     * On actionFrontControllerInitBefore: answers the module's own way, {success: false, errors},
     * when a posted review has no ratings or a rating outside 1 to 5.
     */
    public static function checkPost(Module $module, $controller): void
    {
        if (!is_a($controller, self::POST_CONTROLLER)) {
            return;
        }

        $criteria = Tools::getValue('criterion');
        $valid = is_array($criteria) && $criteria !== [];

        foreach ($valid ? $criteria : [] as $idCriterion => $grade) {
            if (!ctype_digit((string) $idCriterion) || !is_string($grade) || !preg_match('/^[1-5]$/', $grade)) {
                $valid = false;
                break;
            }
        }

        if (!$valid) {
            header('Content-Type: application/json');
            exit(json_encode([
                'success' => false,
                'errors' => [$module->getTranslator()->trans('Choose a rating from 1 to 5 stars for each criterion.', [], 'Modules.Ksorigin.Shop')],
            ]));
        }
    }

    /**
     * On actionFrontControllerSetMedia, before the page renders: on product pages, while the
     * Smarty cache is on and both modules are enabled.
     */
    public static function refreshCrossSellingCache(Context $context): void
    {
        if (($context->controller->php_self ?? '') !== 'product'
            || !Configuration::get('PS_SMARTY_CACHE')
            || !Module::isEnabled('productcomments')
            || !Module::isEnabled('ps_crossselling')
        ) {
            return;
        }

        $reviews = Db::getInstance()->getRow(
            'SELECT COUNT(*) AS total, COALESCE(SUM(validate), 0) AS approved, COALESCE(MAX(id_product_comment), 0) AS newest
            FROM `' . _DB_PREFIX_ . 'product_comment` WHERE deleted = 0'
        );

        if (!$reviews) {
            return;
        }

        $fingerprint = implode(':', [
            $reviews['total'],
            $reviews['approved'],
            $reviews['newest'],
            (int) Configuration::get('PRODUCT_COMMENTS_MODERATE'),
        ]);

        if ($fingerprint === Configuration::getGlobalValue(self::FINGERPRINT_KEY)) {
            return;
        }

        self::clearCrossSellingCache();
        Configuration::updateGlobalValue(self::FINGERPRINT_KEY, $fingerprint);
    }

    /**
     * Clears every cached Cross-selling row with the module's own method, as it does when its
     * settings change. The method is protected, so it runs in the module's scope.
     */
    private static function clearCrossSellingCache(): void
    {
        $crossSelling = Module::getInstanceByName('ps_crossselling');

        if (!$crossSelling instanceof Module) {
            return;
        }

        $clear = Closure::bind(function (): void {
            $this->_clearCache('*');
        }, $crossSelling, get_class($crossSelling));
        $clear();
    }
}
