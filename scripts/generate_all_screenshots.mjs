/**
 * Script to capture comprehensive high-resolution screenshots for RouteTech across all user roles:
 * 1. Guest / Tamu (Unauthenticated / Public)
 * 2. Administrator (role: admin)
 * 3. Regular User (role: user)
 */
import {spawn} from 'node:child_process';
import {mkdtemp, mkdir, copyFile, rm} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import path from 'node:path';
import {fileURLToPath} from 'node:url';

const {chromium} = await import('/Users/youthetreasure/.npm/_npx/e41f203b7505f1fb/node_modules/playwright/index.mjs');
const root = path.dirname(path.dirname(fileURLToPath(import.meta.url)));
const data = await mkdtemp(path.join(tmpdir(), 'rt-screenshots-'));

const outputDir = path.join(root, 'tests/artifacts/screenshots');
const brainDir = '/Users/youthetreasure/.gemini/antigravity/brain/68d5899c-b618-47c0-bab7-855254f53e11/screenshots';
await mkdir(outputDir, {recursive: true});
await mkdir(brainDir, {recursive: true});

const port = 27000 + Math.floor(Math.random() * 2000);
const base = `http://127.0.0.1:${port}/`;

console.log(`Starting isolated PHP server on port ${port}...`);
const server = spawn('/Applications/XAMPP/xamppfiles/bin/php', ['-n', '-S', `127.0.0.1:${port}`, '-t', root], {
  env: {...process.env, ROUTETECH_DB_DRIVER: 'sqlite', ROUTETECH_DATA_DIR: data},
  stdio: 'ignore'
});

let browser;

async function saveScreenshot(page, filename, options = {}) {
  const localPath = path.join(outputDir, filename);
  const brainPath = path.join(brainDir, filename);
  await page.screenshot({path: localPath, ...options});
  await copyFile(localPath, brainPath);
  console.log(`[Captured] ${filename}`);
}

