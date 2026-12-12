<?php
/**
 * Search drawer settings in Modules > KS Origin > Configure. The full product listing
 * keeps the shop's own page size and product card settings.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class KsOriginSearchSettings extends KsOriginSettings
{
    public const SUBMIT_ACTION = 'submitKsOriginSearch';
    private const MAX_RESULTS = 10;

    protected const DEFAULTS = [
        'KS_ORIGIN_SEARCH_ENABLED' => 1,
        'KS_ORIGIN_SEARCH_SHOW_CATEGORIES' => 1,
        'KS_ORIGIN_SEARCH_SHOW_PAGES' => 1,
        'KS_ORIGIN_SEARCH_MAX_PRODUCTS' => 4,
        'KS_ORIGIN_SEARCH_MAX_CATEGORIES' => 3,
        'KS_ORIGIN_SEARCH_MAX_PAGES' => 3,
        'KS_ORIGIN_SEARCH_SHOW_RATINGS' => 1,
        'KS_ORIGIN_SEARCH_HIGHLIGHT' => 1,
    ];

    public static function getVariables(): array
    {
        return [
            'enabled' => self::isOn('KS_ORIGIN_SEARCH_ENABLED'),
            'show_categories' => self::isOn('KS_ORIGIN_SEARCH_SHOW_CATEGORIES'),
            'show_pages' => self::isOn('KS_ORIGIN_SEARCH_SHOW_PAGES'),
            'max_products' => self::getNumber('KS_ORIGIN_SEARCH_MAX_PRODUCTS', 1, self::MAX_RESULTS),
            'max_categories' => self::getNumber('KS_ORIGIN_SEARCH_MAX_CATEGORIES', 1, self::MAX_RESULTS),
            'max_pages' => self::getNumber('KS_ORIGIN_SEARCH_MAX_PAGES', 1, self::MAX_RESULTS),
            'show_ratings' => self::isOn('KS_ORIGIN_SEARCH_SHOW_RATINGS'),
            'highlight' => self::isOn('KS_ORIGIN_SEARCH_HIGHLIGHT'),
            'min_length' => max(1, (int) Configuration::get('PS_SEARCH_MINWORDLEN')),
        ];
    }

    public function save(): array
    {
        $values = [];
        foreach (array_keys(self::DEFAULTS) as $key) {
            $value = Tools::getValue($key);
            if (str_starts_with($key, 'KS_ORIGIN_SEARCH_MAX_')) {
                if (!is_string($value) || !self::isNumber($value, 1, self::MAX_RESULTS)) {
                    return [$this->trans('Choose a result limit between 1 and %max%.', ['%max%' => self::MAX_RESULTS], 'Modules.Ksorigin.Admin')];
                }
            } elseif (!in_array($value, ['0', '1'], true)) {
                return [$this->trans('Choose Yes or No for each switch.', [], 'Modules.Ksorigin.Admin')];
            }
            $values[$key] = (int) $value;
        }

        foreach ($values as $key => $value) {
            Configuration::updateValue($key, $value);
        }

        return [];
    }

    public function renderForm(): string
    {
        $switch = ['type' => 'switch', 'values' => $this->getSwitchValues()];
        $limits = [];
        foreach (range(1, self::MAX_RESULTS) as $number) {
            $limits[] = ['id' => $number, 'name' => $number];
        }
        $limit = [
            'type' => 'select',
            'class' => 'fixed-width-sm',
            'options' => ['query' => $limits, 'id' => 'id', 'name' => 'name'],
        ];

        return $this->generateForm([
            'form' => [
                'legend' => [
                    'title' => $this->trans('Search', [], 'Modules.Ksorigin.Admin'),
                    'icon' => 'icon-search',
                ],
                'description' => $this->trans('Choose what appears as customers type in the search drawer. For product suggestions only, turn off categories and CMS pages.', [], 'Modules.Ksorigin.Admin'),
                'input' => [
                    $switch + [
                        'name' => 'KS_ORIGIN_SEARCH_ENABLED',
                        'label' => $this->trans('Enable predictive search', [], 'Modules.Ksorigin.Admin'),
                        'desc' => $this->trans('When disabled, the header search icon opens the search page.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    $switch + [
                        'name' => 'KS_ORIGIN_SEARCH_SHOW_CATEGORIES',
                        'label' => $this->trans('Show categories', [], 'Modules.Ksorigin.Admin'),
                    ],
                    $switch + [
                        'name' => 'KS_ORIGIN_SEARCH_SHOW_PAGES',
                        'label' => $this->trans('Show CMS pages', [], 'Modules.Ksorigin.Admin'),
                    ],
                    $limit + [
                        'name' => 'KS_ORIGIN_SEARCH_MAX_PRODUCTS',
                        'label' => $this->trans('Maximum products', [], 'Modules.Ksorigin.Admin'),
                    ],
                    $limit + [
                        'name' => 'KS_ORIGIN_SEARCH_MAX_CATEGORIES',
                        'label' => $this->trans('Maximum categories', [], 'Modules.Ksorigin.Admin'),
                    ],
                    $limit + [
                        'name' => 'KS_ORIGIN_SEARCH_MAX_PAGES',
                        'label' => $this->trans('Maximum CMS pages', [], 'Modules.Ksorigin.Admin'),
                    ],
                    $switch + [
                        'name' => 'KS_ORIGIN_SEARCH_SHOW_RATINGS',
                        'label' => $this->trans('Show product ratings', [], 'Modules.Ksorigin.Admin'),
                    ],
                    $switch + [
                        'name' => 'KS_ORIGIN_SEARCH_HIGHLIGHT',
                        'label' => $this->trans('Highlight matching terms', [], 'Modules.Ksorigin.Admin'),
                    ],
                ],
                'submit' => ['title' => $this->trans('Save', [], 'Admin.Actions')],
            ],
        ]);
    }

    private static function isOn(string $key): bool
    {
        return (bool) Configuration::get($key, null, null, null, self::DEFAULTS[$key]);
    }
}
