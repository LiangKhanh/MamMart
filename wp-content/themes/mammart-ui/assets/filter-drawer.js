// D-05: mở và đóng bộ lọc trên màn hình điện thoại, cập nhật trạng thái trợ năng.
document.addEventListener('click', function (event) {
  var toggle = event.target.closest('.mm-filter-toggle');
  if (!toggle) return;
  var drawerId = toggle.getAttribute('aria-controls');
  var drawer = drawerId && document.getElementById(drawerId);
  if (!drawer) return;
  var expanded = toggle.getAttribute('aria-expanded') === 'true';
  toggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
  drawer.classList.toggle('is-open', !expanded);
});
