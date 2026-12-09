{**
 * Contact page: the title and a short invitation to write (a theme string, which merchants can
 * change in International > Translations), then the contact form hooked to displayContactContent
 * (the contactform module).
 *}
{extends file='page.tpl'}

{block name='page_container_class'}container container-content page-main{/block}

{block name='page_title'}
  {l s='Contact us' d='Shop.Theme.Global'}
{/block}

{block name='page_description'}
  <p class="page-description">
    {l s='Have a question or need help? Send us a message and we\'ll get back to you as soon as possible.' d='Shop.Theme.Global'}
  </p>
{/block}

{block name='page_content'}
  <section id="content" class="page-content">
    {hook h='displayContactContent'}
  </section>
{/block}
