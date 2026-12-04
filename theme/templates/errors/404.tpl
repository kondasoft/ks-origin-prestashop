{**
 * Page not found (404), shown for missing products, categories, and pages.
 *}
{extends file='page.tpl'}

{block name='page_title'}{l s='The page you are looking for was not found.' d='Shop.Theme.Global'}{/block}

{block name='page_content'}
  <p><a href="{$urls.pages.index}">{l s='Home' d='Shop.Theme.Global'}</a></p>
{/block}
