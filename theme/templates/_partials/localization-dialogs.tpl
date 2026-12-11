{**
 * Shared language and currency selector dialogs. Rendered once by layouts/layout-full-width.tpl;
 * the desktop header, mobile menu, and footer buttons open them via data-toggle.
 *
 * Uses data read from ps_languageselector and ps_currencyselector in the layout. Each option is a
 * plain link (PrestaShop's language URL or currency URL); the buttons that open the dialogs need
 * JavaScript (<ks-dialog> in theme.js). Each language's name is marked with its language, so
 * screen readers pronounce it in that language.
 * Lists with more than five options include a live filter (<ks-localization-filter> in theme.js).
 *}
{if !empty($show_language_selector)}
  <ks-dialog>
    <dialog
      id="languages-dialog"
      class="dialog dialog-modal localization-dialog"
      aria-labelledby="languages-dialog-title"
    >
      <div class="dialog-header">
        <h2 id="languages-dialog-title" class="dialog-title">
          {l s='Choose language' d='Shop.Theme.Global'}
        </h2>

        <button
          class="icon-button dialog-close"
          type="button"
          data-dialog-close
          aria-label="{l s='Close' d='Shop.Theme.Global'}"
        >
          {include file='_partials/svg-icon.tpl' icon='close'}
        </button>
      </div>

      <div class="dialog-body">
        <ks-localization-filter>
          {if count($localization_languages) > 5}
            <div class="localization-filter">
              <input
                class="localization-filter-input input"
                type="search"
                placeholder="{l s='Filter languages' d='Shop.Theme.Global'}"
                aria-label="{l s='Filter languages' d='Shop.Theme.Global'}"
                aria-controls="localization-languages-list"
                autocomplete="off"
                data-localization-filter-input
              >
            </div>

            <p
              class="visually-hidden"
              role="status"
              aria-live="polite"
              data-localization-filter-status
              data-text-results-one="{l s='1 result' d='Shop.Theme.Global'}"
              data-text-results-other="{l s='%count% results' sprintf=['%count%' => '[count]'] d='Shop.Theme.Global'}"
              data-text-no-results="{l s='No results found' d='Shop.Theme.Global'}"
            ></p>
          {/if}

          <ul
            id="localization-languages-list"
            class="localization-list"
            role="list"
            aria-label="{l s='Languages' d='Shop.Theme.Global'}"
          >
            {foreach $localization_languages as $lang}
              {$is_current_lang = ($lang.id_lang == $localization_current_language.id_lang)}
              <li
                data-localization-filter-item
                data-filter-text="{$lang.name_simple} {$lang.name} {$lang.iso_code}"
              >
                <a
                  class="localization-option{if $is_current_lang} active{/if}"
                  href="{url entity='language' id=$lang.id_lang}"
                  hreflang="{$lang.iso_code}"
                  {if $is_current_lang}aria-current="true"{/if}
                >
                  <span class="localization-option-text">
                    <span lang="{$lang.iso_code}">{$lang.name_simple}</span>
                    <small>{$lang.iso_code}</small>
                  </span>
                </a>
              </li>
            {/foreach}
          </ul>

          {if count($localization_languages) > 5}
            <p class="localization-filter-empty" hidden>
              {l s='No results found' d='Shop.Theme.Global'}
            </p>
          {/if}
        </ks-localization-filter>
      </div>
    </dialog>
  </ks-dialog>
{/if}

{if !empty($show_currency_selector)}
  <ks-dialog>
    <dialog
      id="currencies-dialog"
      class="dialog dialog-modal localization-dialog"
      aria-labelledby="currencies-dialog-title"
    >
      <div class="dialog-header">
        <h2 id="currencies-dialog-title" class="dialog-title">
          {l s='Choose currency' d='Shop.Theme.Global'}
        </h2>

        <button
          class="icon-button dialog-close"
          type="button"
          data-dialog-close
          aria-label="{l s='Close' d='Shop.Theme.Global'}"
        >
          {include file='_partials/svg-icon.tpl' icon='close'}
        </button>
      </div>

      <div class="dialog-body">
        <ks-localization-filter>
          {if count($localization_currencies) > 5}
            <div class="localization-filter">
              <input
                class="localization-filter-input input"
                type="search"
                placeholder="{l s='Filter currencies' d='Shop.Theme.Global'}"
                aria-label="{l s='Filter currencies' d='Shop.Theme.Global'}"
                aria-controls="localization-currencies-list"
                autocomplete="off"
                data-localization-filter-input
              >
            </div>

            <p
              class="visually-hidden"
              role="status"
              aria-live="polite"
              data-localization-filter-status
              data-text-results-one="{l s='1 result' d='Shop.Theme.Global'}"
              data-text-results-other="{l s='%count% results' sprintf=['%count%' => '[count]'] d='Shop.Theme.Global'}"
              data-text-no-results="{l s='No results found' d='Shop.Theme.Global'}"
            ></p>
          {/if}

          <ul
            id="localization-currencies-list"
            class="localization-list"
            role="list"
            aria-label="{l s='Currencies' d='Shop.Theme.Global'}"
          >
            {foreach $localization_currencies as $curr}
              <li
                data-localization-filter-item
                data-filter-text="{$curr.name} {$curr.iso_code} {$curr.sign}"
              >
                <a
                  class="localization-option{if $curr.current} active{/if}"
                  href="{$curr.url}"
                  rel="nofollow"
                  {if $curr.current}aria-current="true"{/if}
                >
                  <span class="localization-option-text">
                    <span>{$curr.name}</span>
                    <small>
                      {$curr.iso_code}{if $curr.sign != $curr.iso_code} ({$curr.sign}){/if}
                    </small>
                  </span>
                </a>
              </li>
            {/foreach}
          </ul>

          {if count($localization_currencies) > 5}
            <p class="localization-filter-empty" hidden>
              {l s='No results found' d='Shop.Theme.Global'}
            </p>
          {/if}
        </ks-localization-filter>
      </div>
    </dialog>
  </ks-dialog>
{/if}
