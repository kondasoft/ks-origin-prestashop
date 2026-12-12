/*
  KS Origin My account script

  PrestaShop loads assets/js/account.js on the My account pages (config/theme.yml) and, through
  the ks_origin module, on module pages while a customer is signed in, such as ps_emailalerts's
  My alerts, after theme.js.

  - The scrolling account menu on phones and tablets.
  - <ks-mail-alerts>: My alerts' Remove buttons.
*/


/* Scroll only the menu, leaving the page's vertical position and keyboard focus alone. */
(() => {
  const nav = document.querySelector(".account-nav");
  if (!nav) return;

  const mobile = window.matchMedia("(max-width: 1199px)");
  const current = nav.querySelector('[aria-current="page"]');
  const rtl = getComputedStyle(nav).direction === "rtl";

  function updateEdges() {
    const width = nav.scrollWidth - nav.clientWidth;
    const left = rtl ? width + nav.scrollLeft : nav.scrollLeft;
    nav.classList.toggle("can-scroll-left", left > 1);
    nav.classList.toggle("can-scroll-right", left < width - 1);
  }

  function reveal(link) {
    if (!mobile.matches) return;
    if (link && nav.scrollWidth > nav.clientWidth) {
      const row = nav.getBoundingClientRect();
      const item = link.getBoundingClientRect();
      nav.scrollLeft += item.left - row.left + (item.width - row.width) / 2;
    }
    updateEdges();
  }

  function positionMenu() {
    reveal(nav.querySelector("a:focus-visible") || current);
  }

  nav.addEventListener("scroll", updateEdges, { passive: true });
  nav.addEventListener("focusin", (event) => {
    if (event.target.matches("a:focus-visible")) reveal(event.target);
  });
  window.addEventListener("resize", positionMenu);
  document.fonts.ready.then(positionMenu);
  positionMenu();
})();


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
