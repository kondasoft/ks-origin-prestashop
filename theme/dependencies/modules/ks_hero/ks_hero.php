<?php
/**
 * KS Hero: a full-width image with an overlay and, over it, a subheading, a heading, text, and up
 * to two buttons. Its settings (Modules > KS Hero > Configure) set the content and links per
 * language, the button styles, the colors and overlay, the content position, text alignment, and
 * height on mobile and desktop, and the spacing above and below. Until image uploads are added, it
 * shows the image in views/img/hero.jpg.
 *
 * It shows in the displayHome hook (the KS Origin theme hooks it there when enabled, see the
 * theme's config/theme.yml). The theme styles its markup (views/templates/hook/hero.tpl) in
 * assets/css/hero.css and can replace it with modules/ks_hero/views/templates/hook/hero.tpl.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

class Ks_Hero extends Module implements WidgetInterface
{
    private const TEMPLATE = 'module:ks_hero/views/templates/hook/hero.tpl';

    private const IMAGE = 'views/img/hero.jpg';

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
     * button links' defaults are pages of the shop (see getDefaultValue()).
     */
    private const DEFAULTS = [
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
        if (!parent::install() || !$this->registerHook('displayHome')) {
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
                $value = self::DEFAULTS[$key];
            }

            Configuration::updateValue($key, $value, $key === 'KS_HERO_TEXT');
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

    /**
     * Back office settings page.
     */
    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitKsHero')) {
            $errors = $this->saveSettings();
            $output = $errors
                ? $this->displayError($errors)
                : $this->displayConfirmation($this->trans('Settings updated.', [], 'Admin.Notifications.Success'));
        }

        return $output . $this->renderForm();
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
     * hero for the current language: subheading, heading, text (HTML), buttons (label, link,
     * style; only those with a label), image (url, width, height), colors (space-separated RGB, as
     * the theme's CSS uses them), overlay_opacity (0 to 1), the layout choices, and spacing (em).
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

        $imageSize = @getimagesize($this->getLocalPath() . self::IMAGE) ?: [16, 9];

        return [
            'hero' => [
                'subheading' => trim((string) Configuration::get('KS_HERO_SUBHEADING', $idLang)),
                'heading' => trim((string) Configuration::get('KS_HERO_HEADING', $idLang)),
                'text' => trim((string) Configuration::get('KS_HERO_TEXT', $idLang)),
                'buttons' => $buttons,
                'image' => [
                    'url' => $this->context->link->getMediaLink($this->getPathUri() . self::IMAGE),
                    'width' => $imageSize[0],
                    'height' => $imageSize[1],
                ],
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

        if ($errors) {
            return array_values($errors);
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

        $forms = [
            [
                'form' => [
                    'legend' => [
                        'title' => $this->trans('Content', [], 'Modules.Kshero.Admin'),
                        'icon' => 'icon-picture',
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
     * A setting's value on install. The button links point to a page of the shop, as a path
     * (such as /index.php?controller=new-products&id_lang=1), so they keep working when the shop's
     * domain changes.
     */
    private function getDefaultValue(string $key, int $idLang)
    {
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
