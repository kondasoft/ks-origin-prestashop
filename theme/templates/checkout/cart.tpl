{**
 * Cart page: the title, then the cart's products (checkout/_partials/cart-detailed.tpl) and the
 * order summary, a box below them, beside them from 1200px: the totals
 * (cart-detailed-totals.tpl), the promo code (cart-voucher.tpl), and the checkout button
 * (cart-detailed-actions.tpl), followed by customer reassurance. While the cart is empty, the
 * summary hides, and the products' part shows a message and a Continue shopping link in place of
 * the title. The layout leaves out the cart drawer here.
 *
 * <ks-cart-contents> in assets/js/cart.js changes quantities, removes products, and applies and
 * removes promo codes without leaving the page, and after each change renders those parts again
 * with PrestaShop's cart refresh (data-refresh-url).
 *
 * Hooks for modules: displayShoppingCartFooter below the products (Cross-selling is rendered in
 * the refreshed product partial), displayShoppingCart and displayCartBelowSummary at the top and
 * bottom of the summary, and displayReassurance after the checkout button.
 *}
{extends file='page.tpl'}

{block name='page_title'}{l s='Cart' d='Shop.Theme.Checkout'}{/block}

{block name='page_content'}
  {block name='cart_overview'}
    <ks-cart-contents
      class="cart-page"
      data-refresh-url="{url entity='cart' params=['ajax' => 1, 'action' => 'refresh', 'ks_cart_page' => 1]}"
      data-error-text="{l s='The cart could not be updated. Please try again.' d='Shop.Theme.Checkout'}"
    >
      {include file='checkout/_partials/cart-alert.tpl'}

      <div class="cart-page-products">
        {include file='checkout/_partials/cart-detailed.tpl' cart=$cart cart_page=true}

        {block name='hook_shopping_cart_footer'}
          {if Hook::getHookModuleExecList('displayShoppingCartFooter')}
            {hook h='displayShoppingCartFooter' excl='ps_crossselling'}
          {/if}
        {/block}
      </div>

      <div class="cart-page-summary" data-cart-footer{if !$cart.products} hidden{/if}>
        <h2 class="visually-hidden">{l s='Order summary' d='Shop.Theme.Checkout'}</h2>
        {hook h='displayShoppingCart'}
        {include file='checkout/_partials/cart-detailed-totals.tpl' cart=$cart}
        {include file='checkout/_partials/cart-voucher.tpl' cart=$cart}
        {include file='checkout/_partials/cart-detailed-actions.tpl' cart=$cart}
        {capture name='cart_reassurance'}{hook h='displayReassurance'}{/capture}
        {if $smarty.capture.cart_reassurance|trim}
          <div class="cart-reassurance">{$smarty.capture.cart_reassurance nofilter}</div>
        {/if}
        {hook h='displayCartBelowSummary'}
      </div>
    </ks-cart-contents>
  {/block}
{/block}
