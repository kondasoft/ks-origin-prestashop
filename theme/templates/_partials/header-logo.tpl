{**
 * The shop's logo (Design > Theme & Logo), or its name when it has none, linked to the homepage.
 * Its height comes from the header settings (--mobile-logo-height and --desktop-logo-height,
 * header.css), set on the header around it: the site header (_partials/header.tpl) and the
 * checkout header (checkout/_partials/checkout-header.tpl).
 *}
<a class="header-logo" href="{$urls.pages.index}">
  {if !empty($shop.logo_details)}
    <img
      class="header-logo-image"
      src="{$shop.logo_details.src}"
      alt="{$shop.name}"
      width="{$shop.logo_details.width}"
      height="{$shop.logo_details.height}"
      fetchpriority="high"
    >
  {else}
    <span class="header-logo-text">{$shop.name}</span>
  {/if}
</a>
