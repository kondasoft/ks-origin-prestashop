<?php
/**
 * The layout and border settings of the KS Origin theme (Modules > KS Origin > Configure > Layout
 * & borders): container width, border opacity and radius, divider line style, and product grid
 * columns on mobile and desktop.
 *
 * ks_origin merges its non-default CSS custom properties (see getVariables()) into
 * $modules.ks_origin.css_vars so _partials/head.tpl overrides the :root defaults in theme.css.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class KsOriginLayoutSettings extends KsOriginSettings
{
    public const SUBMIT_ACTION = 'submitKsOriginLayout';

    protected const DEFAULTS = [
        'KS_ORIGIN_CONTAINER_WIDTH' => '1440',
        'KS_ORIGIN_BORDER_OPACITY' => 20,
        'KS_ORIGIN_BORDER_RADIUS' => 5,
        'KS_ORIGIN_DIVIDER_STYLE' => 'dotted',
        'KS_ORIGIN_GRID_COLUMNS_MOBILE' => '2',
        'KS_ORIGIN_GRID_COLUMNS_DESKTOP' => '4',
    ];

    private const CONTAINER_WIDTHS = ['1440', '1920', '2400'];

    private const DIVIDER_STYLES = ['dotted', 'solid', 'dashed'];

    private const MOBILE_COLUMNS = ['1', '2'];

    private const DESKTOP_COLUMNS = ['3', '4', '5'];

    private const MAX_BORDER_RADIUS = 40;

    /**
     * Non-default :root CSS custom properties for layout, borders, and product grid columns.
     */
    public static function getVariables(): array
    {
        $containerWidth = self::getChoice('KS_ORIGIN_CONTAINER_WIDTH', self::CONTAINER_WIDTHS);
        $borderOpacity = self::getNumber('KS_ORIGIN_BORDER_OPACITY', 0, 100);
        $borderRadius = self::getNumber('KS_ORIGIN_BORDER_RADIUS', 0, self::MAX_BORDER_RADIUS);
        $dividerStyle = self::getChoice('KS_ORIGIN_DIVIDER_STYLE', self::DIVIDER_STYLES);
        $gridMobile = self::getChoice('KS_ORIGIN_GRID_COLUMNS_MOBILE', self::MOBILE_COLUMNS);
        $gridDesktop = self::getChoice('KS_ORIGIN_GRID_COLUMNS_DESKTOP', self::DESKTOP_COLUMNS);

        $cssVars = [];

        if ($containerWidth !== self::DEFAULTS['KS_ORIGIN_CONTAINER_WIDTH']) {
            $cssVars['--container-width'] = $containerWidth . 'px';
        }

        if ($borderOpacity !== self::DEFAULTS['KS_ORIGIN_BORDER_OPACITY']) {
            $cssVars['--border-opacity'] = $borderOpacity . '%';
        }

        if ($borderRadius !== self::DEFAULTS['KS_ORIGIN_BORDER_RADIUS']) {
            $cssVars['--border-radius'] = $borderRadius . 'px';
        }

        if ($dividerStyle !== self::DEFAULTS['KS_ORIGIN_DIVIDER_STYLE']) {
            $cssVars['--divider-style'] = $dividerStyle;
        }

        if ($gridMobile !== self::DEFAULTS['KS_ORIGIN_GRID_COLUMNS_MOBILE']) {
            $cssVars['--product-grid-columns-mobile'] = $gridMobile;
        }

        if ($gridDesktop !== self::DEFAULTS['KS_ORIGIN_GRID_COLUMNS_DESKTOP']) {
            $cssVars['--product-grid-columns-desktop'] = $gridDesktop;
        }

        return $cssVars;
    }

    public function save(): array
    {
        $errors = [];
        $choices = [
            'KS_ORIGIN_CONTAINER_WIDTH' => self::CONTAINER_WIDTHS,
            'KS_ORIGIN_DIVIDER_STYLE' => self::DIVIDER_STYLES,
            'KS_ORIGIN_GRID_COLUMNS_MOBILE' => self::MOBILE_COLUMNS,
            'KS_ORIGIN_GRID_COLUMNS_DESKTOP' => self::DESKTOP_COLUMNS,
        ];

        foreach ($choices as $key => $values) {
            if (!in_array((string) Tools::getValue($key), $values, true)) {
                $errors['choice'] = $this->trans('Choose each option from its list.', [], 'Modules.Ksorigin.Admin');
            }
        }

        $borderOpacity = trim((string) Tools::getValue('KS_ORIGIN_BORDER_OPACITY'));
        $borderRadius = trim((string) Tools::getValue('KS_ORIGIN_BORDER_RADIUS'));

        if (!self::isNumber($borderOpacity, 0, 100)) {
            $errors[] = $this->trans('Enter the border opacity as a whole number from 0 to 100.', [], 'Modules.Ksorigin.Admin');
        }

        if (!self::isNumber($borderRadius, 0, self::MAX_BORDER_RADIUS)) {
            $errors[] = $this->trans('Enter the border radius as a whole number of pixels from 0 to %max%.', ['%max%' => self::MAX_BORDER_RADIUS], 'Modules.Ksorigin.Admin');
        }

        if ($errors) {
            return array_values($errors);
        }

        foreach (array_keys($choices) as $key) {
            Configuration::updateValue($key, (string) Tools::getValue($key));
        }

        Configuration::updateValue('KS_ORIGIN_BORDER_OPACITY', (int) $borderOpacity);
        Configuration::updateValue('KS_ORIGIN_BORDER_RADIUS', (int) $borderRadius);

        return [];
    }

    public function renderForm(): string
    {
        $containerWidths = [
            ['id' => '1440', 'name' => $this->trans('Narrow (1440px)', [], 'Modules.Ksorigin.Admin')],
            ['id' => '1920', 'name' => $this->trans('Normal (1920px)', [], 'Modules.Ksorigin.Admin')],
            ['id' => '2400', 'name' => $this->trans('Wide (2400px)', [], 'Modules.Ksorigin.Admin')],
        ];
        $dividerStyles = [
            ['id' => 'dotted', 'name' => $this->trans('Dotted', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'solid', 'name' => $this->trans('Solid', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'dashed', 'name' => $this->trans('Dashed', [], 'Modules.Ksorigin.Admin')],
        ];
        $mobileColumns = [
            ['id' => '1', 'name' => '1'],
            ['id' => '2', 'name' => '2'],
        ];
        $desktopColumns = [
            ['id' => '3', 'name' => '3'],
            ['id' => '4', 'name' => '4'],
            ['id' => '5', 'name' => '5'],
        ];

        $form = [
            'form' => [
                'legend' => [
                    'title' => $this->trans('Layout & borders', [], 'Modules.Ksorigin.Admin'),
                    'icon' => 'icon-columns',
                ],
                'description' => $this->trans('Page width, border appearance, and product grid columns across the storefront.', [], 'Modules.Ksorigin.Admin'),
                'input' => [
                    [
                        'type' => 'select',
                        'label' => $this->trans('Container width', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_CONTAINER_WIDTH',
                        'options' => ['query' => $containerWidths, 'id' => 'id', 'name' => 'name'],
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Border opacity', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_BORDER_OPACITY',
                        'suffix' => '%',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->trans('From 0% (no borders) to 100%. Default: 20%.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Border radius', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_BORDER_RADIUS',
                        'suffix' => 'px',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->trans('From 0 to %max% pixels for buttons, inputs, and cards. Default: 5.', ['%max%' => self::MAX_BORDER_RADIUS], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Divider style', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_DIVIDER_STYLE',
                        'options' => ['query' => $dividerStyles, 'id' => 'id', 'name' => 'name'],
                        'desc' => $this->trans('Line style for collapsible panels and filter groups.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Product grid columns (mobile)', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_GRID_COLUMNS_MOBILE',
                        'options' => ['query' => $mobileColumns, 'id' => 'id', 'name' => 'name'],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Product grid columns (desktop)', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_GRID_COLUMNS_DESKTOP',
                        'options' => ['query' => $desktopColumns, 'id' => 'id', 'name' => 'name'],
                    ],
                ],
                'submit' => [
                    'title' => $this->trans('Save', [], 'Admin.Actions'),
                ],
            ],
        ];

        return $this->generateForm($form);
    }
}
