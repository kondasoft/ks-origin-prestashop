{**
 * Check payment's instructions on the order confirmation (displayPaymentReturn): the amount, the
 * payee, and the address to send the check to, as labels and values, then the order reference to
 * write on it and a link to the contact page. Styled by checkout.css, like its information in the
 * Payment step.
 *}
<section class="payment-module-info">
  <p>{l s='Your check must include:' d='Modules.Checkpayment.Shop'}</p>
  <dl>
    <dt>{l s='Amount' d='Modules.Checkpayment.Shop'}</dt>
    <dd>{$total_to_pay}</dd>
    <dt>{l s='Payee' d='Modules.Checkpayment.Shop'}</dt>
    <dd>{if $checkName}{$checkName}{else}___________{/if}</dd>
    <dt>{l s='Send your check to this address' d='Modules.Checkpayment.Shop'}</dt>
    <dd>{if $checkAddress}{$checkAddress nofilter}{else}___________{/if}</dd>
  </dl>
  <p>
    {l s='Do not forget to insert your order reference %s.' sprintf=[$reference] d='Modules.Checkpayment.Shop'}
    {l s='An email has been sent to you with this information.' d='Modules.Checkpayment.Shop'}
  </p>
  <p><strong>{l s='Your order will be sent as soon as we receive your payment.' d='Modules.Checkpayment.Shop'}</strong></p>
  <p>
    {l s='For any questions or for further information, please contact our' d='Modules.Checkpayment.Shop'}
    <a href="{$link->getPageLink('contact', true)|escape:'html'}">{l s='customer service department.' d='Modules.Checkpayment.Shop'}</a>
  </p>
</section>
