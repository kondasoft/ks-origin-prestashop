/*
  Product page script (catalog/product.tpl), loaded on product pages (config/theme.yml).

  When the shopper chooses another option (group[...] in .js-product-variants), it asks
  PrestaShop's product refresh (index.php?controller=product&action=refresh) for that
  combination and loads the combination's page from the product_url it returns, so the price,
  stock status, images, and Add to cart follow the choice. (A group[...] URL doesn't work: the
  product page redirects to its canonical URL without it.) Without the script, the options still
  choose the combination added to the cart.
*/

document.addEventListener("change", async (event) => {
  const input = event.target;

  if (!(input instanceof HTMLInputElement || input instanceof HTMLSelectElement)) return;
  if (!input.name.startsWith("group[") || !input.closest(".js-product-variants")) return;

  const form = input.form;
  const url = new URL(form.dataset.refreshUrl, window.location.href);
  url.searchParams.set("id_product", form.elements.id_product.value);
  url.searchParams.set("action", "refresh");
  url.searchParams.set("ajax", "1");

  form.setAttribute("aria-busy", "true");

  try {
    const response = await fetch(url, {
      method: "POST",
      body: new FormData(form),
      headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
    });
    const data = await response.json();

    if (!data.product_url) throw new Error("No product_url");

    window.location.assign(data.product_url);
  } catch {
    form.removeAttribute("aria-busy");
  }
});
