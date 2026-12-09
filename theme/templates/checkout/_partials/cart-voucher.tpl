{**
 * Promo code, below the products in the cart drawer (_partials/cart-drawer.tpl) and between the
 * totals and the checkout button on the cart page (checkout/cart.tpl): a collapsible form for a
 * voucher code (a cart rule with a code, Catalog > Discounts) and below it the cart rules applied
 * to the cart, each with a remove button when it has a code. It opens when the cart has any. It shows only while the cart has products and the
 * shop has cart rules ($cart.vouchers.allowed); otherwise an empty, hidden element keeps its
 * place for the refresh. The drawer is left out of the cart page, so the ids are unique.
 *
 * Without JavaScript, the form and the remove links go to the cart page, which applies or removes
 * the code and shows PrestaShop's message. <ks-cart-contents> in assets/js/cart.js sends them
 * through the cart's AJAX endpoint instead and shows a refused code's message below the form
 * (data-cart-voucher-error). PrestaShop's cart refresh renders this file on its own (cart_voucher),
 * and <ks-cart-contents> swaps it in (js-cart-voucher).
 *}
{if $cart.vouchers.allowed && $cart.products}
  {$vouchers = $cart.vouchers.added}
  {$code_label = {l s='Promo code' d='Shop.Theme.Checkout'}}

  <ks-collapse class="cart-voucher js-cart-voucher">
    <details class="collapse-details"{if $vouchers} open{/if}>
      <summary class="collapse-summary">
        <span class="cart-voucher-heading">
          {include file='_partials/svg-icon.tpl' icon='tag' size=18}
          <span>{$code_label}</span>
        </span>
        <span class="collapse-icon" aria-hidden="true">
          {include file='_partials/svg-icon.tpl' icon='chevron-down' size=18}
        </span>
      </summary>

      <div class="collapse-content">
        <form class="cart-voucher-form" action="{$urls.pages.cart}" method="post" data-cart-voucher-form>
          <input type="hidden" name="token" value="{$static_token}">
          <input type="hidden" name="addDiscount" value="1">
          <label class="visually-hidden" for="cart-voucher-code">{$code_label}</label>
          <input
            id="cart-voucher-code"
            class="input"
            type="text"
            name="discount_name"
            placeholder="{l s='Enter promo code' d='Shop.Theme.Checkout'}"
            autocapitalize="off"
            autocomplete="off"
            spellcheck="false"
            required
            aria-describedby="cart-voucher-error"
            data-cart-focus-id="voucher-code"
          >
          <button class="btn btn-text-outline cart-voucher-apply" type="submit" data-cart-focus-id="voucher-apply">
            {l s='Apply' d='Shop.Theme.Actions'}
          </button>
        </form>

        <p id="cart-voucher-error" class="alert alert-with-icon alert-error cart-voucher-error" role="alert" data-cart-voucher-error hidden></p>

        {if $vouchers}
          <ul class="cart-voucher-codes" aria-label="{l s='Added vouchers' d='Shop.Theme.Checkout'}">
            {foreach $vouchers as $voucher}
              <li class="badge cart-voucher-code">
                {include file='_partials/svg-icon.tpl' icon='tag' size=14}
                <span>{$voucher.name}</span>
                {if !empty($voucher.code)}
                  <a
                    class="icon-button cart-voucher-remove"
                    href="{$voucher.delete_url}"
                    rel="nofollow"
                    aria-label="{l s='Remove voucher: %voucherName%' d='Shop.Theme.Checkout' sprintf=['%voucherName%' => $voucher.name]}"
                    data-cart-voucher-remove
                    data-cart-focus-id="voucher-remove-{$voucher.id_cart_rule}"
                  >
                    {include file='_partials/svg-icon.tpl' icon='close' size=14}
                  </a>
                {/if}
              </li>
            {/foreach}
          </ul>
        {/if}
      </div>
    </details>
  </ks-collapse>
{else}
  <div class="cart-voucher js-cart-voucher" hidden></div>
{/if}
