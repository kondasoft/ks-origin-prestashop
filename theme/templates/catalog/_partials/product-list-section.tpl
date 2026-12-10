{**
 * A titled row of product cards: the accessories below the product page's details
 * (catalog/product.tpl), and product modules (their template overrides in modules/), such as
 * related products on displayFooterProduct, and new products, best sellers, and specials on
 * displayHome.
 *
 * Usage: {include file='catalog/_partials/product-list-section.tpl' title='…' products=$products}
 * Parameters:
 *   title (required)
 *   products (required)
 *   class (optional extra class for the section)
 *   layout ('grid' by default, or 'carousel' for catalog/_partials/product-carousel.tpl)
 *   container (optional bool: wraps the section body in .container with vertical band spacing,
 *     for full-width hooks such as displayHome)
 *   id (optional id prefix for the carousel's track, which its buttons point to)
 *   view_all_url, view_all_label (optional centered "View all" button below the products)
 *}
{if $products}
  {$section_layout = $layout|default:'grid'}
  {$use_container = !empty($container)}
  {$track_id = "`$id|default:'product-list'`-track"}

  <section class="product-list-section{if $use_container} product-list-section-band{/if}{if !empty($class)} {$class}{/if}">
    {if $use_container}<div class="container">{/if}

    <h2 class="product-list-section-title">{$title}</h2>

    {if $section_layout == 'carousel'}
      {include
        file='catalog/_partials/product-carousel.tpl'
        id=$track_id
        label=$title
        products=$products
      }
    {else}
      {include file='catalog/_partials/productlist.tpl' products=$products class=''}
    {/if}

    {if !empty($view_all_url) && !empty($view_all_label)}
      <div class="product-list-section-footer">
        <a class="btn btn-text-outline product-list-section-view-all" href="{$view_all_url}">
          {$view_all_label}
        </a>
      </div>
    {/if}

    {if $use_container}</div>{/if}
  </section>
{/if}
