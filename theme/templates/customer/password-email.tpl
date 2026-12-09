{**
 * Forgot password: asks for the account email and sends a reset link. PasswordController assigns
 * its messages to $errors rather than $notifications.
 *}
{extends file='customer/page.tpl'}

{block name='page_container_class'}container container-narrow page-main{/block}

{block name='page_title'}{l s='Forgot your password?' d='Shop.Theme.Customeraccount'}{/block}

{block name='page_content'}
  {include file='_partials/form-errors.tpl' errors=$errors}

  <p>{l s='Please enter the email address you used to register. You will receive a temporary link to reset your password.' d='Shop.Theme.Customeraccount'}</p>

  <form class="form" action="{$urls.pages.password}" method="post">
    <div class="field">
      <label class="field-label" for="email">
        {l s='Email address' d='Shop.Forms.Labels'}<span class="field-required" aria-hidden="true">*</span>
      </label>
      <input
        id="email"
        class="input"
        type="email"
        name="email"
        value="{if isset($smarty.post.email)}{stripslashes($smarty.post.email)}{/if}"
        autocomplete="email"
        spellcheck="false"
        autocapitalize="off"
        required
      >
    </div>

    <div class="form-buttons">
      <button id="send-reset-link" class="btn btn-accent-solid" type="submit" name="submit" value="1">
        {l s='Send reset link' d='Shop.Theme.Actions'}
      </button>
    </div>
  </form>

  <div class="form-footer">
    <p>
      <a id="back-to-login" href="{$urls.pages.authentication}">{l s='Back to login' d='Shop.Theme.Actions'}</a>
    </p>
  </div>
{/block}
