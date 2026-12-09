{**
 * One product in the cart: its image and name (linked to the product), the remove button, the
 * chosen options and customization, the quantity, and the unit price, with the regular price
 * struck through on sale. A gift (from a cart rule) shows its quantity without a quantity input or
 * remove button.
 *
 * The remove button is a link to PrestaShop's remove URL, and the quantity input carries its
 * update URL, which <ks-cart-contents> in assets/js/cart.js calls without leaving the page.
 * data-cart-focus-id names the controls whose focus it keeps when it renders the line again.
 *
 * Usage: {include file='checkout/_partials/cart-detailed-product-line.tpl' product=$product}
 * Parameters: product (a product of PrestaShop's cart data, $cart.products)
 *}
{$line_key = "`$product.id_product`-`$product.id_product_attribute`-`$product.id_customization|intval`"}
{$image = $product.default_image|default:$urls.no_picture_image}
{$is_gift = !empty($product.is_gift)}

<li class="cart-item" data-cart-line="{$line_key}">
  <a class="cart-item-image-link" href="{$product.url}" tabindex="-1" aria-hidden="true">
    {if $image}
      <img
        class="cart-item-image"
        src="{$image.bySize.cart_default.url}"
        srcset="
          {$image.bySize.cart_default.url} {$image.bySize.cart_default.width}w,
          {$image.bySize.home_default.url} {$image.bySize.home_default.width}w
        "
        sizes="(min-width: 1200px) 120px, 90px"
        width="{$image.bySize.cart_default.width}"
        height="{$image.bySize.cart_default.height}"
        alt=""
        loading="lazy"
        decoding="async"
      >
    {/if}
  </a>

  <div class="cart-item-details">
    <div class="cart-item-header">
      <h3 class="cart-item-title h6">
        <a href="{$product.url}">{$product.name}</a>
      </h3>

      {if !$is_gift}
        {$remove_label = {l s='Remove %productName% from cart' d='Shop.Theme.Checkout' sprintf=['%productName%' => $product.name]}}
        <a
          class="icon-button cart-item-remove"
          href="{$product.remove_from_cart_url}"
          rel="nofollow"
          aria-label="{$remove_label}"
          data-cart-line-remove
          data-cart-focus-id="remove-{$line_key}"
        >
          <span class="cart-item-remove-icon" aria-hidden="true">
            <span class="cart-item-remove-icon-lid"></span>
            <span class="cart-item-remove-icon-bin"></span>
          </span>
        </a>
      {/if}
    </div>

    {if $product.attributes}
      <ul class="cart-item-options">
        {foreach $product.attributes as $attribute => $value}
          <li>{$attribute}: {$value}</li>
        {/foreach}
      </ul>
    {/if}

    {if is_array($product.customizations) && $product.customizations|count}
      <ul class="cart-item-options">
        {foreach $product.customizations as $customization}
          {foreach $customization.fields as $field}
            <li>
              {$field.label}:
              {if $field.type == 'text'}
                {if (int)$field.id_module}{$field.text nofilter}{else}{$field.text}{/if}
              {elseif $field.type == 'image'}
                <a href="{$field.image.large.url}" target="_blank" rel="noopener">{l s='View image' d='Shop.Theme.Checkout'}</a>
              {/if}
            </li>
          {/foreach}
        {/foreach}
      </ul>
    {/if}

    {hook h='displayCartExtraProductInfo' product=$product}

    <div class="cart-item-actions">
      {if $is_gift}
        <span class="cart-item-quantity-static">
          {l s='Gift' d='Shop.Theme.Checkout'} &times; {$product.quantity}
        </span>
      {else}
        {$quantity_label = {l s='Quantity of %productName%' d='Shop.Theme.Checkout' sprintf=['%productName%' => $product.name]}}
        <ks-quantity-input class="quantity-input cart-item-quantity" role="group" aria-label="{$quantity_label}">
          <button class="quantity-input-button quantity-input-button-decrease" type="button" data-quantity-decrease aria-label="{l s='Decrease quantity' d='Shop.Theme.Actions'}">
            {include file='_partials/svg-icon.tpl' icon='minus' size=16}
          </button>
          <input
            class="input"
            type="number"
            name="product-quantity-spin"
            value="{$product.quantity}"
            min="{$product.minimal_quantity|default:1}"
            inputmode="numeric"
            aria-label="{$quantity_label}"
            data-quantity-input
            data-cart-line-quantity
            data-quantity="{$product.quantity}"
            data-update-url="{$product.update_quantity_url}"
            data-cart-focus-id="quantity-{$line_key}"
          >
          <button class="quantity-input-button quantity-input-button-increase" type="button" data-quantity-increase aria-label="{l s='Increase quantity' d='Shop.Theme.Actions'}">
            {include file='_partials/svg-icon.tpl' icon='plus' size=16}
          </button>
        </ks-quantity-input>
      {/if}

      <div class="cart-item-prices">
        <p class="cart-item-price">
          {if $product.has_discount}
            <span class="visually-hidden">{l s='Sale price' d='Shop.Theme.Catalog'}</span>
            <span class="cart-item-price-current cart-item-price-sale">{$product.price}</span>
            <span class="visually-hidden">{l s='Regular price' d='Shop.Theme.Catalog'}</span>
            <s class="cart-item-price-compare">{$product.regular_price}</s>
          {else}
            <span class="visually-hidden">{l s='Price' d='Shop.Theme.Catalog'}</span>
            <span class="cart-item-price-current">{$product.price}</span>
          {/if}
        </p>
        {if $product.unit_price_full}
          <p class="cart-item-unit-price">{$product.unit_price_full}</p>
        {/if}
      </div>
    </div>
  </div>
</li>
