import {state} from './api.js';
import {esc,icon} from './ui.js';

// Shell controls stay usable even when workspace data cannot be loaded.
export function initNavigation(){
  const body=document.body,sidebar=document.getElementById('sidebar');
  const trigger=document.getElementById('mobile-menu'),app=document.querySelector('.app-body');
  const collapse=document.getElementById('collapse-sidebar');
  const mobile=matchMedia('(max-width:600px)'),wide=matchMedia('(min-width:1051px)');
  let collapsed=false;
  try{
    collapsed=localStorage.getItem('rt-sidebar')==='collapsed';
    document.documentElement.classList.toggle('reduce-motion',localStorage.getItem('rt-reduced-motion')==='yes');
  }catch{}
  if(body.classList.contains('workspace-focus')){sidebar.inert=true;return;}
  const setOpen=(open,restore=true)=>{
    open=open&&mobile.matches;
    body.classList.toggle('sidebar-open',open);
    sidebar.inert=mobile.matches&&!open;app.inert=open;
    trigger.setAttribute('aria-expanded',String(open));
    if(open){
      sidebar.setAttribute('role','dialog');sidebar.setAttribute('aria-modal','true');
      sidebar.querySelector('[aria-current="page"]')?.focus();
      if(!sidebar.contains(document.activeElement))document.getElementById('sidebar-close').focus();
    }else{
      sidebar.removeAttribute('role');sidebar.removeAttribute('aria-modal');
      if(restore&&mobile.matches)trigger.focus();
    }
  };
  const resize=()=>{
    const wasInside=sidebar.contains(document.activeElement);
    setOpen(false,false);
    body.classList.toggle('sidebar-collapsed',wide.matches&&collapsed);
    collapse.setAttribute('aria-expanded',String(!collapsed));
    collapse.title=collapsed?'Expand sidebar':'Collapse sidebar';
    collapse.setAttribute('aria-label',collapse.title);
    const setting=document.getElementById('setting-sidebar');
    if(setting)setting.checked=collapsed;
    if(mobile.matches&&wasInside)trigger.focus();
  };
  trigger.onclick=()=>setOpen(true);
  document.getElementById('sidebar-close').onclick=()=>setOpen(false);
  document.getElementById('sidebar-scrim').onclick=()=>setOpen(false);
  const setCollapsed=value=>{
    collapsed=Boolean(value);resize();
    try{localStorage.setItem('rt-sidebar',collapsed?'collapsed':'open');}catch{}
  };
  collapse.onclick=()=>setCollapsed(!collapsed);
  document.addEventListener('rt:sidebar-preference',event=>setCollapsed(event.detail));
  sidebar.addEventListener('click',event=>{
    if(mobile.matches&&event.target.closest('a,#sidebar-account'))setOpen(false,false);
  },true);
  document.addEventListener('keydown',event=>{
    if(!body.classList.contains('sidebar-open'))return;
    if(event.key==='Escape'){event.preventDefault();setOpen(false);}
    if(event.key==='Tab'){
      const targets=[...sidebar.querySelectorAll('a[href],button:not(:disabled)')].filter(el=>el.getClientRects().length);
      const first=targets[0],last=targets.at(-1);
      if(event.shiftKey&&document.activeElement===first){event.preventDefault();last.focus();}
      else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first.focus();}
    }
  });
  mobile.addEventListener('change',resize);wide.addEventListener('change',resize);resize();
}

