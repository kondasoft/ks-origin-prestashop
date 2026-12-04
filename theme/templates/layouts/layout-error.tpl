{**
 * Standalone layout for the maintenance, restricted country, and forbidden pages.
 * PrestaShop renders these outside the normal page flow: for the forbidden page it assigns only
 * $shop, $urls, and $stylesheets, so this layout must not rely on any other variable.
 *}
<!doctype html>
<html lang="{if isset($language)}{$language.locale}{else}en{/if}">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{block name='head_seo_title'}{$shop.name}{/block}</title>
    <meta name="robots" content="noindex">

    {block name='stylesheets'}
      {include file='_partials/stylesheets.tpl' stylesheets=$stylesheets}
    {/block}
  </head>

  <body class="layout-error">
    <main id="main" class="main container error-page">
      {if !empty($shop.logo_details)}
        <img
          class="error-page-logo"
          src="{$shop.logo_details.src}"
          alt="{$shop.name}"
          width="{$shop.logo_details.width}"
          height="{$shop.logo_details.height}"
        >
      {/if}

      {block name='content'}{/block}
    </main>
  </body>
</html>
