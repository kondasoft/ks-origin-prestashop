{**
 * The product card's rating from the Product Comments module (productcomments), on the
 * displayProductListReviews hook: the stars and number of reviews, rendered on the server. Shows
 * nothing until the product has a review (approved ones only when reviews are moderated).
 *
 * The module gives $average_grade (0 to 5), $nb_comments, and $product. Its own template draws the
 * stars with its script, which the theme doesn't load. The number of reviews shows unless the
 * product card settings hide it (Modules > KS Origin > Configure > Product cards).
 *}
{if $nb_comments > 0}
  {include
    file='_partials/product-rating.tpl'
    rating=$average_grade
    count=$nb_comments
    show_count=$modules.ks_origin.product_card.show_rating_count|default:true
    class='product-card-rating'
  }
{/if}
