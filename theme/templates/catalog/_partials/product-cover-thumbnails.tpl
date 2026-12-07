{**
 * The product's images. On phones and tablets they sit in a row that scrolls sideways, one image
 * at a time; from 1200px the first is full width and the others follow two by two. The
 * combination's image comes first. Without images, PrestaShop's "no picture" image.
 * Also rendered on its own by the product refresh (js-images-container), with the images of the
 * chosen combination.
 *
 * Each image is in PrestaShop's image types (config/theme.yml): medium_default (452px) and
 * large_default (800px).
 *}
<div class="product-gallery js-images-container">
  {if $product.images}
    <ul class="product-gallery-list" role="list">
      {foreach $product.images as $image}
        {$is_selected = $image.id_image == $product.default_image.id_image}
        <li class="product-gallery-item"{if $is_selected} data-selected{/if}>
          <img
            class="product-gallery-image"
            src="{$image.bySize.large_default.url}"
            srcset="
              {$image.bySize.medium_default.url} {$image.bySize.medium_default.width}w,
              {$image.bySize.large_default.url} {$image.bySize.large_default.width}w
            "
            sizes="(min-width: 1200px) 50vw, 100vw"
            width="{$image.bySize.large_default.width}"
            height="{$image.bySize.large_default.height}"
            alt="{if $image.legend}{$image.legend}{else}{$product.name}{/if}"
            {if $is_selected}fetchpriority="high"{else}loading="lazy"{/if}
          >
        </li>
      {/foreach}
    </ul>
  {else}
    <img
      class="product-gallery-image"
      src="{$urls.no_picture_image.bySize.large_default.url}"
      width="{$urls.no_picture_image.bySize.large_default.width}"
      height="{$urls.no_picture_image.bySize.large_default.height}"
      alt="{l s='No image available' d='Shop.Theme.Catalog'}"
    >
  {/if}

  {hook h='displayAfterProductThumbs' product=$product}
</div>
