{**
 * My account dashboard: a greeting with a Sign out link, a short guide to the account's pages,
 * and module blocks hooked to displayCustomerAccountTop. The account menu beside it comes from
 * customer/page.tpl.
 *}
{extends file='customer/page.tpl'}

{block name='page_title'}{l s='My account' d='Shop.Theme.Customeraccount'}{/block}

{block name='page_content'}
  <div class="account-dashboard">
    <p>
      {l s='Hello [1]%firstname% %lastname%[/1] (not you? [2]Sign out[/2])'
        d='Shop.Theme.Customeraccount'
        sprintf=[
          '[1]' => '<strong>',
          '[/1]' => '</strong>',
          '[2]' => "<a href='{$urls.actions.logout}'>",
          '[/2]' => '</a>',
          '%firstname%' => $customer.firstname,
          '%lastname%' => $customer.lastname
        ]
      }
    </p>

    <p>
      {if $configuration.is_catalog}
        {l s='From your account dashboard you can manage your [1]addresses[/1] and edit your [2]password and account details[/2].'
          d='Shop.Theme.Customeraccount'
          sprintf=[
            '[1]' => "<a href='{$urls.pages.addresses}'>",
            '[/1]' => '</a>',
            '[2]' => "<a href='{$urls.pages.identity}'>",
            '[/2]' => '</a>'
          ]
        }
      {else}
        {l s='From your account dashboard you can view your [1]recent orders[/1], manage your [2]addresses[/2], and edit your [3]password and account details[/3].'
          d='Shop.Theme.Customeraccount'
          sprintf=[
            '[1]' => "<a href='{$urls.pages.history}'>",
            '[/1]' => '</a>',
            '[2]' => "<a href='{$urls.pages.addresses}'>",
            '[/2]' => '</a>',
            '[3]' => "<a href='{$urls.pages.identity}'>",
            '[/3]' => '</a>'
          ]
        }
      {/if}
    </p>
  </div>

  {block name='display_customer_account_top'}
    {hook h='displayCustomerAccountTop'}
  {/block}
{/block}
