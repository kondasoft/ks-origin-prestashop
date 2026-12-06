{**
 * Filter groups in the Filters drawer (catalog/_partials/facets-dialog.tpl). Overrides
 * ps_facetedsearch's template; the module renders it into $listing.rendered_facets.
 *
 * The module gives $displayedFacets (each with label, type, widgetType, multipleSelectionAllowed,
 * properties, and filters), $activeFilters, $clear_all_link, and $show_quantities. Each filter has
 * label, magnitude (its product count), active, displayed, properties (color or texture), and
 * nextEncodedFacetsURL: the listing URL with that filter turned on or off. PrestaShop puts every
 * filter in one q parameter (q=Color-Blue/Size-Small), which a form can't build, so each option is
 * a checkbox (a radio for single-choice facets) that carries its URL in data-facets-url, and
 * <ks-facets> in listing.js loads that URL when it changes. The price facet (widgetType slider) has
 * From/To fields and paired range sliders that <ks-price-filter> syncs and turns into the module's
 * URL format. The Clear all URL rides on data-clear-url so <ks-facets> shows it in the drawer
 * footer.
 *
 * The groups are found again after an update by data-facet, to keep closed groups closed.
 *}
{if $displayedFacets|count}
  <div class="facets-groups" data-clear-url="{if $activeFilters|count}{$clear_all_link}{/if}">
    {foreach $displayedFacets as $facet}
      {$active_count = 0}
      {foreach $facet.filters as $filter}
        {if $filter.active}{$active_count = $active_count + 1}{/if}
      {/foreach}

      <ks-collapse class="facet" data-facet="{$facet.type}-{$facet.label}">
        <details class="collapse-details" open>
          <summary class="collapse-summary facet-summary">
            <span>
              {$facet.label}
              {if $active_count}({$active_count}){/if}
            </span>
            <span class="collapse-icon" aria-hidden="true">
              {include file='_partials/svg-icon.tpl' icon='chevron-down' size=18}
            </span>
          </summary>

          <div class="collapse-content facet-content">
            {if $facet.widgetType == 'slider'}
              {foreach $facet.filters as $filter}
                {* Whole numbers, rounded outward (PrestaShop's Smarty has no floor or ceil modifier) *}
                {$range_min = $facet.properties.min|intval}
                {$range_max = $facet.properties.max|intval}
                {if $range_max < $facet.properties.max}{$range_max = $range_max + 1}{/if}
                {$value_min = ''}
                {$value_max = ''}
                {if $filter.value}
                  {$value_min = $filter.value[0]|intval}
                  {$value_max = $filter.value[1]|intval}
                  {if $value_max < $filter.value[1]}{$value_max = $value_max + 1}{/if}
                {/if}
                <ks-price-filter
                  class="facets-price"
                  data-url="{$filter.nextEncodedFacetsURL}"
                  data-label="{$facet.label}"
                  data-unit="{$facet.properties.unit}"
                  data-min="{$range_min}"
                  data-max="{$range_max}"
                >
                  <form class="facets-price-form" novalidate>
                    <div class="facets-price-range">
                      <label>
                        <span>{l s='From' d='Shop.Theme.Global'}</span>
                        <span class="facets-price-input">
                          <span aria-hidden="true">{$facet.properties.unit}</span>
                          <input
                            class="input"
                            type="number"
                            inputmode="decimal"
                            name="min"
                            min="{$range_min}"
                            max="{$range_max}"
                            step="1"
                            value="{$value_min}"
                            placeholder="{$range_min}"
                            data-price-input="min"
                          >
                        </span>
                      </label>

                      <label>
                        <span>{l s='To' d='Shop.Theme.Global'}</span>
                        <span class="facets-price-input">
                          <span aria-hidden="true">{$facet.properties.unit}</span>
                          <input
                            class="input"
                            type="number"
                            inputmode="decimal"
                            name="max"
                            min="{$range_min}"
                            max="{$range_max}"
                            step="1"
                            value="{$value_max}"
                            placeholder="{$range_max}"
                            data-price-input="max"
                          >
                        </span>
                      </label>
                    </div>

                    {if $range_max > $range_min}
                      <div class="facets-price-range-slider">
                        <input
                          type="range"
                          min="{$range_min}"
                          max="{if $value_max !== ''}{$value_max}{else}{$range_max}{/if}"
                          step="1"
                          value="{if $value_min !== ''}{$value_min}{else}{$range_min}{/if}"
                          data-price-range="min"
                          aria-label="{l s='From' d='Shop.Theme.Global'}"
                        >
                        <input
                          type="range"
                          min="{if $value_min !== ''}{$value_min}{else}{$range_min}{/if}"
                          max="{$range_max}"
                          step="1"
                          value="{if $value_max !== ''}{$value_max}{else}{$range_max}{/if}"
                          data-price-range="max"
                          aria-label="{l s='To' d='Shop.Theme.Global'}"
                        >
                      </div>
                    {/if}
                  </form>
                </ks-price-filter>
              {/foreach}
            {else}
              <ul class="facets-list" role="list">
                {foreach $facet.filters as $filter}
                  {if !$filter.displayed}{continue}{/if}
                  <li>
                    <label class="facets-option">
                      <input
                        type="{if $facet.multipleSelectionAllowed}checkbox{else}radio{/if}"
                        {if !$facet.multipleSelectionAllowed}name="facet-{$facet.type}-{$facet.label}"{/if}
                        data-facets-url="{$filter.nextEncodedFacetsURL}"
                        data-facets-option="{$facet.label}-{$filter.label}"
                        {if $filter.active}checked{/if}
                      >
                      {if isset($filter.properties.color)}
                        <span class="facets-swatch" style="--swatch-color: {$filter.properties.color};" aria-hidden="true"></span>
                      {elseif isset($filter.properties.texture)}
                        <span class="facets-swatch" style="background-image: url('{$filter.properties.texture}');" aria-hidden="true"></span>
                      {/if}
                      <span class="facets-label">{$filter.label}</span>
                      {if $show_quantities && $filter.magnitude}
                        <span class="facets-count">{$filter.magnitude}</span>
                      {/if}
                    </label>
                  </li>
                {/foreach}
              </ul>
            {/if}
          </div>
        </details>
      </ks-collapse>
    {/foreach}
  </div>
{/if}
