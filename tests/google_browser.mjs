/* Google UI boundary simulation + real PHP API/database. No real Google account.
 * PLAYWRIGHT_PATH=/absolute/path/to/playwright/index.mjs node tests/google_browser.mjs
 */
import assert from 'node:assert/strict';
import {spawn} from 'node:child_process';
import {generateKeyPairSync,createSign} from 'node:crypto';
import {mkdtemp,mkdir,writeFile,rm} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import {fileURLToPath} from 'node:url';
import path from 'node:path';
const {chromium}=await import(process.env.PLAYWRIGHT_PATH||'playwright');
const root=fileURLToPath(new URL('../',import.meta.url)),artifacts=path.join(root,'tests/artifacts');await mkdir(artifacts,{recursive:true});
const dir=await mkdtemp(path.join(tmpdir(),'rt-google-ui-'));
const port=19000+Math.floor(Math.random()*9000),base=`http://127.0.0.1:${port}/`,client='123456789-browser.apps.googleusercontent.com';
const keys=generateKeyPairSync('rsa',{modulusLength:2048,publicKeyEncoding:{type:'spki',format:'pem'},privateKeyEncoding:{type:'pkcs8',format:'pem'}});
await writeFile(path.join(dir,'google-certs.json'),JSON.stringify({certs:{'browser-key':keys.publicKey},fetchedAt:Math.floor(Date.now()/1000),expiresAt:Math.floor(Date.now()/1000)+3600}));
const php=spawn('/Applications/XAMPP/xamppfiles/bin/php',['-n','-S',`127.0.0.1:${port}`,'-t',root],{env:{...process.env,ROUTETECH_DB_DRIVER:'sqlite',ROUTETECH_DATA_DIR:dir,ROUTETECH_GOOGLE_CLIENT_ID:client},stdio:['ignore','ignore','pipe']});
let log='';php.stderr.on('data',chunk=>log+=chunk);
let browser,checks=0;const errors=[];
const check=(ok,label)=>{assert.ok(ok,label);checks++;console.log('PASS '+label);};
try{
  for(let i=0;i<80;i++){try{if((await fetch(base)).ok)break;}catch{}await new Promise(r=>setTimeout(r,100));}
  browser=await chromium.launch({executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
  const page=await browser.newPage({viewport:{width:1280,height:900}});page.on('pageerror',error=>errors.push(error.message));
  let failProvider=true,email='google-ui@example.test',subject='109876543210001';
  await page.exposeFunction('fixtureGoogleCredential',nonce=>{
    const encoded=value=>Buffer.from(JSON.stringify(value)).toString('base64url');
    const now=Math.floor(Date.now()/1000);
    const message=encoded({alg:'RS256',kid:'browser-key'})+'.'+encoded({iss:'https://accounts.google.com',aud:client,sub:subject,email,email_verified:true,name:'Google UI Test',iat:now-5,exp:now+3600,nonce});
    return message+'.'+createSign('RSA-SHA256').update(message).sign(keys.privateKey,'base64url');
  });
  await page.route('https://accounts.google.com/gsi/client',async route=>{
    if(failProvider)return route.abort();
    await route.fulfill({contentType:'application/javascript',body:`window.google={accounts:{id:{initialize(config){window.fixtureGsi=config;},renderButton(element,options){const button=document.createElement('button');button.type='button';button.textContent='Continue with Google';button.dataset.fixtureGoogle='true';button.onclick=async()=>{const config=window.fixtureGsi;config.callback({credential:await window.fixtureGoogleCredential(config.nonce)});};element.append(button);},disableAutoSelect(){}}}};`});
  });
  const ready=()=>page.waitForFunction(()=>document.querySelector('#account-name')?.textContent!=='Your workspace'||document.querySelector('#popular-equipment .equipment-card'));
  const google=()=>page.locator('[data-fixture-google]');
  await page.goto(base,{waitUntil:'networkidle'});await ready();
  await page.locator('.hero [data-action="new-project"]').click();
  await page.locator('[data-google-retry]').waitFor();
  check((await page.locator('#google-auth').textContent()).includes('could not load'),'Google network failure has a useful error and retry');
  check(await page.locator('#google-direct-form,.google-account-pill').count()===0,'network failure never exposes an email-only Google fallback');
  check(await page.locator('#auth-email').isEnabled(),'password login remains available after Google failure');
  failProvider=false;await page.locator('[data-google-retry]').click();await google().waitFor();
  await page.evaluate(()=>{window.oldGsi=window.fixtureGsi;});
  await page.locator('[data-mode="register"]').click();await google().waitFor();
  await page.evaluate(async()=>window.oldGsi.callback({credential:await window.fixtureGoogleCredential(window.oldGsi.nonce)}));
  check(await page.locator('#auth-form').isVisible(),'stale Google callback cannot authenticate after an auth tab changes');
  await google().click();await page.locator('#project-name').waitFor();
  check((await page.locator('#account-name').textContent())==='Google UI Test','verified Google callback updates the account');
  check(await page.locator('#project-name').isVisible(),'Google login resumes the original New Project action');
  await page.locator('#project-name').fill('Google-created studio');await page.locator('#modal-body [type="submit"]').click();
  await page.waitForFunction(()=>window.RT_WORKSPACE?.getGraph());
  const firstProject=new URL(page.url()).searchParams.get('project');check(Boolean(firstProject),'Google-created account can save a real project');
  await page.locator('#account-button').click();await page.locator('#logout').click();await page.waitForURL(base);await ready();
  check((await page.locator('#account-name').textContent())==='Your workspace','Google-authenticated session logs out');
  const local=await page.evaluate(async()=>{
    const {api,state,bootstrap}=await import('./assets/js/api.js');
    const account=await api('auth/register','POST',{name:'Local project owner',email:'local-google-ui@example.test',password:'local-browser-password-729'});
    await bootstrap();const created=await api('projects','POST',{name:'Preserved studio',graph:state.templates[0].graph});
    await api('auth/logout','POST');return {id:account.user.id,project:created.project.id};
  });
  await page.reload({waitUntil:'networkidle'});await ready();email='local-google-ui@example.test';subject='109876543210002';
  await page.locator('#account-button').click();await google().click();await page.locator('#google-link-password').waitFor();
  check((await page.locator('#modal-body').textContent()).includes('existing projects'),'matching email prompts for the existing RouteTech password');
  await page.locator('#google-link-password').fill('wrong-password');await page.locator('#google-link-form [type="submit"]').click();
  await page.locator('#google-link-form .form-error').waitFor();
  check((await page.locator('#account-name').textContent())==='Your workspace','wrong linking password keeps the session anonymous');
  await page.locator('#google-link-password').fill('local-browser-password-729');await page.locator('#google-link-form [type="submit"]').click();
  await page.locator('#app-dialog').waitFor({state:'hidden'});
  const identity=await page.evaluate(async()=>{const {api}=await import('./assets/js/api.js');return (await api('bootstrap')).user;});
  check(identity.id===local.id&&identity.name==='Local project owner'&&identity.googleConnected,'linking preserves the existing identity and profile');
  await page.goto(base+`?page=routing&project=${local.project}`,{waitUntil:'networkidle'});await page.waitForFunction(()=>window.RT_WORKSPACE?.getGraph());
  check(await page.evaluate(()=>window.RT_WORKSPACE.getGraph().devices.length>0),'existing project remains accessible after linking');
  await page.goto(base+'?page=settings',{waitUntil:'networkidle'});await page.locator('.google-badge-status').waitFor();
  check(await page.locator('.google-badge-status').isVisible(),'Settings shows only verified Google connections');
  await page.locator('#account-button').click();await page.locator('#logout').click();await page.waitForURL(base);await ready();
  await page.locator('#account-button').click();await google().click();await page.locator('#app-dialog').waitFor({state:'hidden'});
  check((await page.locator('#account-name').textContent())==='Local project owner','returning Google sign-in no longer needs a linking password');
  check(errors.length===0,'no browser runtime errors in Google flows');
  // Actual Apache configuration stays untouched. Capture the honest unavailable state.
  const live=await browser.newPage({viewport:{width:390,height:844}});
  await live.goto('http://localhost/route-tech/',{waitUntil:'networkidle'});await live.locator('#popular-equipment .equipment-card').first().waitFor();
  await live.locator('#account-button').click();
  check(await live.locator('#google-auth button').isDisabled(),'installed app keeps Google disabled until a real Client ID is supplied');
  check(await live.locator('#google-unavailable').isVisible(),'installed login explains that Google is not yet available');
  await live.screenshot({path:path.join(artifacts,'google-login-unconfigured.png')});
  console.log(`${checks} Google browser checks passed (provider simulated; PHP auth and persistence real).`);
}catch(error){console.error(error);console.error(log.slice(-1800));process.exitCode=1;}
finally{await browser?.close();php.kill();await new Promise(r=>php.once('exit',r));await rm(dir,{recursive:true,force:true});}
