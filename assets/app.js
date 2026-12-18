// Small progressive-enhancement helpers (no dependencies).
document.addEventListener('click', function (e) {
  var t = e.target;
  // show/hide password
  if (t.matches('[data-toggle-pw]')) {
    e.preventDefault();
    var scope = t.closest('form') || document;
    var inputs = scope.querySelectorAll('input[data-pw]');
    var show = inputs.length && inputs[0].type === 'password';
    inputs.forEach(function (i) { i.type = show ? 'text' : 'password'; });
    t.textContent = show ? 'Hide' : 'Show';
  }
  // confirm dialogs: <button data-confirm="Are you sure?">
  if (t.matches('[data-confirm]') && !window.confirm(t.getAttribute('data-confirm'))) { e.preventDefault(); }
  // modal close
  if (t.matches('[data-close]') || (t.classList && t.classList.contains('modal'))) {
    var m = t.closest('.modal'); if (m) { m.classList.remove('open'); }
  }
});
// auto-fade success flashes
setTimeout(function () {
  document.querySelectorAll('.flash.ok').forEach(function (f) { f.style.transition = 'opacity .6s'; f.style.opacity = '0'; setTimeout(function () { f.remove(); }, 700); });
}, 5000);
