/* Cassiopeia Pro design profiles. GPL-2.0-or-later. */
(() => {
  'use strict';
  const init = root => {
    if (root.dataset.cpReady) return;
    root.dataset.cpReady = '1';
    const cfg = JSON.parse(root.dataset.cpConfig), msg = cfg.messages, specs = cfg.fields;
    const hidden = root.querySelector('[data-cp-storage]'), ui = root.querySelector('[data-cp-ui]'), form = root.closest('form');
    const bytes = s => new TextEncoder().encode(s).length;
    const own = (o,k) => Object.prototype.hasOwnProperty.call(o,k);
    const fail = code => { throw new Error(msg[code] || msg.INVALID); };
    const obj = v => v !== null && typeof v === 'object' && !Array.isArray(v);
    let profiles = [], last = null, selected = null;
    const nameKey = s => s.toLowerCase();
    const cleanName = v => { if(typeof v !== 'string') fail('INVALID'); const n=v.trim(); if (!n || Array.from(n).length>80 || /[<>\p{Cc}]/u.test(n)) fail('SELECT_NAME'); return n; };
    const cleanValue = (v,s) => {
      if (typeof v !== 'string') fail('INVALID');
      if (v === '') { if(s.kind==='core') fail('INVALID'); return ''; }
      if (s.kind==='color') { if(!/^#[\da-f]{6}$/i.test(v)) fail('INVALID'); return v; }
      if (s.kind==='number') { const x=Number(v), st=(x-s.min)/s.step; if(v.length>24 || !/^-?(?:\d+(?:\.\d+)?|\.\d+)$/.test(v) || !Number.isFinite(x) || x<s.min || x>s.max || Math.abs(st-Math.round(st))>1e-6) fail('INVALID'); return v; }
      if (!s.options.includes(v)) fail('INVALID'); return v;
    };
    const cleanProfile = p => {
      if (!obj(p)||!obj(p.params)) fail('INVALID');
      const params=Object.create(null);
      for(const [k,v] of Object.entries(p.params)) { if(!own(specs,k)) fail('INVALID'); const n=cleanValue(v,specs[k]); if(n!=='') params[k]=n; }
      return {name:cleanName(p.name),params};
    };
    const envelope = ps => ({schema:1,template:'cassiopeia_pro',profiles:ps});
    const validate = ps => { if(!Array.isArray(ps)||ps.length>cfg.maxProfiles) fail('LIMIT'); const clean=ps.map(cleanProfile), names=new Set(); for(const p of clean){const k=nameKey(p.name); if(names.has(k)) fail('DUP_NAME'); names.add(k);} if(bytes(JSON.stringify(envelope(clean)))>cfg.maxBytes) fail('LIMIT'); return clean; };
    const parse = raw => { const data=JSON.parse(raw); if(!obj(data)||data.schema!==1||data.template!=='cassiopeia_pro'||!Array.isArray(data.profiles)) fail('INVALID'); return validate(data.profiles); };
    const make = (tag, cls, txt) => {const e=document.createElement(tag); if(cls)e.className=cls; if(txt!==undefined)e.textContent=txt; return e;};
    const buttons = [];
    const button = (parent,key,fn,kind='btn-outline-secondary') => { const b=make('button','btn '+kind,msg[key]); b.type='button'; b.addEventListener('click',()=>guard(fn)); parent.append(b); buttons.push(b); return b; };
    const status=make('div','cp-profile-status small');status.setAttribute('role','status');status.setAttribute('aria-live','polite');
    const say=(text,bad=false)=>{status.textContent=text;status.className='cp-profile-status small '+(bad?'text-danger':'text-success');};
    const guard=fn=>{try {const result=fn(); if(result && typeof result.catch==='function') result.catch(e=>say(e instanceof SyntaxError?msg.INVALID:e.message||msg.INVALID,true));}catch(e){say(e instanceof SyntaxError?msg.INVALID:e.message||msg.INVALID,true);}};
    try { profiles=parse(hidden.value); } catch(e) { ui.append(make('p','alert alert-danger',msg.BROKEN)); return; }
    ui.append(make('h3','h5',msg.TITLE),make('p','text-muted',msg.INTRO));
    const layout=make('div','cp-profile-grid');ui.append(layout);
    const presetPanel=make('section','cp-profile-panel');layout.append(presetPanel);presetPanel.append(make('h4','h6',msg.PRESETS));
    const presetSearch=make('input','form-control');presetSearch.type='search';presetSearch.placeholder=msg.SEARCH;presetSearch.setAttribute('aria-label',msg.SEARCH);
    const presetList=make('div','cp-profile-presets');const noMatches=make('p','small text-muted',msg.NO_MATCHES);noMatches.hidden=true;
    presetPanel.append(presetSearch,presetList,noMatches);
    const ownPanel=make('section','cp-profile-panel');layout.append(ownPanel);ownPanel.append(make('h4','h6',msg.OWN));
    const select=make('select','form-select');select.setAttribute('aria-label',msg.OWN);ownPanel.append(select);
    const name=make('input','form-control');name.type='text';name.maxLength=80;name.placeholder=msg.NAME;name.setAttribute('aria-label',msg.NAME);ownPanel.append(name);
    const actions=make('div','cp-profile-actions');ownPanel.append(actions);
    const storage=make('p','small text-muted');ownPanel.append(storage);
    const transfer=make('section','cp-profile-panel mt-3');ui.append(transfer);transfer.append(make('p','small text-muted',msg.IMPORT_HINT));
    const io=make('div','cp-profile-actions');transfer.append(io);const file=make('input','form-control');file.type='file';file.accept='.json,application/json';file.setAttribute('aria-label',msg.IMPORT);const fileId=hidden.id+'-import';file.id=fileId;const fileLabel=make('label','form-label mt-3',msg.IMPORT);fileLabel.htmlFor=fileId;transfer.append(fileLabel,file);
    ui.append(status);
    const getSelected=()=>{if(selected===null||!profiles[selected]) fail('CHOOSE'); return profiles[selected];};
    const refresh=()=>{select.replaceChildren();const blank=make('option','',profiles.length?msg.NONE:msg.NO_PROFILES);blank.value='';select.append(blank);profiles.forEach((p,i)=>{const o=make('option','',p.name);o.value=String(i);select.append(o);}); if(selected===null||!profiles[selected]) selected=null;select.value=selected===null?'':String(selected);storage.textContent=msg.STORAGE.replace('{count}',String(profiles.length)).replace('{max}',String(cfg.maxProfiles)).replace('{bytes}',String(bytes(hidden.value))).replace('{limit}',String(cfg.maxBytes));};
    const commit=(next,index)=>{const approved=validate(next);const encoded=JSON.stringify(envelope(approved));profiles=approved;hidden.value=encoded;hidden.dispatchEvent(new Event('change',{bubbles:true}));selected=index;refresh();say(msg.SAVED);};
    const controls=k=>{const el=form?.elements.namedItem('jform[params]['+k+']');if(!el) fail('MISSING');const arr=el instanceof Element?[el]:Array.from(el);if(!arr.length)fail('MISSING');return arr;};
    const read=k=>{const s=specs[k],es=controls(k);let v=es[0].type==='radio'?(es.find(e=>e.checked)?.value??''):es[0].value; if(s.kind==='color'&&['none','transparent'].includes(v.toLowerCase()))v='';return cleanValue(v,s);};
    const capture=()=>{const p=Object.create(null);for(const k of Object.keys(specs)){const v=read(k);if(v!=='')p[k]=v;}return p;};
    const setValue=(k,v,es)=>{const s=specs[k];if(es[0].type==='radio'){const target=es.find(e=>e.value===v);if(!target)fail('MISSING');target.checked=true;target.dispatchEvent(new Event('change',{bubbles:true}));return;}
      const el=es[0];el.value=v;
      if(s.kind==='color'&&window.jQuery&&typeof window.jQuery.fn.minicolors==='function'){const jq=window.jQuery(el);if(jq.data('minicolors-initialized')){try{jq.minicolors('value',v);}catch{el.value=v;}}}
      el.value=v;el.dispatchEvent(new Event('input',{bubbles:true}));el.dispatchEvent(new Event('change',{bubbles:true}));};
    const assign=p=>{const assignments=[];for(const [k,s] of Object.entries(specs)){if(s.kind==='core'&&!own(p,k))continue;const v=own(p,k)?cleanValue(p[k],s):'';const es=controls(k);if(es[0].type==='radio'&&!es.some(e=>e.value===v))fail('MISSING');if(es[0].tagName==='SELECT'&&!Array.from(es[0].options).some(o=>o.value===v))fail('MISSING');assignments.push([k,v,es]);} assignments.forEach(a=>setValue(...a));};
    const apply=p=>{if(!window.confirm(msg.CONFIRM_APPLY))return;const before=capture();assign(p.params);last=before;say(msg.APPLIED);undo.disabled=false;};
    const unique=(wanted,except=-1)=>{const n=cleanName(wanted);if(profiles.some((p,i)=>i!==except&&nameKey(p.name)===nameKey(n)))fail('DUP_NAME');return n;};
    const uniqueImported=(wanted,list)=>{let n=cleanName(wanted),i=2;while(list.some(p=>nameKey(p.name)===nameKey(n))){const suffix=' ('+i+++')';n=Array.from(wanted).slice(0,80-suffix.length).join('')+suffix;}return n;};
    const download=(ps,filename)=>{const data=JSON.stringify(envelope(ps),null,2);const u=URL.createObjectURL(new Blob([data],{type:'application/json'}));const a=make('a');a.href=u;a.download=filename;document.body.append(a);a.click();a.remove();window.setTimeout(()=>URL.revokeObjectURL(u),1000);say(msg.EXPORT_OK);};
    const filename=n=>'cassiopeia-pro-'+(n.toLowerCase().replace(/[^a-z0-9_-]+/g,'-').replace(/^-+|-+$/g,'')||'design')+'.json';
    const presetButtons=[];for(const preset of cfg.presets){const b=make('button','btn btn-outline-secondary cp-profile-preset');b.type='button';const sw=make('span','cp-profile-swatches');sw.setAttribute('aria-hidden','true');for(const color of preset.swatches){const c=make('span');c.style.backgroundColor=color;sw.append(c);}b.append(sw,make('span','',preset.name));b.addEventListener('click',()=>guard(()=>apply(preset)));presetList.append(b);presetButtons.push([preset.name.toLocaleLowerCase(),b]);}
    presetSearch.addEventListener('input',()=>{const q=presetSearch.value.trim().toLocaleLowerCase();let shown=0;for(const [title,b] of presetButtons){b.hidden=!title.includes(q);if(!b.hidden)shown++;}noMatches.hidden=shown!==0;});
    select.addEventListener('change',()=>{selected=select.value===''?null:Number(select.value);name.value=selected===null?'':profiles[selected].name;});
    button(actions,'CREATE',()=>{const n=unique(name.value);commit([...profiles,{name:n,params:capture()}],profiles.length);},'btn-primary');
    button(actions,'APPLY',()=>apply(getSelected()));
    button(actions,'UPDATE',()=>{const p=getSelected();if(!window.confirm(msg.CONFIRM_UPDATE))return;const next=profiles.slice();next[selected]={name:p.name,params:capture()};commit(next,selected);});
    button(actions,'RENAME',()=>{const p=getSelected(),n=unique(name.value,selected);if(!window.confirm(msg.CONFIRM_RENAME))return;const next=profiles.slice();next[selected]={name:n,params:p.params};commit(next,selected);});
    button(actions,'DUPLICATE',()=>{const p=getSelected();const n=uniqueImported(p.name,profiles);commit([...profiles,{name:n,params:p.params}],profiles.length);name.value=n;});
    button(actions,'DELETE',()=>{getSelected();if(!window.confirm(msg.CONFIRM_DELETE))return;commit(profiles.filter((_,i)=>i!==selected),null);name.value='';},'btn-outline-danger');
    const undo=button(io,'UNDO',()=>{if(!last)return;assign(last);last=null;undo.disabled=true;say(msg.UNDO_OK);});undo.disabled=true;
    button(io,'EXPORT_CURRENT',()=>{const n=cleanName(name.value||msg.DEFAULT_NAME);download([{name:n,params:capture()}],filename(n));});
    button(io,'EXPORT_SELECTED',()=>{const p=getSelected();download([p],filename(p.name));});
    button(io,'EXPORT_ALL',()=>download(profiles,'cassiopeia-pro-profile-library.json'));
    file.addEventListener('change',()=>guard(async()=>{const f=file.files?.[0];file.value='';if(!f)return;if(f.size>256000)fail('LIMIT');const imported=parse(await f.text());if(!imported.length)fail('INVALID');const next=profiles.slice();for(const p of imported)next.push({name:uniqueImported(p.name,next),params:p.params});commit(next,profiles.length);name.value=profiles[selected].name;say(msg.IMPORTED);}));
    refresh();
  };
  const boot=()=>document.querySelectorAll('.cp-profile-manager').forEach(init);
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot,{once:true});else boot();
})();
