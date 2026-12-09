{**
 * Checkout footer, in place of the site footer on the checkout (checkout/checkout.tpl): the
 * copyright and the policy links (ps_linklist's blocks for displayFooterAfter, as in the site
 * footer), styled by footer.css.
 *}
{$footer_policy_blocks = []}
{widget_block name='ps_linklist' hook='displayFooterAfter'}
  {$footer_policy_blocks = $linkBlocks}
{/widget_block}

<footer class="checkout-footer">
  <div class="container checkout-footer-inner">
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
  </div>
</footer>
