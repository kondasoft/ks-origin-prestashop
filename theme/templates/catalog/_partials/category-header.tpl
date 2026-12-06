{**
 * Category page header: a band in the surface color with the breadcrumb, the category name, and its
 * description, and the category image beside them from 1200px (half the width, cropped to 16:9) or
 * above them on smaller screens.
 *
 * The image is the category's cover (Catalog > Categories > Category cover image) in the
 * category_cover size from config/theme.yml.
 *
 * Usage: {include file='catalog/_partials/category-header.tpl' category=$category}
 *}
{$cover = $category.cover.bySize.category_cover|default:null}

<div class="category-header-band">
  <div class="container">
    <header class="category-header{if $cover} category-header-with-image{/if}">
      {if $cover}
        <img
          class="category-header-image aspect-ratio aspect-ratio-widescreen"
          src="{$cover.url}"
          width="{$cover.width}"
          height="{$cover.height}"
          alt="{if !empty($category.cover.legend)}{$category.cover.legend}{else}{$category.name}{/if}"
          fetchpriority="high"
        >
      {/if}

      <div class="category-header-content">
        {include file='_partials/breadcrumb.tpl'}

        <h1 class="category-header-title">{$category.name}</h1>

        {if $category.description}
          <div class="category-header-description rte">{$category.description nofilter}</div>
        {/if}
      </div>
    </header>
  </div>
</div>
