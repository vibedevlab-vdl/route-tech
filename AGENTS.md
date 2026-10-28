# RouteTech Collaboration Guide (Antigravity CLI & OpenAI Codex)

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

## 6. Expanded Equipment Library (68 Items, Oct 28, 2026)

The generic equipment library in `app/seeds.php` was expanded from 40 to **68 items** across 11 studio categories to support professional broadcast, podcast, live streaming, networking, and conference room designs:

* **Cameras & Video:** Studio Camera, Video Switcher, PTZ Broadcast Camera, Studio Teleprompter, 4×4 HDMI Matrix Switcher, 7" Camera Field Monitor, 4-Channel Quad Multiviewer.
* **Capture & Streaming:** USB Capture Card, Hardware Live Streaming Encoder, Broadcast Macro Controller (Stream Deck).
* **Audio:** Studio Microphone, Audio Mixer, Powered Speaker, Studio Headphones, USB Audio Interface, Direct Injection Box, Dual Wireless Microphone Receiver, Directional Shotgun Microphone, Table Boundary Microphone, Commercial Audio DSP Processor, Powered Studio Subwoofer, 4-Channel Headphone Amplifier.
* **Computers & Displays:** Production Computer, Production Laptop, Production Monitor, Room Projector, 75" Interactive Touch Display, Control Tablet / iPad Surface.
* **Networking:** Network Router, 8-Port Network Switch, 16-Port Managed PoE+ Switch, 24-Port Cat6 Patch Panel, Dante 2×2 Audio Network Bridge, Wireless Access Point, Network Camera, PoE Injector, HDBaseT HDMI Transmitter, HDBaseT HDMI Receiver.
* **Adapters & Converters:** HDMI Splitter 1×2, USB-C Dock, USB Ethernet Adapter, USB-C HDMI Adapter, HDMI Coupler, HDMI to SDI Converter, SDI to HDMI Converter, 3.5mm to 6.35mm Adapter.
* **Power & Protection:** DC Power Supply, Power Distribution Strip, 1500VA Rackmount UPS, Power Conditioner & Sequencer.
* **Lighting & Support:** Studio LED Light, RGBWW LED Pixel Tube Light, DMX Stage Lighting Controller, Camera Tripod, Microphone Stand, Broadcast Microphone Boom Arm.
* **Furniture & Racks:** Studio Desk, Studio Chair, Equipment Rack.
* **Cables & Connectors:** HDMI Cable, USB Cable, XLR Cable, Ethernet Cable, TRS Cable, SDI BNC Video Cable, 3.5mm Stereo Aux Cable, IEC C13 Power Cable.


