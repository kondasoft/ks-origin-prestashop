{**
 * One saved address card on the Your addresses page (customer/addresses.tpl): alias, formatted
 * address, optional extra fields from displayAdditionalCustomerAddressFields, and Edit/Delete
 * links.
 *
 * Parameters: address (one item of $customer.addresses)
 *}
{block name='address_block_item'}
  <article id="address-{$address.id}" class="address-card" data-id-address="{$address.id}">
    <h2 class="address-card-alias">{$address.alias}</h2>

    <address class="address-card-body">{$address.formatted nofilter}</address>

    {capture name='displayAdditionalCustomerAddressFields'}{hook h='displayAdditionalCustomerAddressFields' address=$address}{/capture}
    {if $smarty.capture.displayAdditionalCustomerAddressFields}
      <div class="address-card-extra">
        {$smarty.capture.displayAdditionalCustomerAddressFields nofilter}
      </div>
    {/if}

    {block name='address_block_item_actions'}
      <div class="address-card-actions">
        <a
          href="{url entity=address id=$address.id}"
          data-link-action="edit-address"
          aria-label="{l s='Edit address: %addressAlias%' sprintf=['%addressAlias%' => $address.alias|lower] d='Shop.Theme.Actions'}"
        >
          {l s='Edit' d='Shop.Theme.Actions'}
        </a>

        <a
          class="address-card-delete"
          href="{url entity=address id=$address.id params=['delete' => 1, 'token' => $token]}"
          data-link-action="delete-address"
          aria-label="{l s='Delete address: %addressAlias%' sprintf=['%addressAlias%' => $address.alias|lower] d='Shop.Theme.Actions'}"
        >
          {l s='Delete' d='Shop.Theme.Actions'}
        </a>
      </div>
    {/block}
  </article>
{/block}
