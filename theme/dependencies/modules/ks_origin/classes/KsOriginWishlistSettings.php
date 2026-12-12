<?php
/** Visibility of Wishlist shortcuts and the signed-in customer's lists from blockwishlist. */
if (!defined('_PS_VERSION_')) {
    exit;
}

class KsOriginWishlistSettings extends KsOriginSettings
{
    public const SUBMIT_ACTION = 'submitKsOriginWishlist';

    protected const DEFAULTS = [
        'KS_ORIGIN_WISHLIST_HEADER' => 1,
        'KS_ORIGIN_WISHLIST_CARDS' => 1,
        'KS_ORIGIN_WISHLIST_PRODUCT' => 1,
    ];

    public static function getVariables(): array
    {
        if (!Module::isEnabled('blockwishlist')) {
            return [];
        }

        return [
            'header' => self::isOn('KS_ORIGIN_WISHLIST_HEADER'),
            'cards' => self::isOn('KS_ORIGIN_WISHLIST_CARDS'),
            'product' => self::isOn('KS_ORIGIN_WISHLIST_PRODUCT'),
        ];
    }

    /** The signed-in customer's lists, read once per request. */
    private static $lists;

    /**
     * The signed-in customer's lists: the list chooser (_partials/wishlist-dialog.tpl) on every
     * page, and the names and sharing links on the My wishlists page.
     */
    public static function getLists(Context $context): array
    {
        if (self::$lists !== null) {
            return self::$lists;
        }

        if (!$context->customer->isLogged() || !Module::isEnabled('blockwishlist')) {
            return self::$lists = [];
        }

        $lists = [];
        foreach (WishList::getAllWishlistsByIdCustomer($context->customer->id) ?: [] as $row) {
            $id = (int) $row['id_wishlist'];
            $lists[] = [
                'id' => $id,
                'name' => $row['name'],
                'count' => (int) $row['nbProducts'],
                // The module's own list page keeps the default list: it creates one only when a
                // customer has none.
                'default' => (bool) $row['default'],
                'url' => $context->link->getModuleLink('blockwishlist', 'view', ['id_wishlist' => $id]),
                'share' => $context->link->getModuleLink('blockwishlist', 'view', ['token' => $row['token']]),
            ];
        }

        return self::$lists = $lists;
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
                    'title' => $this->trans('Wishlist', [], 'Modules.Ksorigin.Admin'),
                    'icon' => 'icon-heart',
                ],
                'description' => $this->trans('Requires the Wishlist module. Customers can still manage their lists in My account when these buttons are hidden.', [], 'Modules.Ksorigin.Admin'),
                'input' => [
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Show in the header', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_WISHLIST_HEADER',
                        'values' => $switchValues,
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Show on product cards', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_WISHLIST_CARDS',
                        'values' => $switchValues,
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Show on product pages and in Quick View', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_WISHLIST_PRODUCT',
                        'values' => $switchValues,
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
