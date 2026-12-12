{**
 * Product card ("product miniature"): the image with a badge, the brand, the title, the rating,
 * the price, color swatches, and a button. Listing pages render it through
 * catalog/_partials/productlist.tpl, and product modules (ks_featuredproducts, ps_newproducts,
 * ps_categoryproducts, ...) include this file directly, so it must work on its own.
 *
 * The title link covers the whole card (its ::after), so the card is one link and screen readers
 * read only the product name; the swatches sit above it and keep their own links.
 *
 * $product is PrestaShop's product data for listings: name, url, cover (images by size: url,
 * width, height), show_price (false in catalog mode), price, regular_price, has_discount,
 * main_variants (color swatches, each with name, url, html_color_code, and texture),
 * id_product_attribute (the default combination, 0 without combinations), add_to_cart_url (empty
 * when the product can't be added from a listing), available_for_order, and minimal_quantity. The
 * ks_origin module adds ks_origin: brand, sold_out, and from_price for products whose combinations
 * cost different amounts (see its KsOriginProductCard).
 *
 * The card's settings (Modules > KS Origin > Configure > Product cards) are
 * $modules.ks_origin.product_card: image_ratio, text_alignment, border_opacity, show_box_shadow,
 * show_swatches, swatch_size, show_button, quick_view, button_style, and button_size. Each has a default here,
 * so the card works without the module. The module adds the brand only when the card shows it,
 * and the rating template (modules/productcomments/) reads the review count's setting.
 *
 * The badge is "Sold out" or "Sale" only, not PrestaShop's other flags (New, Pack, Online only).
 *
 * The button: "Sold out", disabled; "Choose options", a product link that opens Quick View for
 * combinations unless customization is required; or "Add to cart", a form that posts to the cart
 * page, which adds the product and shows the cart. None in catalog mode, without prices, or when
 * the product isn't available for order.
 *
 * Usage: {include file='catalog/_partials/miniatures/product.tpl' product=$product}
 *}
{$card = $product.ks_origin|default:[]}
{$from_price = $card.from_price|default:null}
{$settings = $modules.ks_origin.product_card|default:[]}
{$image_ratio = $settings.image_ratio|default:'square'}
{$border_opacity = $settings.border_opacity|default:0}
{$button_class = "btn {$settings.button_size|default:'btn-sm'} {$settings.button_style|default:'btn-accent-solid'}"}

<article
  class="product-card js-product-miniature"
  data-id-product="{$product.id_product}"
  data-id-product-attribute="{$product.id_product_attribute}"
  data-text-alignment="{$settings.text_alignment|default:'left'}"
  data-border-opacity="{$border_opacity}"
  data-box-shadow="{if !empty($settings.show_box_shadow)}true{else}false{/if}"
  style="--card-border-opacity: {$border_opacity / 100};"
