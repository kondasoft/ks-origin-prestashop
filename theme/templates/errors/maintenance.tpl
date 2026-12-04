{**
 * Maintenance page, shown to visitors while the shop is in maintenance mode
 * (Shop Parameters > General > Maintenance). Allowed IP addresses see the shop as usual.
 *}
{extends file='layouts/layout-error.tpl'}

{block name='content'}
  {$HOOK_MAINTENANCE nofilter}

  <h1 class="page-title">{l s='We\'ll be back soon.' d='Shop.Theme.Global'}</h1>

  {if $maintenance_text}
    <div class="error-page-text">{$maintenance_text nofilter}</div>
  {/if}
{/block}
