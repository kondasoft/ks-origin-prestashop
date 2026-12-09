{**
 * Single merchandise return details in My account: shows the return reference, items to return,
 * current status, and shipping reminder when approved (state 2).
 *}
{extends file='customer/page.tpl'}

{block name='page_title'}{l s='Return details' d='Shop.Theme.Customeraccount'}{/block}

{block name='page_content'}
  {block name='order_return_infos'}
    <section id="order-return-infos" class="order-section">
      <div class="order-meta">
        <p>
          <strong>
            {l
              s='%number% on %date%'
              d='Shop.Theme.Customeraccount'
              sprintf=['%number%' => $return.return_number, '%date%' => $return.return_date]
            }
          </strong>
        </p>
        <p>{l s='We have logged your return request.' d='Shop.Theme.Customeraccount'}</p>
        <p>
          {l
            s='The current status of your merchandise return is: [1] %status% [/1]'
            d='Shop.Theme.Customeraccount'
            sprintf=['[1]' => '<strong>', '[/1]' => '</strong>', '%status%' => $return.state_name]
          }
        </p>
        <p class="account-table-muted">
          {l
            s='Your package must be returned to us within %number% days of receiving your order.'
            d='Shop.Theme.Customeraccount'
            sprintf=['%number%' => $configuration.number_of_days_for_return]
          }
        </p>
      </div>
    </section>

    <section class="order-section">
      <h2 class="order-section-title">{l s='List of items to be returned:' d='Shop.Theme.Customeraccount'}</h2>

      <table class="account-table">
        <thead>
          <tr>
            <th scope="col">{l s='Product' d='Shop.Theme.Catalog'}</th>
            <th scope="col">{l s='Quantity' d='Shop.Theme.Checkout'}</th>
          </tr>
        </thead>
        <tbody>
          {foreach $products as $product}
            <tr>
              <td data-label="{l s='Product' d='Shop.Theme.Catalog'}">
                <div class="order-product-info">
                  <strong>{$product.product_name}</strong>
                  {if $product.product_reference}
                    <span class="account-table-muted">
                      {l s='Reference: %reference%' sprintf=['%reference%' => $product.product_reference] d='Shop.Theme.Catalog'}
                    </span>
                  {/if}
                </div>
              </td>
              <td data-label="{l s='Quantity' d='Shop.Theme.Checkout'}">{$product.product_quantity}</td>
            </tr>
          {/foreach}
        </tbody>
      </table>
    </section>
  {/block}

  {if $return.state == 2}
    <section class="order-section rte">
      <h2 class="order-section-title">{l s='Reminder' d='Shop.Theme.Customeraccount'}</h2>

      <div class="alert alert-with-icon alert-info" role="status">
        <p>{l s='All merchandise must be returned in its original packaging and in its original state.' d='Shop.Theme.Customeraccount'}</p>
      </div>

      <p>
        {l
          s='Please print out the [1]returns form[/1] and include it with your package.'
          d='Shop.Theme.Customeraccount'
          sprintf=['[1]' => '<a href="'|cat:$return.print_url|cat:'">', '[/1]' => '</a>']
        }
        {l
          s='Please check the [1]returns form[/1] for the correct address.'
          d='Shop.Theme.Customeraccount'
          sprintf=['[1]' => '<a href="'|cat:$return.print_url|cat:'">', '[/1]' => '</a>']
        }
      </p>

      <p>
        {l s='When we receive your package, we will notify you by email. We will then begin processing order reimbursement.' d='Shop.Theme.Customeraccount'}
        <a href="{$urls.pages.contact}">{l s='Please let us know if you have any questions.' d='Shop.Theme.Customeraccount'}</a>
        {l s='If the conditions of return listed above are not respected, we reserve the right to refuse your package and/or reimbursement.' d='Shop.Theme.Customeraccount'}
      </p>
    </section>
  {/if}
{/block}
