{**
 * Base for the pages in My account, and for module pages that extend it (ps_emailalerts's My
 * alerts, psgdpr's personal data). While a customer is signed in, the title sits above two
 * columns: the account menu (customer/_partials/account-nav.tpl) and the page's content; from
 * 1200px the menu is a sidebar. Signed-out pages that extend this file (sign in, create account,
 * password reset, guest order lookup) keep page.tpl's single column and their own container.
 *}
{extends file='page.tpl'}

{block name='content'}
  {if $customer.is_logged && !$customer.is_guest}
    <div class="container container-account page-main">
      {block name='page_header'}
        <h1 class="page-title">{block name='page_title'}{$page.meta.title}{/block}</h1>
        {block name='page_description'}{/block}
      {/block}

      <div class="account-layout">
        {include file='customer/_partials/account-nav.tpl'}

        <div class="account-content">
          {block name='page_content'}{/block}
        </div>
      </div>
    </div>
  {else}
    {$smarty.block.parent}
  {/if}
{/block}
