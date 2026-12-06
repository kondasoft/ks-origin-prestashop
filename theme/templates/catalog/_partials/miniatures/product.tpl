{**
 * Product card ("product miniature"), modeled on the product card of KS Origin for Shopify: the
 * image with badges, the title, the price, and color swatches. Listing pages render it through
 * catalog/_partials/productlist.tpl, and product modules (ps_featuredproducts, ps_newproducts,
 * ps_categoryproducts, ...) include this file directly, so it must work on its own.
 *
 * The title link covers the whole card (its ::after), so the card is one link and screen readers
 * read only the product name; the swatches sit above it and keep their own links.
 *
 * $product is PrestaShop's product data for listings: name, url, cover (images by size: url,
 * width, height), flags (badges such as new, on sale, discount, out of stock), show_price (false
 * in catalog mode), price, regular_price, has_discount, and main_variants (color swatches, each
 * with name, url, html_color_code, and texture).
 *
 * Usage: {include file='catalog/_partials/miniatures/product.tpl' product=$product}
 *}
<article
  class="product-card js-product-miniature"
  data-id-product="{$product.id_product}"
  data-id-product-attribute="{$product.id_product_attribute}"
>
  <div class="product-card-image-block">
    {* The image sizes PrestaShop generates for products (theme.yml image_types). Cards are a
       quarter of the container width from 1200px, half below. *}
    {$image = $product.cover|default:$urls.no_picture_image}
    {if $image}
      <img
        class="product-card-image aspect-ratio aspect-ratio-square"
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

    {if $product.flags}
      <ul class="product-card-badges" role="list">
        {foreach $product.flags as $flag}
          <li class="badge product-card-badge product-card-badge-{$flag.type}">{$flag.label}</li>
        {/foreach}
      </ul>
    {/if}
  </div>

  <h3 class="product-card-title">
    <a class="product-card-title-link" href="{$product.url}">{$product.name}</a>
  </h3>

  {if $product.show_price}
    {* displayProductPriceBlock lets modules change or add to the price (custom_price replaces it;
       unit_price and weight follow it), as in PrestaShop's own themes. *}
    <div class="product-card-price-block">
      {hook h='displayProductPriceBlock' product=$product type='before_price'}

      <p class="product-card-price">
        {capture name='custom_price'}{hook h='displayProductPriceBlock' product=$product type='custom_price' hook_origin='products_list'}{/capture}
        {if $smarty.capture.custom_price|trim}
          {$smarty.capture.custom_price nofilter}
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
  {if $product.main_variants}
    <ul class="product-card-swatches" role="list" aria-label="{l s='Colors' d='Shop.Theme.Catalog'}">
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
</article>
