/* Read-only browser check of real catalog image coverage on local XAMPP.
 * PLAYWRIGHT_PATH=/absolute/path/to/playwright/index.mjs node tests/equipment_art.mjs
 * No accounts, uploads, or production database changes are made.
 */
import assert from 'node:assert/strict';
import {mkdir,readFile,writeFile} from 'node:fs/promises';
import path from 'node:path';
import {fileURLToPath} from 'node:url';
const {chromium}=await import(process.env.PLAYWRIGHT_PATH||'playwright');
const root=path.dirname(path.dirname(fileURLToPath(import.meta.url))),base=process.env.ROUTETECH_URL||'http://localhost/route-tech/';
const output=path.join(root,'tests/artifacts/equipment-art');await mkdir(output,{recursive:true});
const browser=await chromium.launch({executablePath:process.env.CHROME_BINARY||'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
let checks=0;const errors=[],failures=[];const check=(ok,label)=>{assert.ok(ok,label);checks++;console.log('PASS '+label);};
try{
 const page=await browser.newPage();page.on('pageerror',e=>errors.push(e.message));
 page.on('response',r=>{if(r.status()>=400&&r.request().resourceType()==='image')failures.push(r.url());});
 const go=async route=>{await page.goto(base+'?page='+route,{waitUntil:'networkidle'});await page.waitForFunction(async()=>{const {state}=await import('./assets/js/api.js');return state.catalog.length>0;});};
 const artCheck=async(selector,label)=>{
  const cards=page.locator(selector);check(await cards.count()>0,label+' has equipment');
  check(await cards.locator(':scope > svg.icon').count()===0,label+' contains pictures for every item');
  const images=cards.locator('img');await images.evaluateAll(async els=>{await Promise.all(els.map(async e=>{e.loading='eager';await e.decode();}));});
  check(await images.evaluateAll(els=>els.every(e=>e.naturalWidth>0&&e.naturalHeight>0&&getComputedStyle(e).objectFit==='contain')),label+' raster images load and keep their proportions');
  check(await cards.locator('svg image').evaluateAll(els=>els.every(e=>{const m=e.getScreenCTM();return m&&Math.abs(m.a-m.d)<0.0001;})),label+' legacy illustrations keep their proportions');
 };
 for(const width of [1440,390]){
  await page.setViewportSize({width,height:900});await go('library');
  await page.locator('#library-grid .equipment-card').first().waitFor();
  const count=await page.evaluate(async()=>{const {state}=await import('./assets/js/api.js');return state.catalog.length;});
  check(await page.locator('#library-grid .equipment-card').count()===count,'Library renders the complete '+count+'-item catalog');
  await artCheck('#library-grid .product-art','Library '+width);await page.screenshot({path:path.join(output,'library-'+width+'.png')});
  await page.locator('#library-grid .equipment-card').first().click();await artCheck('#app-dialog .product-art','Details '+width);await page.screenshot({path:path.join(output,'details-'+width+'.png')});await page.locator('#modal-close').click();
  await go('routing');await page.waitForFunction(()=>window.RT_WORKSPACE?.getGraph());await page.locator('#workspace-toggle').click();await page.locator('[data-panel=equipment]').click();
  check(await page.locator('.asset-item').count()===count,'Workspace renders the complete catalog');await artCheck('#asset-list .product-art','Workspace '+width);await page.screenshot({path:path.join(output,'workspace-'+width+'.png')});
 }
 await go('dashboard');await page.locator('#popular-equipment .equipment-card').first().waitFor();await artCheck('#popular-equipment .product-art','Dashboard');
 // Uploaded images retain precedence over generated defaults. The mocked media response is read-only.
 const media='api/index.php?route=media/asset_0123456789abcdef01234567';
 const imageBytes=await readFile(path.join(root,'assets/images/equipment/monitor.webp'));
 await page.route('**/'+media,route=>route.fulfill({contentType:'image/webp',body:imageBytes}));
 const precedence=await page.evaluate(async media=>{
  const {deviceArt}=await import('./assets/js/ui.js');const fixture=document.createElement('div');fixture.id='art-fixture';
  fixture.innerHTML=deviceArt({id:'generic-monitor',name:'Uploaded monitor',kind:'monitor',image:media});document.body.append(fixture);fixture.querySelector('img').loading='eager';await fixture.querySelector('img').decode();
  const upload=fixture.querySelector('img').getAttribute('src')===media&&!fixture.firstElementChild.getAttribute('aria-label').includes('generic illustrative');fixture.remove();
  const local=deviceArt({id:'generic-monitor',name:'Existing art',kind:'monitor',image:'assets/images/studio-hero.png'}).includes('src="assets/images/studio-hero.png"');
  const safe=deviceArt({id:'generic-monitor',name:'Invalid path',kind:'monitor',image:'assets/images/../../secret.png'});return {upload,local,rejectTraversal:!safe.includes('secret.png')&&safe.includes('monitor.webp')};
 },media);
 check(precedence.upload,'Uploaded image takes precedence over the generated image');check(precedence.local,'Existing assigned local image is retained');check(precedence.rejectTraversal,'Invalid local path falls back to a safe image');
 const kindCoverage=await page.evaluate(async()=>{
  const {deviceArt}=await import('./assets/js/ui.js'),{state}=await import('./assets/js/api.js');return [...new Set(state.catalog.map(d=>d.kind))].map(kind=>({kind,hasImage:/<img |equipment-illustration/.test(deviceArt({id:'new-'+kind,name:'Custom '+kind,kind,image:''}))}));
 });check(kindCoverage.every(r=>r.hasImage),'Every supported equipment kind has a default picture');
 check(failures.length===0,'No image HTTP errors');check(errors.length===0,'No browser runtime errors');await writeFile(path.join(output,'report.json'),JSON.stringify({checks,errors,failures,kindCoverage},null,2));console.log(checks+' equipment image checks passed');
}finally{await browser.close();}
