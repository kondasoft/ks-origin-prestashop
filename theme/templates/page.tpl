{**
 * Default page: a title, then the page's content. Page templates extend this file and fill
 * `page_title` and `page_content`. Module pages use the same block names, so keep them.
 * Without a `page_title`, the page shows its meta title.
 *
 * `page_hero` is a full-width band above the page's container, empty by default; a page that
 * fills it (such as catalog/listing/category.tpl with its header) usually empties `page_header`.
 *}
{extends file=$layout}

{block name='content'}
  {block name='page_hero'}{/block}

  <div class="container page">
    {block name='page_header'}
      <h1 class="page-title">{block name='page_title'}{$page.meta.title}{/block}</h1>
    {/block}

    {block name='page_content'}{/block}
  </div>
{/block}
