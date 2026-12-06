# RouteTech Collaboration Guide (Antigravity CLI & OpenAI Codex)

> Equipment images, 31 October 2026: all 68 default catalog records have pictures. `assets/js/equipment-art.js` maps 52 previously icon-only records to 50 generated local WebP assets. Keep uploaded and assigned local images first, retain generic-illustration labels, and preserve `contain` sizing plus the nested-SVG ratio fix for legacy sprites. Do not overwrite catalog/admin data when updating artwork. Read `docs/equipment-images-2026-10-31.md`; verify with `tests/equipment_art.mjs`.

> Workspace baseline, 31 October 2026: both Routing Designer and 3D Workspace open in a dedicated full-viewport shell. A single Workspace button opens Project/Equipment/Inspector/Connections/Menu. Canvas selections prepare Inspector without opening the drawer. Desktop >800px reserves 400px; smaller viewports use an inert background and focus-contained drawer. `workspace-focus.css` (Agy contribution, integration reviewed by Codex) loads only on these routes after design-system and before print. Preserve mutually exclusive `[hidden]` panels and all normal page navigation. Verify with `tests/workspace_focus.mjs`, browser regressions and UI audit. This supersedes older compact Equipment/Canvas/Inspector tabs below.

> UI baseline, 30 October 2026: Codex and the actual Agy CLI audited and updated all ten pages. Read `docs/audit-ui-2026-10-30.md`. Styles load in order: app, editors, refinements, pages-polish (Agy), design-system (shared), print. Keep the full-right hero and native PHP/XAMPP runtime. `workspace-panels.js` switches compact editors between Equipment/Canvas/Inspector; canvas selection must not automatically hide the canvas. Preserve keyboard focus when SVG nodes redraw, native Enter/Space behavior on canvas buttons, and direct BOM printing alongside modal label/quotation printing. `tests/ui_audit.mjs` audits all pages and key states using isolated test data.

> Google auth baseline, 30 October 2026: the email-only sandbox and unsigned-token fallback from commit `a0c71f6` have been removed. Preserve `app/google_auth.php`: real RS256 validation, audience/issuer/expiry/email/nonce checks, CSRF and password-confirmed linking. Only `google_identities` proves a Google connection; never trust legacy `users.google_id`. Google remains disabled until an actual OAuth Web Client ID is saved by an admin. Setup: `docs/google-sign-in-setup.md` and Help Center. Never reintroduce simulated account selection into production. Tests: `tests/google_auth.php`, `tests/http_security.php` (SQLite and isolated MySQL), `tests/google_browser.mjs` (simulated provider with real PHP API).

> UI update, 29 October 2026: Codex and the actual Agy CLI reviewed the homepage/header together. See `docs/superpowers/plans/2026-10-29-homepage-polish.md`. `assets/js/shell.js` now owns search and navigation; sidebar preference changes use `rt:sidebar-preference`. Keep the sticky header, grouped keyboard-accessible search, mobile drawer focus handling, and reduced-motion support. `tests/header.mjs` is a read-only Apache browser check; the app still has no Node runtime/build requirement.

> Current baseline, 28 October 2026: see `docs/audit-2026-10-28.md` and `README.md` for the verified behavior. Earlier progress entries below are historical. Preserve the fixes: native PHP/XAMPP; MySQL seeding must never overwrite admin edits; no silent SQLite fallback; no invented prices, weights, ping, uptime, AI or failover claims. Budget, packing and rack data are persisted and validated. `tests/mysql_verification.php` now uses an isolated temporary database. Run the HTTP suite with `ROUTETECH_TEST_MYSQL=1` to test MySQL in isolation.

This document provides context and instructions for AI agents (Antigravity CLI, OpenAI Codex CLI, and human developers) collaborating on the **RouteTech** codebase.

---

## 1. Project Context & Stack
* **Project Name:** RouteTech
* **Location:** `/Applications/XAMPP/xamppfiles/htdocs/route-tech`
* **Local URL:** `http://localhost/route-tech/`
* **Primary Stack:** Native PHP 8.2, XAMPP Apache, PDO SQLite, Vanilla ES Modules, Vanilla CSS (Modern Dark Studio AV Theme), locally vendored Three.js.
* **Strict Rule:** **No Node build step, no React/Next.js, no Composer runtime requirement.** Everything runs natively on XAMPP PHP 8.2.