try {
  // Wait for server to come up
  for (let i = 0; i < 80; i++) {
    try {
      if ((await fetch(base)).ok) break;
    } catch {}
    await new Promise(r => setTimeout(r, 100));
  }
  console.log('Server is ready.');

  browser = await chromium.launch({
    executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
    headless: true,
    args: ['--enable-webgl', '--use-gl=angle', '--use-angle=swiftshader', '--enable-unsafe-swiftshader']
  });

  const context = await browser.newContext({
    viewport: {width: 1440, height: 900},
    deviceScaleFactor: 2
  });

  const page = await context.newPage();
  const go = async (route) => {
    await page.goto(base + route, {waitUntil: 'networkidle'});
    await page.evaluate(() => document.fonts.ready);
    await page.waitForTimeout(400);
  };

  // =========================================================================
  // ROLE 1: GUEST / TAMU (UNAUTHENTICATED / PUBLIC)
  // =========================================================================
  console.log('\n--- Capturing Role: Guest (Public) ---');
  await go('');
  await page.locator('#popular-equipment .equipment-card').first().waitFor();
  await saveScreenshot(page, 'guest_01_dashboard.png', {fullPage: false});
  await saveScreenshot(page, 'guest_01_dashboard_full.png', {fullPage: true});

  // Open Login modal
  await page.locator('.hero [data-action="new-project"]').click();
  await page.locator('#modal-body #auth-form').waitFor();
  await saveScreenshot(page, 'guest_02_login_modal.png');

  // Switch to Register modal
  await page.locator('[data-mode="register"]').click();
  await page.locator('#auth-name').waitFor();
  await saveScreenshot(page, 'guest_03_register_modal.png');
  await page.locator('#modal-close').click();
  await page.locator('#app-dialog').waitFor({state: 'hidden'});

  // Attempt to access Admin page as Guest
  await go('?page=admin');
  await page.waitForSelector('.empty-state');
  await saveScreenshot(page, 'guest_04_admin_restricted.png');

  // Help Center as Guest
  await go('?page=help');
  await page.locator('.help-grid').waitFor();
  await saveScreenshot(page, 'guest_05_help_center.png');

  // =========================================================================
  // SETUP ADMIN ACCOUNT (First registered user)
  // =========================================================================
  console.log('\n--- Registering Administrator Account ---');
  await go('');
  await page.locator('.hero [data-action="new-project"]').click();
  await page.locator('[data-mode="register"]').click();
  await page.locator('#auth-name').fill('Administrator RouteTech');
  await page.locator('#auth-email').fill('admin@routetech.test');
  await page.locator('#auth-password').fill('admin-password-123');
  await page.locator('#auth-form [type="submit"]').click();

  // Create template project for admin
  await page.locator('#project-name').fill('Main Studio Complex');
  await page.locator('#project-template').selectOption('hybrid-av-studio');
  await page.locator('#modal-body form [type="submit"]').click();
  await page.waitForFunction(() => window.RT_WORKSPACE?.getGraph()?.devices?.length);
  const adminProjectId = new URL(page.url()).searchParams.get('project');
  console.log(`Admin project created: ${adminProjectId}`);

  // =========================================================================
  // ROLE 3 (PART 1): ADMINISTRATOR (role: admin)
  // =========================================================================
  console.log('\n--- Capturing Role: Administrator ---');
  await go('?page=dashboard');
  await page.waitForSelector('#sidebar-account');
  await saveScreenshot(page, 'admin_01_sidebar_menu.png');

  await go('?page=admin');
  await page.locator('.stats-grid').waitFor();
  await saveScreenshot(page, 'admin_02_panel_overview.png');

  await page.locator('#brand-form').scrollIntoViewIfNeeded();
  await saveScreenshot(page, 'admin_03_site_and_google_oauth.png');

  await page.locator('.admin-catalog').scrollIntoViewIfNeeded();
  await page.locator('#admin-catalog-rows tr').first().waitFor();
  await saveScreenshot(page, 'admin_04_shared_catalog_table.png');

  await page.locator('.admin-user').first().scrollIntoViewIfNeeded();
  await saveScreenshot(page, 'admin_05_user_management_single.png');

  await page.locator('.audit-row').first().scrollIntoViewIfNeeded();
  await saveScreenshot(page, 'admin_06_audit_log.png');

  // Edit equipment in catalog
  await page.locator('.admin-catalog').scrollIntoViewIfNeeded();
  await page.locator('[data-edit-definition]').first().click();
  await page.locator('#dev-name').waitFor();
  await saveScreenshot(page, 'admin_07_device_editor_modal.png');
  await page.locator('#modal-close').click();
  await page.locator('#app-dialog').waitFor({state: 'hidden'});

  // =========================================================================
  // SETUP REGULAR USER ACCOUNT (Second registered user)
  // =========================================================================
  console.log('\n--- Logging out Admin & Registering Regular User ---');
  await go('?page=dashboard');
  await page.locator('#sidebar-account').click();
  await page.locator('#logout').click();
  await page.waitForTimeout(600);

  // Register Regular User
  await go('');
  await page.locator('.hero [data-action="new-project"]').click();
  await page.locator('[data-mode="register"]').click();
  await page.locator('#auth-name').fill('VIBE LAB');
  await page.locator('#auth-email').fill('vibedevlab@gmail.com');
  await page.locator('#auth-password').fill('vibelab-password-123');
  await page.locator('#auth-form [type="submit"]').click();

  // Create template project for user
  await page.locator('#project-name').fill('Live Event AV Setup');
  await page.locator('#project-template').selectOption('hybrid-av-studio');
  await page.locator('#modal-body form [type="submit"]').click();
  await page.waitForFunction(() => window.RT_WORKSPACE?.getGraph()?.devices?.length);
  const userProjectId = new URL(page.url()).searchParams.get('project');
  console.log(`User project created: ${userProjectId}`);

  // =========================================================================
  // ROLE 2: REGULAR USER (role: user)
  // =========================================================================
  console.log('\n--- Capturing Role: Regular User ---');

  // 1. Dashboard User
  await go('?page=dashboard');
  await saveScreenshot(page, 'user_01_dashboard.png');

  // 2. Projects List
  await go('?page=projects');
  await page.locator('.project-grid').waitFor();
  await saveScreenshot(page, 'user_02_projects_list.png');

  // 3. New Project Modal
  await page.locator('.page-heading [data-action="new-project"]').click();
  await page.locator('#project-template').waitFor();
  await saveScreenshot(page, 'user_03_new_project_modal.png');
  await page.locator('#modal-close').click();
  await page.locator('#app-dialog').waitFor({state: 'hidden'});

  // 4. Import Project Modal
  await page.locator('[data-action="import"]').click();
  await page.locator('#project-file').waitFor();
  await saveScreenshot(page, 'user_04_import_project_modal.png');
  await page.locator('#modal-close').click();
  await page.locator('#app-dialog').waitFor({state: 'hidden'});

  // 5. Equipment Library
  await go('?page=library');
  await page.locator('#library-grid .equipment-card').first().waitFor();
  await saveScreenshot(page, 'user_05_equipment_library.png');

  // 6. Device Details Modal
  await page.locator('#library-grid .equipment-card').first().click();
  await page.locator('#modal-body .detail-grid').waitFor();
  await saveScreenshot(page, 'user_06_device_details_modal.png');
  await page.locator('#modal-close').click();
  await page.locator('#app-dialog').waitFor({state: 'hidden'});

  // 7. Custom Device Modal
  await page.locator('[data-action="custom-device"]').click();
  await page.locator('#dev-name').waitFor();
  await saveScreenshot(page, 'user_07_custom_device_modal.png');
  await page.locator('#modal-close').click();
  await page.locator('#app-dialog').waitFor({state: 'hidden'});

  // 8. 2D Routing Designer
  await go(`?page=routing&project=${userProjectId}`);
  await page.waitForFunction(() => window.RT_WORKSPACE?.getGraph()?.devices?.length);
  await page.locator('.rt-device-node').first().waitFor();
  await page.waitForTimeout(500);
  await saveScreenshot(page, 'user_08_routing_2d_editor.png');

  // 9. Cable Inspector
  const drawerToggle = page.locator('#workspace-toggle');
  if (!await page.locator('#workspace-drawer').isVisible()) {
    await drawerToggle.click();
    await page.waitForTimeout(300);
  }
  await page.locator('#workspace-panels [data-panel="connections"]').click();
  await page.locator('.connection-select').first().click();
  await page.locator('#cable-length').waitFor();
  await saveScreenshot(page, 'user_10_routing_cable_inspector.png');

  // 10. 2D Routing Simulation & Fault Injection
  await page.locator('#workspace-panels [data-panel="project"]').click();
  await page.locator('.tools-menu > summary').click();
  await page.locator('#toggle-simulate').click();
  await page.locator('#workspace-drawer-close').click();
  await page.waitForTimeout(500);
  await saveScreenshot(page, 'user_09_routing_simulation.png');

  // 11. 3D Workspace
  await go(`?page=workspace&project=${userProjectId}`);
  await page.waitForFunction(() => window.RT_WORKSPACE?.getGraph()?.devices?.length);
  await page.locator('.rt-scene-canvas').waitFor();
  await page.waitForTimeout(800);
  await saveScreenshot(page, 'user_11_workspace_3d.png');

  // 12. 19" Rack Elevation Planner Modal
  if (!await page.locator('#workspace-drawer').isVisible()) {
    await page.locator('#workspace-toggle').click();
    await page.waitForTimeout(300);
  }
  await page.locator('#workspace-panels [data-panel="project"]').click();
  await page.locator('.tools-menu > summary').click();
  await page.locator('#switch-rack').click();
  await page.locator('#rack-elevation').waitFor();
  await saveScreenshot(page, 'user_12_rack_elevation_planner.png');
  await page.locator('#modal-close').click();
  await page.locator('#app-dialog').waitFor({state: 'hidden'});

  // 13. BOM - Inventory Tab
  await go(`?page=bom&project=${userProjectId}`);
  await page.locator('#bom-table tbody tr').first().waitFor();
  await saveScreenshot(page, 'user_13_bom_inventory.png');

  // 14. BOM - Cable Schedule Tab
  await page.locator('#bom-tabs [data-type="cables"]').click();
  await page.waitForTimeout(300);
  await saveScreenshot(page, 'user_14_cable_schedule.png');

  // 15. BOM - Print Cable Labels Modal (with QR codes)
  await page.locator('#bom-print-labels').click();
  await page.locator('.label-sheet-grid').waitFor();
  await page.waitForTimeout(400);
  await saveScreenshot(page, 'user_15_cable_labels_qr_modal.png');
  await page.locator('#modal-close').click();
  await page.locator('#app-dialog').waitFor({state: 'hidden'});

  // 16. BOM - Logistics Packing List Tab
  await page.locator('#bom-tabs [data-type="logistics"]').click();
  await page.waitForTimeout(300);
  await saveScreenshot(page, 'user_16_logistics_packing.png');

  // 17. BOM - Quotation / RAB Tab
  await page.locator('#bom-tabs [data-type="cost"]').click();
  await page.waitForTimeout(300);
  await saveScreenshot(page, 'user_17_quotation_rab.png');

  // 18. Exports Page
  await go(`?page=exports&project=${userProjectId}`);
  await page.locator('.export-grid').waitFor();
  await saveScreenshot(page, 'user_18_exports.png');

  // 19. User Settings
  await go('?page=settings');
  await page.locator('.settings-grid').waitFor();
  await saveScreenshot(page, 'user_19_settings.png');

  // 20. Attempt to access Admin page as Regular User
  await go('?page=admin');
  await page.waitForSelector('.empty-state');
  await saveScreenshot(page, 'user_20_admin_forbidden.png');

  // =========================================================================
  // ROLE 3 (PART 2): RE-LOGIN ADMIN TO SHOW MULTI-USER MANAGEMENT
  // =========================================================================
  console.log('\n--- Re-logging in as Admin to capture multi-user management ---');
  await go('?page=dashboard');
  await page.locator('#sidebar-account').click();
  await page.locator('#logout').click();
  await page.waitForTimeout(600);

  // Log in as Admin
  await go('');
  await page.locator('.hero [data-action="new-project"]').click();
  await page.locator('#auth-email').fill('admin@routetech.test');
  await page.locator('#auth-password').fill('admin-password-123');
  await page.locator('#auth-form [type="submit"]').click();
  await page.waitForTimeout(600);

  // Go to Admin page and capture User Management with both accounts
  await go('?page=admin');
  await page.locator('.admin-user').nth(1).scrollIntoViewIfNeeded();
  await page.waitForTimeout(300);
  await saveScreenshot(page, 'admin_05_user_management_multi.png');

  console.log('\nAll role screenshots captured successfully!');
} catch (err) {
  console.error('Error during screenshot capture:', err);
  process.exitCode = 1;
} finally {
  await browser?.close();
  server.kill();
  await rm(data, {recursive: true, force: true});
  console.log('Server and browser cleanup completed.');
}
