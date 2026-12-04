<?php
/**
 * KS Origin theme module: stores the theme's settings that merchants edit in the back office
 * (Modules > KS Origin > Configure) and renders the parts of the storefront that use them.
 *
 * A PrestaShop theme has no settings of its own, so this module holds what KS Origin for Shopify
 * keeps in section settings. It ships with the theme in dependencies/modules/; enabling the
 * theme installs it and hooks it to displayBanner (see config/theme.yml).
 *
 * Settings so far: the announcement bar, shown in the displayBanner hook above the header.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

class Ks_Origin extends Module implements WidgetInterface
{
    private const ANNOUNCEMENT_TEMPLATE = 'module:ks_origin/views/templates/hook/announcement-bar.tpl';

    private const FONT_SIZES = ['fs-xs', 'fs-sm', 'fs-md', 'fs-lg', 'fs-xl', 'fs-2xl'];

    private const LETTER_SPACINGS = ['ls-tight', 'ls-normal', 'ls-loose'];

    private const MAX_SPACING = 160;

    /**
     * Configuration keys and defaults. The defaults match the announcement bar of the KS Origin
     * for Shopify demo; KS_ORIGIN_ANNOUNCEMENT_TEXT and _LINK have one value per language.
     */
    private const DEFAULTS = [
        'KS_ORIGIN_ANNOUNCEMENT_ENABLED' => 1,
        'KS_ORIGIN_ANNOUNCEMENT_TEXT' => 'Announce something important here',
        'KS_ORIGIN_ANNOUNCEMENT_LINK' => '',
        'KS_ORIGIN_ANNOUNCEMENT_FONT_SIZE_MOBILE' => 'fs-sm',
        'KS_ORIGIN_ANNOUNCEMENT_FONT_SIZE_DESKTOP' => 'fs-sm',
        'KS_ORIGIN_ANNOUNCEMENT_LETTER_SPACING' => 'ls-loose',
        'KS_ORIGIN_ANNOUNCEMENT_BACKGROUND_COLOR' => '#0a0a0a',
        'KS_ORIGIN_ANNOUNCEMENT_TEXT_COLOR' => '#ffffff',
        'KS_ORIGIN_ANNOUNCEMENT_PADDING_TOP' => 10,
        'KS_ORIGIN_ANNOUNCEMENT_PADDING_BOTTOM' => 10,
    ];

    private const MULTILANG_KEYS = ['KS_ORIGIN_ANNOUNCEMENT_TEXT', 'KS_ORIGIN_ANNOUNCEMENT_LINK'];

    public function __construct()
    {
        $this->name = 'ks_origin';
        $this->tab = 'front_office_features';
        $this->version = '0.1.0';
        $this->author = 'KondaSoft';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->trans('KS Origin', [], 'Modules.Ksorigin.Admin');
        $this->description = $this->trans('Settings and storefront blocks for the KS Origin theme, such as the announcement bar.', [], 'Modules.Ksorigin.Admin');
        $this->ps_versions_compliancy = ['min' => '9.2.0', 'max' => _PS_VERSION_];
    }

    public function isUsingNewTranslationSystem()
    {
        return true;
    }

    public function install()
    {
        if (!parent::install() || !$this->registerHook('displayBanner')) {
            return false;
        }

        foreach (self::DEFAULTS as $key => $value) {
            if (Configuration::hasKey($key)) {
                continue;
            }

            if (in_array($key, self::MULTILANG_KEYS, true)) {
                $value = array_fill_keys(Language::getIDs(false), $value);
            }

            Configuration::updateValue($key, $value);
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

        if (Tools::isSubmit('submitKsOriginAnnouncement')) {
            $errors = $this->saveAnnouncementSettings();
            $output = $errors
                ? $this->displayError($errors)
                : $this->displayConfirmation($this->trans('Settings updated.', [], 'Admin.Notifications.Success'));
        }

        return $output . $this->renderAnnouncementForm();
    }

    public function renderWidget($hookName, array $configuration)
    {
        $cacheId = $this->getCacheId('ks_origin_announcement_bar');

        if (!$this->isCached(self::ANNOUNCEMENT_TEMPLATE, $cacheId)) {
            $variables = $this->getWidgetVariables($hookName, $configuration);

            if (!$variables['announcement_bar']) {
                return '';
            }

            $this->smarty->assign($variables);
        }

        return $this->fetch(self::ANNOUNCEMENT_TEMPLATE, $cacheId);
    }

    /**
     * Returns the announcement bar for the current language, or null when it is turned off or
     * has no text. Colors are space-separated RGB, as the theme's CSS uses them.
     */
    public function getWidgetVariables($hookName, array $configuration)
    {
        $idLang = (int) $this->context->language->id;
        $text = trim((string) Configuration::get('KS_ORIGIN_ANNOUNCEMENT_TEXT', $idLang));

        if (!Configuration::get('KS_ORIGIN_ANNOUNCEMENT_ENABLED') || $text === '') {
            return ['announcement_bar' => null];
        }

        return [
            'announcement_bar' => [
                'text' => $text,
                'link' => (string) Configuration::get('KS_ORIGIN_ANNOUNCEMENT_LINK', $idLang),
                'font_size_mobile' => $this->getChoice('KS_ORIGIN_ANNOUNCEMENT_FONT_SIZE_MOBILE', self::FONT_SIZES),
                'font_size_desktop' => $this->getChoice('KS_ORIGIN_ANNOUNCEMENT_FONT_SIZE_DESKTOP', self::FONT_SIZES),
                'letter_spacing' => $this->getChoice('KS_ORIGIN_ANNOUNCEMENT_LETTER_SPACING', self::LETTER_SPACINGS),
                'background_color' => $this->hexToRgb($this->getColor('KS_ORIGIN_ANNOUNCEMENT_BACKGROUND_COLOR')),
                'text_color' => $this->hexToRgb($this->getColor('KS_ORIGIN_ANNOUNCEMENT_TEXT_COLOR')),
                // In em at 16px per em, like the Shopify theme's spacing settings.
                'padding_top' => $this->getSpacing('KS_ORIGIN_ANNOUNCEMENT_PADDING_TOP') / 16,
                'padding_bottom' => $this->getSpacing('KS_ORIGIN_ANNOUNCEMENT_PADDING_BOTTOM') / 16,
            ],
        ];
    }

    /**
     * Validates and saves the submitted form. Returns the error messages; nothing is saved when
     * there is one.
     */
    private function saveAnnouncementSettings(): array
    {
        $errors = [];
        $texts = [];
        $links = [];

        foreach (Language::getIDs(false) as $idLang) {
            $texts[$idLang] = trim((string) Tools::getValue('KS_ORIGIN_ANNOUNCEMENT_TEXT_' . $idLang));
            $links[$idLang] = trim((string) Tools::getValue('KS_ORIGIN_ANNOUNCEMENT_LINK_' . $idLang));

            if ($links[$idLang] !== '' && !$this->isAllowedLink($links[$idLang])) {
                $errors['link'] = $this->trans('The link must start with https://, http://, or / (a page of this shop).', [], 'Modules.Ksorigin.Admin');
            }
        }

        $fontSizeMobile = (string) Tools::getValue('KS_ORIGIN_ANNOUNCEMENT_FONT_SIZE_MOBILE');
        $fontSizeDesktop = (string) Tools::getValue('KS_ORIGIN_ANNOUNCEMENT_FONT_SIZE_DESKTOP');
        $letterSpacing = (string) Tools::getValue('KS_ORIGIN_ANNOUNCEMENT_LETTER_SPACING');

        if (!in_array($fontSizeMobile, self::FONT_SIZES, true)
            || !in_array($fontSizeDesktop, self::FONT_SIZES, true)
            || !in_array($letterSpacing, self::LETTER_SPACINGS, true)
        ) {
            $errors[] = $this->trans('Choose a font size and letter spacing from the lists.', [], 'Modules.Ksorigin.Admin');
        }

        $backgroundColor = strtolower(trim((string) Tools::getValue('KS_ORIGIN_ANNOUNCEMENT_BACKGROUND_COLOR')));
        $textColor = strtolower(trim((string) Tools::getValue('KS_ORIGIN_ANNOUNCEMENT_TEXT_COLOR')));

        if (!$this->isHexColor($backgroundColor) || !$this->isHexColor($textColor)) {
            $errors[] = $this->trans('Enter colors as hex codes, such as #0a0a0a.', [], 'Modules.Ksorigin.Admin');
        }

        $paddingTop = (string) Tools::getValue('KS_ORIGIN_ANNOUNCEMENT_PADDING_TOP');
        $paddingBottom = (string) Tools::getValue('KS_ORIGIN_ANNOUNCEMENT_PADDING_BOTTOM');

        if (!$this->isSpacing($paddingTop) || !$this->isSpacing($paddingBottom)) {
            $errors[] = $this->trans('Enter the spacing as a whole number of pixels from 0 to %max%.', ['%max%' => self::MAX_SPACING], 'Modules.Ksorigin.Admin');
        }

        if ($errors) {
            return array_values($errors);
        }

        Configuration::updateValue('KS_ORIGIN_ANNOUNCEMENT_ENABLED', (int) (bool) Tools::getValue('KS_ORIGIN_ANNOUNCEMENT_ENABLED'));
        Configuration::updateValue('KS_ORIGIN_ANNOUNCEMENT_TEXT', $texts);
        Configuration::updateValue('KS_ORIGIN_ANNOUNCEMENT_LINK', $links);
        Configuration::updateValue('KS_ORIGIN_ANNOUNCEMENT_FONT_SIZE_MOBILE', $fontSizeMobile);
        Configuration::updateValue('KS_ORIGIN_ANNOUNCEMENT_FONT_SIZE_DESKTOP', $fontSizeDesktop);
        Configuration::updateValue('KS_ORIGIN_ANNOUNCEMENT_LETTER_SPACING', $letterSpacing);
        Configuration::updateValue('KS_ORIGIN_ANNOUNCEMENT_BACKGROUND_COLOR', $backgroundColor);
        Configuration::updateValue('KS_ORIGIN_ANNOUNCEMENT_TEXT_COLOR', $textColor);
        Configuration::updateValue('KS_ORIGIN_ANNOUNCEMENT_PADDING_TOP', (int) $paddingTop);
        Configuration::updateValue('KS_ORIGIN_ANNOUNCEMENT_PADDING_BOTTOM', (int) $paddingBottom);

        $this->_clearCache(self::ANNOUNCEMENT_TEMPLATE);

        return [];
    }

    private function renderAnnouncementForm(): string
    {
        $fontSizes = [
            ['id' => 'fs-xs', 'name' => $this->trans('Extra small', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'fs-sm', 'name' => $this->trans('Small', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'fs-md', 'name' => $this->trans('Medium', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'fs-lg', 'name' => $this->trans('Large', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'fs-xl', 'name' => $this->trans('Extra large', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'fs-2xl', 'name' => $this->trans('2X large', [], 'Modules.Ksorigin.Admin')],
        ];
        $letterSpacings = [
            ['id' => 'ls-tight', 'name' => $this->trans('Tight', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'ls-normal', 'name' => $this->trans('Normal', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'ls-loose', 'name' => $this->trans('Loose', [], 'Modules.Ksorigin.Admin')],
        ];

        $form = [
            'form' => [
                'legend' => [
                    'title' => $this->trans('Announcement bar', [], 'Modules.Ksorigin.Admin'),
                    'icon' => 'icon-bullhorn',
                ],
                'description' => $this->trans('A line of text above the header, on every page.', [], 'Modules.Ksorigin.Admin'),
                'input' => [
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Show the announcement bar', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_ANNOUNCEMENT_ENABLED',
                        'values' => [
                            ['id' => 'active_on', 'value' => 1, 'label' => $this->trans('Yes', [], 'Admin.Global')],
                            ['id' => 'active_off', 'value' => 0, 'label' => $this->trans('No', [], 'Admin.Global')],
                        ],
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Text', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_ANNOUNCEMENT_TEXT',
                        'lang' => true,
                        'desc' => $this->trans('Leave empty to hide the bar in that language.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Link', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_ANNOUNCEMENT_LINK',
                        'lang' => true,
                        'desc' => $this->trans('Optional. A full URL, or a path of this shop such as /content/4-about-us.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Font size on mobile', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_ANNOUNCEMENT_FONT_SIZE_MOBILE',
                        'options' => ['query' => $fontSizes, 'id' => 'id', 'name' => 'name'],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Font size on desktop', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_ANNOUNCEMENT_FONT_SIZE_DESKTOP',
                        'options' => ['query' => $fontSizes, 'id' => 'id', 'name' => 'name'],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Letter spacing', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_ANNOUNCEMENT_LETTER_SPACING',
                        'options' => ['query' => $letterSpacings, 'id' => 'id', 'name' => 'name'],
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->trans('Background color', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_ANNOUNCEMENT_BACKGROUND_COLOR',
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->trans('Text color', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_ANNOUNCEMENT_TEXT_COLOR',
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Top spacing', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_ANNOUNCEMENT_PADDING_TOP',
                        'suffix' => 'px',
                        'class' => 'fixed-width-sm',
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Bottom spacing', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_ANNOUNCEMENT_PADDING_BOTTOM',
                        'suffix' => 'px',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->trans('From 0 to %max% pixels. Phones show three quarters of it.', ['%max%' => self::MAX_SPACING], 'Modules.Ksorigin.Admin'),
                    ],
                ],
                'submit' => [
                    'title' => $this->trans('Save', [], 'Admin.Actions'),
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
        $helper->submit_action = 'submitKsOriginAnnouncement';
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->tpl_vars = [
            'fields_value' => $this->getFormValues(),
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => (int) $this->context->language->id,
        ];

        return $helper->generateForm([$form]);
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

    private function getSpacing(string $key): int
    {
        $value = (string) Configuration::get($key);

        return $this->isSpacing($value) ? (int) $value : self::DEFAULTS[$key];
    }

    private function isHexColor(string $value): bool
    {
        return (bool) preg_match('/^#[0-9a-f]{6}$/i', $value);
    }

    private function isSpacing(string $value): bool
    {
        return ctype_digit($value) && (int) $value <= self::MAX_SPACING;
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
