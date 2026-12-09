{**
 * My account's link to the GDPR page (psgdpr, displayCustomerAccount), as a card like the
 * account's own links (customer/my-account.tpl).
 *}
<a class="account-card" id="psgdpr-link" href="{$front_controller}">
  <span class="account-card-title">{l s='GDPR - Personal data' mod='psgdpr'}</span>
  {include file='_partials/svg-icon.tpl' icon='chevron-right' size=18}
</a>
