/*
  KS Origin storefront script

  PrestaShop loads assets/js/theme.js on every storefront page, deferred from the head (see
  _partials/javascript.tpl), so it runs once the page has been read. It holds the components the
  other scripts and templates build on: collapsible panels (also the <details> in rich text),
  dropdowns, dialogs, quantity inputs, password fields, address forms, and the share button.
  header.js adds the menus on every page, listing.js the filters on product listing pages, and
  product.js the product page's script (also loaded on demand by Quick View). The theme does not
  load PrestaShop's themes/core.js, so these files use no jQuery, and the `prestashop` object only
  on the checkout (checkout.js).

  They are plain scripts, not ES modules: PrestaShop can't register modules, and "Combine,
  compress and cache" joins the files into one. Their top-level names share one global scope, so
  each starts with Ks.

  Components that keep their own state are custom elements prefixed with ks-. Each one sets
  itself up in connectedCallback and cleans up in disconnectedCallback.
*/


/*
  Opens or closes a <details> by animating its height (its CSS needs a height transition and
  overflow: clip), or at once with reduced motion. Used by <ks-collapse> and by the <details>
  panels in rich text (.rte), such as a CMS page's FAQs, which merchants write in the back office
  editor and so can't wrap in <ks-collapse>. A click during the animation is ignored.
*/
class KsDetailsAnimation {
  static durationMs = 250;
  static finishers = new WeakMap();

  static toggle(details, summary) {
    if (KsDetailsAnimation.finishers.has(details)) return;

    const isOpen = details.open;

    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
      details.open = !isOpen;
      return;
    }

    // Heights are border-box: offsetHeight includes the borders, which scrollHeight and the
    // summary's height leave out.
    const startHeight = details.offsetHeight;
    const borders = details.offsetHeight - details.clientHeight;

    if (!isOpen) details.open = true;

    const endHeight = (isOpen ? summary.offsetHeight : details.scrollHeight) + borders;

    details.style.height = `${startHeight}px`;
    details.style.overflow = "hidden";
    // Reading the height makes the browser apply the start height, so the change to the end
    // height transitions from it.
    void details.offsetHeight;
    details.style.height = `${endHeight}px`;

    const onTransitionEnd = (event) => {
      if (event.target === details && event.propertyName === "height") finish();
    };

    // Runs once, on transitionend or after a timeout if the transition does not fire.
    const finish = () => {
      if (isOpen) details.open = false;

      details.style.height = "";
      details.style.overflow = "";
      details.removeEventListener("transitionend", onTransitionEnd);
      window.clearTimeout(timer);
      KsDetailsAnimation.finishers.delete(details);
    };

    details.addEventListener("transitionend", onTransitionEnd);
    const timer = window.setTimeout(finish, KsDetailsAnimation.durationMs + 100);
    KsDetailsAnimation.finishers.set(details, finish);
  }

  // Ends a running animation at once, in its final state.
  static finish(details) {
    KsDetailsAnimation.finishers.get(details)?.();
  }
}

document.addEventListener("click", (event) => {
  const summary = event.target.closest(".rte details > summary");

  if (!summary) return;

  event.preventDefault();
  KsDetailsAnimation.toggle(summary.parentElement, summary);
});


/*
  Collapsible panel. Wraps a <details> with a .collapse-details class and a .collapse-summary,
  and animates its height when it opens and closes (KsDetailsAnimation). With
  data-collapse-mobile (footer columns), it is closed below 1200px and open from 1200px,
  following the screen width.
*/
class KsCollapse extends HTMLElement {
  connectedCallback() {
    this.details = this.querySelector(".collapse-details");
    this.summary = this.querySelector(".collapse-summary");

    if (!this.details || !this.summary) return;

    this.controller = new AbortController();
    const { signal } = this.controller;
    this.desktopQuery = window.matchMedia("(min-width: 1200px)");

    this.summary.addEventListener("click", (event) => {
      event.preventDefault();
      KsDetailsAnimation.toggle(this.details, this.summary);
    }, { signal });

    if (this.hasAttribute("data-collapse-mobile")) {
      this.desktopQuery.addEventListener("change", () => {
        KsDetailsAnimation.finish(this.details);
        this.syncResponsiveState();
      }, { signal });
      this.syncResponsiveState();
    }
  }

  disconnectedCallback() {
    this.controller?.abort();
    if (this.details) KsDetailsAnimation.finish(this.details);
  }

  syncResponsiveState() {
    this.details.open = this.desktopQuery.matches;
  }
}

customElements.define("ks-collapse", KsCollapse);


