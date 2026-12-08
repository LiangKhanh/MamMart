// D-04: hiển thị SKU từ Store API và bỏ dòng giỏ khi số lượng được đặt về 0.
(function () {
  var cartItems = [];

  function renderSkus() {
    var rows = document.querySelectorAll('.wc-block-cart-items__row');
    rows.forEach(function (row, index) {
      var item = cartItems[index];
      var sku = item && item.sku;
      var name = row.querySelector('.wc-block-components-product-name');
      if (!sku || !name || row.querySelector('.mm-cart-item-sku')) return;
      var label = document.createElement('span');
      label.className = 'mm-cart-item-sku';
      label.textContent = 'Mã SKU: ' + sku;
      name.insertAdjacentElement('afterend', label);
    });
  }

  function removeZeroQuantity(event) {
    var input = event.target.closest('input.wc-block-components-quantity-selector__input, input.qty');
    if (!input || input.value.trim() === '' || Number(input.value) > 0) return;
    if (event.type === 'keydown') {
      if (event.key !== 'Enter') return;
      event.preventDefault();
    }

    var row = input.closest('.wc-block-cart-items__row, tr.cart_item, .cart_item');
    var remove = row && row.querySelector('.wc-block-cart-item__remove-link, a.remove');
    if (remove) remove.click();
  }

  document.addEventListener('change', removeZeroQuantity);
  document.addEventListener('keydown', removeZeroQuantity);
  new MutationObserver(renderSkus).observe(document.body, { childList: true, subtree: true });

  var apiRoot = document.querySelector('link[rel="https://api.w.org/"]');
  if (!apiRoot) return;
  fetch(new URL('wc/store/v1/cart', apiRoot.href), { credentials: 'same-origin' })
    .then(function (response) {
      if (!response.ok) throw new Error('Cart Store API returned ' + response.status);
      return response.json();
    })
    .then(function (cart) {
      cartItems = Array.isArray(cart.items) ? cart.items : [];
      renderSkus();
    })
    .catch(function (error) {
      console.error('Không tải được SKU trong giỏ hàng.', error);
    });
})();
