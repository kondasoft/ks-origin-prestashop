{**
 * Cart drawer: the cart's contents in a drawer. Below its header, the products
 * (checkout/_partials/cart-detailed.tpl) and the promo code (cart-voucher.tpl) scroll; the
 * footer holds the totals (cart-detailed-totals.tpl), the checkout button
 * (cart-detailed-actions.tpl), and a View cart link, and hides while the cart is empty. The
 * layout includes it on every page except the cart and checkout. The header's cart link opens it
 * ([data-toggle="cart-drawer"], with <ks-dialog> in theme.js), and so does Add to cart
 * (assets/js/cart.js); without JavaScript the link goes to the cart page.
 *
 * <ks-cart-contents> in assets/js/cart.js changes quantities, removes products, and applies and
 * removes promo codes without leaving the page, and after each change, here or elsewhere, renders
 * those parts again with PrestaShop's cart refresh (data-refresh-url).
 *}
{$close_label = {l s='Close' d='Shop.Theme.Global'}}

<ks-dialog>
  <dialog id="cart-drawer" class="dialog drawer drawer-right cart-drawer" aria-labelledby="cart-drawer-title">
    <div class="dialog-header">
      <h2 id="cart-drawer-title" class="dialog-title">{l s='Cart' d='Shop.Theme.Checkout'}</h2>
      <button class="icon-button dialog-close" type="button" data-dialog-close aria-label="{$close_label}">
        {include file='_partials/svg-icon.tpl' icon='close'}
      </button>
    </div>

    <ks-cart-contents
      class="cart-drawer-contents"
      data-refresh-url="{url entity='cart' params=['ajax' => 1, 'action' => 'refresh']}"
      data-error-text="{l s='The cart could not be updated. Please try again.' d='Shop.Theme.Checkout'}"
    >
      {include file='checkout/_partials/cart-alert.tpl'}

      <div class="dialog-body cart-drawer-body">
        {include file='checkout/_partials/cart-detailed.tpl' cart=$cart}
        {include file='checkout/_partials/cart-voucher.tpl' cart=$cart}
      </div>

      <div class="dialog-footer cart-drawer-footer" data-cart-footer{if !$cart.products} hidden{/if}>
        {include file='checkout/_partials/cart-detailed-totals.tpl' cart=$cart}
        {include file='checkout/_partials/cart-detailed-actions.tpl' cart=$cart}
        <a class="btn btn-surface btn-sm cart-view-cart" href="{url entity='cart' params=['action' => 'show']}">
          {l s='View cart' d='Shop.Theme.Actions'}
        </a>
      </div>
    </ks-cart-contents>
  </dialog>
</ks-dialog>
