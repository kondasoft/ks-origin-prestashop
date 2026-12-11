{**
 * Frame of a checkout step, which each step template extends and fills in the step_content block:
 * the step's number (a check mark once complete), its title, an Edit button, and its content,
 * shown only while the step is the current one.
 *
 * PrestaShop gives the step title, identifier, position, step_is_current, step_is_reachable, and
 * step_is_complete. The classes -current, -reachable, -complete, js-current-step, and step-title
 * are the ones PrestaShop's checkout and modules look for. <ks-checkout-steps> in
 * assets/js/checkout.js shows the Edit button of the reachable steps other than the current one,
 * and makes its step the current one.
 *}
{block name='step'}
  <section
    id="{$identifier}"
    class="{[
      'checkout-step' => true,
      '-current' => $step_is_current,
      '-reachable' => $step_is_reachable,
      '-complete' => $step_is_complete,
      'js-current-step' => $step_is_current
    ]|classnames}"
    aria-labelledby="{$identifier}-title"
  >
    <div class="checkout-step-header">
      <h2 id="{$identifier}-title" class="checkout-step-title step-title js-step-title" tabindex="-1">
        <span class="checkout-step-number" aria-hidden="true">
          <span class="checkout-step-position">{$position}</span>
          {include file='_partials/svg-icon.tpl' icon='check' size=16 stroke=2}
        </span>
        <span class="checkout-step-name">{$title}</span>
        {if $step_is_complete && !$step_is_current}
          <span class="visually-hidden">({l s='Completed' d='Shop.Theme.Checkout'})</span>
        {/if}
      </h2>

      {if $step_is_reachable}
        <button class="checkout-step-edit" type="button" data-checkout-step-edit hidden>
          {l s='Edit' d='Shop.Theme.Actions'}<span class="visually-hidden"> {$title}</span>
        </button>
      {/if}
    </div>

    {capture name='checkout_step_summary'}{block name='step_summary'}{/block}{/capture}
    {if $smarty.capture.checkout_step_summary|trim}
      <div class="checkout-step-summary">
        {$smarty.capture.checkout_step_summary nofilter}
      </div>
    {/if}

    <div class="checkout-step-content">
      {block name='step_content'}{/block}
    </div>
  </section>
{/block}
