{**
 * Decorative theme icon that inherits the surrounding text color. Give the link or button around it
 * an accessible name.
 *
 * Usage: {include file='_partials/svg-icon.tpl' icon='search'}
 * Parameters: icon (name, required), size (pixels, default 22), stroke (stroke width, default 1.5)
 *}
{$size = $size|default:22}
{$stroke = $stroke|default:1.5}

{if $icon == 'menu'}
  <svg aria-hidden="true" class="svg-icon svg-icon-menu" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <line x1="3" y1="12" x2="21" y2="12" stroke="currentColor" stroke-linecap="round" stroke-width="{$stroke}"></line>
    <line x1="3" y1="6" x2="21" y2="6" stroke="currentColor" stroke-linecap="round" stroke-width="{$stroke}"></line>
    <line x1="3" y1="18" x2="21" y2="18" stroke="currentColor" stroke-linecap="round" stroke-width="{$stroke}"></line>
  </svg>
{elseif $icon == 'search'}
  <svg aria-hidden="true" class="svg-icon svg-icon-search" width="{$size}" height="{$size}" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
    <circle cx="9" cy="9" r="4.75" stroke="currentColor" stroke-width="{$stroke}"></circle>
    <path d="m12.5 12.5 3.25 3.25" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'account'}
  <svg aria-hidden="true" class="svg-icon svg-icon-account" width="{$size}" height="{$size}" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
    <circle cx="10" cy="6.5" r="2.75" stroke="currentColor" stroke-width="{$stroke}"></circle>
    <path d="m5.172 14.591-.437.786a.588.588 0 0 0 .514.873h9.502a.588.588 0 0 0 .514-.873l-.437-.786a5.523 5.523 0 0 0-9.656 0" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'bag'}
  <svg aria-hidden="true" class="svg-icon svg-icon-bag" width="{$size}" height="{$size}" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M3.392 6.875h13.216v8.016c0 .567-.224 1.112-.624 1.513-.4.402-.941.627-1.506.627H5.522a2.13 2.13 0 0 1-1.506-.627 2.15 2.15 0 0 1-.624-1.513zM8.818 2.969h2.333c.618 0 1.211.247 1.649.686a2.35 2.35 0 0 1 .683 1.658v1.562H6.486V5.313c0-.622.246-1.218.683-1.658a2.33 2.33 0 0 1 1.65-.686" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'arrow-left'}
  <svg aria-hidden="true" class="svg-icon svg-icon-arrow-left" width="{$size}" height="{$size}" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M16 10H5m4-4-4 4 4 4" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'arrow-right'}
  <svg aria-hidden="true" class="svg-icon svg-icon-arrow-right" width="{$size}" height="{$size}" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M4 10h11m-4-4 4 4-4 4" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'chevron-left'}
  <svg aria-hidden="true" class="svg-icon svg-icon-chevron-left" width="{$size}" height="{$size}" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="m12.5 5.5-4.5 4.5 4.5 4.5" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'chevron-right'}
  <svg aria-hidden="true" class="svg-icon svg-icon-chevron-right" width="{$size}" height="{$size}" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="m7.5 5.5 4.5 4.5-4.5 4.5" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'close'}
  <svg aria-hidden="true" class="svg-icon svg-icon-close" width="{$size}" height="{$size}" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M5 5l10 10M15 5 5 15" stroke="currentColor" stroke-linecap="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'filters'}
  <svg aria-hidden="true" class="svg-icon svg-icon-filters" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M20 7h-9m3 10H5" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
    <circle cx="17" cy="17" r="3" stroke="currentColor" stroke-width="{$stroke}"></circle>
    <circle cx="7" cy="7" r="3" stroke="currentColor" stroke-width="{$stroke}"></circle>
  </svg>
{elseif $icon == 'sort'}
  <svg aria-hidden="true" class="svg-icon svg-icon-sort" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="m21 16-4 4-4-4m4 4V4M3 8l4-4 4 4M7 4v16" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'star'}
  <svg aria-hidden="true" class="svg-icon svg-icon-star" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" fill="currentColor"></polygon>
  </svg>
{elseif $icon == 'minus'}
  <svg aria-hidden="true" class="svg-icon svg-icon-minus" width="{$size}" height="{$size}" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M4 10h12" stroke="currentColor" stroke-linecap="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'plus'}
  <svg aria-hidden="true" class="svg-icon svg-icon-plus" width="{$size}" height="{$size}" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M10 4v12M4 10h12" stroke="currentColor" stroke-linecap="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'chevron-down'}
  <svg aria-hidden="true" class="svg-icon svg-icon-chevron-down" width="{$size}" height="{$size}" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="m5.5 7.5 4.5 4.5 4.5-4.5" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'share'}
  <svg aria-hidden="true" class="svg-icon svg-icon-share" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <circle cx="18" cy="5" r="3" stroke="currentColor" stroke-width="{$stroke}"></circle>
    <circle cx="6" cy="12" r="3" stroke="currentColor" stroke-width="{$stroke}"></circle>
    <circle cx="18" cy="19" r="3" stroke="currentColor" stroke-width="{$stroke}"></circle>
    <path d="m8.59 13.51 6.82 3.98M15.41 6.51 8.59 10.49" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'lock'}
  <svg aria-hidden="true" class="svg-icon svg-icon-lock" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <rect x="3" y="11" width="18" height="11" rx="2" ry="2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></rect>
    <path d="M7 11V7a5 5 0 0 1 10 0v4" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'tag'}
  <svg aria-hidden="true" class="svg-icon svg-icon-tag" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
    <path d="M7 7h.01" stroke="currentColor" stroke-linecap="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'eye'}
  <svg aria-hidden="true" class="svg-icon svg-icon-eye" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
    <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="{$stroke}"></circle>
  </svg>
{elseif $icon == 'eye-off'}
  <svg aria-hidden="true" class="svg-icon svg-icon-eye-off" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24M1 1l22 22" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'check'}
  <svg aria-hidden="true" class="svg-icon svg-icon-check" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M20 6 9 17l-5-5" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'expand'}
  <svg aria-hidden="true" class="svg-icon svg-icon-expand" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{/if}
