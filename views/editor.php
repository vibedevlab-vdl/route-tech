<div class="workspace-stage" id="workspace-stage">
  <header class="workspace-focus-bar">
    <button type="button" id="workspace-toggle" class="workspace-toggle" aria-label="Open Workspace panel" aria-controls="workspace-drawer" aria-expanded="false"><?= icon('menu') ?><span>Workspace</span></button>
    <div class="workspace-session"><h1 class="workspace-mode-label"><?= $page==='routing'?'2D Routing':'3D Workspace' ?></h1><strong id="workspace-project-name">Loading project…</strong></div>
    <span id="save-status" class="save-status" role="status">Loading project…</span>
  </header>
  <div class="workspace-layout"><div class="editor-center" id="canvas-panel"><div id="editor-canvas" class="editor-canvas"><div class="empty-state"><span class="feature-icon"><?= icon($page==='routing'?'route':'box') ?></span><h2>Bring your setup to life</h2><p>Your workspace is loading.</p></div></div><div class="editor-statusbar"><span id="graph-counts">0 devices · 0 connections</span><span id="editor-hint"><?= $page==='routing'?'Drag to arrange · Connect from port to port':'Orbit to explore · Dimensions are estimates' ?></span></div></div></div>
</div>
<button type="button" id="workspace-drawer-backdrop" class="workspace-drawer-backdrop" tabindex="-1" aria-label="Close workspace panel" hidden></button>
<aside id="workspace-drawer" class="workspace-drawer" aria-labelledby="workspace-drawer-title" hidden>
  <div class="workspace-drawer-heading"><div><span class="eyebrow small">YOUR CREATIVE WORKSPACE</span><h2 id="workspace-drawer-title">Workspace panel</h2></div><button type="button" id="workspace-drawer-close" class="icon-button" aria-label="Close workspace panel"><?= icon('close') ?></button></div>
  <nav class="workspace-panels" id="workspace-panels" aria-label="Workspace sections">
    <button type="button" data-panel="project" aria-controls="project-panel" aria-pressed="false">Project</button>
    <button type="button" data-panel="equipment" aria-controls="equipment-panel" aria-pressed="true">Equipment</button>
    <button type="button" data-panel="inspector" aria-controls="inspector-panel" aria-pressed="false">Inspector</button>
    <button type="button" data-panel="connections" aria-controls="connections-panel" aria-pressed="false">Connections</button>
    <button type="button" data-panel="navigation" aria-controls="navigation-panel" aria-pressed="false">Menu</button>
  </nav>
  <div class="workspace-drawer-body">
    <section id="project-panel" aria-label="Project controls" hidden>
      <div class="panel-title"><h2>Project controls</h2></div>
      <div class="editor-heading-actions"><button class="button primary small-button" data-action="new-project"><?= icon('plus') ?>New Project</button></div>
      <div class="workspace-toolbar">
        <div class="project-switcher"><?= icon('folder') ?><select id="workspace-project" aria-label="Select project"><option>Loading projects…</option></select></div>
        <div class="segmented mode-switch"><a href="?page=routing" id="switch-2d" class="<?= $page==='routing'?'selected':'' ?>" <?= $page==='routing'?'aria-current="page"':'' ?>>2D Routing</a><a href="?page=workspace" id="switch-3d" class="<?= $page==='workspace'?'selected':'' ?>" <?= $page==='workspace'?'aria-current="page"':'' ?>>3D Workspace</a></div>
        <div class="workspace-tools">
          <div class="history-tools"><button class="icon-button" id="undo" title="Undo (Ctrl/⌘ Z)" aria-label="Undo" disabled><?= icon('undo') ?></button><button class="icon-button" id="redo" title="Redo (Ctrl/⌘ Shift Z)" aria-label="Redo" disabled><?= icon('redo') ?></button><button class="icon-button" id="fit-view" title="Fit to view" aria-label="Fit to view"><?= icon('expand') ?></button></div>
          <details class="tools-menu"><summary class="button secondary small-button"><?= icon('settings') ?>Tools <?= icon('chevron') ?></summary><div class="tools-popover">
            <button id="studio-assistant"><?= icon('route') ?><span>Connection review<small>Check ports and review draft links</small></span></button>
            <button id="auto-calc-lengths"><?= icon('cable') ?><span>Estimate cable routes<small>3D positions + waypoints + 15% slack</small></span></button>
            <button id="switch-rack"><?= icon('server') ?><span>Rack layout<small>Place devices in numbered rack units</small></span></button>
            <?php if($page==='routing'): ?><button id="toggle-simulate"><?= icon('play') ?><span>Connection preview<small>Illustrate paths and interruptions</small></span></button><?php endif; ?>
            <button id="toggle-noc"><?= icon('list') ?><span>Project overview<small>Device, cable and revision counts</small></span></button>
          </div></details>
          <button class="button primary small-button" id="save-project"><?= icon('save') ?>Save</button>
          <button class="icon-button" id="workspace-export" title="Export workspace" aria-label="Export workspace"><?= icon('download') ?></button>
        </div>
      </div>
    </section>
    <aside class="asset-panel" id="equipment-panel" aria-label="Equipment browser"><div class="panel-title"><h2>Equipment</h2><span id="asset-count" class="count-pill">0</span></div><div class="search-input compact"><?= icon('search') ?><input type="search" id="asset-search" placeholder="Find a device…" aria-label="Find equipment"></div><select id="asset-category" aria-label="Equipment category"><option value="all">All categories</option></select><div class="asset-list" id="asset-list"></div><a href="?page=library" class="text-link asset-footer">Open Library <?= icon('arrow') ?></a></aside>
    <aside class="inspector-panel" id="inspector-panel" aria-label="Equipment and project properties" hidden><div class="panel-title"><h2>Inspector</h2><button id="clear-selection" class="icon-button" aria-label="Clear selection"><?= icon('close') ?></button></div><div id="inspector-content" class="inspector-content"><div class="inspector-empty"><?= icon('box') ?><h3>Studio Inspector</h3><p>Select equipment or a cable to inspect ports and properties.</p></div></div></aside>
    <section class="connections-panel" id="connections-panel" aria-label="Project connections" hidden><div class="section-heading"><div class="button-row"><h2>Connection Matrix</h2><span id="connection-count" class="count-pill">0</span></div><button class="text-button" id="manual-connect"><?= icon('plus') ?>Add Connection</button></div><div class="table-scroll" tabindex="0" role="region" aria-label="Connection matrix"><table><thead><tr><th>Cable</th><th>From / port</th><th>To / port</th><th>Type</th><th>Length</th><th>Status</th></tr></thead><tbody id="connection-rows"></tbody></table></div></section>
    <section id="navigation-panel" aria-label="Application menu" hidden></section>
  </div>
</aside>
