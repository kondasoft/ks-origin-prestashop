{**
 * One field of the forms PrestaShop builds (sign in, customer details, address, and modules'
 * forms). PrestaShop renders this file for each field with {form_field field=$field}.
 *
 * - Text fields, dropdowns, and text areas: the label above the control, then the help text
 *   (availableValues.comment) and the field's errors.
 * - A required field's label ends with an asterisk, hidden from screen readers, which announce the
 *   control's required attribute instead. A checkbox label with help text below it (PrestaShop
 *   puts it after a <br>) gets the asterisk before the help text.
 * - Password: a Show button beside the field (<ks-password-input> in theme.js). A new password
 *   (autocomplete new-password) gets the shop's length limits.
 * - Checkbox: the box beside its label, which may hold links (the privacy policy).
 * - Radio buttons: a group under its legend (the Social title).
 * - The country dropdown keeps core's js-country class, which the address form's script uses to
 *   load the fields of the chosen country.
 *
 * Each field's wrapper has data-field-name, for layouts that place fields by name (the address
 * form's columns in theme.css).
 *
 * Errors and help text are tied to the control with aria-describedby, and a field with errors is
 * marked aria-invalid. Modules add HTML attributes to fields through $field.attr.
 *
 * Parameters: field (PrestaShop's FormField as an array), id_prefix (optional, prefix for the
 * ids, for two forms on one page)
 *}
{$id_prefix = $id_prefix|default:''}
{$field_id = "`$id_prefix`field-`$field.name`"}
{$comment = ''}
{$placeholder = ''}
{if $field.type != 'select' && $field.type != 'countrySelect' && $field.type != 'radio-buttons'}
  {if isset($field.availableValues.comment)}{$comment = $field.availableValues.comment}{/if}
  {if isset($field.availableValues.placeholder)}{$placeholder = $field.availableValues.placeholder}{/if}
{/if}
{$has_errors = !empty($field.errors)}
{$required_marker = ''}
{if $field.required}{$required_marker = '<span class="field-required" aria-hidden="true">*</span>'}{/if}
{$choice_label = $field.label}
{if $field.required && $field.type == 'checkbox'}
  {if strpos($choice_label, '<br>') !== false}
    {$choice_label = $choice_label|replace:'<br>':"`$required_marker`<br>"}
  {else}
    {$choice_label = "`$choice_label``$required_marker`"}
  {/if}
{/if}

{capture assign='field_attr'}{foreach $field.attr|default:[] as $attr_name => $attr_value} {$attr_name|escape:'html'}="{$attr_value|escape:'html'}"{/foreach}{/capture}
{capture assign='described_by'}{strip}
  {if $comment}{$field_id}-hint {/if}
  {if $has_errors}{$field_id}-error{/if}
{/strip}{/capture}
{capture assign='control_attr'}{strip}
  {if $field.required} required{/if}
  {if $described_by|trim} aria-describedby="{$described_by|trim}"{/if}
  {if $has_errors} aria-invalid="true"{/if}
{/strip}{/capture}

{if $field.type == 'hidden'}
  {block name='form_field_item_hidden'}
    <input type="hidden" name="{$field.name}" value="{$field.value}"{$field_attr nofilter}>
  {/block}

{elseif $field.type == 'checkbox'}
  {block name='form_field_item_checkbox'}
    <div class="field field-checkbox" data-field-name="{$field.name}">
      <label class="field-choice" for="{$field_id}">
        <input
          id="{$field_id}"
          type="checkbox"
          name="{$field.name}"
          value="1"
          {if $field.value}checked{/if}
          {$control_attr nofilter}
          {$field_attr nofilter}
        >
        <span class="field-choice-label">{$choice_label nofilter}</span>
      </label>
      {include file='_partials/form-field-errors.tpl'}
    </div>
  {/block}

{elseif $field.type == 'radio-buttons'}
  {block name='form_field_item_radio'}
    <fieldset class="field field-radios" data-field-name="{$field.name}"{if $has_errors} aria-describedby="{$field_id}-error"{/if}>
      <legend class="field-label">{$field.label}{$required_marker nofilter}</legend>
      <div class="field-choices">
        {foreach $field.availableValues as $value => $label}
          <label class="field-choice" for="{$field_id}-{$value}">
            <input
              id="{$field_id}-{$value}"
              type="radio"
              name="{$field.name}"
              value="{$value}"
              {if $value == $field.value}checked{/if}
              {if $field.required}required{/if}
              {$field_attr nofilter}
            >
            <span class="field-choice-label">{$label}</span>
          </label>
        {/foreach}
      </div>
      {include file='_partials/form-field-errors.tpl'}
    </fieldset>
  {/block}

