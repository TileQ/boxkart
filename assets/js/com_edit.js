/* Boxkart · quotation and invoice form: line rows, presets and the running totals.
   The server works every amount out again on save; these figures are what the user sees while typing. */
(function () {
  'use strict';
  var form = document.getElementById('comform'); if (!form) return;
  var C = window.COM, body = document.getElementById('comBody'), tot = document.getElementById('comTot');
  var $ = function (id) { return document.getElementById(id); };
  var num = function (v) { return parseFloat(String(v).replace(/[^\d.]/g, '')) || 0; };
  var money = function (n) { return (n < 0 ? '− ' : '') + '₹' + Math.abs(Math.round(n * 100) / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };

  function calc() {
    var rows = body.querySelectorAll('[data-row]'), sub = 0, nets = [];
    rows.forEach(function (r) {
      var q = num(r.querySelector('[data-k=q]').value), rate = num(r.querySelector('[data-k=r]').value), dp = Math.min(100, num(r.querySelector('[data-k=dp]').value));
      var net = q * rate * (1 - dp / 100); nets.push(net); sub += net;
      r.querySelector('[data-amt]').textContent = money(net);
    });
    var dv = num($('comDv').value), dAmt = Math.min(sub, $('comDtype').value === 'flat' ? dv : sub * dv / 100), k = sub ? 1 - dAmt / sub : 1;
    var taxable = 0, gst = 0;
    rows.forEach(function (r, i) { var t = nets[i] * k; taxable += t; gst += t * num(r.querySelector('[data-k=g]').value) / 100; });
    var gstin = (C.clients[$('comClient').value] || '').trim(), inter = /^\d{2}/.test(gstin) && gstin.slice(0, 2) !== C.stateCode;
    var raw = taxable + gst, total = Math.round(raw), round = Math.round((total - raw) * 100) / 100;
    var adv = (C.terms[$('comTerms').value] || {}).adv || 0;
    var h = '<h3>Totals</h3><table class="plain" style="width:100%"><tbody>'
      + '<tr><td>Sub-total</td><td class="num">' + money(sub) + '</td></tr>'
      + (dAmt ? '<tr><td>Discount</td><td class="num">− ' + money(dAmt) + '</td></tr>' : '')
      + '<tr><td>Taxable</td><td class="num">' + money(taxable) + '</td></tr>'
      + (inter ? '<tr><td>IGST</td><td class="num">' + money(gst) + '</td></tr>' : '<tr><td>CGST</td><td class="num">' + money(gst / 2) + '</td></tr><tr><td>SGST</td><td class="num">' + money(gst / 2) + '</td></tr>')
      + (round ? '<tr><td>Round off</td><td class="num">' + money(round) + '</td></tr>' : '')
      + '<tr><td><b>Total</b></td><td class="num"><b>' + money(total) + '</b></td></tr>'
      + (adv ? '<tr><td>Advance ' + adv + '%</td><td class="num">' + money(total * adv / 100) + '</td></tr>' : '')
      + '</tbody></table><p class="note">' + (inter ? 'Another state: IGST.' : 'Same state: CGST and SGST.') + '</p>';
    tot.innerHTML = h;
    var over = sub > 0 && dAmt / sub * 100 > C.maxDisc + 1e-9;
    $('comOver').hidden = !over;
    form.querySelectorAll('[data-final]').forEach(function (b) { b.disabled = over; });
    $('comEmpty').hidden = rows.length > 0;
  }

  form.addEventListener('click', function (ev) {
    var add = ev.target.closest('[data-add]');
    if (add) {
      var t = add.dataset.add, frag = $('comTpl-row').content.cloneNode(true), r = frag.querySelector('[data-row]');
      r.querySelector('[data-k=t]').value = t;
      r.querySelector('[data-k=hsn]').value = C.hsn[t] || '';
      r.querySelector('[data-k=u]').value = t === 'labour' ? 'hrs' : t === 'material' ? 'sheet' : 'nos';
      body.appendChild(frag); calc();
      var d = body.querySelectorAll('[name="description[]"]'); d[d.length - 1].focus();
      return;
    }
    var rm = ev.target.closest('[data-remove]');
    if (rm) { rm.closest('[data-row]').remove(); calc(); }
  });
  form.addEventListener('input', calc);
  // ---- a box from the Box list: the server gives the rate for the size and specification ----
  var bp = $('bpBox');
  if (bp) {
    bp.addEventListener('change', function () { var o = bp.options[bp.selectedIndex]; $('bpW').value = o.dataset.w || ''; $('bpH').value = o.dataset.h || ''; $('bpD').value = o.dataset.d || ''; });
    $('bpAdd').addEventListener('click', function () {
      var msg = $('bpMsg'), cl = $('comClient');
      if (!bp.value) { msg.textContent = 'Choose a box first.'; return; }
      var u = 'box_lookup.php?id=' + bp.value + '&tier=' + $('bpTier').value + '&w=' + (+$('bpW').value || 0) + '&h=' + (+$('bpH').value || 0) + '&d=' + (+$('bpD').value || 0) + '&client_id=' + (cl ? cl.value : '');
      fetch(u, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
        if (!j.ok) { msg.textContent = j.msg; msg.style.color = '#b03530'; return; }
        var frag = $('comTpl-row').content.cloneNode(true), r = frag.querySelector('[data-row]');
        r.querySelector('[name="ltype[]"]').value = 'box';
        r.querySelector('[name="description[]"]').value = j.desc;
        r.querySelector('[name="hsn[]"]').value = C.hsn.box || '';
        r.querySelector('[name="qty[]"]').value = Math.max(1, +$('bpQ').value || 1);
        r.querySelector('[name="unit[]"]').value = 'nos';
        r.querySelector('[name="rate[]"]').value = j.rate;
        r.querySelector('[name="disc_pct[]"]').value = j.disc || 0;
        body.appendChild(frag); calc();
        msg.style.color = '';
        msg.textContent = 'Added ' + j.desc + ' at ₹' + j.rate.toLocaleString('en-IN') + (j.how === 'next' ? ' (priced at the next standard size up)' : j.how === 'scaled' ? ' (above the largest standard size: check the price)' : '') + '.';
      }).catch(function () { msg.textContent = 'Could not get the price. Try again.'; });
    });
  }
  form.addEventListener('change', function (ev) {
    var t = ev.target;
    if (t.matches('[data-k=t]')) { t.closest('[data-row]').querySelector('[data-k=hsn]').value = C.hsn[t.value] || ''; }
    if (t.id === 'comTpl') { var T = C.tpls[t.value]; if (T) { $('comIntro').value = T.intro; $('comTt').value = T.terms; $('comNotes').value = T.notes; } }
    if (t.id === 'comTerms') { var P = C.terms[t.value]; if (P && P.text && $('comTt').value.indexOf(P.text) < 0) $('comTt').value = (P.text + '\n' + $('comTt').value).trim(); }
    if (t.id === 'comDpre') { var D = C.discs[t.value]; if (D) { $('comDtype').value = D.type; $('comDv').value = D.v; } }
    calc();
  });
  /* changing the value by hand makes the discount a manual one */
  $('comDv').addEventListener('input', function () { var D = C.discs[$('comDpre').value]; if (D && num($('comDv').value) !== D.v) $('comDpre').value = ''; });
  calc();
})();
