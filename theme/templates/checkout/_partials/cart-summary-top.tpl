{**
 * Top of the checkout's order summary (cart-summary.tpl): the displayCheckoutSummaryTop hook,
 * hidden while no module shows anything there. PrestaShop's cart refresh renders it on its own
 * (cart_summary_top), and <ks-cart-contents> in assets/js/cart.js swaps it in.
 *}
{capture name='checkout_summary_top'}{hook h='displayCheckoutSummaryTop'}{/capture}
<div class="checkout-summary-top js-cart-summary-top"{if !$smarty.capture.checkout_summary_top|trim} hidden{/if}>
  {$smarty.capture.checkout_summary_top nofilter}
</div>
