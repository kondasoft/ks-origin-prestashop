{**
 * The checkout button. It is disabled when the cart is below the shop's minimum purchase (with
 * PrestaShop's message) or holds a product that can't be ordered. Modules add express checkout
 * buttons below it (displayExpressCheckout). PrestaShop's cart refresh also renders it on its own
 * (cart_detailed_actions).
 *}
{block name='cart_detailed_actions'}
  {$checkout_disabled = empty($cart.products)}
  {foreach $cart.products as $product}
    {if isset($product.availability) && $product.availability == 'unavailable'}{$checkout_disabled = true}{/if}
  {/foreach}

  <div class="cart-summary-actions js-cart-detailed-actions">
    {if $cart.minimalPurchaseRequired}
      <p class="alert alert-with-icon alert-warning cart-summary-minimum" role="alert">{$cart.minimalPurchaseRequired}</p>
    {/if}

    {if $cart.minimalPurchaseRequired || $checkout_disabled}
      <button class="btn btn-accent-solid cart-summary-checkout" type="button" disabled>
        {include file='_partials/svg-icon.tpl' icon='lock' size=16 stroke=2}
        {l s='Check out' d='Shop.Theme.Actions'}
      </button>
    {else}
      <a class="btn btn-accent-solid cart-summary-checkout" href="{$urls.pages.order}">
        {include file='_partials/svg-icon.tpl' icon='lock' size=16 stroke=2}
        {l s='Check out' d='Shop.Theme.Actions'}
      </a>
      {hook h='displayExpressCheckout'}
    {/if}
  </div>
{/block}
