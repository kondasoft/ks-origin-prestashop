{** Drawer matches in keyboard order. Only products count toward the full results page. *}
{if !empty($search_categories)}
  <h3 class="search-group-title">{l s='Categories' d='Shop.Theme.Catalog'}</h3>
  {foreach $search_categories as $category}
    <a class="search-link" href="{$category.url}">
      <span>
        {if $category.parent}<span class="search-link-parent">{$category.parent} / </span>{/if}
        <span class="search-suggestion-title">{$category.title}</span>
      </span>
      {include file='_partials/svg-icon.tpl' icon='arrow-right' size=16}
    </a>
  {/foreach}
{/if}

{if $products}
  <h3 class="search-group-title">{l s='Products' d='Shop.Theme.Catalog'}</h3>
  {foreach $products as $product}
    {if $product@iteration > $modules.ks_origin.search.max_products}{break}{/if}
    {$image = $product.cover|default:$urls.no_picture_image}
    <a class="search-suggestion" href="{$product.url}">
      {if $image}
        <img src="{$image.bySize.cart_default.url}" width="80" height="80" alt="">
      {/if}

      <div class="search-suggestion-details">
        <span class="search-suggestion-title">{$product.name}</span>
        {if $modules.ks_origin.search.show_ratings}
          {hook h='displayProductListReviews' product=$product}
        {/if}

        {if $product.show_price}
          {include file='catalog/_partials/miniatures/product-price.tpl' product=$product}
        {/if}

        {if !empty($product.ks_origin.sold_out)}
          <span class="badge">{l s='Sold out' d='Shop.Theme.Catalog'}</span>
        {/if}
      </div>
    </a>
  {/foreach}
{/if}

{if !empty($search_pages)}
  <h3 class="search-group-title">{l s='Pages' d='Shop.Theme.Global'}</h3>
  {foreach $search_pages as $cms_page}
    <a class="search-link" href="{$cms_page.url}">
      <span class="search-suggestion-title">{$cms_page.title}</span>
      {include file='_partials/svg-icon.tpl' icon='arrow-right' size=16}
    </a>
  {/foreach}
{/if}
