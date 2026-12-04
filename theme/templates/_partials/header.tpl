{**
 * Site header, modeled on KS Origin for Shopify: a mobile row (search, logo, account, cart) and a
 * desktop row (logo, menu, then search, account, cart). The mobile menu comes in a later step.
 *
 * The search, account, and cart links use PrestaShop's own page URLs and cart data, so they need
 * no module; the menu renders ps_mainmenu's links with the theme's markup (header-menu.tpl).
 * The modules that usually draw them (ps_searchbar, ps_customersignin, ps_shoppingcart,
 * ps_mainmenu) are excluded from the displayTop hook below;
 * other modules on that hook still run, such as pagesnotfound, which records 404 pages there.
 *}
{capture name='header_logo'}
  <a class="header-logo" href="{$urls.pages.index}">
    {if !empty($shop.logo_details)}
      <img
        class="header-logo-image"
        src="{$shop.logo_details.src}"
        alt="{$shop.name}"
        width="{$shop.logo_details.width}"
        height="{$shop.logo_details.height}"
        fetchpriority="high"
      >
    {else}
      <span class="header-logo-text">{$shop.name}</span>
    {/if}
  </a>
{/capture}

{capture name='header_search'}
  <a class="icon-button header-icon-link" href="{$urls.pages.search}" aria-label="{l s='Search' d='Shop.Theme.Catalog'}">
    {include file='_partials/svg-icon.tpl' icon='search'}
  </a>
{/capture}

{capture name='header_account'}
  <a
    class="icon-button header-icon-link"
    href="{$urls.pages.my_account}"
    aria-label="{if $customer.is_logged}{l s='View my customer account' d='Shop.Theme.Customeraccount'}{else}{l s='Sign in' d='Shop.Theme.Actions'}{/if}"
  >
    {include file='_partials/svg-icon.tpl' icon='account'}
  </a>
{/capture}

{capture name='header_cart'}
  {* Catalog mode (Shop Parameters > Product Settings) turns off ordering, so there is no cart. *}
  {if !$configuration.is_catalog}
    <a
      class="icon-button header-icon-link header-cart-link"
      href="{$urls.pages.cart}"
      aria-label="{l s='Cart' d='Shop.Theme.Checkout'}">
      {include file='_partials/svg-icon.tpl' icon='bag'}
      <span class="cart-count-badge" data-item-count="{$cart.products_count}">
        {$cart.products_count}
      </span>
    </a>
  {/if}
{/capture}

<header class="header">
  <div class="container">
    <div class="header-inner header-inner-mobile">
      <div class="header-icons header-icons-left">
        {$smarty.capture.header_search nofilter}
      </div>

      {$smarty.capture.header_logo nofilter}

      <div class="header-icons header-icons-right">
        {$smarty.capture.header_account nofilter}
        {$smarty.capture.header_cart nofilter}
      </div>
    </div>

    <div class="header-inner header-inner-desktop">
      {$smarty.capture.header_logo nofilter}

      {include file='_partials/header-menu.tpl'}

      <div class="header-icons">
        {$smarty.capture.header_search nofilter}
        {$smarty.capture.header_account nofilter}
        {$smarty.capture.header_cart nofilter}
      </div>
    </div>
  </div>

  {capture name='header_top_hook'}
    {hook h='displayTop' excl='ps_mainmenu,ps_searchbar,ps_customersignin,ps_shoppingcart'}
  {/capture}
  
  {if $smarty.capture.header_top_hook|trim}
    <div class="container header-hook">
      {$smarty.capture.header_top_hook nofilter}
    </div>
  {/if}
</header>
