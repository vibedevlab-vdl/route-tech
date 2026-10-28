# RouteTech Native PHP Implementation Plan

**Goal:** Deliver a working equipment planner in XAMPP, matching the supplied Modern Dark dashboard and linking projects, port routing, physical 3D, BOM, export and administration.
**Architecture:** Native PHP 8.2 pages and JSON API, PDO SQLite outside the web root, cookie sessions with CSRF and ownership checks. Browser ES modules implement interactions; locally vendored Three.js powers only the 3D editor. No Node runtime, build step, React, or Next.js.
**Spec:** `docs/reference/Prompt.md`, `dashboard.png`, `palette.png`; current user requirement overrides the suggested framework stack: native PHP on XAMPP.

## Decisions
- User has authorized implementation after blueprint review. Continue autonomously with the supplied design rather than reopening design approval.
- Keep application at `/Applications/XAMPP/xamppfiles/htdocs/route-tech`, served by existing XAMPP Apache at `http://localhost/route-tech/`.
- SQLite is available in XAMPP PHP and provides durable storage without requiring database credentials. Store data outside htdocs, with configurable path.
- The first account created locally becomes administrator; never ship default passwords. Visitors browse catalog and demos read-only. Register/login to save private projects.
- Generic device definitions are explicitly labeled as unverified examples. Brand imagery and specifications must not imply manufacturer verification.
- Ship complete fundamental workflows first; record advanced features and unsupported formats honestly.

## Tasks
- [x] 1. Shared graph/API contract, realistic generic seed catalog, templates, validation and export tests.
- [x] 2. PHP database, authentication, authorization, project revision CRUD, dynamic catalog, uploads and admin API with integration tests.
- [x] 3. PHP page shell, faithful dashboard, responsive styling, generated studio imagery, catalog/project/account/admin interfaces.
- [x] 4. 2D port editor, inspector, undo/redo, autosave, physical 3D transforms with independent coordinates, cable paths.
- [x] 5. BOM, connection matrix, real file exports, schema import and user documentation.
- [x] 6. Verify XAMPP URL, API security, save/reload, demo journey, screenshot desktop/mobile, independent code review and fix findings.

## Review focus
Cross-user project access; CSRF/session transitions; invalid graph references and stale revisions; coordinates changed independently in 2D/3D; unknown capabilities never reported valid; imports and uploads; autosave failures/navigation; escaping names in HTML, CSV, SVG and PDF; empty catalogs and deleted definitions.

## Progress
- Implementation delivered natively on XAMPP Apache and PHP 8.2.
- 142 domain checks and 20 export checks PASS (`tests/domain.php`, `tests/domain_exports.php`).
- 101 HTTP security & integration checks PASS (`tests/http_security.php`).
- Antigravity CLI resolved pending Codex review items:
  1. Port verification persistence during device catalog editing (`assets/js/catalog.js`).
  2. Cable length boundary validation (0.01 - 100,000m or null) in inspector and connection modal (`assets/js/workspace.js`).
  3. In-flight auto-save synchronization during project switching & draft restoration (`assets/js/workspace.js`).
  4. Git repository initialized to support `git status`, `git diff`, and Codex reviews.
- See `AGENTS.md` in repository root for agent collaboration protocol.
