/* Boxkart · Cutlist Pro Panel List: panel entry, edge tapes, cutting-plan optimiser, pressing list, costing and labels.
   The engine is the approved one; only loading and saving were changed to use the database. */
/* ================= masters ================= */
const THICKS=['0.5','0.8','1.3','2'];
/* The materials, tapes, boxes and panels of this list come from the database (window.CUT_INIT, written by cutlist_edit.php). */
const INIT=window.CUT_INIT||{};
const MATS=INIT.mats||[];
const TAPES=INIT.tapes||[];
const BOXES=INIT.boxes||[];
const seqOf=(list,re)=>list.reduce((mx,x)=>{const m=re.exec(x.id);return m?Math.max(mx,+m[1]):mx},0)+1;
let boxSeq=seqOf(BOXES,/^B(\d+)$/), matSeq=seqOf(MATS,/^M(\d+)$/), tapeSeq=seqOf(TAPES,/^T(\d+)$/), uid=0;
let rows=(INIT.panels||[]).map(p=>Object.assign(p,{id:++uid})), groupMode='mat';
const expanded=new Set();
const E=(t,k)=>({t,k});

/* seed — shows the enhanced columns working */
function seed(bx,n,h,w,q,m,g,e,x){
  const b=BOXES.find(b=>b.id===bx);
  const seq=rows.filter(r=>r.box===bx).length+1;
  rows.push(Object.assign({id:++uid,box:bx,code:bx+'-P'+seq,name:n,h,w,qty:q,mat:m,
    thk:mat(m).thick,grain:g,edges:e,front:null,gaddi:'',groove:'',rem:'',special:false},x||{}));
}
function mat(id){return MATS.find(m=>m.id===id)}
function tape(id){return TAPES.find(t=>t.id===id)}

/* ================= helpers ================= */
const n=v=>parseFloat(v)||0;
const r1=v=>Math.round(v*10)/10; /* sizes are shown to one decimal of a millimetre */
const sqft=mm2=>mm2/92903;
const inr=v=>'₹'+Math.round(v).toLocaleString('en-IN');
const et=e=>e?parseFloat(e.t):0;
const AB=()=>BOXES;
function settings(){
  return {kerf:n(sKerf.value)||0, trim:n(sTrim.value)||0,
    grain:document.getElementById('sGrain').classList.contains('on'),
    gmode:sGMode.value, gmm:n(sGmm.value)};
}
function cut(r){
  const S=settings();
  let dh=et(r.edges.T)+et(r.edges.B), dw=et(r.edges.L)+et(r.edges.R);
  if(r.gaddi && S.gmode==='ded' && S.gmm>0){dh+=S.gmm;dw+=S.gmm}
  const fx=v=>Number.isInteger(v)?v.toFixed(0):v.toFixed(1);
  return {h:+fx(r.h-dh), w:+fx(r.w-dw), hs:fx(r.h-dh), ws:fx(r.w-dw)};
}
function rowTapeM(r){
  const out={};
  [['T',r.w],['B',r.w],['L',r.h],['R',r.h]].forEach(([e,len])=>{
    const ed=r.edges[e]; if(!ed)return;
    const k=ed.k+'|'+ed.t; out[k]=(out[k]||0)+len*r.qty/1000;
  });
  return out;
}
function comboOptions(sel){
  let h='<option value="">—</option>';
  THICKS.forEach(t=>{h+='<optgroup label="'+t+'mm">'+TAPES.map(tp=>
    '<option value="'+t+'|'+tp.id+'" '+(sel===t+'|'+tp.id?'selected':'')+'>'+t+' · '+tp.id+'</option>').join('')+'</optgroup>'});
  return h;
}
function find(id){return rows.find(r=>r.id===id)}
function toast(msg){
  const t=document.getElementById('toastEl');
  t.textContent=msg; t.classList.add('on');
  clearTimeout(t._tm); t._tm=setTimeout(()=>t.classList.remove('on'),1800);
}
function togForm(id,show){
  const f=document.getElementById(id);
  const on=show===undefined?!f.classList.contains('on'):show;
  f.classList.toggle('on',on);
}

/* ================= masters UI ================= */
function matChips(){
  const bar=document.getElementById('matbar');
  bar.querySelectorAll('.chip:not(.add)').forEach(c=>c.remove());
  const add=bar.querySelector('.add');
  const used={}; rows.forEach(r=>{used[r.mat]=(used[r.mat]||0)+ +r.qty});
  MATS.forEach(m=>{
    const c=document.createElement('span'); c.className='chip';
    c.innerHTML='<span class="sw" style="background:'+m.color+'"></span><b>'+m.id+'</b> · '+m.name+
      ' <span class="m">₹'+m.rate+'/sqft · '+(used[m.id]||0)+' pcs</span>';
    bar.insertBefore(c,add);
  });
}
function tapeChips(){
  const bar=document.getElementById('tapebar');
  bar.querySelectorAll('.chip:not(.add)').forEach(c=>c.remove());
  const add=bar.querySelector('.add');
  const used={};
  rows.forEach(r=>{const tm=rowTapeM(r);Object.keys(tm).forEach(k=>{const id=k.split('|')[0];used[id]=(used[id]||0)+tm[k]})});
  TAPES.forEach(t=>{
    const c=document.createElement('span'); c.className='chip';
    c.innerHTML='<span class="sw" style="background:'+t.color+';border:1px solid var(--line)"></span><b>'+t.id+'</b> — '+t.name+
      ' <span class="m">₹'+t.r['0.5']+'–₹'+t.r['2']+'/m · '+(used[t.id]||0).toFixed(1)+'m</span>';
    bar.insertBefore(c,add);
  });
}
function addMaterial(){
  const err=document.getElementById('mErr');
  const name=mName.value.trim(), rate=n(mRate.value);
  if(!name||!rate){err.textContent=!name?'Material name is required.':'Rate ₹/sqft is required.';err.classList.add('on');return}
  let code=mCode.value.trim().toUpperCase()||('M'+matSeq++);
  if(MATS.some(m=>m.id===code)){err.textContent='Code '+code+' already exists.';err.classList.add('on');return}
  const SW=['#B79BD6','#D6A04C','#C96A6A','#5FA8A0','#8A8FD6'];
  MATS.push({id:code,name,color:SW[MATS.length%SW.length],thick:+mThick.value,rate,sheet:mSheet.value.split('x').map(Number)});
  refreshMatSelects(); qMat.value=code; qThk.value=+mThick.value;
  mName.value='';mCode.value='';mRate.value='';err.classList.remove('on');
  togForm('matForm',false); render();
}
function addTape(){
  const err=document.getElementById('tErr');
  const name=tName.value.trim();
  const rmap={'0.5':n(tR05.value),'0.8':n(tR08.value),'1.3':n(tR13.value),'2':n(tR2.value)};
  if(!name){err.textContent='Tape name is required.';err.classList.add('on');return}
  if(THICKS.some(k=>!rmap[k])){err.textContent='All four thickness rates are required.';err.classList.add('on');return}
  let code=tCode.value.trim().toUpperCase()||('T'+String(tapeSeq++).padStart(2,'0'));
  if(TAPES.some(t=>t.id===code)){err.textContent='Code '+code+' already exists.';err.classList.add('on');return}
  const roll=+tRoll.value;
  TAPES.push({id:code,name,color:tColor.value,r:rmap,rollM:roll,rollLbl:tRoll.options[tRoll.selectedIndex].text});
  refreshCombos();
  tName.value='';tCode.value='';tR05.value='';tR08.value='';tR13.value='';tR2.value='';err.classList.remove('on');
  togForm('tapeForm',false); render();
}
function refreshMatSelects(){
  qMat.innerHTML=MATS.map(m=>'<option value="'+m.id+'">'+m.id+' · '+m.name+'</option>').join('');
}
function refreshCombos(){
  ['qeT','qeB','qeL','qeR'].forEach(id=>{
    const el=document.getElementById(id), cur=el.value;
    el.innerHTML=comboOptions(cur);
  });
}

