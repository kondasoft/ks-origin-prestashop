{** Search results keep the query editable above the standard listing and filters. *}
{extends file='catalog/listing/product-list.tpl'}

{block name='page_title'}
  {* Captured so {$search_title} escapes the query: {l} prints its sprintf values as they are. *}
  {if $search_string|trim}
    {capture assign='search_title'}{l s='Search results for "%search_term%"' sprintf=['%search_term%' => $search_string|trim] d='Shop.Theme.Catalog'}{/capture}
    {$search_title}
  {elseif $search_tag}
    {$listing.label}
  {else}
    {l s='Search' d='Shop.Theme.Catalog'}
  {/if}
{/block}

{block name='product_list_header'}
  {include file='_partials/search-form.tpl' form_id='search-page-form' query=$search_string predictive=false}
{/block}

{block name='product_list_empty'}
  {if $search_string|trim || $search_tag}
    <p class="listing-empty">{l s='No matches were found for your search' d='Shop.Theme.Catalog'}</p>
  {/if}
{/block}
