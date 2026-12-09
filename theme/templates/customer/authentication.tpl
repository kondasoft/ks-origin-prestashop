{**
 * Sign in page: the sign in form (customer/_partials/login-form.tpl) in a narrow column, what
 * modules add below it (displayCustomerLoginFormAfter, such as social sign in), and a link to
 * Create an account.
 *}
{extends file='customer/page.tpl'}

{block name='page_container_class'}container container-narrow page-main{/block}

{block name='page_title'}{l s='Sign in' d='Shop.Theme.Customeraccount'}{/block}

{block name='page_content'}
  {block name='login_form_container'}
    {render file='customer/_partials/login-form.tpl' ui=$login_form}

    {block name='display_after_login_form'}
      {hook h='displayCustomerLoginFormAfter'}
    {/block}

    <div class="form-footer">
      <p>{l s='No account?' d='Shop.Theme.Customeraccount'}</p>
      <a class="btn btn-text-outline" href="{$urls.pages.register}" data-link-action="display-register-form">
        {l s='Create your account' d='Shop.Theme.Actions'}
      </a>
    </div>
  {/block}
{/block}
