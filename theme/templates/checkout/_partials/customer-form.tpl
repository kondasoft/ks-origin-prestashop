{**
 * Customer form of the checkout's Personal information step (steps/personal-information.tpl): the
 * account form (customer/_partials/customer-form.tpl) with a Continue button. When the shop allows
 * guest checkout, the password is optional: with one, PrestaShop creates an account; without, a
 * guest order.
 *
 * Parameters: guest_allowed (from the step)
 *}
{extends file='customer/_partials/customer-form.tpl'}

{block name='form_field'}
  {if $field.name == 'password' && !empty($guest_allowed)}
    {$field.availableValues.comment = {l s='Choose a password to create an account and save time on your next order.' d='Shop.Theme.Checkout'}}
  {/if}
  {form_field field=$field}
{/block}

{block name='form_buttons'}
  <button class="btn btn-accent-solid form-control-submit continue" type="submit" name="continue" value="1" data-link-action="register-new-customer">
    {l s='Continue' d='Shop.Theme.Actions'}
  </button>
{/block}
