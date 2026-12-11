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
{elseif $icon == 'grid'}
  <svg aria-hidden="true" class="svg-icon svg-icon-grid" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <rect width="7" height="7" x="3" y="3" rx="1" stroke="currentColor" stroke-width="{$stroke}"></rect>
    <rect width="7" height="7" x="14" y="3" rx="1" stroke="currentColor" stroke-width="{$stroke}"></rect>
    <rect width="7" height="7" x="14" y="14" rx="1" stroke="currentColor" stroke-width="{$stroke}"></rect>
    <rect width="7" height="7" x="3" y="14" rx="1" stroke="currentColor" stroke-width="{$stroke}"></rect>
  </svg>
{elseif $icon == 'package'}
  <svg aria-hidden="true" class="svg-icon svg-icon-package" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73zM12 22V12M3.29 7 12 12l8.71-5" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'map-pin'}
  <svg aria-hidden="true" class="svg-icon svg-icon-map-pin" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M20 10c0 5-8 12-8 12s-8-7-8-12a8 8 0 0 1 16 0Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
    <circle cx="12" cy="10" r="3" stroke="currentColor" stroke-width="{$stroke}"></circle>
  </svg>
{elseif $icon == 'receipt'}
  <svg aria-hidden="true" class="svg-icon svg-icon-receipt" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1ZM16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8M12 17.5v-11" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'return'}
  <svg aria-hidden="true" class="svg-icon svg-icon-return" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M9 14 4 9l5-5M4 9h10.5a5.5 5.5 0 0 1 0 11H11" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'bell'}
  <svg aria-hidden="true" class="svg-icon svg-icon-bell" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M10.268 21a2 2 0 0 0 3.464 0M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'shield'}
  <svg aria-hidden="true" class="svg-icon svg-icon-shield" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'log-out'}
  <svg aria-hidden="true" class="svg-icon svg-icon-log-out" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'translate'}
  <svg aria-hidden="true" class="svg-icon svg-icon-translate" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="m5 8 6 6M4 14l6-6 2-3M2 5h12M7 2h1m14 20-5-10-5 10m2-4h8" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'play'}
  <svg aria-hidden="true" class="svg-icon svg-icon-play" width="{$size}" height="{$size}" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="m7 5 7 5-7 5z" fill="currentColor"></path>
  </svg>
{elseif $icon == 'pause'}
  <svg aria-hidden="true" class="svg-icon svg-icon-pause" width="{$size}" height="{$size}" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M6 4h2v12H6zM12 4h2v12h-2z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'truck'}
  <svg aria-hidden="true" class="svg-icon svg-icon-truck" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M10 17h4V5H2v12h3m15 0h2v-5l-3-4h-5v9h1" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
    <circle cx="7.5" cy="17.5" r="2.5" stroke="currentColor" stroke-width="{$stroke}"></circle>
    <circle cx="17.5" cy="17.5" r="2.5" stroke="currentColor" stroke-width="{$stroke}"></circle>
  </svg>
{elseif $icon == 'refresh'}
  <svg aria-hidden="true" class="svg-icon svg-icon-refresh" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M20 11a8.1 8.1 0 0 0-15.5-2M4 4v5h5M4 13a8.1 8.1 0 0 0 15.5 2m.5 5v-5h-5" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'credit-card'}
  <svg aria-hidden="true" class="svg-icon svg-icon-credit-card" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <rect x="1" y="4" width="22" height="16" rx="2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></rect>
    <path d="M1 10h22" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'award'}
  <svg aria-hidden="true" class="svg-icon svg-icon-award" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <circle cx="12" cy="8" r="7" stroke="currentColor" stroke-width="{$stroke}"></circle>
    <path d="m8.21 13.89-1.21 8 5-3 5 3-1.21-8" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'gift'}
  <svg aria-hidden="true" class="svg-icon svg-icon-gift" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M20 12v10H4V12M2 7h20v5H2Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
    <path d="M12 22V7m0 0H7.5A2.5 2.5 0 1 1 10 4.5C10 7 12 7 12 7Zm0 0h4.5A2.5 2.5 0 1 0 14 4.5C14 7 12 7 12 7Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'heart'}
  <svg aria-hidden="true" class="svg-icon svg-icon-heart" width="{$size}" height="{$size}" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M10 17 3.5 10.5C-1 6 5.5 0 10 5c4.5-5 11 1 6.5 5.5Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'star-outline'}
  <svg aria-hidden="true" class="svg-icon svg-icon-star-outline" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="m12 2 3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'clock'}
  <svg aria-hidden="true" class="svg-icon svg-icon-clock" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="{$stroke}"></circle>
    <path d="M12 6v6l4 2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'phone'}
  <svg aria-hidden="true" class="svg-icon svg-icon-phone" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'mail'}
  <svg aria-hidden="true" class="svg-icon svg-icon-mail" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
    <path d="m22 6-10 7L2 6" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'help-circle'}
  <svg aria-hidden="true" class="svg-icon svg-icon-help-circle" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="{$stroke}"></circle>
    <path d="M9.09 9a3 3 0 1 1 5.83 1c0 2-3 2-3 4m.08 4h.01" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'file-text'}
  <svg aria-hidden="true" class="svg-icon svg-icon-file-text" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8ZM14 2v6h6M16 13H8M16 17H8M10 9H8" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'list'}
  <svg aria-hidden="true" class="svg-icon svg-icon-list" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M9 6h12M9 12h12M9 18h12M3 6h1M3 12h1M3 18h1" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
  </svg>
{elseif $icon == 'ruler'}
  <svg aria-hidden="true" class="svg-icon svg-icon-ruler" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <g transform="rotate(45 12 12)">
      <path d="m16 2 6 6L8 22l-6-6Zm-8.5 8.5 2 2m1-5 2 2m1-5 2 2m-11 7 2 2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="{$stroke}"></path>
    </g>
  </svg>
{elseif $icon == 'send'}
  <svg aria-hidden="true" class="svg-icon svg-icon-send" width="{$size}" height="{$size}" viewBox="0 0 512 512" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M28 61v151.065l323.045 43.821L28 299.524V451l455.555-195L28 61Z" fill="currentColor"></path>
  </svg>
{/if}
