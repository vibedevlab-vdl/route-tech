<?php
declare(strict_types=1);
function h(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function icon(string $name, string $class = ''): string {
    $paths = [
        'home'=>'<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>',
        'folder'=>'<path d="M3 7V5a2 2 0 0 1 2-2h5l2 3h7a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M3 10h18"/>',
        'library'=>'<rect x="3" y="5" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/><rect x="14" y="16" width="7" height="5" rx="1.5"/>',
        'route'=>'<rect x="3" y="3" width="6" height="6" rx="1.5"/><rect x="15" y="15" width="6" height="6" rx="1.5"/><path d="M9 6h6a3 3 0 0 1 0 6H9a3 3 0 0 0 0 6h6"/>',
        'box'=>'<path d="m12 3 9 5v9l-9 5-9-5V8zM3 8l9 5 9-5M12 13v9M7.5 5.5l9 5"/>',
        'list'=>'<rect x="5" y="4" width="14" height="18" rx="2"/><path d="M9 4V2h6v2M9 9h6M9 13h6M9 17h4"/>',
        'export'=>'<path d="M14 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7M14 3v7h7M14 3l7 7M8 16l3-3 3 3M11 13v6"/>',
        'settings'=>'<path d="m9 3 1-1h4l1 3 3 1 3 2-1 3v3l1 3-3 2-3 1-1 2h-4l-1-3-3-1-3-2 1-3v-3L3 7l3-2z"/><circle cx="12" cy="12" r="3"/>',
        'search'=>'<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>',
        'bell'=>'<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M9 21h6"/>',
        'help'=>'<path d="M21 11.5A9.5 9.5 0 1 0 17 19l4 2-1.5-5"/><path d="M9 8a3 3 0 0 1 6 0c0 2-3 2-3 4M12 16h.01"/>',
        'plus'=>'<path d="M12 5v14M5 12h14"/>', 'arrow'=>'<path d="M4 12h16m-6-6 6 6-6 6"/>',
        'chevron'=>'<path d="m9 5 7 7-7 7"/>','down'=>'<path d="m6 9 6 6 6-6"/>',
        'close'=>'<path d="m6 6 12 12M6 18 18 6"/>','menu'=>'<path d="M4 6h16M4 12h16M4 18h16"/>',
        'check'=>'<path d="m4 12 5 5L20 6"/>','clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'grid'=>'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'filter'=>'<path d="M3 4h18l-7 8v7l-4 2v-9z"/>','more'=>'<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>',
        'camera'=>'<path d="M5 7h3l2-3h4l2 3h3a2 2 0 0 1 2 2v10H3V9a2 2 0 0 1 2-2z"/><circle cx="12" cy="13" r="4"/>',
        'monitor'=>'<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M12 17v4M7 21h10"/>',
        'mic'=>'<rect x="9" y="2" width="6" height="13" rx="3"/><path d="M5 10v2a7 7 0 0 0 14 0v-2M12 19v3M8 22h8"/>',
        'cable'=>'<path d="M6 3v4m4-4v4M4 7h8v3a4 4 0 0 1-8 0zM8 14v2a5 5 0 0 0 10 0v-2M16 14h4v-4h-4z"/>',
        'undo'=>'<path d="M3 10h12a6 6 0 0 1 0 12M3 10l5-5M3 10l5 5"/>','redo'=>'<path d="M21 10H9a6 6 0 0 0 0 12M21 10l-5-5M21 10l-5 5"/>',
        'save'=>'<path d="M3 3h15l3 3v15H3zM7 3v6h9V3M7 21v-8h10v8"/>','trash'=>'<path d="M3 6h18M8 6V3h8v3M5 6l1 15h12l1-15M10 10v7M14 10v7"/>',
        'copy'=>'<rect x="8" y="8" width="13" height="13" rx="2"/><path d="M16 8V3H3v13h5"/>',
        'download'=>'<path d="M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5"/>','upload'=>'<path d="M12 16V4m-5 5 5-5 5 5M4 16v5h16v-5"/>',
        'shield'=>'<path d="m12 2 9 4v6c0 5-9 10-9 10S3 17 3 12V6z"/><path d="m8 12 3 3 5-6"/>',
        'user'=>'<circle cx="12" cy="7" r="4"/><path d="M4 22v-3a8 8 0 0 1 16 0v3"/>',
        'logout'=>'<path d="M9 3H3v18h6M9 12h12m-5-5 5 5-5 5"/>','expand'=>'<path d="M9 3H3v6M15 3h6v6M3 15v6h6M21 15v6h-6"/>',
        'alert'=>'<path d="m12 3 10 18H2zM12 9v5M12 17h.01"/>','spark'=>'<path d="m12 2 3 7 7 3-7 3-3 7-3-7-7-3 7-3z"/>',
        'edit'=>'<path d="m15 3 6 6-12 12H3v-6zM12 6l6 6"/>','play'=>'<path d="m7 3 14 9L7 21z"/>',
        'tag'=>'<path d="M12 2H2v10l9 9 9-9-9-9z"/><circle cx="7" cy="7" r="1.5"/>',
        'file-text'=>'<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8"/>',
        'server'=>'<rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/><circle cx="6" cy="6" r="1"/><circle cx="6" cy="18" r="1"/>',
        'truck'=>'<rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
        'activity'=>'<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
        'zap'=>'<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
    ];
    return '<svg class="icon '.h($class).'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($paths[$name]??$paths['box']).'</svg>';
}
