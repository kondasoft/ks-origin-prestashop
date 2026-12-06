{**
 * "Your account" footer column of the ps_customeraccountlinks module: sign-in links for guests,
 * account page links for signed-in customers. This replaces the module's own template, which uses
 * Classic theme markup. Other modules can add list items in the displayMyAccountBlock hook.
 *}
{capture name='footer_block_content'}
  <ul class="footer-menu-list" role="list">
    {if $customer.is_logged}
      <li><a href="{$urls.pages.identity}" rel="nofollow">{l s='Information' d='Shop.Theme.Customeraccount'}</a></li>
      {if $customer.addresses|count}
        <li><a href="{$urls.pages.addresses}" rel="nofollow">{l s='Addresses' d='Shop.Theme.Customeraccount'}</a></li>
      {else}
        <li><a href="{$urls.pages.address}" rel="nofollow">{l s='Add first address' d='Shop.Theme.Customeraccount'}</a></li>
      {/if}
      {if !$configuration.is_catalog}
        <li><a href="{$urls.pages.history}" rel="nofollow">{l s='Orders' d='Shop.Theme.Customeraccount'}</a></li>
        <li><a href="{$urls.pages.order_slip}" rel="nofollow">{l s='Credit slips' d='Shop.Theme.Customeraccount'}</a></li>
        {if $configuration.voucher_enabled}
          <li><a href="{$urls.pages.discount}" rel="nofollow">{l s='Vouchers' d='Shop.Theme.Customeraccount'}</a></li>
        {/if}
        {if $configuration.return_enabled}
          <li><a href="{$urls.pages.order_follow}" rel="nofollow">{l s='Merchandise returns' d='Shop.Theme.Customeraccount'}</a></li>
        {/if}
      {/if}
      {hook h='displayMyAccountBlock'}
      <li><a href="{$urls.actions.logout}" rel="nofollow">{l s='Sign out' d='Shop.Theme.Actions'}</a></li>
    {else}
      <li><a href="{$urls.pages.guest_tracking}" rel="nofollow">{l s='Order tracking' d='Shop.Theme.Customeraccount'}</a></li>
      <li><a href="{$urls.pages.my_account}" rel="nofollow">{l s='Sign in' d='Shop.Theme.Actions'}</a></li>
      <li><a href="{$urls.pages.register}" rel="nofollow">{l s='Create account' d='Shop.Theme.Customeraccount'}</a></li>
      {hook h='displayMyAccountBlock'}
    {/if}
  </ul>
{/capture}

{include file='_partials/footer-block.tpl'
  title={l s='Your account' d='Shop.Theme.Customeraccount'}
  content=$smarty.capture.footer_block_content
  type='account'
}
