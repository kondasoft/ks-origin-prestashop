{**
 * Order final summary shown on the Payment step before Place order when Shop Parameters > Order
 * settings > "Enable final summary" (PS_FINAL_SUMMARY_ENABLED) is turned on.
 *
 * Displays the selected delivery and billing addresses, chosen shipping method (for physical
 * carts), and order items with totals, plus Edit controls that jump back to the relevant step
 * (data-checkout-step-target, handled by <ks-checkout-steps> in assets/js/checkout.js) or cart.
 *}
<section id="order-summary-content" class="checkout-final-summary" aria-labelledby="checkout-final-summary-title">
  <h3 id="checkout-final-summary-title" class="checkout-final-summary-title h5">
    {l s='Please check your order before payment' d='Shop.Theme.Checkout'}
  </h3>

  <div class="checkout-final-summary-group">
    <div class="checkout-final-summary-group-header">
      <h4 class="checkout-final-summary-group-title">{l s='Addresses' d='Shop.Theme.Checkout'}</h4>
      <button
        class="checkout-step-edit js-edit-addresses"
        type="button"
        data-checkout-step-target="checkout-addresses-step"
        aria-label="{l s='Edit addresses' d='Shop.Theme.Actions'}"
      >
        {l s='Edit' d='Shop.Theme.Actions'}
      </button>
    </div>

    <div class="checkout-final-summary-addresses">
      {if !$cart.is_virtual && isset($customer.addresses[$cart.id_address_delivery])}
        <div class="checkout-final-summary-box">
          <p class="checkout-final-summary-label">{l s='Your Delivery Address' d='Shop.Theme.Checkout'}</p>
          <address>{$customer.addresses[$cart.id_address_delivery]['formatted'] nofilter}</address>
        </div>
      {/if}

      {if isset($customer.addresses[$cart.id_address_invoice])}
        <div class="checkout-final-summary-box">
          <p class="checkout-final-summary-label">{l s='Your Invoice Address' d='Shop.Theme.Checkout'}</p>
          <address>{$customer.addresses[$cart.id_address_invoice]['formatted'] nofilter}</address>
        </div>
      {/if}
    </div>
  </div>

  {if !$cart.is_virtual && !($is_multishipment_enabled|default:false) && !empty($selected_delivery_option)}
    <div class="checkout-final-summary-group">
      <div class="checkout-final-summary-group-header">
        <h4 class="checkout-final-summary-group-title">{l s='Shipping Method' d='Shop.Theme.Checkout'}</h4>
        <button
          class="checkout-step-edit js-edit-shipping"
          type="button"
          data-checkout-step-target="checkout-delivery-step"
          aria-label="{l s='Edit your shipping method' d='Shop.Theme.Actions'}"
        >
          {l s='Edit' d='Shop.Theme.Actions'}
        </button>
      </div>

      <div class="checkout-final-summary-box checkout-final-summary-carrier">
        {if !empty($selected_delivery_option.logo)}
          <img class="checkout-carrier-logo" src="{$selected_delivery_option.logo}" alt="" loading="lazy">
        {/if}
        <div class="checkout-final-summary-carrier-details">
          <p class="checkout-step-summary-strong">{$selected_delivery_option.name}</p>
          {if !empty($selected_delivery_option.delay)}
            <p class="checkout-step-summary-note">{$selected_delivery_option.delay}</p>
          {/if}
        </div>
        {if !empty($selected_delivery_option.price)}
          <span class="checkout-carrier-price">{$selected_delivery_option.price}</span>
        {/if}
      </div>
    </div>
  {/if}

  <div class="checkout-final-summary-group">
    <div class="checkout-final-summary-group-header">
      <h4 class="checkout-final-summary-group-title">
        {l s='%product_count% order items' sprintf=['%product_count%' => $cart.products_count] d='Shop.Theme.Checkout'}
      </h4>
      <a
        class="checkout-step-edit"
        href="{url entity='cart' params=['action' => 'show']}"
        aria-label="{l s='Edit your cart' d='Shop.Theme.Actions'}"
      >
        {l s='Edit' d='Shop.Theme.Actions'}
      </a>
    </div>

    <div class="checkout-final-summary-box">
      <ul class="checkout-summary-items" role="list">
        {foreach $cart.products as $product}
          {include file='checkout/_partials/cart-summary-product-line.tpl' product=$product}
        {/foreach}
      </ul>

      <div class="cart-summary checkout-summary-subtotals order-confirmation-subtotals">
        {foreach $cart.subtotals as $subtotal}
          {if $subtotal && $subtotal.type !== 'tax' && $subtotal.label !== null && $subtotal.value|count_characters > 0}
            <p class="cart-summary-line checkout-summary-line-{$subtotal.type}">
              <span>{$subtotal.label}</span>
              <span>{if $subtotal.type == 'discount'}-{/if}{$subtotal.value}</span>
            </p>
          {/if}
        {/foreach}
      </div>

      <div class="cart-summary checkout-summary-totals">
        {if !$configuration.display_prices_tax_incl && $configuration.taxes_enabled}
          <p class="cart-summary-line">
            <span>{$cart.totals.total.label} {$cart.labels.tax_short}</span>
            <span>{$cart.totals.total.value}</span>
          </p>
          <p class="cart-summary-line checkout-summary-total">
            <span>{$cart.totals.total_including_tax.label}</span>
            <span>{$cart.totals.total_including_tax.value}</span>
          </p>
        {else}
          <p class="cart-summary-line checkout-summary-total">
            <span>{$cart.totals.total.label}{if $configuration.taxes_enabled && $configuration.display_taxes_label} {$cart.labels.tax_short}{/if}</span>
            <span>{$cart.totals.total.value}</span>
          </p>
        {/if}

        {if $cart.subtotals.tax && $cart.subtotals.tax.label !== null}
          <p class="cart-summary-line checkout-summary-tax">
            <span>{l s='%label%:' sprintf=['%label%' => $cart.subtotals.tax.label] d='Shop.Theme.Global'}</span>
            <span>{$cart.subtotals.tax.value}</span>
          </p>
        {/if}
      </div>
    </div>
  </div>
</section>
