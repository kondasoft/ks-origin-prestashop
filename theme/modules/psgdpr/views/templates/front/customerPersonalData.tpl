{**
 * GDPR page in My account (psgdpr): downloading the shopper's data as CSV or PDF, and how to ask
 * for a correction or erasure. The download links keep the module's ids.
 *}
{extends file='customer/page.tpl'}

{block name='page_title'}{l s='GDPR - Personal data' mod='psgdpr'}{/block}

{block name='page_content'}
  <section class="account-module-section">
    <h2 class="h5">{l s='Access to my data' mod='psgdpr'}</h2>
    <p>{l s='At any time, you have the right to retrieve the data you have provided to our site. Click on "Get my data" to automatically download a copy of your personal data on a pdf or csv file.' mod='psgdpr'}</p>
    <div class="account-module-actions">
      <a id="exportDataToCsv" class="btn btn-text-outline" target="_blank" href="{$psgdpr_csv_controller}">{l s='GET MY DATA TO CSV' mod='psgdpr'}</a>
      <a id="exportDataToPdf" class="btn btn-text-outline" target="_blank" href="{$psgdpr_pdf_controller}">{l s='GET MY DATA TO PDF' mod='psgdpr'}</a>
    </div>
  </section>

  <section class="account-module-section">
    <h2 class="h5">{l s='Rectification & Erasure requests' mod='psgdpr'}</h2>
    <p>
      {l s='You have the right to modify all the personal information found in the "My Account" page. For any other request you might have regarding the rectification and/or erasure of your personal data, please contact us through our' mod='psgdpr'}
      <a href="{$psgdpr_contactUrl}">{l s='contact page' mod='psgdpr'}</a>.
      {l s='We will review your request and reply as soon as possible.' mod='psgdpr'}
    </p>
  </section>
{/block}
