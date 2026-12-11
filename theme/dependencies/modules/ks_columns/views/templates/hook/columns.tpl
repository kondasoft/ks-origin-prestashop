{**
 * KS Columns: renders each active block matching the current hook and page (homepage, product,
 * category, CMS, or all pages) with an optional section header and a responsive grid (or mobile
 * horizontal scroll) of column cards. Blocks and columns are managed in Modules > KS Columns >
 * Configure; styled in assets/css/columns.css. A child theme can replace this markup with
 * modules/ks_columns/views/templates/hook/columns.tpl.
 *}
{if !empty($ks_columns_blocks)}
  {foreach $ks_columns_blocks as $block}
    {$section_style = "--pt: `$block.padding_top`; --pb: `$block.padding_bottom`; --mobile-text-alignment: `$block.mobile_text_alignment`; --desktop-text-alignment: `$block.desktop_text_alignment`;"}
    {if $block.custom_colors}
      {$section_style = "`$section_style` --color-background: `$block.background_rgb`; --color-text: `$block.text_rgb`; --color-accent: `$block.accent_rgb`;"}
    {/if}

    {$grid_style = "--mobile-columns: `$block.mobile_columns`; --mobile-gap: `$block.mobile_gap`; --mobile-grid-gaps: `$block.mobile_grid_gaps`; --desktop-columns: `$block.desktop_columns`; --desktop-gap: `$block.desktop_gap`;"}
    {if $block.custom_colors}
      {$grid_style = "`$grid_style` --color-column-background: `$block.column_background_rgb`;"}
    {/if}

    <section
      class="columns section-spacing{if $block.surface_background} columns-surface{/if}{if $block.column_surface_background} columns-cards-surface{/if}{if $block.custom_colors} columns-custom-colors{/if}"
      data-card-layout="{$block.card_layout}"
      data-mobile-text-alignment="{$block.mobile_text_alignment}"
      data-desktop-text-alignment="{$block.desktop_text_alignment}"
      data-mobile-scroll="{if $block.mobile_scroll}true{else}false{/if}"
      style="{$section_style}"
    >
      <div class="container">
        {if $block.has_header}
          <div class="section-header columns-header">
            {if $block.subheading}
              <p class="columns-subheading">{$block.subheading}</p>
            {/if}
            {if $block.heading}
              <h2 class="section-title">{$block.heading}</h2>
            {/if}
            {if $block.text}
              <div class="section-text rte">{$block.text nofilter}</div>
            {/if}
          </div>
        {/if}

        <div class="columns-grid" style="{$grid_style}">
          {foreach $block.items as $item}
            <div class="columns-card{if $item.image} columns-card-has-image{/if}">
              {if $item.image}
                <div class="columns-card-media">
                  <img
                    class="columns-card-image{if $block.image_ratio != 'adapt'} aspect-ratio aspect-ratio-{$block.image_ratio}{/if}"
                    src="{$item.image.src}"
                    srcset="{$item.image.srcset}"
                    sizes="{$block.image_sizes}"
                    width="{$item.image.width}"
                    height="{$item.image.height}"
                    alt="{$item.image_alt}"
                    loading="lazy"
                    decoding="async"
                  >
                </div>
              {elseif $item.icon}
                <div class="columns-card-icon">
                  {include file='_partials/svg-icon.tpl' icon=$item.icon size=$block.icon_size}
                </div>
              {/if}

              <div class="columns-card-body">
                {if $item.heading}
                  {if $block.heading}
                    <h3 class="columns-card-heading h4">{$item.heading}</h3>
                  {else}
                    <h2 class="columns-card-heading h4">{$item.heading}</h2>
                  {/if}
                {/if}

                {if $item.text}
                  <div class="columns-card-text rte fs-sm">{$item.text nofilter}</div>
                {/if}

                {if $item.button}
                  <div class="columns-card-actions">
                    <a class="btn {$item.button.style}" href="{$item.button.link}">{$item.button.label}</a>
                  </div>
                {/if}
              </div>
            </div>
          {/foreach}
        </div>
      </div>
    </section>
  {/foreach}
{/if}