/*
  Dropdown, such as the sort menu on listing pages (catalog/_partials/products-top.tpl). Wraps a
  <details class="dropdown-details">, which opens and closes on its own, even without this script.
  The script closes it on a click outside, on Escape (returning focus to its button), and when
  focus moves out of it.
*/
class KsDropdown extends HTMLElement {
  connectedCallback() {
    this.details = this.querySelector(".dropdown-details");
    this.summary = this.details?.querySelector("summary");

    if (!this.details || !this.summary) return;

    this.controller = new AbortController();
    const { signal } = this.controller;

    document.addEventListener("click", (event) => {
      if (this.details.open && !this.contains(event.target)) this.details.open = false;
    }, { signal });

    this.addEventListener("keydown", (event) => {
      if (event.key !== "Escape" || !this.details.open) return;

      event.preventDefault();
      this.details.open = false;
      this.summary.focus();
    }, { signal });

    this.addEventListener("focusout", (event) => {
      if (event.relatedTarget && !this.contains(event.relatedTarget)) this.details.open = false;
    }, { signal });
  }

  disconnectedCallback() {
    this.controller?.abort();
  }
}

customElements.define("ks-dropdown", KsDropdown);


/*
  Dialog. Wraps a <dialog class="dialog"> with an
  id and opens it as a modal from any button with data-toggle="<that id>". Buttons are found when
  clicked, so a button rendered again later (as <ks-facets> does with the toolbar) still works.
  Buttons with data-dialog-close, a click on the backdrop, and Escape close it; a drawer (.drawer)
  slides out first, and a dialog with data-animated-close plays its own closing transition (its
  .is-closing styles, lasting --dialog-transition-duration). Scripts open it with open(button).
  Focus returns to the button that opened it, and the page does not scroll while it is open.
*/
class KsDialog extends HTMLElement {
  static closeDurationMs = 300;

  connectedCallback() {
    this.dialog = this.querySelector("dialog");

    if (!this.dialog?.id) return;

    this.controller = new AbortController();
    const { signal } = this.controller;

    document.addEventListener("click", (event) => {
      const trigger = event.target.closest(`[data-toggle="${this.dialog.id}"]`);

      if (!trigger) return;
      // A link trigger still opens its page in a new tab or window.
      if (trigger.matches("a[href]") && (event.button !== 0 || event.metaKey || event.ctrlKey
        || event.shiftKey || event.altKey)) return;

      event.preventDefault();
      this.dialog.open && !this.isClosing ? this.close() : this.open(trigger);
    }, { signal });
    this.addEventListener("click", (event) => {
      if (event.target.closest("[data-dialog-close]")) this.close();
    }, { signal });
    // A click on the dialog element itself, outside its box, is a click on the backdrop. It must
    // also start there: selecting text inside and releasing over the backdrop is not a click on it.
    this.dialog.addEventListener("pointerdown", (event) => {
      this.pointerDownOnBackdrop = this.isBackdropEvent(event);
    }, { signal });
    this.dialog.addEventListener("click", (event) => {
      const startedOnBackdrop = this.pointerDownOnBackdrop;

      this.pointerDownOnBackdrop = false;
      if (startedOnBackdrop && this.isBackdropEvent(event)) this.close();
    }, { signal });
    this.dialog.addEventListener("cancel", (event) => {
      event.preventDefault();
      this.close();
    }, { signal });
    this.dialog.addEventListener("close", () => this.onClose(), { signal });
    this.syncTriggers();
  }

  disconnectedCallback() {
    this.controller?.abort();
    window.clearTimeout(this.closeTimer);

    if (!document.querySelector("dialog:modal")) document.documentElement.style.overflow = "";
  }

  open(trigger) {
    if (this.dialog.open) {
      // Opening again during the close animation keeps the dialog open.
      if (this.isClosing) this.cancelClose();
      return;
    }

    this.trigger = trigger;
    this.dialog.showModal();
    this.syncTriggers();
    document.documentElement.style.overflow = "hidden";
  }

  isBackdropEvent(event) {
    if (event.target !== this.dialog) return false;

    const rect = this.dialog.getBoundingClientRect();

    return event.clientX < rect.left || event.clientX > rect.right
      || event.clientY < rect.top || event.clientY > rect.bottom;
  }

  close() {
    if (!this.dialog.open || this.isClosing) return;

    // The closing state sets its own, shorter duration, so it is read after the class is added.
    this.isClosing = true;
    this.dialog.classList.add("is-closing");

    const durationMs = this.getCloseDurationMs();

    if (!durationMs) {
      this.dialog.close();
      return;
    }

    this.closeTimer = window.setTimeout(() => this.dialog.close(), durationMs);
  }

  cancelClose() {
    window.clearTimeout(this.closeTimer);
    this.isClosing = false;
    this.dialog.classList.remove("is-closing");
  }

  onClose() {
    this.cancelClose();
    this.syncTriggers();

    if (!document.querySelector("dialog:modal")) document.documentElement.style.overflow = "";

    // The button may have been rendered again while the dialog was open.
    const trigger = this.trigger?.isConnected
      ? this.trigger
      : document.querySelector(`[data-toggle="${this.dialog.id}"]`);

    this.trigger = null;
    trigger?.focus({ preventScroll: true });
  }

