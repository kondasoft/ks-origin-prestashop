<?php
/**
 * KS Hero: a full-width image with an overlay and, over it, a subheading, a heading, text, and up
 * to two buttons. Its settings (Modules > KS Hero > Configure) set the image (and an optional one
 * for phones), the content, links, and image description per language, the button styles, the
 * colors and overlay, the content position, text alignment, and height on mobile and desktop, and
 * the spacing above and below.
 *
 * PrestaShop doesn't resize module images, so the module saves each uploaded image in several
 * widths (IMAGE_WIDTHS, up to the image's own) in img/ks_hero/, for the browser to choose from.
 * On install, the hero gets views/img/hero.jpg the same way.
 *
 * It shows in the displayHome hook (the KS Origin theme hooks it there when enabled, see the
 * theme's config/theme.yml). The theme styles its markup (views/templates/hook/hero.tpl) in
 * assets/css/hero.css and can replace it with modules/ks_hero/views/templates/hook/hero.tpl.
 * config/theme.yml loads hero.css on the homepage; when a merchant places the module on another
 * hook, the module loads it on every page (actionFrontControllerSetMedia).
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

use PrestaShop\PrestaShop\Core\Domain\ImageSettings\ValueObject\ImageFitment;
use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

class Ks_Hero extends Module implements WidgetInterface
{
    private const TEMPLATE = 'module:ks_hero/views/templates/hook/hero.tpl';

    // The hero's image on install.
    private const DEFAULT_IMAGE = 'views/img/hero.jpg';

    // The images' settings. Each holds the image's data as JSON (see createImage()), or is empty.
    private const IMAGE_KEYS = [
        'desktop' => 'KS_HERO_DESKTOP_IMAGE',
        'mobile' => 'KS_HERO_MOBILE_IMAGE',
    ];

    // The widths each image is saved in, up to its own width.
    private const IMAGE_WIDTHS = [640, 960, 1280, 1600, 1920, 2400, 3200, 3840];

    // Accepted file extensions, and the format each is saved in.
    private const IMAGE_TYPES = ['jpg' => 'jpg', 'jpeg' => 'jpg', 'png' => 'png', 'webp' => 'webp', 'avif' => 'avif'];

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

    private const BUTTONS = [1, 2];

    private const MAX_SPACING = 160;

    /**
     * Configuration keys and defaults. The keys in MULTILANG_KEYS have one value per language; the
     * desktop image's and the button links' defaults are set on install (see getDefaultValue()).
     */
    private const DEFAULTS = [
        'KS_HERO_DESKTOP_IMAGE' => '',
        'KS_HERO_MOBILE_IMAGE' => '',
        'KS_HERO_IMAGE_ALT' => '',
        'KS_HERO_SUBHEADING' => 'New collection',
        'KS_HERO_HEADING' => 'A hero built around your story',
        'KS_HERO_TEXT' => '<p>Introduce a collection, campaign, or key message with immersive full-width media.</p>',
        'KS_HERO_BUTTON_1_LABEL' => 'Latest arrivals',
        'KS_HERO_BUTTON_1_LINK' => '',
        'KS_HERO_BUTTON_1_STYLE' => 'btn-accent-solid',
        'KS_HERO_BUTTON_2_LABEL' => 'Best selling',
        'KS_HERO_BUTTON_2_LINK' => '',
        'KS_HERO_BUTTON_2_STYLE' => 'btn-text-solid',
        'KS_HERO_BACKGROUND_COLOR' => '#0a0a0a',
        'KS_HERO_TEXT_COLOR' => '#ffffff',
        'KS_HERO_ACCENT_COLOR' => '#66a5cb',
        'KS_HERO_OVERLAY_COLOR' => '#000000',
        'KS_HERO_OVERLAY_OPACITY' => 30,
        'KS_HERO_MOBILE_CONTENT_POSITION' => 'center',
        'KS_HERO_MOBILE_TEXT_ALIGNMENT' => 'center',
        'KS_HERO_MOBILE_HEIGHT' => 'medium',
        'KS_HERO_DESKTOP_CONTENT_POSITION' => 'center',
        'KS_HERO_DESKTOP_TEXT_ALIGNMENT' => 'center',
        'KS_HERO_DESKTOP_HEIGHT' => 'medium',
        'KS_HERO_PADDING_TOP' => 0,
        'KS_HERO_PADDING_BOTTOM' => 0,
    ];

    private const MULTILANG_KEYS = [
        'KS_HERO_IMAGE_ALT',
        'KS_HERO_SUBHEADING',
        'KS_HERO_HEADING',
        'KS_HERO_TEXT',
        'KS_HERO_BUTTON_1_LABEL',
        'KS_HERO_BUTTON_1_LINK',
        'KS_HERO_BUTTON_2_LABEL',
        'KS_HERO_BUTTON_2_LINK',
    ];

    // Pages the button links point to by default.
    private const DEFAULT_LINK_PAGES = [
        'KS_HERO_BUTTON_1_LINK' => 'new-products',
        'KS_HERO_BUTTON_2_LINK' => 'best-sales',
    ];

    public function __construct()
    {
        $this->name = 'ks_hero';
        $this->tab = 'front_office_features';
        $this->version = '0.1.0';
        $this->author = 'KondaSoft';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->trans('KS Hero', [], 'Modules.Kshero.Admin');
        $this->description = $this->trans('A full-width image with a heading, text, and buttons, for the KS Origin theme\'s homepage.', [], 'Modules.Kshero.Admin');
        $this->ps_versions_compliancy = ['min' => '9.2.0', 'max' => _PS_VERSION_];
    }

    public function isUsingNewTranslationSystem()
    {
        return true;
    }

    public function install()
    {
        if (!parent::install() || !$this->registerHook(['displayHome', 'actionFrontControllerSetMedia'])) {
            return false;
        }

        // Keeps settings the shop already has. hasKey() sees a value per language only when
        // given a language.
        $idLangDefault = (int) Configuration::get('PS_LANG_DEFAULT');

        foreach (array_keys(self::DEFAULTS) as $key) {
            $multilang = in_array($key, self::MULTILANG_KEYS, true);

            if (Configuration::hasKey($key, $multilang ? $idLangDefault : null)) {
                continue;
            }

            if ($multilang) {
                $value = [];

                foreach (Language::getIDs(false) as $idLang) {
                    $value[$idLang] = $this->getDefaultValue($key, (int) $idLang);
                }
            } else {
                $value = $this->getDefaultValue($key, null);
            }

            Configuration::updateValue($key, $value, $key === 'KS_HERO_TEXT');
        }

        return true;
    }

    public function uninstall()
    {
        foreach (self::IMAGE_KEYS as $key) {
            $this->deleteImage($this->getImage($key));
        }

        $directory = $this->getImageDirectory();
        @unlink($directory . 'index.php');
        @rmdir($directory);

        foreach (array_keys(self::DEFAULTS) as $key) {
            Configuration::deleteByName($key);
        }

        return parent::uninstall();
    }

    /**
     * Back office settings page. Its image fields link to it with deleteKsHeroImage=desktop or
     * mobile to delete that image.
     */
    public function getContent()
    {
        $output = '';
        $deleteImage = (string) Tools::getValue('deleteKsHeroImage');

        if (isset(self::IMAGE_KEYS[$deleteImage])) {
            $this->deleteImage($this->getImage(self::IMAGE_KEYS[$deleteImage]));
            Configuration::updateValue(self::IMAGE_KEYS[$deleteImage], '');
            $this->_clearCache(self::TEMPLATE);
            $output = $this->displayConfirmation($this->trans('Image deleted.', [], 'Modules.Kshero.Admin'));
        }

        if (Tools::isSubmit('submitKsHero')) {
            $errors = $this->saveSettings();
            $output = $errors
                ? $this->displayError($errors)
                : $this->displayConfirmation($this->trans('Settings updated.', [], 'Admin.Notifications.Success'));
        }

        return $output . $this->renderForm();
    }

    /**
     * Loads hero.css on every page while the module is placed on a display hook other than
     * displayHome (config/theme.yml loads it on the homepage). Same id and priority as theme.yml,
     * which the stylesheet allowlist (templates/_partials/stylesheets.tpl) lets through.
     */
    public function hookActionFrontControllerSetMedia()
    {
        if (!$this->context->controller instanceof FrontController || !$this->isPlacedOutsideHome()) {
            return;
        }

        $this->context->controller->registerStylesheet('theme-hero', '/assets/css/hero.css', ['media' => 'all', 'priority' => 60]);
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

    public function renderWidget($hookName, array $configuration)
    {
        $cacheId = $this->getCacheId('ks_hero');

        if (!$this->isCached(self::TEMPLATE, $cacheId)) {
            $this->smarty->assign($this->getWidgetVariables($hookName, $configuration));
        }

        return $this->fetch(self::TEMPLATE, $cacheId);
    }

    /**
     * hero for the current language: desktop_image and mobile_image (src, srcset, width, height;
     * each uses the other when not set, both null without images), image_alt, subheading, heading,
     * text (HTML), buttons (label, link, style; only those with a label), colors (space-separated
     * RGB, as the theme's CSS uses them), overlay_opacity (0 to 1), the layout choices, and
     * spacing (em).
     */
    public function getWidgetVariables($hookName, array $configuration)
    {
        $idLang = (int) $this->context->language->id;
        $buttons = [];

        foreach (self::BUTTONS as $number) {
            $label = trim((string) Configuration::get('KS_HERO_BUTTON_' . $number . '_LABEL', $idLang));

            if ($label === '') {
                continue;
            }

            $link = (string) Configuration::get('KS_HERO_BUTTON_' . $number . '_LINK', $idLang);

            $buttons[] = [
                'label' => $label,
                'link' => $link !== '' ? $link : $this->context->link->getPageLink('index'),
                'style' => $this->getChoice('KS_HERO_BUTTON_' . $number . '_STYLE', self::BUTTON_STYLES),
            ];
        }

        $desktopImage = $this->getImage('KS_HERO_DESKTOP_IMAGE');
        $mobileImage = $this->getImage('KS_HERO_MOBILE_IMAGE');

        return [
            'hero' => [
                'desktop_image' => $this->getImageVariables($desktopImage ?? $mobileImage),
                'mobile_image' => $this->getImageVariables($mobileImage ?? $desktopImage),
                'image_alt' => trim((string) Configuration::get('KS_HERO_IMAGE_ALT', $idLang)),
                'subheading' => trim((string) Configuration::get('KS_HERO_SUBHEADING', $idLang)),
                'heading' => trim((string) Configuration::get('KS_HERO_HEADING', $idLang)),
                'text' => trim((string) Configuration::get('KS_HERO_TEXT', $idLang)),
                'buttons' => $buttons,
                'background_color' => $this->hexToRgb($this->getColor('KS_HERO_BACKGROUND_COLOR')),
                'text_color' => $this->hexToRgb($this->getColor('KS_HERO_TEXT_COLOR')),
                'accent_color' => $this->hexToRgb($this->getColor('KS_HERO_ACCENT_COLOR')),
                'overlay_color' => $this->hexToRgb($this->getColor('KS_HERO_OVERLAY_COLOR')),
                'overlay_opacity' => $this->getNumber('KS_HERO_OVERLAY_OPACITY', 100) / 100,
                'mobile_content_position' => $this->getChoice('KS_HERO_MOBILE_CONTENT_POSITION', self::MOBILE_CONTENT_POSITIONS),
                'mobile_text_alignment' => $this->getChoice('KS_HERO_MOBILE_TEXT_ALIGNMENT', self::TEXT_ALIGNMENTS),
                'mobile_height' => $this->getChoice('KS_HERO_MOBILE_HEIGHT', self::HEIGHTS),
                'desktop_content_position' => $this->getChoice('KS_HERO_DESKTOP_CONTENT_POSITION', self::DESKTOP_CONTENT_POSITIONS),
                'desktop_text_alignment' => $this->getChoice('KS_HERO_DESKTOP_TEXT_ALIGNMENT', self::TEXT_ALIGNMENTS),
                'desktop_height' => $this->getChoice('KS_HERO_DESKTOP_HEIGHT', self::HEIGHTS),
                // In em, at 16px per em.
                'padding_top' => $this->getNumber('KS_HERO_PADDING_TOP', self::MAX_SPACING) / 16,
                'padding_bottom' => $this->getNumber('KS_HERO_PADDING_BOTTOM', self::MAX_SPACING) / 16,
            ],
        ];
    }

    /**
     * Validates and saves the submitted form. Returns the error messages; nothing is saved when
     * there is one.
     */
    private function saveSettings(): array
    {
        $errors = [];
        $values = [];

        foreach (self::MULTILANG_KEYS as $key) {
            foreach (Language::getIDs(false) as $idLang) {
                $values[$key][$idLang] = trim((string) Tools::getValue($key . '_' . $idLang));
            }
        }

        foreach ($values['KS_HERO_TEXT'] as $text) {
            if (!Validate::isCleanHtml($text)) {
                $errors['text'] = $this->trans('The text can\'t contain scripts.', [], 'Modules.Kshero.Admin');
            }
        }

        foreach (self::BUTTONS as $number) {
            foreach ($values['KS_HERO_BUTTON_' . $number . '_LINK'] as $link) {
                if ($link !== '' && !$this->isAllowedLink($link)) {
                    $errors['link'] = $this->trans('Button links must start with https://, http://, or / (a page of this shop).', [], 'Modules.Kshero.Admin');
                }
            }
        }

        $choices = [
            'KS_HERO_BUTTON_1_STYLE' => self::BUTTON_STYLES,
            'KS_HERO_BUTTON_2_STYLE' => self::BUTTON_STYLES,
            'KS_HERO_MOBILE_CONTENT_POSITION' => self::MOBILE_CONTENT_POSITIONS,
            'KS_HERO_MOBILE_TEXT_ALIGNMENT' => self::TEXT_ALIGNMENTS,
            'KS_HERO_MOBILE_HEIGHT' => self::HEIGHTS,
            'KS_HERO_DESKTOP_CONTENT_POSITION' => self::DESKTOP_CONTENT_POSITIONS,
            'KS_HERO_DESKTOP_TEXT_ALIGNMENT' => self::TEXT_ALIGNMENTS,
            'KS_HERO_DESKTOP_HEIGHT' => self::HEIGHTS,
        ];

        foreach ($choices as $key => $options) {
            $values[$key] = (string) Tools::getValue($key);

            if (!in_array($values[$key], $options, true)) {
                $errors['choice'] = $this->trans('Choose the button styles and layout from the lists.', [], 'Modules.Kshero.Admin');
            }
        }

        foreach (['KS_HERO_BACKGROUND_COLOR', 'KS_HERO_TEXT_COLOR', 'KS_HERO_ACCENT_COLOR', 'KS_HERO_OVERLAY_COLOR'] as $key) {
            $values[$key] = strtolower(trim((string) Tools::getValue($key)));

            if (!$this->isHexColor($values[$key])) {
                $errors['color'] = $this->trans('Enter colors as hex codes, such as #0a0a0a.', [], 'Modules.Kshero.Admin');
            }
        }

        $values['KS_HERO_OVERLAY_OPACITY'] = trim((string) Tools::getValue('KS_HERO_OVERLAY_OPACITY'));

        if (!$this->isNumberUpTo($values['KS_HERO_OVERLAY_OPACITY'], 100)) {
            $errors[] = $this->trans('Enter the overlay opacity as a whole number from 0 to 100.', [], 'Modules.Kshero.Admin');
        }

        foreach (['KS_HERO_PADDING_TOP', 'KS_HERO_PADDING_BOTTOM'] as $key) {
            $values[$key] = trim((string) Tools::getValue($key));

            if (!$this->isNumberUpTo($values[$key], self::MAX_SPACING)) {
                $errors['spacing'] = $this->trans('Enter the spacing as a whole number of pixels from 0 to %max%.', ['%max%' => self::MAX_SPACING], 'Modules.Kshero.Admin');
            }
        }

        $uploads = [];

        foreach (self::IMAGE_KEYS as $key) {
            $file = $_FILES[$key] ?? null;

            if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $error = $this->validateImageUpload($file);

            if ($error !== '') {
                $errors[$key] = $error;
            } else {
                $uploads[$key] = $file;
            }
        }

        if ($errors) {
            return array_values($errors);
        }

        // Resizes the uploads; when one fails, deletes the new files and saves nothing.
        $newImages = [];

        foreach ($uploads as $key => $file) {
            $slot = array_search($key, self::IMAGE_KEYS, true);
            $type = self::IMAGE_TYPES[strtolower(pathinfo($file['name'], PATHINFO_EXTENSION))];
            $temporaryFile = tempnam(_PS_TMP_IMG_DIR_, 'ks_hero');
            $image = $temporaryFile && move_uploaded_file($file['tmp_name'], $temporaryFile)
                ? $this->createImage($slot, $temporaryFile, $type)
                : null;

            if ($temporaryFile) {
                @unlink($temporaryFile);
            }

            if (!$image) {
                foreach ($newImages as $newImage) {
                    $this->deleteImage($newImage);
                }

                return [$this->trans('The image couldn\'t be saved. Try a smaller image, or another format.', [], 'Modules.Kshero.Admin')];
            }

            $newImages[$key] = $image;
        }

        foreach ($newImages as $key => $image) {
            $this->deleteImage($this->getImage($key));
            $values[$key] = json_encode($image);
        }

        foreach ($values as $key => $value) {
            Configuration::updateValue($key, $value, $key === 'KS_HERO_TEXT');
        }

        $this->_clearCache(self::TEMPLATE);

        return [];
    }

    private function renderForm(): string
    {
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

        $submit = ['title' => $this->trans('Save', [], 'Admin.Actions')];
        $linkDescription = $this->trans('A full URL, or a path of this shop such as /content/4-about-us. Leave empty for the homepage.', [], 'Modules.Kshero.Admin');

        $buttonInputs = [];

        foreach (self::BUTTONS as $number) {
            $buttonInputs[] = [
                'type' => 'text',
                'label' => $this->trans('Button %number% label', ['%number%' => $number], 'Modules.Kshero.Admin'),
                'name' => 'KS_HERO_BUTTON_' . $number . '_LABEL',
                'lang' => true,
                'desc' => $this->trans('Leave empty to hide the button in that language.', [], 'Modules.Kshero.Admin'),
            ];
            $buttonInputs[] = [
                'type' => 'text',
                'label' => $this->trans('Button %number% link', ['%number%' => $number], 'Modules.Kshero.Admin'),
                'name' => 'KS_HERO_BUTTON_' . $number . '_LINK',
                'lang' => true,
                'desc' => $linkDescription,
            ];
            $buttonInputs[] = [
                'type' => 'select',
                'label' => $this->trans('Button %number% style', ['%number%' => $number], 'Modules.Kshero.Admin'),
                'name' => 'KS_HERO_BUTTON_' . $number . '_STYLE',
                'options' => ['query' => $buttonStyles, 'id' => 'id', 'name' => 'name'],
            ];
        }

        $imageFormats = $this->trans('JPG, PNG, WebP, or AVIF, up to %size% MB.', ['%size%' => round($this->getMaxImageSize() / 1048576, 1)], 'Modules.Kshero.Admin');

        $forms = [
            [
                'form' => [
                    'legend' => [
                        'title' => $this->trans('Image', [], 'Modules.Kshero.Admin'),
                        'icon' => 'icon-picture',
                    ],
                    'description' => $this->trans('The image covers the hero and is cropped to fit its height. It is saved in widths from 640 to 3840 pixels, so phones load a smaller file.', [], 'Modules.Kshero.Admin'),
                    'input' => [
                        $this->getImageInput(
                            'desktop',
                            $this->trans('Image', [], 'Modules.Kshero.Admin'),
                            $imageFormats . ' ' . $this->trans('At least 1920 pixels wide looks sharp on large screens. Without an image, the hero shows its background color.', [], 'Modules.Kshero.Admin')
                        ),
                        $this->getImageInput(
                            'mobile',
                            $this->trans('Mobile image', [], 'Modules.Kshero.Admin'),
                            $imageFormats . ' ' . $this->trans('Optional, for screens narrower than 600 pixels, such as a portrait crop. Without it, they show the image above.', [], 'Modules.Kshero.Admin')
                        ),
                        [
                            'type' => 'text',
                            'label' => $this->trans('Image description', [], 'Modules.Kshero.Admin'),
                            'name' => 'KS_HERO_IMAGE_ALT',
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
                    'description' => $this->trans('A full-width image on the homepage, with this content over it. Leave a field empty to hide it.', [], 'Modules.Kshero.Admin'),
                    'input' => [
                        [
                            'type' => 'text',
                            'label' => $this->trans('Subheading', [], 'Modules.Kshero.Admin'),
                            'name' => 'KS_HERO_SUBHEADING',
                            'lang' => true,
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Heading', [], 'Modules.Kshero.Admin'),
                            'name' => 'KS_HERO_HEADING',
                            'lang' => true,
                            'desc' => $this->trans('The page\'s main heading (h1).', [], 'Modules.Kshero.Admin'),
                        ],
                        [
                            'type' => 'textarea',
                            'label' => $this->trans('Text', [], 'Modules.Kshero.Admin'),
                            'name' => 'KS_HERO_TEXT',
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
                            'name' => 'KS_HERO_BACKGROUND_COLOR',
                            'desc' => $this->trans('Shows while the image loads.', [], 'Modules.Kshero.Admin'),
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Text color', [], 'Modules.Kshero.Admin'),
                            'name' => 'KS_HERO_TEXT_COLOR',
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Accent color', [], 'Modules.Kshero.Admin'),
                            'name' => 'KS_HERO_ACCENT_COLOR',
                            'desc' => $this->trans('The subheading, links, and accent buttons.', [], 'Modules.Kshero.Admin'),
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Overlay color', [], 'Modules.Kshero.Admin'),
                            'name' => 'KS_HERO_OVERLAY_COLOR',
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Overlay opacity', [], 'Modules.Kshero.Admin'),
                            'name' => 'KS_HERO_OVERLAY_OPACITY',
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
                            'name' => 'KS_HERO_MOBILE_CONTENT_POSITION',
                            'options' => ['query' => $mobileContentPositions, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Text alignment on mobile', [], 'Modules.Kshero.Admin'),
                            'name' => 'KS_HERO_MOBILE_TEXT_ALIGNMENT',
                            'options' => ['query' => $textAlignments, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Height on mobile', [], 'Modules.Kshero.Admin'),
                            'name' => 'KS_HERO_MOBILE_HEIGHT',
                            'options' => ['query' => $heights, 'id' => 'id', 'name' => 'name'],
                            'desc' => $this->trans('Small, medium, and large are at least 400, 600, and 800 pixels high.', [], 'Modules.Kshero.Admin'),
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Content position on desktop', [], 'Modules.Kshero.Admin'),
                            'name' => 'KS_HERO_DESKTOP_CONTENT_POSITION',
                            'options' => ['query' => $desktopContentPositions, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Text alignment on desktop', [], 'Modules.Kshero.Admin'),
                            'name' => 'KS_HERO_DESKTOP_TEXT_ALIGNMENT',
                            'options' => ['query' => $textAlignments, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Height on desktop', [], 'Modules.Kshero.Admin'),
                            'name' => 'KS_HERO_DESKTOP_HEIGHT',
                            'options' => ['query' => $heights, 'id' => 'id', 'name' => 'name'],
                            'desc' => $this->trans('Small, medium, and large are at least 560, 720, and 880 pixels high.', [], 'Modules.Kshero.Admin'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Top spacing', [], 'Modules.Kshero.Admin'),
                            'name' => 'KS_HERO_PADDING_TOP',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Bottom spacing', [], 'Modules.Kshero.Admin'),
                            'name' => 'KS_HERO_PADDING_BOTTOM',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('From 0 to %max% pixels. Phones show three quarters of it.', ['%max%' => self::MAX_SPACING], 'Modules.Kshero.Admin'),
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
        $helper->submit_action = 'submitKsHero';
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->tpl_vars = [
            'fields_value' => $this->getFormValues(),
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => (int) $this->context->language->id,
        ];

        return $helper->generateForm($forms);
    }

    /**
     * Form values: the submitted ones after a failed save, otherwise the saved settings.
     */
    private function getFormValues(): array
    {
        $values = [];

        foreach (array_keys(self::DEFAULTS) as $key) {
            // File fields have no value; getImageInput() shows the saved image.
            if (in_array($key, self::IMAGE_KEYS, true)) {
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

    /**
     * A setting's value on install. The desktop image is views/img/hero.jpg, saved like an upload.
     * The button links point to a page of the shop, as a path (such as
     * /index.php?controller=new-products&id_lang=1), so they keep working when the shop's domain
     * changes.
     */
    private function getDefaultValue(string $key, ?int $idLang)
    {
        if ($key === 'KS_HERO_DESKTOP_IMAGE') {
            $image = $this->createImage('desktop', $this->getLocalPath() . self::DEFAULT_IMAGE, 'jpg');

            return $image ? json_encode($image) : '';
        }

        if (!isset(self::DEFAULT_LINK_PAGES[$key])) {
            return self::DEFAULTS[$key];
        }

        $link = $this->context->link ?? new Link();
        $url = parse_url((string) $link->getPageLink(self::DEFAULT_LINK_PAGES[$key], null, $idLang));

        if (empty($url['path'])) {
            return self::DEFAULTS[$key];
        }

        return $url['path'] . (isset($url['query']) ? '?' . $url['query'] : '');
    }

    /**
     * Saves the image file $source for the desktop or mobile slot in IMAGE_WIDTHS up to its own
     * width, as img/ks_hero/<slot>-<random>-<width>.<type>; a new name for each upload, so browsers
     * don't keep showing an old image. Returns the image's data (name, type, the largest width's
     * width and height, widths), or null when it can't be saved.
     */
    private function createImage(string $slot, string $source, string $type): ?array
    {
        $directory = $this->getImageDirectory();

        if (!is_dir($directory) && !@mkdir($directory, 0755, true)) {
            return null;
        }

        if (!file_exists($directory . 'index.php')) {
            @copy($this->getLocalPath() . 'index.php', $directory . 'index.php');
        }

        $size = @getimagesize($source);

        if (!$size || !$size[0] || !$size[1]) {
            return null;
        }

        [$sourceWidth, $sourceHeight] = $size;

        // Photos taken in portrait can be stored sideways with an EXIF orientation, which
        // ImageManager::resize() applies.
        if ($size[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($source);

            if (in_array($exif['Orientation'] ?? 0, [6, 8], true)) {
                [$sourceWidth, $sourceHeight] = [$sourceHeight, $sourceWidth];
            }
        }

        $largest = min($sourceWidth, max(self::IMAGE_WIDTHS));
        $widths = array_values(array_filter(self::IMAGE_WIDTHS, fn ($width) => $width < $largest));
        $widths[] = $largest;

        $image = [
            'name' => $slot . '-' . bin2hex(random_bytes(4)),
            'type' => $type,
            'width' => $largest,
            'height' => (int) round($largest * $sourceHeight / $sourceWidth),
            'widths' => $widths,
        ];

        // The largest width from the source; the others from it, which is upright and smaller to
        // read. Crop fitment fills the exact size, so rounding leaves no blank edge.
        $largestFile = $directory . $this->getImageFileName($image, $largest);

        foreach (array_reverse($widths) as $width) {
            $saved = ImageManager::resize(
                $width === $largest ? $source : $largestFile,
                $directory . $this->getImageFileName($image, $width),
                $width,
                max(1, (int) round($width * $sourceHeight / $sourceWidth)),
                $type,
                true,
                $error,
                $targetWidth,
                $targetHeight,
                5,
                $resizedWidth,
                $resizedHeight,
                ImageFitment::CROP
            );

            if (!$saved) {
                $this->deleteImage($image);

                return null;
            }
        }

        return $image;
    }

    private function deleteImage(?array $image): void
    {
        if (!$image) {
            return;
        }

        foreach ($image['widths'] as $width) {
            @unlink($this->getImageDirectory() . $this->getImageFileName($image, $width));
        }
    }

    /**
     * An image's saved data, or null when there is none or it isn't valid (its name and type
     * become file paths).
     */
    private function getImage(string $key): ?array
    {
        $image = json_decode((string) Configuration::get($key), true);

        if (!is_array($image)
            || !preg_match('/^(desktop|mobile)-[0-9a-f]{8}$/', (string) ($image['name'] ?? ''))
            || !in_array($image['type'] ?? null, self::IMAGE_TYPES, true)
            || !is_int($image['width'] ?? null)
            || !is_int($image['height'] ?? null)
            || empty($image['widths'])
            || !is_array($image['widths'])
        ) {
            return null;
        }

        $image['widths'] = array_values(array_filter($image['widths'], 'is_int'));

        return $image['widths'] ? $image : null;
    }

    /**
     * An image's src (its largest width), srcset, width, and height, for the template.
     */
    private function getImageVariables(?array $image): ?array
    {
        if (!$image) {
            return null;
        }

        $srcset = [];

        foreach ($image['widths'] as $width) {
            $srcset[] = $this->getImageUrl($image, $width) . ' ' . $width . 'w';
        }

        return [
            'src' => $this->getImageUrl($image, $image['width']),
            'srcset' => implode(', ', $srcset),
            'width' => $image['width'],
            'height' => $image['height'],
        ];
    }

    /**
     * An image field of the settings form: shows the saved image (its smallest width) with its
     * file size and a Delete button.
     */
    private function getImageInput(string $slot, string $label, string $description): array
    {
        $input = [
            'type' => 'file',
            'label' => $label,
            'name' => self::IMAGE_KEYS[$slot],
            'desc' => $description,
        ];
        $image = $this->getImage(self::IMAGE_KEYS[$slot]);

        if ($image) {
            $input['image'] = '<img src="' . htmlspecialchars($this->getImageUrl($image, $image['widths'][0])) . '" alt="" style="max-width: 320px; height: auto;">';
            $input['size'] = (int) round(@filesize($this->getImageDirectory() . $this->getImageFileName($image, $image['width'])) / 1024);
            $input['delete_url'] = AdminController::$currentIndex . '&configure=' . $this->name
                . '&token=' . Tools::getAdminTokenLite('AdminModules') . '&deleteKsHeroImage=' . $slot;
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

        if (!isset(self::IMAGE_TYPES[$extension]) || ImageManager::validateUpload($file, 0, array_keys(self::IMAGE_TYPES))) {
            return $this->trans('Upload a JPG, PNG, WebP, or AVIF image.', [], 'Modules.Kshero.Admin');
        }

        return '';
    }

    // The server's upload limit, in bytes.
    private function getMaxImageSize(): int
    {
        return (int) Tools::getMaxUploadSize();
    }

    private function getImageDirectory(): string
    {
        return _PS_IMG_DIR_ . 'ks_hero/';
    }

    private function getImageFileName(array $image, int $width): string
    {
        return $image['name'] . '-' . $width . '.' . $image['type'];
    }

    private function getImageUrl(array $image, int $width): string
    {
        return $this->context->link->getMediaLink(_PS_IMG_ . 'ks_hero/' . $this->getImageFileName($image, $width));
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

    private function getNumber(string $key, int $max): int
    {
        $value = (string) Configuration::get($key);

        return $this->isNumberUpTo($value, $max) ? (int) $value : self::DEFAULTS[$key];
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
