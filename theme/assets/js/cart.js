/*
  KS Origin cart script

  PrestaShop loads assets/js/cart.js on every page (config/theme.yml), after theme.js, whose
  dialogs and quantity inputs it uses. It holds what changes the cart from any page:

  - KsCart: adds, changes, and removes products through the cart's AJAX endpoint, keeps the
    header's cart count in step, and sends ks:cart-updated, for the parts that show the cart.
  - Add to cart for the forms marked data-cart-add, which opens the cart drawer.
  - <ks-buy-now>: Buy it now, which adds the product and goes to checkout.
  - <ks-cart-contents>: the cart's products and totals, in the cart drawer, on the cart page, and
    in the checkout's order summary.
*/


/*
  Changing the cart without leaving the page, through the cart's AJAX endpoint (the cart page's
  URL with ajax=1 and action=update), as PrestaShop's core.js does:

  - add(form) sends the buy form's choices (options, quantity, customization).
  - changeQuantity(url, quantity, previous) calls a cart line's update URL with the difference
    (qty) and its direction (op: up or down).
  - remove(url) calls a cart line's remove URL.
  - applyVoucher(form) sends the promo code form (addDiscount and discount_name).
  - removeVoucher(url) calls an applied voucher's remove URL (deleteDiscount).

  Each returns the cart. When the cart refuses the change, it throws a CartError whose message is
  PrestaShop's (out of stock, below the minimum quantity, an unknown promo code); when the request
  itself fails, the browser's error. The header's cart counts (.cart-count-badge) show the new
  number of products, and after a change document gets a ks:cart-updated event with the cart, the
  action (add, change, remove, voucher), and the detail the caller passed (such as source, the
  element that made it).
*/
const KsCart = {
  async request(url, fields = {}) {
    const body = fields instanceof FormData ? fields : new FormData();

    if (!(fields instanceof FormData)) {
      Object.entries(fields).forEach(([name, value]) => body.set(name, value));
    }

    body.set("ajax", "1");
    body.set("action", "update");

    const response = await fetch(url, {
      method: "POST",
      body,
      headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
    });
    const data = await response.json();

    if (data?.hasError || data?.errors) {
      const error = new Error([].concat(data.errors || []).filter(Boolean).join(" "));

      error.name = "CartError";
      throw error;
    }

    if (!response.ok || data?.success !== true) throw new Error("Unexpected cart response");

    this.updateCount(data.cart?.products_count);

    return data;
  },

  async add(form, detail = {}) {
    const data = await this.request(form.action, new FormData(form));

    this.dispatch("add", data, {
      ...detail,
      idProduct: data.id_product,
      idProductAttribute: data.id_product_attribute,
      quantity: data.quantity,
    });

    return data.cart;
  },

  async changeQuantity(url, quantity, previous, detail = {}) {
    const difference = quantity - previous;

    if (!difference) return null;

    const data = await this.request(url, { qty: Math.abs(difference), op: difference > 0 ? "up" : "down" });

    this.dispatch("change", data, detail);

    return data.cart;
  },

  async remove(url, detail = {}) {
    const data = await this.request(url);

    this.dispatch("remove", data, detail);

    return data.cart;
  },

  async applyVoucher(form, detail = {}) {
    const data = await this.request(form.action, new FormData(form));

    this.dispatch("voucher", data, detail);

    return data.cart;
  },

  async removeVoucher(url, detail = {}) {
    const data = await this.request(url);

    this.dispatch("voucher", data, detail);

    return data.cart;
  },

  dispatch(action, data, detail) {
    document.dispatchEvent(new CustomEvent("ks:cart-updated", {
      detail: { ...detail, action, cart: data.cart },
    }));
  },

  updateCount(count) {
    if (count === undefined) return;

    document.querySelectorAll(".cart-count-badge").forEach((badge) => {
      badge.dataset.itemCount = String(count);
      badge.textContent = String(count);
    });
  },
};


/*
  Shows or clears the error below the buy buttons or a product card's Add to cart button.
*/
function ksShowCartError(form, message = "") {
  const alert = form.querySelector("[data-cart-error]");

  if (!alert) return;

  alert.textContent = message;
  alert.hidden = !message;
}

