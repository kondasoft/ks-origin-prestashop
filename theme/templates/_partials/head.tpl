{**
 * Contents of <head>: SEO tags, icons, and the CSS and JavaScript PrestaShop, modules, and the
 * theme registered for this page.
 *}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

{block name='head_seo'}
  <title>{block name='head_seo_title'}{$page.meta.title}{/block}</title>
  {hook h='displayAfterTitleTag'}
  <meta name="description" content="{block name='head_seo_description'}{$page.meta.description}{/block}">

  {if $page.meta.robots !== 'index'}
    <meta name="robots" content="{$page.meta.robots}">
  {/if}

  {if $page.canonical}
    <link rel="canonical" href="{$page.canonical}">
  {/if}

  {foreach from=$urls.alternative_langs item=pageUrl key=code}
    <link rel="alternate" href="{$pageUrl}" hreflang="{$code}">
  {/foreach}

  {* Structured data (JSON-LD) built by PrestaShop, since 9.2. 320 = JSON_UNESCAPED_SLASHES + JSON_UNESCAPED_UNICODE. *}
  {if !empty($structured_data)}
    {foreach from=$structured_data item=element}
      <script type="application/ld+json">{$element|@json_encode:320 nofilter}</script>
    {/foreach}
  {/if}

  {block name='head_open_graph'}
    <meta property="og:title" content="{$page.meta.title}">
    <meta property="og:description" content="{$page.meta.description}">
    <meta property="og:url" content="{$urls.current_url}">
    <meta property="og:site_name" content="{$shop.name}">
    {if $page.page_name != 'product'}<meta property="og:type" content="website">{/if}
  {/block}
{/block}

<link rel="icon" href="{$shop.favicon}?{$shop.favicon_update_time}">

{* Without a preload, the browser requests the font only after it has parsed theme.css and laid
   out text. One variable file covers every weight. Keep the path in step with @font-face in theme.css. *}
{block name='head_preload'}
  <link rel="preload" href="{$urls.theme_assets}fonts/assistant/assistant-latin-wght.woff2" as="font" type="font/woff2" crossorigin>
{/block}

{block name='stylesheets'}
  {include file='_partials/stylesheets.tpl' stylesheets=$stylesheets}
{/block}

{* Global color overrides from Modules > KS Origin > Configure > Colors. *}
{if !empty($modules.ks_origin.colors)}
  <style>
    :root {
      {foreach from=$modules.ks_origin.colors item=rgb key=property}
        {$property}: {$rgb};
      {/foreach}
    }
  </style>
{/if}

{block name='javascript_head'}
  {include file='_partials/javascript.tpl' position='head' javascript=$javascript vars=$js_custom_vars}
{/block}

{* Output of the displayHeader hook: tags modules add to <head>, such as analytics. *}
{$HOOK_HEADER nofilter}
