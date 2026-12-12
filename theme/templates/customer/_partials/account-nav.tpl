{**
 * My account menu, beside the account pages (customer/page.tpl): the account's own pages, the
 * links modules add with displayCustomerAccount (theme/modules/psgdpr, ps_emailalerts, and
 * blockwishlist give theirs the same markup; the wishlists link follows Orders), and Sign out. The current page's link gets aria-current="page".
 *}
{$current = $page.page_name}
{if $current == 'order-detail'}{$current = 'history'}{/if}
{if $current == 'order-return'}{$current = 'order-follow'}{/if}
{if $current == 'address'}{$current = 'addresses'}{/if}

<nav class="account-nav" aria-label="{l s='Your account' d='Shop.Theme.Customeraccount'}">
  <a class="account-nav-link" href="{$urls.pages.my_account}"{if $current == 'my-account'} aria-current="page"{/if}>
    {include file='_partials/svg-icon.tpl' icon='grid' size=18}
    <span>{l s='Dashboard' d='Shop.Theme.Customeraccount'}</span>
  </a>

  {if !$configuration.is_catalog}
    <a class="account-nav-link" id="history-link" href="{$urls.pages.history}"{if $current == 'history'} aria-current="page"{/if}>
      {include file='_partials/svg-icon.tpl' icon='package' size=18}
      <span>{l s='Orders' d='Shop.Theme.Customeraccount'}</span>
    </a>
  {/if}

  {* The Wishlist module's link (theme/modules/blockwishlist), next to Orders rather than with
     the other modules' links. Only while the module is enabled: without the module, `mod` would
     run every module on the hook. *}
  {if !empty($modules.ks_origin.wishlist)}
    {hook h='displayCustomerAccount' mod='blockwishlist'}
  {/if}

  {if $customer.addresses|count}
    <a class="account-nav-link" id="addresses-link" href="{$urls.pages.addresses}"{if $current == 'addresses'} aria-current="page"{/if}>
      {include file='_partials/svg-icon.tpl' icon='map-pin' size=18}
      <span>{l s='Addresses' d='Shop.Theme.Customeraccount'}</span>
    </a>
  {else}
    <a class="account-nav-link" id="address-link" href="{$urls.pages.address}"{if $current == 'addresses'} aria-current="page"{/if}>
      {include file='_partials/svg-icon.tpl' icon='map-pin' size=18}
      <span>{l s='Add first address' d='Shop.Theme.Customeraccount'}</span>
    </a>
  {/if}

  <a class="account-nav-link" id="identity-link" href="{$urls.pages.identity}"{if $current == 'identity'} aria-current="page"{/if}>
    {include file='_partials/svg-icon.tpl' icon='account' size=18}
    <span>{l s='Account details' d='Shop.Theme.Customeraccount'}</span>
  </a>

  {if !$configuration.is_catalog}
    <a class="account-nav-link" id="order-slips-link" href="{$urls.pages.order_slip}"{if $current == 'order-slip'} aria-current="page"{/if}>
      {include file='_partials/svg-icon.tpl' icon='receipt' size=18}
      <span>{l s='Credit slips' d='Shop.Theme.Customeraccount'}</span>
    </a>
  {/if}

  {if $configuration.voucher_enabled && !$configuration.is_catalog}
    <a class="account-nav-link" id="discounts-link" href="{$urls.pages.discount}"{if $current == 'discount'} aria-current="page"{/if}>
      {include file='_partials/svg-icon.tpl' icon='tag' size=18}
      <span>{l s='Vouchers' d='Shop.Theme.Customeraccount'}</span>
    </a>
  {/if}

  {if $configuration.return_enabled && !$configuration.is_catalog}
    <a class="account-nav-link" id="returns-link" href="{$urls.pages.order_follow}"{if $current == 'order-follow'} aria-current="page"{/if}>
      {include file='_partials/svg-icon.tpl' icon='return' size=18}
      <span>{l s='Merchandise returns' d='Shop.Theme.Customeraccount'}</span>
    </a>
  {/if}

  {hook h='displayCustomerAccount' excl='blockwishlist'}

  <a class="account-nav-link account-nav-logout" href="{$urls.actions.logout}">
    {include file='_partials/svg-icon.tpl' icon='log-out' size=18}
    <span>{l s='Sign out' d='Shop.Theme.Actions'}</span>
  </a>
</nav>