async function ksHandleCartAddError(form, error) {
  if (error.name === "CartError" && error.message) {
    ksShowCartError(form, error.message);
    return;
  }

  const notice = form.querySelector("[data-cart-error]")?.dataset.cartUnconfirmedText;
  const containingCart = form.closest("ks-cart-contents");

  ksShowCartError(form, notice);
  await Promise.all([...document.querySelectorAll("ks-cart-contents")].map((cart) => cart.refresh()));

  // On the cart page, refreshing the recommendations can replace the form and its inline alert.
  if (!form.isConnected) containingCart?.showAlert(notice);
}


/*
  Opens the cart drawer (_partials/cart-drawer.tpl) once its contents show the cart's latest
  state. trigger is the button focus returns to when it closes.
*/
async function ksOpenCartDrawer(trigger) {
  const drawer = document.getElementById("cart-drawer");

  if (!drawer) return;

  await drawer.querySelector("ks-cart-contents")?.settled();
  drawer.closest("ks-dialog")?.open(trigger);
}


/*
  Resolves once a buy form's product refresh (product.js), which marks the form aria-busy while
  it runs, has finished or been dropped.
*/
function ksProductRefreshed(form) {
  return new Promise((resolve) => {
    const observer = new MutationObserver(() => {
      if (form.hasAttribute("aria-busy")) return;

      observer.disconnect();
      resolve();
    });

    observer.observe(form, { attributes: true, attributeFilter: ["aria-busy"] });
    if (!form.hasAttribute("aria-busy")) {
      observer.disconnect();
      resolve();
    }
  });
}


/*
  Add to cart for forms with data-cart-add (the product page, Quick View, and product cards):
  the submit button waits for options to load, adds the product without leaving the page (KsCart),
  and opens the cart drawer when it shows the product. Quick View closes first. When the
  cart refuses it, PrestaShop's message shows below the buttons. If the result is uncertain, the
  shopper sees a message and the cart refreshes. Buy it now handles its own button (ks-buy-now).
*/
document.addEventListener("submit", async (event) => {
  const form = event.target;

  if (!(form instanceof HTMLFormElement) || !form.hasAttribute("data-cart-add")) return;
  if (event.submitter?.matches("[data-buy-now]")) return;

  let button = event.submitter || form.querySelector('[data-button-action="add-to-cart"]');
  const quickView = form.closest("ks-quick-view");

  event.preventDefault();

  if (button?.getAttribute("aria-busy") === "true") return;

  button?.setAttribute("aria-busy", "true");
  ksShowCartError(form);
  form.closest("ks-cart-contents")?.hideAlert();

  try {
    // Options still loading (the product refresh, product.js) replace the button, and the new
    // combination may not be available: wait for them, then add with the new button.
    if (form.hasAttribute("aria-busy")) {
      await ksProductRefreshed(form);
      button = form.querySelector('[data-button-action="add-to-cart"]');
      if (!form.isConnected || !button || button.disabled) return;
      button.setAttribute("aria-busy", "true");
    }

    try {
      await KsCart.add(form);
    } catch (error) {
      await ksHandleCartAddError(form, error);
      return;
    }
    if (!form.isConnected) return;

    // Return focus to the card when the cart closes. The dialog's buy button is removed on close.
    const trigger = quickView?.trigger || button;

    quickView?.close();
    await ksOpenCartDrawer(trigger);
  } finally {
    button?.removeAttribute("aria-busy");
  }
});


/*
  Buy it now (catalog/_partials/product-add-to-cart.tpl): adds the product (KsCart), then goes to
  checkout (data-checkout-url). When the cart refuses the product (out of stock, below the
  minimum quantity), PrestaShop's message shows below the buttons. If the result is uncertain, the
  shopper sees a message and the cart refreshes. Without the script, the button sends the form
  like Add to cart.
*/
class KsBuyNow extends HTMLElement {
  connectedCallback() {
    this.button = this.querySelector("[data-buy-now]");
    this.form = this.button?.form;

    if (!this.button || !this.form) return;

    this.controller = new AbortController();
    this.button.addEventListener("click", (event) => this.onClick(event), { signal: this.controller.signal });
  }