>
  <div class="product-card-image-block" data-carousel-control-alignment>
    {* The image sizes PrestaShop generates for products (theme.yml image_types). Cards are a
       quarter of the container width from 1200px, half below. *}
    {$image = $product.cover|default:$urls.no_picture_image}
    {if $image}
      <img
        class="product-card-image{if $image_ratio != 'adapt'} aspect-ratio aspect-ratio-{$image_ratio}{/if}"
        src="{$image.bySize.medium_default.url}"
        srcset="
          {$image.bySize.home_default.url} {$image.bySize.home_default.width}w,
          {$image.bySize.medium_default.url} {$image.bySize.medium_default.width}w,
          {$image.bySize.large_default.url} {$image.bySize.large_default.width}w
        "
        sizes="(min-width: 1200px) 25vw, 50vw"
        width="{$image.bySize.medium_default.width}"
        height="{$image.bySize.medium_default.height}"
        alt="{if !empty($image.legend)}{$image.legend}{else}{$product.name}{/if}"
        loading="lazy"
        decoding="async"
      >
    {/if}

    {if !empty($card.sold_out)}
      <span class="badge product-card-badge">{l s='Sold out' d='Shop.Theme.Catalog'}</span>
    {elseif $product.show_price && ($product.has_discount || !empty($from_price.regular_price))}
      <span class="badge product-card-badge">{l s='Sale' d='Shop.Theme.Catalog'}</span>
    {/if}
  </div>

  {if !empty($card.brand)}
    <p class="product-card-brand">{$card.brand}</p>
  {/if}

  <h3 class="product-card-title">
    <a class="product-card-title-link" href="{$product.url}">{$product.name}</a>
  </h3>

  {* The Product Comments module's stars (theme template: modules/productcomments/). *}
  {hook h='displayProductListReviews' product=$product}

  {if $product.show_price}
    {* displayProductPriceBlock lets modules change or add to the price (custom_price replaces it;
       unit_price and weight follow it), as in PrestaShop's own themes. *}
    <div class="product-card-price-block">
      {hook h='displayProductPriceBlock' product=$product type='before_price'}

      <p class="product-card-price">
        {capture name='custom_price'}{hook h='displayProductPriceBlock' product=$product type='custom_price' hook_origin='products_list'}{/capture}
        {if $smarty.capture.custom_price|trim}
          {$smarty.capture.custom_price nofilter}
        {elseif $from_price}
          {capture assign='from_price_text'}{l s='From %price%' d='Shop.Theme.Catalog' sprintf=['%price%' => $from_price.price]}{/capture}
          {if $from_price.regular_price}
            <span class="visually-hidden">{l s='Sale price' d='Shop.Theme.Catalog'}</span>
            <span class="product-card-price-current product-card-price-sale">{$from_price_text}</span>
            <span class="visually-hidden">{l s='Regular price' d='Shop.Theme.Catalog'}</span>
            <s class="product-card-price-compare">{$from_price.regular_price}</s>
          {else}
            <span class="visually-hidden">{l s='Price' d='Shop.Theme.Catalog'}</span>
            <span class="product-card-price-current">{$from_price_text}</span>
          {/if}
        {elseif $product.has_discount}
          <span class="visually-hidden">{l s='Sale price' d='Shop.Theme.Catalog'}</span>
          <span class="product-card-price-current product-card-price-sale">{$product.price}</span>
          {hook h='displayProductPriceBlock' product=$product type='old_price'}
          <span class="visually-hidden">{l s='Regular price' d='Shop.Theme.Catalog'}</span>
          <s class="product-card-price-compare">{$product.regular_price}</s>
        {else}
          <span class="visually-hidden">{l s='Price' d='Shop.Theme.Catalog'}</span>
          <span class="product-card-price-current">{$product.price}</span>
        {/if}
      </p>

      {hook h='displayProductPriceBlock' product=$product type='unit_price'}
      {hook h='displayProductPriceBlock' product=$product type='weight'}
    </div>
  {/if}

  {* Each swatch links to the product page with that color selected. *}
  {if $product.main_variants && $settings.show_swatches|default:true}
    <ul
      class="product-card-swatches"
      role="list"
      aria-label="{l s='Colors' d='Shop.Theme.Catalog'}"
      style="--product-card-swatch-size: {$settings.swatch_size|default:20}px;"
    >
      {foreach $product.main_variants as $variant}
        <li>
          <a
            class="product-card-swatch"
            href="{$variant.url}"
            title="{$variant.name}"
            aria-label="{$variant.name} - {$product.name}"
          >
            <span
              class="product-card-swatch-fill"
              style="{if $variant.texture}background-image: url('{$variant.texture}');{elseif $variant.html_color_code}background-color: {$variant.html_color_code};{/if}"
            ></span>
          </a>
        </li>
      {/foreach}
    </ul>
  {/if}

  {if $settings.show_button|default:true && $product.show_price && !$configuration.is_catalog && $product.available_for_order}
    <div class="product-card-form-block">
      {if !empty($card.sold_out)}
        <button class="{$button_class}" type="button" disabled>
          {l s='Sold out' d='Shop.Theme.Catalog'}
        </button>
      {elseif $product.id_product_attribute || !$product.add_to_cart_url}
        {* PrestaShop uses customizable = 2 for required customization and also checks the fields. *}
        <a
          class="{$button_class}"
          href="{$product.url}"
          {if $settings.quick_view|default:true && $product.id_product_attribute && $product.customizable != 2 && !$product.customization_required}
            data-quick-view
            aria-haspopup="dialog"
            aria-controls="quick-view"
          {/if}
          aria-label="{l s='Choose options for %product%' d='Shop.Theme.Catalog' sprintf=['%product%' => $product.name]}"
        >
          {l s='Choose options' d='Shop.Theme.Catalog'}
        </a>
      {else}
        <form class="product-card-form" action="{$urls.pages.cart}" method="post">
          <input type="hidden" name="token" value="{$static_token}">
          <input type="hidden" name="id_product" value="{$product.id_product}">
          <input type="hidden" name="qty" value="{$product.minimal_quantity|default:1}">
          <input type="hidden" name="add" value="1">
          <button class="{$button_class}" type="submit">
            {l s='Add to cart' d='Shop.Theme.Actions'}
          </button>
        </form>
      {/if}
    </div>
  {/if}
</article>
