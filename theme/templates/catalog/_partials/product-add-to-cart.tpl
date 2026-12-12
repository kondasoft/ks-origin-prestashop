{**
 * Stock status, quantity, and Add to cart. Also rendered on its own by the product refresh
 * (js-product-add-to-cart). In catalog mode, only the wishlist shortcut.
 *
 * The stock status is PrestaShop's availability message (Shop Parameters > Product Settings, or
 * the product's own labels), with a dot: green in stock, amber for the last items or when it can
 * be ordered out of stock, red when it can't be ordered. When the shop's label for in-stock or
 * out-of-stock products is empty, it says "In stock" or "Sold out". The delivery time follows it
 * when the product has one.
 *
 * The quantity (qty) starts at the minimum the product can be bought in. The button says "Sold
 * out" when the combination can't be ordered, and is disabled whenever PrestaShop gives no add to
 * cart URL (also when a required customization isn't saved yet). Buy it now, below them, adds the
 * product and goes straight to checkout (ks-buy-now in cart.js); it is disabled with Add to
 * cart. When PrestaShop refuses either (out of stock, below the minimum quantity), cart.js shows
 * its message in the alert below them (data-cart-error). The wishlist shortcut follows them,
 * with displayProductActions for other modules on the full product page.
 *
 * In Quick View (catalog/_partials/quickview.tpl) there is no Buy it now or displayProductActions,
 * and the quantity field's id starts with quick-view-, apart from the product page's.
 *}
{* The initial dialog sets quick_view. PrestaShop renders this part alone on refresh. *}
{$quick_view = !empty($quick_view) || ($smarty.get.quickview|default:'') === '1'}
{if !$configuration.is_catalog}
  <div class="product-add-to-cart js-product-add-to-cart">
    {* The stock status and delivery time, in one block when there is either *}
    {capture name='product_stock'}
    {block name='product_availability'}
      {$availability_message = $product.availability_message}
      {if $product.availability == 'in_stock'}
        {$availability_state = 'in-stock'}
        {if !$availability_message}{capture assign='availability_message'}{l s='In stock' d='Shop.Theme.Catalog'}{/capture}{/if}
      {elseif $product.availability == 'unavailable'}
        {$availability_state = 'sold-out'}
        {if !$availability_message}{capture assign='availability_message'}{l s='Sold out' d='Shop.Theme.Catalog'}{/capture}{/if}
      {else}
        {$availability_state = 'low-stock'}
      {/if}

      {if $product.show_availability && $availability_message}
        <div class="product-availability js-product-availability" data-state="{$availability_state}">
          <p class="product-availability-status">
            <span class="product-availability-dot" aria-hidden="true"></span>
            <span>{$availability_message}</span>
          </p>
          {if !empty($product.availability_submessage)}
            <p class="product-availability-note">{$product.availability_submessage}</p>
          {/if}
        </div>
      {/if}

      {block name='product_delivery_times'}
        {if !empty($product.delivery_information)}
          <p class="product-availability-note">{$product.delivery_information}</p>
        {/if}
      {/block}
    {/block}
    {/capture}
    {if $smarty.capture.product_stock|trim}
      <div class="product-stock">{$smarty.capture.product_stock nofilter}</div>
    {/if}

    {block name='product_minimal_quantity'}
      {if $product.minimal_quantity > 1}
        <p class="product-minimal-quantity js-product-minimal-quantity">
          {l s='The minimum purchase order quantity for the product is %quantity%.' d='Shop.Theme.Checkout' sprintf=['%quantity%' => $product.minimal_quantity]}
        </p>
      {/if}
    {/block}

    {block name='product_quantity'}
      <div class="product-buy-buttons product-quantity">
        <ks-quantity-input class="quantity-input">
          <button class="quantity-input-button quantity-input-button-decrease" type="button" data-quantity-decrease aria-label="{l s='Decrease quantity' d='Shop.Theme.Actions'}">
            {include file='_partials/svg-icon.tpl' icon='minus' size=16}
          </button>
          <input
            class="input js-quantity-wanted"
            id="{if $quick_view}quick-view-{/if}quantity_wanted"
            type="number"
            name="qty"
            value="{$product.quantity_wanted}"
            min="{$product.quantity_required}"
            inputmode="numeric"
            aria-label="{l s='Quantity' d='Shop.Theme.Catalog'}"
            data-quantity-input
          >
          <button class="quantity-input-button quantity-input-button-increase" type="button" data-quantity-increase aria-label="{l s='Increase quantity' d='Shop.Theme.Actions'}">
            {include file='_partials/svg-icon.tpl' icon='plus' size=16}
          </button>
        </ks-quantity-input>

        <button
          class="btn btn-accent-solid product-add-to-cart-button"
          type="submit"
          data-button-action="add-to-cart"
          {if !$product.add_to_cart_url}disabled{/if}
        >
          {if $product.availability == 'unavailable'}
            {l s='Sold out' d='Shop.Theme.Catalog'}
          {else}
            {l s='Add to cart' d='Shop.Theme.Actions'}
          {/if}
        </button>
      </div>

      {if !$quick_view}
        {block name='product_buy_now'}
          <ks-buy-now class="product-buy-now" data-checkout-url="{$urls.pages.order}">
            <button
              class="btn btn-text-outline product-buy-now-button"
              type="submit"
              data-buy-now
              {if !$product.add_to_cart_url}disabled{/if}
            >
              {l s='Buy it now' d='Shop.Theme.Actions'}
            </button>
          </ks-buy-now>
        {/block}
      {/if}

      <p
        class="alert alert-with-icon alert-error product-cart-error"
        role="alert"
        data-cart-error
        data-cart-unconfirmed-text="{l s='We could not confirm the update. Check your cart before trying again.' d='Shop.Theme.Checkout'}"
        hidden
      ></p>

      {if !empty($modules.ks_origin.wishlist.product)}
        {include file='_partials/wishlist-button.tpl' placement='product' product=$product}
      {/if}
      {if !$quick_view}
        {hook h='displayProductActions' product=$product excl='blockwishlist'}
      {/if}
    {/block}
  </div>
{elseif !empty($modules.ks_origin.wishlist.product)}
  {* Catalog mode has no cart, but shoppers can still save the combination. The wrapper keeps
     the class the product refresh replaces, so the button follows the chosen combination. *}
  <div class="product-add-to-cart js-product-add-to-cart">
    {include file='_partials/wishlist-button.tpl' placement='product' product=$product}
  </div>
{/if}
