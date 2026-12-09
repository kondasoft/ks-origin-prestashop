{**
 * A form's own errors, above its fields: the ones PrestaShop gives the form as a whole
 * ($errors[''], such as "Authentication failed." on sign in), in an error alert. Each field shows
 * its own errors below it (form-field-errors.tpl).
 *
 * Usage: {include file='_partials/form-errors.tpl' errors=$errors['']}
 * Parameters: errors (a list of messages)
 *}
{if !empty($errors)}
  <div class="alert alert-with-icon alert-error form-errors" role="alert">
    {if $errors|count > 1}
      <ul>
        {foreach $errors as $error}
          <li>{$error|nl2br nofilter}</li>
        {/foreach}
      </ul>
    {else}
      {foreach $errors as $error}<p>{$error|nl2br nofilter}</p>{/foreach}
    {/if}
  </div>
{/if}
