<?php
/** Boxkart · Purchasing: Material needs, Purchase orders, Suppliers, Supplier bills (the HTML's Purchasing pages, v222) */
require __DIR__ . '/includes/init.php';

$tabs = array('needs' => array('Material needs', 'purneed'), 'po' => array('Purchase orders', 'purpo'), 'ret' => array('Purchase returns', 'purret'), 'cmp' => array('Price comparison', 'purcmp'), 'sup' => array('Suppliers', 'pursup'), 'bills' => array('Supplier bills', 'purbill'));
$tab = isset($tabs[get('tab')]) ? get('tab') : 'needs';
$page = array('title' => $tabs[$tab][0], 'active' => $tabs[$tab][1]);
if (!pur_ready()) {
    include __DIR__ . '/includes/header.php';
    echo '<div class="flash warn"><b>Purchasing needs its tables.</b> Import database/phase66.sql once, then open this page again.</div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
$sups = rows('SELECT * FROM pur_suppliers ORDER BY is_active DESC, name');
$supAct = array_filter($sups, function ($s) {
    return $s['is_active'];
});
include __DIR__ . '/includes/header.php';
$bar = '<div class="tabs" style="margin:0 0 16px">';
foreach ($tabs as $k => $t) {
    $bar .= '<a class="' . ($k === $tab ? 'on' : '') . '" href="purchasing.php?tab=' . $k . '">' . e($t[0]) . '</a>';
}
if (empty($GLOBALS['__tabrow'])) { // the row of tabs of the menu entry is already at the top
    echo $bar . '</div>';
}
$supSel = function ($name, $cur = 0) use ($supAct) {
    $h = '<select name="' . e($name) . '" required><option value="">Choose the supplier…</option>';
    foreach ($supAct as $s) {
        $h .= '<option value="' . (int) $s['id'] . '"' . ((int) $cur === (int) $s['id'] ? ' selected' : '') . '>' . e($s['name'] . ' · ' . $s['code']) . '</option>';
    }
    return $h . '</select>';
};
?>
<div class="panel">
<?php if ($tab === 'needs'):
    $needs = pur_needs();
    $cut = pur_cut_map();
    $openPo = (int) val("SELECT COUNT(*) FROM pur_orders WHERE status = 'sent'"); ?>
  <?= panel_head('Material needs', 'Board sheets that orders waiting to be cut need, from each order\'s optimised cutting plan, against stock and what is already on order; and Material library items at or below their reorder level. Tick the lines, choose a supplier, and the purchase order is filled in.', search_box('Search a material')) ?>
<?php if (!$supAct): ?><div class="flash warn">Add a supplier first, in the Suppliers tab.</div><?php endif; ?>
  <div class="stats"><div class="stat"><i>Orders waiting to be cut</i><b id="cnOrd">…</b></div><div class="stat"><i>Board sizes short</i><b id="cnShort">…</b></div><div class="stat"><i>Low stock</i><b><?= count($needs) ?></b></div><div class="stat"><i>Open purchase orders</i><b><?= $openPo ?></b></div></div>
  <form method="post" action="purchasing_action.php"><?= csrf_field() ?><input type="hidden" name="do" value="po_from_needs">
  <?= sec('BOARD SHEETS NEEDED') ?>
  <p class="sub" style="margin:-4px 0 10px">From each order's optimised cutting plan · 8 × 4 ft sheets · orders confirmed or in production with no panel cut yet. Once cutting has started the sheets are already out of stock.</p>
  <div id="cnBox"><p class="sub" id="cnWait" role="status">Working out the cutting plans…</p></div>
  <?= sec('LOW STOCK IN THE MATERIAL LIBRARY') ?>
<?php
    $r = array();
    foreach ($needs as $n) {
        $r[] = array('<input type="checkbox" name="pick[]" value="' . (int) $n['option_id'] . '" checked aria-label="Order this">', '<b>' . e($n['text']) . '</b>', e(qty($n['stock'])) . ' ' . e($n['unit']), e(qty($n['coming'])), e(qty($n['level'])),
            '<input type="number" name="qty[' . (int) $n['option_id'] . ']" min="0" step="0.5" value="' . e(qty($n['buy'])) . '" style="width:100px" aria-label="Quantity to order">', $n['rate'] > 0 ? money($n['rate']) : '<span class="sub">no rate yet</span>');
    }
    echo tbl(array(array('t' => ''), array('t' => 'Material'), array('t' => 'In stock', 'n' => 1), array('t' => 'On order', 'n' => 1), array('t' => 'Reorder level', 'n' => 1), array('t' => 'To order'), array('t' => 'Master rate', 'n' => 1)), $r, null, 'Nothing is below its reorder level. Reorder levels are set on each item in the Material library.');
    if ($supAct): ?>
    <div class="form" style="max-width:520px;margin-top:14px" id="cnGo"<?= $needs ? '' : ' hidden' ?>><div class="f full"><label>Supplier</label><?= $supSel('supplier_id') ?></div><div class="f full"><button class="btn" type="submit">Make a purchase order</button></div></div>
<?php endif; ?>
  </form>
<?php
    $fd = factory_engine_clients(true); // with the orders waiting for the design check: paid for, not yet cut
    $fr = factory_engine_runs(); ?>
  <script>
  /* The cutting plans are worked out by the Boxkart engine (the same nesting as Production Planning) in a frame that is not shown; this page then sets them against stock and purchase orders from MySQL. */
  (function () {
    var MAP = <?= json_encode((object) $cut) ?>, box = document.getElementById('cnBox'), go = document.getElementById('cnGo');
    function esc(t) { var d = document.createElement('span'); d.textContent = t == null ? '' : String(t); return d.innerHTML; }
    function num(n) { return (Math.round(n * 100) / 100).toLocaleString('en-IN'); }
    function fail(m) { box.innerHTML = '<p class="sub" role="status">' + esc(m) + '</p>'; document.getElementById('cnOrd').textContent = '—'; document.getElementById('cnShort').textContent = '—'; }
    function draw(R, ords) {
      var short = 0, h = '';
      R.forEach(function (r) {
        var m = MAP[r.k], opts = m ? m.opts : [], stock = 0, coming = 0;
        opts.forEach(function (o) { stock += o.stock; coming += o.coming; });
        r.short = Math.max(0, Math.ceil(r.sheets - stock - coming)); r.opts = opts; r.stock = stock; r.coming = coming; r.linked = opts.length > 0; r.mid = m ? m.material_id : 0;
        if (r.linked && r.short > 0) short++;
      });
      R.sort(function (a, b) { return (b.short - a.short) || (b.sheets - a.sheets); });
      R.forEach(function (r) {
        var o = r.opts[0], buy;
        if (r.linked) buy = '<input type="number" name="cqty[' + o.option_id + ']" min="1" step="1" value="' + (r.short || '') + '" style="width:90px" aria-label="Sheets to buy"><span class="sub">' + esc(o.text) + (o.rate > 0 ? ' · ₹' + num(o.rate) : ' · no rate yet') + '</span>';
        else buy = '<a href="mat_master.php' + (r.mid ? '?id=' + r.mid : '') + '">Link a library material ›</a><span class="sub">no Material library item stands for this board yet</span>';
        h += '<tr' + (r.linked && r.short > 0 ? ' style="background:#fff8f6"' : '') + '><td>' + (r.linked ? '<input type="checkbox" name="cpick[]" value="' + o.option_id + '"' + (r.short > 0 ? ' checked' : '') + ' aria-label="Order ' + esc(r.name) + '">' : '') + '</td><td><b>' + esc(r.name) + '</b><span class="sub">' + r.orders.length + (r.orders.length === 1 ? ' order: ' : ' orders: ') + esc(r.orders.slice(0, 3).join(', ')) + (r.orders.length > 3 ? '…' : '') + '</span></td><td class="num">' + r.sheets + '</td><td class="num">' + (r.linked ? num(r.stock) : '—') + '</td><td class="num">' + (r.coming ? num(r.coming) : '—') + '</td><td class="num"><b>' + (r.linked ? r.short : '—') + '</b></td><td>' + buy + '</td></tr>';
      });
      box.innerHTML = R.length ? '<div class="tblwrap"><table><thead><tr><th></th><th>Board</th><th class="num">Needed</th><th class="num">In stock</th><th class="num">On order</th><th class="num">Short</th><th>Buy</th></tr></thead><tbody>' + h + '</tbody></table></div>' : '<p class="sub">No orders are waiting to be cut.</p>';
      document.getElementById('cnOrd').textContent = ords; document.getElementById('cnShort').textContent = short;
      if (go && R.some(function (r) { return r.linked; })) go.hidden = false;
    }
    var f = document.createElement('iframe'); f.setAttribute('aria-hidden', 'true'); f.tabIndex = -1; f.style.cssText = 'position:fixed;left:-3000px;top:0;width:1200px;height:800px;border:0;visibility:hidden'; f.src = 'assets/engine/e.php?raw=1&factory=1&v=226a';
    f.onload = function () {
      var w = f.contentWindow, n = 0;
      (function wait() {
        if (!w.B360Factory || !w.B360Studio || !w.B360Studio.ready()) { if (++n > 600) return fail('The cutting plans could not be worked out. Reload the page.'); return setTimeout(wait, 100); }
        try {
          w.B360Factory.start({ name: 'Material needs', role: 'super', sup: true, cat: <?= json_encode(engine_catalog()) ?>, biz: <?= json_encode((object) $fd['biz']) ?>, clients: <?= json_encode($fd['clients']) ?>, staff: [], me: 'PHP-SA', runs: <?= json_encode($fr['runs']) ?>, rseq: <?= json_encode($fr['rseq']) ?>, tab: 'opplan', no: '' });
          var j = w.__ev("(function(){var G={},ords={};allOrders().forEach(function(x){var o=x.o;if(o.sample||['confirmed','production'].indexOf(o.stage)<0)return;if((o.ptl||[]).some(function(e){return e&&e.c==='cut';}))return;withClient(x.acc.id,function(){var oo=orderOf(o.no);if(!oo)return;var D=null;try{D=jcPack(oo);}catch(e){D=null;}if(!D||!D.mats)return;D.mats.forEach(function(M){var parts=String(M.key||'').split('|'),sec=PUR_PART[parts[0]]||'board',board=parts[1]||'',t=+M.t||+parts[2]||0;if(!board||!t)return;var nm=String(M.name||''),cut=nm.indexOf(','),bname=(cut>0?nm.slice(0,cut):nm).replace(/\\s*\\d+(\\.\\d+)?\\s*mm\\s*$/,'').trim();var k=sec+':'+board+'|'+t,g=G[k]||(G[k]={k:k,name:bname+' '+t+' mm',sheets:0,orders:[]});g.sheets+=(M.sheets||[]).length+((M.misfit||[]).length);if(g.orders.indexOf(o.no)<0)g.orders.push(o.no);ords[o.no]=1;});},false);});return JSON.stringify({rows:Object.keys(G).map(function(k){return G[k];}),ords:Object.keys(ords).length});})()");
          var R = JSON.parse(j); draw(R.rows, R.ords); f.remove();
        } catch (e) { fail('The cutting plans could not be worked out: ' + e.message); }
      })();
    };
    document.body.appendChild(f);
  })();
  </script>

<?php elseif ($tab === 'po'):
    $L = pur_orders_list();
    $f = in_array(get('f'), array('open', 'received', 'all'), true) ? get('f') : 'open';
    $cnt = array('open' => 0, 'received' => 0, 'all' => count($L));
    foreach ($L as $o) {
        if (in_array($o['state_now'], array('draft', 'sent', 'part'), true)) { $cnt['open']++; }
        if ($o['state_now'] === 'received') { $cnt['received']++; }
    } ?>
  <?= panel_head('Purchase orders', 'Raise an order on a supplier, send it on WhatsApp or print it, and receive the goods: received quantities go straight into Stock and purchases.', search_box('Search number or supplier') . ($supAct ? '<a class="btn" href="pur_po.php">New purchase order</a>' : '')) ?>
<?php if (!$supAct): ?><div class="flash warn">Add a supplier first, in the Suppliers tab.</div><?php endif; ?>
  <div class="tabs" style="margin:10px 0"><?php foreach (array('open' => 'Open', 'received' => 'Received', 'all' => 'All') as $k => $v): ?><a class="<?= $f === $k ? 'on' : '' ?>" href="purchasing.php?tab=po&f=<?= $k ?>"><?= e($v) ?> <?= (int) $cnt[$k] ?></a><?php endforeach; ?></div>
<?php
    $r = array();
    $h = array();
    foreach ($L as $o) {
        $isOpen = in_array($o['state_now'], array('draft', 'sent', 'part'), true);
        if (($f === 'open' && !$isOpen) || ($f === 'received' && $o['state_now'] !== 'received')) {
            continue;
        }
        $late = $isOpen && $o['status'] === 'sent' && $o['expected_date'] && $o['expected_date'] < date('Y-m-d');
        $r[] = array('<span class="mono">' . e($o['po_no']) . '</span>', e(d($o['po_date'])), '<b>' . e($o['sup_name']) . '</b>', (int) $o['n'] . ' line' . ($o['n'] == 1 ? '' : 's') . '<span class="sub">' . e(qty($o['q_got'])) . ' of ' . e(qty($o['q_ord'])) . ' received</span>',
            money($o['total']), $o['expected_date'] ? e(d($o['expected_date'])) . ($late ? ' ' . pill('Late', 'red') : '') : '—', pur_state_pill($o['state_now']));
        $h[] = 'pur_po.php?id=' . (int) $o['id'];
    }
    echo tbl(array(array('t' => 'PO no.'), array('t' => 'Date'), array('t' => 'Supplier'), array('t' => 'Lines'), array('t' => 'Value with GST', 'n' => 1), array('t' => 'Goods due'), array('t' => 'Status')), $r, $h, 'No purchase orders here.');

elseif ($tab === 'ret'):
    if (!pur_ret_ready()) {
        echo '<div class="flash warn"><b>Purchase returns need their tables.</b> Import database/phase80.sql once, then open this page again.</div>';
    } else {
        $S = pur_ret_states();
        $f = isset($S[get('f')]) ? get('f') : (get('f') === 'closed' ? 'closed' : 'all');
        $L = rows('SELECT r.*, s.name AS sup_name, o.po_no, (SELECT COUNT(*) FROM pur_return_lines l WHERE l.return_id = r.id) AS n FROM pur_returns r JOIN pur_suppliers s ON s.id = r.supplier_id JOIN pur_orders o ON o.id = r.po_id ORDER BY r.id DESC LIMIT 500');
        $tot = 0;
        $openV = 0;
        $openN = 0;
        foreach ($L as $x) {
            $tot += $x['total'];
            if ($x['status'] === 'open') {
                $openV += $x['total'];
                $openN++;
            }
        }
        echo panel_head('Purchase returns', 'Material going back to a supplier, with a debit note. Stock leaves, what Boxkart owes falls, and the reason stays on the record.', search_box('Search number or supplier') . '<a class="btn ghost" href="pur_return_csv.php">Download CSV</a><a class="btn" href="pur_return.php">New return</a>');
        echo stats(array(array('Returns raised · ' . money(round($tot)) . ' in total', count($L)), array('Debit notes open · ' . money(round($openV)) . ' not yet settled', $openN), array('Closed', count($L) - $openN)));
        echo '<div class="tabs" style="margin:10px 0">';
        foreach (array('all' => 'All', 'open' => 'Open', 'closed' => 'Closed') as $k => $v) {
            echo '<a class="' . ($f === $k ? 'on' : '') . '" href="purchasing.php?tab=ret&f=' . $k . '">' . $v . '</a>';
        }
        echo '</div>';
        $r = array();
        $h = array();
        foreach ($L as $x) {
            if (($f === 'open' && $x['status'] !== 'open') || ($f === 'closed' && $x['status'] === 'open')) {
                continue;
            }
            $r[] = array('<span class="mono">' . e($x['ret_no']) . '</span>', e(d($x['ret_date'])), '<b>' . e($x['sup_name']) . '</b><span class="sub">against ' . e($x['po_no']) . ($x['challan'] !== '' ? ' · challan ' . e($x['challan']) : '') . '</span>', (int) $x['n'] . ' line' . ($x['n'] == 1 ? '' : 's'), money($x['total']), pill($S[$x['status']][0], $S[$x['status']][1]));
            $h[] = 'pur_return.php?id=' . (int) $x['id'];
        }
        echo tbl(array(array('t' => 'Debit note'), array('t' => 'Date'), array('t' => 'Supplier'), array('t' => 'Lines'), array('t' => 'Value with GST', 'n' => 1), array('t' => 'Status')), $r, $h, 'No material has been returned to a supplier.');
        echo '<p class="note" style="max-width:none;margin-top:14px">A debit note stays open until the supplier issues a credit note (it is then set against one of their bills), pays the money back, or replaces the material.</p>';
    }

elseif ($tab === 'cmp'):
    include __DIR__ . '/includes/pur_compare.php';

elseif ($tab === 'sup'):
    $edit = (int) get('edit');
    $E = null;
    foreach ($sups as $s) {
        if ((int) $s['id'] === $edit) { $E = $s; }
    }
    $owe = pairs('SELECT b.supplier_id, SUM(b.amount) - COALESCE(SUM((SELECT SUM(p.amount) FROM pur_payments p WHERE p.bill_id = b.id)), 0) FROM pur_bills b GROUP BY b.supplier_id');
    // debit notes: one set against a bill reduces that bill; an open one is taken off what is owed
    $dnOpen = pur_ret_open();
    if (pur_ret_ready()) {
        foreach (pairs("SELECT supplier_id, SUM(total) FROM pur_returns WHERE status = 'adjusted' GROUP BY supplier_id") as $k => $v) {
            $owe[$k] = (isset($owe[$k]) ? $owe[$k] : 0) - $v;
        }
    }
    foreach ($dnOpen as $k => $v) {
        $owe[$k] = (isset($owe[$k]) ? $owe[$k] : 0) - $v;
    }
    $openPo = array();
    foreach (rows("SELECT o.supplier_id FROM pur_orders o WHERE o.status = 'sent' AND EXISTS (SELECT 1 FROM pur_order_lines l WHERE l.po_id = o.id AND l.qty > (SELECT COALESCE(SUM(g.qty), 0) FROM pur_grn_lines g WHERE g.po_line_id = l.id))") as $x) {
        $openPo[$x['supplier_id']] = (isset($openPo[$x['supplier_id']]) ? $openPo[$x['supplier_id']] : 0) + 1;
    } ?>
  <?= panel_head('Suppliers', 'Who Boxkart buys from: contact, GSTIN, state, credit days, open orders and what Boxkart owes them.', search_box('Search a supplier')) ?>
<?php
    $r = array();
    foreach ($sups as $s) {
        $r[] = array('<span class="mono">' . e($s['code']) . '</span>', '<b>' . e($s['name']) . '</b>' . ($s['is_active'] ? '' : ' ' . pill('Not in use', 'grey')) . '<span class="sub">' . e($s['supplies']) . '</span>', e($s['contact']) . '<span class="sub">' . e($s['phone']) . '</span>',
            e($s['gstin'] !== '' ? $s['gstin'] : '—') . '<span class="sub">' . e($s['state']) . '</span>', (int) $s['credit_days'] . ' days', isset($openPo[$s['id']]) ? (int) $openPo[$s['id']] : 0, (isset($owe[$s['id']]) && abs($owe[$s['id']]) > 0.004 ? '<b>' . ($owe[$s['id']] < 0 ? '− ' . money(-$owe[$s['id']]) : money($owe[$s['id']])) . '</b>' : '—') . (isset($dnOpen[$s['id']]) ? '<span class="sub">after open debit notes ' . money($dnOpen[$s['id']]) . '</span>' : ''),
            '<a href="purchasing.php?tab=sup&edit=' . (int) $s['id'] . '#supform">Edit</a>');
    }
    echo tbl(array(array('t' => 'Code'), array('t' => 'Supplier'), array('t' => 'Contact'), array('t' => 'GSTIN'), array('t' => 'Credit', 'n' => 1), array('t' => 'Open orders', 'n' => 1), array('t' => 'Boxkart owes', 'n' => 1), array('t' => '')), $r, null, 'No suppliers yet. Add the first one below.');
    ?>
  <?= sec($E ? 'CHANGE ' . mb_strtoupper($E['name']) : 'ADD A SUPPLIER') ?>
  <form method="post" action="purchasing_action.php" class="form" id="supform" style="max-width:860px"><?= csrf_field() ?><input type="hidden" name="do" value="sup_save"><input type="hidden" name="id" value="<?= $E ? (int) $E['id'] : 0 ?>">
    <div class="f full"><label>Supplier name</label><input name="name" maxlength="140" value="<?= e($E ? $E['name'] : '') ?>" required></div>
    <div class="f"><label>Contact person</label><input name="contact" maxlength="100" value="<?= e($E ? $E['contact'] : '') ?>"></div>
    <div class="f"><label>Phone</label><input name="phone" maxlength="30" value="<?= e($E ? $E['phone'] : '') ?>"></div>
    <div class="f"><label>Email</label><input type="email" name="email" maxlength="120" value="<?= e($E ? $E['email'] : '') ?>"></div>
    <div class="f"><label>GSTIN</label><input name="gstin" maxlength="20" value="<?= e($E ? $E['gstin'] : '') ?>"></div>
    <div class="f"><label>State</label><input name="state" maxlength="60" value="<?= e($E ? $E['state'] : 'Tamil Nadu') ?>"></div>
    <div class="f"><label>Credit days</label><input type="number" name="credit_days" min="0" max="365" value="<?= e($E ? (int) $E['credit_days'] : 0) ?>"></div>
    <div class="f full"><label>Address</label><input name="address" maxlength="300" value="<?= e($E ? $E['address'] : '') ?>"></div>
    <div class="f full"><label>What they supply</label><input name="supplies" maxlength="200" placeholder="e.g. plywood, laminates" value="<?= e($E ? $E['supplies'] : '') ?>"></div>
<?php if ($E): ?><div class="f"><label>In use</label><select name="is_active"><option value="1"<?= $E['is_active'] ? ' selected' : '' ?>>Yes</option><option value="0"<?= $E['is_active'] ? '' : ' selected' ?>>No longer used</option></select></div><?php endif; ?>
    <div class="f full"><button class="btn" type="submit"><?= $E ? 'Save the supplier' : 'Add the supplier' ?></button><?php if ($E): ?> <a class="btn ghost" href="purchasing.php?tab=sup">Cancel</a><?php endif; ?></div>
  </form>

<?php else:
    $B = pur_bills();
    $tot = array('due' => 0, 'late' => 0, 'n' => 0);
    foreach ($B as $b) {
        $tot['due'] += $b['due'];
        $tot['late'] += $b['late'] ? $b['due'] : 0;
        $tot['n'] += $b['due'] > 0 ? 1 : 0;
    } ?>
  <?= panel_head('Supplier bills', 'Bills from suppliers, what is paid and what is due or overdue, and the payments made.', search_box('Search bill or supplier')) ?>
  <?= stats(array(array('Boxkart owes', money($tot['due'])), array('Overdue', money($tot['late'])), array('Bills not fully paid', $tot['n']), array('Bills', count($B)))) ?>
<?php
    $r = array();
    foreach ($B as $b) {
        $pay = $b['due'] > 0 ? '<form method="post" action="purchasing_action.php" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">' . csrf_field() . '<input type="hidden" name="do" value="pay"><input type="hidden" name="bill_id" value="' . (int) $b['id'] . '">'
            . '<input type="number" name="amount" min="0.01" max="' . e($b['due']) . '" step="0.01" value="' . e($b['due']) . '" style="width:110px" aria-label="Amount paid" required>'
            . '<select name="mode" aria-label="Paid by">' . implode('', array_map(function ($m) { return '<option>' . e($m) . '</option>'; }, pur_modes())) . '</select>'
            . '<input name="ref_no" maxlength="60" placeholder="UTR / cheque no." style="width:130px" aria-label="Reference"><input type="date" name="pay_date" value="' . e(date('Y-m-d')) . '" max="' . e(date('Y-m-d')) . '" aria-label="Paid on" required><button class="btn sm" type="submit">Record payment</button></form>' : pill('Paid', 'green');
        $r[] = array('<b>' . e($b['bill_no']) . '</b><span class="sub">' . e(d($b['bill_date'])) . ($b['po_no'] ? ' · ' . e($b['po_no']) : '') . '</span>', e($b['sup_name']), money($b['amount']) . (!empty($b['gst_amount']) && $b['gst_amount'] > 0 ? '<span class="sub">taxable ' . money($b['taxable']) . ' + ' . ($b['igst'] ? 'IGST ' : 'GST ') . money($b['gst_amount']) . '</span>' : ''), money($b['paid']) . (!empty($b['adj']) ? '<span class="sub">debit notes ' . money($b['adj']) . '</span>' : ''),
            $b['due'] > 0 ? '<b>' . money($b['due']) . '</b>' : '—', $b['due_date'] ? e(d($b['due_date'])) . ($b['late'] ? ' ' . pill('Overdue', 'red') : '') : '—', $pay);
    }
    echo tbl(array(array('t' => 'Bill'), array('t' => 'Supplier'), array('t' => 'Amount', 'n' => 1), array('t' => 'Paid', 'n' => 1), array('t' => 'Due', 'n' => 1), array('t' => 'Due on'), array('t' => 'Payment')), $r, null, 'No supplier bills yet.');
    $pos = rows("SELECT o.id, o.po_no, o.supplier_id FROM pur_orders o WHERE o.status <> 'draft' ORDER BY o.id DESC LIMIT 300");
    ?>
  <?= sec('BOOK A SUPPLIER BILL') ?>
<?php if (!$supAct): ?><div class="flash warn">Add a supplier first, in the Suppliers tab.</div><?php else: ?>
  <form method="post" action="purchasing_action.php" class="form" style="max-width:860px"><?= csrf_field() ?><input type="hidden" name="do" value="bill_add">
    <div class="f"><label>Supplier</label><?= $supSel('supplier_id', (int) get('sup')) ?></div>
    <div class="f"><label>Against purchase order (optional)</label><select name="po_id"><option value="">None</option><?php foreach ($pos as $o): ?><option value="<?= (int) $o['id'] ?>"<?= (int) get('po') === (int) $o['id'] ? ' selected' : '' ?>><?= e($o['po_no']) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label>Bill no.</label><input name="bill_no" maxlength="60" required></div>
    <div class="f"><label>Bill date</label><input type="date" name="bill_date" value="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d')) ?>" required></div>
    <div class="f"><label>Amount with GST ₹</label><input type="number" name="amount" min="0.01" step="0.01" value="<?= e(get('amt')) ?>" required></div>
<?php if (pur_gst_ready()): ?>    <div class="f"><label>Of which GST ₹ <small style="text-transform:none;letter-spacing:0;font-weight:400">for input credit; empty = no GST shown</small></label><input type="number" name="gst_amount" min="0" step="0.01" value="<?= e(get('gst')) ?>"></div>
<?php endif; ?>
    <div class="f"><label>Due on (empty = bill date + the supplier's credit days)</label><input type="date" name="due_date"></div>
    <div class="f full"><label>Note</label><input name="note" maxlength="200"></div>
    <div class="f full"><button class="btn" type="submit">Book the bill</button></div>
  </form>
<?php endif; ?>
<?php
    $P = rows('SELECT p.*, b.bill_no, s.name AS sup_name FROM pur_payments p JOIN pur_bills b ON b.id = p.bill_id JOIN pur_suppliers s ON s.id = b.supplier_id ORDER BY p.id DESC LIMIT 60');
    if ($P) {
        $r = array();
        foreach ($P as $p) {
            $r[] = array(e(d($p['pay_date'])), e($p['sup_name']), e($p['bill_no']), money($p['amount']), e($p['mode']) . ($p['ref_no'] !== '' ? '<span class="sub">' . e($p['ref_no']) . '</span>' : ''), e($p['by_name']));
        }
        echo sec('PAYMENTS MADE');
        echo tbl(array(array('t' => 'Date'), array('t' => 'Supplier'), array('t' => 'Bill'), array('t' => 'Amount', 'n' => 1), array('t' => 'Paid by'), array('t' => 'Recorded by')), $r);
    }
endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
