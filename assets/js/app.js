import {googleSignInMarkup,mountGoogleSignIn} from './google-auth.js';
import {initNavigation,initSearch} from './shell.js';
import {initWorkspacePanels} from './workspace-panels.js';
import {api,state,bootstrap,refreshProjects} from './api.js';
import {esc,icon,modal,closeModal,toast,formError,busy} from './ui.js';
import {showDevice,editDevice,initLibrary} from './catalog.js';
import {initDashboard,initProjects,newProject,importProject,initDocuments,initSettings,initAdmin} from './pages.js';

export async function requireAuth(){if(state.user)return true;return showAuth('login');}
export function showAuth(mode='login'){
  return new Promise(resolve=>{
    let finished=false;const dialog=document.getElementById('app-dialog');
    const onClose=()=>{if(!finished){finished=true;resolve(false);}};
    dialog.addEventListener('close',onClose,{once:true});
    const setPending=pending=>{
      dialog.dataset.authPending=String(pending);
      document.getElementById('modal-close').disabled=pending;
      dialog.querySelectorAll('#modal-body button,#modal-body input').forEach(el=>{
        if(pending){el.dataset.authWasDisabled=String(el.disabled);el.disabled=true;}
        else if(el.dataset.authWasDisabled!==undefined){el.disabled=el.dataset.authWasDisabled==='true';delete el.dataset.authWasDisabled;}
      });
      dialog.querySelector('#google-auth')?.toggleAttribute('inert',pending);
    };
    const success=async(result,message)=>{
      state.user=result.user;await bootstrap();updateAccount();finished=true;
      dialog.removeEventListener('close',onClose);setPending(false);closeModal();
      toast(message);document.dispatchEvent(new CustomEvent('rt:auth'));resolve(true);
    };
    const link=email=>{
      const body=modal('Connect your Google account',`<p>An account already exists for <strong>${esc(email)}</strong>. Confirm your RouteTech password to keep your existing projects and connect Google.</p><form id="google-link-form"><div class="field"><label for="google-link-password">RouteTech password</label><input id="google-link-password" name="password" type="password" autocomplete="current-password" required maxlength="72"></div><p class="form-hint">Enter your RouteTech password here. Google never asks for its password inside this app.</p><div class="modal-actions"><button class="button secondary" type="button" id="google-link-back">Back to sign in</button><button class="button primary" type="submit">Confirm & Connect</button></div></form>`);
      body.querySelector('#google-link-password').focus();
      body.querySelector('#google-link-back').onclick=render;
      body.querySelector('form').onsubmit=async event=>{
        event.preventDefault();const form=event.currentTarget,password=form.elements.password.value;setPending(true);
        try{await success(await api('auth/google/link','POST',{password}),'Google connected. Your projects are ready.');}
        catch(error){formError(form,error);}finally{setPending(false);}
      };
    };
    const render=()=>{
      const register=mode==='register';
      const body=modal(register?'Create your workspace':'Welcome back',`<p>${register?'A place for every device, connection, and great idea.':'Sign in to your RouteTech workspace.'}</p>${googleSignInMarkup()}<div class="auth-tabs"><button data-mode="login" class="${!register?'active':''}">Sign in</button><button data-mode="register" class="${register?'active':''}">Create account</button></div><form id="auth-form">${register?'<div class="field"><label for="auth-name">Your name</label><input id="auth-name" name="name" autocomplete="name" required maxlength="80" placeholder="Alex Morgan"></div>':''}<div class="field"><label for="auth-email">Email address</label><input id="auth-email" name="email" type="email" autocomplete="email" required placeholder="you@example.com"></div><div class="field"><label for="auth-password">Password</label><input id="auth-password" name="password" type="password" autocomplete="${register?'new-password':'current-password'}" required ${register?'minlength="10"':''} placeholder="${register?'At least 10 characters':'Your password'}"></div>${register&&state.adminAvailable?'<p class="form-hint">This is the first account on this installation. It will manage the shared catalog as administrator.</p>':''}<button class="button primary full-width" type="submit">${register?'Create Account':'Sign In'} ${icon('arrow')}</button></form>`);
      body.querySelectorAll('[data-mode]').forEach(button=>button.onclick=()=>{mode=button.dataset.mode;render();});
      mountGoogleSignIn(body.querySelector('#google-auth'),{onSuccess:success,onLink:link,setPending});
      body.querySelector('#auth-form').onsubmit=async event=>{
        event.preventDefault();const form=event.currentTarget,values=Object.fromEntries(new FormData(form));setPending(true);
        try{await success(await api(`auth/${mode}`,'POST',values),register?'Your workspace is ready.':'Welcome back.');}
        catch(error){formError(form,error);}finally{setPending(false);}
      };
    };
    render();
  });
}

