{**
 * KS Image with text: renders each active block matching the current hook and page (homepage,
 * product, category, CMS, or all pages) in a responsive two-column layout. Blocks are managed in
 * Modules > KS Image with text > Configure; styled in assets/css/image-with-text.css.
 * A child theme can replace this markup with
 * modules/ks_imagewithtext/views/templates/hook/image-with-text.tpl.
 *}
{if !empty($ks_image_with_text_blocks)}
  {foreach $ks_image_with_text_blocks as $section}
    {$style = "--pt: `$section.padding_top`em; --pb: `$section.padding_bottom`em; --mobile-text-alignment: `$section.mobile_text_alignment`; --desktop-text-alignment: `$section.desktop_text_alignment`;"}
    {if $section.custom_colors}
      {$style = "`$style` --color-background: `$section.background_color`; --color-text: `$section.text_color`; --color-accent: `$section.accent_color`;"}
    {/if}
    {$image_ratio = $section.image_ratio}

    <section
      class="image-with-text section-spacing{if $section.surface_background} image-with-text-surface{/if}"
      data-mobile-image-position="{$section.mobile_image_position}"
      data-desktop-image-position="{$section.desktop_image_position}"
      data-mobile-text-alignment="{$section.mobile_text_alignment}"
      data-desktop-text-alignment="{$section.desktop_text_alignment}"
      style="{$style}"
    >
      <div class="container">
        <div
          class="image-with-text-layout"
          style="--mobile-gap: {$section.mobile_gap}em; --desktop-gap: {$section.desktop_gap}em;"
        >
          <div class="image-with-text-media">
            {if $section.image}
              <img
                class="image-with-text-image{if $image_ratio != 'adapt'} aspect-ratio aspect-ratio-{$image_ratio}{/if}"
                src="{$section.image.src}"
                srcset="{$section.image.srcset}"
                sizes="(min-width: 1200px) 50vw, 100vw"
                width="{$section.image.width}"
                height="{$section.image.height}"
                alt="{$section.image_alt}"
                loading="lazy"
                decoding="async"
              >
            {else}
              <div
                class="image-with-text-placeholder aspect-ratio aspect-ratio-{if $image_ratio != 'adapt'}{$image_ratio}{else}widescreen{/if}"
                aria-hidden="true"
              ></div>
            {/if}
          </div>

          <div class="image-with-text-content">
            {if $section.subheading}
              <p class="image-with-text-subheading">{$section.subheading}</p>
            {/if}

            {if $section.heading}
              <h2 class="image-with-text-heading">{$section.heading}</h2>
            {/if}

            {if $section.text}
              <div class="image-with-text-text rte">{$section.text nofilter}</div>
            {/if}

            {if $section.buttons}
              <div class="image-with-text-buttons">
                {foreach $section.buttons as $button}
                  <a class="image-with-text-button btn {$button.style}" href="{$button.link}">{$button.label}</a>
                {/foreach}
              </div>
            {/if}
          </div>
        </div>
      </div>
    </section>
  {/foreach}
{/if}
