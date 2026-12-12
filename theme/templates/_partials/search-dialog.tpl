{** Header search drawer. The footer submits the same query to the full listing. Closing the
    drawer clears the query and suggestions (header.js). *}
<ks-dialog>
  <dialog class="dialog drawer drawer-right" id="search-dialog" aria-labelledby="search-dialog-title">
    <div class="dialog-header">
      <h2 class="dialog-title" id="search-dialog-title">{l s='Search' d='Shop.Theme.Catalog'}</h2>
      <button class="icon-button dialog-close" type="button" data-dialog-close aria-label="{l s='Close' d='Shop.Theme.Global'}">
        {include file='_partials/svg-icon.tpl' icon='close'}
      </button>
    </div>
    <ks-predictive-search
      data-min-length="{$search_settings.min_length}"
      data-max-products="{$search_settings.max_products}"
      data-highlight="{if $search_settings.highlight}1{else}0{/if}"
      data-loading="{l s='Searching…' d='Shop.Theme.Catalog'}"
      data-empty="{l s='No matches were found for your search' d='Shop.Theme.Catalog'}"
      data-error="{l s='Suggestions are unavailable. Submit your search to see results.' d='Shop.Theme.Catalog'}"
      data-found="{l s='Search suggestions available' d='Shop.Theme.Catalog'}"
    >
      <div class="dialog-body">
        {include file='_partials/search-form.tpl' form_id='search-drawer-form' query='' predictive=true}
        <p role="status"></p>
        <div class="search-loading" aria-hidden="true" hidden>
          {for $i=1 to $search_settings.max_products}<div></div>{/for}
        </div>
        <div id="search-suggestions"></div>
      </div>
      <div class="dialog-footer" hidden>
        <button
          class="btn btn-accent-solid"
          type="submit"
          form="search-drawer-form"
          data-label-one="{l s='View 1 product' d='Shop.Theme.Catalog'}"
          data-label-other="{l s='View all %count% products' d='Shop.Theme.Catalog'}"
        >
          {l s='View all products' d='Shop.Theme.Catalog'}
        </button>
      </div>
    </ks-predictive-search>
  </dialog>
</ks-dialog>
