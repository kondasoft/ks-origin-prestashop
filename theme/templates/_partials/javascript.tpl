{**
 * Scripts registered for the page, in the head or at the end of <body>: PrestaShop's
 * themes/core.js, the theme's assets/js/theme.js, and module scripts.
 * In the head it also prints the JavaScript variables modules and core share (`vars`), such as
 * the `prestashop` object.
 *}
{foreach $javascript.external as $js}
  <script src="{$js.uri}" {$js.attribute}></script>
{/foreach}

{foreach $javascript.inline as $js}
  <script>
    {$js.content nofilter}
  </script>
{/foreach}

{if isset($vars) && $vars|@count}
  <script>
    {foreach from=$vars key=var_name item=var_value}
      var {$var_name} = {$var_value|json_encode nofilter};
    {/foreach}
  </script>
{/if}