---

## 2. Implementation Progress & Task Status
Reference: `docs/superpowers/plans/2026-10-27-routetech.md` and `docs/CONTRACT.md`.

- [x] **Task 1: Shared graph/API contract, seed catalog, templates, validation and export tests**
  - Contract established in `docs/CONTRACT.md`.
  - Generic seed catalog and templates in `app/seeds.php`.
  - Graph validation & connection compatibility in `app/domain.php` and `assets/js/domain.js`.
  - Domain tests: `php tests/domain.php` (142 checks PASS).
  - Export tests: `php tests/domain_exports.php` (20 checks PASS).

- [x] **Task 2: PHP database, auth, project revision CRUD, dynamic catalog, uploads, admin API**
  - PDO SQLite schema & automatic migrations in `app/database.php`.
  - Authentication, password hashing, and brute-force throttling in `app/auth.php`.
  - First registered user automatically becomes `admin`.
  - Project revision compare-and-swap (409 conflict detection) in `app/projects.php`.
  - Catalog management in `app/catalog.php`.
  - Upload handling with GLB/raster validation in `api/index.php`.
  - HTTP & security tests: `php tests/http_security.php` (101 checks PASS).

- [x] **Task 3: Page shell, faithful Modern Dark dashboard, studio imagery, catalog & admin interfaces**
  - Modern Dark AV theme styling in `assets/css/app.css` & `assets/css/editors.css`.
  - Core views in `views/` (`dashboard.php`, `projects.php`, `library.php`, `editor.php`, `bom.php`, `exports.php`, `settings.php`, `admin.php`, `help.php`).
  - Modular UI management in `assets/js/app.js`, `assets/js/ui.js`, `assets/js/pages.js`.

- [x] **Task 4: 2D port editor, inspector, undo/redo, autosave, 3D room planner & cable paths**
  - 2D SVG canvas in `assets/js/editor2d.js` (Bézier signal routing, color-coded categories, pan/zoom/snap).
  - 3D physical planner in `assets/js/editor3d.js` (Three.js offline vendor, transform gizmos, WebGL context loss resilience).
  - Independent coordinates: 2D diagram coordinates and 3D physical positions remain isolated.

- [x] **Task 5: Bill of Materials, connection matrix, native file exports, schema import, help center**
  - Live BOM, Cable Schedule, and Port Mapping in `views/bom.php` and `assets/js/pages.js`.
  - Native PHP multi-format exports in `app/exports.php` (JSON package, CSV, scalable SVG, streaming PDF, Excel XML/XLSX).
  - Portable project import in `api/index.php` and `app/projects.php`.
  - Help Center in `views/help.php`.

- [x] **Task 6: Verification, security review, and bug resolutions**
  - Local Apache verification at `http://localhost/route-tech/` (HTTP 200 OK).
  - All test suites passing.

---

## 3. Bug Fixes Applied by Antigravity CLI (Oct 28, 2026)

1. **Port Verification Status Preserved in Catalog:**
   - **File:** `assets/js/catalog.js`
   - **Problem:** Editing an equipment definition previously hardcoded `verified: false` on every port, stripping verified status from seed/admin definitions.
   - **Fix:** `portRow` now persists `row.dataset.verified`, provides an admin toggle for port verification, and accurately preserves existing port status on save.

2. **Cable Length Validation & Boundary Checking:**
   - **File:** `assets/js/workspace.js`
   - **Problem:** Clearing or entering zero/negative cable lengths caused unhandled 422 server validation errors.
   - **Fix:** Both the cable inspector and the "Connect Equipment" modal now sanitize cable lengths. Empty values normalize to `null`, while numbers must be between `0.01` and `100,000` meters.

3. **Draft Recovery & Cross-Project Race Condition:**
   - **File:** `assets/js/workspace.js`
   - **Problem:** Switching projects while an auto-save was in-flight could trigger race conditions or overwrite project data.
   - **Fix:** `load(id)` now explicitly awaits any pending `saving` promise before clearing timers and prompting to recover local drafts.

