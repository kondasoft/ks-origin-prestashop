{**
 * The cart's contents, in the cart drawer (_partials/cart-drawer.tpl) and on the cart page: an
 * alert for PrestaShop's message when it refuses a change (or data-error-text when the request
 * fails), the products (cart-detailed.tpl), and the totals with the checkout button
 * (cart-detailed-totals.tpl), which are hidden while the cart is empty. The drawer adds a View
 * cart link below them.
 *
 * <ks-cart-contents> in assets/js/cart.js changes quantities and removes products without leaving
 * the page, and after each change, here or elsewhere, renders the products and totals again with
 * PrestaShop's cart refresh (data-refresh-url).
 *
 * Usage: {include file='checkout/_partials/cart-contents.tpl' cart=$cart context='drawer'}
 * Parameters: cart (PrestaShop's cart data), context ('drawer' or 'page')
 *}
{$close_label = {l s='Close' d='Shop.Theme.Global'}}
{$error_text = {l s='The cart could not be updated. Please try again.' d='Shop.Theme.Checkout'}}
{$is_drawer = $context == 'drawer'}

<ks-cart-contents
  class="cart-contents"
  data-context="{$context}"
  data-refresh-url="{url entity='cart' params=['ajax' => 1, 'action' => 'refresh']}"
  data-error-text="{$error_text}"
>
  <div class="alert alert-with-icon alert-error cart-alert" role="alert" data-cart-alert hidden>
    <span class="cart-alert-message" data-cart-alert-message></span>
    <button class="icon-button cart-alert-close" type="button" data-cart-alert-close aria-label="{$close_label}">
      {include file='_partials/svg-icon.tpl' icon='close' size=16}
    </button>
  </div>

  <div class="cart-contents-body{if $is_drawer} dialog-body{/if}">
    {include file='checkout/_partials/cart-detailed.tpl' cart=$cart}
  </div>

  <div class="cart-contents-footer{if $is_drawer} dialog-footer{/if}" data-cart-footer{if !$cart.products} hidden{/if}>
    {include file='checkout/_partials/cart-detailed-totals.tpl' cart=$cart}
    {if $is_drawer}
      <a class="btn btn-text-outline btn-sm cart-view-cart" href="{url entity='cart' params=['action' => 'show']}">
        {l s='View cart' d='Shop.Theme.Actions'}
      </a>
    {/if}
  </div>
</ks-cart-contents>
