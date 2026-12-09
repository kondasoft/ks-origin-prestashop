{**
 * Merchandise returns list in My account: lists pending and past return authorizations, or an
 * empty notice.
 *}
{extends file='customer/page.tpl'}

{block name='page_title'}{l s='Merchandise returns' d='Shop.Theme.Customeraccount'}{/block}

{block name='page_description'}
  <p id="order-returns-description" class="page-description">
    {l s='Here is a list of pending merchandise returns.' d='Shop.Theme.Customeraccount'}
  </p>
{/block}

{block name='page_content'}
  {if $ordersReturn && count($ordersReturn)}
    <table class="account-table" aria-describedby="order-returns-description">
      <thead>
        <tr>
          <th scope="col">{l s='Order' d='Shop.Theme.Customeraccount'}</th>
          <th scope="col">{l s='Return' d='Shop.Theme.Customeraccount'}</th>
          <th scope="col">{l s='Package status' d='Shop.Theme.Customeraccount'}</th>
          <th scope="col">{l s='Date issued' d='Shop.Theme.Customeraccount'}</th>
          <th scope="col">{l s='Returns details' d='Shop.Theme.Customeraccount'}</th>
        </tr>
      </thead>
      <tbody>
        {foreach $ordersReturn as $return}
          <tr>
            <td data-label="{l s='Order' d='Shop.Theme.Customeraccount'}">
              <a href="{$return.details_url}">{$return.reference}</a>
            </td>
            <td data-label="{l s='Return' d='Shop.Theme.Customeraccount'}">
              <a href="{$return.return_url}"><strong>{$return.return_number}</strong></a>
            </td>
            <td data-label="{l s='Package status' d='Shop.Theme.Customeraccount'}">
              {$return.state_name}
            </td>
            <td data-label="{l s='Date issued' d='Shop.Theme.Customeraccount'}">
              <span class="account-table-muted">{$return.return_date}</span>
            </td>
            <td data-label="{l s='Returns details' d='Shop.Theme.Customeraccount'}">
              {if $return.print_url}
                <a href="{$return.print_url}">{l s='Print out' d='Shop.Theme.Actions'}</a>
              {else}
                <span class="account-table-muted">—</span>
              {/if}
            </td>
          </tr>
        {/foreach}
      </tbody>
    </table>
  {else}
    <div class="alert alert-with-icon alert-info" role="status">
      <p>{l s='You have no merchandise return authorizations.' d='Shop.Notifications.Error'}</p>
    </div>
  {/if}
{/block}
