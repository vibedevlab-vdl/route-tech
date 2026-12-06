/* One workspace drawer; a dock on desktop and an accessible overlay on small screens. */
let controller;
export function initWorkspacePanels() {
  if(controller)return controller;
  const drawer=document.getElementById('workspace-drawer');
  if(!drawer)return null;
  const controls=document.getElementById('workspace-panels'),toggle=document.getElementById('workspace-toggle');
  const closeButton=document.getElementById('workspace-drawer-close'),stage=document.getElementById('workspace-stage');
  const backdrop=document.getElementById('workspace-drawer-backdrop'),mobile=matchMedia('(max-width:800px)');
  const panels=Object.fromEntries(['project','equipment','inspector','connections','navigation'].map(name=>[name,document.getElementById(name+'-panel')]));
  const sidebar=document.getElementById('sidebar');
  panels.navigation.append(sidebar);sidebar.inert=false;
  let active='equipment',open=false;
  const modalOpen=()=>document.getElementById('app-dialog').open;
  const render=()=>{
    document.body.classList.toggle('workspace-drawer-open',open);
    drawer.hidden=!open;stage.inert=open&&mobile.matches;backdrop.hidden=!open||!mobile.matches;
    toggle.setAttribute('aria-expanded',String(open));
    toggle.setAttribute('aria-label',open?'Close Workspace panel':'Open Workspace panel');
    drawer.setAttribute('role',open&&mobile.matches?'dialog':'complementary');
    if(open&&mobile.matches)drawer.setAttribute('aria-modal','true');else drawer.removeAttribute('aria-modal');
    for(const [name,panel] of Object.entries(panels))panel.hidden=name!==active;
    controls.querySelectorAll('[data-panel]').forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.panel===active)));
  };
  const close=({restore=true}={})=>{
    open=false;render();
    if(restore&&!modalOpen())toggle.focus({preventScroll:true});
  };
  const show=(name,{focus=true}={})=>{
    if(name==='canvas'){close();return;}
    if(!panels[name])return;
    const needsFocus=focus||!open||panels[active].contains(document.activeElement);
    active=name;open=true;render();
    if(needsFocus&&!modalOpen())controls.querySelector(`[data-panel="${active}"]`).focus({preventScroll:true});
  };
  toggle.addEventListener('click',()=>open?close():show(active));
  closeButton.addEventListener('click',()=>close());backdrop.addEventListener('click',()=>close());
  controls.addEventListener('click',event=>{const button=event.target.closest('[data-panel]');if(button)show(button.dataset.panel);});
  mobile.addEventListener('change',()=>{
    const wasOutside=!drawer.contains(document.activeElement);render();
    if(open&&mobile.matches&&wasOutside&&!modalOpen())closeButton.focus({preventScroll:true});
  });
  document.addEventListener('keydown',event=>{
    if(modalOpen())return;
    if((event.metaKey||event.ctrlKey)&&event.key.toLowerCase()==='k'){
      event.preventDefault();show('equipment');document.getElementById('asset-search').focus();return;
    }
    if(!open)return;
    if(event.key==='Escape'&&!drawer.querySelector('.tools-menu[open]')){event.preventDefault();close();return;}
    if(event.key==='Tab'&&mobile.matches){
      const focusable=[...drawer.querySelectorAll('a[href],button:not(:disabled),input:not(:disabled),select:not(:disabled),textarea:not(:disabled),summary,[tabindex="0"]')].filter(el=>el.getClientRects().length&&!el.closest('[inert]'));
      const first=focusable[0],last=focusable.at(-1);
      if(event.shiftKey&&document.activeElement===first){event.preventDefault();last?.focus();}
      else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first?.focus();}
    }
  });
  render();
  controller={show,close,selection(value){
    controls.querySelector('[data-panel="inspector"]').dataset.hasSelection=String(Boolean(value));
    toggle.dataset.hasSelection=String(Boolean(value));
    // Keep the canvas usable; prepare the Inspector for the next explicit open.
    if(value&&!open){active='inspector';render();}
  }};
  return controller;
}
