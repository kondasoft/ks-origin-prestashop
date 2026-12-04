{**
 * Home page. The content modules (slider, featured products, ...) render in the displayHome hook,
 * which comes in a later step: their templates need the theme's product list partials first.
 *}
{extends file='page.tpl'}

{block name='page_title'}{$shop.name}{/block}
