{** One list chooser for all products, including Quick View, for customers with several lists
    (with one, wishlist.js saves without it). Guests sign in before saving. *}
<ks-dialog>
  <dialog
    class="dialog dialog-modal"
    id="wishlist-dialog"
    aria-labelledby="wishlist-title"
    data-action="{url entity='module' name='blockwishlist' controller='action'}"
    data-loading="{l s='Loading…' d='Shop.Theme.Global'}"
    data-error="{l s='Could not update your wishlists. Please try again.' d='Shop.Theme.Catalog'}"
    data-add="{l s='Add' d='Shop.Theme.Actions'}"
    data-remove="{l s='Remove' d='Shop.Theme.Actions'}"
    data-saved="{l s='Saved to wishlist' d='Shop.Theme.Catalog'}"
    data-save="{l s='Add to wishlist' d='Shop.Theme.Catalog'}"
  >
    <div class="dialog-header">
      <h2 class="dialog-title" id="wishlist-title">{l s='My wishlists' d='Shop.Theme.Customeraccount'}</h2>
      <button class="icon-button dialog-close" type="button" data-dialog-close aria-label="{l s='Close' d='Shop.Theme.Global'}">
        {include file='_partials/svg-icon.tpl' icon='close'}
      </button>
    </div>
    <div class="dialog-body">
      {if $customer.is_logged && !$customer.is_guest}
        {* The customer's lists, so wishlist.js can save at once with one list. *}
        {widget_block name='ks_origin' hook='ksOriginWishlists'}
          {$wishlist_lists = []}
          {foreach $customer_lists as $customer_list}
            {$wishlist_lists[] = ['id' => $customer_list.id, 'name' => $customer_list.name]}
          {/foreach}
          <script type="application/json" data-wishlist-lists>{$wishlist_lists|json_encode nofilter}</script>
        {/widget_block}
        <div class="wishlist-choices" data-wishlist-choices></div>
        <p role="status" class="wishlist-status"></p>
        <a href="{url entity='module' name='blockwishlist' controller='lists'}">{l s='Manage wishlists' d='Shop.Theme.Customeraccount'}</a>
      {else}
        <p>{l s='Sign in to save products to your wishlists.' d='Shop.Theme.Customeraccount'}</p>
        <a class="btn btn-accent-solid" href="{$urls.pages.authentication}" data-wishlist-login>
          {l s='Sign in' d='Shop.Theme.Actions'}
        </a>
      {/if}
    </div>
  </dialog>
  {* Outside the dialog, so the confirmation is read after the dialog closes. *}
  <p class="visually-hidden" role="status" data-wishlist-announcer></p>
</ks-dialog>
