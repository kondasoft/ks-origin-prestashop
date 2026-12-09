/*
  Product page script (catalog/product.tpl), loaded on product pages (config/theme.yml).

  - <ks-product-gallery> and <ks-product-gallery-viewer>: the images and their full-screen viewer
    (catalog/_partials/product-cover-thumbnails.tpl and product-images-modal.tpl).
  - Options: when the shopper chooses another option, PrestaShop's product refresh renders the
    page's parts for that combination (price, images, stock status and Add to cart, ...), which
    replace the current ones without loading the page (KsProductRefresh). Without the script, the
    options still choose the combination added to the cart.
  - <ks-product-options>: the filled block that slides to the chosen option button.
  - <ks-mail-alert-form>: the back-in-stock alert of a sold-out combination (ps_emailalerts).

  Add to cart and Buy it now are in cart.js.
*/


/*
  Gallery: one image at a time in a frame (.product-gallery-stage), moved by the previous and next
  buttons, the thumbnails, the arrow keys while the frame has focus, and touch swipes. Next to each
  other, images slide; further apart (a distant thumbnail, or from the last back to the first), the
  new image fades in. The expand button, or a click on the image, opens the viewer on the image
  shown. A custom element, so a gallery rendered again (by the product refresh) sets itself up.
*/
class KsProductGallery extends HTMLElement {
  static swipeThreshold = 40;

  connectedCallback() {
    this.stage = this.querySelector("[data-gallery-stage]");
    this.track = this.querySelector("[data-gallery-track]");
    this.slides = Array.from(this.querySelectorAll("[data-gallery-slide]"));
    this.thumbnailList = this.querySelector("[data-gallery-thumbnails]");
    this.thumbnails = Array.from(this.querySelectorAll("[data-gallery-thumbnail]"));
    this.counter = this.querySelector("[data-gallery-counter]");
    this.status = this.querySelector("[data-gallery-status]");
    this.viewer = this.querySelector("ks-product-gallery-viewer");
    this.expandButton = this.querySelector("[data-viewer-open]");

    if (!this.stage || !this.track || !this.slides.length) return;

    this.currentIndex = Math.max(0, this.slides.findIndex((slide) => slide.classList.contains("is-active")));
    this.thumbnailWindowStart = 0;
    this.swipe = null;
    this.controller = new AbortController();

    const { signal } = this.controller;

    this.addEventListener("click", (event) => this.onClick(event), { signal });
    this.stage.addEventListener("keydown", (event) => this.onKeydown(event), { signal });
    this.stage.addEventListener("pointerdown", (event) => this.onPointerDown(event), { signal });
    this.stage.addEventListener("pointerup", (event) => this.onPointerEnd(event), { signal });
    this.stage.addEventListener("pointercancel", (event) => this.onPointerEnd(event), { signal });

    if (this.thumbnailList) {
      this.resizeObserver = new ResizeObserver(() => this.scrollActiveThumbnail(false));
      this.resizeObserver.observe(this.thumbnailList);
    }
  }

  disconnectedCallback() {
    this.controller?.abort();
    this.resizeObserver?.disconnect();
  }

  onClick(event) {
    // The viewer's dialog is inside the gallery and handles its own clicks.
    const dialog = event.target.closest("dialog");

    if (dialog && this.contains(dialog)) return;

    if (event.target.closest("[data-gallery-previous]")) {
      this.showImage(this.currentIndex - 1);
      return;
    }

    if (event.target.closest("[data-gallery-next]")) {
      this.showImage(this.currentIndex + 1);
      return;
    }

    if (event.target.closest("[data-viewer-open]")) {
      this.viewer?.open(this.expandButton);
      return;
    }

    const thumbnail = event.target.closest("[data-gallery-thumbnail]");

    if (thumbnail) {
      this.showImage(Number.parseInt(thumbnail.dataset.index, 10));
      return;
    }

    this.openViewerFromImage(event);
  }

  openViewerFromImage(event) {
    if (!this.viewer || !this.expandButton || !event.target.closest("[data-gallery-slide]")) return;

    // A touch swipe can still end in a click on the image, which must not open the viewer.
    if (Math.hypot(event.clientX - this.pointerDownX, event.clientY - this.pointerDownY) > 10) return;

    // The expand button stands in as the trigger, so focus returns to it when the viewer closes.
    this.viewer.open(this.expandButton);
  }

