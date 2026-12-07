{**
 * Share button. Where the browser has a share sheet (the Web Share API, on most phones and some
 * desktop browsers), the button opens it with the title and link; elsewhere, or if the share
 * sheet fails, it opens a dialog with the link and a Copy link button. ks-share in theme.js runs
 * it, and ks-dialog the dialog.
 *
 * Usage: {include file='_partials/share-button.tpl' id='product-1' title=$product.name url=$page.canonical}
 * Parameters: id (required, unique on the page), title (required), url (required), class (extra
 * class for the wrapper)
 *}
{$dialog_id = "share-dialog-`$id`"}
{$close_label = {l s='Close' d='Shop.Theme.Global'}}
{$copy_label = {l s='Copy link' d='Shop.Theme.Actions'}}
{$copied_label = {l s='Copied' d='Shop.Theme.Actions'}}

<ks-share class="share{if !empty($class)} {$class}{/if}">
  <button
    class="btn btn-sm btn-text-outline share-button"
    type="button"
    data-share-button
    data-share-title="{$title}"
    data-share-url="{$url}"
    data-toggle="{$dialog_id}"
    aria-haspopup="dialog"
  >
    {include file='_partials/svg-icon.tpl' icon='share' size=18}
    {l s='Share' d='Shop.Theme.Actions'}
  </button>

  <ks-dialog>
    <dialog id="{$dialog_id}" class="dialog share-dialog" aria-labelledby="{$dialog_id}-title">
      <div class="dialog-header">
        <h2 id="{$dialog_id}-title" class="dialog-title">{l s='Share' d='Shop.Theme.Actions'}</h2>
        <button class="icon-button dialog-close" type="button" data-dialog-close aria-label="{$close_label}">
          {include file='_partials/svg-icon.tpl' icon='close'}
        </button>
      </div>

      <div class="dialog-body">
        <label class="visually-hidden" for="{$dialog_id}-url">{l s='Link to share' d='Shop.Theme.Actions'}</label>
        <input id="{$dialog_id}-url" class="input share-dialog-input" type="text" value="{$url}" readonly data-share-url-input>
      </div>

      <div class="dialog-footer">
        <button
          class="btn btn-accent-solid share-dialog-copy"
          type="button"
          data-share-copy
          data-text-copy="{$copy_label}"
          data-text-copied="{$copied_label}"
          aria-live="polite"
        >
          {$copy_label}
        </button>
      </div>
    </dialog>
  </ks-dialog>
</ks-share>
