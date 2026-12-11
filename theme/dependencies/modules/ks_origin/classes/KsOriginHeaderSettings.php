<?php
/**
 * The header settings of the KS Origin theme (Modules > KS Origin > Configure > Header): mobile
 * and desktop logo heights, mega menu image ratio, scroll behavior (normal, sticky, reveal),
 * bottom decoration, accent menu links and their color, optional custom colors (empty inherits
 * global colors), and vertical padding.
 *
 * ks_origin gives them to every template as $modules.ks_origin.header (see getVariables()) for
 * _partials/header.tpl.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class KsOriginHeaderSettings extends KsOriginSettings
{
    public const SUBMIT_ACTION = 'submitKsOriginHeader';

    protected const DEFAULTS = [
        'KS_ORIGIN_HEADER_MOBILE_LOGO_HEIGHT' => 30,
        'KS_ORIGIN_HEADER_DESKTOP_LOGO_HEIGHT' => 32,
        'KS_ORIGIN_HEADER_MEGAMENU_IMAGE_RATIO' => 'adapt',
        'KS_ORIGIN_HEADER_BEHAVIOR' => 'sticky',
        'KS_ORIGIN_HEADER_BOTTOM_DECORATION' => 'box-shadow',
        'KS_ORIGIN_HEADER_ACCENT_LINKS' => '',
        'KS_ORIGIN_HEADER_ACCENT_LINKS_COLOR' => '#d21f29',
        'KS_ORIGIN_HEADER_BACKGROUND_COLOR' => '',
        'KS_ORIGIN_HEADER_TEXT_COLOR' => '',
        'KS_ORIGIN_HEADER_ACCENT_COLOR' => '',
        'KS_ORIGIN_HEADER_PADDING_TOP' => 8,
        'KS_ORIGIN_HEADER_PADDING_BOTTOM' => 8,
    ];

    protected const MULTILANG_KEYS = [
        'KS_ORIGIN_HEADER_ACCENT_LINKS',
    ];

    private const IMAGE_RATIOS = ['adapt', 'square', 'landscape', 'portrait'];

    private const BEHAVIORS = ['normal', 'sticky', 'reveal'];

    private const BOTTOM_DECORATIONS = ['none', 'border-bottom', 'box-shadow'];

    private const COLOR_PROPERTIES = [
        'KS_ORIGIN_HEADER_BACKGROUND_COLOR' => '--color-background',
        'KS_ORIGIN_HEADER_TEXT_COLOR' => '--color-text',
        'KS_ORIGIN_HEADER_ACCENT_COLOR' => '--color-accent',
    ];

    private const MIN_LOGO_HEIGHT = 16;

    private const MAX_LOGO_HEIGHT = 80;

    private const MAX_PADDING = 80;

    private const MAX_ACCENT_LINKS_LENGTH = 200;

    /**
     * behavior, bottom_decoration, megamenu_image_ratio, accent_links (lowercased top-level menu
     * link labels to highlight), and css_vars (inline custom properties for <header>, containing
     * only values that differ from header.css defaults or set custom colors).
     */
    public static function getVariables(int $idLang): array
    {
        $mobileLogoHeight = self::getNumber('KS_ORIGIN_HEADER_MOBILE_LOGO_HEIGHT', self::MIN_LOGO_HEIGHT, self::MAX_LOGO_HEIGHT);
        $desktopLogoHeight = self::getNumber('KS_ORIGIN_HEADER_DESKTOP_LOGO_HEIGHT', self::MIN_LOGO_HEIGHT, self::MAX_LOGO_HEIGHT);
        $paddingTop = self::getNumber('KS_ORIGIN_HEADER_PADDING_TOP', 0, self::MAX_PADDING);
        $paddingBottom = self::getNumber('KS_ORIGIN_HEADER_PADDING_BOTTOM', 0, self::MAX_PADDING);

        $cssVars = [];

        if ($mobileLogoHeight !== self::DEFAULTS['KS_ORIGIN_HEADER_MOBILE_LOGO_HEIGHT']) {
            $cssVars['--mobile-logo-height'] = $mobileLogoHeight . 'px';
        }

        if ($desktopLogoHeight !== self::DEFAULTS['KS_ORIGIN_HEADER_DESKTOP_LOGO_HEIGHT']) {
            $cssVars['--desktop-logo-height'] = $desktopLogoHeight . 'px';
        }

        if ($paddingTop !== self::DEFAULTS['KS_ORIGIN_HEADER_PADDING_TOP']) {
            $cssVars['--pt'] = self::pxToRem($paddingTop);
        }

        if ($paddingBottom !== self::DEFAULTS['KS_ORIGIN_HEADER_PADDING_BOTTOM']) {
            $cssVars['--pb'] = self::pxToRem($paddingBottom);
        }

        foreach (self::COLOR_PROPERTIES as $key => $property) {
            $hex = strtolower(trim((string) Configuration::get($key)));

            if (self::isHexColor($hex)) {
                $cssVars[$property] = self::hexToRgb($hex);
            }
        }

        $accentLinksColor = strtolower(trim((string) Configuration::get('KS_ORIGIN_HEADER_ACCENT_LINKS_COLOR')));

        if (self::isHexColor($accentLinksColor) && $accentLinksColor !== self::DEFAULTS['KS_ORIGIN_HEADER_ACCENT_LINKS_COLOR']) {
            $cssVars['--accent-link-color'] = self::hexToRgb($accentLinksColor);
        }

        $rawAccentLinks = (string) Configuration::get('KS_ORIGIN_HEADER_ACCENT_LINKS', $idLang);
        $accentLinks = array_values(array_filter(
            array_map(static fn (string $label): string => mb_strtolower(trim($label), 'UTF-8'), explode(',', $rawAccentLinks)),
            static fn (string $label): bool => $label !== ''
        ));

        return [
            'behavior' => self::getChoice('KS_ORIGIN_HEADER_BEHAVIOR', self::BEHAVIORS),
            'bottom_decoration' => self::getChoice('KS_ORIGIN_HEADER_BOTTOM_DECORATION', self::BOTTOM_DECORATIONS),
            'megamenu_image_ratio' => self::getChoice('KS_ORIGIN_HEADER_MEGAMENU_IMAGE_RATIO', self::IMAGE_RATIOS),
            'accent_links' => $accentLinks,
            'css_vars' => $cssVars,
        ];
    }

    public function save(): array
    {
        $errors = [];
        $choices = [
            'KS_ORIGIN_HEADER_MEGAMENU_IMAGE_RATIO' => self::IMAGE_RATIOS,
            'KS_ORIGIN_HEADER_BEHAVIOR' => self::BEHAVIORS,
            'KS_ORIGIN_HEADER_BOTTOM_DECORATION' => self::BOTTOM_DECORATIONS,
        ];

        foreach ($choices as $key => $values) {
            if (!in_array((string) Tools::getValue($key), $values, true)) {
                $errors['choice'] = $this->trans('Choose each option from its list.', [], 'Modules.Ksorigin.Admin');
            }
        }

        $mobileLogoHeight = trim((string) Tools::getValue('KS_ORIGIN_HEADER_MOBILE_LOGO_HEIGHT'));
        $desktopLogoHeight = trim((string) Tools::getValue('KS_ORIGIN_HEADER_DESKTOP_LOGO_HEIGHT'));

        if (!self::isNumber($mobileLogoHeight, self::MIN_LOGO_HEIGHT, self::MAX_LOGO_HEIGHT)
            || !self::isNumber($desktopLogoHeight, self::MIN_LOGO_HEIGHT, self::MAX_LOGO_HEIGHT)
        ) {
            $errors[] = $this->trans('Enter logo heights as whole numbers of pixels from %min% to %max%.', ['%min%' => self::MIN_LOGO_HEIGHT, '%max%' => self::MAX_LOGO_HEIGHT], 'Modules.Ksorigin.Admin');
        }

        $paddingTop = trim((string) Tools::getValue('KS_ORIGIN_HEADER_PADDING_TOP'));
        $paddingBottom = trim((string) Tools::getValue('KS_ORIGIN_HEADER_PADDING_BOTTOM'));

        if (!self::isNumber($paddingTop, 0, self::MAX_PADDING)
            || !self::isNumber($paddingBottom, 0, self::MAX_PADDING)
        ) {
            $errors[] = $this->trans('Enter the spacing as a whole number of pixels from 0 to %max%.', ['%max%' => self::MAX_PADDING], 'Modules.Ksorigin.Admin');
        }

        $colors = [];

        foreach (array_keys(self::COLOR_PROPERTIES) as $key) {
            $value = strtolower(trim((string) Tools::getValue($key)));

            if ($value !== '' && !self::isHexColor($value)) {
                $errors['color'] = $this->trans('Enter colors as hex codes, such as #0a0a0a, or leave them empty to use the global colors.', [], 'Modules.Ksorigin.Admin');
            }

            $colors[$key] = $value;
        }

        $accentLinksColor = strtolower(trim((string) Tools::getValue('KS_ORIGIN_HEADER_ACCENT_LINKS_COLOR')));

        if (!self::isHexColor($accentLinksColor)) {
            $errors[] = $this->trans('Enter the accent menu links color as a hex code, such as #d21f29.', [], 'Modules.Ksorigin.Admin');
        }

        $accentLinks = [];

        foreach (Language::getIDs(false) as $idLang) {
            $accentLinks[$idLang] = trim((string) Tools::getValue('KS_ORIGIN_HEADER_ACCENT_LINKS_' . $idLang));

            if (mb_strlen($accentLinks[$idLang]) > self::MAX_ACCENT_LINKS_LENGTH) {
                $errors['accent_links'] = $this->trans('Keep the accent menu links under %max% characters.', ['%max%' => self::MAX_ACCENT_LINKS_LENGTH], 'Modules.Ksorigin.Admin');
            }
        }

        if ($errors) {
            return array_values($errors);
        }

        foreach (array_keys($choices) as $key) {
            Configuration::updateValue($key, (string) Tools::getValue($key));
        }

        Configuration::updateValue('KS_ORIGIN_HEADER_MOBILE_LOGO_HEIGHT', (int) $mobileLogoHeight);
        Configuration::updateValue('KS_ORIGIN_HEADER_DESKTOP_LOGO_HEIGHT', (int) $desktopLogoHeight);
        Configuration::updateValue('KS_ORIGIN_HEADER_PADDING_TOP', (int) $paddingTop);
        Configuration::updateValue('KS_ORIGIN_HEADER_PADDING_BOTTOM', (int) $paddingBottom);
        Configuration::updateValue('KS_ORIGIN_HEADER_ACCENT_LINKS', $accentLinks);
        Configuration::updateValue('KS_ORIGIN_HEADER_ACCENT_LINKS_COLOR', $accentLinksColor);

        foreach ($colors as $key => $value) {
            Configuration::updateValue($key, $value);
        }

        return [];
    }

    public function renderForm(): string
    {
        $imageRatios = [
            ['id' => 'adapt', 'name' => $this->trans('Adapt to image', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'square', 'name' => $this->trans('Square (1:1)', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'landscape', 'name' => $this->trans('Landscape (4:3)', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'portrait', 'name' => $this->trans('Portrait (3:4)', [], 'Modules.Ksorigin.Admin')],
        ];
        $behaviors = [
            ['id' => 'normal', 'name' => $this->trans('Normal', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'sticky', 'name' => $this->trans('Sticky', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'reveal', 'name' => $this->trans('Reveal on scroll up', [], 'Modules.Ksorigin.Admin')],
        ];
        $decorations = [
            ['id' => 'none', 'name' => $this->trans('None', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'border-bottom', 'name' => $this->trans('Bottom border', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'box-shadow', 'name' => $this->trans('Box shadow', [], 'Modules.Ksorigin.Admin')],
        ];

        $form = [
            'form' => [
                'legend' => [
                    'title' => $this->trans('Header', [], 'Modules.Ksorigin.Admin'),
                    'icon' => 'icon-bars',
                ],
                'description' => $this->trans('Logo size, scroll behavior, mega menu images, optional colors, and spacing for the site header. Upload the logo in Design > Theme & Logo and edit links in Modules > Main menu.', [], 'Modules.Ksorigin.Admin'),
                'input' => [
                    [
                        'type' => 'text',
                        'label' => $this->trans('Mobile logo height', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_HEADER_MOBILE_LOGO_HEIGHT',
                        'suffix' => 'px',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->trans('From %min% to %max% pixels. Default: 30.', ['%min%' => self::MIN_LOGO_HEIGHT, '%max%' => self::MAX_LOGO_HEIGHT], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Desktop logo height', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_HEADER_DESKTOP_LOGO_HEIGHT',
                        'suffix' => 'px',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->trans('From %min% to %max% pixels. Default: 32.', ['%min%' => self::MIN_LOGO_HEIGHT, '%max%' => self::MAX_LOGO_HEIGHT], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Header behavior', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_HEADER_BEHAVIOR',
                        'options' => ['query' => $behaviors, 'id' => 'id', 'name' => 'name'],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Bottom decoration', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_HEADER_BOTTOM_DECORATION',
                        'options' => ['query' => $decorations, 'id' => 'id', 'name' => 'name'],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Mega menu image aspect ratio', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_HEADER_MEGAMENU_IMAGE_RATIO',
                        'options' => ['query' => $imageRatios, 'id' => 'id', 'name' => 'name'],
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Accent menu links', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_HEADER_ACCENT_LINKS',
                        'lang' => true,
                        'desc' => $this->trans('Top-level menu link labels to highlight, separated by commas (for example: Sale). Leave empty for none.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->trans('Accent menu links color', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_HEADER_ACCENT_LINKS_COLOR',
                        'desc' => $this->trans('The color of the accent menu links. Default: #d21f29 (red).', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->trans('Background color', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_HEADER_BACKGROUND_COLOR',
                        'desc' => $this->trans('Leave empty to use the global background color.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->trans('Text color', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_HEADER_TEXT_COLOR',
                        'desc' => $this->trans('Leave empty to use the global text color.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->trans('Accent color', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_HEADER_ACCENT_COLOR',
                        'desc' => $this->trans('Active menu links and cart count badge. Leave empty to use the global accent color.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Top spacing', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_HEADER_PADDING_TOP',
                        'suffix' => 'px',
                        'class' => 'fixed-width-sm',
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Bottom spacing', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_HEADER_PADDING_BOTTOM',
                        'suffix' => 'px',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->trans('From 0 to %max% pixels. Default: 8. Phones show three quarters of it.', ['%max%' => self::MAX_PADDING], 'Modules.Ksorigin.Admin'),
                    ],
                ],
                'submit' => [
                    'title' => $this->trans('Save', [], 'Admin.Actions'),
                ],
            ],
        ];

        return $this->generateForm($form);
    }

    private static function isHexColor(string $value): bool
    {
        return (bool) preg_match('/^#[0-9a-f]{6}$/i', $value);
    }

    // '#0a0a0a' -> '10 10 10'
    private static function hexToRgb(string $hex): string
    {
        return implode(' ', array_map('hexdec', str_split(substr($hex, 1), 2)));
    }

    // 8 -> '0.5rem' (dot decimal regardless of PHP locale)
    private static function pxToRem(int $px): string
    {
        return rtrim(rtrim(sprintf('%.4F', $px / 16), '0'), '.') . 'rem';
    }
}
