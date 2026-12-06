{**
 * Scripts for the page, in the head or at the end of <body>.
 *
 * PrestaShop and every installed module register their JavaScript on every page, whether or not
 * their content shows there. KS Origin prints only the scripts and JavaScript variables in the
 * allowlists below and writes the rest itself. When the theme needs one, add its id or variable
 * name here with the reason (find them with {$javascript|@print_r} and {$vars|@print_r}).
 *
 * Not allowed yet: PrestaShop's themes/core.js (id `corejs`), which holds jQuery and the core
 * storefront behavior (AJAX add to cart, product options, checkout, address forms), and the
 * `prestashop` variable it reads. Decide on them when building the product, cart, and checkout.
 *
 * The ks_origin module applies the script allowlist before PrestaShop merges the files: with
 * "Combine, compress and cache" on (Advanced Parameters > Performance), it puts them in one file
 * per position (head-js-ccc, bottom-js-ccc), which then holds only the allowed ones. Without the
 * module's files, the list is PrestaShop's.
 *
 * Usage: {include file='_partials/javascript.tpl' position='head' javascript=$javascript.head vars=$js_custom_vars}
 * Parameters: position (head or bottom), javascript (PrestaShop's list for that position), vars
 *}
{* theme-main: assets/js/theme.js
   theme-custom: assets/js/custom.js, a merchant's own additions (only if the file exists) *}
{$allowed_scripts = ['theme-main', 'theme-custom']}
{$allowed_vars = []}

{widget_block name='ks_origin' hook='ksOriginAssets' allowed_scripts=$allowed_scripts}
  {if isset($ks_origin_javascript[$position])}
    {$page_scripts = $ks_origin_javascript[$position]}
  {else}
    {$page_scripts = $javascript}
  {/if}

  {foreach $page_scripts.external as $js}
    {if $js.id|in_array:$allowed_scripts || $js.id == "`$position`-js-ccc"}
      <script src="{$js.uri}" {$js.attribute}></script>
    {/if}
  {/foreach}

  {foreach $page_scripts.inline as $js}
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
      {if $var_name|in_array:$allowed_vars}
        var {$var_name} = {$var_value|json_encode nofilter};
      {/if}
    {/foreach}
  {/capture}
  {if $smarty.capture.js_vars|trim}
    <script>{$smarty.capture.js_vars nofilter}</script>
  {/if}
{/if}
