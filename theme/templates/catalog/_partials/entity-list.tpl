{**
 * List of brands or suppliers (catalog/manufacturers.tpl, catalog/suppliers.tpl): a card per item
 * with its name, its number of products, and its logo. When at least one item has a logo, items
 * without one show the shop's "no picture" image, so the cards line up.
 *
 * Parameters: entities (the controller's $brands or $suppliers)
 *}
{$has_images = false}
{foreach $entities as $entity}
  {if !empty($entity.image.bySize.small_default.url)}
    {$has_images = true}
    {break}
  {/if}
{/foreach}

<ul class="entity-grid">
  {foreach $entities as $entity}
    <li class="entity-card">
      <a class="entity-card-link" href="{$entity.url}">
        {if $has_images}
          {$entity_image = null}
          {$entity_image_alt = $entity.name}
          {if !empty($entity.image.bySize.small_default.url)}
            {$entity_image = $entity.image.bySize.small_default}
            {if !empty($entity.image.legend)}{$entity_image_alt = $entity.image.legend}{/if}
          {elseif !empty($urls.no_picture_image.bySize.small_default.url)}
            {$entity_image = $urls.no_picture_image.bySize.small_default}
          {/if}
          {if !empty($entity_image.url)}
            <span class="entity-card-media">
              <img
                class="entity-card-image"
                src="{$entity_image.url}"
                width="{$entity_image.width}"
                height="{$entity_image.height}"
                alt="{$entity_image_alt}"
                loading="lazy"
              >
            </span>
          {/if}
        {/if}

        <span class="entity-card-body">
          <span class="entity-card-name">{$entity.name}</span>
          <span class="entity-card-count">
            {if $entity.nb_products > 1}
              {l s='%number% products' sprintf=['%number%' => $entity.nb_products] d='Shop.Theme.Catalog'}
            {elseif $entity.nb_products == 1}
              {l s='%number% product' sprintf=['%number%' => $entity.nb_products] d='Shop.Theme.Catalog'}
            {else}
              {l s='No products' d='Shop.Theme.Catalog'}
            {/if}
          </span>
        </span>
      </a>
    </li>
  {/foreach}
</ul>
