{**
 * Saved addresses in My account: displays each address card (customer/_partials/block-address.tpl)
 * in a grid, with a card to add a new address.
 *}
{extends file='customer/page.tpl'}

{block name='page_title'}{l s='Your addresses' d='Shop.Theme.Customeraccount'}{/block}

{block name='page_description'}
  <p class="page-description">{l s='Manage your addresses for billing and delivery to streamline your future orders.' d='Shop.Theme.Customeraccount'}</p>
{/block}

{block name='page_content'}
  <div class="addresses-grid">
    {foreach $customer.addresses as $address}
      {block name='customer_address'}
        {include file='customer/_partials/block-address.tpl' address=$address}
      {/block}
    {/foreach}

    <a class="address-card-add" href="{$urls.pages.address}" data-link-action="add-address">
      {include file='_partials/svg-icon.tpl' icon='plus' size=22}
      <span>{l s='Add new address' d='Shop.Theme.Actions'}</span>
    </a>
  </div>
{/block}
