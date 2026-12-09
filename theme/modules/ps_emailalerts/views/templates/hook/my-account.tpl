{**
 * My account's link to the shopper's back-in-stock alerts (ps_emailalerts,
 * displayCustomerAccount), as a card like the account's own links (customer/my-account.tpl).
 *}
<a class="account-card" id="emailalerts-link" href="{url entity='module' name='ps_emailalerts' controller='account'}">
  <span class="account-card-title">{l s='My alerts' d='Modules.Emailalerts.Shop'}</span>
  {include file='_partials/svg-icon.tpl' icon='chevron-right' size=18}
</a>
