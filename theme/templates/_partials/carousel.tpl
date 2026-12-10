{**
 * A horizontal carousel (<ks-carousel> in theme.js, styled in theme.css) around items the caller
 * renders: catalog/_partials/product-carousel.tpl for product cards, and the ks_categories module
 * for category cards.
 *
 * Usage: {capture assign='items'}<li class="ks-carousel-item" data-carousel-item>…</li>{/capture}
 *        {include file='_partials/carousel.tpl' id='…' label='…' items=$items}
 * Parameters:
 *   items (required: the items' markup, <li class="ks-carousel-item" data-carousel-item> each;
 *     for the buttons to centre on an item's image, mark it with data-carousel-control-alignment)
 *   id (required: the track's id, which the Previous and Next buttons point to; unique on the page)
 *   label (required: the carousel's name for screen readers, usually the section's title)
 *   mobile_columns, tablet_columns, desktop_columns (optional: items in view below 600px, from
 *     600px, and from 1200px; theme.css's defaults are 2, 2, and 4)
 *   partial_slide_mobile (optional, true by default: shows the edge of the next item on phones)
 *   show_navigation (optional, true by default: Previous and Next buttons from 600px)
 *   align_navigation (optional, true by default: centres the buttons on the items' images rather
 *     than the whole items)
 *   show_progress (optional, true by default: a scroll progress bar below the items)
 *}
{$carousel_style = ''}
{if !empty($mobile_columns)}{$carousel_style = "`$carousel_style`--carousel-columns-mobile: `$mobile_columns`; "}{/if}
{if !empty($tablet_columns)}{$carousel_style = "`$carousel_style`--carousel-columns-tablet: `$tablet_columns`; "}{/if}
{if !empty($desktop_columns)}{$carousel_style = "`$carousel_style`--carousel-columns-desktop: `$desktop_columns`;"}{/if}

<ks-carousel
  class="ks-carousel"
  data-partial-slide-mobile="{if $partial_slide_mobile|default:true}true{else}false{/if}"
  data-align-navigation-to-media="{if $align_navigation|default:true}true{else}false{/if}"
  role="region"
  aria-roledescription="{l s='carousel' d='Shop.Theme.Global'}"
  aria-label="{$label}"
  {if $carousel_style}style="{$carousel_style|trim}"{/if}
>
  <div class="ks-carousel-track-wrapper">
    <ul
      id="{$id}"
      class="ks-carousel-track"
      role="list"
      tabindex="0"
      data-carousel-track
    >
      {$items nofilter}
    </ul>

    {if $show_navigation|default:true}
      <div class="ks-carousel-controls">
        <button
          class="icon-button ks-carousel-control ks-carousel-control-previous"
          type="button"
          aria-label="{l s='Previous' d='Shop.Theme.Actions'}"
          aria-controls="{$id}"
          data-carousel-previous
        >
          {include file='_partials/svg-icon.tpl' icon='chevron-left' size=20}
        </button>
        <button
          class="icon-button ks-carousel-control ks-carousel-control-next"
          type="button"
          aria-label="{l s='Next' d='Shop.Theme.Actions'}"
          aria-controls="{$id}"
          data-carousel-next
        >
          {include file='_partials/svg-icon.tpl' icon='chevron-right' size=20}
        </button>
      </div>
    {/if}
  </div>

  {if $show_progress|default:true}
    <div class="ks-carousel-progress" aria-hidden="true">
      <div class="ks-carousel-progress-bar" data-carousel-progress-bar></div>
    </div>
  {/if}
</ks-carousel>
