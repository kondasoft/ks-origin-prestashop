{**
 * Newsletter subscription confirmation page (ps_emailsubscription module front controller override,
 * shown when verifying an email link or posting directly to the subscription controller).
 *}
{extends file='page.tpl'}

{block name='page_title'}
  {l s='Newsletter subscription' d='Modules.Emailsubscription.Shop'}
{/block}

{block name='page_content'}
  <div class="container container-narrow">
    {if !empty($variables.msg)}
      <div class="alert {if !empty($variables.nw_error)}alert-error{else}alert-success{/if}" role="{if !empty($variables.nw_error)}alert{else}status{/if}">
        {$variables.msg}
      </div>
    {/if}

    {if !empty($variables.conditions)}
      <p class="email-signup-conditions">{$variables.conditions}</p>
    {/if}
  </div>
{/block}
