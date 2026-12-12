{**
 * Product Comments reviews (displayFooterProduct), with the review form (post-comment-modal.tpl)
 * rendered after them. The section holds the title, the average rating, the reviews, paginated
 * through the module's list endpoint by <ks-product-reviews> in product.js, and the dialog that
 * confirms an abuse report. Each review can be voted helpful or not (when the module's "Allow
 * usefulness" setting is on) and reported; both need a signed-in customer, so for guests they
 * show a sign-in link instead.
 *
 * Shoppers who can't write a review until they sign in (the module's "Allow guest reviews" is off)
 * get a sign-in panel where the form would be. Signed-in customers who just posted a review get
 * neither until the module's minimum time between reviews has passed.
 *}
<section
  id="product-reviews"
  class="product-reviews"
  aria-labelledby="product-reviews-title"
  data-review-list-url="{$list_comments_url}"
  data-review-usefulness-url="{$update_comment_usefulness_url}"
  data-review-report-url="{$report_comment_url}"
  data-signed-in="{if $customer.is_logged}true{else}false{/if}"
  data-has-reviews="{if $nb_comments > 0}true{else}false{/if}"
  data-review-count="{$nb_comments}"
  data-average-grade="{$average_grade}"
  data-review-load-error="{l s='Reviews could not be loaded.' d='Shop.Theme.Catalog'}"
  data-review-action-error="{l s='This could not be sent. Please try again.' d='Shop.Theme.Catalog'}"
  data-review-voted="{l s='Thank you for your feedback.' d='Shop.Theme.Catalog'}"
  data-review-reported="{l s='Thank you. The shop will check this review.' d='Shop.Theme.Catalog'}"
  data-review-page-label="{l s='Page %page% of %total%' d='Shop.Theme.Catalog'}"
  data-review-rating-label="{l s='Rated %rating% out of 5' d='Shop.Theme.Catalog'}"
  data-review-summary-one="{l s='%rating%/5 stars from 1 review' d='Shop.Theme.Catalog'}"
  data-review-summary-other="{l s='%rating%/5 stars from %count% reviews' d='Shop.Theme.Catalog'}"
>
  <div class="product-reviews-header">
    <h2 id="product-reviews-title">{l s='Reviews' d='Shop.Theme.Catalog'}</h2>
    {include
      file='_partials/product-rating.tpl'
      rating=$average_grade
      count=$nb_comments
      count_style='detailed'
      class='product-reviews-summary'
      hidden=!$nb_comments
    }
    <p class="product-reviews-empty" data-review-empty{if $nb_comments > 0} hidden{/if}>{l s='No reviews yet.' d='Shop.Theme.Catalog'}</p>
  </div>

  {* Messages for screen readers: votes, reports, and a published review. *}
  <p class="visually-hidden" role="status" data-review-announcer></p>

  <div class="alert alert-error" data-review-load-failure hidden>
    <p role="alert" data-review-load-message></p>
    <button type="button" class="btn btn-sm btn-text-outline" data-review-retry>{l s='Try again' d='Shop.Theme.Actions'}</button>
  </div>

  <ol class="product-review-list" role="list" data-review-items></ol>
  <nav class="product-review-pagination" aria-label="{l s='Review pages' d='Shop.Theme.Catalog'}" data-review-pagination hidden>
    <button type="button" class="btn btn-sm btn-text-outline" data-review-page-step="-1">{l s='Previous' d='Shop.Theme.Actions'}</button>
    <span role="status" data-review-page></span>
    <button type="button" class="btn btn-sm btn-text-outline" data-review-page-step="1">{l s='Next' d='Shop.Theme.Actions'}</button>
  </nav>

  <template data-review-template>
    <li class="product-review" data-review-id="">
      {include file='_partials/product-rating.tpl' rating=0 count=0 show_count=false}
      <h3 class="product-review-title" data-review-title></h3>
      <p class="product-review-content" data-review-content></p>
      <p class="product-review-meta"><span data-review-author></span> <span data-review-date></span></p>
      <div class="product-review-actions">
        {if $usefulness_enabled}
          <div class="product-review-usefulness" role="group" aria-label="{l s='Was this review helpful?' d='Shop.Theme.Catalog'}">
            <span aria-hidden="true">{l s='Helpful?' d='Shop.Theme.Catalog'}</span>
            <button type="button" class="product-review-action" data-review-vote="1" aria-pressed="false">
              {l s='Yes' d='Shop.Theme.Global'} (<span data-review-vote-count>0</span>)
            </button>
            <button type="button" class="product-review-action" data-review-vote="0" aria-pressed="false">
              {l s='No' d='Shop.Theme.Global'} (<span data-review-vote-count>0</span>)
            </button>
          </div>
        {/if}
        <button
          type="button"
          class="product-review-action"
          data-review-report
          data-review-reported-label="{l s='Reported' d='Shop.Theme.Catalog'}"
          {if $customer.is_logged}data-toggle="product-review-report-dialog"{/if}
        >{l s='Report' d='Shop.Theme.Catalog'}</button>
      </div>
      <p class="product-review-notice" data-review-notice hidden></p>
    </li>
  </template>

  {capture name='review_sign_in_url'}{url entity='authentication' params=['back' => $urls.current_url]}{/capture}
  <template data-review-sign-in>
    {l
      s='[1]Sign in[/1] to rate or report reviews.'
      sprintf=['[1]' => "<a href='{$smarty.capture.review_sign_in_url}'>", '[/1]' => '</a>']
      d='Shop.Theme.Catalog'
    }
  </template>

  {if $customer.is_logged}
    <ks-dialog>
      <dialog id="product-review-report-dialog" class="dialog dialog-modal" aria-labelledby="product-review-report-dialog-title">
        <div class="dialog-header">
          <h2 id="product-review-report-dialog-title" class="dialog-title">{l s='Report review' d='Shop.Theme.Catalog'}</h2>
          <button class="icon-button dialog-close" type="button" data-dialog-close aria-label="{l s='Close' d='Shop.Theme.Global'}">
            {include file='_partials/svg-icon.tpl' icon='close'}
          </button>
        </div>
        <div class="dialog-body">
          <p>{l s='Report this review as inappropriate? The shop will check it and decide whether to keep it.' d='Shop.Theme.Catalog'}</p>
        </div>
        <div class="dialog-footer product-review-report-actions">
          <button class="btn btn-text-outline" type="button" data-dialog-close>{l s='Cancel' d='Shop.Theme.Actions'}</button>
          <button class="btn btn-accent-solid" type="button" data-review-report-confirm>{l s='Report' d='Shop.Theme.Catalog'}</button>
        </div>
      </dialog>
    </ks-dialog>
  {/if}
</section>

{if !$post_allowed && !$customer.is_logged && !Configuration::get('PRODUCT_COMMENTS_ALLOW_GUESTS')}
  <aside class="product-review-panel" aria-labelledby="product-review-sign-in-title">
    <h3 id="product-review-sign-in-title" class="product-review-panel-title">{l s='Write your review' d='Modules.Productcomments.Shop'}</h3>
    <p>{l s='Sign in to share what you think of this product.' d='Shop.Theme.Catalog'}</p>
    <a class="btn btn-text-outline" href="{$smarty.capture.review_sign_in_url}">
      {l s='Sign in' d='Shop.Theme.Actions'}
    </a>
  </aside>
{/if}
