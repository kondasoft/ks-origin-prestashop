{**
 * Credit slips in My account: lists credit slips issued after canceled orders, or an empty notice.
 *}
{extends file='customer/page.tpl'}

{block name='page_title'}{l s='Credit slips' d='Shop.Theme.Customeraccount'}{/block}

{block name='page_description'}
  <p id="order-slips-description" class="page-description">
    {l s='Credit slips you have received after canceled orders.' d='Shop.Theme.Customeraccount'}
  </p>
{/block}

{block name='page_content'}
  {if $credit_slips}
    <table class="account-table" aria-describedby="order-slips-description">
      <thead>
        <tr>
          <th scope="col">{l s='Order' d='Shop.Theme.Customeraccount'}</th>
          <th scope="col">{l s='Credit slip' d='Shop.Theme.Customeraccount'}</th>
          <th scope="col">{l s='Date issued' d='Shop.Theme.Customeraccount'}</th>
          <th scope="col">{l s='View credit slip' d='Shop.Theme.Customeraccount'}</th>
        </tr>
      </thead>
      <tbody>
        {foreach $credit_slips as $slip}
          <tr>
            <td data-label="{l s='Order' d='Shop.Theme.Customeraccount'}">
              <a href="{$slip.order_url_details}" data-link-action="view-order-details">{$slip.order_reference}</a>
            </td>
            <td data-label="{l s='Credit slip' d='Shop.Theme.Customeraccount'}">
              <strong>{$slip.credit_slip_number}</strong>
            </td>
            <td data-label="{l s='Date issued' d='Shop.Theme.Customeraccount'}">
              <span class="account-table-muted">{$slip.credit_slip_date}</span>
            </td>
            <td data-label="{l s='View credit slip' d='Shop.Theme.Customeraccount'}">
              <a href="{$slip.url}">{l s='PDF' d='Shop.Theme.Actions'}</a>
            </td>
          </tr>
        {/foreach}
      </tbody>
    </table>
  {else}
    <div class="alert alert-with-icon alert-info" role="status">
      <p>{l s='You have not received any credit slips.' d='Shop.Notifications.Warning'}</p>
    </div>
  {/if}
{/block}
