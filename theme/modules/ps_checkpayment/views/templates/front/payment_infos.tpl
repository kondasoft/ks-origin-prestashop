{**
 * Check payment's information below its payment option in the checkout's Payment step: the
 * amount, the payee, and the address to send the check to (Modules > Check > Configure), as
 * labels and values (checkout.css).
 *}
<section class="payment-module-info">
  <p>{l s='Please send us your check following these rules:' d='Modules.Checkpayment.Shop'}</p>
  <dl>
    <dt>{l s='Amount' d='Modules.Checkpayment.Shop'}</dt>
    <dd>{$checkTotal} {$checkTaxLabel}</dd>
    <dt>{l s='Payee' d='Modules.Checkpayment.Shop'}</dt>
    <dd>{$checkOrder}</dd>
    <dt>{l s='Send your check to this address' d='Modules.Checkpayment.Shop'}</dt>
    <dd>{$checkAddress nofilter}</dd>
  </dl>
</section>
