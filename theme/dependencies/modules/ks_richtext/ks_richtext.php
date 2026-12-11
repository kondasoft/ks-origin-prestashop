<?php
/**
 * KS Rich text: focused text and call-to-action blocks (subheading, heading, rich text, and up to
 * two buttons). Merchants add as many blocks as they need (Modules > KS Rich text > Configure),
 * each with its own per-language content, container width, text alignment, colors, spacing, and
 * placement, and drag them in the list to order them.
 *
 * Blocks are KsRichTextBlock objects (classes/). Each placement shows on one hook:
 * - Homepage: displayHome.
 * - Top of product, category, or CMS pages: displayWrapperTop, full width above the breadcrumb.
 * - Bottom of those pages, or of every page but the checkout: displayWrapperBottom, full width
 *   above the footer.
 * Product, category, and CMS placements can be limited to some IDs. On other hooks the module
 * shows nothing.
 *
 * Active blocks are read once per request. The output is cached per set of blocks shown, language,
 * and shop, and cleared whenever a block changes. actionFrontControllerSetMedia loads
 * assets/css/rich-text.css only on pages where a block shows.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/KsRichTextBlock.php';

use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

class Ks_Richtext extends Module implements WidgetInterface
{
    private const TEMPLATE = 'module:ks_richtext/views/templates/hook/rich-text.tpl';

    private const CONTAINER_WIDTHS = ['narrow', 'content', 'wide'];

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

    private const BUTTONS = [1, 2];

    private const LANG_FIELDS = ['subheading', 'heading', 'text', 'button_1_label', 'button_1_link', 'button_2_label', 'button_2_link'];

    private const LINK_FIELDS = ['button_1_link', 'button_2_link'];

    private const MAX_SPACING = 160;

    private const HOOKS = [
        'displayHome',
        'displayWrapperTop',
        'displayWrapperBottom',
        'actionFrontControllerSetMedia',
    ];

    private ?array $activeBlocks = null;

    public function __construct()
    {
        $this->name = 'ks_richtext';
        $this->tab = 'front_office_features';
        $this->version = '0.1.0';
        $this->author = 'KondaSoft';
        $this->need_instance = 0;
        $this->bootstrap = true;

        Shop::addTableAssociation('ks_richtext', ['type' => 'shop']);

        parent::__construct();

        $this->displayName = $this->trans('KS Rich text', [], 'Modules.Ksrichtext.Admin');
        $this->description = $this->trans('Rich text and call-to-action blocks with optional subheading, heading, text, and buttons, for the homepage and the product, category, and CMS pages of the KS Origin theme.', [], 'Modules.Ksrichtext.Admin');
        $this->ps_versions_compliancy = ['min' => '9.2.0', 'max' => _PS_VERSION_];
    }

    public function isUsingNewTranslationSystem()
    {
        return true;
    }

    public function install()
    {
        return parent::install()
            && $this->registerHook(self::HOOKS)
            && KsRichTextBlock::installTables();
    }

    public function uninstall()
    {
        KsRichTextBlock::dropTables();

        return parent::uninstall();
    }

    /**
     * Back office: drag-and-drop list of blocks and the block form. Each action redirects back
     * with ksMessage so reloading does not repeat it.
     */
    public function getContent()
    {
        $idBlock = (int) Tools::getValue('id_ks_richtext');

        if (Tools::getValue('updatePositions') && Tools::getValue('ajax')) {
            $this->updatePositions();
        }

        if (Tools::isSubmit('statusks_richtext') && $idBlock > 0) {
            $block = new KsRichTextBlock($idBlock);

            if (Validate::isLoadedObject($block)) {
                $block->active = !$block->active;
                $block->update();
                $this->_clearCache(self::TEMPLATE);
                $this->redirectToConfigure(['ksMessage' => 'status']);
            }

            $this->redirectToConfigure([]);
        }

        if (Tools::isSubmit('deleteks_richtext') && $idBlock > 0) {
            $block = new KsRichTextBlock($idBlock);

            if (Validate::isLoadedObject($block)) {
                $block->delete();
                KsRichTextBlock::cleanPositions();
                $this->_clearCache(self::TEMPLATE);
                $this->redirectToConfigure(['ksMessage' => 'deleted']);
            }

            $this->redirectToConfigure([]);
        }

        $output = $this->getMessage();

        if (Tools::isSubmit('submitKsRichTextBlock')) {
            $block = $idBlock > 0 ? new KsRichTextBlock($idBlock) : new KsRichTextBlock();
            $errors = $this->saveBlock($block);

            if (!$errors) {
                $this->_clearCache(self::TEMPLATE);
                $this->redirectToConfigure(['ksMessage' => 'saved']);
            }

            $output .= $this->displayError(implode('<br>', $errors));

            return $output . $this->renderBlockForm($block, true);
        }

        if (Tools::isSubmit('addks_richtext') || Tools::isSubmit('updateks_richtext')) {
            $block = $idBlock > 0 ? new KsRichTextBlock($idBlock) : new KsRichTextBlock();

            if (Tools::isSubmit('updateks_richtext') && !Validate::isLoadedObject($block)) {
                return $this->displayError($this->trans('Block not found.', [], 'Modules.Ksrichtext.Admin'))
                    . $this->renderBlockList();
            }

            return $output . $this->renderBlockForm($block, false);
        }

        return $output . $this->renderBlockList();
    }

    /**
     * Loads assets/css/rich-text.css only on pages where a block shows.
     */
    public function hookActionFrontControllerSetMedia(): void
    {
        $controller = $this->context->controller;

        if (!$controller) {
            return;
        }

        if ($this->hasBlocksForCurrentPage()) {
            $controller->registerStylesheet(
                'theme-rich-text',
                'assets/css/rich-text.css',
                ['media' => 'all', 'priority' => 65]
            );
        }
    }

    public function renderWidget($hookName, array $configuration)
    {
        $rows = $this->getHookBlocks((string) $hookName);

        if (!$rows) {
            return '';
        }

        $cacheId = $this->getCacheId('ks_richtext|' . implode('-', array_column($rows, 'id_ks_richtext')));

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
            $presented = $this->presentBlock($row);

            if ($presented['has_content']) {
                $blocks[] = $presented;
            }
        }

        return ['ks_rich_text_blocks' => $blocks];
    }

    private function getActiveBlocks(): array
    {
        if ($this->activeBlocks === null) {
            $this->activeBlocks = KsRichTextBlock::getActiveForShop(
                (int) $this->context->shop->id,
                (int) $this->context->language->id
            );
        }

        return $this->activeBlocks;
    }

    private function getHookBlocks(string $hookName): array
    {
        $page = $this->getCurrentPage();
        $placement = $this->getHookPlacement($hookName, $page['type']);

        if ($placement === null && !($hookName === 'displayWrapperBottom' && $page['type'] !== 'order')) {
            return [];
        }

        $blocks = [];

        foreach ($this->getActiveBlocks() as $row) {
            if ($row['placement'] === $placement && KsRichTextBlock::matchesTargetId($row, $page['id'])) {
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

    private function hasBlocksForCurrentPage(): bool
    {
        $page = $this->getCurrentPage();

        foreach ($this->getActiveBlocks() as $row) {
            if ($row['placement'] === 'home' && $page['type'] === 'index') {
                return true;
            }

            if ($row['placement'] === 'all_bottom' && $page['type'] !== 'order') {
                return true;
            }

            if ((self::TARGET_PAGES[$row['placement']] ?? null) === $page['type']
                && KsRichTextBlock::matchesTargetId($row, $page['id'])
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

    private function presentBlock(array $row): array
    {
        $containerWidth = in_array($row['container_width'], self::CONTAINER_WIDTHS, true)
            ? $row['container_width']
            : 'content';
        $mobileAlignment = in_array($row['mobile_text_alignment'], self::TEXT_ALIGNMENTS, true)
            ? $row['mobile_text_alignment']
            : 'center';
        $desktopAlignment = in_array($row['desktop_text_alignment'], self::TEXT_ALIGNMENTS, true)
            ? $row['desktop_text_alignment']
            : 'center';

        $subheading = trim((string) ($row['subheading'] ?? ''));
        $heading = trim((string) ($row['heading'] ?? ''));
        $text = trim((string) ($row['text'] ?? ''));

        $buttons = [];
        foreach (self::BUTTONS as $number) {
            $label = trim((string) ($row['button_' . $number . '_label'] ?? ''));
            $link = trim((string) ($row['button_' . $number . '_link'] ?? ''));
            $style = (string) ($row['button_' . $number . '_style'] ?? 'btn-accent-solid');

            if ($label === '' || $link === '' || !KsRichTextBlock::isSafeLink($link)) {
                continue;
            }

            $buttons[] = [
                'label' => $label,
                'link' => $link,
                'style' => in_array($style, self::BUTTON_STYLES, true) ? $style : 'btn-accent-solid',
            ];
        }

        $customColors = (bool) $row['custom_colors'];

        return [
            'id' => (int) $row['id_ks_richtext'],
            'container_class' => match ($containerWidth) {
                'narrow' => 'container container-narrow',
                'wide' => 'container',
                default => 'container container-content',
            },
            'subheading' => $subheading,
            'heading' => $heading,
            'text' => $text,
            'buttons' => $buttons,
            'has_content' => $subheading !== '' || $heading !== '' || $text !== '' || !empty($buttons),
            'mobile_text_alignment' => $mobileAlignment,
            'desktop_text_alignment' => $desktopAlignment,
            'surface_background' => !$customColors && (bool) $row['surface_background'],
            'custom_colors' => $customColors,
            'background_rgb' => $customColors ? KsRichTextBlock::hexToRgb((string) $row['background_color']) : '',
            'text_rgb' => $customColors ? KsRichTextBlock::hexToRgb((string) $row['text_color']) : '',
            'accent_rgb' => $customColors ? KsRichTextBlock::hexToRgb((string) $row['accent_color']) : '',
            'padding_top' => $this->formatEm((int) $row['padding_top']),
            'padding_bottom' => $this->formatEm((int) $row['padding_bottom']),
        ];
    }

    private function renderBlockList(): string
    {
        $rows = KsRichTextBlock::getListRows(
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
        $helper->identifier = 'id_ks_richtext';
        $helper->table = 'ks_richtext';
        $helper->table_id = 'module-' . $this->name;
        $helper->position_identifier = 'id_ks_richtext';
        $helper->position_group_identifier = 0;
        $helper->orderBy = 'position';
        $helper->orderWay = 'ASC';
        $helper->actions = ['edit', 'delete'];
        $helper->show_toolbar = true;
        $helper->toolbar_btn = [
            'new' => [
                'href' => $this->getConfigureUrl() . '&addks_richtext',
                'desc' => $this->trans('Add block', [], 'Modules.Ksrichtext.Admin'),
            ],
        ];
        $helper->title = $this->trans('Rich text blocks', [], 'Modules.Ksrichtext.Admin');
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->listTotal = count($rows);
        $helper->no_link = true;

        return $helper->generateList($rows, [
            'position' => [
                'title' => $this->trans('Position', [], 'Modules.Ksrichtext.Admin'),
                'position' => 'position',
                'align' => 'center',
                'class' => 'fixed-width-xs',
                'search' => false,
                'orderby' => false,
            ],
            'title' => [
                'title' => $this->trans('Block', [], 'Modules.Ksrichtext.Admin'),
                'search' => false,
                'orderby' => false,
            ],
            'placement_label' => [
                'title' => $this->trans('Placement', [], 'Modules.Ksrichtext.Admin'),
                'search' => false,
                'orderby' => false,
            ],
            'heading' => [
                'title' => $this->trans('Heading', [], 'Modules.Ksrichtext.Admin'),
                'search' => false,
                'orderby' => false,
            ],
            'active' => [
                'title' => $this->trans('Enabled', [], 'Modules.Ksrichtext.Admin'),
                'active' => 'status',
                'type' => 'bool',
                'align' => 'center',
                'class' => 'fixed-width-xs',
                'search' => false,
                'orderby' => false,
            ],
        ]);
    }

    private function renderBlockForm(KsRichTextBlock $block, bool $fromPost): string
    {
        $isEdit = Validate::isLoadedObject($block);

        $form = [
            'form' => [
                'legend' => [
                    'title' => $isEdit
                        ? $this->trans('Edit block', [], 'Modules.Ksrichtext.Admin')
                        : $this->trans('Add block', [], 'Modules.Ksrichtext.Admin'),
                    'icon' => 'icon-align-center',
                ],
                'input' => [
                    [
                        'type' => 'hidden',
                        'name' => 'id_ks_richtext',
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Name', [], 'Modules.Ksrichtext.Admin'),
                        'name' => 'title',
                        'required' => true,
                        'desc' => $this->trans('Shown only in the back office list.', [], 'Modules.Ksrichtext.Admin'),
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Enabled', [], 'Modules.Ksrichtext.Admin'),
                        'name' => 'active',
                        'is_bool' => true,
                        'values' => $this->yesNoValues('active'),
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Placement', [], 'Modules.Ksrichtext.Admin'),
                        'name' => 'placement',
                        'desc' => $this->trans('Homepage blocks show where KS Rich text sits on displayHome in Design > Positions. Top and bottom placements show full width above the breadcrumb or above the footer.', [], 'Modules.Ksrichtext.Admin'),
                        'options' => [
                            'query' => $this->getPlacementOptions(),
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Only on these IDs', [], 'Modules.Ksrichtext.Admin'),
                        'name' => 'target_ids',
                        'desc' => $this->trans('For product, category, or CMS placements: comma-separated product, category, or CMS page IDs (for example: 4). Leave empty to show on all of those pages.', [], 'Modules.Ksrichtext.Admin'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Subheading', [], 'Modules.Ksrichtext.Admin'),
                        'name' => 'subheading',
                        'lang' => true,
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Heading', [], 'Modules.Ksrichtext.Admin'),
                        'name' => 'heading',
                        'lang' => true,
                    ],
                    [
                        'type' => 'textarea',
                        'label' => $this->trans('Text', [], 'Modules.Ksrichtext.Admin'),
                        'name' => 'text',
                        'lang' => true,
                        'autoload_rte' => true,
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Primary button label', [], 'Modules.Ksrichtext.Admin'),
                        'name' => 'button_1_label',
                        'lang' => true,
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Primary button link', [], 'Modules.Ksrichtext.Admin'),
                        'name' => 'button_1_link',
                        'lang' => true,
                        'desc' => $this->trans('A path on this shop (starting with /) or a full http(s) URL.', [], 'Modules.Ksrichtext.Admin'),
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Primary button style', [], 'Modules.Ksrichtext.Admin'),
                        'name' => 'button_1_style',
                        'options' => [
                            'query' => $this->getButtonStyleOptions(),
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Secondary button label', [], 'Modules.Ksrichtext.Admin'),
                        'name' => 'button_2_label',
                        'lang' => true,
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Secondary button link', [], 'Modules.Ksrichtext.Admin'),
                        'name' => 'button_2_link',
                        'lang' => true,
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Secondary button style', [], 'Modules.Ksrichtext.Admin'),
                        'name' => 'button_2_style',
                        'options' => [
                            'query' => $this->getButtonStyleOptions(),
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Content width', [], 'Modules.Ksrichtext.Admin'),
                        'name' => 'container_width',
                        'options' => [
                            'query' => [
                                ['id' => 'narrow', 'name' => $this->trans('Narrow (560px)', [], 'Modules.Ksrichtext.Admin')],
                                ['id' => 'content', 'name' => $this->trans('Content (720px)', [], 'Modules.Ksrichtext.Admin')],
                                ['id' => 'wide', 'name' => $this->trans('Full container', [], 'Modules.Ksrichtext.Admin')],
                            ],
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Mobile text alignment', [], 'Modules.Ksrichtext.Admin'),
                        'name' => 'mobile_text_alignment',
                        'options' => [
                            'query' => $this->getTextAlignmentOptions(),
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Desktop text alignment', [], 'Modules.Ksrichtext.Admin'),
                        'name' => 'desktop_text_alignment',
                        'options' => [
                            'query' => $this->getTextAlignmentOptions(),
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Surface background', [], 'Modules.Ksrichtext.Admin'),
                        'name' => 'surface_background',
                        'is_bool' => true,
                        'desc' => $this->trans('Uses the theme surface color when custom colors are off.', [], 'Modules.Ksrichtext.Admin'),
                        'values' => $this->yesNoValues('surface_background'),
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Use custom colors', [], 'Modules.Ksrichtext.Admin'),
                        'name' => 'custom_colors',
                        'is_bool' => true,
                        'values' => $this->yesNoValues('custom_colors'),
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->trans('Background color', [], 'Modules.Ksrichtext.Admin'),
                        'name' => 'background_color',
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->trans('Text color', [], 'Modules.Ksrichtext.Admin'),
                        'name' => 'text_color',
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->trans('Accent color', [], 'Modules.Ksrichtext.Admin'),
                        'name' => 'accent_color',
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Top spacing', [], 'Modules.Ksrichtext.Admin'),
                        'name' => 'padding_top',
                        'suffix' => 'px',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->trans('0–160. Default is 60.', [], 'Modules.Ksrichtext.Admin'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Bottom spacing', [], 'Modules.Ksrichtext.Admin'),
                        'name' => 'padding_bottom',
                        'suffix' => 'px',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->trans('0–160. Default is 60.', [], 'Modules.Ksrichtext.Admin'),
                    ],
                ],
                'buttons' => [
                    [
                        'href' => $this->getConfigureUrl(),
                        'title' => $this->trans('Back to list', [], 'Modules.Ksrichtext.Admin'),
                        'icon' => 'process-icon-back',
                    ],
                ],
                'submit' => [
                    'title' => $this->trans('Save', [], 'Modules.Ksrichtext.Admin'),
                ],
            ],
        ];

        if (Shop::isFeatureActive()) {
            $form['form']['input'][] = [
                'type' => 'shop',
                'label' => $this->trans('Shop association', [], 'Modules.Ksrichtext.Admin'),
                'name' => 'checkBoxShopAsso',
            ];
        }

        $helper = new HelperForm();
        $helper->show_toolbar = false;
        $helper->table = 'ks_richtext';
        $helper->identifier = 'id_ks_richtext';
        $helper->id = (int) $block->id;
        $helper->module = $this;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG', 0);
        $helper->submit_action = 'submitKsRichTextBlock';
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->tpl_vars = [
            'fields_value' => $this->getBlockFormValues($block, $fromPost),
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => $this->context->language->id,
        ];

        return $helper->generateForm([$form]);
    }

    private function getBlockFormValues(KsRichTextBlock $block, bool $fromPost): array
    {
        $fields = [
            'id_ks_richtext', 'title', 'active', 'placement', 'target_ids',
            'container_width', 'mobile_text_alignment', 'desktop_text_alignment',
            'button_1_style', 'button_2_style', 'surface_background', 'custom_colors',
            'background_color', 'text_color', 'accent_color', 'padding_top', 'padding_bottom',
        ];
        $values = [];

        foreach ($fields as $field) {
            $default = $field === 'id_ks_richtext' ? (int) $block->id : $block->{$field};
            $values[$field] = $fromPost ? Tools::getValue($field, $default) : $default;
        }

        $languages = Language::getLanguages(false);

        foreach (self::LANG_FIELDS as $field) {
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

    private function saveBlock(KsRichTextBlock $block): array
    {
        $errors = [];

        $title = trim((string) Tools::getValue('title'));
        if ($title === '' || !Validate::isGenericName($title)) {
            $errors[] = $this->trans('Please enter a valid block name.', [], 'Modules.Ksrichtext.Admin');
        }

        $placement = (string) Tools::getValue('placement', 'home');
        if (!in_array($placement, self::PLACEMENTS, true)) {
            $errors[] = $this->trans('Please choose a valid placement.', [], 'Modules.Ksrichtext.Admin');
        }

        $targetIdsRaw = trim((string) Tools::getValue('target_ids'));
        if ($targetIdsRaw !== '' && !preg_match('/^[0-9,\s]+$/', $targetIdsRaw)) {
            $errors[] = $this->trans('Target IDs must be numbers separated by commas.', [], 'Modules.Ksrichtext.Admin');
        }

        $containerWidth = (string) Tools::getValue('container_width', 'content');
        if (!in_array($containerWidth, self::CONTAINER_WIDTHS, true)) {
            $errors[] = $this->trans('Please choose a valid content width.', [], 'Modules.Ksrichtext.Admin');
        }

        $mobileAlignment = (string) Tools::getValue('mobile_text_alignment', 'center');
        $desktopAlignment = (string) Tools::getValue('desktop_text_alignment', 'center');
        if (!in_array($mobileAlignment, self::TEXT_ALIGNMENTS, true)
            || !in_array($desktopAlignment, self::TEXT_ALIGNMENTS, true)
        ) {
            $errors[] = $this->trans('Please choose a valid text alignment.', [], 'Modules.Ksrichtext.Admin');
        }

        $button1Style = (string) Tools::getValue('button_1_style', 'btn-accent-solid');
        $button2Style = (string) Tools::getValue('button_2_style', 'btn-text-outline');
        if (!in_array($button1Style, self::BUTTON_STYLES, true)
            || !in_array($button2Style, self::BUTTON_STYLES, true)
        ) {
            $errors[] = $this->trans('Please choose a valid button style.', [], 'Modules.Ksrichtext.Admin');
        }

        $paddingTop = $this->validateRange('padding_top', 0, self::MAX_SPACING, $this->trans('Top spacing must be between 0 and 160.', [], 'Modules.Ksrichtext.Admin'), $errors);
        $paddingBottom = $this->validateRange('padding_bottom', 0, self::MAX_SPACING, $this->trans('Bottom spacing must be between 0 and 160.', [], 'Modules.Ksrichtext.Admin'), $errors);

        $colors = [];
        foreach (['background_color', 'text_color', 'accent_color'] as $colorField) {
            $value = strtolower(trim((string) Tools::getValue($colorField)));

            if (!KsRichTextBlock::isHexColor($value)) {
                $errors[] = $this->trans('Colors must be 6-digit hex values (for example #0069a9).', [], 'Modules.Ksrichtext.Admin');
                break;
            }

            $colors[$colorField] = $value;
        }

        $languages = Language::getLanguages(false);
        $langData = array_fill_keys(self::LANG_FIELDS, []);

        foreach ($languages as $language) {
            $idLang = (int) $language['id_lang'];

            foreach (self::LANG_FIELDS as $field) {
                $value = trim((string) Tools::getValue($field . '_' . $idLang));

                if (in_array($field, self::LINK_FIELDS, true)) {
                    if (!KsRichTextBlock::isSafeLink($value)) {
                        $errors[] = $this->trans('Links must start with / or http(s)://.', [], 'Modules.Ksrichtext.Admin');
                        break 2;
                    }
                } elseif (!Validate::isCleanHtml($value)) {
                    $errors[] = $this->trans('Content contains disallowed HTML.', [], 'Modules.Ksrichtext.Admin');
                    break 2;
                }

                $langData[$field][$idLang] = $value;
            }
        }

        if ($errors) {
            return $errors;
        }

        $isNew = !Validate::isLoadedObject($block);

        $block->title = $title;
        $block->active = (int) (bool) Tools::getValue('active');
        $block->placement = $placement;
        $block->target_ids = isset(self::TARGET_PAGES[$placement])
            ? KsRichTextBlock::normalizeTargetIds($targetIdsRaw)
            : '';
        $block->container_width = $containerWidth;
        $block->mobile_text_alignment = $mobileAlignment;
        $block->desktop_text_alignment = $desktopAlignment;
        $block->button_1_style = $button1Style;
        $block->button_2_style = $button2Style;
        $block->surface_background = (int) (bool) Tools::getValue('surface_background');
        $block->custom_colors = (int) (bool) Tools::getValue('custom_colors');
        $block->background_color = $colors['background_color'];
        $block->text_color = $colors['text_color'];
        $block->accent_color = $colors['accent_color'];
        $block->padding_top = $paddingTop;
        $block->padding_bottom = $paddingBottom;

        foreach (self::LANG_FIELDS as $field) {
            $block->{$field} = $langData[$field];
        }

        if ($isNew) {
            $block->position = KsRichTextBlock::getNextPosition();
        }

        if (Shop::isFeatureActive()) {
            $shopIds = $this->getSubmittedShopIds();

            if (!$shopIds) {
                return [$this->trans('Please select at least one shop.', [], 'Modules.Ksrichtext.Admin')];
            }

            $block->id_shop_list = $shopIds;
        }

        $validationError = $block->validateFields(false, true);
        if ($validationError !== true) {
            return [is_string($validationError) ? $validationError : $this->trans('Invalid block fields.', [], 'Modules.Ksrichtext.Admin')];
        }

        $langValidationError = $block->validateFieldsLang(false, true);
        if ($langValidationError !== true) {
            return [is_string($langValidationError) ? $langValidationError : $this->trans('Invalid translated fields.', [], 'Modules.Ksrichtext.Admin')];
        }

        $saved = $isNew ? $block->add() : $block->update();

        return $saved ? [] : [$this->trans('Could not save the block.', [], 'Modules.Ksrichtext.Admin')];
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

        $success = $ids && KsRichTextBlock::updatePositions($ids);

        if ($success) {
            $this->_clearCache(self::TEMPLATE);
        }

        header('Content-Type: application/json');
        exit(json_encode(['success' => $success]));
    }

    private function getSubmittedShopIds(): array
    {
        $raw = Tools::getValue('checkBoxShopAsso_ks_richtext');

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
            'saved' => $this->displayConfirmation($this->trans('Block saved.', [], 'Modules.Ksrichtext.Admin')),
            'status' => $this->displayConfirmation($this->trans('Block status updated.', [], 'Modules.Ksrichtext.Admin')),
            'deleted' => $this->displayConfirmation($this->trans('Block deleted.', [], 'Modules.Ksrichtext.Admin')),
            default => '',
        };
    }

    private function getPlacementOptions(): array
    {
        return [
            ['id' => 'home', 'name' => $this->trans('Homepage', [], 'Modules.Ksrichtext.Admin')],
            ['id' => 'product_top', 'name' => $this->trans('Top of product pages', [], 'Modules.Ksrichtext.Admin')],
            ['id' => 'product_bottom', 'name' => $this->trans('Bottom of product pages', [], 'Modules.Ksrichtext.Admin')],
            ['id' => 'category_top', 'name' => $this->trans('Top of category pages', [], 'Modules.Ksrichtext.Admin')],
            ['id' => 'category_bottom', 'name' => $this->trans('Bottom of category pages', [], 'Modules.Ksrichtext.Admin')],
            ['id' => 'cms_top', 'name' => $this->trans('Top of CMS pages', [], 'Modules.Ksrichtext.Admin')],
            ['id' => 'cms_bottom', 'name' => $this->trans('Bottom of CMS pages', [], 'Modules.Ksrichtext.Admin')],
            ['id' => 'all_bottom', 'name' => $this->trans('Bottom of every page (except checkout)', [], 'Modules.Ksrichtext.Admin')],
        ];
    }

    private function formatPlacement(string $placement, string $targetIds): string
    {
        $labels = array_column($this->getPlacementOptions(), 'name', 'id');
        $label = $labels[$placement] ?? $placement;
        $ids = KsRichTextBlock::parseTargetIds($targetIds);

        if ($ids && isset(self::TARGET_PAGES[$placement])) {
            $label .= ' (#' . implode(', #', $ids) . ')';
        }

        return $label;
    }

    private function getTextAlignmentOptions(): array
    {
        return [
            ['id' => 'left', 'name' => $this->trans('Left', [], 'Modules.Ksrichtext.Admin')],
            ['id' => 'center', 'name' => $this->trans('Center', [], 'Modules.Ksrichtext.Admin')],
            ['id' => 'right', 'name' => $this->trans('Right', [], 'Modules.Ksrichtext.Admin')],
        ];
    }

    private function getButtonStyleOptions(): array
    {
        return [
            ['id' => 'btn-accent-solid', 'name' => $this->trans('Accent solid', [], 'Modules.Ksrichtext.Admin')],
            ['id' => 'btn-accent-outline', 'name' => $this->trans('Accent outline', [], 'Modules.Ksrichtext.Admin')],
            ['id' => 'btn-text-solid', 'name' => $this->trans('Dark solid', [], 'Modules.Ksrichtext.Admin')],
            ['id' => 'btn-text-outline', 'name' => $this->trans('Dark outline', [], 'Modules.Ksrichtext.Admin')],
            ['id' => 'btn-surface', 'name' => $this->trans('Surface', [], 'Modules.Ksrichtext.Admin')],
        ];
    }

    private function yesNoValues(string $prefix): array
    {
        return [
            ['id' => $prefix . '_on', 'value' => 1, 'label' => $this->trans('Yes', [], 'Modules.Ksrichtext.Admin')],
            ['id' => $prefix . '_off', 'value' => 0, 'label' => $this->trans('No', [], 'Modules.Ksrichtext.Admin')],
        ];
    }

    private function formatEm(int $px): string
    {
        return rtrim(rtrim(sprintf('%.4F', $px / 16), '0'), '.') . 'em';
    }
}
