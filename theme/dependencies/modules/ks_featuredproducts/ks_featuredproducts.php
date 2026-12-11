<?php
/**
 * KS Featured Products: blocks that display products from a chosen category in a horizontal
 * carousel or responsive grid. Merchants add as many blocks as they need (Modules > KS Featured
 * Products > Configure), each with its own category, product count, sort order, per-language
 * heading, description, and View all label, carousel/grid layout and columns, carousel options,
 * colors, spacing, and placement, and drag them in the list to order them.
 *
 * Blocks are KsFeaturedProductsBlock objects (classes/). Placements map to hooks:
 * - Homepage: displayHome.
 * - Top of product, category, or CMS pages: displayWrapperTop, full width above the breadcrumb.
 * - Bottom of those pages, or of every page but the checkout: displayWrapperBottom, full width
 *   above the footer.
 * Product, category, and CMS placements can be limited to some IDs. On other hooks the module
 * shows nothing.
 *
 * Uses PrestaShop's CategoryProductSearchProvider and ProductListingPresenter so prices, taxes,
 * stock, and KS Origin's product card data stay under PrestaShop's control. Product card and
 * carousel styles live in product-card.css and theme.css (loaded on every page).
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/KsFeaturedProductsBlock.php';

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

    private const PLACEMENTS = [
        'home',
        'product_top',
        'product_bottom',
        'category_top',
        'category_bottom',
        'cms_top',
        'cms_bottom',
        'all_bottom',
    ];

    private const TARGET_PAGES = [
        'product_top' => 'product',
        'product_bottom' => 'product',
        'category_top' => 'category',
        'category_bottom' => 'category',
        'cms_top' => 'cms',
        'cms_bottom' => 'cms',
    ];

    private const LANG_FIELDS = ['heading', 'text', 'view_all_label'];

    private const MIN_PRODUCTS = 1;
    private const MAX_PRODUCTS = 24;

    private const MIN_MOBILE_COLUMNS = 1;
    private const MAX_MOBILE_COLUMNS = 3;

    private const MIN_DESKTOP_COLUMNS = 2;
    private const MAX_DESKTOP_COLUMNS = 6;

    private const MAX_SPACING = 160;

    private const HOOKS = [
        'displayHome',
        'displayWrapperTop',
        'displayWrapperBottom',
    ];

    // The shop's active blocks in the current language, read once per request (getActiveBlocks()).
    private ?array $activeBlocks = null;

    public function __construct()
    {
        $this->name = 'ks_featuredproducts';
        $this->tab = 'front_office_features';
        $this->version = '0.2.0';
        $this->author = 'KondaSoft';
        $this->need_instance = 0;
        $this->bootstrap = true;

        Shop::addTableAssociation('ks_featuredproducts', ['type' => 'shop']);

        parent::__construct();

        $this->displayName = $this->trans('KS Featured Products', [], 'Modules.Ksfeaturedproducts.Admin');
        $this->description = $this->trans('Featured product carousels and grids from chosen categories, for the homepage and the product, category, and CMS pages of the KS Origin theme.', [], 'Modules.Ksfeaturedproducts.Admin');
        $this->ps_versions_compliancy = ['min' => '9.2.0', 'max' => _PS_VERSION_];
    }

    public function isUsingNewTranslationSystem()
    {
        return true;
    }

    public function install()
    {
        if (!parent::install()
            || !$this->registerHook(self::HOOKS)
            || !KsFeaturedProductsBlock::installTables()
        ) {
            return false;
        }

        if (KsFeaturedProductsBlock::countAll() === 0) {
            $this->seedDefaultBlock();
        }

        return true;
    }

    public function uninstall()
    {
        KsFeaturedProductsBlock::dropTables();

        return parent::uninstall();
    }

    /**
     * Back office: the list of blocks (add, edit, enable, delete, drag to reorder) and the block
     * form. Each action redirects back with ksMessage, so reloading the page doesn't repeat it.
     */
    public function getContent()
    {
        $idBlock = (int) Tools::getValue('id_ks_featuredproducts');

        if (Tools::getValue('updatePositions') && Tools::getValue('ajax')) {
            $this->updatePositions();
        }

        if (Tools::isSubmit('statusks_featuredproducts') && $idBlock > 0) {
            $block = new KsFeaturedProductsBlock($idBlock);

            if (Validate::isLoadedObject($block)) {
                $block->active = (int) !$block->active;
                $block->update();
            }

            $this->redirectToConfigure(['ksMessage' => 'status']);
        }

        if (Tools::isSubmit('deleteks_featuredproducts') && $idBlock > 0) {
            $block = new KsFeaturedProductsBlock($idBlock);

            if (Validate::isLoadedObject($block)) {
                $block->delete();
                KsFeaturedProductsBlock::cleanPositions();
            }

            $this->redirectToConfigure(['ksMessage' => 'deleted']);
        }

        if (Tools::isSubmit('submitKsFeaturedProductsBlock')) {
            $result = $this->saveBlock();

            if ($result['errors']) {
                return $this->displayError($result['errors']) . $this->renderForm($result['block']);
            }

            $this->redirectToConfigure(['ksMessage' => 'saved']);
        }

        $output = $this->getMessage();

        if (Tools::isSubmit('addks_featuredproducts')) {
            return $output . $this->renderForm($this->createEmptyBlock());
        }

        if (Tools::isSubmit('updateks_featuredproducts') && $idBlock > 0) {
            $block = new KsFeaturedProductsBlock($idBlock);

            if (Validate::isLoadedObject($block)) {
                return $output . $this->renderForm($block);
            }
        }

        return $output . $this->renderList();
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
        $rows = $this->getBlocksForHook((string) $hookName);

        if (!$rows) {
            return [];
        }

        $blocks = array_values(array_filter(array_map([$this, 'presentBlock'], $rows)));

        return $blocks ? ['featured_products_blocks' => $blocks] : [];
    }

    private function presentBlock(array $row): ?array
    {
        $categoryId = (int) $row['id_category'];

        if ($categoryId <= 0) {
            $categoryId = (int) $this->context->shop->getCategory();
        }

        $count = min(max(self::MIN_PRODUCTS, (int) $row['product_count']), self::MAX_PRODUCTS);
        $sort = in_array($row['sort_order'], self::SORT_ORDERS, true) ? (string) $row['sort_order'] : 'position';
        $products = $this->getProducts($categoryId, $count, $sort);

        if (empty($products)) {
            return null;
        }

        $showViewAll = (bool) $row['show_view_all'];
        $viewAllLabel = trim((string) ($row['view_all_label'] ?? ''));
        $viewAllStyle = in_array($row['view_all_style'], self::BUTTON_STYLES, true) ? (string) $row['view_all_style'] : 'btn-text-outline';
        $viewAllSize = in_array($row['view_all_size'], self::BUTTON_SIZES, true) ? (string) $row['view_all_size'] : 'btn-md';
        $mobileColumns = min(max(self::MIN_MOBILE_COLUMNS, (int) $row['mobile_columns']), self::MAX_MOBILE_COLUMNS);
        $desktopColumns = min(max(self::MIN_DESKTOP_COLUMNS, (int) $row['desktop_columns']), self::MAX_DESKTOP_COLUMNS);
        $customColors = (bool) $row['custom_colors'];

        return [
            'id' => 'ks-featured-products-' . (int) $row['id_ks_featuredproducts'] . '-track',
            'products' => $products,
            'heading' => trim((string) ($row['heading'] ?? '')),
            'text' => trim((string) ($row['text'] ?? '')),
            'layout' => in_array($row['layout'], self::LAYOUTS, true) ? (string) $row['layout'] : 'carousel',
            'mobile_columns' => $mobileColumns,
            'tablet_columns' => max($mobileColumns, 2),
            'desktop_columns' => $desktopColumns,
            'partial_slide_mobile' => (bool) $row['partial_slide_mobile'],
            'show_navigation' => (bool) $row['show_navigation'],
            'align_navigation' => (bool) $row['align_navigation'],
            'show_progress' => (bool) $row['show_progress'],
            'view_all_url' => ($showViewAll && $viewAllLabel !== '') ? $this->context->link->getCategoryLink($categoryId) : '',
            'view_all_label' => $viewAllLabel,
            'view_all_style' => $viewAllStyle,
            'view_all_size' => $viewAllSize === 'btn-md' ? '' : $viewAllSize,
            'surface_background' => !$customColors && (bool) $row['surface_background'],
            'custom_colors' => $customColors,
            'background_color' => $customColors && $this->isHexColor((string) $row['background_color']) ? $this->hexToRgb((string) $row['background_color']) : '',
            'text_color' => $customColors && $this->isHexColor((string) $row['text_color']) ? $this->hexToRgb((string) $row['text_color']) : '',
            'accent_color' => $customColors && $this->isHexColor((string) $row['accent_color']) ? $this->hexToRgb((string) $row['accent_color']) : '',
            'padding_top' => min(max(0, (int) $row['padding_top']), self::MAX_SPACING) / 16,
            'padding_bottom' => min(max(0, (int) $row['padding_bottom']), self::MAX_SPACING) / 16,
        ];
    }

    private function getProducts(int $categoryId, int $count, string $sort): array
    {
        $category = new Category($categoryId, (int) $this->context->language->id);

        if (!Validate::isLoadedObject($category) || !$category->active) {
            return [];
        }

        $searchProvider = new CategoryProductSearchProvider(
            $this->context->getTranslator(),
            $category
        );

        $context = new ProductSearchContext($this->context);
        $query = new ProductSearchQuery();
        $query
            ->setResultsPerPage($count)
            ->setPage(1)
            ->setSortOrder($this->buildSortOrder($sort));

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

    private function buildSortOrder(string $sort): SortOrder
    {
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

    private function getActiveBlocks(): array
    {
        if ($this->activeBlocks === null) {
            $this->activeBlocks = KsFeaturedProductsBlock::getActive(
                (int) $this->context->shop->id,
                (int) $this->context->language->id
            );
        }

        return $this->activeBlocks;
    }

    private function getBlocksForHook(string $hookName): array
    {
        $page = $this->getCurrentPageKey();
        $placements = $this->getPlacementsForHookAndPage($hookName, $page);

        if (!$placements) {
            return [];
        }

        $targetId = $this->getCurrentTargetId($page);

        return array_values(array_filter(
            $this->getActiveBlocks(),
            static function (array $row) use ($placements, $targetId): bool {
                if (!in_array($row['placement'], $placements, true)) {
                    return false;
                }

                return !isset(self::TARGET_PAGES[$row['placement']])
                    || KsFeaturedProductsBlock::matchesTarget((string) $row['target_ids'], $targetId);
            }
        ));
    }

    private function getCurrentPageKey(): string
    {
        $phpSelf = isset($this->context->controller->php_self) ? (string) $this->context->controller->php_self : '';

        return strtolower(trim($phpSelf));
    }

    private function getCurrentTargetId(string $page): int
    {
        if ($page === 'product') {
            return (int) Tools::getValue('id_product');
        }

        if ($page === 'category') {
            return (int) Tools::getValue('id_category');
        }

        if ($page === 'cms') {
            return (int) Tools::getValue('id_cms');
        }

        return 0;
    }

    /**
     * @return string[]
     */
    private function getPlacementsForHookAndPage(string $hookName, string $page): array
    {
        $hook = strtolower($hookName);

        if ($hook === 'displayhome') {
            return ['home'];
        }

        if ($page === 'order') {
            return [];
        }

        $isCmsPage = $page === 'cms' && (int) Tools::getValue('id_cms') > 0;

        if ($hook === 'displaywrappertop') {
            if ($page === 'product') {
                return ['product_top'];
            }

            if ($page === 'category') {
                return ['category_top'];
            }

            return $isCmsPage ? ['cms_top'] : [];
        }

        if ($hook === 'displaywrapperbottom') {
            $placements = ['all_bottom'];

            if ($page === 'product') {
                $placements[] = 'product_bottom';
            } elseif ($page === 'category') {
                $placements[] = 'category_bottom';
            } elseif ($isCmsPage) {
                $placements[] = 'cms_bottom';
            }

            return $placements;
        }

        return [];
    }

    private function seedDefaultBlock(): void
    {
        $block = $this->createEmptyBlock();
        $block->title = 'Homepage featured products';
        $block->placement = 'home';
        $block->active = 1;
        $block->id_category = (int) $this->context->shop->getCategory();

        foreach (Language::getIDs(false) as $idLang) {
            $idLang = (int) $idLang;
            $block->heading[$idLang] = 'Featured products';
            $block->text[$idLang] = '<p>Explore featured new arrivals, customer favorites, and everyday essentials.</p>';
            $block->view_all_label[$idLang] = 'View all';
        }

        $block->add();
    }

    private function createEmptyBlock(): KsFeaturedProductsBlock
    {
        $block = new KsFeaturedProductsBlock();
        $block->title = '';
        $block->placement = 'home';
        $block->target_ids = '';
        $block->active = 1;
        $block->position = KsFeaturedProductsBlock::getNextPosition();
        $block->id_category = (int) $this->context->shop->getCategory();
        $block->product_count = 8;
        $block->sort_order = 'position';
        $block->layout = 'carousel';
        $block->mobile_columns = 2;
        $block->desktop_columns = 4;
        $block->partial_slide_mobile = 1;
        $block->show_navigation = 1;
        $block->align_navigation = 1;
        $block->show_progress = 1;
        $block->show_view_all = 1;
        $block->view_all_style = 'btn-text-outline';
        $block->view_all_size = 'btn-md';
        $block->surface_background = 0;
        $block->custom_colors = 0;
        $block->background_color = '#ffffff';
        $block->text_color = '#0a0a0a';
        $block->accent_color = '#0069a9';
        $block->padding_top = 60;
        $block->padding_bottom = 60;

        foreach (self::LANG_FIELDS as $field) {
            $block->$field = array_fill_keys(array_map('intval', Language::getIDs(false)), '');
        }

        return $block;
    }

    private function saveBlock(): array
    {
        $idBlock = (int) Tools::getValue('id_ks_featuredproducts');
        $block = $idBlock > 0 ? new KsFeaturedProductsBlock($idBlock) : null;

        if (!$block || !Validate::isLoadedObject($block)) {
            $block = $this->createEmptyBlock();
        }

        $errors = [];

        $title = trim((string) Tools::getValue('title'));

        if ($title === '' || !Validate::isGenericName($title) || mb_strlen($title) > 128) {
            $errors['title'] = $this->trans('Enter an internal block name (up to 128 characters).', [], 'Modules.Ksfeaturedproducts.Admin');
        }

        $placement = (string) Tools::getValue('placement');

        if (!in_array($placement, self::PLACEMENTS, true)) {
            $errors['placement'] = $this->trans('Choose a valid placement.', [], 'Modules.Ksfeaturedproducts.Admin');
        }

        $rawTargetIds = trim((string) Tools::getValue('target_ids'));
        $targetIds = KsFeaturedProductsBlock::normalizeTargetIds($rawTargetIds);

        if ($rawTargetIds !== '') {
            if (!preg_match('/^\d+(\s*,\s*\d+)*$/', $rawTargetIds) || strlen($targetIds) > 255) {
                $errors['target_ids'] = $this->trans('Enter IDs as whole numbers separated by commas, such as 4, 12.', [], 'Modules.Ksfeaturedproducts.Admin');
            } elseif (!isset(self::TARGET_PAGES[$placement])) {
                $errors['target_ids'] = $this->trans('Only product, category, and CMS page placements can be limited to some IDs. Leave the IDs empty for the homepage and all pages.', [], 'Modules.Ksfeaturedproducts.Admin');
            }
        }

        $categoryId = (int) Tools::getValue('id_category');

        if ($categoryId <= 0 || !Category::categoryExists($categoryId)) {
            $errors['category'] = $this->trans('Choose a valid category.', [], 'Modules.Ksfeaturedproducts.Admin');
        }

        $ranges = [
            'product_count' => [self::MIN_PRODUCTS, self::MAX_PRODUCTS, $this->trans('Enter the number of products from %min% to %max%.', ['%min%' => self::MIN_PRODUCTS, '%max%' => self::MAX_PRODUCTS], 'Modules.Ksfeaturedproducts.Admin')],
            'mobile_columns' => [self::MIN_MOBILE_COLUMNS, self::MAX_MOBILE_COLUMNS, $this->trans('Enter mobile columns from %min% to %max%.', ['%min%' => self::MIN_MOBILE_COLUMNS, '%max%' => self::MAX_MOBILE_COLUMNS], 'Modules.Ksfeaturedproducts.Admin')],
            'desktop_columns' => [self::MIN_DESKTOP_COLUMNS, self::MAX_DESKTOP_COLUMNS, $this->trans('Enter desktop columns from %min% to %max%.', ['%min%' => self::MIN_DESKTOP_COLUMNS, '%max%' => self::MAX_DESKTOP_COLUMNS], 'Modules.Ksfeaturedproducts.Admin')],
            'padding_top' => [0, self::MAX_SPACING, $this->trans('Enter spacing as a whole number of pixels from 0 to %max%.', ['%max%' => self::MAX_SPACING], 'Modules.Ksfeaturedproducts.Admin')],
            'padding_bottom' => [0, self::MAX_SPACING, $this->trans('Enter spacing as a whole number of pixels from 0 to %max%.', ['%max%' => self::MAX_SPACING], 'Modules.Ksfeaturedproducts.Admin')],
        ];

        foreach ($ranges as $field => [$min, $max, $message]) {
            if (!$this->isIntInRange(trim((string) Tools::getValue($field)), $min, $max)) {
                $errors[$field] = $message;
            }
        }

        $choices = [
            'sort_order' => self::SORT_ORDERS,
            'layout' => self::LAYOUTS,
            'view_all_style' => self::BUTTON_STYLES,
            'view_all_size' => self::BUTTON_SIZES,
        ];

        foreach ($choices as $field => $options) {
            if (!in_array((string) Tools::getValue($field), $options, true)) {
                $errors['choice'] = $this->trans('Choose valid options from the lists.', [], 'Modules.Ksfeaturedproducts.Admin');
            }
        }

        foreach (['background_color', 'text_color', 'accent_color'] as $field) {
            if (!$this->isHexColor(strtolower(trim((string) Tools::getValue($field))))) {
                $errors['color'] = $this->trans('Enter colors as hex codes, such as #0a0a0a.', [], 'Modules.Ksfeaturedproducts.Admin');
            }
        }

        $langValues = [];
        $langLabels = $this->getLangFieldLabels();

        foreach (self::LANG_FIELDS as $field) {
            $maxLength = (int) (KsFeaturedProductsBlock::$definition['fields'][$field]['size'] ?? 0);

            foreach (Language::getIDs(false) as $idLang) {
                $value = trim((string) Tools::getValue($field . '_' . (int) $idLang));
                $langValues[$field][(int) $idLang] = $value;

                if ($maxLength && mb_strlen($value) > $maxLength) {
                    $errors[$field . '_length'] = $this->trans('%field% can be up to %max% characters.', ['%field%' => $langLabels[$field], '%max%' => $maxLength], 'Modules.Ksfeaturedproducts.Admin');
                }

                if (!Validate::isCleanHtml($value)) {
                    $errors[$field . '_html'] = $this->trans('%field% can\'t contain scripts.', ['%field%' => $langLabels[$field]], 'Modules.Ksfeaturedproducts.Admin');
                }
            }
        }

        $block->title = $title;
        $block->placement = $placement;
        $block->target_ids = $targetIds;
        $block->active = (int) (bool) Tools::getValue('active');
        $block->id_category = $categoryId;
        $block->product_count = (int) trim((string) Tools::getValue('product_count'));
        $block->sort_order = (string) Tools::getValue('sort_order');
        $block->layout = (string) Tools::getValue('layout');
        $block->mobile_columns = (int) trim((string) Tools::getValue('mobile_columns'));
        $block->desktop_columns = (int) trim((string) Tools::getValue('desktop_columns'));
        $block->partial_slide_mobile = (int) (bool) Tools::getValue('partial_slide_mobile');
        $block->show_navigation = (int) (bool) Tools::getValue('show_navigation');
        $block->align_navigation = (int) (bool) Tools::getValue('align_navigation');
        $block->show_progress = (int) (bool) Tools::getValue('show_progress');
        $block->show_view_all = (int) (bool) Tools::getValue('show_view_all');
        $block->view_all_style = (string) Tools::getValue('view_all_style');
        $block->view_all_size = (string) Tools::getValue('view_all_size');
        $block->surface_background = (int) (bool) Tools::getValue('surface_background');
        $block->custom_colors = (int) (bool) Tools::getValue('custom_colors');
        $block->background_color = strtolower(trim((string) Tools::getValue('background_color')));
        $block->text_color = strtolower(trim((string) Tools::getValue('text_color')));
        $block->accent_color = strtolower(trim((string) Tools::getValue('accent_color')));
        $block->padding_top = (int) trim((string) Tools::getValue('padding_top'));
        $block->padding_bottom = (int) trim((string) Tools::getValue('padding_bottom'));

        foreach (self::LANG_FIELDS as $field) {
            $block->$field = $langValues[$field];
        }

        if (!$errors) {
            foreach ([$block->validateFields(false, true), $block->validateFieldsLang(false, true)] as $result) {
                if ($result !== true) {
                    $errors[] = (string) $result;
                }
            }
        }

        if ($errors) {
            return ['errors' => array_values($errors), 'block' => $block];
        }

        try {
            $saved = $block->id ? $block->update() : $block->add();
        } catch (PrestaShopException $exception) {
            $saved = false;
        }

        if (!$saved) {
            return [
                'errors' => [$this->trans('The block could not be saved.', [], 'Modules.Ksfeaturedproducts.Admin')],
                'block' => $block,
            ];
        }

        return ['errors' => [], 'block' => $block];
    }

    private function updatePositions(): void
    {
        $rows = Tools::getValue('module-' . $this->name);
        $ids = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            $parts = explode('_', (string) $row);

            if (isset($parts[2]) && ctype_digit($parts[2])) {
                $ids[] = (int) $parts[2];
            }
        }

        $success = $ids && KsFeaturedProductsBlock::updatePositions($ids);

        header('Content-Type: application/json');
        exit(json_encode(['success' => $success]));
    }

    private function getConfigureUrl(): string
    {
        return AdminController::$currentIndex . '&configure=' . $this->name
            . '&token=' . Tools::getAdminTokenLite('AdminModules');
    }

    private function redirectToConfigure(array $parameters): void
    {
        Tools::redirectAdmin($this->getConfigureUrl() . '&' . http_build_query($parameters));
    }

    private function getMessage(): string
    {
        $messages = [
            'saved' => $this->trans('Block saved.', [], 'Modules.Ksfeaturedproducts.Admin'),
            'deleted' => $this->trans('Block deleted.', [], 'Modules.Ksfeaturedproducts.Admin'),
            'status' => $this->trans('Block status updated.', [], 'Modules.Ksfeaturedproducts.Admin'),
        ];
        $message = (string) Tools::getValue('ksMessage');

        return isset($messages[$message]) ? $this->displayConfirmation($messages[$message]) : '';
    }

    private function renderList(): string
    {
        $rows = KsFeaturedProductsBlock::getListForShop(
            (int) $this->context->shop->id,
            (int) $this->context->language->id
        );
        $placementLabels = $this->getPlacementLabels();

        foreach ($rows as &$row) {
            $label = $placementLabels[$row['placement']] ?? $row['placement'];

            if (trim((string) $row['target_ids']) !== '') {
                $label .= ' (#' . str_replace(',', ', #', (string) $row['target_ids']) . ')';
            }

            $row['placement_label'] = $label;
        }
        unset($row);

        $fieldsList = [
            'id_ks_featuredproducts' => [
                'title' => $this->trans('ID', [], 'Admin.Global'),
                'class' => 'fixed-width-xs',
                'type' => 'text',
                'search' => false,
                'orderby' => false,
            ],
            'title' => [
                'title' => $this->trans('Name', [], 'Admin.Global'),
                'type' => 'text',
                'search' => false,
                'orderby' => false,
            ],
            'category_name' => [
                'title' => $this->trans('Category', [], 'Modules.Ksfeaturedproducts.Admin'),
                'type' => 'text',
                'search' => false,
                'orderby' => false,
            ],
            'placement_label' => [
                'title' => $this->trans('Placement', [], 'Modules.Ksfeaturedproducts.Admin'),
                'type' => 'text',
                'search' => false,
                'orderby' => false,
            ],
            'position' => [
                'title' => $this->trans('Position', [], 'Admin.Global'),
                'position' => 'position',
                'align' => 'center',
                'class' => 'fixed-width-md',
                'search' => false,
                'orderby' => false,
            ],
            'active' => [
                'title' => $this->trans('Enabled', [], 'Admin.Global'),
                'active' => 'status',
                'type' => 'bool',
                'align' => 'center',
                'class' => 'fixed-width-sm',
                'search' => false,
                'orderby' => false,
            ],
        ];

        $helper = new HelperList();
        $helper->shopLinkType = '';
        $helper->simple_header = false;
        $helper->_pagination = [1000];
        $helper->_default_pagination = 1000;
        $helper->identifier = 'id_ks_featuredproducts';
        $helper->actions = ['edit', 'delete'];
        $helper->show_toolbar = true;
        $helper->title = $this->trans('Featured product blocks', [], 'Modules.Ksfeaturedproducts.Admin');
        $helper->table = $this->name;
        $helper->table_id = 'module-' . $this->name;
        $helper->position_identifier = 'id_ks_featuredproducts';
        $helper->position_group_identifier = 0;
        $helper->orderBy = 'position';
        $helper->orderWay = 'ASC';
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->listTotal = count($rows);
        $helper->toolbar_btn['new'] = [
            'href' => $helper->currentIndex . '&add' . $this->name . '&token=' . $helper->token,
            'desc' => $this->trans('Add new block', [], 'Modules.Ksfeaturedproducts.Admin'),
        ];

        return $helper->generateList($rows, $fieldsList);
    }

    private function renderForm(KsFeaturedProductsBlock $block): string
    {
        $yesNo = [
            ['id' => 'active_on', 'value' => 1, 'label' => $this->trans('Yes', [], 'Admin.Global')],
            ['id' => 'active_off', 'value' => 0, 'label' => $this->trans('No', [], 'Admin.Global')],
        ];
        $placements = [];

        foreach ($this->getPlacementLabels() as $id => $name) {
            $placements[] = ['id' => $id, 'name' => $name];
        }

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

        $labels = $this->getLangFieldLabels();
        $selectedCategory = (int) $block->id_category > 0
            ? (int) $block->id_category
            : (int) $this->context->shop->getCategory();

        $form = [
            [
                'form' => [
                    'legend' => [
                        'title' => $block->id
                            ? $this->trans('Edit block', [], 'Modules.Ksfeaturedproducts.Admin')
                            : $this->trans('New block', [], 'Modules.Ksfeaturedproducts.Admin'),
                        'icon' => 'icon-tags',
                    ],
                    'input' => [
                        [
                            'type' => 'hidden',
                            'name' => 'id_ks_featuredproducts',
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Internal name', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'title',
                            'required' => true,
                            'desc' => $this->trans('Shown only in the back office list, to tell blocks apart.', [], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Where to show', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'placement',
                            'options' => ['query' => $placements, 'id' => 'id', 'name' => 'name'],
                            'desc' => $this->trans('Top shows full width at the top of the page, above the breadcrumb; bottom, full width above the footer. Homepage blocks show together, where this module sits on the displayHome hook in Design > Positions. Drag blocks in the list to order blocks that share a placement.', [], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Limit to specific IDs', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'target_ids',
                            'desc' => $this->trans('Product, category, and CMS page placements only: comma-separated IDs of the products, categories, or CMS pages to show the block on. Leave empty to show it on all pages of that type.', [], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Enabled', [], 'Admin.Global'),
                            'name' => 'active',
                            'is_bool' => true,
                            'values' => $yesNo,
                        ],
                        [
                            'type' => 'categories',
                            'label' => $this->trans('Category', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'id_category',
                            'tree' => [
                                'id' => 'ks_featuredproducts_category',
                                'selected_categories' => [$selectedCategory],
                            ],
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Products to show', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'product_count',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('From %min% to %max% products (default: 8).', ['%min%' => self::MIN_PRODUCTS, '%max%' => self::MAX_PRODUCTS], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Sort order', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'sort_order',
                            'options' => ['query' => $sortOptions, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'text',
                            'label' => $labels['heading'],
                            'name' => 'heading',
                            'lang' => true,
                            'desc' => $this->trans('Leave empty to hide the heading.', [], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'textarea',
                            'label' => $labels['text'],
                            'name' => 'text',
                            'lang' => true,
                            'autoload_rte' => true,
                            'desc' => $this->trans('Optional short intro shown below the heading.', [], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Layout', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'layout',
                            'options' => ['query' => $layoutOptions, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Mobile columns', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'mobile_columns',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('From %min% to %max% columns on phones. Tablets show 2 columns, or 3 when phones do.', ['%min%' => self::MIN_MOBILE_COLUMNS, '%max%' => self::MAX_MOBILE_COLUMNS], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Desktop columns', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'desktop_columns',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('From %min% to %max% columns on screens from 1200 pixels wide.', ['%min%' => self::MIN_DESKTOP_COLUMNS, '%max%' => self::MAX_DESKTOP_COLUMNS], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Show part of the next product on mobile', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'partial_slide_mobile',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Carousel layout only. Reveals the edge of the next card on phones.', [], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Show navigation buttons', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'show_navigation',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Carousel layout only. Previous and next arrows on screens from 600 pixels wide.', [], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Align navigation to card image', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'align_navigation',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Centers navigation arrows vertically against the product image instead of the full card.', [], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Show progress bar', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'show_progress',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Carousel layout only. Thin scroll indicator below the cards.', [], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Show View all button', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'show_view_all',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Links to the selected category page.', [], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $labels['view_all_label'],
                            'name' => 'view_all_label',
                            'lang' => true,
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Button style', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'view_all_style',
                            'options' => ['query' => $buttonStyles, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Button size', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'view_all_size',
                            'options' => ['query' => $buttonSizes, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Surface background', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'surface_background',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Shows the section on the theme\'s surface color instead of the page background. Custom colors replace it.', [], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Use custom colors', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'custom_colors',
                            'is_bool' => true,
                            'values' => $yesNo,
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Background color', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'background_color',
                            'desc' => $this->trans('Custom colors only.', [], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Text color', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'text_color',
                            'desc' => $this->trans('Custom colors only.', [], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Accent color', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'accent_color',
                            'desc' => $this->trans('Custom colors only.', [], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Top spacing', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'padding_top',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Bottom spacing', [], 'Modules.Ksfeaturedproducts.Admin'),
                            'name' => 'padding_bottom',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('From 0 to %max% pixels. Phones show three quarters of it.', ['%max%' => self::MAX_SPACING], 'Modules.Ksfeaturedproducts.Admin'),
                        ],
                    ],
                    'submit' => ['title' => $this->trans('Save', [], 'Admin.Actions')],
                    'buttons' => [
                        [
                            'href' => $this->getConfigureUrl(),
                            'title' => $this->trans('Back to list', [], 'Admin.Actions'),
                            'icon' => 'process-icon-back',
                        ],
                    ],
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->identifier = 'id_ks_featuredproducts';
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->submit_action = 'submitKsFeaturedProductsBlock';
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->languages = $this->context->controller->getLanguages();
        $helper->tpl_vars = [
            'fields_value' => $this->getFormValues($block),
            'languages' => $helper->languages,
            'id_language' => (int) $this->context->language->id,
        ];

        return $helper->generateForm($form);
    }

    private function getFormValues(KsFeaturedProductsBlock $block): array
    {
        $values = [
            'id_ks_featuredproducts' => (int) $block->id,
            'title' => (string) $block->title,
            'placement' => (string) $block->placement,
            'target_ids' => (string) $block->target_ids,
            'active' => (int) (bool) $block->active,
            'id_category' => (int) $block->id_category > 0 ? (int) $block->id_category : (int) $this->context->shop->getCategory(),
            'product_count' => (int) $block->product_count,
            'sort_order' => (string) $block->sort_order,
            'layout' => (string) $block->layout,
            'mobile_columns' => (int) $block->mobile_columns,
            'desktop_columns' => (int) $block->desktop_columns,
            'partial_slide_mobile' => (int) (bool) $block->partial_slide_mobile,
            'show_navigation' => (int) (bool) $block->show_navigation,
            'align_navigation' => (int) (bool) $block->align_navigation,
            'show_progress' => (int) (bool) $block->show_progress,
            'show_view_all' => (int) (bool) $block->show_view_all,
            'view_all_style' => (string) $block->view_all_style,
            'view_all_size' => (string) $block->view_all_size,
            'surface_background' => (int) (bool) $block->surface_background,
            'custom_colors' => (int) (bool) $block->custom_colors,
            'background_color' => (string) $block->background_color,
            'text_color' => (string) $block->text_color,
            'accent_color' => (string) $block->accent_color,
            'padding_top' => (int) $block->padding_top,
            'padding_bottom' => (int) $block->padding_bottom,
        ];

        foreach (self::LANG_FIELDS as $field) {
            $fieldValues = is_array($block->$field) ? $block->$field : [];

            foreach (Language::getIDs(false) as $idLang) {
                $values[$field][(int) $idLang] = (string) ($fieldValues[(int) $idLang] ?? '');
            }
        }

        return $values;
    }

    private function getPlacementLabels(): array
    {
        return [
            'home' => $this->trans('Homepage', [], 'Modules.Ksfeaturedproducts.Admin'),
            'product_top' => $this->trans('Product pages — top', [], 'Modules.Ksfeaturedproducts.Admin'),
            'product_bottom' => $this->trans('Product pages — bottom', [], 'Modules.Ksfeaturedproducts.Admin'),
            'category_top' => $this->trans('Category pages — top', [], 'Modules.Ksfeaturedproducts.Admin'),
            'category_bottom' => $this->trans('Category pages — bottom', [], 'Modules.Ksfeaturedproducts.Admin'),
            'cms_top' => $this->trans('CMS pages — top', [], 'Modules.Ksfeaturedproducts.Admin'),
            'cms_bottom' => $this->trans('CMS pages — bottom', [], 'Modules.Ksfeaturedproducts.Admin'),
            'all_bottom' => $this->trans('All pages — bottom', [], 'Modules.Ksfeaturedproducts.Admin'),
        ];
    }

    private function getLangFieldLabels(): array
    {
        return [
            'heading' => $this->trans('Heading', [], 'Modules.Ksfeaturedproducts.Admin'),
            'text' => $this->trans('Description', [], 'Modules.Ksfeaturedproducts.Admin'),
            'view_all_label' => $this->trans('Button label', [], 'Modules.Ksfeaturedproducts.Admin'),
        ];
    }

    private function isIntInRange(string $value, int $min, int $max): bool
    {
        if (!preg_match('/^\d+$/', $value)) {
            return false;
        }

        $number = (int) $value;

        return $number >= $min && $number <= $max;
    }

    private function isHexColor(string $value): bool
    {
        return (bool) preg_match('/^#[0-9a-f]{6}$/i', $value);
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
