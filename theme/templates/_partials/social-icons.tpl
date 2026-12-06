{**
 * Social media icon links, with the icons of KS Origin for Shopify. The links come from the
 * ps_socialfollow module (Modules > Social media follow links), whose data is keyed by network:
 * facebook, twitter, rss, youtube, pinterest, vimeo, instagram, linkedin, tiktok, discord. Each has
 * label and url. Networks without an icon of their own (Vimeo, Discord) get a generic link icon.
 *
 * Usage: {include file='_partials/social-icons.tpl' links=$social_links}
 * Parameters: links (required), size (icon size in pixels, default 18), class (wrapper class)
 *}
{$size = $size|default:18}

{if $links}
  <ul class="social-icons{if !empty($class)} {$class}{/if}" role="list" aria-label="{l s='Follow us' d='Shop.Theme.Global'}">
    {foreach $links as $network => $link}
      <li>
        <a href="{$link.url}" target="_blank" rel="noopener noreferrer" aria-label="{$link.label}">
          {if $network == 'facebook'}
            <svg aria-hidden="true" focusable="false" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="currentColor">
              <path d="M24 12.07C24 5.41 18.63 0 12 0S0 5.4 0 12.07C0 18.1 4.39 23.1 10.13 24v-8.44H7.08v-3.49h3.04V9.41c0-3.02 1.8-4.7 4.54-4.7 1.31 0 2.68.24 2.68.24v2.97h-1.5c-1.5 0-1.96.93-1.96 1.89v2.26h3.32l-.53 3.5h-2.8V24C19.62 23.1 24 18.1 24 12.07"></path>
            </svg>
          {elseif $network == 'twitter'}
            <svg aria-hidden="true" focusable="false" width="{$size}" height="{$size}" viewBox="0 0 255 239" fill="currentColor">
              <path d="M.622 0 99.074 131.823 0 239h22.298l86.739-93.835L179.12 239H255L151.008 99.763 243.226 0h-22.298l-79.883 86.421L76.502 0H.622ZM33 17h34.898L222 223h-34.898L33 17Z"></path>
            </svg>
          {elseif $network == 'instagram'}
            <svg aria-hidden="true" focusable="false" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="currentColor">
              <path d="M16.98 0a6.9 6.9 0 0 1 5.08 1.98A6.94 6.94 0 0 1 24 7.02v9.96c0 2.08-.68 3.87-1.98 5.13A7.14 7.14 0 0 1 16.94 24H7.06a7.06 7.06 0 0 1-5.03-1.89A6.96 6.96 0 0 1 0 16.94V7.02C0 2.8 2.8 0 7.02 0h9.96zm.05 2.23H7.06c-1.45 0-2.7.43-3.53 1.25a4.82 4.82 0 0 0-1.3 3.54v9.92c0 1.5.43 2.7 1.3 3.58a5 5 0 0 0 3.53 1.25h9.88a5 5 0 0 0 3.53-1.25 4.73 4.73 0 0 0 1.4-3.54V7.02a5 5 0 0 0-1.3-3.49 4.82 4.82 0 0 0-3.54-1.3zM12 5.76c3.39 0 6.2 2.8 6.2 6.2a6.2 6.2 0 0 1-12.4 0 6.2 6.2 0 0 1 6.2-6.2zm0 2.22a3.99 3.99 0 0 0-3.97 3.97A3.99 3.99 0 0 0 12 15.92a3.99 3.99 0 0 0 3.97-3.97A3.99 3.99 0 0 0 12 7.98zm6.44-3.77a1.4 1.4 0 1 1 0 2.8 1.4 1.4 0 0 1 0-2.8z"></path>
            </svg>
          {elseif $network == 'tiktok'}
            <svg aria-hidden="true" focusable="false" width="{$size}" height="{$size}" viewBox="0 0 32 32" fill="currentColor">
              <path d="M16.708.027c1.745-.027 3.48-.011 5.213-.027.105 2.041.839 4.12 2.333 5.563 1.491 1.479 3.6 2.156 5.652 2.385v5.369c-1.923-.063-3.855-.463-5.6-1.291-.76-.344-1.468-.787-2.161-1.24-.009 3.896.016 7.787-.025 11.667-.104 1.864-.719 3.719-1.803 5.255-1.744 2.557-4.771 4.224-7.88 4.276-1.907.109-3.812-.411-5.437-1.369C4.307 29.027 2.412 26.12 2.136 23c-.032-.667-.043-1.333-.016-1.984.24-2.537 1.495-4.964 3.443-6.615 2.208-1.923 5.301-2.839 8.197-2.297.027 1.975-.052 3.948-.052 5.923-1.323-.428-2.869-.308-4.025.495-.844.547-1.485 1.385-1.819 2.333-.276.676-.197 1.427-.181 2.145.317 2.188 2.421 4.027 4.667 3.828 1.489-.016 2.916-.88 3.692-2.145.251-.443.532-.896.547-1.417.131-2.385.079-4.76.095-7.145.011-5.375-.016-10.735.025-16.093Z"></path>
            </svg>
          {elseif $network == 'pinterest'}
            <svg aria-hidden="true" focusable="false" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="currentColor">
              <path d="M12 0a12 12 0 0 0-4.82 23c-.03-.85 0-1.85.21-2.76l1.55-6.54s-.39-.77-.39-1.9c0-1.78 1.03-3.1 2.32-3.1 1.09 0 1.62.81 1.62 1.8 0 1.09-.7 2.73-1.06 4.25-.3 1.27.63 2.31 1.89 2.31 2.27 0 3.8-2.92 3.8-6.38 0-2.63-1.77-4.6-4.99-4.6a5.68 5.68 0 0 0-5.9 5.75c0 1.05.3 1.78.78 2.35.23.27.26.37.18.67l-.25.97c-.08.3-.32.4-.6.3-1.67-.69-2.46-2.52-2.46-4.59 0-3.4 2.88-7.5 8.58-7.5 4.58 0 7.6 3.32 7.6 6.88 0 4.7-2.62 8.22-6.48 8.22-1.3 0-2.51-.7-2.93-1.5l-.84 3.3c-.26.93-.76 1.86-1.21 2.58A11.99 11.99 0 0 0 24 12 12 12 0 0 0 12 0Z"></path>
            </svg>
          {elseif $network == 'youtube'}
            <svg aria-hidden="true" focusable="false" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="currentColor">
              <path d="M12.04 3.5c.59 0 7.54.02 9.34.5a3.02 3.02 0 0 1 2.12 2.15C24 8.05 24 12 24 12v.04c0 .43-.03 4.03-.5 5.8A3.02 3.02 0 0 1 21.38 20c-1.76.48-8.45.5-9.3.51h-.17c-.85 0-7.54-.03-9.29-.5A3.02 3.02 0 0 1 .5 17.84c-.42-1.61-.49-4.7-.5-5.6v-.5c.01-.9.08-3.99.5-5.6A3.02 3.02 0 0 1 2.62 4c1.8-.49 8.75-.51 9.34-.51h.08ZM9.54 8.4v7.18L15.82 12 9.54 8.41Z"></path>
            </svg>
          {elseif $network == 'linkedin'}
            <svg aria-hidden="true" focusable="false" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="currentColor">
              <path d="M22.23 0H1.77C.8 0 0 .77 0 1.72v20.56C0 23.23.8 24 1.77 24h20.46c.98 0 1.77-.77 1.77-1.72V1.72C24 .77 23.2 0 22.23 0ZM7.27 20.1H3.65V9.24h3.62V20.1ZM5.47 7.76h-.03c-1.22 0-2-.83-2-1.87 0-1.06.8-1.87 2.05-1.87 1.24 0 2 .8 2.02 1.87 0 1.04-.78 1.87-2.05 1.87ZM20.34 20.1h-3.63v-5.8c0-1.45-.52-2.45-1.83-2.45-1 0-1.6.67-1.87 1.32-.1.23-.11.55-.11.88v6.05H9.28s.05-9.82 0-10.84h3.63v1.54A3.6 3.6 0 0 1 16.17 9c2.39 0 4.18 1.56 4.18 4.89v6.21Z"></path>
            </svg>
          {elseif $network == 'rss'}
            <svg aria-hidden="true" focusable="false" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="currentColor">
              <circle cx="4" cy="20" r="3"></circle>
              <path d="M1 9.5v3.25A10.25 10.25 0 0 1 11.25 23h3.25A13.5 13.5 0 0 0 1 9.5Zm0-6.5v3.25A16.75 16.75 0 0 1 17.75 23H21A20 20 0 0 0 1 3Z"></path>
            </svg>
          {else}
            <svg aria-hidden="true" focusable="false" width="{$size}" height="{$size}" viewBox="0 0 20 20" fill="none">
              <path d="M8.5 11.5a3.5 3.5 0 0 0 5 0l2.5-2.5a3.54 3.54 0 0 0-5-5l-.75.75M11.5 8.5a3.5 3.5 0 0 0-5 0L4 11a3.54 3.54 0 0 0 5 5l.75-.75" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"></path>
            </svg>
          {/if}
        </a>
      </li>
    {/foreach}
  </ul>
{/if}
