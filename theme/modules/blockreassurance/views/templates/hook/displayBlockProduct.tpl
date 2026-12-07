{**
 * Customer Reassurance module on the product page (displayReassurance): the module's active
 * items, such as delivery, returns, and secure payment, side by side in up to three columns, each
 * an icon over a title and an optional description. An item with a link (a CMS page or a URL)
 * links its title.
 *
 * SVG icons, the module's own and uploaded ones, are drawn as a mask in the text color, so they
 * follow the theme's colors; the module's icon and text color settings aren't used. Uploaded
 * images in other formats show as they are.
 *}
{if $blocks}
  <ul class="reassurance-list" role="list" style="--reassurance-columns: {if count($blocks) > 3}3{else}{count($blocks)}{/if}">
    {foreach $blocks as $block}
      <li class="reassurance-item">
        {if $block.custom_icon && !$block.is_svg}
          <img class="reassurance-icon" src="{$block.custom_icon}" alt="" width="28" height="28" loading="lazy">
        {elseif $block.custom_icon || ($block.icon && $block.icon != 'undefined')}
          <span
            class="reassurance-icon reassurance-icon-mask"
            style="--reassurance-icon: url('{if $block.custom_icon}{$block.custom_icon}{else}{$block.icon}{/if}')"
            aria-hidden="true"
          ></span>
        {/if}

        <div class="reassurance-text">
          <p class="reassurance-title">
            {if $block.type_link != $LINK_TYPE_NONE && !empty($block.link)}
              <a href="{$block.link}">{$block.title}</a>
            {else}
              {$block.title}
            {/if}
          </p>
          {if !empty($block.description)}
            <div class="reassurance-description">{$block.description nofilter}</div>
          {/if}
        </div>
      </li>
    {/foreach}
  </ul>
{/if}