export function updateAccount(){const name=state.user?.name??'Your workspace';const initials=state.user?state.user.name.trim().split(/\s+/).slice(0,2).map(n=>n[0]).join('').toUpperCase():'RT';document.getElementById('account-name').textContent=name;document.getElementById('account-caption').textContent=state.user?(state.user.role==='admin'?'Administrator':'Personal workspace'):'Sign in to save projects';document.getElementById('account-button').textContent=initials;document.getElementById('account-button').setAttribute('aria-label',state.user?initials+' — Account: '+name:'RT — Sign in or create an account');document.getElementById('account-button').dataset.tooltip=state.user?name:'Sign in';document.getElementById('sidebar-initials').textContent=initials;document.querySelector('.admin-nav').hidden=state.user?.role!=='admin';document.querySelectorAll('[data-brand]').forEach(el=>el.textContent=state.settings.brand??'RouteTech');document.querySelector('.notification-dot').hidden=!state.catalog.some(d=>d.verification==='unknown');}
function account(){if(!state.user){showAuth();return;}const body=modal('Your account',`<div class="button-row"><span class="avatar">${esc(state.user.name.slice(0,2).toUpperCase())}</span><div><strong>${esc(state.user.name)}</strong><p style="margin:2px 0">${esc(state.user.email)}</p></div></div><hr><div class="button-row"><a href="?page=settings" class="button secondary">Account Settings</a>${state.user.role==='admin'?'<a href="?page=admin" class="button secondary">Admin & Catalog</a>':''}<button class="button secondary" id="logout">${icon('logout')}Sign Out</button></div>`);body.querySelector('#logout').onclick=async()=>{try{if(window.RT_WORKSPACE?.flush)await window.RT_WORKSPACE.flush();await api('auth/logout','POST');location.href='./';}catch(e){toast(e.message,'error');}};}
document.getElementById('account-button').onclick=account;document.getElementById('sidebar-account').onclick=account;
document.getElementById('notifications').onclick=()=>{const unknown=state.catalog.filter(d=>d.verification==='unknown').length;modal('Workspace updates',`<div class="notification-item"><strong>${unknown} equipment definitions need verification</strong><p>Review generic port capabilities against the actual equipment before installation.</p><a class="text-link" href="?page=library">Review equipment ${icon('arrow')}</a></div><div class="notification-item"><strong>${state.templates.length} editable project templates</strong><p>Start with a working capture, podcast, studio, display, or network diagram.</p><a class="text-link" href="?page=projects#templates">Browse templates ${icon('arrow')}</a></div>${state.user?`<div class="notification-item"><strong>${state.projects.length} private projects saved</strong><p>Your projects are available in this account.</p></div>`:''}`);};
initNavigation();
if(document.body.classList.contains('workspace-focus'))initWorkspacePanels();
document.addEventListener('click',async e=>{const device=e.target.closest('[data-device]');if(device){document.getElementById('search-results').hidden=true;showDevice(device.dataset.device);return;}const action=e.target.closest('[data-action]');if(!action)return;try{switch(action.dataset.action){case'new-project':await newProject();break;case'template':document.getElementById('search-results').hidden=true;await newProject(action.dataset.template);break;case'import':await importProject();break;case'custom-device':await editDevice();break;case'login':await showAuth();break;}}catch(error){toast(error.message,'error');}});

async function start(){try{await bootstrap();updateAccount();initSearch();const page=window.RT_PAGE;if(page==='dashboard')initDashboard();else if(page==='projects')initProjects();else if(page==='library')initLibrary();else if(page==='routing'||page==='workspace'){const {initWorkspace}=await import('./workspace.js');await initWorkspace(page);}else if(page==='bom'||page==='exports')initDocuments(page);else if(page==='settings')initSettings();else if(page==='admin')await initAdmin();}catch(error){toast(error.message,'error');if(document.body.classList.contains('workspace-focus')){document.getElementById('workspace-project-name').textContent='Project unavailable';const status=document.getElementById('save-status');status.textContent='Unable to load';status.classList.add('failed');}const main=document.getElementById('main');const notice=document.createElement('div');notice.className='form-error';notice.setAttribute('role','alert');notice.innerHTML=`Unable to load workspace data. ${esc(error.message)} <button class="text-button" onclick="location.reload()">Retry</button>`;main.prepend(notice);}}
document.addEventListener('rt:auth',()=>{if(window.RT_PAGE==='dashboard')initDashboard();if(window.RT_PAGE==='projects')initProjects();if(window.RT_PAGE==='library')initLibrary();if(window.RT_PAGE==='settings')initSettings();});
start();
