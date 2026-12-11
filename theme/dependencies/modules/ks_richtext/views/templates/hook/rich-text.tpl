{**
 * KS Rich text: renders each active block matching the current hook and page (homepage, product,
 * category, CMS, or all pages) with an optional subheading, heading, rich text, and up to two
 * buttons. Blocks are managed in Modules > KS Rich text > Configure; styled in
 * assets/css/rich-text.css. A child theme can replace this markup with
 * modules/ks_richtext/views/templates/hook/rich-text.tpl.
 *}
{if !empty($ks_rich_text_blocks)}
  {foreach $ks_rich_text_blocks as $block}
    {$style = "--pt: `$block.padding_top`; --pb: `$block.padding_bottom`; --mobile-text-alignment: `$block.mobile_text_alignment`; --desktop-text-alignment: `$block.desktop_text_alignment`;"}
    {if $block.custom_colors}
      {$style = "`$style` --color-background: `$block.background_rgb`; --color-text: `$block.text_rgb`; --color-accent: `$block.accent_rgb`;"}
    {/if}

    <section
      class="rich-text section-spacing{if $block.surface_background} rich-text-surface{/if}"
      data-mobile-text-alignment="{$block.mobile_text_alignment}"
      data-desktop-text-alignment="{$block.desktop_text_alignment}"
      style="{$style}"
    >
      <div class="{$block.container_class} rich-text-content">
        {if $block.subheading}
          <p class="rich-text-subheading">{$block.subheading}</p>
        {/if}

        {if $block.heading}
          <h2 class="rich-text-heading">{$block.heading}</h2>
        {/if}

        {if $block.text}
          <div class="rich-text-body rte">{$block.text nofilter}</div>
        {/if}

        {if $block.buttons}
          <div class="rich-text-buttons">
            {foreach $block.buttons as $button}
              <a class="btn {$button.style}" href="{$button.link}">{$button.label}</a>
            {/foreach}
          </div>
        {/if}
      </div>
    </section>
  {/foreach}
{/if}
