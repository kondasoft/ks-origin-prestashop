{**
 * Customer details form: social title, names, email, password, birthday, and the shop's
 * checkboxes (privacy policy, newsletter, partner offers), each through _partials/form-fields.tpl,
 * then the fields modules add ($hook_create_account_form) and the submit button. Rendered with
 * {render file='customer/_partials/customer-form.tpl' ui=$register_form} on the Create account
 * page (mode 'register'), the Information page in My account, and the checkout's personal
 * information step (checkout/_partials/customer-form.tpl).
 *
 * Parameters: mode ('register' labels the button Create account, otherwise Save)
 *}
{block name='customer_form'}
  {block name='customer_form_errors'}
    {include file='_partials/form-errors.tpl' errors=$errors['']}
  {/block}

  <form
    id="customer-form"
    class="form js-customer-form"
    action="{block name='customer_form_actionurl'}{$action}{/block}"
    method="post"
    aria-label="{l s='Your personal information' d='Shop.Theme.Customeraccount'}"
  >
    {block name='form_fields'}
      {foreach $formFields as $field}
        {block name='form_field'}
          {form_field field=$field}
        {/block}
      {/foreach}
      {$hook_create_account_form nofilter}
    {/block}

    {block name='customer_form_footer'}
      <input type="hidden" name="submitCreate" value="1">

      <div class="form-buttons">
        {block name='form_buttons'}
          <button class="btn btn-accent-solid form-control-submit" type="submit" data-link-action="save-customer">
            {if isset($mode) && $mode == 'register'}
              {l s='Create account' d='Shop.Theme.Actions'}
            {else}
              {l s='Save' d='Shop.Theme.Actions'}
            {/if}
          </button>
        {/block}
      </div>
    {/block}
  </form>
{/block}