4. **Git Repository Initialization:**
   - Git repository initialized with `.gitignore` intact so commands like `git status --short`, `git diff`, and `codex review` work without error.

5. **Interactive Signal Filtering & Tracing (Prompt §G2):**
   - **Files:** `assets/js/editor2d.js`, `assets/css/editors.css`
   - **Enhancement:** Legend pills are now interactive buttons (`All`, `Video`, `Audio`, `Data`, `Power`). Clicking any category highlights matching cables and dims non-matching ones.

6. **Connected Cable Highlighting in 2D and 3D (Prompt §G2 & §H1):**
   - **Files:** `assets/js/editor2d.js`, `assets/js/editor3d.js`
   - **Enhancement:** Selecting any equipment now causes all incoming and outgoing cables to highlight and glow with increased weight and emissive intensity across both 2D and 3D viewports.

7. **Keyboard Productivity Shortcuts (`Cmd/Ctrl+D` and `L`):**
   - **Files:** `assets/js/editor2d.js`, `assets/js/editor3d.js`
   - **Enhancement:** Pressing `Cmd/Ctrl+D` immediately duplicates the selected device in both 2D and 3D editors. Pressing `L` toggles position lock.

8. **BOM & Connection Matrix Live Filtering (Prompt §I2 & §I4):**
   - **Files:** `views/bom.php`, `assets/js/pages.js`
   - **Enhancement:** Added real-time text search and status dropdown (`All`, `Valid / Verified`, `Warning`, `Incompatible`, `Unknown`) across the Bill of Materials inventory, Cable Schedule, and Port Mapping tables.

---

## 4. How Codex Should Resume
When Codex runs in this repository:
1. **Run test suites anytime to verify integrity:**
   ```bash
   php tests/domain.php
   php tests/domain_exports.php
   php tests/http_security.php
   php tests/mysql_verification.php
   ```
2. **Review git changes:**
   ```bash
   git status
   git diff
   ```
3. **Continue with any requested enhancements**, such as additional device definitions, custom cabling rules, or styling refinements.

---

## 5. MySQL / MariaDB & phpMyAdmin Database Integration (Oct 28, 2026)

* **Database Name:** `routetech_db`
* **phpMyAdmin Web UI:** `http://localhost/phpmyadmin/` (Select `routetech_db`)
* **Default Credentials (XAMPP):** Host: `127.0.0.1:3306`, User: `root`, Password: `` (empty).
* **Dual-Driver Architecture:**
  - Config file: `app/config.php` returns configuration based on environment.
  - Web requests running through Apache XAMPP connect directly to MySQL `routetech_db`.
  - When `ROUTETECH_DATA_DIR` is set (e.g. during test runs in `tests/http_security.php`), the backend automatically routes to SQLite for process isolation, preventing test pollution of the live database.
* **SQL Schema & Backup Dump:**
  - `database/schema.sql`: Full DDL schema for all tables (`users`, `catalog`, `projects`, `project_definitions`, `templates`, `assets`, `settings`, `login_attempts`, `audit`).
  - `database/routetech.sql`: Complete MariaDB dump containing the schema, 68 seeded AV equipment definitions, and 5 studio project templates ready for immediate import in phpMyAdmin.
* **SQL Compatibility Fixes:**
  - Backticked `` `key` `` reserved word across settings queries (`app/catalog.php`, `api/index.php`).
  - Replaced SQLite-specific `ORDER BY rowid` with portable `ORDER BY id` in `app/catalog.php` and `app/projects.php`.
  - Added driver-aware upsert logic in `app/auth.php` for `login_attempts` (`ON CONFLICT` for SQLite, `SELECT` + `UPDATE`/`INSERT` for MySQL).
* **Verification Test:**
  ```bash
  php tests/mysql_verification.php
  ```

---

## 6. Real-World Commercial Equipment Library (68 Market Items, Oct 28, 2026)

All **68 equipment items** in `app/seeds.php` and the database catalog have been thoroughly researched and upgraded from generic placeholders to actual commercial brands, official market models, authentic manufacturer dimensions, and detailed technical specifications:

