{**
 * Customization fields (Catalog > Products > Options > Customization): a text field or an image
 * upload each, saved with "Save customization" before the product goes in the cart. A form of its
 * own that posts to the product page, which saves the fields and puts the customization's id in
 * the Add to cart form. Also rendered on its own by the product refresh (js-product-customization).
 * Nothing in catalog mode.
 *
 * $customizations.fields: each has id_customization_field, label, type (text or image),
 * required, input_name, text (the saved text), is_customized, image (the saved image), and
 * remove_image_url.
 *}
{if !$configuration.is_catalog}
  <section class="product-customization js-product-customization">
    <h2 class="product-customization-title">{l s='Product customization' d='Shop.Theme.Catalog'}</h2>

    {block name='product_customization_form'}
      <form class="product-customization-form" method="post" action="{$product.url}" enctype="multipart/form-data">
        {foreach $customizations.fields as $field}
          <div class="product-customization-field">
            <label class="product-customization-label" for="field-{$field.id_customization_field}">
              {$field.label}{if !$field.required} <span class="product-customization-optional">({l s='Optional' d='Shop.Forms.Help'})</span>{/if}
            </label>

            {if $field.type === 'text'}
              <textarea
                class="input"
                id="field-{$field.id_customization_field}"
                name="{$field.input_name}"
                maxlength="250"
                placeholder="{l s='Your message here' d='Shop.Forms.Help'}"
                {if $field.required}required{/if}
              ></textarea>
              <p class="product-customization-help">{l s='250 char. max' d='Shop.Forms.Help'}</p>
              {if $field.text !== ''}
                <p class="product-customization-saved">
                  {l s='Your customization:' d='Shop.Theme.Catalog'} {$field.text}
                </p>
              {/if}
            {elseif $field.type === 'image'}
              <input
                class="input"
                id="field-{$field.id_customization_field}"
                type="file"
                name="{$field.input_name}"
                accept=".png,.jpg,.jpeg,.gif"
                {if $field.required && !$field.is_customized}required{/if}
              >
              <p class="product-customization-help">{l s='.png .jpg .gif' d='Shop.Forms.Help'}</p>
              {if $field.is_customized}
                <div class="product-customization-saved">
                  <img src="{$field.image.small.url}" alt="{$field.label}" loading="lazy">
                  <a href="{$field.remove_image_url}" rel="nofollow">{l s='Remove image' d='Shop.Theme.Actions'}</a>
                </div>
              {/if}
            {/if}
          </div>
        {/foreach}

        <button class="btn btn-sm btn-text-outline" type="submit" name="submitCustomizedData">
          {l s='Save customization' d='Shop.Theme.Actions'}
        </button>
      </form>
    {/block}
  </section>
{/if}
