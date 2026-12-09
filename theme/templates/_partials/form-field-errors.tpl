{**
 * A form field's errors below its control (_partials/form-fields.tpl), from PrestaShop's
 * validation when the form was sent. The control names it with aria-describedby.
 *
 * Parameters (from form-fields.tpl): field, field_id
 *}
{if !empty($field.errors)}
  <div id="{$field_id}-error" class="field-error">
    {foreach $field.errors as $error}
      <p>{$error|nl2br nofilter}</p>
    {/foreach}
  </div>
{/if}
