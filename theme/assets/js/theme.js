/*
  KS Origin storefront script

  PrestaShop loads assets/js/theme.js on every storefront page. The theme does not load
  PrestaShop's themes/core.js (see _partials/javascript.tpl), so this file uses no jQuery and no
  `prestashop` object.

  Components that keep their own state are custom elements prefixed with ks-. Each one sets
  itself up in connectedCallback and cleans up in disconnectedCallback.
*/


/*
  Desktop header menu (_partials/header-menu.tpl).
  Opens a dropdown or mega menu on hover with a mouse, and with its chevron button on touch or
  keyboard (Arrow Down opens and focuses the first link, Escape closes). While a menu is open, a
  backdrop covers the page below the header.
*/
class KsHeaderMenu extends HTMLElement {
  connectedCallback() {
    this.header = this.closest(".header");
    this.toggles = [...this.querySelectorAll("[data-menu-toggle]")];
    this.closeTimers = new Map();
    this.hoverQuery = window.matchMedia("(hover: hover) and (pointer: fine)");
    this.controller = new AbortController();
    const { signal } = this.controller;

    this.toggles.forEach((toggle) => {
      const item = toggle.closest(".header-nav-item");

      item.addEventListener("mouseenter", () => {
        if (this.hoverQuery.matches) this.openMenu(toggle);
      }, { signal });

      item.addEventListener("mouseleave", () => {
        if (this.hoverQuery.matches) this.scheduleClose(toggle);
      }, { signal });

      item.addEventListener("focusout", (event) => {
        if (!item.contains(event.relatedTarget)) this.scheduleClose(toggle);
      }, { signal });

      toggle.addEventListener("click", () => {
        this.setMenuState(toggle, toggle.getAttribute("aria-expanded") !== "true");
        this.closeMenus(toggle);
      }, { signal });

      toggle.addEventListener("keydown", (event) => {
        if (event.key === "ArrowDown") {
          event.preventDefault();
          this.openMenu(toggle);
          this.panelFor(toggle)?.querySelector("a, button")?.focus();
        }

        if (event.key === "Escape") {
          event.preventDefault();
          this.setMenuState(toggle, false);
        }
      }, { signal });
    });

    // Escape inside an open panel closes it and returns focus to its toggle.
    this.addEventListener("keydown", (event) => {
      if (event.key !== "Escape") return;

      const panel = event.target.closest("[data-menu-panel]");
      const toggle = panel?.closest(".header-nav-item")?.querySelector("[data-menu-toggle]");

      if (toggle) {
        this.setMenuState(toggle, false);
        toggle.focus();
      }
    }, { signal });

    // A click outside the menu, including on the backdrop, closes it.
    document.addEventListener("click", (event) => {
      if (!this.contains(event.target)) this.closeMenus();
    }, { signal });

    const updateBackdropIfOpen = () => {
      if (document.body.getAttribute("data-header-menu-open") === "true") this.updateBackdrop();
    };
    window.addEventListener("resize", updateBackdropIfOpen, { signal });
    window.addEventListener("scroll", updateBackdropIfOpen, { passive: true, signal });
  }

  disconnectedCallback() {
    this.controller.abort();
    this.closeTimers.forEach((timer) => clearTimeout(timer));
    this.closeTimers.clear();
    document.body.style.removeProperty("--header-menu-backdrop-top");
    document.body.removeAttribute("data-header-menu-open");
  }

  panelFor(toggle) {
    return document.getElementById(toggle.getAttribute("aria-controls"));
  }

  setMenuState(toggle, expanded) {
    const panel = this.panelFor(toggle);

    toggle.setAttribute("aria-expanded", String(expanded));
    toggle.closest(".header-nav-item")?.classList.toggle("menu-open", expanded);
    if (panel) panel.hidden = !expanded;

    this.updateBackdrop();
  }

  openMenu(toggle) {
    clearTimeout(this.closeTimers.get(toggle));
    this.closeTimers.delete(toggle);
    this.setMenuState(toggle, true);
    this.closeMenus(toggle);
  }

