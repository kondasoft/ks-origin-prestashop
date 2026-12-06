<?php
/**
 * What the theme's product card (catalog/_partials/miniatures/product.tpl) needs and PrestaShop
 * doesn't give it. ks_origin adds it to each product in a listing as ks_origin
 * (actionPresentProductListing):
 *
 * - brand: the product's brand name, when the card shows brands (KsOriginProductCardSettings) and
 *   the product has one, otherwise null. PrestaShop's listing data has only id_manufacturer.
 * - sold_out: no combination can be ordered: stock management is on, the product's stock (the sum
 *   of its combinations') is 0 or less, and it can't be ordered when out of stock.
 * - from_price: for a product whose combinations don't all cost the same, the lowest final price
 *   (price, formatted) and, when it is reduced, its price before the reduction (regular_price,
 *   formatted, otherwise null). Null for the other products: the card shows PrestaShop's price of
 *   the default combination.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class KsOriginProductCard
{
    /**
     * @param ArrayAccess $product a product presented for a listing
     */
    public static function getData($product): array
    {
        return [
            'brand' => KsOriginProductCardSettings::showsBrand() && !empty($product['id_manufacturer'])
                ? (Manufacturer::getNameById((int) $product['id_manufacturer']) ?: null)
                : null,
            'sold_out' => Configuration::get('PS_STOCK_MANAGEMENT')
                && (int) $product['quantity_all_versions'] <= 0
                && !$product['allow_oosp'],
            'from_price' => $product['id_product_attribute'] ? self::getFromPrice((int) $product['id_product']) : null,
        ];
    }

    /**
     * Prices include tax when the shop shows them with tax.
     *
     * Working out each combination's price is slow, so it first checks whether they can differ at
     * all: only through their price or ecotax impacts, or a specific price (or catalog price rule)
     * for one combination. Most products have neither.
     */
    private static function getFromPrice(int $idProduct): ?array
    {
        $context = Context::getContext();

        if (!self::canCombinationPricesDiffer($idProduct, (int) $context->shop->id)) {
            return null;
        }

        $useTax = !Product::getTaxCalculationMethod((int) $context->cookie->id_customer)
            && Configuration::get('PS_TAX');
        $lowest = null;
        $highest = null;

        foreach (Product::getProductAttributesIds($idProduct) as $combination) {
            $idCombination = (int) $combination['id_product_attribute'];
            $price = Product::getPriceStatic($idProduct, $useTax, $idCombination);

            if ($lowest === null || $price < $lowest['price']) {
                $lowest = [
                    'price' => $price,
                    'regular_price' => Product::getPriceStatic($idProduct, $useTax, $idCombination, 6, null, false, false),
                ];
            }

            $highest = max($highest ?? $price, $price);
        }

        if ($lowest === null || $lowest['price'] == $highest) {
            return null;
        }

        $locale = Tools::getContextLocale($context);
        $currency = $context->currency->iso_code;

        return [
            'price' => $locale->formatPrice($lowest['price'], $currency),
            'regular_price' => $lowest['regular_price'] > $lowest['price']
                ? $locale->formatPrice($lowest['regular_price'], $currency)
                : null,
        ];
    }

    private static function canCombinationPricesDiffer(int $idProduct, int $idShop): bool
    {
        return (bool) Db::getInstance()->getValue(
            'SELECT (MIN(price) <> MAX(price) OR MIN(ecotax) <> MAX(ecotax))
                OR EXISTS (
                    SELECT 1 FROM `' . _DB_PREFIX_ . 'specific_price`
                    WHERE id_product = ' . $idProduct . ' AND id_product_attribute > 0 AND id_shop IN (0, ' . $idShop . ')
                )
            FROM `' . _DB_PREFIX_ . 'product_attribute_shop`
            WHERE id_product = ' . $idProduct . ' AND id_shop = ' . $idShop
        );
    }
}
