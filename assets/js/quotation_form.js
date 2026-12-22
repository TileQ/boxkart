/* Boxkart · quotation form: line rows, panel rows, box rows and their running totals.
   The server works every amount out again when the form is saved; these totals are only what the user sees while typing. */
(function () {
  'use strict';
  var form = document.getElementById('qform');
  if (!form) return;
  var GST = parseFloat(form.dataset.gst) || 18;
  var SHEET = parseFloat(form.dataset.sheet) || 32;
  var WASTE = parseFloat(form.dataset.wastage) || 15;
  var money = window.B360.money;
  var num = function (el) { return el ? (parseFloat(el.value) || 0) : 0; };
  var $ = function (id) { return document.getElementById(id); };

  /* ---- work items ---- */
  function liTotal() {
    var box = $('liBox'); if (!box) return;
    var t = 0;
    box.querySelectorAll('[data-row]').forEach(function (r) {
      var a = num(r.querySelector('[data-li-qty]')) * num(r.querySelector('[data-li-rate]'));
      a = Math.round(a * 100) / 100;
      r.querySelector('[data-li-amt]').value = a;
      t += a;
    });
    var g = Math.round(t * GST / 100);
    $('liTot').innerHTML = 'Sub total ' + money(t) + ' · GST ' + GST + '% ' + money(g) + ' · <b>Total ' + money(t + g) + '</b>';
  }

  /* ---- cutlist panels ---- */
  function ctTotal() {
    var box = $('ctBox'); if (!box) return;
    var sft = 0, pcs = 0;
    box.querySelectorAll('[data-row]').forEach(function (r) {
      var l = num(r.querySelector('[name="l[]"]')), w = num(r.querySelector('[name="w[]"]')), q = num(r.querySelector('[name="q[]"]'));
      sft += Math.round((l * w * q) / 92903 * 100) / 100; pcs += q;
    });
    sft = Math.round(sft * 100) / 100;
    var rate = num($('ctRate'));
    var sheets = Math.ceil(sft / SHEET / (1 - WASTE / 100));
    $('ctTot').innerHTML = pcs + ' panels · <b>' + sft + ' sft</b> · approx ' + sheets + ' sheets at ' + WASTE + '% wastage · at ' + money(rate) + '/sft = <b>' + money(Math.round(sft * rate)) + '</b>';
  }

  /* ---- boxes ---- */
  function bxTotal() {
    var box = $('bxBox'); if (!box) return;
    var t = 0, n = 0;
    box.querySelectorAll('[data-row]').forEach(function (r) {
      var b = r.querySelector('[name="box_id[]"]'), f = r.querySelector('[name="finish[]"]');
      var base = parseFloat(b.selectedOptions[0].dataset.rate) || 0, mult = parseFloat(f.selectedOptions[0].dataset.mult) || 1;
      var q = num(r.querySelector('[name="bqty[]"]')), rate = Math.round(base * mult);
      r.querySelector('[data-bx-rate]').value = rate; r.querySelector('[data-bx-amt]').value = rate * q;
      t += rate * q; n += q;
    });
    var g = Math.round(t * GST / 100);
    $('bxTot').innerHTML = n + ' boxes · sub total <b>' + money(t) + '</b> · GST ' + GST + '% ' + money(g) + ' · total ' + money(t + g);
  }

  function all() { liTotal(); ctTotal(); bxTotal(); }

  form.addEventListener('input', all);
  form.addEventListener('change', function (ev) {
    /* choosing a work type brings its job-work rate from the master */
    if (ev.target.matches('[data-li-work]')) {
      ev.target.closest('[data-row]').querySelector('[data-li-rate]').value = ev.target.selectedOptions[0].dataset.rate || 0;
    }
    all();
  });
  form.addEventListener('click', function (ev) {
    var add = ev.target.closest('[data-add]');
    if (add) {
      var k = add.dataset.add;
      $(k + 'Box').appendChild($(k + 'Tpl').content.cloneNode(true));
      all();
      return;
    }
    var rm = ev.target.closest('[data-remove]');
    if (rm) {
      var row = rm.closest('[data-row]'), parent = row.parentNode;
      if (parent.querySelectorAll('[data-row]').length > 1) row.remove();
      else window.B360.toast('At least one line is needed.');
      all();
    }
  });
  all();
})();
