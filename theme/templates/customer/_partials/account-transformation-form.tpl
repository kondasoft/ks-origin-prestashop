{**
 * Offer to a guest to turn the guest account into a customer account by choosing a password, on
 * the order confirmation (checkout/order-confirmation.tpl). The page posts it back to itself;
 * PrestaShop finds the guest from the order and reports the result in the notifications.
 *
 * Parameters (from the page's variables): order_reference and guest_email, when the page finds
 * the order from the posted form rather than the URL (the guest order tracking page)
 *}
{block name='account_transformation_form'}
  <section class="account-transformation" aria-labelledby="account-transformation-title">
    <h2 id="account-transformation-title" class="account-transformation-title h5">
      {l s='Save time on your next order, sign up now' d='Shop.Theme.Checkout'}
    </h2>

    <ul class="account-transformation-benefits">
      <li>{l s='Personalized and secure access' d='Shop.Theme.Customeraccount'}</li>
      <li>{l s='Fast and easy checkout' d='Shop.Theme.Customeraccount'}</li>
      <li>{l s='Easier merchandise return' d='Shop.Theme.Customeraccount'}</li>
    </ul>

    <form class="form account-transformation-form" method="post">
      <input type="hidden" name="submitTransformGuestToCustomer" value="1">
      {if isset($order_reference) && isset($guest_email)}
        <input type="hidden" name="order_reference" value="{$order_reference}">
        <input type="hidden" name="email" value="{$guest_email}">
      {/if}

      {capture assign='password_label'}{l s='Password' d='Shop.Forms.Labels'}{/capture}
      {form_field
        field=[
          'name' => 'password',
          'type' => 'password',
          'label' => $password_label,
          'required' => true,
          'value' => '',
          'autocomplete' => 'new-password',
          'errors' => [],
          'availableValues' => [],
          'maxLength' => null
        ]
        id_prefix='account-transformation-'
      }

      <div class="form-buttons">
        <button class="btn btn-accent-solid" type="submit">
          {l s='Create account' d='Shop.Theme.Actions'}
        </button>
      </div>
    </form>
  </section>
{/block}
