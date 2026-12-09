{**
 * Address form: the country, then the other fields of its address format
 * (_partials/form-fields.tpl) in the format's order, then the Save button. The format
 * (International > Locations > Countries) puts the country near the end, as on a printed address;
 * the form asks for it first, because the fields after it depend on it. Rendered with {render file='customer/_partials/address-form.tpl'
 * ui=$address_form} on the address page in My account, and extended by the checkout's addresses
 * step (checkout/_partials/address-form.tpl).
 *
 * When the country changes (js-country), <ks-address-form> in assets/js/theme.js asks the form's
 * data-refresh-url for the new country's fields and swaps the form in, keeping what the shopper
 * typed. The wrapper keeps core's js-address-form class, and the form its data-id-address, which
 * modules look for.
 *}
{block name='address_form'}
  <ks-address-form class="address-form js-address-form">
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
            {* The country first: its fields (state, postcode format) depend on it. *}
            {$address_fields = []}
            {foreach $formFields as $field}
              {if $field.name == 'id_country'}{$address_fields[] = $field}{/if}
            {/foreach}
            {foreach $formFields as $field}
              {if $field.name != 'id_country'}{$address_fields[] = $field}{/if}
            {/foreach}

            {foreach $address_fields as $field}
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
  </ks-address-form>
{/block}
