{**
 * Filters drawer: the filter groups from ps_facetedsearch ($listing.rendered_facets, see the
 * theme's modules/ps_facetedsearch/views/templates/front/catalog/facets.tpl), a button that closes
 * the drawer on the results, and a Clear all link shown while any filter is active. The toolbar's
 * Filters button ([data-toggle="facets-dialog"]) opens it; <ks-dialog> in theme.js runs it, and
 * <ks-facets> replaces the groups and updates the button's count and Clear all link after each
 * change.
 *
 * Usage: {include file='catalog/_partials/facets-dialog.tpl' listing=$listing}
 *}
<ks-dialog>
  <dialog id="facets-dialog" class="dialog drawer drawer-right facets-dialog" aria-labelledby="facets-dialog-title">
    <div class="dialog-header">
      <h2 id="facets-dialog-title" class="dialog-title">{l s='Filters' d='Shop.Theme.Global'}</h2>
      <button class="icon-button dialog-close" type="button" data-dialog-close aria-label="{l s='Close' d='Shop.Theme.Global'}">
        {include file='_partials/svg-icon.tpl' icon='close'}
      </button>
    </div>

    <div class="dialog-body facets-body" data-facets-groups>
      {$listing.rendered_facets nofilter}
    </div>

    <div class="dialog-footer facets-actions">
      <button
        class="btn btn-accent-solid"
        type="button"
        data-dialog-close
        data-facets-show
        data-label-one="{l s='Show 1 product' d='Shop.Theme.Catalog'}"
        data-label-other="{l s='Show %count% products' d='Shop.Theme.Catalog'}"
      >
        {if $listing.pagination.total_items == 1}
          {l s='Show 1 product' d='Shop.Theme.Catalog'}
        {else}
          {l s='Show %count% products' d='Shop.Theme.Catalog' sprintf=['%count%' => $listing.pagination.total_items]}
        {/if}
      </button>

      <a class="btn btn-surface" href="" rel="nofollow" data-facets-link data-facets-clear hidden>
        {l s='Clear all' d='Shop.Theme.Actions'}
      </a>
    </div>
  </dialog>
</ks-dialog>
