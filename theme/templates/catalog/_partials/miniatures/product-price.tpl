{** Main price shared by product cards and search suggestions. Only include when show_price
    is enabled. Use the lowest combination's own comparison price when prices vary. *}
{$from_price = $product.ks_origin.from_price|default:null}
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
