/*
  KS Origin checkout script

  PrestaShop loads assets/js/checkout.js on the checkout (config/theme.yml), after theme.js and
  cart.js, whose collapsible panels and cart contents the checkout uses (checkout/checkout.tpl).

  - The `prestashop` object's events, for payment modules.
  - <ks-checkout-steps>: moves between the checkout's steps.
  - <ks-checkout-payment>: the Payment step's options, terms, and Place order.
  - The order summary's toggle shows the total the summary shows.
*/


/*
  Payment modules written for PrestaShop's own checkout script (PrestaShop Checkout's) read the
  `prestashop` object (the shop, cart, and customer, printed on the checkout by
  _partials/javascript.tpl) and listen on it with prestashop.on(). The theme doesn't load
  core.js, which adds those methods, so they are added here: on, once, off, and emit. The
  checkout emits updatedDeliveryForm when a carrier change has updated the order summary, and
  updatedCart when the cart's contents render again (a promo code).
*/
const KsPrestashopEvents = {
  init() {
    const prestashop = window.prestashop;

    if (!prestashop || typeof prestashop.on === "function") return;

    const listeners = new Map();

    prestashop.on = (name, listener) => {
      if (!listeners.has(name)) listeners.set(name, []);
      listeners.get(name).push(listener);
      return prestashop;
    };
    prestashop.once = (name, listener) => {
      const wrapper = (...args) => {
        prestashop.off(name, wrapper);
        listener(...args);
      };

      return prestashop.on(name, wrapper);
    };
    prestashop.off = (name, listener) => {
      listeners.set(name, (listeners.get(name) || []).filter((other) => other !== listener));
      return prestashop;
    };
    prestashop.emit = (name, ...args) => {
      (listeners.get(name) || []).slice().forEach((listener) => {
        try {
          listener(...args);
        } catch (error) {
          console.error(error);
        }
      });
      return prestashop;
    };

    document.addEventListener("ks:checkout-delivery-updated", () => prestashop.emit("updatedDeliveryForm", {}));
    document.addEventListener("ks:cart-rendered", () => prestashop.emit("updatedCart", { reason: {}, resp: {} }));
  },
};

KsPrestashopEvents.init();


/*
  The checkout's steps (checkout/_partials/steps/), each a .checkout-step whose classes PrestaShop
  sets: -current (with js-current-step) for the one the shopper is on, -reachable for those
  they can open, -complete for those done, -unreachable for those they can't reach yet.

  The Edit button shows on the reachable steps other than the current one, and makes its step the
  current one: its content shows and focus moves to its title. When that step has a Continue
  button (button.continue), the shopper has to submit it again, so the steps after it become
  unreachable until then. document gets a ks:checkout-step-changed event with the step.

  A link with data-checkout-panel-show shows the panel of its step with that data-checkout-panel
  name and hides the others (the customer and sign-in forms of the Personal information step),
  then focuses the panel's first field. Without JavaScript, its URL loads the checkout with that
  panel shown.

  In the Addresses step, choosing an address that misses a field the country needs (listed in
  data-invalid-addresses) shows the error below its list, and Continue stays off while an error
  shows.

  In the Shipping step, a change in the carrier form (#js-delivery: the carrier, the comment,
  recycled packaging, gift wrapping) sends it to its data-url-update. PrestaShop saves it and
  returns the order summary (preview), which replaces #js-checkout-summary, so the shipping line
  and total follow the carrier. Changes go one after another; the summary fades meanwhile, and
  shows the cart's alert if the request fails. document then gets a ks:checkout-delivery-updated
  event with the form.
*/
class KsCheckoutSteps extends HTMLElement {
  connectedCallback() {
    this.controller = new AbortController();
    this.deliveryQueue = Promise.resolve();
    this.addEventListener("click", (event) => {
      const button = event.target.closest("[data-checkout-step-edit]");
      const targetButton = event.target.closest("[data-checkout-step-target]");
      const panelLink = event.target.closest("[data-checkout-panel-show]");

      if (button) this.open(button.closest(".checkout-step"));

      if (targetButton) {
        const target = document.getElementById(targetButton.dataset.checkoutStepTarget);

        if (target?.classList.contains("checkout-step")) this.open(target);
      }

      if (panelLink) {
        event.preventDefault();
        this.showPanel(panelLink);
      }
    }, { signal: this.controller.signal });
    this.addEventListener("change", (event) => {
      if (event.target.matches(".js-address-selector input[type='radio']")) {
        this.checkAddresses(event.target.closest(".checkout-addresses"), event.target);
      }

      const deliveryForm = event.target.closest("#js-delivery");

      if (deliveryForm) this.updateDelivery(deliveryForm);
    }, { signal: this.controller.signal });
    this.querySelectorAll(".checkout-addresses").forEach((addresses) => this.checkAddresses(addresses));
    this.update();
  }

