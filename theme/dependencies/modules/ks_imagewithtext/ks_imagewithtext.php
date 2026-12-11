<?php
/**
 * KS Image with text: pairs an image with a subheading, heading, rich text, and up to two buttons
 * in a responsive two-column layout on the homepage (displayHome). Its settings (Modules > KS
 * Image with text > Configure) control the image and its aspect ratio, per-language content,
 * button links and styles, mobile and desktop image placement, text alignment, column gap,
 * background (page, surface, or custom colors), and top/bottom spacing.
 *
 * PrestaShop doesn't resize module images, so the module saves each uploaded image in several
 * widths (IMAGE_WIDTHS, up to the image's own) in img/ks_imagewithtext/, for the browser to
 * choose from. On install, it prepares views/img/image-with-text.jpg the same way.
 *
 * The output is cached per language and shop, and cleared when settings change. config/theme.yml
 * loads assets/css/image-with-text.css on the homepage; when a merchant places the module on
 * another hook, the module loads it on every page (actionFrontControllerSetMedia).
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

use PrestaShop\PrestaShop\Core\Domain\ImageSettings\ValueObject\ImageFitment;
use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

class Ks_Imagewithtext extends Module implements WidgetInterface
{
    private const TEMPLATE = 'module:ks_imagewithtext/views/templates/hook/image-with-text.tpl';

    // The section's image on install.
    private const DEFAULT_IMAGE = 'views/img/image-with-text.jpg';

    private const IMAGE_KEY = 'KS_IMAGEWITHTEXT_IMAGE';

    // The widths each image is saved in, up to its own width.
    private const IMAGE_WIDTHS = [320, 640, 960, 1280, 1600, 2000, 2400];

    // Accepted file extensions, and the format each is saved in.
    private const IMAGE_TYPES = ['jpg' => 'jpg', 'jpeg' => 'jpg', 'png' => 'png', 'webp' => 'webp', 'avif' => 'avif'];

    private const IMAGE_RATIOS = ['adapt', 'square', 'landscape', 'widescreen', 'portrait', 'vertical'];

    private const MOBILE_IMAGE_POSITIONS = ['top', 'bottom'];

    private const DESKTOP_IMAGE_POSITIONS = ['left', 'right'];

    private const TEXT_ALIGNMENTS = ['left', 'center', 'right'];

    // The theme's button classes (assets/css/theme.css).
    private const BUTTON_STYLES = ['btn-accent-solid', 'btn-accent-outline', 'btn-text-solid', 'btn-text-outline', 'btn-surface'];

    private const BUTTONS = [1, 2];

    private const MAX_GAP = 80;

    private const MAX_SPACING = 160;

    /**
     * Configuration keys and defaults. The keys in MULTILANG_KEYS have one value per language; the
     * image and default button link are set on install (see getDefaultValue()).
     */
    private const DEFAULTS = [
        'KS_IMAGEWITHTEXT_IMAGE' => '',
        'KS_IMAGEWITHTEXT_IMAGE_ALT' => 'Mist drifting through a forested mountainside',
        'KS_IMAGEWITHTEXT_IMAGE_RATIO' => 'adapt',
        'KS_IMAGEWITHTEXT_SUBHEADING' => 'Pair imagery with content',
        'KS_IMAGEWITHTEXT_HEADING' => 'Image with text',
        'KS_IMAGEWITHTEXT_TEXT' => '<p>Combine an image with supporting content and an optional action in a responsive two-column layout.</p>',
        'KS_IMAGEWITHTEXT_BUTTON_1_LABEL' => 'Learn more',
        'KS_IMAGEWITHTEXT_BUTTON_1_LINK' => '',
        'KS_IMAGEWITHTEXT_BUTTON_1_STYLE' => 'btn-accent-solid',
        'KS_IMAGEWITHTEXT_BUTTON_2_LABEL' => '',
        'KS_IMAGEWITHTEXT_BUTTON_2_LINK' => '',
        'KS_IMAGEWITHTEXT_BUTTON_2_STYLE' => 'btn-text-outline',
        'KS_IMAGEWITHTEXT_MOBILE_IMAGE_POSITION' => 'top',
        'KS_IMAGEWITHTEXT_MOBILE_TEXT_ALIGNMENT' => 'left',
        'KS_IMAGEWITHTEXT_MOBILE_GAP' => 24,
        'KS_IMAGEWITHTEXT_DESKTOP_IMAGE_POSITION' => 'left',
        'KS_IMAGEWITHTEXT_DESKTOP_TEXT_ALIGNMENT' => 'left',
        'KS_IMAGEWITHTEXT_DESKTOP_GAP' => 40,
        'KS_IMAGEWITHTEXT_SURFACE_BACKGROUND' => 0,
        'KS_IMAGEWITHTEXT_CUSTOM_COLORS' => 0,
        'KS_IMAGEWITHTEXT_BACKGROUND_COLOR' => '#ffffff',
        'KS_IMAGEWITHTEXT_TEXT_COLOR' => '#0a0a0a',
        'KS_IMAGEWITHTEXT_ACCENT_COLOR' => '#0069a9',
        'KS_IMAGEWITHTEXT_PADDING_TOP' => 60,
        'KS_IMAGEWITHTEXT_PADDING_BOTTOM' => 60,
    ];

    private const MULTILANG_KEYS = [
        'KS_IMAGEWITHTEXT_IMAGE_ALT',
        'KS_IMAGEWITHTEXT_SUBHEADING',
        'KS_IMAGEWITHTEXT_HEADING',
        'KS_IMAGEWITHTEXT_TEXT',
        'KS_IMAGEWITHTEXT_BUTTON_1_LABEL',
        'KS_IMAGEWITHTEXT_BUTTON_1_LINK',
        'KS_IMAGEWITHTEXT_BUTTON_2_LABEL',
        'KS_IMAGEWITHTEXT_BUTTON_2_LINK',
    ];

    private const BOOL_KEYS = [
        'KS_IMAGEWITHTEXT_SURFACE_BACKGROUND',
        'KS_IMAGEWITHTEXT_CUSTOM_COLORS',
    ];

    // Pages the button links point to by default.
    private const DEFAULT_LINK_PAGES = [
        'KS_IMAGEWITHTEXT_BUTTON_1_LINK' => 'new-products',
    ];

    public function __construct()
    {
        $this->name = 'ks_imagewithtext';
        $this->tab = 'front_office_features';
        $this->version = '0.1.0';
        $this->author = 'KondaSoft';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->trans('KS Image with text', [], 'Modules.Ksimagewithtext.Admin');
        $this->description = $this->trans('Pairs an image with a heading, text, and buttons in a two-column layout, for the KS Origin theme\'s homepage.', [], 'Modules.Ksimagewithtext.Admin');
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

            Configuration::updateValue($key, $value, $key === 'KS_IMAGEWITHTEXT_TEXT');
        }

        return true;
    }

    public function uninstall()
    {
        $this->deleteImage($this->getImage());

        $directory = $this->getImageDirectory();
        @unlink($directory . 'index.php');
        @rmdir($directory);

        foreach (array_keys(self::DEFAULTS) as $key) {
            Configuration::deleteByName($key);
        }

        return parent::uninstall();
    }

    /**
     * Back office settings page. The image field links to it with deleteKsImageWithTextImage=1
     * to delete the image.
     */
    public function getContent()
    {
        $output = '';

        if (Tools::getValue('deleteKsImageWithTextImage')) {
            $this->deleteImage($this->getImage());
            Configuration::updateValue(self::IMAGE_KEY, '');
            $this->_clearCache(self::TEMPLATE);
            $output = $this->displayConfirmation($this->trans('Image deleted.', [], 'Modules.Ksimagewithtext.Admin'));
        }

        if (Tools::isSubmit('submitKsImageWithText')) {
            $errors = $this->saveSettings();
            $output = $errors
                ? $this->displayError($errors)
                : $this->displayConfirmation($this->trans('Settings updated.', [], 'Admin.Notifications.Success'));
        }

        return $output . $this->renderForm();
    }

    /**
     * Loads image-with-text.css on every page while the module is placed on a display hook other
     * than displayHome (config/theme.yml loads it on the homepage). Same id and priority as
     * theme.yml, which the stylesheet allowlist (templates/_partials/stylesheets.tpl) lets through.
     */
    public function hookActionFrontControllerSetMedia()
    {
        if (!$this->context->controller instanceof FrontController || !$this->isPlacedOutsideHome()) {
            return;
        }

        $this->context->controller->registerStylesheet('theme-image-with-text', '/assets/css/image-with-text.css', ['media' => 'all', 'priority' => 62]);
    }

    public function renderWidget($hookName, array $configuration)
    {
        $cacheId = $this->getCacheId('ks_imagewithtext');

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
        $idLang = (int) $this->context->language->id;
        $image = $this->getImageVariables($this->getImage());
        $subheading = trim((string) Configuration::get('KS_IMAGEWITHTEXT_SUBHEADING', $idLang));
        $heading = trim((string) Configuration::get('KS_IMAGEWITHTEXT_HEADING', $idLang));
        $text = trim((string) Configuration::get('KS_IMAGEWITHTEXT_TEXT', $idLang));
        $buttons = [];

        foreach (self::BUTTONS as $number) {
            $label = trim((string) Configuration::get('KS_IMAGEWITHTEXT_BUTTON_' . $number . '_LABEL', $idLang));

            if ($label === '') {
                continue;
            }

            $link = (string) Configuration::get('KS_IMAGEWITHTEXT_BUTTON_' . $number . '_LINK', $idLang);

            $buttons[] = [
                'label' => $label,
                'link' => $link !== '' ? $link : $this->context->link->getPageLink('index'),
                'style' => $this->getChoice('KS_IMAGEWITHTEXT_BUTTON_' . $number . '_STYLE', self::BUTTON_STYLES),
            ];
        }

        if (!$image && $subheading === '' && $heading === '' && $text === '' && !$buttons) {
            return [];
        }

        $customColors = (bool) Configuration::get('KS_IMAGEWITHTEXT_CUSTOM_COLORS');

        return [
            'ks_image_with_text' => [
                'image' => $image,
                'image_alt' => trim((string) Configuration::get('KS_IMAGEWITHTEXT_IMAGE_ALT', $idLang)),
                'image_ratio' => $this->getChoice('KS_IMAGEWITHTEXT_IMAGE_RATIO', self::IMAGE_RATIOS),
                'subheading' => $subheading,
                'heading' => $heading,
                'text' => $text,
                'buttons' => $buttons,
                'mobile_image_position' => $this->getChoice('KS_IMAGEWITHTEXT_MOBILE_IMAGE_POSITION', self::MOBILE_IMAGE_POSITIONS),
                'mobile_text_alignment' => $this->getChoice('KS_IMAGEWITHTEXT_MOBILE_TEXT_ALIGNMENT', self::TEXT_ALIGNMENTS),
                'mobile_gap' => $this->getNumber('KS_IMAGEWITHTEXT_MOBILE_GAP', self::MAX_GAP) / 16,
                'desktop_image_position' => $this->getChoice('KS_IMAGEWITHTEXT_DESKTOP_IMAGE_POSITION', self::DESKTOP_IMAGE_POSITIONS),
                'desktop_text_alignment' => $this->getChoice('KS_IMAGEWITHTEXT_DESKTOP_TEXT_ALIGNMENT', self::TEXT_ALIGNMENTS),
                'desktop_gap' => $this->getNumber('KS_IMAGEWITHTEXT_DESKTOP_GAP', self::MAX_GAP) / 16,
                'surface_background' => !$customColors && (bool) Configuration::get('KS_IMAGEWITHTEXT_SURFACE_BACKGROUND'),
                'custom_colors' => $customColors,
                'background_color' => $customColors ? $this->hexToRgb($this->getColor('KS_IMAGEWITHTEXT_BACKGROUND_COLOR')) : '',
                'text_color' => $customColors ? $this->hexToRgb($this->getColor('KS_IMAGEWITHTEXT_TEXT_COLOR')) : '',
                'accent_color' => $customColors ? $this->hexToRgb($this->getColor('KS_IMAGEWITHTEXT_ACCENT_COLOR')) : '',
                'padding_top' => $this->getNumber('KS_IMAGEWITHTEXT_PADDING_TOP', self::MAX_SPACING) / 16,
                'padding_bottom' => $this->getNumber('KS_IMAGEWITHTEXT_PADDING_BOTTOM', self::MAX_SPACING) / 16,
            ],
        ];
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

    private function saveSettings(): array
    {
        $errors = [];
        $values = [];

        foreach (self::MULTILANG_KEYS as $key) {
            foreach (Language::getIDs(false) as $idLang) {
                $values[$key][$idLang] = trim((string) Tools::getValue($key . '_' . $idLang));
            }
        }

        foreach ($values['KS_IMAGEWITHTEXT_TEXT'] as $text) {
            if (!Validate::isCleanHtml($text)) {
                $errors['text'] = $this->trans('The text can\'t contain scripts.', [], 'Modules.Ksimagewithtext.Admin');
            }
        }

        foreach (self::BUTTONS as $number) {
            foreach ($values['KS_IMAGEWITHTEXT_BUTTON_' . $number . '_LINK'] as $link) {
                if ($link !== '' && !$this->isAllowedLink($link)) {
                    $errors['link'] = $this->trans('Enter button links as full http(s) URLs or paths starting with /.', [], 'Modules.Ksimagewithtext.Admin');
                }
            }
        }

        $choices = [
            'KS_IMAGEWITHTEXT_IMAGE_RATIO' => self::IMAGE_RATIOS,
            'KS_IMAGEWITHTEXT_BUTTON_1_STYLE' => self::BUTTON_STYLES,
            'KS_IMAGEWITHTEXT_BUTTON_2_STYLE' => self::BUTTON_STYLES,
            'KS_IMAGEWITHTEXT_MOBILE_IMAGE_POSITION' => self::MOBILE_IMAGE_POSITIONS,
            'KS_IMAGEWITHTEXT_MOBILE_TEXT_ALIGNMENT' => self::TEXT_ALIGNMENTS,
            'KS_IMAGEWITHTEXT_DESKTOP_IMAGE_POSITION' => self::DESKTOP_IMAGE_POSITIONS,
            'KS_IMAGEWITHTEXT_DESKTOP_TEXT_ALIGNMENT' => self::TEXT_ALIGNMENTS,
        ];

        foreach ($choices as $key => $options) {
            $values[$key] = (string) Tools::getValue($key);

            if (!in_array($values[$key], $options, true)) {
                $errors['choice'] = $this->trans('Choose valid options from the lists.', [], 'Modules.Ksimagewithtext.Admin');
            }
        }

        foreach (['KS_IMAGEWITHTEXT_MOBILE_GAP', 'KS_IMAGEWITHTEXT_DESKTOP_GAP'] as $key) {
            $raw = trim((string) Tools::getValue($key));

            if (!$this->isNumberUpTo($raw, self::MAX_GAP)) {
                $errors['gap'] = $this->trans('Enter the gap as a whole number of pixels from 0 to %max%.', ['%max%' => self::MAX_GAP], 'Modules.Ksimagewithtext.Admin');
            } else {
                $values[$key] = (int) $raw;
            }
        }

        foreach (['KS_IMAGEWITHTEXT_PADDING_TOP', 'KS_IMAGEWITHTEXT_PADDING_BOTTOM'] as $key) {
            $raw = trim((string) Tools::getValue($key));

            if (!$this->isNumberUpTo($raw, self::MAX_SPACING)) {
                $errors['spacing'] = $this->trans('Enter spacing as a whole number of pixels from 0 to %max%.', ['%max%' => self::MAX_SPACING], 'Modules.Ksimagewithtext.Admin');
            } else {
                $values[$key] = (int) $raw;
            }
        }

        foreach (self::BOOL_KEYS as $key) {
            $values[$key] = (int) (bool) Tools::getValue($key);
        }

        foreach (['KS_IMAGEWITHTEXT_BACKGROUND_COLOR', 'KS_IMAGEWITHTEXT_TEXT_COLOR', 'KS_IMAGEWITHTEXT_ACCENT_COLOR'] as $key) {
            $values[$key] = strtolower(trim((string) Tools::getValue($key)));

            if (!$this->isHexColor($values[$key])) {
                $errors['color'] = $this->trans('Enter colors as hex codes, such as #ffffff.', [], 'Modules.Ksimagewithtext.Admin');
            }
        }

        $upload = null;

        if (!empty($_FILES[self::IMAGE_KEY]) && $_FILES[self::IMAGE_KEY]['error'] !== UPLOAD_ERR_NO_FILE) {
            $error = $this->validateImageUpload($_FILES[self::IMAGE_KEY]);

            if ($error !== '') {
                $errors['image'] = $error;
            } else {
                $upload = $_FILES[self::IMAGE_KEY];
            }
        }

        if ($errors) {
            return array_values($errors);
        }

        if ($upload) {
            $extension = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
            $image = $this->createImage($upload['tmp_name'], self::IMAGE_TYPES[$extension]);

            if (!$image) {
                return [$this->trans('The image couldn\'t be saved. Try a smaller image, or another format.', [], 'Modules.Ksimagewithtext.Admin')];
            }

            $this->deleteImage($this->getImage());
            $values[self::IMAGE_KEY] = json_encode($image);
        }

        foreach ($values as $key => $value) {
            Configuration::updateValue($key, $value, $key === 'KS_IMAGEWITHTEXT_TEXT');
        }

        $this->_clearCache(self::TEMPLATE);

        return [];
    }

    private function renderForm(): string
    {
        $submit = ['title' => $this->trans('Save', [], 'Admin.Actions')];
        $yesNo = [
            ['id' => 'active_on', 'value' => 1, 'label' => $this->trans('Yes', [], 'Admin.Global')],
            ['id' => 'active_off', 'value' => 0, 'label' => $this->trans('No', [], 'Admin.Global')],
        ];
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

        $linkDescription = $this->trans('A full URL, or a path of this shop such as /content/4-about-us. Leave empty for the homepage.', [], 'Modules.Ksimagewithtext.Admin');
        $imageFormats = $this->trans('JPG, PNG, WebP, or AVIF, up to %size% MB.', ['%size%' => round($this->getMaxImageSize() / 1048576, 1)], 'Modules.Ksimagewithtext.Admin');

        $buttonInputs = [];

        foreach (self::BUTTONS as $number) {
            $buttonInputs[] = [
                'type' => 'text',
                'label' => $this->trans('Button %number% label', ['%number%' => $number], 'Modules.Ksimagewithtext.Admin'),
                'name' => 'KS_IMAGEWITHTEXT_BUTTON_' . $number . '_LABEL',
                'lang' => true,
                'desc' => $this->trans('Leave empty to hide the button in that language.', [], 'Modules.Ksimagewithtext.Admin'),
            ];
            $buttonInputs[] = [
                'type' => 'text',
                'label' => $this->trans('Button %number% link', ['%number%' => $number], 'Modules.Ksimagewithtext.Admin'),
                'name' => 'KS_IMAGEWITHTEXT_BUTTON_' . $number . '_LINK',
                'lang' => true,
                'desc' => $linkDescription,
            ];
            $buttonInputs[] = [
                'type' => 'select',
                'label' => $this->trans('Button %number% style', ['%number%' => $number], 'Modules.Ksimagewithtext.Admin'),
                'name' => 'KS_IMAGEWITHTEXT_BUTTON_' . $number . '_STYLE',
                'options' => ['query' => $buttonStyles, 'id' => 'id', 'name' => 'name'],
            ];
        }

        $forms = [
            [
                'form' => [
                    'legend' => [
                        'title' => $this->trans('Image', [], 'Modules.Ksimagewithtext.Admin'),
                        'icon' => 'icon-picture',
                    ],
                    'description' => $this->trans('The image is saved in widths from 320 to 2400 pixels so smaller screens load a smaller file.', [], 'Modules.Ksimagewithtext.Admin'),
                    'input' => [
                        $this->getImageInput(
                            $this->trans('Image', [], 'Modules.Ksimagewithtext.Admin'),
                            $imageFormats . ' ' . $this->trans('At least 1200 pixels wide looks sharp on large screens.', [], 'Modules.Ksimagewithtext.Admin')
                        ),
                        [
                            'type' => 'text',
                            'label' => $this->trans('Image description', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'KS_IMAGEWITHTEXT_IMAGE_ALT',
                            'lang' => true,
                            'desc' => $this->trans('Describes the image for shoppers who use screen readers. Leave empty when the image is only decoration.', [], 'Modules.Ksimagewithtext.Admin'),
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Aspect ratio', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'KS_IMAGEWITHTEXT_IMAGE_RATIO',
                            'options' => ['query' => $imageRatios, 'id' => 'id', 'name' => 'name'],
                        ],
                    ],
                    'submit' => $submit,
                ],
            ],
            [
                'form' => [
                    'legend' => [
                        'title' => $this->trans('Content', [], 'Modules.Ksimagewithtext.Admin'),
                        'icon' => 'icon-font',
                    ],
                    'input' => [
                        [
                            'type' => 'text',
                            'label' => $this->trans('Subheading', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'KS_IMAGEWITHTEXT_SUBHEADING',
                            'lang' => true,
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Heading', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'KS_IMAGEWITHTEXT_HEADING',
                            'lang' => true,
                        ],
                        [
                            'type' => 'textarea',
                            'label' => $this->trans('Text', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'KS_IMAGEWITHTEXT_TEXT',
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
                        'title' => $this->trans('Buttons', [], 'Modules.Ksimagewithtext.Admin'),
                        'icon' => 'icon-link',
                    ],
                    'input' => $buttonInputs,
                    'submit' => $submit,
                ],
            ],
            [
                'form' => [
                    'legend' => [
                        'title' => $this->trans('Layout', [], 'Modules.Ksimagewithtext.Admin'),
                        'icon' => 'icon-columns',
                    ],
                    'input' => [
                        [
                            'type' => 'select',
                            'label' => $this->trans('Mobile image position', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'KS_IMAGEWITHTEXT_MOBILE_IMAGE_POSITION',
                            'options' => ['query' => $mobileImagePositions, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Mobile text alignment', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'KS_IMAGEWITHTEXT_MOBILE_TEXT_ALIGNMENT',
                            'options' => ['query' => $textAlignments, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Mobile gap', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'KS_IMAGEWITHTEXT_MOBILE_GAP',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('Space between the image and content on screens narrower than 1200 pixels (0 to %max% px).', ['%max%' => self::MAX_GAP], 'Modules.Ksimagewithtext.Admin'),
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Desktop image position', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'KS_IMAGEWITHTEXT_DESKTOP_IMAGE_POSITION',
                            'options' => ['query' => $desktopImagePositions, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->trans('Desktop text alignment', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'KS_IMAGEWITHTEXT_DESKTOP_TEXT_ALIGNMENT',
                            'options' => ['query' => $textAlignments, 'id' => 'id', 'name' => 'name'],
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Desktop gap', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'KS_IMAGEWITHTEXT_DESKTOP_GAP',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('Space between the image and content from 1200 pixels wide (0 to %max% px).', ['%max%' => self::MAX_GAP], 'Modules.Ksimagewithtext.Admin'),
                        ],
                    ],
                    'submit' => $submit,
                ],
            ],
            [
                'form' => [
                    'legend' => [
                        'title' => $this->trans('Colors & spacing', [], 'Modules.Ksimagewithtext.Admin'),
                        'icon' => 'icon-tint',
                    ],
                    'input' => [
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Surface background', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'KS_IMAGEWITHTEXT_SURFACE_BACKGROUND',
                            'is_bool' => true,
                            'values' => $yesNo,
                            'desc' => $this->trans('Shows the section on the theme\'s surface color instead of the page background. Custom colors replace it.', [], 'Modules.Ksimagewithtext.Admin'),
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->trans('Use custom colors', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'KS_IMAGEWITHTEXT_CUSTOM_COLORS',
                            'is_bool' => true,
                            'values' => $yesNo,
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Background color', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'KS_IMAGEWITHTEXT_BACKGROUND_COLOR',
                            'desc' => $this->trans('Custom colors only.', [], 'Modules.Ksimagewithtext.Admin'),
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Text color', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'KS_IMAGEWITHTEXT_TEXT_COLOR',
                            'desc' => $this->trans('Custom colors only.', [], 'Modules.Ksimagewithtext.Admin'),
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->trans('Accent color', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'KS_IMAGEWITHTEXT_ACCENT_COLOR',
                            'desc' => $this->trans('Subheading, links, and accent buttons. Custom colors only.', [], 'Modules.Ksimagewithtext.Admin'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Top spacing', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'KS_IMAGEWITHTEXT_PADDING_TOP',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->trans('Bottom spacing', [], 'Modules.Ksimagewithtext.Admin'),
                            'name' => 'KS_IMAGEWITHTEXT_PADDING_BOTTOM',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->trans('From 0 to %max% pixels. Phones show three quarters of it.', ['%max%' => self::MAX_SPACING], 'Modules.Ksimagewithtext.Admin'),
                        ],
                    ],
                    'submit' => $submit,
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->identifier = $this->identifier;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->submit_action = 'submitKsImageWithText';
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->languages = $this->context->controller->getLanguages();
        $helper->tpl_vars = [
            'fields_value' => $this->getFormValues(),
            'languages' => $helper->languages,
            'id_language' => $this->context->language->id,
        ];

        return $helper->generateForm($forms);
    }

    private function getFormValues(): array
    {
        $submitted = Tools::isSubmit('submitKsImageWithText');
        $values = [];

        foreach (array_keys(self::DEFAULTS) as $key) {
            if ($key === self::IMAGE_KEY) {
                continue;
            }

            if (in_array($key, self::MULTILANG_KEYS, true)) {
                foreach (Language::getIDs(false) as $idLang) {
                    $values[$key][$idLang] = $submitted
                        ? (string) Tools::getValue($key . '_' . $idLang)
                        : (string) Configuration::get($key, $idLang);
                }
            } else {
                $values[$key] = $submitted
                    ? Tools::getValue($key)
                    : Configuration::get($key);
            }
        }

        return $values;
    }

    /**
     * Default value for a setting on install. The image is resized from views/img/image-with-text.jpg.
     * Button links are saved as shop-relative paths so they keep working when the shop's domain changes.
     */
    private function getDefaultValue(string $key, ?int $idLang)
    {
        if ($key === self::IMAGE_KEY) {
            $image = $this->createImage($this->getLocalPath() . self::DEFAULT_IMAGE, 'jpg');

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
     * Saves the image file $source in IMAGE_WIDTHS up to its own width, as
     * img/ks_imagewithtext/image-<random>-<width>.<type>. Returns the image's data (name, type,
     * width, height, widths), or null when it can't be saved.
     */
    private function createImage(string $source, string $type): ?array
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
            'name' => 'image-' . bin2hex(random_bytes(4)),
            'type' => $type,
            'width' => $largest,
            'height' => (int) round($largest * $sourceHeight / $sourceWidth),
            'widths' => $widths,
        ];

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
     * Saved image data, or null when there is none or it isn't valid.
     */
    private function getImage(): ?array
    {
        $image = json_decode((string) Configuration::get(self::IMAGE_KEY), true);

        if (!is_array($image)
            || !preg_match('/^image-[0-9a-f]{8}$/', (string) ($image['name'] ?? ''))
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

    private function getImageInput(string $label, string $description): array
    {
        $input = [
            'type' => 'file',
            'label' => $label,
            'name' => self::IMAGE_KEY,
            'desc' => $description,
        ];
        $image = $this->getImage();

        if ($image) {
            $input['image'] = '<img src="' . htmlspecialchars($this->getImageUrl($image, $image['widths'][0]), ENT_QUOTES, 'UTF-8') . '" alt="" style="max-width: 320px; height: auto;">';
            $input['size'] = (int) round(@filesize($this->getImageDirectory() . $this->getImageFileName($image, $image['width'])) / 1024);
            $input['delete_url'] = AdminController::$currentIndex . '&configure=' . $this->name
                . '&token=' . Tools::getAdminTokenLite('AdminModules') . '&deleteKsImageWithTextImage=1';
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

        if (!isset(self::IMAGE_TYPES[$extension]) || ImageManager::validateUpload($file, 0, array_keys(self::IMAGE_TYPES))) {
            return $this->trans('Upload a JPG, PNG, WebP, or AVIF image.', [], 'Modules.Ksimagewithtext.Admin');
        }

        return '';
    }

    private function getMaxImageSize(): int
    {
        return (int) Tools::getMaxUploadSize();
    }

    private function getImageDirectory(): string
    {
        return _PS_IMG_DIR_ . 'ks_imagewithtext/';
    }

    private function getImageFileName(array $image, int $width): string
    {
        return $image['name'] . '-' . $width . '.' . $image['type'];
    }

    private function getImageUrl(array $image, int $width): string
    {
        return $this->context->link->getMediaLink(_PS_IMG_ . 'ks_imagewithtext/' . $this->getImageFileName($image, $width));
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

    // '#ffffff' -> '255 255 255'
    private function hexToRgb(string $hex): string
    {
        return implode(' ', array_map('hexdec', str_split(substr($hex, 1), 2)));
    }
}
