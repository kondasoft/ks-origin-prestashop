{**
 * Order history in My account: lists the shopper's orders with reference, date, total, payment,
 * status badge, PDF invoice link, and Details/Reorder actions.
 *}
{extends file='customer/page.tpl'}

{block name='page_title'}{l s='Order history' d='Shop.Theme.Customeraccount'}{/block}

{block name='page_description'}
  <p id="order-history-description" class="page-description">
    {l s='Here are the orders you\'ve placed since your account was created.' d='Shop.Theme.Customeraccount'}
  </p>
{/block}

{block name='page_content'}
  {if $orders}
    <table class="account-table" aria-describedby="order-history-description">
      <thead>
        <tr>
          <th scope="col">{l s='Order reference' d='Shop.Theme.Checkout'}</th>
          <th scope="col">{l s='Date' d='Shop.Theme.Checkout'}</th>
          <th scope="col">{l s='Total price' d='Shop.Theme.Checkout'}</th>
          <th scope="col">{l s='Payment' d='Shop.Theme.Checkout'}</th>
          <th scope="col">{l s='Status' d='Shop.Theme.Checkout'}</th>
          <th scope="col">{l s='Invoice' d='Shop.Theme.Checkout'}</th>
          <th scope="col"><span class="visually-hidden">{l s='Actions' d='Shop.Theme.Checkout'}</span></th>
        </tr>
      </thead>
      <tbody>
        {foreach $orders as $order}
          <tr>
            <td data-label="{l s='Order reference' d='Shop.Theme.Checkout'}">
              <strong>{$order.details.reference}</strong>
            </td>
            <td data-label="{l s='Date' d='Shop.Theme.Checkout'}">
              <span class="account-table-muted">{$order.details.order_date}</span>
            </td>
            <td data-label="{l s='Total price' d='Shop.Theme.Checkout'}">
              <strong>{$order.totals.total.value}</strong>
            </td>
            <td data-label="{l s='Payment' d='Shop.Theme.Checkout'}">
              {$order.details.payment}
            </td>
            <td data-label="{l s='Status' d='Shop.Theme.Checkout'}">
              <span
                class="order-status-badge order-status-badge-{$order.history.current.contrast}"
                style="background-color: {$order.history.current.color}"
              >
                {$order.history.current.ostate_name}
              </span>
            </td>
            <td data-label="{l s='Invoice' d='Shop.Theme.Checkout'}">
              {if $order.details.invoice_url}
                <a href="{$order.details.invoice_url}">{l s='PDF' d='Shop.Theme.Actions'}</a>
              {else}
                <span class="account-table-muted">—</span>
              {/if}
            </td>
            <td data-label="{l s='Actions' d='Shop.Theme.Checkout'}">
              <div class="account-table-actions">
                <a class="btn btn-sm btn-text-outline" href="{$order.details.details_url}" data-link-action="view-order-details">
                  {l s='Details' d='Shop.Theme.Customeraccount'}
                </a>
                {if $order.details.reorder_url}
                  <a class="btn btn-sm btn-surface" href="{$order.details.reorder_url}">
                    {l s='Reorder' d='Shop.Theme.Actions'}
                  </a>
                {/if}
              </div>
            </td>
          </tr>
        {/foreach}
      </tbody>
    </table>
  {else}
    <div class="alert alert-with-icon alert-info" role="status">
      <p>{l s='You have not placed any orders.' d='Shop.Notifications.Warning'}</p>
    </div>
  {/if}
{/block}
