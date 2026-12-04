{**
 * Desktop menu, modeled on KS Origin for Shopify's header-desktop-menu.
 *
 * The links come from the ps_mainmenu module (Modules > Main menu), which merchants edit in the
 * back office. {widget_block} runs the module and assigns each key of the data it returns as a
 * variable inside the block, without the module's own template, CSS, or JavaScript. ps_mainmenu
 * returns the root of its menu tree, so the top-level links are $children. Each node has label,
 * url, current, open_in_new_window, image_urls (category menu thumbnails), and children.
 *
 * A top-level link with child links opens a dropdown. If any child has links of its own, it opens a
 * mega menu instead: one column per child, with its links, or its menu image when it has none.
 * theme.js (<ks-header-menu>) opens and closes the panels.
 *}
{widget_block name='ps_mainmenu'}
  {if !empty($children)}
    <ks-header-menu class="header-nav">
      <nav class="header-desktop-menu" aria-label="{l s='Main menu' d='Shop.Theme.Global'}">
        <ul class="header-menu-list">
          {foreach $children as $item}
            {* Mega menu when a child has links; active when the item or one of its links is the current page. *}
            {$is_mega = false}
            {$is_active = $item.current}
            {foreach $item.children as $child}
              {if !empty($child.children)}{$is_mega = true}{/if}
              {if $child.current}{$is_active = true}{/if}
              {foreach $child.children as $grandchild}
                {if $grandchild.current}{$is_active = true}{/if}
              {/foreach}
            {/foreach}
            {$panel_id = 'header-menu-'|cat:$item@iteration}

            <li class="header-nav-item{if $is_mega} header-nav-item-mega{/if}">
              {if empty($item.children)}
                <a
                  class="header-nav-link{if $item.current} active{/if}"
                  href="{$item.url}"
                  {if $item.current}aria-current="page"{/if}
                  {if $item.open_in_new_window}target="_blank" rel="noopener noreferrer"{/if}
                >
                  <span>{$item.label}</span>
                </a>
              {else}
                <div class="header-nav-trigger">
                  <a
                    class="header-nav-link{if $is_active} active{/if}"
                    href="{$item.url}"
                    {if $item.current}aria-current="page"{/if}
                    {if $item.open_in_new_window}target="_blank" rel="noopener noreferrer"{/if}
                  >
                    <span>{$item.label}</span>
                  </a>

                  <button
                    class="header-nav-toggle"
                    type="button"
                    aria-expanded="false"
                    aria-controls="{$panel_id}"
                    aria-label="{l s='Show submenu: %s' sprintf=[$item.label] d='Shop.Theme.Global'}"
                    data-menu-toggle
                  >
                    {include file='_partials/svg-icon.tpl' icon='chevron-down' size=14}
                  </button>
                </div>

                {if !$is_mega}
                  <ul id="{$panel_id}" class="header-dropdown-menu" data-menu-panel hidden>
                    {foreach $item.children as $child}
                      <li>
                        <a
                          class="header-dropdown-link{if $child.current} active{/if}"
                          href="{$child.url}"
                          {if $child.current}aria-current="page"{/if}
                          {if $child.open_in_new_window}target="_blank" rel="noopener noreferrer"{/if}
                        >
                          <span>{$child.label}</span>
                        </a>
                      </li>
                    {/foreach}
                  </ul>
                {else}
                  <div id="{$panel_id}" class="header-megamenu" data-menu-panel hidden>
                    <div class="container">
                      <ul class="header-megamenu-grid">
                        {foreach $item.children as $child}
                          <li class="header-megamenu-column">
                            {if empty($child.children) && !empty($child.image_urls)}
                              <a
                                class="header-megamenu-image-link{if $child.current} active{/if}"
                                href="{$child.url}"
                                {if $child.current}aria-current="page"{/if}
                                {if $child.open_in_new_window}target="_blank" rel="noopener noreferrer"{/if}
                              >
                                <span class="header-megamenu-image">
                                  {foreach $child.image_urls as $image_url}
                                    <img src="{$image_url}" alt="" loading="lazy">
                                    {break}
                                  {/foreach}
                                </span>
                                <span>{$child.label}</span>
                              </a>
                            {else}
                              <a
                                class="header-megamenu-heading{if $child.current} active{/if}"
                                href="{$child.url}"
                                {if $child.current}aria-current="page"{/if}
                                {if $child.open_in_new_window}target="_blank" rel="noopener noreferrer"{/if}
                              >
                                <span>{$child.label}</span>
                              </a>

                              {if !empty($child.children)}
                                <ul class="header-megamenu-links">
                                  {foreach $child.children as $grandchild}
                                    <li>
                                      <a
                                        class="header-megamenu-link{if $grandchild.current} active{/if}"
                                        href="{$grandchild.url}"
                                        {if $grandchild.current}aria-current="page"{/if}
                                        {if $grandchild.open_in_new_window}target="_blank" rel="noopener noreferrer"{/if}
                                      >
                                        <span>{$grandchild.label}</span>
                                      </a>
                                    </li>
                                  {/foreach}
                                </ul>
                              {/if}
                            {/if}
                          </li>
                        {/foreach}
                      </ul>
                    </div>
                  </div>
                {/if}
              {/if}
            </li>
          {/foreach}
        </ul>
      </nav>
    </ks-header-menu>
  {/if}
{/widget_block}
