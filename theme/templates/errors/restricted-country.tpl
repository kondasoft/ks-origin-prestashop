{**
 * Shown when the shop blocks visitors from the visitor's country (International > Locations > Countries).
 *}
{extends file='layouts/layout-error.tpl'}

{block name='content'}
  <h1 class="page-title">{l s='403 Forbidden' d='Shop.Theme.Global'}</h1>
  <p>{l s='You cannot access this store from your country. We apologize for the inconvenience.' d='Shop.Theme.Global'}</p>
{/block}