  // A short delay lets the pointer cross the gap between the link and its panel.
  scheduleClose(toggle) {
    clearTimeout(this.closeTimers.get(toggle));
    this.closeTimers.set(toggle, window.setTimeout(() => {
      this.setMenuState(toggle, false);
      this.closeTimers.delete(toggle);
    }, 120));
  }

  closeMenus(exceptToggle) {
    this.toggles.forEach((toggle) => {
      if (toggle === exceptToggle) return;

      clearTimeout(this.closeTimers.get(toggle));
      this.closeTimers.delete(toggle);
      this.setMenuState(toggle, false);
    });
  }

  // The backdrop starts at the header's bottom edge, which moves as the page scrolls.
  updateBackdrop() {
    const hasOpenMenu = this.toggles.some((toggle) => toggle.getAttribute("aria-expanded") === "true");

    if (hasOpenMenu && this.header) {
      document.body.style.setProperty(
        "--header-menu-backdrop-top",
        `${Math.max(this.header.getBoundingClientRect().bottom, 0)}px`,
      );
      document.body.setAttribute("data-header-menu-open", "true");
    } else {
      document.body.style.removeProperty("--header-menu-backdrop-top");
      document.body.removeAttribute("data-header-menu-open");
    }
  }
}

customElements.define("ks-header-menu", KsHeaderMenu);


/*
  Mobile menu (_partials/mobile-menu.tpl).
  The header's menu button ([data-toggle="mobile-menu-dialog"]) opens a panel that slides up
  below the header, with a backdrop. Links with child links slide in a submenu with a back
  button. While open, the page behind is inert and does not scroll. Escape closes the current
  submenu, then the menu.
*/
class KsMobileMenu extends HTMLElement {
  static closeDurationMs = 200;
  static submenuOpenDurationMs = 300;

  connectedCallback() {
    this.panel = this.querySelector("[data-mobile-menu-panel]");
    this.backdrop = this.querySelector("[data-mobile-menu-backdrop]");
    this.trigger = document.querySelector(`[data-toggle="${this.panel?.id}"]`);

    if (!this.panel || !this.backdrop || !this.trigger) return;

    this.controller = new AbortController();
    const { signal } = this.controller;
    this.desktopQuery = window.matchMedia("(min-width: 1200px)");

    this.trigger.addEventListener("click", (event) => {
      event.preventDefault();
      this.isOpen ? this.closeMenu(true) : this.openMenu();
    }, { signal });
    this.panel.addEventListener("click", (event) => this.onPanelClick(event), { signal });
    this.panel.addEventListener("keydown", (event) => this.onPanelKeydown(event), { signal });
    this.panel.addEventListener("transitionend", (event) => {
      if (event.propertyName === "transform" && !this.isOpen) this.hidePanel();
    }, { signal });
    this.backdrop.addEventListener("click", (event) => {
      event.stopPropagation();
      this.closeMenu(true);
    }, { signal });
    document.addEventListener("click", (event) => {
      if (!this.isOpen || event.target.closest("dialog")) return;
      if (this.panel.contains(event.target) || this.trigger.contains(event.target)) return;
      this.closeMenu(false);
    }, { signal });
    window.addEventListener("resize", () => this.updatePanelTop(), { signal });
    this.desktopQuery.addEventListener("change", (event) => {
      if (event.matches) this.closeMenu(false, true);
    }, { signal });
  }

  disconnectedCallback() {
    if (!this.controller) return;

    this.closeMenu(false, true);
    this.controller.abort();
    window.clearTimeout(this.closeTimer);
  }

  get isOpen() {
    return this.dataset.open === "true";
  }

  openMenu() {
    if (this.isOpen) return;

    window.clearTimeout(this.closeTimer);
    this.updatePanelTop();
    this.panel.hidden = false;
    this.backdrop.hidden = false;
    this.setPageInteractive(false);
    this.lockPageScroll();
    // Apply the hidden state's layout first, so the panel slides in instead of appearing.
    this.panel.getBoundingClientRect();
    this.dataset.open = "true";
    this.trigger.setAttribute("aria-expanded", "true");
  }

