{**
 * The customer's saved addresses as choices, in the checkout's Addresses step
 * (steps/addresses.tpl): a card per address with its name (alias) and the address, and Edit and
 * Delete links, then the error for an address that misses a field (hidden until one is chosen).
 * The radios belong to the step's form through their form attribute. The ids and js- classes are
 * the ones PrestaShop's checkout and modules look for.
 *
 * Usage: {include file='checkout/_partials/address-selector.tpl' addresses=$customer.addresses
 *   type='delivery' selected=$id_address_delivery error=$delivery_address_error form_id=...
 *   interactive=true}
 * Parameters: addresses, type (delivery or invoice), selected (the chosen address id), error
 * (PrestaShop's error for the chosen address, or null), form_id, interactive (shows Edit and
 * Delete; off while an address form is open)
 *}
{$input_name = "id_address_`$type`"}

<div id="{$type}-addresses" class="checkout-address-list js-address-selector" role="radiogroup" aria-label="{if $type == 'delivery'}{l s='Shipping Address' d='Shop.Theme.Checkout'}{else}{l s='Your Invoice Address' d='Shop.Theme.Checkout'}{/if}">
  {foreach $addresses as $address}
    <article id="id-address-{$type}-address-{$address.id}" class="checkout-address js-address-item{if $address.id == $selected} selected{/if}">
      <label class="checkout-address-choice">
        <input
          type="radio"
          name="{$input_name}"
          value="{$address.id}"
          form="{$form_id}"
          {if $address.id == $selected}checked{/if}
          aria-describedby="{$type}-address-{$address.id}"
        >
        <span class="checkout-address-alias">{$address.alias}</span>
      </label>

      <address id="{$type}-address-{$address.id}" class="checkout-address-text">{$address.formatted nofilter}</address>

      {if $interactive}
        <div class="checkout-address-actions">
          <a
            class="edit-address"
            href="{url entity='order' params=['id_address' => $address.id, 'editAddress' => $type, 'token' => $token]}"
            data-link-action="edit-address"
          >
            {l s='Edit' d='Shop.Theme.Actions'}<span class="visually-hidden"> {$address.alias}</span>
          </a>
          <a
            class="delete-address"
            href="{url entity='order' params=['id_address' => $address.id, 'deleteAddress' => true, 'token' => $token]}"
            data-link-action="delete-address"
          >
            {l s='Delete' d='Shop.Theme.Actions'}<span class="visually-hidden"> {$address.alias}</span>
          </a>
        </div>
      {/if}
    </article>
  {/foreach}
</div>

<p
  class="alert alert-with-icon alert-error checkout-address-error js-address-error"
  role="alert"
  data-address-error="{$type}"
  data-default-message="{l s='Your address is incomplete, please update it.' d='Shop.Notifications.Error'}"
  {if empty($error)}hidden{/if}
>
  {if !empty($error)}{$error.exception}{/if}
</p>
