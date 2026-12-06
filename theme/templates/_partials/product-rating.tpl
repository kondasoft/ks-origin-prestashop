{**
 * Star rating out of 5 with the number of reviews: five gray stars, covered by five text-colored
 * stars cut to the rating's width (--product-rating-percentage). Screen readers hear the rating
 * and the count instead of the stars.
 *
 * Usage: {include file='_partials/product-rating.tpl' rating=4.5 count=12 class='product-card-rating'}
 * Parameters: rating (0 to 5, required), count (number of reviews, required), show_count (show
 * the count after the stars, default true), class (extra class)
 *}
{$rating_value = $rating|round:1}

<div
  class="product-rating{if !empty($class)} {$class}{/if}"
  style="--product-rating-percentage: {$rating_value * 20}%;"
>
  <span class="product-rating-stars" aria-hidden="true">
    <span class="product-rating-stars-background">
      {for $i = 1 to 5}{include file='_partials/svg-icon.tpl' icon='star' size=16}{/for}
    </span>
    <span class="product-rating-stars-foreground">
      {for $i = 1 to 5}{include file='_partials/svg-icon.tpl' icon='star' size=16}{/for}
    </span>
  </span>

  <span class="visually-hidden">
    {l s='Rated %rating% out of 5' d='Shop.Theme.Catalog' sprintf=['%rating%' => $rating_value]}
  </span>

  {if $show_count|default:true}
    <span
      class="product-rating-count"
      aria-label="{if $count == 1}{l s='1 review' d='Shop.Theme.Catalog'}{else}{l s='%count% reviews' d='Shop.Theme.Catalog' sprintf=['%count%' => $count]}{/if}"
    >({$count})</span>
  {/if}
</div>
