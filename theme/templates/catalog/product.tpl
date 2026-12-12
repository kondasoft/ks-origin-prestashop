{**
 * Product page: the images (product-cover-thumbnails.tpl) next to the product's details: the
 * breadcrumb, brand, title, rating, price, customization, options, pack contents, quantity
 * discounts, quantity, Add to cart and Buy it now with the stock status, modules' additional
 * info, the reassurance hook, the description, details, data sheet, attachments, and modules'
 * extra tabs in collapsible panels, and the Share button. Below them, reviews, the accessories (Catalog >
 * Products > Options > Related products) and the modules on displayFooterProduct (such as
 * products from the same category and recently viewed products), each a carousel of product cards
 * (product-list-section.tpl). From 1200px the images column stays in view while the details
 * scroll.
 *
 * The parts in catalog/_partials/product-*.tpl are also rendered on their own by PrestaShop's
 * product refresh (index.php?controller=product&action=refresh), which returns the parts for
 * another combination; each part's wrapper has the js- class core uses for it
 * (js-product-prices, ...). Choosing an option asks the refresh for the combination's parts and
 * swaps them in without loading the page (assets/js/product.js, with the form's
 * data-refresh-url).
 *
 * Add to cart adds the product without leaving the page and opens the cart drawer
 * (assets/js/cart.js, for the form's data-cart-add); when PrestaShop refuses it (out of stock,
 * below the minimum quantity), its message shows below the buttons. Without the script, or
 * when the request fails, the form posts to the cart page (add=1), which adds the product and
 * shows the cart; the chosen options (group[...]) pick the combination.
 *
 * $product is PrestaShop's product data for the page (name, images, price, availability,
 * combinations' groups in $groups, ...); $product_manufacturer is its brand, $packItems the
 * products in a pack, and $accessories the related products.
 *}
{extends file='page.tpl'}

{block name='head' append}
  <meta property="og:type" content="product">
  {if $product.cover}
    <meta property="og:image" content="{$product.cover.large.url}">
  {/if}
  {if $product.show_price}
    <meta property="product:pretax_price:amount" content="{$product.price_tax_exc}">
    <meta property="product:pretax_price:currency" content="{$currency.iso_code}">
    <meta property="product:price:amount" content="{$product.price_amount}">
    <meta property="product:price:currency" content="{$currency.iso_code}">
  {/if}
{/block}

{block name='page_header'}{/block}

