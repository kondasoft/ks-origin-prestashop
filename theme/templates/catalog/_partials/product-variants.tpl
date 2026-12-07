{**
 * The product's options: one group per attribute group of its combinations (Size, Color, ...),
 * shown as the group's type says (Catalog > Attributes & Features): a drop-down list, buttons
 * ("radio buttons"), or color swatches. A swatch group's legend names the chosen color, which
 * the swatch alone doesn't show. Each input is group[<attribute group id>], which the cart and
 * the product refresh use to find the combination. Also rendered on its own by the product
 * refresh (js-product-variants).
 *
 * In a group of buttons (data-button-group), one filled block slides behind the chosen button
 * (ks-product-options in product.js).
 *
 * $groups: each group has name, group_type (select, radio, or color), and attributes (name,
 * selected, html_color_code, texture).
 *}
{if !empty($groups)}
  <ks-product-options class="product-variants js-product-variants">
    {foreach $groups as $id_attribute_group => $group}
      {if !empty($group.attributes)}
        {$legend_id = "product-variant-legend-{$id_attribute_group}"}
        {$selected_name = ''}
        {foreach $group.attributes as $group_attribute}
          {if $group_attribute.selected}{$selected_name = $group_attribute.name}{/if}
        {/foreach}

        <fieldset class="product-variant">
          <legend class="product-variant-legend" id="{$legend_id}">
            {$group.name}{if $selected_name && $group.group_type == 'color'}<span class="product-variant-selected">: {$selected_name}</span>{/if}
          </legend>

          {if $group.group_type == 'select'}
            <div class="select product-variant-select">
              <select
                class="input"
                name="group[{$id_attribute_group}]"
                aria-labelledby="{$legend_id}"
                data-product-attribute="{$id_attribute_group}"
              >
                {foreach $group.attributes as $id_attribute => $group_attribute}
                  <option value="{$id_attribute}"{if $group_attribute.selected} selected{/if}>{$group_attribute.name}</option>
                {/foreach}
              </select>
              {include file='_partials/svg-icon.tpl' icon='chevron-down' size=16}
            </div>
          {else}
            <div class="product-variant-buttons"{if $group.group_type != 'color'} data-button-group{/if}>
              {foreach $group.attributes as $id_attribute => $group_attribute}
                {if $group.group_type == 'color'}
                  <label class="product-variant-button product-variant-swatch-button" title="{$group_attribute.name}">
                    <input
                      class="visually-hidden"
                      type="radio"
                      name="group[{$id_attribute_group}]"
                      value="{$id_attribute}"
                      data-product-attribute="{$id_attribute_group}"
                      {if $group_attribute.selected}checked{/if}
                    >
                    <span
                      class="product-variant-swatch"
                      style="{if $group_attribute.texture}background-image: url('{$group_attribute.texture}');{elseif $group_attribute.html_color_code}background-color: {$group_attribute.html_color_code};{/if}"
                    ></span>
                    <span class="visually-hidden">{$group_attribute.name}</span>
                  </label>
                {else}
                  <label class="product-variant-button">
                    <input
                      class="visually-hidden"
                      type="radio"
                      name="group[{$id_attribute_group}]"
                      value="{$id_attribute}"
                      data-product-attribute="{$id_attribute_group}"
                      {if $group_attribute.selected}checked{/if}
                    >
                    {$group_attribute.name}
                  </label>
                {/if}
              {/foreach}
            </div>
          {/if}
        </fieldset>
      {/if}
    {/foreach}
  </ks-product-options>
{/if}
