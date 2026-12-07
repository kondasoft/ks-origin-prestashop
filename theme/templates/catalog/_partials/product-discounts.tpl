{**
 * Quantity discounts (Catalog > Products > Pricing > Specific prices from a minimum quantity): a
 * table of the quantity, the discounted unit price or discount (as Shop Parameters > Product
 * Settings > "Display discounted unit price" says), and the saving. Also rendered on its own by
 * the product refresh (js-product-discounts); the wrapper stays, hidden, without discounts.
 *}
<section
  class="product-discounts js-product-discounts"
  {if !$product.show_price || !$product.quantity_discounts}hidden{/if}
>
  {if $product.show_price && $product.quantity_discounts}
    {block name='product_discount_table'}
      <table class="product-discounts-table">
        <caption class="product-discounts-title">{l s='Volume discounts' d='Shop.Theme.Catalog'}</caption>
        <thead>
          <tr>
            <th scope="col">{l s='Quantity' d='Shop.Theme.Catalog'}</th>
            <th scope="col">{$configuration.quantity_discount.label}</th>
            <th scope="col">{l s='You Save' d='Shop.Theme.Catalog'}</th>
          </tr>
        </thead>
        <tbody>
          {foreach $product.quantity_discounts as $quantity_discount}
            <tr>
              <td>{$quantity_discount.quantity}</td>
              <td>{$quantity_discount.discount}</td>
              <td>{$quantity_discount.save}</td>
            </tr>
          {/foreach}
        </tbody>
      </table>
    {/block}
  {/if}
</section>
