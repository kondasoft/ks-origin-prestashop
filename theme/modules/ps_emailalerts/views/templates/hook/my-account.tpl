{**
 * The account menu's link to the shopper's back-in-stock alerts (ps_emailalerts,
 * displayCustomerAccount), with the menu's own markup (customer/_partials/account-nav.tpl).
 *}
<a class="account-nav-link" id="emailalerts-link" href="{url entity='module' name='ps_emailalerts' controller='account'}"{if $page.page_name == 'module-ps_emailalerts-account'} aria-current="page"{/if}>
  {include file='_partials/svg-icon.tpl' icon='bell' size=18}
  <span>{l s='My alerts' d='Modules.Emailalerts.Shop'}</span>
</a>
