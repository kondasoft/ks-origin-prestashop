{**
 * Sign in form: email and password (_partials/form-fields.tpl), a Forgot your password? link,
 * and the Sign in button. The Sign in page (customer/authentication.tpl) and the checkout's
 * personal information step render it with {render file='customer/_partials/login-form.tpl'
 * ui=$login_form}, which gives it the form's fields ($formFields), errors, and action URL.
 *}
{block name='login_form'}
  {block name='login_form_errors'}
    {include file='_partials/form-errors.tpl' errors=$errors['']}
  {/block}

  <form id="login-form" class="form" action="{block name='login_form_actionurl'}{$action}{/block}" method="post">
    {block name='login_form_fields'}
      {foreach $formFields as $field}
        {block name='form_field'}
          {form_field field=$field}
        {/block}
      {/foreach}
    {/block}

    {block name='login_form_footer'}
      <input type="hidden" name="submitLogin" value="1">

      <p class="form-link">
        <a href="{$urls.pages.password}" rel="nofollow">{l s='Forgot your password?' d='Shop.Theme.Customeraccount'}</a>
      </p>

      <div class="form-buttons">
        {block name='form_buttons'}
          <button id="submit-login" class="btn btn-accent-solid" type="submit" data-link-action="sign-in">
            {l s='Sign in' d='Shop.Theme.Actions'}
          </button>
        {/block}
      </div>
    {/block}
  </form>
{/block}
