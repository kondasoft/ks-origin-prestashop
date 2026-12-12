{**
 * The product grid and page links of a listing, or a message when no product matches.
 * catalog/listing/product-list.tpl includes it, and PrestaShop renders it on its own
 * ($rendered_products) when <ks-facets> in listing.js loads a filtered, sorted, or other page.
 * When the header search drawer (<ks-predictive-search> in header.js) posts ks_predictive=1
 * to the search page, it renders the compact suggestion links (search-suggestions.tpl) instead.
 *
 * Usage: {include file='catalog/_partials/products.tpl' listing=$listing}
 *}
{if $listing.js_enabled && ($smarty.post.ks_predictive|default:'') === '1'}
  {widget_block name='ks_origin' hook='ksOriginSearch'}
    {include file='catalog/_partials/search-suggestions.tpl' products=$listing.products}
  {/widget_block}
{elseif $listing.products}
  {include file='catalog/_partials/productlist.tpl' products=$listing.products}
  {include file='_partials/pagination.tpl' pagination=$listing.pagination}
{else}
  <p class="listing-empty">{l s='No products available at the moment' d='Shop.Theme.Catalog'}</p>
{/if}
