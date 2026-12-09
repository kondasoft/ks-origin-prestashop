{**
 * Base for the pages in My account (and module pages that extend it, such as ps_emailalerts and
 * psgdpr). Shows a "Back to your account" link above the title on logged-in subpages; my-account.tpl
 * empties that block.
 *}
{extends file='page.tpl'}

{block name='page_header'}
  {block name='account_back_link'}
    {if $customer.is_logged && !$customer.is_guest}
      <a class="account-back" href="{$urls.pages.my_account}">
        {include file='_partials/svg-icon.tpl' icon='arrow-left' size=16}
        <span>{l s='Back to your account' d='Shop.Theme.Customeraccount'}</span>
      </a>
    {/if}
  {/block}

  <h1 class="page-title">{block name='page_title'}{$page.meta.title}{/block}</h1>
  {block name='page_description'}{/block}
{/block}
