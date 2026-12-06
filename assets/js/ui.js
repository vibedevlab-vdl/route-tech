import {escapeHtml as esc} from './domain.js';
import {equipmentArt} from './equipment-art.js';
export {esc};
const paths={plus:'M12 5v14M5 12h14',arrow:'M4 12h16m-6-6 6 6-6 6',close:'m6 6 12 12M6 18 18 6',check:'m4 12 5 5L20 6',folder:'M3 7V5h7l2 3h9v13H3z',box:'m12 3 9 5v9l-9 5-9-5V8zM3 8l9 5 9-5M12 13v9',route:'M3 3h6v6H3zM15 15h6v6h-6zM9 6h6a3 3 0 0 1 0 6H9a3 3 0 0 0 0 6h6',library:'M3 4h7v7H3zM14 3h7v8h-7zM3 15h7v6H3zM14 15h7v6h-7z',camera:'M3 7h5l2-3h4l2 3h5v13H3zM16 13a4 4 0 1 1-8 0 4 4 0 0 1 8 0',monitor:'M2 3h20v14H2zM12 17v4M7 21h10',mic:'M9 5a3 3 0 0 1 6 0v7a3 3 0 0 1-6 0zM5 10v2a7 7 0 0 0 14 0v-2M12 19v3M8 22h8',cable:'M6 3v4m4-4v4M4 7h8v3a4 4 0 0 1-8 0zM8 14v2a5 5 0 0 0 10 0v-2M16 14h4v-4h-4z',copy:'M8 8h13v13H8zM16 8V3H3v13h5',trash:'M3 6h18M8 6V3h8v3M5 6l1 15h12l1-15M10 10v7M14 10v7',edit:'m15 3 6 6-12 12H3v-6zM12 6l6 6',download:'M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5',upload:'M12 16V4m-5 5 5-5 5 5M4 16v5h16v-5',alert:'m12 3 10 18H2zM12 9v5M12 17h.01',user:'M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0M4 22v-3a8 8 0 0 1 16 0v3',shield:'m12 2 9 4v6c0 5-9 10-9 10S3 17 3 12V6zM8 12l3 3 5-6',logout:'M9 3H3v18h6M9 12h12m-5-5 5 5-5 5',spark:'m12 2 3 7 7 3-7 3-3 7-3-7-7-3 7-3z',clock:'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0M12 7v5l3 2',play:'m7 3 14 9L7 21z',search:'M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0m-1 6 5 5',list:'M5 4h14v18H5zM9 9h6M9 13h6M9 17h4',tag:'M12 2H2v10l9 9 9-9-9-9zM7 7h.01',file:'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M16 13H8M16 17H8',server:'M2 2h20v8H2zM2 14h20v8H2zM6 6h.01M6 18h.01',truck:'M1 3h15v13H1zM16 8h4l3 3v5h-7zM5.5 19a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5zM18.5 19a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z',activity:'M22 12h-4l-3 9L9 3l-3 9H2',zap:'M13 2 3 14h9l-1 8 10-12h-9l1-8z',phone:'M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z'};
export const icon=(name,cls='')=>`<svg class="icon ${esc(cls)}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${paths[name]??paths.box}"/></svg>`;
export const kindIcon=kind=>({camera:'camera',computer:'monitor',monitor:'monitor',microphone:'mic',cable:'cable',adapter:'cable',hub:'cable',network:'route',router:'route',mixer:'library',switcher:'library',capture:'cable',splitter:'route',light:'spark'}[kind]??'box');
export const verificationLabel=value=>({verified:'Verified',user:'User supplied',unknown:'Needs verification',valid:'Valid',warning:'Warning',incompatible:'Incompatible'}[value]??'Unknown');
export const badge=value=>`<span class="badge ${esc(value)}">${esc(verificationLabel(value))}</span>`;
const normalizeRasterPath=path=>{
  if(typeof path!=='string')return '';
  const p=path.trim().replace(/^\.\//,'');
  if(!p.includes('..')&&!p.includes('equipment-sheet.png')){
    if(/^assets\/(?:images|art|equipment|generated)\/[A-Za-z0-9_./-]+\.(?:png|jpe?g|webp|avif)$/i.test(p))return p;
    if(/^(?:images|art|equipment|generated)\/[A-Za-z0-9_./-]+\.(?:png|jpe?g|webp|avif)$/i.test(p))return 'assets/'+p;
  }
  return '';
};
export function deviceArt(device={},extra=''){
  const name=device?.name??'';
  const rawImage=String(device?.image??'').trim();
  const kind=device?.kind??'';
  const isUpload=rawImage.startsWith('api/index.php?route=media/');
  const safeLocal=normalizeRasterPath(rawImage);

  let imgSrc='';
  let isCustom=false;

  if(isUpload){
    imgSrc=rawImage;
    isCustom=true;
  }else if(safeLocal){
    imgSrc=safeLocal;
  }else{
    let art='';
    try{
      art=typeof equipmentArt==='function'?String(equipmentArt(device)??'').trim():'';
    }catch{
      art='';
    }
    const safeArt=normalizeRasterPath(art);
    if(safeArt)imgSrc=safeArt;
  }

  if(imgSrc){
    const label=`${esc(name)}${isCustom?'':' — generic illustrative model'}`;
    return `<div class="product-art generic ${esc(extra)}" role="img" aria-label="${label}"><img src="${esc(imgSrc)}" alt="${esc(name)}" loading="lazy"></div>`;
  }

  const photos=['camera','switcher','capture','hub','microphone','mixer'];
  const photoIndex=photos.indexOf(kind);
  const photo=photoIndex>=0;

  if(photo){
    // The inner viewport crops one square tile; the outer viewport scales it uniformly.
    const illustration=`<svg class="equipment-illustration" viewBox="0 0 1 1" preserveAspectRatio="xMidYMid meet" aria-hidden="true" focusable="false"><svg width="1" height="1" viewBox="${photoIndex%3} ${Math.floor(photoIndex/3)} 1 1" overflow="hidden"><image href="assets/images/equipment-sheet.png" width="3" height="2"/></svg></svg>`;
    return `<div class="product-art photo art-${esc(kind)} ${esc(extra)}" role="img" aria-label="${esc(name)} — generic illustrative model">${illustration}</div>`;
  }

  return `<div class="product-art generic ${esc(extra)}" role="img" aria-label="${esc(name)} — generic illustrative model">${icon(kindIcon(kind))}</div>`;
}
export function equipmentCard(d,full=false){const brandHtml=d.brand?`<span class="product-brand">${esc(d.brand)}</span>`:'';const portCount=d.ports?d.ports.length:0;return `<button class="equipment-card" data-device="${esc(d.id)}">${deviceArt(d)}<div class="product-info">${brandHtml}<strong>${esc(d.name)}</strong><span>${esc(d.category)}</span></div><div class="product-card-meta"><span class="muted">${portCount} ports</span>${badge(d.verification)}</div></button>`;}
export const relativeTime=value=>{const minutes=Math.round((Date.now()-new Date(value).getTime())/60000);if(!Number.isFinite(minutes))return '';if(minutes<1)return 'Just now';if(minutes<60)return `${minutes}m ago`;if(minutes<1440)return `${Math.floor(minutes/60)}h ago`;return `${Math.floor(minutes/1440)}d ago`;};
export const formatDate=value=>new Date(value).toLocaleString(undefined,{dateStyle:'medium',timeStyle:'short'});
export function toast(message,type='success'){const el=document.createElement('div');el.className=`toast ${type}`;el.innerHTML=icon(type==='error'?'alert':'check')+`<span>${esc(message)}</span>`;document.getElementById('toast-stack').append(el);setTimeout(()=>el.remove(),type==='error'?9000:4300);}
const dialog=document.getElementById('app-dialog');
export function modal(title,body,wide=false){document.getElementById('modal-title').textContent=title;document.getElementById('modal-body').innerHTML=body;dialog.classList.toggle('wide',wide);if(!dialog.open)dialog.showModal();return document.getElementById('modal-body');}
export function closeModal(){if(dialog.dataset.authPending!=='true')dialog.close();}
dialog.addEventListener('cancel',event=>{if(dialog.dataset.authPending==='true')event.preventDefault();});
document.getElementById('modal-close').addEventListener('click',closeModal);
dialog.addEventListener('click',event=>{if(event.target===dialog){const r=dialog.getBoundingClientRect();if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom)closeModal();}});
export function formError(form,error){let box=form.querySelector('.form-error');if(!box){box=document.createElement('div');box.className='form-error';box.setAttribute('role','alert');form.prepend(box);}box.textContent=error.message??String(error);}
export function busy(button,active){if(!button)return;if(active){button.dataset.text=button.innerHTML;button.disabled=true;button.textContent='Please wait…';}else{button.disabled=false;if(button.dataset.text)button.innerHTML=button.dataset.text;}}
export function confirmAction(title,message,actionLabel='Delete'){return new Promise(resolve=>{const body=modal(title,`<p>${esc(message)}</p><div class="modal-actions"><button class="button secondary" id="confirm-cancel">Cancel</button><button class="button danger" id="confirm-yes">${esc(actionLabel)}</button></div>`);let decided=false;const finish=value=>{if(decided)return;decided=true;dialog.removeEventListener('close',onClose);closeModal();resolve(value);};const onClose=()=>finish(false);dialog.addEventListener('close',onClose,{once:true});body.querySelector('#confirm-cancel').onclick=()=>finish(false);body.querySelector('#confirm-yes').onclick=()=>finish(true);});}
export const emptyState=(title,description,action='')=>`<div class="empty-state"><span class="feature-icon">${icon('folder')}</span><h2>${esc(title)}</h2><p>${esc(description)}</p>${action}</div>`;
export function projectPreview(project){const devices=project.graph?.devices??[];if(!devices.length)return icon('folder');const shown=devices.slice(0,5);return `<svg viewBox="0 0 360 110" aria-hidden="true">${shown.slice(1).map((_,i)=>`<path d="M${50+i*65} 51 C${90+i*65} 51 ${70+i*65} 69 ${105+i*65} 69" fill="none" stroke="${['#7e79ea','#23b9ce','#bd8a51'][i%3]}" stroke-width="1.5"/>`).join('')}${shown.map((d,i)=>`<rect x="${13+i*67}" y="${25+(i%2)*15}" width="57" height="40" rx="5" fill="#1a3050" stroke="#4c6386"/><rect x="${21+i*67}" y="${34+(i%2)*15}" width="20" height="4" rx="1" fill="#8497bf"/><path d="M${21+i*67} ${46+(i%2)*15}h33" stroke="#3e5476"/><circle cx="${66+i*67}" cy="${51+(i%2)*15}" r="2" fill="#38bacc"/>`).join('')}</svg>`;}
export function downloadBlob(content,name,type){const blob=content instanceof Blob?content:new Blob([content],{type});const url=URL.createObjectURL(blob);const a=document.createElement('a');a.href=url;a.download=name;document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),2000);}