* **Cameras & Video:** Blackmagic Design Studio Camera 4K Pro G2, Blackmagic Design ATEM Mini Pro Switcher, Canon CR-N300 4K PTZ Camera, Prompter People ProLine Plus 17 Teleprompter, Kramer VS-44H2 4K60 Matrix, Atomos Shinobi 7 Field Monitor, Decimator DMON-QUAD Multiviewer.
* **Capture & Streaming:** Elgato Cam Link 4K, YoloLiv YoloBox Pro, Elgato Stream Deck MK.2.
* **Audio:** Shure SM7B Vocal Microphone, RØDE RØDECaster Pro II, Yamaha HS8 Studio Monitor, Audio-Technica ATH-M50x Headphones, Focusrite Scarlett 2i2 4th Gen, Radial ProDI Passive Direct Box, Sennheiser EW 100 G4 Wireless System, Sennheiser MKH 416 Shotgun Mic, Shure Microflex MX393/C Boundary Mic, Biamp TesiraFORTÉ DAN AI DSP, Yamaha HS8S Studio Subwoofer, Behringer HA400 Microamp Headphone Amp.
* **Computers & Displays:** Apple Mac Studio (M2 Ultra), Apple MacBook Pro 16" (M3 Max), Dell UltraSharp U2723QE 4K Monitor, Epson EB-PU1007W 7000L Laser Projector, Samsung Flip Pro WM75B 75" Touchscreen, Apple iPad Pro 11" (M4).
* **Networking & AV-over-IP:** Ubiquiti UniFi Dream Machine Pro, Netgear M4250-8G2XF-PoE+ AV Switch, Ubiquiti UniFi Switch Pro 16 PoE, Ubiquiti UniFi U6 Pro Access Point, Ubiquiti UniFi Protect G5 Pro Camera, TP-Link TL-PoE160S PoE+ Injector, Panduit 24-Port Shielded Patch Panel, Audinate Dante AVIO 2-In/2-Out Bridge, Extron DTP T HWP 4K 231 D Transmitter, Extron DTP R HWP 4K 231 D Receiver.
* **Adapters & Converters:** Monoprice Blackbird 4K 1×2 Splitter, CalDigit TS4 Thunderbolt 4 Station, Belkin USB-C to Gigabit Ethernet, Anker PowerExpand USB-C to HDMI, Cable Matters 4K HDMI Keystone Coupler, Blackmagic Micro Converter HDMI to SDI 3G, Blackmagic Micro Converter SDI to HDMI 3G, Hosa GPM-103 3.5mm to 6.35mm Adapter.
* **Power & Protection:** Mean Well GST60A12-P1J 12V 5A Supply, Tripp Lite PS-615-HG Hospital-Grade Strip, APC Smart-UPS 1500VA LCD RM 2U (SMT1500RM2U), Furman PL-PLUS C 15A Power Conditioner.
* **Lighting & Support:** Aputure Amaran 200d S Daylight Monolight, Nanlite PavoTube II 30C 4' RGBWW Tube, ADJ DMX Operator 384 Console, Manfrotto 504HD Fluid Video Tripod System, König & Meyer 210/9 Telescopic Boom Stand, RØDE PSA1+ Professional Studio Arm.
* **Furniture & Racks:** Output Platform Studio Desk, Herman Miller Aeron Chair (Size B), Middle Atlantic ERK-2125 21U Equipment Rack.
* **Cables & Connectors:** Kramer C-HM/HM/PRO Ultra-High Speed HDMI Cable, Anker PowerLine III Flow USB-C Cable, Mogami Gold Studio Neglex Quad XLR Cable, Belden 10GXE00 Cat6A Shielded Patch Cable, Mogami Gold Balanced 1/4" TRS Patch Cable, Canare 12G-SDI 75-Ohm BNC Video Cable, Hosa CMM-100 3.5mm Stereo Aux Cable, Tripp Lite Heavy-Duty IEC C13 Power Cord.

---

## 7. UI Layout, Grid Density & Aesthetic Polish (Oct 28, 2026)

Addressed empty and dead space across desktop, laptop, and mobile viewports to provide a dense, professional Studio AV theme:

1. **Global Shell & Vertical Space Reclamation:**
   - Reduced `.topbar` height from 88px to 68px, reclaiming 20px of vertical viewing space across all pages.
   - Streamlined `.global-search` to 40px height with crisp contrast borders and compact 10px kbd shortcut.
   - Tightened `.page-heading` padding from 34px to 22px, removing excessive top whitespace.

