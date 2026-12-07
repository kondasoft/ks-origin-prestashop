{**
 * Messages PrestaShop shows after an action, such as a saved address or a form error.
 * The layout includes it on every page, and PrestaShop also renders it on its own for AJAX
 * responses.
 *}
{if isset($notifications)}
  <div id="notifications" class="container notifications">
    {foreach ['error', 'warning', 'success', 'info'] as $type}
      {if $notifications.$type}
        <div class="alert alert-with-icon alert-{$type}" role="{if $type == 'error'}alert{else}status{/if}">
          {if $notifications.$type|count > 1}
            <ul>
              {foreach $notifications.$type as $notification}
                <li>{$notification nofilter}</li>
              {/foreach}
            </ul>
          {else}
            {$notifications.$type.0 nofilter}
          {/if}
        </div>
      {/if}
    {/foreach}
  </div>
{/if}
