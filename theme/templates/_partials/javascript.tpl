{**
 * Scripts for the page: in the head, the files with defer and the head's inline scripts; at the
 * end of <body>, that position's inline scripts.
 *
 * PrestaShop and every installed module register their JavaScript on every page, whether or not
 * their content shows there. KS Origin prints only the scripts and JavaScript variables in the
 * allowlists below and writes the rest itself. When the theme needs one, add its id or variable
 * name here with the reason (find them with {$javascript|@print_r} and {$vars|@print_r}).
 *
 * Not allowed: PrestaShop's themes/core.js (id `corejs`), which holds jQuery and the core
 * storefront behavior (AJAX add to cart, product options, checkout, address forms). product.js,
 * cart.js, and checkout.js call the endpoints core uses instead. The `prestashop` variable (the
 * shop, cart, and customer data core.js reads) is printed only where a module needs it.
 *
 * The ks_origin module applies the script allowlist before PrestaShop merges the files: with
 * "Combine, compress and cache" on (Advanced Parameters > Performance), it puts them in one file
 * per position (head-js-ccc, bottom-js-ccc), which then holds only the allowed ones. Without the
 * module's files, the list is PrestaShop's.
 *
 * PrestaShop registers theme.js and custom.js for the end of <body>, and the theme registers its
 * other scripts there too (config/theme.yml). The head prints those files with defer: the browser fetches them
 * while it reads the page and runs them in order once it has read it. They are registered without
 * defer, which "Combine, compress and cache" needs to merge them (it leaves deferred files out);
 * defer is added here, when printing. Files already registered with async or defer keep it.
 *
 * Usage: {include file='_partials/javascript.tpl' position='head' javascript=$javascript vars=$js_custom_vars}
 * Parameters: position (head or bottom), javascript (PrestaShop's lists for both positions), vars
 *}
{* theme-main: assets/js/theme.js
   theme-header: assets/js/header.js, on every page (config/theme.yml)
   theme-wishlist: assets/js/wishlist.js, the controls for blockwishlist
   theme-cart: assets/js/cart.js, on every page (config/theme.yml)
   theme-listing: assets/js/listing.js, on product listing pages (config/theme.yml)
   theme-product: assets/js/product.js, on product pages (config/theme.yml)
   theme-checkout: assets/js/checkout.js, on the checkout (config/theme.yml)
   theme-account: assets/js/account.js, on the My account pages (config/theme.yml; on module
     pages, the ks_origin module)
   theme-custom: assets/js/custom.js, a merchant's own additions (only if the file exists) *}
{$allowed_scripts = ['theme-main', 'theme-header', 'theme-cart', 'theme-listing', 'theme-product', 'theme-checkout', 'theme-account', 'theme-custom']}
{$allowed_vars = []}
{* Only the official module's saved combinations and list IDs are needed. Wishlist actions use theme controls. *}
{if !empty($modules.ks_origin.wishlist)}
  {$allowed_scripts[] = 'theme-wishlist'}
  {$allowed_vars[] = 'productsAlreadyTagged'}
{/if}
{$allowed_var_prefixes = []}

{* PrestaShop Checkout (ps_checkout, PayPal and cards), on the checkout: its script
   (ps_checkoutFront, from PrestaShop's CDN), its settings (the variables starting with
   ps_checkout), and the prestashop variable, whose cart total and customer it reads and on which
   it listens for cart and carrier changes (checkout.js adds the on and emit methods core.js
   would). *}
{if isset($page.page_name) && $page.page_name == 'checkout'}
  {$allowed_scripts[] = 'ps_checkoutFront'}
  {$allowed_vars[] = 'prestashop'}
  {$allowed_var_prefixes[] = 'ps_checkout'}
{/if}

{widget_block name='ks_origin' hook='ksOriginAssets' allowed_scripts=$allowed_scripts}
  {if isset($ks_origin_javascript)}
    {$page_scripts = $ks_origin_javascript}
  {else}
    {$page_scripts = $javascript}
  {/if}

  {if $position == 'head'}
    {foreach ['head', 'bottom'] as $file_position}
      {foreach $page_scripts[$file_position].external as $js}
        {if $js.id|in_array:$allowed_scripts || $js.id == "`$file_position`-js-ccc"}
          <script src="{$js.uri}" {if $js.attribute}{$js.attribute}{else}defer{/if}></script>
        {/if}
      {/foreach}
    {/foreach}
  {/if}

  {foreach $page_scripts[$position].inline as $js}
    {if $js.id|in_array:$allowed_scripts}
      <script>
        {$js.content nofilter}
      </script>
    {/if}
  {/foreach}
{/widget_block}

{if isset($vars) && $vars|@count}
  {capture name='js_vars'}
    {foreach from=$vars key=var_name item=var_value}
      {$var_allowed = $var_name|in_array:$allowed_vars}
      {foreach $allowed_var_prefixes as $prefix}
        {if $var_name|strpos:$prefix === 0}{$var_allowed = true}{/if}
      {/foreach}
      {if $var_allowed}
        var {$var_name} = {$var_value|json_encode nofilter};
      {/if}
    {/foreach}
  {/capture}
  {if $smarty.capture.js_vars|trim}
    <script>{$smarty.capture.js_vars nofilter}</script>
  {/if}
{/if}
