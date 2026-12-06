{**
 * Site footer, modeled on KS Origin for Shopify: columns, then a bottom row with the copyright and
 * the theme credit.
 *
 * The columns are the modules on the displayFooter hook, in the order set in Design > Positions.
 * The theme overrides the templates of the default ones (in theme/modules/) to render each column
 * with _partials/footer-block.tpl: ps_linklist (one column per link block), ps_customeraccountlinks
 * ("Your account"), and ps_contactinfo ("Store information"). Output of other modules on the hook,
 * such as tracking scripts, spans the full width below the columns.
 *
 * blockwishlist is left out: its displayFooter output is the wishlist modals, which need the
 * module's CSS and JavaScript, not loaded yet (see _partials/javascript.tpl).
 *
 * The newsletter and social links (displayFooterBefore) come in the next step.
 *}
{capture name='footer_columns'}{hook h='displayFooter' excl='blockwishlist'}{/capture}

<footer class="footer">
  <div class="container">
    {if $smarty.capture.footer_columns|trim}
      <div class="footer-blocks">
        {$smarty.capture.footer_columns nofilter}
      </div>
    {/if}

    <div class="footer-bottom">
      <p class="footer-copyright">
        &copy; {'Y'|date}
        <a href="{$urls.pages.index}">{$shop.name}</a>.
        {l s='All rights reserved.' d='Shop.Theme.Global'}
      </p>

      <p class="footer-credits">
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
      </p>
    </div>
  </div>
</footer>
