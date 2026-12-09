{**
 * Order products table with merchandise return checkboxes, quantities, and return request form.
 * Included by customer/order-detail.tpl when $order.details.is_returnable is true.
 *}
{block name='order_products_table'}
  <form id="order-return-form" class="js-order-return-form" action="{$urls.pages.order_follow}" method="post">
    <table class="account-table">
      <thead>
        <tr>
          <th scope="col"><span class="visually-hidden">{l s='Select' d='Shop.Theme.Catalog'}</span></th>
          <th scope="col">{l s='Product' d='Shop.Theme.Catalog'}</th>
          <th scope="col">{l s='Quantity' d='Shop.Theme.Catalog'}</th>
          <th scope="col">{l s='Returned' d='Shop.Theme.Catalog'}</th>
          <th scope="col">{l s='Unit price' d='Shop.Theme.Catalog'}</th>
          <th scope="col">{l s='Total price' d='Shop.Theme.Catalog'}</th>
        </tr>
      </thead>
      <tbody>
        {foreach $order.products as $product}
          <tr>
            <td data-label="{l s='Select' d='Shop.Theme.Catalog'}">
              <input
                type="checkbox"
                id="cb_{$product.id_order_detail}"
                name="ids_order_detail[{$product.id_order_detail}]"
                value="{$product.id_order_detail}"
                {if $product.qty_returned >= $product.quantity}disabled{/if}
                aria-label="{$product.name}"
              >
            </td>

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

            <td data-label="{l s='Quantity' d='Shop.Theme.Catalog'}">
              <span class="order-return-qty">
                <span>{$product.quantity}</span>
                {if $product.quantity > $product.qty_returned}
                  <span class="select">
                    <select
                      class="input"
                      name="order_qte_input[{$product.id_order_detail}]"
                      aria-label="{l s='Select quantity to return' d='Shop.Theme.Catalog'}"
                    >
                      {section name=quantity start=1 loop=$product.quantity+1-$product.qty_returned}
                        <option value="{$smarty.section.quantity.index}">{$smarty.section.quantity.index}</option>
                      {/section}
                    </select>
                    {include file='_partials/svg-icon.tpl' icon='chevron-down' size=14}
                  </span>
                {/if}
              </span>
            </td>

            <td data-label="{l s='Returned' d='Shop.Theme.Catalog'}">{$product.qty_returned}</td>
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

    <div class="order-return-box">
      <h3 class="order-section-title">{l s='Merchandise return' d='Shop.Theme.Customeraccount'}</h3>

      <div class="form">
        <div class="field">
          <label class="field-label" for="return_notes">
            {l s='Return notes' d='Shop.Forms.Labels'}<span class="field-required" aria-hidden="true">*</span>
          </label>
          <textarea
            id="return_notes"
            class="input"
            name="returnText"
            rows="3"
            aria-describedby="order-merchandise-return-hint"
            required
          ></textarea>
          <p id="order-merchandise-return-hint" class="field-hint">
            {l s='If you wish to return one or more products, please mark the corresponding boxes and provide an explanation for the return. When complete, click the button below.' d='Shop.Theme.Customeraccount'}
          </p>
        </div>

        <div class="form-buttons">
          <input type="hidden" name="id_order" value="{$order.details.id}">
          <button class="btn btn-accent-solid" type="submit" name="submitReturnMerchandise" value="1">
            {l s='Request a return' d='Shop.Theme.Customeraccount'}
          </button>
        </div>
      </div>
    </div>
  </form>
{/block}
