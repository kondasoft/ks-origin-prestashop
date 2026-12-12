{**
 * Mobile menu. Below 1200px, the header's menu button opens it as a panel below the header.
 *
 * The account link moves here when the mobile header shows the wishlist icon.
 *
 * A link with child links is a button that slides in its submenu, with a back button at the top;
 * links go up to three levels, like the desktop mega menu. Below the menu, language and currency
 * buttons open the shared dialogs in _partials/localization-dialogs.tpl when active. header.js
 * (<ks-mobile-menu>) opens and closes the panel and its submenus.
 *}
{if $show_mobile_menu}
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
        {if $items}
          <ul class="mobile-menu-list">
          {foreach $items as $item}
            {$is_accent = !empty($accent_links) && in_array($item.label|trim|mb_strtolower:'UTF-8', $accent_links)}
            <li>
              {if empty($item.children)}
                <a
                  class="mobile-menu-link{if $item.current} active{/if}{if $is_accent} mobile-menu-link-accent{/if}"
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
                  class="mobile-menu-link{if $is_active} active{/if}{if $is_accent} mobile-menu-link-accent{/if}"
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
        {/if}

        {if $account_in_menu || !empty($show_language_selector) || !empty($show_currency_selector)}
          <ul class="mobile-menu-secondary-list" role="list">
            {if $account_in_menu}
              <li>
                <a class="mobile-menu-link mobile-menu-secondary-link" href="{$urls.pages.my_account}">
                  {include file='_partials/svg-icon.tpl' icon='account' size=18}
                  <span class="mobile-menu-secondary-text">
                    {if $customer.is_logged && !$customer.is_guest}
                      {l s='My account' d='Shop.Theme.Customeraccount'}
                    {else}
                      {l s='Sign in' d='Shop.Theme.Actions'}
                    {/if}
                  </span>
                </a>
              </li>
            {/if}

            {if !empty($show_language_selector)}
              <li>
                <button
                  class="mobile-menu-link mobile-menu-secondary-link"
                  type="button"
                  data-toggle="languages-dialog"
                  aria-controls="languages-dialog"
                  aria-haspopup="dialog"
                >
                  {include file='_partials/svg-icon.tpl' icon='translate' size=18}
                  <span class="visually-hidden">{l s='Language' d='Shop.Theme.Global'}:</span>
                  <span class="mobile-menu-secondary-text">
                    {$localization_current_language.name_simple}
                    <small>({$localization_current_language.iso_code})</small>
                  </span>
                </button>
              </li>
            {/if}

            {if !empty($show_currency_selector)}
              <li>
                <button
                  class="mobile-menu-link mobile-menu-secondary-link"
                  type="button"
                  data-toggle="currencies-dialog"
                  aria-controls="currencies-dialog"
                  aria-haspopup="dialog"
                >
                  <span class="localization-currency-code" aria-hidden="true">
                    {$localization_current_currency.iso_code}
                  </span>
                  <span class="visually-hidden">{l s='Currency' d='Shop.Theme.Global'}:</span>
                  <span class="mobile-menu-secondary-text">
                    {$localization_current_currency.name}
                    {if $localization_current_currency.sign != $localization_current_currency.iso_code}
                      <small>({$localization_current_currency.sign})</small>
                    {/if}
                  </span>
                </button>
              </li>
            {/if}
          </ul>
        {/if}
      </div>
    </nav>
  </ks-mobile-menu>
{/if}
