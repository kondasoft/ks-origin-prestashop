{**
 * Site header: a mobile row (menu button and search, logo, account and cart) and a desktop row
 * (logo, menu, then search, account, cart).
 *
 * The search, account, and cart links use PrestaShop's own page URLs and cart data, so they need
 * no module. Where the layout shows the cart drawer ($show_cart_drawer), the cart link opens it.
 * The menus show ps_mainmenu's links with the theme's markup: header-menu.tpl on desktop and
 * mobile-menu.tpl on mobile. The modules that usually draw these (ps_searchbar,
 * ps_customersignin, ps_shoppingcart, ps_mainmenu) are excluded from the displayTop hook below;
 * other modules on that hook still run, such as pagesnotfound, which records 404 pages there.
 * The displayBanner, displayNav1, displayNav2, and displayNavFullWidth hooks show around it,
 * each only when a module outputs something there.
 *}

{* The menu links, from the ps_mainmenu module (Modules > Main menu), which merchants edit in the
   back office. {widget_block} runs the module and assigns each key of the data it returns as a
   variable inside the block, without the module's template, CSS, or JavaScript. ps_mainmenu
   returns the root of its menu tree, so the top-level links are $children. Each link has label,
   url, current, open_in_new_window, image_urls (category menu thumbnails), and children. *}
{$menu_items = []}
{widget_block name='ps_mainmenu'}
  {$menu_items = $children}
{/widget_block}
{capture name='header_logo'}{include file='_partials/header-logo.tpl'}{/capture}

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
      {if !empty($show_cart_drawer)}data-toggle="cart-drawer"{/if}
      aria-label="{l s='Cart' d='Shop.Theme.Checkout'}">
      {include file='_partials/svg-icon.tpl' icon='bag'}
      <span class="cart-count-badge" data-item-count="{$cart.products_count}">
        {$cart.products_count}
      </span>
    </a>
  {/if}
{/capture}

{* Above the header: the displayBanner hook, where the ks_announcementbar module shows the
   announcement bar (Modules > KS Announcement bar > Configure). The mobile menu makes .header-banner inert while it is open. *}
{capture name='header_banner'}{hook h='displayBanner'}{/capture}
{if $smarty.capture.header_banner|trim}
  <div class="header-banner">
    {$smarty.capture.header_banner nofilter}
  </div>
{/if}

{* The nav hooks: displayNav1 and displayNav2, a row above the header's own (empty unless a
   merchant attaches modules in Design > Positions; config/theme.yml clears them when the theme is
   enabled), and displayNavFullWidth, full width below the header. The header draws the sign-in
   link and the cart itself, so ps_customersignin and ps_shoppingcart are excluded. A hook with
   excl and no modules makes core warn, so displayNav2 runs only when it has some. *}
{capture name='header_nav1'}{hook h='displayNav1'}{/capture}
{capture name='header_nav2'}{if Hook::getHookModuleExecList('displayNav2')}{hook h='displayNav2' excl='ps_customersignin,ps_shoppingcart'}{/if}{/capture}
{capture name='header_nav_full_width'}{hook h='displayNavFullWidth'}{/capture}
{if $smarty.capture.header_nav1|trim || $smarty.capture.header_nav2|trim}
  <div class="header-nav-row">
    <div class="container header-nav-row-inner">
      <div class="header-nav-row-start">{$smarty.capture.header_nav1 nofilter}</div>
      <div class="header-nav-row-end">{$smarty.capture.header_nav2 nofilter}</div>
    </div>
  </div>
{/if}

{$header = $modules.ks_origin.header|default:[]}
{$header_behavior = $header.behavior|default:'sticky'}
{$header_decoration = $header.bottom_decoration|default:'box-shadow'}
{$header_megamenu_ratio = $header.megamenu_image_ratio|default:'adapt'}

<header
  class="header header-decoration-{$header_decoration} section-spacing"
  data-header-behavior="{$header_behavior}"
  data-megamenu-image-ratio="{$header_megamenu_ratio}"
  {if !empty($header.css_vars)}
    style="{foreach from=$header.css_vars item=val key=prop}{$prop}: {$val}; {/foreach}"
  {/if}
>
  <div class="container">
    <div class="header-inner header-inner-mobile">
      <div class="header-icons header-icons-left">
        {if $menu_items}
          <button
            class="icon-button header-icon-link header-menu-button"
            type="button"
            data-toggle="mobile-menu-dialog"
            aria-controls="mobile-menu-dialog"
            aria-expanded="false"
            aria-label="{l s='Menu' d='Shop.Theme.Global'}"
          >
            {include file='_partials/svg-icon.tpl' icon='menu'}
          </button>
        {/if}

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

      {include file='_partials/header-menu.tpl' items=$menu_items}

      <div class="header-icons">
        {$smarty.capture.header_search nofilter}
        {$smarty.capture.header_account nofilter}
        {$smarty.capture.header_cart nofilter}
      </div>
    </div>
  </div>

  {include file='_partials/mobile-menu.tpl' items=$menu_items}

  {capture name='header_top_hook'}
    {hook h='displayTop' excl='ps_mainmenu,ps_searchbar,ps_customersignin,ps_shoppingcart'}
  {/capture}

  {if $smarty.capture.header_top_hook|trim}
    <div class="container header-hook">
      {$smarty.capture.header_top_hook nofilter}
    </div>
  {/if}
</header>

{if $smarty.capture.header_nav_full_width|trim}
  <div class="header-nav-full-width">
    {$smarty.capture.header_nav_full_width nofilter}
  </div>
{/if}
