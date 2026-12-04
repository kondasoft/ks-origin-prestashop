# KS Origin Agent Instructions

KS Origin is KondaSoft's free PrestaShop theme. It must work as a standalone storefront and serve as the shared foundation for KondaSoft's premium PrestaShop themes.

## Local context

- Read `.agents.local.md` at the repository root if it exists. It is ignored by Git and holds supplemental collaboration preferences and machine-specific context.

## References

- Use Shopify KS Origin as the reference for storefront behavior, merchant customization, responsive design, and coding conventions, and KS Origin for WooCommerce as an example of adapting it to another platform. Adapt features to PrestaShop's own templates, modules, and hooks; Shopify feature parity is a case-by-case decision.
- Hummingbird, PrestaShop's default theme (`themes/hummingbird/` in a PrestaShop install), shows how PrestaShop expects each template and module override to work.

## PrestaShop

- Put distributable theme files under `theme/`. The theme's folder name and the `name` in `theme/config/theme.yml` are both `ks-origin`.
- KS Origin is currently a child theme of Hummingbird (`parent: hummingbird`). Templates, assets, and settings missing from `theme/` come from Hummingbird. Top-level keys in `theme.yml` replace Hummingbird's key as a whole.
- Keep catalog data, prices, stock, cart, and checkout under PrestaShop's control. Prefer core hooks and module template overrides over custom PHP.

## Local workflow and checks

- Follow `README.md` to run the local shop with `npm run dev` on port `8084`. The ignored `ps/` install links `ps/themes/ks-origin` to `theme/`. Keep local PrestaShop files, database content, and credentials out of theme changes and packages.
- Use PHP 8.5 (`/opt/homebrew/opt/php@8.5/bin/php` locally) for PrestaShop commands: PrestaShop 9.2 does not support newer PHP. `bin/console` needs `-d memory_limit=1G`.
- Run targeted checks for the files changed, and validate edited YAML. Do not run automated browser testing unless explicitly requested or strictly necessary to diagnose an issue.
