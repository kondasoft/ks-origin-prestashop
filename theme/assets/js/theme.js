/*
  KS Origin storefront script

  PrestaShop loads assets/js/theme.js on every storefront page. The theme does not load
  PrestaShop's themes/core.js (see _partials/javascript.tpl), so this file uses no jQuery and no
  `prestashop` object.

  Components that keep their own state are custom elements prefixed with ks-. Each one sets
  itself up in connectedCallback and cleans up in disconnectedCallback.
*/


/*
  Desktop header menu (_partials/header-menu.tpl), ported from KS Origin for Shopify.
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
