{**
 * Layout without header and footer. PrestaShop uses it instead of the page's layout when a URL has
 * content_only=1, for example a CMS page opened in a modal or an iframe.
 *}
<!doctype html>
<html lang="{$language.locale}">
  <head>
    {block name='head'}
      {include file='_partials/head.tpl'}
    {/block}
  </head>

  <body id="{$page.page_name}" class="{$page.body_classes|classnames}">
    <main id="main" class="main">
      {block name='notifications'}
        {include file='_partials/notifications.tpl'}
      {/block}

      {block name='content'}{/block}
    </main>

    {block name='javascript_bottom'}
      {include file='_partials/javascript.tpl' position='bottom' javascript=$javascript.bottom}
    {/block}
  </body>
</html>
