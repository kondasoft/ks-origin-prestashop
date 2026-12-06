<?php
/**
 * The global color settings of the KS Origin theme (Modules > KS Origin > Configure > Colors):
 * background, text, surface, and accent.
 *
 * ks_origin gives the non-default colors to every template as $modules.ks_origin.colors (see
 * getVariables()), mapped to CSS custom properties in space-separated RGB so _partials/head.tpl
 * overrides the :root defaults in assets/css/theme.css.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class KsOriginColorSettings extends KsOriginSettings
{
    public const SUBMIT_ACTION = 'submitKsOriginColors';

    protected const DEFAULTS = [
        'KS_ORIGIN_COLOR_BACKGROUND' => '#ffffff',
        'KS_ORIGIN_COLOR_TEXT' => '#0a0a0a',
        'KS_ORIGIN_COLOR_SURFACE' => '#f6f6f6',
        'KS_ORIGIN_COLOR_ACCENT' => '#0069a9',
    ];

    /**
     * CSS custom property in assets/css/theme.css for each Configuration key.
     */
    private const CSS_PROPERTIES = [
        'KS_ORIGIN_COLOR_BACKGROUND' => '--color-background',
        'KS_ORIGIN_COLOR_TEXT' => '--color-text',
        'KS_ORIGIN_COLOR_SURFACE' => '--color-surface',
        'KS_ORIGIN_COLOR_ACCENT' => '--color-accent',
    ];

    /**
     * CSS custom properties to override on :root (space-separated RGB, e.g. '0 105 169'), only for
     * colors that differ from the defaults in theme.css. Empty when all four use the defaults.
     */
    public static function getVariables(): array
    {
        $overrides = [];

        foreach (self::CSS_PROPERTIES as $key => $property) {
            $hex = self::getColor($key);

            if ($hex !== self::DEFAULTS[$key]) {
                $overrides[$property] = self::hexToRgb($hex);
            }
        }

        return $overrides;
    }

    public function save(): array
    {
        $colors = [];

        foreach (array_keys(self::DEFAULTS) as $key) {
            $value = strtolower(trim((string) Tools::getValue($key)));

            if (!self::isHexColor($value)) {
                return [$this->trans('Enter colors as hex codes, such as #0a0a0a.', [], 'Modules.Ksorigin.Admin')];
            }

            $colors[$key] = $value;
        }

        foreach ($colors as $key => $value) {
            Configuration::updateValue($key, $value);
        }

        return [];
    }

    public function renderForm(): string
    {
        $form = [
            'form' => [
                'legend' => [
                    'title' => $this->trans('Colors', [], 'Modules.Ksorigin.Admin'),
                    'icon' => 'icon-tint',
                ],
                'description' => $this->trans('Global colors used across the theme. Modules with their own color settings, such as the announcement bar, are configured separately.', [], 'Modules.Ksorigin.Admin'),
                'input' => [
                    [
                        'type' => 'color',
                        'label' => $this->trans('Background', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_COLOR_BACKGROUND',
                        'desc' => $this->trans('Page background. Default: %default%.', ['%default%' => self::DEFAULTS['KS_ORIGIN_COLOR_BACKGROUND']], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->trans('Text', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_COLOR_TEXT',
                        'desc' => $this->trans('Body text, headings, and borders. Default: %default%.', ['%default%' => self::DEFAULTS['KS_ORIGIN_COLOR_TEXT']], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->trans('Surface', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_COLOR_SURFACE',
                        'desc' => $this->trans('Light panels, cards, and subtle backgrounds. Default: %default%.', ['%default%' => self::DEFAULTS['KS_ORIGIN_COLOR_SURFACE']], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->trans('Accent', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_COLOR_ACCENT',
                        'desc' => $this->trans('Primary buttons, active links, and highlights. Default: %default%.', ['%default%' => self::DEFAULTS['KS_ORIGIN_COLOR_ACCENT']], 'Modules.Ksorigin.Admin'),
                    ],
                ],
                'submit' => [
                    'title' => $this->trans('Save', [], 'Admin.Actions'),
                ],
            ],
        ];

        return $this->generateForm($form);
    }

    private static function getColor(string $key): string
    {
        $value = strtolower((string) Configuration::get($key));

        return self::isHexColor($value) ? $value : self::DEFAULTS[$key];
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
}
