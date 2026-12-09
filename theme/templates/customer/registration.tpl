{**
 * Create an account page: what modules add above the form ($hook_create_account_top), the
 * customer details form (customer/_partials/customer-form.tpl) in a narrow column, and a link to
 * Sign in.
 *}
{extends file='customer/page.tpl'}

{block name='page_container_class'}container container-narrow page-main{/block}

{block name='page_title'}{l s='Create an account' d='Shop.Theme.Customeraccount'}{/block}

{block name='page_content'}
  {block name='register_form_container'}
    {$hook_create_account_top nofilter}

    {render file='customer/_partials/customer-form.tpl' ui=$register_form mode='register'}

    <div class="form-footer">
      <p>
        {l s='Already have an account?' d='Shop.Theme.Customeraccount'}
        <a href="{$urls.pages.authentication}">{l s='Sign in' d='Shop.Theme.Customeraccount'}</a>
      </p>
    </div>
  {/block}
{/block}
