{**
 * The product card's rating from the Product Comments module (productcomments), on the
 * displayProductListReviews hook: the stars and number of reviews, rendered on the server. Shows
 * nothing until the product has a review (approved ones only when reviews are moderated).
 *
 * The module gives $average_grade (0 to 5), $nb_comments, and $product. Its own template draws the
 * stars with its script, which the theme doesn't load.
 *}
{if $nb_comments > 0}
  {include file='_partials/product-rating.tpl' rating=$average_grade count=$nb_comments class='product-card-rating'}
{/if}
