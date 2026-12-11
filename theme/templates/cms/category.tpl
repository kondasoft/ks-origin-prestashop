{**
 * CMS category (Design > Pages): the category's name and description, then its subcategories and
 * pages as a list of links, each with its meta description below the title when it has one.
 *}
{extends file='page.tpl'}

{block name='page_container_class'}container container-content page-main{/block}

{block name='page_title'}
  {$cms_category.name}
{/block}

{block name='page_description'}
  {if $cms_category.description}
    <div class="page-description rte">{$cms_category.description nofilter}</div>
  {/if}
{/block}

{block name='page_content'}
  <section id="content" class="page-content">
    {block name='cms_sub_categories'}
      {if $sub_categories}
        <ul class="cms-links">
          {foreach $sub_categories as $sub_category}
            <li>
              <a class="cms-link" href="{$sub_category.link}">
                <span class="cms-link-text">
                  <span class="cms-link-title">{$sub_category.name}</span>
                  {if $sub_category.description}
                    <span class="cms-link-description">{$sub_category.description|strip_tags|truncate:160:'…'}</span>
                  {/if}
                </span>
                {include file='_partials/svg-icon.tpl' icon='chevron-right' size=18}
              </a>
            </li>
          {/foreach}
        </ul>
      {/if}
    {/block}

    {block name='cms_sub_pages'}
      {if $cms_pages}
        <ul class="cms-links">
          {foreach $cms_pages as $cms_page}
            <li>
              <a class="cms-link" href="{$cms_page.link}">
                <span class="cms-link-text">
                  <span class="cms-link-title">{$cms_page.meta_title}</span>
                  {if $cms_page.meta_description}
                    <span class="cms-link-description">{$cms_page.meta_description}</span>
                  {/if}
                </span>
                {include file='_partials/svg-icon.tpl' icon='chevron-right' size=18}
              </a>
            </li>
          {/foreach}
        </ul>
      {/if}
    {/block}
  </section>
{/block}
