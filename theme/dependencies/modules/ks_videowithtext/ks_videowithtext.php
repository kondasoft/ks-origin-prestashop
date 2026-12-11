<?php
/**
 * KS Video with text: blocks that pair an uploaded MP4/WebM video or a YouTube/Vimeo video with a
 * subheading, heading, rich text, and up to two buttons in a responsive two-column layout.
 * Merchants add as many blocks as they need (Modules > KS Video with text > Configure), each with
 * its own video, poster image, playback options, per-language content and buttons, layout, colors,
 * spacing, and placement, and drag them in the list to order them.
 *
 * Blocks are KsVideoWithTextBlock objects (classes/); uploaded videos and responsive poster images
 * live in img/ks_videowithtext/ (KsVideoWithTextMedia). Placements map to hooks:
 * - Homepage: displayHome.
 * - Top of product, category, or CMS pages: displayWrapperTop, full width above the breadcrumb.
 * - Bottom of those pages, or of every page but the checkout: displayWrapperBottom, full width
 *   above the footer.
 * Product, category, and CMS placements can be limited to some IDs. On other hooks the module
 * shows nothing.
 *
 * The active blocks are read once per request. The output is cached per set of blocks shown,
 * language, and shop, and cleared whenever a block changes. config/theme.yml loads
 * assets/css/video-with-text.css on the homepage; on other pages, actionFrontControllerSetMedia
 * loads it when a block shows there.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/KsVideoWithTextBlock.php';
require_once __DIR__ . '/classes/KsVideoWithTextMedia.php';

use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

class Ks_Videowithtext extends Module implements WidgetInterface
{
    private const TEMPLATE = 'module:ks_videowithtext/views/templates/hook/video-with-text.tpl';

    private const DEFAULT_VIDEO = 'views/media/video-with-text.mp4';

    private const DEFAULT_POSTER = 'views/img/video-with-text-poster.jpg';

    private const VIDEO_SOURCES = ['uploaded', 'url'];

    private const VIDEO_RATIOS = ['adapt', 'square', 'landscape', 'widescreen', 'portrait', 'vertical'];

    private const MOBILE_VIDEO_POSITIONS = ['top', 'bottom'];

    private const DESKTOP_VIDEO_POSITIONS = ['left', 'right'];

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

    private const LANG_FIELDS = ['video_alt', 'subheading', 'heading', 'text', 'button_1_label', 'button_1_link', 'button_2_label', 'button_2_link'];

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
        $this->name = 'ks_videowithtext';
        $this->tab = 'front_office_features';
        $this->version = '0.1.0';
        $this->author = 'KondaSoft';
        $this->need_instance = 0;
        $this->bootstrap = true;

        Shop::addTableAssociation('ks_videowithtext', ['type' => 'shop']);

        parent::__construct();

        $this->displayName = $this->trans('KS Video with text', [], 'Modules.Ksvideowithtext.Admin');
        $this->description = $this->trans('Video and text blocks in a two-column layout, for the homepage and the product, category, and CMS pages of the KS Origin theme.', [], 'Modules.Ksvideowithtext.Admin');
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
            || !KsVideoWithTextBlock::installTables()
        ) {
            return false;
        }

        if (KsVideoWithTextBlock::countAll() === 0) {
            $this->seedDefaultBlock();
        }

        return true;
    }

    public function uninstall()
    {
        foreach (KsVideoWithTextBlock::getAllMedia() as $media) {
            KsVideoWithTextMedia::deleteVideo((string) ($media['video_file'] ?? ''));
            KsVideoWithTextMedia::deletePoster(KsVideoWithTextMedia::parsePoster((string) ($media['poster_image'] ?? '')));
        }

        KsVideoWithTextMedia::deleteDirectory();
        KsVideoWithTextBlock::dropTables();

        return parent::uninstall();
    }

    /**
     * Back office: the list of blocks (add, edit, enable, delete, drag to reorder) and the block
     * form. Each action redirects back with ksMessage, so reloading the page doesn't repeat it.
     */
    public function getContent()
    {
        $idBlock = (int) Tools::getValue('id_ks_videowithtext');

        if (Tools::getValue('updatePositions') && Tools::getValue('ajax')) {
            $this->updatePositions();
        }

        if (Tools::isSubmit('statusks_videowithtext') && $idBlock > 0) {
            $block = new KsVideoWithTextBlock($idBlock);

            if (Validate::isLoadedObject($block)) {
                $block->active = (int) !$block->active;
                $block->update();
                $this->_clearCache(self::TEMPLATE);
            }

            $this->redirectToConfigure(['ksMessage' => 'status']);
        }

        if (Tools::isSubmit('deleteks_videowithtext') && $idBlock > 0) {
            $this->deleteBlock($idBlock);
            $this->redirectToConfigure(['ksMessage' => 'deleted']);
        }

        if (Tools::getValue('deleteKsVideoWithTextVideo') && $idBlock > 0) {
            $block = new KsVideoWithTextBlock($idBlock);

            if (Validate::isLoadedObject($block)) {
                KsVideoWithTextMedia::deleteVideo((string) $block->video_file);
                $block->video_file = '';
                $block->update();
                $this->_clearCache(self::TEMPLATE);
            }

            $this->redirectToConfigure([
                'updateks_videowithtext' => 1,
                'id_ks_videowithtext' => $idBlock,
                'ksMessage' => 'video_deleted',
            ]);
        }

        if (Tools::getValue('deleteKsVideoWithTextPoster') && $idBlock > 0) {
            $block = new KsVideoWithTextBlock($idBlock);

            if (Validate::isLoadedObject($block)) {
                KsVideoWithTextMedia::deletePoster(KsVideoWithTextMedia::parsePoster((string) $block->poster_image));
                $block->poster_image = '';
                $block->update();
                $this->_clearCache(self::TEMPLATE);
            }

            $this->redirectToConfigure([
                'updateks_videowithtext' => 1,
                'id_ks_videowithtext' => $idBlock,
                'ksMessage' => 'poster_deleted',
            ]);
        }

        if (Tools::isSubmit('submitKsVideoWithTextBlock')) {
            $result = $this->saveBlock();

            if ($result['errors']) {
                return $this->displayError($result['errors']) . $this->renderForm($result['block']);
            }

            $this->redirectToConfigure(['ksMessage' => 'saved']);
        }

        $output = $this->getMessage();

        if (Tools::isSubmit('addks_videowithtext')) {
            return $output . $this->renderForm($this->createEmptyBlock());
        }

        if (Tools::isSubmit('updateks_videowithtext') && $idBlock > 0) {
            $block = new KsVideoWithTextBlock($idBlock);

            if (Validate::isLoadedObject($block)) {
                return $output . $this->renderForm($block);
            }
        }

        return $output . $this->renderList();
    }

    /**
     * Loads video-with-text.css on pages other than the homepage (config/theme.yml loads it there)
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
            $this->context->controller->registerStylesheet('theme-video-with-text', '/assets/css/video-with-text.css', ['media' => 'all', 'priority' => 63]);
        }
    }

    public function renderWidget($hookName, array $configuration)
    {
        $blocks = $this->getBlocksForHook((string) $hookName);

        if (!$blocks) {
            return '';
        }

        $cacheId = $this->getCacheId($this->name . '|' . implode('-', array_column($blocks, 'id_ks_videowithtext')));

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

        return $blocks ? ['ks_video_with_text_blocks' => $blocks] : [];
    }

    private function presentBlock(array $row): ?array
    {
        $source = in_array($row['video_source'], self::VIDEO_SOURCES, true) ? (string) $row['video_source'] : 'uploaded';
        $poster = KsVideoWithTextMedia::presentPoster(KsVideoWithTextMedia::parsePoster((string) ($row['poster_image'] ?? '')), $this->context->link);
        $autoplay = (bool) $row['autoplay'];
        $muted = $autoplay || (bool) $row['muted'];
        $loop = (bool) $row['loop'];
        $showControls = (bool) $row['show_controls'];

        $videoUrl = '';
        $videoMime = '';
        $embedUrl = '';
        $hasVideo = false;

        if ($source === 'uploaded') {
            $fileName = KsVideoWithTextMedia::parseVideo((string) ($row['video_file'] ?? ''));

            if ($fileName !== null) {
                $hasVideo = true;
                $videoUrl = KsVideoWithTextMedia::getVideoUrl($fileName, $this->context->link);
                $videoMime = KsVideoWithTextMedia::getVideoMime($fileName);
            }
        } else {
            $external = KsVideoWithTextMedia::parseExternalUrl((string) ($row['external_url'] ?? ''));

            if ($external !== null) {
                $hasVideo = true;
                // Deferred players autoplay once the shopper clicks the poster button.
                $deferExternal = $autoplay || $poster !== null || ($loop && !$showControls);
                $embedUrl = KsVideoWithTextMedia::buildEmbedUrl(
                    $external,
                    $deferExternal ? true : $autoplay,
                    $autoplay,
                    $loop,
                    $showControls
                );
            }
        }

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

        if (!$hasVideo && !$poster && $subheading === '' && $heading === '' && $text === '' && !$buttons) {
            return null;
        }

        $videoRatio = in_array($row['video_ratio'], self::VIDEO_RATIOS, true) ? (string) $row['video_ratio'] : 'adapt';
        $aspectMap = [
            'square' => '1 / 1',
            'landscape' => '4 / 3',
            'widescreen' => '16 / 9',
            'portrait' => '3 / 4',
            'vertical' => '9 / 16',
        ];
        $displayAspectRatio = $aspectMap[$videoRatio]
            ?? ($poster ? ($poster['width'] . ' / ' . $poster['height']) : '16 / 9');

        // Defer playback behind a poster button when a poster exists, autoplay is enabled (so JS
        // checks prefers-reduced-motion first), or loop is enabled without native controls.
        $deferVideo = $hasVideo && ($autoplay || $poster !== null || ($loop && !$showControls));
        $customColors = (bool) $row['custom_colors'];

        return [
            'id' => (int) $row['id_ks_videowithtext'],
            'source' => $source,
            'has_video' => $hasVideo,
            'video_url' => $videoUrl,
            'video_mime' => $videoMime,
            'embed_url' => $embedUrl,
            'poster' => $poster,
            'video_alt' => trim((string) ($row['video_alt'] ?? '')),
            'video_ratio' => $videoRatio,
            'display_aspect_ratio' => $displayAspectRatio,
            'defer_video' => $deferVideo,
            'autoplay' => $autoplay,
            'muted' => $muted,
            'loop' => $loop,
            'show_controls' => $showControls,
            'show_toggle' => $loop && !$showControls,
            'subheading' => $subheading,
            'heading' => $heading,
            'text' => $text,
            'buttons' => $buttons,
            'mobile_video_position' => in_array($row['mobile_video_position'], self::MOBILE_VIDEO_POSITIONS, true) ? $row['mobile_video_position'] : 'top',
            'mobile_text_alignment' => in_array($row['mobile_text_alignment'], self::TEXT_ALIGNMENTS, true) ? $row['mobile_text_alignment'] : 'left',
            'mobile_gap' => min(max(0, (int) $row['mobile_gap']), self::MAX_GAP) / 16,
            'desktop_video_position' => in_array($row['desktop_video_position'], self::DESKTOP_VIDEO_POSITIONS, true) ? $row['desktop_video_position'] : 'right',
            'desktop_text_alignment' => in_array($row['desktop_text_alignment'], self::TEXT_ALIGNMENTS, true) ? $row['desktop_text_alignment'] : 'right',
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
            $this->activeBlocks = KsVideoWithTextBlock::getActive(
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
                    || KsVideoWithTextBlock::matchesTarget((string) $row['target_ids'], $targetId);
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

    // The first block on install: sits below Image with text on the homepage, with video on the right.
    private function seedDefaultBlock(): void
    {
        $block = $this->createEmptyBlock();
        $block->title = 'Homepage video with text';
        $block->placement = 'home';
        $block->active = 1;
        $block->video_source = 'uploaded';
        $block->desktop_video_position = 'right';
        $block->desktop_text_alignment = 'right';
        $block->mobile_text_alignment = 'left';
        $block->padding_top = 30;
        $block->padding_bottom = 60;

        $videoFile = KsVideoWithTextMedia::saveVideo($this->getLocalPath() . self::DEFAULT_VIDEO, 'mp4', false);

        if ($videoFile !== null) {
            $block->video_file = $videoFile;
        }

        $poster = KsVideoWithTextMedia::createPoster($this->getLocalPath() . self::DEFAULT_POSTER, 'jpg');

        if ($poster) {
            $block->poster_image = (string) json_encode($poster);
        }

        $link = $this->context->link ?? new Link();

        foreach (Language::getIDs(false) as $idLang) {
            $idLang = (int) $idLang;
            $url = parse_url((string) $link->getPageLink('best-sales', null, $idLang));
            $path = !empty($url['path']) ? $url['path'] . (isset($url['query']) ? '?' . $url['query'] : '') : '';

            $block->video_alt[$idLang] = 'Product story video preview';
            $block->subheading[$idLang] = 'Pair video with content';
            $block->heading[$idLang] = 'Video with text';
            $block->text[$idLang] = '<p>Combine an uploaded or external video with supporting content and an optional action in a responsive two-column layout.</p>';
            $block->button_1_label[$idLang] = 'Learn more';
            $block->button_1_link[$idLang] = $path;
        }

        $block->add();
    }

    private function createEmptyBlock(): KsVideoWithTextBlock
    {
        $block = new KsVideoWithTextBlock();
        $block->title = '';
        $block->placement = 'home';
        $block->target_ids = '';
        $block->active = 1;
        $block->position = KsVideoWithTextBlock::getNextPosition();
        $block->video_source = 'uploaded';
        $block->video_file = '';
        $block->external_url = '';
        $block->poster_image = '';
        $block->video_ratio = 'adapt';
        $block->autoplay = 0;
        $block->muted = 0;
        $block->loop = 0;
        $block->show_controls = 1;
        $block->button_1_style = 'btn-accent-solid';
        $block->button_2_style = 'btn-text-outline';
        $block->mobile_video_position = 'top';
        $block->mobile_text_alignment = 'left';
        $block->mobile_gap = 24;
        $block->desktop_video_position = 'right';
        $block->desktop_text_alignment = 'right';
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
     * Validates and saves a new or existing block. Returns ['errors' => string[], 'block' => KsVideoWithTextBlock].
     */
    private function saveBlock(): array
    {
        $idBlock = (int) Tools::getValue('id_ks_videowithtext');
        $block = $idBlock > 0 ? new KsVideoWithTextBlock($idBlock) : null;

        if (!$block || !Validate::isLoadedObject($block)) {
            $block = $this->createEmptyBlock();
        }

        $errors = [];

        $title = trim((string) Tools::getValue('title'));

        if ($title === '' || !Validate::isGenericName($title) || mb_strlen($title) > 128) {
            $errors['title'] = $this->trans('Enter an internal block name (up to 128 characters).', [], 'Modules.Ksvideowithtext.Admin');
        }

        $placement = (string) Tools::getValue('placement');

        if (!in_array($placement, self::PLACEMENTS, true)) {
            $errors['placement'] = $this->trans('Choose a valid placement.', [], 'Modules.Ksvideowithtext.Admin');
        }

        $rawTargetIds = trim((string) Tools::getValue('target_ids'));
        $targetIds = KsVideoWithTextBlock::normalizeTargetIds($rawTargetIds);

        if ($rawTargetIds !== '') {
            if (!preg_match('/^\d+(\s*,\s*\d+)*$/', $rawTargetIds) || strlen($targetIds) > 255) {
                $errors['target_ids'] = $this->trans('Enter IDs as whole numbers separated by commas, such as 4, 12.', [], 'Modules.Ksvideowithtext.Admin');
            } elseif (!isset(self::TARGET_PAGES[$placement])) {
                $errors['target_ids'] = $this->trans('Only product, category, and CMS page placements can be limited to some IDs. Leave the IDs empty for the homepage and all pages.', [], 'Modules.Ksvideowithtext.Admin');
            }
        }

        $videoSource = (string) Tools::getValue('video_source');

        if (!in_array($videoSource, self::VIDEO_SOURCES, true)) {
            $errors['video_source'] = $this->trans('Choose a valid video source.', [], 'Modules.Ksvideowithtext.Admin');
        }

        $externalUrl = trim((string) Tools::getValue('external_url'));

        if ($externalUrl !== '') {
            if (mb_strlen($externalUrl) > 255 || KsVideoWithTextMedia::parseExternalUrl($externalUrl) === null) {
                $errors['external_url'] = $this->trans('Enter a valid YouTube or Vimeo URL.', [], 'Modules.Ksvideowithtext.Admin');
            }
        }

        $choices = [
            'video_ratio' => self::VIDEO_RATIOS,
            'button_1_style' => self::BUTTON_STYLES,
            'button_2_style' => self::BUTTON_STYLES,
            'mobile_video_position' => self::MOBILE_VIDEO_POSITIONS,
            'mobile_text_alignment' => self::TEXT_ALIGNMENTS,
            'desktop_video_position' => self::DESKTOP_VIDEO_POSITIONS,
            'desktop_text_alignment' => self::TEXT_ALIGNMENTS,
        ];

        foreach ($choices as $field => $options) {
            if (!in_array((string) Tools::getValue($field), $options, true)) {
                $errors['choice'] = $this->trans('Choose valid options from the lists.', [], 'Modules.Ksvideowithtext.Admin');
            }
        }

        foreach (['mobile_gap', 'desktop_gap'] as $field) {
            if (!$this->isNumberUpTo(trim((string) Tools::getValue($field)), self::MAX_GAP)) {
                $errors['gap'] = $this->trans('Enter the gap as a whole number of pixels from 0 to %max%.', ['%max%' => self::MAX_GAP], 'Modules.Ksvideowithtext.Admin');
            }
        }

        foreach (['padding_top', 'padding_bottom'] as $field) {
            if (!$this->isNumberUpTo(trim((string) Tools::getValue($field)), self::MAX_SPACING)) {
                $errors['spacing'] = $this->trans('Enter spacing as a whole number of pixels from 0 to %max%.', ['%max%' => self::MAX_SPACING], 'Modules.Ksvideowithtext.Admin');
            }
        }

        foreach (['background_color', 'text_color', 'accent_color'] as $field) {
            if (!$this->isHexColor(strtolower(trim((string) Tools::getValue($field))))) {
                $errors['color'] = $this->trans('Enter colors as hex codes, such as #ffffff.', [], 'Modules.Ksvideowithtext.Admin');
            }
        }

        $langValues = [];
        $langLabels = $this->getLangFieldLabels();

        foreach (self::LANG_FIELDS as $field) {
            $maxLength = (int) (KsVideoWithTextBlock::$definition['fields'][$field]['size'] ?? 0);

            foreach (Language::getIDs(false) as $idLang) {
                $value = trim((string) Tools::getValue($field . '_' . (int) $idLang));
                $langValues[$field][(int) $idLang] = $value;

                if ($maxLength && mb_strlen($value) > $maxLength) {
                    $errors[$field . '_length'] = $this->trans('%field% can be up to %max% characters.', ['%field%' => $langLabels[$field], '%max%' => $maxLength], 'Modules.Ksvideowithtext.Admin');
                }

                if (in_array($field, self::LINK_FIELDS, true)) {
                    if ($value !== '' && !$this->isAllowedLink($value)) {
                        $errors['link'] = $this->trans('Enter button links as full http(s) URLs or paths starting with /.', [], 'Modules.Ksvideowithtext.Admin');
                    }
                } elseif (!Validate::isCleanHtml($value)) {
                    $errors[$field . '_html'] = $this->trans('%field% can\'t contain scripts.', ['%field%' => $langLabels[$field]], 'Modules.Ksvideowithtext.Admin');
                }
            }
        }

        $videoUpload = null;

        if (!empty($_FILES['video_file']) && $_FILES['video_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadError = $this->validateVideoUpload($_FILES['video_file']);

            if ($uploadError !== '') {
                $errors['video_file'] = $uploadError;
            } else {
                $videoUpload = $_FILES['video_file'];
            }
        }

        $posterUpload = null;

        if (!empty($_FILES['poster_image']) && $_FILES['poster_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadError = $this->validateImageUpload($_FILES['poster_image']);

            if ($uploadError !== '') {
                $errors['poster_image'] = $uploadError;
            } else {
                $posterUpload = $_FILES['poster_image'];
            }
        }

        // Fills the block with submitted values so the form keeps them after an error.
        $block->title = $title;
        $block->placement = $placement;
        $block->target_ids = $targetIds;
        $block->active = (int) (bool) Tools::getValue('active');
        $block->video_source = $videoSource;
        $block->external_url = $externalUrl;
        $block->video_ratio = (string) Tools::getValue('video_ratio');
        $block->autoplay = (int) (bool) Tools::getValue('autoplay');
        $block->muted = (int) (bool) Tools::getValue('muted');
        $block->loop = (int) (bool) Tools::getValue('loop');
        $block->show_controls = (int) (bool) Tools::getValue('show_controls');
        $block->button_1_style = (string) Tools::getValue('button_1_style');
        $block->button_2_style = (string) Tools::getValue('button_2_style');
        $block->mobile_video_position = (string) Tools::getValue('mobile_video_position');
        $block->mobile_text_alignment = (string) Tools::getValue('mobile_text_alignment');
        $block->mobile_gap = (int) trim((string) Tools::getValue('mobile_gap'));
        $block->desktop_video_position = (string) Tools::getValue('desktop_video_position');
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

        $oldVideo = (string) $block->video_file;
        $newVideo = null;

        if ($videoUpload) {
            $ext = strtolower(pathinfo($videoUpload['name'], PATHINFO_EXTENSION));
            $newVideo = KsVideoWithTextMedia::saveVideo($videoUpload['tmp_name'], $ext, true);

            if ($newVideo === null) {
                return [
                    'errors' => [$this->trans('The video couldn\'t be saved. Try a smaller file.', [], 'Modules.Ksvideowithtext.Admin')],
                    'block' => $block,
                ];
            }

            $block->video_file = $newVideo;
        }

        $oldPoster = (string) $block->poster_image;
        $newPoster = null;

        if ($posterUpload) {
            $ext = strtolower(pathinfo($posterUpload['name'], PATHINFO_EXTENSION));
            $newPoster = KsVideoWithTextMedia::createPoster($posterUpload['tmp_name'], KsVideoWithTextMedia::IMAGE_TYPES[$ext]);

            if (!$newPoster) {
                KsVideoWithTextMedia::deleteVideo($newVideo);
                $block->video_file = $oldVideo;

                return [
                    'errors' => [$this->trans('The poster image couldn\'t be saved. Try a smaller image, or another format.', [], 'Modules.Ksvideowithtext.Admin')],
                    'block' => $block,
                ];
            }

            $block->poster_image = (string) json_encode($newPoster);
        }

        try {
            $saved = $block->id ? $block->update() : $block->add();
        } catch (PrestaShopException $exception) {
            $saved = false;
        }

        if (!$saved) {
            KsVideoWithTextMedia::deleteVideo($newVideo);
            KsVideoWithTextMedia::deletePoster($newPoster);
            $block->video_file = $oldVideo;
            $block->poster_image = $oldPoster;

            return [
                'errors' => [$this->trans('The block could not be saved.', [], 'Modules.Ksvideowithtext.Admin')],
                'block' => $block,
            ];
        }

        if ($newVideo !== null) {
            KsVideoWithTextMedia::deleteVideo($oldVideo);
        }

        if ($newPoster) {
            KsVideoWithTextMedia::deletePoster(KsVideoWithTextMedia::parsePoster($oldPoster));
        }

        $this->_clearCache(self::TEMPLATE);

        return ['errors' => [], 'block' => $block];
    }

    private function deleteBlock(int $idBlock): void
    {
        $block = new KsVideoWithTextBlock($idBlock);

        if (!Validate::isLoadedObject($block)) {
            return;
        }

        $videoFile = (string) $block->video_file;
        $poster = KsVideoWithTextMedia::parsePoster((string) $block->poster_image);
        $block->delete();

        if (!KsVideoWithTextBlock::existsInDatabase($idBlock, KsVideoWithTextBlock::$definition['table'])) {
            KsVideoWithTextMedia::deleteVideo($videoFile);
            KsVideoWithTextMedia::deletePoster($poster);
        }

        KsVideoWithTextBlock::cleanPositions();
        $this->_clearCache(self::TEMPLATE);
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

        $success = $ids && KsVideoWithTextBlock::updatePositions($ids);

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
            'saved' => $this->trans('Block saved.', [], 'Modules.Ksvideowithtext.Admin'),
            'deleted' => $this->trans('Block deleted.', [], 'Modules.Ksvideowithtext.Admin'),
            'status' => $this->trans('Block status updated.', [], 'Modules.Ksvideowithtext.Admin'),
            'video_deleted' => $this->trans('Video deleted.', [], 'Modules.Ksvideowithtext.Admin'),
            'poster_deleted' => $this->trans('Poster image deleted.', [], 'Modules.Ksvideowithtext.Admin'),
        ];
        $message = (string) Tools::getValue('ksMessage');

        return isset($messages[$message]) ? $this->displayConfirmation($messages[$message]) : '';
    }

    private function renderList(): string
    {
        $rows = KsVideoWithTextBlock::getListForShop(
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
            'id_ks_videowithtext' => [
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
                'title' => $this->trans('Heading', [], 'Modules.Ksvideowithtext.Admin'),
                'type' => 'text',
                'search' => false,
                'orderby' => false,
            ],
            'placement_label' => [
                'title' => $this->trans('Placement', [], 'Modules.Ksvideowithtext.Admin'),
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
        $helper->identifier = 'id_ks_videowithtext';
        $helper->actions = ['edit', 'delete'];
        $helper->show_toolbar = true;
        $helper->title = $this->trans('Video with text blocks', [], 'Modules.Ksvideowithtext.Admin');
        $helper->table = $this->name;
        $helper->table_id = 'module-' . $this->name;
        $helper->position_identifier = 'id_ks_videowithtext';
        $helper->position_group_identifier = 0;
        $helper->orderBy = 'position';
        $helper->orderWay = 'ASC';
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->listTotal = count($rows);
        $helper->toolbar_btn['new'] = [
            'href' => $helper->currentIndex . '&add' . $this->name . '&token=' . $helper->token,
            'desc' => $this->trans('Add new block', [], 'Modules.Ksvideowithtext.Admin'),
        ];

        return $helper->generateList($rows, $fieldsList);
    }

    private function renderForm(KsVideoWithTextBlock $block): string
    {
        $yesNo = [
            ['id' => 'active_on', 'value' => 1, 'label' => $this->trans('Yes', [], 'Admin.Global')],
            ['id' => 'active_off', 'value' => 0, 'label' => $this->trans('No', [], 'Admin.Global')],
        ];
        $placements = [];

        foreach ($this->getPlacementLabels() as $id => $name) {
            $placements[] = ['id' => $id, 'name' => $name];
        }

        $videoSources = [
            ['id' => 'uploaded', 'name' => $this->trans('Uploaded video (MP4 / WebM)', [], 'Modules.Ksvideowithtext.Admin')],
            ['id' => 'url', 'name' => $this->trans('YouTube or Vimeo URL', [], 'Modules.Ksvideowithtext.Admin')],
        ];
        $videoRatios = [
            ['id' => 'adapt', 'name' => $this->trans('Adapt to video', [], 'Modules.Ksvideowithtext.Admin')],
            ['id' => 'square', 'name' => $this->trans('Square (1:1)', [], 'Modules.Ksvideowithtext.Admin')],
            ['id' => 'landscape', 'name' => $this->trans('Landscape (4:3)', [], 'Modules.Ksvideowithtext.Admin')],
            ['id' => 'widescreen', 'name' => $this->trans('Widescreen (16:9)', [], 'Modules.Ksvideowithtext.Admin')],
            ['id' => 'portrait', 'name' => $this->trans('Portrait (3:4)', [], 'Modules.Ksvideowithtext.Admin')],
            ['id' => 'vertical', 'name' => $this->trans('Vertical (9:16)', [], 'Modules.Ksvideowithtext.Admin')],
        ];
        $mobileVideoPositions = [
            ['id' => 'top', 'name' => $this->trans('Top', [], 'Modules.Ksvideowithtext.Admin')],
            ['id' => 'bottom', 'name' => $this->trans('Bottom', [], 'Modules.Ksvideowithtext.Admin')],
        ];
        $desktopVideoPositions = [
            ['id' => 'left', 'name' => $this->trans('Left', [], 'Modules.Ksvideowithtext.Admin')],
            ['id' => 'right', 'name' => $this->trans('Right', [], 'Modules.Ksvideowithtext.Admin')],
        ];
        $textAlignments = [
            ['id' => 'left', 'name' => $this->trans('Left', [], 'Modules.Ksvideowithtext.Admin')],
            ['id' => 'center', 'name' => $this->trans('Center', [], 'Modules.Ksvideowithtext.Admin')],
            ['id' => 'right', 'name' => $this->trans('Right', [], 'Modules.Ksvideowithtext.Admin')],
        ];
        $buttonStyles = [
            ['id' => 'btn-accent-solid', 'name' => $this->trans('Accent, solid', [], 'Modules.Ksvideowithtext.Admin')],
            ['id' => 'btn-accent-outline', 'name' => $this->trans('Accent, outline', [], 'Modules.Ksvideowithtext.Admin')],
            ['id' => 'btn-text-solid', 'name' => $this->trans('Text color, solid', [], 'Modules.Ksvideowithtext.Admin')],
            ['id' => 'btn-text-outline', 'name' => $this->trans('Text color, outline', [], 'Modules.Ksvideowithtext.Admin')],
            ['id' => 'btn-surface', 'name' => $this->trans('Surface', [], 'Modules.Ksvideowithtext.Admin')],
        ];

        $labels = $this->getLangFieldLabels();
        $maxUploadMb = round($this->getMaxUploadSize() / 1048576, 1);
        $linkDescription = $this->trans('A full URL, or a path of this shop such as /content/4-about-us. Leave empty for the homepage.', [], 'Modules.Ksvideowithtext.Admin');
        $imageFormats = $this->trans('JPG, PNG, WebP, or AVIF, up to %size% MB.', ['%size%' => $maxUploadMb], 'Modules.Ksvideowithtext.Admin');
        $videoFormats = $this->trans('MP4 or WebM, up to %size% MB.', ['%size%' => $maxUploadMb], 'Modules.Ksvideowithtext.Admin');

        $buttonInputs = [];

        foreach (self::BUTTONS as $number) {
            $buttonInputs[] = [
                'type' => 'text',
                'label' => $labels['button_' . $number . '_label'],
                'name' => 'button_' . $number . '_label',
                'lang' => true,
                'desc' => $this->trans('Leave empty to hide the button in that language.', [], 'Modules.Ksvideowithtext.Admin'),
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
                'label' => $this->trans('Button %number% style', ['%number%' => $number], 'Modules.Ksvideowithtext.Admin'),
                'name' => 'button_' . $number . '_style',
                'options' => ['query' => $buttonStyles, 'id' => 'id', 'name' => 'name'],
            ];
        }

        $form = [
            [
                'form' => [
                    'legend' => [
                        'title' => $block->id
                            ? $this->trans('Edit block', [], 'Modules.Ksvideowithtext.Admin')
                            : $this->trans('New block', [], 'Modules.Ksvideowithtext.Admin'),
                        'icon' => 'icon-film',
                    ],
                    'input' => [
                        [
                            'type' => 'hidden',
                            'name' => 'id_ks_videowithtext',
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Internal name', [], 'Modules.Ksvideowithtext.Admin'),
                            'name' => 'title',
                            'required' => true,
                            'desc' => $this->trans('Shown only in the back office list, to tell blocks apart.', [], 'Modules.Ksvideowithtext.Admin'),
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Where to show', [], 'Modules.Ksvideowithtext.Admin'),
                            'name' => 'placement',
                            'options' => ['query' => $placements, 'id' => 'id', 'name' => 'name'],
                            'desc' => $this->trans('Top shows full width at the top of the page, above the breadcrumb; bottom, full width above the footer. Homepage blocks show together, where this module sits on the displayHome hook in Design > Positions. Drag blocks in the list to order blocks that share a placement.', [], 'Modules.Ksvideowithtext.Admin'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Limit to specific IDs', [], 'Modules.Ksvideowithtext.Admin'),
                            'name' => 'target_ids',
                            'desc' => $this->trans('Product, category, and CMS page placements only: comma-separated IDs of the products, categories, or CMS pages to show the block on. Leave empty to show it on all pages of that type.', [], 'Modules.Ksvideowithtext.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Enabled', [], 'Admin.Global'),
                            'name' => 'active',
                            'is_bool' => true,
                            'values' => $yesNo,
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Video source', [], 'Modules.Ksvideowithtext.Admin'),
                            'name' => 'video_source',
                            'options' => ['query' => $videoSources, 'id' => 'id', 'name' => 'name'],
                        ],
                        $this->getVideoInput(
                            $block,
                            $this->trans('Uploaded video', [], 'Modules.Ksvideowithtext.Admin'),
                            $videoFormats . ' ' . $this->trans('Used when Video source is set to Uploaded video.', [], 'Modules.Ksvideowithtext.Admin')
                        ),
                        [
                            'type' => 'text',
                            'label' => $this->trans('YouTube or Vimeo URL', [], 'Modules.Ksvideowithtext.Admin'),
                            'name' => 'external_url',
                            'desc' => $this->trans('Used when Video source is set to YouTube or Vimeo URL (for example, https://www.youtube.com/watch?v=...).', [], 'Modules.Ksvideowithtext.Admin'),
                        ],
                        $this->getPosterInput(
                            $block,
                            $this->trans('Poster / cover image', [], 'Modules.Ksvideowithtext.Admin'),
                            $imageFormats . ' ' . $this->trans('Shown before the video plays so pages stay fast. Recommended for both uploaded and YouTube/Vimeo videos.', [], 'Modules.Ksvideowithtext.Admin')
                        ),
                        [
                            'type' => 'text',
                            'label' => $labels['video_alt'],
                            'name' => 'video_alt',
                            'lang' => true,
                            'desc' => $this->trans('Describes the video for shoppers who use screen readers.', [], 'Modules.Ksvideowithtext.Admin'),
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Aspect ratio', [], 'Modules.Ksvideowithtext.Admin'),
                            'name' => 'video_ratio',
                            'options' => ['query' => $videoRatios, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Autoplay', [], 'Modules.Ksvideowithtext.Admin'),
                            'name' => 'autoplay',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Autoplay videos are always muted and pause when reduced motion is preferred.', [], 'Modules.Ksvideowithtext.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Muted', [], 'Modules.Ksvideowithtext.Admin'),
                            'name' => 'muted',
                            'is_bool' => true,
                            'values' => $yesNo,
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Loop', [], 'Modules.Ksvideowithtext.Admin'),
                            'name' => 'loop',
                            'is_bool' => true,
                            'values' => $yesNo,
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Show controls', [], 'Modules.Ksvideowithtext.Admin'),
                            'name' => 'show_controls',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('When off with Loop enabled, a pause/play button appears in the corner.', [], 'Modules.Ksvideowithtext.Admin'),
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
                            'label' => $this->trans('Mobile video position', [], 'Modules.Ksvideowithtext.Admin'),
                            'name' => 'mobile_video_position',
                            'options' => ['query' => $mobileVideoPositions, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Mobile text alignment', [], 'Modules.Ksvideowithtext.Admin'),
                            'name' => 'mobile_text_alignment',
                            'options' => ['query' => $textAlignments, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Mobile gap', [], 'Modules.Ksvideowithtext.Admin'),
                            'name' => 'mobile_gap',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('Space between the video and content on screens narrower than 1200 pixels (0 to %max% px).', ['%max%' => self::MAX_GAP], 'Modules.Ksvideowithtext.Admin'),
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Desktop video position', [], 'Modules.Ksvideowithtext.Admin'),
                            'name' => 'desktop_video_position',
                            'options' => ['query' => $desktopVideoPositions, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Desktop text alignment', [], 'Modules.Ksvideowithtext.Admin'),
                            'name' => 'desktop_text_alignment',
                            'options' => ['query' => $textAlignments, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Desktop gap', [], 'Modules.Ksvideowithtext.Admin'),
                            'name' => 'desktop_gap',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('Space between the video and content from 1200 pixels wide (0 to %max% px).', ['%max%' => self::MAX_GAP], 'Modules.Ksvideowithtext.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Surface background', [], 'Modules.Ksvideowithtext.Admin'),
                            'name' => 'surface_background',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Shows the section on the theme\'s surface color instead of the page background. Custom colors replace it.', [], 'Modules.Ksvideowithtext.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Use custom colors', [], 'Modules.Ksvideowithtext.Admin'),
                            'name' => 'custom_colors',
                            'is_bool' => true,
                            'values' => $yesNo,
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Background color', [], 'Modules.Ksvideowithtext.Admin'),
                            'name' => 'background_color',
                            'desc' => $this->trans('Custom colors only.', [], 'Modules.Ksvideowithtext.Admin'),
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Text color', [], 'Modules.Ksvideowithtext.Admin'),
                            'name' => 'text_color',
                            'desc' => $this->trans('Custom colors only.', [], 'Modules.Ksvideowithtext.Admin'),
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Accent color', [], 'Modules.Ksvideowithtext.Admin'),
                            'name' => 'accent_color',
                            'desc' => $this->trans('Subheading, links, and accent buttons. Custom colors only.', [], 'Modules.Ksvideowithtext.Admin'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Top spacing', [], 'Modules.Ksvideowithtext.Admin'),
                            'name' => 'padding_top',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Bottom spacing', [], 'Modules.Ksvideowithtext.Admin'),
                            'name' => 'padding_bottom',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('From 0 to %max% pixels. Phones show three quarters of it.', ['%max%' => self::MAX_SPACING], 'Modules.Ksvideowithtext.Admin'),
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
        $helper->identifier = 'id_ks_videowithtext';
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->submit_action = 'submitKsVideoWithTextBlock';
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

    private function getFormValues(KsVideoWithTextBlock $block): array
    {
        $values = [
            'id_ks_videowithtext' => (int) $block->id,
            'title' => (string) $block->title,
            'placement' => (string) $block->placement,
            'target_ids' => (string) $block->target_ids,
            'active' => (int) (bool) $block->active,
            'video_source' => (string) $block->video_source,
            'external_url' => (string) $block->external_url,
            'video_ratio' => (string) $block->video_ratio,
            'autoplay' => (int) (bool) $block->autoplay,
            'muted' => (int) (bool) $block->muted,
            'loop' => (int) (bool) $block->loop,
            'show_controls' => (int) (bool) $block->show_controls,
            'button_1_style' => (string) $block->button_1_style,
            'button_2_style' => (string) $block->button_2_style,
            'mobile_video_position' => (string) $block->mobile_video_position,
            'mobile_text_alignment' => (string) $block->mobile_text_alignment,
            'mobile_gap' => (int) $block->mobile_gap,
            'desktop_video_position' => (string) $block->desktop_video_position,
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
            'home' => $this->trans('Homepage', [], 'Modules.Ksvideowithtext.Admin'),
            'product_top' => $this->trans('Product pages — top', [], 'Modules.Ksvideowithtext.Admin'),
            'product_bottom' => $this->trans('Product pages — bottom', [], 'Modules.Ksvideowithtext.Admin'),
            'category_top' => $this->trans('Category pages — top', [], 'Modules.Ksvideowithtext.Admin'),
            'category_bottom' => $this->trans('Category pages — bottom', [], 'Modules.Ksvideowithtext.Admin'),
            'cms_top' => $this->trans('CMS pages — top', [], 'Modules.Ksvideowithtext.Admin'),
            'cms_bottom' => $this->trans('CMS pages — bottom', [], 'Modules.Ksvideowithtext.Admin'),
            'all_bottom' => $this->trans('All pages — bottom', [], 'Modules.Ksvideowithtext.Admin'),
        ];
    }

    private function getLangFieldLabels(): array
    {
        return [
            'video_alt' => $this->trans('Video description', [], 'Modules.Ksvideowithtext.Admin'),
            'subheading' => $this->trans('Subheading', [], 'Modules.Ksvideowithtext.Admin'),
            'heading' => $this->trans('Heading', [], 'Modules.Ksvideowithtext.Admin'),
            'text' => $this->trans('Text', [], 'Modules.Ksvideowithtext.Admin'),
            'button_1_label' => $this->trans('Button %number% label', ['%number%' => 1], 'Modules.Ksvideowithtext.Admin'),
            'button_1_link' => $this->trans('Button %number% link', ['%number%' => 1], 'Modules.Ksvideowithtext.Admin'),
            'button_2_label' => $this->trans('Button %number% label', ['%number%' => 2], 'Modules.Ksvideowithtext.Admin'),
            'button_2_link' => $this->trans('Button %number% link', ['%number%' => 2], 'Modules.Ksvideowithtext.Admin'),
        ];
    }

    private function getVideoInput(KsVideoWithTextBlock $block, string $label, string $description): array
    {
        $input = [
            'type' => 'file',
            'label' => $label,
            'name' => 'video_file',
            'desc' => $description,
        ];
        $videoFile = KsVideoWithTextMedia::parseVideo((string) $block->video_file);

        if ($videoFile !== null) {
            $url = htmlspecialchars(KsVideoWithTextMedia::getVideoUrl($videoFile, $this->context->link), ENT_QUOTES, 'UTF-8');
            $input['image'] = '<video src="' . $url . '" controls muted preload="metadata" style="max-width: 320px; height: auto; display: block;"></video>';
            $input['size'] = KsVideoWithTextMedia::getVideoFileSize($videoFile);

            if ($block->id) {
                $input['delete_url'] = $this->getConfigureUrl()
                    . '&id_ks_videowithtext=' . (int) $block->id . '&deleteKsVideoWithTextVideo=1';
            }
        }

        return $input;
    }

    private function getPosterInput(KsVideoWithTextBlock $block, string $label, string $description): array
    {
        $input = [
            'type' => 'file',
            'label' => $label,
            'name' => 'poster_image',
            'desc' => $description,
        ];
        $poster = KsVideoWithTextMedia::parsePoster((string) $block->poster_image);

        if ($poster) {
            $input['image'] = '<img src="' . htmlspecialchars(KsVideoWithTextMedia::getPosterUrl($poster, $poster['widths'][0], $this->context->link), ENT_QUOTES, 'UTF-8') . '" alt="" style="max-width: 320px; height: auto;">';
            $input['size'] = KsVideoWithTextMedia::getPosterFileSize($poster);

            if ($block->id) {
                $input['delete_url'] = $this->getConfigureUrl()
                    . '&id_ks_videowithtext=' . (int) $block->id . '&deleteKsVideoWithTextPoster=1';
            }
        }

        return $input;
    }

    private function validateVideoUpload(array $file): string
    {
        $maxSize = $this->getMaxUploadSize();
        $tooLarge = $this->trans('The video is larger than %size% MB.', ['%size%' => round($maxSize / 1048576, 1)], 'Modules.Ksvideowithtext.Admin');

        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > $maxSize) {
            return $tooLarge;
        }

        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return $this->trans('The video couldn\'t be uploaded. Try again.', [], 'Modules.Ksvideowithtext.Admin');
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!isset(KsVideoWithTextMedia::VIDEO_TYPES[$extension])) {
            return $this->trans('Upload an MP4 or WebM video.', [], 'Modules.Ksvideowithtext.Admin');
        }

        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? (string) finfo_file($finfo, $file['tmp_name']) : '';

            if ($finfo) {
                finfo_close($finfo);
            }

            if (!in_array($mime, array_values(KsVideoWithTextMedia::VIDEO_TYPES), true)) {
                return $this->trans('Upload an MP4 or WebM video.', [], 'Modules.Ksvideowithtext.Admin');
            }
        }

        return '';
    }

    private function validateImageUpload(array $file): string
    {
        $maxSize = $this->getMaxUploadSize();
        $tooLarge = $this->trans('The poster image is larger than %size% MB.', ['%size%' => round($maxSize / 1048576, 1)], 'Modules.Ksvideowithtext.Admin');

        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > $maxSize) {
            return $tooLarge;
        }

        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return $this->trans('The poster image couldn\'t be uploaded. Try again.', [], 'Modules.Ksvideowithtext.Admin');
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!isset(KsVideoWithTextMedia::IMAGE_TYPES[$extension]) || ImageManager::validateUpload($file, 0, array_keys(KsVideoWithTextMedia::IMAGE_TYPES))) {
            return $this->trans('Upload a JPG, PNG, WebP, or AVIF image.', [], 'Modules.Ksvideowithtext.Admin');
        }

        return '';
    }

    private function getMaxUploadSize(): int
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