  onKeydown(event) {
    if (event.target !== this.stage || (event.key !== "ArrowLeft" && event.key !== "ArrowRight")) return;

    event.preventDefault();
    this.showImage(event.key === "ArrowRight" ? this.currentIndex + 1 : this.currentIndex - 1);
  }

  // Touch and pen swipes; touch-action: pan-y on the stage leaves vertical scrolling to the page.
  onPointerDown(event) {
    if (!event.isPrimary) return;

    this.pointerDownX = event.clientX;
    this.pointerDownY = event.clientY;

    if (event.pointerType === "mouse" || this.slides.length < 2 || event.target.closest("button, a")) return;

    this.swipe = { id: event.pointerId, x: event.clientX, y: event.clientY };
    this.stage.setPointerCapture(event.pointerId);
  }

  onPointerEnd(event) {
    if (!this.swipe || event.pointerId !== this.swipe.id) return;

    const distanceX = event.clientX - this.swipe.x;
    const distanceY = event.clientY - this.swipe.y;

    this.swipe = null;

    if (
      event.type === "pointercancel"
      || Math.abs(distanceX) < KsProductGallery.swipeThreshold
      || Math.abs(distanceX) <= Math.abs(distanceY)
    ) {
      return;
    }

    this.showImage(distanceX < 0 ? this.currentIndex + 1 : this.currentIndex - 1);
  }

  showImage(index, announce = true) {
    if (this.slides.length < 2) return;

    const nextIndex = (index + this.slides.length) % this.slides.length;
    const hasChanged = nextIndex !== this.currentIndex;
    const isJump = hasChanged && Math.abs(nextIndex - this.currentIndex) > 1;

    this.currentIndex = nextIndex;

    if (isJump) {
      // Moves the track without its transition, then fades the new image in.
      this.track.classList.add("is-jumping");
      this.track.style.transform = `translateX(-${nextIndex * 100}%)`;
      // Reading layout commits the transform before the transition comes back.
      void this.track.offsetWidth;
      this.track.classList.remove("is-jumping");
      this.fadeIn(this.slides[nextIndex]);
    } else {
      this.track.style.transform = `translateX(-${nextIndex * 100}%)`;
    }

    this.slides.forEach((slide, slideIndex) => {
      const isActive = slideIndex === nextIndex;

      slide.classList.toggle("is-active", isActive);
      slide.inert = !isActive;

      if (isActive) {
        slide.removeAttribute("aria-hidden");
      } else {
        slide.setAttribute("aria-hidden", "true");
      }
    });

    this.thumbnails.forEach((thumbnail, thumbnailIndex) => {
      if (thumbnailIndex === nextIndex) {
        thumbnail.setAttribute("aria-current", "true");
      } else {
        thumbnail.removeAttribute("aria-current");
      }
    });

    if (this.counter) this.counter.textContent = `${nextIndex + 1} / ${this.slides.length}`;
    if (hasChanged) this.scrollActiveThumbnail(true);

    if (announce && hasChanged && this.status) {
      this.status.textContent = this.status.dataset.template
        .replace("[index]", String(nextIndex + 1))
        .replace("[count]", String(this.slides.length));
    }
  }

  showImageById(imageId, announce = true) {
    const index = this.slides.findIndex((slide) => slide.dataset.imageId === String(imageId));

    if (index !== -1) this.showImage(index, announce);
  }

  fadeIn(slide) {
    slide.classList.remove("is-entering");
    // Reading layout restarts the animation when the same image fades in again.
    void slide.offsetWidth;
    slide.classList.add("is-entering");
    slide.addEventListener("animationend", () => slide.classList.remove("is-entering"), {
      once: true,
      signal: this.controller.signal,
    });
  }

