{**
 * The alert at the top of the cart's contents, in the cart drawer (_partials/cart-drawer.tpl) and
 * on the cart page (checkout/cart.tpl). Hidden until <ks-cart-contents> in assets/js/cart.js shows
 * PrestaShop's message when it refuses a change, or the element's data-error-text when the
 * request fails.
 *}
<div class="alert alert-with-icon alert-error cart-alert" role="alert" data-cart-alert hidden>
  <span class="cart-alert-message" data-cart-alert-message></span>
  <button class="icon-button cart-alert-close" type="button" data-cart-alert-close aria-label="{l s='Close' d='Shop.Theme.Global'}">
    {include file='_partials/svg-icon.tpl' icon='close' size=16}
  </button>
</div>
