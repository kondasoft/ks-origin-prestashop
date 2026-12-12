{**
 * Cross-selling module: a carousel below the product details (displayFooterProduct), populated
 * from other products customers bought in the same orders.
 *}
{include
  file='catalog/_partials/product-list-section.tpl'
  title={l s='Customers also bought' d='Shop.Theme.Catalog'}
  products=$products
  class='product-list-section-crossselling'
  layout='carousel'
  id='product-crossselling'
}
