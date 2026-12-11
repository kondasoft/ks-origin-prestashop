{**
 * KS Featured Products: renders each active block matching the current hook and page (homepage,
 * product, category, CMS, or all pages) as a horizontal carousel (catalog/_partials/product-carousel.tpl)
 * or a responsive grid. Blocks are managed in Modules > KS Featured Products > Configure; a child
 * theme can replace this markup with modules/ks_featuredproducts/views/templates/hook/featured-products.tpl.
 *}
{if !empty($featured_products_blocks)}
  {foreach $featured_products_blocks as $fp}
    {$style = "--pt: `$fp.padding_top`em; --pb: `$fp.padding_bottom`em;"}
    {if $fp.custom_colors}
      {$style = "`$style` --color-background: `$fp.background_color`; --color-text: `$fp.text_color`; --color-accent: `$fp.accent_color`;"}
    {/if}

    <section
      class="featured-products-section section-spacing{if $fp.surface_background} featured-products-section-surface{/if}"
      style="{$style}"
    >
      <div class="container">
        {if $fp.heading || $fp.text}
          <header class="section-header">
            {if $fp.heading}
              <h2 class="section-title">{$fp.heading}</h2>
            {/if}
            {if $fp.text}
              <div class="section-text rte">{$fp.text nofilter}</div>
            {/if}
          </header>
        {/if}

        {if $fp.layout == 'carousel'}
          {include
            file='catalog/_partials/product-carousel.tpl'
            id=$fp.id
            label=$fp.heading|default:{l s='Featured products' d='Shop.Theme.Catalog'}
            products=$fp.products
            mobile_columns=$fp.mobile_columns
            tablet_columns=$fp.tablet_columns
            desktop_columns=$fp.desktop_columns
            partial_slide_mobile=$fp.partial_slide_mobile
            show_navigation=$fp.show_navigation
            align_navigation=$fp.align_navigation
            show_progress=$fp.show_progress
          }
        {else}
          <ul
            class="featured-products-grid"
            role="list"
            style="--mobile-columns: {$fp.mobile_columns}; --tablet-columns: {$fp.tablet_columns}; --desktop-columns: {$fp.desktop_columns};"
          >
            {foreach $fp.products as $product}
              <li class="featured-products-grid-item">
                {include file='catalog/_partials/miniatures/product.tpl' product=$product}
              </li>
            {/foreach}
          </ul>
        {/if}

        {if $fp.view_all_url && $fp.view_all_label}
          <div class="product-list-section-footer">
            <a
              class="btn {$fp.view_all_style}{if $fp.view_all_size} {$fp.view_all_size}{/if} product-list-section-view-all"
              href="{$fp.view_all_url}"
            >
              {$fp.view_all_label}
            </a>
          </div>
        {/if}
      </div>
    </section>
  {/foreach}
{/if}
