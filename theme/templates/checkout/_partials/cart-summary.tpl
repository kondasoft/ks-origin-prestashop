{**
 * The checkout's order summary (checkout/checkout.tpl): the displayCheckoutSummaryTop hook, the
 * products, the promo code, the subtotals, and the total. PrestaShop renders it again when the
 * shopper picks a carrier (index.php?controller=order&ajax=1&action=selectDeliveryOption returns
 * it as `preview`), and its cart refresh renders each part on its own after a cart change;
 * #js-checkout-summary and the js- classes are the places they go.
 *}
<section id="js-checkout-summary" class="checkout-summary-parts">
  {block name='hook_checkout_summary_top'}
    {include file='checkout/_partials/cart-summary-top.tpl' cart=$cart}
  {/block}

  {block name='cart_summary_products'}
    {include file='checkout/_partials/cart-summary-products.tpl' cart=$cart}
  {/block}

  {block name='cart_summary_voucher'}
    {include file='checkout/_partials/cart-voucher.tpl' cart=$cart}
  {/block}

  {block name='cart_summary_subtotals'}
    {include file='checkout/_partials/cart-summary-subtotals.tpl' cart=$cart}
  {/block}

  {block name='cart_summary_totals'}
    {include file='checkout/_partials/cart-summary-totals.tpl' cart=$cart}
  {/block}
</section>
