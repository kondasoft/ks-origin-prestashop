{**
 * Product listing: category, search results, brand, supplier, new products, best sellers, and
 * prices drop. Each of these pages looks for its own template (catalog/listing/category.tpl, ...)
 * and uses this one when there is none.
 *
 * $listing holds label (the page title), products, sort_orders, pagination, rendered_facets (the
 * ps_facetedsearch filters), and rendered_active_filters.
 *
 * So far: the title and the grid of product cards. Sorting, filters, and pagination come next.
 *}
{extends file='page.tpl'}

{block name='page_title'}{$listing.label}{/block}

{block name='page_content'}
  {if $listing.products}
    {include file='catalog/_partials/productlist.tpl' products=$listing.products}
  {else}
    <p class="listing-empty">{l s='No products available at the moment' d='Shop.Theme.Catalog'}</p>
  {/if}
{/block}
