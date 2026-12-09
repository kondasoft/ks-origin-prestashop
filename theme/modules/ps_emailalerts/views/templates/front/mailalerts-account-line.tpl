{**
 * One alert on My alerts (mailalerts-account.tpl): the product's image and name, its options, and
 * a Remove button, which posts to the module's remove action (data-url).
 *}
<a class="mail-alert-image" href="{$mailAlert.link}" tabindex="-1" aria-hidden="true">
  <img src="{$mailAlert.cover_url}" alt="" loading="lazy">
</a>
<a class="mail-alert-name" href="{$mailAlert.link}">
  {$mailAlert.name}
  {if $mailAlert.attributes_small}
    <span class="mail-alert-options">{$mailAlert.attributes_small}</span>
  {/if}
</a>
<button
  class="icon-button js-remove-email-alert"
  type="button"
  aria-label="{l s='Delete email alert' d='Modules.Emailalerts.Shop'}"
  data-url="{url entity='module' name='ps_emailalerts' controller='actions' params=['process' => 'remove']}"
  data-id-product="{$mailAlert.id_product|intval}"
  data-id-product-attribute="{$mailAlert.id_product_attribute|intval}"
>
  {include file='_partials/svg-icon.tpl' icon='close' size=18}
</button>
