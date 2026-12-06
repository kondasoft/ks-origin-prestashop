{**
 * Link blocks of the ps_linklist module (Design > Link List), one footer column each. Merchants
 * create a block per column, choose its hook (displayFooter for the footer), and pick CMS pages,
 * product pages (new products, best sellers, ...), static pages, and custom links. This replaces
 * the module's own template, which uses Classic theme markup.
 *
 * Each block in $linkBlocks has id, title, hook, and links; each link has title, url, and target
 * (_blank for custom links set to open in a new window).
 *}
{foreach $linkBlocks as $linkBlock}
  {if $linkBlock.links}
    {capture name='footer_block_content'}
      <ul class="footer-menu-list" role="list">
        {foreach $linkBlock.links as $link}
          <li>
            <a
              href="{$link.url}"
              {if !empty($link.target)}target="{$link.target}"{if $link.target == '_blank'} rel="noopener"{/if}{/if}
            >{$link.title}</a>
          </li>
        {/foreach}
      </ul>
    {/capture}

    {include file='_partials/footer-block.tpl'
      title=$linkBlock.title
      content=$smarty.capture.footer_block_content
      type='menu'
    }
  {/if}
{/foreach}