  closeMenu(returnFocus = false, immediate = false) {
    if (!this.isOpen && this.panel.hidden) return;

    delete this.dataset.open;
    this.trigger.setAttribute("aria-expanded", "false");
    this.resetSubmenus();
    this.setPageInteractive(true);
    this.unlockPageScroll();

    if (returnFocus) this.trigger.focus();

    if (immediate || window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
      this.hidePanel();
      return;
    }

    // Hide after the slide-out; transitionend usually does it first.
    window.clearTimeout(this.closeTimer);
    this.closeTimer = window.setTimeout(() => this.hidePanel(), KsMobileMenu.closeDurationMs);
  }

  hidePanel() {
    if (this.isOpen) return;

    window.clearTimeout(this.closeTimer);
    this.panel.hidden = true;
    this.backdrop.hidden = true;
  }

  // The panel starts at the header's bottom edge.
  updatePanelTop() {
    const header = this.closest(".header");
    const headerBottom = Math.max(header?.getBoundingClientRect().bottom || 0, 0);

    this.style.setProperty("--mobile-menu-top", `${headerBottom}px`);
  }

  // Makes the page behind the menu inert, except the menu button, so focus stays in the menu.
  setPageInteractive(isInteractive) {
    document.querySelectorAll(".header-banner, #main, .footer").forEach((element) => {
      element.inert = !isInteractive;
    });

    if (!isInteractive) {
      const controls = document.querySelectorAll(
        ".header a, .header button, .header input, .header select, .header textarea, " +
          ".header [tabindex], body > .skip-link",
      );

      this.backgroundControls = [...controls]
        .filter((control) => control !== this.trigger && !this.panel.contains(control))
        .map((control) => ({ control, wasInert: control.inert }));
      this.backgroundControls.forEach(({ control }) => {
        control.inert = true;
      });
      return;
    }

    this.backgroundControls?.forEach(({ control, wasInert }) => {
      if (control.isConnected) control.inert = wasInert;
    });
    this.backgroundControls = [];
  }

  lockPageScroll() {
    document.body.style.overflow = "hidden";
  }

  unlockPageScroll() {
    document.body.style.overflow = "";
  }

  onPanelClick(event) {
    const toggle = event.target.closest("[data-submenu-toggle]");

    if (toggle) {
      const submenu = document.getElementById(toggle.getAttribute("aria-controls"));
      const isExpanded = toggle.getAttribute("aria-expanded") === "true";

      if (!submenu) return;

      toggle.setAttribute("aria-expanded", String(!isExpanded));
      submenu.hidden = isExpanded;
      this.setMenuLayerInteractive(toggle, isExpanded);

      if (!isExpanded) {
        // From the keyboard (detail 0), move focus into the submenu once it has slid in.
        if (event.detail === 0) {
          window.setTimeout(() => {
            if (!submenu.hidden) submenu.querySelector("a, button")?.focus();
          }, KsMobileMenu.submenuOpenDurationMs);
        } else {
          toggle.blur();
        }
      }
      return;
    }

    const backButton = event.target.closest("[data-submenu-back]");

    if (backButton) this.closeSubmenu(backButton.closest(".mobile-menu-submenu"));
  }

  onPanelKeydown(event) {
    if (event.key !== "Escape") return;

    event.preventDefault();
    const submenu = event.target.closest(".mobile-menu-submenu");

    if (submenu) {
      event.stopPropagation();
      this.closeSubmenu(submenu);
    } else {
      this.closeMenu(true);
    }
  }

  closeSubmenu(submenu) {
    const toggle = submenu?.previousElementSibling;

    if (!toggle?.matches("[data-submenu-toggle]")) return;

    this.setMenuLayerInteractive(toggle, true);
    toggle.setAttribute("aria-expanded", "false");
    submenu.hidden = true;
    toggle.focus();
  }

  // While a submenu is open, the links beside its toggle are inert and the toggle is hidden from
  // assistive technology, so focus and reading stay in the submenu that covers them.
  setMenuLayerInteractive(toggle, isInteractive) {
    const item = toggle.closest("li");
    const list = item?.parentElement;

    if (!item || !list) return;

    [...list.children].forEach((listItem) => {
      if (listItem !== item) listItem.inert = !isInteractive;
    });

    if (isInteractive) {
      toggle.removeAttribute("aria-hidden");
      toggle.removeAttribute("tabindex");
    } else {
      toggle.setAttribute("aria-hidden", "true");
      toggle.setAttribute("tabindex", "-1");
    }
  }

