{**
 * The cart's products, one line each (cart-detailed-product-line.tpl), or, when the cart is empty,
 * a message and a Continue shopping link, in the cart drawer (_partials/cart-drawer.tpl) and on
 * the cart page (checkout/cart.tpl).
 * PrestaShop's cart refresh (index.php?controller=cart&action=refresh) renders it on its own
 * (cart_detailed) after each change, and <ks-cart-contents> in assets/js/cart.js swaps it in
 * (js-cart). On the cart page, this also refreshes the Cross-selling module's recommendations.
 *}
{block name='cart_detailed_product'}
  <div class="cart-items js-cart" data-cart-items data-cart-count="{$cart.products_count}"{if !$cart.products} data-cart-empty{/if}>
    {if $cart.products}
      <ul class="cart-items-list" aria-label="{l s='Products in cart' d='Shop.Theme.Checkout'}">
        {foreach $cart.products as $product}
          {block name='cart_detailed_product_line'}
            {include file='checkout/_partials/cart-detailed-product-line.tpl' product=$product}
          {/block}
        {/foreach}
      </ul>
      {if !empty($cart_page) || ($smarty.get.ks_cart_page|default:'') === '1'}
        {widget_block name='ks_origin' hook='ksOriginCartCrossSelling'}
          {if !empty($cart_crossselling_products)}
            {include
              file='catalog/_partials/product-list-section.tpl'
              title={l s='Customers also bought' d='Shop.Theme.Catalog'}
              products=$cart_crossselling_products
              class='product-list-section-crossselling'
              layout='carousel'
              id='cart-crossselling'
              desktop_columns=3
            }
          {/if}
        {/widget_block}
      {/if}
    {else}
      <div class="cart-empty">
        {include file='_partials/svg-icon.tpl' icon='bag' size=26}
        <p>{l s='Your cart is empty.' d='Shop.Theme.Checkout'}</p>
        <a class="btn btn-text-outline" href="{$urls.pages.index}" data-cart-focus-id="empty">
          {l s='Continue shopping' d='Shop.Theme.Actions'}
        </a>
      </div>
    {/if}
  </div>
{/block}
