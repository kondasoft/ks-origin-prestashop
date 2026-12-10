{**
 * Base layout: every storefront page renders inside this file.
 * A page template (index.tpl, catalog/product.tpl, ...) extends page.tpl, which extends the layout
 * PrestaShop picks for the page ($layout, from theme_settings in config/theme.yml).
 * Pages fill the `content` block; the head, header, and footer are shared partials.
 *}
<!doctype html>
<html lang="{$language.locale}">
  <head>
    {block name='head'}
      {include file='_partials/head.tpl'}
    {/block}
  </head>

  <body id="{$page.page_name}" class="{$page.body_classes|classnames}">
    {hook h='displayAfterBodyOpeningTag'}

    <a class="skip-link" href="#main">{l s='Skip to main content' d='Shop.Theme.Global'}</a>

    {* The cart drawer, on every page except the cart and checkout, and not in catalog mode. The
       header's cart link opens it. *}
    {$show_cart_drawer = !$configuration.is_catalog && !in_array($page.page_name, ['cart', 'checkout'])}

    {block name='header'}
      {include file='_partials/header.tpl'}
    {/block}

    {* The wrapper hooks, each shown only when a module outputs something: displayWrapperTop and
       displayWrapperBottom full width at the top and bottom of <main>, displayContentWrapperTop and
       displayContentWrapperBottom in the page's container, around its content. *}
    {capture name='wrapper_top'}{hook h='displayWrapperTop'}{/capture}
    {capture name='content_wrapper_top'}{hook h='displayContentWrapperTop'}{/capture}
    {capture name='content_wrapper_bottom'}{hook h='displayContentWrapperBottom'}{/capture}
    {capture name='wrapper_bottom'}{hook h='displayWrapperBottom'}{/capture}

    <main id="main" class="main">
      {if $smarty.capture.wrapper_top|trim}
        <div class="layout-hook">{$smarty.capture.wrapper_top nofilter}</div>
      {/if}

      {block name='notifications'}
        {include file='_partials/notifications.tpl'}
      {/block}

      {if $smarty.capture.content_wrapper_top|trim}
        <div class="container layout-hook">{$smarty.capture.content_wrapper_top nofilter}</div>
      {/if}

      {block name='content'}{/block}

      {if $smarty.capture.content_wrapper_bottom|trim}
        <div class="container layout-hook">{$smarty.capture.content_wrapper_bottom nofilter}</div>
      {/if}

      {if $smarty.capture.wrapper_bottom|trim}
        <div class="layout-hook">{$smarty.capture.wrapper_bottom nofilter}</div>
      {/if}
    </main>

    {block name='footer'}
      {include file='_partials/footer.tpl'}
    {/block}

    {block name='cart_drawer'}
      {if $show_cart_drawer}
        {include file='_partials/cart-drawer.tpl'}
      {/if}
    {/block}

    {block name='javascript_bottom'}
      {include file='_partials/javascript.tpl' position='bottom' javascript=$javascript}
    {/block}

    {* Modules' dialogs and other markup outside the page's flow *}
    {hook h='displayModalContent'}

    {hook h='displayBeforeBodyClosingTag'}
  </body>
</html>
