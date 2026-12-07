{**
 * Two collapsible panels: Product details (brand, reference, quantity in stock, availability
 * date, condition, and specific references such as EAN or ISBN, each when the product has it and
 * the shop shows it) and Data sheet (the product's features). Each shows only when it has
 * content. Also rendered on its own by the product refresh (js-product-details); data-product
 * holds the combination's attributes for modules that read them.
 *}
<div class="js-product-details" data-product="{$product.embedded_attributes|json_encode}">
  {capture name='product_details_items'}
    {block name='product_manufacturer'}
      {if isset($product_manufacturer->id) && $product_manufacturer->active}
        <div class="product-details-item">
          <dt>{l s='Brand' d='Shop.Theme.Catalog'}</dt>
          <dd><a href="{$product_manufacturer->url}">{$product_manufacturer->name}</a></dd>
        </div>
      {/if}
    {/block}

    {block name='product_reference'}
      {if !empty($product.reference_to_display)}
        <div class="product-details-item">
          <dt>{l s='Reference' d='Shop.Theme.Catalog'}</dt>
          <dd>{$product.reference_to_display}</dd>
        </div>
      {/if}
    {/block}

    {block name='product_quantities'}
      {if $product.show_quantities}
        <div class="product-details-item">
          <dt>{l s='In stock' d='Shop.Theme.Catalog'}</dt>
          <dd>{$product.quantity} {$product.quantity_label}</dd>
        </div>
      {/if}
    {/block}

    {block name='product_availability_date'}
      {if $product.availability_date}
        <div class="product-details-item">
          <dt>{l s='Availability date' d='Shop.Theme.Catalog'}</dt>
          <dd>{$product.availability_date}</dd>
        </div>
      {/if}
    {/block}

    {block name='product_condition'}
      {if $product.condition}
        <div class="product-details-item">
          <dt>{l s='Condition' d='Shop.Theme.Catalog'}</dt>
          <dd>{$product.condition.label}</dd>
        </div>
      {/if}
    {/block}

    {block name='product_specific_references'}
      {if !empty($product.specific_references)}
        {foreach $product.specific_references as $key => $reference}
          <div class="product-details-item">
            <dt>{$key}</dt>
            <dd>{$reference}</dd>
          </div>
        {/foreach}
      {/if}
    {/block}
  {/capture}

  {if $smarty.capture.product_details_items|trim}
    <ks-collapse class="product-panel">
      <details class="collapse-details">
        <summary class="collapse-summary">
          <h2 class="product-panel-title">{l s='Product Details' d='Shop.Theme.Catalog'}</h2>
          <span class="collapse-icon" aria-hidden="true">
            {include file='_partials/svg-icon.tpl' icon='chevron-down' size=18}
          </span>
        </summary>
        <dl class="collapse-content product-details-list">
          {$smarty.capture.product_details_items nofilter}
        </dl>
      </details>
    </ks-collapse>
  {/if}

  {block name='product_features'}
    {if $product.grouped_features}
      <ks-collapse class="product-panel">
        <details class="collapse-details">
          <summary class="collapse-summary">
            <h2 class="product-panel-title">{l s='Data sheet' d='Shop.Theme.Catalog'}</h2>
            <span class="collapse-icon" aria-hidden="true">
              {include file='_partials/svg-icon.tpl' icon='chevron-down' size=18}
            </span>
          </summary>
          <dl class="collapse-content product-details-list">
            {foreach $product.grouped_features as $feature}
              <div class="product-details-item">
                <dt>{$feature.name}</dt>
                <dd>{$feature.value|escape:'htmlall'|nl2br nofilter}</dd>
              </div>
            {/foreach}
          </dl>
        </details>
      </ks-collapse>
    {/if}
  {/block}
</div>
