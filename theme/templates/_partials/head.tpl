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

{* Without a preload, the browser requests a font only after it has parsed CSS and laid out text.
   Each bundled font is one variable file covering every weight. Falls back to Assistant when
   ks_origin is disabled. *}
{block name='head_preload'}
  {if isset($modules.ks_origin.typography)}
    {foreach from=$modules.ks_origin.typography.preloads item=fontFile}
      <link rel="preload" href="{$urls.theme_assets}fonts/{$fontFile}" as="font" type="font/woff2" crossorigin>
    {/foreach}
  {else}
    <link rel="preload" href="{$urls.theme_assets}fonts/assistant/assistant-latin-wght.woff2" as="font" type="font/woff2" crossorigin>
  {/if}
{/block}

{block name='stylesheets'}
  {include file='_partials/stylesheets.tpl' stylesheets=$stylesheets}
{/block}

{* Global overrides from Modules > KS Origin > Configure (Colors and Typography). *}
{$ks_has_colors = !empty($modules.ks_origin.colors)}
{$ks_has_font_faces = !empty($modules.ks_origin.typography.font_faces)}
{$ks_has_typography_vars = !empty($modules.ks_origin.typography.css_vars)}
{if $ks_has_colors || $ks_has_font_faces || $ks_has_typography_vars}
  <style>
    {if $ks_has_font_faces}
      {foreach from=$modules.ks_origin.typography.font_faces item=font}
        @font-face {
          font-family: {$font.name};
          font-style: normal;
          font-weight: {$font.weight};
          font-display: swap;
          src: url("{$urls.theme_assets}fonts/{$font.file}") format("woff2");
        }
      {/foreach}
    {/if}
    {if $ks_has_colors || $ks_has_typography_vars}
      :root {
        {if $ks_has_colors}
          {foreach from=$modules.ks_origin.colors item=rgb key=property}
            {$property}: {$rgb};
          {/foreach}
        {/if}
        {if $ks_has_typography_vars}
          {foreach from=$modules.ks_origin.typography.css_vars item=value key=property}
            {$property}: {$value};
          {/foreach}
        {/if}
      }
    {/if}
  </style>
{/if}

{block name='javascript_head'}
  {include file='_partials/javascript.tpl' position='head' javascript=$javascript vars=$js_custom_vars}
{/block}

{* Output of the displayHeader hook: tags modules add to <head>, such as analytics. *}
{$HOOK_HEADER nofilter}