/* ================= boxes & quick add ================= */
const qBoxSel=document.getElementById('qBox');
function refreshBoxSelect(){
  qBoxSel.innerHTML=BOXES.map(b=>'<option value="'+b.id+'">'+b.id+' — '+b.name+'</option>').join('')
    +'<option value="__new">＋ New box…</option>';
}
function newBox(){
  const name=prompt('Box name (e.g. Kitchen Base 600):');
  if(!name){qBoxSel.value=BOXES[0].id;return}
  const id='B'+(boxSeq++);
  BOXES.push({id,name,room:qRoom.value||'',work:qWork.value||''});
  refreshBoxSelect(); qBoxSel.value=id; render();
}
function readQE(){
  const out={};
  [['T','qeT'],['B','qeB'],['L','qeL'],['R','qeR']].forEach(([e,id])=>{
    const v=document.getElementById(id).value;
    out[e]=v?{t:v.split('|')[0],k:v.split('|')[1]}:null;
  });
  return out;
}
function quickAdd(){
  if(!MATS.length){togForm('matForm',true);toast('Add a material first');return}
  const name=qName.value.trim()||'Panel';
  const h=n(qH.value),w=n(qW.value),q=Math.max(1,n(qQty.value));
  if(!h||!w){qH.focus();toast('Enter H and W');return}
  const bx=qBoxSel.value==='__new'?BOXES[0].id:qBoxSel.value;
  const b=BOXES.find(x=>x.id===bx);
  if(qRoom.value)b.room=qRoom.value; if(qWork.value)b.work=qWork.value;
  const seq=rows.filter(r=>r.box===bx).length+1;
  const edges=readQE();
  rows.push({id:++uid,box:bx,code:bx+'-P'+seq,name,h,w,qty:q,mat:qMat.value,
    thk:n(qThk.value)||mat(qMat.value).thick,grain:!!qGrain.value,edges,
    front:edges.T?'T':null,gaddi:qGad.value.trim(),groove:qGrv.value,rem:qRem.value.trim(),special:false});
  qName.value='';qH.value='';qW.value='';qQty.value='1';qName.focus();
  render();
}
['qName','qH','qW','qQty'].forEach(id=>document.getElementById(id)
  .addEventListener('keydown',e=>{if(e.key==='Enter')quickAdd()}));

