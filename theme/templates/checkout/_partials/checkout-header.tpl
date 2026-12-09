{**
 * Checkout header, in place of the site header on the checkout (checkout/checkout.tpl) and the
 * order confirmation (checkout/order-confirmation.tpl): the logo and a link back to the cart page
 * with the cart's count, and no menu or search, so the shopper stays on the checkout. The logo's
 * height follows the header settings (ks_origin), like the site header's.
 *
 * Parameters: cart_link (optional, default true; false leaves out the cart link, as on the order
 * confirmation, where the cart is empty)
 *}
{$header = $modules.ks_origin.header|default:[]}

<header
  class="checkout-header"
  {if !empty($header.css_vars)}
    style="{foreach from=$header.css_vars item=val key=prop}{$prop}: {$val}; {/foreach}"
  {/if}
>
  <div class="container checkout-header-inner">
    {include file='_partials/header-logo.tpl'}

    {if $cart_link|default:true}
      <a
        class="icon-button header-icon-link header-cart-link"
        href="{url entity='cart' params=['action' => 'show']}"
        aria-label="{l s='Back to cart' d='Shop.Theme.Checkout'}"
      >
        {include file='_partials/svg-icon.tpl' icon='bag'}
        <span class="cart-count-badge" data-item-count="{$cart.products_count}" aria-hidden="true">
          {$cart.products_count}
        </span>
      </a>
    {/if}
  </div>
</header>
