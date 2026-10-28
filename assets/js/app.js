import {initNavigation,initSearch} from './shell.js';
import {api,state,bootstrap,refreshProjects} from './api.js';
import {esc,icon,modal,closeModal,toast,formError,busy} from './ui.js';
import {showDevice,editDevice,initLibrary} from './catalog.js';
import {initDashboard,initProjects,newProject,importProject,initDocuments,initSettings,initAdmin} from './pages.js';

export async function requireAuth(){if(state.user)return true;return showAuth('login');}
export function showAuth(mode='login'){
  return new Promise(resolve=>{
    let finished=false;const dialog=document.getElementById('app-dialog');
    const onClose=()=>{if(!finished){finished=true;resolve(false);}};dialog.addEventListener('close',onClose,{once:true});
    const render=()=>{
      const register=mode==='register';
      const body=modal(register?'Create your workspace':'Welcome back',`
        <p>${register?'A place for every device, connection, and great idea.':'Sign in to your RouteTech workspace.'}</p>
        <button type="button" class="google-sign-in-btn" id="google-auth-btn">
          <svg class="google-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
          </svg>
          <span>${register?'Sign up with Google':'Sign in with Google'}</span>
        </button>
        <div class="auth-divider"><span>or continue with email</span></div>
        <div class="auth-tabs">
          <button data-mode="login" class="${!register?'active':''}">Sign in</button>
          <button data-mode="register" class="${register?'active':''}">Create account</button>
        </div>
        <form id="auth-form">
          ${register?'<div class="field"><label for="auth-name">Your name</label><input id="auth-name" name="name" autocomplete="name" required maxlength="80" placeholder="Alex Morgan"></div>':''}
          <div class="field"><label for="auth-email">Email address</label><input id="auth-email" name="email" type="email" autocomplete="email" required placeholder="you@example.com"></div>
          <div class="field"><label for="auth-password">Password</label><input id="auth-password" name="password" type="password" autocomplete="${register?'new-password':'current-password'}" required ${register?'minlength="10"':''} placeholder="${register?'At least 10 characters':'Your password'}"></div>
          ${register&&state.adminAvailable?'<p class="form-hint">This is the first account on this installation. It will manage the shared catalog as administrator.</p>':''}
          <button class="button primary full-width" type="submit">${register?'Create Account':'Sign In'} ${icon('arrow')}</button>
        </form>
      `);
      body.querySelectorAll('[data-mode]').forEach(button=>button.onclick=()=>{mode=button.dataset.mode;render();});
      const onAuthSuccess = async (res, msg) => {
        state.user = res.user;
        await bootstrap();
        updateAccount();
        finished = true;
        dialog.removeEventListener('close', onClose);
        closeModal();
        toast(msg || (register ? 'Your workspace is ready.' : 'Welcome back.'));
        document.dispatchEvent(new CustomEvent('rt:auth'));
        resolve(true);
      };
      const googleBtn = body.querySelector('#google-auth-btn');
      if (googleBtn) {
        googleBtn.onclick = () => {
          triggerGoogleAuth(onAuthSuccess, (err) => toast(err.message, 'error'));
        };
      }
      body.querySelector('form').onsubmit=async event=>{
        event.preventDefault();const form=event.currentTarget,button=form.querySelector('[type=submit]');busy(button,true);
        try{
          const res = await api(`auth/${mode}`,'POST',Object.fromEntries(new FormData(form)));
          await onAuthSuccess(res, register?'Your workspace is ready.':'Welcome back.');
        }catch(error){
          formError(form,error);
        }finally{
          busy(button,false);
        }
      };
    };render();
  });
}

export function triggerGoogleAuth(onSuccess, onError) {
  const clientId = state.settings?.googleClientId;
  if (clientId) {
    if (!window.google?.accounts?.id) {
      const s = document.createElement('script');
      s.src = 'https://accounts.google.com/gsi/client';
      s.async = true;
      s.onload = () => initGsi(clientId, onSuccess, onError);
      s.onerror = () => showGooglePromptModal(onSuccess, onError);
      document.head.appendChild(s);
    } else {
      initGsi(clientId, onSuccess, onError);
    }
  } else {
    showGooglePromptModal(onSuccess, onError);
  }
}

