<?php
/**
 * KS Origin theme module: stores the theme's settings that merchants edit in the back office
 * (Modules > KS Origin > Configure) and renders the parts of the storefront that use them.
 *
 * A PrestaShop theme has no settings of its own, so this module holds the theme's merchant
 * settings. It ships with the theme in dependencies/modules/; enabling the
 * theme installs it and hooks it to displayBanner (see config/theme.yml).
 *
 * Settings so far: the announcement bar, shown in the displayBanner hook above the header, and the
 * footer's description, payment icons, and credits, which the theme's footer reads with
 * {widget_block name='ks_origin'}.
 *
 * It also gives the theme's _partials/stylesheets.tpl and _partials/javascript.tpl the page's
 * assets reduced to their allowlists (see getThemeAssets()), and adds to each product in a
 * listing what the product card needs and PrestaShop doesn't give it (see
 * hookActionPresentProductListing()).
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

class Ks_Origin extends Module implements WidgetInterface
{
    private const ANNOUNCEMENT_TEMPLATE = 'module:ks_origin/views/templates/hook/announcement-bar.tpl';

    /**
     * The widget hook name the theme's asset templates use: {widget_block name='ks_origin'
     * hook='ksOriginAssets' allowed_stylesheets=[...]} or allowed_scripts=[...].
     */
    private const ASSETS_WIDGET_HOOK = 'ksOriginAssets';

    private const FONT_SIZES = ['fs-xs', 'fs-sm', 'fs-md', 'fs-lg', 'fs-xl', 'fs-2xl'];

    private const LETTER_SPACINGS = ['ls-tight', 'ls-normal', 'ls-loose'];

    private const MAX_SPACING = 160;

    /**
     * Configuration keys and defaults. The keys in MULTILANG_KEYS have one value per language.
     */
    private const DEFAULTS = [
        'KS_ORIGIN_ANNOUNCEMENT_ENABLED' => 1,
        'KS_ORIGIN_ANNOUNCEMENT_TEXT' => 'Announce something important here',
        'KS_ORIGIN_ANNOUNCEMENT_LINK' => '',
        'KS_ORIGIN_ANNOUNCEMENT_FONT_SIZE_MOBILE' => 'fs-sm',
        'KS_ORIGIN_ANNOUNCEMENT_FONT_SIZE_DESKTOP' => 'fs-sm',
        'KS_ORIGIN_ANNOUNCEMENT_LETTER_SPACING' => 'ls-loose',
        'KS_ORIGIN_ANNOUNCEMENT_BACKGROUND_COLOR' => '#0a0a0a',
        'KS_ORIGIN_ANNOUNCEMENT_TEXT_COLOR' => '#ffffff',
        'KS_ORIGIN_ANNOUNCEMENT_PADDING_TOP' => 10,
        'KS_ORIGIN_ANNOUNCEMENT_PADDING_BOTTOM' => 10,
        'KS_ORIGIN_FOOTER_DESCRIPTION' => 'Share store details, brand story, or customer care info with your shoppers.',
        'KS_ORIGIN_FOOTER_PAYMENT_ICONS' => 'visa,mastercard,amex,paypal,applepay,googlepay',
        'KS_ORIGIN_FOOTER_PAYMENT_MESSAGE' => 'Pay securely with trusted payment methods',
        'KS_ORIGIN_FOOTER_SHOW_CREDITS' => 1,
        'KS_ORIGIN_FOOTER_SHOW_POWERED_BY' => 1,
    ];

    /**
     * Payment icons the footer can show, with a message below them (KS_ORIGIN_FOOTER_PAYMENT_MESSAGE),
     * by file name in the theme's assets/img/payment-icons/. KS_ORIGIN_FOOTER_PAYMENT_ICONS stores
     * the chosen ones, comma-separated, in this order.
     */
    private const PAYMENT_ICONS = [
        'visa' => 'Visa',
        'mastercard' => 'Mastercard',
        'amex' => 'American Express',
        'paypal' => 'PayPal',
        'applepay' => 'Apple Pay',
        'googlepay' => 'Google Pay',
        'discover' => 'Discover',
        'maestro' => 'Maestro',
        'jcb' => 'JCB',
        'diners' => 'Diners Club',
    ];

    private const MULTILANG_KEYS = [
        'KS_ORIGIN_ANNOUNCEMENT_TEXT',
        'KS_ORIGIN_ANNOUNCEMENT_LINK',
        'KS_ORIGIN_FOOTER_DESCRIPTION',
        'KS_ORIGIN_FOOTER_PAYMENT_MESSAGE',
    ];

    private const MAX_FOOTER_DESCRIPTION_LENGTH = 500;

    private const MAX_PAYMENT_MESSAGE_LENGTH = 200;

    /**
     * Placeholder social links for the footer, stored in the ps_socialfollow module's settings:
     * the main networks, as plain site addresses. Set on install only when ps_socialfollow has no
     * links at all.
     */
    private const DEFAULT_SOCIAL_LINKS = [
        'BLOCKSOCIAL_FACEBOOK' => 'https://www.facebook.com',
        'BLOCKSOCIAL_INSTAGRAM' => 'https://www.instagram.com',
        'BLOCKSOCIAL_TWITTER' => 'https://x.com',
        'BLOCKSOCIAL_TIKTOK' => 'https://www.tiktok.com',
        'BLOCKSOCIAL_YOUTUBE' => 'https://www.youtube.com',
        'BLOCKSOCIAL_LINKEDIN' => 'https://www.linkedin.com',
    ];

    // Every network ps_socialfollow stores, to check that none has a link yet.
    private const SOCIAL_LINK_KEYS = [
        'BLOCKSOCIAL_FACEBOOK',
        'BLOCKSOCIAL_TWITTER',
        'BLOCKSOCIAL_RSS',
        'BLOCKSOCIAL_YOUTUBE',
        'BLOCKSOCIAL_PINTEREST',
        'BLOCKSOCIAL_VIMEO',
        'BLOCKSOCIAL_INSTAGRAM',
        'BLOCKSOCIAL_LINKEDIN',
        'BLOCKSOCIAL_TIKTOK',
        'BLOCKSOCIAL_DISCORD',
    ];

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
        $this->description = $this->trans('Settings and storefront blocks for the KS Origin theme, such as the announcement bar and the footer.', [], 'Modules.Ksorigin.Admin');
        $this->ps_versions_compliancy = ['min' => '9.2.0', 'max' => _PS_VERSION_];
    }

    public function isUsingNewTranslationSystem()
    {
        return true;
    }

    public function install()
    {
        if (!parent::install() || !$this->registerHook(['displayBanner', 'actionPresentProductListing'])) {
            return false;
        }

        foreach (self::DEFAULTS as $key => $value) {
            if (Configuration::hasKey($key)) {
                continue;
            }

            if (in_array($key, self::MULTILANG_KEYS, true)) {
                $value = array_fill_keys(Language::getIDs(false), $value);
            }

            Configuration::updateValue($key, $value);
        }

        $this->setDefaultSocialLinks();
        $this->addDefaultLegalLinks();

        return true;
    }

    /**
     * Adds a "Legal" link block to the ps_linklist module on the displayFooterAfter hook, which the
     * theme's footer shows as a row of links at the bottom: the Legal Notice page and the terms
     * page that checkout links to (Shop Parameters > Order Settings). Only when ps_linklist is
     * installed and has no block on that hook yet. Uninstalling ks_origin leaves the block: it
     * belongs to ps_linklist, where merchants edit it (Design > Link List).
     */
    private function addDefaultLegalLinks(): void
    {
        // Loading the module also loads its classes.
        if (!Module::isInstalled('ps_linklist') || !Module::getInstanceByName('ps_linklist')) {
            return;
        }

        $linkBlockClass = 'PrestaShop\\Module\\LinkList\\Model\\LinkBlock';
        $idHook = (int) Hook::getIdByName('displayFooterAfter');

        if (!class_exists($linkBlockClass) || !$idHook) {
            return;
        }

        $hasBlock = Db::getInstance()->getValue(
            'SELECT 1 FROM `' . _DB_PREFIX_ . 'link_block` WHERE `id_hook` = ' . $idHook
        );

        if ($hasBlock) {
            return;
        }

        // PrestaShop's installer creates the Legal Notice page with id 2.
        $cmsIds = [];

        foreach ([2, (int) Configuration::get('PS_CONDITIONS_CMS_ID')] as $idCms) {
            if ($idCms && !in_array((string) $idCms, $cmsIds, true) && Validate::isLoadedObject(new CMS($idCms))) {
                $cmsIds[] = (string) $idCms;
            }
        }

        if (!$cmsIds) {
            return;
        }

        $block = new $linkBlockClass();
        $block->name = array_fill_keys(Language::getIDs(false), 'Legal');
        $block->id_hook = $idHook;
        $block->position = 0;
        // The format ps_linklist saves: CMS page ids, product pages, and static pages.
        $block->content = json_encode(['cms' => $cmsIds, 'product' => [false], 'static' => [false]]);
        $block->add();
    }

    /**
     * Fills in DEFAULT_SOCIAL_LINKS for every language when ps_socialfollow is installed and has
     * no link in any language, so a merchant's own links are never replaced. Uninstalling
     * ks_origin leaves them: they belong to ps_socialfollow.
     */
    private function setDefaultSocialLinks(): void
    {
        if (!Module::isInstalled('ps_socialfollow')) {
            return;
        }

        foreach (self::SOCIAL_LINK_KEYS as $key) {
            foreach ((array) Configuration::getConfigInMultipleLangs($key) as $value) {
                if (trim((string) $value) !== '') {
                    return;
                }
            }
        }

        foreach (self::DEFAULT_SOCIAL_LINKS as $key => $url) {
            Configuration::updateValue($key, array_fill_keys(Language::getIDs(false), $url));
        }
    }

    public function uninstall()
    {
        foreach (array_keys(self::DEFAULTS) as $key) {
            Configuration::deleteByName($key);
        }

        return parent::uninstall();
    }

    /**
     * Back office settings page.
     */
    public function getContent()
    {
        $output = '';

        $errors = null;

        if (Tools::isSubmit('submitKsOriginAnnouncement')) {
            $errors = $this->saveAnnouncementSettings();
        } elseif (Tools::isSubmit('submitKsOriginFooter')) {
            $errors = $this->saveFooterSettings();
        }

        if ($errors !== null) {
            $output = $errors
                ? $this->displayError($errors)
                : $this->displayConfirmation($this->trans('Settings updated.', [], 'Admin.Notifications.Success'));
        }

        return $output . $this->renderAnnouncementForm() . $this->renderFooterForm();
    }

    public function renderWidget($hookName, array $configuration)
    {
        $cacheId = $this->getCacheId('ks_origin_announcement_bar');

        if (!$this->isCached(self::ANNOUNCEMENT_TEMPLATE, $cacheId)) {
            $variables = $this->getWidgetVariables($hookName, $configuration);

            if (!$variables['announcement_bar']) {
                return '';
            }

            $this->smarty->assign($variables);
        }

        return $this->fetch(self::ANNOUNCEMENT_TEMPLATE, $cacheId);
    }

    /**
     * Returns the settings for the current language: announcement_bar, null when it is turned off
     * or has no text, and footer (description and payment_message, plain text and empty to hide
     * them; payment_icons; show_credits; show_powered_by). Colors are space-separated RGB, as the theme's CSS uses them.
     */
    public function getWidgetVariables($hookName, array $configuration)
    {
        if ($hookName === self::ASSETS_WIDGET_HOOK) {
            return $this->getThemeAssets($configuration);
        }

        $idLang = (int) $this->context->language->id;

        return [
            'announcement_bar' => $this->getAnnouncementBar($idLang),
            'footer' => [
                'description' => trim((string) Configuration::get('KS_ORIGIN_FOOTER_DESCRIPTION', $idLang)),
                'payment_icons' => $this->getPaymentIcons(),
                'payment_message' => trim((string) Configuration::get('KS_ORIGIN_FOOTER_PAYMENT_MESSAGE', $idLang)),
                'show_credits' => (bool) Configuration::get('KS_ORIGIN_FOOTER_SHOW_CREDITS'),
                'show_powered_by' => (bool) Configuration::get('KS_ORIGIN_FOOTER_SHOW_POWERED_BY'),
            ],
        ];
    }

    /**
     * Adds ks_origin to each product PrestaShop presents in a listing (product grids and the
     * product modules), for catalog/_partials/miniatures/product.tpl:
     *
     * - sold_out: no combination can be ordered: stock management is on, the product's stock (the
     *   sum of its combinations') is 0 or less, and it can't be ordered when out of stock.
     * - from_price: for a product whose combinations don't all cost the same, the lowest final
     *   price (price, formatted) and, when it is reduced, its price before the reduction
     *   (regular_price, formatted, otherwise null). Null for the other products: the card shows
     *   PrestaShop's price of the default combination.
     */
    public function hookActionPresentProductListing(array $params): void
    {
        $product = $params['presentedProduct'] ?? null;

        if (!$product instanceof ArrayAccess || empty($product['id_product'])) {
            return;
        }

        $product->appendArray([
            'ks_origin' => [
                'sold_out' => Configuration::get('PS_STOCK_MANAGEMENT')
                    && (int) $product['quantity_all_versions'] <= 0
                    && !$product['allow_oosp'],
                'from_price' => $product['id_product_attribute'] ? $this->getFromPrice((int) $product['id_product']) : null,
            ],
        ]);
    }

    /**
     * The lowest final price among a product's combinations, see hookActionPresentProductListing().
     * Prices include tax when the shop shows them with tax.
     *
     * Working out each combination's price is slow, so it first checks whether they can differ at
     * all: only through their price or ecotax impacts, or a specific price (or catalog price rule)
     * for one combination. Most products have neither.
     */
    private function getFromPrice(int $idProduct): ?array
    {
        if (!$this->canCombinationPricesDiffer($idProduct)) {
            return null;
        }

        $useTax = !Product::getTaxCalculationMethod((int) $this->context->cookie->id_customer)
            && Configuration::get('PS_TAX');
        $lowest = null;
        $highest = null;

        foreach (Product::getProductAttributesIds($idProduct) as $combination) {
            $idCombination = (int) $combination['id_product_attribute'];
            $price = Product::getPriceStatic($idProduct, $useTax, $idCombination);

            if ($lowest === null || $price < $lowest['price']) {
                $lowest = [
                    'price' => $price,
                    'regular_price' => Product::getPriceStatic($idProduct, $useTax, $idCombination, 6, null, false, false),
                ];
            }

            $highest = max($highest ?? $price, $price);
        }

        if ($lowest === null || $lowest['price'] == $highest) {
            return null;
        }

        $locale = Tools::getContextLocale($this->context);
        $currency = $this->context->currency->iso_code;

        return [
            'price' => $locale->formatPrice($lowest['price'], $currency),
            'regular_price' => $lowest['regular_price'] > $lowest['price']
                ? $locale->formatPrice($lowest['regular_price'], $currency)
                : null,
        ];
    }

    private function canCombinationPricesDiffer(int $idProduct): bool
    {
        $idShop = (int) $this->context->shop->id;

        return (bool) Db::getInstance()->getValue(
            'SELECT (MIN(price) <> MAX(price) OR MIN(ecotax) <> MAX(ecotax))
                OR EXISTS (
                    SELECT 1 FROM `' . _DB_PREFIX_ . 'specific_price`
                    WHERE id_product = ' . $idProduct . ' AND id_product_attribute > 0 AND id_shop IN (0, ' . $idShop . ')
                )
            FROM `' . _DB_PREFIX_ . 'product_attribute_shop`
            WHERE id_product = ' . $idProduct . ' AND id_shop = ' . $idShop
        );
    }

    /**
     * The page's stylesheets (ks_origin_stylesheets, with allowed_stylesheets) or scripts
     * (ks_origin_javascript, with allowed_scripts), with only the allowed ids, in the form
     * PrestaShop gives the templates $stylesheets and $javascript.
     *
     * The templates can't filter PrestaShop's lists themselves: with "Combine, compress and cache"
     * on (Advanced Parameters > Performance), PrestaShop merges every registered file into one
     * (theme-ccc, head-js-ccc, bottom-js-ccc), modules' files included. So this removes the other
     * ids from the controller and asks for the list again, which then merges only the allowed
     * files. It runs while the templates render, after every module has registered its files.
     * The controller keeps its full lists in protected properties, read here by reflection.
     */
    private function getThemeAssets(array $configuration): array
    {
        $controller = $this->context->controller;

        if (!$controller instanceof FrontController) {
            return [];
        }

        $variables = [];

        if (isset($configuration['allowed_stylesheets'])) {
            $allowed = (array) $configuration['allowed_stylesheets'];

            foreach ($this->getAssetList($controller, 'stylesheetManager') as $items) {
                foreach (array_keys($items) as $id) {
                    if (!in_array($id, $allowed, true)) {
                        $controller->unregisterStylesheet($id);
                    }
                }
            }

            $variables['ks_origin_stylesheets'] = $controller->getStylesheets();
        }

        if (isset($configuration['allowed_scripts'])) {
            $allowed = (array) $configuration['allowed_scripts'];

            foreach ($this->getAssetList($controller, 'javascriptManager') as $types) {
                foreach ($types as $items) {
                    foreach (array_keys($items) as $id) {
                        if (!in_array($id, $allowed, true)) {
                            $controller->unregisterJavascript($id);
                        }
                    }
                }
            }

            $variables['ks_origin_javascript'] = $controller->getJavascript();
        }

        return $variables;
    }

    /**
     * The full, unmerged list of a FrontController asset manager (stylesheetManager or
     * javascriptManager).
     */
    private function getAssetList(FrontController $controller, string $manager): array
    {
        return (array) (new ReflectionProperty(FrontController::class, $manager))->getValue($controller)->getList();
    }

    /**
     * The chosen payment icons, in PAYMENT_ICONS order: [['name' => 'visa', 'label' => 'Visa'], ...].
     */
    private function getPaymentIcons(): array
    {
        $chosen = explode(',', (string) Configuration::get('KS_ORIGIN_FOOTER_PAYMENT_ICONS'));
        $icons = [];

        foreach (self::PAYMENT_ICONS as $name => $label) {
            if (in_array($name, $chosen, true)) {
                $icons[] = ['name' => $name, 'label' => $label];
            }
        }

        return $icons;
    }

    private function getAnnouncementBar(int $idLang): ?array
    {
        $text = trim((string) Configuration::get('KS_ORIGIN_ANNOUNCEMENT_TEXT', $idLang));

        if (!Configuration::get('KS_ORIGIN_ANNOUNCEMENT_ENABLED') || $text === '') {
            return null;
        }

        return [
            'text' => $text,
            'link' => (string) Configuration::get('KS_ORIGIN_ANNOUNCEMENT_LINK', $idLang),
            'font_size_mobile' => $this->getChoice('KS_ORIGIN_ANNOUNCEMENT_FONT_SIZE_MOBILE', self::FONT_SIZES),
            'font_size_desktop' => $this->getChoice('KS_ORIGIN_ANNOUNCEMENT_FONT_SIZE_DESKTOP', self::FONT_SIZES),
            'letter_spacing' => $this->getChoice('KS_ORIGIN_ANNOUNCEMENT_LETTER_SPACING', self::LETTER_SPACINGS),
            'background_color' => $this->hexToRgb($this->getColor('KS_ORIGIN_ANNOUNCEMENT_BACKGROUND_COLOR')),
            'text_color' => $this->hexToRgb($this->getColor('KS_ORIGIN_ANNOUNCEMENT_TEXT_COLOR')),
            // In em, at 16px per em.
            'padding_top' => $this->getSpacing('KS_ORIGIN_ANNOUNCEMENT_PADDING_TOP') / 16,
            'padding_bottom' => $this->getSpacing('KS_ORIGIN_ANNOUNCEMENT_PADDING_BOTTOM') / 16,
        ];
    }

    /**
     * Validates and saves the submitted form. Returns the error messages; nothing is saved when
     * there is one.
     */
    private function saveAnnouncementSettings(): array
    {
        $errors = [];
        $texts = [];
        $links = [];

        foreach (Language::getIDs(false) as $idLang) {
            $texts[$idLang] = trim((string) Tools::getValue('KS_ORIGIN_ANNOUNCEMENT_TEXT_' . $idLang));
            $links[$idLang] = trim((string) Tools::getValue('KS_ORIGIN_ANNOUNCEMENT_LINK_' . $idLang));

            if ($links[$idLang] !== '' && !$this->isAllowedLink($links[$idLang])) {
                $errors['link'] = $this->trans('The link must start with https://, http://, or / (a page of this shop).', [], 'Modules.Ksorigin.Admin');
            }
        }

        $fontSizeMobile = (string) Tools::getValue('KS_ORIGIN_ANNOUNCEMENT_FONT_SIZE_MOBILE');
        $fontSizeDesktop = (string) Tools::getValue('KS_ORIGIN_ANNOUNCEMENT_FONT_SIZE_DESKTOP');
        $letterSpacing = (string) Tools::getValue('KS_ORIGIN_ANNOUNCEMENT_LETTER_SPACING');

        if (!in_array($fontSizeMobile, self::FONT_SIZES, true)
            || !in_array($fontSizeDesktop, self::FONT_SIZES, true)
            || !in_array($letterSpacing, self::LETTER_SPACINGS, true)
        ) {
            $errors[] = $this->trans('Choose a font size and letter spacing from the lists.', [], 'Modules.Ksorigin.Admin');
        }

        $backgroundColor = strtolower(trim((string) Tools::getValue('KS_ORIGIN_ANNOUNCEMENT_BACKGROUND_COLOR')));
        $textColor = strtolower(trim((string) Tools::getValue('KS_ORIGIN_ANNOUNCEMENT_TEXT_COLOR')));

        if (!$this->isHexColor($backgroundColor) || !$this->isHexColor($textColor)) {
            $errors[] = $this->trans('Enter colors as hex codes, such as #0a0a0a.', [], 'Modules.Ksorigin.Admin');
        }

        $paddingTop = (string) Tools::getValue('KS_ORIGIN_ANNOUNCEMENT_PADDING_TOP');
        $paddingBottom = (string) Tools::getValue('KS_ORIGIN_ANNOUNCEMENT_PADDING_BOTTOM');

        if (!$this->isSpacing($paddingTop) || !$this->isSpacing($paddingBottom)) {
            $errors[] = $this->trans('Enter the spacing as a whole number of pixels from 0 to %max%.', ['%max%' => self::MAX_SPACING], 'Modules.Ksorigin.Admin');
        }

        if ($errors) {
            return array_values($errors);
        }

        Configuration::updateValue('KS_ORIGIN_ANNOUNCEMENT_ENABLED', (int) (bool) Tools::getValue('KS_ORIGIN_ANNOUNCEMENT_ENABLED'));
        Configuration::updateValue('KS_ORIGIN_ANNOUNCEMENT_TEXT', $texts);
        Configuration::updateValue('KS_ORIGIN_ANNOUNCEMENT_LINK', $links);
        Configuration::updateValue('KS_ORIGIN_ANNOUNCEMENT_FONT_SIZE_MOBILE', $fontSizeMobile);
        Configuration::updateValue('KS_ORIGIN_ANNOUNCEMENT_FONT_SIZE_DESKTOP', $fontSizeDesktop);
        Configuration::updateValue('KS_ORIGIN_ANNOUNCEMENT_LETTER_SPACING', $letterSpacing);
        Configuration::updateValue('KS_ORIGIN_ANNOUNCEMENT_BACKGROUND_COLOR', $backgroundColor);
        Configuration::updateValue('KS_ORIGIN_ANNOUNCEMENT_TEXT_COLOR', $textColor);
        Configuration::updateValue('KS_ORIGIN_ANNOUNCEMENT_PADDING_TOP', (int) $paddingTop);
        Configuration::updateValue('KS_ORIGIN_ANNOUNCEMENT_PADDING_BOTTOM', (int) $paddingBottom);

        $this->_clearCache(self::ANNOUNCEMENT_TEMPLATE);

        return [];
    }

    /**
     * Validates and saves the footer form. Returns the error messages; nothing is saved when there
     * is one.
     */
    private function saveFooterSettings(): array
    {
        $descriptions = [];
        $paymentMessages = [];
        $errors = [];

        foreach (Language::getIDs(false) as $idLang) {
            $descriptions[$idLang] = trim((string) Tools::getValue('KS_ORIGIN_FOOTER_DESCRIPTION_' . $idLang));
            $paymentMessages[$idLang] = trim((string) Tools::getValue('KS_ORIGIN_FOOTER_PAYMENT_MESSAGE_' . $idLang));

            if (mb_strlen($descriptions[$idLang]) > self::MAX_FOOTER_DESCRIPTION_LENGTH) {
                $errors['description'] = $this->trans('Keep the description under %max% characters.', ['%max%' => self::MAX_FOOTER_DESCRIPTION_LENGTH], 'Modules.Ksorigin.Admin');
            }

            if (mb_strlen($paymentMessages[$idLang]) > self::MAX_PAYMENT_MESSAGE_LENGTH) {
                $errors['payment_message'] = $this->trans('Keep the payment message under %max% characters.', ['%max%' => self::MAX_PAYMENT_MESSAGE_LENGTH], 'Modules.Ksorigin.Admin');
            }
        }

        if ($errors) {
            return array_values($errors);
        }

        $paymentIcons = array_filter(
            array_keys(self::PAYMENT_ICONS),
            static fn (string $name) => (bool) Tools::getValue('KS_ORIGIN_FOOTER_PAYMENT_ICONS_' . $name)
        );

        Configuration::updateValue('KS_ORIGIN_FOOTER_DESCRIPTION', $descriptions);
        Configuration::updateValue('KS_ORIGIN_FOOTER_PAYMENT_ICONS', implode(',', $paymentIcons));
        Configuration::updateValue('KS_ORIGIN_FOOTER_PAYMENT_MESSAGE', $paymentMessages);
        Configuration::updateValue('KS_ORIGIN_FOOTER_SHOW_CREDITS', (int) (bool) Tools::getValue('KS_ORIGIN_FOOTER_SHOW_CREDITS'));
        Configuration::updateValue('KS_ORIGIN_FOOTER_SHOW_POWERED_BY', (int) (bool) Tools::getValue('KS_ORIGIN_FOOTER_SHOW_POWERED_BY'));

        return [];
    }

    private function renderAnnouncementForm(): string
    {
        $fontSizes = [
            ['id' => 'fs-xs', 'name' => $this->trans('Extra small', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'fs-sm', 'name' => $this->trans('Small', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'fs-md', 'name' => $this->trans('Medium', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'fs-lg', 'name' => $this->trans('Large', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'fs-xl', 'name' => $this->trans('Extra large', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'fs-2xl', 'name' => $this->trans('2X large', [], 'Modules.Ksorigin.Admin')],
        ];
        $letterSpacings = [
            ['id' => 'ls-tight', 'name' => $this->trans('Tight', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'ls-normal', 'name' => $this->trans('Normal', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'ls-loose', 'name' => $this->trans('Loose', [], 'Modules.Ksorigin.Admin')],
        ];

        $form = [
            'form' => [
                'legend' => [
                    'title' => $this->trans('Announcement bar', [], 'Modules.Ksorigin.Admin'),
                    'icon' => 'icon-bullhorn',
                ],
                'description' => $this->trans('A line of text above the header, on every page.', [], 'Modules.Ksorigin.Admin'),
                'input' => [
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Show the announcement bar', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_ANNOUNCEMENT_ENABLED',
                        'values' => [
                            ['id' => 'active_on', 'value' => 1, 'label' => $this->trans('Yes', [], 'Admin.Global')],
                            ['id' => 'active_off', 'value' => 0, 'label' => $this->trans('No', [], 'Admin.Global')],
                        ],
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Text', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_ANNOUNCEMENT_TEXT',
                        'lang' => true,
                        'desc' => $this->trans('Leave empty to hide the bar in that language.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Link', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_ANNOUNCEMENT_LINK',
                        'lang' => true,
                        'desc' => $this->trans('Optional. A full URL, or a path of this shop such as /content/4-about-us.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Font size on mobile', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_ANNOUNCEMENT_FONT_SIZE_MOBILE',
                        'options' => ['query' => $fontSizes, 'id' => 'id', 'name' => 'name'],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Font size on desktop', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_ANNOUNCEMENT_FONT_SIZE_DESKTOP',
                        'options' => ['query' => $fontSizes, 'id' => 'id', 'name' => 'name'],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Letter spacing', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_ANNOUNCEMENT_LETTER_SPACING',
                        'options' => ['query' => $letterSpacings, 'id' => 'id', 'name' => 'name'],
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->trans('Background color', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_ANNOUNCEMENT_BACKGROUND_COLOR',
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->trans('Text color', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_ANNOUNCEMENT_TEXT_COLOR',
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Top spacing', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_ANNOUNCEMENT_PADDING_TOP',
                        'suffix' => 'px',
                        'class' => 'fixed-width-sm',
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Bottom spacing', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_ANNOUNCEMENT_PADDING_BOTTOM',
                        'suffix' => 'px',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->trans('From 0 to %max% pixels. Phones show three quarters of it.', ['%max%' => self::MAX_SPACING], 'Modules.Ksorigin.Admin'),
                    ],
                ],
                'submit' => [
                    'title' => $this->trans('Save', [], 'Admin.Actions'),
                ],
            ],
        ];

        return $this->createFormHelper('submitKsOriginAnnouncement')->generateForm([$form]);
    }

    private function renderFooterForm(): string
    {
        $paymentIcons = [];

        foreach (self::PAYMENT_ICONS as $name => $label) {
            $paymentIcons[] = ['id' => $name, 'name' => $label];
        }

        $switchValues = [
            ['id' => 'active_on', 'value' => 1, 'label' => $this->trans('Yes', [], 'Admin.Global')],
            ['id' => 'active_off', 'value' => 0, 'label' => $this->trans('No', [], 'Admin.Global')],
        ];

        $form = [
            'form' => [
                'legend' => [
                    'title' => $this->trans('Footer', [], 'Modules.Ksorigin.Admin'),
                    'icon' => 'icon-columns',
                ],
                'input' => [
                    [
                        'type' => 'textarea',
                        'label' => $this->trans('Description', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_FOOTER_DESCRIPTION',
                        'lang' => true,
                        'rows' => 3,
                        'desc' => $this->trans('Shown below the shop name in the footer\'s first column, with the store details (Shop Parameters > Contact > Stores) and the social links (Modules > Social media follow links). Plain text; leave empty to hide it.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'checkbox',
                        'label' => $this->trans('Payment icons', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_FOOTER_PAYMENT_ICONS',
                        'values' => ['query' => $paymentIcons, 'id' => 'id', 'name' => 'name'],
                        'desc' => $this->trans('Shown at the bottom of the footer. Choose the payment methods your shop accepts.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Payment message', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_FOOTER_PAYMENT_MESSAGE',
                        'lang' => true,
                        'desc' => $this->trans('A line below the payment icons. Leave empty to hide it.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Show theme credits', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_FOOTER_SHOW_CREDITS',
                        'values' => $switchValues,
                        'desc' => $this->trans('Thank you for supporting KondaSoft. This optional credit does not affect the theme, and its link is set not to influence search rankings.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Show Powered by PrestaShop', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_FOOTER_SHOW_POWERED_BY',
                        'values' => $switchValues,
                    ],
                ],
                'submit' => [
                    'title' => $this->trans('Save', [], 'Admin.Actions'),
                ],
            ],
        ];

        return $this->createFormHelper('submitKsOriginFooter')->generateForm([$form]);
    }

    private function createFormHelper(string $submitAction): HelperForm
    {
        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->table = $this->table;
        $helper->identifier = $this->identifier;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->submit_action = $submitAction;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->tpl_vars = [
            'fields_value' => $this->getFormValues(),
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => (int) $this->context->language->id,
        ];

        return $helper;
    }

    /**
     * Form values: the submitted ones after a failed save, otherwise the saved settings.
     */
    private function getFormValues(): array
    {
        $values = [];

        foreach (array_keys(self::DEFAULTS) as $key) {
            if (in_array($key, self::MULTILANG_KEYS, true)) {
                foreach (Language::getIDs(false) as $idLang) {
                    $values[$key][$idLang] = Tools::getValue($key . '_' . $idLang, Configuration::get($key, $idLang));
                }
            } else {
                $values[$key] = Tools::getValue($key, Configuration::get($key));
            }
        }

        // Checkboxes: one value per icon, KS_ORIGIN_FOOTER_PAYMENT_ICONS_<name>.
        $chosen = explode(',', (string) Configuration::get('KS_ORIGIN_FOOTER_PAYMENT_ICONS'));
        $submitted = Tools::isSubmit('submitKsOriginFooter');

        foreach (array_keys(self::PAYMENT_ICONS) as $name) {
            $field = 'KS_ORIGIN_FOOTER_PAYMENT_ICONS_' . $name;
            $values[$field] = $submitted ? (bool) Tools::getValue($field) : in_array($name, $chosen, true);
        }

        return $values;
    }

    private function getChoice(string $key, array $choices): string
    {
        $value = (string) Configuration::get($key);

        return in_array($value, $choices, true) ? $value : self::DEFAULTS[$key];
    }

    private function getColor(string $key): string
    {
        $value = (string) Configuration::get($key);

        return $this->isHexColor($value) ? $value : self::DEFAULTS[$key];
    }

    private function getSpacing(string $key): int
    {
        $value = (string) Configuration::get($key);

        return $this->isSpacing($value) ? (int) $value : self::DEFAULTS[$key];
    }

    private function isHexColor(string $value): bool
    {
        return (bool) preg_match('/^#[0-9a-f]{6}$/i', $value);
    }

    private function isSpacing(string $value): bool
    {
        return ctype_digit($value) && (int) $value <= self::MAX_SPACING;
    }

    // Absolute http(s) URLs and paths of this shop only, so a link can't run script (javascript:).
    private function isAllowedLink(string $link): bool
    {
        return (bool) preg_match('#^(https?://|/)#i', $link) && Validate::isUrl($link);
    }

    // '#0a0a0a' -> '10 10 10'
    private function hexToRgb(string $hex): string
    {
        return implode(' ', array_map('hexdec', str_split(substr($hex, 1), 2)));
    }
}
