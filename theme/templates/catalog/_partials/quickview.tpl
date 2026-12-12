{**
 * PrestaShop's action=quickview returns this product for the shared Quick View dialog.
 * Keep a link to the full page, updated with the selected combination by product.js.
 *}
{if !empty($groups) && !$configuration.is_catalog && $product.show_price && $product.available_for_order && $product.customizable != 2 && !$product.customization_required}
  {$quick_view = true}
  <div class="quick-view-product js-product-container" data-product-id="{$product.id}">
    {include file='catalog/_partials/product-cover-thumbnails.tpl'}

    <div class="product-details">
      <h3 id="quick-view-product-name" class="product-title h3">{$product.name}</h3>
      {if !empty($product.productComments.nbComments)}
        {include
          file='_partials/product-rating.tpl'
          rating=$product.productComments.averageRating
          count=$product.productComments.nbComments
          class='quick-view-rating'
        }
      {/if}

      <div aria-live="polite" aria-atomic="true">
        {include file='catalog/_partials/product-prices.tpl'}
      </div>

      <div class="product-actions js-product-actions">
        <form
          class="product-form"
          action="{$urls.pages.cart}"
          method="post"
          data-refresh-url="{$urls.pages.product}"
          data-cart-add
        >
          <input type="hidden" name="token" value="{$static_token}">
          <input type="hidden" name="id_product" value="{$product.id}">
          <input type="hidden" name="id_customization" value="{$product.id_customization}" class="js-product-customization-id">
          <input type="hidden" name="add" value="1">

          {include file='catalog/_partials/product-variants.tpl'}
          {include file='catalog/_partials/product-discounts.tpl'}
          {include file='catalog/_partials/product-add-to-cart.tpl'}
        </form>
      </div>

      <a class="quick-view-link" href="{$product.url}">{l s='View full details' d='Shop.Theme.Catalog'}</a>
    </div>
  </div>
{/if}
