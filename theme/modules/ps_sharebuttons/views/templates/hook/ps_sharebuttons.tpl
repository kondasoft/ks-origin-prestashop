{**
 * Social Media Share Buttons module: a Share button at the end of the product's details, where
 * catalog/product.tpl renders the module ({widget}). It shares the product's page with the
 * device's share sheet, or copies its link (_partials/share-button.tpl). The share sheet lists the
 * shopper's own apps, so the module's network settings (Facebook, X, Pinterest) aren't used;
 * disable the module to hide the button.
 *}
{if isset($product.id)}
  {$share_url = $product.url}
  {if !empty($page.canonical)}
    {$share_url = $page.canonical}
  {/if}
  {include
    file='_partials/share-button.tpl'
    id="product-`$product.id`"
    title=$product.name
    url=$share_url
    class='product-share'
  }
{/if}
