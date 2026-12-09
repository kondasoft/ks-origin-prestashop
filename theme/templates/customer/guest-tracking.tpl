{**
 * Guest order tracking details: extends customer/order-detail.tpl without the account back link,
 * return form, or customer service messages, and offers to turn the guest account into a customer
 * account when none exists for the email.
 *}
{extends file='customer/order-detail.tpl'}

{block name='page_title'}{l s='Guest Tracking' d='Shop.Theme.Customeraccount'}{/block}

{block name='account_back_link'}{/block}

{block name='order_detail'}
  {include file='customer/_partials/order-detail-no-return.tpl'}
{/block}

{block name='order_messages'}{/block}

{if !$registered_customer_exists}
  {block name='page_content' append}
    <section class="order-section">
      {include file='customer/_partials/account-transformation-form.tpl' order_reference=$order.details.reference guest_email=$guest_email}
    </section>
  {/block}
{/if}
