{**
 * Order products and totals table (read-only, when the order is not returnable or on guest
 * tracking). Included by customer/order-detail.tpl and customer/guest-tracking.tpl.
 *}
{block name='order_products_table'}
  <table class="account-table">
    <thead>
      <tr>
        <th scope="col">{l s='Product' d='Shop.Theme.Catalog'}</th>
        <th scope="col">{l s='Quantity' d='Shop.Theme.Catalog'}</th>
        <th scope="col">{l s='Unit price' d='Shop.Theme.Catalog'}</th>
        <th scope="col">{l s='Total price' d='Shop.Theme.Catalog'}</th>
      </tr>
    </thead>
    <tbody>
      {foreach $order.products as $product}
        <tr>
          <td data-label="{l s='Product' d='Shop.Theme.Catalog'}">
            <div class="order-product-cell">
              {if $product.cover && isset($product.cover.bySize.cart_default)}
                <a href="{$link->getProductLink($product.id_product)}">
                  <img
                    class="order-product-thumb"
                    src="{$product.cover.bySize.cart_default.url}"
                    width="{$product.cover.bySize.cart_default.width}"
                    height="{$product.cover.bySize.cart_default.height}"
                    alt="{$product.cover.legend|default:$product.name}"
                    loading="lazy"
                  >
                </a>
              {/if}

              <div class="order-product-info">
                <a class="order-product-name" href="{$link->getProductLink($product.id_product)}">
                  {$product.name}
                </a>

                {if $product.product_reference}
                  <span class="account-table-muted">
                    {l s='Reference: %reference%' sprintf=['%reference%' => $product.product_reference] d='Shop.Theme.Catalog'}
                  </span>
                {/if}

                {if isset($product.download_link)}
                  <a href="{$product.download_link}">{l s='Download' d='Shop.Theme.Actions'}</a>
                {/if}

                {if $product.customizations}
                  {foreach $product.customizations as $customization}
                    {foreach $customization.fields as $field}
                      <span class="account-table-muted">
                        {$field.label}: {if $field.type == 'text'}{$field.text nofilter}{elseif $field.type == 'image'}<img src="{$field.image.small.url}" alt="" loading="lazy">{/if}
                      </span>
                    {/foreach}
                  {/foreach}
                {/if}

                {hook h='displayOrderDetailProductLine' id_order=$product.id_order id_order_detail=$product.id_order_detail id_product=$product.id_product}
              </div>
            </div>
          </td>
          <td data-label="{l s='Quantity' d='Shop.Theme.Catalog'}">{$product.quantity}</td>
          <td data-label="{l s='Unit price' d='Shop.Theme.Catalog'}">{$product.price}</td>
          <td data-label="{l s='Total price' d='Shop.Theme.Catalog'}"><strong>{$product.total}</strong></td>
        </tr>
      {/foreach}
    </tbody>
  </table>

  <div class="order-totals">
    {foreach $order.subtotals as $line}
      {if $line.value}
        <div class="order-total-row">
          <span class="account-table-muted">{$line.label}</span>
          <span>{$line.value}</span>
        </div>
      {/if}
    {/foreach}

    <div class="order-total-row order-total-row-grand">
      <span>{$order.totals.total.label}</span>
      <span>{$order.totals.total.value}</span>
    </div>
  </div>
{/block}