{block name='page_content'}
  <div class="product js-product-container" data-product-id="{$product.id}">
    <a class="skip-link product-skip-link" href="#product-details">
      {l s='Skip to product information' d='Shop.Theme.Catalog'}
    </a>

    <div class="product-media">
      {block name='product_cover_thumbnails'}
        {include file='catalog/_partials/product-cover-thumbnails.tpl'}
      {/block}
    </div>

    <div id="product-details" class="product-details" tabindex="-1">
      {block name='product_header'}
        <div class="product-header">
          {include file='_partials/breadcrumb.tpl'}

          {block name='product_header_manufacturer'}
            {if isset($product_manufacturer->id) && $product_manufacturer->active}
              <p class="product-brand">
                <a href="{$product_manufacturer->url}">{$product_manufacturer->name}</a>
              </p>
            {/if}
          {/block}

          <h1 class="product-title h2">{block name='page_title'}{$product.name}{/block}</h1>
        </div>
      {/block}

      {* The Product Comments module's average rating and number of reviews, a link to the reviews.
         Hidden until the product has a review; <ks-product-reviews> shows and updates it when a
         review is published right away (without moderation). *}
      {block name='product_rating'}
        {$review_summary = $product.productComments|default:null}
        {if $review_summary}
          {include
            file='_partials/product-rating.tpl'
            rating=$review_summary.averageRating|default:0
            count=$review_summary.nbComments|default:0
            count_style='detailed'
            class='product-main-rating'
            href='#product-reviews'
            hidden=!$review_summary.nbComments
          }
        {/if}
      {/block}

      {block name='product_prices'}
        {include file='catalog/_partials/product-prices.tpl'}
      {/block}

      {* The short description isn't shown; the block is kept for child themes. *}
      {block name='product_description_short'}{/block}

      {* A form of its own, which saves the customization before the product goes in the cart. *}
      {block name='product_customization'}
        {if $product.is_customizable && count($product.customizations.fields)}
          {include file='catalog/_partials/product-customization.tpl' customizations=$product.customizations}
        {/if}
      {/block}

      <div class="product-actions js-product-actions">
        {block name='product_buy'}
          <form
            class="product-form"
            action="{$urls.pages.cart}"
            method="post"
            id="add-to-cart-or-refresh"
            data-refresh-url="{$urls.pages.product}"
            data-cart-add
          >
            <input type="hidden" name="token" value="{$static_token}">
            <input type="hidden" name="id_product" value="{$product.id}" id="product_page_product_id">
            <input type="hidden" name="id_customization" value="{$product.id_customization}" id="product_customization_id" class="js-product-customization-id">
            <input type="hidden" name="add" value="1">

            {block name='product_variants'}
              {include file='catalog/_partials/product-variants.tpl'}
            {/block}

            {block name='product_pack'}
              {include file='catalog/_partials/product-pack.tpl'}
            {/block}

            {block name='product_discounts'}
              {include file='catalog/_partials/product-discounts.tpl'}
            {/block}

            {block name='product_add_to_cart'}
              {include file='catalog/_partials/product-add-to-cart.tpl'}
            {/block}

            {block name='product_additional_info'}
              {include file='catalog/_partials/product-additional-info.tpl'}
            {/block}

            {block name='product_out_of_stock'}
              {hook h='actionProductOutOfStock' product=$product}
            {/block}

            {* Kept for child themes and modules that fill it. *}
            {block name='product_refresh'}{/block}
          </form>
        {/block}
      </div>

      {block name='hook_display_reassurance'}
        {capture name='product_reassurance'}{hook h='displayReassurance'}{/capture}
        {if $smarty.capture.product_reassurance|trim}
          <div class="product-reassurance">{$smarty.capture.product_reassurance nofilter}</div>
        {/if}
      {/block}

      {block name='product_tabs'}
        <div class="product-panels">
          {block name='product_description'}
            {if $product.description}
              <ks-collapse class="product-panel">
                <details class="collapse-details" open>
                  <summary class="collapse-summary">
                    <h2 class="product-panel-title">{l s='Description' d='Shop.Theme.Catalog'}</h2>
                    <span class="collapse-icon" aria-hidden="true">
                      {include file='_partials/svg-icon.tpl' icon='chevron-down' size=18}
                    </span>
                  </summary>
                  <div class="collapse-content product-description rte">
                    {$product.description nofilter}
                  </div>
                </details>
              </ks-collapse>
            {/if}
          {/block}

          {block name='product_details'}
            {include file='catalog/_partials/product-details.tpl'}
          {/block}

          {block name='product_attachments'}
            {if $product.attachments}
              <ks-collapse class="product-panel">
                <details class="collapse-details">
                  <summary class="collapse-summary">
                    <h2 class="product-panel-title">{l s='Download' d='Shop.Theme.Actions'}</h2>
                    <span class="collapse-icon" aria-hidden="true">
                      {include file='_partials/svg-icon.tpl' icon='chevron-down' size=18}
                    </span>
                  </summary>
                  <ul class="collapse-content product-attachments" role="list">
                    {foreach $product.attachments as $attachment}
                      <li class="product-attachment">
                        <a href="{url entity='attachment' params=['id_attachment' => $attachment.id_attachment]}">
                          {$attachment.name}
                        </a>
                        <span class="product-attachment-size">({$attachment.file_size_formatted})</span>
                        {if $attachment.description}
                          <p class="product-attachment-description">{$attachment.description}</p>
                        {/if}
                      </li>
                    {/foreach}
                  </ul>
                </details>
              </ks-collapse>
            {/if}
          {/block}

          {* Tabs that modules add (displayProductExtraContent). *}
          {foreach $product.extraContent as $extraKey => $extra}
            <ks-collapse class="product-panel" id="extra-{$extraKey}" {foreach $extra.attr as $key => $val} {$key}="{$val}"{/foreach}>
              <details class="collapse-details">
                <summary class="collapse-summary">
                  <h2 class="product-panel-title">{$extra.title}</h2>
                  <span class="collapse-icon" aria-hidden="true">
                    {include file='_partials/svg-icon.tpl' icon='chevron-down' size=18}
                  </span>
                </summary>
                <div class="collapse-content">
                  {$extra.content nofilter}
                </div>
              </details>
            </ks-collapse>
          {/foreach}
        </div>
      {/block}

      {* The Social Media Share Buttons module's Share button (its template in modules/), placed here
         rather than on displayProductAdditionalInfo; disable the module to hide it. *}
      {block name='product_share'}
        {widget name='ps_sharebuttons' hook='displayProductAdditionalInfo'}
      {/block}
    </div>
  </div>

  {* Product Comments' reviews (theme/modules/productcomments/): the list beside the review form
     from 1200px, loaded and submitted by <ks-product-reviews> (assets/js/product.js). *}
  {block name='product_reviews'}
    {capture name='product_reviews'}{hook h='displayFooterProduct' mod='productcomments' product=$product}{/capture}
    {if $smarty.capture.product_reviews|trim}
      <ks-product-reviews>{$smarty.capture.product_reviews nofilter}</ks-product-reviews>
    {/if}
  {/block}

  {block name='product_accessories'}
    {include
      file='catalog/_partials/product-list-section.tpl'
      title={l s='You might also like' d='Shop.Theme.Catalog'}
      products=$accessories
      class='product-list-section-accessories'
      layout='carousel'
      id='product-accessories'
    }
  {/block}

  {block name='product_footer'}
    {if Hook::getHookModuleExecList('displayFooterProduct')}
      {hook h='displayFooterProduct' product=$product category=$category excl='productcomments'}
    {/if}
  {/block}
{/block}
