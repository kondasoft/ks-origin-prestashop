{**
 * Home page: the modules in the displayHome hook ($HOOK_HOME), in their order in Design > Positions.
 * The theme hooks its homepage modules there (config/theme.yml), starting with the hero (ks_hero).
 * Each module sets its own width, so the hook's output is outside the page container, and the
 * page has no title of its own: the first hero block's heading is the page's h1.
 *}
{extends file='page.tpl'}

{block name='content'}
  {block name='hook_home'}
    {$HOOK_HOME nofilter}
  {/block}
{/block}
