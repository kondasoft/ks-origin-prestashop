<?php
/**
 * The product listing settings of the KS Origin theme (Modules > KS Origin > Configure > Product
 * listings): which parts of the toolbar above the product grid show on the category, search,
 * brand, supplier, new products, best sellers, and prices drop pages.
 *
 * ks_origin gives them to every template as $modules.ks_origin.product_listing (see
 * getVariables()) for catalog/_partials/products-top.tpl and catalog/listing/product-list.tpl.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class KsOriginProductListingSettings extends KsOriginSettings
{
    public const SUBMIT_ACTION = 'submitKsOriginProductListing';

    protected const DEFAULTS = [
        'KS_ORIGIN_LISTING_SHOW_PRODUCT_COUNT' => 1,
        'KS_ORIGIN_LISTING_SHOW_FILTERS' => 1,
        'KS_ORIGIN_LISTING_SHOW_SORT' => 1,
    ];

    /**
     * show_product_count, show_filters, and show_sort. A setting the shop doesn't have yet shows
     * its part.
     */
    public static function getVariables(): array
    {
        return [
            'show_product_count' => self::isOn('KS_ORIGIN_LISTING_SHOW_PRODUCT_COUNT'),
            'show_filters' => self::isOn('KS_ORIGIN_LISTING_SHOW_FILTERS'),
            'show_sort' => self::isOn('KS_ORIGIN_LISTING_SHOW_SORT'),
        ];
    }

    public function save(): array
    {
        foreach (array_keys(self::DEFAULTS) as $key) {
            if (!in_array(Tools::getValue($key), ['0', '1'], true)) {
                return [$this->trans('Choose Yes or No for each switch.', [], 'Modules.Ksorigin.Admin')];
            }
        }

        foreach (array_keys(self::DEFAULTS) as $key) {
            Configuration::updateValue($key, (int) (bool) Tools::getValue($key));
        }

        return [];
    }

    public function renderForm(): string
    {
        $switchValues = $this->getSwitchValues();

        $form = [
            'form' => [
                'legend' => [
                    'title' => $this->trans('Product listings', [], 'Modules.Ksorigin.Admin'),
                    'icon' => 'icon-list',
                ],
                'description' => $this->trans('The toolbar above the products on category, search, brand, supplier, new products, best sellers, and prices drop pages. Set the number of products per page in Shop Parameters > Product Settings.', [], 'Modules.Ksorigin.Admin'),
                'input' => [
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Show product count', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_LISTING_SHOW_PRODUCT_COUNT',
                        'values' => $switchValues,
                        'desc' => $this->trans('When hidden, screen readers still announce the count after filtering or sorting.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Show filters', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_LISTING_SHOW_FILTERS',
                        'values' => $switchValues,
                        'desc' => $this->trans('The Filters button and drawer, on pages where the Faceted search module has filters (Modules > Faceted search).', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Show sort', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_LISTING_SHOW_SORT',
                        'values' => $switchValues,
                        'desc' => $this->trans('The Sort by menu. Listings without it use the default order of Shop Parameters > Product Settings.', [], 'Modules.Ksorigin.Admin'),
                    ],
                ],
                'submit' => [
                    'title' => $this->trans('Save', [], 'Admin.Actions'),
                ],
            ],
        ];

        return $this->generateForm($form);
    }

    private static function isOn(string $key): bool
    {
        return (bool) Configuration::get($key, null, null, null, self::DEFAULTS[$key]);
    }
}
