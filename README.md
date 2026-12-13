# KS Origin for PrestaShop

KS Origin is KondaSoft's free starter theme. This repository is its PrestaShop version, the
counterpart of [KS Origin for Shopify](https://github.com/kondasoft/ks-origin) and
[KS Origin for WooCommerce](https://github.com/kondasoft/ks-origin-woocommerce). It is a
standalone theme written in plain Smarty, CSS, and JavaScript, with no CSS framework and no build
step.

[![KS Origin storefront home page](.github/screenshot.png)](https://ks-origin-ps.kondasoft.com/)

[View the live demo](https://ks-origin-ps.kondasoft.com/) ·
[Download free on kondasoft.com](https://www.kondasoft.com/themes/prestashop/ks-origin-prestashop/)

## Requirements

- PrestaShop 9.2
- PHP 8.1 to 8.5 (PrestaShop 9.2 does not support newer versions)

## Install KS Origin

1. Download the free, ready-to-install theme ZIP from
   [kondasoft.com](https://www.kondasoft.com/themes/prestashop/ks-origin-prestashop/) (free
   KondaSoft account required), or build it from source with `npm run build`, and leave it zipped
   for upload. Do not upload GitHub's Source code archives, which contain the whole repository.
2. In the PrestaShop back office, open **Design → Theme & Logo → Add new theme**, upload the ZIP
   from your computer, and save.
3. In **Design → Theme & Logo**, choose **Use this theme** on KS Origin. Activation enables the
   bundled modules and applies the theme's image types and hook positions.
4. Go to **Modules → Module Manager**, find **KS Origin**, and click **Configure** to set up the
   header, product cards, and footer. Configure the individual block modules there, then arrange
   the homepage modules under **Design → Positions**.
5. If existing product or category thumbnails need the new sizes, regenerate the affected
   thumbnails under **Design → Image Settings**.

## Update KS Origin

1. Read the [changelog](CHANGELOG.md) for version-specific steps. Back up your shop files and
   database, and apply the update to a staging copy first.
2. Extract the release ZIP locally. Using SFTP or your host's file manager, copy the theme files
   into `themes/ks-origin/`, keeping `config/theme.yml` directly inside that theme folder.
   Copy the folders under `dependencies/modules/` from the ZIP to the shop's `modules/` directory.
   The **Add new theme** screen is for first installs.
3. Keep the existing module installations and uploaded images. If the new release includes a
   module migration, run that module's upgrade as directed in the release notes. Resetting or
   uninstalling a block module can delete its settings, blocks, and uploaded media.
4. If the release notes call for reapplying theme configuration, record your custom hook
   positions before reactivating the theme, then verify them under **Design → Positions**.
5. Clear the cache under **Advanced Parameters → Performance**. Check that your storefront,
   customized blocks, cart, and checkout still work before updating the live shop.

## How the theme works

- **Templates.** Each page is a [Smarty](https://www.smarty.net/) template in `templates/`
  (the product page is `catalog/product.tpl`). All pages share one layout, so the head, header,
  and footer are written once.
- **Modules and hooks.** PrestaShop modules (search, menu, newsletter, footer links) print their
  content into hooks, named places in the page such as `displayHome` for the homepage. The theme
  gives the modules it uses its own markup by overriding their templates in `modules/`.
- **The theme's own modules.** A PrestaShop theme has no settings of its own, so KS Origin ships
  modules in `dependencies/modules/`, installed with the theme:
  - **KS Origin** holds the theme-wide settings: header, product cards, and footer
    (**Modules → KS Origin → Configure**).
  - Each section has a module: announcement bar, hero, featured products, categories, image with
    text, video with text, columns, and rich text. Each one holds a list of blocks that you add,
    reorder, and place on the homepage or on product, category, and CMS pages.
- **Arranging the store.** Reorder the homepage sections in **Design → Positions** (the
  `displayHome` hook). Edit the menu in **Modules → Main menu**, the footer links in
  **Design → Link List**, and the product filters in **Modules → Faceted search**.
- **Settings file.** `config/theme.yml` names the theme, lists its modules, and sets which
  stylesheets and scripts load on which pages. PrestaShop reads it when the theme is enabled, so
  enable the theme again after changing it.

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

To build a clean installable archive (`build/ks-origin.zip`) from `theme/`:

```sh
npm run build
```

### KondaSoft's local setup

`npm run dev` (or `./start.sh`) runs the setup KondaSoft uses: a PrestaShop install in the
Git-ignored `ps/` folder, served by PHP's built-in server on port 8084 with Homebrew's `php@8.5`,
with MySQL on `127.0.0.1:3307`. Errors are written to `.dev-server.log`. PHP's built-in server has
no URL rewriting, so the shop's friendly URLs are turned off.

## License

KondaSoft's original theme and module code is released under the [MIT License](LICENSE).
The bundled fonts are licensed under the SIL Open Font License 1.1. Each font's license is in
its folder under [`theme/assets/fonts/`](theme/assets/fonts/). Payment brand logos are the
trademarks of their respective owners.
