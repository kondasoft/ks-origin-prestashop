{**
 * The products in the checkout's order summary (cart-summary.tpl), one line each
 * (cart-summary-product-line.tpl). PrestaShop's cart refresh renders it on its own
 * (cart_summary_products), and <ks-cart-contents> in assets/js/cart.js swaps it in.
 *}
<div class="checkout-summary-products js-cart-summary-products">
  <ul class="checkout-summary-items" role="list" aria-label="{l s='Products' d='Shop.Theme.Catalog'}">
    {foreach $cart.products as $product}
      {include file='checkout/_partials/cart-summary-product-line.tpl' product=$product}
    {/foreach}
  </ul>
</div>