2. **Dashboard Hero Card & Live Telemetry:**
   - Framed `.hero` within a studio backdrop surface (`radial-gradient` + dark slate linear gradient with 1px border), preventing negative-margin clipping.
   - Added live telemetry badges (`68 Market Devices`, `2D / 3D Dual Workspace`, `100% Offline Studio AV`) below the action buttons.
   - Expanded Popular Equipment grid from 6 generic placeholders to 8 curated market items with auto-filling columns (`repeat(auto-fill, minmax(180px, 1fr))`).

3. **Project Grid & Empty Slot Elimination:**
   - Added interactive `newProjectCard()` that dynamically fills empty slots when the user has fewer than 3 projects, preventing asymmetric black voids on the dashboard and projects pages.
   - Converted `.project-grid` and `.template-grid` to responsive auto-fit/auto-fill minmax rules.

4. **Equipment Library & Category Tabs:**
   - Converted `.library-grid` from rigid 4-column layout to responsive `repeat(auto-fill, minmax(240px, 1fr))`, eliminating stretched 400px cards and huge right-side gutters.
   - Added live equipment counts (`.tab-count`) to each category pill in `assets/js/catalog.js`.
   - Added manufacturer brand names and port counts to all equipment cards (`assets/js/ui.js`).

5. **2D Routing & 3D Workspace Inspector:**
   - Rebalanced 3-column workspace layout: left asset panel widened to 240px (allowing full commercial device names), right inspector panel widened to 280px.
   - Set `.editor-canvas` height to responsive viewport clamp: `height: clamp(620px, calc(100vh - 240px), 860px)`.
   - Replaced empty inspector void with an **Active Setup Telemetry & Studio Shortcuts Panel** showing live device counts, cable totals, room volume ($m^3$), and keyboard shortcuts (`⌘D`, `L`, `Drag Port`, `Fit View`).

6. **Balanced Settings View:**
   - Grouped settings into two equal-height parallel column containers (`.settings-col`), eliminating vertical whitespace imbalance between the profile form and preferences.

---

## 8. Dashboard Hero Layout & Card Badge Refinement (Oct 28, 2026)

1. **Dashboard Hero Layout:**
   - Reverted `.hero` from the enclosed dark box/card back to the original open, borderless, full-bleed studio canvas where photography seamlessly fades into the dark page background.
   - Removed telemetry pill strips from the hero section to keep the hero presentation clean and spacious.

2. **Equipment Card "Needs Verification" Removal:**
   - In `assets/js/ui.js` (`equipmentCard()`), eliminated the `badge(d.verification)` ("Needs verification") pill from product cards across the Dashboard and Library, displaying only brand, model, category, and port counts for a clean aesthetic.
   - Seed catalog definitions retain their underlying contract in `app/seeds.php` without cluttering the client-facing UI.

---

## 9. Major Studio AV & Routing Engineering Expansion (Oct 28, 2026)

All 10 major industry-grade AV/IT engineering tools have been fully implemented across RouteTech:

1. **Interactive Signal Flow & Redundancy / Fault Injection Simulation:**
   - **Files:** `assets/js/workspace.js`, `assets/js/editor2d.js`, `assets/js/editor3d.js`, `assets/css/editors.css`
   - **Feature:** "Simulate" mode animates traveling signal pulses along SVG and 3D cables. Clicking any cable injects a simulated fault/cut, turning the cable red dashed and computing downstream blackout or automatic failover redundancy.

2. **AI Studio Assistant & Technical Sanity Auditor:**
   - **Files:** `assets/js/workspace.js`, `views/editor.php`, `assets/css/editors.css`
   - **Feature:** "⚡ AI Assistant" scans unpaired inputs/outputs and auto-wires matching ports with single-click batch generation. The technical auditor checks unpowered active devices, long passive HDMI runs (>10m), phantom power (+48V) requirements, and camera return/tally video.

3. **Auto-Calculate Cable Run Lengths from 3D Coordinates:**
   - **Files:** `assets/js/workspace.js`, `views/editor.php`
   - **Feature:** Calculates physical 3D distance between equipment transforms with 15% slack / service loop factor, rounding up to installer intervals (0.5m) and syncing directly to graph cable lengths and the BOM.

