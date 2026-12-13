#!/bin/bash
# Build a distributable PrestaShop theme archive at build/ks-origin.zip.
#
# PrestaShop's Design -> Theme & Logo -> Add new theme installer expects config/theme.yml,
# preview.png, templates/, assets/, modules/, and dependencies/modules/ directly at the root of the
# ZIP (no outer wrapper directory). This script stages a clean copy of theme/ in build/ks-origin/,
# strips dev/runtime artifacts (assets/cache, generated module config*.xml, .DS_Store), adds
# index.php directory guards, validates the staged theme against PrestaShop's ThemeValidator rules,
# checks PHP syntax for all bundled modules, and creates build/ks-origin.zip.
set -euo pipefail

cd "$(dirname "$0")/.."

src_dir="$PWD/theme"
build_dir="$PWD/build"
stage_dir="$build_dir/ks-origin"
zip_path="$build_dir/ks-origin.zip"

# Prefer Homebrew's php@8.5 locally (PrestaShop 9.2 supports PHP 8.1 to 8.5); fall back to PATH.
php_bin="${PHP:-}"
if [ -z "$php_bin" ]; then
  if [ -x /opt/homebrew/opt/php@8.5/bin/php ]; then
    php_bin=/opt/homebrew/opt/php@8.5/bin/php
  else
    php_bin="$(command -v php || true)"
  fi
fi

if [ ! -d "$src_dir" ]; then
  printf 'Theme directory not found: %s\n' "$src_dir" >&2
  exit 1
fi

rm -rf "$stage_dir" "$zip_path"
mkdir -p "$stage_dir"

# Copy distributable files, excluding local cache, OS metadata, and PrestaShop's generated module
# list cache files (dependencies/modules/*/config*.xml).
rsync -a \
  --exclude='/assets/cache/' \
  --exclude='/dependencies/modules/*/config*.xml' \
  --exclude='node_modules/' \
  --exclude='.DS_Store' \
  --exclude='._*' \
  "$src_dir/" "$stage_dir/"

# Protect directories against server directory listing, matching PrestaShop's ThemeExporter.
index_guard="<?php
// Stops servers from listing this folder.
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Location: ../');
exit;
"

while IFS= read -r -d '' dir; do
  if [ ! -f "$dir/index.php" ]; then
    printf '%s' "$index_guard" > "$dir/index.php"
  fi
done < <(find "$stage_dir" -type d -print0)

# Ensure no symlinks sneak into the archive.
if [ -n "$(find "$stage_dir" -type l)" ]; then
  printf 'Unexpected symlinks found in staged theme:\n' >&2
  find "$stage_dir" -type l >&2
  exit 1
fi

# Validate required files (matches PrestaShop Core\Addon\Theme\ThemeValidator::getRequiredFiles).
required_files=(
  preview.png
  config/theme.yml
  assets/js/theme.js
  assets/css/theme.css
  templates/_partials/form-fields.tpl
  templates/catalog/product.tpl
  templates/catalog/listing/product-list.tpl
  templates/checkout/cart.tpl
  templates/checkout/cart-empty.tpl
  templates/checkout/checkout.tpl
  templates/checkout/order-confirmation.tpl
  templates/cms/category.tpl
  templates/cms/page.tpl
  templates/cms/sitemap.tpl
  templates/cms/stores.tpl
  templates/contact.tpl
  templates/customer/address.tpl
  templates/customer/addresses.tpl
  templates/customer/authentication.tpl
  templates/customer/guest-tracking.tpl
  templates/customer/guest-login.tpl
  templates/customer/history.tpl
  templates/customer/identity.tpl
  templates/customer/my-account.tpl
  templates/customer/order-detail.tpl
  templates/customer/order-follow.tpl
  templates/customer/order-return.tpl
  templates/customer/order-slip.tpl
  templates/customer/registration.tpl
  templates/errors/404.tpl
  templates/errors/forbidden.tpl
  templates/index.tpl
)

missing=0
for rel in "${required_files[@]}"; do
  if [ ! -f "$stage_dir/$rel" ]; then
    printf 'Missing required theme file: %s\n' "$rel" >&2
    missing=1
  fi
done
if [ "$missing" -ne 0 ]; then
  exit 1
fi

# Validate config/theme.yml structure, required properties, module dependencies, and asset paths.
if [ -n "$php_bin" ] && [ -f "$PWD/ps/vendor/autoload.php" ]; then
  "$php_bin" -r '
    require $argv[1];
    $stage = $argv[2];
    $data = Symfony\Component\Yaml\Yaml::parseFile($stage . "/config/theme.yml");
    if (!is_array($data)) {
        fwrite(STDERR, "Invalid YAML in config/theme.yml\n");
        exit(1);
    }

    $required = [
        ["name"],
        ["display_name"],
        ["version"],
        ["author", "name"],
        ["meta", "compatibility", "from"],
        ["meta", "available_layouts"],
        ["global_settings", "image_types", "cart_default"],
        ["global_settings", "image_types", "small_default"],
        ["global_settings", "image_types", "medium_default"],
        ["global_settings", "image_types", "large_default"],
        ["global_settings", "image_types", "home_default"],
        ["global_settings", "image_types", "category_default"],
        ["theme_settings", "default_layout"],
    ];

    foreach ($required as $path) {
        $cur = $data;
        foreach ($path as $seg) {
            if (!is_array($cur) || !array_key_exists($seg, $cur)) {
                fwrite(STDERR, "Missing required theme.yml property: " . implode(".", $path) . "\n");
                exit(1);
            }
            $cur = $cur[$seg];
        }
    }

    if (!preg_match("/^[\w-]{3,255}$/u", (string) $data["name"])) {
        fwrite(STDERR, "Invalid theme name: " . $data["name"] . "\n");
        exit(1);
    }

    foreach ($data["dependencies"]["modules"] ?? [] as $mod) {
        $entry = $stage . "/dependencies/modules/" . $mod . "/" . $mod . ".php";
        if (!is_file($entry)) {
            fwrite(STDERR, "Missing bundled dependency module: " . $mod . "\n");
            exit(1);
        }
    }

    foreach (["css", "js"] as $type) {
        foreach ($data["assets"][$type] ?? [] as $controller => $items) {
            foreach ($items as $item) {
                $path = $item["path"] ?? "";
                if ($path === "" || !is_file($stage . "/" . $path)) {
                    fwrite(STDERR, "Missing asset ($type/$controller): $path\n");
                    exit(1);
                }
            }
        }
    }

    printf("Validated theme.yml: %s v%s (%d bundled modules)\n",
        $data["name"],
        $data["version"],
        count($data["dependencies"]["modules"] ?? [])
    );
  ' "$PWD/ps/vendor/autoload.php" "$stage_dir"
fi

# Syntax-check all PHP files in bundled modules.
if [ -n "$php_bin" ]; then
  php_count=0
  while IFS= read -r -d '' file; do
    "$php_bin" -l "$file" >/dev/null
    php_count=$((php_count + 1))
  done < <(find "$stage_dir/dependencies/modules" -name '*.php' -print0)
  printf 'PHP syntax OK (%d files)\n' "$php_count"
fi

# Zip staged contents directly at the archive root (no outer folder).
(cd "$stage_dir" && zip -rq "$zip_path" .)

file_count="$(unzip -Z1 "$zip_path" | wc -l | tr -d ' ')"
zip_size="$(du -h "$zip_path" | awk '{print $1}')"
printf 'Built %s (%s, %s files)\n' "$zip_path" "$zip_size" "$file_count"
