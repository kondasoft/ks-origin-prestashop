{**
 * Viewed Products module: the other products the shopper looked at recently (kept in their
 * cookie), below the product page's details (displayFooterProduct).
 *}
{include
  file='catalog/_partials/product-list-section.tpl'
  title={l s='Recently viewed' d='Shop.Theme.Catalog'}
  products=$products
  class='product-list-section-viewed'
}
