{**
 * What modules add below Add to cart (displayProductAdditionalInfo). Also rendered on its own by
 * the product refresh (js-product-additional-info).
 *
 * Two modules on this hook are left out: Social Media Share Buttons, whose Share button the page
 * shows at the end of the details (catalog/product.tpl), and Product Comments, whose rating it shows
 * below the title. Mail Alerts' back-in-stock form (theme/modules/ps_emailalerts) shows here while
 * the chosen combination is sold out.
 *}
<div class="product-additional-info js-product-additional-info">
  {hook h='displayProductAdditionalInfo' product=$product excl='ps_sharebuttons,productcomments'}
</div>
