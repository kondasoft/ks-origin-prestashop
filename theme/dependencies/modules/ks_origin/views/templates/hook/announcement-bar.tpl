{**
 * Announcement bar, modeled on KS Origin for Shopify's announcement-bar section. Shown in the
 * displayBanner hook above the header; the settings come from Modules > KS Origin > Configure.
 * The theme styles it in assets/css/theme.css; a theme can replace this markup with
 * modules/ks_origin/views/templates/hook/announcement-bar.tpl.
 *
 * $announcement_bar: text, link, font_size_mobile, font_size_desktop, letter_spacing,
 * background_color and text_color (space-separated RGB), padding_top and padding_bottom (em).
 *}
<div
  class="announcement-bar {$announcement_bar.letter_spacing}"
  style="--background-color: {$announcement_bar.background_color}; --text-color: {$announcement_bar.text_color}; --fs-mobile: var(--{$announcement_bar.font_size_mobile}); --fs-desktop: var(--{$announcement_bar.font_size_desktop}); --pt: {$announcement_bar.padding_top}em; --pb: {$announcement_bar.padding_bottom}em;"
>
  <div class="container">
    {if $announcement_bar.link}
      <a class="announcement-bar-link section-spacing" href="{$announcement_bar.link}">
        <p class="announcement-bar-text">{$announcement_bar.text}</p>
      </a>
    {else}
      <div class="section-spacing">
        <p class="announcement-bar-text">{$announcement_bar.text}</p>
      </div>
    {/if}
  </div>
</div>
