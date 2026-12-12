{**
 * Site header: a mobile row (menu and search, logo, wishlist or account, cart) and a desktop row
 * (logo, menu, then language and currency selectors when active, search, account, wishlist, cart).
 *
 * The search, account, and cart links use PrestaShop's own page URLs and cart data, so they need
 * no module. Where the layout shows the cart drawer ($show_cart_drawer), the cart link opens it.
 * The language and currency buttons open the shared dialogs in _partials/localization-dialogs.tpl
 * using data read from ps_languageselector and ps_currencyselector in the layout (and appear in
 * the mobile menu below 1200px). The menus show ps_mainmenu's links with the theme's markup:
 * header-menu.tpl on desktop and mobile-menu.tpl on mobile. The modules that usually draw these
 * (ps_searchbar, ps_customersignin, ps_shoppingcart, ps_mainmenu, ps_languageselector,
 * ps_currencyselector) are excluded from the displayNav2 and displayTop hooks below; other modules
 * on those hooks still run, such as pagesnotfound, which records 404 pages on displayTop.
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

{* ps_mainmenu never marks a custom link (Modules > Main menu > links) as the current page. On the
   homepage, mark the top-level links that point to it: this shop's address, with or without
   index.php, or the homepage's own address (which can carry a language, such as /en/). *}
{if $page.page_name == 'index'}
  {$home_path = $urls.pages.index|replace:$urls.base_url:'/'|regex_replace:'#(index\.php)?/?$#':''}
  {foreach $menu_items as $key => $item}
    {$item_path = $item.url|replace:$urls.base_url:'/'|regex_replace:'#(index\.php)?/?$#':''}
    {if !$item.current && ($item_path == '' || $item_path == $home_path)}
      {$menu_items[$key].current = true}
    {/if}
  {/foreach}
{/if}
{capture name='header_logo'}{include file='_partials/header-logo.tpl'}{/capture}

{capture name='header_search'}
  <a
    class="icon-button header-icon-link"
    href="{$urls.pages.search}"
    {if !empty($modules.ks_origin.search.enabled)}data-toggle="search-dialog"{/if}
    aria-label="{l s='Search' d='Shop.Theme.Catalog'}"
  >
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

{* On mobile the wishlist takes the account icon's place. Keep the menu available even
   when the account link is its only item. *}
{$show_header_wishlist = !empty($modules.ks_origin.wishlist.header)}
{$show_mobile_menu = $menu_items || $show_header_wishlist || !empty($show_language_selector) || !empty($show_currency_selector)}
{capture name='header_wishlist'}
  {if $show_header_wishlist}
    {* A customer with one list goes straight to it; otherwise, to My wishlists. *}
    {$wishlist_link = {url entity='module' name='blockwishlist' controller='lists'}}
    {widget_block name='ks_origin' hook='ksOriginWishlists'}
      {if $customer_lists|count == 1}{$wishlist_link = $customer_lists[0].url}{/if}
    {/widget_block}
    <a class="icon-button header-icon-link" href="{$wishlist_link}" data-wishlist-link>
      {include file='_partials/svg-icon.tpl' icon='heart'}
      <span class="visually-hidden">{l s='My wishlists' d='Shop.Theme.Customeraccount'}</span>
      <span class="wishlist-count-badge" data-item-count="0">0</span>
    </a>
  {/if}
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
   link, cart, and language and currency selectors itself, so those modules are excluded. A hook
   with excl and no modules makes core warn, so displayNav2 runs only when it has some. *}
{capture name='header_nav1'}{hook h='displayNav1'}{/capture}
{capture name='header_nav2'}{if Hook::getHookModuleExecList('displayNav2')}{hook h='displayNav2' excl='ps_customersignin,ps_shoppingcart,ps_languageselector,ps_currencyselector'}{/if}{/capture}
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
        {if $show_mobile_menu}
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
        {if $show_header_wishlist}
          {$smarty.capture.header_wishlist nofilter}
        {else}
          {$smarty.capture.header_account nofilter}
        {/if}
        {$smarty.capture.header_cart nofilter}
      </div>
    </div>

    <div class="header-inner header-inner-desktop">
      {$smarty.capture.header_logo nofilter}

      {include file='_partials/header-menu.tpl' items=$menu_items accent_links=$header.accent_links|default:[]}

      <div class="header-icons">
        {if !empty($show_language_selector)}
          <button
            class="icon-button header-icon-link"
            type="button"
            data-toggle="languages-dialog"
            aria-controls="languages-dialog"
            aria-haspopup="dialog"
            aria-label="{l s='Language' d='Shop.Theme.Global'}: {$localization_current_language.name_simple}"
          >
            {include file='_partials/svg-icon.tpl' icon='translate'}
          </button>
        {/if}

        {if !empty($show_currency_selector)}
          <button
            class="icon-button header-icon-link"
            type="button"
            data-toggle="currencies-dialog"
            aria-controls="currencies-dialog"
            aria-haspopup="dialog"
            aria-label="{l s='Currency' d='Shop.Theme.Global'}: {$localization_current_currency.name} ({$localization_current_currency.iso_code})"
          >
            <span class="localization-currency-code" aria-hidden="true">
              {$localization_current_currency.iso_code}
            </span>
          </button>
        {/if}

        {$smarty.capture.header_search nofilter}
        {$smarty.capture.header_account nofilter}
        {$smarty.capture.header_wishlist nofilter}
        {$smarty.capture.header_cart nofilter}
      </div>
    </div>
  </div>

  {include file='_partials/mobile-menu.tpl' items=$menu_items accent_links=$header.accent_links|default:[] account_in_menu=$show_header_wishlist}

  {capture name='header_top_hook'}
    {hook h='displayTop' excl='ps_mainmenu,ps_searchbar,ps_customersignin,ps_shoppingcart,ps_languageselector,ps_currencyselector'}
  {/capture}

  {if $smarty.capture.header_top_hook|trim}
    <div class="container header-hook">
      {$smarty.capture.header_top_hook nofilter}
    </div>
  {/if}
</header>

{if !empty($modules.ks_origin.search.enabled)}
  {include file='_partials/search-dialog.tpl' search_settings=$modules.ks_origin.search}
{/if}

{if $smarty.capture.header_nav_full_width|trim}
  <div class="header-nav-full-width">
    {$smarty.capture.header_nav_full_width nofilter}
  </div>
{/if}
