{** Compact product links for predictive search. The AJAX product array omits show_price,
    so render prices here while the full product and its combination pricing are available. *}
{foreach $products as $product}
  {$image = $product.cover|default:$urls.no_picture_image}
  <a class="search-suggestion" href="{$product.url}">
    <img src="{$image.bySize.cart_default.url}" width="72" height="72" alt="">

    <span>
      {$product.name}
      {if $product.show_price}
        <span class="search-suggestion-price">
          {if !empty($product.ks_origin.from_price)}
            {l s='From %price%' d='Shop.Theme.Catalog' sprintf=['%price%' => $product.ks_origin.from_price.price]}
          {else}
            {$product.price}
          {/if}
        </span>
      {/if}
    </span>
  </a>
{/foreach}