export function initSearch(){
  if(document.body.classList.contains('workspace-focus'))return;
  const input=document.getElementById('global-search'),results=document.getElementById('search-results');
  const container=input.closest('.global-search'),clear=document.getElementById('search-clear');
  const status=document.getElementById('search-status');
  document.getElementById('search-shortcut').textContent=/Mac|iPhone|iPad/.test(navigator.platform)?'⌘ K':'Ctrl K';
  const close=(restore=false)=>{
    // Focus first: the focus handler may render suggestions, then we dismiss them.
    if(restore)input.focus();
    results.hidden=true;input.setAttribute('aria-expanded','false');status.textContent='';
  };
  const group=(title,items)=>items.length?`<section class="search-group" aria-label="${esc(title)}"><h3>${esc(title)}<span>${items.length}</span></h3>${items.join('')}</section>`:'';
  const row=(symbol,title,detail,attributes,link=false)=>`<${link?'a':'button type="button"'} class="search-result" ${attributes}>${icon(symbol)}<span><strong>${esc(title)}</strong><small>${esc(detail)}</small></span>${icon('arrow','search-result-arrow')}</${link?'a':'button'}>`;
  const projectRows=projects=>projects.map(p=>row('folder',p.name,'Saved project',`href="?page=routing&project=${encodeURIComponent(p.id)}"`,true));
  const render=()=>{
    const query=input.value.trim().toLowerCase();clear.hidden=!input.value;
    let content='',count=0;
    if(!query){
      content=group('Explore your workspace',[
        row('library','Browse equipment','Devices, ports and accessories','href="?page=library"',true),
        row('route','Explore a studio demo','Open an editable example','href="?page=routing&template=hybrid-av-studio"',true),
        row('spark','Project templates','Start with a ready-to-edit setup','href="?page=projects#templates"',true)
      ])+group('Recent projects',projectRows(state.projects.slice(0,3)));
      status.textContent='Quick links available. Use the down arrow to explore.';
    }else{
      const devices=state.catalog.filter(d=>`${d.name} ${d.brand??''} ${d.category} ${d.kind} ${(d.ports??[]).map(p=>p.connector??'').join(' ')}`.toLowerCase().includes(query)).slice(0,6);
      const projects=state.projects.filter(p=>p.name.toLowerCase().includes(query)).slice(0,3);
      const templates=state.templates.filter(t=>t.name.toLowerCase().includes(query)).slice(0,3);
      count=devices.length+projects.length+templates.length;
      content=group('Equipment',devices.map(d=>row('box',d.name,d.category,`data-device="${esc(d.id)}"`)))+
        group('Projects',projectRows(projects))+
        group('Templates',templates.map(t=>row('spark',t.name,'Create a project from this template',`data-action="template" data-template="${esc(t.id)}"`)));
      if(!count)content=`<div class="search-empty">${icon('search')}<strong>No results for “${esc(input.value.trim())}”</strong><p>Try an equipment name, category, or project.</p><a class="text-link" href="?page=library">Browse the equipment library ${icon('arrow')}</a></div>`;
      status.textContent=count?`${count} results shown. Use the down arrow to browse.`:'No results. Try a different search.';
    }
    results.innerHTML=content+'<div class="search-hint"><span><kbd>↑</kbd> <kbd>↓</kbd> Navigate <kbd>↵</kbd> Open</span><span><kbd>esc</kbd> Close</span></div>';
    results.hidden=false;input.setAttribute('aria-expanded','true');
  };
  input.addEventListener('focus',render);input.addEventListener('input',render);
  clear.onclick=()=>{input.value='';input.focus();render();};
  input.addEventListener('keydown',event=>{
    if(event.key==='Escape'){event.preventDefault();close();}
    if(event.key==='ArrowDown'||event.key==='ArrowUp'){
      event.preventDefault();if(results.hidden)render();
      const items=results.querySelectorAll('button,a');
      (event.key==='ArrowDown'?items[0]:items[items.length-1])?.focus();
    }
    if(event.key==='Enter'&&!results.hidden){event.preventDefault();results.querySelector('button,a')?.click();}
  });
  results.addEventListener('keydown',event=>{
    const items=[...results.querySelectorAll('button,a')],index=items.indexOf(document.activeElement);
    if(event.key==='ArrowDown'||event.key==='ArrowUp'){
      event.preventDefault();items[(index+(event.key==='ArrowDown'?1:-1)+items.length)%items.length]?.focus();
    }
    if(event.key==='Escape'){event.preventDefault();close(true);}
  });
  results.addEventListener('click',event=>{if(event.target.closest('button,a'))close(true);});
  container.addEventListener('focusout',()=>queueMicrotask(()=>{if(!container.contains(document.activeElement))close();}));
  document.addEventListener('click',event=>{if(!container.contains(event.target))close();});
  document.addEventListener('keydown',event=>{
    if((event.metaKey||event.ctrlKey)&&event.key.toLowerCase()==='k'&&!document.getElementById('app-dialog').open){
      event.preventDefault();if(!container.closest('[inert]')){input.focus();input.select();render();}
    }
  });
}
