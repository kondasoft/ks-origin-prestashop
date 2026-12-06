{**
 * Product listing: category, search results, brand, supplier, new products, best sellers, and
 * prices drop. Each of these pages looks for its own template (catalog/listing/category.tpl, ...)
 * and uses this one when there is none.
 *
 * $listing holds label (the page title), products, sort_orders and sort_selected, pagination
 * (total_items, pages, ...), rendered_facets (the ps_facetedsearch filters), and
 * rendered_active_filters.
 *
 * So far: the title, the toolbar (product count and sort menu), the product grid, and the page
 * links. Filters come next.
 *}
{extends file='page.tpl'}

{block name='page_title'}{$listing.label}{/block}

{block name='page_content'}
  {if $listing.products}
    {include file='catalog/_partials/products-top.tpl' listing=$listing}
    {include file='catalog/_partials/productlist.tpl' products=$listing.products}
    {include file='_partials/pagination.tpl' pagination=$listing.pagination}
  {else}
    <p class="listing-empty">{l s='No products available at the moment' d='Shop.Theme.Catalog'}</p>
  {/if}
{/block}
