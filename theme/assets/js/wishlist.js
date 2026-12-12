/*
  Wishlist shortcuts and account actions. blockwishlist supplies the customer's saved
  combinations and handles writes. Keep customer data out of cached product card markup.

  A customer with one list (the module creates it on first use) saves and removes with one
  click; with several lists, the dialog asks which one. Guests get the dialog's sign-in link.
  Buttons show the new state at once and go back if the module refuses the change.
  Card hearts stand for the product: they show as saved when any of its combinations is in a
  list, and removing it from a list removes every combination saved there. The product page's
  button stands for the chosen combination.
*/
(() => {
  const dialog = document.querySelector("#wishlist-dialog");
  if (!dialog) return;

  const modal = dialog.closest("ks-dialog");
  const choices = dialog.querySelector("[data-wishlist-choices]");
  const status = dialog.querySelector('[role="status"]');
  const login = dialog.querySelector("[data-wishlist-login]");
  const announcer = document.querySelector("[data-wishlist-announcer]");
  const manager = document.querySelector("[data-wishlist-manager]");
  const view = document.querySelector("[data-wishlist-view]");
  // Keys are "list:product:combination".
  const saved = new Set((window.productsAlreadyTagged || []).map((item) =>
    item.id_wishlist + ":" + item.id_product + ":" + item.id_product_attribute
  ));
  // The customer's lists ({ id, name }), from the page.
  let lists = JSON.parse(dialog.querySelector("[data-wishlist-lists]")?.textContent || "[]");
  let firstList = null;
  // Products with a change in progress, so a second click waits for the first.
  const pending = new Set();
  let busy = false;

  // PrestaShop follows `back` after sign-in only as a full URL: it reads a path as a controller name.
  function signInUrl(back) {
    const url = new URL(login.href);
    url.searchParams.set("back", new URL(back, location.href).href);
    return url.href;
  }

  // Guests go to sign-in first, then to their lists (the module's page doesn't return them there).
  if (login) {
    document.querySelectorAll("[data-wishlist-link]").forEach((link) => {
      link.href = signInUrl(link.href);
    });
  }

  // The saved keys for a button's product, in one list or in any.
  function savedKeys(button, list = null) {
    const { wishlistProduct, attribute } = button.dataset;
    const anyCombination = button.classList.contains("wishlist-heart");
    return [...saved].filter((key) => {
      const [savedList, product, combination] = key.split(":");
      return (list === null || savedList === String(list))
        && product === wishlistProduct
        && (anyCombination || combination === attribute);
    });
  }

  function announce(message) {
    if (!announcer || !message) return;
    announcer.textContent = "";
    window.setTimeout(() => { announcer.textContent = message; }, 100);
  }

  function refresh() {
    const count = new Set([...saved].map((key) => key.slice(key.indexOf(":") + 1))).size;
    document.querySelectorAll(".wishlist-count-badge").forEach((badge) => {
      badge.dataset.itemCount = String(count);
      badge.textContent = String(count);
    });
    document.querySelectorAll("ks-wishlist-button").forEach((element) => element.update());
  }

  class KsWishlistButton extends HTMLElement {
    connectedCallback() {
      this.button = this.querySelector("button");
      this.update();
    }

    update() {
      const active = savedKeys(this.button).length > 0;
      const label = active ? dialog.dataset.saved : dialog.dataset.save;
      this.button.classList.toggle("is-saved", active);
      this.button.setAttribute("aria-label", label + " – " + this.button.dataset.name);
      const text = this.button.querySelector("span");
      if (text) text.textContent = label;
    }
  }

  customElements.define("ks-wishlist-button", KsWishlistButton);
  refresh();

  async function request(action, params = {}) {
    const body = new URLSearchParams({ action, ajax: "1" });
    for (const [key, value] of Object.entries(params)) body.set("params[" + key + "]", value);
    const response = await fetch(dialog.dataset.action, { method: "POST", body });
    if (!response.ok) throw new Error(dialog.dataset.error);
    const data = await response.json().catch(() => null);
    if (!data || (!data.success && !Array.isArray(data.wishlists))) {
      throw new Error(data?.message || dialog.dataset.error);
    }
    return data;
  }

  function showError(button, message) {
    choices?.replaceChildren();
    status.textContent = message;
    modal.open(button);
  }

  // The list a customer without one saves to: the module creates it, once for concurrent clicks.
  function createFirstList() {
    firstList ??= request("getAllWishlist").then(({ wishlists }) => {
      lists = wishlists.map((list) => ({ id: list.id_wishlist, name: list.name }));
      return lists[0].id;
    }).catch((error) => {
      firstList = null;
      throw error;
    });
    return firstList;
  }

  function select(button) {
    if (!choices) {
      login.href = signInUrl(location.href);
      modal.open(button);
      return;
    }

    if (lists.length <= 1) {
      change(button, lists[0]?.id ?? null);
      return;
    }

    choices.replaceChildren(...lists.map((list) => {
      const option = document.createElement("button");
      option.type = "button";
      option.className = "btn btn-text-outline";
      const action = savedKeys(button, list.id).length ? dialog.dataset.remove : dialog.dataset.add;
      option.textContent = action + " – " + list.name;
      option.addEventListener("click", () => change(button, list.id));
      return option;
    }));
    status.textContent = "";
    modal.open(button);
  }

  // Adds the button's combination to the list (null: the first list, created now), or removes
  // its saved keys there. The buttons change first; a refused change puts them back.
  async function change(button, list) {
    const { wishlistProduct, attribute } = button.dataset;
    if (pending.has(wishlistProduct)) return;
    pending.add(wishlistProduct);

    const removing = list === null ? [] : savedKeys(button, list);
    let added = null;
    if (removing.length) {
      removing.forEach((key) => saved.delete(key));
    } else {
      added = (list ?? "new") + ":" + wishlistProduct + ":" + attribute;
      saved.add(added);
    }
    refresh();
    modal.close();

    try {
      let data;
      if (list === null) {
        list = await createFirstList();
        saved.delete(added);
        added = list + ":" + wishlistProduct + ":" + attribute;
        saved.add(added);
      }
      if (added) {
        data = await request("addProductToWishlist", {
          idWishList: list, id_product: wishlistProduct, id_product_attribute: attribute, quantity: 1,
        });
      } else {
        while (removing.length) {
          const [, product, combination] = removing[0].split(":");
          data = await request("deleteProductFromWishlist", {
            idWishList: list, id_product: product, id_product_attribute: combination,
          });
          removing.shift();
        }
      }
      if (manager || view) {
        location.reload();
        return;
      }
      announce(data.message);
    } catch (error) {
      if (added) saved.delete(added);
      removing.forEach((key) => saved.add(key));
      refresh();
      showError(button, error.message);
    } finally {
      pending.delete(wishlistProduct);
    }
  }

  document.addEventListener("click", (event) => {
    const button = event.target.closest("[data-wishlist-product]");
    if (button) select(button);
  });

  async function manage(button, action, params, alert) {
    if (busy) return;
    busy = true;
    button.disabled = true;
    alert.hidden = true;
    try {
      await request(action, params);
      location.reload();
    } catch (error) {
      alert.textContent = error.message;
      alert.hidden = false;
      button.disabled = false;
      busy = false;
    }
  }

  // The account page's forms: create, delete, and the rename dialog's form (its Save button is
  // in the dialog's footer, outside the form).
  manager?.addEventListener("submit", (event) => {
    const form = event.target;
    event.preventDefault();
    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) return;
    const params = {};
    if (form.dataset.list) params.idWishList = form.dataset.list;
    const input = form.elements.namedItem("name");
    if (input) {
      input.value = input.value.trim();
      if (!form.reportValidity()) return;
      params.name = input.value;
    }
    const alert = form.querySelector('[role="alert"]') || manager.querySelector('[role="alert"]');
    manage(event.submitter || form.querySelector("button"), form.dataset.action, params, alert);
  });

  // Rename buttons open the rename dialog (ks-dialog) with their list's name.
  manager?.addEventListener("click", (event) => {
    const button = event.target.closest("[data-rename-list]");
    if (!button) return;
    const form = manager.querySelector("[data-wishlist-rename]");
    form.dataset.list = button.dataset.renameList;
    form.elements.namedItem("name").value = button.dataset.name;
    form.querySelector('[role="alert"]').hidden = true;
  });

  view?.addEventListener("click", (event) => {
    const button = event.target.closest("[data-remove-list]");
    if (!button) return;
    manage(button, "deleteProductFromWishlist", {
      idWishList: button.dataset.removeList,
      id_product: button.dataset.product,
      id_product_attribute: button.dataset.attribute,
    }, view.parentElement.querySelector('[role="alert"]'));
  });

  // A restored page may predate changes made from another list or product.
  window.addEventListener("pageshow", (event) => {
    if (event.persisted && choices) location.reload();
  });
})();
