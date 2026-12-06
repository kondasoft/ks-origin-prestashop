/*
  KS Origin listing script

  PrestaShop loads assets/js/listing.js on the product listing pages (category, search, new
  products, best sellers, prices drop, brand, and supplier; config/theme.yml), after theme.js,
  whose <ks-dialog> and <ks-collapse> the Filters drawer uses.
*/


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

    this.syncClearLink();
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
      if (scroll) {
        const topOffset = parseFloat(getComputedStyle(this).scrollMarginTop) || 0;

        if (this.getBoundingClientRect().top < topOffset) {
          const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
          this.scrollIntoView({ behavior: reduceMotion ? "auto" : "smooth", block: "start" });
        }
      }

      const focusTarget = focus?.(this) || (scroll ? this.querySelector("[data-facets-products]") : null);
      focusTarget?.focus({ preventScroll: true });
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
    ["href", "data-url", "data-facets-url", "data-clear-url"].forEach((attribute) => {
      this.querySelectorAll(`[${attribute}*='from-xhr']`).forEach((element) => {
        const cleanUrl = new URL(element.getAttribute(attribute), window.location.href);
        cleanUrl.searchParams.delete("from-xhr");
        element.setAttribute(attribute, cleanUrl.href);
      });
    });

    this.syncClearLink();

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

  syncClearLink() {
    const clearLink = this.querySelector("[data-facets-clear]");
    const clearUrl = this.querySelector("[data-clear-url]")?.dataset.clearUrl ?? "";

    if (!clearLink) return;

    clearLink.hidden = !clearUrl;
    if (clearUrl) clearLink.href = clearUrl;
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
  "<label>-<unit>-<min>-<max>", such as "Price-$-20-40". Keeps the From/To number inputs and
  paired range sliders in step (never letting the thumbs cross), and loads the updated URL through
  <ks-facets> when a field or slider commits its change.
*/
class KsPriceFilter extends HTMLElement {
  connectedCallback() {
    this.form = this.querySelector("form");
    this.minInput = this.querySelector('[data-price-input="min"]');
    this.maxInput = this.querySelector('[data-price-input="max"]');
    this.minRange = this.querySelector('[data-price-range="min"]');
    this.maxRange = this.querySelector('[data-price-range="max"]');

    if (!this.form) return;

    this.controller = new AbortController();
    const { signal } = this.controller;

    this.form.addEventListener("input", (event) => {
      if (event.target.type !== "number" && event.target.type !== "range") return;

      this.sync(event.target.dataset.priceRange || null, event.target.type === "range");
    }, { signal });

    this.form.addEventListener("change", (event) => {
      if (event.target.type !== "number" && event.target.type !== "range") return;

      this.sync(event.target.dataset.priceRange || null, event.target.type === "range");
      this.apply(event.target);
    }, { signal });

    this.form.addEventListener("submit", (event) => {
      event.preventDefault();
      this.sync();
      this.apply(document.activeElement);
    }, { signal });

    this.sync();
  }

  disconnectedCallback() {
    this.controller?.abort();
  }

  readNumber(input, fallback) {
    const value = input?.value.trim().replace(",", ".") ?? "";
    const number = Number(value);

    return value === "" || !Number.isFinite(number) ? fallback : number;
  }

  // Clamps both bounds to data-min..data-max, keeps the sliders from crossing, and copies a
  // dragged slider's value to its number field (empty at the range's edge).
  sync(activeRange = null, updateNumberInputs = false) {
    const rangeMin = Number(this.dataset.min);
    const rangeMax = Number(this.dataset.max);

    if (!Number.isFinite(rangeMin) || !Number.isFinite(rangeMax) || rangeMax <= rangeMin) return;

    const clamp = (value) => Math.min(rangeMax, Math.max(rangeMin, value));
    let min = clamp(Math.floor(this.readNumber(activeRange === "min" ? this.minRange : this.minInput, rangeMin)));
    let max = clamp(Math.ceil(this.readNumber(activeRange === "max" ? this.maxRange : this.maxInput, rangeMax)));

    if (min > max) {
      if (activeRange === "min") {
        max = min;
      } else {
        min = max;
      }
    }

    if (this.minRange && this.maxRange) {
      this.minRange.min = String(rangeMin);
      this.minRange.max = String(max);
      this.minRange.value = String(min);

      this.maxRange.min = String(min);
      this.maxRange.max = String(rangeMax);
      this.maxRange.value = String(max);
    }

    if (updateNumberInputs && activeRange === "min" && this.minInput) {
      this.minInput.value = min <= rangeMin ? "" : String(min);
    }

    if (updateNumberInputs && activeRange === "max" && this.maxInput) {
      this.maxInput.value = max >= rangeMax ? "" : String(max);
    }
  }

  focusSelector(target) {
    if (target?.dataset?.priceRange) return `ks-price-filter [data-price-range="${target.dataset.priceRange}"]`;
    if (target?.dataset?.priceInput) return `ks-price-filter [data-price-input="${target.dataset.priceInput}"]`;

    return "ks-price-filter [data-price-input=\"min\"]";
  }

  apply(target = null) {
    const facets = this.closest("ks-facets");

    // Its URL comes from the results on screen, like the other filters (see <ks-facets>).
    if (facets?.isLoading) return;

    const rangeMin = Number(this.dataset.min);
    const rangeMax = Number(this.dataset.max);
    const clamp = (value) => Math.min(rangeMax, Math.max(rangeMin, value));
    let min = clamp(Math.floor(this.readNumber(this.minInput, rangeMin)));
    let max = clamp(Math.ceil(this.readNumber(this.maxInput, rangeMax)));

    if (min > max) [min, max] = [max, min];

    const url = new URL(this.dataset.url, window.location.href);

    if (min > rangeMin || max < rangeMax) {
      const filter = `${this.dataset.label}-${this.dataset.unit}-${min}-${max}`;
      url.searchParams.set("q", [url.searchParams.get("q"), filter].filter(Boolean).join("/"));
    }

    url.searchParams.delete("page");

    if (url.href === window.location.href) return;

    if (!facets) {
      window.location.assign(url);
      return;
    }

    const selector = this.focusSelector(target);
    facets.load(url.href, { focus: (root) => root.querySelector(selector) });
  }
}

customElements.define("ks-price-filter", KsPriceFilter);
