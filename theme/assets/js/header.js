/*
  KS Origin header script

  The desktop menu and the mobile menu of the site header (_partials/header.tpl). PrestaShop loads
  it on every page, after theme.js (config/theme.yml).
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
    document.querySelectorAll(".header-banner, .header-nav-row, .header-nav-full-width, #main, .footer-before, .footer").forEach((element) => {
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

    if (list.matches(".mobile-menu-list")) {
      const secondaryList = this.panel.querySelector(".mobile-menu-secondary-list");

      if (secondaryList) secondaryList.inert = !isInteractive;
    }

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
  Sticky and reveal header behavior (_partials/header.tpl).
  Keeps --header-height updated on <html> for sticky elements below the header. When
  data-header-behavior is "reveal", hides the header while scrolling down past its height and
  reveals it on scroll up (staying visible while a menu or keyboard focus is inside the header).
*/
(() => {
  const header = document.querySelector(".header[data-header-behavior]");

  if (!header) return;

  const behavior = header.dataset.headerBehavior;

  if (behavior !== "sticky" && behavior !== "reveal") return;

  const updateHeight = () => {
    document.documentElement.style.setProperty("--header-height", `${header.offsetHeight}px`);
  };

  updateHeight();

  if ("ResizeObserver" in window) {
    new ResizeObserver(updateHeight).observe(header);
  } else {
    window.addEventListener("resize", updateHeight, { passive: true });
  }

  if (behavior !== "reveal") return;

  let previousScrollY = window.scrollY;
  let frame = null;

  const updateVisibility = () => {
    frame = null;
    const currentScrollY = window.scrollY;

    if (currentScrollY <= 0) {
      header.classList.remove("header-hidden");
      previousScrollY = 0;
      return;
    }

    const delta = currentScrollY - previousScrollY;

    if (Math.abs(delta) < 6) return;

    const menuOpen = document.body.getAttribute("data-header-menu-open") === "true"
      || Boolean(header.querySelector('ks-mobile-menu[data-open="true"]'));
    const hasKeyboardFocus = header.contains(document.activeElement)
      && Boolean(document.activeElement?.matches(":focus-visible"));
    const shouldHide = delta > 0
      && currentScrollY > header.offsetHeight
      && !menuOpen
      && !hasKeyboardFocus;

    header.classList.toggle("header-hidden", shouldHide);
    previousScrollY = currentScrollY;
  };

  window.addEventListener("scroll", () => {
    if (frame === null) frame = window.requestAnimationFrame(updateVisibility);
  }, { passive: true });

  header.addEventListener("focusin", () => {
    header.classList.remove("header-hidden");
  });
})();