function initGsi(clientId, onSuccess, onError) {
  try {
    window.google.accounts.id.initialize({
      client_id: clientId,
      callback: async (response) => {
        try {
          const res = await api('auth/google', 'POST', { credential: response.credential });
          await onSuccess(res, `Signed in with Google as ${res.user.email}`);
        } catch (e) {
          onError(e);
        }
      }
    });
    window.google.accounts.id.prompt((notification) => {
      if (notification.isNotDisplayed() || notification.isSkippedMoment()) {
        showGooglePromptModal(onSuccess, onError);
      }
    });
  } catch (err) {
    showGooglePromptModal(onSuccess, onError);
  }
}

function showGooglePromptModal(onSuccess, onError) {
  const body = modal('Sign in with Google Account', `
    <div class="google-prompt-card">
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px">
        <svg class="google-icon" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true">
          <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
          <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
          <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
          <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
        </svg>
        <h4 style="margin:0;font-size:14px">Google Account Authentication</h4>
      </div>
      <p>Masuk menggunakan akun Google Anda untuk menyinkronkan proyek studio, diagram perutean, dan pustaka perangkat kustom secara aman.</p>
    </div>
    <form id="google-direct-form">
      <div class="field">
        <label for="g-email">Alamat Email Google (@gmail.com / Google Workspace)</label>
        <input id="g-email" name="email" type="email" required placeholder="contoh: studio.engineer@gmail.com" value="">
      </div>
      <div class="field">
        <label for="g-name">Nama Pengguna Google</label>
        <input id="g-name" name="name" type="text" placeholder="Alex Morgan" value="">
      </div>
      <button class="button primary full-width" type="submit" style="margin-top:8px">Masuk dengan Akun Google ${icon('arrow')}</button>
    </form>
    <div style="margin-top:16px">
      <span class="muted" style="display:block;margin-bottom:8px;font-size:11px">Atau pilih akun pengujian cepat (Quick Google Sign-in):</span>
      <div class="google-quick-accounts">
        <button type="button" class="google-account-pill" data-g-email="director.studio@gmail.com" data-g-name="Broadcast Director">
          <span class="avatar">BD</span>
          <div class="google-account-info">
            <strong>Broadcast Director</strong>
            <small>director.studio@gmail.com</small>
          </div>
          ${icon('arrow')}
        </button>
        <button type="button" class="google-account-pill" data-g-email="sound.engineer@gmail.com" data-g-name="Sound Engineer">
          <span class="avatar" style="background:#059669">SE</span>
          <div class="google-account-info">
            <strong>Sound Engineer</strong>
            <small>sound.engineer@gmail.com</small>
          </div>
          ${icon('arrow')}
        </button>
      </div>
    </div>
  `);

  body.querySelector('#google-direct-form').onsubmit = async (e) => {
    e.preventDefault();
    const f = e.currentTarget, b = f.querySelector('[type=submit]');
    busy(b, true);
    try {
      const email = f.elements.email.value.trim();
      const name = f.elements.name.value.trim() || 'Google User';
      const res = await api('auth/google', 'POST', { email, name });
      await onSuccess(res, `Berhasil masuk sebagai ${res.user.name} (${res.user.email})`);
    } catch (err) {
      onError(err);
    } finally {
      busy(b, false);
    }
  };

  body.querySelectorAll('.google-account-pill').forEach(btn => {
    btn.onclick = async () => {
      try {
        const email = btn.dataset.gEmail;
        const name = btn.dataset.gName;
        const res = await api('auth/google', 'POST', { email, name });
        await onSuccess(res, `Berhasil masuk sebagai ${res.user.name} (${res.user.email})`);
      } catch (err) {
        onError(err);
      }
    };
  });
}
export function updateAccount(){const name=state.user?.name??'Your workspace';const initials=state.user?state.user.name.trim().split(/\s+/).slice(0,2).map(n=>n[0]).join('').toUpperCase():'RT';document.getElementById('account-name').textContent=name;document.getElementById('account-caption').textContent=state.user?(state.user.role==='admin'?'Administrator':'Personal workspace'):'Sign in to save projects';document.getElementById('account-button').textContent=initials;document.getElementById('account-button').setAttribute('aria-label',state.user?'Account: '+name:'Sign in or create an account');document.getElementById('account-button').dataset.tooltip=state.user?name:'Sign in';document.getElementById('sidebar-initials').textContent=initials;document.querySelector('.admin-nav').hidden=state.user?.role!=='admin';document.querySelectorAll('[data-brand]').forEach(el=>el.textContent=state.settings.brand??'RouteTech');document.querySelector('.notification-dot').hidden=!state.catalog.some(d=>d.verification==='unknown');}
function account(){if(!state.user){showAuth();return;}const body=modal('Your account',`<div class="button-row"><span class="avatar">${esc(state.user.name.slice(0,2).toUpperCase())}</span><div><strong>${esc(state.user.name)}</strong><p style="margin:2px 0">${esc(state.user.email)}</p></div></div><hr><div class="button-row"><a href="?page=settings" class="button secondary">Account Settings</a>${state.user.role==='admin'?'<a href="?page=admin" class="button secondary">Admin & Catalog</a>':''}<button class="button secondary" id="logout">${icon('logout')}Sign Out</button></div>`);body.querySelector('#logout').onclick=async()=>{try{if(window.RT_WORKSPACE?.flush)await window.RT_WORKSPACE.flush();await api('auth/logout','POST');location.href='./';}catch(e){toast(e.message,'error');}};}
document.getElementById('account-button').onclick=account;document.getElementById('sidebar-account').onclick=account;
document.getElementById('notifications').onclick=()=>{const unknown=state.catalog.filter(d=>d.verification==='unknown').length;modal('Workspace updates',`<div class="notification-item"><strong>${unknown} equipment definitions need verification</strong><p>Review generic port capabilities against the actual equipment before installation.</p><a class="text-link" href="?page=library">Review equipment ${icon('arrow')}</a></div><div class="notification-item"><strong>${state.templates.length} editable project templates</strong><p>Start with a working capture, podcast, studio, display, or network diagram.</p><a class="text-link" href="?page=projects#templates">Browse templates ${icon('arrow')}</a></div>${state.user?`<div class="notification-item"><strong>${state.projects.length} private projects saved</strong><p>Your projects are available in this account.</p></div>`:''}`);};
initNavigation();
document.addEventListener('click',async e=>{const device=e.target.closest('[data-device]');if(device){document.getElementById('search-results').hidden=true;showDevice(device.dataset.device);return;}const action=e.target.closest('[data-action]');if(!action)return;try{switch(action.dataset.action){case'new-project':await newProject();break;case'template':document.getElementById('search-results').hidden=true;await newProject(action.dataset.template);break;case'import':await importProject();break;case'custom-device':await editDevice();break;case'login':await showAuth();break;}}catch(error){toast(error.message,'error');}});

async function start(){try{await bootstrap();updateAccount();initSearch();const page=window.RT_PAGE;if(page==='dashboard')initDashboard();else if(page==='projects')initProjects();else if(page==='library')initLibrary();else if(page==='routing'||page==='workspace'){const {initWorkspace}=await import('./workspace.js');await initWorkspace(page);}else if(page==='bom'||page==='exports')initDocuments(page);else if(page==='settings')initSettings();else if(page==='admin')await initAdmin();}catch(error){toast(error.message,'error');const main=document.getElementById('main');const notice=document.createElement('div');notice.className='form-error';notice.innerHTML=`Unable to load workspace data. ${esc(error.message)} <button class="text-button" onclick="location.reload()">Retry</button>`;main.prepend(notice);}}
document.addEventListener('rt:auth',()=>{if(window.RT_PAGE==='dashboard')initDashboard();if(window.RT_PAGE==='projects')initProjects();if(window.RT_PAGE==='library')initLibrary();if(window.RT_PAGE==='settings')initSettings();});
start();
