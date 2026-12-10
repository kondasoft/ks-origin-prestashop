{**
 * Best Sellers module override: renders best-selling products in a horizontal carousel
 * (catalog/_partials/product-list-section.tpl) with a link to all best sellers.
 *}
{include
  file='catalog/_partials/product-list-section.tpl'
  id='best-sellers'
  title={l s='Best Sellers' d='Modules.Bestsellers.Shop'}
  products=$products
  layout='carousel'
  container=true
  view_all_url=$allBestSellers
  view_all_label={l s='All best sellers' d='Modules.Bestsellers.Shop'}
  class='product-list-section-bestsellers'
}