  // Sets the ARIA state of every button that opens this dialog, including new ones.
  syncTriggers() {
    document.querySelectorAll(`[data-toggle="${this.dialog.id}"]`).forEach((trigger) => {
      trigger.setAttribute("aria-controls", this.dialog.id);
      trigger.setAttribute("aria-haspopup", "dialog");
      trigger.setAttribute("aria-expanded", String(this.dialog.open));
    });
  }

  getCloseDurationMs() {
    if (!this.dialog.matches(".drawer, [data-animated-close]")) return 0;
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return 0;

    const duration = window.getComputedStyle(this.dialog).getPropertyValue("--dialog-transition-duration").trim();
    const value = Number.parseFloat(duration);

    if (!Number.isFinite(value) || value < 0) return KsDialog.closeDurationMs;

    return duration.endsWith("ms") ? value : value * 1000;
  }
}

customElements.define("ks-dialog", KsDialog);


/*
  Choose options opens the product controller's quickview_html in one shared dialog. The
  product page already has the gallery and options. Elsewhere load their assets alongside the
  first request, with the files' version (data-assets-version) so browsers don't keep an old copy;
  a file that fails to load is tried again on the next click. The product link still works without
  JavaScript or if either request fails.
*/
class KsQuickView extends KsDialog {
  connectedCallback() {
    super.connectedCallback();
    this.body = this.querySelector(".dialog-body");

    document.addEventListener("click", (event) => {
      const link = event.target.closest("a[data-quick-view]");

      if (!link || event.defaultPrevented || event.button !== 0
        || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

      event.preventDefault();
      this.showProduct(link);
    }, { signal: this.controller.signal });
  }

  disconnectedCallback() {
    this.request?.abort();
    super.disconnectedCallback();
  }

  async showProduct(link) {
    if (link.hasAttribute("aria-busy")) return;

    this.request?.abort();
    this.request = new AbortController();
    const { signal } = this.request;
    const url = new URL(link.href);

    url.searchParams.set("ajax", "1");
    url.searchParams.set("action", "quickview");
    url.searchParams.set("quickview", "1");
    link.setAttribute("aria-busy", "true");

    try {
      const [response] = await Promise.all([
        fetch(url, { signal, headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" } }),
        this.loadAssets(),
      ]);
      const data = await response.json();

      if (signal.aborted || !link.isConnected) return;
      if (!response.ok || !data.quickview_html?.trim()) throw new Error("No quick view");

      this.body.innerHTML = data.quickview_html;
      this.body.scrollTop = 0;
      this.open(link);
    } catch {
      if (!signal.aborted && link.isConnected) window.location.assign(link.href);
    } finally {
      link.removeAttribute("aria-busy");
    }
  }

  loadAssets() {
    if (!this.dataset.assets) return Promise.resolve();

    this.assets ??= new Map();

    return Promise.all(["css/product.css", "js/product.js"].map((path) => {
      if (!this.assets.has(path)) {
        this.assets.set(path, this.loadAsset(path).catch((error) => {
          this.assets.delete(path);
          throw error;
        }));
      }

      return this.assets.get(path);
    }));
  }

  loadAsset(path) {
    const url = new URL(path, new URL(this.dataset.assets, window.location.href));
    const isStylesheet = path.endsWith(".css");
    const asset = document.createElement(isStylesheet ? "link" : "script");

    if (this.dataset.assetsVersion) url.searchParams.set("v", this.dataset.assetsVersion);

    if (isStylesheet) {
      asset.rel = "stylesheet";
      asset.href = url;
    } else {
      asset.src = url;
    }

    return new Promise((resolve, reject) => {
      asset.onload = resolve;
      asset.onerror = () => {
        asset.remove();
        reject(new Error(`Could not load ${url}`));
      };
      document.head.append(asset);
    });
  }

  onClose() {
    this.body.replaceChildren();
    super.onClose();
  }
}

customElements.define("ks-quick-view", KsQuickView);


/*
  Quantity input: a number field between a minus and a plus button
  (catalog/_partials/product-add-to-cart.tpl). The buttons step the field by its step (1 by
  default) within its min and max, and are disabled at the limits. A typed value is brought back
  within them when the field changes. Stepping fires the field's input and change events.
*/
class KsQuantityInput extends HTMLElement {
  connectedCallback() {
    this.input = this.querySelector("[data-quantity-input]");
    this.decreaseButton = this.querySelector("[data-quantity-decrease]");
    this.increaseButton = this.querySelector("[data-quantity-increase]");

    if (!this.input || !this.decreaseButton || !this.increaseButton) return;

    this.abortController = new AbortController();
    const options = { signal: this.abortController.signal };

    this.decreaseButton.addEventListener("click", () => this.step(-1), options);
    this.increaseButton.addEventListener("click", () => this.step(1), options);
    this.input.addEventListener("input", () => this.sync(), options);
    this.input.addEventListener("change", () => this.normalize(), options);

    this.sync();
  }

  disconnectedCallback() {
    this.abortController?.abort();
  }

  getLimits() {
    const minimum = Number.parseFloat(this.input.min) || 1;
    const increment = Number.parseFloat(this.input.step) || 1;
    const maximum = Number.parseFloat(this.input.max);

    return { minimum, increment, maximum: Number.isFinite(maximum) ? maximum : Infinity };
  }

  clamp(value) {
    const { minimum, maximum } = this.getLimits();

    if (!Number.isFinite(value)) return minimum;

    return Math.max(minimum, Math.min(maximum, Math.floor(value)));
  }

  step(direction) {
    const previous = this.input.value;
    const { increment } = this.getLimits();

    this.input.value = String(this.clamp(this.input.valueAsNumber + direction * increment));
    this.sync();

    if (this.input.value === previous) return;

    this.input.dispatchEvent(new Event("input", { bubbles: true }));
    this.input.dispatchEvent(new Event("change", { bubbles: true }));
  }

  normalize() {
    this.input.value = String(this.clamp(this.input.valueAsNumber));
    this.sync();
  }

  sync() {
    const value = this.input.valueAsNumber;
    const { minimum, increment, maximum } = this.getLimits();

    this.decreaseButton.disabled = this.input.disabled || value <= minimum;
    this.increaseButton.disabled = this.input.disabled || value + increment > maximum;
  }
}

customElements.define("ks-quantity-input", KsQuantityInput);


/*
  Password field with a Show button (_partials/form-fields.tpl). The button, hidden until this
  script runs, switches the field between hidden and plain text; aria-pressed says which, and the
  icon follows it (theme.css). The password is hidden again before the form is sent, so the
  browser doesn't save it as plain text.
*/
class KsPasswordInput extends HTMLElement {
  connectedCallback() {
    this.input = this.querySelector("input");
    this.button = this.querySelector("[data-password-toggle]");

    if (!this.input || !this.button) return;

    this.abortController = new AbortController();
    const options = { signal: this.abortController.signal };

    this.button.hidden = false;
    this.button.addEventListener("click", () => this.toggle(), options);
    this.input.form?.addEventListener("submit", () => this.toggle(false), options);
  }

  disconnectedCallback() {
    this.abortController?.abort();
  }

  toggle(show = this.input.type === "password") {
    this.input.type = show ? "text" : "password";
    this.button.setAttribute("aria-pressed", String(show));
  }
}

customElements.define("ks-password-input", KsPasswordInput);


/*
  Address form (customer/_partials/address-form.tpl, and the checkout's). Each country has its
  own fields (a state, a postcode format), so when the country (.js-country) changes, it asks the
  form's data-refresh-url for the form with the new country's fields, sending the country, the
  address id, and the form's saveAddress (the checkout's delivery or invoice form), and puts it in
  its place. The new form keeps what the shopper typed and ticked, and the country keeps focus.
  document then gets a ks:address-form-updated event with the new form. While the request runs,
  the submit buttons are off; when it fails, the form stays as it was.
*/
class KsAddressForm extends HTMLElement {
  connectedCallback() {
    this.controller = new AbortController();
    this.addEventListener("change", (event) => {
      if (event.target.matches(".js-country")) this.changeCountry(event.target);
    }, { signal: this.controller.signal });
  }

  disconnectedCallback() {
    this.controller?.abort();
  }

  async changeCountry(select) {
    const form = select.form;

    if (!form?.dataset.refreshUrl) return;

    const body = new FormData();
    const buttons = [...form.querySelectorAll("[type='submit']")];

    body.set("id_country", select.value);
    body.set("id_address", form.dataset.idAddress || "");
    if (form.elements.saveAddress) body.set("saveAddress", form.elements.saveAddress.value);

    buttons.forEach((button) => { button.disabled = true; });
    this.setAttribute("aria-busy", "true");

    try {
      const response = await fetch(form.dataset.refreshUrl, {
        method: "POST",
        body,
        headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
      });
      const data = await response.json();
      const template = document.createElement("template");

      template.innerHTML = data.address_form;

      const next = template.content.querySelector("ks-address-form");

      if (!next) throw new Error("No address form");

      this.copyValues(next);
      this.replaceWith(next);
      next.querySelector(".js-country")?.focus();
      document.dispatchEvent(new CustomEvent("ks:address-form-updated", { detail: { form: next } }));
    } catch {
      buttons.forEach((button) => { button.disabled = false; });
      this.removeAttribute("aria-busy");
    }
  }

  // Copies the typed values and ticked boxes to the fields of the same name in the new form, but
  // not the country, the hidden fields, or the dropdowns, whose options belong to the new country.
  copyValues(next) {
    this.querySelectorAll("input[name], textarea[name]").forEach((field) => {
      if (field.type === "hidden" || field.classList.contains("js-country")) return;

      const target = next.querySelector(`[name="${CSS.escape(field.name)}"]`);

      if (!target) return;

      if (field.type === "checkbox" || field.type === "radio") {
        if (target.value === field.value) target.checked = field.checked;
      } else {
        target.value = field.value;
      }
    });
  }
}

customElements.define("ks-address-form", KsAddressForm);


/*
  Share button (_partials/share-button.tpl). Where the browser has a share sheet
  (navigator.share), the button opens it and the click stops here, before ks-dialog sees it.
  Elsewhere the click goes on to ks-dialog, which opens the dialog with the link; a share sheet
  that fails, other than by the shopper closing it, opens the dialog too. Copy link copies the
  link and reads "Copied" for two seconds.
*/
class KsShare extends HTMLElement {
  connectedCallback() {
    this.button = this.querySelector("[data-share-button]");
    this.copyButton = this.querySelector("[data-share-copy]");
    this.urlInput = this.querySelector("[data-share-url-input]");
    this.dialogElement = this.querySelector("ks-dialog");

    if (!this.button) return;

    this.controller = new AbortController();
    const { signal } = this.controller;

    this.button.addEventListener("click", (event) => this.onShareClick(event), { signal });
    this.copyButton?.addEventListener("click", () => this.onCopyClick(), { signal });
  }

  disconnectedCallback() {
    this.controller?.abort();
    window.clearTimeout(this.copyResetTimer);
  }

  async onShareClick(event) {
    if (!navigator.share) return;

    event.preventDefault();
    event.stopPropagation();

    try {
      await navigator.share({
        title: this.button.dataset.shareTitle,
        url: this.button.dataset.shareUrl,
      });
    } catch (error) {
      if (error.name === "AbortError") return;

      this.dialogElement?.open(this.button);
    }
  }

  async onCopyClick() {
    if (!this.urlInput) return;

    let copied = false;

    try {
      await navigator.clipboard.writeText(this.urlInput.value);
      copied = true;
    } catch {
      // Without the clipboard API (an insecure origin, an old browser), select the link and copy
      // the selection.
      this.urlInput.select();
      copied = document.execCommand("copy");
    }

    if (!copied) return;

    this.copyButton.textContent = this.copyButton.dataset.textCopied;
    window.clearTimeout(this.copyResetTimer);
    this.copyResetTimer = window.setTimeout(() => {
      this.copyButton.textContent = this.copyButton.dataset.textCopy;
    }, 2000);
  }
}

customElements.define("ks-share", KsShare);


/*
  Horizontal scroll-snap carousel (<ks-carousel>). Handles Previous/Next buttons (wrapping at
  either end), Left/Right arrow keys on the track, auto-scrolling focused cards into view,
  centering the buttons against the first item's media ([data-carousel-control-alignment]),
  updating the scroll progress bar, and hiding controls and progress when all items fit.
*/
class KsCarousel extends HTMLElement {
  connectedCallback() {
    if (this.isInitialized) return;

    this.track = this.querySelector("[data-carousel-track]");
    this.items = Array.from(this.querySelectorAll("[data-carousel-item]"));
    this.previousButton = this.querySelector("[data-carousel-previous]");
    this.nextButton = this.querySelector("[data-carousel-next]");
    this.progressBar = this.querySelector("[data-carousel-progress-bar]");
    this.trackWrapper = this.querySelector(".ks-carousel-track-wrapper");
    this.controlAlignmentElement =
      this.dataset.alignNavigationToMedia === "false"
        ? this.items[0]
        : this.items[0]?.querySelector("[data-carousel-control-alignment]");

    if (!this.track || !this.items.length) return;

    this.controller = new AbortController();
    this.reduceMotionQuery = window.matchMedia("(prefers-reduced-motion: reduce)");
    const { signal } = this.controller;

    this.addEventListener("click", (event) => this.onClick(event), { signal });
    this.track.addEventListener("scroll", () => this.onScroll(), { passive: true, signal });
    this.track.addEventListener("keydown", (event) => this.onKeydown(event), { signal });
    this.track.addEventListener("focusin", (event) => this.onFocusIn(event), { signal });
    window.addEventListener("resize", () => this.scheduleUpdate(), { signal });

    if (this.controlAlignmentElement) {
      const firstImage =
        this.controlAlignmentElement instanceof HTMLImageElement
          ? this.controlAlignmentElement
          : this.controlAlignmentElement.querySelector("img");

      firstImage?.addEventListener("load", () => this.scheduleUpdate(), { once: true, signal });
    }

    if ("ResizeObserver" in window) {
      this.resizeObserver = new ResizeObserver(() => this.scheduleUpdate());
      this.resizeObserver.observe(this.track);
      if (this.controlAlignmentElement) {
        this.resizeObserver.observe(this.controlAlignmentElement);
      }
    }

    this.isInitialized = true;
    this.scheduleUpdate();
  }

  disconnectedCallback() {
    this.controller?.abort();
    this.resizeObserver?.disconnect();
    window.cancelAnimationFrame(this.scrollFrame);
    window.cancelAnimationFrame(this.updateFrame);
    this.isInitialized = false;
  }

  onClick(event) {
    if (event.target.closest("[data-carousel-previous]")) this.goPrevious();
    if (event.target.closest("[data-carousel-next]")) this.goNext();
  }

  onScroll() {
    window.cancelAnimationFrame(this.scrollFrame);
    this.scrollFrame = window.requestAnimationFrame(() => this.update());
  }

  onKeydown(event) {
    if (event.target !== this.track) return;
    if (event.key !== "ArrowLeft" && event.key !== "ArrowRight") return;

    event.preventDefault();
    if (event.key === "ArrowRight") {
      this.goNext();
    } else {
      this.goPrevious();
    }
  }

  onFocusIn(event) {
    const item = event.target.closest("[data-carousel-item]");
    const index = this.items.indexOf(item);

    if (index < 0) return;

    const itemBounds = item.getBoundingClientRect();
    const trackBounds = this.track.getBoundingClientRect();

    if (itemBounds.left < trackBounds.left || itemBounds.right > trackBounds.right) {
      this.goTo(index, false);
    }
  }

  getCurrentIndex() {
    let closestIndex = 0;
    let closestDistance = Number.POSITIVE_INFINITY;

    this.items.forEach((item, index) => {
      const itemPosition = item.offsetLeft - this.track.offsetLeft;
      const distance = Math.abs(itemPosition - this.track.scrollLeft);

      if (distance < closestDistance) {
        closestIndex = index;
        closestDistance = distance;
      }
    });

    return closestIndex;
  }

  goPrevious() {
    if (this.track.scrollLeft <= 1) {
      this.scrollToPosition(this.getMaxScroll());
      return;
    }

    this.goTo(this.getCurrentIndex() - 1);
  }

  goNext() {
    if (this.track.scrollLeft >= this.getMaxScroll() - 1) {
      this.scrollToPosition(0);
      return;
    }

    this.goTo(this.getCurrentIndex() + 1);
  }

  goTo(index, smooth = true) {
    const nextIndex = Math.max(0, Math.min(index, this.items.length - 1));
    const item = this.items[nextIndex];

    if (!item) return;

    this.scrollToPosition(item.offsetLeft - this.track.offsetLeft, smooth);
  }

  getMaxScroll() {
    return Math.max(0, this.track.scrollWidth - this.track.clientWidth);
  }

  scrollToPosition(left, smooth = true) {
    this.track.scrollTo({
      left,
      behavior: smooth && !this.reduceMotionQuery.matches ? "smooth" : "auto",
    });
  }

  scheduleUpdate() {
    if (this.updateFrame) return;

    this.updateFrame = window.requestAnimationFrame(() => {
      this.updateFrame = null;
      this.update();
    });
  }

  positionControls() {
    if (!this.controlAlignmentElement || !this.previousButton || !this.nextButton || !this.trackWrapper) {
      return;
    }

    let offsetTop = 0;
    let offsetElement = this.controlAlignmentElement;

    while (offsetElement && offsetElement !== this.trackWrapper) {
      offsetTop += offsetElement.offsetTop;
      offsetElement = offsetElement.offsetParent;
    }

    if (offsetElement !== this.trackWrapper) return;

    const controlTop = offsetTop + this.controlAlignmentElement.offsetHeight / 2;

    if (controlTop <= 0) return;

    this.previousButton.style.top = `${controlTop}px`;
    this.nextButton.style.top = `${controlTop}px`;
  }

  updateProgress() {
    if (!this.progressBar || this.track.scrollWidth <= 0) return;

    const maxScroll = this.getMaxScroll();
    const scrollLeft = Math.min(Math.max(this.track.scrollLeft, 0), maxScroll);
    const progressWidth = (this.track.clientWidth / this.track.scrollWidth) * 100;
    const progressTrackWidth = this.progressBar.parentElement?.clientWidth || 0;
    const progressOffset = progressTrackWidth * (scrollLeft / this.track.scrollWidth);

    this.progressBar.style.width = `${progressWidth}%`;
    this.progressBar.style.transform = `translateX(${progressOffset}px)`;
  }

  update() {
    const isScrollable = this.getMaxScroll() > 1;

    this.dataset.scrollable = String(isScrollable);
    this.positionControls();
    this.updateProgress();
  }
}

customElements.define("ks-carousel", KsCarousel);


/*
  Localization list filter (_partials/localization-dialogs.tpl).
  Filters language or currency options as the shopper types in the dialog's search input, toggling
  the empty message and announcing the matching count in a live region.
*/
class KsLocalizationFilter extends HTMLElement {
  connectedCallback() {
    this.input = this.querySelector("[data-localization-filter-input]");
    this.items = [...this.querySelectorAll("[data-localization-filter-item]")];
    this.emptyMessage = this.querySelector(".localization-filter-empty");
    this.status = this.querySelector("[data-localization-filter-status]");

    if (!this.input) return;

    this.controller = new AbortController();
    this.input.addEventListener("input", () => this.onInput(), { signal: this.controller.signal });
    this.updateStatus(this.items.length);
  }

  disconnectedCallback() {
    this.controller?.abort();
  }

  onInput() {
    const query = this.input.value.trim().toLowerCase();
    let visibleCount = 0;

    this.items.forEach((item) => {
      const text = item.dataset.filterText?.toLowerCase() || "";
      const isVisible = !query || text.includes(query);

      item.hidden = !isVisible;
      if (isVisible) visibleCount += 1;
    });

    if (this.emptyMessage) this.emptyMessage.hidden = visibleCount > 0;
    this.updateStatus(visibleCount);
  }

  updateStatus(visibleCount) {
    if (!this.status) return;

    if (visibleCount === 0) {
      this.status.textContent = this.status.dataset.textNoResults || "";
      return;
    }

    const template = visibleCount === 1
      ? this.status.dataset.textResultsOne
      : this.status.dataset.textResultsOther;

    this.status.textContent = (template || "").replace("[count]", String(visibleCount));
  }
}

customElements.define("ks-localization-filter", KsLocalizationFilter);


/*
  Deferred video player (ks_videowithtext and future video sections).
  Shows a lightweight poster button until clicked (or scrolled near the viewport when autoplay is
  enabled and prefers-reduced-motion is off), then clones its <template> containing the <video> or
  YouTube/Vimeo <iframe>. Supports an optional Play/Pause toggle button for looping videos without
  native controls.
*/
class KsDeferredVideo extends HTMLElement {
  connectedCallback() {
    this.posterButton = this.querySelector("[data-deferred-video-button]");
    this.videoTemplate = this.querySelector("template");

    if (!this.posterButton || !this.videoTemplate) return;

    this.controller = new AbortController();
    const { signal } = this.controller;
    this.reduceMotionQuery = window.matchMedia("(prefers-reduced-motion: reduce)");
    this.toggleButton = this.querySelector("[data-video-toggle]");

    this.posterButton.addEventListener("click", () => {
      this.shouldMoveMediaFocus = true;
      this.showVideo(true);
    }, { signal });

    this.toggleButton?.addEventListener("click", () => this.onToggleClick(), { signal });

    if (this.hasAttribute("autoplay") && !this.reduceMotionQuery.matches) {
      if ("IntersectionObserver" in window) {
        this.observer = new IntersectionObserver((entries) => {
          if (entries.some((entry) => entry.isIntersecting)) {
            this.observer.disconnect();
            this.showVideo(false);
          }
        }, { rootMargin: "300px 0px" });
        this.observer.observe(this);
      } else {
        this.showVideo(false);
      }
    }
  }

  disconnectedCallback() {
    this.controller?.abort();
    this.mediaController?.abort();
    this.observer?.disconnect();
    this.pause();
  }

  showVideo(userInitiated = false) {
    if (!userInitiated && (this.reduceMotionQuery.matches || this.hasAttribute("data-user-paused"))) return;
    if (this.dataset.mediaLoading === "true") return;
    if (this.dataset.mediaLoaded === "true") return this.play();

    const content = this.videoTemplate.content.cloneNode(true);
    const media = content.querySelector("video, iframe");

    if (!media) return;

    this.dataset.mediaLoading = "true";
    this.posterButton.setAttribute("aria-busy", "true");
    this.mediaController?.abort();
    this.mediaController = new AbortController();
    this.activeMedia = media;
    this.bindPlaybackEvents(media);

    const readyEvent = media instanceof HTMLVideoElement ? "playing" : "load";
    const options = { once: true, signal: this.mediaController.signal };

    media.addEventListener(readyEvent, () => this.onMediaReady(media), options);
    media.addEventListener("error", () => this.onMediaError(media), options);
    this.videoTemplate.before(content);

    if (media instanceof HTMLVideoElement) {
      media.play().catch(() => this.onMediaError(media));
    }
  }

  bindPlaybackEvents(media) {
    if (!(media instanceof HTMLVideoElement)) return;

    const { signal } = this.controller;

    media.addEventListener("play", () => this.updatePlaybackState(false), { signal });
    media.addEventListener("pause", () => this.updatePlaybackState(true), { signal });
  }

  onToggleClick() {
    const shouldPlay = this.dataset.paused === "true";

    this.toggleAttribute("data-user-paused", !shouldPlay);
    shouldPlay ? this.play() : this.pause();
  }

  play() {
    const media = this.querySelector("video, iframe");

    if (!media) return;

    if (media instanceof HTMLVideoElement) {
      media.play().catch(() => this.updatePlaybackState(true));
    } else {
      this.sendPlayerCommand(media, true);
      this.updatePlaybackState(false);
    }
  }

  pause() {
    const media = this.querySelector("video, iframe");

    if (!media) return;

    if (this.dataset.mediaLoading === "true") {
      this.onMediaError(media);
      return;
    }

    if (media instanceof HTMLVideoElement) {
      media.pause();
    } else {
      this.sendPlayerCommand(media, false);
      this.updatePlaybackState(true);
    }
  }

  sendPlayerCommand(media, shouldPlay) {
    try {
      const origin = new URL(media.src).origin;
      const command = origin === "https://www.youtube.com"
        ? { event: "command", func: shouldPlay ? "playVideo" : "pauseVideo", args: [] }
        : { method: shouldPlay ? "play" : "pause" };

      media.contentWindow?.postMessage(JSON.stringify(command), origin);
    } catch {
      // Ignore invalid iframe URLs.
    }
  }

  updatePlaybackState(paused) {
    this.dataset.paused = String(paused);

    if (!this.toggleButton) return;

    this.toggleButton.setAttribute(
      "aria-label",
      paused ? this.toggleButton.dataset.playLabel : this.toggleButton.dataset.pauseLabel,
    );
  }

  onMediaReady(media) {
    if (this.activeMedia !== media || this.dataset.mediaLoading !== "true") return;

    const shouldMoveFocus = this.shouldMoveMediaFocus && document.activeElement === this.posterButton;

    this.mediaController?.abort();
    delete this.dataset.mediaLoading;
    this.dataset.mediaLoaded = "true";
    this.posterButton.removeAttribute("aria-busy");
    this.posterButton.disabled = true;
    this.posterButton.setAttribute("aria-hidden", "true");
    this.activeMedia = undefined;
    this.shouldMoveMediaFocus = false;
    this.updatePlaybackState(media instanceof HTMLVideoElement ? media.paused : false);

    if (this.toggleButton) this.toggleButton.hidden = false;

    if (!shouldMoveFocus) return;

    if (this.toggleButton) {
      this.toggleButton.focus({ preventScroll: true });
      return;
    }

    if (media instanceof HTMLVideoElement && !media.controls) media.tabIndex = -1;
    media.focus({ preventScroll: true });
  }

  onMediaError(media) {
    if (this.activeMedia !== media || this.dataset.mediaLoading !== "true") return;

    this.mediaController?.abort();
    media.remove();
    delete this.dataset.mediaLoading;
    this.posterButton.removeAttribute("aria-busy");
    this.posterButton.disabled = false;
    this.posterButton.removeAttribute("aria-hidden");
    this.activeMedia = undefined;
    this.shouldMoveMediaFocus = false;
  }
}

customElements.define("ks-deferred-video", KsDeferredVideo);

// Newsletter signup form (modules/ps_emailsubscription): posts to PrestaShop's subscription
// controller with ajax=1 and shows the returned status without reloading the page. Falls back to
// a normal form POST if JavaScript is off or the AJAX request fails.
class KsNewsletterForm extends HTMLElement {
  connectedCallback() {
    this.form = this.querySelector("form");
    this.input = this.form?.querySelector('input[type="email"]');
    this.submitButton = this.form?.querySelector('button[type="submit"]');
    this.statusContainer = this.form?.querySelector("[data-status-container]");

    if (!this.form || !this.form.dataset.ajaxUrl) return;

    this.onSubmit = (event) => this.handleSubmit(event);
    this.form.addEventListener("submit", this.onSubmit);
  }

  disconnectedCallback() {
    if (this.form && this.onSubmit) {
      this.form.removeEventListener("submit", this.onSubmit);
    }
  }

  async handleSubmit(event) {
    if (!this.form.checkValidity()) return;

    event.preventDefault();

    if (this.submitting) return;
    this.submitting = true;
    if (this.submitButton) {
      this.submitButton.disabled = true;
      this.submitButton.setAttribute("aria-busy", "true");
    }

    try {
      const body = new FormData(this.form);
      body.set("ajax", "1");
      body.set("submitNewsletter", "1");

      const response = await fetch(this.form.dataset.ajaxUrl, {
        method: "POST",
        body,
        headers: {
          "X-Requested-With": "XMLHttpRequest",
          Accept: "application/json",
        },
      });

      if (!response.ok) throw new Error(`HTTP ${response.status}`);

      const data = await response.json();
      if (!data || typeof data.msg !== "string") {
        throw new Error("Unexpected response");
      }

      this.showStatus(data.msg, Boolean(data.nw_error));

      if (!data.nw_error && this.input) {
        this.input.value = "";
      }
    } catch {
      this.form.removeEventListener("submit", this.onSubmit);
      this.form.submit();
    } finally {
      this.submitting = false;
      if (this.submitButton) {
        this.submitButton.disabled = false;
        this.submitButton.removeAttribute("aria-busy");
      }
    }
  }

  showStatus(message, isError) {
    if (!this.statusContainer) return;

    const statusId = `${this.form.id || "emailsubscription"}-status`;
    const alert = document.createElement("div");
    alert.id = statusId;
    alert.className = `alert ${isError ? "alert-error" : "alert-success"}`;
    alert.setAttribute("role", isError ? "alert" : "status");
    alert.tabIndex = -1;
    alert.textContent = message;

    this.statusContainer.replaceChildren(alert);

    if (this.input) {
      if (isError) {
        this.input.setAttribute("aria-invalid", "true");
        this.input.setAttribute("aria-describedby", statusId);
      } else {
        this.input.removeAttribute("aria-invalid");
        this.input.removeAttribute("aria-describedby");
      }
    }

    alert.focus({ preventScroll: true });
  }
}

customElements.define("ks-newsletter-form", KsNewsletterForm);

