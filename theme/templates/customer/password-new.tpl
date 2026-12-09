{**
 * Reset password: sets a new password from a reset link. Uses <ks-password-input> (theme.js) for
 * the password show/hide toggle and the shop's password length policy.
 *}
{extends file='customer/page.tpl'}

{block name='page_container_class'}container container-narrow page-main{/block}

{block name='page_title'}{l s='Reset your password' d='Shop.Theme.Customeraccount'}{/block}

{block name='page_content'}
  {include file='_partials/form-errors.tpl' errors=$errors}

  <p>
    {l s='Email address: %email%' d='Shop.Theme.Customeraccount' sprintf=['%email%' => stripslashes($customer_email)]}
  </p>

  <form class="form" action="{$urls.pages.password}" method="post">
    <div class="field">
      <label class="field-label" for="field-password">
        {l s='New password' d='Shop.Forms.Labels'}<span class="field-required" aria-hidden="true">*</span>
      </label>
      <ks-password-input class="password-input">
        <input
          id="field-password"
          class="input"
          type="password"
          name="passwd"
          value=""
          autocomplete="new-password"
          minlength="{$configuration.password_policy.minimum_length|default:8}"
          maxlength="{$configuration.password_policy.maximum_length|default:72}"
          spellcheck="false"
          autocapitalize="off"
          required
        >
        <button
          class="icon-button password-input-toggle"
          type="button"
          aria-controls="field-password"
          aria-pressed="false"
          aria-label="{l s='Show password' d='Shop.Theme.Actions'}"
          data-password-toggle
          hidden
        >
          {include file='_partials/svg-icon.tpl' icon='eye' size=20}
          {include file='_partials/svg-icon.tpl' icon='eye-off' size=20}
        </button>
      </ks-password-input>
    </div>

    <div class="field">
      <label class="field-label" for="field-confirmation-passwd">
        {l s='Confirmation' d='Shop.Forms.Labels'}<span class="field-required" aria-hidden="true">*</span>
      </label>
      <ks-password-input class="password-input">
        <input
          id="field-confirmation-passwd"
          class="input"
          type="password"
          name="confirmation"
          value=""
          autocomplete="new-password"
          minlength="{$configuration.password_policy.minimum_length|default:8}"
          maxlength="{$configuration.password_policy.maximum_length|default:72}"
          spellcheck="false"
          autocapitalize="off"
          required
        >
        <button
          class="icon-button password-input-toggle"
          type="button"
          aria-controls="field-confirmation-passwd"
          aria-pressed="false"
          aria-label="{l s='Show password' d='Shop.Theme.Actions'}"
          data-password-toggle
          hidden
        >
          {include file='_partials/svg-icon.tpl' icon='eye' size=20}
          {include file='_partials/svg-icon.tpl' icon='eye-off' size=20}
        </button>
      </ks-password-input>
    </div>

    <input type="hidden" name="token" id="token" value="{$customer_token}">
    <input type="hidden" name="id_customer" id="id_customer" value="{$id_customer}">
    <input type="hidden" name="reset_token" id="reset_token" value="{$reset_token}">

    <div class="form-buttons">
      <button class="btn btn-accent-solid" type="submit" name="submit" value="1">
        {l s='Change Password' d='Shop.Theme.Actions'}
      </button>
    </div>
  </form>

  <div class="form-footer">
    <p>
      <a id="back-to-login" href="{$urls.pages.authentication}">{l s='Back to login' d='Shop.Theme.Actions'}</a>
    </p>
  </div>
{/block}
