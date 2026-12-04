{**
 * Stylesheets for the page.
 *
 * PrestaShop and every installed module register their CSS on every page, whether or not their
 * content shows there. KS Origin prints only the stylesheets in the allowlist below and writes the
 * rest of the styles itself. When the theme uses a module and keeps its CSS, add the stylesheet's
 * id here with the reason (find ids with {$stylesheets|@print_r}).
 *}
{* theme-main: assets/css/theme.css
   theme-custom: assets/css/custom.css, a merchant's own additions (only if the file exists)
   theme-rtl: assets/css/rtl.css, for right-to-left languages (only if the file exists) *}
{$allowed_stylesheets = ['theme-main', 'theme-custom', 'theme-rtl']}

{foreach $stylesheets.external as $stylesheet}
  {if $stylesheet.id|in_array:$allowed_stylesheets}
    <link rel="stylesheet" href="{$stylesheet.uri}" media="{$stylesheet.media}">
  {/if}
{/foreach}

{foreach $stylesheets.inline as $stylesheet}
  {if $stylesheet.id|in_array:$allowed_stylesheets}
    <style>
      {$stylesheet.content nofilter}
    </style>
  {/if}
{/foreach}