  disconnectedCallback() {
    this.controller?.abort();
  }

  get steps() {
    return [...this.querySelectorAll(".checkout-step")];
  }

  update() {
    this.steps.forEach((step) => {
      const edit = step.querySelector("[data-checkout-step-edit]");
      const { classList } = step;

      if (edit) edit.hidden = !classList.contains("-reachable") || classList.contains("-unreachable") || classList.contains("-current");
    });
  }

  open(step) {
    if (!step || step.classList.contains("-current")) return;

    const steps = this.steps;

    steps.forEach((other) => other.classList.remove("-current", "js-current-step"));
    step.classList.add("-current", "js-current-step");

    if (step.querySelector("button.continue")) {
      steps.slice(steps.indexOf(step) + 1).forEach((next) => {
        next.classList.remove("-complete");
        next.classList.add("-unreachable");
      });
    }

    this.update();
    step.querySelector(".checkout-step-title")?.focus();
    document.dispatchEvent(new CustomEvent("ks:checkout-step-changed", { detail: { step } }));
  }

  // Shows the error of the list whose address the shopper chose (radio) when that address is
  // incomplete, and turns Continue off while any error shows.
  checkAddresses(addresses, radio = null) {
    if (radio) {
      const invalid = (addresses.dataset.invalidAddresses || "").split(",").filter(Boolean);
      const type = radio.name.replace("id_address_", "");
      const error = addresses.querySelector(`[data-address-error="${type}"]`);

      if (error) {
        error.hidden = !invalid.includes(radio.value);
        if (!error.hidden) error.textContent = error.dataset.defaultMessage;
      }
    }

    const button = addresses.querySelector("[data-checkout-addresses-continue]");

    if (button) button.disabled = Boolean(addresses.querySelector("[data-address-error]:not([hidden])"));
  }

  updateDelivery(form) {
    const body = new FormData(form);
    const summary = document.querySelector(".checkout-summary-contents");

    this.deliveryQueue = this.deliveryQueue.then(async () => {
      summary?.setAttribute("aria-busy", "true");

      try {
        const response = await fetch(form.dataset.urlUpdate, {
          method: "POST",
          body,
          headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
        });
        const data = await response.json();
        const current = document.getElementById("js-checkout-summary");
        const template = document.createElement("template");

        template.innerHTML = data.preview;

        const next = template.content.querySelector("#js-checkout-summary");

        if (!current || !next) throw new Error("No order summary");

        // A panel the shopper opened (the promo code's) stays open.
        if (current.querySelector(".js-cart-voucher details[open]")) {
          next.querySelector(".js-cart-voucher details")?.setAttribute("open", "");
        }

        current.replaceWith(next);
        KsCheckoutSummary.syncTotal();
        document.dispatchEvent(new CustomEvent("ks:checkout-delivery-updated", { detail: { form } }));
      } catch {
        summary?.showAlert?.(summary.dataset.errorText);
      } finally {
        summary?.removeAttribute("aria-busy");
      }
    });

    return this.deliveryQueue;
  }

  showPanel(link) {
    const step = link.closest(".checkout-step");
    const name = link.dataset.checkoutPanelShow;
    let shown = null;

    step.querySelectorAll("[data-checkout-panel]").forEach((panel) => {
      panel.hidden = panel.dataset.checkoutPanel !== name;
      if (!panel.hidden) shown = panel;
    });

    shown?.querySelector("input:not([type='hidden']), select, textarea")?.focus();
  }
}

customElements.define("ks-checkout-steps", KsCheckoutSteps);


/*
  The Payment step (checkout/_partials/steps/payment.tpl). Place order is on once a payment option
  (input[name=payment-option]) is chosen and every condition (#conditions-to-approve) is ticked.
  An option with the binary class brings its own pay button (.js-payment-<module>, from
  displayPaymentByBinaries), which shows in place of Place order while that option is chosen, and
  is on under the same rule.

  Place order asks PrestaShop whether the cart can still be ordered (data-orderable-url: stock,
  minimum quantities, countries). If not, it goes back to the cart; if so, it submits the chosen
  option's form (#pay-with-<option>-form form), which takes the shopper to the payment module.
  Clicked too early, it shows the browser's message on the option or the terms.

  The terms link (.js-terms a) opens the terms page in a dialog, loading its content with
  content_only=1; if that fails, the page opens in a new tab. When the cart changes while this is
  the current step (a promo code in the summary: ks:cart-rendered), the checkout loads again with
  updatedTransaction=1, as PrestaShop's own script does, so the payment modules get the new total
  and the step says it was updated.
*/
class KsCheckoutPayment extends HTMLElement {
  connectedCallback() {
    this.controller = new AbortController();
    const { signal } = this.controller;

    this.button = this.querySelector("[data-checkout-place-order]");
    this.confirmation = this.querySelector("#payment-confirmation");
    this.conditionsAlert = this.querySelector(".js-alert-payment-conditions");
    this.addEventListener("change", (event) => {
      if (event.target.matches("input[name='payment-option'], #conditions-to-approve input")) this.update();
    }, { signal });
    this.addEventListener("click", (event) => {
      const termsLink = event.target.closest(".js-terms a[href]");

      if (termsLink) {
        event.preventDefault();
        this.openTerms(termsLink);
      }

      // Only the button in #payment-confirmation: a payment module may copy it into its own
      // form (PrestaShop Checkout's card payment does) and handle the copy's clicks itself.
      if (event.target.closest("#payment-confirmation [data-checkout-place-order]")) this.confirm();
    }, { signal });
    document.addEventListener("ks:cart-rendered", () => {
      if (this.closest(".checkout-step")?.classList.contains("-current")) this.reloadForNewTotal();
    }, { signal });
    this.update();
  }

