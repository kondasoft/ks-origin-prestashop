{**
 * Bank wire's information below its payment option in the checkout's Payment step: how the
 * payment works, and how long the goods are reserved. When the merchant wrote more information
 * (Modules > Bank wire > Configure), a More information button opens it in a dialog
 * (<ks-dialog> in theme.js) with the account details (_partials/payment_infos.tpl, styled by
 * checkout.css).
 *}
<section class="payment-module-info">
  <p>
    {l s='Please transfer the invoice amount to our bank account. You will receive our order confirmation by email containing bank details and order number.' d='Modules.Wirepayment.Shop'}
    {if $bankwireReservationDays}
      {if $bankwireReservationDays > 1}
        {l s='Goods will be reserved %s days for you and we\'ll process the order immediately after receiving the payment.' sprintf=[$bankwireReservationDays] d='Modules.Wirepayment.Shop'}
      {else}
        {l s='Goods will be reserved %s day for you and we\'ll process the order immediately after receiving the payment.' sprintf=[$bankwireReservationDays] d='Modules.Wirepayment.Shop'}
      {/if}
    {/if}
  </p>

  {if $bankwireCustomText}
    <button class="payment-module-info-link" type="button" data-toggle="bankwire-modal">
      {l s='More information' d='Modules.Wirepayment.Shop'}
    </button>

    <ks-dialog>
      <dialog id="bankwire-modal" class="dialog" aria-labelledby="bankwire-modal-title">
        <div class="dialog-header">
          <h2 id="bankwire-modal-title" class="dialog-title">{l s='Bankwire' d='Modules.Wirepayment.Shop'}</h2>
          <button class="icon-button dialog-close" type="button" data-dialog-close aria-label="{l s='Close' d='Shop.Theme.Global'}">
            {include file='_partials/svg-icon.tpl' icon='close'}
          </button>
        </div>
        <div class="dialog-body payment-module-info">
          <p>{l s='Payment is made by transfer of the invoice amount to the following account:' d='Modules.Wirepayment.Shop'}</p>
          {include file='module:ps_wirepayment/views/templates/hook/_partials/payment_infos.tpl'}
          <div class="rte">{$bankwireCustomText nofilter}</div>
        </div>
      </dialog>
    </ks-dialog>
  {/if}
</section>
