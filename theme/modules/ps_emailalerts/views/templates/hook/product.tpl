{**
 * Back-in-stock alert on the product page (ps_emailalerts, displayProductAdditionalInfo), shown
 * while the product or the chosen combination is sold out and can't be ordered. A signed-in
 * customer only presses the button; a guest also gives an email address. <ks-mail-alert-form>
 * (product.js) posts to the module's add action and shows the answer in its place. With an alert
 * already set, the customer sees that instead.
 *
 * This sits inside the Add to cart form (catalog/product.tpl), so it has no form of its own and its
 * fields no names: they'd be sent with Add to cart and the product refresh.
 *}
<div class="mail-alert-signup">
  {if empty($has_notification)}
    <ks-mail-alert-form
      class="mail-alert-form"
      data-url="{url entity='module' name='ps_emailalerts' controller='actions' params=['process' => 'add']}"
      data-id-product="{$id_product}"
      data-id-product-attribute="{$id_product_attribute}"
      data-error-message="{l s='An error occurred while processing your request.' d='Shop.Notifications.Error'}"
    >
      <p class="mail-alert-intro" data-mail-alert-hide>{l s='Get an email when this product is back in stock.' d='Shop.Theme.Catalog'}</p>

      {if !empty($email)}
        <div class="field" data-mail-alert-hide>
          <label class="field-label visually-hidden" for="mail-alert-email">{l s='Email address' d='Shop.Forms.Labels'}</label>
          <input
            id="mail-alert-email"
            class="input"
            type="email"
            autocomplete="email"
            placeholder="{l s='your@email.com' d='Modules.Emailalerts.Shop'}"
            required
            data-mail-alert-email
          >
        </div>
      {/if}

      {if !empty($id_module)}
        {capture name='mail_alert_consent'}{hook h='displayGDPRConsent' id_module=$id_module}{/capture}
        {if $smarty.capture.mail_alert_consent|trim}
          <div class="mail-alert-consent" data-mail-alert-hide>{$smarty.capture.mail_alert_consent nofilter}</div>
        {/if}
      {/if}

      <button class="btn btn-text-solid" type="button" data-mail-alert-hide data-mail-alert-submit>
        {l s='Notify me when available' d='Modules.Emailalerts.Shop'}
      </button>

      <p class="alert alert-with-icon" role="status" data-mail-alert-message hidden></p>
    </ks-mail-alert-form>
  {else}
    <p class="alert alert-with-icon alert-info">{l s='You will be notified when this product is available.' d='Modules.Emailalerts.Shop'}</p>
  {/if}
</div>
