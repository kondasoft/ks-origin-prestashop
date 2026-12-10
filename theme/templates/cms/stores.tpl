{**
 * Stores page: a card per physical store with its photo (the stores_default image type), address,
 * and collapsible contact details and opening hours (<ks-collapse> in theme.js). Styled by
 * stores.css.
 *}
{extends file='page.tpl'}

{block name='page_title'}{l s='Our stores' d='Shop.Theme.Global'}{/block}

{block name='page_content'}
  {if !empty($stores)}
    <div class="stores-list">
      {foreach $stores as $store}
        <article id="store-{$store.id}" class="store-card">
          {if !empty($store.image.bySize.stores_default.url)}
            {$store_img = $store.image.bySize.stores_default}
            <div class="store-card-media">
              <img
                class="store-card-image"
                src="{$store_img.url}"
                width="{$store_img.width}"
                height="{$store_img.height}"
                alt="{if !empty($store.image.legend)}{$store.image.legend}{else}{$store.name}{/if}"
                loading="lazy"
              >
            </div>
          {/if}

          <div class="store-card-body">
            <h2 class="store-card-name h5">{$store.name}</h2>

            <address class="store-card-address">{$store.address.formatted nofilter}</address>

            <div class="store-card-panels">
              {if $store.note || $store.phone || $store.fax || $store.email}
                <ks-collapse>
                  <details class="collapse-details">
                    <summary class="collapse-summary">
                      <span>{l s='About and contact' d='Shop.Theme.Global'}</span>
                      <span class="collapse-icon" aria-hidden="true">
                        {include file='_partials/svg-icon.tpl' icon='chevron-down' size=18}
                      </span>
                    </summary>
                    <div class="collapse-content">
                      {if $store.note}
                        <p class="store-card-note">{$store.note}</p>
                      {/if}
                      <ul class="store-card-contacts">
                        {if $store.phone}
                          <li>
                            <span class="store-card-contact-label">{l s='Phone' d='Shop.Forms.Labels'}:</span>
                            <a href="tel:{$store.phone|regex_replace:'/[^\d+]/':''}">{$store.phone}</a>
                          </li>
                        {/if}
                        {if $store.fax}
                          <li>
                            <span class="store-card-contact-label">{l s='Fax' d='Shop.Forms.Labels'}:</span>
                            {$store.fax}
                          </li>
                        {/if}
                        {if $store.email}
                          <li>
                            <span class="store-card-contact-label">{l s='Email' d='Shop.Forms.Labels'}:</span>
                            <a href="mailto:{$store.email}">{$store.email}</a>
                          </li>
                        {/if}
                      </ul>
                    </div>
                  </details>
                </ks-collapse>
              {/if}

              {if !empty($store.business_hours)}
                <ks-collapse>
                  <details class="collapse-details">
                    <summary class="collapse-summary">
                      <span>{l s='View schedules' d='Shop.Theme.Global'}</span>
                      <span class="collapse-icon" aria-hidden="true">
                        {include file='_partials/svg-icon.tpl' icon='chevron-down' size=18}
                      </span>
                    </summary>
                    <div class="collapse-content">
                      <table class="store-card-hours">
                        <tbody>
                          {foreach $store.business_hours as $day}
                            <tr>
                              <th scope="row">{$day.day}</th>
                              <td>
                                {foreach $day.hours as $hour}
                                  {$hour}{if !$hour@last}<br>{/if}
                                {/foreach}
                              </td>
                            </tr>
                          {/foreach}
                        </tbody>
                      </table>
                    </div>
                  </details>
                </ks-collapse>
              {/if}
            </div>
          </div>
        </article>
      {/foreach}
    </div>
  {else}
    <div class="alert alert-with-icon alert-info" role="status">
      <p>{l s='There are no stores to display.' d='Shop.Theme.Global'}</p>
    </div>
  {/if}
{/block}
