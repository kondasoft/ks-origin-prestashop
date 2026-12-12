{**
 * Star rating out of 5 with the number of reviews: five gray stars, covered by five text-colored
 * stars cut to the rating's width (--product-rating-percentage). The count is either simple, "(12)"
 * after the stars (product cards), or detailed, "4.5/5 stars from 12 reviews" (the product page).
 * Screen readers hear the rating and the count instead of the stars. A rating outside 0 to 5 is
 * shown as the nearest of the two.
 *
 * Usage: {include file='_partials/product-rating.tpl' rating=4.5 count=12 class='product-card-rating'}
 * Parameters: rating (0 to 5, required), count (number of reviews, required), show_count (show
 * the count, default true), count_style ('simple' or 'detailed', default 'simple'), class (extra
 * class), href (renders a link to this URL instead of a div), hidden (adds the hidden attribute,
 * for a rating a script shows later)
 *}
{if $rating > 5}{$rating = 5}{elseif !($rating > 0)}{$rating = 0}{/if}
{$rating_value = $rating|round:1}
{$show_count = $show_count|default:true}
{$count_style = $count_style|default:'simple'}

{$tag = (!empty($href)) ? 'a' : 'div'}
<{$tag}
  class="product-rating{if !empty($class)} {$class}{/if}"
  {if !empty($href)}href="{$href}"{/if}
  style="--product-rating-percentage: {$rating_value * 20}%;"
  {if !empty($hidden)}hidden{/if}
>
  <span class="product-rating-stars" aria-hidden="true">
    <span class="product-rating-stars-background">
      {for $i = 1 to 5}{include file='_partials/svg-icon.tpl' icon='star' size=16}{/for}
    </span>
    <span class="product-rating-stars-foreground">
      {for $i = 1 to 5}{include file='_partials/svg-icon.tpl' icon='star' size=16}{/for}
    </span>
  </span>

  {if $show_count && $count_style == 'detailed'}
    <span class="product-rating-count">
      {if $count == 1}
        {l s='%rating%/5 stars from 1 review' d='Shop.Theme.Catalog' sprintf=['%rating%' => $rating_value]}
      {else}
        {l s='%rating%/5 stars from %count% reviews' d='Shop.Theme.Catalog' sprintf=['%rating%' => $rating_value, '%count%' => $count]}
      {/if}
    </span>
  {else}
    <span class="visually-hidden">
      {l s='Rated %rating% out of 5' d='Shop.Theme.Catalog' sprintf=['%rating%' => $rating_value]}
    </span>
  {/if}

  {if $show_count && $count_style != 'detailed'}
    <span
      class="product-rating-count"
      aria-label="{if $count == 1}{l s='1 review' d='Shop.Theme.Catalog'}{else}{l s='%count% reviews' d='Shop.Theme.Catalog' sprintf=['%count%' => $count]}{/if}"
    >({$count})</span>
  {/if}
</{$tag}>
