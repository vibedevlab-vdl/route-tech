# Full-view project workspace

User request: give the workspace the full screen area and move supporting sections behind one sidebar button, specifically when editing/creating projects. The user previously delegated UI decisions and requested actual Agy CLI cooperation. Native PHP/XAMPP remains mandatory.

Chosen implementation: both Routing Designer and 3D Workspace use a dedicated viewport-height shell, with the normal site header/sidebar/footer hidden only on those routes. A single Workspace toggle opens a drawer with Project, Equipment, Inspector, Connections and Menu sections. Desktop opening reserves drawer width beside the canvas; at 800px and below it overlays the stage with focus containment. Canvas selection updates Inspector without opening the drawer. Explicit add/connection inspection opens Inspector. All existing IDs and actions remain functional. Save status/project identity remain a small overlay. This is browser viewport layout, not the browser Fullscreen API.

Alternatives considered: browser fullscreen requires a gesture and hides browser controls, so does not meet automatic entry well; permanently collapsed icon rails still consume space and do not meet the one-button request. The chosen layout restores maximum canvas area on close while retaining editing controls.

Ownership: Codex owns PHP view/shell integration, workspace-panels.js, behavior changes, tests and documentation. Agy owns only the new assets/css/workspace-focus.css. Preserve all existing changes and data. No account creation, production data writes, or runtime/build dependencies are needed.

- [x] Implement editor shell and universal drawer with keyboard/focus/mobile handling.
- [x] Integrate Agy stylesheet; verify desktop/mobile, small heights and resize behavior.
- [x] Verify 2D/3D rendering, project creation, autosave, undo/redo, property editing, exports and leaving the editor.
- [x] Update affected UI regression tests and project documentation.
