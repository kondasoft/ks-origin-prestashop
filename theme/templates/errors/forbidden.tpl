{**
 * Forbidden (403). PrestaShop shows it when it blocks a request, without the normal header and
 * footer.
 *}
{extends file='layouts/layout-error.tpl'}

{block name='content'}
  <h1 class="page-title">{l s='403 Forbidden' d='Shop.Theme.Global'}</h1>
{/block}
