# KS Origin for PrestaShop

KS Origin is KondaSoft's free starter theme. This repository is its PrestaShop version, the
counterpart of [KS Origin for Shopify](https://github.com/kondasoft/ks-origin) and
[KS Origin for WooCommerce](https://github.com/kondasoft/ks-origin-woocommerce). It is a
standalone theme written in plain Smarty, CSS, and JavaScript, with no CSS framework and no build
step.

[View the live demo](https://ks-origin-ps.kondasoft.com/)

> [!NOTE]
> **Download coming soon.** We are giving the theme its last touches, and a download will be
> available here soon. Until then, you can run it from source (see [Local development](#local-development)).

## Requirements

- PrestaShop 9.2
- PHP 8.1 to 8.5 (PrestaShop 9.2 does not support newer versions)

## How a PrestaShop theme is put together

- A theme is a folder in `themes/` with a `config/theme.yml` that names it. The folder name must
  match the `name` in `theme.yml`.
- Pages are [Smarty](https://www.smarty.net/) templates (`.tpl`) in `templates/`. Each page
  controller renders one template, such as `catalog/product.tpl`. Page templates extend
  `page.tpl`, which extends a layout in `templates/layouts/`, so the head, header, and footer are
  written once.
- Modules (header search, menus, footer links, and so on) render their own templates into
  **hooks**, named places in the page such as `displayTop` or `displayFooter`. A theme can
  override a module's template in `modules/<module>/...`.
- A theme has no settings that merchants can edit; modules store those. KS Origin ships its own
  modules in `theme/dependencies/modules/`. Installing the theme from its zip copies them to
  `modules/`, and enabling the theme installs them.
  - `ks_origin` holds the theme-wide settings (**Modules → KS Origin → Configure**): the product
    cards (image shape, alignment, border, brand, swatches, button) and the footer's
    description, payment icons, and credits. On install, it also fills in footer
    defaults in other modules when the shop has none yet: placeholder social links
    (ps_socialfollow) and a "Legal" link block (ps_linklist).
  - Each block that merchants place on pages is a module of its own, such as
    `ks_announcementbar`, the announcement bar above the header (**Modules → KS Announcement
    bar → Configure**), and `ks_hero`, the full-width image with a heading and buttons at the top
    of the homepage (**Modules → KS Hero → Configure**). Merchants show, hide, and move them in
    **Design → Positions**. KS Hero saves its images in `img/ks_hero/`, in several widths for
    `srcset`, because PrestaShop resizes only product, category, brand, and supplier images.
- The homepage shows the modules on the `displayHome` hook, in their order there. Enabling the
  theme puts only the theme's own homepage modules on it.
- The footer's link columns are the ps_linklist link blocks on the `displayFooter` hook, and the
  links in its bottom row are those on `displayFooterAfter` (**Design → Link List**). Its first
  column shows the store details from **Shop Parameters → Contact → Stores**.
- Product listings get their filters from the Faceted search module (ps_facetedsearch). Its
  filter templates set which filters show on which categories and pages (**Modules → Faceted
  search → Configure**); a category without a template shows no Filters button. The theme draws
  the filters in a Filters drawer and loads filtered, sorted, and other pages without reloading.
- PrestaShop always registers `assets/css/theme.css` and `assets/js/theme.js`; the theme adds its
  other stylesheets and scripts in `config/theme.yml` (`assets`), for every page or for some
  pages. Its own `themes/core.js` (jQuery and the `prestashop` object) is registered too, but the
  theme doesn't print it (see `_partials/javascript.tpl`).
- When a theme is enabled, PrestaShop validates it and saves a copy of `theme.yml` in
  `config/themes/<theme>/`. Changes to `theme.yml` take effect only after enabling the theme
  again.

## Local development

The theme lives in [`theme/`](theme/). To work on it, link that folder into the `themes/` folder of
any PrestaShop 9.2 install, and each of the theme's modules into `modules/`, then enable the
theme in **Design → Theme & Logo**:

```sh
ln -s "$PWD/theme" /path/to/prestashop/themes/ks-origin
for module in $(ls theme/dependencies/modules); do
  ln -s ../themes/ks-origin/dependencies/modules/$module /path/to/prestashop/modules/$module
done
```

From the command line, install the modules before enabling the theme: enabling installs missing
modules, which fails in the console.

```sh
for module in $(ls themes/ks-origin/dependencies/modules); do
  php bin/console prestashop:module install $module
done
php bin/console prestashop:theme:enable ks-origin
```

For theme work, set **Advanced Parameters → Performance** to recompile templates when files change,
turn off the Smarty cache, and turn off **Combine, Compress and Cache** for CSS and JavaScript.
That last setting writes bundled files into the active theme's `assets/cache/` folder.

### KondaSoft's local setup

`npm run dev` (or `./start.sh`) runs the setup KondaSoft uses: a PrestaShop install in the
Git-ignored `ps/` folder, served by PHP's built-in server on port 8084 with Homebrew's `php@8.5`,
with MySQL on `127.0.0.1:3307`. Errors are written to `.dev-server.log`. PHP's built-in server has
no URL rewriting, so the shop's friendly URLs are turned off.

## License

The bundled [Assistant](https://github.com/hafontia/Assistant) font is licensed under the
[SIL Open Font License 1.1](theme/assets/fonts/assistant/OFL.txt).
