{**
 * Specials (On sale) module override: renders discounted products in a horizontal carousel
 * (catalog/_partials/product-list-section.tpl) with a link to all sale products.
 *}
{include
  file='catalog/_partials/product-list-section.tpl'
  id='special-products'
  title={l s='On sale' d='Modules.Specials.Shop'}
  products=$products
  layout='carousel'
  container=true
  view_all_url=$allSpecialProductsLink
  view_all_label={l s='All sale products' d='Modules.Specials.Shop'}
  class='product-list-section-specials'
}
