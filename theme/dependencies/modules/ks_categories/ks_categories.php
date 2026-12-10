<?php
/**
 * KS Categories: displays chosen store categories with their cover images in a responsive grid
 * or horizontal carousel on the homepage (displayHome). Its settings (Modules > KS Categories >
 * Configure) control the selected categories and their order, per-language heading and
 * description, grid/carousel layout and columns, carousel options, card image ratio and
 * alignment, the product count, the background (the theme's surface color or custom colors),
 * and top/bottom spacing.
 *
 * The output is cached per language, shop, and customer group, and cleared when settings,
 * categories, or products change. config/theme.yml loads assets/css/categories.css on the
 * homepage; when a merchant places the module on another hook, the module loads it on every page
 * (actionFrontControllerSetMedia).
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

use PrestaShop\PrestaShop\Adapter\Image\ImageRetriever;
use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

class Ks_Categories extends Module implements WidgetInterface
{
    private const TEMPLATE = 'module:ks_categories/views/templates/hook/categories.tpl';

    private const LAYOUTS = ['grid', 'carousel'];

    private const IMAGE_RATIOS = ['adapt', 'square', 'landscape', 'widescreen', 'portrait'];

    private const TEXT_ALIGNMENTS = ['left', 'center', 'right'];

    private const MIN_MOBILE_COLUMNS = 1;
    private const MAX_MOBILE_COLUMNS = 3;

    private const MIN_DESKTOP_COLUMNS = 2;
    private const MAX_DESKTOP_COLUMNS = 6;

    private const MAX_SPACING = 160;

    private const MAX_POSITION = 999;

    // The smallest image size worth offering in the cards' srcset (small_default is 98px)
    private const MIN_IMAGE_WIDTH = 150;

    private const HOOKS = [
        'displayHome',
        'actionFrontControllerSetMedia',
        'actionCategoryAdd',
        'actionCategoryUpdate',
        'actionCategoryDelete',
        'actionProductAdd',
        'actionProductUpdate',
        'actionProductDelete',
    ];

    private const DEFAULTS = [
        'KS_CATEGORIES_IDS' => '',
        'KS_CATEGORIES_HEADING' => 'Shop by category',
        'KS_CATEGORIES_TEXT' => '<p>Explore categories created to help shoppers find the products that suit them best.</p>',
        'KS_CATEGORIES_LAYOUT' => 'grid',
        'KS_CATEGORIES_MOBILE_COLUMNS' => 2,
        'KS_CATEGORIES_DESKTOP_COLUMNS' => 3,
        'KS_CATEGORIES_PARTIAL_SLIDE_MOBILE' => 1,
        'KS_CATEGORIES_SHOW_NAVIGATION' => 1,
        'KS_CATEGORIES_ALIGN_NAVIGATION' => 1,
        'KS_CATEGORIES_SHOW_PROGRESS' => 1,
        'KS_CATEGORIES_IMAGE_RATIO' => 'square',
        'KS_CATEGORIES_TEXT_ALIGNMENT' => 'left',
        'KS_CATEGORIES_SHOW_PRODUCT_COUNT' => 0,
        'KS_CATEGORIES_SURFACE_BACKGROUND' => 1,
        'KS_CATEGORIES_CUSTOM_COLORS' => 0,
        'KS_CATEGORIES_BACKGROUND_COLOR' => '#f6f6f6',
        'KS_CATEGORIES_TEXT_COLOR' => '#0a0a0a',
        'KS_CATEGORIES_ACCENT_COLOR' => '#0069a9',
        'KS_CATEGORIES_PADDING_TOP' => 60,
        'KS_CATEGORIES_PADDING_BOTTOM' => 60,
    ];

    private const MULTILANG_KEYS = [
        'KS_CATEGORIES_HEADING',
        'KS_CATEGORIES_TEXT',
    ];

    private const BOOL_KEYS = [
        'KS_CATEGORIES_PARTIAL_SLIDE_MOBILE',
        'KS_CATEGORIES_SHOW_NAVIGATION',
        'KS_CATEGORIES_ALIGN_NAVIGATION',
        'KS_CATEGORIES_SHOW_PROGRESS',
        'KS_CATEGORIES_SHOW_PRODUCT_COUNT',
        'KS_CATEGORIES_SURFACE_BACKGROUND',
        'KS_CATEGORIES_CUSTOM_COLORS',
    ];

    public function __construct()
    {
        $this->name = 'ks_categories';
        $this->tab = 'front_office_features';
        $this->version = '0.1.0';
        $this->author = 'KondaSoft';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->trans('KS Categories', [], 'Modules.Kscategories.Admin');
        $this->description = $this->trans('Displays chosen store categories with their images in a grid or carousel, for the KS Origin theme\'s homepage.', [], 'Modules.Kscategories.Admin');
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

        // Keeps settings the shop already has. hasKey() sees a value per language only when
        // given a language.
        $idLangDefault = (int) Configuration::get('PS_LANG_DEFAULT');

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
            } elseif ($key === 'KS_CATEGORIES_IDS') {
                $value = implode(',', $this->getDefaultCategoryIds());
            } else {
                $value = $default;
            }

            Configuration::updateValue($key, $value, $key === 'KS_CATEGORIES_TEXT');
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

        if (Tools::isSubmit('submitKsCategories')) {
            $errors = $this->saveSettings();
            $output = $errors
                ? $this->displayError($errors)
                : $this->displayConfirmation($this->trans('Settings updated.', [], 'Admin.Notifications.Success'));
        }

        return $output . $this->renderForm();
    }

    public function renderWidget($hookName, array $configuration)
    {
        // The template's carousel id depends on the hook
        $cacheId = $this->getCacheId('ks_categories|' . $this->getHookSlug((string) $hookName));

        if (!$this->isCached(self::TEMPLATE, $cacheId)) {
            $variables = $this->getWidgetVariables($hookName, $configuration);

            if (empty($variables)) {
                return '';
            }

            $this->smarty->assign($variables);
        }

        return $this->fetch(self::TEMPLATE, $cacheId);
    }

    public function getWidgetVariables($hookName, array $configuration)
    {
        $categories = $this->getCategories();

        if (empty($categories)) {
            return [];
        }

        $idLang = (int) $this->context->language->id;
        $customColors = (bool) Configuration::get('KS_CATEGORIES_CUSTOM_COLORS');
        $mobileColumns = $this->getIntInRange('KS_CATEGORIES_MOBILE_COLUMNS', self::MIN_MOBILE_COLUMNS, self::MAX_MOBILE_COLUMNS);
        // Tablets show at least two columns, and never fewer than phones
        $tabletColumns = max($mobileColumns, 2);
        $desktopColumns = $this->getIntInRange('KS_CATEGORIES_DESKTOP_COLUMNS', self::MIN_DESKTOP_COLUMNS, self::MAX_DESKTOP_COLUMNS);

        return [
            'ks_categories' => [
                // The carousel track's id, unique per hook, as merchants can place the module in
                // several positions
                'id' => 'ks-categories-' . $this->getHookSlug((string) $hookName) . '-track',
                'categories' => $categories,
                'heading' => trim((string) Configuration::get('KS_CATEGORIES_HEADING', $idLang)),
                'text' => trim((string) Configuration::get('KS_CATEGORIES_TEXT', $idLang)),
                'layout' => $this->getChoice('KS_CATEGORIES_LAYOUT', self::LAYOUTS),
                'mobile_columns' => $mobileColumns,
                'tablet_columns' => $tabletColumns,
                'desktop_columns' => $desktopColumns,
                // The images' sizes attribute: the share of the screen's width a card takes
                'image_sizes' => sprintf(
                    '(min-width: 1200px) %dvw, (min-width: 600px) %dvw, %dvw',
                    (int) ceil(100 / $desktopColumns),
                    (int) ceil(100 / $tabletColumns),
                    (int) ceil(100 / $mobileColumns)
                ),
                'partial_slide_mobile' => (bool) Configuration::get('KS_CATEGORIES_PARTIAL_SLIDE_MOBILE'),
                'show_navigation' => (bool) Configuration::get('KS_CATEGORIES_SHOW_NAVIGATION'),
                'align_navigation' => (bool) Configuration::get('KS_CATEGORIES_ALIGN_NAVIGATION'),
                'show_progress' => (bool) Configuration::get('KS_CATEGORIES_SHOW_PROGRESS'),
                'image_ratio' => $this->getChoice('KS_CATEGORIES_IMAGE_RATIO', self::IMAGE_RATIOS),
                'text_alignment' => $this->getChoice('KS_CATEGORIES_TEXT_ALIGNMENT', self::TEXT_ALIGNMENTS),
                'show_product_count' => (bool) Configuration::get('KS_CATEGORIES_SHOW_PRODUCT_COUNT'),
                'surface_background' => !$customColors && (bool) Configuration::get('KS_CATEGORIES_SURFACE_BACKGROUND'),
                'custom_colors' => $customColors,
                'background_color' => $customColors ? $this->hexToRgb($this->getColor('KS_CATEGORIES_BACKGROUND_COLOR')) : '',
                'text_color' => $customColors ? $this->hexToRgb($this->getColor('KS_CATEGORIES_TEXT_COLOR')) : '',
                'accent_color' => $customColors ? $this->hexToRgb($this->getColor('KS_CATEGORIES_ACCENT_COLOR')) : '',
                'padding_top' => $this->getIntInRange('KS_CATEGORIES_PADDING_TOP', 0, self::MAX_SPACING) / 16,
                'padding_bottom' => $this->getIntInRange('KS_CATEGORIES_PADDING_BOTTOM', 0, self::MAX_SPACING) / 16,
            ],
        ];
    }

    /**
     * Loads categories.css on every page while the module is placed on a display hook other than
     * displayHome (config/theme.yml loads it on the homepage). Same id and priority as theme.yml,
     * which the stylesheet allowlist (templates/_partials/stylesheets.tpl) lets through.
     */
    public function hookActionFrontControllerSetMedia()
    {
        if (!$this->context->controller instanceof FrontController || !$this->isPlacedOutsideHome()) {
            return;
        }

        $this->context->controller->registerStylesheet('theme-categories', '/assets/css/categories.css', ['media' => 'all', 'priority' => 61]);
    }

    public function hookActionCategoryAdd()
    {
        $this->_clearCache(self::TEMPLATE);
    }

    public function hookActionCategoryUpdate()
    {
        $this->_clearCache(self::TEMPLATE);
    }

    public function hookActionCategoryDelete()
    {
        $this->_clearCache(self::TEMPLATE);
    }

    // Product changes can change the cards' product counts
    public function hookActionProductAdd()
    {
        $this->_clearCache(self::TEMPLATE);
    }

    public function hookActionProductUpdate()
    {
        $this->_clearCache(self::TEMPLATE);
    }

    public function hookActionProductDelete()
    {
        $this->_clearCache(self::TEMPLATE);
    }

    /**
     * Whether the module is attached, in the current shop, to a display hook other than
     * displayHome.
     */
    private function isPlacedOutsideHome(): bool
    {
        static $placed = null;

        if ($placed === null) {
            $placed = (bool) Db::getInstance()->getValue(
                'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'hook_module` hm
                INNER JOIN `' . _DB_PREFIX_ . 'hook` h ON h.`id_hook` = hm.`id_hook`
                WHERE hm.`id_module` = ' . (int) $this->id . '
                AND hm.`id_shop` = ' . (int) $this->context->shop->id . '
                AND h.`name` LIKE \'display%\'
                AND h.`name` != \'displayHome\''
            );
        }

        return $placed;
    }

    /**
     * The hook's name in lowercase letters and digits, for ids and cache ids.
     */
    private function getHookSlug(string $hookName): string
    {
        return strtolower((string) preg_replace('/[^A-Za-z0-9]/', '', $hookName));
    }

    /**
     * Picks up to 6 direct active children of Home on install, preferring those that have a cover
     * image so the section looks complete right away.
     */
    private function getDefaultCategoryIds(): array
    {
        $idLang = (int) Configuration::get('PS_LANG_DEFAULT');
        $homeCategory = new Category((int) $this->context->shop->getCategory(), $idLang);
        $children = $homeCategory->getSubCategories($idLang, true);

        if (empty($children)) {
            return [];
        }

        $withImage = [];
        $fallback = [];

        foreach ($children as $child) {
            $id = (int) $child['id_category'];
            $fallback[] = $id;

            if (file_exists(_PS_CAT_IMG_DIR_ . $id . '.jpg')) {
                $withImage[] = $id;
            }
        }

        $chosen = !empty($withImage) ? $withImage : $fallback;

        return array_slice($chosen, 0, 6);
    }

    /**
     * The selected categories' ids, in the merchant's order.
     */
    private function getSelectedCategoryIds(): array
    {
        $raw = trim((string) Configuration::get('KS_CATEGORIES_IDS'));

        if ($raw === '') {
            return [];
        }

        $ids = array_map('intval', explode(',', $raw));

        return array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
    }

    private function getCategories(): array
    {
        $ids = $this->getSelectedCategoryIds();

        if (empty($ids)) {
            return [];
        }

        $idLang = (int) $this->context->language->id;
        $idShop = (int) $this->context->shop->id;
        $idCustomer = (int) $this->context->customer->id;
        $imageRetriever = new ImageRetriever($this->context->link);
        $categories = [];

        foreach ($ids as $idCategory) {
            $category = new Category($idCategory, $idLang, $idShop);

            if (!Validate::isLoadedObject($category)
                || !$category->active
                || !$category->isAssociatedToShop($idShop)
                || !$category->checkAccess($idCustomer)) {
                continue;
            }

            $categories[$idCategory] = [
                'id' => $idCategory,
                'name' => $category->name,
                'url' => $this->context->link->getCategoryLink($category),
                'image' => $category->id_image ? $this->getCardImage($imageRetriever->getImage($category, $category->id_image)) : null,
                'product_count' => null,
            ];
        }

        if ($categories && Configuration::get('KS_CATEGORIES_SHOW_PRODUCT_COUNT')) {
            foreach ($this->getProductCounts(array_keys($categories)) as $idCategory => $count) {
                $categories[$idCategory]['product_count'] = $count;
            }
        }

        return array_values($categories);
    }

    /**
     * The card's image from ImageRetriever's data: the category_cover size (the largest when the
     * theme has none), and a srcset of the category sizes from MIN_IMAGE_WIDTH up.
     */
    private function getCardImage(?array $image): ?array
    {
        if (empty($image['bySize'])) {
            return null;
        }

        $sizes = array_filter(
            $image['bySize'],
            static fn (array $size): bool => !empty($size['url']) && (int) $size['width'] >= self::MIN_IMAGE_WIDTH
        );

        if (!$sizes) {
            return null;
        }

        uasort($sizes, static fn (array $a, array $b): int => (int) $a['width'] <=> (int) $b['width']);
        $cover = $sizes['category_cover'] ?? end($sizes);

        $srcset = [];

        foreach ($sizes as $size) {
            $srcset[(int) $size['width']] = $size['url'] . ' ' . (int) $size['width'] . 'w';
        }

        return [
            'src' => $cover['url'],
            'srcset' => implode(', ', $srcset),
            'width' => (int) $cover['width'],
            'height' => (int) $cover['height'],
        ];
    }

    /**
     * The number of active, visible products in each category, in one query. Includes the
     * products of subcategories when the category pages do (Faceted search's "Show products from
     * subcategories"), so the count matches the page it links to.
     *
     * @param int[] $ids
     *
     * @return array<int, int>
     */
    private function getProductCounts(array $ids): array
    {
        $fullTree = Module::isEnabled('ps_facetedsearch') && Configuration::get('PS_LAYERED_FULL_TREE');
        $categoryJoin = $fullTree
            ? 'c.`nleft` >= parent.`nleft` AND c.`nright` <= parent.`nright` AND c.`active` = 1'
            : 'c.`id_category` = parent.`id_category`';

        $rows = Db::getInstance()->executeS(
            'SELECT parent.`id_category`, COUNT(DISTINCT cp.`id_product`) AS total
            FROM `' . _DB_PREFIX_ . 'category` parent
            INNER JOIN `' . _DB_PREFIX_ . 'category` c ON ' . $categoryJoin . '
            INNER JOIN `' . _DB_PREFIX_ . 'category_product` cp ON cp.`id_category` = c.`id_category`
            INNER JOIN `' . _DB_PREFIX_ . 'product_shop` ps ON ps.`id_product` = cp.`id_product`
                AND ps.`id_shop` = ' . (int) $this->context->shop->id . '
                AND ps.`active` = 1
                AND ps.`visibility` IN (\'both\', \'catalog\')
            WHERE parent.`id_category` IN (' . implode(',', array_map('intval', $ids)) . ')
            GROUP BY parent.`id_category`'
        );

        $counts = array_fill_keys($ids, 0);

        foreach ($rows ?: [] as $row) {
            $counts[(int) $row['id_category']] = (int) $row['total'];
        }

        return $counts;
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

        foreach ($values['KS_CATEGORIES_TEXT'] as $text) {
            if (!Validate::isCleanHtml($text)) {
                $errors['text'] = $this->trans('The description can\'t contain scripts.', [], 'Modules.Kscategories.Admin');
            }
        }

        // The ticked categories, sorted by the positions entered (those without one, newly ticked,
        // go last, in the tree's order)
        $submittedIds = Tools::getValue('KS_CATEGORIES_IDS');
        $positions = Tools::getValue('KS_CATEGORIES_POSITION');
        $positions = is_array($positions) ? $positions : [];
        $ordered = [];

        if (is_array($submittedIds)) {
            foreach (array_values(array_unique(array_map('intval', $submittedIds))) as $index => $id) {
                if ($id <= 0 || !Category::categoryExists($id)) {
                    continue;
                }

                $position = PHP_INT_MAX;
                $rawPosition = trim((string) ($positions[$id] ?? ''));

                if ($rawPosition !== '') {
                    if ($this->isIntInRange($rawPosition, 1, self::MAX_POSITION)) {
                        $position = (int) $rawPosition;
                    } else {
                        $errors['position'] = $this->trans('Enter the order as whole numbers from 1 to %max%.', ['%max%' => self::MAX_POSITION], 'Modules.Kscategories.Admin');
                    }
                }

                $ordered[] = ['id' => $id, 'position' => $position, 'index' => $index];
            }
        }

        usort($ordered, static fn (array $a, array $b): int => [$a['position'], $a['index']] <=> [$b['position'], $b['index']]);
        $values['KS_CATEGORIES_IDS'] = implode(',', array_column($ordered, 'id'));

        $ranges = [
            'KS_CATEGORIES_MOBILE_COLUMNS' => [self::MIN_MOBILE_COLUMNS, self::MAX_MOBILE_COLUMNS, $this->trans('Enter mobile columns from %min% to %max%.', ['%min%' => self::MIN_MOBILE_COLUMNS, '%max%' => self::MAX_MOBILE_COLUMNS], 'Modules.Kscategories.Admin')],
            'KS_CATEGORIES_DESKTOP_COLUMNS' => [self::MIN_DESKTOP_COLUMNS, self::MAX_DESKTOP_COLUMNS, $this->trans('Enter desktop columns from %min% to %max%.', ['%min%' => self::MIN_DESKTOP_COLUMNS, '%max%' => self::MAX_DESKTOP_COLUMNS], 'Modules.Kscategories.Admin')],
            'KS_CATEGORIES_PADDING_TOP' => [0, self::MAX_SPACING, $this->trans('Enter spacing as a whole number of pixels from 0 to %max%.', ['%max%' => self::MAX_SPACING], 'Modules.Kscategories.Admin')],
            'KS_CATEGORIES_PADDING_BOTTOM' => [0, self::MAX_SPACING, $this->trans('Enter spacing as a whole number of pixels from 0 to %max%.', ['%max%' => self::MAX_SPACING], 'Modules.Kscategories.Admin')],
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
            'KS_CATEGORIES_LAYOUT' => self::LAYOUTS,
            'KS_CATEGORIES_IMAGE_RATIO' => self::IMAGE_RATIOS,
            'KS_CATEGORIES_TEXT_ALIGNMENT' => self::TEXT_ALIGNMENTS,
        ];

        foreach ($choices as $key => $options) {
            $values[$key] = (string) Tools::getValue($key);

            if (!in_array($values[$key], $options, true)) {
                $errors['choice'] = $this->trans('Choose valid options from the lists.', [], 'Modules.Kscategories.Admin');
            }
        }

        foreach (self::BOOL_KEYS as $key) {
            $values[$key] = (int) (bool) Tools::getValue($key);
        }

        foreach (['KS_CATEGORIES_BACKGROUND_COLOR', 'KS_CATEGORIES_TEXT_COLOR', 'KS_CATEGORIES_ACCENT_COLOR'] as $key) {
            $values[$key] = strtolower(trim((string) Tools::getValue($key)));

            if (!$this->isHexColor($values[$key])) {
                $errors['color'] = $this->trans('Enter colors as hex codes, such as #f6f6f6.', [], 'Modules.Kscategories.Admin');
            }
        }

        if ($errors) {
            return array_values($errors);
        }

        foreach ($values as $key => $value) {
            Configuration::updateValue($key, $value, $key === 'KS_CATEGORIES_TEXT');
        }

        $this->_clearCache(self::TEMPLATE);

        return [];
    }

    /**
     * The Order field: the selected categories, in their saved order, each with a position input
     * (KS_CATEGORIES_POSITION[id]).
     */
    private function renderOrderField(array $ids): string
    {
        if (!$ids) {
            return '<p class="help-block">' . htmlspecialchars($this->trans('Tick categories above and save; then set their order here.', [], 'Modules.Kscategories.Admin'), ENT_QUOTES, 'UTF-8') . '</p>';
        }

        $idLang = (int) $this->context->language->id;
        $rows = '';

        foreach ($ids as $index => $id) {
            $category = new Category((int) $id, $idLang);

            if (!Validate::isLoadedObject($category)) {
                continue;
            }

            $rows .= '<tr>'
                . '<td class="fixed-width-sm"><input type="text" class="form-control fixed-width-xs" name="KS_CATEGORIES_POSITION[' . (int) $id . ']" value="' . ($index + 1) . '" aria-label="' . htmlspecialchars($this->trans('Position of %name%', ['%name%' => $category->name], 'Modules.Kscategories.Admin'), ENT_QUOTES, 'UTF-8') . '"></td>'
                . '<td>' . htmlspecialchars((string) $category->name, ENT_QUOTES, 'UTF-8') . '</td>'
                . '</tr>';
        }

        return '<table class="table"><thead><tr>'
            . '<th>' . htmlspecialchars($this->trans('Position', [], 'Modules.Kscategories.Admin'), ENT_QUOTES, 'UTF-8') . '</th>'
            . '<th>' . htmlspecialchars($this->trans('Category', [], 'Modules.Kscategories.Admin'), ENT_QUOTES, 'UTF-8') . '</th>'
            . '</tr></thead><tbody>' . $rows . '</tbody></table>';
    }

    private function renderForm(): string
    {
        $submit = ['title' => $this->trans('Save', [], 'Admin.Actions')];
        $yesNo = [
            ['id' => 'active_on', 'value' => 1, 'label' => $this->trans('Yes', [], 'Admin.Global')],
            ['id' => 'active_off', 'value' => 0, 'label' => $this->trans('No', [], 'Admin.Global')],
        ];
        $layoutOptions = [
            ['id' => 'grid', 'name' => $this->trans('Grid', [], 'Modules.Kscategories.Admin')],
            ['id' => 'carousel', 'name' => $this->trans('Carousel', [], 'Modules.Kscategories.Admin')],
        ];
        $imageRatios = [
            ['id' => 'adapt', 'name' => $this->trans('Adapt to image', [], 'Modules.Kscategories.Admin')],
            ['id' => 'square', 'name' => $this->trans('Square (1:1)', [], 'Modules.Kscategories.Admin')],
            ['id' => 'landscape', 'name' => $this->trans('Landscape (4:3)', [], 'Modules.Kscategories.Admin')],
            ['id' => 'widescreen', 'name' => $this->trans('Widescreen (16:9)', [], 'Modules.Kscategories.Admin')],
            ['id' => 'portrait', 'name' => $this->trans('Portrait (3:4)', [], 'Modules.Kscategories.Admin')],
        ];
        $textAlignments = [
            ['id' => 'left', 'name' => $this->trans('Left', [], 'Modules.Kscategories.Admin')],
            ['id' => 'center', 'name' => $this->trans('Center', [], 'Modules.Kscategories.Admin')],
            ['id' => 'right', 'name' => $this->trans('Right', [], 'Modules.Kscategories.Admin')],
        ];

        $savedIds = $this->getSelectedCategoryIds();
        $selectedIds = Tools::isSubmit('submitKsCategories')
            ? array_map('intval', (array) Tools::getValue('KS_CATEGORIES_IDS', []))
            : $savedIds;

        $forms = [
            [
                'form' => [
                    'legend' => [
                        'title' => $this->trans('Categories', [], 'Modules.Kscategories.Admin'),
                        'icon' => 'icon-folder-open',
                    ],
                    'description' => $this->trans('Choose the categories to showcase on the homepage. Categories with a cover image (Catalog > Categories) look best.', [], 'Modules.Kscategories.Admin'),
                    'input' => [
                        [
                            'type' => 'categories',
                            'label' => $this->trans('Categories', [], 'Modules.Kscategories.Admin'),
                            'name' => 'KS_CATEGORIES_IDS',
                            'tree' => [
                                'id' => 'ks_categories_tree',
                                'selected_categories' => $selectedIds,
                                'use_checkbox' => true,
                            ],
                        ],
                        [
                            'type' => 'html',
                            'label' => $this->trans('Order', [], 'Modules.Kscategories.Admin'),
                            'name' => 'KS_CATEGORIES_ORDER',
                            'html_content' => $this->renderOrderField($savedIds),
                            'desc' => $this->trans('Lower numbers show first. Newly ticked categories go last until you give them a position.', [], 'Modules.Kscategories.Admin'),
                        ],
                    ],
                    'submit' => $submit,
                ],
            ],
            [
                'form' => [
                    'legend' => [
                        'title' => $this->trans('Content', [], 'Modules.Kscategories.Admin'),
                        'icon' => 'icon-font',
                    ],
                    'input' => [
                        [
                            'type' => 'text',
                            'label' => $this->trans('Heading', [], 'Modules.Kscategories.Admin'),
                            'name' => 'KS_CATEGORIES_HEADING',
                            'lang' => true,
                            'desc' => $this->trans('Leave empty to hide the heading.', [], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'textarea',
                            'label' => $this->trans('Description', [], 'Modules.Kscategories.Admin'),
                            'name' => 'KS_CATEGORIES_TEXT',
                            'lang' => true,
                            'autoload_rte' => true,
                            'desc' => $this->trans('Optional short intro shown below the heading.', [], 'Modules.Kscategories.Admin'),
                        ],
                    ],
                    'submit' => $submit,
                ],
            ],
            [
                'form' => [
                    'legend' => [
                        'title' => $this->trans('Layout & cards', [], 'Modules.Kscategories.Admin'),
                        'icon' => 'icon-columns',
                    ],
                    'input' => [
                        [
                            'type' => 'select',
                            'label' => $this->trans('Layout', [], 'Modules.Kscategories.Admin'),
                            'name' => 'KS_CATEGORIES_LAYOUT',
                            'options' => ['query' => $layoutOptions, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Mobile columns', [], 'Modules.Kscategories.Admin'),
                            'name' => 'KS_CATEGORIES_MOBILE_COLUMNS',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('From %min% to %max% columns on phones. Tablets show 2 columns, or 3 when phones do.', ['%min%' => self::MIN_MOBILE_COLUMNS, '%max%' => self::MAX_MOBILE_COLUMNS], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Desktop columns', [], 'Modules.Kscategories.Admin'),
                            'name' => 'KS_CATEGORIES_DESKTOP_COLUMNS',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('From %min% to %max% columns on screens from 1200 pixels wide.', ['%min%' => self::MIN_DESKTOP_COLUMNS, '%max%' => self::MAX_DESKTOP_COLUMNS], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Image ratio', [], 'Modules.Kscategories.Admin'),
                            'name' => 'KS_CATEGORIES_IMAGE_RATIO',
                            'options' => ['query' => $imageRatios, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Text alignment', [], 'Modules.Kscategories.Admin'),
                            'name' => 'KS_CATEGORIES_TEXT_ALIGNMENT',
                            'options' => ['query' => $textAlignments, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Show product count', [], 'Modules.Kscategories.Admin'),
                            'name' => 'KS_CATEGORIES_SHOW_PRODUCT_COUNT',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Counts the products the category page lists, including its subcategories\' when Faceted search shows them.', [], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Show part of the next category on mobile', [], 'Modules.Kscategories.Admin'),
                            'name' => 'KS_CATEGORIES_PARTIAL_SLIDE_MOBILE',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Carousel layout only.', [], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Show navigation buttons', [], 'Modules.Kscategories.Admin'),
                            'name' => 'KS_CATEGORIES_SHOW_NAVIGATION',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Carousel layout only.', [], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Align navigation to card image', [], 'Modules.Kscategories.Admin'),
                            'name' => 'KS_CATEGORIES_ALIGN_NAVIGATION',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Carousel layout only.', [], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Show progress bar', [], 'Modules.Kscategories.Admin'),
                            'name' => 'KS_CATEGORIES_SHOW_PROGRESS',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Carousel layout only.', [], 'Modules.Kscategories.Admin'),
                        ],
                    ],
                    'submit' => $submit,
                ],
            ],
            [
                'form' => [
                    'legend' => [
                        'title' => $this->trans('Colors & spacing', [], 'Modules.Kscategories.Admin'),
                        'icon' => 'icon-tint',
                    ],
                    'input' => [
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Surface background', [], 'Modules.Kscategories.Admin'),
                            'name' => 'KS_CATEGORIES_SURFACE_BACKGROUND',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Shows the section on the theme\'s surface color instead of the page background. Custom colors replace it.', [], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Use custom colors', [], 'Modules.Kscategories.Admin'),
                            'name' => 'KS_CATEGORIES_CUSTOM_COLORS',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('When off, the section uses the theme\'s colors from KS Origin.', [], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Background color', [], 'Modules.Kscategories.Admin'),
                            'name' => 'KS_CATEGORIES_BACKGROUND_COLOR',
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Text color', [], 'Modules.Kscategories.Admin'),
                            'name' => 'KS_CATEGORIES_TEXT_COLOR',
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Accent color', [], 'Modules.Kscategories.Admin'),
                            'name' => 'KS_CATEGORIES_ACCENT_COLOR',
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Top spacing', [], 'Modules.Kscategories.Admin'),
                            'name' => 'KS_CATEGORIES_PADDING_TOP',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Bottom spacing', [], 'Modules.Kscategories.Admin'),
                            'name' => 'KS_CATEGORIES_PADDING_BOTTOM',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('From 0 to %max% pixels. Phones show three quarters of it.', ['%max%' => self::MAX_SPACING], 'Modules.Kscategories.Admin'),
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
        $helper->submit_action = 'submitKsCategories';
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
            if ($key === 'KS_CATEGORIES_IDS') {
                continue;
            }

            if (in_array($key, self::MULTILANG_KEYS, true)) {
                foreach (Language::getIDs(false) as $idLang) {
                    $values[$key][$idLang] = Tools::getValue($key . '_' . $idLang, Configuration::get($key, $idLang));
                }
            } else {
                $values[$key] = Tools::getValue($key, Configuration::get($key));
            }
        }

        return $values;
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
