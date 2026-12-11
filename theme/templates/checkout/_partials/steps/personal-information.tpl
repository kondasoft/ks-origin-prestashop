{**
 * Personal information step: who is ordering.
 *
 * - Signed in: the customer's name, a Sign out link, and Continue, which loads the checkout again
 *   at the next step. Its form sends controller=order, so the URL stays the checkout's without
 *   friendly URLs too.
 * - Not signed in: the customer form (as a guest when the shop allows it, the password optional)
 *   or the sign-in form, one at a time. The link between them, in an alert above the form, loads
 *   the checkout with or without login (PrestaShop's show_login_form); <ks-checkout-steps> in
 *   assets/js/checkout.js switches them in place. A failed sign-in shows the sign-in form again.
 *
 * Each form posts to the checkout (submitCreate, submitLogin), and PrestaShop moves to the next
 * step when it succeeds. The Continue buttons have the continue class, so editing this step again
 * locks the steps after it until it is sent again.
 *}
{extends file='checkout/_partials/steps/checkout-step.tpl'}

{block name='step_summary'}
  {if $customer.is_logged || $customer.is_guest}
    {$customer_name = "`$customer.firstname` `$customer.lastname`"|trim}
    <p class="checkout-step-summary-line">
      {if $customer_name}
        <span class="checkout-step-summary-strong">{$customer_name}</span>
        {if $customer.email}
          <span class="checkout-step-summary-sep" aria-hidden="true">&middot;</span>
        {/if}
      {/if}
      {if $customer.email}
        <span>{$customer.email}</span>
      {/if}
    </p>
  {/if}
{/block}

{block name='step_content'}
  {hook h='displayPersonalInformationTop' customer=$customer}

  {if $customer.is_logged && !$customer.is_guest}
    <div class="checkout-identity">
      <p>
        {l s='Connected as [1]%firstname% %lastname%[/1].'
          d='Shop.Theme.Customeraccount'
          sprintf=[
            '[1]' => "<a href='{$urls.pages.identity}'>",
            '[/1]' => '</a>',
            '%firstname%' => $customer.firstname,
            '%lastname%' => $customer.lastname
          ]
        }
      </p>
      <p>
        {l s='Not you? [1]Sign out[/1]'
          d='Shop.Theme.Customeraccount'
          sprintf=['[1]' => "<a href='{$urls.actions.logout}'>", '[/1]' => '</a>']
        }
      </p>
      {if $empty_cart_on_logout}
        <p class="field-hint">{l s='If you sign out now, your cart will be emptied.' d='Shop.Theme.Checkout'}</p>
      {/if}
    </div>

    <form method="get" action="{$urls.pages.order}">
      <div class="form-buttons">
        <button class="btn btn-accent-solid continue" type="submit" name="controller" value="order">
          {l s='Continue' d='Shop.Theme.Actions'}
        </button>
      </div>
    </form>
  {else}
    <div class="checkout-personal-panel" data-checkout-panel="customer"{if $show_login_form} hidden{/if}>
      <p class="alert alert-with-icon checkout-personal-switch">
        <span>
          {l s='Already have an account?' d='Shop.Theme.Customeraccount'}
          <a href="{url entity='order' params=['login' => 1]}" data-checkout-panel-show="login">{l s='Sign in' d='Shop.Theme.Actions'}</a>
        </span>
      </p>
      {render file='checkout/_partials/customer-form.tpl' ui=$register_form guest_allowed=$guest_allowed}
    </div>

    <div class="checkout-personal-panel" data-checkout-panel="login"{if !$show_login_form} hidden{/if}>
      <p class="alert alert-with-icon checkout-personal-switch">
        <span>
          {l s='No account?' d='Shop.Theme.Customeraccount'}
          <a href="{$urls.pages.order}" data-checkout-panel-show="customer">
            {if $guest_allowed}
              {l s='Order as a guest' d='Shop.Theme.Checkout'}
            {else}
              {l s='Create an account' d='Shop.Theme.Customeraccount'}
            {/if}
          </a>
        </span>
      </p>
      {render file='checkout/_partials/login-form.tpl' ui=$login_form}
    </div>
  {/if}
{/block}
