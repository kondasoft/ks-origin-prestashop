{**
 * Shipping step: the carriers for the delivery address, then the order comment, recycled
 * packaging and gift wrapping when the shop offers them (Shop Parameters > Order settings), and
 * Continue (confirmDeliveryOption).
 *
 * Each carrier is a card with its logo, name, delivery time, and price. A carrier module's extra
 * content (such as a pickup point picker) shows below the chosen carrier only, and the gift
 * message only while gift wrapping is ticked (checkout.css).
 *
 * When a choice changes, <ks-checkout-steps> in assets/js/checkout.js sends the form to
 * data-url-update (index.php?controller=order&ajax=1&action=selectDeliveryOption): PrestaShop saves
 * it and returns the order summary, with the new shipping and total, which replaces
 * #js-checkout-summary. #js-delivery and the js- classes are the ones carrier modules look for.
 *
 * Hooks for modules: displayBeforeCarrier and displayAfterCarrier, around the carriers.
 *}
{extends file='checkout/_partials/steps/checkout-step.tpl'}

{block name='step_summary'}
  {$chosen_carrier = $delivery_options[$delivery_option]|default:null}
  {if $chosen_carrier}
    <p class="checkout-step-summary-line">
      <span class="checkout-step-summary-strong">{$chosen_carrier.name}</span>
      {if $chosen_carrier.price}
        <span class="checkout-step-summary-sep" aria-hidden="true">&middot;</span>
        <span>{$chosen_carrier.price}</span>
      {/if}
    </p>
    {if $chosen_carrier.delay}
      <p class="checkout-step-summary-note">{$chosen_carrier.delay}</p>
    {/if}
    {if $recyclable || $gift.isGift}
      <p class="checkout-step-summary-note">
        {if $recyclable}{l s='Recycled packaging' d='Shop.Theme.Checkout'}{/if}
        {if $recyclable && $gift.isGift} &middot; {/if}
        {if $gift.isGift}{l s='Gift wrapping' d='Shop.Theme.Checkout'}{/if}
      </p>
    {/if}
  {/if}
{/block}

{block name='step_content'}
  {if $hookDisplayBeforeCarrier|trim}
    <div id="delivery-options-hook" class="checkout-carriers-hook">
      {$hookDisplayBeforeCarrier nofilter}
    </div>
  {/if}

  {if $delivery_options|count}
    <form
      id="js-delivery"
      class="checkout-delivery"
      method="post"
      action="{url entity='order'}"
      data-url-update="{url entity='order' params=['ajax' => 1, 'action' => 'selectDeliveryOption']}"
    >
      {block name='delivery_options'}
        <div class="checkout-carriers" role="radiogroup" aria-label="{l s='Shipping Method' d='Shop.Theme.Checkout'}">
          {foreach $delivery_options as $carrier_id => $carrier}
            <div class="checkout-carrier js-delivery-option">
              <label class="checkout-carrier-choice" for="delivery_option_{$carrier.id}">
                <input
                  id="delivery_option_{$carrier.id}"
                  type="radio"
                  name="delivery_option[{$id_address}]"
                  value="{$carrier_id}"
                  {if $delivery_option == $carrier_id}checked{/if}
                >
                {if $carrier.logo}
                  <img class="checkout-carrier-logo" src="{$carrier.logo}" alt="" loading="lazy">
                {/if}
                <span class="checkout-carrier-details">
                  <span class="checkout-carrier-name">{$carrier.name}</span>
                  {if $carrier.delay}
                    <span class="checkout-carrier-delay">{$carrier.delay}</span>
                  {/if}
                </span>
                <span class="checkout-carrier-price">{$carrier.price}</span>
              </label>

              {capture name='carrier_extra_content'}{$carrier.extraContent nofilter}{/capture}
              {if $smarty.capture.carrier_extra_content|trim}
                <div class="checkout-carrier-extra js-carrier-extra">
                  {$smarty.capture.carrier_extra_content nofilter}
                </div>
              {/if}
            </div>
          {/foreach}
        </div>
      {/block}

      <div class="checkout-order-options">
        <div class="field">
          <label class="field-label" for="delivery_message">{l s='Write a comment about this order' d='Shop.Theme.Checkout'}</label>
          <textarea
            id="delivery_message"
            class="input"
            name="delivery_message"
            rows="3"
            placeholder="{l s='Write your comment...' d='Shop.Theme.Checkout'}"
          >{$delivery_message}</textarea>
        </div>

        {if $recyclablePackAllowed}
          <div class="field field-checkbox">
            <label class="field-choice" for="input_recyclable">
              <input id="input_recyclable" type="checkbox" name="recyclable" value="1"{if $recyclable} checked{/if}>
              <span class="field-choice-label">{l s='I would like to receive my order in recycled packaging.' d='Shop.Theme.Checkout'}</span>
            </label>
          </div>
        {/if}

        {if $gift.allowed}
          <div class="checkout-gift">
            <div class="field field-checkbox">
              <label class="field-choice" for="input_gift">
                <input id="input_gift" class="js-gift-checkbox" type="checkbox" name="gift" value="1"{if $gift.isGift} checked{/if}>
                <span class="field-choice-label">{$gift.label}</span>
              </label>
            </div>

            <div id="gift" class="field checkout-gift-message">
              <label class="field-label" for="gift_message">{l s='If you\'d like, you can add a note to the gift:' d='Shop.Theme.Checkout'}</label>
              <textarea id="gift_message" class="input" name="gift_message" rows="3">{$gift.message}</textarea>
            </div>
          </div>
        {/if}
      </div>

      <div class="form-buttons">
        <button class="btn btn-accent-solid continue" type="submit" name="confirmDeliveryOption" value="1">
          {l s='Continue' d='Shop.Theme.Actions'}
        </button>
      </div>
    </form>
  {else}
    <p class="alert alert-with-icon alert-error">{l s='Unfortunately, there are no carriers available for your delivery address.' d='Shop.Theme.Checkout'}</p>
  {/if}

  {if $hookDisplayAfterCarrier|trim}
    <div id="hook-display-after-carrier" class="checkout-carriers-hook">
      {$hookDisplayAfterCarrier nofilter}
    </div>
  {/if}

  <div id="extra_carrier"></div>
{/block}
