{**
 * Brands page, listing the active brands (catalog/_partials/entity-list.tpl). Not checked by
 * PrestaShop's validator, but the brand controller (ManufacturerController) needs it and assigns
 * the brands to $brands.
 *}
{extends file='page.tpl'}

{block name='page_title'}{l s='Brands' d='Shop.Theme.Catalog'}{/block}

{block name='page_content'}
  {if !empty($brands)}
    {include file='catalog/_partials/entity-list.tpl' entities=$brands}
  {else}
    <div class="alert alert-with-icon alert-info" role="status">
      <p>{l s='No brands found.' d='Shop.Theme.Catalog'}</p>
    </div>
  {/if}
{/block}