/* ================= panel list render ================= */
function setGroup(m){
  groupMode=m;
  gmMat.classList.toggle('on',m==='mat');
  gmBox.classList.toggle('on',m==='box');
  render();
}
function edgeChips(r){
  const parts=[];
  [['T','T'],['B','B'],['L','L'],['R','R']].forEach(([e,lbl])=>{
    const ed=r.edges[e]; if(!ed)return;
    const t=tape(ed.k);
    parts.push('<span class="echip">'+(r.front===e?'<span class="st">★</span>':'')+lbl+
      '<i style="background:'+t.color+'"></i>'+ed.t+'·'+ed.k+'</span>');
  });
  if(r.groove)parts.push('<span class="gflag">G</span>');
  if(!parts.length)return '<span class="echip none">no tape — tap to set</span>';
  return parts.join('');
}
function rowHTML(r,no){
  const c=cut(r), open=expanded.has(r.id);
  const flags=(r.rem?'<span class="flag" title="'+r.rem.replace(/"/g,'&quot;')+'">✎</span>':'')+(r.special?'<span class="flag">★SP</span>':'');
  return '<tr class="prow'+(open?' open':'')+'" data-id="'+r.id+'">'+
    '<td class="no">'+no+'</td>'+
    '<td><div class="pname"><input value="'+r.name.replace(/"/g,'&quot;')+'" onchange="upd('+r.id+',\'name\',this.value)">'+
      '<div class="psub"><span class="code">'+r.code+'</span><span class="bx">'+r.box+'</span>'+flags+'</div></div></td>'+
    '<td><div class="matsel"><span class="sw" style="background:'+mat(r.mat).color+'"></span>'+
      '<select onchange="updMat('+r.id+',this.value)">'+MATS.map(m=>'<option value="'+m.id+'" '+(m.id===r.mat?'selected':'')+'>'+m.id+'</option>').join('')+'</select></div></td>'+
    '<td><input class="thk" value="'+r.thk+'" onchange="upd('+r.id+',\'thk\',this.value)"></td>'+
    '<td class="dims"><input value="'+r.h+'" onchange="upd('+r.id+',\'h\',this.value)"><span class="x">×</span>'+
      '<input value="'+r.w+'" onchange="upd('+r.id+',\'w\',this.value)"></td>'+
    '<td><input class="qty" value="'+r.qty+'" onchange="upd('+r.id+',\'qty\',this.value)"></td>'+
    '<td><button class="gr'+(r.grain?' on':'')+'" onclick="tgl('+r.id+')">'+(r.grain?'▤ Lock':'Free')+'</button></td>'+
    '<td><input class="gad" value="'+(r.gaddi||'')+'" placeholder="—" onchange="upd('+r.id+',\'gaddi\',this.value)"></td>'+
    '<td><div class="esum" onclick="togRow('+r.id+')">'+edgeChips(r)+'</div></td>'+
    '<td><span class="cut" onclick="showCalc(event,'+r.id+')">'+c.hs+' × '+c.ws+'</span></td>'+
    '<td style="white-space:nowrap;text-align:right">'+
      '<button class="rbtn chev" title="Edge editor" onclick="togRow('+r.id+')">'+(open?'⌃':'⌄')+'</button>'+
      '<button class="rbtn" title="Duplicate" onclick="dup('+r.id+')">⧉</button>'+
      '<button class="rbtn del" title="Delete" onclick="delRow('+r.id+')">🗑</button></td></tr>'+
    (open?edHTML(r):'');
}
function edHTML(r){
  const w=r.h>=r.w, gcls=r.grain?(w?' gv':' gh'):'';
  const bar=e=>{const ed=r.edges[e];if(!ed)return 'background:var(--line);height:4px;width:4px;';
    const t=tape(ed.k),th=parseFloat(ed.t),px=th>=2?7:th>=1.3?6:th>=0.8?5:3;
    return 'background:'+t.color+';border:1px solid color-mix(in srgb,var(--ink) 30%,transparent);--s:'+px+'px;'};
  const sz=e=>{const ed=r.edges[e];const th=ed?parseFloat(ed.t):0;const px=!ed?3:th>=2?7:th>=1.3?6:th>=0.8?5:3;
    return (e==='T'||e==='B')?('height:'+px+'px'):('width:'+px+'px')};
  const erow=(e,ax)=>'<div class="erow">'+
    '<button class="elet'+(r.front===e?' front':'')+'" title="Mark FRONT edge" onclick="setFront('+r.id+',\''+e+'\')">'+e+'</button>'+
    '<select onchange="setEdge('+r.id+',\''+e+'\',this.value)">'+comboOptions(r.edges[e]?r.edges[e].t+'|'+r.edges[e].k:'')+'</select>'+
    '<span class="ax">'+ax+'</span></div>';
  return '<tr class="ped"><td colspan="11"><div class="pedwrap">'+
    '<div class="pedcol"><div class="t">Panel</div>'+
      '<div class="diag'+gcls+'">'+
        '<span class="dT" style="'+bar('T')+sz('T')+'"></span><span class="dB" style="'+bar('B')+sz('B')+'"></span>'+
        '<span class="dL" style="'+bar('L')+sz('L')+'"></span><span class="dR" style="'+bar('R')+sz('R')+'"></span>'+
        '<span class="hw">'+r.h+'×'+r.w+'</span></div></div>'+
    '<div class="pedcol"><div class="t">Edge band — thickness · tape code</div>'+
      erow('T','deducts H')+erow('B','deducts H')+erow('L','deducts W')+erow('R','deducts W')+
      '<div class="presets">'+
        '<button onclick="preset('+r.id+',\'all2\')">all 4 · 2</button>'+
        '<button onclick="preset('+r.id+',\'front2\')">front 2</button>'+
        '<button onclick="preset('+r.id+',\'f2r05\')">2 + 0.5</button>'+
        '<button onclick="preset('+r.id+',\'all08\')">all 0.8</button>'+
        '<button onclick="preset('+r.id+',\'clear\')">clear</button></div></div>'+
    '<div class="pedcol"><div class="t">Details</div>'+
      '<div class="mini"><label>Groove</label><select onchange="upd('+r.id+',\'groove\',this.value)" style="border:1px solid var(--line);border-radius:6px;padding:4px">'+
        '<option value="" '+(r.groove?'':'selected')+'>—</option><option value="G" '+(r.groove?'selected':'')+'>G</option></select>'+
        '<label>Design / Special</label><button class="gr'+(r.special?' on':'')+'" onclick="upd('+r.id+',\'special\','+(!r.special)+')">'+(r.special?'★ Yes':'No')+'</button></div>'+
      '<div class="mini"><label>Remark</label></div>'+
      '<input class="rem" value="'+(r.rem||'').replace(/"/g,'&quot;')+'" placeholder="e.g. Handle-less, J-profile top" onchange="upd('+r.id+',\'rem\',this.value)">'+
    '</div></div></td></tr>';
}
function render(){
  const tb=document.getElementById('tbody'); tb.innerHTML='';
  let no=0;
  if(groupMode==='mat'){
    const g={}; rows.forEach(r=>{(g[r.mat]=g[r.mat]||[]).push(r)});
    MATS.forEach(m=>{
      const list=g[m.id]; if(!list)return;
      const area=list.reduce((a,r)=>a+r.h*r.w*r.qty,0);
      const sheets=Math.ceil(area/(m.sheet[0]*m.sheet[1]*0.85));
      tb.insertAdjacentHTML('beforeend','<tr class="ghead"><td colspan="11"><div class="g">'+
        '<span class="sw" style="background:'+m.color+'"></span><b>'+m.id+'</b> — '+m.name+
        '<span class="meta">'+list.reduce((a,r)=>a+ +r.qty,0)+' pcs · '+sqft(area).toFixed(1)+' sqft · ~'+sheets+' sheet'+(sheets>1?'s':'')+
        ' · grain-locked '+list.filter(r=>r.grain).reduce((a,r)=>a+ +r.qty,0)+' pcs</span></div></td></tr>');
      list.forEach(r=>tb.insertAdjacentHTML('beforeend',rowHTML(r,++no)));
    });
  }else{
    const g={}; rows.forEach(r=>{(g[r.box]=g[r.box]||[]).push(r)});
    BOXES.forEach(b=>{
      const list=g[b.id]||[];
      tb.insertAdjacentHTML('beforeend','<tr class="ghead"><td colspan="11"><div class="g">'+
        '<span class="boxtag">'+b.id+'</span>'+b.name+
        '<span class="meta">'+(b.room||'')+(b.work?' · '+b.work:'')+
        (list.length?' · '+list.reduce((a,r)=>a+ +r.qty,0)+' pcs · '+list.length+' panel types':' · no panels yet')+'</span></div></td></tr>');
      list.forEach(r=>tb.insertAdjacentHTML('beforeend',rowHTML(r,++no)));
    });
  }
  document.getElementById('empty').style.display=rows.length?'none':'block';
  document.getElementById('pCount').textContent=rows.reduce((a,r)=>a+ +r.qty,0)+' pcs';
  const gp=rows.filter(r=>r.gaddi).reduce((a,r)=>a+ +r.qty,0);
  document.getElementById('gNote').textContent=gp?gp+' Gaddi panel'+(gp>1?'s':'')+' in this list':'No Gaddi panels in this list';
  matChips(); tapeChips(); totals();
}
/* row ops */
function upd(id,k,v){const r=find(id);
  r[k]=(k==='name'||k==='gaddi'||k==='rem'||k==='groove')?v:(k==='special')?(v===true||v==='true'):n(v)||(k==='thk'?r.thk:0);
  if(k==='h'||k==='w'||k==='qty')r[k]=n(v);
  render()}
function updMat(id,v){const r=find(id);r.mat=v;r.thk=mat(v).thick;render()}
function tgl(id){const r=find(id);r.grain=!r.grain;render()}
function togRow(id){expanded.has(id)?expanded.delete(id):expanded.add(id);render()}
function setEdge(id,e,v){const r=find(id);
  r.edges[e]=v?{t:v.split('|')[0],k:v.split('|')[1]}:null;
  if(!r.edges[e]&&r.front===e)r.front=null;
  render()}
function setFront(id,e){const r=find(id);r.front=r.front===e?null:e;render()}
function preset(id,p){
  const r=find(id), k=TAPES[0].id;
  const cur=['T','B','L','R'].map(e=>r.edges[e]).find(x=>x), useK=cur?cur.k:k;
  if(p==='clear')r.edges={T:null,B:null,L:null,R:null};
  if(p==='all2')r.edges={T:E('2',useK),B:E('2',useK),L:E('2',useK),R:E('2',useK)};
  if(p==='all08')r.edges={T:E('0.8',useK),B:E('0.8',useK),L:E('0.8',useK),R:E('0.8',useK)};
  if(p==='front2')r.edges={T:E('2',useK),B:null,L:null,R:null};
  if(p==='f2r05')r.edges={T:E('2',useK),B:E('0.5',useK),L:E('0.5',useK),R:E('0.5',useK)};
  if(p!=='clear'&&!r.front)r.front='T';
  if(p==='clear')r.front=null;
  render();
}
function dup(id){const r=find(id);
  const seq=rows.filter(x=>x.box===r.box).length+1;
  const cp=JSON.parse(JSON.stringify(r)); cp.id=++uid; cp.code=r.box+'-P'+seq;
  rows.splice(rows.indexOf(r)+1,0,cp); render()}
function delRow(id){rows=rows.filter(r=>r.id!==id);expanded.delete(id);render()}

/* ================= totals + consumption ================= */
const WASTE=1.10;
function tapeLines(){
  const by={};
  rows.forEach(r=>{const tm=rowTapeM(r);Object.keys(tm).forEach(k=>by[k]=(by[k]||0)+tm[k])});
  return Object.keys(by).sort().map(key=>{
    const [tid,thk]=key.split('|'), t=tape(tid);
    const gross=by[key]*WASTE;
    return {t,thk,net:by[key],gross,rolls:Math.ceil(gross/t.rollM),rate:t.r[thk],cost:gross*t.r[thk]};
  });
}
function totals(){
  let pcs=0,area=0,band=0,boardC=0,sheets=0;
  const byMat={};
  rows.forEach(r=>{
    pcs+= +r.qty;
    const a=r.h*r.w*r.qty; area+=a; byMat[r.mat]=(byMat[r.mat]||0)+a;
    const tm=rowTapeM(r); Object.keys(tm).forEach(k=>band+=tm[k]);
    boardC+=sqft(a)*mat(r.mat).rate;
  });
  Object.keys(byMat).forEach(id=>{const m=mat(id);sheets+=Math.ceil(byMat[id]/(m.sheet[0]*m.sheet[1]*0.85))});
  const tl=tapeLines(), tapeC=tl.reduce((a,l)=>a+l.cost,0);
  const tb=document.getElementById('tapeBody'); tb.innerHTML='';
  tl.forEach(l=>{
    tb.insertAdjacentHTML('beforeend','<tr>'+
      '<td><span style="display:inline-flex;align-items:center;gap:8px;font-weight:600">'+
        '<span style="width:10px;height:10px;border-radius:3px;background:'+l.t.color+';border:1px solid var(--line)"></span>'+
        l.t.id+' — '+l.t.name+'</span></td>'+
      '<td class="m"><span style="display:inline-block;width:16px;height:'+(l.thk==='2'?7:l.thk==='1.3'?5:l.thk==='0.8'?4:3)+'px;border-radius:2px;background:'+l.t.color+';border:1px solid var(--line);margin-right:6px;vertical-align:middle"></span>'+l.thk+'mm</td>'+
      '<td class="m">'+l.net.toFixed(1)+' m</td><td class="m"><b>'+l.gross.toFixed(1)+' m</b></td>'+
      '<td class="m">'+l.rolls+' × '+l.t.rollLbl+'</td><td class="m">₹'+l.rate+'</td><td class="m"><b>'+inr(l.cost)+'</b></td></tr>');
  });
  if(!tl.length)tb.innerHTML='<tr><td colspan="7" style="color:var(--ink-soft)">No edges banded yet — set a tape on any panel edge above.</td></tr>';
  sPanels.textContent=pcs;
  sArea.innerHTML=sqft(area).toFixed(1)+' <em>sqft</em>';
  sSheets.textContent=sheets;
  sBand.innerHTML=band.toFixed(1)+' <em>m</em>';
  sTapeC.textContent=inr(tapeC);
  sTot.textContent=inr(boardC+tapeC);
}

/* calc popover */
const pop=document.getElementById('pop');
function showCalc(ev,id){
  const r=find(id), c=cut(r), S=settings();
  const g=(r.gaddi&&S.gmode==='ded'&&S.gmm>0)?S.gmm:0;
  pop.innerHTML='<h4>'+r.name+' — cutting size</h4>'+
    '<div class="row"><span>H</span><span>'+r.h+' − '+et(r.edges.T)+' − '+et(r.edges.B)+(g?' − '+g+'g':'')+' = '+c.hs+'</span></div>'+
    '<div class="row"><span>W</span><span>'+r.w+' − '+et(r.edges.L)+' − '+et(r.edges.R)+(g?' − '+g+'g':'')+' = '+c.ws+'</span></div>'+
    ['T','B','L','R'].filter(e=>r.edges[e]).map(e=>'<div class="row"><span>'+e+(r.front===e?' ★':'')+'</span><span>'+tape(r.edges[e].k).name+' '+r.edges[e].t+'mm</span></div>').join('')+
    '<div class="row total"><span>Cut</span><span>'+c.hs+' × '+c.ws+' mm</span></div>'+
    '<div style="margin-top:6px;color:var(--navy-txt);font-size:10.5px">T/B deduct Height · L/R deduct Width'+(g?' · Gaddi lipping −'+g+'mm':'')+'</div>';
  pop.classList.add('on');
  pop.style.left=Math.min(ev.clientX,innerWidth-278)+'px';
  pop.style.top=Math.min(ev.clientY+14,innerHeight-200)+'px';
  ev.stopPropagation();
}
document.addEventListener('click',()=>pop.classList.remove('on'));

/* ================= optimizer ================= */
const OFF_MIN=100, OFF_USE=[300,200];
let OPT=null;
function optimize(){
  const S=settings(), groups={};
  rows.forEach(r=>{(groups[r.mat]=groups[r.mat]||[]).push(r)});
  const out=[];
  Object.keys(groups).forEach(mid=>{
    const m=mat(mid), L=m.sheet[0]-2*S.trim, W=m.sheet[1]-2*S.trim;
    let pieces=[]; const oversize=[];
    groups[mid].forEach(r=>{
      const c=cut(r);
      for(let i=0;i<r.qty;i++)pieces.push({name:r.name,code:r.code,box:r.box,h:c.h,w:c.w,fh:r.h,fw:r.w,grain:r.grain&&S.grain,edges:r.edges,front:r.front,thk:r.thk});
    });
    pieces.forEach(p=>{
      if(p.grain){p.px=p.h;p.py=p.w}
      else{p.px=Math.max(p.h,p.w);p.py=Math.min(p.h,p.w);
        if(p.px>L){p.px=Math.min(p.h,p.w);p.py=Math.max(p.h,p.w)}}
      if(p.px>L||p.py>W)p.over=true;
    });
    pieces=pieces.filter(p=>{if(p.over){oversize.push(p);return false}return true});
    pieces.sort((a,b)=>b.py-a.py||b.px-a.px);
    const sheets=[];
    pieces.forEach(p=>{
      let placed=false;
      for(const s of sheets){
        for(const sh of s.shelves){
          if(p.py<=sh.h&&sh.x+p.px<=L){s.pieces.push(Object.assign({},p,{x:sh.x,y:sh.y}));sh.x+=p.px+S.kerf;placed=true;break}
        }
        if(placed)break;
        if(s.yCur+p.py<=W){
          const sh={y:s.yCur,h:p.py,x:p.px+S.kerf};
          s.shelves.push(sh);s.pieces.push(Object.assign({},p,{x:0,y:sh.y}));
          s.yCur+=p.py+S.kerf;placed=true;break}
      }
      if(!placed){
        sheets.push({shelves:[{y:0,h:p.py,x:p.px+S.kerf}],yCur:p.py+S.kerf,
          pieces:[Object.assign({},p,{x:0,y:0})],offcuts:[]});
      }
    });
    sheets.forEach(s=>{
      s.offcuts=[];
      s.shelves.forEach(sh=>{const rem=L-sh.x;if(rem>=OFF_MIN)s.offcuts.push({x:sh.x,y:sh.y,px:rem,py:sh.h})});
      const remW=W-s.yCur; if(remW>=OFF_MIN)s.offcuts.push({x:0,y:s.yCur,px:L,py:remW});
      s.used=s.pieces.reduce((a,p)=>a+p.px*p.py,0);
      s.cuts=Math.max(0,s.pieces.length+s.shelves.length-1);
      s.blade=s.shelves.length*L*S.kerf + s.pieces.reduce((a,p)=>a+p.py*S.kerf,0);
      s.yield=s.used/(L*W);
    });
    out.push({m,L,W,trim:S.trim,sheets,oversize,
      pcs:sheets.reduce((a,s)=>a+s.pieces.length,0),
      used:sheets.reduce((a,s)=>a+s.used,0),
      blade:sheets.reduce((a,s)=>a+s.blade,0)});
  });
  return out;
}
function runOpt(tab){
  if(!rows.length){toast('Add panels first');return}
  OPT=optimize();
  resTag.textContent=hTitle.value||'Cutlist';
  rLayouts();rPress();rSheets();rOffcuts();rProc();rMaster();rCost();rLabels();
  res.classList.add('on');
  showTabByName(tab||'layouts');
}
function showTabByName(t){
  const b=document.querySelector('.res-tabs button[data-t="'+t+'"]');
  if(b)showTab(t,b);
}
let curTab='layouts';
function showTab(t,btn){
  curTab=t;
  document.querySelectorAll('.res-tabs button').forEach(b=>b.classList.toggle('on',b===btn));
  document.querySelectorAll('.rtab').forEach(d=>d.classList.toggle('on',d.id==='tab-'+t));
}
function printTab(t){
  const which=t||((curTab==='press'||curTab==='labels')?curTab:'labels');
  document.body.setAttribute('data-print',which);
  window.print();
  setTimeout(()=>document.body.removeAttribute('data-print'),500);
}
function drawQRs(rootId){
  const root=document.getElementById(rootId);
  root.querySelectorAll('.qrbox').forEach(el=>{
    el.innerHTML='';
    const size=+el.dataset.size||64;
    if(typeof QRCode!=='undefined'){
      /* the QR library miscounts characters outside plain ASCII (a long dash in a title), so those are sent as '-' */
      try{new QRCode(el,{text:String(el.dataset.qr||'').replace(/[^\x20-\x7E]/g,'-'),width:size,height:size,
        colorDark:'#141B22',colorLight:'#FFFFFF',correctLevel:QRCode.CorrectLevel.M});return}catch(e){}
    }
    el.textContent='QR'; el.style.fontSize='9px'; el.style.lineHeight=size+'px';
    el.style.width=size+'px'; el.style.textAlign='center'; el.style.color='#141B22';
  });
}

/* --- layouts --- */
function rLayouts(){
  const el=document.getElementById('tab-layouts'); el.innerHTML='';
  OPT.forEach(g=>{
    if(g.oversize.length)
      el.insertAdjacentHTML('beforeend','<div class="rtcard" style="padding:12px 16px;margin-bottom:14px;border-color:var(--red);font-size:12.5px"><b>'+
        g.oversize.length+' piece(s) exceed the '+g.m.id+' sheet</b>: '+g.oversize.map(p=>p.name+' '+p.h+'×'+p.w).join(', ')+' — check sizes or grain lock.</div>');
    g.sheets.forEach((s,i)=>{
      let svg='<svg viewBox="-10 -10 '+(g.L+20)+' '+(g.W+20)+'" preserveAspectRatio="xMidYMid meet">'+
        '<rect x="0" y="0" width="'+g.L+'" height="'+g.W+'" fill="#F3EBDA" stroke="#C9B27E" stroke-width="3"/>';
      s.offcuts.forEach(o=>{
        const use=o.px>=OFF_USE[0]&&o.py>=OFF_USE[1];
        svg+='<rect x="'+o.x+'" y="'+o.y+'" width="'+o.px+'" height="'+o.py+'" fill="'+(use?'#E2F2E8':'#ECEEF0')+'" stroke="'+(use?'#7FBF9A':'#C5CDD2')+'" stroke-width="2" stroke-dasharray="10 8"/>';
        if(o.px>300&&o.py>110)svg+='<text x="'+(o.x+o.px/2)+'" y="'+(o.y+o.py/2+12)+'" font-size="40" fill="'+(use?'#2E7D57':'#8A959C')+'" text-anchor="middle" font-family="JetBrains Mono">'+r1(o.px)+'×'+r1(o.py)+(use?' ✓':'')+'</text>';
      });
      s.pieces.forEach(p=>{
        svg+='<rect x="'+p.x+'" y="'+p.y+'" width="'+p.px+'" height="'+p.py+'" fill="#EFE3CB" stroke="#8A7346" stroke-width="2.5"/>';
        if(p.grain)for(let gy=p.y+42;gy<p.y+p.py-18;gy+=66)
          svg+='<line x1="'+(p.x+12)+'" y1="'+gy+'" x2="'+(p.x+p.px-12)+'" y2="'+gy+'" stroke="#C9B27E" stroke-width="2" opacity=".5"/>';
        const big=p.px>420&&p.py>150;
        svg+='<text x="'+(p.x+p.px/2)+'" y="'+(p.y+p.py/2-6)+'" font-size="'+(big?42:30)+'" font-weight="600" fill="#4A3B1E" text-anchor="middle" font-family="Inter">'+p.code+' · '+p.name+'</text>'+
             '<text x="'+(p.x+p.px/2)+'" y="'+(p.y+p.py/2+40)+'" font-size="34" fill="#6B5A34" text-anchor="middle" font-family="JetBrains Mono">'+p.px+' × '+p.py+'</text>';
      });
      svg+='</svg>';
      el.insertAdjacentHTML('beforeend','<div class="sheetcard"><div class="sh">'+
        '<span style="width:10px;height:10px;border-radius:3px;background:'+g.m.color+'"></span>'+
        '<b>Sheet '+(i+1)+' of '+g.sheets.length+'</b>'+
        '<span class="meta">'+g.m.id+' — '+g.m.name+' · '+g.L+'×'+g.W+'mm · '+s.pieces.length+' pcs · blade '+settings().kerf+'mm · '+s.cuts+' cuts</span>'+
        '<span class="yield">yield '+(s.yield*100).toFixed(1)+'%</span></div>'+svg+'</div>');
    });
  });
}
/* --- sheet summary --- */
function rSheets(){
  let tS=0,tU=0,tA=0,tB=0,html='<div class="rtcard"><div class="tscroll"><table class="rt" style="min-width:760px"><thead><tr>'+
    '<th>Material</th><th>Sheets</th><th>Pieces</th><th>Used</th><th>Sheet Area</th><th>Blade Loss</th><th>Total Waste</th><th>Yield</th></tr></thead><tbody>';
  OPT.forEach(g=>{
    const sA=g.sheets.length*g.L*g.W;
    tS+=g.sheets.length;tU+=g.used;tA+=sA;tB+=g.blade;
    html+='<tr><td><span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:'+g.m.color+';margin-right:8px;vertical-align:middle"></span><b>'+g.m.id+'</b> — '+g.m.name+'</td>'+
      '<td class="m">'+g.sheets.length+'</td><td class="m">'+g.pcs+'</td>'+
      '<td class="m">'+sqft(g.used).toFixed(1)+' sqft</td><td class="m">'+sqft(sA).toFixed(1)+' sqft</td>'+
      '<td class="m">'+sqft(g.blade).toFixed(2)+' sqft</td>'+
      '<td class="m" style="color:var(--red)">'+sqft(sA-g.used).toFixed(1)+' sqft</td>'+
      '<td class="m" style="color:var(--green-dk);font-weight:700">'+(g.used/sA*100).toFixed(1)+'%</td></tr>';
  });
  html+='<tr class="tot"><td>Total</td><td class="m">'+tS+'</td><td class="m">'+OPT.reduce((a,g)=>a+g.pcs,0)+'</td>'+
    '<td class="m">'+sqft(tU).toFixed(1)+' sqft</td><td class="m">'+sqft(tA).toFixed(1)+' sqft</td>'+
    '<td class="m">'+sqft(tB).toFixed(2)+' sqft</td><td class="m">'+sqft(tA-tU).toFixed(1)+' sqft</td>'+
    '<td class="m">'+(tU/tA*100).toFixed(1)+'%</td></tr></tbody></table></div></div>'+
    '<p style="font-size:12px;color:var(--ink-soft);margin-top:12px"><b>Blade loss</b> = cuts × the kerf set on the entry screen — board turned to sawdust between panels, already inside every layout. <b>Total waste</b> = sheet area − panel area (blade + trim + offcuts + scrap).</p>';
  document.getElementById('tab-sheets').innerHTML=html;
}
/* --- offcuts --- */
function rOffcuts(){
  let use=[],scrap=0;
  OPT.forEach(g=>g.sheets.forEach((s,i)=>s.offcuts.forEach(o=>{
    if(o.px>=OFF_USE[0]&&o.py>=OFF_USE[1])use.push(Object.assign({},o,{m:g.m,sheet:i+1}));
    else scrap+=o.px*o.py;
  })));
  let html='<div class="kpis">'+
    '<div class="kpi hl"><div class="k">Usable Offcuts</div><div class="v">'+use.length+'</div></div>'+
    '<div class="kpi hl"><div class="k">Usable Area</div><div class="v">'+sqft(use.reduce((a,o)=>a+o.px*o.py,0)).toFixed(1)+' <em>sqft</em></div></div>'+
    '<div class="kpi"><div class="k">Scrap Area</div><div class="v">'+sqft(scrap).toFixed(1)+' <em>sqft</em></div></div></div>'+
    '<div class="rsec">Usable offcuts (≥ '+OFF_USE[0]+'×'+OFF_USE[1]+'mm) — tag & return to stock</div>'+
    '<div class="rtcard"><table class="rt"><thead><tr><th>Offcut ID</th><th>Material</th><th>Size</th><th>Area</th><th>From</th></tr></thead><tbody>';
  use.forEach((o,i)=>{html+='<tr><td class="m">OC-'+String(i+1).padStart(3,'0')+'</td>'+
    '<td><span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:'+o.m.color+';margin-right:8px;vertical-align:middle"></span>'+o.m.id+' — '+o.m.name+'</td>'+
    '<td class="m">'+r1(o.px)+' × '+r1(o.py)+' mm</td><td class="m">'+sqft(o.px*o.py).toFixed(2)+' sqft</td><td class="m">Sheet '+o.sheet+'</td></tr>'});
  if(!use.length)html+='<tr><td colspan="5" style="color:var(--ink-soft)">No usable offcuts above threshold.</td></tr>';
  document.getElementById('tab-offcuts').innerHTML=html+'</tbody></table></div>';
}
/* --- procurement --- */
function rProc(){
  let bT=0,html='<div class="rsec">Boards to procure</div><div class="rtcard"><table class="rt"><thead><tr><th>Material</th><th>Sheet Size</th><th>Sheets</th><th>₹/Sheet</th><th>Cost</th></tr></thead><tbody>';
  OPT.forEach(g=>{
    const per=sqft(g.m.sheet[0]*g.m.sheet[1])*g.m.rate, c=per*g.sheets.length; bT+=c;
    html+='<tr><td><span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:'+g.m.color+';margin-right:8px;vertical-align:middle"></span><b>'+g.m.id+'</b> — '+g.m.name+'</td>'+
      '<td class="m">'+g.m.sheet[0]+' × '+g.m.sheet[1]+'</td><td class="m">'+g.sheets.length+'</td><td class="m">'+inr(per)+'</td><td class="m"><b>'+inr(c)+'</b></td></tr>';
  });
  html+='<tr class="tot"><td colspan="4">Boards total</td><td class="m">'+inr(bT)+'</td></tr></tbody></table></div>'+
    '<div class="rsec">Edge tape to procure (10% wastage incl.)</div><div class="rtcard"><table class="rt"><thead><tr><th>Tape</th><th>Thickness</th><th>Length</th><th>Rolls</th><th>₹/m</th><th>Cost</th></tr></thead><tbody>';
  let tT=0; const tl=tapeLines();
  tl.forEach(l=>{tT+=l.cost;
    html+='<tr><td><span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:'+l.t.color+';border:1px solid var(--line);margin-right:8px;vertical-align:middle"></span>'+l.t.id+' — '+l.t.name+'</td>'+
      '<td class="m">'+l.thk+'mm</td><td class="m">'+l.gross.toFixed(1)+' m</td><td class="m">'+l.rolls+' × '+l.t.rollLbl+'</td><td class="m">₹'+l.rate+'</td><td class="m"><b>'+inr(l.cost)+'</b></td></tr>'});
  if(!tl.length)html+='<tr><td colspan="6" style="color:var(--ink-soft)">No edged sides.</td></tr>';
  html+='<tr class="tot"><td colspan="5">Tape total</td><td class="m">'+inr(tT)+'</td></tr></tbody></table></div>';
  document.getElementById('tab-proc').innerHTML=html;
}
/* --- master --- */
function rMaster(){
  let html='<div class="rsec">Board materials</div><div class="rtcard"><table class="rt"><thead><tr><th>Code</th><th>Material</th><th>Thick</th><th>Sheet Size</th><th>Rate ₹/sqft</th></tr></thead><tbody>';
  MATS.forEach(m=>{html+='<tr><td class="m"><b>'+m.id+'</b></td>'+
    '<td><span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:'+m.color+';margin-right:8px;vertical-align:middle"></span>'+m.name+'</td>'+
    '<td class="m">'+m.thick+'mm</td><td class="m">'+m.sheet[0]+' × '+m.sheet[1]+'</td><td class="m">₹'+m.rate+'</td></tr>'});
  html+='</tbody></table></div><div class="rsec">Edge tapes</div><div class="rtcard"><table class="rt"><thead><tr><th>Code</th><th>Tape</th><th>0.5mm</th><th>0.8mm</th><th>1.3mm</th><th>2mm</th><th>Roll</th></tr></thead><tbody>';
  TAPES.forEach(t=>{html+='<tr><td class="m"><b>'+t.id+'</b></td>'+
    '<td><span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:'+t.color+';border:1px solid var(--line);margin-right:8px;vertical-align:middle"></span>'+t.name+'</td>'+
    '<td class="m">₹'+t.r['0.5']+'</td><td class="m">₹'+t.r['0.8']+'</td><td class="m">₹'+t.r['1.3']+'</td><td class="m">₹'+t.r['2']+'</td><td class="m">'+t.rollLbl+'</td></tr>'});
  html+='</tbody></table></div><p style="font-size:12px;color:var(--ink-soft);margin-top:12px">Materials and tapes are created on the entry screen and stay scoped to this cutlist.</p>';
  document.getElementById('tab-master').innerHTML=html;
}
/* --- costing (boards + tape calculation + factory labour) --- */
let LABOUR=Object.assign({cutSheet:150,bandM:8,cncBox:250,asmBox:450},INIT.labour||{});
function setLab(k,v){LABOUR[k]=n(v);rCost()}
function rCost(){
  let boards=0,tS=0;
  OPT.forEach(g=>{boards+=sqft(g.m.sheet[0]*g.m.sheet[1])*g.m.rate*g.sheets.length;tS+=g.sheets.length});
  const tl=tapeLines(), tapes=tl.reduce((a,l)=>a+l.cost,0), bandM=tl.reduce((a,l)=>a+l.gross,0);
  const boxN=BOXES.filter(b=>rows.some(r=>r.box===b.id)).length;
  const cutL=tS*LABOUR.cutSheet, bandL=bandM*LABOUR.bandM, cncL=boxN*LABOUR.cncBox, asmL=boxN*LABOUR.asmBox;
  const lab=cutL+bandL+cncL+asmL, total=boards+tapes+lab;
  const ri=(k,v)=>'<input class="rinp" value="'+v+'" onchange="setLab(\''+k+'\',this.value)">';
  document.getElementById('tab-cost').innerHTML=
    '<div class="kpis">'+
    '<div class="kpi"><div class="k">Boards</div><div class="v">'+inr(boards)+'</div></div>'+
    '<div class="kpi"><div class="k">Edge Tape</div><div class="v">'+inr(tapes)+'</div></div>'+
    '<div class="kpi"><div class="k">Factory Labour</div><div class="v">'+inr(lab)+'</div></div>'+
    '<div class="kpi hl"><div class="k">Production Cost</div><div class="v" style="color:var(--green-dk)">'+inr(total)+'</div></div></div>'+
    '<div class="rsec">Factory labour — rates editable, totals update live</div>'+
    '<div class="rtcard"><table class="rt"><thead><tr><th>Operation</th><th>Rate</th><th>Basis</th><th>Cost</th></tr></thead><tbody>'+
    '<tr><td><b>Cutting & machining</b></td><td>'+ri('cutSheet',LABOUR.cutSheet)+' ₹/sheet</td><td class="m">'+tS+' sheets</td><td class="m"><b>'+inr(cutL)+'</b></td></tr>'+
    '<tr><td><b>Edge banding labour</b></td><td>'+ri('bandM',LABOUR.bandM)+' ₹/m</td><td class="m">'+bandM.toFixed(1)+' m applied</td><td class="m"><b>'+inr(bandL)+'</b></td></tr>'+
    '<tr><td><b>CNC boring & minifix</b></td><td>'+ri('cncBox',LABOUR.cncBox)+' ₹/box</td><td class="m">'+boxN+' boxes</td><td class="m"><b>'+inr(cncL)+'</b></td></tr>'+
    '<tr><td><b>Assembly</b></td><td>'+ri('asmBox',LABOUR.asmBox)+' ₹/box</td><td class="m">'+boxN+' boxes</td><td class="m"><b>'+inr(asmL)+'</b></td></tr>'+
    '<tr class="tot"><td colspan="3">Labour total</td><td class="m">'+inr(lab)+'</td></tr></tbody></table></div>'+
    '<div class="rsec">Summary</div>'+
    '<div class="rtcard"><table class="rt"><tbody>'+
    '<tr><td><b>Board material</b></td><td class="m">'+tS+' sheets, per-material rates</td><td class="m" style="text-align:right">'+inr(boards)+'</td></tr>'+
    '<tr><td><b>Edge banding tape</b></td><td class="m">'+bandM.toFixed(1)+' m incl. 10% wastage, per thickness</td><td class="m" style="text-align:right">'+inr(tapes)+'</td></tr>'+
    '<tr><td><b>Factory labour</b></td><td class="m">cutting + banding + CNC + assembly</td><td class="m" style="text-align:right">'+inr(lab)+'</td></tr>'+
    '<tr class="tot"><td colspan="2">Estimated production cost</td><td class="m" style="text-align:right;font-size:14px">'+inr(total)+'</td></tr>'+
    '</tbody></table></div>'+
    '<p style="font-size:12px;color:var(--ink-soft);margin-top:12px">Sheet counts come from the optimised layouts (real nesting), tape from per-edge inputs with wastage, labour from this cutlist’s sheets, band meters and box count.</p>';
}
/* --- pressing list --- */
function faces(m){
  const p=m.name.split(' / ').map(x=>x.trim());
  if(p.length===3)return {top:p[0],core:p[1],bot:p[2],press:true};
  return {top:null,core:m.name,bot:null,press:false};
}
function rPress(){
  const el=document.getElementById('tab-press');
  const title=(hTitle.value||'Cutlist').slice(0,28);
  const today=new Date().toLocaleDateString('en-GB',{day:'2-digit',month:'2-digit',year:'2-digit'});
  let jobs=[],plainOnly=[];
  OPT.forEach(g=>{
    const f=faces(g.m);
    if(f.press&&g.sheets.length)jobs.push({g,f});
    else if(g.sheets.length)plainOnly.push({g,f});
  });
  const totSheets=jobs.reduce((a,j)=>a+j.g.sheets.length,0);
  const pressArea=jobs.reduce((a,j)=>a+2*j.g.sheets.length*sqft(j.g.m.sheet[0]*j.g.m.sheet[1]),0);
  let html='<div class="kpis">'+
    '<div class="kpi hl"><div class="k">Press Jobs</div><div class="v">'+jobs.length+'</div></div>'+
    '<div class="kpi hl"><div class="k">Sheets to Press</div><div class="v">'+totSheets+'</div></div>'+
    '<div class="kpi"><div class="k">Press Area — both faces</div><div class="v">'+pressArea.toFixed(1)+' <em>sqft</em></div></div>'+
    '<div class="kpi" style="display:flex;align-items:center"><button class="btn pri" style="width:100%" onclick="printTab(\'press\')">🖨 Print Pressing Labels</button></div></div>'+
    '<p class="noprint" style="font-size:12px;color:var(--ink-soft);margin-bottom:12px">Pressing comes before the saw: each material name reads <b>top face / core board / bottom face</b>, and the sheet counts below come from the optimised layouts. One QR label per sheet — the press operator scans it to open the job, sticks it on the pressed board, and the same sheet number appears on the cutting layout and every panel label cut from it.</p>'+
    '<div class="rsec">Boards to press</div>'+
    '<div class="rtcard"><div class="tscroll"><table class="rt" style="min-width:760px"><thead><tr>'+
    '<th>Material</th><th>Core Board</th><th>Face — Top</th><th>Face — Bottom</th><th>Sheet Size</th><th>Sheets</th><th>Press Area</th></tr></thead><tbody>';
  jobs.forEach(j=>{
    html+='<tr><td><span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:'+j.g.m.color+';margin-right:8px;vertical-align:middle"></span><b>'+j.g.m.id+'</b></td>'+
      '<td><b>'+j.f.core+'</b></td><td>'+j.f.top+'</td><td>'+j.f.bot+'</td>'+
      '<td class="m">'+j.g.m.sheet[0]+' × '+j.g.m.sheet[1]+'</td><td class="m"><b>'+j.g.sheets.length+'</b></td>'+
      '<td class="m">'+(2*j.g.sheets.length*sqft(j.g.m.sheet[0]*j.g.m.sheet[1])).toFixed(1)+' sqft</td></tr>';
  });
  if(!jobs.length)html+='<tr><td colspan="7" style="color:var(--ink-soft)">No pressed materials in this list (material names with top face / core / bottom face appear here).</td></tr>';
  html+='</tbody></table></div></div>';
  if(plainOnly.length)
    html+='<p style="font-size:11.5px;color:var(--ink-faint);margin-top:8px">Goes straight to the saw (no pressing): '+
      plainOnly.map(j=>j.g.m.id+' — '+j.g.m.name+' ('+j.g.sheets.length+' sheets)').join(' · ')+'</p>';
  html+='<div class="rsec">Pressing labels — one per sheet, scan to job</div><div class="lgrid">';
  jobs.forEach(j=>{
    for(let i=1;i<=j.g.sheets.length;i++){
      const pid='PR-'+j.g.m.id+'-'+String(i).padStart(2,'0');
      const payload=['PRESS',title,j.g.m.id,'S'+i,j.g.m.sheet[0]+'x'+j.g.m.sheet[1]].join('|');
      html+='<div class="prlab">'+
        '<div class="qrbox" data-qr="'+payload.replace(/"/g,'')+'" data-size="84"></div>'+
        '<div style="min-width:0">'+
        '<div class="pid">'+pid+' <span style="font-family:var(--mono);font-size:9.5px;color:var(--green-dk)">SHEET '+i+'/'+j.g.sheets.length+'</span></div>'+
        '<div class="pl-core">'+j.f.core+'</div>'+
        '<div class="fline"><span class="ft">TOP</span><span class="fv">'+j.f.top+'</span></div>'+
        '<div class="fline"><span class="ft">BOTTOM</span><span class="fv">'+j.f.bot+'</span></div>'+
        '<div class="pmeta">'+j.g.m.sheet[0]+' × '+j.g.m.sheet[1]+' mm · '+title+' · '+today+'</div>'+
        '</div></div>';
    }
  });
  html+='</div>';
  el.innerHTML=html;
  drawQRs('tab-press');
}

/* --- labels --- */
function edgeNote(edges,front){
  const p=[];
  [['T','T'],['B','B'],['L','L'],['R','R']].forEach(([e,l])=>{
    const ed=edges[e];if(!ed)return;
    p.push((front===e?'★':'')+l+':'+ed.k+' '+ed.t);
  });
  return p.length?p.join(' · '):'no edge band';
}
function rLabels(){
  let count=0,html='',pieceNo={};
  OPT.forEach(g=>{
    const tot={}; g.sheets.forEach(s=>s.pieces.forEach(p=>tot[p.code]=(tot[p.code]||0)+1));
    g.sheets.forEach((s,si)=>s.pieces.forEach(p=>{
      pieceNo[p.code]=(pieceNo[p.code]||0)+1;count++;
      const bc=e=>{const ed=p.edges[e];return ed?tape(ed.k).color:'var(--line)'};
      const bw=e=>{const ed=p.edges[e];if(!ed)return '3px';const t=parseFloat(ed.t);return (t>=2?7:t>=1.3?6:t>=0.8?5:3)+'px'};
      const qpay=['CUT',(hTitle.value||'CL').slice(0,20),p.code,pieceNo[p.code]+'/'+tot[p.code],p.h+'x'+p.w,g.m.id+'-S'+(si+1)].join('|');
      html+='<div class="plab" style="border-top:'+bw('T')+' solid '+bc('T')+';border-bottom:'+bw('B')+' solid '+bc('B')+';border-left:'+bw('L')+' solid '+bc('L')+';border-right:'+bw('R')+' solid '+bc('R')+'">'+
        '<div class="plq"><div class="qrbox" data-qr="'+qpay.replace(/"/g,'')+'" data-size="58"></div><br><span class="qc">'+p.code+'</span></div>'+
        '<div class="r1"><span class="code">'+p.code+'</span><span class="seq">'+pieceNo[p.code]+'/'+tot[p.code]+'</span>'+
        '<span class="bxx">'+p.box+'</span><span class="sht">'+g.m.id+' · SHEET '+(si+1)+'</span></div>'+
        '<div class="nm">'+p.name+(p.grain?' <span class="grb">▤ GRAIN</span>':'')+'</div>'+
        '<div class="cs">'+p.h+' × '+p.w+'<span>cut mm · '+p.thk+'mm board</span></div>'+
        '<div class="ft"><span>Final '+p.fh+'×'+p.fw+'</span><span>'+g.m.name.split(' / ')[1]+'</span></div>'+
        '<div class="eb">'+edgeNote(p.edges,p.front)+'</div></div>';
    }));
  });
  document.getElementById('tab-labels').innerHTML=
    '<div class="kpis noprint"><div class="kpi"><div class="k">Labels</div><div class="v">'+count+'</div></div>'+
    '<div class="kpi"><div class="k">Cutlist</div><div class="v" style="font-size:14px;font-family:var(--sans);font-weight:700">'+(hTitle.value||'—')+'</div></div>'+
    '<div class="kpi" style="display:flex;align-items:center"><button class="btn pri" style="width:100%" onclick="printTab(\'labels\')">🖨 Print Labels</button></div></div>'+
    '<p class="noprint" style="font-size:12px;color:var(--ink-soft);margin-bottom:12px">One label per piece, in sheet order — stick as pieces come off the saw. Each border is drawn in its edge’s tape colour and thickness; ★ marks the front edge.</p>'+
    '<div class="lgrid">'+html+'</div>';
  drawQRs('tab-labels');
}

/* ================= Boxkart: load from and save to the database ================= */
(function(){
  const h=INIT.head||{};
  hTitle.value=h.title||''; hClient.value=h.client||''; hDate.value=h.date||''; hBy.value=h.by||'';
  hWO.value=h.wo||''; hRoom.value=h.room||''; hInch.value=h.incharge||''; hNo.value=h.no||'New — not saved yet';
  const st=INIT.settings||{};
  if(st.kerf!==undefined)sKerf.value=st.kerf;
  if(st.trim!==undefined)sTrim.value=st.trim;
  if(st.grain!==undefined)document.getElementById('sGrain').classList.toggle('on',!!st.grain);
  if(st.gmode)sGMode.value=st.gmode;
  if(st.gmm!==undefined)sGmm.value=st.gmm;
})();
let DIRTY=false, SAVING=false;
function markDirty(){ if(DIRTY)return; DIRTY=true; const el=document.getElementById('b360State'); if(el){el.textContent='Changes not saved';el.classList.add('dirty')} }
['input','change'].forEach(ev=>document.addEventListener(ev,e=>{ if(!e.target.closest('.b360bar')) markDirty(); },true));
document.addEventListener('click',e=>{ const b=e.target.closest('button,.chip,.switch,[onclick]'); if(b&&!b.closest('.b360bar')&&!/saveDraft|runOpt|showTab|printTab|setGroup|togRow|showCalc|togForm/.test(b.getAttribute('onclick')||'')) markDirty(); },true);
window.addEventListener('beforeunload',e=>{ if(DIRTY){e.preventDefault();e.returnValue='';} });
function saveDraft(){
  if(SAVING)return;
  const title=hTitle.value.trim();
  if(!title){hTitle.focus();toast('Enter the cutlist title first');return}
  const S=settings();
  const payload={
    id:INIT.id||0,
    head:{title:title,client:hClient.value.trim(),date:hDate.value,by:hBy.value.trim(),wo:hWO.value.trim(),room:hRoom.value.trim(),incharge:hInch.value.trim()},
    settings:{kerf:S.kerf,trim:S.trim,grain:S.grain?1:0,gmode:S.gmode,gmm:S.gmm},
    labour:LABOUR, mats:MATS, tapes:TAPES, boxes:BOXES,
    panels:rows.map(r=>({box:r.box,code:r.code,name:r.name,h:r.h,w:r.w,qty:r.qty,mat:r.mat,thk:r.thk,grain:r.grain?1:0,edges:r.edges,front:r.front||'',gaddi:r.gaddi||'',groove:r.groove||'',rem:r.rem||'',special:r.special?1:0}))
  };
  SAVING=true; toast('Saving…');
  fetch('cutlist_action.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':INIT.csrf},body:JSON.stringify(payload)})
    .then(r=>r.json().catch(()=>({ok:false,error:'The server did not answer properly (status '+r.status+').'})))
    .then(d=>{
      SAVING=false;
      if(!d.ok){toast(d.error||'Not saved');return}
      const wasNew=!INIT.id; INIT.id=d.id; hNo.value=d.no; DIRTY=false;
      const el=document.getElementById('b360State'); if(el){el.textContent='Saved '+d.at;el.classList.remove('dirty')}
      toast(d.no+' saved · '+d.panels+' panel'+(d.panels===1?'':'s'));
      if(wasNew&&window.history&&history.replaceState)history.replaceState(null,'','cutlist_edit.php?id='+d.id);
    })
    .catch(()=>{SAVING=false;toast('Not saved: check the connection and try again')});
}

/* ================= init ================= */
refreshMatSelects();
refreshCombos();
refreshBoxSelect();
if(MATS.length)qThk.value=mat(qMat.value).thick;
render();
