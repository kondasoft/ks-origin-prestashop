{**
 * Toolbar above the product grid, modeled on the collection toolbar of KS Origin for Shopify: the
 * product count, then the sort menu (a ks-dropdown, see theme.js).
 *
 * Each sort option in $listing.sort_orders has label, url, and current; following its link
 * reloads the listing sorted that way. rel="nofollow" keeps search engines from indexing every
 * sort order.
 *
 * Usage: {include file='catalog/_partials/products-top.tpl' listing=$listing}
 *}
<div class="listing-toolbar">
  <p class="listing-toolbar-count">
    {if $listing.pagination.total_items > 1}
      {l s='There are %product_count% products.' d='Shop.Theme.Catalog' sprintf=['%product_count%' => $listing.pagination.total_items]}
    {elseif $listing.pagination.total_items > 0}
      {l s='There is 1 product.' d='Shop.Theme.Catalog'}
    {/if}
  </p>

  {if $listing.sort_orders}
    <ks-dropdown class="dropdown listing-sort">
      <details class="dropdown-details">
        <summary class="btn btn-sm btn-text-outline dropdown-button">
          {include file='_partials/svg-icon.tpl' icon='sliders' size=16}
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
                {if $sort_order.current}aria-current="true"{/if}
              >{$sort_order.label}</a>
            </li>
          {/foreach}
        </ul>
      </details>
    </ks-dropdown>
  {/if}
</div>
