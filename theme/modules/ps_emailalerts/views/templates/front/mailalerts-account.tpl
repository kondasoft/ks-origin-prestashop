{**
 * My alerts in My account (ps_emailalerts): the products the shopper asked to be told about when
 * they are back in stock, each with a Remove button (<ks-mail-alerts> in assets/js/theme.js).
 *}
{extends file='customer/page.tpl'}

{block name='page_title'}{l s='My alerts' d='Modules.Emailalerts.Shop'}{/block}

{block name='page_content'}
  <ks-mail-alerts>
    {if $mailAlerts}
      <ul class="mail-alerts">
        {foreach $mailAlerts as $mailAlert}
          <li class="mail-alert">{include 'module:ps_emailalerts/views/templates/front/mailalerts-account-line.tpl' mailAlert=$mailAlert}</li>
        {/foreach}
      </ul>
    {/if}
    <p class="alert alert-with-icon alert-info" data-mail-alerts-empty{if $mailAlerts} hidden{/if}>{l s='No mail alerts yet.' d='Modules.Emailalerts.Shop'}</p>
  </ks-mail-alerts>
{/block}
