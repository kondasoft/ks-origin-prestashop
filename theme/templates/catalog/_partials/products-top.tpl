{**
 * Toolbar above the product grid: the product count, the Filters button (when ps_facetedsearch has
 * filters for the page; it opens facets-dialog.tpl), and the sort menu (a ks-dropdown, see
 * theme.js). PrestaShop renders it on its own ($rendered_products_top) when <ks-facets> loads
 * another page of results.
 *
 * The product listing settings ($modules.ks_origin.product_listing, see the ks_origin module) hide
 * each part. A hidden count stays for screen readers: <ks-facets> announces it after each load.
 * With all three hidden, only that count is left, without the toolbar.
 *
 * Each sort option in $listing.sort_orders has label, url, and current; following its link
 * reloads the listing sorted that way. rel="nofollow" keeps search engines from indexing every
 * sort order.
 *
 * Usage: {include file='catalog/_partials/products-top.tpl' listing=$listing}
 *}
{$listing_settings = $modules.ks_origin.product_listing|default:[]}
{$show_count = $listing_settings.show_product_count|default:true}
{$show_filters = ($listing_settings.show_filters|default:true) && $listing.rendered_facets|trim}
{$show_sort = ($listing_settings.show_sort|default:true) && $listing.sort_orders}

<div{if $show_count || $show_filters || $show_sort} class="listing-toolbar"{/if}>
  <p class="listing-toolbar-count{if !$show_count} visually-hidden{/if}" data-facets-count>
    {if $listing.pagination.total_items == 1}
      {l s='1 product' d='Shop.Theme.Catalog'}
    {else}
      {l s='%count% products' d='Shop.Theme.Catalog' sprintf=['%count%' => $listing.pagination.total_items]}
    {/if}
  </p>

  {if $show_filters || $show_sort}
    <div class="listing-toolbar-actions">
      {if $show_filters}
        <button class="btn btn-sm btn-text-outline" type="button" data-toggle="facets-dialog">
          {include file='_partials/svg-icon.tpl' icon='filters' size=16}
          {l s='Filters' d='Shop.Theme.Global'}
        </button>
      {/if}

      {if $show_sort}
        <ks-dropdown class="dropdown listing-sort">
          <details class="dropdown-details">
            <summary class="btn btn-sm btn-text-outline dropdown-button">
              {include file='_partials/svg-icon.tpl' icon='sort' size=16}
              {l s='Sort by' d='Shop.Theme.Global'}
              <span class="visually-hidden">: {if $listing.sort_selected}{$listing.sort_selected}{/if}</span>
              {include file='_partials/svg-icon.tpl' icon='chevron-down' size=14}
            </summary>

            <ul class="dropdown-content dropdown-content-end listing-sort-list" role="list">
              {foreach $listing.sort_orders as $sort_order}
                <li>
                  <a
                    class="listing-sort-option"
                    href="{$sort_order.url}"
                    rel="nofollow"
                    data-facets-link
                    {if $sort_order.current}aria-current="true"{/if}
                  >{$sort_order.label}</a>
                </li>
              {/foreach}
            </ul>
          </details>
        </ks-dropdown>
      {/if}
    </div>
  {/if}
</div>
