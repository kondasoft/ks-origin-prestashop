{**
 * Site footer: a brand column, the link columns, then a bottom row with the copyright, policy
 * links, language and currency selectors (when active), credits, and payment icons, in that order.
 *
 * The brand column comes first and does not collapse. It shows the shop name, the description of
 * the theme's ks_origin module, the store details of the ps_contactinfo module (Shop Parameters >
 * Contact > Stores), and the links of the ps_socialfollow module (Modules > Social media follow
 * links). {widget_block} runs each module and gives its data to this template without the
 * module's own template, so ps_contactinfo is excluded from the displayFooter hook below.
 *
 * The link columns are the other modules on displayFooter, in the order set in Design >
 * Positions. The theme overrides the templates of ps_linklist (one column per link block) and
 * ps_customeraccountlinks ("Your account") in theme/modules/ to render each column with
 * _partials/footer-block.tpl. Output of other modules on the hook, such as tracking scripts, spans
 * the full width below the columns.
 *
 * blockwishlist is left out: its displayFooter output is the wishlist modals, which need the
 * module's CSS and JavaScript. The layout includes the theme's wishlist dialog instead.
 *
 * The bottom row's policy links are the ps_linklist link blocks on the displayFooterAfter hook
 * (Design > Link List; ks_origin adds a "Legal" block there on install), shown as one row of links.
 * The credits and the payment icons and message are ks_origin settings (Modules > KS Origin >
 * Configure).
 *
 * The displayFooterBefore and displayFooterAfter hooks show above the footer and below its bottom
 * row, for modules merchants attach there.
 *}

{* ps_contactinfo: company, address (address1, address2, postcode, city, state, country), phone,
   fax, and email; display_email is its "Display email address" setting. *}
{$footer_contact = []}
{$footer_show_email = false}
{widget_block name='ps_contactinfo'}
  {$footer_contact = $contact_infos}
  {$footer_show_email = $display_email}
{/widget_block}

{* ks_origin: the footer settings (Modules > KS Origin > Configure > Footer): description (plain
   text), payment_icons (each with name, the file in assets/img/payment-icons/, and label),
   payment_message (plain text), show_credits, and show_powered_by. *}
{$footer_settings = ['description' => '', 'payment_icons' => [], 'payment_message' => '', 'show_credits' => false, 'show_powered_by' => false]}
{widget_block name='ks_origin'}
  {$footer_settings = $footer}
{/widget_block}

