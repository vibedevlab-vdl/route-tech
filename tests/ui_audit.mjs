/* Optional Playwright + axe audit. Uses an isolated PHP/SQLite instance, never installed data. */
import {spawn} from 'node:child_process';
import {mkdtemp,mkdir,writeFile,rm} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import path from 'node:path';
import {fileURLToPath} from 'node:url';
import assert from 'node:assert/strict';
const {chromium}=await import(process.env.PLAYWRIGHT_PATH||'playwright');
const root=path.dirname(path.dirname(fileURLToPath(import.meta.url)));
const data=await mkdtemp(path.join(tmpdir(),'rt-ui-audit-'));
const phase=process.env.AUDIT_PHASE||'after';
const output=path.join(root,'tests/artifacts/ui-audit',phase);await mkdir(output,{recursive:true});
const port=28000+Math.floor(Math.random()*3000),base=`http://127.0.0.1:${port}/`;
const server=spawn('/Applications/XAMPP/xamppfiles/bin/php',['-n','-S',`127.0.0.1:${port}`,'-t',root],{env:{...process.env,ROUTETECH_DB_DRIVER:'sqlite',ROUTETECH_DATA_DIR:data},stdio:'ignore'});
const results=[],errors=[],interactions=[];let browser;
const check=(value,message)=>{assert.ok(value,message);interactions.push(message);console.log('PASS '+message);};
try {
  for(let i=0;i<80;i++){try{if((await fetch(base)).ok)break;}catch{}await new Promise(r=>setTimeout(r,100));}
  browser=await chromium.launch({executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true,args:['--enable-webgl','--use-gl=angle','--use-angle=swiftshader','--enable-unsafe-swiftshader']});
  const page=await browser.newPage({viewport:{width:1440,height:1000}});
  page.on('pageerror',e=>errors.push(e.message));
  const go=async route=>{await page.goto(base+route,{waitUntil:'networkidle'});await page.evaluate(()=>document.fonts.ready);};
  const panel=async name=>{if(!await page.locator('#workspace-drawer').isVisible())await page.locator('#workspace-toggle').click();await page.locator(`#workspace-panels [data-panel=${name}]`).click();};
  const capture=async(name,width)=>{
    await page.screenshot({path:path.join(output,`${name}-${width}.png`),fullPage:true});
    await page.addScriptTag({path:process.env.AXE_PATH||'/tmp/rt-ui-audit/node_modules/axe-core/axe.min.js'});
    const accessibility=await page.evaluate(async()=>{
      const {violations}=await axe.run(document,{runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21a','wcag21aa']}});
      return violations.map(v=>({id:v.id,impact:v.impact,nodes:v.nodes.map(n=>({target:n.target,summary:n.failureSummary,html:n.html}))}));
    });
    const overflow=await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+1);
    const result={name,width,overflow,violations:accessibility};results.push(result);
    console.log(`${name} ${width}: overflow=${overflow}, axe=${accessibility.map(v=>v.id+'('+v.nodes.length+')').join(',')||'0'}`);
  };
  await go('');await page.locator('#popular-equipment .equipment-card').first().waitFor();
  await page.locator('.hero [data-action="new-project"]').click();await capture('login',1440);
  if(phase!=='before'){await page.setViewportSize({width:390,height:844});await capture('login',390);await page.setViewportSize({width:1440,height:1000});}
  await page.locator('[data-mode="register"]').click();await page.locator('#auth-name').fill('UI Review');await page.locator('#auth-email').fill('ui-review@example.test');await page.locator('#auth-password').fill('ui-audit-password-729');await page.locator('#auth-form [type="submit"]').click();
  await page.locator('#project-name').fill('Hybrid Studio');await page.locator('#project-template').selectOption('hybrid-av-studio');await page.locator('#modal-body form [type="submit"]').click();await page.waitForFunction(()=>window.RT_WORKSPACE?.getGraph()?.devices?.length);
  const id=new URL(page.url()).searchParams.get('project');
  for(const width of [1440,390]){
    await page.setViewportSize({width,height:1000});
    for(const route of ['dashboard','projects','library','routing','workspace','bom','exports','settings','admin','help']){
      await go(`?page=${route}&project=${id}`);
      if(['routing','workspace'].includes(route))await page.waitForFunction(()=>window.RT_WORKSPACE?.getGraph()?.devices?.length);
      await capture(route,width);
    }
  }
  await page.setViewportSize({width:390,height:844});await go('?page=library');await page.locator('#library-grid .equipment-card').first().click();await capture('device-detail',390);
  await page.locator('#modal-close').click();await page.locator('#library-search').fill('no-such-item-729');await capture('library-empty',390);
  await page.setViewportSize({width:320,height:700});
  for(const route of ['dashboard','projects','library','routing','workspace','bom','exports','settings','admin','help']){await go(`?page=${route}&project=${id}`);const overflow=await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+1);results.push({name:route,width:320,overflow,violations:[]});console.log(`${route} 320: overflow=${overflow}`);}
  if(phase!=='before'){
    await page.setViewportSize({width:390,height:844});await go(`?page=routing&project=${id}`);await page.waitForFunction(()=>window.RT_WORKSPACE?.getGraph()?.devices?.length);
    check(await page.locator('#canvas-panel').isVisible()&&!await page.locator('#equipment-panel').isVisible()&&!await page.locator('#inspector-panel').isVisible(),'Full-view editor starts with the drawer closed');
    await panel('equipment');await page.locator('#asset-search').fill('no-such-equipment-729');await page.locator('#asset-reset').click();
    check(await page.locator('.asset-item').count()>0&&await page.locator('#asset-search').inputValue()==='','Equipment empty state resets filters');
    await capture('equipment-panel',390);
    const count=await page.evaluate(()=>RT_WORKSPACE.getGraph().devices.length);await page.locator('.asset-item').first().click();
    check(await page.locator('#inspector-panel').isVisible()&&(await page.evaluate(()=>RT_WORKSPACE.getGraph().devices.length))===count+1,'Adding equipment opens editable inspector on mobile');
    await page.evaluate(()=>RT_WORKSPACE.flush());await capture('device-inspector',390);
    await page.locator('#workspace-drawer-close').click();await page.locator('.rt-canvas-controls [data-action=fit]').click();
    const zoom=await page.locator('.rt-zoom-value').textContent();await page.locator('.rt-canvas-controls [data-action=in]').focus();await page.keyboard.press('Enter');check(await page.locator('.rt-zoom-value').textContent()!==zoom,'Enter activates the native canvas zoom button');
    const snap=page.locator('.rt-canvas-controls [data-action=snap]'),wasSnapped=await snap.getAttribute('aria-pressed');await snap.focus();await page.keyboard.press('Space');check(await snap.getAttribute('aria-pressed')!==wasSnapped,'Space activates the native canvas snap button');
    await page.locator('.rt-legend-btn[data-signal=video]').focus();await page.keyboard.press('Enter');check(await page.locator('.rt-legend-btn[data-signal=video]').evaluate(el=>el.classList.contains('active')),'Enter activates a signal filter');await page.locator('.rt-legend-btn[data-signal=all]').click();
    const node=page.locator('.rt-device-select').first();await node.focus();await page.keyboard.press('Enter');
    check(await page.evaluate(()=>document.activeElement?.classList.contains('rt-device-select')),'Keyboard selection retains node focus');
    const beforeX=await page.evaluate(()=>RT_WORKSPACE.getGraph().devices[0].position.x);await page.keyboard.press('ArrowRight');
    check((await page.evaluate(()=>RT_WORKSPACE.getGraph().devices[0].position.x))===beforeX+12&&await page.evaluate(()=>document.activeElement?.classList.contains('rt-device-select')),'Keyboard movement retains focus for repeated edits');
    await page.keyboard.press('Space');check(await page.locator('.rt-device-select').first().getAttribute('aria-pressed')==='true','Space selects a focused equipment control');await page.evaluate(()=>RT_WORKSPACE.flush());
    await page.evaluate(()=>document.dispatchEvent(new Event('rt:catalog')));await page.locator('.rt-device-select').first().focus();await page.keyboard.press('Enter');check(await page.locator('#canvas-panel').isVisible(),'Catalog refresh keeps canvas selection on the canvas');
    const port=page.locator('.rt-port').first();await port.focus();await page.keyboard.press('Enter');
    check(await page.evaluate(()=>document.activeElement?.classList.contains('rt-port')),'Starting a keyboard cable keeps port focus');await page.keyboard.press('Escape');
    await panel('project');await page.locator('.tools-menu>summary').click();await page.keyboard.press('Escape');check(!await page.locator('.tools-menu').evaluate(el=>el.open)&&await page.locator('.tools-menu>summary').evaluate(el=>el===document.activeElement),'Escape closes Tools and returns focus');
    await panel('connections');await page.locator('.connection-select').first().focus();await page.keyboard.press('Enter');
    check(await page.locator('#inspector-panel').isVisible()&&await page.locator('#cable-length').isVisible(),'Connection matrix can open the cable inspector by keyboard');await capture('cable-inspector',390);
    await page.setViewportSize({width:1440,height:1000});check(!await page.locator('#equipment-panel').isVisible()&&await page.locator('#canvas-panel').isVisible()&&await page.locator('#inspector-panel').isVisible()&&!await page.locator('#workspace-stage').evaluate(el=>el.inert),'Desktop resize keeps one panel beside an interactive canvas');
    await page.setViewportSize({width:390,height:844});await page.locator('#workspace-drawer-close').click();
    check(await page.locator('#canvas-panel').isVisible()&&!await page.locator('#inspector-panel').isVisible(),'Closing the mobile drawer restores the full canvas');
    await go('?page=library');await page.locator('#library-search').fill('no-such-device-729');await page.locator('#library-reset').click();check(await page.locator('#library-grid .equipment-card').count()>0&&await page.locator('#library-search').inputValue()==='','Library Reset filters restores actual equipment');
    await page.locator('[data-action=custom-device]').click();await capture('custom-device',390);await page.locator('#modal-close').click();
    await go('?page=projects');await page.locator('[data-action=import]').click();await capture('import-project',390);await page.locator('#modal-close').click();
    await page.locator('.page-heading [data-action=new-project]').click();await capture('new-project',390);await page.locator('#modal-close').click();
    await go(`?page=bom&project=${id}`);
    await page.emulateMedia({media:'print'});check(await page.locator('#bom-table').isVisible()&&await page.locator('#document-print-context').isVisible(),'Direct BOM print includes the table and project name');await page.pdf({path:path.join(output,'bom-direct.pdf'),format:'A4',printBackground:true});await page.emulateMedia({media:'screen'});
    await page.locator('#bom-print-labels').click();await page.emulateMedia({media:'print'});check(await page.locator('.label-sheet-grid').isVisible()&&!await page.locator('.app-body').isVisible(),'Cable-label print includes the modal and hides the application');await page.pdf({path:path.join(output,'labels-print.pdf'),format:'A4',printBackground:true});await page.emulateMedia({media:'screen'});await page.locator('#modal-close').click();
    for(const type of ['cost','logistics']){await page.locator(`#bom-tabs [data-type=${type}]`).click();check(await page.locator(`#bom-tabs [data-type=${type}]`).getAttribute('aria-pressed')==='true',`${type} view announces its selected state`);await capture(type,390);}
    await go('?page=admin');const catalog=page.locator('.admin-catalog .table-scroll');check(await catalog.evaluate(el=>el.clientHeight<=560&&el.scrollHeight>el.clientHeight),'Admin catalog scrolls within its panel');await catalog.focus();await page.keyboard.press('PageDown');await page.waitForFunction(()=>document.querySelector('.admin-catalog .table-scroll').scrollTop>0);check(await catalog.evaluate(el=>el.scrollTop)>0,'Admin catalog supports keyboard scrolling');
    await go('?page=settings');await page.locator('#setting-motion').check();await go('?page=projects');await page.locator('.template-card').first().hover();check(await page.locator('.template-card').first().evaluate(el=>getComputedStyle(el).transform)==='none','Saved reduced-motion setting also applies to template cards');
    await go(`?page=workspace&project=${id}`);await page.waitForFunction(()=>window.RT_WORKSPACE?.getGraph()?.devices?.length);await panel('equipment');await page.locator('[data-panel=inspector]').click();await page.locator('#workspace-drawer-close').click();
    check(await page.locator('.rt-scene-canvas').isVisible()&&await page.locator('.rt-scene-canvas').evaluate(el=>el.width>0&&el.height>0),'3D canvas survives panel hide/show');
    await page.setViewportSize({width:1440,height:700});await go('?page=dashboard');
    check(await page.locator('#sidebar-account').evaluate(el=>el.getBoundingClientRect().bottom<=innerHeight),'Account control stays reachable on a short desktop viewport');
    await page.emulateMedia({reducedMotion:'reduce'});await page.locator('.feature-card').first().hover();check(await page.locator('.feature-card').first().evaluate(el=>getComputedStyle(el).transform)==='none','Shared cards respect reduced motion');
  }
  await writeFile(path.join(output,'report.json'),JSON.stringify({results,errors,interactions},null,2));
  if(phase!=='before'){assert.equal(errors.length,0,errors.join('\n'));assert.equal(results.filter(r=>r.overflow).length,0,'No page-level horizontal overflow');assert.equal(results.filter(r=>r.violations.length).length,0,'No automated WCAG A/AA violations in audited states');}
}finally{await browser?.close();server.kill();await rm(data,{recursive:true,force:true});}
