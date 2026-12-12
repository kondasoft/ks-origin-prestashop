{**
 * Viewed Products module: a carousel below the product details (displayFooterProduct), populated
 * from the shopper's recently viewed products cookie.
 *}
{include
  file='catalog/_partials/product-list-section.tpl'
  title={l s='Recently viewed' d='Shop.Theme.Catalog'}
  products=$products
  class='product-list-section-viewed'
  layout='carousel'
  id='product-recently-viewed'
}
