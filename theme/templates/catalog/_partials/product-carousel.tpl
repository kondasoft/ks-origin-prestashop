{**
 * A horizontal carousel of product cards (_partials/carousel.tpl): the product sections
 * (catalog/_partials/product-list-section.tpl) and the ks_featuredproducts module.
 *
 * Usage: {include file='catalog/_partials/product-carousel.tpl' id='new-products' label='…' products=$products}
 * Parameters: products (required), and those of _partials/carousel.tpl but items (id and label
 * required; the columns, partial_slide_mobile, show_navigation, align_navigation, and
 * show_progress optional), which the included file sees as they are passed here.
 *}
{capture assign='product_carousel_items'}
  {foreach $products as $product}
    <li class="ks-carousel-item" data-carousel-item>
      {include file='catalog/_partials/miniatures/product.tpl' product=$product}
    </li>
  {/foreach}
{/capture}

{include file='_partials/carousel.tpl' items=$product_carousel_items}