  disconnectedCallback() {
    this.controller?.abort();
  }

  async onClick(event) {
    if (this.button.disabled || !this.form.reportValidity()) return;

    event.preventDefault();

    if (this.button.getAttribute("aria-busy") === "true") return;

    this.button.setAttribute("aria-busy", "true");
    ksShowCartError(this.form);

    try {
      await KsCart.add(this.form, { source: this });
    } catch (error) {
      await ksHandleCartAddError(this.form, error);
      return;
    } finally {
      this.button.removeAttribute("aria-busy");
    }

    window.location.assign(this.dataset.checkoutUrl);
  }
}

customElements.define("ks-buy-now", KsBuyNow);


/*
  The cart's contents, in the cart drawer (_partials/cart-drawer.tpl), on the cart page
  (checkout/cart.tpl), and in the checkout's order summary (checkout/checkout.tpl). A quantity
  change (after a short pause, so several clicks on + or − make one request), a click on a remove
  link, and the promo code form and its remove links change the cart (KsCart) without leaving the
  page. After each change, here or elsewhere (ks:cart-updated), it asks PrestaShop's cart refresh
  (data-refresh-url) for the cart's parts, rendered by the theme's checkout/_partials templates,
  swaps in those it shows (parts below), keeping open panels open, and sends ks:cart-rendered,
  which bubbles; the footer hides while the cart is empty. Changes run one at a time, and
  settled() waits for the last one. When the cart refuses a change, the alert shows PrestaShop's
  message; a refused promo code's message shows below its form, which keeps the code. Focus stays
  on the control the shopper used (data-cart-focus-id), or moves to the next one when its line is
  gone.
*/
class KsCartContents extends HTMLElement {
  static quantityDelayMs = 400;

  static parts = {
    cart_detailed: ".js-cart",
    cart_detailed_totals: ".js-cart-detailed-totals",
    cart_voucher: ".js-cart-voucher",
    cart_detailed_actions: ".js-cart-detailed-actions",
    cart_summary_top: ".js-cart-summary-top",
    cart_summary_products: ".js-cart-summary-products",
    cart_summary_subtotals_container: ".js-cart-summary-subtotals-container",
    cart_summary_totals: ".js-cart-summary-totals",
  };

  connectedCallback() {
    this.footer = this.querySelector("[data-cart-footer]");
    this.alert = this.querySelector("[data-cart-alert]");
    this.alertMessage = this.querySelector("[data-cart-alert-message]");
    this.queue = Promise.resolve();
    this.quantityTimers = new Map();
    this.controller = new AbortController();
    const { signal } = this.controller;

    document.addEventListener("ks:cart-updated", (event) => {
      if (event.detail?.source !== this) this.refresh();
    }, { signal });
    this.addEventListener("change", (event) => {
      const input = event.target.closest("[data-cart-line-quantity]");

      if (input) this.scheduleQuantityChange(input);
    }, { signal });
    this.addEventListener("click", (event) => {
      const link = event.target.closest("[data-cart-line-remove]");
      const voucherLink = event.target.closest("[data-cart-voucher-remove]");

      if (link) {
        event.preventDefault();
        this.remove(link);
      }

      if (voucherLink) {
        event.preventDefault();
        this.removeVoucher(voucherLink);
      }

      if (event.target.closest("[data-cart-alert-close]")) this.hideAlert();
    }, { signal });
    this.addEventListener("submit", (event) => {
      const form = event.target.closest("[data-cart-voucher-form]");

      if (form) {
        event.preventDefault();
        this.applyVoucher(form);
      }
    }, { signal });
  }

  disconnectedCallback() {
    this.controller?.abort();
    this.quantityTimers?.forEach((timer) => window.clearTimeout(timer));
  }

  settled() {
    return this.queue.catch(() => {});
  }

  // Runs the tasks one after another, each after the last has finished, failed or not.
  run(task) {
    this.queue = this.queue.catch(() => {}).then(task);

    return this.queue;
  }

  refresh() {
    return this.run(() => this.render());
  }

