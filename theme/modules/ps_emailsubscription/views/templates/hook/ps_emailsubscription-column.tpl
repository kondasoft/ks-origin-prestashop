{**
 * Compact newsletter signup block (ps_emailsubscription module override for column hooks).
 * Uses the same <ks-newsletter-form> AJAX enhancement and styles as ps_emailsubscription.tpl.
 *}
{$hook_id = $hookName|default:'column'|escape:'html':'UTF-8'}
{$form_id = "emailsubscription_`$hook_id`"}
{$ajax_url = $link->getModuleLink('ps_emailsubscription', 'subscription', [], true)}

<div class="email-signup email-signup-compact" id="emailsubscription_anchor_{$hook_id}">
  <h2 class="email-signup-heading h4">{l s='Newsletter' d='Modules.Emailsubscription.Shop'}</h2>

  <ks-newsletter-form class="email-signup-form-block">
    <form
      id="{$form_id}"
      class="email-signup-form"
      action="{$urls.current_url}#emailsubscription_anchor_{$hook_id}"
      data-ajax-url="{$ajax_url}"
      method="post"
    >
      <div class="email-signup-status" data-status-container>
        {if $msg}
          <div
            id="{$form_id}-status"
            class="alert {if $nw_error}alert-error{else}alert-success{/if}"
            role="{if $nw_error}alert{else}status{/if}"
            tabindex="-1"
          >
            {$msg}
          </div>
        {/if}
      </div>

      <div class="email-signup-fields">
        <label class="visually-hidden" for="{$form_id}-email">
          {l s='Your email address' d='Modules.Emailsubscription.Shop'}
        </label>
        <input
          id="{$form_id}-email"
          class="input email-signup-input"
          type="email"
          name="email"
          value="{$value}"
          placeholder="{l s='Your email address' d='Modules.Emailsubscription.Shop'}"
          autocomplete="email"
          autocapitalize="off"
          spellcheck="false"
          aria-required="true"
          {if $msg && $nw_error}aria-invalid="true" aria-describedby="{$form_id}-status"{/if}
          required
        >
        <button
          class="email-signup-button icon-button"
          type="submit"
          name="submitNewsletter"
          value="1"
          aria-label="{l s='Subscribe to our newsletter' d='Modules.Emailsubscription.Shop'}"
        >
          {include file='_partials/svg-icon.tpl' icon='send' size=18}
        </button>
      </div>

      {capture name='display_gdpr_consent'}{hook h='displayGDPRConsent' id_module=$id_module}{/capture}
      {if isset($smarty.capture.display_gdpr_consent) && $smarty.capture.display_gdpr_consent|trim}
        <div class="email-signup-gdpr">
          {$smarty.capture.display_gdpr_consent nofilter}
        </div>
      {/if}

      {if $conditions}
        <p class="email-signup-conditions">{$conditions}</p>
      {/if}

      {hook h='displayNewsletterRegistration'}

      <input type="hidden" name="blockHookName" value="{$hook_id}">
      <input type="hidden" name="action" value="0">
    </form>
  </ks-newsletter-form>
</div>
