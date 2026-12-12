{**
 * Category Products module: a carousel of other products from the category below the product
 * details (displayFooterProduct). The module sets how many to show.
 *}
{include
  file='catalog/_partials/product-list-section.tpl'
  title={l s='More from this category' d='Shop.Theme.Catalog'}
  products=$products
  class='product-list-section-category'
  layout='carousel'
  id='product-category-products'
}
