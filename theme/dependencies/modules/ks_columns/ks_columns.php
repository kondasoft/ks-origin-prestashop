<?php
/**
 * KS Columns: multi-column content blocks (storefront benefits, feature highlights, value props,
 * and image/icon grids). Merchants add as many sections as they need (Modules > KS Columns >
 * Configure), each with its own optional header, responsive grid/scroll layout, card style,
 * colors, spacing, placement, and an ordered list of column items (built-in icon or uploaded
 * image, heading, rich text, and optional button).
 *
 * Sections are KsColumnsBlock objects and their columns are KsColumnsItem objects (classes/);
 * uploaded column images are saved in several widths in img/ks_columns/ (KsColumnsImage).
 * Each placement shows on one hook:
 * - Homepage: displayHome.
 * - Top of product, category, or CMS pages: displayWrapperTop, full width above the breadcrumb.
 * - Bottom of those pages, or of every page but the checkout: displayWrapperBottom, full width
 *   above the footer.
 * Product, category, and CMS placements can be limited to some IDs. On other hooks the module
 * shows nothing.
 *
 * Active blocks and their active columns are read once per request. The output is cached per set
 * of blocks shown, language, and shop, and cleared whenever a block or column changes.
 * config/theme.yml loads assets/css/columns.css on the homepage; on other pages,
 * actionFrontControllerSetMedia loads it when a block shows there.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/KsColumnsBlock.php';
require_once __DIR__ . '/classes/KsColumnsItem.php';
require_once __DIR__ . '/classes/KsColumnsImage.php';

use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

class Ks_Columns extends Module implements WidgetInterface
{
    private const TEMPLATE = 'module:ks_columns/views/templates/hook/columns.tpl';

    private const CARD_LAYOUTS = ['horizontal', 'vertical'];

    private const ICON_SIZES = [20, 24, 28, 32, 40, 48];

    private const IMAGE_RATIOS = ['adapt', 'square', 'landscape', 'widescreen', 'portrait', 'vertical'];

    private const TEXT_ALIGNMENTS = ['left', 'center', 'right'];

    private const BUTTON_STYLES = ['btn-accent-solid', 'btn-accent-outline', 'btn-text-solid', 'btn-text-outline', 'btn-surface'];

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

    // Built-in line icons available in theme/templates/_partials/svg-icon.tpl.
    private const ICONS = [
        'none',
        'truck',
        'package',
        'refresh',
        'return',
        'lock',
        'shield',
        'credit-card',
        'award',
        'gift',
        'tag',
        'heart',
        'star-outline',
        'clock',
        'map-pin',
        'phone',
        'mail',
        'help-circle',
        'file-text',
        'list',
        'ruler',
        'share',
        'check',
    ];

    private const MAX_GAP = 80;

    private const MAX_SPACING = 160;

    private const HOOKS = [
        'displayHome',
        'displayWrapperTop',
        'displayWrapperBottom',
        'actionFrontControllerSetMedia',
    ];

    // The shop's active blocks (with their active items attached) read once per request.
    private ?array $activeBlocks = null;

    public function __construct()
    {
        $this->name = 'ks_columns';
        $this->tab = 'front_office_features';
        $this->version = '0.1.0';
        $this->author = 'KondaSoft';
        $this->need_instance = 0;
        $this->bootstrap = true;

        Shop::addTableAssociation('ks_columns', ['type' => 'shop']);

        parent::__construct();

        $this->displayName = $this->trans('KS Columns', [], 'Modules.Kscolumns.Admin');
        $this->description = $this->trans('Multi-column blocks with icons or images, headings, text, and optional buttons, for the homepage and the product, category, and CMS pages of the KS Origin theme.', [], 'Modules.Kscolumns.Admin');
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
            || !KsColumnsBlock::installTables()
            || !KsColumnsItem::installTables()
        ) {
            return false;
        }

        if (KsColumnsBlock::countAll() === 0) {
            $this->seedDefaultBlock();
        }

        return true;
    }

    public function uninstall()
    {
        foreach (KsColumnsItem::getAllImages() as $rawImage) {
            KsColumnsImage::delete(KsColumnsImage::parse($rawImage));
        }

        KsColumnsImage::deleteDirectory();
        KsColumnsItem::dropTables();
        KsColumnsBlock::dropTables();

        return parent::uninstall();
    }

    /**
     * Back office: section list, section settings + nested column items list, and column item form.
     * Every write redirects back with ksMessage so reloading does not repeat the action.
     */
    public function getContent()
    {
        $idBlock = (int) Tools::getValue('id_ks_columns');
        $idItem = (int) Tools::getValue('id_ks_columns_item');

        // Drag-and-drop reordering for both the sections list (group 0) and items list (group = idBlock).
        if (Tools::getValue('updatePositions') && Tools::getValue('ajax')) {
            $this->updatePositions();
        }

        // Column item actions
        if (Tools::isSubmit('statusks_columns_item') && $idItem > 0) {
            $item = new KsColumnsItem($idItem);

            if (Validate::isLoadedObject($item)) {
                $item->active = !$item->active;
                $item->update();
                $this->_clearCache(self::TEMPLATE);
                $this->redirectToConfigure([
                    'updateks_columns' => 1,
                    'id_ks_columns' => (int) $item->id_ks_columns,
                    'ksMessage' => 'item_status',
                ]);
            }

            $this->redirectToConfigure([]);
        }

        if (Tools::isSubmit('deleteks_columns_item') && $idItem > 0) {
            $item = new KsColumnsItem($idItem);

            if (Validate::isLoadedObject($item)) {
                $parentId = (int) $item->id_ks_columns;
                KsColumnsImage::delete(KsColumnsImage::parse((string) $item->image));
                $item->delete();
                KsColumnsItem::cleanPositions($parentId);
                $this->_clearCache(self::TEMPLATE);
                $this->redirectToConfigure([
                    'updateks_columns' => 1,
                    'id_ks_columns' => $parentId,
                    'ksMessage' => 'item_deleted',
                ]);
            }

            $this->redirectToConfigure([]);
        }

        if (Tools::isSubmit('deleteKsColumnsItemImage') && $idItem > 0) {
            $item = new KsColumnsItem($idItem);

            if (Validate::isLoadedObject($item)) {
                KsColumnsImage::delete(KsColumnsImage::parse((string) $item->image));
                $item->image = '';
                $item->update();
                $this->_clearCache(self::TEMPLATE);
                $this->redirectToConfigure([
                    'updateks_columns_item' => 1,
                    'id_ks_columns_item' => $idItem,
                    'id_ks_columns' => (int) $item->id_ks_columns,
                    'ksMessage' => 'image_deleted',
                ]);
            }

            $this->redirectToConfigure([]);
        }

        // Section block actions
        if (Tools::isSubmit('statusks_columns') && $idBlock > 0) {
            $block = new KsColumnsBlock($idBlock);

            if (Validate::isLoadedObject($block)) {
                $block->active = !$block->active;
                $block->update();
                $this->_clearCache(self::TEMPLATE);
                $this->redirectToConfigure(['ksMessage' => 'status']);
            }

            $this->redirectToConfigure([]);
        }

        if (Tools::isSubmit('deleteks_columns') && $idBlock > 0) {
            $block = new KsColumnsBlock($idBlock);

            if (Validate::isLoadedObject($block)) {
                KsColumnsItem::deleteByBlock($idBlock);
                $block->delete();
                KsColumnsBlock::cleanPositions();
                $this->_clearCache(self::TEMPLATE);
                $this->redirectToConfigure(['ksMessage' => 'deleted']);
            }

            $this->redirectToConfigure([]);
        }

        $output = $this->getMessage();

        // Column item form submission
        if (Tools::isSubmit('submitKsColumnsItem')) {
            $item = $idItem > 0 ? new KsColumnsItem($idItem) : new KsColumnsItem();
            $parentId = Validate::isLoadedObject($item) ? (int) $item->id_ks_columns : $idBlock;
            $block = new KsColumnsBlock($parentId);

            if (!Validate::isLoadedObject($block)) {
                return $this->displayError($this->trans('Section block not found.', [], 'Modules.Kscolumns.Admin'))
                    . $this->renderBlockList();
            }

            $errors = $this->saveItem($block, $item);

            if (!$errors) {
                $this->_clearCache(self::TEMPLATE);
                $this->redirectToConfigure([
                    'updateks_columns' => 1,
                    'id_ks_columns' => (int) $block->id,
                    'ksMessage' => 'item_saved',
                ]);
            }

            $output .= $this->displayError(implode('<br>', $errors));

            return $output . $this->renderItemForm($block, $item, true);
        }

        // Column item add/edit form
        if (Tools::isSubmit('addks_columns_item') || Tools::isSubmit('updateks_columns_item')) {
            $item = $idItem > 0 ? new KsColumnsItem($idItem) : new KsColumnsItem();

            if (Tools::isSubmit('updateks_columns_item') && !Validate::isLoadedObject($item)) {
                return $this->displayError($this->trans('Column not found.', [], 'Modules.Kscolumns.Admin'))
                    . $this->renderBlockList();
            }

            $parentId = Validate::isLoadedObject($item) ? (int) $item->id_ks_columns : $idBlock;
            $block = new KsColumnsBlock($parentId);

            if (!Validate::isLoadedObject($block)) {
                return $this->displayError($this->trans('Section block not found.', [], 'Modules.Kscolumns.Admin'))
                    . $this->renderBlockList();
            }

            return $output . $this->renderItemForm($block, $item, false);
        }

        // Section block form submission
        if (Tools::isSubmit('submitKsColumnsBlock')) {
            $isNew = $idBlock <= 0;
            $block = $idBlock > 0 ? new KsColumnsBlock($idBlock) : new KsColumnsBlock();
            $errors = $this->saveBlock($block);

            if (!$errors) {
                $this->_clearCache(self::TEMPLATE);

                // Newly created sections open directly so the merchant can add columns right away.
                if ($isNew) {
                    $this->redirectToConfigure([
                        'updateks_columns' => 1,
                        'id_ks_columns' => (int) $block->id,
                        'ksMessage' => 'created',
                    ]);
                }

                $this->redirectToConfigure(['ksMessage' => 'saved']);
            }

            $output .= $this->displayError(implode('<br>', $errors));

            return $output
                . $this->renderBlockForm($block, true)
                . (Validate::isLoadedObject($block) ? $this->renderItemList($block) : '');
        }

        // Section block add/edit form
        if (Tools::isSubmit('addks_columns') || Tools::isSubmit('updateks_columns')) {
            $block = $idBlock > 0 ? new KsColumnsBlock($idBlock) : new KsColumnsBlock();

            if (Tools::isSubmit('updateks_columns') && !Validate::isLoadedObject($block)) {
                return $this->displayError($this->trans('Block not found.', [], 'Modules.Kscolumns.Admin'))
                    . $this->renderBlockList();
            }

            return $output
                . $this->renderBlockForm($block, false)
                . (Validate::isLoadedObject($block) ? $this->renderItemList($block) : '');
        }

        return $output . $this->renderBlockList();
    }

    /**
     * Loads assets/css/columns.css outside the homepage only on pages where a block shows.
     * On the homepage, config/theme.yml loads it.
     */
    public function hookActionFrontControllerSetMedia(): void
    {
        $controller = $this->context->controller;

        if (!$controller || $controller->php_self === 'index') {
            return;
        }

        if ($this->hasBlocksForCurrentPage()) {
            $controller->registerStylesheet(
                'theme-columns',
                'assets/css/columns.css',
                ['media' => 'all', 'priority' => 64]
            );
        }
    }

    /**
     * Renders the active blocks that belong to $hookName and the current page, cached per set of
     * blocks shown.
     */
    public function renderWidget($hookName, array $configuration)
    {
        $rows = $this->getHookBlocks((string) $hookName);

        if (!$rows) {
            return '';
        }

        $cacheId = $this->getCacheId('ks_columns|' . implode('-', array_column($rows, 'id_ks_columns')));

        if (!$this->isCached(self::TEMPLATE, $cacheId)) {
            $this->smarty->assign($this->getWidgetVariables($hookName, $configuration, $rows));
        }

        return $this->fetch(self::TEMPLATE, $cacheId);
    }

    public function getWidgetVariables($hookName, array $configuration, ?array $rows = null)
    {
        $rows = $rows ?? $this->getHookBlocks((string) $hookName);
        $blocks = [];

        foreach ($rows as $row) {
            $blocks[] = $this->presentBlock($row);
        }

        return ['ks_columns_blocks' => $blocks];
    }

    // Active blocks (with their active items) for the current shop and language, read once per request.
    private function getActiveBlocks(): array
    {
        if ($this->activeBlocks === null) {
            $idLang = (int) $this->context->language->id;
            $blocks = KsColumnsBlock::getActiveForShop((int) $this->context->shop->id, $idLang);

            if ($blocks) {
                $itemsByBlock = KsColumnsItem::getActiveForBlocks(
                    array_column($blocks, 'id_ks_columns'),
                    $idLang
                );

                foreach ($blocks as &$block) {
                    $block['items'] = $itemsByBlock[(int) $block['id_ks_columns']] ?? [];
                }
                unset($block);
            }

            $this->activeBlocks = $blocks;
        }

        return $this->activeBlocks;
    }

    // Blocks for one display hook on the current page.
    private function getHookBlocks(string $hookName): array
    {
        $page = $this->getCurrentPage();
        $placement = $this->getHookPlacement($hookName, $page['type']);

        if ($placement === null && !($hookName === 'displayWrapperBottom' && $page['type'] !== 'order')) {
            return [];
        }

        $blocks = [];

        foreach ($this->getActiveBlocks() as $row) {
            if (empty($row['items'])) {
                continue;
            }

            if ($row['placement'] === $placement && KsColumnsBlock::matchesTargetId($row, $page['id'])) {
                $blocks[] = $row;
            } elseif ($hookName === 'displayWrapperBottom'
                && $row['placement'] === 'all_bottom'
                && $page['type'] !== 'order'
            ) {
                $blocks[] = $row;
            }
        }

        return $blocks;
    }

    // Whether any active block with items shows on the current page (used to decide whether to load the CSS).
    private function hasBlocksForCurrentPage(): bool
    {
        $page = $this->getCurrentPage();

        foreach ($this->getActiveBlocks() as $row) {
            if (empty($row['items'])) {
                continue;
            }

            if ($row['placement'] === 'all_bottom' && $page['type'] !== 'order') {
                return true;
            }

            if ((self::TARGET_PAGES[$row['placement']] ?? null) === $page['type']
                && KsColumnsBlock::matchesTargetId($row, $page['id'])
            ) {
                return true;
            }
        }

        return false;
    }

    private function getHookPlacement(string $hookName, string $pageType): ?string
    {
        if ($hookName === 'displayHome' && $pageType === 'index') {
            return 'home';
        }

        if ($hookName === 'displayWrapperTop' && in_array($pageType, ['product', 'category', 'cms'], true)) {
            return $pageType . '_top';
        }

        if ($hookName === 'displayWrapperBottom' && in_array($pageType, ['product', 'category', 'cms'], true)) {
            return $pageType . '_bottom';
        }

        return null;
    }

    private function getCurrentPage(): array
    {
        $controller = $this->context->controller;
        $type = $controller ? (string) $controller->php_self : '';

        return [
            'type' => $type,
            'id' => match ($type) {
                'product' => (int) Tools::getValue('id_product'),
                'category' => (int) Tools::getValue('id_category'),
                'cms' => (int) Tools::getValue('id_cms'),
                default => 0,
            },
        ];
    }

    // Prepares one block and its column items for the storefront template.
    private function presentBlock(array $row): array
    {
        $cardLayout = in_array($row['card_layout'], self::CARD_LAYOUTS, true) ? $row['card_layout'] : 'horizontal';
        $iconSize = in_array((int) $row['icon_size'], self::ICON_SIZES, true) ? (int) $row['icon_size'] : 28;
        $imageRatio = in_array($row['image_ratio'], self::IMAGE_RATIOS, true) ? $row['image_ratio'] : 'adapt';

        $mobileColumns = max(1, min(3, (int) $row['mobile_columns']));
        $desktopColumns = max(1, min(6, (int) $row['desktop_columns']));
        $mobileGap = max(0, min(self::MAX_GAP, (int) $row['mobile_gap']));
        $desktopGap = max(0, min(self::MAX_GAP, (int) $row['desktop_gap']));
        $mobileGridGaps = (($mobileColumns - 1) * $mobileGap) / 16;

        $mobileTextAlignment = in_array($row['mobile_text_alignment'], self::TEXT_ALIGNMENTS, true)
            ? $row['mobile_text_alignment']
            : 'left';
        $desktopTextAlignment = in_array($row['desktop_text_alignment'], self::TEXT_ALIGNMENTS, true)
            ? $row['desktop_text_alignment']
            : 'left';

        $customColors = (bool) $row['custom_colors'];
        $subheading = trim((string) ($row['subheading'] ?? ''));
        $heading = trim((string) ($row['heading'] ?? ''));
        $text = trim((string) ($row['text'] ?? ''));

        $items = [];

        foreach ($row['items'] ?? [] as $itemRow) {
            $image = KsColumnsImage::present(
                KsColumnsImage::parse((string) ($itemRow['image'] ?? '')),
                $this->context->link
            );
            $icon = in_array((string) ($itemRow['icon'] ?? ''), self::ICONS, true) ? (string) $itemRow['icon'] : 'none';
            if ($icon === 'none') {
                $icon = '';
            }

            $buttonLabel = trim((string) ($itemRow['button_label'] ?? ''));
            $buttonLink = trim((string) ($itemRow['button_link'] ?? ''));
            $buttonStyle = in_array((string) ($itemRow['button_style'] ?? ''), self::BUTTON_STYLES, true)
                ? (string) $itemRow['button_style']
                : 'btn-text-outline';

            $button = null;
            if ($buttonLabel !== '' && $buttonLink !== '' && KsColumnsBlock::isSafeLink($buttonLink)) {
                $button = [
                    'label' => $buttonLabel,
                    'link' => $buttonLink,
                    'style' => $buttonStyle,
                ];
            }

            $items[] = [
                'id' => (int) $itemRow['id_ks_columns_item'],
                'image' => $image,
                'image_alt' => trim((string) ($itemRow['image_alt'] ?? '')),
                'icon' => $image ? '' : $icon,
                'heading' => trim((string) ($itemRow['heading'] ?? '')),
                'text' => trim((string) ($itemRow['text'] ?? '')),
                'button' => $button,
            ];
        }

        // Responsive sizes hint for uploaded column images.
        $mobileFraction = (int) ceil(100 / $mobileColumns);
        $desktopMaxPx = (int) ceil(1280 / $desktopColumns);
        $imageSizes = sprintf('(min-width: 1200px) %dpx, %dvw', $desktopMaxPx, $mobileFraction);

        return [
            'id' => (int) $row['id_ks_columns'],
            'subheading' => $subheading,
            'heading' => $heading,
            'text' => $text,
            'has_header' => $subheading !== '' || $heading !== '' || $text !== '',
            'card_layout' => $cardLayout,
            'icon_size' => $iconSize,
            'image_ratio' => $imageRatio,
            'image_sizes' => $imageSizes,
            'mobile_columns' => $mobileColumns,
            'mobile_scroll' => (bool) $row['mobile_scroll'],
            'mobile_text_alignment' => $mobileTextAlignment,
            'mobile_gap' => $this->formatRem($mobileGap),
            'mobile_grid_gaps' => $this->formatRemFloat($mobileGridGaps),
            'desktop_columns' => $desktopColumns,
            'desktop_text_alignment' => $desktopTextAlignment,
            'desktop_gap' => $this->formatRem($desktopGap),
            'surface_background' => !$customColors && (bool) $row['surface_background'],
            'column_surface_background' => !$customColors && (bool) $row['column_surface_background'],
            'custom_colors' => $customColors,
            'background_rgb' => $customColors ? KsColumnsBlock::hexToRgb((string) $row['background_color']) : '',
            'column_background_rgb' => $customColors ? KsColumnsBlock::hexToRgb((string) $row['column_background_color']) : '',
            'text_rgb' => $customColors ? KsColumnsBlock::hexToRgb((string) $row['text_color']) : '',
            'accent_rgb' => $customColors ? KsColumnsBlock::hexToRgb((string) $row['accent_color']) : '',
            'padding_top' => $this->formatEm((int) $row['padding_top']),
            'padding_bottom' => $this->formatEm((int) $row['padding_bottom']),
            'items' => $items,
        ];
    }

    // Back office: drag-and-drop list of Columns section blocks.
    private function renderBlockList(): string
    {
        $rows = KsColumnsBlock::getListRows(
            (int) $this->context->language->id,
            Shop::getContextListShopID()
        );

        foreach ($rows as &$row) {
            $row['placement_label'] = $this->formatPlacement((string) $row['placement'], (string) $row['target_ids']);
            $row['heading'] = trim((string) ($row['heading'] ?? '')) !== '' ? $row['heading'] : '—';
            $row['position'] = (int) $row['position'];
        }
        unset($row);

        $helper = new HelperList();
        $helper->shopLinkType = '';
        $helper->simple_header = false;
        $helper->identifier = 'id_ks_columns';
        $helper->table = 'ks_columns';
        $helper->table_id = 'module-' . $this->name;
        $helper->position_identifier = 'id_ks_columns';
        $helper->position_group_identifier = 0;
        $helper->orderBy = 'position';
        $helper->orderWay = 'ASC';
        $helper->actions = ['edit', 'delete'];
        $helper->show_toolbar = true;
        $helper->toolbar_btn = [
            'new' => [
                'href' => $this->getConfigureUrl() . '&addks_columns',
                'desc' => $this->trans('Add block', [], 'Modules.Kscolumns.Admin'),
            ],
        ];
        $helper->title = $this->trans('Columns blocks', [], 'Modules.Kscolumns.Admin');
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->listTotal = count($rows);
        $helper->no_link = true;

        return $helper->generateList($rows, [
            'position' => [
                'title' => $this->trans('Position', [], 'Modules.Kscolumns.Admin'),
                'position' => 'position',
                'align' => 'center',
                'class' => 'fixed-width-xs',
                'search' => false,
                'orderby' => false,
            ],
            'title' => [
                'title' => $this->trans('Block', [], 'Modules.Kscolumns.Admin'),
                'search' => false,
                'orderby' => false,
            ],
            'placement_label' => [
                'title' => $this->trans('Placement', [], 'Modules.Kscolumns.Admin'),
                'search' => false,
                'orderby' => false,
            ],
            'items_count' => [
                'title' => $this->trans('Columns', [], 'Modules.Kscolumns.Admin'),
                'align' => 'center',
                'class' => 'fixed-width-xs',
                'search' => false,
                'orderby' => false,
            ],
            'active' => [
                'title' => $this->trans('Enabled', [], 'Modules.Kscolumns.Admin'),
                'active' => 'status',
                'type' => 'bool',
                'align' => 'center',
                'class' => 'fixed-width-xs',
                'search' => false,
                'orderby' => false,
            ],
        ]);
    }

    // Back office: drag-and-drop list of column items inside one section block.
    private function renderItemList(KsColumnsBlock $block): string
    {
        $idBlock = (int) $block->id;
        $rows = KsColumnsItem::getListRows($idBlock, (int) $this->context->language->id);
        $iconLabels = $this->getIconLabels();

        foreach ($rows as &$row) {
            $hasImage = KsColumnsImage::parse((string) ($row['image'] ?? '')) !== null;
            $icon = (string) ($row['icon'] ?? 'none');
            if ($hasImage) {
                $row['media_label'] = $this->trans('Image', [], 'Modules.Kscolumns.Admin');
            } elseif ($icon !== '' && $icon !== 'none' && isset($iconLabels[$icon])) {
                $row['media_label'] = $iconLabels[$icon];
            } else {
                $row['media_label'] = '—';
            }

            $row['heading'] = trim((string) ($row['heading'] ?? '')) !== '' ? $row['heading'] : '—';
            $row['position'] = (int) $row['position'];
        }
        unset($row);

        $helper = new HelperList();
        $helper->shopLinkType = '';
        $helper->simple_header = false;
        $helper->identifier = 'id_ks_columns_item';
        $helper->table = 'ks_columns_item';
        $helper->table_id = 'module-' . $this->name;
        $helper->position_identifier = 'id_ks_columns_item';
        $helper->position_group_identifier = $idBlock;
        $helper->orderBy = 'position';
        $helper->orderWay = 'ASC';
        $helper->actions = ['edit', 'delete'];
        $helper->show_toolbar = true;
        $helper->toolbar_btn = [
            'new' => [
                'href' => $this->getConfigureUrl() . '&addks_columns_item&id_ks_columns=' . $idBlock,
                'desc' => $this->trans('Add column', [], 'Modules.Kscolumns.Admin'),
            ],
        ];
        $helper->title = $this->trans('Columns in this block', [], 'Modules.Kscolumns.Admin');
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name . '&id_ks_columns=' . $idBlock;
        $helper->listTotal = count($rows);
        $helper->no_link = true;

        return $helper->generateList($rows, [
            'position' => [
                'title' => $this->trans('Position', [], 'Modules.Kscolumns.Admin'),
                'position' => 'position',
                'align' => 'center',
                'class' => 'fixed-width-xs',
                'search' => false,
                'orderby' => false,
            ],
            'heading' => [
                'title' => $this->trans('Heading', [], 'Modules.Kscolumns.Admin'),
                'search' => false,
                'orderby' => false,
            ],
            'media_label' => [
                'title' => $this->trans('Icon / image', [], 'Modules.Kscolumns.Admin'),
                'search' => false,
                'orderby' => false,
            ],
            'active' => [
                'title' => $this->trans('Enabled', [], 'Modules.Kscolumns.Admin'),
                'active' => 'status',
                'type' => 'bool',
                'align' => 'center',
                'class' => 'fixed-width-xs',
                'search' => false,
                'orderby' => false,
            ],
        ]);
    }

    // Back office: add/edit form for one section block.
    private function renderBlockForm(KsColumnsBlock $block, bool $fromPost): string
    {
        $isEdit = Validate::isLoadedObject($block);

        $form = [
            'form' => [
                'legend' => [
                    'title' => $isEdit
                        ? $this->trans('Edit block', [], 'Modules.Kscolumns.Admin')
                        : $this->trans('Add block', [], 'Modules.Kscolumns.Admin'),
                    'icon' => 'icon-th-large',
                ],
                'input' => [
                    [
                        'type' => 'hidden',
                        'name' => 'id_ks_columns',
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Name', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'title',
                        'required' => true,
                        'desc' => $this->trans('Shown only in the back office list.', [], 'Modules.Kscolumns.Admin'),
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Enabled', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'active',
                        'is_bool' => true,
                        'values' => $this->yesNoValues('active'),
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Placement', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'placement',
                        'desc' => $this->trans('Homepage blocks show where KS Columns sits on displayHome in Design > Positions. Top and bottom placements show full width above the breadcrumb or above the footer.', [], 'Modules.Kscolumns.Admin'),
                        'options' => [
                            'query' => $this->getPlacementOptions(),
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Only on these IDs', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'target_ids',
                        'desc' => $this->trans('For product, category, or CMS placements: comma-separated product, category, or CMS page IDs (for example: 1, 5, 12). Leave empty to show on all of those pages.', [], 'Modules.Kscolumns.Admin'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Section subheading', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'subheading',
                        'lang' => true,
                        'desc' => $this->trans('Optional accent eyebrow shown above the section heading.', [], 'Modules.Kscolumns.Admin'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Section heading', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'heading',
                        'lang' => true,
                        'desc' => $this->trans('Optional heading shown above the columns.', [], 'Modules.Kscolumns.Admin'),
                    ],
                    [
                        'type' => 'textarea',
                        'label' => $this->trans('Section text', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'text',
                        'lang' => true,
                        'autoload_rte' => true,
                        'desc' => $this->trans('Optional short description shown below the section heading.', [], 'Modules.Kscolumns.Admin'),
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Card layout', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'card_layout',
                        'desc' => $this->trans('Horizontal places an icon beside the text (ideal for storefront benefits). Vertical stacks the icon or image above the text.', [], 'Modules.Kscolumns.Admin'),
                        'options' => [
                            'query' => [
                                ['id' => 'horizontal', 'name' => $this->trans('Horizontal (icon beside text)', [], 'Modules.Kscolumns.Admin')],
                                ['id' => 'vertical', 'name' => $this->trans('Vertical (media above text)', [], 'Modules.Kscolumns.Admin')],
                            ],
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Icon size', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'icon_size',
                        'options' => [
                            'query' => array_map(
                                fn ($size) => ['id' => $size, 'name' => $size . ' px'],
                                self::ICON_SIZES
                            ),
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Image ratio', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'image_ratio',
                        'desc' => $this->trans('Applies to columns that have an uploaded image.', [], 'Modules.Kscolumns.Admin'),
                        'options' => [
                            'query' => [
                                ['id' => 'adapt', 'name' => $this->trans('Adapt to image', [], 'Modules.Kscolumns.Admin')],
                                ['id' => 'square', 'name' => $this->trans('Square (1:1)', [], 'Modules.Kscolumns.Admin')],
                                ['id' => 'landscape', 'name' => $this->trans('Landscape (4:3)', [], 'Modules.Kscolumns.Admin')],
                                ['id' => 'widescreen', 'name' => $this->trans('Widescreen (16:9)', [], 'Modules.Kscolumns.Admin')],
                                ['id' => 'portrait', 'name' => $this->trans('Portrait (4:5)', [], 'Modules.Kscolumns.Admin')],
                                ['id' => 'vertical', 'name' => $this->trans('Vertical (9:16)', [], 'Modules.Kscolumns.Admin')],
                            ],
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Mobile columns', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'mobile_columns',
                        'options' => [
                            'query' => [
                                ['id' => 1, 'name' => '1'],
                                ['id' => 2, 'name' => '2'],
                                ['id' => 3, 'name' => '3'],
                            ],
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Mobile horizontal scroll', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'mobile_scroll',
                        'is_bool' => true,
                        'desc' => $this->trans('Lets shoppers swipe columns horizontally on mobile with a peek of the next column.', [], 'Modules.Kscolumns.Admin'),
                        'values' => $this->yesNoValues('mobile_scroll'),
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Mobile text alignment', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'mobile_text_alignment',
                        'options' => [
                            'query' => $this->getTextAlignmentOptions(),
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Mobile gap', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'mobile_gap',
                        'suffix' => 'px',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->trans('Space between columns on mobile (0–80).', [], 'Modules.Kscolumns.Admin'),
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Desktop columns', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'desktop_columns',
                        'options' => [
                            'query' => [
                                ['id' => 1, 'name' => '1'],
                                ['id' => 2, 'name' => '2'],
                                ['id' => 3, 'name' => '3'],
                                ['id' => 4, 'name' => '4'],
                                ['id' => 5, 'name' => '5'],
                                ['id' => 6, 'name' => '6'],
                            ],
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Desktop text alignment', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'desktop_text_alignment',
                        'options' => [
                            'query' => $this->getTextAlignmentOptions(),
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Desktop gap', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'desktop_gap',
                        'suffix' => 'px',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->trans('Space between columns on desktop (0–80).', [], 'Modules.Kscolumns.Admin'),
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Section surface background', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'surface_background',
                        'is_bool' => true,
                        'desc' => $this->trans('Uses the theme surface color for the section background when custom colors are off.', [], 'Modules.Kscolumns.Admin'),
                        'values' => $this->yesNoValues('surface_background'),
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Column surface background', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'column_surface_background',
                        'is_bool' => true,
                        'desc' => $this->trans('Gives each column card the theme surface background and padding when custom colors are off.', [], 'Modules.Kscolumns.Admin'),
                        'values' => $this->yesNoValues('column_surface_background'),
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Use custom colors', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'custom_colors',
                        'is_bool' => true,
                        'desc' => $this->trans('Overrides the theme colors for this block.', [], 'Modules.Kscolumns.Admin'),
                        'values' => $this->yesNoValues('custom_colors'),
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->trans('Background color', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'background_color',
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->trans('Column background color', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'column_background_color',
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->trans('Text color', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'text_color',
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->trans('Accent color', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'accent_color',
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Top spacing', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'padding_top',
                        'suffix' => 'px',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->trans('0–160. Default is 60.', [], 'Modules.Kscolumns.Admin'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Bottom spacing', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'padding_bottom',
                        'suffix' => 'px',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->trans('0–160. Default is 60.', [], 'Modules.Kscolumns.Admin'),
                    ],
                ],
                'buttons' => [
                    [
                        'href' => $this->getConfigureUrl(),
                        'title' => $this->trans('Back to list', [], 'Modules.Kscolumns.Admin'),
                        'icon' => 'process-icon-back',
                    ],
                ],
                'submit' => [
                    'title' => $this->trans('Save', [], 'Modules.Kscolumns.Admin'),
                ],
            ],
        ];

        if (Shop::isFeatureActive()) {
            $form['form']['input'][] = [
                'type' => 'shop',
                'label' => $this->trans('Shop association', [], 'Modules.Kscolumns.Admin'),
                'name' => 'checkBoxShopAsso',
            ];
        }

        $helper = new HelperForm();
        $helper->show_toolbar = false;
        $helper->table = 'ks_columns';
        $helper->identifier = 'id_ks_columns';
        $helper->id = (int) $block->id;
        $helper->module = $this;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG', 0);
        $helper->submit_action = 'submitKsColumnsBlock';
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->tpl_vars = [
            'fields_value' => $this->getBlockFormValues($block, $fromPost),
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => $this->context->language->id,
        ];

        return $helper->generateForm([$form]);
    }

    // Back office: add/edit form for one column item inside a section block.
    private function renderItemForm(KsColumnsBlock $block, KsColumnsItem $item, bool $fromPost): string
    {
        $isEdit = Validate::isLoadedObject($item);
        $image = KsColumnsImage::parse((string) $item->image);
        $imageField = [
            'type' => 'file',
            'label' => $this->trans('Image (optional)', [], 'Modules.Kscolumns.Admin'),
            'name' => 'column_image',
            'display_image' => true,
            'desc' => $this->trans('JPG, PNG, WebP, or AVIF. When an image is uploaded, it is shown instead of the icon.', [], 'Modules.Kscolumns.Admin'),
        ];

        if ($image) {
            $previewWidth = $image['widths'][0];
            $imageField['image'] = '<img src="' . htmlspecialchars(
                KsColumnsImage::getUrl($image, $previewWidth, $this->context->link),
                ENT_QUOTES,
                'UTF-8'
            ) . '" alt="" style="max-width: 240px; height: auto; display: block;">';
            $imageField['size'] = KsColumnsImage::getFileSize($image);
            $imageField['delete_url'] = $this->getConfigureUrl()
                . '&deleteKsColumnsItemImage=1&id_ks_columns_item=' . (int) $item->id
                . '&id_ks_columns=' . (int) $block->id;
        }

        $form = [
            'form' => [
                'legend' => [
                    'title' => $isEdit
                        ? $this->trans('Edit column', [], 'Modules.Kscolumns.Admin')
                        : $this->trans('Add column', [], 'Modules.Kscolumns.Admin'),
                    'icon' => 'icon-columns',
                ],
                'input' => [
                    [
                        'type' => 'hidden',
                        'name' => 'id_ks_columns',
                    ],
                    [
                        'type' => 'hidden',
                        'name' => 'id_ks_columns_item',
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Enabled', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'active',
                        'is_bool' => true,
                        'values' => $this->yesNoValues('item_active'),
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Icon', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'icon',
                        'desc' => $this->trans('Line icon drawn in the section text color. Ignored if an image is uploaded below.', [], 'Modules.Kscolumns.Admin'),
                        'options' => [
                            'query' => $this->getIconOptions(),
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    $imageField,
                    [
                        'type' => 'text',
                        'label' => $this->trans('Image alt text', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'image_alt',
                        'lang' => true,
                        'desc' => $this->trans('Describes the image for screen readers. Leave empty if decorative.', [], 'Modules.Kscolumns.Admin'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Heading', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'heading',
                        'lang' => true,
                    ],
                    [
                        'type' => 'textarea',
                        'label' => $this->trans('Text', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'text',
                        'lang' => true,
                        'autoload_rte' => true,
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Button label', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'button_label',
                        'lang' => true,
                        'desc' => $this->trans('Optional. Both label and link are required to show a button.', [], 'Modules.Kscolumns.Admin'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Button link', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'button_link',
                        'lang' => true,
                        'desc' => $this->trans('A path on this shop (starting with /) or a full http(s) URL.', [], 'Modules.Kscolumns.Admin'),
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Button style', [], 'Modules.Kscolumns.Admin'),
                        'name' => 'button_style',
                        'options' => [
                            'query' => $this->getButtonStyleOptions(),
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                ],
                'buttons' => [
                    [
                        'href' => $this->getConfigureUrl() . '&updateks_columns=1&id_ks_columns=' . (int) $block->id,
                        'title' => $this->trans('Back to block', [], 'Modules.Kscolumns.Admin'),
                        'icon' => 'process-icon-back',
                    ],
                ],
                'submit' => [
                    'title' => $this->trans('Save column', [], 'Modules.Kscolumns.Admin'),
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->show_toolbar = false;
        $helper->table = 'ks_columns_item';
        $helper->identifier = 'id_ks_columns_item';
        $helper->id = (int) $item->id;
        $helper->module = $this;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG', 0);
        $helper->submit_action = 'submitKsColumnsItem';
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->tpl_vars = [
            'fields_value' => $this->getItemFormValues($block, $item, $fromPost),
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => $this->context->language->id,
        ];

        return $helper->generateForm([$form]);
    }

    private function getBlockFormValues(KsColumnsBlock $block, bool $fromPost): array
    {
        $fields = [
            'id_ks_columns', 'title', 'active', 'placement', 'target_ids',
            'card_layout', 'icon_size', 'image_ratio',
            'mobile_columns', 'mobile_scroll', 'mobile_text_alignment', 'mobile_gap',
            'desktop_columns', 'desktop_text_alignment', 'desktop_gap',
            'surface_background', 'column_surface_background', 'custom_colors',
            'background_color', 'column_background_color', 'text_color', 'accent_color',
            'padding_top', 'padding_bottom',
        ];
        $values = [];

        foreach ($fields as $field) {
            $default = $field === 'id_ks_columns' ? (int) $block->id : $block->{$field};
            $values[$field] = $fromPost ? Tools::getValue($field, $default) : $default;
        }

        $languages = Language::getLanguages(false);

        foreach (['subheading', 'heading', 'text'] as $field) {
            $values[$field] = [];

            foreach ($languages as $language) {
                $idLang = (int) $language['id_lang'];
                $stored = is_array($block->{$field}) ? (string) ($block->{$field}[$idLang] ?? '') : '';
                $values[$field][$idLang] = $fromPost
                    ? (string) Tools::getValue($field . '_' . $idLang, $stored)
                    : $stored;
            }
        }

        return $values;
    }

    private function getItemFormValues(KsColumnsBlock $block, KsColumnsItem $item, bool $fromPost): array
    {
        $values = [
            'id_ks_columns' => (int) $block->id,
            'id_ks_columns_item' => (int) $item->id,
            'active' => $fromPost ? Tools::getValue('active', $item->active) : $item->active,
            'icon' => $fromPost ? Tools::getValue('icon', $item->icon) : $item->icon,
            'button_style' => $fromPost ? Tools::getValue('button_style', $item->button_style) : $item->button_style,
        ];

        $languages = Language::getLanguages(false);

        foreach (['image_alt', 'heading', 'text', 'button_label', 'button_link'] as $field) {
            $values[$field] = [];

            foreach ($languages as $language) {
                $idLang = (int) $language['id_lang'];
                $stored = is_array($item->{$field}) ? (string) ($item->{$field}[$idLang] ?? '') : '';
                $values[$field][$idLang] = $fromPost
                    ? (string) Tools::getValue($field . '_' . $idLang, $stored)
                    : $stored;
            }
        }

        return $values;
    }

    /**
     * Validates and saves a section block from the back office form. Returns errors, or an empty
     * list on success.
     */
    private function saveBlock(KsColumnsBlock $block): array
    {
        $errors = [];

        $title = trim((string) Tools::getValue('title'));
        if ($title === '' || !Validate::isGenericName($title)) {
            $errors[] = $this->trans('Please enter a valid block name.', [], 'Modules.Kscolumns.Admin');
        }

        $placement = (string) Tools::getValue('placement', 'home');
        if (!in_array($placement, self::PLACEMENTS, true)) {
            $errors[] = $this->trans('Please choose a valid placement.', [], 'Modules.Kscolumns.Admin');
        }

        $targetIdsRaw = trim((string) Tools::getValue('target_ids'));
        if ($targetIdsRaw !== '' && !preg_match('/^[0-9,\s]+$/', $targetIdsRaw)) {
            $errors[] = $this->trans('Target IDs must be numbers separated by commas.', [], 'Modules.Kscolumns.Admin');
        }

        $cardLayout = (string) Tools::getValue('card_layout', 'horizontal');
        if (!in_array($cardLayout, self::CARD_LAYOUTS, true)) {
            $errors[] = $this->trans('Please choose a valid card layout.', [], 'Modules.Kscolumns.Admin');
        }

        $iconSize = (int) Tools::getValue('icon_size', 28);
        if (!in_array($iconSize, self::ICON_SIZES, true)) {
            $errors[] = $this->trans('Please choose a valid icon size.', [], 'Modules.Kscolumns.Admin');
        }

        $imageRatio = (string) Tools::getValue('image_ratio', 'adapt');
        if (!in_array($imageRatio, self::IMAGE_RATIOS, true)) {
            $errors[] = $this->trans('Please choose a valid image ratio.', [], 'Modules.Kscolumns.Admin');
        }

        $mobileColumns = (int) Tools::getValue('mobile_columns', 1);
        if ($mobileColumns < 1 || $mobileColumns > 3) {
            $errors[] = $this->trans('Mobile columns must be between 1 and 3.', [], 'Modules.Kscolumns.Admin');
        }

        $desktopColumns = (int) Tools::getValue('desktop_columns', 3);
        if ($desktopColumns < 1 || $desktopColumns > 6) {
            $errors[] = $this->trans('Desktop columns must be between 1 and 6.', [], 'Modules.Kscolumns.Admin');
        }

        $mobileTextAlignment = (string) Tools::getValue('mobile_text_alignment', 'left');
        $desktopTextAlignment = (string) Tools::getValue('desktop_text_alignment', 'left');
        if (!in_array($mobileTextAlignment, self::TEXT_ALIGNMENTS, true)
            || !in_array($desktopTextAlignment, self::TEXT_ALIGNMENTS, true)
        ) {
            $errors[] = $this->trans('Please choose a valid text alignment.', [], 'Modules.Kscolumns.Admin');
        }

        $mobileGap = $this->validateRange('mobile_gap', 0, self::MAX_GAP, $this->trans('Mobile gap must be between 0 and 80.', [], 'Modules.Kscolumns.Admin'), $errors);
        $desktopGap = $this->validateRange('desktop_gap', 0, self::MAX_GAP, $this->trans('Desktop gap must be between 0 and 80.', [], 'Modules.Kscolumns.Admin'), $errors);
        $paddingTop = $this->validateRange('padding_top', 0, self::MAX_SPACING, $this->trans('Top spacing must be between 0 and 160.', [], 'Modules.Kscolumns.Admin'), $errors);
        $paddingBottom = $this->validateRange('padding_bottom', 0, self::MAX_SPACING, $this->trans('Bottom spacing must be between 0 and 160.', [], 'Modules.Kscolumns.Admin'), $errors);

        $colors = [];
        foreach (['background_color', 'column_background_color', 'text_color', 'accent_color'] as $colorField) {
            $value = strtolower(trim((string) Tools::getValue($colorField)));

            if (!KsColumnsBlock::isHexColor($value)) {
                $errors[] = $this->trans('Colors must be 6-digit hex values (for example #0069a9).', [], 'Modules.Kscolumns.Admin');
                break;
            }

            $colors[$colorField] = $value;
        }

        $languages = Language::getLanguages(false);
        $subheadingValues = [];
        $headingValues = [];
        $textValues = [];

        foreach ($languages as $language) {
            $idLang = (int) $language['id_lang'];
            $subheading = trim((string) Tools::getValue('subheading_' . $idLang));
            $heading = trim((string) Tools::getValue('heading_' . $idLang));
            $text = trim((string) Tools::getValue('text_' . $idLang));

            if (!Validate::isCleanHtml($subheading) || !Validate::isCleanHtml($heading) || !Validate::isCleanHtml($text)) {
                $errors[] = $this->trans('Section header contains disallowed HTML.', [], 'Modules.Kscolumns.Admin');
                break;
            }

            $subheadingValues[$idLang] = $subheading;
            $headingValues[$idLang] = $heading;
            $textValues[$idLang] = $text;
        }

        if ($errors) {
            return $errors;
        }

        $isNew = !Validate::isLoadedObject($block);

        $block->title = $title;
        $block->active = (int) (bool) Tools::getValue('active');
        $block->placement = $placement;
        $block->target_ids = isset(self::TARGET_PAGES[$placement])
            ? KsColumnsBlock::normalizeTargetIds($targetIdsRaw)
            : '';
        $block->card_layout = $cardLayout;
        $block->icon_size = $iconSize;
        $block->image_ratio = $imageRatio;
        $block->mobile_columns = $mobileColumns;
        $block->mobile_scroll = (int) (bool) Tools::getValue('mobile_scroll');
        $block->mobile_text_alignment = $mobileTextAlignment;
        $block->mobile_gap = $mobileGap;
        $block->desktop_columns = $desktopColumns;
        $block->desktop_text_alignment = $desktopTextAlignment;
        $block->desktop_gap = $desktopGap;
        $block->surface_background = (int) (bool) Tools::getValue('surface_background');
        $block->column_surface_background = (int) (bool) Tools::getValue('column_surface_background');
        $block->custom_colors = (int) (bool) Tools::getValue('custom_colors');
        $block->background_color = $colors['background_color'];
        $block->column_background_color = $colors['column_background_color'];
        $block->text_color = $colors['text_color'];
        $block->accent_color = $colors['accent_color'];
        $block->padding_top = $paddingTop;
        $block->padding_bottom = $paddingBottom;
        $block->subheading = $subheadingValues;
        $block->heading = $headingValues;
        $block->text = $textValues;

        if ($isNew) {
            $block->position = KsColumnsBlock::getNextPosition();
        }

        if (Shop::isFeatureActive()) {
            $shopIds = $this->getSubmittedShopIds();

            if (!$shopIds) {
                return [$this->trans('Please select at least one shop.', [], 'Modules.Kscolumns.Admin')];
            }

            $block->id_shop_list = $shopIds;
        }

        $validationError = $block->validateFields(false, true);
        if ($validationError !== true) {
            return [is_string($validationError) ? $validationError : $this->trans('Invalid block fields.', [], 'Modules.Kscolumns.Admin')];
        }

        $langValidationError = $block->validateFieldsLang(false, true);
        if ($langValidationError !== true) {
            return [is_string($langValidationError) ? $langValidationError : $this->trans('Invalid translated fields.', [], 'Modules.Kscolumns.Admin')];
        }

        $saved = $isNew ? $block->add() : $block->update();

        return $saved ? [] : [$this->trans('Could not save the block.', [], 'Modules.Kscolumns.Admin')];
    }

    /**
     * Validates and saves one column item. Returns errors, or an empty list on success.
     */
    private function saveItem(KsColumnsBlock $block, KsColumnsItem $item): array
    {
        $errors = [];

        $icon = (string) Tools::getValue('icon', 'none');
        if (!in_array($icon, self::ICONS, true)) {
            $errors[] = $this->trans('Please choose a valid icon.', [], 'Modules.Kscolumns.Admin');
        }

        $buttonStyle = (string) Tools::getValue('button_style', 'btn-text-outline');
        if (!in_array($buttonStyle, self::BUTTON_STYLES, true)) {
            $errors[] = $this->trans('Please choose a valid button style.', [], 'Modules.Kscolumns.Admin');
        }

        $languages = Language::getLanguages(false);
        $langData = [
            'image_alt' => [],
            'heading' => [],
            'text' => [],
            'button_label' => [],
            'button_link' => [],
        ];

        foreach ($languages as $language) {
            $idLang = (int) $language['id_lang'];

            foreach (array_keys($langData) as $field) {
                $value = trim((string) Tools::getValue($field . '_' . $idLang));

                if ($field === 'button_link') {
                    if (!KsColumnsBlock::isSafeLink($value)) {
                        $errors[] = $this->trans('Links must start with / or http(s)://.', [], 'Modules.Kscolumns.Admin');
                        break 2;
                    }
                } elseif (!Validate::isCleanHtml($value)) {
                    $errors[] = $this->trans('Column content contains disallowed HTML.', [], 'Modules.Kscolumns.Admin');
                    break 2;
                }

                $langData[$field][$idLang] = $value;
            }
        }

        $newImage = null;
        $upload = $_FILES['column_image'] ?? null;

        if (!$errors && $upload && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $newImage = $this->handleImageUpload($upload, $errors);
        }

        if ($errors) {
            return $errors;
        }

        $isNew = !Validate::isLoadedObject($item);
        $previousImage = KsColumnsImage::parse((string) $item->image);

        $item->id_ks_columns = (int) $block->id;
        $item->active = (int) (bool) Tools::getValue('active');
        $item->icon = $icon;
        $item->button_style = $buttonStyle;
        $item->image_alt = $langData['image_alt'];
        $item->heading = $langData['heading'];
        $item->text = $langData['text'];
        $item->button_label = $langData['button_label'];
        $item->button_link = $langData['button_link'];

        if ($newImage !== null) {
            $item->image = (string) json_encode($newImage);
        }

        if ($isNew) {
            $item->position = KsColumnsItem::getNextPosition((int) $block->id);
        }

        $validationError = $item->validateFields(false, true);
        if ($validationError !== true) {
            if ($newImage !== null) {
                KsColumnsImage::delete($newImage);
            }

            return [is_string($validationError) ? $validationError : $this->trans('Invalid column fields.', [], 'Modules.Kscolumns.Admin')];
        }

        $langValidationError = $item->validateFieldsLang(false, true);
        if ($langValidationError !== true) {
            if ($newImage !== null) {
                KsColumnsImage::delete($newImage);
            }

            return [is_string($langValidationError) ? $langValidationError : $this->trans('Invalid translated fields.', [], 'Modules.Kscolumns.Admin')];
        }

        $saved = $isNew ? $item->add() : $item->update();

        if (!$saved) {
            if ($newImage !== null) {
                KsColumnsImage::delete($newImage);
            }

            return [$this->trans('Could not save the column.', [], 'Modules.Kscolumns.Admin')];
        }

        if ($newImage !== null && $previousImage) {
            KsColumnsImage::delete($previousImage);
        }

        return [];
    }

    private function handleImageUpload(array $upload, array &$errors): ?array
    {
        if (($upload['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $errors[] = $this->trans('The image upload failed.', [], 'Modules.Kscolumns.Admin');

            return null;
        }

        $ext = strtolower(pathinfo((string) ($upload['name'] ?? ''), PATHINFO_EXTENSION));
        $type = KsColumnsImage::TYPES[$ext] ?? null;

        if ($type === null) {
            $errors[] = $this->trans('Images must be JPG, PNG, WebP, or AVIF.', [], 'Modules.Kscolumns.Admin');

            return null;
        }

        $imageError = ImageManager::validateUpload($upload, 0, array_keys(KsColumnsImage::TYPES));
        if ($imageError) {
            $errors[] = $imageError;

            return null;
        }

        $image = KsColumnsImage::create((string) $upload['tmp_name'], $type);
        if (!$image) {
            $errors[] = $this->trans('Could not process the uploaded image.', [], 'Modules.Kscolumns.Admin');

            return null;
        }

        return $image;
    }

    private function validateRange(string $field, int $min, int $max, string $message, array &$errors): int
    {
        $raw = trim((string) Tools::getValue($field));

        if ($raw === '' || !ctype_digit($raw)) {
            $errors[] = $message;

            return $min;
        }

        $value = (int) $raw;

        if ($value < $min || $value > $max) {
            $errors[] = $message;
        }

        return $value;
    }

    // Handles AJAX drag-and-drop position updates for both sections (group 0) and items (group > 0).
    private function updatePositions(): void
    {
        $rows = Tools::getValue('module-' . $this->name);
        $ids = [];
        $groupId = 0;

        foreach (is_array($rows) ? $rows : [] as $row) {
            $parts = explode('_', (string) $row);

            if (isset($parts[1], $parts[2]) && ctype_digit($parts[1]) && ctype_digit($parts[2])) {
                $groupId = (int) $parts[1];
                $ids[] = (int) $parts[2];
            }
        }

        if ($groupId > 0) {
            $success = $ids && KsColumnsItem::updatePositions($groupId, $ids);
        } else {
            $success = $ids && KsColumnsBlock::updatePositions($ids);
        }

        if ($success) {
            $this->_clearCache(self::TEMPLATE);
        }

        header('Content-Type: application/json');
        exit(json_encode(['success' => $success]));
    }

    private function getSubmittedShopIds(): array
    {
        $raw = Tools::getValue('checkBoxShopAsso_ks_columns');

        if (!is_array($raw)) {
            return Shop::getContextListShopID();
        }

        return array_values(array_unique(array_filter(array_map('intval', array_keys($raw)))));
    }

    private function getConfigureUrl(): string
    {
        return AdminController::$currentIndex . '&configure=' . $this->name
            . '&token=' . Tools::getAdminTokenLite('AdminModules');
    }

    private function redirectToConfigure(array $parameters): void
    {
        $query = $parameters ? '&' . http_build_query($parameters) : '';
        Tools::redirectAdmin($this->getConfigureUrl() . $query);
    }

    private function getMessage(): string
    {
        return match ((string) Tools::getValue('ksMessage')) {
            'created' => $this->displayConfirmation($this->trans('Block created. Add columns below.', [], 'Modules.Kscolumns.Admin')),
            'saved' => $this->displayConfirmation($this->trans('Block saved.', [], 'Modules.Kscolumns.Admin')),
            'status' => $this->displayConfirmation($this->trans('Block status updated.', [], 'Modules.Kscolumns.Admin')),
            'deleted' => $this->displayConfirmation($this->trans('Block deleted.', [], 'Modules.Kscolumns.Admin')),
            'item_saved' => $this->displayConfirmation($this->trans('Column saved.', [], 'Modules.Kscolumns.Admin')),
            'item_status' => $this->displayConfirmation($this->trans('Column status updated.', [], 'Modules.Kscolumns.Admin')),
            'item_deleted' => $this->displayConfirmation($this->trans('Column deleted.', [], 'Modules.Kscolumns.Admin')),
            'image_deleted' => $this->displayConfirmation($this->trans('Column image removed.', [], 'Modules.Kscolumns.Admin')),
            default => '',
        };
    }

    private function getPlacementOptions(): array
    {
        return [
            ['id' => 'home', 'name' => $this->trans('Homepage', [], 'Modules.Kscolumns.Admin')],
            ['id' => 'product_top', 'name' => $this->trans('Top of product pages', [], 'Modules.Kscolumns.Admin')],
            ['id' => 'product_bottom', 'name' => $this->trans('Bottom of product pages', [], 'Modules.Kscolumns.Admin')],
            ['id' => 'category_top', 'name' => $this->trans('Top of category pages', [], 'Modules.Kscolumns.Admin')],
            ['id' => 'category_bottom', 'name' => $this->trans('Bottom of category pages', [], 'Modules.Kscolumns.Admin')],
            ['id' => 'cms_top', 'name' => $this->trans('Top of CMS pages', [], 'Modules.Kscolumns.Admin')],
            ['id' => 'cms_bottom', 'name' => $this->trans('Bottom of CMS pages', [], 'Modules.Kscolumns.Admin')],
            ['id' => 'all_bottom', 'name' => $this->trans('Bottom of every page (except checkout)', [], 'Modules.Kscolumns.Admin')],
        ];
    }

    private function formatPlacement(string $placement, string $targetIds): string
    {
        $labels = array_column($this->getPlacementOptions(), 'name', 'id');
        $label = $labels[$placement] ?? $placement;
        $ids = KsColumnsBlock::parseTargetIds($targetIds);

        if ($ids && isset(self::TARGET_PAGES[$placement])) {
            $label .= ' (#' . implode(', #', $ids) . ')';
        }

        return $label;
    }

    private function getTextAlignmentOptions(): array
    {
        return [
            ['id' => 'left', 'name' => $this->trans('Left', [], 'Modules.Kscolumns.Admin')],
            ['id' => 'center', 'name' => $this->trans('Center', [], 'Modules.Kscolumns.Admin')],
            ['id' => 'right', 'name' => $this->trans('Right', [], 'Modules.Kscolumns.Admin')],
        ];
    }

    private function getButtonStyleOptions(): array
    {
        return [
            ['id' => 'btn-accent-solid', 'name' => $this->trans('Accent solid', [], 'Modules.Kscolumns.Admin')],
            ['id' => 'btn-accent-outline', 'name' => $this->trans('Accent outline', [], 'Modules.Kscolumns.Admin')],
            ['id' => 'btn-text-solid', 'name' => $this->trans('Dark solid', [], 'Modules.Kscolumns.Admin')],
            ['id' => 'btn-text-outline', 'name' => $this->trans('Dark outline', [], 'Modules.Kscolumns.Admin')],
            ['id' => 'btn-surface', 'name' => $this->trans('Surface', [], 'Modules.Kscolumns.Admin')],
        ];
    }

    private function getIconLabels(): array
    {
        return [
            'none' => $this->trans('None', [], 'Modules.Kscolumns.Admin'),
            'truck' => $this->trans('Shipping truck', [], 'Modules.Kscolumns.Admin'),
            'package' => $this->trans('Package', [], 'Modules.Kscolumns.Admin'),
            'refresh' => $this->trans('Returns', [], 'Modules.Kscolumns.Admin'),
            'return' => $this->trans('Return arrow', [], 'Modules.Kscolumns.Admin'),
            'lock' => $this->trans('Secure checkout', [], 'Modules.Kscolumns.Admin'),
            'shield' => $this->trans('Protection', [], 'Modules.Kscolumns.Admin'),
            'credit-card' => $this->trans('Payment', [], 'Modules.Kscolumns.Admin'),
            'award' => $this->trans('Warranty / Quality', [], 'Modules.Kscolumns.Admin'),
            'gift' => $this->trans('Gift', [], 'Modules.Kscolumns.Admin'),
            'tag' => $this->trans('Offer / Tag', [], 'Modules.Kscolumns.Admin'),
            'heart' => $this->trans('Heart', [], 'Modules.Kscolumns.Admin'),
            'star-outline' => $this->trans('Star', [], 'Modules.Kscolumns.Admin'),
            'clock' => $this->trans('Clock', [], 'Modules.Kscolumns.Admin'),
            'map-pin' => $this->trans('Store location', [], 'Modules.Kscolumns.Admin'),
            'phone' => $this->trans('Phone', [], 'Modules.Kscolumns.Admin'),
            'mail' => $this->trans('Email', [], 'Modules.Kscolumns.Admin'),
            'help-circle' => $this->trans('Help', [], 'Modules.Kscolumns.Admin'),
            'file-text' => $this->trans('Document', [], 'Modules.Kscolumns.Admin'),
            'list' => $this->trans('List', [], 'Modules.Kscolumns.Admin'),
            'ruler' => $this->trans('Size guide / Ruler', [], 'Modules.Kscolumns.Admin'),
            'share' => $this->trans('Share', [], 'Modules.Kscolumns.Admin'),
            'check' => $this->trans('Checkmark', [], 'Modules.Kscolumns.Admin'),
        ];
    }

    private function getIconOptions(): array
    {
        $options = [];

        foreach ($this->getIconLabels() as $id => $label) {
            $options[] = ['id' => $id, 'name' => $label];
        }

        return $options;
    }

    private function yesNoValues(string $prefix): array
    {
        return [
            ['id' => $prefix . '_on', 'value' => 1, 'label' => $this->trans('Yes', [], 'Modules.Kscolumns.Admin')],
            ['id' => $prefix . '_off', 'value' => 0, 'label' => $this->trans('No', [], 'Modules.Kscolumns.Admin')],
        ];
    }

    private function formatEm(int $px): string
    {
        return rtrim(rtrim(sprintf('%.4F', $px / 16), '0'), '.') . 'em';
    }

    private function formatRem(int $px): string
    {
        return rtrim(rtrim(sprintf('%.4F', $px / 16), '0'), '.') . 'rem';
    }

    private function formatRemFloat(float $rem): string
    {
        return rtrim(rtrim(sprintf('%.4F', $rem), '0'), '.') . 'rem';
    }

    // Seeds the default homepage Storefront benefits block with three icon columns.
    private function seedDefaultBlock(): void
    {
        $languages = Language::getLanguages(false);
        $langIds = array_map(fn ($lang) => (int) $lang['id_lang'], $languages);

        $block = new KsColumnsBlock();
        $block->title = 'Storefront benefits';
        $block->placement = 'home';
        $block->target_ids = '';
        $block->active = 1;
        $block->position = 0;
        $block->card_layout = 'horizontal';
        $block->icon_size = 28;
        $block->image_ratio = 'adapt';
        $block->mobile_columns = 1;
        $block->mobile_scroll = 0;
        $block->mobile_text_alignment = 'left';
        $block->mobile_gap = 16;
        $block->desktop_columns = 3;
        $block->desktop_text_alignment = 'left';
        $block->desktop_gap = 24;
        $block->surface_background = 0;
        $block->column_surface_background = 1;
        $block->custom_colors = 0;
        $block->background_color = '#ffffff';
        $block->column_background_color = '#f6f6f6';
        $block->text_color = '#0a0a0a';
        $block->accent_color = '#0069a9';
        $block->padding_top = 60;
        $block->padding_bottom = 60;
        $block->subheading = array_fill_keys($langIds, '');
        $block->heading = array_fill_keys($langIds, '');
        $block->text = array_fill_keys($langIds, '');

        $shopIds = Shop::getShops(false, null, true);
        if ($shopIds) {
            $block->id_shop_list = array_map('intval', $shopIds);
        }

        if (!$block->add()) {
            return;
        }

        $defaults = [
            [
                'icon' => 'truck',
                'heading' => 'Fast shipping',
                'text' => '<p>Orders ship quickly with tracking so you always know when your package arrives.</p>',
            ],
            [
                'icon' => 'refresh',
                'heading' => 'Easy returns',
                'text' => '<p>Simple, hassle-free returns within 30 days if something is not quite right.</p>',
            ],
            [
                'icon' => 'lock',
                'heading' => 'Secure checkout',
                'text' => '<p>Encrypted payments and trusted checkout options to keep every order protected.</p>',
            ],
        ];

        foreach ($defaults as $position => $data) {
            $item = new KsColumnsItem();
            $item->id_ks_columns = (int) $block->id;
            $item->active = 1;
            $item->position = $position;
            $item->icon = $data['icon'];
            $item->image = '';
            $item->button_style = 'btn-text-outline';
            $item->image_alt = array_fill_keys($langIds, '');
            $item->heading = array_fill_keys($langIds, $data['heading']);
            $item->text = array_fill_keys($langIds, $data['text']);
            $item->button_label = array_fill_keys($langIds, '');
            $item->button_link = array_fill_keys($langIds, '');
            $item->add();
        }
    }
}