{else}
  <div class="field" data-field-name="{$field.name}">
    <label class="field-label" for="{$field_id}">{$field.label}{$required_marker nofilter}</label>

    {if $field.type == 'select' || $field.type == 'countrySelect'}
      {block name='form_field_item_select'}
        {* "-- please choose --" is selected while no option has the field's value. *}
        {$selected_value = null}
        {foreach $field.availableValues as $value => $label}
          {if $field.value !== '' && $field.value !== null && $value == $field.value}{$selected_value = $value}{/if}
        {/foreach}
        <div class="select">
          <select
            id="{$field_id}"
            class="input{if $field.type == 'countrySelect'} js-country{/if}"
            name="{$field.name}"
            {if $field.autocomplete}autocomplete="{$field.autocomplete}"{/if}
            {$control_attr nofilter}
            {$field_attr nofilter}
          >
            <option value="" disabled{if $selected_value === null} selected{/if}>{l s='-- please choose --' d='Shop.Forms.Labels'}</option>
            {foreach $field.availableValues as $value => $label}
              <option value="{$value}"{if $selected_value !== null && $value == $selected_value} selected{/if}>{$label}</option>
            {/foreach}
          </select>
          {include file='_partials/svg-icon.tpl' icon='chevron-down' size=18}
        </div>
      {/block}

    {elseif $field.type == 'password'}
      {block name='form_field_item_password'}
        {* The shop's password policy applies to new passwords only: an existing one may predate it. *}
        {$is_new_password = $field.autocomplete == 'new-password'}
        <ks-password-input class="password-input">
          <input
            id="{$field_id}"
            class="input"
            type="password"
            name="{$field.name}"
            value=""
            {if $field.autocomplete}autocomplete="{$field.autocomplete}"{/if}
            {if $is_new_password}
              minlength="{$configuration.password_policy.minimum_length|default:8}"
              maxlength="{$configuration.password_policy.maximum_length|default:72}"
            {/if}
            spellcheck="false"
            autocapitalize="off"
            {$control_attr nofilter}
            {$field_attr nofilter}
          >
          <button
            class="icon-button password-input-toggle"
            type="button"
            aria-controls="{$field_id}"
            aria-pressed="false"
            aria-label="{l s='Show password' d='Shop.Theme.Actions'}"
            data-password-toggle
            hidden
          >
            {include file='_partials/svg-icon.tpl' icon='eye' size=20}
            {include file='_partials/svg-icon.tpl' icon='eye-off' size=20}
          </button>
        </ks-password-input>
      {/block}

    {elseif $field.type == 'textarea'}
      {block name='form_field_item_textarea'}
        <textarea
          id="{$field_id}"
          class="input"
          name="{$field.name}"
          {if $placeholder}placeholder="{$placeholder}"{/if}
          {if $field.maxLength}maxlength="{$field.maxLength}"{/if}
          {if isset($field.availableValues.rows)}rows="{$field.availableValues.rows}"{/if}
          {$control_attr nofilter}
          {$field_attr nofilter}
        >{$field.value|default:''}</textarea>
      {/block}

    {else}
      {block name='form_field_item_other'}
        {* PrestaShop's own birthday field is a text field with a placeholder; a module's
           'birthday' field gets a date picker. *}
        <input
          id="{$field_id}"
          class="input"
          type="{if $field.type == 'birthday'}date{else}{$field.type}{/if}"
          name="{$field.name}"
          value="{$field.value}"
          {if $field.autocomplete}autocomplete="{$field.autocomplete}"{/if}
          {if $placeholder}placeholder="{$placeholder}"{/if}
          {if $field.maxLength}maxlength="{$field.maxLength}"{/if}
          {if !empty($field.minLength)}minlength="{$field.minLength}"{/if}
          {if $field.type == 'email'}spellcheck="false" autocapitalize="off"{/if}
          {$control_attr nofilter}
          {$field_attr nofilter}
        >
      {/block}
    {/if}

    {if $comment}
      <p id="{$field_id}-hint" class="field-hint">{$comment}</p>
    {/if}

    {block name='form_field_errors'}
      {include file='_partials/form-field-errors.tpl'}
    {/block}
  </div>
{/if}
