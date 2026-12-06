{**
 * Active filters above the product grid: one chip per filter that removes it, then Clear all.
 * Overrides ps_facetedsearch's template; the module renders it into
 * $listing.rendered_active_filters, and renders nothing when no filter is active.
 *
 * Each of $activeFilters has facetLabel, label, and nextEncodedFacetsURL (the listing URL without
 * that filter). <ks-facets> in listing.js loads the links in place.
 *}
{if $activeFilters|count}
  <div class="active-filters">
    <h2 class="visually-hidden">{l s='Active filters' d='Shop.Theme.Global'}</h2>
    <ul class="active-filters-list" role="list">
      {foreach $activeFilters as $filter}
        <li>
          <a class="active-filter" href="{$filter.nextEncodedFacetsURL}" rel="nofollow" data-facets-link>
            <span class="visually-hidden">{l s='Remove filter' d='Shop.Theme.Actions'}:</span>
            {$filter.facetLabel}: {$filter.label}
            {include file='_partials/svg-icon.tpl' icon='close' size=14}
          </a>
        </li>
      {/foreach}
      <li>
        <a class="active-filters-clear" href="{$clear_all_link}" rel="nofollow" data-facets-link>
          {l s='Clear all' d='Shop.Theme.Actions'}
        </a>
      </li>
    </ul>
  </div>
{/if}
