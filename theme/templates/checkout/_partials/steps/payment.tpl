{**
 * Payment step: the payment options, the conditions to approve (the terms), and Place order.
 *
 * Each payment module gives options (paymentOptions hook): a name (call_to_action_text), a logo,
 * additional information, and a form, its own or one PrestaShop builds from its action and
 * inputs. An option is a card; its information and form show below it while it is chosen
 * (checkout.css). A "binary" option has its own pay button (displayPaymentByBinaries), which
 * replaces Place order while it is chosen.
 *
 * <ks-checkout-payment> in assets/js/checkout.js turns Place order on once an option is chosen and
 * every condition is ticked, and on click asks PrestaShop whether the cart can still be ordered
 * (checkCartStillOrderable): if not, it goes back to the cart; if so, it submits the chosen
 * option's form. The terms link opens the terms page in a dialog. The ids and classes
 * (.payment-options, #payment-confirmation and its submit button, #conditions-to-approve,
 * pay-with-…-form, …-container) are the ones payment modules look for.
 *
 * Hooks for modules: displayPaymentTop, displayCheckoutBeforeConfirmation, and
 * displayPaymentByBinaries.
 *}
{extends file='checkout/_partials/steps/checkout-step.tpl'}

{block name='step_content'}
  <ks-checkout-payment
    class="checkout-payment"
    data-orderable-url="{url entity='order' params=['ajax' => 1, 'action' => 'checkCartStillOrderable']}"
  >
    {hook h='displayPaymentTop'}

    {* Tells PrestaShop's checkout scripts to load the step again when the cart changes here *}
    <div class="js-cart-payment-step-refresh" hidden></div>

    {if !empty($display_transaction_updated_info)}
      <p class="alert alert-with-icon alert-info checkout-payment-alert">{l s='Transaction amount has been correctly updated' d='Shop.Theme.Checkout'}</p>
    {/if}

    {if $is_free}
      <p class="checkout-payment-free">{l s='No payment needed for this order' d='Shop.Theme.Checkout'}</p>
    {/if}

    <div class="checkout-payment-options payment-options" role="radiogroup" aria-label="{l s='Payment' d='Shop.Theme.Checkout'}"{if $is_free} hidden{/if}>
      {foreach $payment_options as $module_options}
        {foreach $module_options as $option}
          <div id="{$option.id}-container" class="checkout-payment-option">
            <label class="checkout-payment-choice" for="{$option.id}">
              <input
                id="{$option.id}"
                class="{if $option.binary}binary{/if}"
                type="radio"
                name="payment-option"
                data-module-name="{$option.module_name}"
                required
                {if $selected_payment_option == $option.id || $is_free || ($payment_options|count === 1 && $module_options|count === 1)}checked{/if}
              >
              <span class="checkout-payment-name">{$option.call_to_action_text}</span>
              {if $option.logo}
                <img class="checkout-payment-logo" src="{$option.logo}" alt="" loading="lazy">
              {/if}
            </label>

            {if $option.additionalInformation}
              <div id="{$option.id}-additional-information" class="checkout-payment-info js-additional-information">
                {$option.additionalInformation nofilter}
              </div>
            {/if}

            <div id="pay-with-{$option.id}-form" class="checkout-payment-form js-payment-option-form{if !$option.form} checkout-payment-form-built{/if}">
              {if $option.form}
                {$option.form nofilter}
              {else}
                <form id="payment-form" method="post" action="{$option.action nofilter}">
                  {foreach $option.inputs as $input}
                    <input type="{$input.type}" name="{$input.name}" value="{$input.value}">
                  {/foreach}
                  <button id="pay-with-{$option.id}" type="submit" hidden></button>
                </form>
              {/if}
            </div>
          </div>
        {/foreach}
      {foreachelse}
        <p class="alert alert-with-icon alert-error">{l s='Unfortunately, there are no payment method available.' d='Shop.Theme.Checkout'}</p>
      {/foreach}
    </div>

    {if $conditions_to_approve|count}
      <form id="conditions-to-approve" class="checkout-conditions js-conditions-to-approve" method="get">
        {foreach $conditions_to_approve as $condition_name => $condition}
          <div class="field field-checkbox">
            <label class="field-choice" for="conditions_to_approve[{$condition_name}]">
              <input
                id="conditions_to_approve[{$condition_name}]"
                type="checkbox"
                name="conditions_to_approve[{$condition_name}]"
                value="1"
                required
              >
              <span class="field-choice-label js-terms">{$condition nofilter}<span class="field-required" aria-hidden="true">*</span></span>
            </label>
          </div>
        {/foreach}
      </form>
    {/if}

    {hook h='displayCheckoutBeforeConfirmation'}

    {if !empty($show_final_summary)}
      {include file='checkout/_partials/order-final-summary.tpl'}

      <div class="alert alert-with-icon alert-error checkout-final-summary-alert js-alert-payment-conditions" role="alert" hidden>
        {if isset($tos_cms) && $tos_cms && $conditions_to_approve|count == 1}
          {l
            s='Please make sure you\'ve chosen a [1]payment method[/1] and accepted the [2]terms and conditions[/2].'
            sprintf=[
              '[1]' => '<a href="#checkout-payment-step">',
              '[/1]' => '</a>',
              '[2]' => '<a href="#conditions-to-approve">',
              '[/2]' => '</a>'
            ]
            d='Shop.Theme.Checkout'
          }
        {elseif !empty($conditions_to_approve)}
          {l
            s='Please make sure you\'ve chosen a [1]payment method[/1] and accepted the required condition(s).'
            sprintf=[
              '[1]' => '<a href="#checkout-payment-step">',
              '[/1]' => '</a>'
            ]
            d='Shop.Theme.Checkout'
          }
        {else}
          {l
            s='Please make sure you\'ve chosen a [1]payment method[/1].'
            sprintf=[
              '[1]' => '<a href="#checkout-payment-step">',
              '[/1]' => '</a>'
            ]
            d='Shop.Theme.Checkout'
          }
        {/if}
      </div>
    {/if}

    <div id="payment-confirmation" class="form-buttons checkout-payment-confirmation js-payment-confirmation">
      {* type="submit" for the modules that look for it; it is in no form, so it submits nothing *}
      <button class="btn btn-accent-solid btn-lg" type="submit" disabled data-checkout-place-order>
        {include file='_partials/svg-icon.tpl' icon='lock' size=18}
        {l s='Place order' d='Shop.Theme.Checkout'}
      </button>
    </div>

    {hook h='displayPaymentByBinaries'}

    <ks-dialog>
      <dialog id="checkout-terms-dialog" class="dialog checkout-terms-dialog" aria-labelledby="checkout-terms-dialog-title">
        <div class="dialog-header">
          <h2 id="checkout-terms-dialog-title" class="dialog-title" data-checkout-terms-title></h2>
          <button class="icon-button dialog-close" type="button" data-dialog-close aria-label="{l s='Close' d='Shop.Theme.Global'}">
            {include file='_partials/svg-icon.tpl' icon='close'}
          </button>
        </div>
        <div class="dialog-body rte" data-checkout-terms-body></div>
      </dialog>
    </ks-dialog>
  </ks-checkout-payment>
{/block}
