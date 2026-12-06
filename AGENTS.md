# KS Origin Agent Instructions

KS Origin is KondaSoft's free PrestaShop theme. It must work as a standalone storefront and serve as the shared foundation for KondaSoft's premium PrestaShop themes.

## Local context

- Read `.agents.local.md` at the repository root if it exists. It is ignored by Git and holds supplemental collaboration preferences and machine-specific context.

## References

- Use Shopify KS Origin as the reference for storefront behavior, merchant customization, responsive design, and coding conventions, and KS Origin for WooCommerce as an example of adapting it to another platform. Adapt features to PrestaShop's own templates, modules, and hooks; Shopify feature parity is a case-by-case decision.
- Hummingbird, PrestaShop's default theme (`themes/hummingbird/` in a PrestaShop install), is a reference for what PrestaShop provides: the variables each template receives, the hooks it calls, the Smarty block names, and how module overrides work. Do not copy its markup, Bootstrap classes, or assets.

## PrestaShop

- Put distributable theme files under `theme/`. The theme's folder name and the `name` in `theme/config/theme.yml` are both `ks-origin`.
- KS Origin is a standalone theme with no parent and no CSS framework. Write plain, mobile-first CSS and JavaScript without a build step, and use the `600px` and `1200px` breakpoints of the Shopify reference.
- Page templates extend `page.tpl` (or `customer/page.tpl` in My account), which extends `layouts/layout-full-width.tpl`. Keep the block names `page_title` and `page_content`: module front pages extend these templates and fill those blocks.
- PrestaShop needs more templates than its validator checks: page controllers also load `customer/password-*.tpl`, `customer/discount.tpl`, `catalog/manufacturers.tpl`, `catalog/suppliers.tpl`, `errors/410.tpl`, `errors/maintenance.tpl`, and `errors/restricted-country.tpl`, and core uses `layouts/layout-error.tpl`, `layouts/layout-content-only.tpl`, and `_partials/notifications.tpl`. A missing template is a 500 error. Before removing or renaming a template, search `controllers/front` and the installed modules for it.
- The storefront loads only the CSS and JavaScript the theme allows. PrestaShop and modules register their assets on every page; `_partials/stylesheets.tpl` and `_partials/javascript.tpl` print only the asset ids and JavaScript variables in their allowlists (at first only the theme's own `theme.css` and `theme.js`). When building a part of the storefront that uses a module, either write its styles and behavior in the theme or add the module's asset ids to the allowlist with the reason. `themes/core.js` (`corejs`) and the `prestashop` variable are not allowed yet; decide on them when building the product, cart, and checkout.
- PrestaShop's `themes/core.js` finds elements by `js-` classes (for example `.js-product-add-to-cart`, `.js-cart-detailed-totals`). Use those classes where core behavior is needed.
- Module default templates were written for the Classic theme and use Bootstrap 4 classes. Override the templates of the modules the theme uses in `theme/modules/<module>/`, with the module's file path.
- To render a module's data with the theme's own markup at a fixed place, use `{widget_block name='<module>'}…{/widget_block}` (as `_partials/header.tpl` does with ps_mainmenu, once, passing the links to the desktop and mobile menus). Inside the block, each top-level key of the module's `getWidgetVariables()` result becomes a variable; these are not always the variable names of the module's own template (ps_mainmenu's tree root gives `$children`, not `$menu`). When the theme renders a module this way, exclude the module from the hook it is also attached to, with `{hook h='…' excl='…'}`.
- Changes to `config/theme.yml` take effect only after enabling the theme again (`bin/console prestashop:theme:enable ks-origin`): PrestaShop keeps a copy in `config/themes/ks-origin/shop1.json`. Enabling replaces the shop's image types with the ones in `theme.yml`, without generating the files for a new type (regenerate them in Design > Image settings). In the console, enabling fails when it has to install or disable a module, for lack of a language context; enabling the active theme again always disables its `ks_origin` module first, so it fails there. Enable from a script that boots the admin kernel and sets the default language on the language context builder first.
- Keep catalog data, prices, stock, cart, and checkout under PrestaShop's control. Prefer core hooks and module template overrides over custom PHP.
- Merchant settings that the Shopify reference keeps in section or theme settings go in the theme's own module, `ks_origin`, in `theme/dependencies/modules/ks_origin/` (PrestaShop themes have no settings of their own). It stores them with `Configuration` (keys prefixed `KS_ORIGIN_`, one value per language for text and links), edits them with `HelperForm` in `getContent()`, and renders through hooks listed under `global_settings.hooks.modules_to_hook` in `theme.yml`, with templates in its `views/templates/hook/` styled by `theme.css`. Validate every submitted value, and give links only `http(s)://` or `/` URLs. The local `ps/modules/ks_origin` links to it. After changing its `install()` (hooks, default settings), reset the module (`bin/console prestashop:module reset ks_origin`).
- Give each template, CSS, and JavaScript file a short comment describing what it owns. Comments describe what the code does; don't cite the Shopify or WooCommerce themes it was adapted from.

## Local workflow and checks

- Follow `README.md` to run the local shop with `npm run dev` on port `8084`. The ignored `ps/` install links `ps/themes/ks-origin` to `theme/`. Keep local PrestaShop files, database content, and credentials out of theme changes and packages.
- Use PHP 8.5 (`/opt/homebrew/opt/php@8.5/bin/php` locally) for PrestaShop commands: PrestaShop 9.2 does not support newer PHP. `bin/console` needs `-d memory_limit=1G`.
- Run targeted checks for the files changed, and validate edited YAML. Do not run automated browser testing unless explicitly requested or strictly necessary to diagnose an issue.
