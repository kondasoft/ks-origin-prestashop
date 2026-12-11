{**
 * Addresses step: the delivery address, and the invoice address when it differs.
 *
 * For each, the customer's saved addresses as choices (address-selector.tpl) with a link to add
 * one, or the address form (address-form.tpl) while the shopper adds or edits one, or has none.
 * PrestaShop decides which to show (show_delivery_address_form, show_invoice_address_form) from
 * links that load the checkout again (newAddress, editAddress, use_same_address=0).
 *
 * The choices and Continue belong to the empty form #checkout-addresses-form through their form
 * attribute, because an address form can sit between them and forms can't be nested. Continue
 * (confirm-addresses) saves the chosen addresses and moves to the next step. When the address
 * form ends the step, its own Continue does that instead.
 *
 * PrestaShop lists the addresses that miss a field the country now needs (not_valid_addresses)
 * and gives an error for the chosen one; <ks-checkout-steps> in assets/js/checkout.js shows that
 * error and turns off Continue while such an address is chosen.
 *}
{extends file='checkout/_partials/steps/checkout-step.tpl'}

{block name='step_summary'}
  {$delivery_summary = $customer.addresses[$id_address_delivery]|default:null}
  {$invoice_summary = $customer.addresses[$id_address_invoice]|default:null}
  {if $delivery_summary}
    <div class="checkout-step-summary-addresses">
      <div class="checkout-step-summary-block">
        {if !$use_same_address && $invoice_summary && $id_address_invoice != $id_address_delivery}
          <p class="checkout-step-summary-label">{l s='Shipping Address' d='Shop.Theme.Checkout'}</p>
        {/if}
        <address class="checkout-step-summary-address">{$delivery_summary.formatted nofilter}</address>
      </div>

      {if !$use_same_address && $invoice_summary && $id_address_invoice != $id_address_delivery}
        <div class="checkout-step-summary-block">
          <p class="checkout-step-summary-label">{l s='Your Invoice Address' d='Shop.Theme.Checkout'}</p>
          <address class="checkout-step-summary-address">{$invoice_summary.formatted nofilter}</address>
        </div>
      {/if}
    </div>
  {/if}
{/block}

{block name='step_content'}
  {$addresses_form_id = 'checkout-addresses-form'}

  <div class="checkout-addresses" data-invalid-addresses="{$not_valid_addresses|default:''}">
    <form id="{$addresses_form_id}" method="post" action="{url entity='order' params=['id_address' => $id_address]}"></form>

    {if $use_same_address}
      <p class="checkout-addresses-note">
        {if $cart.is_virtual}
          {l s='The selected address will be used as your personal address (for invoice).' d='Shop.Theme.Checkout'}
        {else}
          {l s='The selected address will be used both as your personal address (for invoice) and as your delivery address.' d='Shop.Theme.Checkout'}
        {/if}
      </p>
    {else}
      <h3 class="checkout-addresses-heading h5">{l s='Shipping Address' d='Shop.Theme.Checkout'}</h3>
    {/if}

    {if $show_delivery_address_form}
      <div id="delivery-address">
        {render file='checkout/_partials/address-form.tpl'
          ui=$address_form
          use_same_address=$use_same_address
          type='delivery'
          form_has_continue_button=$form_has_continue_button
        }
      </div>
    {elseif $customer.addresses|count > 0}
      {include file='checkout/_partials/address-selector.tpl'
        addresses=$customer.addresses
        type='delivery'
        selected=$id_address_delivery
        error=$delivery_address_error|default:null
        form_id=$addresses_form_id
        interactive=!$show_invoice_address_form
      }

      <div class="checkout-addresses-links">
        <a class="checkout-addresses-link" href="{$new_address_delivery_url}">
          {include file='_partials/svg-icon.tpl' icon='plus' size=18}
          {l s='Add new address' d='Shop.Theme.Actions'}
        </a>
        {if $use_same_address && !$cart.is_virtual}
          <a class="checkout-addresses-link" href="{$use_different_address_url}" data-link-action="different-invoice-address">
            {l s='Billing address differs from shipping address' d='Shop.Theme.Checkout'}
          </a>
        {/if}
      </div>
    {/if}

    {if !$use_same_address}
      <h3 class="checkout-addresses-heading h5">{l s='Your Invoice Address' d='Shop.Theme.Checkout'}</h3>

      {if $show_invoice_address_form}
        <div id="invoice-address">
          {render file='checkout/_partials/address-form.tpl'
            ui=$address_form
            use_same_address=$use_same_address
            type='invoice'
            form_has_continue_button=$form_has_continue_button
          }
        </div>
      {else}
        {include file='checkout/_partials/address-selector.tpl'
          addresses=$customer.addresses
          type='invoice'
          selected=$id_address_invoice
          error=$invoice_address_error|default:null
          form_id=$addresses_form_id
          interactive=!$show_delivery_address_form
        }

        <div class="checkout-addresses-links">
          <a class="checkout-addresses-link" href="{$new_address_invoice_url}">
            {include file='_partials/svg-icon.tpl' icon='plus' size=18}
            {l s='Add new address' d='Shop.Theme.Actions'}
          </a>
        </div>
      {/if}
    {/if}

    {if !$form_has_continue_button}
      <div class="form-buttons">
        <button
          class="btn btn-accent-solid continue"
          type="submit"
          name="confirm-addresses"
          value="1"
          form="{$addresses_form_id}"
          data-checkout-addresses-continue
        >
          {l s='Continue' d='Shop.Theme.Actions'}
        </button>
      </div>
      <input type="hidden" id="not-valid-addresses" class="js-not-valid-addresses" value="{$not_valid_addresses|default:''}">
    {/if}

    {capture name='address_selector_bottom'}{hook h='displayAddressSelectorBottom'}{/capture}
    {if $smarty.capture.address_selector_bottom|trim}
      <div class="checkout-addresses-bottom">
        {$smarty.capture.address_selector_bottom nofilter}
      </div>
    {/if}
  </div>
{/block}
