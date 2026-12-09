{**
 * Order confirmation, after the shopper places the order: the checkout's header and footer and
 * its two columns (checkout.css). On the left, the confirmation with the order reference, the
 * payment module's instructions (bank wire details, for example), the order details (contact,
 * addresses, shipping and payment methods), a guest's offer to create an account, and links to
 * the contact page and the shop. On the right, the order summary: the products and totals, as on
 * the checkout. Below 1200px the summary comes first, as a panel that starts closed.
 *
 * PrestaShop shows the page from the link in its URL (id_cart and key), and signs a guest out once
 * the page is shown. The guest's account form posts back to this page.
 *
 * Hooks for modules: displayPaymentReturn ($HOOK_PAYMENT_RETURN) and displayOrderConfirmation
 * ($HOOK_ORDER_CONFIRMATION), in a box below the confirmation; displayOrderConfirmation1 after it;
 * displayOrderConfirmation2 below both columns (empty in the theme's configuration, so the page
 * stays on the order).
 *}
{extends file=$layout}

{block name='header'}
  {include file='checkout/_partials/checkout-header.tpl' cart_link=false}
{/block}

{block name='content'}
  <div class="container checkout-page order-confirmation">
    {block name='order_summary'}
      <aside class="checkout-summary" aria-labelledby="order-confirmation-summary-heading">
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
              <span class="checkout-summary-toggle-total">
                {if !$configuration.display_prices_tax_incl && $configuration.taxes_enabled}
                  {$order.totals.total_including_tax.value}
                {else}
                  {$order.totals.total.value}
                {/if}
              </span>
            </summary>

            <div class="collapse-content checkout-summary-content">
              <h2 id="order-confirmation-summary-heading" class="checkout-summary-heading h4">
                {l s='Order summary' d='Shop.Theme.Checkout'}
              </h2>

              {block name='order_confirmation_table'}
                <ul class="checkout-summary-items" role="list">
                  {foreach $order.products as $product}
                    {include file='checkout/_partials/cart-summary-product-line.tpl' product=$product show_attributes=false}
                  {/foreach}
                </ul>

                <div class="cart-summary checkout-summary-subtotals order-confirmation-subtotals">
                  {foreach $order.subtotals as $subtotal}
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
                      <span>{$order.totals.total.label} {$order.labels.tax_short}</span>
                      <span>{$order.totals.total.value}</span>
                    </p>
                    <p class="cart-summary-line checkout-summary-total">
                      <span>{$order.totals.total_including_tax.label}</span>
                      <span>{$order.totals.total_including_tax.value}</span>
                    </p>
                  {else}
                    <p class="cart-summary-line checkout-summary-total">
                      <span>{$order.totals.total.label}{if $configuration.taxes_enabled && $configuration.display_taxes_label} {$order.labels.tax_short}{/if}</span>
                      <span>{$order.totals.total.value}</span>
                    </p>
                  {/if}

                  {if $order.subtotals.tax && $order.subtotals.tax.label !== null}
                    <p class="cart-summary-line checkout-summary-tax">
                      <span>{l s='%label%:' sprintf=['%label%' => $order.subtotals.tax.label] d='Shop.Theme.Global'}</span>
                      <span>{$order.subtotals.tax.value}</span>
                    </p>
                  {/if}
                </div>
              {/block}
            </div>
          </details>
        </ks-collapse>
      </aside>
    {/block}

    <div class="order-confirmation-main">
      {block name='order_confirmation_header'}
        <header class="order-confirmation-status">
          <span class="order-confirmation-status-icon" aria-hidden="true">
            {include file='_partials/svg-icon.tpl' icon='check' size=24}
          </span>
          <div class="order-confirmation-status-text">
            <p class="order-confirmation-reference">
              {l s='Order reference: %reference%' d='Shop.Theme.Checkout' sprintf=['%reference%' => $order.details.reference]}
            </p>
            <h1 class="order-confirmation-title h3">{l s='Your order is confirmed' d='Shop.Theme.Checkout'}</h1>
          </div>
        </header>

        <p class="order-confirmation-email">
          {l s='An email has been sent to your mail address %email%.' d='Shop.Theme.Checkout' sprintf=['%email%' => $order_customer.email]}
          {if $order.details.invoice_url}
            {l
              s='You can also [1]download your invoice[/1].'
              d='Shop.Theme.Checkout'
              sprintf=['[1]' => "<a href='{$order.details.invoice_url}'>", '[/1]' => '</a>']
            }
          {/if}
        </p>
      {/block}

      {block name='hook_payment_return'}
        {capture name='order_confirmation_payment'}{$HOOK_PAYMENT_RETURN nofilter}{$HOOK_ORDER_CONFIRMATION nofilter}{/capture}
        {if $smarty.capture.order_confirmation_payment|trim}
          <div class="order-confirmation-box order-confirmation-payment">
            {$smarty.capture.order_confirmation_payment nofilter}
          </div>
        {/if}
      {/block}

      {block name='hook_order_confirmation_1'}
        {capture name='order_confirmation_1'}{hook h='displayOrderConfirmation1'}{/capture}
        {if $smarty.capture.order_confirmation_1|trim}
          <div class="order-confirmation-hook">{$smarty.capture.order_confirmation_1 nofilter}</div>
        {/if}
      {/block}

      {block name='order_details'}
        <section class="order-confirmation-box order-confirmation-details" aria-labelledby="order-confirmation-details-title">
          <h2 id="order-confirmation-details-title" class="order-confirmation-box-title h5">
            {l s='Order details' d='Shop.Theme.Checkout'}
          </h2>

          <div class="order-confirmation-details-grid">
            <div class="order-confirmation-detail">
              <h3 class="order-confirmation-detail-title">{l s='Contact information' d='Shop.Theme.Checkout'}</h3>
              <p>{$order_customer.email}</p>
            </div>

            <div class="order-confirmation-detail">
              <h3 class="order-confirmation-detail-title">{l s='Payment method' d='Shop.Theme.Checkout'}</h3>
              <p>{$order.details.payment}</p>
            </div>

            {if !$order.details.is_virtual}
              <div class="order-confirmation-detail">
                <h3 class="order-confirmation-detail-title">{l s='Shipping address' d='Shop.Theme.Checkout'}</h3>
                <address>{$order.addresses.delivery.formatted nofilter}</address>
              </div>
            {/if}

            <div class="order-confirmation-detail">
              <h3 class="order-confirmation-detail-title">{l s='Billing address' d='Shop.Theme.Checkout'}</h3>
              <address>{$order.addresses.invoice.formatted nofilter}</address>
            </div>

            {if !$order.details.is_virtual && !($is_multishipment_enabled|default:false)}
              <div class="order-confirmation-detail">
                <h3 class="order-confirmation-detail-title">{l s='Shipping method' d='Shop.Theme.Checkout'}</h3>
                <p>
                  {$order.carrier.name}
                  {if $order.carrier.delay}<span class="order-confirmation-detail-note">{$order.carrier.delay}</span>{/if}
                </p>
              </div>
            {/if}
          </div>
        </section>
      {/block}

      {if !$registered_customer_exists}
        {block name='account_transformation_form'}
          <div class="order-confirmation-box">
            {include file='customer/_partials/account-transformation-form.tpl'}
          </div>
        {/block}
      {/if}

      {block name='order_confirmation_actions'}
        <div class="order-confirmation-actions">
          <p class="order-confirmation-help">
            {l s='Need help?' d='Shop.Theme.Checkout'}
            <a href="{$urls.pages.contact}">{l s='Contact us' d='Shop.Theme.Global'}</a>
          </p>
          <a class="btn btn-accent-solid" href="{$urls.pages.index}">
            {l s='Continue shopping' d='Shop.Theme.Actions'}
          </a>
        </div>
      {/block}
    </div>

    {block name='hook_order_confirmation_2'}
      {capture name='order_confirmation_2'}{hook h='displayOrderConfirmation2'}{/capture}
      {if $smarty.capture.order_confirmation_2|trim}
        <div class="order-confirmation-more">{$smarty.capture.order_confirmation_2 nofilter}</div>
      {/if}
    {/block}
  </div>
{/block}

{block name='footer'}
  {include file='checkout/_partials/checkout-footer.tpl'}
{/block}
