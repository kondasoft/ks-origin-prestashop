{**
 * Site header. For now only the logo; menu, search, account, and cart come from modules in later
 * steps.
 *}
<header class="header">
  <div class="container header-inner">
    <a class="header-logo" href="{$urls.pages.index}">
      {if !empty($shop.logo_details)}
        <img
          src="{$shop.logo_details.src}"
          alt="{$shop.name}"
          width="{$shop.logo_details.width}"
          height="{$shop.logo_details.height}"
        >
      {else}
        {$shop.name}
      {/if}
    </a>
  </div>
</header>
