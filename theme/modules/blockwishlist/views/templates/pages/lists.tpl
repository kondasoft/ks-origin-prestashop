{** The customer's wishlists in My account: a card for each list (its products' count, Share,
    Rename, and Delete; the default list can't be deleted), a card to create one, and the
    rename dialog. wishlist.js submits each action to blockwishlist and reloads the page after
    a successful change. *}
{extends file='customer/page.tpl'}

{block name='page_title'}{$wishlistsTitlePage|default:{l s='My wishlists' d='Shop.Theme.Customeraccount'}}{/block}

{block name='page_description'}
  <p class="page-description">{l s='Select the heart on a product to save it here. Share a list with its link.' d='Shop.Theme.Customeraccount'}</p>
{/block}

{block name='page_content'}
  <div data-wishlist-manager>
    <p class="alert alert-error" role="alert" hidden></p>

    <div class="wishlist-grid">
      {widget_block name='ks_origin' hook='ksOriginWishlists'}
        {foreach $customer_lists as $list}
          <article class="wishlist-card">
            <h2 class="wishlist-card-name"><a href="{$list.url}">{$list.name}</a></h2>
            <p class="wishlist-card-count">
              {if $list.count == 0}
                {l s='No products yet' d='Shop.Theme.Customeraccount'}
              {elseif $list.count == 1}
                {l s='1 product' d='Shop.Theme.Customeraccount'}
              {else}
                {l s='%count% products' sprintf=['%count%' => $list.count] d='Shop.Theme.Customeraccount'}
              {/if}
            </p>
            <div class="wishlist-card-actions">
              {include file='_partials/share-button.tpl' id="wishlist-{$list.id}" title=$list.name url=$list.share}
              <button
                class="btn btn-sm btn-surface"
                type="button"
                data-toggle="wishlist-rename-dialog"
                data-rename-list="{$list.id}"
                data-name="{$list.name}"
              >{l s='Rename' d='Shop.Theme.Actions'}</button>
              {if !$list.default}
                <form data-action="deleteWishlist" data-list="{$list.id}" data-confirm="{l s='Delete this wishlist and all its saved products?' d='Shop.Theme.Customeraccount'}">
                  <button class="btn btn-sm btn-text-outline wishlist-card-delete" type="submit">{l s='Delete' d='Shop.Theme.Actions'}</button>
                </form>
              {/if}
            </div>
          </article>
        {/foreach}
      {/widget_block}

      <form class="wishlist-card wishlist-card-new" data-action="createNewWishlist">
        <label class="field-label" for="wishlist-new-name">{l s='New wishlist' d='Shop.Theme.Customeraccount'}</label>
        <div class="wishlist-form">
          <input class="input" id="wishlist-new-name" name="name" required maxlength="64" autocomplete="off">
          <button class="btn btn-accent-solid" type="submit">{l s='Create' d='Shop.Theme.Actions'}</button>
        </div>
      </form>
    </div>

    <ks-dialog>
      <dialog class="dialog dialog-modal" id="wishlist-rename-dialog" aria-labelledby="wishlist-rename-title">
        <div class="dialog-header">
          <h2 class="dialog-title" id="wishlist-rename-title">{l s='Rename wishlist' d='Shop.Theme.Customeraccount'}</h2>
          <button class="icon-button dialog-close" type="button" data-dialog-close aria-label="{l s='Close' d='Shop.Theme.Global'}">
            {include file='_partials/svg-icon.tpl' icon='close'}
          </button>
        </div>
        <div class="dialog-body">
          <form id="wishlist-rename-form" data-action="renameWishlist" data-wishlist-rename>
            <label class="field-label" for="wishlist-rename-name">{l s='Wishlist name' d='Shop.Theme.Customeraccount'}</label>
            <input class="input" id="wishlist-rename-name" name="name" required maxlength="64" autocomplete="off" autofocus>
            <p class="alert alert-error wishlist-rename-error" role="alert" hidden></p>
          </form>
        </div>
        <div class="dialog-footer">
          <button class="btn btn-accent-solid" type="submit" form="wishlist-rename-form">{l s='Save' d='Shop.Theme.Actions'}</button>
        </div>
      </dialog>
    </ks-dialog>
  </div>
{/block}
