{**
 * What modules add below Add to cart (displayProductAdditionalInfo). Also rendered on its own by
 * the product refresh (js-product-additional-info).
 *
 * Three modules on this hook are left out: Social Media Share Buttons, whose Share button the page
 * shows at the end of the details (catalog/product.tpl); Product Comments, whose rating it shows
 * below the title; and Mail Alerts, whose back-in-stock form needs the module's own script, which
 * the storefront doesn't load (_partials/javascript.tpl).
 *}
<div class="product-additional-info js-product-additional-info">
  {hook h='displayProductAdditionalInfo' product=$product excl='ps_sharebuttons,productcomments,ps_emailalerts'}
</div>
