{**
 * Page not found (404), shown for missing products, categories, and pages: centred, the error
 * code above the title, a short text, and a button back to the homepage. Laid out like the 410
 * page (errors/410.tpl).
 *}
{extends file='page.tpl'}

{block name='page_container_class'}container container-narrow page-main error-page{/block}

{block name='page_header'}
  <p class="error-page-code">{l s='Error 404' d='Shop.Theme.Global'}</p>
  <h1 class="page-title">{block name='page_title'}{l s='Page not found' d='Shop.Theme.Global'}{/block}</h1>
  <p class="page-description">{l s='The page you were looking for does not exist or may have been moved.' d='Shop.Theme.Global'}</p>
{/block}

{block name='page_content'}
  <a class="btn btn-accent-solid" href="{$urls.pages.index}">{l s='Return home' d='Shop.Theme.Global'}</a>
{/block}
