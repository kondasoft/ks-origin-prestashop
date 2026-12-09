{**
 * The account menu's link to the GDPR page (psgdpr, displayCustomerAccount), with the menu's
 * own markup (customer/_partials/account-nav.tpl).
 *}
<a class="account-nav-link" id="psgdpr-link" href="{$front_controller}"{if $page.page_name == 'module-psgdpr-gdpr'} aria-current="page"{/if}>
  {include file='_partials/svg-icon.tpl' icon='shield' size=18}
  <span>{l s='GDPR - Personal data' mod='psgdpr'}</span>
</a>
