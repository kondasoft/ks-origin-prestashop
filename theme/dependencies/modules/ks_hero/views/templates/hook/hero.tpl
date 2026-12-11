{**
 * Hero: each active block that shows on the current hook and page, a full-width image with an
 * overlay and, over it, a subheading, a heading, text, and up to two buttons. Blocks are managed
 * in Modules > KS Hero > Configure. The theme styles them in assets/css/hero.css; a theme can
 * replace this markup with modules/ks_hero/views/templates/hook/hero.tpl.
 *
 * $ks_hero_blocks, each with: desktop_image and mobile_image (src, srcset, width, height; the same
 * image when only one is set, null without images), image_alt, subheading, heading,
 * heading_level (1 for the first homepage hero, the page's h1; 2 otherwise), text (HTML), buttons
 * (label, link, style), background_color, text_color, accent_color, and overlay_color
 * (space-separated RGB), overlay_opacity (0 to 1), mobile_ and desktop_ content_position,
 * text_alignment, and height, padding_top and padding_bottom (em), and image_priority (the first
 * hero at the top of a page loads its image first; the others load as they near the screen).
 *
 * The browser picks the image's width from srcset; with a separate mobile image, screens from
 * 600px wide get the desktop one. The overlay fades in once the image has loaded
 * (data-media-loaded, set by the image's onload, or from the start without an image).
 *}
{foreach $ks_hero_blocks as $hero}
  <div class="hero-wrapper section-spacing" style="--pt: {$hero.padding_top}em; --pb: {$hero.padding_bottom}em;">
    <div
      class="hero"
      data-mobile-content-position="{$hero.mobile_content_position}"
      data-mobile-text-alignment="{$hero.mobile_text_alignment}"
      data-mobile-height="{$hero.mobile_height}"
      data-desktop-content-position="{$hero.desktop_content_position}"
      data-desktop-text-alignment="{$hero.desktop_text_alignment}"
      data-desktop-height="{$hero.desktop_height}"
      {if !$hero.mobile_image}data-media-loaded="true"{/if}
      style="--color-background: {$hero.background_color}; --color-text: {$hero.text_color}; --color-accent: {$hero.accent_color}; --color-overlay: {$hero.overlay_color}; --overlay-opacity: {$hero.overlay_opacity}; --mobile-media-aspect-ratio: {if $hero.mobile_image}{$hero.mobile_image.width} / {$hero.mobile_image.height}{else}16 / 9{/if}; --desktop-media-aspect-ratio: {if $hero.desktop_image}{$hero.desktop_image.width} / {$hero.desktop_image.height}{else}16 / 9{/if}; --mobile-text-alignment: {$hero.mobile_text_alignment}; --desktop-text-alignment: {$hero.desktop_text_alignment};"
    >
      {if $hero.mobile_image}
        <div class="hero-media">
          <picture class="hero-picture">
            {if $hero.desktop_image.src != $hero.mobile_image.src}
              <source
                media="(min-width: 600px)"
                srcset="{$hero.desktop_image.srcset}"
                sizes="100vw"
                width="{$hero.desktop_image.width}"
                height="{$hero.desktop_image.height}"
              >
            {/if}
            <img
              class="hero-image"
              src="{$hero.mobile_image.src}"
              srcset="{$hero.mobile_image.srcset}"
              sizes="100vw"
              width="{$hero.mobile_image.width}"
              height="{$hero.mobile_image.height}"
              alt="{$hero.image_alt}"
              {if $hero.image_priority}fetchpriority="high"{else}loading="lazy"{/if}
              onload="this.closest('.hero').dataset.mediaLoaded = 'true'"
            >
          </picture>
        </div>
      {/if}

      <div class="hero-overlay"></div>

      <div class="hero-content-container container">
        <div class="hero-content">
          {if $hero.subheading}
            <p class="hero-subheading">{$hero.subheading}</p>
          {/if}

          {if $hero.heading}
            <h{$hero.heading_level} class="hero-heading h1">{$hero.heading}</h{$hero.heading_level}>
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
{/foreach}
