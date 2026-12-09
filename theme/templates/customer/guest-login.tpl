{**
 * Guest order lookup: asks for an order reference and email address, posting to guest-tracking so
 * the shopper's email does not appear in the URL.
 *}
{extends file='customer/page.tpl'}

{block name='page_container_class'}container container-narrow page-main{/block}

{block name='page_title'}{l s='Guest Order Tracking' d='Shop.Theme.Customeraccount'}{/block}

{block name='page_description'}
  <p class="page-description">{l s='To track your order, please enter the following information:' d='Shop.Theme.Customeraccount'}</p>
{/block}

{block name='page_content'}
  <form id="guestOrderTrackingForm" class="form" action="{$urls.pages.guest_tracking}" method="post">
    <input type="hidden" name="controller" value="guest-tracking">

    <div class="field">
      <label class="field-label" for="guest-order-reference">
        {l s='Order Reference' d='Shop.Forms.Labels'}<span class="field-required" aria-hidden="true">*</span>
      </label>
      <input
        id="guest-order-reference"
        class="input"
        name="order_reference"
        type="text"
        value="{if isset($smarty.request.order_reference)}{$smarty.request.order_reference}{/if}"
        aria-describedby="guest-order-reference-hint"
        required
      >
      <p id="guest-order-reference-hint" class="field-hint">
        {l s='For example: QIIXJXNUI or QIIXJXNUI#1' d='Shop.Theme.Customeraccount'}
      </p>
    </div>

    <div class="field">
      <label class="field-label" for="guest-order-email">
        {l s='Email' d='Shop.Forms.Labels'}<span class="field-required" aria-hidden="true">*</span>
      </label>
      <input
        id="guest-order-email"
        class="input"
        name="email"
        type="email"
        value="{if isset($smarty.request.email)}{$smarty.request.email}{/if}"
        autocomplete="email"
        spellcheck="false"
        autocapitalize="off"
        required
      >
    </div>

    <div class="form-buttons">
      <button class="btn btn-accent-solid" type="submit">
        {l s='Send' d='Shop.Theme.Actions'}
      </button>
    </div>
  </form>
{/block}
