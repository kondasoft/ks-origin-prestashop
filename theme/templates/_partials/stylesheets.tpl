{**
 * Stylesheets registered for the page: the theme's assets/css/theme.css and any CSS modules add.
 *}
{foreach $stylesheets.external as $stylesheet}
  <link rel="stylesheet" href="{$stylesheet.uri}" media="{$stylesheet.media}">
{/foreach}

{foreach $stylesheets.inline as $stylesheet}
  <style>
    {$stylesheet.content nofilter}
  </style>
{/foreach}
