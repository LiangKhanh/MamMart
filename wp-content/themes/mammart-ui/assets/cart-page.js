// D-04: hiển thị SKU từ Store API và bỏ dòng giỏ khi số lượng được đặt về 0.
(function () {
  var cartItems = [];
  var cartUrl = null;
  var refreshTimer = null;
  var latestRequest = 0;

  function getItemForRow(row) {
    var key = row.getAttribute('data-wc-key') || row.getAttribute('data-cart-item-key');
    if (key) {
      return cartItems.find(function (item) { return item.key === key; });
    }

    var productId = row.getAttribute('data-product-id') || row.getAttribute('data-product_id');
    if (productId) {
      var itemById = cartItems.find(function (item) {
        return String(item.id) === productId;
      });
      if (itemById) return itemById;
    }

    var name = row.querySelector('.wc-block-components-product-name');
    var normalizedName = name && name.textContent.trim().replace(/\s+/g, ' ').toLocaleLowerCase();
    return normalizedName && cartItems.find(function (item) {
      return item.name.trim().replace(/\s+/g, ' ').toLocaleLowerCase() === normalizedName;
    });
  }

  function renderSkus() {
    document.querySelectorAll('.wc-block-cart-items__row').forEach(function (row) {
      var item = getItemForRow(row);
      var sku = item && item.sku;
      var name = row.querySelector('.wc-block-components-product-name');
      var label = row.querySelector('.mm-cart-item-sku');
      if (!sku || !name) {
        if (label) label.remove();
        return;
      }

      if (label) {
        if (label.textContent !== 'Mã SKU: ' + sku) {
          label.textContent = 'Mã SKU: ' + sku;
        }
        return;
      }

      var skuLabel = document.createElement('span');
      skuLabel.className = 'mm-cart-item-sku';
      skuLabel.textContent = 'Mã SKU: ' + sku;
      name.insertAdjacentElement('afterend', skuLabel);
    });
  }

  function refreshCart() {
    if (!cartUrl) return;
    var requestId = ++latestRequest;
    fetch(cartUrl, { credentials: 'same-origin' })
      .then(function (response) {
        if (!response.ok) throw new Error('Cart Store API returned ' + response.status);
        return response.json();
      })
      .then(function (cart) {
        if (requestId !== latestRequest) return;
        cartItems = Array.isArray(cart.items) ? cart.items : [];
        renderSkus();
      })
      .catch(function (error) {
        console.error('Không tải được SKU trong giỏ hàng.', error);
      });
  }

  function scheduleCartRefresh() {
    window.clearTimeout(refreshTimer);
    refreshTimer = window.setTimeout(refreshCart, 900);
  }

  function getCartSignature() {
    return Array.prototype.map.call(document.querySelectorAll('.wc-block-cart-items__row'), function (row) {
      var name = row.querySelector('.wc-block-components-product-name');
      var quantity = row.querySelector('input.wc-block-components-quantity-selector__input, input.qty');
      return [
        row.getAttribute('data-wc-key') || row.getAttribute('data-cart-item-key') || '',
        row.getAttribute('data-product-id') || row.getAttribute('data-product_id') || '',
        name ? name.textContent.trim() : '',
        quantity ? quantity.value : ''
      ].join('|');
    }).join('\n');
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
  document.addEventListener('change', function (event) {
    if (event.target.closest('.wc-block-cart-items__row input.wc-block-components-quantity-selector__input, .wc-block-cart-items__row input.qty, .cart_item input.qty')) {
      scheduleCartRefresh();
    }
  });
  document.addEventListener('input', function (event) {
    if (event.target.closest('.wc-block-cart-items__row input.wc-block-components-quantity-selector__input, .wc-block-cart-items__row input.qty, .cart_item input.qty')) {
      scheduleCartRefresh();
    }
  });
  document.addEventListener('click', function (event) {
    if (event.target.closest('.wc-block-cart-items__row .wc-block-cart-item__remove-link, .cart_item a.remove')) {
      scheduleCartRefresh();
    }
  });
  var cartSignature = getCartSignature();
  new MutationObserver(function () {
    renderSkus();
    var nextSignature = getCartSignature();
    if (nextSignature !== cartSignature) {
      cartSignature = nextSignature;
      scheduleCartRefresh();
    }
  }).observe(document.body, { childList: true, subtree: true });

  var apiRoot = document.querySelector('link[rel="https://api.w.org/"]');
  if (!apiRoot) return;
  cartUrl = new URL('wc/store/v1/cart', apiRoot.href);
  refreshCart();
})();
