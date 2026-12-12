{** Link from the My account menu to the customer's own wishlists. *}
<a class="account-nav-link" href="{$url}"{if $page.page_name == 'module-blockwishlist-lists'} aria-current="page"{/if}>
  {include file='_partials/svg-icon.tpl' icon='heart' size=18}
  <span>{$wishlistsTitlePage|default:{l s='My wishlists' d='Shop.Theme.Customeraccount'}}</span>
</a>
