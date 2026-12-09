{**
 * Subtotals in the checkout's order summary (cart-summary.tpl): the products, the discount, gift
 * wrapping, and shipping once a carrier is chosen (PrestaShop leaves a subtotal's value empty when
 * it has none). The tax shows with the total (cart-summary-totals.tpl). PrestaShop's cart refresh
 * renders it on its own (cart_summary_subtotals_container), and <ks-cart-contents> in
 * assets/js/cart.js swaps it in.
 *}
<div class="cart-summary checkout-summary-subtotals js-cart-summary-subtotals-container">
  {foreach $cart.subtotals as $subtotal}
    {if $subtotal && $subtotal.value|count_characters > 0 && $subtotal.type !== 'tax'}
      <p class="cart-summary-line checkout-summary-line-{$subtotal.type}" id="cart-subtotal-{$subtotal.type}">
        <span>{$subtotal.label}</span>
        <span>{if $subtotal.type == 'discount'}-{/if}{$subtotal.value}</span>
      </p>
    {/if}
  {/foreach}
</div>
