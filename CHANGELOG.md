# Changelog

All notable changes to KS Origin for PrestaShop are recorded here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and versions follow
[Semantic Versioning](https://semver.org/).

## [1.0.1] - 2026-12-28

### Fixed

- With **Combine, compress and cache** on, the "Check out" and "View cart" buttons in the cart drawer
  and the "Copy" button in the share dialog are full width again. The header's dropdown menus, the
  cart alert's close icon, and product names in the cart also get their own styles back.

## [1.0.0] - 2026-12-13

First public release of KS Origin for PrestaShop 9.2.

### Added

- **Standalone theme architecture**: plain Smarty, mobile-first CSS (`600px` and `1200px`
  breakpoints), and vanilla JavaScript with no CSS framework, no build step, and no jQuery or
  `core.js` dependency. Per-area stylesheets and scripts load only on the pages that use them, with
  non-critical drawer and dialog styles deferred (`lazy.css`) and full support for PrestaShop's
  **Combine, Compress and Cache** (CCC).
- **Theme settings module (`ks_origin`)**: merchant configuration under
  **Modules → KS Origin → Configure** for global colors, typography (bundled variable fonts),
  layout and borders, header (logo sizing, sticky behavior, mega menu image ratio, optional accent
  menu links), predictive search, product cards, product listings, wishlists, and footer (brand
  description, payment icons and message, credits).
- **Bundled multi-instance block modules** in `dependencies/modules/`:
  - `ks_announcementbar` — announcement bar above the header (`displayBanner`).
  - `ks_hero` — full-width hero sections with media, overlay, headings, and buttons.
  - `ks_featuredproducts` — configurable product grid or carousel with collection and layout options.
  - `ks_categories` — category showcase cards with configurable image ratios and product counts.
  - `ks_imagewithtext` and `ks_videowithtext` — split media-and-copy sections.
  - `ks_columns` — multi-column highlight and trust rows.
  - `ks_richtext` — rich text blocks supporting HTML5 `<details>` / `<summary>` panels and figures.
  - Multi-instance blocks can be placed on the homepage or at the top/bottom of product, category,
    CMS, or all pages.
- **Header, navigation, and predictive search**: desktop mega menu and slide-out mobile menu
  (`ps_mainmenu`), live predictive search drawer with product, category, and CMS suggestions plus
  an editable search results page, and language/currency selector dialogs (`ps_languageselector`,
  `ps_currencyselector`).
- **Catalog, listings, and Quick View**: category headers with cover images and subcategory pills,
  AJAX filtering and sorting (`ps_facetedsearch`) in a slide-out Filters drawer, price range slider,
  product cards with color/size swatches and badges, Quick View modal with on-demand asset loading,
  and Brands/Suppliers directory pages.
- **Product page**: responsive gallery with full-screen zoom modal, variant picker and AJAX refresh,
  stock and discounts, customization fields, share button, customer reassurance (`blockreassurance`),
  product reviews with ratings, helpful votes, and reporting (`productcomments`), and related/viewed
  product carousels (`ps_categoryproducts`, `ps_viewedproduct`, `ps_crossselling`).
- **Wishlists**: theme-native card hearts, product page toggle, list picker dialog, and My account
  wishlist pages powered by PrestaShop's `blockwishlist` module.
- **Cart, checkout, and My account**: slide-out cart drawer and full cart page with live quantity
  controls, promo codes, customer reassurance, and cross-selling carousel; four-step checkout with
  completed-step summaries, final order summary (`PS_FINAL_SUMMARY_ENABLED`), terms dialog,
  `ps_checkout` support, and order confirmation; full My account dashboard, sidebar navigation,
  order history with invoice downloads, addresses, alerts (`ps_emailalerts`), and GDPR (`psgdpr`).
- **Child-theme support**: parent theme assets and Quick View asset versioning resolve cleanly when
  a child theme sets `parent: ks-origin` with `assets.use_parent_assets: true`.
- **One-click release packaging**: `npm run build` (`scripts/package.sh`) validates `theme.yml`,
  required files, and module PHP syntax, strips dev caches, adds directory `index.php` guards, and
  produces a ready-to-upload `build/ks-origin.zip`.
