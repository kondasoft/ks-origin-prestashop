{**
 * One product in the checkout's order summary: its image with the quantity on it, its name, the
 * chosen options and customization, and the line's total. The shopper changes quantities in the
 * cart, so the line has no controls.
 *
 * Usage: {include file='checkout/_partials/cart-summary-product-line.tpl' product=$product}
 * Parameters: product (a product of PrestaShop's cart data, $cart.products, or of an order's,
 * $order.products), show_attributes (optional, default true; an order's product name already
 * ends with its options, so the order confirmation passes false)
 *}
{$image = $product.default_image|default:$urls.no_picture_image}

<li class="checkout-summary-item">
  <div class="checkout-summary-item-media">
    {if $image}
      <img
        class="checkout-summary-item-image"
        src="{$image.bySize.cart_default.url}"
        srcset="
          {$image.bySize.cart_default.url} {$image.bySize.cart_default.width}w,
          {$image.bySize.home_default.url} {$image.bySize.home_default.width}w
        "
        sizes="64px"
        width="{$image.bySize.cart_default.width}"
        height="{$image.bySize.cart_default.height}"
        alt=""
        loading="lazy"
        decoding="async"
      >
    {/if}
    <span class="checkout-summary-item-quantity" aria-hidden="true">{$product.quantity}</span>
  </div>

  <div class="checkout-summary-item-details">
    <p class="checkout-summary-item-title">{$product.name}</p>
    <p class="visually-hidden">{l s='Quantity:' d='Shop.Theme.Checkout'} {$product.quantity}</p>

    {if $product.attributes && $show_attributes|default:true}
      <ul class="checkout-summary-item-options">
        {foreach $product.attributes as $attribute => $value}
          <li>{$attribute}: {$value}</li>
        {/foreach}
      </ul>
    {/if}

    {if is_array($product.customizations) && $product.customizations|count}
      <ul class="checkout-summary-item-options">
        {foreach $product.customizations as $customization}
          {foreach $customization.fields as $field}
            <li>
              {$field.label}:
              {if $field.type == 'text'}
                {if (int)$field.id_module}{$field.text nofilter}{else}{$field.text}{/if}
              {elseif $field.type == 'image'}
                {l s='Image' d='Shop.Theme.Checkout'}
              {/if}
            </li>
          {/foreach}
        {/foreach}
      </ul>
    {/if}

    {if !empty($product.is_gift)}
      <p class="checkout-summary-item-gift">{l s='Gift' d='Shop.Theme.Checkout'}</p>
    {/if}
  </div>

  <p class="checkout-summary-item-total">
    {$product.total}
    {hook h='displayProductPriceBlock' product=$product type='unit_price'}
  </p>
</li>