  resetSubmenus() {
    this.panel.querySelectorAll("[data-submenu-toggle]").forEach((toggle) => {
      toggle.setAttribute("aria-expanded", "false");
      toggle.removeAttribute("aria-hidden");
      toggle.removeAttribute("tabindex");
    });
    this.panel.querySelectorAll(".mobile-menu-submenu").forEach((submenu) => {
      submenu.hidden = true;
    });
    this.panel.querySelectorAll("[inert]").forEach((element) => {
      element.inert = false;
    });
  }
}

customElements.define("ks-mobile-menu", KsMobileMenu);


/*
  Collapsible panel. Wraps a <details> with a
  .collapse-details class and a .collapse-summary, and animates its height when it opens and
  closes. With data-collapse-mobile (footer columns), it is closed below 1200px and open from
  1200px, following the screen width.
*/
class KsCollapse extends HTMLElement {
  static durationMs = 250;

  connectedCallback() {
    this.details = this.querySelector(".collapse-details");
    this.summary = this.querySelector(".collapse-summary");

    if (!this.details || !this.summary) return;

    this.controller = new AbortController();
    const { signal } = this.controller;
    this.reduceMotionQuery = window.matchMedia("(prefers-reduced-motion: reduce)");
    this.desktopQuery = window.matchMedia("(min-width: 1200px)");

    this.summary.addEventListener("click", (event) => this.onSummaryClick(event), { signal });

    if (this.hasAttribute("data-collapse-mobile")) {
      this.desktopQuery.addEventListener("change", () => {
        this.finishAnimation?.();
        this.syncResponsiveState();
      }, { signal });
      this.syncResponsiveState();
    }
  }

  disconnectedCallback() {
    this.controller?.abort();
    this.finishAnimation?.();
  }

  syncResponsiveState() {
    this.details.open = this.desktopQuery.matches;
  }

  onSummaryClick(event) {
    event.preventDefault();

    if (this.finishAnimation) return;

    const isOpen = this.details.open;

    if (this.reduceMotionQuery.matches) {
      this.details.open = !isOpen;
      return;
    }

    const startHeight = this.details.offsetHeight;

    if (!isOpen) this.details.open = true;

    const endHeight = isOpen ? this.summary.offsetHeight : this.details.scrollHeight;

    this.details.style.height = `${startHeight}px`;
    this.details.style.overflow = "hidden";
    window.requestAnimationFrame(() => {
      this.details.style.height = `${endHeight}px`;
    });

    const onTransitionEnd = (transitionEvent) => {
      if (transitionEvent.target === this.details && transitionEvent.propertyName === "height") {
        this.finishAnimation();
      }
    };

    // Runs once, on transitionend or after a timeout if the transition does not fire.
    this.finishAnimation = () => {
      if (isOpen) this.details.open = false;

      this.details.style.height = "";
      this.details.style.overflow = "";
      this.details.removeEventListener("transitionend", onTransitionEnd);
      window.clearTimeout(timer);
      this.finishAnimation = null;
    };

    this.details.addEventListener("transitionend", onTransitionEnd);
    const timer = window.setTimeout(this.finishAnimation, KsCollapse.durationMs + 100);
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
  slides out first. Focus returns to the button that opened it, and the page does not scroll
  while it is open.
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
    if (!this.dialog.classList.contains("drawer")) return 0;
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return 0;

    const duration = window.getComputedStyle(this.dialog).getPropertyValue("--dialog-transition-duration").trim();
    const value = Number.parseFloat(duration);

    if (!Number.isFinite(value) || value < 0) return KsDialog.closeDurationMs;

    return duration.endsWith("ms") ? value : value * 1000;
  }
}

customElements.define("ks-dialog", KsDialog);


