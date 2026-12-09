{**
 * Forgot password confirmation: shown after requesting a reset link. PasswordController assigns
 * its message to $successes rather than $notifications.
 *}
{extends file='customer/page.tpl'}

{block name='page_container_class'}container container-narrow page-main{/block}

{block name='page_title'}{l s='Forgot your password?' d='Shop.Theme.Customeraccount'}{/block}

{block name='page_content'}
  {if !empty($successes)}
    <div class="alert alert-with-icon alert-success" role="status">
      {if $successes|count > 1}
        <ul>
          {foreach $successes as $success}
            <li>{$success}</li>
          {/foreach}
        </ul>
      {else}
        {foreach $successes as $success}<p>{$success}</p>{/foreach}
      {/if}
    </div>
  {/if}

  <div class="form-footer">
    <a id="back-to-login" class="btn btn-text-outline" href="{$urls.pages.authentication}">
      {l s='Back to login' d='Shop.Theme.Actions'}
    </a>
  </div>
{/block}
