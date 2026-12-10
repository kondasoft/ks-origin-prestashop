{**
 * Suppliers page, listing the active suppliers (catalog/_partials/entity-list.tpl). Not checked by
 * PrestaShop's validator, but the supplier controller (SupplierController) needs it and assigns
 * the suppliers to $suppliers. The page shows only while "Display suppliers" is on (Catalog >
 * Brands & Suppliers > Suppliers); otherwise the controller sends shoppers to the 404 page.
 *}
{extends file='page.tpl'}

{block name='page_title'}{l s='Suppliers' d='Shop.Theme.Catalog'}{/block}

{block name='page_content'}
  {if !empty($suppliers)}
    {include file='catalog/_partials/entity-list.tpl' entities=$suppliers}
  {else}
    <div class="alert alert-with-icon alert-info" role="status">
      <p>{l s='No suppliers found.' d='Shop.Theme.Catalog'}</p>
    </div>
  {/if}
{/block}
