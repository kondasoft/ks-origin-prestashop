{**
 * Page links, modeled on the pagination of KS Origin for Shopify: previous and next, the page
 * numbers, and an ellipsis for skipped pages. Shown only when there is more than one page.
 *
 * $pagination comes from PrestaShop (on listings, $listing.pagination): should_be_displayed, and
 * pages, each with type (previous, next, page, or spacer), page (its number), url, clickable, and
 * current. Previous and next are left out on the first and last page.
 *
 * data-facets-link lets <ks-facets> (theme.js) load listing pages in place; elsewhere it does nothing.
 *
 * Usage: {include file='_partials/pagination.tpl' pagination=$listing.pagination}
 *}
{if $pagination.should_be_displayed}
  <nav class="pagination" aria-label="{l s='Pagination' d='Shop.Theme.Global'}">
    <ul class="pagination-list" role="list">
      {foreach $pagination.pages as $page}
        {if $page.type == 'previous'}
          {if $page.clickable}
            <li>
              <a class="pagination-link pagination-previous" href="{$page.url}" rel="prev" data-facets-link>
                {include file='_partials/svg-icon.tpl' icon='chevron-left' size=16}
                <span>{l s='Previous' d='Shop.Theme.Actions'}</span>
              </a>
            </li>
          {/if}
        {elseif $page.type == 'next'}
          {if $page.clickable}
            <li>
              <a class="pagination-link pagination-next" href="{$page.url}" rel="next" data-facets-link>
                <span>{l s='Next' d='Shop.Theme.Actions'}</span>
                {include file='_partials/svg-icon.tpl' icon='chevron-right' size=16}
              </a>
            </li>
          {/if}
        {elseif $page.type == 'spacer'}
          <li><span class="pagination-spacer" aria-hidden="true">&hellip;</span></li>
        {elseif $page.current}
          <li>
            <span class="pagination-current" aria-current="page">
              <span class="visually-hidden">{l s='Page' d='Shop.Theme.Global'}</span>
              {$page.page}
            </span>
          </li>
        {else}
          <li>
            <a class="pagination-link" href="{$page.url}" data-facets-link>
              <span class="visually-hidden">{l s='Page' d='Shop.Theme.Global'}</span>
              {$page.page}
            </a>
          </li>
        {/if}
      {/foreach}
    </ul>
  </nav>
{/if}
