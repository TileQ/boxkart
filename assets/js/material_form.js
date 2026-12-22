/* Boxkart · GRN and delivery challan forms: add and remove item rows, and the running count */
(function () {
  'use strict';
  var form = document.getElementById('mform');
  if (!form) return;
  var box = document.getElementById('itBox'), tot = document.getElementById('itTot'), tpl = document.getElementById('itTpl');
  var out = tot.dataset.out === '1', label = tot.dataset.label || 'line';

  function count() {
    var rows = box.querySelectorAll('[data-row]'), q = 0, filled = 0, over = 0;
    rows.forEach(function (r) {
      var inp = r.querySelector('[data-count]'), v = parseFloat(inp.value) || 0, bal = r.querySelector('[data-bal]');
      q += v; if (v > 0) filled++;
      if (bal && bal.value !== '—' && v > parseFloat(bal.value)) { over++; inp.style.borderColor = '#D9534F'; } else { inp.style.borderColor = ''; }
    });
    var n = out ? filled : rows.length;
    q = Math.round(q * 100) / 100;
    tot.innerHTML = n + ' ' + label + (n === 1 ? '' : 's') + (out ? ' going out' : '') + ' · total quantity <b>' + q + '</b>'
      + (over ? ' · <span style="color:#a83a36">' + over + ' line' + (over === 1 ? '' : 's') + ' exceed on-hand stock</span>' : '');
  }
  form.addEventListener('input', count);
  form.addEventListener('click', function (ev) {
    if (ev.target.closest('[data-add]')) { box.appendChild(tpl.content.cloneNode(true)); count(); return; }
    var rm = ev.target.closest('[data-remove]');
    if (rm) {
      if (box.querySelectorAll('[data-row]').length > 1) rm.closest('[data-row]').remove();
      else window.B360.toast('At least one line is needed.');
      count();
    }
  });
  count();
})();
