# Homepage and header refinement

> Implementation: Codex, inline. Design review: Antigravity CLI, project `28196802-2446-4a70-84bb-9e61435001cf`, 29 October 2026. User delegated design decisions to both agents.

**Goal:** Make the Modern Dark homepage easier to navigate and more polished without changing the native PHP/XAMPP stack.

**Architecture:** PHP renders the shell. A small vanilla JS shell module owns search and navigation behavior. Existing CSS tokens and local studio imagery remain the visual foundation.

**Spec:** `docs/reference/Prompt.md`, dashboard and palette references, current user request.

## Shared design decisions

Agy read `index.php`, `views/dashboard.php`, `assets/css/refinements.css` and `assets/js/app.js`. It recommended grouped search results with platform-specific shortcuts, consistent hover/focus/press feedback, and Escape/focus restoration for the mobile drawer. It cautioned against an additional scroll-dependent New Project CTA and tablet header crowding. Codex accepts the single hero CTA and only shows header context on wide screens.

Codex adds empty-query quick links, honest no-results messaging, sticky header, explicit search accessibility state, focus containment for the mobile drawer, and restoring desktop navigation on resize. Existing reduced-motion rules already disable transitions; the new rules also suppress static hover transforms. No animation library is needed.

## Implementation and review

- [x] Add browser checks for search keyboard navigation, dismissal, mobile focus, responsive sizes, and reduced motion. Establish the expected failure before implementation.
- [x] Update `index.php`, `assets/js/app.js`, and add `assets/js/shell.js` for the shell interactions. Preserve authentication and existing delegated actions.
- [x] Refine the header, hero, cards and navigation in `assets/css/refinements.css`. Preserve four feature cards followed by six equipment cards. No fake metrics or decorative controls.
- [x] Verify using XAMPP Apache, the focused browser checks and the existing isolated browser regression. Inspect desktop/mobile screenshots. Ask Agy to review concrete changes and resolve material findings.

Review focus: long equipment names, zero results, tabbing away, mobile/desktop resize after sidebar collapse, and reduced-motion settings. No live data mutation, package installation, app build pipeline, database changes, or external publishing.

## Verification and follow-up review

- `tests/header.mjs`: 32 checks against the actual Apache installation, as a guest in an isolated browser context. Keyboard selection, escaped query text, no-results state, drawer focus loop, resize, 320–1440px widths, OS reduced motion and saved preferences covered. Initial empty-query and settings-sync failures were reproduced before fixes.
- `tests/browser.mjs`: 48 checks passed against temporary SQLite using XAMPP PHP, including account/project flow, 2D/3D, persistence, planning, QR decoding, seven exports, and page layouts.
- PHP syntax checks for both changed views, JavaScript syntax checks, and `git diff --check` passed. Desktop and mobile screenshots inspected in `tests/artifacts/`.
- Agy's second read-only CLI review inspected the implemented shell and reported no blockers. This was a static review, not a separate browser test. Codex additionally repaired sidebar preference synchronization in `pages.js` and restored saved reduced-motion preferences during shell initialization.
- Production continues to use Apache and native PHP/MySQL. Node is used only for optional development tests.
