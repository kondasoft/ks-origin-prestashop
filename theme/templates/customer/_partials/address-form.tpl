{**
 * Address form: the fields of the address format of the chosen country (_partials/form-fields.tpl),
 * then the Save button. Rendered with {render file='customer/_partials/address-form.tpl'
 * ui=$address_form} on the address page in My account, and extended by the checkout's addresses
 * step (checkout/_partials/address-form.tpl).
 *
 * The wrapper keeps core's js-address-form class, and the form its data-id-address and
 * data-refresh-url: when the country changes (js-country), the address script asks that URL for
 * the new country's fields and swaps the form in, keeping what the shopper typed.
 *}
{block name='address_form'}
  <div class="js-address-form">
    {include file='_partials/form-errors.tpl' errors=$errors['']}

    {block name='address_form_url'}
      <form
        class="form"
        method="post"
        action="{url entity='address' params=['id_address' => $id_address]}"
        data-id-address="{$id_address}"
        data-refresh-url="{url entity='address' params=['ajax' => 1, 'action' => 'addressForm']}"
      >
    {/block}

      {block name='address_form_fields'}
        <div class="form-fields">
          {block name='form_fields'}
            {foreach $formFields as $field}
              {block name='form_field'}
                {form_field field=$field}
              {/block}
            {/foreach}
          {/block}
        </div>
      {/block}

      {block name='form_buttons'}
        <div class="form-buttons">
          <input type="hidden" name="submitAddress" value="1">
          <button class="btn btn-accent-solid form-control-submit" type="submit">
            {l s='Save' d='Shop.Theme.Actions'}
          </button>
        </div>
      {/block}
    </form>
  </div>
{/block}
