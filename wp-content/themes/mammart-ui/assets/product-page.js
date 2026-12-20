// D-02, D-03: Việt hóa giới hạn số lượng và nhắc chọn biến thể trên trang chi tiết.
(function () {
  var form = document.querySelector('form.variations_form');
  if (form) {
    form.addEventListener('click', function (event) {
      var button = event.target.closest('.single_add_to_cart_button');
      if (!button) return;
      var variationId = form.querySelector('input.variation_id');
      if (!button.disabled && !button.classList.contains('disabled') &&
          !button.classList.contains('wc-variation-selection-needed') &&
          variationId && variationId.value) return;
      event.preventDefault();
      var alert = form.querySelector('.mm-variation-alert');
      if (!alert) {
        alert = document.createElement('p');
        alert.className = 'mm-variation-alert';
        alert.setAttribute('role', 'alert');
        alert.textContent = 'Vui lòng chọn kích cỡ / màu trước khi thêm vào giỏ.';
        var variations = form.querySelector('.variations');
        if (variations) variations.insertAdjacentElement('afterend', alert);
        else form.insertBefore(alert, button);
      }
    }, true);
    form.addEventListener('change', function () {
      var alert = form.querySelector('.mm-variation-alert');
      if (alert) alert.remove();
    });
  }

  document.querySelectorAll('input.qty').forEach(function (input) {
    function updateValidity() {
      if (input.validity && input.validity.rangeOverflow && input.max) {
        input.setCustomValidity('Chỉ còn tối đa ' + input.max + ' sản phẩm.');
      } else {
        input.setCustomValidity('');
      }
    }
    input.addEventListener('invalid', updateValidity);
    input.addEventListener('input', updateValidity);
  });
})();