  // Keeps the current thumbnail in view with a neighbour showing on each side, so shoppers see
  // there are more, and scrolls only when the current one would leave that window.
  scrollActiveThumbnail(animate) {
    const list = this.thumbnailList;

    if (!list || list.scrollWidth <= list.clientWidth) return;

    const item = this.thumbnails[0].parentElement;
    const gap = Number.parseFloat(getComputedStyle(list).columnGap) || 0;
    const visibleCount = Math.max(1, Math.floor((list.clientWidth + gap) / (item.offsetWidth + gap)));
    const lastIndex = this.thumbnails.length - 1;
    const maxWindowStart = Math.max(0, this.thumbnails.length - visibleCount);
    const previousWindowStart = this.thumbnailWindowStart;

    if (this.currentIndex <= this.thumbnailWindowStart) {
      this.thumbnailWindowStart = this.currentIndex - 1;
    } else if (this.currentIndex >= this.thumbnailWindowStart + visibleCount - 1) {
      this.thumbnailWindowStart = this.currentIndex < lastIndex
        ? this.currentIndex - visibleCount + 2
        : this.currentIndex - visibleCount + 1;
    }

    this.thumbnailWindowStart = Math.max(0, Math.min(this.thumbnailWindowStart, maxWindowStart));

    if (animate && this.thumbnailWindowStart === previousWindowStart) return;

    const firstVisible = this.thumbnails[this.thumbnailWindowStart].parentElement;

    list.scrollTo({
      left: firstVisible.offsetLeft - list.firstElementChild.offsetLeft,
      behavior: animate ? "smooth" : "instant",
    });
  }
}

customElements.define("ks-product-gallery", KsProductGallery);


/*
  Full-screen viewer, in the gallery's <ks-dialog>. The gallery opens it on the image it shows: it
  loads that image first (the expand button shows a spinner after 150ms), then opens the dialog.
  Shoppers swipe (the track scrolls natively) or use the buttons, arrow keys, and thumbnails, which
  switch at once and fade the new image in. A click on an image zooms it to twice its fitted size
  in a frame that scrolls; the mouse pans it. When it closes, the gallery shows the viewer's image.
*/
class KsProductGalleryViewer extends HTMLElement {
  static preloadTimeoutMs = 4000;

  connectedCallback() {
    this.dialog = this.closest("dialog");
    this.dialogElement = this.closest("ks-dialog");
    this.gallery = this.closest("ks-product-gallery");
    this.track = this.querySelector("[data-viewer-track]");
    this.slides = Array.from(this.querySelectorAll("[data-viewer-slide]"));
    this.thumbnails = Array.from(this.querySelectorAll("[data-viewer-thumbnail]"));
    this.counter = this.querySelector("[data-viewer-counter]");
    this.status = this.querySelector("[data-viewer-status]");

    if (!this.dialog || !this.dialogElement || !this.track || !this.slides.length) return;

    this.currentIndex = 0;
    this.openRequest = 0;
    this.controller = new AbortController();

    const { signal } = this.controller;

    this.addEventListener("click", (event) => this.onClick(event), { signal });
    this.addEventListener("pointermove", (event) => this.onPointerMove(event), { signal });
    this.dialog.addEventListener("keydown", (event) => this.onKeydown(event), { signal });
    this.dialog.addEventListener("close", () => this.onClose(), { signal });
    this.track.addEventListener("scroll", () => this.onScroll(), { passive: true, signal });
    window.addEventListener("resize", () => this.onResize(), { signal });
  }

  disconnectedCallback() {
    this.controller?.abort();
    this.openRequest += 1;
    this.cancelPreload();
    cancelAnimationFrame(this.scrollFrame);
  }

  async open(trigger) {
    if (!this.controller || this.dialog.open || trigger.getAttribute("aria-busy") === "true") return;

    const imageId = this.getGalleryImageId();
    const index = Math.max(0, this.slides.findIndex((slide) => slide.dataset.imageId === imageId));
    const image = this.slides[index].querySelector("img");
    const requestId = ++this.openRequest;

    this.preloadTrigger = trigger;
    this.loadingTimer = window.setTimeout(() => trigger.classList.add("is-loading"), 150);
    trigger.setAttribute("aria-busy", "true");
    image.loading = "eager";
    this.preloadController = new AbortController();

    await Promise.race([
      this.waitForImage(image, this.preloadController.signal),
      new Promise((resolve) => window.setTimeout(resolve, KsProductGalleryViewer.preloadTimeoutMs)),
    ]);

    if (requestId !== this.openRequest) return;

    this.cancelPreload();

    if (this.dialog.open || !trigger.isConnected) return;

    // A swipe may have moved the gallery while the image loaded.
    if (this.getGalleryImageId() !== imageId) {
      this.open(trigger);
      return;
    }

    this.setCurrent(index, false);
    this.dialogElement.open(trigger);
    this.show(index, false);
  }

  getGalleryImageId() {
    return this.gallery?.querySelector("[data-gallery-slide].is-active")?.dataset.imageId;
  }

