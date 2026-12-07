{**
 * The full-screen image viewer, a dialog inside the product gallery (product-cover-thumbnails.tpl,
 * which passes viewer_id, initial_index, and status_template). A toolbar with the counter and the
 * close button, the images one at a time (swipe, previous and next buttons, arrow keys), and a row
 * of thumbnails. A click on an image zooms in, and the mouse pans it; touch screens scroll it.
 * <ks-product-gallery-viewer> in assets/js/product.js runs it, and <ks-dialog> (assets/js/theme.js)
 * opens and closes it. Styled by assets/css/product-lazy.css.
 *
 * The images are in the zoom_default type (config/theme.yml): the photo's own shape, up to 2000px,
 * and xlarge_default on smaller screens.
 *
 * The product refresh also renders this file on its own, without viewer_id: then it renders
 * nothing, since the gallery's copy is refreshed with it.
 *}
{if !empty($viewer_id) && $product.images}
  {$viewer_count = count($product.images)}
  <ks-dialog>
    <dialog
      id="{$viewer_id}"
      class="dialog product-gallery-viewer"
      aria-label="{l s='Product images' d='Shop.Theme.Catalog'}"
      data-animated-close
    >
      <ks-product-gallery-viewer class="product-gallery-viewer-inner">
        <div class="product-gallery-viewer-toolbar">
          {if $viewer_count > 1}
            <span class="product-gallery-viewer-counter" aria-hidden="true" data-viewer-counter>
              {$initial_index + 1} / {$viewer_count}
            </span>
          {/if}

          <button
            class="icon-button product-gallery-button product-gallery-viewer-close"
            type="button"
            aria-label="{l s='Close' d='Shop.Theme.Global'}"
            data-dialog-close
          >
            {include file='_partials/svg-icon.tpl' icon='close'}
          </button>
        </div>

        <div class="product-gallery-viewer-stage">
          <ul class="product-gallery-viewer-track" role="list" data-viewer-track>
            {foreach $product.images as $image}
              {$image_alt = $image.legend|default:$product.name}
              <li
                class="product-gallery-viewer-slide"
                data-viewer-slide
                data-image-id="{$image.id_image}"
                {if $image@index != $initial_index}inert{/if}
              >
                <div class="product-gallery-viewer-frame" data-viewer-frame>
                  <button
                    class="product-gallery-viewer-zoom"
                    type="button"
                    aria-pressed="false"
                    aria-label="{l s='Zoom' d='Shop.Theme.Catalog'}: {$image_alt}"
                    data-viewer-zoom
                  >
                    <img
                      class="product-gallery-viewer-image"
                      src="{$image.bySize.zoom_default.url}"
                      srcset="
                        {$image.bySize.xlarge_default.url} {$image.bySize.xlarge_default.width}w,
                        {$image.bySize.zoom_default.url} {$image.bySize.zoom_default.width}w
                      "
                      sizes="100vw"
                      alt=""
                      loading="lazy"
                    >
                  </button>
                </div>
              </li>
            {/foreach}
          </ul>

          {if $viewer_count > 1}
            <div class="product-gallery-viewer-controls">
              <button
                class="icon-button product-gallery-button"
                type="button"
                aria-label="{l s='Previous image' d='Shop.Theme.Catalog'}"
                data-viewer-previous
              >
                {include file='_partials/svg-icon.tpl' icon='chevron-left' size=20}
              </button>
              <button
                class="icon-button product-gallery-button"
                type="button"
                aria-label="{l s='Next image' d='Shop.Theme.Catalog'}"
                data-viewer-next
              >
                {include file='_partials/svg-icon.tpl' icon='chevron-right' size=20}
              </button>
            </div>
          {/if}
        </div>

        {if $viewer_count > 1}
          <ul class="product-gallery-viewer-thumbnails" role="list" data-viewer-thumbnails>
            {foreach $product.images as $image}
              <li>
                <button
                  class="product-gallery-thumbnail"
                  type="button"
                  aria-label="{l s='Show image %number%' sprintf=['%number%' => $image@iteration] d='Shop.Theme.Catalog'}"
                  data-viewer-thumbnail
                  data-index="{$image@index}"
                  {if $image@index == $initial_index}aria-current="true"{/if}
                >
                  <img
                    class="product-gallery-thumbnail-image"
                    src="{$image.bySize.small_default.url}"
                    srcset="
                      {$image.bySize.small_default.url} {$image.bySize.small_default.width}w,
                      {$image.bySize.home_default.url} {$image.bySize.home_default.width}w
                    "
                    sizes="56px"
                    width="{$image.bySize.small_default.width}"
                    height="{$image.bySize.small_default.height}"
                    alt=""
                    loading="lazy"
                  >
                </button>
              </li>
            {/foreach}
          </ul>
        {/if}

        <span
          class="visually-hidden"
          aria-live="polite"
          data-viewer-status
          data-template="{$status_template nofilter}"
        ></span>
      </ks-product-gallery-viewer>
    </dialog>
  </ks-dialog>
{/if}
