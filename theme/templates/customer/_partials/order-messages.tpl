{**
 * Customer service messages and "Add a message" form on the order details page
 * (customer/order-detail.tpl).
 *}
{block name='order_messages_table'}
  {if $order.messages}
    <section class="order-section">
      <h2 class="order-section-title">{l s='Customer service messages' d='Shop.Theme.Customeraccount'}</h2>

      <div class="order-messages-list">
        {foreach $order.messages as $message}
          <article class="order-message">
            <div class="order-message-header">
              <strong>{$message.name}</strong>
              <span class="order-message-date">{$message.message_date}</span>
            </div>
            <div class="order-message-body">
              {$message.message nofilter}
            </div>
          </article>
        {/foreach}
      </div>
    </section>
  {/if}
{/block}

{block name='order_message_form'}
  <section class="order-section">
    <h2 class="order-section-title">{l s='Add a message' d='Shop.Theme.Customeraccount'}</h2>
    <p>{l s='If you would like to add a comment about your order, please write it in the field below.' d='Shop.Theme.Customeraccount'}</p>

    <form class="form" action="{$urls.pages.order_detail}" method="post">
      <div class="field">
        <label class="field-label" for="product_select_message">{l s='Product' d='Shop.Forms.Labels'}</label>
        <div class="select">
          <select id="product_select_message" class="input" name="id_product">
            <option value="0">{l s='-- choose a product --' d='Shop.Forms.Labels'}</option>
            {foreach $order.products as $product}
              <option value="{$product.id_product}">{$product.name}</option>
            {/foreach}
          </select>
          {include file='_partials/svg-icon.tpl' icon='chevron-down' size=18}
        </div>
      </div>

      <div class="field">
        <label class="field-label" for="message_text">
          {l s='Message' d='Shop.Forms.Labels'}<span class="field-required" aria-hidden="true">*</span>
        </label>
        <textarea id="message_text" class="input" name="msgText" rows="4" required></textarea>
      </div>

      <div class="form-buttons">
        <input type="hidden" name="id_order" value="{$order.details.id}">
        <button class="btn btn-accent-solid" type="submit" name="submitMessage" value="1">
          {l s='Send your message' d='Shop.Theme.Actions'}
        </button>
      </div>
    </form>
  </section>
{/block}
