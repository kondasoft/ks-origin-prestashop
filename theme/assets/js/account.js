/*
  KS Origin My account script

  PrestaShop loads assets/js/account.js on the My account pages (config/theme.yml) and, through
  the ks_origin module, on module pages while a customer is signed in, such as ps_emailalerts's
  My alerts, after theme.js.

  - <ks-mail-alerts>: My alerts' Remove buttons.
*/


/*
  My alerts (ps_emailalerts's page in My account, theme/modules/ps_emailalerts/views/templates/
  front/mailalerts-account.tpl). A Remove button (.js-remove-email-alert) posts its product and
  combination to the module's remove action (data-url), which answers "0" once the alert is
  gone; the alert then leaves the list, and the empty message shows when none are left.
*/
class KsMailAlerts extends HTMLElement {
  connectedCallback() {
    this.controller = new AbortController();
    this.addEventListener("click", (event) => {
      const button = event.target.closest(".js-remove-email-alert");

      if (button) this.removeAlert(button);
    }, { signal: this.controller.signal });
  }

  disconnectedCallback() {
    this.controller?.abort();
  }

  async removeAlert(button) {
    const body = new FormData();

    body.set("id_product", button.dataset.idProduct);
    body.set("id_product_attribute", button.dataset.idProductAttribute);
    button.disabled = true;

    try {
      const response = await fetch(button.dataset.url, {
        method: "POST",
        body,
        headers: { "X-Requested-With": "XMLHttpRequest" },
      });

      if ((await response.text()).trim() !== "0") throw new Error("Alert not removed");

      button.closest(".mail-alert")?.remove();

      if (!this.querySelector(".mail-alert")) {
        this.querySelector(".mail-alerts")?.remove();
        this.querySelector("[data-mail-alerts-empty]")?.removeAttribute("hidden");
      }
    } catch {
      button.disabled = false;
    }
  }
}

customElements.define("ks-mail-alerts", KsMailAlerts);
