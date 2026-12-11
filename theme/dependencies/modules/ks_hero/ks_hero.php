<?php
/**
 * KS Hero: blocks with a full-width image, an overlay, and over it a subheading, a heading, text,
 * and up to two buttons. Merchants add as many blocks as they need (Modules > KS Hero >
 * Configure), each with its own desktop and optional mobile image, per-language content and
 * buttons, colors and overlay, layout, spacing, and placement, and drag them in the list to order
 * them.
 *
 * Blocks are KsHeroBlock objects (classes/); their images are saved in several widths in
 * img/ks_hero/ (KsHeroImage). Each placement shows on one hook:
 * - Homepage: displayHome. All homepage blocks show together, where the module sits among the
 *   hook's modules in Design > Positions. The first one's heading is the page's h1.
 * - Top of product, category, or CMS pages: displayWrapperTop, full width at the top of the page,
 *   above the breadcrumb (layouts/layout-full-width.tpl).
 * - Bottom of those pages, or of every page but the checkout: displayWrapperBottom, full width
 *   above the footer.
 * Product, category, and CMS placements can be limited to some IDs. On other hooks the module
 * shows nothing.
 *
 * The active blocks are read once per request. The output is cached per set of blocks shown,
 * language, and shop, and cleared whenever a block changes. The theme styles the markup
 * (views/templates/hook/hero.tpl) in assets/css/hero.css, which config/theme.yml loads on the
 * homepage; on other pages, actionFrontControllerSetMedia loads it when a block shows there.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/KsHeroBlock.php';
require_once __DIR__ . '/classes/KsHeroImage.php';

use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

class Ks_Hero extends Module implements WidgetInterface
{
    private const TEMPLATE = 'module:ks_hero/views/templates/hook/hero.tpl';

    // The first block's image on install.
    private const DEFAULT_IMAGE = 'views/img/hero.jpg';

    private const MOBILE_CONTENT_POSITIONS = ['top', 'center', 'bottom'];

    private const DESKTOP_CONTENT_POSITIONS = [
        'top-left', 'top-center', 'top-right',
        'center-left', 'center', 'center-right',
        'bottom-left', 'bottom-center', 'bottom-right',
    ];

    private const TEXT_ALIGNMENTS = ['left', 'center', 'right'];

    private const HEIGHTS = ['adapt', 'small', 'medium', 'large'];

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

    private const COLOR_FIELDS = ['background_color', 'text_color', 'accent_color', 'overlay_color'];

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
        $this->name = 'ks_hero';
        $this->tab = 'front_office_features';
        $this->version = '0.2.0';
        $this->author = 'KondaSoft';
        $this->need_instance = 0;
        $this->bootstrap = true;

        Shop::addTableAssociation('ks_hero', ['type' => 'shop']);

        parent::__construct();

        $this->displayName = $this->trans('KS Hero', [], 'Modules.Kshero.Admin');
        $this->description = $this->trans('Full-width image blocks with a heading, text, and buttons, for the homepage and the product, category, and CMS pages of the KS Origin theme.', [], 'Modules.Kshero.Admin');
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
            || !KsHeroBlock::installTables()
        ) {
            return false;
        }

        // Keeps the blocks the shop already has (the tables stay when a module upgrade or a
        // failed install runs it again).
        if (KsHeroBlock::countAll() === 0) {
            $this->seedDefaultBlock();
        }

        return true;
    }

    public function uninstall()
    {
        foreach (KsHeroBlock::getAllImages() as $rawImage) {
            KsHeroImage::delete(KsHeroImage::parse($rawImage));
        }

        KsHeroImage::deleteDirectory();
        KsHeroBlock::dropTables();

        return parent::uninstall();
    }

    /**
     * Back office: the list of blocks (add, edit, enable, delete, drag to reorder) and the block
     * form. Each action redirects back with ksMessage, so reloading the page doesn't repeat it.
     */
    public function getContent()
    {
        $idBlock = (int) Tools::getValue('id_ks_hero');

        // The list's drag and drop (js/admin/dnd.js) posts the new order here.
        if (Tools::getValue('updatePositions') && Tools::getValue('ajax')) {
            $this->updatePositions();
        }

        if (Tools::isSubmit('statusks_hero') && $idBlock > 0) {
            $block = new KsHeroBlock($idBlock);

            if (Validate::isLoadedObject($block)) {
                $block->active = (int) !$block->active;
                $block->update();
                $this->_clearCache(self::TEMPLATE);
            }

            $this->redirectToConfigure(['ksMessage' => 'status']);
        }

        if (Tools::isSubmit('deleteks_hero') && $idBlock > 0) {
            $this->deleteBlock($idBlock);
            $this->redirectToConfigure(['ksMessage' => 'deleted']);
        }

        // The image fields link here with deleteKsHeroImage=desktop or mobile.
        $deleteImage = (string) Tools::getValue('deleteKsHeroImage');

        if (isset(KsHeroImage::SLOTS[$deleteImage]) && $idBlock > 0) {
            $block = new KsHeroBlock($idBlock);
            $field = KsHeroImage::SLOTS[$deleteImage];

            if (Validate::isLoadedObject($block)) {
                KsHeroImage::delete(KsHeroImage::parse((string) $block->$field));
                $block->$field = '';
                $block->update();
                $this->_clearCache(self::TEMPLATE);
            }

            $this->redirectToConfigure([
                'updateks_hero' => 1,
                'id_ks_hero' => $idBlock,
                'ksMessage' => 'image_deleted',
            ]);
        }

        if (Tools::isSubmit('submitKsHeroBlock')) {
            $result = $this->saveBlock();

            if ($result['errors']) {
                return $this->displayError($result['errors']) . $this->renderForm($result['block']);
            }

            $this->redirectToConfigure(['ksMessage' => 'saved']);
        }

        $output = $this->getMessage();

        if (Tools::isSubmit('addks_hero')) {
            return $output . $this->renderForm($this->createEmptyBlock());
        }

        if (Tools::isSubmit('updateks_hero') && $idBlock > 0) {
            $block = new KsHeroBlock($idBlock);

            if (Validate::isLoadedObject($block)) {
                return $output . $this->renderForm($block);
            }
        }

        return $output . $this->renderList();
    }

    /**
     * Loads hero.css on the pages other than the homepage (config/theme.yml loads it there) where
     * a block shows. Same id and priority as theme.yml, which the stylesheet allowlist
     * (templates/_partials/stylesheets.tpl) lets through.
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
            $this->context->controller->registerStylesheet('theme-hero', '/assets/css/hero.css', ['media' => 'all', 'priority' => 60]);
        }
    }

    public function renderWidget($hookName, array $configuration)
    {
        $blocks = $this->getBlocksForHook((string) $hookName);

        if (!$blocks) {
            return '';
        }

        // The output depends only on the blocks shown (each placement shows on one hook, and the
        // language and shop are added by getCacheId()), so pages that show the same blocks share it.
        $cacheId = $this->getCacheId($this->name . '|' . implode('-', array_column($blocks, 'id_ks_hero')));

        if (!$this->isCached(self::TEMPLATE, $cacheId)) {
            $variables = $this->presentBlocks($blocks, (string) $hookName);

            if (!$variables) {
                return '';
            }

            $this->smarty->assign($variables);
        }

        return $this->fetch(self::TEMPLATE, $cacheId);
    }

    public function getWidgetVariables($hookName, array $configuration)
    {
        return $this->presentBlocks($this->getBlocksForHook((string) $hookName), (string) $hookName);
    }

    /**
     * The template's ks_hero_blocks. The first block on the homepage has the page's h1 (the
     * homepage has no title of its own); the others have an h2. The first block at the top of a
     * page loads its image first (fetchpriority), the others when they near the screen.
     */
    private function presentBlocks(array $rows, string $hookName): array
    {
        $hook = strtolower($hookName);
        $blocks = [];

        foreach ($rows as $row) {
            $first = !$blocks;
            $block = $this->presentBlock($row);

            if ($block === null) {
                continue;
            }

            $block['heading_level'] = $first && $hook === 'displayhome' ? 1 : 2;
            $block['image_priority'] = $first && in_array($hook, ['displayhome', 'displaywrappertop'], true);
            $blocks[] = $block;
        }

        return $blocks ? ['ks_hero_blocks' => $blocks] : [];
    }

    /**
     * A block for the current language: desktop_image and mobile_image (src, srcset, width,
     * height; each uses the other when not set, both null without images), image_alt, subheading,
     * heading, text (HTML), buttons (label, link, style; only those with a label), colors
     * (space-separated RGB, as the theme's CSS uses them), overlay_opacity (0 to 1), the layout
     * choices, and spacing (em). Null when the block has nothing to show in this language.
     */
    private function presentBlock(array $row): ?array
    {
        $desktopImage = KsHeroImage::parse((string) $row['desktop_image']);
        $mobileImage = KsHeroImage::parse((string) $row['mobile_image']);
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

        if (!$desktopImage && !$mobileImage && $subheading === '' && $heading === '' && $text === '' && !$buttons) {
            return null;
        }

        return [
            'id' => (int) $row['id_ks_hero'],
            'desktop_image' => KsHeroImage::present($desktopImage ?? $mobileImage, $this->context->link),
            'mobile_image' => KsHeroImage::present($mobileImage ?? $desktopImage, $this->context->link),
            'image_alt' => trim((string) ($row['image_alt'] ?? '')),
            'subheading' => $subheading,
            'heading' => $heading,
            'text' => $text,
            'buttons' => $buttons,
            'background_color' => $this->hexToRgb($this->getColor($row, 'background_color')),
            'text_color' => $this->hexToRgb($this->getColor($row, 'text_color')),
            'accent_color' => $this->hexToRgb($this->getColor($row, 'accent_color')),
            'overlay_color' => $this->hexToRgb($this->getColor($row, 'overlay_color')),
            'overlay_opacity' => min(max(0, (int) $row['overlay_opacity']), 100) / 100,
            'mobile_content_position' => $this->getChoice($row, 'mobile_content_position', self::MOBILE_CONTENT_POSITIONS),
            'mobile_text_alignment' => $this->getChoice($row, 'mobile_text_alignment', self::TEXT_ALIGNMENTS),
            'mobile_height' => $this->getChoice($row, 'mobile_height', self::HEIGHTS),
            'desktop_content_position' => $this->getChoice($row, 'desktop_content_position', self::DESKTOP_CONTENT_POSITIONS),
            'desktop_text_alignment' => $this->getChoice($row, 'desktop_text_alignment', self::TEXT_ALIGNMENTS),
            'desktop_height' => $this->getChoice($row, 'desktop_height', self::HEIGHTS),
            // In em, at 16px per em.
            'padding_top' => min(max(0, (int) $row['padding_top']), self::MAX_SPACING) / 16,
            'padding_bottom' => min(max(0, (int) $row['padding_bottom']), self::MAX_SPACING) / 16,
        ];
    }

    private function getActiveBlocks(): array
    {
        if ($this->activeBlocks === null) {
            $this->activeBlocks = KsHeroBlock::getActive(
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
                    || KsHeroBlock::matchesTarget((string) $row['target_ids'], $targetId);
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

    /**
     * The first block, on install: the homepage hero of the theme's demo. Its button links point
     * to pages of the shop as paths (such as /index.php?controller=new-products&id_lang=1), so
     * they keep working when the shop's domain changes.
     */
    private function seedDefaultBlock(): void
    {
        $block = $this->createEmptyBlock();
        $block->title = 'Homepage hero';
        $block->placement = 'home';
        $block->active = 1;

        $image = KsHeroImage::create('desktop', $this->getLocalPath() . self::DEFAULT_IMAGE, 'jpg');

        if ($image) {
            $block->desktop_image = (string) json_encode($image);
        }

        $link = $this->context->link ?? new Link();
        $pages = [1 => 'new-products', 2 => 'best-sales'];

        foreach (Language::getIDs(false) as $idLang) {
            $idLang = (int) $idLang;

            $block->subheading[$idLang] = 'New collection';
            $block->heading[$idLang] = 'A hero built around your story';
            $block->text[$idLang] = '<p>Introduce a collection, campaign, or key message with immersive full-width media.</p>';
            $block->button_1_label[$idLang] = 'Latest arrivals';
            $block->button_2_label[$idLang] = 'Best selling';

            foreach ($pages as $number => $page) {
                $url = parse_url((string) $link->getPageLink($page, null, $idLang));
                $block->{'button_' . $number . '_link'}[$idLang] = !empty($url['path'])
                    ? $url['path'] . (isset($url['query']) ? '?' . $url['query'] : '')
                    : '';
            }
        }

        $block->add();
    }

    private function createEmptyBlock(): KsHeroBlock
    {
        $block = new KsHeroBlock();
        $block->title = '';
        $block->placement = 'home';
        $block->target_ids = '';
        $block->active = 1;
        $block->position = KsHeroBlock::getNextPosition();
        $block->desktop_image = '';
        $block->mobile_image = '';
        $block->button_1_style = 'btn-accent-solid';
        $block->button_2_style = 'btn-text-solid';
        $block->background_color = '#0a0a0a';
        $block->text_color = '#ffffff';
        $block->accent_color = '#66a5cb';
        $block->overlay_color = '#000000';
        $block->overlay_opacity = 30;
        $block->mobile_content_position = 'center';
        $block->mobile_text_alignment = 'center';
        $block->mobile_height = 'medium';
        $block->desktop_content_position = 'center';
        $block->desktop_text_alignment = 'center';
        $block->desktop_height = 'medium';
        $block->padding_top = 0;
        $block->padding_bottom = 0;

        foreach (self::LANG_FIELDS as $field) {
            $block->$field = array_fill_keys(array_map('intval', Language::getIDs(false)), '');
        }

        return $block;
    }

    /**
     * Validates and saves a new or existing block. Returns ['errors' => string[], 'block' => KsHeroBlock];
     * on errors, the block holds the submitted values for the form.
     */
    private function saveBlock(): array
    {
        $idBlock = (int) Tools::getValue('id_ks_hero');
        $block = $idBlock > 0 ? new KsHeroBlock($idBlock) : null;

        if (!$block || !Validate::isLoadedObject($block)) {
            $block = $this->createEmptyBlock();
        }

        $errors = [];

        $title = trim((string) Tools::getValue('title'));

        if ($title === '' || !Validate::isGenericName($title) || mb_strlen($title) > 128) {
            $errors['title'] = $this->trans('Enter an internal block name (up to 128 characters).', [], 'Modules.Kshero.Admin');
        }

        $placement = (string) Tools::getValue('placement');

        if (!in_array($placement, self::PLACEMENTS, true)) {
            $errors['placement'] = $this->trans('Choose a valid placement.', [], 'Modules.Kshero.Admin');
        }

        $rawTargetIds = trim((string) Tools::getValue('target_ids'));
        $targetIds = KsHeroBlock::normalizeTargetIds($rawTargetIds);

        if ($rawTargetIds !== '') {
            if (!preg_match('/^\d+(\s*,\s*\d+)*$/', $rawTargetIds) || strlen($targetIds) > 255) {
                $errors['target_ids'] = $this->trans('Enter IDs as whole numbers separated by commas, such as 4, 12.', [], 'Modules.Kshero.Admin');
            } elseif (!isset(self::TARGET_PAGES[$placement])) {
                $errors['target_ids'] = $this->trans('Only product, category, and CMS page placements can be limited to some IDs. Leave the IDs empty for the homepage and all pages.', [], 'Modules.Kshero.Admin');
            }
        }

        $choices = [
            'button_1_style' => self::BUTTON_STYLES,
            'button_2_style' => self::BUTTON_STYLES,
            'mobile_content_position' => self::MOBILE_CONTENT_POSITIONS,
            'mobile_text_alignment' => self::TEXT_ALIGNMENTS,
            'mobile_height' => self::HEIGHTS,
            'desktop_content_position' => self::DESKTOP_CONTENT_POSITIONS,
            'desktop_text_alignment' => self::TEXT_ALIGNMENTS,
            'desktop_height' => self::HEIGHTS,
        ];

        foreach ($choices as $field => $options) {
            if (!in_array((string) Tools::getValue($field), $options, true)) {
                $errors['choice'] = $this->trans('Choose the button styles and layout from the lists.', [], 'Modules.Kshero.Admin');
            }
        }

        foreach (self::COLOR_FIELDS as $field) {
            if (!$this->isHexColor(strtolower(trim((string) Tools::getValue($field))))) {
                $errors['color'] = $this->trans('Enter colors as hex codes, such as #0a0a0a.', [], 'Modules.Kshero.Admin');
            }
        }

        if (!$this->isNumberUpTo(trim((string) Tools::getValue('overlay_opacity')), 100)) {
            $errors['overlay_opacity'] = $this->trans('Enter the overlay opacity as a whole number from 0 to 100.', [], 'Modules.Kshero.Admin');
        }

        foreach (['padding_top', 'padding_bottom'] as $field) {
            if (!$this->isNumberUpTo(trim((string) Tools::getValue($field)), self::MAX_SPACING)) {
                $errors['spacing'] = $this->trans('Enter the spacing as a whole number of pixels from 0 to %max%.', ['%max%' => self::MAX_SPACING], 'Modules.Kshero.Admin');
            }
        }

        $langValues = [];
        $langLabels = $this->getLangFieldLabels();

        foreach (self::LANG_FIELDS as $field) {
            $maxLength = (int) (KsHeroBlock::$definition['fields'][$field]['size'] ?? 0);

            foreach (Language::getIDs(false) as $idLang) {
                $value = trim((string) Tools::getValue($field . '_' . (int) $idLang));
                $langValues[$field][(int) $idLang] = $value;

                if ($maxLength && mb_strlen($value) > $maxLength) {
                    $errors[$field . '_length'] = $this->trans('%field% can be up to %max% characters.', ['%field%' => $langLabels[$field], '%max%' => $maxLength], 'Modules.Kshero.Admin');
                }

                if (in_array($field, self::LINK_FIELDS, true)) {
                    if ($value !== '' && !$this->isAllowedLink($value)) {
                        $errors['link'] = $this->trans('Button links must start with https://, http://, or / (a page of this shop).', [], 'Modules.Kshero.Admin');
                    }
                } elseif (!Validate::isCleanHtml($value)) {
                    $errors[$field . '_html'] = $this->trans('%field% can\'t contain scripts.', ['%field%' => $langLabels[$field]], 'Modules.Kshero.Admin');
                }
            }
        }

        $uploads = [];

        foreach (KsHeroImage::SLOTS as $slot => $field) {
            $file = $_FILES[$field] ?? null;

            if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $error = $this->validateImageUpload($file);

            if ($error !== '') {
                $errors[$field] = $error;
            } else {
                $uploads[$slot] = $file;
            }
        }

        // Fills the block with the submitted values, so the form keeps them after an error.
        $block->title = $title;
        $block->placement = $placement;
        $block->target_ids = $targetIds;
        $block->active = (int) (bool) Tools::getValue('active');

        foreach (array_keys($choices) as $field) {
            $block->$field = (string) Tools::getValue($field);
        }

        foreach (self::COLOR_FIELDS as $field) {
            $block->$field = strtolower(trim((string) Tools::getValue($field)));
        }

        foreach (['overlay_opacity', 'padding_top', 'padding_bottom'] as $field) {
            $block->$field = (int) trim((string) Tools::getValue($field));
        }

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

        // Resizes the uploads; when one fails, deletes the new files and saves nothing.
        $oldImages = [];
        $newImages = [];

        foreach ($uploads as $slot => $file) {
            $field = KsHeroImage::SLOTS[$slot];
            $type = KsHeroImage::TYPES[strtolower(pathinfo($file['name'], PATHINFO_EXTENSION))];
            $temporaryFile = tempnam(_PS_TMP_IMG_DIR_, 'ks_hero');
            $image = $temporaryFile && move_uploaded_file($file['tmp_name'], $temporaryFile)
                ? KsHeroImage::create($slot, $temporaryFile, $type)
                : null;

            if ($temporaryFile) {
                @unlink($temporaryFile);
            }

            if (!$image) {
                $this->restoreImages($block, $oldImages, $newImages);

                return [
                    'errors' => [$this->trans('The image couldn\'t be saved. Try a smaller image, or another format.', [], 'Modules.Kshero.Admin')],
                    'block' => $block,
                ];
            }

            $oldImages[$field] = (string) $block->$field;
            $newImages[$field] = $image;
            $block->$field = (string) json_encode($image);
        }

        try {
            $saved = $block->id ? $block->update() : $block->add();
        } catch (PrestaShopException $exception) {
            $saved = false;
        }

        // The old images are deleted only once the block points to the new ones.
        if (!$saved) {
            $this->restoreImages($block, $oldImages, $newImages);

            return [
                'errors' => [$this->trans('The block could not be saved.', [], 'Modules.Kshero.Admin')],
                'block' => $block,
            ];
        }

        foreach ($oldImages as $oldImage) {
            KsHeroImage::delete(KsHeroImage::parse($oldImage));
        }

        $this->_clearCache(self::TEMPLATE);

        return ['errors' => [], 'block' => $block];
    }

    // After a failed save: deletes the new images' files and points the block to the old ones.
    private function restoreImages(KsHeroBlock $block, array $oldImages, array $newImages): void
    {
        foreach ($newImages as $field => $image) {
            KsHeroImage::delete($image);
            $block->$field = $oldImages[$field];
        }
    }

    private function deleteBlock(int $idBlock): void
    {
        $block = new KsHeroBlock($idBlock);

        if (!Validate::isLoadedObject($block)) {
            return;
        }

        $images = [
            KsHeroImage::parse((string) $block->desktop_image),
            KsHeroImage::parse((string) $block->mobile_image),
        ];
        $block->delete();

        // With several shops, delete() removes the block from the shops in context only; its
        // images stay while another shop still shows it.
        if (!KsHeroBlock::existsInDatabase($idBlock, KsHeroBlock::$definition['table'])) {
            foreach ($images as $image) {
                KsHeroImage::delete($image);
            }
        }

        KsHeroBlock::cleanPositions();
        $this->_clearCache(self::TEMPLATE);
    }

    /**
     * Saves the order of a drag in the list and ends the request. The rows come as
     * module-ks_hero[] = tr_<group>_<block id>_<position>, in their new order.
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

        $success = $ids && KsHeroBlock::updatePositions($ids);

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
            'saved' => $this->trans('Block saved.', [], 'Modules.Kshero.Admin'),
            'deleted' => $this->trans('Block deleted.', [], 'Modules.Kshero.Admin'),
            'status' => $this->trans('Block status updated.', [], 'Modules.Kshero.Admin'),
            'image_deleted' => $this->trans('Image deleted.', [], 'Modules.Kshero.Admin'),
        ];
        $message = (string) Tools::getValue('ksMessage');

        return isset($messages[$message]) ? $this->displayConfirmation($messages[$message]) : '';
    }

    private function renderList(): string
    {
        $rows = KsHeroBlock::getListForShop(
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
            'id_ks_hero' => [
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
                'title' => $this->trans('Heading', [], 'Modules.Kshero.Admin'),
                'type' => 'text',
                'search' => false,
                'orderby' => false,
            ],
            'placement_label' => [
                'title' => $this->trans('Placement', [], 'Modules.Kshero.Admin'),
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
        $helper->identifier = 'id_ks_hero';
        $helper->actions = ['edit', 'delete'];
        $helper->show_toolbar = true;
        $helper->title = $this->trans('Hero blocks', [], 'Modules.Kshero.Admin');
        $helper->table = $this->name;
        // Drag and drop: js/admin/dnd.js posts the order of a table with a module- id back to the
        // configure page (getContent()).
        $helper->table_id = 'module-' . $this->name;
        $helper->position_identifier = 'id_ks_hero';
        $helper->position_group_identifier = 0;
        $helper->orderBy = 'position';
        $helper->orderWay = 'ASC';
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->listTotal = count($rows);
        $helper->toolbar_btn['new'] = [
            'href' => $helper->currentIndex . '&add' . $this->name . '&token=' . $helper->token,
            'desc' => $this->trans('Add new block', [], 'Modules.Kshero.Admin'),
        ];

        return $helper->generateList($rows, $fieldsList);
    }

    private function renderForm(KsHeroBlock $block): string
    {
        $yesNo = [
            ['id' => 'active_on', 'value' => 1, 'label' => $this->trans('Yes', [], 'Admin.Global')],
            ['id' => 'active_off', 'value' => 0, 'label' => $this->trans('No', [], 'Admin.Global')],
        ];
        $placements = [];

        foreach ($this->getPlacementLabels() as $id => $name) {
            $placements[] = ['id' => $id, 'name' => $name];
        }

        $mobileContentPositions = [
            ['id' => 'top', 'name' => $this->trans('Top', [], 'Modules.Kshero.Admin')],
            ['id' => 'center', 'name' => $this->trans('Center', [], 'Modules.Kshero.Admin')],
            ['id' => 'bottom', 'name' => $this->trans('Bottom', [], 'Modules.Kshero.Admin')],
        ];
        $desktopContentPositions = [
            ['id' => 'top-left', 'name' => $this->trans('Top left', [], 'Modules.Kshero.Admin')],
            ['id' => 'top-center', 'name' => $this->trans('Top center', [], 'Modules.Kshero.Admin')],
            ['id' => 'top-right', 'name' => $this->trans('Top right', [], 'Modules.Kshero.Admin')],
            ['id' => 'center-left', 'name' => $this->trans('Center left', [], 'Modules.Kshero.Admin')],
            ['id' => 'center', 'name' => $this->trans('Center', [], 'Modules.Kshero.Admin')],
            ['id' => 'center-right', 'name' => $this->trans('Center right', [], 'Modules.Kshero.Admin')],
            ['id' => 'bottom-left', 'name' => $this->trans('Bottom left', [], 'Modules.Kshero.Admin')],
            ['id' => 'bottom-center', 'name' => $this->trans('Bottom center', [], 'Modules.Kshero.Admin')],
            ['id' => 'bottom-right', 'name' => $this->trans('Bottom right', [], 'Modules.Kshero.Admin')],
        ];
        $textAlignments = [
            ['id' => 'left', 'name' => $this->trans('Left', [], 'Modules.Kshero.Admin')],
            ['id' => 'center', 'name' => $this->trans('Center', [], 'Modules.Kshero.Admin')],
            ['id' => 'right', 'name' => $this->trans('Right', [], 'Modules.Kshero.Admin')],
        ];
        $heights = [
            ['id' => 'adapt', 'name' => $this->trans('Adapt to the image', [], 'Modules.Kshero.Admin')],
            ['id' => 'small', 'name' => $this->trans('Small', [], 'Modules.Kshero.Admin')],
            ['id' => 'medium', 'name' => $this->trans('Medium', [], 'Modules.Kshero.Admin')],
            ['id' => 'large', 'name' => $this->trans('Large', [], 'Modules.Kshero.Admin')],
        ];
        $buttonStyles = [
            ['id' => 'btn-accent-solid', 'name' => $this->trans('Accent, solid', [], 'Modules.Kshero.Admin')],
            ['id' => 'btn-accent-outline', 'name' => $this->trans('Accent, outline', [], 'Modules.Kshero.Admin')],
            ['id' => 'btn-text-solid', 'name' => $this->trans('Text color, solid', [], 'Modules.Kshero.Admin')],
            ['id' => 'btn-text-outline', 'name' => $this->trans('Text color, outline', [], 'Modules.Kshero.Admin')],
            ['id' => 'btn-surface', 'name' => $this->trans('Surface', [], 'Modules.Kshero.Admin')],
        ];

        $labels = $this->getLangFieldLabels();
        $submit = ['title' => $this->trans('Save', [], 'Admin.Actions')];
        $backButton = [
            'href' => $this->getConfigureUrl(),
            'title' => $this->trans('Back to list', [], 'Admin.Actions'),
            'icon' => 'process-icon-back',
        ];
        $linkDescription = $this->trans('A full URL, or a path of this shop such as /content/4-about-us. Leave empty for the homepage.', [], 'Modules.Kshero.Admin');
        $imageFormats = $this->trans('JPG, PNG, WebP, or AVIF, up to %size% MB.', ['%size%' => round($this->getMaxImageSize() / 1048576, 1)], 'Modules.Kshero.Admin');

        $buttonInputs = [];

        foreach (self::BUTTONS as $number) {
            $buttonInputs[] = [
                'type' => 'text',
                'label' => $labels['button_' . $number . '_label'],
                'name' => 'button_' . $number . '_label',
                'lang' => true,
                'desc' => $this->trans('Leave empty to hide the button in that language.', [], 'Modules.Kshero.Admin'),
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
                'label' => $this->trans('Button %number% style', ['%number%' => $number], 'Modules.Kshero.Admin'),
                'name' => 'button_' . $number . '_style',
                'options' => ['query' => $buttonStyles, 'id' => 'id', 'name' => 'name'],
            ];
        }

        $forms = [
            [
                'form' => [
                    'legend' => [
                        'title' => $block->id
                            ? $this->trans('Edit block', [], 'Modules.Kshero.Admin')
                            : $this->trans('New block', [], 'Modules.Kshero.Admin'),
                        'icon' => 'icon-cog',
                    ],
                    'input' => [
                        [
                            'type' => 'hidden',
                            'name' => 'id_ks_hero',
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Internal name', [], 'Modules.Kshero.Admin'),
                            'name' => 'title',
                            'required' => true,
                            'desc' => $this->trans('Shown only in the back office list, to tell blocks apart.', [], 'Modules.Kshero.Admin'),
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Where to show', [], 'Modules.Kshero.Admin'),
                            'name' => 'placement',
                            'options' => ['query' => $placements, 'id' => 'id', 'name' => 'name'],
                            'desc' => $this->trans('Top shows full width at the top of the page, above the breadcrumb; bottom, full width above the footer. Homepage blocks show together, where this module sits on the displayHome hook in Design > Positions. Drag blocks in the list to order blocks that share a placement.', [], 'Modules.Kshero.Admin'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Limit to specific IDs', [], 'Modules.Kshero.Admin'),
                            'name' => 'target_ids',
                            'desc' => $this->trans('Product, category, and CMS page placements only: comma-separated IDs of the products, categories, or CMS pages to show the block on. Leave empty to show it on all pages of that type.', [], 'Modules.Kshero.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Enabled', [], 'Admin.Global'),
                            'name' => 'active',
                            'is_bool' => true,
                            'values' => $yesNo,
                        ],
                    ],
                    'submit' => $submit,
                    'buttons' => [$backButton],
                ],
            ],
            [
                'form' => [
                    'legend' => [
                        'title' => $this->trans('Image', [], 'Modules.Kshero.Admin'),
                        'icon' => 'icon-picture',
                    ],
                    'description' => $this->trans('The image covers the hero and is cropped to fit its height. It is saved in widths from 640 to 3840 pixels, so phones load a smaller file.', [], 'Modules.Kshero.Admin'),
                    'input' => [
                        $this->getImageInput(
                            $block,
                            'desktop',
                            $this->trans('Image', [], 'Modules.Kshero.Admin'),
                            $imageFormats . ' ' . $this->trans('At least 1920 pixels wide looks sharp on large screens. Without an image, the hero shows its background color.', [], 'Modules.Kshero.Admin')
                        ),
                        $this->getImageInput(
                            $block,
                            'mobile',
                            $this->trans('Mobile image', [], 'Modules.Kshero.Admin'),
                            $imageFormats . ' ' . $this->trans('Optional, for screens narrower than 600 pixels, such as a portrait crop. Without it, they show the image above.', [], 'Modules.Kshero.Admin')
                        ),
                        [
                            'type' => 'text',
                            'label' => $labels['image_alt'],
                            'name' => 'image_alt',
                            'lang' => true,
                            'desc' => $this->trans('Describes the image for shoppers who use screen readers. Leave empty when the image is only decoration.', [], 'Modules.Kshero.Admin'),
                        ],
                    ],
                    'submit' => $submit,
                ],
            ],
            [
                'form' => [
                    'legend' => [
                        'title' => $this->trans('Content', [], 'Modules.Kshero.Admin'),
                        'icon' => 'icon-font',
                    ],
                    'description' => $this->trans('Shown over the image. Leave a field empty to hide it.', [], 'Modules.Kshero.Admin'),
                    'input' => [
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
                            'desc' => $this->trans('The first hero on the homepage has the page\'s main heading (h1); the others have a section heading (h2).', [], 'Modules.Kshero.Admin'),
                        ],
                        [
                            'type' => 'textarea',
                            'label' => $labels['text'],
                            'name' => 'text',
                            'lang' => true,
                            'autoload_rte' => true,
                        ],
                    ],
                    'submit' => $submit,
                ],
            ],
            [
                'form' => [
                    'legend' => [
                        'title' => $this->trans('Buttons', [], 'Modules.Kshero.Admin'),
                        'icon' => 'icon-link',
                    ],
                    'input' => $buttonInputs,
                    'submit' => $submit,
                ],
            ],
            [
                'form' => [
                    'legend' => [
                        'title' => $this->trans('Colors', [], 'Modules.Kshero.Admin'),
                        'icon' => 'icon-tint',
                    ],
                    'input' => [
                        [
                            'type' => 'color',
                            'label' => $this->trans('Background color', [], 'Modules.Kshero.Admin'),
                            'name' => 'background_color',
                            'desc' => $this->trans('Shows while the image loads.', [], 'Modules.Kshero.Admin'),
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Text color', [], 'Modules.Kshero.Admin'),
                            'name' => 'text_color',
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Accent color', [], 'Modules.Kshero.Admin'),
                            'name' => 'accent_color',
                            'desc' => $this->trans('The subheading, links, and accent buttons.', [], 'Modules.Kshero.Admin'),
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Overlay color', [], 'Modules.Kshero.Admin'),
                            'name' => 'overlay_color',
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Overlay opacity', [], 'Modules.Kshero.Admin'),
                            'name' => 'overlay_opacity',
                            'suffix' => '%',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('From 0 to 100. A darker overlay makes light text easier to read over the image.', [], 'Modules.Kshero.Admin'),
                        ],
                    ],
                    'submit' => $submit,
                ],
            ],
            [
                'form' => [
                    'legend' => [
                        'title' => $this->trans('Layout', [], 'Modules.Kshero.Admin'),
                        'icon' => 'icon-columns',
                    ],
                    'description' => $this->trans('Mobile settings apply to screens narrower than 1200 pixels; desktop settings to wider ones.', [], 'Modules.Kshero.Admin'),
                    'input' => [
                        [
                            'type' => 'select',
                            'label' => $this->trans('Content position on mobile', [], 'Modules.Kshero.Admin'),
                            'name' => 'mobile_content_position',
                            'options' => ['query' => $mobileContentPositions, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Text alignment on mobile', [], 'Modules.Kshero.Admin'),
                            'name' => 'mobile_text_alignment',
                            'options' => ['query' => $textAlignments, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Height on mobile', [], 'Modules.Kshero.Admin'),
                            'name' => 'mobile_height',
                            'options' => ['query' => $heights, 'id' => 'id', 'name' => 'name'],
                            'desc' => $this->trans('Small, medium, and large are at least 400, 600, and 800 pixels high.', [], 'Modules.Kshero.Admin'),
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Content position on desktop', [], 'Modules.Kshero.Admin'),
                            'name' => 'desktop_content_position',
                            'options' => ['query' => $desktopContentPositions, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Text alignment on desktop', [], 'Modules.Kshero.Admin'),
                            'name' => 'desktop_text_alignment',
                            'options' => ['query' => $textAlignments, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Height on desktop', [], 'Modules.Kshero.Admin'),
                            'name' => 'desktop_height',
                            'options' => ['query' => $heights, 'id' => 'id', 'name' => 'name'],
                            'desc' => $this->trans('Small, medium, and large are at least 560, 720, and 880 pixels high.', [], 'Modules.Kshero.Admin'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Top spacing', [], 'Modules.Kshero.Admin'),
                            'name' => 'padding_top',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Bottom spacing', [], 'Modules.Kshero.Admin'),
                            'name' => 'padding_bottom',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('From 0 to %max% pixels. Phones show three quarters of it.', ['%max%' => self::MAX_SPACING], 'Modules.Kshero.Admin'),
                        ],
                    ],
                    'submit' => $submit,
                    'buttons' => [$backButton],
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->identifier = 'id_ks_hero';
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->submit_action = 'submitKsHeroBlock';
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->languages = $this->context->controller->getLanguages();
        $helper->tpl_vars = [
            'fields_value' => $this->getFormValues($block),
            'languages' => $helper->languages,
            'id_language' => $this->context->language->id,
        ];

        return $helper->generateForm($forms);
    }

    private function getFormValues(KsHeroBlock $block): array
    {
        $values = [
            'id_ks_hero' => (int) $block->id,
            'title' => (string) $block->title,
            'placement' => (string) $block->placement,
            'target_ids' => (string) $block->target_ids,
            'active' => (int) (bool) $block->active,
            'button_1_style' => (string) $block->button_1_style,
            'button_2_style' => (string) $block->button_2_style,
            'background_color' => (string) $block->background_color,
            'text_color' => (string) $block->text_color,
            'accent_color' => (string) $block->accent_color,
            'overlay_color' => (string) $block->overlay_color,
            'overlay_opacity' => (int) $block->overlay_opacity,
            'mobile_content_position' => (string) $block->mobile_content_position,
            'mobile_text_alignment' => (string) $block->mobile_text_alignment,
            'mobile_height' => (string) $block->mobile_height,
            'desktop_content_position' => (string) $block->desktop_content_position,
            'desktop_text_alignment' => (string) $block->desktop_text_alignment,
            'desktop_height' => (string) $block->desktop_height,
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
            'home' => $this->trans('Homepage', [], 'Modules.Kshero.Admin'),
            'product_top' => $this->trans('Product pages — top', [], 'Modules.Kshero.Admin'),
            'product_bottom' => $this->trans('Product pages — bottom', [], 'Modules.Kshero.Admin'),
            'category_top' => $this->trans('Category pages — top', [], 'Modules.Kshero.Admin'),
            'category_bottom' => $this->trans('Category pages — bottom', [], 'Modules.Kshero.Admin'),
            'cms_top' => $this->trans('CMS pages — top', [], 'Modules.Kshero.Admin'),
            'cms_bottom' => $this->trans('CMS pages — bottom', [], 'Modules.Kshero.Admin'),
            'all_bottom' => $this->trans('All pages — bottom', [], 'Modules.Kshero.Admin'),
        ];
    }

    // The form labels of the per-language fields, also used in their error messages.
    private function getLangFieldLabels(): array
    {
        return [
            'image_alt' => $this->trans('Image description', [], 'Modules.Kshero.Admin'),
            'subheading' => $this->trans('Subheading', [], 'Modules.Kshero.Admin'),
            'heading' => $this->trans('Heading', [], 'Modules.Kshero.Admin'),
            'text' => $this->trans('Text', [], 'Modules.Kshero.Admin'),
            'button_1_label' => $this->trans('Button %number% label', ['%number%' => 1], 'Modules.Kshero.Admin'),
            'button_1_link' => $this->trans('Button %number% link', ['%number%' => 1], 'Modules.Kshero.Admin'),
            'button_2_label' => $this->trans('Button %number% label', ['%number%' => 2], 'Modules.Kshero.Admin'),
            'button_2_link' => $this->trans('Button %number% link', ['%number%' => 2], 'Modules.Kshero.Admin'),
        ];
    }

    /**
     * An image field of the block form: shows the saved image (its smallest width) with its file
     * size and a Delete button.
     */
    private function getImageInput(KsHeroBlock $block, string $slot, string $label, string $description): array
    {
        $field = KsHeroImage::SLOTS[$slot];
        $input = [
            'type' => 'file',
            'label' => $label,
            'name' => $field,
            'desc' => $description,
        ];
        $image = KsHeroImage::parse((string) $block->$field);

        if ($image) {
            $input['image'] = '<img src="' . htmlspecialchars(KsHeroImage::getUrl($image, $image['widths'][0], $this->context->link), ENT_QUOTES, 'UTF-8') . '" alt="" style="max-width: 320px; height: auto;">';
            $input['size'] = KsHeroImage::getFileSize($image);

            if ($block->id) {
                $input['delete_url'] = $this->getConfigureUrl()
                    . '&id_ks_hero=' . (int) $block->id . '&deleteKsHeroImage=' . $slot;
            }
        }

        return $input;
    }

    /**
     * Checks an uploaded file before it is resized. Returns the error message, or ''.
     */
    private function validateImageUpload(array $file): string
    {
        $maxSize = $this->getMaxImageSize();
        $tooLarge = $this->trans('The image is larger than %size% MB.', ['%size%' => round($maxSize / 1048576, 1)], 'Modules.Kshero.Admin');

        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > $maxSize) {
            return $tooLarge;
        }

        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return $this->trans('The image couldn\'t be uploaded. Try again.', [], 'Modules.Kshero.Admin');
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!isset(KsHeroImage::TYPES[$extension]) || ImageManager::validateUpload($file, 0, array_keys(KsHeroImage::TYPES))) {
            return $this->trans('Upload a JPG, PNG, WebP, or AVIF image.', [], 'Modules.Kshero.Admin');
        }

        return '';
    }

    // The server's upload limit, in bytes.
    private function getMaxImageSize(): int
    {
        return (int) Tools::getMaxUploadSize();
    }

    // A stored choice, or the field's default when it isn't one of $choices.
    private function getChoice(array $row, string $field, array $choices): string
    {
        $value = (string) ($row[$field] ?? '');

        return in_array($value, $choices, true) ? $value : (string) get_class_vars(KsHeroBlock::class)[$field];
    }

    // A stored color, or the field's default when it isn't a hex color.
    private function getColor(array $row, string $field): string
    {
        $value = (string) ($row[$field] ?? '');

        return $this->isHexColor($value) ? $value : (string) get_class_vars(KsHeroBlock::class)[$field];
    }

    private function isHexColor(string $value): bool
    {
        return (bool) preg_match('/^#[0-9a-f]{6}$/i', $value);
    }

    private function isNumberUpTo(string $value, int $max): bool
    {
        return ctype_digit($value) && (int) $value <= $max;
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
