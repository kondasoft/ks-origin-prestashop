{**
 * One footer column, modeled on the footer blocks of KS Origin for Shopify. The module templates
 * the theme overrides for the displayFooter hook (ps_linklist, ps_customeraccountlinks,
 * ps_contactinfo) render their content through this partial, so every column has the same markup.
 *
 * Below 1200px a column is a collapsible panel (ks-collapse in theme.js) that starts closed; from
 * 1200px it is open, its summary is hidden, and the heading shows instead.
 *
 * Usage:
 *   {capture name='footer_block_content'}<ul class="footer-menu-list">...</ul>{/capture}
 *   {include file='_partials/footer-block.tpl' title=$title content=$smarty.capture.footer_block_content}
 * Parameters: title (text, escaped here), content (HTML), type (optional, adds footer-block-<type>)
 *}
<div class="footer-block{if !empty($type)} footer-block-{$type}{/if}">
  <ks-collapse class="footer-block-collapse" data-collapse-mobile>
    <details class="collapse-details" open>
      <summary class="collapse-summary">
        <span class="footer-block-title">{$title}</span>
        <span class="collapse-icon" aria-hidden="true">
          {include file='_partials/svg-icon.tpl' icon='chevron-down' size=18}
        </span>
      </summary>

      <div class="collapse-content footer-block-content">
        <h2 class="footer-block-heading">{$title}</h2>
        {$content nofilter}
      </div>
    </details>
  </ks-collapse>
</div>
