<?php
/**
 * KS Origin theme module. A PrestaShop theme has no settings or code of its own, so this module
 * holds the theme-wide ones. It ships with the theme in dependencies/modules/; enabling the theme
 * installs it. Blocks that merchants place on pages, such as the announcement bar, are modules of
 * their own (ks_announcementbar).
 *
 * Each part is a class in classes/:
 * - KsOriginColorSettings, KsOriginTypographySettings, KsOriginLayoutSettings,
 *   KsOriginHeaderSettings, KsOriginSearchSettings, KsOriginWishlistSettings,
 *   KsOriginProductCardSettings, KsOriginProductListingSettings, and
 *   KsOriginFooterSettings: the settings panels of Modules > KS Origin > Configure (built on
 *   KsOriginSettings). Every template gets css_vars, typography, header, product_card, and
 *   product_listing under $modules.ks_origin; the theme's footer
 *   reads the footer's with {widget_block name='ks_origin'}.
 * - KsOriginFooterDefaults: footer content it fills in other modules on install.
 * - KsOriginAssets: the page's assets reduced to the theme's allowlists, for
 *   _partials/stylesheets.tpl and _partials/javascript.tpl, the My account files on module
 *   pages (actionFrontControllerSetMedia), and the version of the files Quick View loads itself
 *   ($modules.ks_origin.quick_view_version).
 * - KsOriginCartCrossSelling: the Cross-selling module's product data for the cart carousel.
 * - KsOriginSearch: category and CMS page suggestions for the header search drawer.
 * - KsOriginProductCard: what the product card needs and PrestaShop doesn't give it.
 * - KsOriginProductReviews: the Product Comments module's review posts checked for valid ratings
 *   (actionFrontControllerInitBefore), and Cross-selling's cached product rows cleared when
 *   reviews change (actionFrontControllerSetMedia).
 * - KsOriginRichText: the HTML5 elements the theme's rich text styles, kept by PrestaShop's HTML
 *   Purifier (actionModifyHtmlPurifierConfig).
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/KsOriginSettings.php';
require_once __DIR__ . '/classes/KsOriginAssets.php';
require_once __DIR__ . '/classes/KsOriginCartCrossSelling.php';
require_once __DIR__ . '/classes/KsOriginColorSettings.php';
require_once __DIR__ . '/classes/KsOriginTypographySettings.php';
require_once __DIR__ . '/classes/KsOriginLayoutSettings.php';
require_once __DIR__ . '/classes/KsOriginHeaderSettings.php';
require_once __DIR__ . '/classes/KsOriginFooterDefaults.php';
require_once __DIR__ . '/classes/KsOriginFooterSettings.php';
require_once __DIR__ . '/classes/KsOriginProductCard.php';
require_once __DIR__ . '/classes/KsOriginProductCardSettings.php';
require_once __DIR__ . '/classes/KsOriginProductListingSettings.php';
require_once __DIR__ . '/classes/KsOriginProductReviews.php';
require_once __DIR__ . '/classes/KsOriginRichText.php';
require_once __DIR__ . '/classes/KsOriginSearch.php';
require_once __DIR__ . '/classes/KsOriginSearchSettings.php';
require_once __DIR__ . '/classes/KsOriginWishlistSettings.php';

use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

class Ks_Origin extends Module implements WidgetInterface
{
    /**
     * The settings panels, in the order of the settings page.
     */
    private const SETTINGS = [
        KsOriginColorSettings::class,
        KsOriginTypographySettings::class,
        KsOriginLayoutSettings::class,
        KsOriginHeaderSettings::class,
        KsOriginSearchSettings::class,
        KsOriginWishlistSettings::class,
        KsOriginProductCardSettings::class,
        KsOriginProductListingSettings::class,
        KsOriginFooterSettings::class,
    ];

    /**
     * The hooks the module needs, registered on install and by the upgrade scripts.
     */
    public const HOOKS = [
        'actionFrontControllerInitBefore',
        'actionFrontControllerSetVariables',
        'actionFrontControllerSetMedia',
        'actionPresentProductListing',
        'actionModifyHtmlPurifierConfig',
        'displayOverrideTemplate',
    ];

    public function __construct()
    {
        $this->name = 'ks_origin';
        $this->tab = 'front_office_features';
        $this->version = '0.7.0';
        $this->author = 'KondaSoft';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->trans('KS Origin', [], 'Modules.Ksorigin.Admin');
        $this->description = $this->trans('Theme settings for the KS Origin theme, such as the footer\'s, and what its storefront needs from PrestaShop.', [], 'Modules.Ksorigin.Admin');
        $this->ps_versions_compliancy = ['min' => '9.2.0', 'max' => _PS_VERSION_];
    }

    public function isUsingNewTranslationSystem()
    {
        return true;
    }

    public function install()
    {
        if (!parent::install() || !$this->registerHook(self::HOOKS)) {
            return false;
        }

        foreach (self::SETTINGS as $settings) {
            $settings::installDefaults();
        }

        KsOriginFooterDefaults::install();

        return true;
    }

    public function uninstall()
    {
        foreach (self::SETTINGS as $settings) {
            $settings::deleteAll();
        }

        Configuration::deleteByName(KsOriginProductReviews::FINGERPRINT_KEY);

        return parent::uninstall();
    }

    /**
     * Back office settings page.
     */
    public function getContent()
    {
        $output = '';
        $forms = '';

        foreach (self::SETTINGS as $class) {
            /** @var KsOriginSettings $settings */
            $settings = new $class($this);

            if (Tools::isSubmit($class::SUBMIT_ACTION)) {
                $errors = $settings->save();
                $output = $errors
                    ? $this->displayError($errors)
                    : $this->displayConfirmation($this->trans('Settings updated.', [], 'Admin.Notifications.Success'));
            }

            $forms .= $settings->renderForm();
        }

        return $output . $forms;
    }

    /**
     * The module has no markup of its own: the theme reads its variables with {widget_block}.
     */
    public function renderWidget($hookName, array $configuration)
    {
        return '';
    }

    /**
     * The page's asset lists, search suggestions, cart recommendations, or footer settings for the current language.
     */
    public function getWidgetVariables($hookName, array $configuration)
    {
        if ($hookName === KsOriginAssets::WIDGET_HOOK) {
            return KsOriginAssets::getVariables($configuration);
        }

        if ($hookName === 'ksOriginWishlists') {
            return ['customer_lists' => KsOriginWishlistSettings::getLists($this->context)];
        }

        if ($hookName === KsOriginSearch::WIDGET_HOOK) {
            return KsOriginSearch::getVariables($this->context);
        }

        if ($hookName === KsOriginCartCrossSelling::WIDGET_HOOK) {
            return KsOriginCartCrossSelling::getVariables($this->context);
        }

        return [
            'footer' => (new KsOriginFooterSettings($this))->getVariables((int) $this->context->language->id),
        ];
    }

    /**
     * Adds the global CSS variable overrides (colors, typography, layout & borders), font
     * preloads/@font-face rules, header and search settings, product card settings, product listing
     * settings, and the version of Quick View's files to every template under $modules.ks_origin:
     * PrestaShop gives each module's return value to templates as $modules.<module>.
     */
    public function hookActionFrontControllerSetVariables(): array
    {
        $typography = KsOriginTypographySettings::getVariables();

        return [
            'css_vars' => array_merge(
                KsOriginColorSettings::getVariables(),
                $typography['css_vars'],
                KsOriginLayoutSettings::getVariables()
            ),
            'typography' => [
                'preloads' => $typography['preloads'],
                'font_faces' => $typography['font_faces'],
            ],
            'header' => KsOriginHeaderSettings::getVariables((int) $this->context->language->id),
            'product_card' => KsOriginProductCardSettings::getVariables(),
            'product_listing' => KsOriginProductListingSettings::getVariables(),
            'search' => KsOriginSearchSettings::getVariables(),
            'wishlist' => KsOriginWishlistSettings::getVariables(),
            'quick_view_version' => KsOriginAssets::getQuickViewVersion(),
        ];
    }

    /**
     * blockwishlist 4 uses a relative filesystem path for this page. Select the module
     * resource explicitly so Smarty finds the theme override even with a linked theme.
     */
    public function hookDisplayOverrideTemplate(array $params): string
    {
        if (($params['entity'] ?? '') === 'wishlist_product'
            && $params['controller'] instanceof BlockWishlistViewModuleFrontController
        ) {
            return 'module:blockwishlist/views/templates/pages/products-list.tpl';
        }

        return '';
    }

    /**
     * Refuses review posts with invalid ratings (see KsOriginProductReviews::checkPost()).
     */
    public function hookActionFrontControllerInitBefore(array $params): void
    {
        KsOriginProductReviews::checkPost($this, $params['controller'] ?? null);
    }

    /**
     * Restores parent theme assets on child themes (see KsOriginAssets::registerParentThemeAssets()),
     * gives module pages the My account files (see KsOriginAssets::registerModuleAccountAssets()),
     * and, on product pages, clears Cross-selling's cached rows after reviews changed (see
     * KsOriginProductReviews::refreshCrossSellingCache()).
     */
    public function hookActionFrontControllerSetMedia(): void
    {
        KsOriginAssets::registerParentThemeAssets($this->context);
        KsOriginAssets::registerModuleAccountAssets($this->context);
        KsOriginProductReviews::refreshCrossSellingCache($this->context);
    }

    /**
     * Lets PrestaShop's HTML Purifier keep the HTML5 elements the theme's rich text styles (see
     * KsOriginRichText).
     */
    public function hookActionModifyHtmlPurifierConfig(array $params): void
    {
        if (isset($params['config']) && $params['config'] instanceof HTMLPurifier_Config) {
            KsOriginRichText::allowElements($params['config']);
        }
    }

    /**
     * Adds ks_origin (see KsOriginProductCard) to each product PrestaShop presents in a listing:
     * product grids and the product modules.
     */
    public function hookActionPresentProductListing(array $params): void
    {
        $product = $params['presentedProduct'] ?? null;

        if (!$product instanceof ArrayAccess || empty($product['id_product'])) {
            return;
        }

        $product->appendArray(['ks_origin' => KsOriginProductCard::getData($product)]);
    }
}
