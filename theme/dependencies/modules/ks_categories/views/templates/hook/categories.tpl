{**
 * KS Categories: renders each active block matching the current hook and page (homepage, product,
 * category, CMS, or all pages) as a grid or horizontal carousel (_partials/carousel.tpl). Blocks
 * are managed in Modules > KS Categories > Configure; styled in assets/css/categories.css. A child
 * theme can replace this markup with modules/ks_categories/views/templates/hook/categories.tpl.
 *
 * The card's title link covers the whole card, so its image has an empty alt: screen readers
 * read the category's name once, from the link.
 *}
{if !empty($ks_categories_blocks)}
  {foreach $ks_categories_blocks as $cat_section}
    {$style = "--pt: `$cat_section.padding_top`em; --pb: `$cat_section.padding_bottom`em;"}
    {if $cat_section.custom_colors}
      {$style = "`$style` --color-background: `$cat_section.background_color`; --color-text: `$cat_section.text_color`; --color-accent: `$cat_section.accent_color`;"}
    {/if}
    {$image_ratio = $cat_section.image_ratio}
    {* The cards' titles are h3 below the section's h2, or h2 when the section has no heading *}
    {if $cat_section.heading}{$card_title_tag = 'h3'}{else}{$card_title_tag = 'h2'}{/if}

    {capture assign='category_cards'}
      {foreach $cat_section.categories as $category}
        <li
          class="categories-item{if $cat_section.layout == 'carousel'} ks-carousel-item{/if}"
          {if $cat_section.layout == 'carousel'}data-carousel-item{/if}
        >
          <article class="category-card" data-text-alignment="{$cat_section.text_alignment}">
            <div class="category-card-image-block" data-carousel-control-alignment>
              {if $category.image}
                <img
                  class="category-card-image{if $image_ratio != 'adapt'} aspect-ratio aspect-ratio-{$image_ratio}{/if}"
                  src="{$category.image.src}"
                  srcset="{$category.image.srcset}"
                  sizes="{$cat_section.image_sizes}"
                  width="{$category.image.width}"
                  height="{$category.image.height}"
                  alt=""
                  loading="lazy"
                  decoding="async"
                >
              {else}
                <div
                  class="category-card-placeholder aspect-ratio aspect-ratio-{if $image_ratio != 'adapt'}{$image_ratio}{else}square{/if}"
                  aria-hidden="true"
                ></div>
              {/if}
            </div>

            <{$card_title_tag} class="category-card-title">
              <a class="category-card-title-link" href="{$category.url}">{$category.name}</a>
            </{$card_title_tag}>

            {if $cat_section.show_product_count && $category.product_count !== null}
              <p class="category-card-count">
                {if $category.product_count == 1}
                  {l s='%number% product' sprintf=['%number%' => $category.product_count] d='Shop.Theme.Catalog'}
                {else}
                  {l s='%number% products' sprintf=['%number%' => $category.product_count] d='Shop.Theme.Catalog'}
                {/if}
              </p>
            {/if}
          </article>
        </li>
      {/foreach}
    {/capture}

    <section
      class="categories-section section-spacing{if $cat_section.surface_background} categories-section-surface{/if}"
      style="{$style}"
    >
      <div class="container">
        {if $cat_section.heading || $cat_section.text}
          <header class="section-header">
            {if $cat_section.heading}
              <h2 class="section-title">{$cat_section.heading}</h2>
            {/if}
            {if $cat_section.text}
              <div class="section-text rte">{$cat_section.text nofilter}</div>
            {/if}
          </header>
        {/if}

        {if $cat_section.layout == 'carousel'}
          {if $cat_section.heading}
            {$carousel_label = $cat_section.heading}
          {else}
            {$carousel_label = {l s='Categories' d='Shop.Theme.Catalog'}}
          {/if}
          {include
            file='_partials/carousel.tpl'
            id=$cat_section.id
            label=$carousel_label
            items=$category_cards
            mobile_columns=$cat_section.mobile_columns
            tablet_columns=$cat_section.tablet_columns
            desktop_columns=$cat_section.desktop_columns
            partial_slide_mobile=$cat_section.partial_slide_mobile
            show_navigation=$cat_section.show_navigation
            align_navigation=$cat_section.align_navigation
            show_progress=$cat_section.show_progress
          }
        {else}
          <ul
            class="categories-grid"
            role="list"
            style="--mobile-columns: {$cat_section.mobile_columns}; --tablet-columns: {$cat_section.tablet_columns}; --desktop-columns: {$cat_section.desktop_columns};"
          >
            {$category_cards nofilter}
          </ul>
        {/if}
      </div>
    </section>
  {/foreach}
{/if}
