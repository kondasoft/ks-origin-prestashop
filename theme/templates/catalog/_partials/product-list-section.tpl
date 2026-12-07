{**
 * A titled row of product cards below the product page's details: the accessories
 * (catalog/product.tpl) and the product modules on displayFooterProduct (their template overrides
 * in modules/). Two columns on phones and tablets, four from 1200px (productlist.tpl).
 *
 * Usage: {include file='catalog/_partials/product-list-section.tpl' title='…' products=$products}
 * Parameters: title (required), products (required), class (extra class for the section)
 *}
{if $products}
  <section class="product-list-section{if !empty($class)} {$class}{/if}">
    <h2 class="product-list-section-title">{$title}</h2>
    {include file='catalog/_partials/productlist.tpl' products=$products}
  </section>
{/if}