  async waitForImage(image, signal) {
    if (!image.complete) {
      await new Promise((resolve) => {
        image.addEventListener("load", resolve, { once: true, signal });
        image.addEventListener("error", resolve, { once: true, signal });
      });
    }

    try {
      await image.decode();
    } catch {
      // A failed decode still lets the browser show the loaded image.
    }
  }

  cancelPreload() {
    this.preloadController?.abort();
    window.clearTimeout(this.loadingTimer);
    this.preloadTrigger?.classList.remove("is-loading");
    this.preloadTrigger?.removeAttribute("aria-busy");
    this.preloadTrigger = null;
  }

  // The close button, Escape, and script closes alike.
  onClose() {
    this.openRequest += 1;
    this.resetZoom();
    cancelAnimationFrame(this.scrollFrame);
    this.gallery?.showImageById(this.slides[this.currentIndex].dataset.imageId, false);
  }

  onClick(event) {
    if (event.target.closest("[data-viewer-previous]")) {
      this.show(this.currentIndex - 1);
      return;
    }

    if (event.target.closest("[data-viewer-next]")) {
      this.show(this.currentIndex + 1);
      return;
    }

    const thumbnail = event.target.closest("[data-viewer-thumbnail]");

    if (thumbnail) {
      this.show(Number.parseInt(thumbnail.dataset.index, 10));
      return;
    }

    const zoomButton = event.target.closest("[data-viewer-zoom]");

    if (zoomButton) this.toggleZoom(zoomButton, event);
  }

  onKeydown(event) {
    if ((event.key !== "ArrowLeft" && event.key !== "ArrowRight") || this.slides.length < 2) return;

    event.preventDefault();
    this.show(event.key === "ArrowRight" ? this.currentIndex + 1 : this.currentIndex - 1);
  }

  onResize() {
    if (!this.dialog.open) return;

    this.resetZoom();
    this.show(this.currentIndex, false);
  }

  // Swipes scroll the track natively; the image that settles in view becomes the current one.
  onScroll() {
    cancelAnimationFrame(this.scrollFrame);
    this.scrollFrame = requestAnimationFrame(() => {
      if (!this.track.clientWidth) return;

      const index = Math.round(Math.abs(this.track.scrollLeft) / this.track.clientWidth);

      if (index !== this.currentIndex && this.slides[index]) this.setCurrent(index);
    });
  }

  onPointerMove(event) {
    const frame = event.pointerType === "mouse" && event.target.closest("[data-viewer-frame].is-zoomed");

    if (frame) this.panTo(frame, event.clientX, event.clientY);
  }

  show(index, animate = true) {
    const nextIndex = (index + this.slides.length) % this.slides.length;
    const nextSlide = this.slides[nextIndex];
    const canAnimate = animate && !KsProductGalleryViewer.prefersReducedMotion();

    this.resetZoom();
    this.slides.forEach((slide) => slide.classList.remove("is-entering"));
    this.track.scrollTo({ left: nextSlide.offsetLeft, behavior: "instant" });

    if (canAnimate) {
      // Reading layout restarts the animation when the same image fades in again.
      void nextSlide.offsetWidth;
      nextSlide.classList.add("is-entering");
      nextSlide.addEventListener("animationend", () => nextSlide.classList.remove("is-entering"), {
        once: true,
        signal: this.controller.signal,
      });
    }

    this.setCurrent(nextIndex, canAnimate);
  }

  setCurrent(index, animate = !KsProductGalleryViewer.prefersReducedMotion()) {
    const hasChanged = index !== this.currentIndex;

    this.currentIndex = index;
    this.slides.forEach((slide, slideIndex) => {
      slide.inert = slideIndex !== index;
    });

    if (this.counter) this.counter.textContent = `${index + 1} / ${this.slides.length}`;

    this.thumbnails.forEach((thumbnail, thumbnailIndex) => {
      if (thumbnailIndex === index) {
        thumbnail.setAttribute("aria-current", "true");
        this.scrollThumbnailIntoView(thumbnail, animate);
      } else {
        thumbnail.removeAttribute("aria-current");
      }
    });

    if (hasChanged && this.status) {
      this.status.textContent = this.status.dataset.template
        .replace("[index]", String(index + 1))
        .replace("[count]", String(this.slides.length));
    }
  }

