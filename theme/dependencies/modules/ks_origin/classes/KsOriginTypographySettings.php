<?php
/**
 * The typography settings of the KS Origin theme (Modules > KS Origin > Configure > Typography):
 * heading font and weight, base heading size scale, body font, and base body size scale.
 *
 * ks_origin gives them to every template as $modules.ks_origin.typography (see getVariables()) so
 * _partials/head.tpl preloads only the selected bundled font files, declares @font-face for
 * non-default bundled fonts, and overrides the :root defaults in assets/css/theme.css.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class KsOriginTypographySettings extends KsOriginSettings
{
    public const SUBMIT_ACTION = 'submitKsOriginTypography';

    protected const DEFAULTS = [
        'KS_ORIGIN_FONT_HEADING' => 'assistant',
        'KS_ORIGIN_FONT_HEADING_WEIGHT' => '600',
        'KS_ORIGIN_HEADING_SIZE_SCALE' => 100,
        'KS_ORIGIN_FONT_BODY' => 'assistant',
        'KS_ORIGIN_BODY_SIZE_SCALE' => 100,
    ];

    /**
     * Bundled variable WOFF2 fonts (under theme/assets/fonts/) and system font stacks. Unquoted
     * family names stay valid CSS without quotes so Smarty prints them directly in <style>.
     */
    private const FONTS = [
        'assistant' => [
            'name' => 'Assistant',
            'family' => 'Assistant, system-ui, sans-serif',
            'file' => 'assistant/assistant-latin-wght.woff2',
            'weight' => '200 800',
        ],
        'inter' => [
            'name' => 'Inter',
            'family' => 'Inter, system-ui, sans-serif',
            'file' => 'inter/inter-latin-wght.woff2',
            'weight' => '100 900',
        ],
        'dm-sans' => [
            'name' => 'DM Sans',
            'family' => 'DM Sans, system-ui, sans-serif',
            'file' => 'dm-sans/dm-sans-latin-wght.woff2',
            'weight' => '100 1000',
        ],
        'plus-jakarta-sans' => [
            'name' => 'Plus Jakarta Sans',
            'family' => 'Plus Jakarta Sans, system-ui, sans-serif',
            'file' => 'plus-jakarta-sans/plus-jakarta-sans-latin-wght.woff2',
            'weight' => '200 800',
        ],
        'lora' => [
            'name' => 'Lora',
            'family' => 'Lora, Georgia, serif',
            'file' => 'lora/lora-latin-wght.woff2',
            'weight' => '400 700',
        ],
        'playfair-display' => [
            'name' => 'Playfair Display',
            'family' => 'Playfair Display, Georgia, serif',
            'file' => 'playfair-display/playfair-display-latin-wght.woff2',
            'weight' => '400 900',
        ],
        'system-sans' => [
            'name' => 'System sans',
            'family' => 'system-ui, -apple-system, sans-serif',
            'file' => null,
            'weight' => null,
        ],
        'system-serif' => [
            'name' => 'System serif',
            'family' => 'Georgia, Times New Roman, serif',
            'file' => null,
            'weight' => null,
        ],
    ];

    private const HEADING_WEIGHTS = ['400', '500', '600', '700'];

    private const MIN_HEADING_SCALE = 80;

    private const MAX_HEADING_SCALE = 150;

    private const MIN_BODY_SCALE = 90;

    private const MAX_BODY_SCALE = 110;

    /**
     * preloads (font paths under assets/fonts/), font_faces (non-default bundled fonts needing
     * @font-face in <head>), and css_vars (non-default :root custom properties).
     */
    public static function getVariables(): array
    {
        $fontIds = array_keys(self::FONTS);
        $headingFont = self::getChoice('KS_ORIGIN_FONT_HEADING', $fontIds);
        $headingWeight = self::getChoice('KS_ORIGIN_FONT_HEADING_WEIGHT', self::HEADING_WEIGHTS);
        $headingScale = self::getNumber('KS_ORIGIN_HEADING_SIZE_SCALE', self::MIN_HEADING_SCALE, self::MAX_HEADING_SCALE);
        $bodyFont = self::getChoice('KS_ORIGIN_FONT_BODY', $fontIds);
        $bodyScale = self::getNumber('KS_ORIGIN_BODY_SIZE_SCALE', self::MIN_BODY_SCALE, self::MAX_BODY_SCALE);

        $preloads = [];
        $fontFaces = [];

        foreach (array_unique([$headingFont, $bodyFont]) as $fontId) {
            $font = self::FONTS[$fontId];

            if ($font['file'] === null) {
                continue;
            }

            $preloads[] = $font['file'];

            // Assistant's @font-face is already in theme.css as the fallback.
            if ($fontId !== 'assistant') {
                $fontFaces[] = [
                    'name' => $font['name'],
                    'file' => $font['file'],
                    'weight' => $font['weight'],
                ];
            }
        }

        $cssVars = [];

        if ($headingFont !== self::DEFAULTS['KS_ORIGIN_FONT_HEADING']) {
            $cssVars['--font-heading-family'] = self::FONTS[$headingFont]['family'];
        }

        if ($headingWeight !== self::DEFAULTS['KS_ORIGIN_FONT_HEADING_WEIGHT']) {
            $cssVars['--font-heading-weight'] = $headingWeight;
        }

        if ($headingScale !== self::DEFAULTS['KS_ORIGIN_HEADING_SIZE_SCALE']) {
            $cssVars['--heading-size-scale'] = self::formatScale($headingScale);

            if ($headingScale >= 125) {
                $cssVars['--heading-line-height'] = '1.05';
            } elseif ($headingScale < 100) {
                $cssVars['--heading-line-height'] = '1.25';
            }
        }

        if ($bodyFont !== self::DEFAULTS['KS_ORIGIN_FONT_BODY']) {
            $cssVars['--font-body-family'] = self::FONTS[$bodyFont]['family'];
        }

        if ($bodyScale !== self::DEFAULTS['KS_ORIGIN_BODY_SIZE_SCALE']) {
            $cssVars['--body-size-scale'] = self::formatScale($bodyScale);
        }

        return [
            'preloads' => $preloads,
            'font_faces' => $fontFaces,
            'css_vars' => $cssVars,
        ];
    }

    public function save(): array
    {
        $errors = [];
        $fontIds = array_keys(self::FONTS);
        $headingFont = (string) Tools::getValue('KS_ORIGIN_FONT_HEADING');
        $headingWeight = (string) Tools::getValue('KS_ORIGIN_FONT_HEADING_WEIGHT');
        $bodyFont = (string) Tools::getValue('KS_ORIGIN_FONT_BODY');

        if (!in_array($headingFont, $fontIds, true)
            || !in_array($headingWeight, self::HEADING_WEIGHTS, true)
            || !in_array($bodyFont, $fontIds, true)
        ) {
            $errors[] = $this->trans('Choose each font and weight from its list.', [], 'Modules.Ksorigin.Admin');
        }

        $headingScale = trim((string) Tools::getValue('KS_ORIGIN_HEADING_SIZE_SCALE'));
        $bodyScale = trim((string) Tools::getValue('KS_ORIGIN_BODY_SIZE_SCALE'));

        if (!self::isNumber($headingScale, self::MIN_HEADING_SCALE, self::MAX_HEADING_SCALE)) {
            $errors[] = $this->trans('Enter the base heading size as a whole number from %min% to %max%.', ['%min%' => self::MIN_HEADING_SCALE, '%max%' => self::MAX_HEADING_SCALE], 'Modules.Ksorigin.Admin');
        }

        if (!self::isNumber($bodyScale, self::MIN_BODY_SCALE, self::MAX_BODY_SCALE)) {
            $errors[] = $this->trans('Enter the base body size as a whole number from %min% to %max%.', ['%min%' => self::MIN_BODY_SCALE, '%max%' => self::MAX_BODY_SCALE], 'Modules.Ksorigin.Admin');
        }

        if ($errors) {
            return $errors;
        }

        Configuration::updateValue('KS_ORIGIN_FONT_HEADING', $headingFont);
        Configuration::updateValue('KS_ORIGIN_FONT_HEADING_WEIGHT', $headingWeight);
        Configuration::updateValue('KS_ORIGIN_HEADING_SIZE_SCALE', (int) $headingScale);
        Configuration::updateValue('KS_ORIGIN_FONT_BODY', $bodyFont);
        Configuration::updateValue('KS_ORIGIN_BODY_SIZE_SCALE', (int) $bodyScale);

        return [];
    }

    public function renderForm(): string
    {
        $fonts = [];

        foreach (self::FONTS as $id => $font) {
            $fonts[] = ['id' => $id, 'name' => $font['name']];
        }

        $headingWeights = [
            ['id' => '400', 'name' => $this->trans('Regular (400)', [], 'Modules.Ksorigin.Admin')],
            ['id' => '500', 'name' => $this->trans('Medium (500)', [], 'Modules.Ksorigin.Admin')],
            ['id' => '600', 'name' => $this->trans('Semi-bold (600)', [], 'Modules.Ksorigin.Admin')],
            ['id' => '700', 'name' => $this->trans('Bold (700)', [], 'Modules.Ksorigin.Admin')],
        ];

        $form = [
            'form' => [
                'legend' => [
                    'title' => $this->trans('Typography', [], 'Modules.Ksorigin.Admin'),
                    'icon' => 'icon-font',
                ],
                'description' => $this->trans('Self-hosted fonts and text sizes used across the theme. Only the chosen fonts are loaded.', [], 'Modules.Ksorigin.Admin'),
                'input' => [
                    [
                        'type' => 'select',
                        'label' => $this->trans('Headings font', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_FONT_HEADING',
                        'options' => ['query' => $fonts, 'id' => 'id', 'name' => 'name'],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Headings weight', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_FONT_HEADING_WEIGHT',
                        'options' => ['query' => $headingWeights, 'id' => 'id', 'name' => 'name'],
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Base heading size', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_HEADING_SIZE_SCALE',
                        'suffix' => '%',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->trans('From %min%% to %max%%. Default: 100%.', ['%min%' => self::MIN_HEADING_SCALE, '%max%' => self::MAX_HEADING_SCALE], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Body font', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_FONT_BODY',
                        'options' => ['query' => $fonts, 'id' => 'id', 'name' => 'name'],
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Base body size', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_BODY_SIZE_SCALE',
                        'suffix' => '%',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->trans('From %min%% to %max%%. Default: 100%.', ['%min%' => self::MIN_BODY_SCALE, '%max%' => self::MAX_BODY_SCALE], 'Modules.Ksorigin.Admin'),
                    ],
                ],
                'submit' => [
                    'title' => $this->trans('Save', [], 'Admin.Actions'),
                ],
            ],
        ];

        return $this->generateForm($form);
    }

    // 115 -> '1.15', 120 -> '1.2' (dot decimal regardless of PHP locale)
    private static function formatScale(int $percent): string
    {
        return rtrim(rtrim(sprintf('%.2F', $percent / 100), '0'), '.');
    }
}
