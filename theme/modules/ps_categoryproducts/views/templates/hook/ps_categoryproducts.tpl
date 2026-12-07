{**
 * Category Products module: other products from the product's category, below the product page's
 * details (displayFooterProduct). The module chooses them and how many (Modules > Products in
 * the same category > Configure).
 *}
{include
  file='catalog/_partials/product-list-section.tpl'
  title={l s='More from this category' d='Shop.Theme.Catalog'}
  products=$products
  class='product-list-section-category'
}