  scrollThumbnailIntoView(thumbnail, animate) {
    const list = thumbnail.closest("[data-viewer-thumbnails]");

    if (!list || list.scrollWidth <= list.clientWidth) return;

    const item = thumbnail.parentElement;

    list.scrollTo({
      left: item.offsetLeft - list.firstElementChild.offsetLeft - (list.clientWidth - item.offsetWidth) / 2,
      behavior: animate ? "smooth" : "instant",
    });
  }

  toggleZoom(button, event) {
    const frame = button.closest("[data-viewer-frame]");

    if (frame.classList.contains("is-zoomed")) {
      this.resetZoom();
      return;
    }

    // The image's own shape, read from the loaded file (zoom_default keeps the photo's shape).
    const image = button.querySelector("img");
    const ratio = image.naturalWidth && image.naturalHeight ? image.naturalWidth / image.naturalHeight : 1;
    const fittedWidth = Math.min(frame.clientWidth, frame.clientHeight * ratio);
    const zoomWidth = Math.round(fittedWidth * 2);

    image.sizes = `${zoomWidth}px`;
    button.style.width = `${zoomWidth}px`;
    button.style.height = `${Math.round(zoomWidth / ratio)}px`;
    button.setAttribute("aria-pressed", "true");
    frame.classList.add("is-zoomed");
    this.track.classList.add("is-locked");

    // Keyboard activation reports no pointer position, so it zooms toward the center.
    const bounds = frame.getBoundingClientRect();
    const hasPointer = event.detail !== 0;

    this.panTo(
      frame,
      hasPointer ? event.clientX : bounds.left + bounds.width / 2,
      hasPointer ? event.clientY : bounds.top + bounds.height / 2,
    );
  }

  panTo(frame, clientX, clientY) {
    const bounds = frame.getBoundingClientRect();
    const ratioX = Math.min(Math.max((clientX - bounds.left) / bounds.width, 0), 1);
    const ratioY = Math.min(Math.max((clientY - bounds.top) / bounds.height, 0), 1);

    frame.scrollLeft = ratioX * (frame.scrollWidth - frame.clientWidth);
    frame.scrollTop = ratioY * (frame.scrollHeight - frame.clientHeight);
  }

  resetZoom() {
    this.track?.classList.remove("is-locked");
    this.querySelectorAll("[data-viewer-frame].is-zoomed").forEach((frame) => {
      const button = frame.querySelector("[data-viewer-zoom]");

      frame.classList.remove("is-zoomed");
      frame.scrollTo(0, 0);
      button.style.removeProperty("width");
      button.style.removeProperty("height");
      button.querySelector("img").sizes = "100vw";
      button.setAttribute("aria-pressed", "false");
    });
  }

  static prefersReducedMotion() {
    return window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  }
}

customElements.define("ks-product-gallery-viewer", KsProductGalleryViewer);


/*
  Options (catalog/_partials/product-variants.tpl): in each group of buttons (data-button-group),
  moves the filled block behind the buttons (CSS ::before) onto the chosen one. It slides only when
  the shopper chooses (data-indicator-ready), never on load, on a resize, or when the fonts load.
*/
class KsProductOptions extends HTMLElement {
  connectedCallback() {
    this.controller = new AbortController();
    this.addEventListener("change", (event) => {
      if (event.target.matches('input[type="radio"]')) this.updateIndicators(true);
    }, { signal: this.controller.signal });

    this.frame = requestAnimationFrame(() => this.updateIndicators());
    // The buttons move when the options' width changes or the fonts finish loading.
    this.resizeObserver = new ResizeObserver(() => this.updateIndicators());
    this.resizeObserver.observe(this);
    document.fonts?.ready.then(() => this.isConnected && this.updateIndicators());
  }

  disconnectedCallback() {
    this.controller?.abort();
    this.resizeObserver?.disconnect();
    cancelAnimationFrame(this.frame);
  }

  updateIndicators(animate = false) {
    this.querySelectorAll("[data-button-group]").forEach((group) => {
      const chosen = group.querySelector(".product-variant-button:has(input:checked)");

      // Slide only from a block already in place: the first choice has no starting position.
      group.toggleAttribute(
        "data-indicator-ready",
        animate && Boolean(chosen) && group.hasAttribute("data-active-indicator"),
      );

      if (!chosen) {
        delete group.dataset.activeIndicator;
        return;
      }

      group.style.setProperty("--option-active-left", `${chosen.offsetLeft}px`);
      group.style.setProperty("--option-active-top", `${chosen.offsetTop}px`);
      group.style.setProperty("--option-active-width", `${chosen.offsetWidth}px`);
      group.style.setProperty("--option-active-height", `${chosen.offsetHeight}px`);
      group.dataset.activeIndicator = "";
    });
  }
}

