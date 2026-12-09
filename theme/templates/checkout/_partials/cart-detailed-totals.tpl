{**
 * The cart's totals, in the cart drawer's footer (_partials/cart-drawer.tpl) and the cart page's
 * order summary (checkout/cart.tpl): the products' subtotal, then the cart rules' discount below
 * it when there is one, and the tax label (when the country shows it) and "Shipping calculated at
 * checkout." The checkout button (cart-detailed-actions.tpl) follows it there, after the promo
 * code on the cart page. PrestaShop gives no subtotal after the discount, so the discount reads
 * as a line to take off. PrestaShop's cart refresh renders it on its own (cart_detailed_totals),
 * and <ks-cart-contents> in assets/js/cart.js swaps it in (js-cart-detailed-totals).
 *}
{block name='cart_detailed_totals'}
  <div class="cart-summary js-cart-detailed-totals">
    <p class="cart-summary-line cart-summary-subtotal">
      <span>{l s='Subtotal' d='Shop.Theme.Checkout'}</span>
      <span>{$cart.subtotals.products.value}</span>
    </p>

    {if !empty($cart.subtotals.discounts) && $cart.subtotals.discounts.amount > 0}
      <p class="cart-summary-line cart-summary-discount">
        <span>{$cart.subtotals.discounts.label}</span>
        <span>-{$cart.subtotals.discounts.value}</span>
      </p>
    {/if}

    <p class="cart-summary-note">
      {if $configuration.display_taxes_label && $configuration.taxes_enabled}{$cart.labels.tax_long}. {/if}
      {l s='Shipping calculated at checkout.' d='Shop.Theme.Catalog'}
    </p>
  </div>
{/block}