  disconnectedCallback() {
    this.controller?.abort();
  }

  get selectedOption() {
    return this.querySelector("input[name='payment-option']:checked");
  }

  get conditions() {
    return [...this.querySelectorAll("#conditions-to-approve input[type='checkbox']")];
  }

  get isReady() {
    return Boolean(this.selectedOption) && this.conditions.every((input) => input.checked);
  }

  update() {
    const option = this.selectedOption;
    const ready = this.isReady;
    const binary = option?.classList.contains("binary") ? this.querySelector(`.js-payment-${option.dataset.moduleName}`) : null;

    this.querySelectorAll(".payment-binary, .js-payment-binary").forEach((element) => { element.hidden = true; });

    if (binary) {
      binary.hidden = false;
      binary.classList.toggle("disabled", !ready);
      binary.querySelectorAll("button, input").forEach((control) => { control.disabled = !ready; });
    }

    if (this.confirmation) this.confirmation.hidden = Boolean(binary);
    if (this.button) this.button.disabled = !ready;
    if (this.conditionsAlert) this.conditionsAlert.hidden = ready;
  }

  async confirm() {
    const option = this.selectedOption;

    if (!this.isReady) {
      (option ? this.conditions.find((input) => !input.checked) : this.querySelector("input[name='payment-option']"))?.reportValidity();
      return;
    }

    const form = this.querySelector(`#pay-with-${CSS.escape(option.id)}-form form`);

    if (!form) return;

    this.button.disabled = true;
    this.button.setAttribute("aria-busy", "true");

    try {
      const response = await fetch(this.dataset.orderableUrl, {
        method: "POST",
        headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
      });
      const data = await response.json();

      if (data.errors && data.cartUrl) {
        window.location.href = data.cartUrl;
        return;
      }
    } catch {
      // PrestaShop checks the cart again when the order is placed.
    }

    this.button.removeAttribute("aria-busy");

    if (!form.checkValidity()) {
      this.button.disabled = false;
      form.reportValidity();
      return;
    }

    if (form.requestSubmit) {
      form.requestSubmit();
    } else {
      form.submit();
    }
  }

  async openTerms(link) {
    const dialog = this.querySelector("#checkout-terms-dialog")?.closest("ks-dialog");
    const url = new URL(link.href, window.location.href);

    url.searchParams.set("content_only", "1");

    try {
      const response = await fetch(url);
      const page = new DOMParser().parseFromString(await response.text(), "text/html");
      const content = page.querySelector(".page-content");

      if (!dialog || !response.ok || !content) throw new Error("No terms");

      dialog.querySelector("[data-checkout-terms-title]").textContent = (page.querySelector(".page-title")?.textContent || link.textContent).trim();
      dialog.querySelector("[data-checkout-terms-body]").innerHTML = content.innerHTML;
      dialog.open(link);
    } catch {
      window.open(link.href, "_blank", "noopener");
    }
  }

  reloadForNewTotal() {
    const url = new URL(window.location.href);

    url.hash = "";
    if (url.searchParams.has("updatedTransaction")) {
      window.location.reload();
      return;
    }

    url.searchParams.set("updatedTransaction", "1");
    window.location.href = url.toString();
  }
}

customElements.define("ks-checkout-payment", KsCheckoutPayment);


/*
  The order summary's toggle (below 1200px) shows the summary's total (data-cart-summary-total in
  checkout/_partials/cart-summary-totals.tpl). syncTotal() copies it after the cart's contents
  render again (ks:cart-rendered) and after a new carrier's summary replaces the old one.
*/
const KsCheckoutSummary = {
  syncTotal() {
    const total = document.querySelector("#js-checkout-summary [data-cart-summary-total]");
    const toggleTotal = document.querySelector("[data-checkout-summary-total]");

    if (total && toggleTotal) toggleTotal.textContent = total.textContent.trim();
  },
};

document.addEventListener("ks:cart-rendered", () => KsCheckoutSummary.syncTotal());
