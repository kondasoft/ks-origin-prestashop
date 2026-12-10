{**
 * New Products module override: renders new arrivals in a horizontal carousel
 * (catalog/_partials/product-list-section.tpl) with a link to all new products.
 *}
{include
  file='catalog/_partials/product-list-section.tpl'
  id='new-products'
  title={l s='New products' d='Modules.Newproducts.Shop'}
  products=$products
  layout='carousel'
  container=true
  view_all_url=$allNewProductsLink
  view_all_label={l s='All new products' d='Modules.Newproducts.Shop'}
  class='product-list-section-new'
}
