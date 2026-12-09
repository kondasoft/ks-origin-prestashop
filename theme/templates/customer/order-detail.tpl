{**
 * Order details in My account: summary, status history, carrier tracking, delivery/invoice
 * addresses, products and totals (with optional return form), and customer service messages.
 * Extended by customer/guest-tracking.tpl.
 *}
{extends file='customer/page.tpl'}

{block name='page_title'}{l s='Order details' d='Shop.Theme.Customeraccount'}{/block}

{block name='page_content'}
  {block name='order_infos'}
    <section class="order-section">
      <div class="order-meta">
        <p>
          <strong>
            {l
              s='Order Reference: %reference% - placed on %date%'
              d='Shop.Theme.Customeraccount'
              sprintf=['%reference%' => $order.details.reference, '%date%' => $order.details.order_date]
            }
          </strong>
        </p>

        {if $order.carrier.name}
          <p>{l s='Carrier: %carrier_name%' sprintf=['%carrier_name%' => $order.carrier.name] d='Shop.Theme.Catalog'}</p>
        {/if}

        <p>{l s='Payment method: %payment_method%' sprintf=['%payment_method%' => $order.details.payment] d='Shop.Theme.Catalog'}</p>

        {if $order.details.recyclable}
          <p>{l s='You have given permission to receive your order in recycled packaging.' d='Shop.Theme.Customeraccount'}</p>
        {/if}

        {if $order.details.gift_message}
          <p>{l s='You have requested gift wrapping for this order.' d='Shop.Theme.Customeraccount'}</p>
          <p>{l s='Message:' d='Shop.Theme.Customeraccount'} {$order.details.gift_message nofilter}</p>
        {/if}

        {if $order.details.invoice_url || $order.details.reorder_url}
          <div class="order-meta-actions">
            {if $order.details.invoice_url}
              <a class="btn btn-sm btn-text-outline" href="{$order.details.invoice_url}">
                {l s='Download your invoice as a PDF file.' d='Shop.Theme.Customeraccount'}
              </a>
            {/if}

            {if $order.details.reorder_url}
              <a class="btn btn-sm btn-accent-solid" href="{$order.details.reorder_url}">
                {l s='Reorder' d='Shop.Theme.Actions'}
              </a>
            {/if}
          </div>
        {/if}
      </div>
    </section>
  {/block}

  {block name='order_status'}
    <section class="order-section">
      <h2 class="order-section-title">{l s='Follow your order\'s status step-by-step' d='Shop.Theme.Customeraccount'}</h2>

      <table class="account-table">
        <thead>
          <tr>
            <th scope="col">{l s='Date' d='Shop.Theme.Global'}</th>
            <th scope="col">{l s='Status' d='Shop.Theme.Global'}</th>
          </tr>
        </thead>
        <tbody>
          {foreach $order.history as $state}
            <tr>
              <td data-label="{l s='Date' d='Shop.Theme.Global'}">
                <span class="account-table-muted">{$state.history_date}</span>
              </td>
              <td data-label="{l s='Status' d='Shop.Theme.Global'}">
                <span
                  class="order-status-badge order-status-badge-{$state.contrast}"
                  style="background-color: {$state.color}"
                >
                  {$state.ostate_name}
                </span>
              </td>
            </tr>
          {/foreach}
        </tbody>
      </table>
    </section>
  {/block}

  {block name='order_carriers'}
    {if $order.shipping}
      {include file='customer/_partials/order-carrier.tpl'}
    {/if}
  {/block}

  {block name='order_addresses'}
    <section class="order-section">
      <h2 class="order-section-title">{l s='Addresses' d='Shop.Theme.Customeraccount'}</h2>

      <div class="order-addresses-grid">
        {if $order.addresses.delivery}
          <article id="delivery-address" class="address-card">
            <h3 class="address-card-alias">
              {l s='Delivery address: %alias%' d='Shop.Theme.Checkout' sprintf=['%alias%' => $order.addresses.delivery.alias]}
            </h3>
            <address class="address-card-body">{$order.addresses.delivery.formatted nofilter}</address>
          </article>
        {/if}

        <article id="invoice-address" class="address-card">
          <h3 class="address-card-alias">
            {l s='Invoice address: %alias%' d='Shop.Theme.Checkout' sprintf=['%alias%' => $order.addresses.invoice.alias]}
          </h3>
          <address class="address-card-body">{$order.addresses.invoice.formatted nofilter}</address>
        </article>
      </div>
    </section>
  {/block}

  {if isset($HOOK_DISPLAYORDERDETAIL) && $HOOK_DISPLAYORDERDETAIL}
    <section class="order-section">
      {$HOOK_DISPLAYORDERDETAIL nofilter}
    </section>
  {/if}

  {block name='order_products'}
    <section class="order-section">
      <h2 class="order-section-title">{l s='Products details' d='Shop.Theme.Customeraccount'}</h2>

      {block name='order_detail'}
        {if $order.details.is_returnable}
          {include file='customer/_partials/order-detail-return.tpl'}
        {else}
          {include file='customer/_partials/order-detail-no-return.tpl'}
        {/if}
      {/block}
    </section>
  {/block}

  {block name='order_messages'}
    {include file='customer/_partials/order-messages.tpl'}
  {/block}
{/block}
