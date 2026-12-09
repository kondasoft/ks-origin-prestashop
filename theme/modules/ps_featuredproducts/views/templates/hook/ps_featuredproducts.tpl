{**
 * Featured products module: the products of the home category (Modules > Featured products >
 * Configure) as a titled row of product cards, on the hooks a merchant attaches it to in Design >
 * Positions (the theme takes it off the order confirmation, where PrestaShop puts it).
 *}
{include
  file='catalog/_partials/product-list-section.tpl'
  title={l s='Our Products' d='Modules.Featuredproducts.Shop'}
  products=$products
  class='product-list-section-featured'
}
