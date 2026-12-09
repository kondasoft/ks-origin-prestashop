{**
 * Add or update an address in My account, using customer/_partials/address-form.tpl.
 *}
{extends file='customer/page.tpl'}

{block name='page_container_class'}container container-narrow page-main{/block}

{block name='page_title'}
  {if $editing}
    {l s='Update your address' d='Shop.Theme.Customeraccount'}
  {else}
    {l s='New address' d='Shop.Theme.Customeraccount'}
  {/if}
{/block}

{block name='page_description'}
  {if !$editing}
    <p class="page-description">{l s='Add a new address to your account.' d='Shop.Theme.Customeraccount'}</p>
  {/if}
{/block}

{block name='page_content'}
  {render file='customer/_partials/address-form.tpl' ui=$address_form}
{/block}
