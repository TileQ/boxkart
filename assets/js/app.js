/* Boxkart · behaviour shared by every page */
(function () {
  'use strict';

  /* a table row that opens its record */
  document.addEventListener('click', function (ev) {
    var tr = ev.target.closest('tr.link');
    if (!tr) return;
    if (ev.target.closest('a,button,form,input,select,label')) return;
    window.location.href = tr.getAttribute('data-href');
  });

  /* a card that opens its record */
  document.addEventListener('click', function (ev) {
    var c = ev.target.closest('[data-go]');
    if (c && !ev.target.closest('a,button,form')) window.location.href = c.getAttribute('data-go');
  });

  /* search box: filters the rows of the tables in the same panel */
  document.addEventListener('input', function (ev) {
    var box = ev.target;
    if (!box.matches || !box.matches('[data-filter-table]')) return;
    var q = box.value.toLowerCase();
    var scope = box.closest('.panel') || document;
    scope.querySelectorAll('tbody tr').forEach(function (tr) {
      tr.style.display = tr.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none';
    });
  });

  /* "are you sure" before a form that removes or closes something */
  document.addEventListener('submit', function (ev) {
    var msg = ev.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) ev.preventDefault();
  });

  /* stop a double click from saving twice */
  document.addEventListener('submit', function (ev) {
    if (ev.defaultPrevented) return;
    var f = ev.target;
    if (ev.submitter && ev.submitter.getAttribute('formtarget')) return; /* a preview in a new tab is not a save */
    if (f.dataset.sent) { ev.preventDefault(); return; }
    f.dataset.sent = '1';
    setTimeout(function () { delete f.dataset.sent; }, 4000);
  });

  /* phone menu */
  var app = document.querySelector('.app');
  document.addEventListener('click', function (ev) {
    if (ev.target.closest('[data-menu]')) app.classList.toggle('menu-open');
    if (ev.target.closest('[data-menu-close]')) app.classList.remove('menu-open');
  });

  /* select that reloads the page with a new filter */
  document.addEventListener('change', function (ev) {
    var s = ev.target;
    if (s.matches && s.matches('[data-autosubmit]') && s.form) s.form.submit();
  });

  window.B360 = {
    toast: function (m) {
      var t = document.getElementById('toast');
      if (!t) return;
      t.textContent = m; t.classList.add('show');
      clearTimeout(t._x); t._x = setTimeout(function () { t.classList.remove('show'); }, 2400);
    },
    money: function (n) { return '₹' + Number(n || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 }); }
  };
})();
