{**
 * Product page price: the current price, and on sale the regular price struck through with a
 * "Save" badge (a percentage or an amount, as the discount was set). Below it, the unit price,
 * the pack's price without the pack, and the tax label, ecotax, and modules' price lines
 * (displayProductPriceBlock), as PrestaShop's settings show them, with "Shipping calculated at
 * checkout." for products that ship (not virtual ones, nor in catalog mode). Also rendered on its
 * own by the product refresh (js-product-prices).
 *}
{if $product.show_price}
  <div class="product-prices js-product-prices">
    {hook h='displayProductPriceBlock' product=$product type='before_price'}

    {block name='product_price'}
      <p class="product-price">
        {capture name='custom_price'}{hook h='displayProductPriceBlock' product=$product type='custom_price' hook_origin='product_sheet'}{/capture}
        {if $smarty.capture.custom_price|trim}
          {$smarty.capture.custom_price nofilter}
        {elseif $product.has_discount}
          <span class="visually-hidden">{l s='Sale price' d='Shop.Theme.Catalog'}</span>
          <span class="product-price-current product-price-sale">{$product.price}</span>
          {hook h='displayProductPriceBlock' product=$product type='old_price'}
          <span class="visually-hidden">{l s='Regular price' d='Shop.Theme.Catalog'}</span>
          <s class="product-price-compare">{$product.regular_price}</s>
          <span class="badge product-price-badge">
            {if $product.discount_type === 'percentage'}
              {l s='Save %percentage%' d='Shop.Theme.Catalog' sprintf=['%percentage%' => $product.discount_percentage_absolute]}
            {else}
              {l s='Save %amount%' d='Shop.Theme.Catalog' sprintf=['%amount%' => $product.discount_to_display]}
            {/if}
          </span>
        {else}
          <span class="visually-hidden">{l s='Price' d='Shop.Theme.Catalog'}</span>
          <span class="product-price-current">{$product.price}</span>
        {/if}
      </p>
    {/block}

    {block name='product_unit_price'}
      {if $displayUnitPrice}
        <p class="product-price-note">
          {l s='(%unit_price%)' d='Shop.Theme.Catalog' sprintf=['%unit_price%' => $product.unit_price_full]}
        </p>
      {/if}
    {/block}

    {block name='product_pack_price'}
      {if $displayPackPrice}
        <p class="product-price-note">
          {l s='Instead of %price%' d='Shop.Theme.Catalog' sprintf=['%price%' => $noPackPrice]}
        </p>
      {/if}
    {/block}

    {capture name='product_price_hooks'}{hook h='displayProductPriceBlock' product=$product type='price'}{hook h='displayProductPriceBlock' product=$product type='after_price'}{/capture}
    {$show_shipping_note = !$configuration.is_catalog && !$product.is_virtual}
    {if $configuration.display_taxes_label || $show_shipping_note || $product.ecotax.amount > 0 || $smarty.capture.product_price_hooks|trim}
      <p class="product-price-note">
        {if $configuration.display_taxes_label}
          {if $configuration.taxes_enabled}{$product.labels.tax_long}{else}{l s='No tax' d='Shop.Theme.Catalog'}{/if}{if $show_shipping_note}.{/if}
        {/if}
        {if $show_shipping_note}
          {l s='Shipping calculated at checkout.' d='Shop.Theme.Catalog'}
        {/if}
        {$smarty.capture.product_price_hooks nofilter}
        {block name='product_ecotax'}
          {if $product.ecotax.amount > 0}
            {l s='Including %amount% for ecotax' d='Shop.Theme.Catalog' sprintf=['%amount%' => $product.ecotax.value]}
            {if $product.has_discount}
              {l s='(not impacted by the discount)' d='Shop.Theme.Catalog'}
            {/if}
          {/if}
        {/block}
      </p>
    {/if}

    {block name='product_without_taxes'}
      {if $priceDisplay == 0 && $configuration.is_b2b}
        <p class="product-price-note">
          {l s='%price% tax excluded' d='Shop.Theme.Catalog' sprintf=['%price%' => $product.price_tax_excluded]}
        </p>
      {/if}
    {/block}

    {hook h='displayProductPriceBlock' product=$product type='weight' hook_origin='product_sheet'}
  </div>
{/if}
