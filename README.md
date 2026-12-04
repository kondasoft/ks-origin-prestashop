# KS Origin for PrestaShop

KS Origin is KondaSoft's free starter theme. This repository is its PrestaShop version, the
counterpart of [KS Origin for Shopify](https://github.com/kondasoft/ks-origin) and
[KS Origin for WooCommerce](https://github.com/kondasoft/ks-origin-woocommerce).

> [!NOTE]
> **Status: early development (0.1.0).** For now KS Origin is a child theme of Hummingbird,
> PrestaShop's default theme: it adds nothing of its own yet and is not ready for a store.

## Requirements

- PrestaShop 9.2
- PHP 8.1 to 8.5 (PrestaShop 9.2 does not support newer versions)

## How a PrestaShop theme is put together

- A theme is a folder in `themes/` with a `config/theme.yml` that names it. The folder name must
  match the `name` in `theme.yml`.
- Pages are [Smarty](https://www.smarty.net/) templates (`.tpl`) in `templates/`. Modules (header
  search, menus, footer links, and so on) render their own templates into **hooks**, named places
  in the page such as `displayTop` or `displayFooter`. A theme can override a module's template in
  `modules/<module>/...`.
- A **child theme** sets `parent:` in `theme.yml`. Any template, asset, or setting it doesn't have
  comes from the parent, so a child theme can start with a single file and take over templates one
  at a time.

## Local development

The theme lives in [`theme/`](theme/). To work on it, link that folder into the `themes/` folder of
any PrestaShop 9.2 install, then enable it in **Design → Theme & Logo** (or with
`php bin/console prestashop:theme:enable ks-origin`):

```sh
ln -s "$PWD/theme" /path/to/prestashop/themes/ks-origin
```

For theme work, set **Advanced Parameters → Performance** to recompile templates when files change,
turn off the Smarty cache, and turn off **Combine, Compress and Cache** for CSS and JavaScript.
That last setting writes bundled files into the active theme's `assets/cache/` folder.

### KondaSoft's local setup

`npm run dev` (or `./start.sh`) runs the setup KondaSoft uses: a PrestaShop install in the
Git-ignored `ps/` folder, served by PHP's built-in server on port 8084 with Homebrew's `php@8.5`,
with MySQL on `127.0.0.1:3307`. Errors are written to `.dev-server.log`. PHP's built-in server has
no URL rewriting, so the shop's friendly URLs are turned off.
