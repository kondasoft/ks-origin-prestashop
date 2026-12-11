<?php
/**
 * KS Image with text: blocks that pair an image with a subheading, heading, rich text, and up to
 * two buttons in a responsive two-column layout. Merchants add as many blocks as they need
 * (Modules > KS Image with text > Configure), each with its own image, per-language content and
 * buttons, layout, colors, spacing, and placement, and drag them in the list to order them.
 *
 * Blocks are KsImageWithTextBlock objects (classes/); their images are saved in several widths in
 * img/ks_imagewithtext/ (KsImageWithTextImage). Each placement shows on one hook:
 * - Homepage: displayHome. All homepage blocks show together, where the module sits among the
 *   hook's modules in Design > Positions.
 * - Top of product, category, or CMS pages: displayWrapperTop, full width at the top of the page,
 *   above the breadcrumb (layouts/layout-full-width.tpl).
 * - Bottom of those pages, or of every page but the checkout: displayWrapperBottom, full width
 *   above the footer.
 * Product, category, and CMS placements can be limited to some IDs. On other hooks the module
 * shows nothing.
 *
 * The active blocks are read once per request. The output is cached per set of blocks shown,
 * language, and shop, and cleared whenever a block changes. config/theme.yml loads
 * assets/css/image-with-text.css on the homepage; on other pages, actionFrontControllerSetMedia
 * loads it when a block shows there.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/KsImageWithTextBlock.php';
require_once __DIR__ . '/classes/KsImageWithTextImage.php';

use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

class Ks_Imagewithtext extends Module implements WidgetInterface
{
    private const TEMPLATE = 'module:ks_imagewithtext/views/templates/hook/image-with-text.tpl';

    // The first block's image on install.
    private const DEFAULT_IMAGE = 'views/img/image-with-text.jpg';

    private const IMAGE_RATIOS = ['adapt', 'square', 'landscape', 'widescreen', 'portrait', 'vertical'];

    private const MOBILE_IMAGE_POSITIONS = ['top', 'bottom'];

    private const DESKTOP_IMAGE_POSITIONS = ['left', 'right'];

    private const TEXT_ALIGNMENTS = ['left', 'center', 'right'];

    // The theme's button classes (assets/css/theme.css).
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

    // The placements that can be limited to some IDs, and the page those IDs belong to.
    private const TARGET_PAGES = [
        'product_top' => 'product',
        'product_bottom' => 'product',
        'category_top' => 'category',
        'category_bottom' => 'category',
        'cms_top' => 'cms',
        'cms_bottom' => 'cms',
    ];

    private const BUTTONS = [1, 2];

    // The per-language fields; the ones besides the links and text are plain text.
    private const LANG_FIELDS = ['image_alt', 'subheading', 'heading', 'text', 'button_1_label', 'button_1_link', 'button_2_label', 'button_2_link'];

    private const LINK_FIELDS = ['button_1_link', 'button_2_link'];

    private const MAX_GAP = 80;

    private const MAX_SPACING = 160;

    private const HOOKS = [
        'displayHome',
        'displayWrapperTop',
        'displayWrapperBottom',
        'actionFrontControllerSetMedia',
    ];

    // The shop's active blocks in the current language, read once per request (getActiveBlocks()).
    private ?array $activeBlocks = null;

    public function __construct()
    {
        $this->name = 'ks_imagewithtext';
        $this->tab = 'front_office_features';
        $this->version = '0.2.0';
        $this->author = 'KondaSoft';
        $this->need_instance = 0;
        $this->bootstrap = true;

        Shop::addTableAssociation('ks_imagewithtext', ['type' => 'shop']);

        parent::__construct();

        $this->displayName = $this->trans('KS Image with text', [], 'Modules.Ksimagewithtext.Admin');
        $this->description = $this->trans('Image and text blocks in a two-column layout, for the homepage and the product, category, and CMS pages of the KS Origin theme.', [], 'Modules.Ksimagewithtext.Admin');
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
            || !KsImageWithTextBlock::installTables()
        ) {
            return false;
        }

        // Keeps the blocks the shop already has (the tables stay when a module upgrade or a
        // failed install runs it again).
        if (KsImageWithTextBlock::countAll() === 0) {
            $this->seedDefaultBlock();
        }

        return true;
    }

    public function uninstall()
    {
        foreach (KsImageWithTextBlock::getAllImages() as $rawImage) {
            KsImageWithTextImage::delete(KsImageWithTextImage::parse($rawImage));
        }

        KsImageWithTextImage::deleteDirectory();
        KsImageWithTextBlock::dropTables();

        return parent::uninstall();
    }

    /**
     * Back office: the list of blocks (add, edit, enable, delete, drag to reorder) and the block
     * form. Each action redirects back with ksMessage, so reloading the page doesn't repeat it.
     */
    public function getContent()
    {
        $idBlock = (int) Tools::getValue('id_ks_imagewithtext');

        // The list's drag and drop (js/admin/dnd.js) posts the new order here.
        if (Tools::getValue('updatePositions') && Tools::getValue('ajax')) {
            $this->updatePositions();
        }

        if (Tools::isSubmit('statusks_imagewithtext') && $idBlock > 0) {
            $block = new KsImageWithTextBlock($idBlock);

            if (Validate::isLoadedObject($block)) {
                $block->active = (int) !$block->active;
                $block->update();
                $this->_clearCache(self::TEMPLATE);
            }

            $this->redirectToConfigure(['ksMessage' => 'status']);
        }

        if (Tools::isSubmit('deleteks_imagewithtext') && $idBlock > 0) {
            $this->deleteBlock($idBlock);
            $this->redirectToConfigure(['ksMessage' => 'deleted']);
        }

        if (Tools::getValue('deleteKsImageWithTextImage') && $idBlock > 0) {
            $block = new KsImageWithTextBlock($idBlock);

            if (Validate::isLoadedObject($block)) {
                KsImageWithTextImage::delete(KsImageWithTextImage::parse((string) $block->image));
                $block->image = '';
                $block->update();
                $this->_clearCache(self::TEMPLATE);
            }

            $this->redirectToConfigure([
                'updateks_imagewithtext' => 1,
                'id_ks_imagewithtext' => $idBlock,
                'ksMessage' => 'image_deleted',
            ]);
        }

        if (Tools::isSubmit('submitKsImageWithTextBlock')) {
            $result = $this->saveBlock();

            if ($result['errors']) {
                return $this->displayError($result['errors']) . $this->renderForm($result['block']);
            }

            $this->redirectToConfigure(['ksMessage' => 'saved']);
        }

        $output = $this->getMessage();

        if (Tools::isSubmit('addks_imagewithtext')) {
            return $output . $this->renderForm($this->createEmptyBlock());
        }

        if (Tools::isSubmit('updateks_imagewithtext') && $idBlock > 0) {
            $block = new KsImageWithTextBlock($idBlock);

            if (Validate::isLoadedObject($block)) {
                return $output . $this->renderForm($block);
            }
        }

        return $output . $this->renderList();
    }

    /**
     * Loads image-with-text.css on the pages other than the homepage (config/theme.yml loads it
     * there) where a block shows.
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
            $this->context->controller->registerStylesheet('theme-image-with-text', '/assets/css/image-with-text.css', ['media' => 'all', 'priority' => 62]);
        }
    }

    public function renderWidget($hookName, array $configuration)
    {
        $blocks = $this->getBlocksForHook((string) $hookName);

        if (!$blocks) {
            return '';
        }

        // The output depends only on the blocks shown (and the language and shop, which
        // getCacheId() adds), so pages that show the same blocks share it.
        $cacheId = $this->getCacheId($this->name . '|' . implode('-', array_column($blocks, 'id_ks_imagewithtext')));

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

        return $blocks ? ['ks_image_with_text_blocks' => $blocks] : [];
    }

    private function presentBlock(array $row): ?array
    {
        $image = KsImageWithTextImage::present(KsImageWithTextImage::parse((string) $row['image']), $this->context->link);
        $subheading = trim((string) ($row['subheading'] ?? ''));
        $heading = trim((string) ($row['heading'] ?? ''));
        $text = trim((string) ($row['text'] ?? ''));
        $buttons = [];

        foreach (self::BUTTONS as $number) {
            $label = trim((string) ($row['button_' . $number . '_label'] ?? ''));

            if ($label === '') {
                continue;
            }

            $link = trim((string) ($row['button_' . $number . '_link'] ?? ''));
            $style = (string) ($row['button_' . $number . '_style'] ?? 'btn-accent-solid');

            $buttons[] = [
                'label' => $label,
                'link' => $link !== '' ? $link : $this->context->link->getPageLink('index'),
                'style' => in_array($style, self::BUTTON_STYLES, true) ? $style : 'btn-accent-solid',
            ];
        }

        // A block with nothing in this language shows nothing.
        if (!$image && $subheading === '' && $heading === '' && $text === '' && !$buttons) {
            return null;
        }

        $customColors = (bool) $row['custom_colors'];

        return [
            'id' => (int) $row['id_ks_imagewithtext'],
            'image' => $image,
            'image_alt' => trim((string) ($row['image_alt'] ?? '')),
            'image_ratio' => in_array($row['image_ratio'], self::IMAGE_RATIOS, true) ? $row['image_ratio'] : 'adapt',
            'subheading' => $subheading,
            'heading' => $heading,
            'text' => $text,
            'buttons' => $buttons,
            'mobile_image_position' => in_array($row['mobile_image_position'], self::MOBILE_IMAGE_POSITIONS, true) ? $row['mobile_image_position'] : 'top',
            'mobile_text_alignment' => in_array($row['mobile_text_alignment'], self::TEXT_ALIGNMENTS, true) ? $row['mobile_text_alignment'] : 'left',
            'mobile_gap' => min(max(0, (int) $row['mobile_gap']), self::MAX_GAP) / 16,
            'desktop_image_position' => in_array($row['desktop_image_position'], self::DESKTOP_IMAGE_POSITIONS, true) ? $row['desktop_image_position'] : 'left',
            'desktop_text_alignment' => in_array($row['desktop_text_alignment'], self::TEXT_ALIGNMENTS, true) ? $row['desktop_text_alignment'] : 'left',
            'desktop_gap' => min(max(0, (int) $row['desktop_gap']), self::MAX_GAP) / 16,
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
            $this->activeBlocks = KsImageWithTextBlock::getActive(
                (int) $this->context->shop->id,
                (int) $this->context->language->id
            );
        }

        return $this->activeBlocks;
    }

    /**
     * The active blocks that show on $hookName on the current page, in order.
     */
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

                // Only product, category, and CMS placements can be limited to some IDs.
                return !isset(self::TARGET_PAGES[$row['placement']])
                    || KsImageWithTextBlock::matchesTarget((string) $row['target_ids'], $targetId);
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
     * The placements that show on a hook on the current page (keyed by the front controller's
     * php_self). The checkout shows none.
     *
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

        // CMS placements show on CMS pages, not on CMS categories (the same controller).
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

    // The first block, on install: the homepage section of the theme's demo.
    private function seedDefaultBlock(): void
    {
        $block = $this->createEmptyBlock();
        $block->title = 'Homepage image with text';
        $block->placement = 'home';
        $block->active = 1;

        $image = KsImageWithTextImage::create($this->getLocalPath() . self::DEFAULT_IMAGE, 'jpg');

        if ($image) {
            $block->image = (string) json_encode($image);
        }

        $link = $this->context->link ?? new Link();

        foreach (Language::getIDs(false) as $idLang) {
            $idLang = (int) $idLang;
            $url = parse_url((string) $link->getPageLink('new-products', null, $idLang));
            $path = !empty($url['path']) ? $url['path'] . (isset($url['query']) ? '?' . $url['query'] : '') : '';

            $block->image_alt[$idLang] = 'Mist drifting through a forested mountainside';
            $block->subheading[$idLang] = 'Pair imagery with content';
            $block->heading[$idLang] = 'Image with text';
            $block->text[$idLang] = '<p>Combine an image with supporting content and an optional action in a responsive two-column layout.</p>';
            $block->button_1_label[$idLang] = 'Learn more';
            $block->button_1_link[$idLang] = $path;
        }

        $block->add();
    }

    private function createEmptyBlock(): KsImageWithTextBlock
    {
        $block = new KsImageWithTextBlock();
        $block->title = '';
        $block->placement = 'home';
        $block->target_ids = '';
        $block->active = 1;
        $block->position = KsImageWithTextBlock::getNextPosition();
        $block->image = '';
        $block->image_ratio = 'adapt';
        $block->button_1_style = 'btn-accent-solid';
        $block->button_2_style = 'btn-text-outline';
        $block->mobile_image_position = 'top';
        $block->mobile_text_alignment = 'left';
        $block->mobile_gap = 24;
        $block->desktop_image_position = 'left';
        $block->desktop_text_alignment = 'left';
        $block->desktop_gap = 40;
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

    /**
     * Validates and saves a new or existing block. Returns ['errors' => string[], 'block' => KsImageWithTextBlock];
     * on errors, the block holds the submitted values for the form.
     */
    private function saveBlock(): array
    {
        $idBlock = (int) Tools::getValue('id_ks_imagewithtext');
        $block = $idBlock > 0 ? new KsImageWithTextBlock($idBlock) : null;

        if (!$block || !Validate::isLoadedObject($block)) {
            $block = $this->createEmptyBlock();
        }

        $errors = [];

        $title = trim((string) Tools::getValue('title'));

        if ($title === '' || !Validate::isGenericName($title) || mb_strlen($title) > 128) {
            $errors['title'] = $this->trans('Enter an internal block name (up to 128 characters).', [], 'Modules.Ksimagewithtext.Admin');
        }

        $placement = (string) Tools::getValue('placement');

        if (!in_array($placement, self::PLACEMENTS, true)) {
            $errors['placement'] = $this->trans('Choose a valid placement.', [], 'Modules.Ksimagewithtext.Admin');
        }

        $rawTargetIds = trim((string) Tools::getValue('target_ids'));
        $targetIds = KsImageWithTextBlock::normalizeTargetIds($rawTargetIds);

        if ($rawTargetIds !== '') {
            if (!preg_match('/^\d+(\s*,\s*\d+)*$/', $rawTargetIds) || strlen($targetIds) > 255) {
                $errors['target_ids'] = $this->trans('Enter IDs as whole numbers separated by commas, such as 4, 12.', [], 'Modules.Ksimagewithtext.Admin');
            } elseif (!isset(self::TARGET_PAGES[$placement])) {
                $errors['target_ids'] = $this->trans('Only product, category, and CMS page placements can be limited to some IDs. Leave the IDs empty for the homepage and all pages.', [], 'Modules.Ksimagewithtext.Admin');
            }
        }

        $choices = [
            'image_ratio' => self::IMAGE_RATIOS,
            'button_1_style' => self::BUTTON_STYLES,
            'button_2_style' => self::BUTTON_STYLES,
            'mobile_image_position' => self::MOBILE_IMAGE_POSITIONS,
            'mobile_text_alignment' => self::TEXT_ALIGNMENTS,
            'desktop_image_position' => self::DESKTOP_IMAGE_POSITIONS,
            'desktop_text_alignment' => self::TEXT_ALIGNMENTS,
        ];

        foreach ($choices as $field => $options) {
            if (!in_array((string) Tools::getValue($field), $options, true)) {
                $errors['choice'] = $this->trans('Choose valid options from the lists.', [], 'Modules.Ksimagewithtext.Admin');
            }
        }

        foreach (['mobile_gap', 'desktop_gap'] as $field) {
            if (!$this->isNumberUpTo(trim((string) Tools::getValue($field)), self::MAX_GAP)) {
                $errors['gap'] = $this->trans('Enter the gap as a whole number of pixels from 0 to %max%.', ['%max%' => self::MAX_GAP], 'Modules.Ksimagewithtext.Admin');
            }
        }

        foreach (['padding_top', 'padding_bottom'] as $field) {
            if (!$this->isNumberUpTo(trim((string) Tools::getValue($field)), self::MAX_SPACING)) {
                $errors['spacing'] = $this->trans('Enter spacing as a whole number of pixels from 0 to %max%.', ['%max%' => self::MAX_SPACING], 'Modules.Ksimagewithtext.Admin');
            }
        }

        foreach (['background_color', 'text_color', 'accent_color'] as $field) {
            if (!$this->isHexColor(strtolower(trim((string) Tools::getValue($field))))) {
                $errors['color'] = $this->trans('Enter colors as hex codes, such as #ffffff.', [], 'Modules.Ksimagewithtext.Admin');
            }
        }

        $langValues = [];
        $langLabels = $this->getLangFieldLabels();

        foreach (self::LANG_FIELDS as $field) {
            $maxLength = (int) (KsImageWithTextBlock::$definition['fields'][$field]['size'] ?? 0);

            foreach (Language::getIDs(false) as $idLang) {
                $value = trim((string) Tools::getValue($field . '_' . (int) $idLang));
                $langValues[$field][(int) $idLang] = $value;

                if ($maxLength && mb_strlen($value) > $maxLength) {
                    $errors[$field . '_length'] = $this->trans('%field% can be up to %max% characters.', ['%field%' => $langLabels[$field], '%max%' => $maxLength], 'Modules.Ksimagewithtext.Admin');
                }

                if (in_array($field, self::LINK_FIELDS, true)) {
                    if ($value !== '' && !$this->isAllowedLink($value)) {
                        $errors['link'] = $this->trans('Enter button links as full http(s) URLs or paths starting with /.', [], 'Modules.Ksimagewithtext.Admin');
                    }
                } elseif (!Validate::isCleanHtml($value)) {
                    $errors[$field . '_html'] = $this->trans('%field% can\'t contain scripts.', ['%field%' => $langLabels[$field]], 'Modules.Ksimagewithtext.Admin');
                }
            }
        }

        $upload = null;

        if (!empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadError = $this->validateImageUpload($_FILES['image']);

            if ($uploadError !== '') {
                $errors['image'] = $uploadError;
            } else {
                $upload = $_FILES['image'];
            }
        }

        // Fills the block with the submitted values, so the form keeps them after an error.
        $block->title = $title;
        $block->placement = $placement;
        $block->target_ids = $targetIds;
        $block->active = (int) (bool) Tools::getValue('active');
        $block->image_ratio = (string) Tools::getValue('image_ratio');
        $block->button_1_style = (string) Tools::getValue('button_1_style');
        $block->button_2_style = (string) Tools::getValue('button_2_style');
        $block->mobile_image_position = (string) Tools::getValue('mobile_image_position');
        $block->mobile_text_alignment = (string) Tools::getValue('mobile_text_alignment');
        $block->mobile_gap = (int) trim((string) Tools::getValue('mobile_gap'));
        $block->desktop_image_position = (string) Tools::getValue('desktop_image_position');
        $block->desktop_text_alignment = (string) Tools::getValue('desktop_text_alignment');
        $block->desktop_gap = (int) trim((string) Tools::getValue('desktop_gap'));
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

        // PrestaShop checks the fields again when saving, and throws on an invalid one: run its
        // checks here so anything the checks above missed shows as a message.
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

        $oldImage = (string) $block->image;
        $newImage = null;

        if ($upload) {
            $extension = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
            $newImage = KsImageWithTextImage::create($upload['tmp_name'], KsImageWithTextImage::TYPES[$extension]);

            if (!$newImage) {
                return [
                    'errors' => [$this->trans('The image couldn\'t be saved. Try a smaller image, or another format.', [], 'Modules.Ksimagewithtext.Admin')],
                    'block' => $block,
                ];
            }

            $block->image = (string) json_encode($newImage);
        }

        try {
            $saved = $block->id ? $block->update() : $block->add();
        } catch (PrestaShopException $exception) {
            $saved = false;
        }

        // The old image is deleted only once the block points to the new one.
        if (!$saved) {
            KsImageWithTextImage::delete($newImage);
            $block->image = $oldImage;

            return [
                'errors' => [$this->trans('The block could not be saved.', [], 'Modules.Ksimagewithtext.Admin')],
                'block' => $block,
            ];
        }

        if ($newImage) {
            KsImageWithTextImage::delete(KsImageWithTextImage::parse($oldImage));
        }

        $this->_clearCache(self::TEMPLATE);

        return ['errors' => [], 'block' => $block];
    }

    private function deleteBlock(int $idBlock): void
    {
        $block = new KsImageWithTextBlock($idBlock);

        if (!Validate::isLoadedObject($block)) {
            return;
        }

        $image = KsImageWithTextImage::parse((string) $block->image);
        $block->delete();

        // With several shops, delete() removes the block from the shops in context only; its
        // image stays while another shop still shows it.
        if (!KsImageWithTextBlock::existsInDatabase($idBlock, KsImageWithTextBlock::$definition['table'])) {
            KsImageWithTextImage::delete($image);
        }

        KsImageWithTextBlock::cleanPositions();
        $this->_clearCache(self::TEMPLATE);
    }

    /**
     * Saves the order of a drag in the list and ends the request. The rows come as
     * module-ks_imagewithtext[] = tr_<group>_<block id>_<position>, in their new order.
     */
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

        $success = $ids && KsImageWithTextBlock::updatePositions($ids);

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

    // The confirmation for the action that redirected here (ksMessage).
    private function getMessage(): string
    {
        $messages = [
            'saved' => $this->trans('Block saved.', [], 'Modules.Ksimagewithtext.Admin'),
            'deleted' => $this->trans('Block deleted.', [], 'Modules.Ksimagewithtext.Admin'),
            'status' => $this->trans('Block status updated.', [], 'Modules.Ksimagewithtext.Admin'),
            'image_deleted' => $this->trans('Image deleted.', [], 'Modules.Ksimagewithtext.Admin'),
        ];
        $message = (string) Tools::getValue('ksMessage');

        return isset($messages[$message]) ? $this->displayConfirmation($messages[$message]) : '';
    }

    private function renderList(): string
    {
        $rows = KsImageWithTextBlock::getListForShop(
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
            'id_ks_imagewithtext' => [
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
                'title' => $this->trans('Heading', [], 'Modules.Ksimagewithtext.Admin'),
                'type' => 'text',
                'search' => false,
                'orderby' => false,
            ],
            'placement_label' => [
                'title' => $this->trans('Placement', [], 'Modules.Ksimagewithtext.Admin'),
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
        // One page: the list holds every block, so it has no page links to offer.
        $helper->_pagination = [1000];
        $helper->_default_pagination = 1000;
        $helper->identifier = 'id_ks_imagewithtext';
        $helper->actions = ['edit', 'delete'];
        $helper->show_toolbar = true;
        $helper->title = $this->trans('Image with text blocks', [], 'Modules.Ksimagewithtext.Admin');
        $helper->table = $this->name;
        // Drag and drop: js/admin/dnd.js posts the order of a table with a module- id back to the
        // configure page (getContent()).
        $helper->table_id = 'module-' . $this->name;
        $helper->position_identifier = 'id_ks_imagewithtext';
        $helper->position_group_identifier = 0;
        $helper->orderBy = 'position';
        $helper->orderWay = 'ASC';
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->listTotal = count($rows);
        $helper->toolbar_btn['new'] = [
            'href' => $helper->currentIndex . '&add' . $this->name . '&token=' . $helper->token,
            'desc' => $this->trans('Add new block', [], 'Modules.Ksimagewithtext.Admin'),
        ];

        return $helper->generateList($rows, $fieldsList);
    }

    private function renderForm(KsImageWithTextBlock $block): string
    {
        $yesNo = [
            ['id' => 'active_on', 'value' => 1, 'label' => $this->trans('Yes', [], 'Admin.Global')],
            ['id' => 'active_off', 'value' => 0, 'label' => $this->trans('No', [], 'Admin.Global')],
        ];
        $placements = [];

        foreach ($this->getPlacementLabels() as $id => $name) {
            $placements[] = ['id' => $id, 'name' => $name];
        }

        $imageRatios = [
            ['id' => 'adapt', 'name' => $this->trans('Adapt to image', [], 'Modules.Ksimagewithtext.Admin')],
            ['id' => 'square', 'name' => $this->trans('Square (1:1)', [], 'Modules.Ksimagewithtext.Admin')],
            ['id' => 'landscape', 'name' => $this->trans('Landscape (4:3)', [], 'Modules.Ksimagewithtext.Admin')],
            ['id' => 'widescreen', 'name' => $this->trans('Widescreen (16:9)', [], 'Modules.Ksimagewithtext.Admin')],
            ['id' => 'portrait', 'name' => $this->trans('Portrait (3:4)', [], 'Modules.Ksimagewithtext.Admin')],
            ['id' => 'vertical', 'name' => $this->trans('Vertical (9:16)', [], 'Modules.Ksimagewithtext.Admin')],
        ];
        $mobileImagePositions = [
            ['id' => 'top', 'name' => $this->trans('Top', [], 'Modules.Ksimagewithtext.Admin')],
            ['id' => 'bottom', 'name' => $this->trans('Bottom', [], 'Modules.Ksimagewithtext.Admin')],
        ];
        $desktopImagePositions = [
            ['id' => 'left', 'name' => $this->trans('Left', [], 'Modules.Ksimagewithtext.Admin')],
            ['id' => 'right', 'name' => $this->trans('Right', [], 'Modules.Ksimagewithtext.Admin')],
        ];
        $textAlignments = [
            ['id' => 'left', 'name' => $this->trans('Left', [], 'Modules.Ksimagewithtext.Admin')],
            ['id' => 'center', 'name' => $this->trans('Center', [], 'Modules.Ksimagewithtext.Admin')],
            ['id' => 'right', 'name' => $this->trans('Right', [], 'Modules.Ksimagewithtext.Admin')],
        ];
        $buttonStyles = [
            ['id' => 'btn-accent-solid', 'name' => $this->trans('Accent, solid', [], 'Modules.Ksimagewithtext.Admin')],
            ['id' => 'btn-accent-outline', 'name' => $this->trans('Accent, outline', [], 'Modules.Ksimagewithtext.Admin')],
            ['id' => 'btn-text-solid', 'name' => $this->trans('Text color, solid', [], 'Modules.Ksimagewithtext.Admin')],
            ['id' => 'btn-text-outline', 'name' => $this->trans('Text color, outline', [], 'Modules.Ksimagewithtext.Admin')],
            ['id' => 'btn-surface', 'name' => $this->trans('Surface', [], 'Modules.Ksimagewithtext.Admin')],
        ];

        $labels = $this->getLangFieldLabels();
        $linkDescription = $this->trans('A full URL, or a path of this shop such as /content/4-about-us. Leave empty for the homepage.', [], 'Modules.Ksimagewithtext.Admin');
        $imageFormats = $this->trans('JPG, PNG, WebP, or AVIF, up to %size% MB.', ['%size%' => round($this->getMaxImageSize() / 1048576, 1)], 'Modules.Ksimagewithtext.Admin');

        $buttonInputs = [];

        foreach (self::BUTTONS as $number) {
            $buttonInputs[] = [
                'type' => 'text',
                'label' => $labels['button_' . $number . '_label'],
                'name' => 'button_' . $number . '_label',
                'lang' => true,
                'desc' => $this->trans('Leave empty to hide the button in that language.', [], 'Modules.Ksimagewithtext.Admin'),
            ];
            $buttonInputs[] = [
                'type' => 'text',
                'label' => $labels['button_' . $number . '_link'],
                'name' => 'button_' . $number . '_link',
                'lang' => true,
                'desc' => $linkDescription,
            ];
            $buttonInputs[] = [
                'type' => 'select',
                'label' => $this->trans('Button %number% style', ['%number%' => $number], 'Modules.Ksimagewithtext.Admin'),
                'name' => 'button_' . $number . '_style',
                'options' => ['query' => $buttonStyles, 'id' => 'id', 'name' => 'name'],
            ];
        }

        $form = [
            [
                'form' => [
                    'legend' => [
                        'title' => $block->id
                            ? $this->trans('Edit block', [], 'Modules.Ksimagewithtext.Admin')
                            : $this->trans('New block', [], 'Modules.Ksimagewithtext.Admin'),
                        'icon' => 'icon-cog',
                    ],
                    'input' => [
                        [
                            'type' => 'hidden',
                            'name' => 'id_ks_imagewithtext',
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Internal name', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'title',
                            'required' => true,
                            'desc' => $this->trans('Shown only in the back office list, to tell blocks apart.', [], 'Modules.Ksimagewithtext.Admin'),
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Where to show', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'placement',
                            'options' => ['query' => $placements, 'id' => 'id', 'name' => 'name'],
                            'desc' => $this->trans('Top shows full width at the top of the page, above the breadcrumb; bottom, full width above the footer. Homepage blocks show together, where this module sits on the displayHome hook in Design > Positions. Drag blocks in the list to order blocks that share a placement.', [], 'Modules.Ksimagewithtext.Admin'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Limit to specific IDs', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'target_ids',
                            'desc' => $this->trans('Product, category, and CMS page placements only: comma-separated IDs of the products, categories, or CMS pages to show the block on. Leave empty to show it on all pages of that type.', [], 'Modules.Ksimagewithtext.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Enabled', [], 'Admin.Global'),
                            'name' => 'active',
                            'is_bool' => true,
                            'values' => $yesNo,
                        ],
                        $this->getImageInput(
                            $block,
                            $this->trans('Image', [], 'Modules.Ksimagewithtext.Admin'),
                            $imageFormats . ' ' . $this->trans('Saved in widths from 320 to 2400 pixels. At least 1200 pixels wide looks sharp on large screens.', [], 'Modules.Ksimagewithtext.Admin')
                        ),
                        [
                            'type' => 'text',
                            'label' => $labels['image_alt'],
                            'name' => 'image_alt',
                            'lang' => true,
                            'desc' => $this->trans('Describes the image for shoppers who use screen readers. Leave empty when the image is only decoration.', [], 'Modules.Ksimagewithtext.Admin'),
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Aspect ratio', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'image_ratio',
                            'options' => ['query' => $imageRatios, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'text',
                            'label' => $labels['subheading'],
                            'name' => 'subheading',
                            'lang' => true,
                        ],
                        [
                            'type' => 'text',
                            'label' => $labels['heading'],
                            'name' => 'heading',
                            'lang' => true,
                        ],
                        [
                            'type' => 'textarea',
                            'label' => $labels['text'],
                            'name' => 'text',
                            'lang' => true,
                            'autoload_rte' => true,
                        ],
                        ...$buttonInputs,
                        [
                            'type' => 'select',
                            'label' => $this->trans('Mobile image position', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'mobile_image_position',
                            'options' => ['query' => $mobileImagePositions, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Mobile text alignment', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'mobile_text_alignment',
                            'options' => ['query' => $textAlignments, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Mobile gap', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'mobile_gap',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('Space between the image and content on screens narrower than 1200 pixels (0 to %max% px).', ['%max%' => self::MAX_GAP], 'Modules.Ksimagewithtext.Admin'),
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Desktop image position', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'desktop_image_position',
                            'options' => ['query' => $desktopImagePositions, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Desktop text alignment', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'desktop_text_alignment',
                            'options' => ['query' => $textAlignments, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Desktop gap', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'desktop_gap',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('Space between the image and content from 1200 pixels wide (0 to %max% px).', ['%max%' => self::MAX_GAP], 'Modules.Ksimagewithtext.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Surface background', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'surface_background',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Shows the section on the theme\'s surface color instead of the page background. Custom colors replace it.', [], 'Modules.Ksimagewithtext.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Use custom colors', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'custom_colors',
                            'is_bool' => true,
                            'values' => $yesNo,
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Background color', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'background_color',
                            'desc' => $this->trans('Custom colors only.', [], 'Modules.Ksimagewithtext.Admin'),
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Text color', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'text_color',
                            'desc' => $this->trans('Custom colors only.', [], 'Modules.Ksimagewithtext.Admin'),
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Accent color', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'accent_color',
                            'desc' => $this->trans('Subheading, links, and accent buttons. Custom colors only.', [], 'Modules.Ksimagewithtext.Admin'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Top spacing', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'padding_top',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Bottom spacing', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'padding_bottom',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('From 0 to %max% pixels. Phones show three quarters of it.', ['%max%' => self::MAX_SPACING], 'Modules.Ksimagewithtext.Admin'),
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
        $helper->identifier = 'id_ks_imagewithtext';
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->submit_action = 'submitKsImageWithTextBlock';
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->languages = $this->context->controller->getLanguages();
        $helper->tpl_vars = [
            'fields_value' => $this->getFormValues($block),
            'languages' => $helper->languages,
            'id_language' => $this->context->language->id,
        ];

        return $helper->generateForm($form);
    }

    private function getFormValues(KsImageWithTextBlock $block): array
    {
        $values = [
            'id_ks_imagewithtext' => (int) $block->id,
            'title' => (string) $block->title,
            'placement' => (string) $block->placement,
            'target_ids' => (string) $block->target_ids,
            'active' => (int) (bool) $block->active,
            'image_ratio' => (string) $block->image_ratio,
            'button_1_style' => (string) $block->button_1_style,
            'button_2_style' => (string) $block->button_2_style,
            'mobile_image_position' => (string) $block->mobile_image_position,
            'mobile_text_alignment' => (string) $block->mobile_text_alignment,
            'mobile_gap' => (int) $block->mobile_gap,
            'desktop_image_position' => (string) $block->desktop_image_position,
            'desktop_text_alignment' => (string) $block->desktop_text_alignment,
            'desktop_gap' => (int) $block->desktop_gap,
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
            'home' => $this->trans('Homepage', [], 'Modules.Ksimagewithtext.Admin'),
            'product_top' => $this->trans('Product pages — top', [], 'Modules.Ksimagewithtext.Admin'),
            'product_bottom' => $this->trans('Product pages — bottom', [], 'Modules.Ksimagewithtext.Admin'),
            'category_top' => $this->trans('Category pages — top', [], 'Modules.Ksimagewithtext.Admin'),
            'category_bottom' => $this->trans('Category pages — bottom', [], 'Modules.Ksimagewithtext.Admin'),
            'cms_top' => $this->trans('CMS pages — top', [], 'Modules.Ksimagewithtext.Admin'),
            'cms_bottom' => $this->trans('CMS pages — bottom', [], 'Modules.Ksimagewithtext.Admin'),
            'all_bottom' => $this->trans('All pages — bottom', [], 'Modules.Ksimagewithtext.Admin'),
        ];
    }

    // The form labels of the per-language fields, also used in their error messages.
    private function getLangFieldLabels(): array
    {
        return [
            'image_alt' => $this->trans('Image description', [], 'Modules.Ksimagewithtext.Admin'),
            'subheading' => $this->trans('Subheading', [], 'Modules.Ksimagewithtext.Admin'),
            'heading' => $this->trans('Heading', [], 'Modules.Ksimagewithtext.Admin'),
            'text' => $this->trans('Text', [], 'Modules.Ksimagewithtext.Admin'),
            'button_1_label' => $this->trans('Button %number% label', ['%number%' => 1], 'Modules.Ksimagewithtext.Admin'),
            'button_1_link' => $this->trans('Button %number% link', ['%number%' => 1], 'Modules.Ksimagewithtext.Admin'),
            'button_2_label' => $this->trans('Button %number% label', ['%number%' => 2], 'Modules.Ksimagewithtext.Admin'),
            'button_2_link' => $this->trans('Button %number% link', ['%number%' => 2], 'Modules.Ksimagewithtext.Admin'),
        ];
    }

    private function getImageInput(KsImageWithTextBlock $block, string $label, string $description): array
    {
        $input = [
            'type' => 'file',
            'label' => $label,
            'name' => 'image',
            'desc' => $description,
        ];
        $image = KsImageWithTextImage::parse((string) $block->image);

        if ($image) {
            $input['image'] = '<img src="' . htmlspecialchars(KsImageWithTextImage::getUrl($image, $image['widths'][0], $this->context->link), ENT_QUOTES, 'UTF-8') . '" alt="" style="max-width: 320px; height: auto;">';
            $input['size'] = KsImageWithTextImage::getFileSize($image);

            if ($block->id) {
                $input['delete_url'] = $this->getConfigureUrl()
                    . '&id_ks_imagewithtext=' . (int) $block->id . '&deleteKsImageWithTextImage=1';
            }
        }

        return $input;
    }

    private function validateImageUpload(array $file): string
    {
        $maxSize = $this->getMaxImageSize();
        $tooLarge = $this->trans('The image is larger than %size% MB.', ['%size%' => round($maxSize / 1048576, 1)], 'Modules.Ksimagewithtext.Admin');

        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > $maxSize) {
            return $tooLarge;
        }

        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return $this->trans('The image couldn\'t be uploaded. Try again.', [], 'Modules.Ksimagewithtext.Admin');
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!isset(KsImageWithTextImage::TYPES[$extension]) || ImageManager::validateUpload($file, 0, array_keys(KsImageWithTextImage::TYPES))) {
            return $this->trans('Upload a JPG, PNG, WebP, or AVIF image.', [], 'Modules.Ksimagewithtext.Admin');
        }

        return '';
    }

    private function getMaxImageSize(): int
    {
        return (int) Tools::getMaxUploadSize();
    }

    private function isHexColor(string $value): bool
    {
        return (bool) preg_match('/^#[0-9a-f]{6}$/i', $value);
    }

    private function isNumberUpTo(string $value, int $max): bool
    {
        return ctype_digit($value) && (int) $value <= $max;
    }

    private function isAllowedLink(string $link): bool
    {
        return (bool) preg_match('#^(https?://|/)#i', $link) && Validate::isUrl($link);
    }

    private function hexToRgb(string $hex): string
    {
        return implode(' ', array_map('hexdec', str_split(substr($hex, 1), 2)));
    }
}
