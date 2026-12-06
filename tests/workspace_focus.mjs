/* Native PHP app; optional isolated Playwright verification of the full-view editor. */
import assert from 'node:assert/strict';
import {spawn} from 'node:child_process';
import {mkdtemp,mkdir,rm,writeFile} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import path from 'node:path';
import {fileURLToPath} from 'node:url';
const {chromium}=await import(process.env.PLAYWRIGHT_PATH||'playwright');
const root=path.dirname(path.dirname(fileURLToPath(import.meta.url))),data=await mkdtemp(path.join(tmpdir(),'rt-focus-'));
const artifacts=path.join(root,'tests/artifacts/workspace-focus');await mkdir(artifacts,{recursive:true});
const port=22000+Math.floor(Math.random()*4000),base=`http://127.0.0.1:${port}/`;
const server=spawn('/Applications/XAMPP/xamppfiles/bin/php',['-n','-S',`127.0.0.1:${port}`,'-t',root],{env:{...process.env,ROUTETECH_DB_DRIVER:'sqlite',ROUTETECH_DATA_DIR:data},stdio:'ignore'});
let browser,checks=0;const errors=[],a11y=[];
const check=(ok,label)=>{assert.ok(ok,label);checks++;console.log('PASS '+label);};
try{
  for(let i=0;i<80;i++){try{if((await fetch(base)).ok)break;}catch{}await new Promise(r=>setTimeout(r,100));}
  browser=await chromium.launch({executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true,args:['--enable-webgl','--use-gl=angle','--use-angle=swiftshader','--enable-unsafe-swiftshader']});
  const page=await browser.newPage({viewport:{width:1440,height:900}});page.on('pageerror',e=>errors.push(e.message));
  const go=async url=>{await page.goto(base+url,{waitUntil:'networkidle'});};
  const ready=async()=>{await page.waitForFunction(()=>window.RT_WORKSPACE?.getGraph()?.devices?.length);await page.evaluate(()=>new Promise(r=>requestAnimationFrame(()=>requestAnimationFrame(r))));};
  const open=async name=>{if(!await page.locator('#workspace-drawer').isVisible())await page.locator('#workspace-toggle').click();await page.locator(`#workspace-panels [data-panel=${name}]`).click();check(await page.locator('.workspace-drawer-body > :visible').count()===1,`Only the ${name} panel is visible`);};
  const close=async()=>{if(await page.locator('#workspace-drawer').isVisible())await page.locator('#workspace-drawer-close').click();};
  const controlsFit=async()=>{
    check(await page.evaluate(()=>{
      const stage=document.querySelector('#workspace-stage').getBoundingClientRect();
      const rect=selector=>document.querySelector(selector)?.getBoundingClientRect();
      const controls=['#workspace-toggle','.workspace-session','#save-status','.rt-editor-legend','.rt-canvas-controls','.rt-scene-controls'].map(rect).filter(Boolean);
      const overlap=(a,b)=>a.x<b.right&&a.right>b.x&&a.y<b.bottom&&a.bottom>b.y;
      return controls.every(r=>r.x>=stage.x-1&&r.right<=stage.right+1&&r.y>=0&&r.bottom<=innerHeight)&&controls.every((r,i)=>controls.slice(i+1).every(other=>!overlap(r,other)));
    }),'Visible canvas controls stay inside the stage without overlapping');
  };
  const audit=async label=>{await page.addScriptTag({path:process.env.AXE_PATH||'/tmp/rt-ui-audit/node_modules/axe-core/axe.min.js'});const issues=await page.evaluate(async()=>{const r=await axe.run(document,{runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21a','wcag21aa']}});return r.violations.map(v=>({id:v.id,nodes:v.nodes.map(n=>({target:n.target,summary:n.failureSummary}))}));});a11y.push({label,issues});};
  await go('');await page.locator('.hero [data-action=new-project]').click();await page.locator('[data-mode=register]').click();await page.locator('#auth-name').fill('Workspace Focus QA');await page.locator('#auth-email').fill('focus-qa@example.test');await page.locator('#auth-password').fill('focus-test-password-729');await page.locator('#auth-form [type=submit]').click();await page.locator('#project-name').fill('Full-view studio');await page.locator('#project-template').selectOption('hybrid-av-studio');await page.locator('#modal-body form [type=submit]').click();await ready();
  const id=new URL(page.url()).searchParams.get('project');
  check(await page.locator('#workspace-toggle').count()===1,'Project creation opens the dedicated workspace with one drawer toggle');
  for(const route of ['routing','workspace']){
    await go(`?page=${route}&project=${id}`);await ready();
    for(const [width,height] of [[1440,900],[1024,768],[768,900],[390,844],[320,568],[844,390]]){
      await page.setViewportSize({width,height});await close();
      await page.waitForFunction(()=>{const b=document.querySelector('#editor-canvas').getBoundingClientRect();return b.width>=innerWidth-2&&b.height>=innerHeight-2;});
      const b=await page.locator('#editor-canvas').boundingBox();
      check(b.width>=width-2&&b.height>=height-2,`${route} fills ${width}×${height} viewport`);
      check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1&&document.documentElement.scrollHeight<=innerHeight+1),`${route} has no page scroll at ${width}×${height}`);
      check(!await page.locator('.topbar').isVisible()&&!await page.locator('.app-footer').isVisible()&&!await page.locator('#workspace-drawer').isVisible(),'Only the workspace is shown initially');
      await controlsFit();
      if(width===1440||width===390){await page.screenshot({path:path.join(artifacts,`${route}-${width}.png`)});await audit(`${route} closed ${width}`);}
      await open('equipment');check(await page.locator('#equipment-panel').isVisible()&&await page.locator('#canvas-panel').isVisible(),'Equipment drawer keeps the canvas rendered');
      if(width>800){check(!await page.locator('#workspace-stage').evaluate(el=>el.inert),'Desktop canvas remains interactive beside the drawer');await page.waitForFunction(()=>document.querySelector('#editor-canvas').getBoundingClientRect().x>=399);const canvas=await page.locator('#editor-canvas').boundingBox();check(canvas.x>=390&&canvas.width>=width-420,'Desktop drawer reserves space beside canvas');}
      else{check(await page.locator('#workspace-stage').evaluate(el=>el.inert),'Mobile drawer makes the background inert');await page.locator('#workspace-drawer-close').focus();await page.keyboard.press('Shift+Tab');check(await page.evaluate(()=>document.querySelector('#workspace-drawer').contains(document.activeElement)),'Mobile drawer traps keyboard focus');}
      if(width>800)await controlsFit();
      if(height<500)check(await page.locator('#asset-list').evaluate(el=>el.clientHeight>=90),'Short workspace leaves usable room for equipment browsing');
      if(width===1440||width===390){await page.screenshot({path:path.join(artifacts,`${route}-equipment-${width}.png`)});await audit(`${route} equipment ${width}`);}
      await page.keyboard.press('Escape');check(!await page.locator('#workspace-drawer').isVisible()&&await page.locator('#workspace-toggle').evaluate(el=>el===document.activeElement),'Escape closes drawer and restores focus');
    }
  }
  await page.setViewportSize({width:1440,height:900});await go(`?page=routing&project=${id}`);await ready();
  await page.locator('.rt-device-select').first().focus();await page.keyboard.press('Enter');check(!await page.locator('#workspace-drawer').isVisible(),'Canvas selection never opens the drawer automatically');
  await page.locator('#workspace-toggle').click();check(await page.locator('#instance-label').isVisible(),'Opening the drawer after a selection reveals its Inspector');
  await page.locator('#instance-label').fill('Main camera');await page.locator('#instance-label').press('Tab');await page.evaluate(()=>RT_WORKSPACE.flush());
  await close();await page.reload({waitUntil:'networkidle'});await ready();check((await page.evaluate(()=>RT_WORKSPACE.getGraph().devices[0].label))==='Main camera','Inspector edits save and survive reload');
  await page.keyboard.press('Meta+k');check(await page.locator('#asset-search').evaluate(el=>el===document.activeElement),'Search shortcut opens Equipment and focuses search');
  await page.locator('#asset-search').fill('no-such-item-729');await page.locator('#asset-reset').click();await page.locator('.asset-item').first().click();check(await page.locator('#inspector-panel').isVisible(),'Explicit equipment addition opens Inspector');await page.evaluate(()=>RT_WORKSPACE.flush());
  await open('project');await page.locator('.tools-menu>summary').click();await page.locator('#studio-assistant').click();check(await page.locator('#app-dialog').isVisible(),'Project tools open native dialogs from the drawer');await page.locator('#modal-close').click();
  await open('connections');await page.locator('.connection-select').first().click();check(await page.locator('#cable-length').isVisible(),'Connection matrix opens cable properties');
  await page.setViewportSize({width:390,height:844});await audit('Mobile inspector');await page.screenshot({path:path.join(artifacts,'inspector-mobile.png')});
  await open('project');await audit('Mobile project controls');await page.screenshot({path:path.join(artifacts,'project-mobile.png')});
  for(const [width,height] of [[390,844],[320,568],[844,390]]){
    await page.setViewportSize({width,height});await open('project');
    check(await page.locator('#project-panel').evaluate(el=>el.scrollWidth<=el.clientWidth+1),'Project controls never wrap into offscreen columns');
    await page.locator('#workspace-project').scrollIntoViewIfNeeded();
    const projectSelect=await page.locator('#workspace-project').boundingBox();check(projectSelect.x>=0&&projectSelect.x+projectSelect.width<=Math.min(width,400),'Project selector stays inside the drawer');
    await page.locator('.tools-menu>summary').click();await page.locator('#switch-rack').scrollIntoViewIfNeeded();await page.locator('#switch-rack').click();check(await page.locator('#app-dialog').isVisible(),'Project tools remain reachable at short viewport heights');await page.locator('#modal-close').click();
    await open('navigation');await page.locator('#sidebar a[href="?page=projects"]').scrollIntoViewIfNeeded();
    check(await page.locator('#sidebar a[href="?page=projects"]').evaluate(el=>{const r=el.getBoundingClientRect(),hit=document.elementFromPoint(r.x+r.width/2,r.y+r.height/2);return el.contains(hit);}), 'Menu links are reachable without nested scroll clipping');
    await page.locator('#sidebar-account').scrollIntoViewIfNeeded();check(await page.locator('#sidebar-account').evaluate(el=>{const r=el.getBoundingClientRect();return el.contains(document.elementFromPoint(r.x+r.width/2,r.y+r.height/2));}),'Account control is reachable by scrolling the Menu panel');
  }
  await page.setViewportSize({width:390,height:844});await open('navigation');await page.screenshot({path:path.join(artifacts,'navigation-mobile.png')});
  await open('navigation');check(await page.locator('#sidebar-account').isVisible(),'Account and application navigation remain reachable');await audit('Mobile application menu');
  await page.locator('#sidebar-account').click();check(await page.locator('#app-dialog').isVisible(),'Account dialog works over mobile drawer');await page.locator('#modal-close').click();await close();
  await page.setViewportSize({width:1440,height:900});await open('navigation');await page.locator('#sidebar a[href="?page=projects"]').click();await page.waitForURL('**/?page=projects');check(await page.locator('.topbar').isVisible()&&await page.locator('#sidebar').isVisible(),'Leaving the editor restores normal site layout');
  await page.route('**/api/index.php?route=bootstrap',route=>route.fulfill({status:503,contentType:'application/json',body:JSON.stringify({error:'Temporary test outage'})}));
  await go(`?page=routing&project=${id}`);await page.locator('#main > .form-error').waitFor();
  check(await page.locator('#main > .form-error button').isVisible()&&await page.locator('#save-status').textContent()==='Unable to load','Load failure leaves a visible Retry action and honest status');
  const notice=await page.locator('#main > .form-error').boundingBox();check(notice.y>=0&&notice.y+notice.height<=900,'Load failure stays inside the workspace viewport');
  await open('navigation');check(await page.locator('#sidebar a[href="?page=projects"]').isVisible(),'Application menu works while data is unavailable');await close();
  await page.unroute('**/api/index.php?route=bootstrap');await page.locator('#main > .form-error button').click();await ready();check(!await page.locator('#main > .form-error').count(),'Retry recovers the workspace after a temporary outage');
  check(errors.length===0,'No browser runtime errors');check(a11y.every(s=>s.issues.length===0),'No detected WCAG A/AA issues in audited workspace states');
  await writeFile(path.join(artifacts,'report.json'),JSON.stringify({checks,errors,a11y},null,2));
  console.log(`${checks} workspace focus checks passed`);
}finally{await browser?.close();server.kill();await rm(data,{recursive:true,force:true});}