/*
  Listing filters, sort orders, and pages without reloading (catalog/listing/product-list.tpl).
  Filter checkboxes (data-facets-url), links with
  data-facets-link (active filter chips, Clear all, sort options, page links), and the price
  filter load their URL with PrestaShop's from-xhr parameter. PrestaShop then answers with JSON
  holding each part of the listing rendered again, and this element puts them in its containers:
    rendered_products_top   -> [data-facets-top]       (catalog/_partials/products-top.tpl)
    rendered_active_filters -> [data-facets-active]    (ps_facetedsearch active-filters.tpl)
    rendered_products       -> [data-facets-products]  (catalog/_partials/products.tpl)
    rendered_facets         -> [data-facets-groups]    (ps_facetedsearch facets.tpl)
  The Filters drawer stays open while filtering, and closed filter groups stay closed. The address
  bar follows each change, so Back and Forward work. When a request fails, the page loads normally.
*/
class KsFacets extends HTMLElement {
  connectedCallback() {
    this.controller = new AbortController();
    const { signal } = this.controller;

    // Each option and link carries a URL built from the results on screen. While new results
    // load, those URLs would undo the change in progress, so options and links wait for them.
    this.addEventListener("click", (event) => {
      if (!this.isLoading || this.isModifiedClick(event)) return;
      if (!event.target.closest("input[data-facets-url], a[data-facets-link]")) return;

      event.preventDefault();
      event.stopPropagation();
    }, { capture: true, signal });

    this.addEventListener("click", (event) => {
      const link = event.target.closest("a[data-facets-link]");

      if (!link || this.isModifiedClick(event)) return;

      event.preventDefault();
      const inDialog = Boolean(link.closest("dialog"));

      this.load(link.href, {
        scroll: !inDialog,
        focus: (root) => (inDialog ? root.querySelector("[data-facets-groups] .facet-summary") : null),
      });
    }, { signal });

    // Filter options are checkboxes (or radios) carrying the URL that turns them on or off.
    this.addEventListener("change", (event) => {
      const input = event.target.closest("input[data-facets-url]");

      if (!input) return;

      const option = input.dataset.facetsOption;

      this.load(input.dataset.facetsUrl, {
        focus: (root) => [...root.querySelectorAll("input[data-facets-option]")]
          .find((element) => element.dataset.facetsOption === option),
      });
    }, { signal });

    // Marks this page's history entry, so Back to it loads it in place too.
    window.history.replaceState({ ...window.history.state, ksFacets: true }, "");
    window.addEventListener("popstate", (event) => {
      if (event.state?.ksFacets) this.load(window.location.href, { push: false });
    }, { signal });
  }

  disconnectedCallback() {
    this.controller?.abort();
    this.request?.abort();
  }

  get isLoading() {
    return Boolean(this.request);
  }

  // A click that opens the link in a new tab or window, which the browser handles
  isModifiedClick(event) {
    return event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey;
  }

  /*
    Loads a listing URL in place. Options: push (add a history entry, default true), scroll (bring
    the top of the listing into view), and focus (a function that receives this element and
    returns the element to focus once the new content is in).
  */
  async load(url, { push = true, scroll = false, focus = null } = {}) {
    const pageUrl = new URL(url, window.location.href);
    pageUrl.searchParams.delete("from-xhr");
    const requestUrl = new URL(pageUrl);
    requestUrl.searchParams.set("from-xhr", "1");

    this.request?.abort();
    const request = new AbortController();
    this.request = request;
    this.setBusy(true);

    try {
      const response = await fetch(requestUrl, {
        headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
        signal: request.signal,
      });

      if (!response.ok) throw new Error(`Listing request failed: ${response.status}`);

      this.render(await response.json());

      if (push) window.history.pushState({ ksFacets: true }, "", pageUrl);
      if (scroll && this.getBoundingClientRect().top < 0) {
        const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
        this.scrollIntoView({ behavior: reduceMotion ? "auto" : "smooth", block: "start" });
      }

      const focusTarget = focus?.(this) || (scroll ? this.querySelector("[data-facets-products]") : null);
      focusTarget?.focus({ preventScroll: !scroll });
    } catch (error) {
      if (error.name === "AbortError") return;

      window.location.assign(pageUrl);
    } finally {
      if (this.request === request) {
        this.request = null;
        this.setBusy(false);
      }
    }
  }

