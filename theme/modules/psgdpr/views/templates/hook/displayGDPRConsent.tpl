{**
 * GDPR consent checkbox (psgdpr module override), which psgdpr adds to the forms it's turned on
 * for (displayGDPRConsent: the contact form, the newsletter, and other modules' forms). The
 * checkbox uses the theme's form field markup (_partials/form-fields.tpl) and is required, with an
 * asterisk, so the form can't be sent without consent.
 *
 * The module's own script needs jQuery, which the storefront doesn't load. The script below does
 * the same without it: when the form is sent, it logs the consent with psgdpr's AddLog action,
 * for the customer or guest, as the module does.
 *}
{$psgdpr_id = $psgdpr_id_module|escape:'htmlall':'UTF-8'}

{block name='gdpr_checkbox'}
  <div
    class="field field-checkbox gdpr_consent gdpr_module_{$psgdpr_id}"
    data-log-url="{$psgdpr_front_controller|escape:'htmlall':'UTF-8'}"
    data-id-module="{$psgdpr_id}"
    data-id-customer="{$psgdpr_id_customer|escape:'htmlall':'UTF-8'}"
    data-customer-token="{$psgdpr_customer_token|escape:'htmlall':'UTF-8'}"
    data-id-guest="{$psgdpr_id_guest|escape:'htmlall':'UTF-8'}"
    data-guest-token="{$psgdpr_guest_token|escape:'htmlall':'UTF-8'}"
  >
    <label class="field-choice" for="psgdpr_consent_checkbox_{$psgdpr_id}">
      <input
        id="psgdpr_consent_checkbox_{$psgdpr_id}"
        class="psgdpr_consent_checkboxes_{$psgdpr_id}"
        type="checkbox"
        name="psgdpr_consent_checkbox"
        value="1"
        required
      >
      <span class="field-choice-label psgdpr_consent_message">{$psgdpr_consent_message nofilter}<span class="field-required" aria-hidden="true">*</span></span>
    </label>
  </div>
{/block}
<script>
  (() => {
    const consent = document.currentScript.previousElementSibling;
    const form = consent?.closest("form");

    if (!consent?.dataset.logUrl || !form) return;

    form.addEventListener("submit", () => {
      const { logUrl, idModule, idCustomer, customerToken, idGuest, guestToken } = consent.dataset;
      const body = new URLSearchParams({
        ajax: "1",
        action: "AddLog",
        id_module: idModule,
        id_customer: idCustomer,
        customer_token: customerToken,
        id_guest: idGuest,
        guest_token: guestToken,
      });

      fetch(logUrl, { method: "POST", body, keepalive: true }).catch(() => {});
    });
  })();
</script>
