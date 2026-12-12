{** Product search shared by the header drawer and the full results page.
    GET replaces the action's query string, so keep the controller for shops without friendly URLs. *}
<form class="product-search" role="search" action="{$urls.pages.search}" method="get" id="{$form_id}">
  <input type="hidden" name="controller" value="search">
  <input
    class="input"
    type="search"
    name="s"
    value="{$query}"
    aria-label="{l s='Search our catalog' d='Shop.Theme.Catalog'}"
    placeholder="{l s='Search our catalog' d='Shop.Theme.Catalog'}"
    {if $predictive}autocomplete="off" autofocus aria-controls="search-suggestions"{/if}
    required
  >
  {if $predictive}
    <button class="icon-button search-clear" type="button" hidden aria-label="{l s='Clear search' d='Shop.Theme.Catalog'}">
      {include file='_partials/svg-icon.tpl' icon='close' size=16}
    </button>
  {/if}
  <button class="icon-button" type="submit" aria-label="{l s='Search' d='Shop.Theme.Catalog'}">
    {include file='_partials/svg-icon.tpl' icon='search'}
  </button>
</form>
