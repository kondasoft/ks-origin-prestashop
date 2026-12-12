{** A reusable product or combination shortcut. Cached cards get their saved state from
    wishlist.js when they join the page, including after filtering and product refreshes.
    Card hearts are always in the markup; product-card.css shows them only when <body> has
    data-wishlist-cards (the theme setting), so cached cards follow the setting. *}
<ks-wishlist-button>
  <button
    type="button"
    class="{if $placement == 'card'}icon-button wishlist-heart{else}btn btn-surface wishlist-product-button{/if}"
    data-wishlist-product="{$product.id_product}"
    data-attribute="{$product.id_product_attribute|default:0}"
    data-name="{$product.name}"
    aria-haspopup="dialog"
  >
    {include file='_partials/svg-icon.tpl' icon='heart' size=20}
    {if $placement != 'card'}
      <span>{l s='Add to wishlist' d='Shop.Theme.Catalog'}</span>
    {/if}
  </button>
</ks-wishlist-button>
