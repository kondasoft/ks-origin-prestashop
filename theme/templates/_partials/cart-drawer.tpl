{**
 * Cart drawer: the cart's contents (checkout/_partials/cart-contents.tpl: its products, and below
 * them the totals, the checkout button, and a View cart link) in a drawer. The layout includes it
 * on every page except the cart and checkout. The header's cart link opens it
 * ([data-toggle="cart-drawer"], with <ks-dialog> in theme.js), and so does Add to cart
 * (assets/js/cart.js); without JavaScript the link goes to the cart page.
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

    {include file='checkout/_partials/cart-contents.tpl' cart=$cart context='drawer'}
  </dialog>
</ks-dialog>
