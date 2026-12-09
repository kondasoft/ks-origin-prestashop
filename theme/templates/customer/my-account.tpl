{**
 * My account: links to the shopper's account pages, module blocks hooked to displayCustomerAccount,
 * and a Sign out button.
 *}
{extends file='customer/page.tpl'}

{block name='page_header'}
  <div class="account-header">
    <h1 class="page-title">
      {block name='page_title'}{l s='Welcome' d='Shop.Theme.Customeraccount'} {$customer.firstname} {$customer.lastname}{/block}
    </h1>
    <a class="btn btn-sm btn-text-outline" href="{$urls.actions.logout}">
      {l s='Sign out' d='Shop.Theme.Actions'}
    </a>
  </div>
{/block}

{block name='page_content'}
  {block name='display_customer_account_top'}
    {hook h='displayCustomerAccountTop'}
  {/block}

  <nav class="account-grid" aria-label="{l s='Your account' d='Shop.Theme.Customeraccount'}">
    <a class="account-card" id="identity-link" href="{$urls.pages.identity}">
      <span class="account-card-title">{l s='Information' d='Shop.Theme.Customeraccount'}</span>
      {include file='_partials/svg-icon.tpl' icon='chevron-right' size=18}
    </a>

    {if $customer.addresses|count}
      <a class="account-card" id="addresses-link" href="{$urls.pages.addresses}">
        <span class="account-card-title">{l s='Addresses' d='Shop.Theme.Customeraccount'}</span>
        {include file='_partials/svg-icon.tpl' icon='chevron-right' size=18}
      </a>
    {else}
      <a class="account-card" id="address-link" href="{$urls.pages.address}">
        <span class="account-card-title">{l s='Add first address' d='Shop.Theme.Customeraccount'}</span>
        {include file='_partials/svg-icon.tpl' icon='chevron-right' size=18}
      </a>
    {/if}

    {if !$configuration.is_catalog}
      <a class="account-card" id="history-link" href="{$urls.pages.history}">
        <span class="account-card-title">{l s='Order history and details' d='Shop.Theme.Customeraccount'}</span>
        {include file='_partials/svg-icon.tpl' icon='chevron-right' size=18}
      </a>

      <a class="account-card" id="order-slips-link" href="{$urls.pages.order_slip}">
        <span class="account-card-title">{l s='Credit slips' d='Shop.Theme.Customeraccount'}</span>
        {include file='_partials/svg-icon.tpl' icon='chevron-right' size=18}
      </a>
    {/if}

    {if $configuration.voucher_enabled && !$configuration.is_catalog}
      <a class="account-card" id="discounts-link" href="{$urls.pages.discount}">
        <span class="account-card-title">{l s='Vouchers' d='Shop.Theme.Customeraccount'}</span>
        {include file='_partials/svg-icon.tpl' icon='chevron-right' size=18}
      </a>
    {/if}

    {if $configuration.return_enabled && !$configuration.is_catalog}
      <a class="account-card" id="returns-link" href="{$urls.pages.order_follow}">
        <span class="account-card-title">{l s='Merchandise returns' d='Shop.Theme.Customeraccount'}</span>
        {include file='_partials/svg-icon.tpl' icon='chevron-right' size=18}
      </a>
    {/if}

    {block name='display_customer_account'}
      {hook h='displayCustomerAccount'}
    {/block}
  </nav>
{/block}
