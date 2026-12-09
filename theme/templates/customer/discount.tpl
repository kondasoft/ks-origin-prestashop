{**
 * Vouchers page in My account: lists the cart rules available to the shopper, or an empty notice.
 *}
{extends file='customer/page.tpl'}

{block name='page_title'}{l s='Your vouchers' d='Shop.Theme.Customeraccount'}{/block}

{block name='page_description'}
  <p id="vouchers-description" class="page-description">
    {l s='View and manage your available vouchers and discount codes for use on your next purchase.' d='Shop.Theme.Customeraccount'}
  </p>
{/block}

{block name='page_content'}
  {if $cart_rules}
    <table class="account-table" aria-describedby="vouchers-description">
      <thead>
        <tr>
          <th scope="col">{l s='Code' d='Shop.Theme.Checkout'}</th>
          <th scope="col">{l s='Name' d='Shop.Theme.Checkout'}</th>
          <th scope="col">{l s='Quantity' d='Shop.Theme.Checkout'}</th>
          <th scope="col">{l s='Value' d='Shop.Theme.Checkout'}</th>
          <th scope="col">{l s='Minimum' d='Shop.Theme.Checkout'}</th>
          <th scope="col">{l s='Cumulative' d='Shop.Theme.Checkout'}</th>
          <th scope="col">{l s='Expiration date' d='Shop.Theme.Checkout'}</th>
        </tr>
      </thead>
      <tbody>
        {foreach $cart_rules as $cart_rule}
          <tr>
            <td data-label="{l s='Code' d='Shop.Theme.Checkout'}"><strong>{$cart_rule.code}</strong></td>
            <td data-label="{l s='Name' d='Shop.Theme.Checkout'}"><span class="account-table-muted">{$cart_rule.name}</span></td>
            <td data-label="{l s='Quantity' d='Shop.Theme.Checkout'}">{$cart_rule.quantity_for_user}</td>
            <td data-label="{l s='Value' d='Shop.Theme.Checkout'}"><strong>{$cart_rule.value}</strong></td>
            <td data-label="{l s='Minimum' d='Shop.Theme.Checkout'}">{$cart_rule.voucher_minimal}</td>
            <td data-label="{l s='Cumulative' d='Shop.Theme.Checkout'}">{$cart_rule.voucher_cumulable}</td>
            <td data-label="{l s='Expiration date' d='Shop.Theme.Checkout'}"><span class="account-table-muted">{$cart_rule.voucher_date}</span></td>
          </tr>
        {/foreach}
      </tbody>
    </table>
  {else}
    <div class="alert alert-with-icon alert-info" role="status">
      <p>{l s='You do not have any vouchers.' d='Shop.Notifications.Warning'}</p>
    </div>
  {/if}
{/block}
