{**
 * Sign-in form of the checkout's Personal information step (steps/personal-information.tpl): the
 * account sign-in form (customer/_partials/login-form.tpl) with a Continue button. Its field ids
 * start with login-, as the guest form beside it has fields of the same names.
 *}
{extends file='customer/_partials/login-form.tpl'}

{block name='form_field'}
  {form_field field=$field id_prefix='login-'}
{/block}

{block name='form_buttons'}
  <button id="submit-login" class="btn btn-accent-solid continue" type="submit" name="continue" value="1" data-link-action="sign-in">
    {l s='Continue' d='Shop.Theme.Actions'}
  </button>
{/block}
