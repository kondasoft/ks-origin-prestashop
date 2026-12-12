{**
 * Category page: the product listing (product-list.tpl) with the category header above it, in
 * the full-width `page_hero` band, in place of the plain page title. Links to the current
 * category's children come before the listing. The additional description comes after it.
 *
 * $category is the current category: name, description and additional_description (HTML from
 * the back office editor), and cover (its image, or null). $subcategories lists its active
 * child categories.
 *}
{extends file='catalog/listing/product-list.tpl'}

{block name='page_hero'}
  {include file='catalog/_partials/category-header.tpl' category=$category}
{/block}

{block name='page_header'}{/block}

{block name='page_content'}
  {* The children's names as links, under a "Subcategories" heading. *}
  {if !empty($subcategories)}
    <nav class="subcategory-nav" aria-labelledby="subcategory-nav-title">
      <h2 id="subcategory-nav-title" class="subcategory-nav-title">{l s='Subcategories' d='Shop.Theme.Category'}</h2>
      <ul class="subcategory-nav-list" role="list">
        {foreach $subcategories as $subcategory}
          <li><a class="subcategory-nav-link" href="{$subcategory.url}">{$subcategory.name}</a></li>
        {/foreach}
      </ul>
    </nav>
  {/if}

  {$smarty.block.parent}

  {if !empty($category.additional_description)}
    <div class="category-additional-description rte">
      {$category.additional_description nofilter}
    </div>
  {/if}
{/block}
