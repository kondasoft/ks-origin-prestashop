{**
 * Total of the checkout's order summary (cart-summary.tpl). When the shop shows prices without
 * tax, the total without tax, then the total with tax; otherwise the total, with the tax label if
 * the country shows taxes. Then the tax amount, when PrestaShop gives it. PrestaShop's cart
 * refresh renders it on its own (cart_summary_totals), and <ks-cart-contents> in assets/js/cart.js
 * swaps it in; data-cart-summary-total is the amount the summary's toggle shows
 * (assets/js/checkout.js).
 *}
<div class="cart-summary checkout-summary-totals js-cart-summary-totals">
  {block name='cart_summary_total'}
    {if !$configuration.display_prices_tax_incl && $configuration.taxes_enabled}
      <p class="cart-summary-line">
        <span>{$cart.totals.total.label} {$cart.labels.tax_short}</span>
        <span>{$cart.totals.total.value}</span>
      </p>
      <p class="cart-summary-line checkout-summary-total">
        <span>{$cart.totals.total_including_tax.label}</span>
        <span data-cart-summary-total>{include file='checkout/_partials/cart-summary-total-value.tpl' cart=$cart}</span>
      </p>
    {else}
      <p class="cart-summary-line checkout-summary-total">
        <span>{$cart.totals.total.label}{if $configuration.taxes_enabled && $configuration.display_taxes_label} {$cart.labels.tax_short}{/if}</span>
        <span data-cart-summary-total>{include file='checkout/_partials/cart-summary-total-value.tpl' cart=$cart}</span>
      </p>
    {/if}
  {/block}

  {block name='cart_summary_tax'}
    {if $cart.subtotals.tax}
      <p class="cart-summary-line checkout-summary-tax">
        <span>{l s='%label%:' sprintf=['%label%' => $cart.subtotals.tax.label] d='Shop.Theme.Global'}</span>
        <span>{$cart.subtotals.tax.value}</span>
      </p>
    {/if}
  {/block}
</div>