  render(data) {
    const closedGroups = [...this.querySelectorAll("ks-collapse.facet")]
      .filter((group) => !group.querySelector("details")?.open)
      .map((group) => group.dataset.facet);

    this.fill("[data-facets-top]", data.rendered_products_top);
    this.fill("[data-facets-active]", data.rendered_active_filters);
    this.fill("[data-facets-products]", data.rendered_products);
    this.fill("[data-facets-groups]", data.rendered_facets);

    this.querySelectorAll("ks-collapse.facet").forEach((group) => {
      if (closedGroups.includes(group.dataset.facet)) group.querySelector("details").open = false;
    });

    // PrestaShop builds the new URLs from the request URL, so they carry from-xhr too.
    ["href", "data-url", "data-facets-url"].forEach((attribute) => {
      this.querySelectorAll(`[${attribute}*='from-xhr']`).forEach((element) => {
        const cleanUrl = new URL(element.getAttribute(attribute), window.location.href);
        cleanUrl.searchParams.delete("from-xhr");
        element.setAttribute(attribute, cleanUrl.href);
      });
    });

    const total = Number(data.pagination?.total_items ?? 0);
    const showButton = this.querySelector("[data-facets-show]");

    if (showButton) {
      showButton.textContent = total === 1
        ? showButton.dataset.labelOne
        : showButton.dataset.labelOther.replace("%count%", total);
    }

    this.querySelector("ks-dialog")?.syncTriggers();

    const status = this.querySelector("[data-facets-status]");

    if (status) status.textContent = this.querySelector("[data-facets-count]")?.textContent.trim() ?? "";
  }

  fill(selector, html) {
    const container = this.querySelector(selector);

    if (container && typeof html === "string") container.innerHTML = html;
  }

  setBusy(isBusy) {
    this.querySelector("[data-facets-products]")?.setAttribute("aria-busy", String(isBusy));
  }
}

customElements.define("ks-facets", KsFacets);


/*
  Price filter in the Filters drawer (the theme's ps_facetedsearch facets.tpl). ps_facetedsearch
  filters prices through the q parameter: the URL without a price filter (data-url) plus
  "<label>-<unit>-<min>-<max>", such as "Price-$-20-40". On submit this builds that URL from the
  From and To fields (kept within data-min and data-max; the whole range removes the filter) and
  loads it through <ks-facets>.
*/
class KsPriceFilter extends HTMLElement {
  connectedCallback() {
    this.form = this.querySelector("form");

    if (!this.form) return;

    this.controller = new AbortController();
    this.form.addEventListener("submit", (event) => {
      event.preventDefault();
      this.apply();
    }, { signal: this.controller.signal });
  }

  disconnectedCallback() {
    this.controller?.abort();
  }

  readNumber(name, fallback) {
    const value = this.form.elements[name]?.value.trim().replace(",", ".") ?? "";
    const number = Number(value);

    return value === "" || !Number.isFinite(number) ? fallback : number;
  }

  apply() {
    const facets = this.closest("ks-facets");

    // Its URL comes from the results on screen, like the other filters (see <ks-facets>).
    if (facets?.isLoading) return;

    const rangeMin = Number(this.dataset.min);
    const rangeMax = Number(this.dataset.max);
    const clamp = (value) => Math.min(rangeMax, Math.max(rangeMin, value));
    let min = clamp(Math.floor(this.readNumber("min", rangeMin)));
    let max = clamp(Math.ceil(this.readNumber("max", rangeMax)));

    if (min > max) [min, max] = [max, min];

    const url = new URL(this.dataset.url, window.location.href);

    if (min > rangeMin || max < rangeMax) {
      const filter = `${this.dataset.label}-${this.dataset.unit}-${min}-${max}`;
      url.searchParams.set("q", [url.searchParams.get("q"), filter].filter(Boolean).join("/"));
    }

    url.searchParams.delete("page");

    if (!facets) {
      window.location.assign(url);
      return;
    }

    facets.load(url.href, { focus: (root) => root.querySelector("ks-price-filter .facets-price-apply") });
  }
}

customElements.define("ks-price-filter", KsPriceFilter);
