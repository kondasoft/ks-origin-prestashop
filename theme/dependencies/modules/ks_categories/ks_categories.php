<?php
/**
 * KS Categories: blocks that display chosen store categories with their cover images in a
 * responsive grid or horizontal carousel. Merchants add as many blocks as they need (Modules >
 * KS Categories > Configure), each with its own selected categories and order, per-language
 * heading and description, grid/carousel layout and columns, carousel options, card image ratio
 * and alignment, product count toggle, colors, spacing, and placement, and drag them in the list
 * to order them.
 *
 * Blocks are KsCategoriesBlock objects (classes/). Placements map to hooks:
 * - Homepage: displayHome.
 * - Top of product, category, or CMS pages: displayWrapperTop, full width above the breadcrumb.
 * - Bottom of those pages, or of every page but the checkout: displayWrapperBottom, full width
 *   above the footer.
 * Product, category, and CMS placements can be limited to some IDs. On other hooks the module
 * shows nothing.
 *
 * The active blocks are read once per request. The output is cached per set of blocks shown,
 * language, shop, and customer group, and cleared when blocks, categories, or products change.
 * config/theme.yml loads assets/css/categories.css on the homepage; on other pages,
 * actionFrontControllerSetMedia loads it when a block shows there.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/KsCategoriesBlock.php';

use PrestaShop\PrestaShop\Adapter\Image\ImageRetriever;
use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

class Ks_Categories extends Module implements WidgetInterface
{
    private const TEMPLATE = 'module:ks_categories/views/templates/hook/categories.tpl';

    private const LAYOUTS = ['grid', 'carousel'];

    private const IMAGE_RATIOS = ['adapt', 'square', 'landscape', 'widescreen', 'portrait'];

    private const TEXT_ALIGNMENTS = ['left', 'center', 'right'];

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

    private const LANG_FIELDS = ['heading', 'text'];

    private const MIN_MOBILE_COLUMNS = 1;
    private const MAX_MOBILE_COLUMNS = 3;

    private const MIN_DESKTOP_COLUMNS = 2;
    private const MAX_DESKTOP_COLUMNS = 6;

    private const MAX_SPACING = 160;

    private const MAX_CATEGORY_POSITION = 999;

    // The smallest image size worth offering in the cards' srcset (small_default is 98px)
    private const MIN_IMAGE_WIDTH = 150;

    private const HOOKS = [
        'displayHome',
        'displayWrapperTop',
        'displayWrapperBottom',
        'actionFrontControllerSetMedia',
        'actionCategoryAdd',
        'actionCategoryUpdate',
        'actionCategoryDelete',
        'actionProductAdd',
        'actionProductUpdate',
        'actionProductDelete',
    ];

    // The shop's active blocks in the current language, read once per request (getActiveBlocks()).
    private ?array $activeBlocks = null;

    public function __construct()
    {
        $this->name = 'ks_categories';
        $this->tab = 'front_office_features';
        $this->version = '0.2.0';
        $this->author = 'KondaSoft';
        $this->need_instance = 0;
        $this->bootstrap = true;

        Shop::addTableAssociation('ks_categories', ['type' => 'shop']);

        parent::__construct();

        $this->displayName = $this->trans('KS Categories', [], 'Modules.Kscategories.Admin');
        $this->description = $this->trans('Category grid and carousel blocks with cover images, for the homepage and the product, category, and CMS pages of the KS Origin theme.', [], 'Modules.Kscategories.Admin');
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
            || !KsCategoriesBlock::installTables()
        ) {
            return false;
        }

        if (KsCategoriesBlock::countAll() === 0) {
            $this->seedDefaultBlock();
        }

        return true;
    }

    public function uninstall()
    {
        KsCategoriesBlock::dropTables();

        return parent::uninstall();
    }

    /**
     * Back office: the list of blocks (add, edit, enable, delete, drag to reorder) and the block
     * form. Each action redirects back with ksMessage, so reloading the page doesn't repeat it.
     */
    public function getContent()
    {
        $idBlock = (int) Tools::getValue('id_ks_categories');

        if (Tools::getValue('updatePositions') && Tools::getValue('ajax')) {
            $this->updatePositions();
        }

        if (Tools::isSubmit('statusks_categories') && $idBlock > 0) {
            $block = new KsCategoriesBlock($idBlock);

            if (Validate::isLoadedObject($block)) {
                $block->active = (int) !$block->active;
                $block->update();
                $this->_clearCache(self::TEMPLATE);
            }

            $this->redirectToConfigure(['ksMessage' => 'status']);
        }

        if (Tools::isSubmit('deleteks_categories') && $idBlock > 0) {
            $block = new KsCategoriesBlock($idBlock);

            if (Validate::isLoadedObject($block)) {
                $block->delete();
                KsCategoriesBlock::cleanPositions();
                $this->_clearCache(self::TEMPLATE);
            }

            $this->redirectToConfigure(['ksMessage' => 'deleted']);
        }

        if (Tools::isSubmit('submitKsCategoriesBlock')) {
            $result = $this->saveBlock();

            if ($result['errors']) {
                return $this->displayError($result['errors']) . $this->renderForm($result['block']);
            }

            $this->redirectToConfigure(['ksMessage' => 'saved']);
        }

        $output = $this->getMessage();

        if (Tools::isSubmit('addks_categories')) {
            return $output . $this->renderForm($this->createEmptyBlock());
        }

        if (Tools::isSubmit('updateks_categories') && $idBlock > 0) {
            $block = new KsCategoriesBlock($idBlock);

            if (Validate::isLoadedObject($block)) {
                return $output . $this->renderForm($block);
            }
        }

        return $output . $this->renderList();
    }

    /**
     * Loads categories.css on pages other than the homepage (config/theme.yml loads it there)
     * where a block shows.
     */
    public function hookActionFrontControllerSetMedia()
    {
        if (!$this->context->controller instanceof FrontController) {
            return;
        }

        $page = $this->getCurrentPageKey();

        if ($page === 'index' || $page === 'order') {
            return;
        }

        if ($this->getBlocksForHook('displayWrapperTop') || $this->getBlocksForHook('displayWrapperBottom')) {
            $this->context->controller->registerStylesheet('theme-categories', '/assets/css/categories.css', ['media' => 'all', 'priority' => 61]);
        }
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

    public function renderWidget($hookName, array $configuration)
    {
        $blocks = $this->getBlocksForHook((string) $hookName);

        if (!$blocks) {
            return '';
        }

        $cacheId = $this->getCacheId($this->name . '|' . implode('-', array_column($blocks, 'id_ks_categories')));

        if (!$this->isCached(self::TEMPLATE, $cacheId)) {
            $variables = $this->presentBlocks($blocks);

            if (!$variables) {
                return '';
            }

            $this->smarty->assign($variables);
        }

        return $this->fetch(self::TEMPLATE, $cacheId);
    }

    public function getWidgetVariables($hookName, array $configuration)
    {
        return $this->presentBlocks($this->getBlocksForHook((string) $hookName));
    }

    private function presentBlocks(array $rows): array
    {
        $blocks = array_values(array_filter(array_map([$this, 'presentBlock'], $rows)));

        return $blocks ? ['ks_categories_blocks' => $blocks] : [];
    }

    private function presentBlock(array $row): ?array
    {
        $ids = $this->parseCategoryIds((string) ($row['category_ids'] ?? ''));
        $showProductCount = (bool) $row['show_product_count'];
        $categories = $this->getCategories($ids, $showProductCount);

        if (empty($categories)) {
            return null;
        }

        $customColors = (bool) $row['custom_colors'];
        $mobileColumns = min(max(self::MIN_MOBILE_COLUMNS, (int) $row['mobile_columns']), self::MAX_MOBILE_COLUMNS);
        $tabletColumns = max($mobileColumns, 2);
        $desktopColumns = min(max(self::MIN_DESKTOP_COLUMNS, (int) $row['desktop_columns']), self::MAX_DESKTOP_COLUMNS);

        return [
            'id' => 'ks-categories-' . (int) $row['id_ks_categories'] . '-track',
            'categories' => $categories,
            'heading' => trim((string) ($row['heading'] ?? '')),
            'text' => trim((string) ($row['text'] ?? '')),
            'layout' => in_array($row['layout'], self::LAYOUTS, true) ? (string) $row['layout'] : 'grid',
            'mobile_columns' => $mobileColumns,
            'tablet_columns' => $tabletColumns,
            'desktop_columns' => $desktopColumns,
            'image_sizes' => sprintf(
                '(min-width: 1200px) %dvw, (min-width: 600px) %dvw, %dvw',
                (int) ceil(100 / $desktopColumns),
                (int) ceil(100 / $tabletColumns),
                (int) ceil(100 / $mobileColumns)
            ),
            'partial_slide_mobile' => (bool) $row['partial_slide_mobile'],
            'show_navigation' => (bool) $row['show_navigation'],
            'align_navigation' => (bool) $row['align_navigation'],
            'show_progress' => (bool) $row['show_progress'],
            'image_ratio' => in_array($row['image_ratio'], self::IMAGE_RATIOS, true) ? (string) $row['image_ratio'] : 'square',
            'text_alignment' => in_array($row['text_alignment'], self::TEXT_ALIGNMENTS, true) ? (string) $row['text_alignment'] : 'left',
            'show_product_count' => $showProductCount,
            'surface_background' => !$customColors && (bool) $row['surface_background'],
            'custom_colors' => $customColors,
            'background_color' => $customColors && $this->isHexColor((string) $row['background_color']) ? $this->hexToRgb((string) $row['background_color']) : '',
            'text_color' => $customColors && $this->isHexColor((string) $row['text_color']) ? $this->hexToRgb((string) $row['text_color']) : '',
            'accent_color' => $customColors && $this->isHexColor((string) $row['accent_color']) ? $this->hexToRgb((string) $row['accent_color']) : '',
            'padding_top' => min(max(0, (int) $row['padding_top']), self::MAX_SPACING) / 16,
            'padding_bottom' => min(max(0, (int) $row['padding_bottom']), self::MAX_SPACING) / 16,
        ];
    }

    private function getActiveBlocks(): array
    {
        if ($this->activeBlocks === null) {
            $this->activeBlocks = KsCategoriesBlock::getActive(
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
                    || KsCategoriesBlock::matchesTarget((string) $row['target_ids'], $targetId);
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
     * @return int[]
     */
    private function parseCategoryIds(string $raw): array
    {
        $trimmed = trim($raw);

        if ($trimmed === '') {
            return [];
        }

        $ids = array_map('intval', explode(',', $trimmed));

        return array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
    }

    /**
     * @param int[] $ids
     */
    private function getCategories(array $ids, bool $showProductCount): array
    {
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

        if ($categories && $showProductCount) {
            foreach ($this->getProductCounts(array_keys($categories)) as $idCategory => $count) {
                $categories[$idCategory]['product_count'] = $count;
            }
        }

        return array_values($categories);
    }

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

    private function seedDefaultBlock(): void
    {
        $block = $this->createEmptyBlock();
        $block->title = 'Homepage categories';
        $block->placement = 'home';
        $block->active = 1;
        $block->category_ids = implode(',', $this->getDefaultCategoryIds());

        foreach (Language::getIDs(false) as $idLang) {
            $idLang = (int) $idLang;
            $block->heading[$idLang] = 'Shop by category';
            $block->text[$idLang] = '<p>Explore categories created to help shoppers find the products that suit them best.</p>';
        }

        $block->add();
    }

    private function createEmptyBlock(): KsCategoriesBlock
    {
        $block = new KsCategoriesBlock();
        $block->title = '';
        $block->placement = 'home';
        $block->target_ids = '';
        $block->active = 1;
        $block->position = KsCategoriesBlock::getNextPosition();
        $block->category_ids = '';
        $block->layout = 'grid';
        $block->mobile_columns = 2;
        $block->desktop_columns = 3;
        $block->partial_slide_mobile = 1;
        $block->show_navigation = 1;
        $block->align_navigation = 1;
        $block->show_progress = 1;
        $block->image_ratio = 'square';
        $block->text_alignment = 'left';
        $block->show_product_count = 1;
        $block->surface_background = 1;
        $block->custom_colors = 0;
        $block->background_color = '#f6f6f6';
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
        $idBlock = (int) Tools::getValue('id_ks_categories');
        $block = $idBlock > 0 ? new KsCategoriesBlock($idBlock) : null;

        if (!$block || !Validate::isLoadedObject($block)) {
            $block = $this->createEmptyBlock();
        }

        $errors = [];

        $title = trim((string) Tools::getValue('title'));

        if ($title === '' || !Validate::isGenericName($title) || mb_strlen($title) > 128) {
            $errors['title'] = $this->trans('Enter an internal block name (up to 128 characters).', [], 'Modules.Kscategories.Admin');
        }

        $placement = (string) Tools::getValue('placement');

        if (!in_array($placement, self::PLACEMENTS, true)) {
            $errors['placement'] = $this->trans('Choose a valid placement.', [], 'Modules.Kscategories.Admin');
        }

        $rawTargetIds = trim((string) Tools::getValue('target_ids'));
        $targetIds = KsCategoriesBlock::normalizeTargetIds($rawTargetIds);

        if ($rawTargetIds !== '') {
            if (!preg_match('/^\d+(\s*,\s*\d+)*$/', $rawTargetIds) || strlen($targetIds) > 255) {
                $errors['target_ids'] = $this->trans('Enter IDs as whole numbers separated by commas, such as 4, 12.', [], 'Modules.Kscategories.Admin');
            } elseif (!isset(self::TARGET_PAGES[$placement])) {
                $errors['target_ids'] = $this->trans('Only product, category, and CMS page placements can be limited to some IDs. Leave the IDs empty for the homepage and all pages.', [], 'Modules.Kscategories.Admin');
            }
        }

        // The ticked categories, sorted by the positions entered (newly ticked go last, in tree order)
        $submittedIds = Tools::getValue('category_ids');
        $positions = Tools::getValue('category_position');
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
                    if ($this->isIntInRange($rawPosition, 1, self::MAX_CATEGORY_POSITION)) {
                        $position = (int) $rawPosition;
                    } else {
                        $errors['category_position'] = $this->trans('Enter the category order as whole numbers from 1 to %max%.', ['%max%' => self::MAX_CATEGORY_POSITION], 'Modules.Kscategories.Admin');
                    }
                }

                $ordered[] = ['id' => $id, 'position' => $position, 'index' => $index];
            }
        }

        usort($ordered, static fn (array $a, array $b): int => [$a['position'], $a['index']] <=> [$b['position'], $b['index']]);
        $categoryIds = implode(',', array_column($ordered, 'id'));

        $ranges = [
            'mobile_columns' => [self::MIN_MOBILE_COLUMNS, self::MAX_MOBILE_COLUMNS, $this->trans('Enter mobile columns from %min% to %max%.', ['%min%' => self::MIN_MOBILE_COLUMNS, '%max%' => self::MAX_MOBILE_COLUMNS], 'Modules.Kscategories.Admin')],
            'desktop_columns' => [self::MIN_DESKTOP_COLUMNS, self::MAX_DESKTOP_COLUMNS, $this->trans('Enter desktop columns from %min% to %max%.', ['%min%' => self::MIN_DESKTOP_COLUMNS, '%max%' => self::MAX_DESKTOP_COLUMNS], 'Modules.Kscategories.Admin')],
            'padding_top' => [0, self::MAX_SPACING, $this->trans('Enter spacing as a whole number of pixels from 0 to %max%.', ['%max%' => self::MAX_SPACING], 'Modules.Kscategories.Admin')],
            'padding_bottom' => [0, self::MAX_SPACING, $this->trans('Enter spacing as a whole number of pixels from 0 to %max%.', ['%max%' => self::MAX_SPACING], 'Modules.Kscategories.Admin')],
        ];

        foreach ($ranges as $field => [$min, $max, $message]) {
            if (!$this->isIntInRange(trim((string) Tools::getValue($field)), $min, $max)) {
                $errors[$field] = $message;
            }
        }

        $choices = [
            'layout' => self::LAYOUTS,
            'image_ratio' => self::IMAGE_RATIOS,
            'text_alignment' => self::TEXT_ALIGNMENTS,
        ];

        foreach ($choices as $field => $options) {
            if (!in_array((string) Tools::getValue($field), $options, true)) {
                $errors['choice'] = $this->trans('Choose valid options from the lists.', [], 'Modules.Kscategories.Admin');
            }
        }

        foreach (['background_color', 'text_color', 'accent_color'] as $field) {
            if (!$this->isHexColor(strtolower(trim((string) Tools::getValue($field))))) {
                $errors['color'] = $this->trans('Enter colors as hex codes, such as #f6f6f6.', [], 'Modules.Kscategories.Admin');
            }
        }

        $langValues = [];
        $langLabels = $this->getLangFieldLabels();

        foreach (self::LANG_FIELDS as $field) {
            $maxLength = (int) (KsCategoriesBlock::$definition['fields'][$field]['size'] ?? 0);

            foreach (Language::getIDs(false) as $idLang) {
                $value = trim((string) Tools::getValue($field . '_' . (int) $idLang));
                $langValues[$field][(int) $idLang] = $value;

                if ($maxLength && mb_strlen($value) > $maxLength) {
                    $errors[$field . '_length'] = $this->trans('%field% can be up to %max% characters.', ['%field%' => $langLabels[$field], '%max%' => $maxLength], 'Modules.Kscategories.Admin');
                }

                if (!Validate::isCleanHtml($value)) {
                    $errors[$field . '_html'] = $this->trans('%field% can\'t contain scripts.', ['%field%' => $langLabels[$field]], 'Modules.Kscategories.Admin');
                }
            }
        }

        $block->title = $title;
        $block->placement = $placement;
        $block->target_ids = $targetIds;
        $block->active = (int) (bool) Tools::getValue('active');
        $block->category_ids = $categoryIds;
        $block->layout = (string) Tools::getValue('layout');
        $block->mobile_columns = (int) trim((string) Tools::getValue('mobile_columns'));
        $block->desktop_columns = (int) trim((string) Tools::getValue('desktop_columns'));
        $block->partial_slide_mobile = (int) (bool) Tools::getValue('partial_slide_mobile');
        $block->show_navigation = (int) (bool) Tools::getValue('show_navigation');
        $block->align_navigation = (int) (bool) Tools::getValue('align_navigation');
        $block->show_progress = (int) (bool) Tools::getValue('show_progress');
        $block->image_ratio = (string) Tools::getValue('image_ratio');
        $block->text_alignment = (string) Tools::getValue('text_alignment');
        $block->show_product_count = (int) (bool) Tools::getValue('show_product_count');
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
                'errors' => [$this->trans('The block could not be saved.', [], 'Modules.Kscategories.Admin')],
                'block' => $block,
            ];
        }

        $this->_clearCache(self::TEMPLATE);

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

        $success = $ids && KsCategoriesBlock::updatePositions($ids);

        if ($success) {
            $this->_clearCache(self::TEMPLATE);
        }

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
            'saved' => $this->trans('Block saved.', [], 'Modules.Kscategories.Admin'),
            'deleted' => $this->trans('Block deleted.', [], 'Modules.Kscategories.Admin'),
            'status' => $this->trans('Block status updated.', [], 'Modules.Kscategories.Admin'),
        ];
        $message = (string) Tools::getValue('ksMessage');

        return isset($messages[$message]) ? $this->displayConfirmation($messages[$message]) : '';
    }

    private function renderList(): string
    {
        $rows = KsCategoriesBlock::getListForShop(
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
            $row['category_count'] = count($this->parseCategoryIds((string) ($row['category_ids'] ?? '')));
        }
        unset($row);

        $fieldsList = [
            'id_ks_categories' => [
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
            'heading' => [
                'title' => $this->trans('Heading', [], 'Modules.Kscategories.Admin'),
                'type' => 'text',
                'search' => false,
                'orderby' => false,
            ],
            'category_count' => [
                'title' => $this->trans('Categories', [], 'Modules.Kscategories.Admin'),
                'class' => 'fixed-width-sm',
                'align' => 'center',
                'type' => 'text',
                'search' => false,
                'orderby' => false,
            ],
            'placement_label' => [
                'title' => $this->trans('Placement', [], 'Modules.Kscategories.Admin'),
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
        $helper->identifier = 'id_ks_categories';
        $helper->actions = ['edit', 'delete'];
        $helper->show_toolbar = true;
        $helper->title = $this->trans('Category blocks', [], 'Modules.Kscategories.Admin');
        $helper->table = $this->name;
        $helper->table_id = 'module-' . $this->name;
        $helper->position_identifier = 'id_ks_categories';
        $helper->position_group_identifier = 0;
        $helper->orderBy = 'position';
        $helper->orderWay = 'ASC';
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->listTotal = count($rows);
        $helper->toolbar_btn['new'] = [
            'href' => $helper->currentIndex . '&add' . $this->name . '&token=' . $helper->token,
            'desc' => $this->trans('Add new block', [], 'Modules.Kscategories.Admin'),
        ];

        return $helper->generateList($rows, $fieldsList);
    }

    /**
     * The Order field: the selected categories, in their saved order, each with a position input
     * (category_position[id]).
     *
     * @param int[] $ids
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
                . '<td class="fixed-width-sm"><input type="text" class="form-control fixed-width-xs" name="category_position[' . (int) $id . ']" value="' . ($index + 1) . '" aria-label="' . htmlspecialchars($this->trans('Position of %name%', ['%name%' => $category->name], 'Modules.Kscategories.Admin'), ENT_QUOTES, 'UTF-8') . '"></td>'
                . '<td>' . htmlspecialchars((string) $category->name, ENT_QUOTES, 'UTF-8') . '</td>'
                . '</tr>';
        }

        return '<table class="table"><thead><tr>'
            . '<th>' . htmlspecialchars($this->trans('Position', [], 'Modules.Kscategories.Admin'), ENT_QUOTES, 'UTF-8') . '</th>'
            . '<th>' . htmlspecialchars($this->trans('Category', [], 'Modules.Kscategories.Admin'), ENT_QUOTES, 'UTF-8') . '</th>'
            . '</tr></thead><tbody>' . $rows . '</tbody></table>';
    }

    private function renderForm(KsCategoriesBlock $block): string
    {
        $yesNo = [
            ['id' => 'active_on', 'value' => 1, 'label' => $this->trans('Yes', [], 'Admin.Global')],
            ['id' => 'active_off', 'value' => 0, 'label' => $this->trans('No', [], 'Admin.Global')],
        ];
        $placements = [];

        foreach ($this->getPlacementLabels() as $id => $name) {
            $placements[] = ['id' => $id, 'name' => $name];
        }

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

        $labels = $this->getLangFieldLabels();
        $selectedIds = $this->parseCategoryIds((string) $block->category_ids);

        $form = [
            [
                'form' => [
                    'legend' => [
                        'title' => $block->id
                            ? $this->trans('Edit block', [], 'Modules.Kscategories.Admin')
                            : $this->trans('New block', [], 'Modules.Kscategories.Admin'),
                        'icon' => 'icon-folder-open',
                    ],
                    'input' => [
                        [
                            'type' => 'hidden',
                            'name' => 'id_ks_categories',
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Internal name', [], 'Modules.Kscategories.Admin'),
                            'name' => 'title',
                            'required' => true,
                            'desc' => $this->trans('Shown only in the back office list, to tell blocks apart.', [], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Where to show', [], 'Modules.Kscategories.Admin'),
                            'name' => 'placement',
                            'options' => ['query' => $placements, 'id' => 'id', 'name' => 'name'],
                            'desc' => $this->trans('Top shows full width at the top of the page, above the breadcrumb; bottom, full width above the footer. Homepage blocks show together, where this module sits on the displayHome hook in Design > Positions. Drag blocks in the list to order blocks that share a placement.', [], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Limit to specific IDs', [], 'Modules.Kscategories.Admin'),
                            'name' => 'target_ids',
                            'desc' => $this->trans('Product, category, and CMS page placements only: comma-separated IDs of the products, categories, or CMS pages to show the block on. Leave empty to show it on all pages of that type.', [], 'Modules.Kscategories.Admin'),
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
                            'label' => $this->trans('Categories', [], 'Modules.Kscategories.Admin'),
                            'name' => 'category_ids',
                            'tree' => [
                                'id' => 'ks_categories_tree',
                                'selected_categories' => $selectedIds,
                                'use_checkbox' => true,
                            ],
                        ],
                        [
                            'type' => 'html',
                            'label' => $this->trans('Order', [], 'Modules.Kscategories.Admin'),
                            'name' => 'category_order',
                            'html_content' => $this->renderOrderField($selectedIds),
                            'desc' => $this->trans('Lower numbers show first. Newly ticked categories go last until you give them a position.', [], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $labels['heading'],
                            'name' => 'heading',
                            'lang' => true,
                            'desc' => $this->trans('Leave empty to hide the heading.', [], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'textarea',
                            'label' => $labels['text'],
                            'name' => 'text',
                            'lang' => true,
                            'autoload_rte' => true,
                            'desc' => $this->trans('Optional short intro shown below the heading.', [], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Layout', [], 'Modules.Kscategories.Admin'),
                            'name' => 'layout',
                            'options' => ['query' => $layoutOptions, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Mobile columns', [], 'Modules.Kscategories.Admin'),
                            'name' => 'mobile_columns',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('From %min% to %max% columns on phones. Tablets show 2 columns, or 3 when phones do.', ['%min%' => self::MIN_MOBILE_COLUMNS, '%max%' => self::MAX_MOBILE_COLUMNS], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Desktop columns', [], 'Modules.Kscategories.Admin'),
                            'name' => 'desktop_columns',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('From %min% to %max% columns on screens from 1200 pixels wide.', ['%min%' => self::MIN_DESKTOP_COLUMNS, '%max%' => self::MAX_DESKTOP_COLUMNS], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Image ratio', [], 'Modules.Kscategories.Admin'),
                            'name' => 'image_ratio',
                            'options' => ['query' => $imageRatios, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Text alignment', [], 'Modules.Kscategories.Admin'),
                            'name' => 'text_alignment',
                            'options' => ['query' => $textAlignments, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Show product count', [], 'Modules.Kscategories.Admin'),
                            'name' => 'show_product_count',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Counts the products the category page lists, including its subcategories\' when Faceted search shows them.', [], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Show part of the next category on mobile', [], 'Modules.Kscategories.Admin'),
                            'name' => 'partial_slide_mobile',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Carousel layout only.', [], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Show navigation buttons', [], 'Modules.Kscategories.Admin'),
                            'name' => 'show_navigation',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Carousel layout only.', [], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Align navigation to card image', [], 'Modules.Kscategories.Admin'),
                            'name' => 'align_navigation',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Carousel layout only.', [], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Show progress bar', [], 'Modules.Kscategories.Admin'),
                            'name' => 'show_progress',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Carousel layout only.', [], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Surface background', [], 'Modules.Kscategories.Admin'),
                            'name' => 'surface_background',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Shows the section on the theme\'s surface color instead of the page background. Custom colors replace it.', [], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Use custom colors', [], 'Modules.Kscategories.Admin'),
                            'name' => 'custom_colors',
                            'is_bool' => true,
                            'values' => $yesNo,
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Background color', [], 'Modules.Kscategories.Admin'),
                            'name' => 'background_color',
                            'desc' => $this->trans('Custom colors only.', [], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Text color', [], 'Modules.Kscategories.Admin'),
                            'name' => 'text_color',
                            'desc' => $this->trans('Custom colors only.', [], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Accent color', [], 'Modules.Kscategories.Admin'),
                            'name' => 'accent_color',
                            'desc' => $this->trans('Custom colors only.', [], 'Modules.Kscategories.Admin'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Top spacing', [], 'Modules.Kscategories.Admin'),
                            'name' => 'padding_top',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Bottom spacing', [], 'Modules.Kscategories.Admin'),
                            'name' => 'padding_bottom',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('From 0 to %max% pixels. Phones show three quarters of it.', ['%max%' => self::MAX_SPACING], 'Modules.Kscategories.Admin'),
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
        $helper->identifier = 'id_ks_categories';
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->submit_action = 'submitKsCategoriesBlock';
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

    private function getFormValues(KsCategoriesBlock $block): array
    {
        $values = [
            'id_ks_categories' => (int) $block->id,
            'title' => (string) $block->title,
            'placement' => (string) $block->placement,
            'target_ids' => (string) $block->target_ids,
            'active' => (int) (bool) $block->active,
            'layout' => (string) $block->layout,
            'mobile_columns' => (int) $block->mobile_columns,
            'desktop_columns' => (int) $block->desktop_columns,
            'partial_slide_mobile' => (int) (bool) $block->partial_slide_mobile,
            'show_navigation' => (int) (bool) $block->show_navigation,
            'align_navigation' => (int) (bool) $block->align_navigation,
            'show_progress' => (int) (bool) $block->show_progress,
            'image_ratio' => (string) $block->image_ratio,
            'text_alignment' => (string) $block->text_alignment,
            'show_product_count' => (int) (bool) $block->show_product_count,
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
            'home' => $this->trans('Homepage', [], 'Modules.Kscategories.Admin'),
            'product_top' => $this->trans('Product pages — top', [], 'Modules.Kscategories.Admin'),
            'product_bottom' => $this->trans('Product pages — bottom', [], 'Modules.Kscategories.Admin'),
            'category_top' => $this->trans('Category pages — top', [], 'Modules.Kscategories.Admin'),
            'category_bottom' => $this->trans('Category pages — bottom', [], 'Modules.Kscategories.Admin'),
            'cms_top' => $this->trans('CMS pages — top', [], 'Modules.Kscategories.Admin'),
            'cms_bottom' => $this->trans('CMS pages — bottom', [], 'Modules.Kscategories.Admin'),
            'all_bottom' => $this->trans('All pages — bottom', [], 'Modules.Kscategories.Admin'),
        ];
    }

    private function getLangFieldLabels(): array
    {
        return [
            'heading' => $this->trans('Heading', [], 'Modules.Kscategories.Admin'),
            'text' => $this->trans('Description', [], 'Modules.Kscategories.Admin'),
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
