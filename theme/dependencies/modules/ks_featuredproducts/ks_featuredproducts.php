<?php
/**
 * KS Featured Products: displays products from a chosen category in a horizontal carousel or
 * responsive grid on the homepage (displayHome). Its settings (Modules > KS Featured Products >
 * Configure) control the category, product count, sort order, heading and description per
 * language, carousel/grid layout and columns, carousel navigation and progress bar, the View all
 * button, optional custom section colors, and top/bottom spacing.
 *
 * Uses PrestaShop's CategoryProductSearchProvider and ProductListingPresenter so prices, taxes,
 * stock, and KS Origin's product card data stay under PrestaShop's control.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

use PrestaShop\PrestaShop\Adapter\Category\CategoryProductSearchProvider;
use PrestaShop\PrestaShop\Adapter\Image\ImageRetriever;
use PrestaShop\PrestaShop\Adapter\Presenter\Product\ProductListingPresenter;
use PrestaShop\PrestaShop\Adapter\Product\PriceFormatter;
use PrestaShop\PrestaShop\Adapter\Product\ProductColorsRetriever;
use PrestaShop\PrestaShop\Core\Module\WidgetInterface;
use PrestaShop\PrestaShop\Core\Product\Search\ProductSearchContext;
use PrestaShop\PrestaShop\Core\Product\Search\ProductSearchQuery;
use PrestaShop\PrestaShop\Core\Product\Search\SortOrder;

class Ks_Featuredproducts extends Module implements WidgetInterface
{
    private const TEMPLATE = 'module:ks_featuredproducts/views/templates/hook/featured-products.tpl';

    private const LAYOUTS = ['carousel', 'grid'];

    private const SORT_ORDERS = ['position', 'date_add', 'sales', 'price_asc', 'price_desc', 'random'];

    private const BUTTON_STYLES = ['btn-accent-solid', 'btn-accent-outline', 'btn-text-solid', 'btn-text-outline', 'btn-surface'];

    private const BUTTON_SIZES = ['btn-sm', 'btn-md', 'btn-lg'];

    private const MIN_PRODUCTS = 1;
    private const MAX_PRODUCTS = 24;

    private const MIN_MOBILE_COLUMNS = 1;
    private const MAX_MOBILE_COLUMNS = 3;

    private const MIN_DESKTOP_COLUMNS = 2;
    private const MAX_DESKTOP_COLUMNS = 6;

    private const MAX_SPACING = 160;

    private const DEFAULTS = [
        'KS_FEATUREDPRODUCTS_CATEGORY' => 0,
        'KS_FEATUREDPRODUCTS_COUNT' => 8,
        'KS_FEATUREDPRODUCTS_SORT' => 'position',
        'KS_FEATUREDPRODUCTS_HEADING' => 'Featured products',
        'KS_FEATUREDPRODUCTS_TEXT' => '<p>Explore featured new arrivals, customer favorites, and everyday essentials.</p>',
        'KS_FEATUREDPRODUCTS_LAYOUT' => 'carousel',
        'KS_FEATUREDPRODUCTS_MOBILE_COLUMNS' => 2,
        'KS_FEATUREDPRODUCTS_DESKTOP_COLUMNS' => 4,
        'KS_FEATUREDPRODUCTS_PARTIAL_SLIDE_MOBILE' => 1,
        'KS_FEATUREDPRODUCTS_SHOW_NAVIGATION' => 1,
        'KS_FEATUREDPRODUCTS_ALIGN_NAVIGATION' => 1,
        'KS_FEATUREDPRODUCTS_SHOW_PROGRESS' => 1,
        'KS_FEATUREDPRODUCTS_SHOW_VIEW_ALL' => 1,
        'KS_FEATUREDPRODUCTS_VIEW_ALL_LABEL' => 'View all',
        'KS_FEATUREDPRODUCTS_VIEW_ALL_STYLE' => 'btn-text-outline',
        'KS_FEATUREDPRODUCTS_VIEW_ALL_SIZE' => 'btn-md',
        'KS_FEATUREDPRODUCTS_CUSTOM_COLORS' => 0,
        'KS_FEATUREDPRODUCTS_BACKGROUND_COLOR' => '#ffffff',
        'KS_FEATUREDPRODUCTS_TEXT_COLOR' => '#0a0a0a',
        'KS_FEATUREDPRODUCTS_ACCENT_COLOR' => '#0069a9',
        'KS_FEATUREDPRODUCTS_PADDING_TOP' => 60,
        'KS_FEATUREDPRODUCTS_PADDING_BOTTOM' => 60,
    ];

    private const MULTILANG_KEYS = [
        'KS_FEATUREDPRODUCTS_HEADING',
        'KS_FEATUREDPRODUCTS_TEXT',
        'KS_FEATUREDPRODUCTS_VIEW_ALL_LABEL',
    ];

    private const BOOL_KEYS = [
        'KS_FEATUREDPRODUCTS_PARTIAL_SLIDE_MOBILE',
        'KS_FEATUREDPRODUCTS_SHOW_NAVIGATION',
        'KS_FEATUREDPRODUCTS_ALIGN_NAVIGATION',
        'KS_FEATUREDPRODUCTS_SHOW_PROGRESS',
        'KS_FEATUREDPRODUCTS_SHOW_VIEW_ALL',
        'KS_FEATUREDPRODUCTS_CUSTOM_COLORS',
    ];

    public function __construct()
    {
        $this->name = 'ks_featuredproducts';
        $this->tab = 'front_office_features';
        $this->version = '0.1.0';
        $this->author = 'KondaSoft';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->trans('KS Featured Products', [], 'Modules.Ksfeaturedproducts.Admin');
        $this->description = $this->trans('Displays featured products from a chosen category in a carousel or grid, for the KS Origin theme\'s homepage.', [], 'Modules.Ksfeaturedproducts.Admin');
        $this->ps_versions_compliancy = ['min' => '9.2.0', 'max' => _PS_VERSION_];
    }

    public function isUsingNewTranslationSystem()
    {
        return true;
    }

    public function install()
    {
        if (!parent::install() || !$this->registerHook('displayHome')) {
            return false;
        }

        $idLangDefault = (int) Configuration::get('PS_LANG_DEFAULT');
        $defaultCategory = (int) $this->context->shop->getCategory();

        foreach (self::DEFAULTS as $key => $default) {
            $multilang = in_array($key, self::MULTILANG_KEYS, true);

            if (Configuration::hasKey($key, $multilang ? $idLangDefault : null)) {
                continue;
            }

            if ($multilang) {
                $value = [];

                foreach (Language::getIDs(false) as $idLang) {
                    $value[$idLang] = $default;
                }
            } elseif ($key === 'KS_FEATUREDPRODUCTS_CATEGORY') {
                $value = $defaultCategory;
            } else {
                $value = $default;
            }

            Configuration::updateValue($key, $value, $key === 'KS_FEATUREDPRODUCTS_TEXT');
        }

        return true;
    }

    public function uninstall()
    {
        foreach (array_keys(self::DEFAULTS) as $key) {
            Configuration::deleteByName($key);
        }

        return parent::uninstall();
    }

    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitKsFeaturedProducts')) {
            $errors = $this->saveSettings();
            $output = $errors
                ? $this->displayError($errors)
                : $this->displayConfirmation($this->trans('Settings updated.', [], 'Admin.Notifications.Success'));
        }

        return $output . $this->renderForm();
    }

    public function renderWidget($hookName, array $configuration)
    {
        $variables = $this->getWidgetVariables($hookName, $configuration);

        if (empty($variables)) {
            return '';
        }

        $this->smarty->assign($variables);

        return $this->fetch(self::TEMPLATE);
    }

    public function getWidgetVariables($hookName, array $configuration)
    {
        $categoryId = $this->getCategoryId();
        $products = $this->getProducts($categoryId);

        if (empty($products)) {
            return [];
        }

        $idLang = (int) $this->context->language->id;
        $showViewAll = (bool) Configuration::get('KS_FEATUREDPRODUCTS_SHOW_VIEW_ALL');
        $viewAllLabel = trim((string) Configuration::get('KS_FEATUREDPRODUCTS_VIEW_ALL_LABEL', $idLang));
        $customColors = (bool) Configuration::get('KS_FEATUREDPRODUCTS_CUSTOM_COLORS');
        $viewAllSize = $this->getChoice('KS_FEATUREDPRODUCTS_VIEW_ALL_SIZE', self::BUTTON_SIZES);
        $mobileColumns = $this->getIntInRange('KS_FEATUREDPRODUCTS_MOBILE_COLUMNS', self::MIN_MOBILE_COLUMNS, self::MAX_MOBILE_COLUMNS);

        return [
            'featured_products' => [
                // The carousel track's id, unique per hook, as merchants can place the module in
                // several positions
                'id' => 'ks-featured-products-' . strtolower((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $hookName)) . '-track',
                'products' => $products,
                'heading' => trim((string) Configuration::get('KS_FEATUREDPRODUCTS_HEADING', $idLang)),
                'text' => trim((string) Configuration::get('KS_FEATUREDPRODUCTS_TEXT', $idLang)),
                'layout' => $this->getChoice('KS_FEATUREDPRODUCTS_LAYOUT', self::LAYOUTS),
                'mobile_columns' => $mobileColumns,
                // Tablets show at least two columns, and never fewer than phones
                'tablet_columns' => max($mobileColumns, 2),
                'desktop_columns' => $this->getIntInRange('KS_FEATUREDPRODUCTS_DESKTOP_COLUMNS', self::MIN_DESKTOP_COLUMNS, self::MAX_DESKTOP_COLUMNS),
                'partial_slide_mobile' => (bool) Configuration::get('KS_FEATUREDPRODUCTS_PARTIAL_SLIDE_MOBILE'),
                'show_navigation' => (bool) Configuration::get('KS_FEATUREDPRODUCTS_SHOW_NAVIGATION'),
                'align_navigation' => (bool) Configuration::get('KS_FEATUREDPRODUCTS_ALIGN_NAVIGATION'),
                'show_progress' => (bool) Configuration::get('KS_FEATUREDPRODUCTS_SHOW_PROGRESS'),
                'view_all_url' => ($showViewAll && $viewAllLabel !== '') ? $this->context->link->getCategoryLink($categoryId) : '',
                'view_all_label' => $viewAllLabel,
                'view_all_style' => $this->getChoice('KS_FEATUREDPRODUCTS_VIEW_ALL_STYLE', self::BUTTON_STYLES),
                'view_all_size' => $viewAllSize === 'btn-md' ? '' : $viewAllSize,
                'custom_colors' => $customColors,
                'background_color' => $customColors ? $this->hexToRgb($this->getColor('KS_FEATUREDPRODUCTS_BACKGROUND_COLOR')) : '',
                'text_color' => $customColors ? $this->hexToRgb($this->getColor('KS_FEATUREDPRODUCTS_TEXT_COLOR')) : '',
                'accent_color' => $customColors ? $this->hexToRgb($this->getColor('KS_FEATUREDPRODUCTS_ACCENT_COLOR')) : '',
                'padding_top' => $this->getIntInRange('KS_FEATUREDPRODUCTS_PADDING_TOP', 0, self::MAX_SPACING) / 16,
                'padding_bottom' => $this->getIntInRange('KS_FEATUREDPRODUCTS_PADDING_BOTTOM', 0, self::MAX_SPACING) / 16,
            ],
        ];
    }

    private function getProducts(int $categoryId): array
    {
        $category = new Category($categoryId, (int) $this->context->language->id);

        // A disabled category's page isn't found, so the section hides rather than show its
        // products and a View all link that leads nowhere
        if (!Validate::isLoadedObject($category) || !$category->active) {
            return [];
        }

        $searchProvider = new CategoryProductSearchProvider(
            $this->context->getTranslator(),
            $category
        );

        $context = new ProductSearchContext($this->context);
        $query = new ProductSearchQuery();
        $count = $this->getIntInRange('KS_FEATUREDPRODUCTS_COUNT', self::MIN_PRODUCTS, self::MAX_PRODUCTS);

        $query
            ->setResultsPerPage($count)
            ->setPage(1)
            ->setSortOrder($this->buildSortOrder());

        $result = $searchProvider->runQuery($context, $query);
        $rawProducts = $result->getProducts();

        if (empty($rawProducts)) {
            return [];
        }

        $assembler = new ProductAssembler($this->context);
        $presenterFactory = new ProductPresenterFactory($this->context);
        $presentationSettings = $presenterFactory->getPresentationSettings();
        $presenter = new ProductListingPresenter(
            new ImageRetriever($this->context->link),
            $this->context->link,
            new PriceFormatter(),
            new ProductColorsRetriever(),
            $this->context->getTranslator()
        );

        $products = [];

        foreach ($assembler->assembleProducts($rawProducts) as $rawProduct) {
            $products[] = $presenter->present(
                $presentationSettings,
                $rawProduct,
                $this->context->language
            );
        }

        return $products;
    }

    private function buildSortOrder(): SortOrder
    {
        $sort = $this->getChoice('KS_FEATUREDPRODUCTS_SORT', self::SORT_ORDERS);

        switch ($sort) {
            case 'date_add':
                return new SortOrder('product', 'date_add', 'desc');
            case 'sales':
                return new SortOrder('product', 'sales', 'desc');
            case 'price_asc':
                return new SortOrder('product', 'price', 'asc');
            case 'price_desc':
                return new SortOrder('product', 'price', 'desc');
            case 'random':
                return SortOrder::random();
            default:
                return new SortOrder('product', 'position', 'asc');
        }
    }

    private function saveSettings(): array
    {
        $errors = [];
        $values = [];

        foreach (self::MULTILANG_KEYS as $key) {
            foreach (Language::getIDs(false) as $idLang) {
                $values[$key][$idLang] = trim((string) Tools::getValue($key . '_' . $idLang));
            }
        }

        foreach ($values['KS_FEATUREDPRODUCTS_TEXT'] as $text) {
            if (!Validate::isCleanHtml($text)) {
                $errors['text'] = $this->trans('The description can\'t contain scripts.', [], 'Modules.Ksfeaturedproducts.Admin');
            }
        }

        $categoryId = (int) Tools::getValue('KS_FEATUREDPRODUCTS_CATEGORY');
        if ($categoryId <= 0 || !Category::categoryExists($categoryId)) {
            $errors['category'] = $this->trans('Choose a valid category.', [], 'Modules.Ksfeaturedproducts.Admin');
        } else {
            $values['KS_FEATUREDPRODUCTS_CATEGORY'] = $categoryId;
        }

        $ranges = [
            'KS_FEATUREDPRODUCTS_COUNT' => [self::MIN_PRODUCTS, self::MAX_PRODUCTS, $this->trans('Enter the number of products from %min% to %max%.', ['%min%' => self::MIN_PRODUCTS, '%max%' => self::MAX_PRODUCTS], 'Modules.Ksfeaturedproducts.Admin')],
            'KS_FEATUREDPRODUCTS_MOBILE_COLUMNS' => [self::MIN_MOBILE_COLUMNS, self::MAX_MOBILE_COLUMNS, $this->trans('Enter mobile columns from %min% to %max%.', ['%min%' => self::MIN_MOBILE_COLUMNS, '%max%' => self::MAX_MOBILE_COLUMNS], 'Modules.Ksfeaturedproducts.Admin')],
            'KS_FEATUREDPRODUCTS_DESKTOP_COLUMNS' => [self::MIN_DESKTOP_COLUMNS, self::MAX_DESKTOP_COLUMNS, $this->trans('Enter desktop columns from %min% to %max%.', ['%min%' => self::MIN_DESKTOP_COLUMNS, '%max%' => self::MAX_DESKTOP_COLUMNS], 'Modules.Ksfeaturedproducts.Admin')],
            'KS_FEATUREDPRODUCTS_PADDING_TOP' => [0, self::MAX_SPACING, $this->trans('Enter spacing as a whole number of pixels from 0 to %max%.', ['%max%' => self::MAX_SPACING], 'Modules.Ksfeaturedproducts.Admin')],
            'KS_FEATUREDPRODUCTS_PADDING_BOTTOM' => [0, self::MAX_SPACING, $this->trans('Enter spacing as a whole number of pixels from 0 to %max%.', ['%max%' => self::MAX_SPACING], 'Modules.Ksfeaturedproducts.Admin')],
        ];

        foreach ($ranges as $key => [$min, $max, $message]) {
            $raw = trim((string) Tools::getValue($key));

            if (!$this->isIntInRange($raw, $min, $max)) {
                $errors[$key] = $message;
            } else {
                $values[$key] = (int) $raw;
            }
        }

        $choices = [
            'KS_FEATUREDPRODUCTS_SORT' => self::SORT_ORDERS,
            'KS_FEATUREDPRODUCTS_LAYOUT' => self::LAYOUTS,
            'KS_FEATUREDPRODUCTS_VIEW_ALL_STYLE' => self::BUTTON_STYLES,
            'KS_FEATUREDPRODUCTS_VIEW_ALL_SIZE' => self::BUTTON_SIZES,
        ];

        foreach ($choices as $key => $options) {
            $values[$key] = (string) Tools::getValue($key);

            if (!in_array($values[$key], $options, true)) {
                $errors['choice'] = $this->trans('Choose valid options from the lists.', [], 'Modules.Ksfeaturedproducts.Admin');
            }
        }

        foreach (self::BOOL_KEYS as $key) {
            $values[$key] = (int) (bool) Tools::getValue($key);
        }

        foreach (['KS_FEATUREDPRODUCTS_BACKGROUND_COLOR', 'KS_FEATUREDPRODUCTS_TEXT_COLOR', 'KS_FEATUREDPRODUCTS_ACCENT_COLOR'] as $key) {
            $values[$key] = strtolower(trim((string) Tools::getValue($key)));

            if (!$this->isHexColor($values[$key])) {
                $errors['color'] = $this->trans('Enter colors as hex codes, such as #0a0a0a.', [], 'Modules.Ksfeaturedproducts.Admin');
            }
        }

        if ($errors) {
            return array_values($errors);
        }

        foreach ($values as $key => $value) {
            Configuration::updateValue($key, $value, $key === 'KS_FEATUREDPRODUCTS_TEXT');
        }

        return [];
    }

    private function renderForm(): string
    {
        $submit = ['title' => $this->trans('Save', [], 'Admin.Actions')];
        $yesNo = [
            ['id' => 'active_on', 'value' => 1, 'label' => $this->trans('Yes', [], 'Admin.Global')],
            ['id' => 'active_off', 'value' => 0, 'label' => $this->trans('No', [], 'Admin.Global')],
        ];
        $sortOptions = [
            ['id' => 'position', 'name' => $this->trans('Category position', [], 'Modules.Ksfeaturedproducts.Admin')],
            ['id' => 'date_add', 'name' => $this->trans('Newest first', [], 'Modules.Ksfeaturedproducts.Admin')],
            ['id' => 'sales', 'name' => $this->trans('Best selling', [], 'Modules.Ksfeaturedproducts.Admin')],
            ['id' => 'price_asc', 'name' => $this->trans('Price, low to high', [], 'Modules.Ksfeaturedproducts.Admin')],
            ['id' => 'price_desc', 'name' => $this->trans('Price, high to low', [], 'Modules.Ksfeaturedproducts.Admin')],
            ['id' => 'random', 'name' => $this->trans('Random', [], 'Modules.Ksfeaturedproducts.Admin')],
        ];
        $layoutOptions = [
            ['id' => 'carousel', 'name' => $this->trans('Carousel', [], 'Modules.Ksfeaturedproducts.Admin')],
            ['id' => 'grid', 'name' => $this->trans('Grid', [], 'Modules.Ksfeaturedproducts.Admin')],
        ];
        $buttonStyles = [
            ['id' => 'btn-accent-solid', 'name' => $this->trans('Accent, solid', [], 'Modules.Ksfeaturedproducts.Admin')],
            ['id' => 'btn-accent-outline', 'name' => $this->trans('Accent, outline', [], 'Modules.Ksfeaturedproducts.Admin')],
            ['id' => 'btn-text-solid', 'name' => $this->trans('Text color, solid', [], 'Modules.Ksfeaturedproducts.Admin')],
            ['id' => 'btn-text-outline', 'name' => $this->trans('Text color, outline', [], 'Modules.Ksfeaturedproducts.Admin')],
            ['id' => 'btn-surface', 'name' => $this->trans('Surface', [], 'Modules.Ksfeaturedproducts.Admin')],
        ];
        $buttonSizes = [
            ['id' => 'btn-sm', 'name' => $this->trans('Small', [], 'Modules.Ksfeaturedproducts.Admin')],
            ['id' => 'btn-md', 'name' => $this->trans('Medium', [], 'Modules.Ksfeaturedproducts.Admin')],
            ['id' => 'btn-lg', 'name' => $this->trans('Large', [], 'Modules.Ksfeaturedproducts.Admin')],
        ];

        $selectedCategory = (int) Tools::getValue('KS_FEATUREDPRODUCTS_CATEGORY', $this->getCategoryId());

        $forms = [
            [
                'form' => [
                    'legend' => [
                        'title' => $this->trans('Products', [], 'Modules.Ksfeaturedproducts.Admin'),
                        'icon' => 'icon-tags',
                    ],
                    'input' => [
                        [
                            'type' => 'categories',
                            'label' => $this->trans('Category', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'KS_FEATUREDPRODUCTS_CATEGORY',
                            'tree' => [
                                'id' => 'ks_featuredproducts_category',
                                'selected_categories' => [$selectedCategory],
                            ],
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Products to show', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'KS_FEATUREDPRODUCTS_COUNT',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('From %min% to %max% products (default: 8).', ['%min%' => self::MIN_PRODUCTS, '%max%' => self::MAX_PRODUCTS], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Sort order', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'KS_FEATUREDPRODUCTS_SORT',
                            'options' => ['query' => $sortOptions, 'id' => 'id', 'name' => 'name'],
                        ],
                    ],
                    'submit' => $submit,
                ],
            ],
            [
                'form' => [
                    'legend' => [
                        'title' => $this->trans('Content', [], 'Modules.Ksfeaturedproducts.Admin'),
                        'icon' => 'icon-font',
                    ],
                    'input' => [
                        [
                            'type' => 'text',
                            'label' => $this->trans('Heading', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'KS_FEATUREDPRODUCTS_HEADING',
                            'lang' => true,
                            'desc' => $this->trans('Leave empty to hide the heading.', [], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'textarea',
                            'label' => $this->trans('Description', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'KS_FEATUREDPRODUCTS_TEXT',
                            'lang' => true,
                            'autoload_rte' => true,
                            'desc' => $this->trans('Optional short intro shown below the heading.', [], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                    ],
                    'submit' => $submit,
                ],
            ],
            [
                'form' => [
                    'legend' => [
                        'title' => $this->trans('Layout & carousel', [], 'Modules.Ksfeaturedproducts.Admin'),
                        'icon' => 'icon-columns',
                    ],
                    'input' => [
                        [
                            'type' => 'select',
                            'label' => $this->trans('Layout', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'KS_FEATUREDPRODUCTS_LAYOUT',
                            'options' => ['query' => $layoutOptions, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Mobile columns', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'KS_FEATUREDPRODUCTS_MOBILE_COLUMNS',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('From %min% to %max% columns on phones. Tablets show 2 columns, or 3 when phones do.', ['%min%' => self::MIN_MOBILE_COLUMNS, '%max%' => self::MAX_MOBILE_COLUMNS], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Desktop columns', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'KS_FEATUREDPRODUCTS_DESKTOP_COLUMNS',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('From %min% to %max% columns on screens from 1200 pixels wide.', ['%min%' => self::MIN_DESKTOP_COLUMNS, '%max%' => self::MAX_DESKTOP_COLUMNS], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Show part of the next product on mobile', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'KS_FEATUREDPRODUCTS_PARTIAL_SLIDE_MOBILE',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Carousel layout only. Reveals the edge of the next card on phones.', [], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Show navigation buttons', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'KS_FEATUREDPRODUCTS_SHOW_NAVIGATION',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Carousel layout only. Previous and next arrows on screens from 600 pixels wide.', [], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Align navigation to card image', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'KS_FEATUREDPRODUCTS_ALIGN_NAVIGATION',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Centers navigation arrows vertically against the product image instead of the full card.', [], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Show progress bar', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'KS_FEATUREDPRODUCTS_SHOW_PROGRESS',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Carousel layout only. Thin scroll indicator below the cards.', [], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                    ],
                    'submit' => $submit,
                ],
            ],
            [
                'form' => [
                    'legend' => [
                        'title' => $this->trans('View all button', [], 'Modules.Ksfeaturedproducts.Admin'),
                        'icon' => 'icon-link',
                    ],
                    'input' => [
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Show button', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'KS_FEATUREDPRODUCTS_SHOW_VIEW_ALL',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Links to the selected category page.', [], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Button label', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'KS_FEATUREDPRODUCTS_VIEW_ALL_LABEL',
                            'lang' => true,
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Button style', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'KS_FEATUREDPRODUCTS_VIEW_ALL_STYLE',
                            'options' => ['query' => $buttonStyles, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Button size', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'KS_FEATUREDPRODUCTS_VIEW_ALL_SIZE',
                            'options' => ['query' => $buttonSizes, 'id' => 'id', 'name' => 'name'],
                        ],
                    ],
                    'submit' => $submit,
                ],
            ],
            [
                'form' => [
                    'legend' => [
                        'title' => $this->trans('Colors & spacing', [], 'Modules.Ksfeaturedproducts.Admin'),
                        'icon' => 'icon-tint',
                    ],
                    'input' => [
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Use custom colors', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'KS_FEATUREDPRODUCTS_CUSTOM_COLORS',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('When off, the section inherits the theme\'s global colors from KS Origin.', [], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Background color', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'KS_FEATUREDPRODUCTS_BACKGROUND_COLOR',
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Text color', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'KS_FEATUREDPRODUCTS_TEXT_COLOR',
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Accent color', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'KS_FEATUREDPRODUCTS_ACCENT_COLOR',
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Top spacing', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'KS_FEATUREDPRODUCTS_PADDING_TOP',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Bottom spacing', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'KS_FEATUREDPRODUCTS_PADDING_BOTTOM',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('From 0 to %max% pixels. Phones show three quarters of it.', ['%max%' => self::MAX_SPACING], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                    ],
                    'submit' => $submit,
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->table = $this->table;
        $helper->identifier = $this->identifier;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->submit_action = 'submitKsFeaturedProducts';
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->tpl_vars = [
            'fields_value' => $this->getFormValues(),
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => (int) $this->context->language->id,
        ];

        return $helper->generateForm($forms);
    }

    private function getFormValues(): array
    {
        $values = [];

        foreach (array_keys(self::DEFAULTS) as $key) {
            if (in_array($key, self::MULTILANG_KEYS, true)) {
                foreach (Language::getIDs(false) as $idLang) {
                    $values[$key][$idLang] = Tools::getValue($key . '_' . $idLang, Configuration::get($key, $idLang));
                }
            } elseif ($key === 'KS_FEATUREDPRODUCTS_CATEGORY') {
                $values[$key] = (int) Tools::getValue($key, $this->getCategoryId());
            } else {
                $values[$key] = Tools::getValue($key, Configuration::get($key));
            }
        }

        return $values;
    }

    private function getCategoryId(): int
    {
        $saved = (int) Configuration::get('KS_FEATUREDPRODUCTS_CATEGORY');

        return $saved > 0 ? $saved : (int) $this->context->shop->getCategory();
    }

    private function getChoice(string $key, array $allowed): string
    {
        $value = (string) Configuration::get($key);

        return in_array($value, $allowed, true) ? $value : (string) self::DEFAULTS[$key];
    }

    private function getIntInRange(string $key, int $min, int $max): int
    {
        $raw = (string) Configuration::get($key);

        if (!$this->isIntInRange($raw, $min, $max)) {
            return (int) self::DEFAULTS[$key];
        }

        return (int) $raw;
    }

    private function isIntInRange(string $value, int $min, int $max): bool
    {
        if (!preg_match('/^\d+$/', $value)) {
            return false;
        }

        $number = (int) $value;

        return $number >= $min && $number <= $max;
    }

    private function getColor(string $key): string
    {
        $value = strtolower(trim((string) Configuration::get($key)));

        return $this->isHexColor($value) ? $value : (string) self::DEFAULTS[$key];
    }

    private function isHexColor(string $value): bool
    {
        return (bool) preg_match('/^#[0-9a-f]{6}$/', $value);
    }

    private function hexToRgb(string $hex): string
    {
        return sprintf(
            '%d %d %d',
            hexdec(substr($hex, 1, 2)),
            hexdec(substr($hex, 3, 2)),
            hexdec(substr($hex, 5, 2))
        );
    }
}
