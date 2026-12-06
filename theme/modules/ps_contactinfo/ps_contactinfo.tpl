{**
 * "Store information" footer column of the ps_contactinfo module: the shop's address, phone, fax,
 * and email from Shop Parameters > Contact > Stores. The email shows only when "Display email
 * address" is on there. This replaces the module's own template, which uses Classic theme markup.
 *
 * The module uses this template for displayFooter and every hook other than displayNav* (nav.tpl)
 * and the side and contact page columns (ps_contactinfo-rich.tpl).
 *}
{capture name='footer_block_content'}
  <div class="footer-contact">
    {if $contact_infos.address.formatted}
      <p>{$contact_infos.address.formatted nofilter}</p>
    {/if}

    {if $contact_infos.phone || $contact_infos.fax || ($contact_infos.email && $display_email)}
      <ul class="footer-menu-list" role="list">
        {if $contact_infos.phone}
          <li>
            <a href="tel:{$contact_infos.phone|replace:' ':''}">
              {l s='Call us: [1]%phone%[/1]' sprintf=['[1]' => '', '[/1]' => '', '%phone%' => $contact_infos.phone|escape:'html':'UTF-8'] d='Modules.Contactinfo.Shop'}
            </a>
          </li>
        {/if}
        {if $contact_infos.fax}
          <li>
            {l s='Fax: [1]%fax%[/1]' sprintf=['[1]' => '', '[/1]' => '', '%fax%' => $contact_infos.fax|escape:'html':'UTF-8'] d='Modules.Contactinfo.Shop'}
          </li>
        {/if}
        {if $contact_infos.email && $display_email}
          <li>
            <a href="mailto:{$contact_infos.email}">{$contact_infos.email}</a>
          </li>
        {/if}
      </ul>
    {/if}
  </div>
{/capture}

{include file='_partials/footer-block.tpl'
  title={l s='Store information' d='Shop.Theme.Global'}
  content=$smarty.capture.footer_block_content
  type='contact'
}
