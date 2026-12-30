/** Cassiopeia Pro design control center. GPL-2.0-or-later. */
(() => {
  'use strict';
  const node = (tag, cls, value) => {
    const n = document.createElement(tag); if (cls) n.className = cls;
    if (value !== undefined) n.textContent = value; return n;
  };
  const button = (label, run, cls='btn btn-outline-secondary btn-sm') => {
    const n=node('button',cls,label);n.type='button';n.addEventListener('click',run);return n;
  };
  const option=(parent,value,label)=>{const n=node('option','',label);n.value=value;parent.append(n);};
  function init(root) {
    if(root.dataset.ready)return;root.dataset.ready='1';
    const cfg=JSON.parse(root.dataset.cpCc), m=cfg.messages, form=root.closest('form');
    if(!form){root.textContent=m.MISSING;return;}
    const specs=cfg.groups.flatMap(g=>g.fields.map(f=>({...f,group:g.id,groupLabel:g.label})));
    const byKey=new Map(specs.map(f=>[f.key,f])), groupMap=new Map(cfg.groups.map(g=>[g.id,g]));
    const control=k=>form.elements.namedItem('jform[params]['+k+']');
    const read=k=>{const el=control(k);return el?String(el.value??''):'';};
    const normal=(f,v)=> f.kind==='color'?v.toLowerCase():f.kind==='number'&&v!==''&&Number.isFinite(Number(v))?String(Number(v)):v;
    const valid=(f,v)=>{
      if(v==='')return true;
      if(f.kind==='color')return /^#[0-9a-f]{6}$/i.test(v);
      if(f.kind==='number'){const n=Number(v),steps=(n-f.min)/f.step;return v.length<=24&&/^-?(?:\d+(?:\.\d+)?|\.\d+)$/.test(v)&&Number.isFinite(n)&&n>=f.min&&n<=f.max&&Math.abs(steps-Math.round(steps))<1e-6;}
      return f.options.includes(v);
    };
    const originalValues=new Map(specs.map(f=>[f.key,read(f.key)]));
    const baseline=new Map(specs.map(f=>[f.key,normal(f,originalValues.get(f.key))]));
    const isChanged=f=>normal(f,read(f.key))!==baseline.get(f.key);
    let favorites=new Set();
    try {const saved=JSON.parse(localStorage.getItem('cassiopeia-pro.control.favorites.v1')||'[]');if(Array.isArray(saved))favorites=new Set(saved.filter(k=>byKey.has(k)));}catch{}
    const storeFavorites=()=>{try{localStorage.setItem('cassiopeia-pro.control.favorites.v1',JSON.stringify([...favorites]));}catch{}};
    let section='settings',selectedGroup='',filter='all',page=0,device='desktop',activeEditors=new Map(),busy=false,refreshTimer;
    const title=node('h2','',m.TITLE), intro=node('p','cp-cc-muted',m.INTRO), tabs=node('div','cp-cc-tabs');
    const toolbar=node('div','cp-cc-toolbar'), main=node('section','cp-cc-main'), status=node('div','cp-cc-status');
    status.setAttribute('role','status');status.setAttribute('aria-live','polite');
    root.append(title,intro,tabs,toolbar,main,status);
    const tabsMap=new Map();
    for(const [id,label] of [['settings',m.SETTINGS],['preview',m.PREVIEW],['compare',m.COMPARE],['diagnostics',m.DIAGNOSTICS]]){
      const b=button(label,()=>{section=id;render();},'btn btn-outline-primary');tabsMap.set(id,b);tabs.append(b);
    }
    const search=node('input','form-control');search.type='search';search.placeholder=m.SEARCH;search.setAttribute('aria-label',m.SEARCH);
    const groupSelect=node('select','form-select');groupSelect.setAttribute('aria-label',m.GROUPS);option(groupSelect,'',m.ALL);for(const g of cfg.groups)option(groupSelect,g.id,g.label);
    const filters=node('select','form-select');filters.setAttribute('aria-label',m.FILTER);
    for(const [k,v] of [['all',m.ALL],['configured',m.CONFIGURED],['unsaved',m.UNSAVED],['favorites',m.FAVORITES]])option(filters,k,v);
    const count=node('span','cp-cc-count');
    const quick=node('div','cp-cc-quick');
    const quickButtons=new Map();
    const chooseFilter=k=>{section='settings';selectedGroup='';groupSelect.value='';search.value='';filters.value=k;filter=k;page=0;render();};
    for(const [k,label] of [['all',m.ALL],['configured',m.CONFIGURED],['unsaved',m.UNSAVED],['favorites',m.FAVORITES]]){
      const b=button('',()=>chooseFilter(k),'cp-cc-quick-button');const caption=node('span','',label),number=node('strong','');b.append(number,caption);quickButtons.set(k,{b,number});quick.append(b);
    }
    const restoreDraft=button(m.RESTORE_DRAFT,()=>{
      const changes=specs.filter(isChanged);if(!changes.length||!confirm(m.CONFIRM_RESTORE_DRAFT))return;
      if(changes.some(f=>!control(f.key)||!valid(f,originalValues.get(f.key)))){status.textContent=m.ERROR;return;}
      busy=true;try{for(const f of changes)write(f,originalValues.get(f.key));}finally{busy=false;}
      render();status.textContent=m.RESTORED_DRAFT;
    });
    const exportDraft=button(m.EXPORT_DRAFT,()=>{
      const params=Object.create(null);
      for(const f of specs){let v=read(f.key);if(f.kind==='color'&&['none','transparent'].includes(v.toLowerCase()))v='';if(!control(f.key)||!valid(f,v)||(f.kind==='number'&&v.length>24)){status.textContent=m.ERROR;return;}if(v!=='')params[f.key]=v;}
      // Use the existing profile interchange format. Core settings and site data are not included.
      const payload={schema:1,template:'cassiopeia_pro',profiles:[{name:m.DRAFT,params}]};
      if(new TextEncoder().encode(JSON.stringify(payload)).length>24000){status.textContent=m.EXPORT_LIMIT;return;}
      const url=URL.createObjectURL(new Blob([JSON.stringify(payload,null,2)],{type:'application/json'}));
      const link=node('a');link.href=url;link.download='cassiopeia-pro-design-draft.json';document.body.append(link);link.click();link.remove();setTimeout(()=>URL.revokeObjectURL(url),1000);status.textContent=m.EXPORT_DONE;
    });
    const actions=node('div','cp-cc-draft-actions');actions.append(exportDraft,restoreDraft);
    root.insertBefore(quick,toolbar);root.insertBefore(actions,toolbar);
    const resetGroup=button(m.RESET_GROUP,()=>{
      const g=groupMap.get(selectedGroup);if(!g||!confirm(m.CONFIRM_RESET))return;
      busy=true;try{for(const f of g.fields)if(control(f.key)&&read(f.key)!=='')write(byKey.get(f.key),'');}finally{busy=false;}
      render();status.textContent=m.SAVE_HINT;
    });
    const showGroups=button(m.SHOW_GROUPS,()=>{search.value='';selectedGroup='';groupSelect.value='';filters.value='all';filter='all';page=0;renderSettings();});
    toolbar.append(search,groupSelect,filters,showGroups,resetGroup,count);
    search.addEventListener('input',()=>{page=0;renderSettings();});
    search.addEventListener('keydown',e=>{if(e.key==='Escape'){e.preventDefault();search.value='';page=0;renderSettings();}});
    root.addEventListener('keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'){e.preventDefault();section='settings';render();search.focus();}});
    groupSelect.addEventListener('change',()=>{selectedGroup=groupSelect.value;page=0;renderSettings();});
    filters.addEventListener('change',()=>{filter=filters.value;page=0;renderSettings();});
    function write(f,value){
      const native=control(f.key);
      if(!native||!valid(f,value)){status.textContent=m.ERROR;return false;}
      if(f.kind==='color'&&window.jQuery&&typeof window.jQuery.fn.minicolors==='function'){
        const jq=window.jQuery(native);if(jq.data('minicolors-initialized')){try{jq.minicolors('value',value);}catch{}}
      }
      const wasBusy=busy;busy=true;try{native.value=value;native.dispatchEvent(new Event('input',{bubbles:true}));native.dispatchEvent(new Event('change',{bubbles:true}));}finally{busy=wasBusy;}
      status.textContent=m.SAVE_HINT;return true;
    }
    function syncCount(){
      const changed=specs.filter(isChanged).length;count.textContent=changed+' '+m.CHANGE_COUNT;
      const totals={all:specs.length,configured:specs.filter(f=>read(f.key)!=='').length,unsaved:changed,favorites:favorites.size};
      for(const [k,{b,number}] of quickButtons){number.textContent=String(totals[k]);b.classList.toggle('active',section==='settings'&&filter===k);b.setAttribute('aria-pressed',String(section==='settings'&&filter===k));}
      restoreDraft.disabled=changed===0;
    }
    function refreshEditor(f,parts){
      const v=read(f.key);
      if(document.activeElement!==parts.input)parts.input.value=v;
      if(parts.picker)parts.picker.value=/^#[0-9a-f]{6}$/i.test(v)?v:'#000000';
      parts.reset.disabled=!v||!control(f.key);parts.revert.disabled=!isChanged(f)||!control(f.key);
      parts.state.textContent=isChanged(f)?m.UNSAVED:v?m.CONFIGURED:m.DEFAULT;
      parts.state.classList.toggle('cp-cc-changed',isChanged(f));parts.state.classList.toggle('cp-cc-configured',!!v);
    }
    function editor(f){
      const row=node('div','cp-cc-field'), labels=node('div','cp-cc-field-label'), label=node('label','',f.label), state=node('small','cp-cc-state');
      const id='cp-cc-edit-'+f.key;label.htmlFor=id;labels.append(label,state);
      if(!selectedGroup)labels.append(node('small','cp-cc-muted',f.groupLabel));
      const inputs=node('div','cp-cc-inputs');let input,picker;
      if(f.choices){
        input=node('select','form-select');for(const opt of f.choices)option(input,opt.value,opt.label);
      }else{
        input=node('input','form-control');input.type=f.kind==='number'?'number':'text';input.placeholder=m.DEFAULT;
        if(f.kind==='number'){input.min=f.min;input.max=f.max;input.step=f.step;}
        if(f.kind==='color'){input.maxLength=7;picker=node('input','cp-cc-picker');picker.type='color';picker.setAttribute('aria-label',f.label);picker.addEventListener('input',()=>{input.value=picker.value;write(f,picker.value);refreshEditor(f,parts);syncCount();});inputs.append(picker);}
      }
      input.id=id;input.disabled=!control(f.key);input.autocomplete='off';
      input.addEventListener('change',()=>{
        const v=input.value.trim();
        if(input.validity?.badInput||!write(f,v)){status.textContent=m.ERROR;input.value=read(f.key);input.setAttribute('aria-invalid','true');}
        else input.removeAttribute('aria-invalid');
        refreshEditor(f,parts);syncCount();
      });
      const reset=button(m.RESET,()=>{if(write(f,'')){input.value='';refreshEditor(f,parts);syncCount();}});
      const revert=button(m.REVERT_VALUE,()=>{const v=originalValues.get(f.key);if(write(f,v)){input.value=v;refreshEditor(f,parts);syncCount();}});
      revert.setAttribute('aria-label',m.REVERT_VALUE+': '+f.label);
      const star=button(favorites.has(f.key)?'★':'☆',()=>{
        if(favorites.has(f.key))favorites.delete(f.key);else favorites.add(f.key);storeFavorites();
        star.textContent=favorites.has(f.key)?'★':'☆';
        star.setAttribute('aria-pressed',String(favorites.has(f.key)));
        star.setAttribute('aria-label',favorites.has(f.key)?m.FAVORITE_REMOVE:m.FAVORITE_ADD);
        syncCount();if(filter==='favorites')renderSettings();
      },'btn btn-outline-secondary btn-sm cp-cc-star');
      star.setAttribute('aria-pressed',String(favorites.has(f.key)));star.setAttribute('aria-label',favorites.has(f.key)?m.FAVORITE_REMOVE:m.FAVORITE_ADD);
      inputs.append(input,reset,revert,star);row.append(labels,inputs);
      const parts={input,picker,reset,revert,state};activeEditors.set(f.key,parts);refreshEditor(f,parts);return row;
    }
    const searchText=v=>v.toLocaleLowerCase().replace(/ß/g,'ss').normalize('NFD').replace(/[\u0300-\u036f]/g,'');
    function renderSettings(){
      if(section!=='settings')return;main.replaceChildren();activeEditors.clear();resetGroup.disabled=!selectedGroup;syncCount();
      const query=searchText(search.value.trim()).split(/\s+/).filter(Boolean);
      if(!selectedGroup&&!query.length&&filter==='all'){
        const clusters=[
          [m.BASIC_DESIGN,['colors','typography','layout','buttons','modules','responsive']],
          [m.HEADER_NAV,['header_design','header_bars','navigation','dropdown_design','mobile_navigation']],
          [m.PAGE_MODULES,['page_layout','leftside_design','rightside_design','upper_modules','main_modules','lower_modules','footer_design']],
          [m.CONTENT_UI,['override_library','override_design','tag_design','form_design','table_design','pagination_design','message_design','tab_design','accordion_design','badge_progress_design','content_design']]
        ];
        for(const [name,ids] of clusters){
          const block=node('section','cp-cc-cluster'),grid=node('div','cp-cc-categories');
          block.append(node('h3','cp-cc-cluster-title',name));
          for(const id of ids){
            const g=groupMap.get(id);if(!g)continue;
            const n=g.fields.length,custom=g.fields.filter(f=>read(f.key)!=='').length,changed=g.fields.filter(f=>isChanged(byKey.get(f.key))).length;
            const card=button('',()=>{selectedGroup=g.id;groupSelect.value=g.id;page=0;renderSettings();},'cp-cc-category');
            card.append(node('strong','',g.label),node('small','cp-cc-muted',n+' '+m.SETTINGS+' · '+custom+' '+m.CONFIGURED));if(changed)card.append(node('small','cp-cc-category-changes',changed+' '+m.CHANGE_COUNT));grid.append(card);
          }
          block.append(grid);main.append(block);
        }main.append(node('p','cp-cc-muted',m.FAVORITE_LOCAL));return;
      }
      const hits=specs.filter(f=>(!selectedGroup||f.group===selectedGroup)&&query.every(q=>searchText(f.label+' '+f.groupLabel+' '+f.key).includes(q))&&(filter==='all'||filter==='configured'&&read(f.key)!==''||filter==='unsaved'&&isChanged(f)||filter==='favorites'&&favorites.has(f.key)));
      const size=24,pages=Math.max(1,Math.ceil(hits.length/size));page=Math.min(page,pages-1);
      const headline=node('div','cp-cc-results',hits.length+' '+m.RESULTS+(selectedGroup?' · '+groupMap.get(selectedGroup).label:''));main.append(headline);
      if(!hits.length){main.append(node('p','cp-cc-muted',m.NO_RESULTS));return;}
      const rows=node('div','cp-cc-fields');for(const f of hits.slice(page*size,(page+1)*size))rows.append(editor(f));main.append(rows);
      if(pages>1){const pager=node('div','cp-cc-pager'),prev=button(m.PREV,()=>{page--;renderSettings();}),next=button(m.NEXT,()=>{page++;renderSettings();});prev.disabled=page===0;next.disabled=page===pages-1;pager.append(prev,node('span','',String(page+1)+' / '+pages),next);main.append(pager);}
    }
    function renderPreview(){
      main.replaceChildren(node('p','cp-cc-muted',m.PREVIEW_HINT));
      const devices=node('div','cp-cc-device-buttons');
      for(const [id,label] of [['desktop',m.DESKTOP],['tablet',m.TABLET],['mobile',m.MOBILE]]){const b=button(label,()=>{device=id;renderPreview();});b.setAttribute('aria-pressed',String(device===id));b.classList.toggle('active',device===id);devices.append(b);}
      main.append(devices);const canvas=node('div','cp-cc-preview-scroll'),preview=node('div','cp-cc-preview cp-cc-device-'+device);
      const css=(key,fallback,unit='')=>{const f=byKey.get(key),v=read(key);return f&&v!==''&&valid(f,v)?v+unit:fallback;};
      const responsive=(suffix,base,def,unit='px')=>device==='desktop'?css(base,def,unit):css('cp_'+device+'_'+suffix,css(base,def,unit),unit);
      const vars={
        '--pv-bg':css('cp_body_bg','#f4f6f9'),'--pv-fg':css('cp_body_fg','#26313c'),'--pv-heading':css('cp_heading','#172b51'),'--pv-link':css('cp_link','#224faa'),
        '--pv-header':css('cp_header_bg','#172b51'),'--pv-header-fg':css('cp_header_fg','#ffffff'),'--pv-footer':css('cp_footer_bg','#172b51'),'--pv-footer-fg':css('cp_footer_fg','#ffffff'),
        '--pv-size':responsive('body','cp_body_size','16px'),'--pv-heading-size':responsive('h1','cp_h1_size','30px'),'--pv-line':css('cp_body_line','1.6'),'--pv-weight':css('cp_body_weight','400'),
        '--pv-hweight':css('cp_h1_weight','700'),'--pv-card':css('cp_card_bg','#ffffff'),'--pv-card-fg':css('cp_card_fg','#26313c'),'--pv-card-border':css('cp_card_border','#dce1e8'),
        '--pv-card-radius':css('cp_card_radius','6px','px'),'--pv-btn':css('cp_btn_bg','#244da6'),'--pv-btn-fg':css('cp_btn_fg','#ffffff'),'--pv-btn-radius':css('cp_btn_radius','4px','px'),
        '--pv-pad':responsive('pad','cp_main_pad','24px'),'--pv-form-bg':css('cp_form_bg','#ffffff'),'--pv-form-fg':css('cp_form_fg','#26313c'),'--pv-tag-bg':css('cp_tag_bg','#244da6'),'--pv-tag-fg':css('cp_tag_fg','#ffffff')
      };
      for(const [k,v] of Object.entries(vars))preview.style.setProperty(k,v);
      const header=node('header','cp-cc-pv-header');header.append(node('strong','','Cassiopeia Pro'),node('span','',m.SAMPLE_HOME+'　'+m.SAMPLE_CONTACT));
      const content=node('div','cp-cc-pv-content'), article=node('article','cp-cc-pv-article'), sidebar=node('aside','cp-cc-pv-card');
      article.append(node('h3','',m.SAMPLE_TITLE),node('p','',m.SAMPLE_TEXT),node('span','cp-cc-pv-link',m.SAMPLE_LINK),node('p','',m.SAMPLE_TEXT),node('span','cp-cc-pv-button',m.SAMPLE_BUTTON));
      sidebar.append(node('strong','',m.SAMPLE_CARD),node('p','',m.SAMPLE_TEXT),node('div','cp-cc-pv-input',m.SAMPLE_INPUT),node('span','cp-cc-pv-tag',m.SAMPLE_TAG));
      content.append(article,sidebar);preview.append(header,content,node('footer','cp-cc-pv-footer','Cassiopeia Pro'));canvas.append(preview);main.append(canvas);
    }
    let left='draft',right='preset:0';
    function renderCompare(){
      main.replaceChildren(node('p','cp-cc-muted',m.COMPARE_HINT));
      const items=new Map([['draft',{name:m.DRAFT,params:Object.fromEntries(specs.map(f=>[f.key,read(f.key)]))}],['original',{name:m.ORIGINAL_DRAFT,params:Object.fromEntries(originalValues)}]]);
      cfg.presets.forEach((p,i)=>items.set('preset:'+i,p));
      try{const storage=form.querySelector('[data-cp-storage]');const data=JSON.parse(storage?.value||'{}');if(Array.isArray(data.profiles))data.profiles.forEach((p,i)=>{if(typeof p.name==='string'&&p.params&&typeof p.params==='object')items.set('own:'+i,p);});}catch{}
      if(!items.has(left))left='draft';if(!items.has(right))right='preset:0';
      const compareControls=node('div','cp-cc-compare-controls');
      const selectors=(label,value,update)=>{const wrap=node('label','',label),s=node('select','form-select');option(s,'draft',m.DRAFT);option(s,'original',m.ORIGINAL_DRAFT);for(const [prefix,name] of [['preset:',m.BUILTIN],['own:',m.OWN]]){const g=node('optgroup');g.label=name;for(const [id,p] of items)if(id.startsWith(prefix))option(g,id,p.name);if(g.children.length)s.append(g);}s.value=value;s.addEventListener('change',()=>{update(s.value);renderCompare();});wrap.append(s);return wrap;};
      compareControls.append(selectors(m.LEFT,left,v=>left=v),selectors(m.RIGHT,right,v=>right=v));main.append(compareControls);
      const a=items.get(left).params,b=items.get(right).params;
      const changes=specs.filter(f=>normal(f,String(a[f.key]??''))!==normal(f,String(b[f.key]??'')));
      main.append(node('h3','cp-cc-results',changes.length+' '+m.DIFFERENCES));
      if(!changes.length){main.append(node('p','',m.IDENTICAL));return;}
      const tableWrap=node('div','cp-cc-table-wrap'),table=node('table','table table-sm'),head=node('thead'),hr=node('tr');
      for(const s of [m.SETTINGS,items.get(left).name,items.get(right).name])hr.append(node('th','',s));head.append(hr);table.append(head);
      const body=node('tbody');
      const cell=(f,v)=>{const td=node('td');if(f.kind==='color'&&/^#[a-f0-9]{6}$/i.test(v)){const sw=node('span','cp-cc-swatch');sw.style.backgroundColor=v;td.append(sw);}td.append(document.createTextNode(v?(f.choices?.find(o=>o.value===v)?.label||v):m.DEFAULT));return td;};
      for(const f of changes){const tr=node('tr'),name=node('td');name.append(node('strong','',f.label),node('small','cp-cc-muted cp-cc-block',f.groupLabel));tr.append(name,cell(f,String(a[f.key]??'')),cell(f,String(b[f.key]??'')));body.append(tr);}table.append(body);tableWrap.append(table);main.append(tableWrap);
    }
    function renderDiagnostics(){
      main.replaceChildren();const d=cfg.diagnostics,yesno=v=>v?m.YES:m.NO;
      const stats=node('dl','cp-cc-stats');
      for(const [label,value] of [[m.VERSION,d.version],[m.DIRECTORY,'media/templates/site/cassiopeia_pro/css/generated'],[m.WRITABLE,yesno(d.writable)],[m.PATH_SAFE,yesno(d.pathSafe)],[m.FILES,d.available?String(d.count):'—'],[m.SIZE,d.available?(d.size/1024).toFixed(1)+' KB':'—'],[m.TEMP_FILES,d.available?String(d.temp):'—'],[m.OLD_FILES,d.available?String(d.older):'—'],[m.USER_CSS,yesno(d.userCss)]])stats.append(node('dt','',label),node('dd','',value));
      const c=cfg.compatibility;
      if(c){
        const list=v=>v.length?v.join(' · '):'—';
        for(const [label,value] of [[m.JOOMLA_VERSION,c.joomla],[m.PARENT_VERSION,c.parentVersion||'—'],[m.INHERITANCE,yesno(c.inheritance)],[m.LAYOUT_COUNT,c.layoutCount+'/21'],[m.METADATA_COUNT,c.metadataCount+'/11'],[m.MISSING_PARAMS,c.manifestAvailable?list(c.missingParams):m.ERROR],[m.METADATA_ISSUES,list(c.metadataIssues)],[m.EXTRA_LAYOUTS,list(c.unexpectedLayouts)]])stats.append(node('dt','',label),node('dd','',value));
        for(const [label,value] of [[m.MISSING_LAYOUTS,list(c.missingLayouts||[])],[m.CORE_BASELINE,c.baselineAvailable?c.baselineVersion:m.CORE_UNAVAILABLE],[m.CORE_MATCHES,c.baselineAvailable?c.coreMatches+'/'+c.coreTotal:'—'],[m.CORE_CHANGED,c.baselineAvailable?list(c.coreChanged):'—'],[m.CORE_MISSING,c.baselineAvailable?list(c.coreMissing):'—']])stats.append(node('dt','',label),node('dd','',value));
        if(c.baselineAvailable&&(c.coreChanged.length||c.coreMissing.length||c.joomla!==c.baselineVersion))stats.append(node('dt','',m.CORE_REVIEW),node('dd','',m.CORE_REVIEW_HINT));
      }
      main.append(stats,node('p','cp-cc-muted',m.COMPAT_NOTE),node('p','',m.CACHE_HINT),node('h3','',m.CACHE_MANAGEMENT),node('p','cp-cc-muted',m.CACHE_MANUAL),node('h3','',m.HISTORY),node('p','cp-cc-muted',m.HISTORY_TEXT));
    }
    function render(){
      for(const [id,b] of tabsMap){b.classList.toggle('active',id===section);b.setAttribute('aria-pressed',String(id===section));}
      toolbar.hidden=section!=='settings';activeEditors.clear();status.textContent=m.SAVE_HINT;syncCount();
      if(section==='settings')renderSettings();else if(section==='preview')renderPreview();else if(section==='compare')renderCompare();else renderDiagnostics();
    }
    const onNative=e=>{
      if(busy||root.contains(e.target))return;
      const match=/^jform\[params\]\[(cp_[a-z0-9_]+)\]$/.exec(e.target.name||'');if(!match&&!e.target.matches?.('[data-cp-storage]'))return;
      clearTimeout(refreshTimer);refreshTimer=setTimeout(()=>{
        syncCount();
        if(section==='settings'){if(filter==='unsaved'||filter==='configured'||!activeEditors.size)renderSettings();else for(const [k,parts] of activeEditors)refreshEditor(byKey.get(k),parts);}
        else if(section==='preview')renderPreview();else if(section==='compare')renderCompare();
      },80);
    };
    form.addEventListener('input',onNative);form.addEventListener('change',onNative);
    // Keep filtered central lists current after an edit, without removing the focused editor mid-event.
    root.addEventListener('focusout',()=>{if(section==='settings'&&(filter==='configured'||filter==='unsaved'))setTimeout(()=>{if(!main.contains(document.activeElement))renderSettings();},0);});
    render();
    const tabSet=root.closest('joomla-tab');
    if(tabSet&&window.customElements){
      customElements.whenDefined('joomla-tab').then(()=>{
        // Joomla generates its own tab buttons. Only collapse the Pro design
        // navigation controls, never the panels or original form inputs.
        const tabControl=id=>[...tabSet.querySelectorAll('button[aria-controls],a[aria-controls]'),...(tabSet.shadowRoot?.querySelectorAll('button[aria-controls],a[aria-controls]')||[])].find(n=>[id,'attrib-'+id].includes(n.getAttribute('aria-controls')));
        const center=tabControl('control_center');
        const originals=cfg.groups.map(g=>tabControl(g.id)).filter(Boolean);
        if(!center||!originals.length)return; // Graceful fallback if Joomla changes its markup.
        let compact=true;
        try{compact=localStorage.getItem('cassiopeia-pro.control.classic')!=='1';}catch{}
        const switcher=node('div','cp-cc-mode-switch');
        const toggle=button('',()=>{compact=!compact;applyMode();try{localStorage.setItem('cassiopeia-pro.control.classic',compact?'0':'1');}catch{}});
        switcher.append(toggle);tabSet.before(switcher);
        const originalDisplays=new Map();
        function applyMode(){
          if(compact)center.click();
          for(const n of originals){
            // If the tab is wrapped in a dedicated list item, hide the wrapper.
            const item=n.parentElement?.tagName==='LI'&&n.parentElement.children.length===1?n.parentElement:n;
            if(!originalDisplays.has(item))originalDisplays.set(item,item.style.display);
            item.classList.toggle('cp-cc-native-hidden',compact);
            if(item.getRootNode() instanceof ShadowRoot)item.style.display=compact?'none':originalDisplays.get(item);
          }
          toggle.textContent=compact?m.CLASSIC:m.COMPACT;
          toggle.setAttribute('aria-expanded',String(!compact));
        }
        applyMode();
      }).catch(()=>{});
    }
  }
  const boot=()=>document.querySelectorAll('.cp-cc[data-cp-cc]').forEach(root=>{try{init(root);}catch(e){console.error('Cassiopeia Pro control center',e);root.textContent='Cassiopeia Pro: control center unavailable. Use the original tabs.';}});
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot);else boot();
})();
