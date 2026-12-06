{**
 * Category page: the product listing (product-list.tpl) with the category header above it, in
 * the full-width `page_hero` band, in place of the plain page title. Below the products, the
 * category's additional description, when it has one (Catalog > Categories > Additional
 * description).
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
  {$smarty.block.parent}

  {if !empty($category.additional_description)}
    <div class="category-additional-description rte">
      {$category.additional_description nofilter}
    </div>
  {/if}
{/block}