  scheduleQuantityChange(input) {
    const key = input.dataset.cartFocusId;

    window.clearTimeout(this.quantityTimers.get(key));
    this.quantityTimers.set(key, window.setTimeout(() => {
      this.quantityTimers.delete(key);
      this.change(() => KsCart.changeQuantity(
        input.dataset.updateUrl,
        input.valueAsNumber,
        Number(input.dataset.quantity),
        { source: this },
      ));
    }, KsCartContents.quantityDelayMs));
  }

  remove(link) {
    return this.change(() => KsCart.remove(link.href, { source: this }));
  }

  applyVoucher(form) {
    const code = form.elements.discount_name?.value || "";

    return this.change(
      () => KsCart.applyVoucher(form, { source: this }),
      (message) => this.showVoucherError(message, code),
    );
  }

  removeVoucher(link) {
    return this.change(() => KsCart.removeVoucher(link.href, { source: this }));
  }

  // Runs the request, renders the cart again, then shows the error, if any, with showError (the
  // alert by default), so a part rendered again can show it.
  change(request, showError = (message) => this.showAlert(message)) {
    return this.run(async () => {
      let message = "";

      this.hideAlert();
      this.setAttribute("aria-busy", "true");

      try {
        await request();
      } catch (error) {
        message = error.name === "CartError" && error.message ? error.message : this.dataset.errorText;
      }

      await this.render();
      this.removeAttribute("aria-busy");

      if (message) showError(message);
    });
  }

  async render() {
    let data;

    try {
      const response = await fetch(this.dataset.refreshUrl, {
        cache: "no-store",
        headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
      });

      if (!response.ok) return;
      data = await response.json();
    } catch {
      return;
    }

    const focusId = this.contains(document.activeElement)
      ? document.activeElement.closest("[data-cart-focus-id]")?.dataset.cartFocusId
      : null;
    const focusIndex = focusId
      ? [...this.querySelectorAll("[data-cart-focus-id]")].findIndex((element) => element.dataset.cartFocusId === focusId)
      : -1;

    Object.entries(KsCartContents.parts).forEach(([key, selector]) => {
      const current = this.querySelector(selector);
      const next = typeof data?.[key] === "string" ? this.parse(data[key], selector) : null;

      if (!current || !next) return;

      // A panel the shopper opened (the promo code's) stays open.
      if (current.querySelector("details[open]")) next.querySelector("details")?.setAttribute("open", "");

      current.replaceWith(next);
      if (key === "cart_detailed") KsCart.updateCount(next.dataset.cartCount);
    });

    if (this.footer) this.footer.hidden = Boolean(this.querySelector(".js-cart[data-cart-empty]"));
    if (focusId) this.restoreFocus(focusId, focusIndex);
    this.dispatchEvent(new CustomEvent("ks:cart-rendered", { bubbles: true }));
  }

  parse(html, selector) {
    const template = document.createElement("template");

    template.innerHTML = html;

    return template.content.querySelector(selector);
  }

  // Focuses the control with the same focus id, or the one now at its place in the order (the
  // next line's), or the last one, or the drawer's close button.
  restoreFocus(focusId, focusIndex) {
    const controls = [...this.querySelectorAll("[data-cart-focus-id]")];
    const target = controls.find((element) => element.dataset.cartFocusId === focusId)
      || controls[Math.min(focusIndex, controls.length - 1)]
      || this.closest("dialog")?.querySelector("[data-dialog-close]");

    target?.focus({ preventScroll: true });
  }

  showAlert(message) {
    if (!this.alert || !message) return;

    this.alertMessage.textContent = message;
    this.alert.hidden = false;
  }

  hideAlert() {
    if (!this.alert) return;

    this.alert.hidden = true;
    this.alertMessage.textContent = "";
  }

  // Shows a refused promo code's message below its form, puts the code back, and focuses it.
  showVoucherError(message, code) {
    const voucher = this.querySelector(".js-cart-voucher");
    const error = voucher?.querySelector("[data-cart-voucher-error]");
    const input = voucher?.querySelector('[name="discount_name"]');

    if (!error) {
      this.showAlert(message);
      return;
    }

    error.textContent = message;
    error.hidden = false;

    if (input) {
      input.value = code;
      input.setAttribute("aria-invalid", "true");
      input.focus({ preventScroll: true });
    }
  }
}

customElements.define("ks-cart-contents", KsCartContents);
