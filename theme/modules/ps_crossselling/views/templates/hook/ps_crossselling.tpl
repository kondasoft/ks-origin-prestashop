{**
 * Cross-selling module: products that customers who ordered this one also ordered, below the
 * product page's details (displayFooterProduct). Shows once the shop has such orders.
 *}
{include
  file='catalog/_partials/product-list-section.tpl'
  title={l s='Customers also bought' d='Shop.Theme.Catalog'}
  products=$products
  class='product-list-section-crossselling'
}
