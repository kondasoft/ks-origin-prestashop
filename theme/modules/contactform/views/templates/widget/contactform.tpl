{**
 * Contact form (contactform module override): the message sent or error alert, then the
 * subject (when the shop has several contacts), email, order reference (for a signed-in customer
 * with orders), attachment (when the shop allows it), and message, the GDPR consent
 * (displayGDPRConsent), and the submit button. The fields use the theme's form field markup and
 * styles (_partials/form-fields.tpl, theme.css): the label above the control, marked Optional
 * when the field isn't required.
 *}
<div class="contact-form">
  <form
    class="contact-form-form"
    action="{$urls.pages.contact}"
    method="post"
    {if $contact.allow_file_upload}enctype="multipart/form-data"{/if}
  >
    {if $notifications}
      <div
        class="contact-form-status alert alert-with-icon {if $notifications.nw_error}alert-error{else}alert-success{/if}"
        role="{if $notifications.nw_error}alert{else}status{/if}"
        tabindex="-1"
      >
        {if $notifications.messages|count > 1}
          <ul>
            {foreach $notifications.messages as $notif}
              <li>{$notif}</li>
            {/foreach}
          </ul>
        {else}
          {$notifications.messages.0}
        {/if}
      </div>
    {/if}

    {if !$notifications || $notifications.nw_error}
      {$has_multiple_contacts = $contact.contacts|count > 1}

      {if !$has_multiple_contacts}
        {$first_contact = current($contact.contacts)}
        <input type="hidden" name="id_contact" value="{$first_contact.id_contact|escape:'htmlall':'UTF-8'}">
      {/if}

      <div class="{if $has_multiple_contacts}contact-form-row{else}contact-form-fields{/if}">
        {if $has_multiple_contacts}
          <div class="field">
            <label class="field-label" for="contact-subject">
              {l s='Subject' d='Shop.Forms.Labels'}
            </label>
            <div class="select">
              <select id="contact-subject" name="id_contact" class="input">
                {foreach $contact.contacts as $contact_elt}
                  <option
                    value="{$contact_elt.id_contact|escape:'htmlall':'UTF-8'}"
                    {if isset($smarty.post.id_contact) && $smarty.post.id_contact == $contact_elt.id_contact}selected{/if}
                  >
                    {$contact_elt.name|escape:'htmlall':'UTF-8'}
                  </option>
                {/foreach}
              </select>
              {include file='_partials/svg-icon.tpl' icon='chevron-down' size=18}
            </div>
          </div>
        {/if}

        <div class="field">
          <label class="field-label" for="contact-email">
            {l s='Email address' d='Shop.Forms.Labels'}
          </label>
          <input
            id="contact-email"
            class="input"
            name="from"
            type="email"
            value="{$contact.email}"
            placeholder="{l s='your@email.com' d='Shop.Forms.Help'}"
            autocomplete="email"
            spellcheck="false"
            autocapitalize="off"
            required
          >
        </div>
      </div>

      {if $contact.orders}
        <div class="field">
          <label class="field-label" for="contact-order">
            {l s='Order reference' d='Shop.Forms.Labels'}
            <span class="field-optional">{l s='Optional' d='Shop.Forms.Labels'}</span>
          </label>
          <div class="select">
            <select id="contact-order" name="id_order" class="input">
              <option value="">{l s='Select reference' d='Shop.Forms.Help'}</option>
              {foreach $contact.orders as $order}
                <option
                  value="{$order.id_order}"
                  {if isset($smarty.post.id_order) && $smarty.post.id_order == $order.id_order}selected{/if}
                >
                  {$order.reference}
                </option>
              {/foreach}
            </select>
            {include file='_partials/svg-icon.tpl' icon='chevron-down' size=18}
          </div>
        </div>
      {/if}

      {if $contact.allow_file_upload}
        <div class="field">
          <label class="field-label" for="contact-attachment">
            {l s='Attachment' d='Shop.Forms.Labels'}
            <span class="field-optional">{l s='Optional' d='Shop.Forms.Labels'}</span>
          </label>
          <input
            id="contact-attachment"
            class="input"
            type="file"
            name="fileUpload"
          >
        </div>
      {/if}

      <div class="field">
        <label class="field-label" for="contact-message">
          {l s='Message' d='Shop.Forms.Labels'}
        </label>
        <textarea
          id="contact-message"
          class="input"
          name="message"
          placeholder="{l s='How can we help?' d='Shop.Forms.Help'}"
          rows="6"
          required
        >{if $contact.message}{$contact.message}{/if}</textarea>
      </div>

      {if isset($id_module)}
        <div class="contact-form-gdpr">
          {hook h='displayGDPRConsent' id_module=$id_module}
        </div>
      {/if}

      <div class="contact-form-actions">
        <input type="hidden" name="url" value="">
        <input type="hidden" name="token" value="{$token}">
        <button class="btn btn-accent-solid" type="submit" name="submitMessage" value="1">
          {l s='Send your message' d='Shop.Theme.Actions'}
        </button>
      </div>
    {/if}
  </form>
</div>
