{**
 * Shipment tracking table for an order (customer/order-detail.tpl).
 *}
<section class="order-section">
  <h2 class="order-section-title">{l s='Shipment tracking details' d='Shop.Theme.Customeraccount'}</h2>

  <table class="account-table">
    <thead>
      <tr>
        <th scope="col">{l s='Date' d='Shop.Theme.Global'}</th>
        <th scope="col">{l s='Carrier' d='Shop.Theme.Checkout'}</th>
        <th scope="col">{l s='Weight' d='Shop.Theme.Checkout'}</th>
        <th scope="col">{l s='Shipping cost' d='Shop.Theme.Checkout'}</th>
        <th scope="col">{l s='Tracking number' d='Shop.Theme.Checkout'}</th>
      </tr>
    </thead>
    <tbody>
      {foreach $order.shipping as $line}
        <tr>
          <td data-label="{l s='Date' d='Shop.Theme.Global'}">
            <span class="account-table-muted">{$line.shipping_date}</span>
          </td>
          <td data-label="{l s='Carrier' d='Shop.Theme.Checkout'}">{$line.carrier_name}</td>
          <td data-label="{l s='Weight' d='Shop.Theme.Checkout'}">{$line.shipping_weight}</td>
          <td data-label="{l s='Shipping cost' d='Shop.Theme.Checkout'}">{$line.shipping_cost}</td>
          <td data-label="{l s='Tracking number' d='Shop.Theme.Checkout'}">{$line.tracking nofilter}</td>
        </tr>
      {/foreach}
    </tbody>
  </table>
</section>
