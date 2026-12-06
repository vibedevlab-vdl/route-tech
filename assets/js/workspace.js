import {api,state,refreshProjects,exportUrl} from './api.js';
import {esc,icon,modal,closeModal,toast,busy,formError,badge,deviceArt,kindIcon,downloadBlob,confirmAction} from './ui.js';
import {createDevice,removeDevice,uid,validateConnection} from './domain.js';
import {connectionRows,documentProjects} from './pages.js';
import {estimateRoute,rackErrors,connectionCandidates} from './planning.js';
import {requireAuth} from './app.js';
import {initWorkspacePanels} from './workspace-panels.js';

export async function initWorkspace(mode){
  const panels=initWorkspacePanels();
  const container=document.getElementById('editor-canvas'),projectSelect=document.getElementById('workspace-project'),status=document.getElementById('save-status');
  const {mountEditor}=await import(mode==='routing'?'./editor2d.js':'./editor3d.js');
  let loading=false,project=null,graph=null,editor=null,selected=null,history=[],future=[],dirty=false,saving=null,timer=null,changeNumber=0,saveError=null,previewMessage=0;
  const draftKey=()=>`rt-draft:${state.user?.id??'guest'}:${project.id}`;
  function saveStatus(text,kind=''){status.textContent=text;status.className=`save-status ${kind}`;}
  function syncButtons(){document.getElementById('undo').disabled=!history.length||project?.preview;document.getElementById('redo').disabled=!future.length||project?.preview;}
  function remember(){if(project.preview)return;try{sessionStorage.setItem(draftKey(),JSON.stringify({graph,revision:project.revision,at:Date.now()}));}catch{/* Saving to the server remains available when browser storage is full. */}}
  function changed(next,record=true){
    if(!project||!graph)return;
    if(project.preview){editor?.update(graph);if(Date.now()-previewMessage>3000){previewMessage=Date.now();toast('Save an editable copy to change this public example.');}return;}
    if(JSON.stringify(next)===JSON.stringify(graph))return;
    if(record){history.push(structuredClone(graph));if(history.length>60)history.shift();future=[];}
    graph=structuredClone(next);if(graph.rack)graph.rack.assignments=graph.rack.assignments.filter(a=>graph.devices.some(d=>d.id===a.deviceId));dirty=true;changeNumber++;saveError=null;remember();syncButtons();renderConnections();
    saveStatus('Unsaved changes');clearTimeout(timer);timer=setTimeout(()=>save().catch(()=>{}),850);
  }
  function apply(next,record=true){changed(next,record);editor?.update(graph);renderInspector();}
  async function save(){
    clearTimeout(timer);if(!project||project.preview||!dirty)return;
    if(saving){await saving;if(dirty)return save();return;}
    const sentNumber=changeNumber,payload={name:project.name,description:project.description,category:project.category,revision:project.revision,graph:structuredClone(graph)};
    saveStatus('Saving…');saveError=null;
    saving=(async()=>{try{const result=await api(`projects/${project.id}`,'PUT',payload);project.revision=result.project.revision;project.updatedAt=result.project.updatedAt;project.graph=result.project.graph;const i=state.projects.findIndex(p=>p.id===project.id);if(i>=0)state.projects[i]=result.project;if(changeNumber===sentNumber){dirty=false;try{sessionStorage.removeItem(draftKey());}catch{}saveStatus('All changes saved','saved');}else{saveStatus('Saving latest changes…');remember();}}catch(error){saveError=error;saveStatus(error.status===409?'Conflict · save a copy':'Save failed · retry','failed');throw error;}})();
    try{await saving;}finally{saving=null;if(dirty&&!saveError)timer=setTimeout(()=>save().catch(()=>{}),500);}
  }
  async function flush(){await save();if(dirty)await save();}
  async function saveClicked(){if(project?.preview){await editableCopy();return;}try{await flush();toast('All changes saved.');}catch(error){const body=modal('Your changes are still in this tab',`<p>${esc(error.message)}</p><p>Download a local JSON backup or save these changes as a new project. Your unsaved graph has not been discarded.</p><div class="modal-actions"><button class="button secondary" id="draft-download">${icon('download')}Download Backup</button><button class="button primary" id="draft-copy">${icon('copy')}Save as New Project</button></div>`);body.querySelector('#draft-download').onclick=()=>backup();body.querySelector('#draft-copy').onclick=async()=>{try{const result=await api('projects','POST',{name:project.name+' — recovered',description:project.description,category:project.category,graph});dirty=false;try{sessionStorage.removeItem(draftKey());}catch{}location.href=`?page=${mode}&project=${encodeURIComponent(result.project.id)}`;}catch(e){toast(e.message,'error');}};}}
  function backup(){const used=new Set(graph.devices.map(d=>d.definitionId));downloadBlob(JSON.stringify({format:'routetech',version:1,project:{...project,graph},definitions:state.catalog.filter(d=>used.has(d.id))},null,2),`${project.name}-recovery.json`,'application/json');}
  async function editableCopy(){if(!project)return;if(!await requireAuth())return;try{const result=await api('projects','POST',{name:project.name,description:project.description,category:project.category,graph});dirty=false;location.href=`?page=${mode}&project=${encodeURIComponent(result.project.id)}`;}catch(error){toast(error.message,'error');}}
  function onCanvasSelect(selection){selected=selection;renderInspector();}
  function setSelected(selection){selected=selection;editor?.select?.(selection);renderInspector();if(selection)panels.show('inspector',{scroll:true});}
  function renderConnections(){document.getElementById('graph-counts').textContent=`${graph.devices.length} devices · ${graph.cables.length} connections`;document.getElementById('connection-count').textContent=graph.cables.length;document.getElementById('connection-rows').innerHTML=connectionRows(graph);document.querySelectorAll('#connection-rows tr[data-cable] td:first-child>strong').forEach(label=>{const button=document.createElement('button');button.type='button';button.className='connection-select';button.textContent=label.textContent;button.title='Inspect '+label.textContent;label.replaceWith(button);});refreshWorkspaceInfo();}
  function renderAssets(){const search=document.getElementById('asset-search').value.toLowerCase(),category=document.getElementById('asset-category').value;const list=state.catalog.filter(d=>(category==='all'||category===d.category)&&`${d.name} ${d.kind} ${d.brand??''}`.toLowerCase().includes(search));document.getElementById('asset-count').textContent=list.length;document.getElementById('asset-list').innerHTML=list.map(d=>`<button class="asset-item" draggable="true" data-add="${esc(d.id)}" title="Add ${esc(d.name)}">${deviceArt(d,'asset-thumb')}<span class="asset-label"><strong>${esc(d.name)}</strong><small>${esc(d.brand||d.category)} · ${d.ports.length} ports</small></span>${icon('plus')}</button>`).join('')||'<div class="empty-state"><p>No equipment matches these filters.</p><button class="text-button" id="asset-reset">Reset filters</button></div>';document.getElementById('asset-reset')?.addEventListener('click',()=>{document.getElementById('asset-search').value='';document.getElementById('asset-category').value='all';renderAssets();});}
  function addDevice(id){if(project.preview){editableCopy();return;}const def=state.catalog.find(d=>d.id===id);if(!def)return;const next=structuredClone(graph),device=createDevice(def,graph.devices.length);next.devices.push(device);apply(next);setSelected({type:'device',id:device.id});toast(`${def.name} added.`);}
  function patchDevice(id,patch){const next=structuredClone(graph),device=next.devices.find(d=>d.id===id);if(!device)return;Object.assign(device,patch);apply(next);}
  function patchCable(id,patch){const next=structuredClone(graph),cable=next.cables.find(d=>d.id===id);if(!cable)return;Object.assign(cable,patch);apply(next);}
  function renderInspector(){
    const root=document.getElementById('inspector-content');panels.selection(selected);if(!graph)return;
    if(selected?.type==='device'){
      const device=graph.devices.find(d=>d.id===selected.id);const def=state.catalog.find(d=>d.id===device?.definitionId);if(!device||!def){selected=null;renderInspector();return;}
      root.innerHTML=`${deviceArt(def)}<h3>${esc(def.name)}</h3><div>${badge(def.verification)}</div><p class="inline-note">${esc(def.category)} · Generic dimensions unless verified.</p><div class="field"><label for="instance-label">Instance label</label><input id="instance-label" maxlength="180" value="${esc(device.label)}"></div><h3>Physical position <small class="muted">meters</small></h3><div class="field-row triple">${['x','y','z'].map(k=>`<div class="field"><label for="transform-${k}">${k.toUpperCase()}</label><input id="transform-${k}" data-transform="${k}" type="number" min="-1000" max="1000" step="0.01" value="${Number(device.transform[k]).toFixed(2)}"></div>`).join('')}</div><div class="field"><label for="transform-rotation">Rotation (degrees)</label><input id="transform-rotation" type="number" min="-3600" max="3600" step="5" value="${Math.round(device.transform.rotation*180/Math.PI)}"></div><div class="field"><label for="instance-notes">Notes</label><textarea id="instance-notes" maxlength="10000">${esc(device.notes??'')}</textarea></div><label class="preferences-row" style="padding:7px 0;font-size:10px">Lock position<input id="instance-locked" type="checkbox" ${device.locked?'checked':''}></label><h3>Ports <span class="count-pill">${def.ports.length}</span></h3><div class="port-list">${def.ports.map(p=>`<div class="port-row"><strong>${esc(p.label)}</strong><span>${esc(p.direction)} · ${esc(p.connector)}</span></div>`).join('')||'<p>No connection ports.</p>'}</div><h3>Connected cables</h3><div class="port-list">${graph.cables.filter(c=>c.sourceDeviceId===device.id||c.targetDeviceId===device.id).map(c=>`<button class="text-button" data-inspect-cable="${esc(c.id)}">${icon('cable')}${esc(c.label)}</button>`).join('')||'<p class="muted">No cables assigned.</p>'}</div><div class="button-row" style="margin-top:15px"><button class="button secondary" id="duplicate-instance">${icon('copy')}Duplicate</button><button class="button danger" id="delete-instance">${icon('trash')}Delete</button></div>`;
      root.querySelector('#instance-label').onchange=e=>{if(e.target.value.trim())patchDevice(device.id,{label:e.target.value.trim()});};root.querySelector('#instance-notes').onchange=e=>patchDevice(device.id,{notes:e.target.value});root.querySelector('#instance-locked').onchange=e=>patchDevice(device.id,{locked:e.target.checked});
      root.querySelectorAll('[data-transform]').forEach(input=>input.onchange=()=>{if(!input.validity.valid||input.value==='')return;patchDevice(device.id,{transform:{...device.transform,[input.dataset.transform]:Number(input.value)}});});root.querySelector('#transform-rotation').onchange=e=>{if(e.target.validity.valid&&e.target.value!=='')patchDevice(device.id,{transform:{...device.transform,rotation:Number(e.target.value)*Math.PI/180}});};
      root.querySelector('#duplicate-instance').onclick=()=>{const copy=structuredClone(device);copy.id=uid('device');copy.label+=' copy';copy.position.x+=60;copy.position.y+=60;copy.transform.x+=.3;const next=structuredClone(graph);next.devices.push(copy);apply(next);setSelected({type:'device',id:copy.id});};
      root.querySelector('#delete-instance').onclick=async()=>{const count=graph.cables.filter(c=>c.sourceDeviceId===device.id||c.targetDeviceId===device.id).length;if(!await confirmAction('Remove equipment',`Remove “${device.label}”${count?` and its ${count} connected cable(s)`:''} from this project?`,'Remove'))return;selected=null;apply(removeDevice(graph,device.id));};
      root.querySelectorAll('[data-inspect-cable]').forEach(b=>b.onclick=()=>setSelected({type:'cable',id:b.dataset.inspectCable}));
    }else if(selected?.type==='cable'){
      const cable=graph.cables.find(c=>c.id===selected.id);if(!cable){selected=null;renderInspector();return;}const result=validateConnection(cable,graph,state.catalog);
      root.innerHTML=`<span class="feature-icon teal">${icon('cable')}</span><h3>Cable inspector</h3><p class="mono">${esc(cable.id.slice(0,25))}</p><div class="field"><label for="cable-label">Cable label</label><input id="cable-label" maxlength="180" value="${esc(cable.label)}"></div><div class="field"><label for="cable-type">Cable type</label><select id="cable-type">${['HDMI','USB','XLR','Ethernet','TRS','Power','Custom'].map(t=>`<option ${t===cable.type?'selected':''}>${t}</option>`).join('')}</select></div><div class="field-row"><div class="field"><label for="cable-length">Nominal length (m)</label><input id="cable-length" type="number" min="0.01" max="100000" step="any" placeholder="Unknown" value="${cable.length??''}"></div><div class="field"><label for="cable-color">Route color</label><input id="cable-color" type="color" value="${esc(cable.color||'#22d3ee')}"></div></div><div class="field"><label for="cable-trunk">Multicore / Snake Trunk</label><input id="cable-trunk" placeholder="e.g. Stage Snake 16ch, FOH Video Loom" value="${esc(cable.trunk||'')}"></div><div class="field"><label for="cable-notes">Installation notes</label><textarea id="cable-notes" maxlength="10000">${esc(cable.notes??'')}</textarea></div><div class="validation-box">${badge(result.status)}${result.reasons.map(r=>`<p>${esc(r)}</p>`).join('')}</div><div class="validation-box"><strong>Route estimate: ${estimateRoute(cable,graph)?.meters??'Unknown'} m</strong><p>Device centres + waypoints + 15% slack. Recalculated from current positions; confirm the physical path before ordering.</p></div><button class="button danger" id="delete-cable">${icon('trash')}Remove Cable</button>`;
      root.querySelector('#cable-label').onchange=e=>{if(e.target.value.trim())patchCable(cable.id,{label:e.target.value.trim()});};root.querySelector('#cable-type').onchange=e=>patchCable(cable.id,{type:e.target.value});root.querySelector('#cable-length').onchange=e=>{const raw=e.target.value.trim();if(raw===''){patchCable(cable.id,{length:null});}else{const val=Number(raw);if(!isNaN(val)&&val>0&&val<=100000){patchCable(cable.id,{length:val});}else{e.target.value=cable.length??'';toast('Cable length must be between 0.01 and 100,000 meters or empty.','error');}}};root.querySelector('#cable-color').onchange=e=>patchCable(cable.id,{color:e.target.value});root.querySelector('#cable-trunk').onchange=e=>patchCable(cable.id,{trunk:e.target.value.trim()});root.querySelector('#cable-notes').onchange=e=>patchCable(cable.id,{notes:e.target.value});root.querySelector('#delete-cable').onclick=()=>{selected=null;const next=structuredClone(graph);next.cables=next.cables.filter(c=>c.id!==cable.id);apply(next);};
    }else{
      const devCount=graph.devices.length,cableCount=graph.cables.length,vol=(graph.room.width*graph.room.depth*graph.room.height).toFixed(1);
      root.innerHTML=`<div class="inspector-project-header"><span class="inspector-status-badge"><span class="status-dot"></span> Active Setup</span><h3 style="margin:4px 0 2px">${esc(project.name)}</h3><p class="muted" style="margin:0 0 10px;font-size:10px">${esc(project.category||'Studio')} · Rev ${project.revision??1}</p></div><div class="inspector-stat-pills"><div class="stat-pill"><span>Devices</span><strong>${devCount}</strong></div><div class="stat-pill"><span>Cables</span><strong>${cableCount}</strong></div><div class="stat-pill"><span>Volume</span><strong>${vol} m³</strong></div></div><h3>Room dimensions <small class="muted">m</small></h3><div class="field-row triple">${['width','depth','height'].map(k=>`<div class="field"><label for="workspace-room-${k}">${k}</label><input id="workspace-room-${k}" data-room="${k}" type="number" min="1" max="100" step="0.1" value="${graph.room[k]}"></div>`).join('')}</div><div class="field"><label for="workspace-notes">Project notes</label><textarea id="workspace-notes" maxlength="10000" placeholder="Add setup or rack notes...">${esc(graph.notes??'')}</textarea></div><div class="shortcuts-card"><span class="shortcuts-title">Studio Shortcuts</span><div class="shortcut-row"><span>Duplicate Device</span><kbd>⌘ / Ctrl D</kbd></div><div class="shortcut-row"><span>Lock Position</span><kbd>L</kbd></div><div class="shortcut-row"><span>Route Cable</span><kbd>Drag Port</kbd></div><div class="shortcut-row"><span>Fit View</span><kbd>Fit Button</kbd></div></div><p class="inline-note" style="margin:6px 0 12px">2D diagram coordinates and 3D room coordinates remain isolated.</p>${project.preview?'<button class="button primary full-width" id="inspector-copy">Save Editable Copy</button>':'<button class="button secondary full-width" id="inspector-backup">Download Local Backup</button>'}`;
      root.querySelectorAll('[data-room]').forEach(input=>input.onchange=()=>{if(input.validity.valid&&input.value!==''){const next=structuredClone(graph);next.room[input.dataset.room]=Number(input.value);apply(next);}});root.querySelector('#workspace-notes').onchange=e=>{const next=structuredClone(graph);next.notes=e.target.value;apply(next);};root.querySelector('#inspector-copy')?.addEventListener('click',editableCopy);root.querySelector('#inspector-backup')?.addEventListener('click',backup);
    }
    if(project.preview)root.querySelectorAll('input,textarea,select').forEach(input=>input.disabled=true);
  }
  async function load(id){
    if(loading){projectSelect.value=project?.id??id;return;}
    loading=true;projectSelect.disabled=true;const layout=document.querySelector('.workspace-layout'),panelBody=document.querySelector('.workspace-drawer-body');layout.inert=true;panelBody.inert=true;
    try{
    if(dirty){try{await flush();}catch(error){toast('Save or recover your current changes before switching projects.','error');projectSelect.value=project.id;return;}}
    if(saving){try{await saving;}catch{}}
    let nextProject;
    if(id.startsWith('demo:')){const template=state.templates.find(t=>t.id===id.slice(5));if(!template)throw new Error('Example not found.');nextProject={...structuredClone(template),id,preview:true};}
    else nextProject=(await api(`projects/${id}`)).project;
    editor?.destroy();selected=null;history=[];future=[];dirty=false;clearTimeout(timer);
    project=nextProject;document.getElementById('workspace-project-name').textContent=project.name;document.getElementById('workspace-project-name').title=project.name;isSimulating=false;severedCables.clear();container.classList.remove('is-simulating');document.getElementById('toggle-simulate')?.classList.remove('selected');
    graph=structuredClone(project.graph);projectSelect.value=project.id;document.querySelector('.read-only-banner')?.remove();
    if(project.preview){const banner=document.createElement('div');banner.className='read-only-banner';banner.innerHTML=`<span>Public example · Explore the layout and inspect connections.</span><button id="make-copy">Save Editable Copy</button>`;document.querySelector('.workspace-toolbar').before(banner);banner.querySelector('button').onclick=editableCopy;saveStatus('Read-only example');}else{try{localStorage.setItem('rt-last-project',project.id);}catch{}saveStatus('All changes saved','saved');}
    const query=project.preview?'template='+encodeURIComponent(project.id.slice(5)):'project='+encodeURIComponent(project.id);document.getElementById('switch-2d').href=`?page=routing&${query}`;document.getElementById('switch-3d').href=`?page=workspace&${query}`;window.history.replaceState(null,'',`?page=${mode}&${query}`);
    editor=mountEditor(container,{graph,catalog:state.catalog,onChange:next=>{changed(next);if(selected)renderInspector();},onSelect:onCanvasSelect});renderConnections();renderInspector();syncButtons();
    if(!project.preview){let draft;try{draft=JSON.parse(sessionStorage.getItem(draftKey())??'null');}catch{draft=null;}if(draft?.graph&&JSON.stringify(draft.graph)!==JSON.stringify(graph)){const restore=await confirmAction('Recover unsaved changes',`This tab has a local draft of “${project.name}”. Restore it into the editor?${draft.revision!==project.revision?' The saved project has changed since this draft. Export a backup before overwriting work.':''}`,'Restore Draft');if(restore)apply(draft.graph);else try{sessionStorage.removeItem(draftKey());}catch{}}}
      }catch(error){if(project)projectSelect.value=project.id;throw error;}finally{loading=false;projectSelect.disabled=false;layout.inert=false;panelBody.inert=false;}
  }
  function manualConnect(){
    if(project.preview){editableCopy();return;}
    const devices=graph.devices.filter(d=>state.catalog.find(def=>def.id===d.definitionId)?.ports.length);
    if(devices.length<2){toast('Add at least two devices with ports first.');return;}
    const options=devices.map(d=>`<option value="${esc(d.id)}">${esc(d.label)}</option>`).join('');const body=modal('Connect equipment',`<form><div class="field-row"><div class="field"><label for="connect-source">Source device</label><select id="connect-source">${options}</select></div><div class="field"><label for="connect-source-port">Source port</label><select id="connect-source-port"></select></div></div><div class="field-row"><div class="field"><label for="connect-target">Destination device</label><select id="connect-target">${options}</select></div><div class="field"><label for="connect-target-port">Destination port</label><select id="connect-target-port"></select></div></div><div class="field-row"><div class="field"><label for="connect-type">Cable type</label><select id="connect-type">${['HDMI','USB','XLR','Ethernet','TRS','Power','Custom'].map(t=>`<option>${t}</option>`).join('')}</select></div><div class="field"><label for="connect-length">Nominal length (m)</label><input id="connect-length" type="number" min="0.01" max="100000" step="any" placeholder="Unknown"></div></div><div id="connect-validation" class="validation-box"></div><div class="modal-actions"><button class="button primary" type="submit">${icon('cable')}Add Connection</button></div></form>`);body.querySelector('#connect-target').value=devices[1].id;
    const fillPorts=end=>{const device=devices.find(d=>d.id===body.querySelector(`#connect-${end}`).value);const ports=state.catalog.find(d=>d.id===device.definitionId).ports;const select=body.querySelector(`#connect-${end}-port`);select.innerHTML=ports.map(p=>`<option value="${esc(p.id)}">${esc(p.label)} · ${esc(p.connector)} · ${esc(p.direction)}</option>`).join('');select.value=(ports.find(p=>p.direction===(end==='source'?'out':'in'))??ports[0]).id;};
    const makeCable=()=>{const lenVal=body.querySelector('#connect-length').value.trim();const lenNum=Number(lenVal);const len=(lenVal!==''&&!isNaN(lenNum)&&lenNum>0&&lenNum<=100000)?lenNum:null;return {id:uid('cable'),label:`Cable ${graph.cables.length+1}`,type:body.querySelector('#connect-type').value,sourceDeviceId:body.querySelector('#connect-source').value,sourcePortId:body.querySelector('#connect-source-port').value,targetDeviceId:body.querySelector('#connect-target').value,targetPortId:body.querySelector('#connect-target-port').value,length:len,color:'#22d3ee',notes:''};};
    const validate=()=>{const result=validateConnection(makeCable(),graph,state.catalog);body.querySelector('#connect-validation').innerHTML=badge(result.status)+result.reasons.slice(0,4).map(r=>`<p>${esc(r)}</p>`).join('');};
    ['source','target'].forEach(end=>{fillPorts(end);body.querySelector(`#connect-${end}`).onchange=()=>{fillPorts(end);validate();};});body.querySelectorAll('select,input').forEach(input=>input.addEventListener('change',validate));validate();body.querySelector('form').onsubmit=e=>{e.preventDefault();const cable=makeCable();if(cable.sourceDeviceId===cable.targetDeviceId&&cable.sourcePortId===cable.targetPortId){formError(e.currentTarget,new Error('Choose two distinct ports.'));return;}const next=structuredClone(graph);next.cables.push(cable);apply(next);setSelected({type:'cable',id:cable.id});closeModal();};
  }
  function autoCalcLengths(){
    if(project.preview){editableCopy();return;}
    if(!graph.cables.length){toast('No cables in this project.');return;}
    const next=structuredClone(graph);
    next.cables.forEach(c=>{c.routeEstimate=estimateRoute(c,next);});
    apply(next);toast('Route estimates recorded with 15% slack. Nominal cable lengths are preserved.');
  }

  let isSimulating=false,severedCables=new Set();
  container.addEventListener('rt:simulate-cut',e=>{
    const {cableId,severed}=e.detail;
    if(severed)severedCables.add(cableId);else severedCables.delete(cableId);
    updateSimulation();
  });
  function toggleSimulate(){
    isSimulating=!isSimulating;document.getElementById('toggle-simulate')?.classList.toggle('selected',isSimulating);
    container.classList.toggle('is-simulating',isSimulating);
    if(!isSimulating)severedCables.clear();
    toast(isSimulating?'Connection preview: click a cable to mark an interruption. This is a diagram illustration.':'Connection preview stopped.');
    updateSimulation();
  }
  function updateSimulation(){
    container.querySelectorAll('.rt-cable[data-cable],path[data-cable]').forEach(p=>{
      const cut=severedCables.has(p.dataset.cable);p.classList.toggle('is-severed',cut);p.classList.toggle('rt-cable-severed',cut);p.classList.toggle('cable-cut',cut);
    });
    if(isSimulating&&severedCables.size)toast(`${severedCables.size} connection(s) marked interrupted. Device processing and failover are not modeled.`);
  }

  let isNoc=false;
  function refreshWorkspaceInfo(){
    const hud=document.getElementById('rt-noc-hud');
    if(hud&&graph)hud.innerHTML=`${icon('folder')}<strong>Project overview</strong><span>${graph.devices.length} devices</span><span>${graph.cables.length} cables</span><span>${project.preview?'Example':`Revision ${project.revision}`}</span>`;
  }
  function toggleNoc(){
    isNoc=!isNoc;document.getElementById('toggle-noc')?.classList.toggle('selected',isNoc);
    if(isNoc){const hud=document.createElement('div');hud.id='rt-noc-hud';hud.className='rt-noc-hud';container.append(hud);refreshWorkspaceInfo();}
    else document.getElementById('rt-noc-hud')?.remove();
  }

  function openStudioAssistant(){
    const proposed=connectionCandidates(graph,state.catalog);
    const checks=graph.cables.map(c=>({c,result:validateConnection(c,graph,state.catalog)}));
    const body=modal('Connection review',`
      <p>Checks use the declared port direction, connector and signal. Review unknown capabilities against your equipment documentation.</p>
      <div class="segmented review-tabs"><button class="selected" data-review="checks">Current connections (${checks.length})</button><button data-review="drafts">Suggested drafts (${proposed.length})</button></div>
      <div id="review-checks">${checks.map(({c,result})=>`<div class="review-card">${badge(result.status)}<strong>${esc(c.label)}</strong>${result.reasons.map(reason=>`<p>${esc(reason)}</p>`).join('')}</div>`).join('')||'<p class="muted">No connections to check yet.</p>'}</div>
      <div id="review-drafts" hidden><p>These are possible pairings of unused ports. Select the connections you intend to make; cable lengths remain unknown.</p>${proposed.map((p,i)=>`<label class="review-card review-option"><input type="checkbox" data-candidate="${i}" ${project.preview?'disabled':''}><span><strong>${esc(p.sourceLabel)} → ${esc(p.targetLabel)}</strong><small>${esc(p.sourcePort)} → ${esc(p.targetPort)} · ${esc(p.cable.type)}</small>${badge(p.check.status)}</span></label>`).join('')||'<p>No additional pairings were found using the declared port data.</p>'}${proposed.length?`<div class="modal-actions"><button class="button primary" id="apply-drafts" ${project.preview?'disabled':''}>Add Selected Drafts</button></div>`:''}${project.preview?'<p class="form-hint">Save an editable copy to add connections.</p>':''}</div>`);
    body.querySelectorAll('[data-review]').forEach(button=>button.onclick=()=>{body.querySelectorAll('[data-review]').forEach(b=>b.classList.toggle('selected',b===button));body.querySelector('#review-checks').hidden=button.dataset.review!=='checks';body.querySelector('#review-drafts').hidden=button.dataset.review!=='drafts';});
    body.querySelector('#apply-drafts')?.addEventListener('click',()=>{
      const chosen=[...body.querySelectorAll('[data-candidate]:checked')].map(input=>proposed[Number(input.dataset.candidate)]);
      if(!chosen.length){toast('Select at least one connection draft.');return;}
      const next=structuredClone(graph);chosen.forEach(({cable})=>next.cables.push({...cable,id:uid('cable')}));
      apply(next);closeModal();toast(`${chosen.length} connection draft(s) added for review.`);
    });
  }

  function openRackPlanner(){
    const existing=graph.rack??{capacity:21,assignments:[]};
    const devices=graph.devices.filter(d=>state.catalog.find(x=>x.id===d.definitionId)?.kind!=='rack');
    const body=modal('Rack layout',`<p>Choose installed equipment and enter its rack height. U1 is the bottom slot. Dimensions must be checked against the actual rack and mounting hardware.</p>
      <form id="rack-form"><div class="field"><label for="rack-capacity">Rack capacity (U)</label><input id="rack-capacity" type="number" min="1" max="60" step="1" required value="${existing.capacity}"></div>
      <div class="rack-planner-grid"><div class="table-scroll"><table><thead><tr><th>Install</th><th>Device</th><th>Start U</th><th>Height U</th></tr></thead><tbody>${devices.map(d=>{const item=existing.assignments.find(a=>a.deviceId===d.id);return `<tr data-rack-device="${esc(d.id)}"><td><input type="checkbox" aria-label="Install ${esc(d.label)}" ${item?'checked':''}></td><td>${esc(d.label)}</td><td><input data-start type="number" min="1" max="60" step="1" aria-label="Start U for ${esc(d.label)}" value="${item?.startU??''}" placeholder="U"></td><td><input data-units type="number" min="1" max="60" step="1" aria-label="Height U for ${esc(d.label)}" value="${item?.units??''}" placeholder="Unknown"></td></tr>`;}).join('')}</tbody></table></div><div id="rack-elevation" class="rack-elevation"></div></div><p id="rack-errors" class="form-error" role="alert" hidden></p><div class="modal-actions"><button type="button" class="button secondary" id="pack-rack">Arrange Selected</button><button type="submit" class="button primary" ${project.preview?'disabled':''}>Save Rack Layout</button></div>${project.preview?'<p>Save an editable project copy before changing the rack.</p>':''}</form>`);
    document.getElementById('app-dialog').classList.add('wide');
    const read=()=>({capacity:Number(body.querySelector('#rack-capacity').value),assignments:[...body.querySelectorAll('[data-rack-device]')].filter(row=>row.querySelector('input[type=checkbox]').checked).map(row=>({deviceId:row.dataset.rackDevice,startU:Number(row.querySelector('[data-start]').value),units:Number(row.querySelector('[data-units]').value)}))});
    const render=()=>{const rack=read(),errors=rackErrors(rack,graph.devices),error=body.querySelector('#rack-errors');error.hidden=!errors.length;error.textContent=errors.join(' ');body.querySelector('#rack-elevation').innerHTML=Array.from({length:Math.min(60,Math.max(0,rack.capacity||0))},(_,i)=>{const u=rack.capacity-i,item=rack.assignments.find(a=>u>=a.startU&&u<a.startU+a.units);return `<div class="rack-slot ${item?'occupied':''}"><span>U${u}</span><strong>${item?esc(graph.devices.find(d=>d.id===item.deviceId)?.label??'Missing device'):'—'}</strong></div>`;}).join('');return errors;};
    body.querySelector('#rack-form').oninput=render;
    body.querySelector('#pack-rack').onclick=()=>{let slot=1;body.querySelectorAll('[data-rack-device]').forEach(row=>{if(row.querySelector('input[type=checkbox]').checked){const units=Number(row.querySelector('[data-units]').value);row.querySelector('[data-start]').value=slot;if(Number.isInteger(units)&&units>0)slot+=units;}});render();};
    body.querySelector('#rack-form').onsubmit=async e=>{e.preventDefault();if(project.preview||render().length)return;const next=structuredClone(graph);next.rack=read();apply(next);try{await flush();closeModal();toast('Rack layout saved.');}catch(error){formError(e.currentTarget,error);}};
    if(project.preview)body.querySelectorAll('input,button').forEach(input=>input.disabled=true);
    render();
  }

  function undo(){if(!history.length||project.preview)return;future.push(structuredClone(graph));apply(history.pop(),false);syncButtons();}
  function redo(){if(!future.length||project.preview)return;history.push(structuredClone(graph));apply(future.pop(),false);syncButtons();}
  document.getElementById('undo').onclick=undo;document.getElementById('redo').onclick=redo;document.getElementById('save-project').onclick=saveClicked;document.getElementById('fit-view').onclick=()=>editor?.fit();document.getElementById('clear-selection').onclick=()=>setSelected(null);document.getElementById('manual-connect').onclick=manualConnect;
  document.getElementById('auto-calc-lengths')?.addEventListener('click',autoCalcLengths);
  document.getElementById('toggle-simulate')?.addEventListener('click',toggleSimulate);
  document.getElementById('toggle-noc')?.addEventListener('click',toggleNoc);
  document.getElementById('studio-assistant')?.addEventListener('click',openStudioAssistant);
  document.getElementById('switch-rack')?.addEventListener('click',openRackPlanner);
  document.getElementById('connection-rows').onclick=e=>{
    const row=e.target.closest('[data-cable]');
    if(row){
      if(isSimulating){
        const cid=row.dataset.cable;
        if(severedCables.has(cid))severedCables.delete(cid);else severedCables.add(cid);
        updateSimulation();
      }else setSelected({type:'cable',id:row.dataset.cable});
    }
  };
  document.getElementById('asset-search').oninput=renderAssets;document.getElementById('asset-category').innerHTML='<option value="all">All categories</option>'+state.categories.map(c=>`<option>${esc(c)}</option>`).join('');document.getElementById('asset-category').onchange=renderAssets;document.getElementById('asset-list').onclick=e=>{const item=e.target.closest('[data-add]');if(item)addDevice(item.dataset.add);};document.getElementById('asset-list').ondragstart=e=>{const item=e.target.closest('[data-add]');if(item){e.dataTransfer.setData('application/json',JSON.stringify({definitionId:item.dataset.add}));e.dataTransfer.effectAllowed='copy';}};
  document.getElementById('workspace-export').onclick=async()=>{if(project.preview){await editableCopy();return;}try{await flush();const body=modal('Export this workspace',`<p>Download the current view or open all document exports.</p><div class="button-row"><button class="button primary" id="download-viewport">${icon('download')}${mode==='workspace'?'3D Snapshot · PNG':'Routing Diagram · SVG'}</button><a class="button secondary" href="?page=exports&project=${encodeURIComponent(project.id)}">More Export Formats ${icon('arrow')}</a></div>`);body.querySelector('#download-viewport').onclick=async()=>{try{const snapshot=editor?.snapshot?.();if(!snapshot)throw new Error('Snapshot unavailable. Open the editor in a WebGL-capable browser.');if(mode==='workspace'){const response=await fetch(snapshot);downloadBlob(await response.blob(),project.name+'-3d.png');}else downloadBlob(snapshot,project.name+'-diagram.svg','image/svg+xml');toast('Snapshot downloaded.');closeModal();}catch(error){toast(error.message,'error');}};}catch(error){toast(error.message,'error');}};
  document.querySelector('.tools-popover').addEventListener('click',e=>{if(e.target.closest('button'))document.querySelector('.tools-menu').open=false;});
  document.addEventListener('click',e=>{if(!e.target.closest('.tools-menu'))document.querySelector('.tools-menu').open=false;});
  document.addEventListener('keydown',e=>{const tools=document.querySelector('.tools-menu');if(e.key==='Escape'&&tools.open){tools.open=false;tools.querySelector('summary').focus();}});
  projectSelect.innerHTML=documentProjects().map(p=>`<option value="${esc(p.id)}">${p.preview?'Example · ':''}${esc(p.name)}</option>`).join('');projectSelect.onchange=()=>load(projectSelect.value).catch(e=>toast(e.message,'error'));renderAssets();
  document.addEventListener('keydown',e=>{if(document.activeElement?.matches('input,textarea,select')||document.getElementById('app-dialog').open)return;if(e.ctrlKey||e.metaKey){if(e.key.toLowerCase()==='z'){e.preventDefault();e.stopPropagation();e.shiftKey?redo():undo();}else if(e.key.toLowerCase()==='s'){e.preventDefault();saveClicked();}}});
  window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue='';}});
  document.addEventListener('click',async e=>{const link=e.target.closest('a[href]');if(!link||!dirty||e.defaultPrevented||e.metaKey||e.ctrlKey||e.shiftKey||e.button!==0||link.target==='_blank'||link.hasAttribute('download'))return;const url=new URL(link.href);if(url.origin!==location.origin||url.href===location.href||url.hash&&url.pathname===location.pathname&&url.search===location.search)return;e.preventDefault();try{await flush();location.href=link.href;}catch(error){toast('Navigation paused: save or recover your changes first.','error');}},true);
  document.addEventListener('rt:catalog',()=>{renderAssets();editor?.destroy();editor=mountEditor(container,{graph,catalog:state.catalog,onChange:changed,onSelect:onCanvasSelect});renderInspector();});
  window.RT_WORKSPACE={addDevice,flush,getGraph:()=>structuredClone(graph),getProject:()=>project};
  const params=new URLSearchParams(location.search);const requested=params.get('project')||(params.get('template')?'demo:'+params.get('template'):null);const choices=documentProjects();const initial=choices.some(p=>p.id===requested)?requested:choices.some(p=>p.id===localStorage.getItem('rt-last-project'))?localStorage.getItem('rt-last-project'):state.projects[0]?.id??'demo:hybrid-av-studio';await load(initial);
}
