{**
 * Product Comments review form, in a panel beside the reviews from 1200px (below them on smaller
 * screens): one star control per rating criterion the module applies to the product, the name for
 * guests, the title, and the review. <ks-product-reviews> submits it and shows the result.
 *
 * Shows only when the shopper may post (the module's guest setting and minimum time between
 * reviews) and the product has a criterion: the module can't save a review without a rating.
 * Its name and title fields allow 64 bytes, which the script checks, so a name with accented
 * letters isn't cut short by the server.
 *}
{if !empty($post_allowed) && !empty($criterions)}
  <aside class="product-review-panel" aria-labelledby="product-review-form-title">
    <h3 id="product-review-form-title" class="product-review-panel-title">{l s='Write your review' d='Modules.Productcomments.Shop'}</h3>

    <form
      class="product-review-form"
      method="post"
      action="{$post_comment_url}"
      data-review-form
      data-review-moderated="{if $moderation_active}true{else}false{/if}"
      data-review-error="{l s='Your review could not be sent.' d='Shop.Theme.Catalog'}"
      data-review-too-long="{l s='Please shorten this text.' d='Shop.Theme.Catalog'}"
      data-review-success-message="{if $moderation_active}{l s='Your review was submitted and will appear once it is approved.' d='Shop.Theme.Catalog'}{else}{l s='Your review was added.' d='Shop.Theme.Catalog'}{/if}"
    >
      {foreach $criterions as $criterion}
        <fieldset class="field product-review-criterion">
          <legend class="field-label">{$criterion.name}</legend>
          <div class="product-review-stars">
            {for $grade = 1 to 5}
              <label>
                <input class="visually-hidden" type="radio" name="criterion[{$criterion.id_product_comment_criterion}]" value="{$grade}" required>
                {include file='_partials/svg-icon.tpl' icon='star' size=28}
                <span class="visually-hidden">{l s='%rating% out of 5' d='Shop.Theme.Catalog' sprintf=['%rating%' => $grade]}</span>
              </label>
            {/for}
          </div>
        </fieldset>
      {/foreach}

      {if !$logged}
        <div class="field">
          <label class="field-label" for="product-review-name">{l s='Your name' d='Modules.Productcomments.Shop'}</label>
          <input class="input" id="product-review-name" name="customer_name" type="text" autocomplete="name" maxlength="64" data-max-bytes="64" required>
        </div>
      {/if}

      <div class="field">
        <label class="field-label" for="product-review-title">{l s='Title' d='Modules.Productcomments.Shop'}</label>
        <input class="input" id="product-review-title" name="comment_title" type="text" maxlength="64" data-max-bytes="64" required>
      </div>
      <div class="field">
        <label class="field-label" for="product-review-content">{l s='Review' d='Modules.Productcomments.Shop'}</label>
        <textarea class="input" id="product-review-content" name="comment_content" rows="5" required></textarea>
      </div>

      {hook h='displayGDPRConsent' mod='psgdpr' id_module=$id_module}
      <p class="alert alert-error" role="alert" data-review-form-error hidden></p>
      <p class="alert alert-success" data-review-form-success hidden></p>

      <div>
        <button class="btn btn-accent-solid" type="submit">{l s='Send' d='Modules.Productcomments.Shop'}</button>
      </div>
    </form>
  </aside>
{/if}