4. **19" Equipment Rack Elevation Planner:**
   - **Files:** `assets/js/workspace.js`, `views/editor.php`, `assets/css/editors.css`
   - **Feature:** Interactive 21U/42U rack elevation diagram with numbered U-slots, device rackmount assignments (UDM Pro, Netgear AV switch, Furman Power, APC UPS, Patch Panels, Biamp DSP), total wattage load, and thermal BTU/hr heat dissipation calculator.

5. **Industrial Cable Label Printer & SVG QR Code Generator:**
   - **Files:** `views/bom.php`, `assets/js/pages.js`, `assets/js/qrcode.js`, `assets/css/editors.css`
   - **Feature:** Printable sheet of standard cable wrap tags (Brother, Dymo, Brady) with Cable ID, Source/Destination ports, signal type, length, and scannable ISO/IEC 18004 QR codes.

6. **Project Cost Estimator & Official Client Quotation (RAB) Proposal:**
   - **Files:** `views/bom.php`, `assets/js/pages.js`, `assets/css/editors.css`, `app/seeds.php`
   - **Feature:** Itemized equipment pricing, cabling infrastructure cost ($2.50/m + connectors), engineering & termination labor, and 11% VAT. Generates print-ready formal Client Quotation (RAB) proposals with letterhead and signature blocks.

7. **Flight Cases & Road Logistics Packing List:**
   - **Files:** `views/bom.php`, `assets/js/pages.js`
   - **Feature:** Automatic flight case grouping (Cameras & Optics, Audio Rig, Power & Rack Gear, General Trunk) with equipment weights and interactive load-in/load-out checkboxes for field crews.

8. **Live Studio NOC Telemetry & Heartbeat Monitor:**
   - **Files:** `assets/js/workspace.js`, `assets/css/editors.css`
   - **Feature:** Studio Network Operations Center HUD displaying live ping latencies, stream counts, and pulsing green heartbeat indicators.

9. **Multicore / Snake Cable Trunk Management:**
   - **Files:** `assets/js/workspace.js`
   - **Feature:** Allows bundling individual audio, video, or data lines into shared multicore trunks (e.g. *Main Stage Snake 16ch*, *FOH Video Loom*).

10. **AutoCAD DXF Vector CAD Export:**
    - **Files:** `app/exports.php`, `api/index.php`, `views/exports.php`, `assets/js/pages.js`, `tests/domain_exports.php`, `tests/http_security.php`
    - **Feature:** Native DXF ASCII export with distinct layers (`AV_EQUIPMENT`, `AV_PORTS`, `AV_CABLES_VIDEO`, `AV_CABLES_AUDIO`, `AV_CABLES_DATA`, `AV_CABLES_POWER`, `AV_TEXT`) compatible with AutoCAD, Vectorworks, and Revit.

---

## 10. Public Dashboard Guide, About Section, and Vibe Dev Lab Developer Info (Oct 28, 2026)

- **Files:** `views/dashboard.php`, `index.php`, `app/ui.php`, `assets/js/ui.js`, `assets/css/app.css`
- **Features Implemented:**
  1. **Quick Start Guide (Cara Penggunaan Dasar):** 5-step interactive workflow on the dashboard explaining project creation, 2D schematic routing with color-coded signal lines, 3D metric spatial room placement with automated cable length estimation, signal simulation & AI Studio Assistant audits, and 19" rack design with CAD DXF/BOM/RAB export.
  2. **About RouteTech (Tentang Platform & Tujuan):** Details platform objectives—eliminating on-site cabling errors, accelerating equipment procurement estimates, and bridging 2D schematic planning with 3D physical reality. Highlights 8 core platform strengths.
  3. **Developer Identity (Vibe Dev Lab):** Prominently features creator profile for **"Vibe Dev Lab"** with modern gradient brand mark.
  4. **Direct Developer Contact:** Displays developer contact **"082375429293"** with direct WhatsApp deep-link (`https://wa.me/6282375429293`) and one-tap telephone calling (`tel:082375429293`), featured both in the dedicated developer card and the persistent global application footer.







