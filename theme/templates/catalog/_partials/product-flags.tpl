{**
 * PrestaShop's product flags (New, On sale, Pack, Out of stock, Online only, ...) as badges.
 * The product refresh renders it on its own (js-product-flags). The product page doesn't show it:
 * the price has its own "Save" badge and the stock status says when the product is sold out, as
 * on the product cards.
 *}
{if !empty($product.flags)}
  {block name='product_flags'}
    <ul class="product-flags js-product-flags" role="list">
      {foreach $product.flags as $flag}
        <li class="badge product-flag product-flag-{$flag.type}">{$flag.label}</li>
      {/foreach}
    </ul>
  {/block}
{/if}
