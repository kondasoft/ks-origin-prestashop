{**
 * CMS page, such as About us, Delivery, FAQs, or Terms and conditions (Design > Pages).
 * Renders the page's rich-text content inside the narrow content container and fires the core
 * CMS hooks.
 *}
{extends file='page.tpl'}

{block name='page_container_class'}container container-content page-main{/block}

{block name='page_title'}
  {$cms.meta_title}
{/block}

{block name='page_content'}
  <section id="content" class="page-content rte js-page-content-cms">
    {block name='cms_content'}
      {$cms.content nofilter}
    {/block}

    {block name='hook_cms_dispute_information'}
      {hook h='displayCMSDisputeInformation'}
    {/block}

    {block name='hook_cms_print_button'}
      {hook h='displayCMSPrintButton'}
    {/block}
  </section>
{/block}
