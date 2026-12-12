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

  <body id="{$page.page_name}" class="{$page.body_classes|classnames}"{if !empty($modules.ks_origin.wishlist.cards) && $page.page_name != 'checkout'} data-wishlist-cards{/if}>
    {hook h='displayAfterBodyOpeningTag'}

    <a class="skip-link" href="#main">{l s='Skip to main content' d='Shop.Theme.Global'}</a>

    {* The cart drawer, on every page except the cart and checkout, and not in catalog mode. The
       header's cart link opens it. *}
    {$show_cart_drawer = !$configuration.is_catalog && !in_array($page.page_name, ['cart', 'checkout'])}

    {* Language and currency data, read once from ps_languageselector and ps_currencyselector for
       the header, mobile menu, footer, and shared dialogs. Skipped on the checkout, which uses its
       own minimal header and footer, and currencies are skipped in catalog mode. *}
    {$localization_languages = []}
    {$localization_current_language = []}
    {$localization_currencies = []}
    {$localization_current_currency = []}
    {if $page.page_name != 'checkout'}
      {widget_block name='ps_languageselector'}
        {if !empty($languages)}
          {$localization_languages = $languages}
          {$localization_current_language = $current_language}
        {/if}
      {/widget_block}
      {if !$configuration.is_catalog}
        {widget_block name='ps_currencyselector'}
          {if !empty($currencies)}
            {$localization_currencies = $currencies}
            {$localization_current_currency = $current_currency}
          {/if}
        {/widget_block}
      {/if}
    {/if}
    {$show_language_selector = count($localization_languages) > 1 && !empty($localization_current_language)}
    {$show_currency_selector = !$configuration.is_catalog && count($localization_currencies) > 1 && !empty($localization_current_currency)}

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

    {block name='quick_view'}
      {if !$configuration.is_catalog && $page.page_name != 'checkout' && $modules.ks_origin.product_card.show_button|default:true && $modules.ks_origin.product_card.quick_view|default:true}
        <ks-quick-view{if $page.page_name != 'product'} data-assets="{$urls.theme_assets}" data-assets-version="{$modules.ks_origin.quick_view_version|default:''}"{/if}>
          <dialog id="quick-view" class="dialog dialog-modal quick-view" aria-labelledby="quick-view-title quick-view-product-name">
            <div class="dialog-header">
              <h2 id="quick-view-title" class="dialog-title">{l s='Quick view' d='Shop.Theme.Actions'}</h2>
              <button class="icon-button dialog-close" type="button" data-dialog-close aria-label="{l s='Close' d='Shop.Theme.Global'}">
                {include file='_partials/svg-icon.tpl' icon='close'}
              </button>
            </div>
            <div class="dialog-body"></div>
          </dialog>
        </ks-quick-view>
      {/if}
    {/block}

    {if !empty($modules.ks_origin.wishlist) && $page.page_name != 'checkout'}
      {include file='_partials/wishlist-dialog.tpl'}
    {/if}

    {block name='cart_drawer'}
      {if $show_cart_drawer}
        {include file='_partials/cart-drawer.tpl'}
      {/if}
    {/block}

    {block name='localization_dialogs'}
      {if $show_language_selector || $show_currency_selector}
        {include file='_partials/localization-dialogs.tpl'}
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
