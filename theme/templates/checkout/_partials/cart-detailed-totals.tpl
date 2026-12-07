{**
 * The cart's totals under its products: the cart rules' discount, when there is one, and the
 * products' subtotal, then the tax label (when the country shows it) and "Shipping calculated at
 * checkout.", and the checkout button (cart-detailed-actions.tpl). Part of the cart's contents
 * (cart-contents.tpl). PrestaShop's cart refresh renders it on its own
 * (cart_detailed_totals), and <ks-cart-contents> in assets/js/cart.js swaps it in
 * (js-cart-detailed-totals).
 *}
{block name='cart_detailed_totals'}
  <div class="cart-summary js-cart-detailed-totals">
    {if !empty($cart.subtotals.discounts) && $cart.subtotals.discounts.amount > 0}
      <p class="cart-summary-line cart-summary-discount">
        <span>{$cart.subtotals.discounts.label}</span>
        <span>-{$cart.subtotals.discounts.value}</span>
      </p>
    {/if}

    <p class="cart-summary-line cart-summary-subtotal">
      <span>{l s='Subtotal' d='Shop.Theme.Checkout'}</span>
      <span>{$cart.subtotals.products.value}</span>
    </p>

    <p class="cart-summary-note">
      {if $configuration.display_taxes_label && $configuration.taxes_enabled}{$cart.labels.tax_long}. {/if}
      {l s='Shipping calculated at checkout.' d='Shop.Theme.Catalog'}
    </p>

    {block name='cart_actions'}
      {include file='checkout/_partials/cart-detailed-actions.tpl' cart=$cart}
    {/block}
  </div>
{/block}
