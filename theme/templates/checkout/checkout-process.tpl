{**
 * The checkout's steps, in order. PrestaShop's checkout process renders it ({render} in
 * checkout/checkout.tpl), and each step renders its own template in checkout/_partials/steps/,
 * or unreachable.tpl while the shopper can't reach it yet.
 *}
{foreach from=$steps item='step' key='index'}
  {render identifier=$step.identifier position=($index + 1) ui=$step.ui}
{/foreach}
