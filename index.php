<?php
declare(strict_types=1);
require __DIR__.'/app/ui.php';
$pages = ['dashboard'=>'Dashboard','projects'=>'Projects','library'=>'Equipment Library','routing'=>'Routing Designer','workspace'=>'3D Workspace','bom'=>'Bill of Materials','exports'=>'Export & Document','settings'=>'Settings','admin'=>'Admin & Catalog','help'=>'Help Center'];
$page = isset($_GET['page']) && is_string($_GET['page']) && isset($pages[$_GET['page']]) ? $_GET['page'] : 'dashboard';
$isWorkspace=in_array($page,['routing','workspace'],true);
$navigation = ['dashboard'=>'home','projects'=>'folder','library'=>'library','routing'=>'route','workspace'=>'box','bom'=>'list','exports'=>'export','settings'=>'settings'];
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#07101F"><meta name="description" content="RouteTech — Plan, route, and visualize your equipment in 2D and 3D."><title><?= h($pages[$page]) ?> · RouteTech</title><link rel="icon" href="assets/images/brand.svg" type="image/svg+xml"><link rel="preload" href="assets/fonts/inter-latin.woff2" as="font" type="font/woff2" crossorigin><link rel="stylesheet" href="assets/css/app.css"><link rel="stylesheet" href="assets/css/editors.css"><link rel="stylesheet" href="assets/css/refinements.css"><link rel="stylesheet" href="assets/css/pages-polish.css"><link rel="stylesheet" href="assets/css/design-system.css"><?php if($isWorkspace): ?><link rel="stylesheet" href="assets/css/workspace-focus.css"><?php endif; ?><link rel="stylesheet" href="assets/css/print.css"><script type="importmap">{"imports":{"three":"./assets/vendor/three/three.module.js","three/addons/":"./assets/vendor/three/addons/"}}</script></head>
<body data-page="<?= h($page) ?>" <?= $isWorkspace?'class="workspace-focus"':'' ?>>
<a class="skip-link" href="#main">Skip to content</a><div class="sidebar-scrim" id="sidebar-scrim"></div>
<aside class="sidebar" id="sidebar" aria-label="Workspace navigation"><a href="./" class="brand" aria-label="RouteTech dashboard"><img src="assets/images/brand.svg" alt="" width="39" height="42"><span data-brand>RouteTech</span></a><button class="icon-button sidebar-close" id="sidebar-close" aria-label="Close navigation"><?= icon('close') ?></button>
<nav aria-label="Main navigation"><span class="nav-section-label" aria-hidden="true">WORKSPACE</span><?php foreach($navigation as $key=>$symbol): ?><?php if($key==='bom'): ?><span class="nav-section-label" aria-hidden="true">PROJECT RESOURCES</span><?php endif; ?><a class="nav-item <?= $key===$page?'active':'' ?>" href="?page=<?= $key ?>" <?= $key===$page?'aria-current="page"':'' ?> title="<?= h($pages[$key]) ?>"><?= icon($symbol) ?><span><?= h($pages[$key]) ?></span></a><?php endforeach; ?><a class="nav-item admin-nav <?= $page==='admin'?'active':'' ?>" href="?page=admin" <?= $page==='admin'?'aria-current="page"':'' ?> hidden><?= icon('shield') ?><span>Admin & Catalog</span></a></nav>
<div class="sidebar-bottom"><a class="sidebar-help" href="?page=help" title="Help Center" <?= $page==='help'?'aria-current="page"':'' ?>><?= icon('help') ?><span>Help & getting started</span></a><div class="workspace-note"><span class="status-dot"></span><span>Your ideas. Connected.</span></div><button class="sidebar-account" id="sidebar-account"><span class="avatar avatar-small" id="sidebar-initials">RT</span><span class="account-text"><strong id="account-name">Your workspace</strong><small id="account-caption">Sign in to save projects</small></span><?= icon('chevron') ?></button><button class="collapse-button" id="collapse-sidebar" title="Collapse sidebar"><?= icon('menu') ?><span>Collapse sidebar</span></button></div></aside>
<div class="app-body">
<header class="topbar">
  <button class="icon-button mobile-menu" id="mobile-menu" aria-label="Open navigation" aria-controls="sidebar" aria-expanded="false"><?= icon('menu') ?></button>
  <div class="header-context"><?= icon($navigation[$page]??'home') ?><span><small>YOUR WORKSPACE</small><strong><?= h($pages[$page]) ?></strong></span></div>
  <div class="global-search" role="search">
    <?= icon('search') ?>
    <input id="global-search" type="search" autocomplete="off" spellcheck="false" role="combobox" aria-haspopup="dialog" aria-controls="search-results" aria-expanded="false" aria-label="Search equipment, projects, and templates" placeholder="Search equipment, projects, templates…">
    <button id="search-clear" class="icon-button search-clear" aria-label="Clear search" hidden><?= icon('close') ?></button>
    <kbd id="search-shortcut" aria-hidden="true">⌘ K</kbd>
    <div id="search-results" class="search-results" role="dialog" aria-label="Search and quick actions" hidden></div>
    <span id="search-status" class="sr-only" role="status" aria-live="polite"></span>
  </div>
  <div class="top-actions">
    <a href="?page=help" class="icon-button has-tooltip" aria-label="Help center" data-tooltip="Help center"><?= icon('help') ?></a>
    <button class="icon-button notification-button has-tooltip" id="notifications" aria-label="Workspace updates" data-tooltip="Workspace updates"><?= icon('bell') ?><span class="notification-dot" hidden></span></button>
    <span class="header-divider" aria-hidden="true"></span>
    <button class="avatar has-tooltip" id="account-button" aria-label="Account" data-tooltip="Your account">RT</button>
  </div>
</header>
<main id="main" class="main-content <?= in_array($page,['routing','workspace'],true)?'editor-main':'' ?>" tabindex="-1"><?php $view = in_array($page,['routing','workspace'],true)?'editor':$page; require __DIR__.'/views/'.$view.'.php'; ?></main>
<footer class="app-footer"><div class="footer-dev-info"><span>Dibuat oleh <strong>Vibe Dev Lab</strong> · Hubungi Pengembang: <a href="https://wa.me/6282375429293" target="_blank" rel="noopener" class="footer-contact-link"><?= icon('phone') ?><strong>082375429293</strong></a></span></div><div class="footer-brand-info"><span>Designed for every connection.</span><a href="?page=help">RouteTech <span class="footer-version">/ 1.0</span></a></div></footer></div>
<dialog id="app-dialog" class="modal" aria-labelledby="modal-title"><div class="modal-top"><h2 id="modal-title"></h2><button class="icon-button" id="modal-close" aria-label="Close dialog"><?= icon('close') ?></button></div><div id="modal-body"></div></dialog><div class="toast-stack" id="toast-stack" role="status" aria-live="polite"></div>
<script>window.RT_PAGE=<?= json_encode($page) ?>;</script><script type="module" src="assets/js/app.js"></script></body></html>