customElements.define("ks-product-options", KsProductOptions);


/*
  Options: when the shopper chooses another option (group[...] in .js-product-variants), PrestaShop's
  product refresh (the form's data-refresh-url with action=refresh) renders the page's parts for
  that combination: each replaces the part with the same js- class (KsProductRefresh.parts). The
  options themselves stay, so focus and the sliding block stay with them: they take the chosen
  values and legends of the new ones (PrestaShop can choose another value in a group when a
  combination doesn't exist), and each button's and swatch's sold-out state (is-unavailable and its
  hidden text, which depend on the other groups' choices); they are replaced only when the new ones
  differ in shape. Open panels
  stay open. The address becomes the combination's URL, and document gets a ks:product-updated
  event with the refresh's data.

  A newer choice cancels the request in progress. When the refresh fails, the page loads the
  combination's URL when it has one.
*/
const KsProductRefresh = {
  parts: {
    product_prices: ".js-product-prices",
    product_cover_thumbnails: ".js-images-container",
    product_customization: ".js-product-customization",
    product_details: ".js-product-details",
    product_discounts: ".js-product-discounts",
    product_add_to_cart: ".js-product-add-to-cart",
    product_additional_info: ".js-product-additional-info",
    product_flags: ".js-product-flags",
  },

  controller: null,

  async refresh(form) {
    const url = new URL(form.dataset.refreshUrl, window.location.href);

    url.searchParams.set("id_product", form.elements.id_product.value);
    url.searchParams.set("action", "refresh");
    url.searchParams.set("ajax", "1");

    this.controller?.abort();
    const controller = new AbortController();

    this.controller = controller;
    form.setAttribute("aria-busy", "true");

    let data = null;

    try {
      const response = await fetch(url, {
        method: "POST",
        body: new FormData(form),
        headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
        signal: controller.signal,
      });

      data = await response.json();

      if (!data.product_url) throw new Error("No product_url");

      this.update(form.closest(".js-product-container") || document, data);
      window.history.replaceState(window.history.state, "", data.product_url);
      document.dispatchEvent(new CustomEvent("ks:product-updated", { detail: data }));
    } catch (error) {
      if (error.name === "AbortError") return;
      if (data?.product_url) window.location.assign(data.product_url);
    } finally {
      if (this.controller === controller) {
        this.controller = null;
        form.removeAttribute("aria-busy");
      }
    }
  },

  update(container, data) {
    Object.entries(this.parts).forEach(([key, selector]) => {
      const current = container.querySelector(selector);
      const next = this.parse(data[key], selector);

      if (!current || !next) return;

      // Keep the panels (such as the data sheet) the shopper opened.
      const openStates = Array.from(current.querySelectorAll("details"), (details) => details.open);

      next.querySelectorAll("details").forEach((details, index) => {
        if (index < openStates.length) details.open = openStates[index];
      });
      current.replaceWith(next);
    });

    this.updateOptions(container, data.product_variants);
  },

  updateOptions(container, html) {
    const current = container.querySelector(".js-product-variants");
    const next = this.parse(html, ".js-product-variants");

    if (!current || !next) return;

    const currentFields = Array.from(current.querySelectorAll("input, select"));
    const nextFields = Array.from(next.querySelectorAll("input, select"));
    const shape = (field) => `${field.name}|${field.tagName === "SELECT"
      ? Array.from(field.options, (option) => option.value).join(",")
      : field.value}`;
    const sameShape = currentFields.length === nextFields.length
      && currentFields.every((field, index) => shape(field) === shape(nextFields[index]));

    if (!sameShape) {
      const focused = currentFields.find((field) => field === document.activeElement);

      current.replaceWith(next);

      if (focused) {
        Array.from(next.querySelectorAll("input, select"))
          .find((field) => field.name === focused.name && (field.tagName === "SELECT" || field.value === focused.value))
          ?.focus();
      }
      return;
    }

    nextFields.forEach((nextField, index) => {
      const field = currentFields[index];

      if (field.type === "radio") {
        field.checked = nextField.hasAttribute("checked");
        this.updateOptionLabel(field.closest("label"), nextField.closest("label"));
      } else if (field.tagName === "SELECT") {
        const selected = nextField.querySelector("option[selected]");

        if (selected) field.value = selected.value;
      }
    });

    const nextLegends = next.querySelectorAll(".product-variant-legend");

    current.querySelectorAll(".product-variant-legend").forEach((legend, index) => {
      if (nextLegends[index]) legend.innerHTML = nextLegends[index].innerHTML;
    });
    current.updateIndicators?.(true);
  },

  // Gives an option's label the new one's classes and content, keeping its own input.
  updateOptionLabel(label, nextLabel) {
    if (!label || !nextLabel) return;

    label.className = nextLabel.className;
    Array.from(label.childNodes).forEach((node) => {
      if (node.nodeName !== "INPUT") node.remove();
    });
    Array.from(nextLabel.childNodes).forEach((node) => {
      if (node.nodeName !== "INPUT") label.append(node);
    });
  },

  // The element matching selector in a part's HTML, or null when the part is empty
  parse(html, selector) {
    if (typeof html !== "string" || !html.trim()) return null;

    const template = document.createElement("template");

    template.innerHTML = html;

    return template.content.querySelector(selector);
  },
};

