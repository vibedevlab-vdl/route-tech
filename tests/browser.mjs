/* Optional development tooling; no Node dependency is shipped with the app.
 * PLAYWRIGHT_PATH=/absolute/path/to/playwright/index.mjs JSQR_PATH=/absolute/path/to/jsqr/dist/jsQR.js node tests/browser.mjs
 * Always starts an isolated SQLite server using XAMPP PHP. Never writes to the installed MySQL database.
 */
import assert from 'node:assert/strict';
import {spawn} from 'node:child_process';
import {mkdtemp,mkdir,writeFile,rm} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import {fileURLToPath} from 'node:url';
import path from 'node:path';
const {chromium}=await import(process.env.PLAYWRIGHT_PATH||'playwright');
const {default:jsQR}=await import(process.env.JSQR_PATH||'jsqr');
const root=path.dirname(path.dirname(fileURLToPath(import.meta.url)));
const data=await mkdtemp(path.join(tmpdir(),'rt-browser-'));
const artifacts=path.join(root,'tests/artifacts');await mkdir(artifacts,{recursive:true});
const port=19000+Math.floor(Math.random()*9000),base=`http://127.0.0.1:${port}/`;
const php=spawn(process.env.PHP_BINARY||'/Applications/XAMPP/xamppfiles/bin/php',['-n','-S',`127.0.0.1:${port}`,'-t',root],{env:{...process.env,ROUTETECH_DB_DRIVER:'sqlite',ROUTETECH_DATA_DIR:data},stdio:['ignore','ignore','pipe']});
let logs='';php.stderr.on('data',chunk=>logs+=chunk);
let browser,page,checks=0;const errors=[];
const check=(condition,message)=>{assert.ok(condition,message);checks++;console.log(`PASS ${message}`);};
try{
  for(let i=0;i<80;i++){try{if((await fetch(base)).ok)break;}catch{}await new Promise(r=>setTimeout(r,100));}
  browser=await chromium.launch({executablePath:process.env.CHROME_BINARY||'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true,args:['--enable-webgl','--use-gl=angle','--use-angle=swiftshader','--enable-unsafe-swiftshader']});
  const context=await browser.newContext({viewport:{width:1440,height:1000}});page=await context.newPage();
  page.on('pageerror',error=>errors.push(error.message));
  const go=async url=>{await page.goto(base+url,{waitUntil:'networkidle'});};
  const ready=async()=>{await page.waitForFunction(()=>window.RT_WORKSPACE?.getGraph()?.devices);await page.evaluate(()=>new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve))));};
  const graph=()=>page.evaluate(()=>window.RT_WORKSPACE.getGraph());
  const saved=async()=>{await page.evaluate(()=>window.RT_WORKSPACE.flush());await page.waitForFunction(()=>document.querySelector('#save-status').textContent==='All changes saved');};
  const panel=async name=>{if(!await page.locator('#workspace-drawer').isVisible())await page.locator('#workspace-toggle').click();await page.locator(`#workspace-panels [data-panel=${name}]`).click();};
  const tool=async id=>{await panel('project');await page.locator('.tools-menu>summary').click();await page.locator(id).click();};
  await go('');await page.locator('#popular-equipment .equipment-card').first().waitFor();
  check(await page.locator('#popular-equipment .equipment-card').count()===6,'dashboard has six equipment cards');
  await page.locator('.hero [data-action="new-project"]').click();await page.locator('[data-mode="register"]').click();
  await page.locator('#auth-name').fill('Browser QA');await page.locator('#auth-email').fill('browser-qa@example.test');await page.locator('#auth-password').fill('browser-test-password-729');await page.locator('#auth-form [type="submit"]').click();
  await page.locator('#project-name').fill('Studio QA');await page.locator('#project-template').selectOption('hybrid-av-studio');
  await page.locator('#modal-body form [type="submit"]').click();await ready();
  const projectId=new URL(page.url()).searchParams.get('project'),original=await graph();
  check(Boolean(projectId)&&original.devices.length>0&&original.cables.length>0,'register and create a real template project through the UI');
  const first=original.devices[0],box=await page.locator(`[data-node="${first.id}"] .rt-node-body`).boundingBox();
  await page.mouse.move(box.x+box.width/2,box.y+Math.min(10,box.height/5));await page.mouse.down();await page.mouse.move(box.x+box.width/2+35,box.y+Math.min(10,box.height/5)+30,{steps:8});await page.mouse.up();
  let after=await graph();
  check(JSON.stringify(after.devices[0].position)!==JSON.stringify(first.position),'2D node can be dragged');
  check(JSON.stringify(after.devices[0].transform)===JSON.stringify(first.transform),'2D dragging preserves physical placement');
  await panel('project');await page.locator('#undo').click();check(JSON.stringify((await graph()).devices[0].position)===JSON.stringify(first.position),'undo restores graph position');
  await page.locator('#redo').click();check(JSON.stringify((await graph()).devices[0].position)!==JSON.stringify(first.position),'redo reapplies graph position');
  const cable=after.cables[0];await panel('connections');await page.locator(`#connection-rows [data-cable="${cable.id}"]`).click();
  await page.locator('#cable-length').fill('1.5');await page.locator('#cable-length').press('Tab');
  check(await page.locator('#cable-length').evaluate(el=>el.checkValidity()),'ordinary decimal cable lengths are accepted');await saved();
  await tool('#auto-calc-lengths');await saved();after=await graph();
  check(after.cables[0].length===1.5&&after.cables[0].routeEstimate.meters>=0,'route estimation preserves nominal cable length');
  const positions=after.devices.map(d=>d.position);await page.reload({waitUntil:'networkidle'});await ready();
  check((await graph()).cables[0].length===1.5,'cable length persists after reload');
  await tool('#switch-rack');const rackRows=page.locator('[data-rack-device]');
  await rackRows.nth(0).locator('input[type="checkbox"]').check();await rackRows.nth(0).locator('[data-start]').fill('1');await rackRows.nth(0).locator('[data-units]').fill('2');
  await rackRows.nth(1).locator('input[type="checkbox"]').check();await rackRows.nth(1).locator('[data-start]').fill('2');await rackRows.nth(1).locator('[data-units]').fill('1');
  check((await page.locator('#rack-errors').textContent()).includes('U2'),'rack reports overlapping occupied units');
  await rackRows.nth(1).locator('[data-start]').fill('3');await page.locator('#rack-form [type="submit"]').click();await page.locator('#app-dialog').waitFor({state:'hidden'});
  await page.reload({waitUntil:'networkidle'});await ready();check((await graph()).rack.assignments.length===2,'rack assignments persist after reload');
  await tool('#studio-assistant');check((await page.locator('#modal-title').textContent())==='Connection review','connection review exposes declared-data checks');await page.locator('#modal-close').click();
  await tool('#toggle-noc');check((await page.locator('#rt-noc-hud').textContent()).includes('14 devices'),'overview displays actual project counts');
  check(!(await page.locator('#rt-noc-hud').textContent()).includes('Ping'),'overview does not invent device telemetry');
  await page.locator('#switch-3d').click();await ready();await page.locator('.rt-scene-canvas').waitFor();
  check(await page.locator('.rt-webgl-error').count()===0,'3D canvas initializes with WebGL');
  await page.locator('[data-action="labels"]').click();await page.locator(`[data-label-id="${first.id}"]`).click();
  await panel('inspector');await page.locator('#transform-x').fill('1.25');await page.locator('#transform-x').press('Tab');await saved();after=await graph();
  check(after.devices[0].transform.x===1.25,'physical position can be edited in 3D');
  check(JSON.stringify(after.devices.map(d=>d.position))===JSON.stringify(positions),'physical movement preserves all 2D positions');
  await page.locator('#workspace-drawer-close').click();await page.screenshot({path:path.join(artifacts,'workspace.png'),fullPage:true});
  await go(`?page=bom&project=${projectId}`);await page.locator('#bom-tabs [data-type="cost"]').click();
  check((await page.locator('#planning-summary').textContent()).includes('Total pending'),'budget starts incomplete instead of fabricating costs');
  await page.locator('#budget-currency').selectOption('USD');await page.locator('#budget-labor').fill('25');await page.locator('#budget-tax').fill('10');
  for(const input of await page.locator('[data-price]').all())await input.fill('10');
  await page.locator('#planning-form [type="submit"]').click();await page.waitForFunction(()=>document.querySelector('#planning-state').textContent.startsWith('Saved'));
  check((await page.locator('#planning-summary').textContent()).includes('$291.50'),'budget sums actual quantities, user prices, labor and tax');
  await page.reload({waitUntil:'networkidle'});await page.locator('#bom-tabs [data-type="cost"]').click();
  check(await page.locator('#budget-labor').inputValue()==='25'&&await page.locator('#budget-currency').inputValue()==='USD','budget survives reload');
  const csvDownload=page.waitForEvent('download');await page.locator('#bom-export').click();const csv=await csvDownload;check(csv.suggestedFilename().endsWith('-cost.csv'),'saved budget exports as CSV');await csv.saveAs(path.join(artifacts,'budget.csv'));
  await page.locator('#bom-tabs [data-type="logistics"]').click();await page.locator('[data-packed]').first().check();await page.locator('[data-case]').first().fill('Case A');await page.locator('[data-weight]').first().fill('1.2');await page.locator('#planning-form [type="submit"]').click();await page.waitForFunction(()=>document.querySelector('#planning-state').textContent.startsWith('Saved'));
  await page.reload({waitUntil:'networkidle'});await page.locator('#bom-tabs [data-type="logistics"]').click();
  check(await page.locator('[data-packed]').first().isChecked()&&await page.locator('[data-case]').first().inputValue()==='Case A','packing list persists after reload');
  await page.locator('#bom-quotation').click();check(!(await page.locator('.quotation-doc').textContent()).includes('Certified'),'budget document does not fabricate services or certification');
  await page.pdf({path:path.join(artifacts,'budget.pdf'),format:'A4',printBackground:true});await page.locator('#modal-close').click();
  await page.locator('#bom-print-labels').click();
  const qrPayloads=['RT:'+cable.id,'RT:device-'+('a'.repeat(120))];
  for(const text of qrPayloads){
    const pixels=await page.evaluate(async text=>{
      const {generateQrSvg}=await import('./assets/js/qrcode.js');const svg=generateQrSvg(text,6,'#000','#fff');
      const img=new Image();img.src='data:image/svg+xml;base64,'+btoa(svg);await img.decode();
      const canvas=document.createElement('canvas');canvas.width=img.width;canvas.height=img.height;const ctx=canvas.getContext('2d');ctx.drawImage(img,0,0);
      return {data:[...ctx.getImageData(0,0,canvas.width,canvas.height).data],width:canvas.width,height:canvas.height};
    },text);
    const result=jsQR(new Uint8ClampedArray(pixels.data),pixels.width,pixels.height);
    check(result?.data===text,`QR decodes complete ${text.length}-character identifier`);
  }
  await page.pdf({path:path.join(artifacts,'cable-labels.pdf'),format:'A4',printBackground:true});await page.locator('#modal-close').click();
  await go(`?page=exports&project=${projectId}`);
  for(const format of ['json','csv','xlsx','pdf','svg','dxf','png']){const download=page.waitForEvent('download');await page.locator(`[data-export="${format}"]`).click();const result=await download;check(result.suggestedFilename().endsWith('.'+format),`${format.toUpperCase()} document downloads`);}
  for(const width of [1440,1024,390]){
    await page.setViewportSize({width,height:900});
    for(const route of ['dashboard','library','routing','workspace','bom']){
      await go(`?page=${route}&project=${projectId}`);if(['routing','workspace'].includes(route))await ready();else await page.waitForTimeout(100);
      check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),`${route} fits ${width}px viewport`);
      if(width===390&&route==='workspace')await page.screenshot({path:path.join(artifacts,'workspace-mobile.png'),fullPage:true});
    }
  }
  check(errors.length===0,'no uncaught browser errors: '+errors.join('; '));
  await writeFile(path.join(artifacts,'browser-results.json'),JSON.stringify({checks,errors,date:new Date().toISOString()},null,2));
  console.log(`${checks} browser checks passed. Artifacts: ${artifacts}`);
}catch(error){if(page){await page.screenshot({path:path.join(artifacts,'failure.png'),fullPage:true});console.error(await page.evaluate(()=>({selected:document.querySelector('.rt-device-node.is-selected')?.dataset.node,first:window.RT_WORKSPACE?.getGraph()?.devices[0],errors:document.querySelector('.form-error')?.textContent})));}await writeFile(path.join(artifacts,'server-failure.log'),logs);throw error;}
finally{if(browser)await browser.close();php.kill('SIGTERM');await new Promise(r=>php.once('exit',r));await rm(data,{recursive:true,force:true});}
