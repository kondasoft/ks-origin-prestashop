{**
 * Checkout: the checkout header and footer in place of the site's, the order summary, and the
 * steps (personal information, addresses, shipping, payment), which checkout-process.tpl renders
 * from PrestaShop's checkout process.
 *
 * Below 1200px the order summary comes first, as a panel that starts closed, with the total in its
 * toggle; from 1200px it is open, beside the steps, and stays in view while the page scrolls.
 * <ks-cart-contents> in assets/js/cart.js applies and removes promo codes in it and renders its
 * parts again with PrestaShop's cart refresh (data-refresh-url); <ks-checkout-steps> in
 * assets/js/checkout.js moves between the steps and keeps the toggle's total in step.
 *
 * Hooks for modules: displayCheckoutSummaryTop (cart-summary-top.tpl) and displayReassurance,
 * below the summary.
 *}
{extends file=$layout}

{block name='header'}
  {include file='checkout/_partials/checkout-header.tpl'}
{/block}

{block name='content'}
  <div class="container checkout-page">
    <h1 class="visually-hidden">{l s='Checkout' d='Shop.Theme.Checkout'}</h1>

    {block name='cart_summary'}
      <aside class="checkout-summary" aria-labelledby="checkout-summary-heading">
        <ks-collapse class="checkout-summary-collapse" data-collapse-mobile>
          <details class="collapse-details">
            <summary class="collapse-summary checkout-summary-toggle">
              <span class="checkout-summary-toggle-label">
                {include file='_partials/svg-icon.tpl' icon='bag' size=20}
                {l s='Order summary' d='Shop.Theme.Checkout'}
                <span class="collapse-icon" aria-hidden="true">
                  {include file='_partials/svg-icon.tpl' icon='chevron-down' size=18}
                </span>
              </span>
              <span class="checkout-summary-toggle-total" data-checkout-summary-total>
                {include file='checkout/_partials/cart-summary-total-value.tpl' cart=$cart}
              </span>
            </summary>

            <div class="collapse-content checkout-summary-content">
              <h2 id="checkout-summary-heading" class="checkout-summary-heading h4">
                {l s='Order summary' d='Shop.Theme.Checkout'}
              </h2>

              <ks-cart-contents
                class="checkout-summary-contents"
                data-refresh-url="{url entity='cart' params=['ajax' => 1, 'action' => 'refresh']}"
                data-error-text="{l s='The cart could not be updated. Please try again.' d='Shop.Theme.Checkout'}"
              >
                {include file='checkout/_partials/cart-alert.tpl'}
                {include file='checkout/_partials/cart-summary.tpl' cart=$cart}
              </ks-cart-contents>

              {capture name='checkout_reassurance'}{hook h='displayReassurance'}{/capture}
              {if $smarty.capture.checkout_reassurance|trim}
                <div class="checkout-reassurance">{$smarty.capture.checkout_reassurance nofilter}</div>
              {/if}
            </div>
          </details>
        </ks-collapse>
      </aside>
    {/block}

    {block name='checkout_process'}
      <ks-checkout-steps class="checkout-steps">
        {render file='checkout/checkout-process.tpl' ui=$checkout_process}
      </ks-checkout-steps>
    {/block}
  </div>
{/block}

{block name='footer'}
  {include file='checkout/_partials/checkout-footer.tpl'}
{/block}
