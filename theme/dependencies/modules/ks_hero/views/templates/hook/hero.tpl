{**
 * Hero: a full-width image with an overlay and, over it, a subheading, a heading, text, and up to
 * two buttons. Shown in the displayHome hook; the settings come from Modules > KS Hero > Configure.
 * The theme styles it in assets/css/hero.css; a theme can replace this markup with
 * modules/ks_hero/views/templates/hook/hero.tpl.
 *
 * $hero: subheading, heading, text (HTML), buttons (label, link, style), image (url, width,
 * height), background_color, text_color, accent_color, and overlay_color (space-separated RGB),
 * overlay_opacity (0 to 1), mobile_ and desktop_ content_position, text_alignment, and height,
 * padding_top and padding_bottom (em).
 *
 * The overlay fades in once the image has loaded (data-media-loaded, set by the image's onload).
 *}
<div class="hero-wrapper section-spacing" style="--pt: {$hero.padding_top}em; --pb: {$hero.padding_bottom}em;">
  <div
    class="hero"
    data-mobile-content-position="{$hero.mobile_content_position}"
    data-mobile-text-alignment="{$hero.mobile_text_alignment}"
    data-mobile-height="{$hero.mobile_height}"
    data-desktop-content-position="{$hero.desktop_content_position}"
    data-desktop-text-alignment="{$hero.desktop_text_alignment}"
    data-desktop-height="{$hero.desktop_height}"
    style="--color-background: {$hero.background_color}; --color-text: {$hero.text_color}; --color-accent: {$hero.accent_color}; --color-overlay: {$hero.overlay_color}; --overlay-opacity: {$hero.overlay_opacity}; --mobile-media-aspect-ratio: {$hero.image.width} / {$hero.image.height}; --desktop-media-aspect-ratio: {$hero.image.width} / {$hero.image.height}; --mobile-text-alignment: {$hero.mobile_text_alignment}; --desktop-text-alignment: {$hero.desktop_text_alignment};"
  >
    <div class="hero-media">
      <img
        class="hero-image"
        src="{$hero.image.url}"
        width="{$hero.image.width}"
        height="{$hero.image.height}"
        alt=""
        fetchpriority="high"
        onload="this.closest('.hero').dataset.mediaLoaded = 'true'"
      >
    </div>

    <div class="hero-overlay"></div>

    <div class="hero-content-container container">
      <div class="hero-content">
        {if $hero.subheading}
          <p class="hero-subheading">{$hero.subheading}</p>
        {/if}

        {if $hero.heading}
          <h1 class="hero-heading">{$hero.heading}</h1>
        {/if}

        {if $hero.text}
          <div class="hero-text rte">{$hero.text nofilter}</div>
        {/if}

        {if $hero.buttons}
          <div class="hero-buttons">
            {foreach $hero.buttons as $button}
              <a class="hero-button btn {$button.style}" href="{$button.link}">{$button.label}</a>
            {/foreach}
          </div>
        {/if}
      </div>
    </div>
  </div>
</div>
