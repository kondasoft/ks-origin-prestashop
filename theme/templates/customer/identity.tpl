{**
 * Personal information page in My account: lets the shopper edit their name, email, password,
 * birthday, and opt-ins using customer/_partials/customer-form.tpl.
 *}
{extends file='customer/page.tpl'}

{block name='page_container_class'}container container-narrow page-main{/block}

{block name='page_title'}{l s='Your personal information' d='Shop.Theme.Customeraccount'}{/block}

{block name='page_description'}
  <p class="page-description">{l s='Update your personal information to keep your account details up to date.' d='Shop.Theme.Customeraccount'}</p>
{/block}

{block name='page_content'}
  {render file='customer/_partials/customer-form.tpl' ui=$customer_form}
{/block}
