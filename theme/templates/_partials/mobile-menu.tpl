{**
 * Mobile menu, modeled on KS Origin for Shopify's mobile-menu-dialog. Below 1200px, the header's
 * menu button opens it as a panel below the header.
 *
 * Parameter: items, the top-level menu links from ps_mainmenu (see header.tpl).
 *
 * A link with child links is a button that slides in its submenu, with a back button at the top;
 * links go up to three levels, like the desktop mega menu. theme.js (<ks-mobile-menu>) opens and
 * closes the panel and its submenus.
 *}
{if $items}
  <ks-mobile-menu>
    <div class="mobile-menu-backdrop" data-mobile-menu-backdrop aria-hidden="true" hidden></div>

    <nav
      id="mobile-menu-dialog"
      class="mobile-menu-panel"
      data-mobile-menu-panel
      aria-label="{l s='Main menu' d='Shop.Theme.Global'}"
      hidden
    >
      <div class="mobile-menu-body">
        <ul class="mobile-menu-list">
          {foreach $items as $item}
            <li>
              {if empty($item.children)}
                <a
                  class="mobile-menu-link{if $item.current} active{/if}"
                  href="{$item.url}"
                  {if $item.current}aria-current="page"{/if}
                  {if $item.open_in_new_window}target="_blank" rel="noopener noreferrer"{/if}
                >
                  {$item.label}
                </a>
              {else}
                {* Active when the item or one of its links is the current page *}
                {$is_active = $item.current}
                {foreach $item.children as $child}
                  {if $child.current}{$is_active = true}{/if}
                  {foreach $child.children as $grandchild}
                    {if $grandchild.current}{$is_active = true}{/if}
                  {/foreach}
                {/foreach}
                {$submenu_id = 'mobile-menu-level-2-'|cat:$item@iteration}

                <button
                  class="mobile-menu-link{if $is_active} active{/if}"
                  type="button"
                  aria-controls="{$submenu_id}"
                  aria-expanded="false"
                  data-submenu-toggle
                >
                  <span>{$item.label}</span>
                  {include file='_partials/svg-icon.tpl' icon='arrow-right' size=18}
                </button>

                <ul id="{$submenu_id}" class="mobile-menu-submenu" hidden>
                  <li>
                    <button
                      class="mobile-menu-link mobile-menu-back"
                      type="button"
                      data-submenu-back
                      aria-label="{l s='Back to menu: %s' sprintf=[$item.label] d='Shop.Theme.Global'}"
                    >
                      {include file='_partials/svg-icon.tpl' icon='arrow-left' size=18}
                      <span>{$item.label}</span>
                    </button>
                  </li>

                  {foreach $item.children as $child}
                    <li>
                      {if empty($child.children)}
                        <a
                          class="mobile-menu-link{if $child.current} active{/if}"
                          href="{$child.url}"
                          {if $child.current}aria-current="page"{/if}
                          {if $child.open_in_new_window}target="_blank" rel="noopener noreferrer"{/if}
                        >
                          {$child.label}
                        </a>
                      {else}
                        {$is_child_active = $child.current}
                        {foreach $child.children as $grandchild}
                          {if $grandchild.current}{$is_child_active = true}{/if}
                        {/foreach}
                        {$child_submenu_id = 'mobile-menu-level-3-'|cat:$item@iteration|cat:'-'|cat:$child@iteration}

                        <button
                          class="mobile-menu-link{if $is_child_active} active{/if}"
                          type="button"
                          aria-controls="{$child_submenu_id}"
                          aria-expanded="false"
                          data-submenu-toggle
                        >
                          <span>{$child.label}</span>
                          {include file='_partials/svg-icon.tpl' icon='arrow-right' size=18}
                        </button>

                        <ul id="{$child_submenu_id}" class="mobile-menu-submenu" hidden>
                          <li>
                            <button
                              class="mobile-menu-link mobile-menu-back"
                              type="button"
                              data-submenu-back
                              aria-label="{l s='Back to menu: %s' sprintf=[$child.label] d='Shop.Theme.Global'}"
                            >
                              {include file='_partials/svg-icon.tpl' icon='arrow-left' size=18}
                              <span>{$child.label}</span>
                            </button>
                          </li>

                          {foreach $child.children as $grandchild}
                            <li>
                              <a
                                class="mobile-menu-link{if $grandchild.current} active{/if}"
                                href="{$grandchild.url}"
                                {if $grandchild.current}aria-current="page"{/if}
                                {if $grandchild.open_in_new_window}target="_blank" rel="noopener noreferrer"{/if}
                              >
                                {$grandchild.label}
                              </a>
                            </li>
                          {/foreach}
                        </ul>
                      {/if}
                    </li>
                  {/foreach}
                </ul>
              {/if}
            </li>
          {/foreach}
        </ul>
      </div>
    </nav>
  </ks-mobile-menu>
{/if}
