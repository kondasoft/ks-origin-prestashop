{**
 * Grid of product cards (catalog/_partials/miniatures/product.tpl), modeled on the product grid of
 * KS Origin for Shopify: 2 columns on phones and tablets, 4 from 1200px. Used by the listing pages
 * and, through their template overrides, by the product modules.
 *
 * Usage: {include file='catalog/_partials/productlist.tpl' products=$listing.products}
 * Parameters: products (required), class (extra class for the list)
 *}
<ul class="product-grid{if !empty($class)} {$class}{/if}" role="list">
  {foreach $products as $product}
    <li class="product-grid-item">
      {include file='catalog/_partials/miniatures/product.tpl' product=$product}
    </li>
  {/foreach}
</ul>