{* ps_linklist: the link blocks on displayFooterAfter, for the policy links. ps_linklist does not
   need to be hooked there: {widget_block} asks it for that hook's blocks directly. *}
{$footer_policy_blocks = []}
{widget_block name='ps_linklist' hook='displayFooterAfter'}
  {$footer_policy_blocks = $linkBlocks}
{/widget_block}

{* ps_socialfollow: the social links, keyed by network, each with label and url. *}
{$footer_social_links = []}
{widget_block name='ps_socialfollow'}
  {$footer_social_links = $social_links}
{/widget_block}

{capture name='footer_columns'}{hook h='displayFooter' excl='ps_contactinfo,blockwishlist'}{/capture}

{* displayFooterBefore, above the footer in the page's colors, and displayFooterAfter, below the
   footer's bottom row: empty unless a merchant attaches modules in Design > Positions
   (config/theme.yml clears them when the theme is enabled). The footer draws ps_socialfollow's
   links, ps_contactinfo's details, and ps_linklist's policy links itself, so those are excluded.
   A hook with excl and no modules makes core warn, so each runs only when it has some. *}
{capture name='footer_before'}{if Hook::getHookModuleExecList('displayFooterBefore')}{hook h='displayFooterBefore' excl='ps_socialfollow,ps_contactinfo'}{/if}{/capture}
{capture name='footer_after'}{if Hook::getHookModuleExecList('displayFooterAfter')}{hook h='displayFooterAfter' excl='ps_linklist,ps_contactinfo'}{/if}{/capture}

{if $smarty.capture.footer_before|trim}
  <div class="footer-before">
    <div class="container">{$smarty.capture.footer_before nofilter}</div>
  </div>
{/if}

<footer class="footer">
  <div class="container">
    <div class="footer-blocks">
      <div class="footer-brand">
        <p class="footer-brand-name">
          <a href="{$urls.pages.index}">{$shop.name}</a>
        </p>

        {if $footer_settings.description}
          {* Escaped first, then line breaks kept. PrestaShop's escape:'html' is a no-op here
             because templates escape output automatically, and nofilter turns that off. *}
          <p class="footer-brand-description">{$footer_settings.description|htmlspecialchars|nl2br nofilter}</p>
        {/if}

        {if !empty($footer_contact.address)}
          {* The address without the company line, which repeats the shop name. *}
          {$address = $footer_contact.address}
          {$address_lines = []}
          {$city_line = "`$address.postcode` `$address.city`"|trim}
          {if $address.address1}{$address_lines[] = $address.address1}{/if}
          {if $address.address2}{$address_lines[] = $address.address2}{/if}
          {if $city_line}{$address_lines[] = $city_line}{/if}
          {if $address.state}{$address_lines[] = $address.state}{/if}
          {if $address.country}{$address_lines[] = $address.country}{/if}
          {if $address_lines}
            <p class="footer-brand-text">
              {foreach $address_lines as $line}{$line}{if !$line@last}<br>{/if}{/foreach}
            </p>
          {/if}
        {/if}

        {if !empty($footer_contact.phone) || (!empty($footer_contact.email) && $footer_show_email)}
          <ul class="footer-brand-contact" role="list">
            {if !empty($footer_contact.phone)}
              <li><a href="tel:{$footer_contact.phone|replace:' ':''}">{$footer_contact.phone}</a></li>
            {/if}
            {if !empty($footer_contact.email) && $footer_show_email}
              <li><a href="mailto:{$footer_contact.email}">{$footer_contact.email}</a></li>
            {/if}
          </ul>
        {/if}

        {include file='_partials/social-icons.tpl' links=$footer_social_links size=16 class='footer-social'}
      </div>

      {$smarty.capture.footer_columns nofilter}
    </div>

    <div class="footer-bottom">
      <p class="footer-copyright">
        &copy; {'Y'|date}
        <a href="{$urls.pages.index}">{$shop.name}</a>.
        {l s='All rights reserved.' d='Shop.Theme.Global'}
      </p>

      {foreach $footer_policy_blocks as $policy_block}
        {if $policy_block.links}
          <ul class="footer-policy-list" role="list" aria-label="{$policy_block.title}">
            {foreach $policy_block.links as $link}
              <li>
                <a
                  href="{$link.url}"
                  {if !empty($link.target)}target="{$link.target}"{if $link.target == '_blank'} rel="noopener"{/if}{/if}
                >{$link.title}</a>
              </li>
            {/foreach}
          </ul>
        {/if}
      {/foreach}

      {if !empty($show_language_selector) || !empty($show_currency_selector)}
        <div class="footer-localization">
          {if !empty($show_language_selector)}
            <button
              class="footer-localization-button"
              type="button"
              data-toggle="languages-dialog"
              aria-controls="languages-dialog"
              aria-haspopup="dialog"
              aria-label="{l s='Language' d='Shop.Theme.Global'}: {$localization_current_language.name_simple}"
            >
              {include file='_partials/svg-icon.tpl' icon='translate' size=18}
              <span>
                {$localization_current_language.name_simple}
                <small>({$localization_current_language.iso_code})</small>
              </span>
            </button>
          {/if}

          {if !empty($show_currency_selector)}
            <button
              class="footer-localization-button"
              type="button"
              data-toggle="currencies-dialog"
              aria-controls="currencies-dialog"
              aria-haspopup="dialog"
              aria-label="{l s='Currency' d='Shop.Theme.Global'}: {$localization_current_currency.name} ({$localization_current_currency.iso_code})"
            >
              <span>
                {$localization_current_currency.name}
                <small>
                  ({$localization_current_currency.iso_code}{if $localization_current_currency.sign != $localization_current_currency.iso_code} {$localization_current_currency.sign}{/if})
                </small>
              </span>
            </button>
          {/if}
        </div>
      {/if}

      {if $footer_settings.show_credits || $footer_settings.show_powered_by}
        <p class="footer-credits">
          {if $footer_settings.show_credits}
            <span>
              {* [1] and [2] wrap the hidden word read instead of the heart, and the link. *}
              {l
                s='Designed with [1]love[/1] by [2]KondaSoft[/2]'
                sprintf=[
                  '[1]' => '<span class="footer-heart" aria-hidden="true">&hearts;</span><span class="visually-hidden">',
                  '[/1]' => '</span>',
                  '[2]' => '<a href="https://www.kondasoft.com" target="_blank" rel="nofollow noopener">',
                  '[/2]' => '</a>'
                ]
                d='Shop.Theme.Global'
              }
            </span>
          {/if}
          {if $footer_settings.show_credits && $footer_settings.show_powered_by}
            <span class="footer-credits-separator" aria-hidden="true">&middot;</span>
          {/if}
          {if $footer_settings.show_powered_by}
            <span>
              {l
                s='Powered by [1]PrestaShop[/1]'
                sprintf=[
                  '[1]' => '<a href="https://www.prestashop-project.org" target="_blank" rel="nofollow noopener">',
                  '[/1]' => '</a>'
                ]
                d='Shop.Theme.Global'
              }
            </span>
          {/if}
        </p>
      {/if}

      {if $footer_settings.payment_icons || $footer_settings.payment_message}
        <div class="footer-payment">
          {if $footer_settings.payment_icons}
            <ul class="footer-payment-icons" role="list" aria-label="{l s='Payment methods' d='Shop.Theme.Global'}">
              {foreach $footer_settings.payment_icons as $icon}
                <li>
                  <img
                    src="{$urls.theme_assets}img/payment-icons/{$icon.name}.svg"
                    alt="{$icon.label}"
                    width="38"
                    height="24"
                    loading="lazy"
                    decoding="async"
                  >
                </li>
              {/foreach}
            </ul>
          {/if}
          {if $footer_settings.payment_message}
            <p class="footer-payment-message">{$footer_settings.payment_message}</p>
          {/if}
        </div>
      {/if}
    </div>

    {if $smarty.capture.footer_after|trim}
      <div class="footer-after">{$smarty.capture.footer_after nofilter}</div>
    {/if}
  </div>
</footer>
