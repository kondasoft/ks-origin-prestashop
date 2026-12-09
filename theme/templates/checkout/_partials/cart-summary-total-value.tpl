{**
 * The amount the shopper pays: the total with tax when the shop shows prices without it, the
 * total otherwise. In the order summary's total line (cart-summary-totals.tpl) and the summary's
 * toggle on the checkout (checkout/checkout.tpl).
 *
 * Usage: {include file='checkout/_partials/cart-summary-total-value.tpl' cart=$cart}
 *}
{strip}
  {if !$configuration.display_prices_tax_incl && $configuration.taxes_enabled}
    {$cart.totals.total_including_tax.value}
  {else}
    {$cart.totals.total.value}
  {/if}
{/strip}
