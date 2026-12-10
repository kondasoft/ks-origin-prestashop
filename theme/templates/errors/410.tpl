{**
 * Gone (410), for a disabled product or category whose redirection is set to 410. Not checked by
 * PrestaShop's validator, but the product and category controllers need it. Laid out like the
 * 404 page (errors/404.tpl): centred, the error code above the title, a short text, and a button
 * back to the homepage.
 *}
{extends file='page.tpl'}

{block name='page_container_class'}container container-narrow page-main error-page{/block}

{block name='page_header'}
  <p class="error-page-code">{l s='Error 410' d='Shop.Theme.Global'}</p>
  <h1 class="page-title">{block name='page_title'}{l s='Page no longer available' d='Shop.Theme.Global'}{/block}</h1>
  <p class="page-description">{l s='The page you were looking for has been removed from the shop.' d='Shop.Theme.Global'}</p>
{/block}

{block name='page_content'}
  <a class="btn btn-accent-solid" href="{$urls.pages.index}">{l s='Return home' d='Shop.Theme.Global'}</a>
{/block}
