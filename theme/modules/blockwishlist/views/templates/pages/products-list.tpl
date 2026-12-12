{** Saved combinations on private and shared wishlist links. The owner gets a link back to their
    lists, the list's Share button, and a Remove button under each product; a shared link shows
    the list's name and products only. *}
{extends file='page.tpl'}

{block name='page_header'}
  {$total = $listing.pagination.total_items|default:0}
  <header class="wishlist-view-header">
    {if !$isGuest}
      <a class="wishlist-view-back" href="{$wishlistsLink}">
        {include file='_partials/svg-icon.tpl' icon='chevron-left' size=16}
        <span>{l s='My wishlists' d='Shop.Theme.Customeraccount'}</span>
      </a>
    {/if}
    <div class="wishlist-view-heading">
      <div>
        <h1 class="page-title">{$wishlistName}</h1>
        <p class="wishlist-view-count">
          {if $total == 0}
            {l s='No products yet' d='Shop.Theme.Customeraccount'}
          {elseif $total == 1}
            {l s='1 product' d='Shop.Theme.Customeraccount'}
          {else}
            {l s='%count% products' sprintf=['%count%' => $total] d='Shop.Theme.Customeraccount'}
          {/if}
        </p>
      </div>
      {if !$isGuest}
        {* The sharing link (with the list's token), from the owner's lists *}
        {widget_block name='ks_origin' hook='ksOriginWishlists'}
          {foreach $customer_lists as $customer_list}
            {if $customer_list.id == $id}
              {include file='_partials/share-button.tpl' id="wishlist-{$id}" title=$wishlistName url=$customer_list.share}
            {/if}
          {/foreach}
        {/widget_block}
      {/if}
    </div>
  </header>
{/block}

{block name='page_content'}
  {if $listing.products}
    <ul class="product-grid" role="list" data-wishlist-view>
      {foreach $listing.products as $product}
        <li class="product-grid-item">
          {include file='catalog/_partials/miniatures/product.tpl' product=$product}
          {if !$isGuest}
            <button
              type="button"
              class="btn btn-sm btn-surface wishlist-remove"
              data-remove-list="{$id}"
              data-product="{$product.id_product}"
              data-attribute="{$product.id_product_attribute|default:0}"
            >{l s='Remove from wishlist' d='Shop.Theme.Actions'}</button>
          {/if}
        </li>
      {/foreach}
    </ul>
    {include file='_partials/pagination.tpl' pagination=$listing.pagination}
    <p class="alert alert-error" role="alert" hidden></p>
  {else}
    <div class="wishlist-view-empty">
      <p>{l s='This wishlist is empty.' d='Shop.Theme.Customeraccount'}</p>
      <a class="btn btn-accent-solid" href="{$urls.pages.index}">{l s='Continue shopping' d='Shop.Theme.Actions'}</a>
    </div>
  {/if}
{/block}
