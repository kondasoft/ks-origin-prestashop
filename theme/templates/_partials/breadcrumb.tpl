{**
 * Breadcrumb trail, with matching BreadcrumbList structured data for search engines.
 *
 * PrestaShop gives every page $breadcrumb.links: each has title and url, from Home to the current
 * page (a category page adds its parent categories). The last link is the current page, so it is
 * shown as text. Nothing shows when there is only Home.
 *
 * Usage: {include file='_partials/breadcrumb.tpl'}
 *}
{if $breadcrumb.links|count > 1}
  <nav class="breadcrumb" aria-label="{l s='Breadcrumb' d='Shop.Theme.Global'}">
    <ol class="breadcrumb-list">
      {foreach $breadcrumb.links as $link}
        <li class="breadcrumb-item">
          {if $link@last}
            <span aria-current="page">{$link.title}</span>
          {else}
            <a class="breadcrumb-link" href="{$link.url}">{$link.title}</a>
          {/if}
        </li>
      {/foreach}
    </ol>
  </nav>

  {* json_encode escapes "/" as "\/", so a title cannot close the script element. *}
  <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "BreadcrumbList",
      "itemListElement": [
        {foreach $breadcrumb.links as $link}
          {
            "@type": "ListItem",
            "position": {$link@iteration},
            "name": {$link.title|json_encode nofilter},
            "item": {$link.url|json_encode nofilter}
          }{if !$link@last},{/if}
        {/foreach}
      ]
    }
  </script>
{/if}
