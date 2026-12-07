{**
 * Stock status, quantity, and Add to cart. Also rendered on its own by the product refresh
 * (js-product-add-to-cart). Nothing in catalog mode.
 *
 * The stock status is PrestaShop's availability message (Shop Parameters > Product Settings, or
 * the product's own labels), with a dot: green in stock, amber for the last items or when it can
 * be ordered out of stock, red when it can't be ordered. When the shop's label for in-stock or
 * out-of-stock products is empty, it says "In stock" or "Sold out". The delivery time follows it
 * when the product has one.
 *
 * The quantity (qty) starts at the minimum the product can be bought in. The button says "Sold
 * out" when the combination can't be ordered, and is disabled whenever PrestaShop gives no add to
 * cart URL (also when a required customization isn't saved yet). displayProductActions (such as
 * the wishlist button) follows it.
 *}
{if !$configuration.is_catalog}
  <div class="product-add-to-cart js-product-add-to-cart">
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
            id="quantity_wanted"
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

      {hook h='displayProductActions' product=$product}
    {/block}
  </div>
{/if}
