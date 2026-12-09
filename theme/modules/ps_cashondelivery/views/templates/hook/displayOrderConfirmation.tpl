{**
 * Cash on delivery's message on the order confirmation (displayOrderConfirmation): the payment
 * method chosen, and a link to the contact page. The page's heading already says the order is
 * complete. Styled by checkout.css, like the other payment modules' instructions.
 *}
<section class="payment-module-info">
  <p>
    {l s='You have chosen the cash on delivery method.' d='Modules.Cashondelivery.Shop'}
    {l s='Your order will be sent very soon.' d='Modules.Cashondelivery.Shop'}
  </p>
  <p>
    {l s='For any questions or for further information, please contact our' d='Modules.Cashondelivery.Shop'}
    <a href="{$contact_url}" rel="nofollow">{l s='customer support' d='Modules.Cashondelivery.Shop'}</a>.
  </p>
</section>
