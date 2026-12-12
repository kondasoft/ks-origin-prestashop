{**
 * The product's images, one at a time in a frame: previous and next buttons, a counter, a row of
 * thumbnails below, and a button (or a click on the image) that opens them full screen
 * (product-images-modal.tpl). Touch screens swipe between them, and the arrow keys move between
 * them while the frame has focus. <ks-product-gallery> in assets/js/product.js runs it; without
 * JavaScript, the first image shows. Below 600px the frame runs from edge to edge of the screen.
 *
 * The images are those of the chosen combination ($product.images: the ones picked for it in
 * Catalog > Products > Combinations, or all the product's images when none are), and the gallery
 * starts at its cover ($product.default_image). Also rendered on its own by the product refresh
 * (js-images-container) for another combination. Without images, PrestaShop's "no picture" image.
 *
 * Image types (config/theme.yml): medium_default, large_default, and xlarge_default in the frame,
 * small_default and home_default for the thumbnails. They are squares (fitment "fit"), so the frame
 * is square too.
 *
 * In Quick View (catalog/_partials/quickview.tpl) the frame is smaller and there are no
 * thumbnails, full-screen viewer, or displayAfterProductThumbs.
 *}
{* The initial dialog sets quick_view. PrestaShop renders this part alone on refresh. *}
{$quick_view = !empty($quick_view) || ($smarty.get.quickview|default:'') === '1'}
{$gallery_images = $product.images}
{$gallery_count = count($gallery_images)}
{$gallery_initial_index = 0}
{foreach $gallery_images as $image}
  {if $image@first}{$frame_size = $image.bySize.xlarge_default}{/if}
  {if !empty($product.default_image) && $image.id_image == $product.default_image.id_image}
    {$gallery_initial_index = $image@index}
  {/if}
{/foreach}
{$gallery_viewer_id = "product-gallery-viewer-{$product.id}"}
{capture assign='gallery_status_template'}{l s='Image %index% of %count%' sprintf=['%index%' => '[index]', '%count%' => '[count]'] d='Shop.Theme.Catalog'}{/capture}

<div class="product-gallery-wrapper js-images-container">
  {if $gallery_count}
    <ks-product-gallery
      class="product-gallery"
      data-transition="slide"
      style="--product-gallery-aspect-ratio: {$frame_size.width} / {$frame_size.height};"
    >
      <div
        class="product-gallery-stage"
        role="region"
        aria-label="{l s='Product images' d='Shop.Theme.Catalog'}"
        tabindex="0"
        data-gallery-stage
      >
        <ul
          class="product-gallery-track"
          role="list"
          data-gallery-track
          style="transform: translateX(-{$gallery_initial_index * 100}%);"
        >
          {foreach $gallery_images as $image}
            {$is_initial = $image@index == $gallery_initial_index}
            <li
              class="product-gallery-slide{if $is_initial} is-active{/if}"
              data-gallery-slide
              data-image-id="{$image.id_image}"
              {if !$is_initial}aria-hidden="true" inert{/if}
            >
              <img
                class="product-gallery-image"
                src="{$image.bySize.large_default.url}"
                srcset="
                  {$image.bySize.medium_default.url} {$image.bySize.medium_default.width}w,
                  {$image.bySize.large_default.url} {$image.bySize.large_default.width}w,
                  {$image.bySize.xlarge_default.url} {$image.bySize.xlarge_default.width}w
                "
                sizes="{if $quick_view}(min-width: 1040px) 480px, (min-width: 600px) 45vw, 90vw{else}(min-width: 1200px) 50vw, 100vw{/if}"
                width="{$image.bySize.xlarge_default.width}"
                height="{$image.bySize.xlarge_default.height}"
                alt="{if $image.legend}{$image.legend}{else}{$product.name}{/if}"
                {if $is_initial}fetchpriority="high"{else}loading="lazy"{/if}
              >
            </li>
          {/foreach}
        </ul>

        {if !$quick_view}
          <button
            class="icon-button product-gallery-expand"
            type="button"
            aria-controls="{$gallery_viewer_id}"
            aria-haspopup="dialog"
            aria-label="{l s='View full screen' d='Shop.Theme.Catalog'}"
            data-viewer-open
          >
            {include file='_partials/svg-icon.tpl' icon='expand' size=18}
          </button>
        {/if}

        {if $gallery_count > 1}
          <div class="product-gallery-controls">
            <button
              class="icon-button product-gallery-button"
              type="button"
              aria-label="{l s='Previous image' d='Shop.Theme.Catalog'}"
              data-gallery-previous
            >
              {include file='_partials/svg-icon.tpl' icon='chevron-left' size=20}
            </button>
            <button
              class="icon-button product-gallery-button"
              type="button"
              aria-label="{l s='Next image' d='Shop.Theme.Catalog'}"
              data-gallery-next
            >
              {include file='_partials/svg-icon.tpl' icon='chevron-right' size=20}
            </button>
          </div>

          <span class="product-gallery-counter" aria-hidden="true" data-gallery-counter>
            {$gallery_initial_index + 1} / {$gallery_count}
          </span>
        {/if}
      </div>

      <span
        class="visually-hidden"
        aria-live="polite"
        data-gallery-status
        data-template="{$gallery_status_template}"
      ></span>

      {if !$quick_view && $gallery_count > 1}
        <ul
          class="product-gallery-thumbnails"
          role="list"
          style="--product-gallery-thumbnail-count: {$gallery_count};"
          data-gallery-thumbnails
        >
          {foreach $gallery_images as $image}
            <li>
              <button
                class="product-gallery-thumbnail"
                type="button"
                aria-label="{l s='Show image %number%' sprintf=['%number%' => $image@iteration] d='Shop.Theme.Catalog'}"
                data-gallery-thumbnail
                data-index="{$image@index}"
                {if $image@index == $gallery_initial_index}aria-current="true"{/if}
              >
                <img
                  class="product-gallery-thumbnail-image"
                  src="{$image.bySize.home_default.url}"
                  srcset="
                    {$image.bySize.small_default.url} {$image.bySize.small_default.width}w,
                    {$image.bySize.home_default.url} {$image.bySize.home_default.width}w
                  "
                  sizes="(min-width: 600px) 140px, 56px"
                  width="{$image.bySize.home_default.width}"
                  height="{$image.bySize.home_default.height}"
                  alt=""
                  loading="lazy"
                >
              </button>
            </li>
          {/foreach}
        </ul>
      {/if}

      {if !$quick_view}
        {include
          file='catalog/_partials/product-images-modal.tpl'
          viewer_id=$gallery_viewer_id
          initial_index=$gallery_initial_index
          status_template=$gallery_status_template
        }
      {/if}
    </ks-product-gallery>
  {else}
    <div class="product-gallery">
      <div class="product-gallery-stage">
        <img
          class="product-gallery-image"
          src="{$urls.no_picture_image.bySize.large_default.url}"
          srcset="
            {$urls.no_picture_image.bySize.medium_default.url} {$urls.no_picture_image.bySize.medium_default.width}w,
            {$urls.no_picture_image.bySize.large_default.url} {$urls.no_picture_image.bySize.large_default.width}w
          "
          sizes="{if $quick_view}(min-width: 1040px) 480px, (min-width: 600px) 45vw, 90vw{else}(min-width: 1200px) 50vw, 100vw{/if}"
          width="{$urls.no_picture_image.bySize.large_default.width}"
          height="{$urls.no_picture_image.bySize.large_default.height}"
          alt="{l s='No image available' d='Shop.Theme.Catalog'}"
        >
      </div>
    </div>
  {/if}

  {if !$quick_view}
    {hook h='displayAfterProductThumbs' product=$product}
  {/if}
</div>
