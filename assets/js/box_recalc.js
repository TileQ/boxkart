/* Boxkart · recalculate every box price with the HTML pricing engine, from the rates kept in MySQL.
   The engine (assets/engine/engine.html) is loaded hidden; it reads its costing from this browser's storage, which is set from the server first. */
/* the calculation that runs inside the engine: one box, one specification level, a list of sizes */
var B360_CALC = "(function(){" +
    "function raw(p,c,sp,R){try{var d=priceDetail(p,c,sp,R),s=0;d.rows.forEach(function(r){s+=(+r[1]||0)});return [s,d.cost&&isFinite(d.cost.sub)?d.cost.sub:0];}catch(e){return null;}}" +
    "function lay(k){var a=[];for(var i=1;i<=k;i++)a.push(i/(k+1));return a;}" +
    "window.__b360calc=function(code,tier,sizes,rate){var p=PRODUCTS.filter(function(x){return x.code===code})[0];if(!p||!PRESETS[tier])return [];" +
    "var R=JSON.parse(JSON.stringify(S.rates));(function m(a,b){Object.keys(b).forEach(function(k){if(b[k]&&typeof b[k]==='object'){if(!a[k]||typeof a[k]!=='object')a[k]={};m(a[k],b[k]);}else a[k]=b[k];});})(R,rate||{});" +
    "var base=JSON.parse(JSON.stringify(PRESETS[tier].spec)),ed=false;try{ed=inEditable(p)}catch(e){}var out=[];" +
    "sizes.forEach(function(z){var W=z[0],H=z[1],D=z[2];function mk(x){var c={pid:p.id,H:H,W:W,D:D,cm:{},raw:{},fronts:true,minifix:false,ovr:{}};for(var k in x)c[k]=x[k];return c;}" +
    "var b=raw(p,mk({}),base,R);if(!b||!(b[0]>0))return;var r2=function(x){return Math.round(x*100)/100;},row=[code,tier,W,H,D,r2(b[0]),Math.round(b[1])];" +
    "['dado','screw','glue','cam'].forEach(function(k){var sp=JSON.parse(JSON.stringify(base));sp.constr.o=k;var r=raw(p,mk({}),sp,R);row.push(r?r2(r[0]-b[0]):0);});" +
    "var sp=JSON.parse(JSON.stringify(base));sp.constr.v='rails';var r=raw(p,mk({}),sp,R);row.push(r?r2(r[0]-b[0]):0);" +
    "var n0=0,ds=0,d1=0,dn=0;if(ed){try{n0=(typeof p.shelves==='function')?p.shelves({H:H,W:W,D:D}):(p.shelves||0);}catch(e){}" +
    "var s1=raw(p,mk({lay:lay(n0+1)}),base,R),s0=raw(p,mk({lay:lay(n0)}),base,R);if(s1&&s0)ds=r2(s1[0]-s0[0]);var da=false;try{da=drAllowed(p,{H:H,W:W,D:D})}catch(e){}" +
    "if(da){var a1=raw(p,mk({drw:[{a:0.6,b:1,n:1}]}),base,R),a2=raw(p,mk({drw:[{a:0.6,b:1,n:2}]}),base,R);if(a1){d1=r2(a1[0]-b[0]);if(a2)dn=r2(a2[0]-a1[0]);}}}" +
    "row.push(n0,ds,d1,dn);out.push(row);});return out;};return 'ok';})()";
function B360Recalc(csrf) {
  var go = document.getElementById('rcGo'), msg = document.getElementById('rcMsg'), bar = document.getElementById('rcBar');
  function post(fields) { var b = new URLSearchParams(); b.append('_csrf', csrf); Object.keys(fields).forEach(function (k) { b.append(k, fields[k]); }); return fetch('box_rates_action.php', { method: 'POST', credentials: 'same-origin', body: b }).then(function (r) { if (!r.ok) throw new Error('The server answered ' + r.status); return r.json(); }); }
  function fail(e) { msg.style.color = '#ab322d'; msg.textContent = 'Stopped: ' + (e && e.message ? e.message : e) + ' Nothing is lost; press the button to run it again.'; go.disabled = false; }
  var CALC = B360_CALC;
  go.addEventListener('click', function () {
    go.disabled = true; msg.style.color = ''; msg.textContent = 'Reading the rates…'; bar.style.width = '0';
    fetch('box_rates_action.php?do=data', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (data) {
      // the engine reads its costing sheet from storage when it starts
      try { if (data.cat && data.cat.uxr) localStorage.setItem('b360-unit-rates-v1', JSON.stringify(data.cat.uxr)); else localStorage.removeItem('b360-unit-rates-v1'); } catch (e) {}
      try { localStorage.setItem('b360-costing-v1', JSON.stringify(data.cost)); } catch (e) { throw new Error('This browser did not allow the costing to be stored.'); }
      msg.textContent = 'Starting the pricing engine…';
      var old = document.getElementById('b360engine'); if (old) old.remove();
      var fr = document.createElement('iframe'); fr.id = 'b360engine'; fr.setAttribute('aria-hidden', 'true'); fr.style.cssText = 'position:absolute;width:1px;height:1px;left:-9999px;border:0'; fr.src = 'assets/engine/e.php?raw=1&recalc=1&t=' + Date.now(); document.body.appendChild(fr);
      var tries = 0;
      (function wait() {
        var w = fr.contentWindow, ok = false; try { ok = w && typeof w.__ev === 'function' && w.__ev("typeof PRODUCTS!=='undefined'&&typeof priceDetail==='function'&&typeof S!=='undefined'&&!!S.rates"); } catch (e) {}
        if (!ok) { if (++tries > 240) return fail('the pricing engine did not start.'); return setTimeout(wait, 250); }
        try { if (w.B360Studio && data.cat) w.B360Studio.catalog(data.cat); w.__ev(CALC); } catch (e) { return fail(e); }
        var jobs = []; Object.keys(data.boxes).forEach(function (code) { Object.keys(data.boxes[code]).forEach(function (t) { jobs.push([code, t, data.boxes[code][t]]); }); });
        var total = jobs.reduce(function (a, j) { return a + j[2].length; }, 0), done = 0, saved = 0, buf = [], i = 0;
        function flush(last) { if (!buf.length) return Promise.resolve(); var send = buf; buf = []; return post({ do: 'prices', rows: JSON.stringify(send) }).then(function (j) { if (!j.ok) throw new Error(j.msg || 'not saved'); saved += j.n; }); }
        function step() {
          if (i >= jobs.length) return flush(true).then(function () { return post({ do: 'done', n: saved }); }).then(function () { bar.style.width = '100%'; msg.style.color = '#2f7d24'; msg.textContent = 'Done. ' + saved + ' box prices were recalculated and saved. Clients see the new prices now.'; go.disabled = false; fr.remove(); }).catch(fail);
          var t0 = Date.now();
          try { while (i < jobs.length && Date.now() - t0 < 120) { var j = jobs[i++], out = w.__b360calc(j[0], j[1], j[2], data.rate); done += j[2].length; for (var k = 0; k < out.length; k++) buf.push(out[k]); } } catch (e) { return fail(e); }
          bar.style.width = Math.round(done / total * 100) + '%'; msg.textContent = 'Working out prices… ' + done + ' of ' + total;
          (buf.length >= 600 ? flush() : Promise.resolve()).then(function () { setTimeout(step, 0); }).catch(fail);
        }
        step();
      })();
    }).catch(fail);
  });
}
