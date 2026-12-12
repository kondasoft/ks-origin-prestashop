{**
 * Product listing: category, search results, brand, supplier, new products, best sellers, and
 * prices drop. Each of these pages looks for its own template (catalog/listing/category.tpl, ...)
 * and uses this one when there is none.
 *
 * $listing holds label (the page title), products, sort_orders and sort_selected, pagination
 * (total_items, pages, ...), rendered_facets (the ps_facetedsearch filters), and
 * rendered_active_filters.
 *
 * The toolbar (product count, Filters, and Sort), the active filters, the product grid with its
 * page links, and the Filters drawer. The ks_origin module's product listing settings can hide
 * each part of the toolbar; without Filters there is no Filters drawer either. <ks-facets> in listing.js loads filters, sort orders, and pages
 * without reloading: PrestaShop returns each part rendered again (see products-top.tpl,
 * products.tpl, and the theme's ps_facetedsearch templates), and the [data-facets-*] containers
 * receive them.
 *
 * Modules show content above and below it on the displayHeaderCategory and displayFooterCategory
 * positions. Page templates that extend this one put their own content before the first
 * (product_list_header) and between the listing and the second (product_list_footer).
 *}
{extends file='page.tpl'}

{block name='page_title'}{$listing.label}{/block}

{block name='page_content'}
  {block name='product_list_header'}{/block}

  {hook h='displayHeaderCategory'}

  {if $listing.products || $listing.rendered_active_filters|trim}
    <ks-facets class="listing">
      <div data-facets-top>
        {include file='catalog/_partials/products-top.tpl' listing=$listing}
      </div>

      <div data-facets-active>
        {$listing.rendered_active_filters nofilter}
      </div>

      <div class="listing-products" data-facets-products tabindex="-1">
        {include file='catalog/_partials/products.tpl' listing=$listing}
      </div>

      {if $listing.rendered_facets|trim && ($modules.ks_origin.product_listing.show_filters|default:true)}
        {include file='catalog/_partials/facets-dialog.tpl' listing=$listing}
      {/if}

      <p class="visually-hidden" role="status" data-facets-status></p>
    </ks-facets>
  {else}
    {block name='product_list_empty'}
      <p class="listing-empty">{l s='No products available at the moment' d='Shop.Theme.Catalog'}</p>
    {/block}
  {/if}

  {block name='product_list_footer'}{/block}

  {hook h='displayFooterCategory'}
{/block}
