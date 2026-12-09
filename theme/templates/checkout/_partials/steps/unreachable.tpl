{**
 * A checkout step the shopper can't reach yet (one before it is not complete): its number and
 * title, muted, without content.
 *}
{block name='step'}
  <section id="{$identifier}" class="checkout-step -unreachable" aria-labelledby="{$identifier}-title">
    <div class="checkout-step-header">
      <h2 id="{$identifier}-title" class="checkout-step-title step-title js-step-title">
        <span class="checkout-step-number" aria-hidden="true">
          <span class="checkout-step-position">{$position}</span>
        </span>
        <span class="checkout-step-name">{$title}</span>
      </h2>
    </div>
  </section>
{/block}
