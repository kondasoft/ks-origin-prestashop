<?php
/**
 * KS Origin theme module. A PrestaShop theme has no settings or code of its own, so this module
 * holds the theme-wide ones. It ships with the theme in dependencies/modules/; enabling the theme
 * installs it. Blocks that merchants place on pages, such as the announcement bar, are modules of
 * their own (ks_announcementbar).
 *
 * Each part is a class in classes/:
 * - KsOriginFooterSettings: the footer's settings (Modules > KS Origin > Configure), which the
 *   theme's footer reads with {widget_block name='ks_origin'}.
 * - KsOriginFooterDefaults: footer content it fills in other modules on install.
 * - KsOriginAssets: the page's assets reduced to the theme's allowlists, for
 *   _partials/stylesheets.tpl and _partials/javascript.tpl.
 * - KsOriginProductCard: what the product card needs and PrestaShop doesn't give it.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/KsOriginAssets.php';
require_once __DIR__ . '/classes/KsOriginFooterDefaults.php';
require_once __DIR__ . '/classes/KsOriginFooterSettings.php';
require_once __DIR__ . '/classes/KsOriginProductCard.php';

use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

class Ks_Origin extends Module implements WidgetInterface
{
    public function __construct()
    {
        $this->name = 'ks_origin';
        $this->tab = 'front_office_features';
        $this->version = '0.1.0';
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
        if (!parent::install() || !$this->registerHook('actionPresentProductListing')) {
            return false;
        }

        KsOriginFooterSettings::installDefaults();
        KsOriginFooterDefaults::install();

        return true;
    }

    public function uninstall()
    {
        KsOriginFooterSettings::deleteAll();

        return parent::uninstall();
    }

    /**
     * Back office settings page.
     */
    public function getContent()
    {
        $footerSettings = new KsOriginFooterSettings($this);
        $output = '';

        if (Tools::isSubmit(KsOriginFooterSettings::SUBMIT_ACTION)) {
            $errors = $footerSettings->save();
            $output = $errors
                ? $this->displayError($errors)
                : $this->displayConfirmation($this->trans('Settings updated.', [], 'Admin.Notifications.Success'));
        }

        return $output . $footerSettings->renderForm();
    }

    /**
     * The module has no markup of its own: the theme reads its variables with {widget_block}.
     */
    public function renderWidget($hookName, array $configuration)
    {
        return '';
    }

    /**
     * The page's assets for the ksOriginAssets widget hook (see KsOriginAssets), otherwise the
     * settings for the current language: footer (see KsOriginFooterSettings::getVariables()).
     */
    public function getWidgetVariables($hookName, array $configuration)
    {
        if ($hookName === KsOriginAssets::WIDGET_HOOK) {
            return KsOriginAssets::getVariables($configuration);
        }

        return [
            'footer' => (new KsOriginFooterSettings($this))->getVariables((int) $this->context->language->id),
        ];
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
