{**
 * Stylesheets for the page.
 *
 * PrestaShop and every installed module register their CSS on every page, whether or not their
 * content shows there. KS Origin prints only the stylesheets in the allowlist below and writes the
 * rest of the styles itself. When the theme uses a module and keeps its CSS, add the stylesheet's
 * id here with the reason (find ids with {$stylesheets|@print_r}).
 *
 * The ks_origin module applies the allowlist before PrestaShop merges the files: with "Combine,
 * compress and cache" on (Advanced Parameters > Performance), it puts them in one file, theme-ccc,
 * which then holds only the allowed ones. Without the module's files, the list is PrestaShop's.
 *}
{* theme-main: assets/css/theme.css
   theme-header, theme-product-card, theme-footer: assets/css/header.css, product-card.css, and
     footer.css, on every page (config/theme.yml)
   theme-listing: assets/css/listing.css, on product listing pages (config/theme.yml)
   theme-hero: assets/css/hero.css, for the ks_hero module's blocks: on the homepage
     (config/theme.yml), and on the other pages where a block shows (the module)
   theme-categories: assets/css/categories.css, for the ks_categories module's blocks: on the
     homepage (config/theme.yml), and on the other pages where a block shows (the module)
   theme-image-with-text: assets/css/image-with-text.css, for the ks_imagewithtext module's
     blocks: on the homepage (config/theme.yml), and on the other pages where a block shows (the
     module)
   theme-video-with-text: assets/css/video-with-text.css, for the ks_videowithtext module's
     blocks: on the homepage (config/theme.yml), and on the other pages where a block shows (the
     module)
   theme-columns: assets/css/columns.css, for the ks_columns module's blocks: on the homepage
     (config/theme.yml), and on the other pages where a block shows (the module)
   theme-rich-text: assets/css/rich-text.css, for the ks_richtext module's blocks: loaded by the
     module on pages where a block shows
   theme-product: assets/css/product.css, on product pages (config/theme.yml)
   theme-product-lazy: assets/css/product-lazy.css, the full-screen image viewer, on product
     pages, deferred (below)
   theme-contact: assets/css/contact.css, on the contact page (config/theme.yml)
   theme-stores: assets/css/stores.css, on the stores page (config/theme.yml)
   theme-sitemap: assets/css/sitemap.css, on the sitemap page (config/theme.yml)
   theme-cms: assets/css/cms.css, on the CMS pages and categories (config/theme.yml)
   theme-account: assets/css/account.css, on the My account pages (config/theme.yml; on module
     pages, the ks_origin module)
   theme-checkout: assets/css/checkout.css, on the checkout and the order confirmation
     (config/theme.yml)
   theme-lazy: assets/css/lazy.css, on every page, deferred (below)
   theme-cart: assets/css/cart.css, the cart's products and totals (the cart drawer, the cart
     page, the checkout's order summary), on every page, deferred except on the cart page, the
     checkout, and the order confirmation (below)
   theme-custom: assets/css/custom.css, a merchant's own additions (only if the file exists)
   theme-rtl: assets/css/rtl.css, for right-to-left languages (only if the file exists)
   ps-checkout-css-paymentOptions: PrestaShop Checkout's (ps_checkout) styles, on the checkout:
     its loading overlay, dialogs, and card form (checkout.css overrides its option labels) *}
{$allowed_stylesheets = [
  'theme-main',
  'theme-header',
  'theme-product-card',
  'theme-footer',
  'theme-listing',
  'theme-hero',
  'theme-categories',
  'theme-image-with-text',
  'theme-video-with-text',
  'theme-columns',
  'theme-rich-text',
  'theme-product',
  'theme-product-lazy',
  'theme-contact',
  'theme-stores',
  'theme-sitemap',
  'theme-cms',
  'theme-account',
  'theme-checkout',
  'theme-lazy',
  'theme-cart',
  'theme-custom',
  'theme-rtl'
]}
{* The error and maintenance pages (layouts/layout-error.tpl) have no $page *}
{$page_name = ''}
{if isset($page.page_name)}{$page_name = $page.page_name}{/if}
{if $page_name == 'checkout'}{$allowed_stylesheets[] = 'ps-checkout-css-paymentOptions'}{/if}

{* Loaded without holding up the first render: registered with media "print" (config/theme.yml),
   which the browser fetches at low priority, then switched to all once loaded. Without
   JavaScript, the <noscript> copy loads it normally. The cart page, the checkout, and the order
   confirmation show the cart's or the order's products from the start, so they load theme-cart
   normally. *}
{$deferred_stylesheets = ['theme-lazy', 'theme-product-lazy']}
{if !in_array($page_name, ['cart', 'checkout', 'order-confirmation'])}{$deferred_stylesheets[] = 'theme-cart'}{/if}

{widget_block name='ks_origin' hook='ksOriginAssets' allowed_stylesheets=$allowed_stylesheets}
  {$page_stylesheets = $ks_origin_stylesheets|default:$stylesheets}

  {foreach $page_stylesheets.external as $stylesheet}
    {if $stylesheet.id|in_array:$deferred_stylesheets}
      <link rel="stylesheet" href="{$stylesheet.uri}" media="print" onload="this.media='all'">
      <noscript><link rel="stylesheet" href="{$stylesheet.uri}"></noscript>
    {elseif $stylesheet.id == 'theme-cart'}
      <link rel="stylesheet" href="{$stylesheet.uri}">
    {elseif $stylesheet.id|in_array:$allowed_stylesheets || $stylesheet.id == 'theme-ccc'}
      <link rel="stylesheet" href="{$stylesheet.uri}" media="{$stylesheet.media}">
    {/if}
  {/foreach}

  {foreach $page_stylesheets.inline as $stylesheet}
    {if $stylesheet.id|in_array:$allowed_stylesheets}
      <style>
        {$stylesheet.content nofilter}
      </style>
    {/if}
  {/foreach}
{/widget_block}
