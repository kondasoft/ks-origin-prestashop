{**
 * A pack's contents (Catalog > Products > Pack of products): each product's image, name (a link
 * to it), quantity in the pack, and price when prices show.
 *
 * $packItems: the products, each with name, url, cover, price, and pack_quantity.
 *}
{if $packItems}
  <section class="product-pack">
    <h2 class="product-pack-title">{l s='This pack contains' d='Shop.Theme.Catalog'}</h2>
    <ul class="product-pack-list" role="list">
      {foreach $packItems as $product_pack}
        <li class="product-pack-item">
          {if $product_pack.cover}
            <img
              class="product-pack-image"
              src="{$product_pack.cover.bySize.small_default.url}"
              width="{$product_pack.cover.bySize.small_default.width}"
              height="{$product_pack.cover.bySize.small_default.height}"
              alt=""
              loading="lazy"
            >
          {/if}
          <a class="product-pack-name" href="{$product_pack.url}">{$product_pack.name}</a>
          <span class="product-pack-quantity">× {$product_pack.pack_quantity}</span>
          {if $product.show_price}
            <span class="product-pack-price">{$product_pack.price}</span>
          {/if}
        </li>
      {/foreach}
    </ul>
  </section>
{/if}
