{**
 * A list of the sitemap page's links (cms/sitemap.tpl), including itself again for each link's
 * children (the category tree).
 *
 * Parameters: links (array of {id, url, label, children}), is_nested (optional bool)
 *}
<ul class="sitemap-list{if !empty($is_nested)} sitemap-list-nested{/if}">
  {foreach $links as $link}
    <li class="sitemap-item">
      <a id="{$link.id}" class="sitemap-link" href="{$link.url}">{$link.label}</a>

      {if !empty($link.children)}
        {include file='cms/_partials/sitemap-nested-list.tpl' links=$link.children is_nested=true}
      {/if}
    </li>
  {/foreach}
</ul>
