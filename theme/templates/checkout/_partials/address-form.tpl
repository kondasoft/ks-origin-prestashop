{**
 * Address form of the checkout's Addresses step (steps/addresses.tpl), for the delivery or the
 * invoice address: the account address form (customer/_partials/address-form.tpl) posting to the
 * checkout, without the address name (alias) for guests, with "Use this address for invoice too"
 * on the delivery address, and with Continue when the form ends the step (otherwise Save and
 * Cancel).
 *
 * PrestaShop renders it again when the country changes (index.php?controller=order&ajax=1
 * &action=addressForm), always as the delivery form; <ks-address-form> sends the form's
 * saveAddress, so the invoice form stays the invoice form.
 *
 * Parameters (from the step): type (delivery or invoice), use_same_address,
 * form_has_continue_button
 *}
{extends file='customer/_partials/address-form.tpl'}

{$address_type = $type}
{if isset($smarty.post.saveAddress) && $smarty.post.saveAddress === 'invoice'}
  {$address_type = 'invoice'}
{/if}

{block name='address_form_url'}
  <form
    class="form"
    method="post"
    action="{url entity='order' params=['id_address' => $id_address]}"
    data-id-address="{$id_address}"
    data-refresh-url="{url entity='order' params=['ajax' => 1, 'action' => 'addressForm', 'id_address' => $id_address]}"
  >
{/block}

{block name='form_field'}
  {if !($field.name == 'alias' && $customer.is_guest)}
    {$smarty.block.parent}
  {/if}
{/block}

{block name='form_fields' append}
  <input type="hidden" name="saveAddress" value="{$address_type}">

  {if $address_type == 'delivery' && !$cart.is_virtual}
    <div class="field field-checkbox">
      <label class="field-choice" for="use_same_address">
        <input id="use_same_address" type="checkbox" name="use_same_address" value="1"{if $use_same_address} checked{/if}>
        <span class="field-choice-label">{l s='Use this address for invoice too' d='Shop.Theme.Checkout'}</span>
      </label>
    </div>
  {/if}
{/block}

{block name='form_buttons'}
  <div class="form-buttons">
    {if $customer.addresses|count > 0}
      <a class="btn btn-text-outline js-cancel-address" href="{url entity='order' params=['cancelAddress' => $address_type]}">
        {l s='Cancel' d='Shop.Theme.Actions'}
      </a>
    {/if}

    {if $form_has_continue_button}
      <button class="btn btn-accent-solid continue" type="submit" name="confirm-addresses" value="1">
        {l s='Continue' d='Shop.Theme.Actions'}
      </button>
    {else}
      <button class="btn btn-accent-solid" type="submit">
        {l s='Save' d='Shop.Theme.Actions'}
      </button>
    {/if}
  </div>
{/block}
