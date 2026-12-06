# Full-view workspace — 31 October 2026

Routing Designer and 3D Workspace now open directly into a viewport-filling project editor. A single **Workspace** button opens Project, Equipment, Inspector, Connections and Menu. The existing application navigation and account controls live in Menu. The regular site layout remains on other pages.

Above 800px, the drawer reserves 400px beside the interactive canvas. At 800px and below, it overlays an inert canvas and contains keyboard focus. Escape, the close button or the backdrop closes it; focus returns to Workspace. Cmd/Ctrl K opens Equipment search. Selecting a canvas object prepares Inspector without opening the drawer; adding a device or selecting a connection from the matrix opens Inspector explicitly.

The layout fills the browser viewport; it does not use the browser Fullscreen API. Project identity and save status remain visible. Canvas controls adapt to the actual remaining width, including a narrow desktop canvas beside an open drawer. Project loading failures retain an actionable Retry control and Menu navigation.

## Actual Agy CLI collaboration

Agy CLI created `assets/css/workspace-focus.css` using an agreed DOM contract. Codex implemented the native PHP shell and vanilla JavaScript drawer, integrated the stylesheet, and inspected rendered screenshots. Integration fixes include hidden-panel specificity, non-wrapping vertical project controls, sidebar transform reset, container-based canvas controls, and the existing reduced-motion preference on the HTML element. Agy also performed a read-only integration review. Its verified follow-ups were applied: single panel-owned scrolling, a fully scrollable Menu on short screens, compact equipment controls at short heights, tighter section buttons, and readable mobile form text. Legend overlap and navigation alignment had already been corrected. The proposed duplicate Cmd/Ctrl K listener issue was checked and rejected: initSearch already returns before binding on workspace routes.

No Node runtime, frontend framework or build step was added. Browser QA tools run outside the project. Existing user data and administrator credentials were not changed.

## Verification

Tests use temporary SQLite databases with XAMPP PHP, except the existing header smoke check and guest-only preview inspection on local Apache. The browser suite checks project creation, independent 2D/3D coordinates, undo/redo, autosave, rack planning, budget/packing persistence, QR decoding and native exports. The UI audit checks all ten pages, dialogs, keyboard flows and print output. The dedicated workspace suite checks six viewport sizes from 320×568 to 1440×900, exclusive panels, non-overlapping canvas controls, focus handling, short-height project tools and recovery after an injected bootstrap outage.

Artifacts and machine-readable results are in `tests/artifacts/`; Apache blocks access to this directory. Automated axe checks supplement screenshot inspection; they do not constitute a complete manual assistive-technology audit.

Verified results: 161 dedicated workspace checks, 48 browser regression checks, 32 header checks, and 26 interaction checks across 42 UI audit states. No runtime errors or automated WCAG A/AA violations were detected in the audited states. PHP lint and JavaScript syntax checks passed for the changed runtime files.
