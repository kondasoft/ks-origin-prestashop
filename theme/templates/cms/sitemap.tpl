{**
 * Sitemap page: the groups of links (offers, categories, account, pages) in a grid, each a list
 * from cms/_partials/sitemap-nested-list.tpl. Styled by sitemap.css.
 *}
{extends file='page.tpl'}

{block name='page_title'}{l s='Sitemap' d='Shop.Theme.Global'}{/block}

{block name='page_content'}
  <div class="sitemap-grid">
    {foreach $sitemapUrls as $group}
      <section class="sitemap-group">
        <h2 class="sitemap-group-title h5">{$group.name}</h2>
        {include file='cms/_partials/sitemap-nested-list.tpl' links=$group.links}
      </section>
    {/foreach}
  </div>
{/block}