document.addEventListener("change", (event) => {
  const input = event.target;

  if (!(input instanceof HTMLInputElement || input instanceof HTMLSelectElement)) return;
  if (!input.name.startsWith("group[") || !input.closest(".js-product-variants") || !input.form) return;

  KsProductRefresh.refresh(input.form);
});


/*
  Back-in-stock alert (ps_emailalerts, theme/modules/ps_emailalerts/views/templates/hook/
  product.tpl), shown while the chosen combination is sold out. It sits inside the Add to cart
  form, so its button sends the alert itself, as does Enter in its email field: it checks the
  email and the GDPR consent, posts the product, combination, and email to the module's add action
  (data-url), which answers with { error, message }, and shows the message. Once the alert is set,
  only the message stays. With psgdpr's consent checkbox, it also logs the consent, with the data
  the checkbox carries, as psgdpr does when a form is sent. The product refresh renders it again
  for each combination.
*/
class KsMailAlertForm extends HTMLElement {
  connectedCallback() {
    this.controller = new AbortController();
    const { signal } = this.controller;

    this.email = this.querySelector("[data-mail-alert-email]");
    this.submitButton = this.querySelector("[data-mail-alert-submit]");
    this.message = this.querySelector("[data-mail-alert-message]");

    this.submitButton?.addEventListener("click", () => this.send(), { signal });
    this.email?.addEventListener("keydown", (event) => {
      if (event.key !== "Enter") return;
      event.preventDefault();
      this.send();
    }, { signal });
  }

  disconnectedCallback() {
    this.controller?.abort();
  }

  async send() {
    const consent = this.querySelector(".gdpr_consent");
    const consentBox = consent?.querySelector('input[type="checkbox"]');

    if (this.email && !this.email.reportValidity()) return;
    if (consentBox && !consentBox.reportValidity()) return;

    const body = new URLSearchParams({
      id_product: this.dataset.idProduct,
      id_product_attribute: this.dataset.idProductAttribute,
      customer_email: this.email?.value.trim() || "",
    });

    this.submitButton.disabled = true;

    try {
      const response = await fetch(this.dataset.url, {
        method: "POST",
        body,
        headers: { "X-Requested-With": "XMLHttpRequest" },
      });
      const result = JSON.parse(await response.text());

      this.showMessage(result.message, !result.error);

      if (!result.error) {
        this.querySelectorAll("[data-mail-alert-hide]").forEach((element) => {
          element.hidden = true;
        });
        if (consent) this.logConsent(consent);
      }
    } catch {
      this.showMessage(this.dataset.errorMessage || "", false);
    } finally {
      this.submitButton.disabled = false;
    }
  }

  showMessage(text, success) {
    if (!this.message || !text) return;

    this.message.textContent = text;
    this.message.classList.toggle("alert-success", success);
    this.message.classList.toggle("alert-error", !success);
    this.message.hidden = false;
  }

  logConsent(consent) {
    const { logUrl, idModule, idCustomer, customerToken, idGuest, guestToken } = consent.dataset;

    if (!logUrl) return;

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
  }
}

customElements.define("ks-mail-alert-form", KsMailAlertForm);
