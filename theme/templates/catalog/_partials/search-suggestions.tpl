{** Compact product links for predictive search. Use the same stock, reviews and pricing
    as listing cards while the full product data is available on the server. *}
{foreach $products as $product}
  {$image = $product.cover|default:$urls.no_picture_image}
  <a class="search-suggestion" href="{$product.url}">
    {if $image}
      <img src="{$image.bySize.cart_default.url}" width="80" height="80" alt="">
    {/if}

    <div class="search-suggestion-details">
      <span class="search-suggestion-title">{$product.name}</span>
      {hook h='displayProductListReviews' product=$product}

      {if $product.show_price}
        {include file='catalog/_partials/miniatures/product-price.tpl' product=$product}
      {/if}

      {if !empty($product.ks_origin.sold_out)}
        <span class="badge">{l s='Sold out' d='Shop.Theme.Catalog'}</span>
      {/if}
    </div>
  </a>
{/foreach}
