import { validateConnection, uid, escapeHtml, createDevice } from './domain.js';

const NS = 'http://www.w3.org/2000/svg';
const WIDTH = 244;
const COLORS = { video: '#9b8afb', audio: '#42d5bc', data: '#46b7f3', power: '#f3be61', control: '#ed88bc' };
const clone = value => structuredClone(value);
const esc = value => escapeHtml(String(value ?? ''));
const number = value => Number.isFinite(Number(value)) ? Number(value) : 0;
const path = (a, b) => {
  const reach = Math.max(65, Math.abs(b.x - a.x) * .48);
  return `M${a.x},${a.y} C${a.x + a.side * reach},${a.y} ${b.x + b.side * reach},${b.y} ${b.x},${b.y}`;
};
const ICONS = {
  camera: '<rect x="3" y="6" width="15" height="12" rx="3"/><path d="m18 10 5-3v10l-5-3"/><circle cx="10" cy="12" r="3"/>',
  microphone: '<rect x="8" y="2" width="8" height="13" rx="4"/><path d="M5 10v2a7 7 0 0 0 14 0v-2M12 19v3m-4 0h8"/>',
  monitor: '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M12 17v5m-5 0h10"/>',
  computer: '<rect x="5" y="2" width="14" height="20" rx="2"/><path d="M8 6h8M8 9h8"/><circle cx="12" cy="18" r="1"/>',
  mixer: '<rect x="2" y="3" width="20" height="18" rx="2"/><path d="M7 6v12M12 6v12M17 6v12M5 10h4m1 5h4m1-7h4"/>',
  table: '<path d="M2 8h20v4H2zM5 12v10m14-10v10"/>',
  light: '<circle cx="12" cy="9" r="6"/><path d="M12 15v7m-5 0h10M9 7l6 4m0-4-6 4"/>',
  chair: '<rect x="6" y="2" width="12" height="12" rx="4"/><path d="M4 15h16v3H4zM12 18v4m-6 0h12"/>',
  speaker: '<rect x="5" y="2" width="14" height="20" rx="2"/><circle cx="12" cy="15" r="4"/><circle cx="12" cy="6" r="1"/>',
  default: '<rect x="2" y="5" width="20" height="14" rx="3"/><path d="M6 10h3m3 0h3m3 0h1M6 14h3m3 0h3"/>',
};

/** Interactive port graph. Node positions are intentionally independent of 3D transforms. */
export function mountEditor(container, { graph: initial, catalog, onChange = () => {}, onSelect = () => {} }) {
  let graph = clone(initial), selection = null, interaction = null, wire = null;
  let zoom = .9, pan = { x: 42, y: 48 }, snap = true, destroyed = false, hintTimer, activeSignalFilter = 'all';
  const definitions = new Map(catalog.map(item => [item.id, item]));
  const id = uid('canvas');
  container.innerHTML = `<div class="rt-editor rt-editor-2d" tabindex="0" aria-label="Interactive equipment routing designer">
    <svg class="rt-routing-canvas" role="application" aria-label="Equipment nodes and port connections" tabindex="0">
      <defs><pattern id="${id}-grid" width="24" height="24" patternUnits="userSpaceOnUse"><circle cx="1" cy="1" r="1" fill="#29405b"/></pattern><filter id="${id}-shadow" x="-20%" y="-20%" width="140%" height="140%"><feDropShadow dx="0" dy="7" stdDeviation="10" flood-color="#020711" flood-opacity=".5"/></filter></defs>
      <rect class="rt-grid" width="100%" height="100%" fill="url(#${id}-grid)"/>
      <g class="rt-graph"><g class="rt-cable-layer"></g><g class="rt-node-layer"></g><g class="rt-preview-layer"></g></g>
    </svg>
    <div class="rt-editor-corner"><span class="rt-live-dot"></span><span>ROUTING CANVAS</span><span class="rt-canvas-count"></span></div>
    <div class="rt-editor-empty" hidden><div class="rt-empty-diagram">＋</div><strong>Your signal flow starts here</strong><p>Add equipment from the library, then connect its ports.</p></div>
    <div class="rt-editor-legend" role="toolbar" aria-label="Signal category filters">
      <button type="button" class="rt-legend-btn active" data-signal="all">All</button>
      <button type="button" class="rt-legend-btn" data-signal="video"><i style="background:#9b8afb"></i>Video</button>
      <button type="button" class="rt-legend-btn" data-signal="audio"><i style="background:#42d5bc"></i>Audio</button>
      <button type="button" class="rt-legend-btn" data-signal="data"><i style="background:#46b7f3"></i>Data</button>
      <button type="button" class="rt-legend-btn" data-signal="power"><i style="background:#f3be61"></i>Power</button>
    </div>
    <div class="rt-canvas-controls" role="toolbar" aria-label="Canvas controls"><button type="button" data-action="out" aria-label="Zoom out">−</button><span class="rt-zoom-value">90%</span><button type="button" data-action="in" aria-label="Zoom in">＋</button><span class="rt-control-divider"></span><button type="button" data-action="fit" title="Fit diagram (F)" aria-label="Fit diagram">⛶</button><button type="button" data-action="snap" aria-pressed="true" title="Snap to grid">Snap</button></div>
    <div class="rt-editor-hint" role="status">Drag devices to arrange · Connect the colored ports · Scroll to zoom</div>
  </div>`;
  const root = container.firstElementChild;
  const svg = root.querySelector('svg');
  const graphLayer = root.querySelector('.rt-graph');
  const nodesLayer = root.querySelector('.rt-node-layer');
  const cablesLayer = root.querySelector('.rt-cable-layer');
  const previewLayer = root.querySelector('.rt-preview-layer');
  const pattern = root.querySelector('pattern');
  const hint = root.querySelector('.rt-editor-hint');
  const defaultHint = hint.textContent;

  function announce(text) {
    hint.textContent = text;
    clearTimeout(hintTimer);
    hintTimer = setTimeout(() => { if (!destroyed && !wire) hint.textContent = defaultHint; }, 4200);
  }
  function definition(device) { return definitions.get(device.definitionId) || { name: 'Unknown device', ports: [], kind: 'default' }; }
  function columns(device) {
    const ports = definition(device).ports || [];
    return [ports.filter(port => port.direction === 'in'), ports.filter(port => port.direction !== 'in')];
  }
  function size(device) { const [left, right] = columns(device); return { width: WIDTH, height: 87 + Math.max(left.length, right.length, 1) * 28 }; }
  function portPoint(deviceId, portId) {
    const device = graph.devices.find(item => item.id === deviceId);
    if (!device || device.hidden) return null;
    const [left, right] = columns(device);
    let index = left.findIndex(port => port.id === portId), side = -1;
    if (index < 0) { index = right.findIndex(port => port.id === portId); side = 1; }
    if (index < 0) return null;
    return { x: number(device.position?.x) + (side === 1 ? WIDTH : 0), y: number(device.position?.y) + 84 + index * 28, side };
  }
  function status(cable) {
    try { return validateConnection(cable, graph, catalog).status; } catch { return 'unknown'; }
  }
  function keepLayerFocus(layer) {
    const active=document.activeElement;
    if(!layer.contains(active))return ()=>{};
    const port=active.closest('[data-port]'),node=active.closest('[data-node]'),cable=active.closest('.rt-cable');
    const selector=port?`[data-device="${CSS.escape(port.dataset.device)}"][data-port="${CSS.escape(port.dataset.port)}"]`:node?`[data-node="${CSS.escape(node.dataset.node)}"] .rt-device-select`:cable?`.rt-cable[data-cable="${CSS.escape(cable.dataset.cable)}"]`:null;
    return ()=>{if(selector)(layer.querySelector(selector)||svg).focus({preventScroll:true});};
  }
  function renderNodes() {
    const restoreFocus=keepLayerFocus(nodesLayer);
    nodesLayer.innerHTML = graph.devices.filter(device => !device.hidden).map(device => {
      const def = definition(device), [left, right] = columns(device), dimensions = size(device);
      const selected = selection?.type === 'device' && selection.id === device.id;
      const accent = COLORS[(def.ports || []).find(port => port.signal !== 'power')?.signal] || '#8b9ab8';
      const ports = (items, isRight) => items.map((port, i) => {
        const connected = graph.cables.some(cable => (cable.sourceDeviceId === device.id && cable.sourcePortId === port.id) || (cable.targetDeviceId === device.id && cable.targetPortId === port.id));
        return `<g class="rt-port${wire?.deviceId === device.id && wire.portId === port.id ? ' is-wiring' : ''}" data-device="${esc(device.id)}" data-port="${esc(port.id)}" role="button" tabindex="0" aria-label="${esc(`${port.label.length > 17 ? port.label.slice(0,16)+'…' : port.label}, ${device.label}: ${port.label}, ${port.direction}, ${port.connector}`)}" transform="translate(${isRight ? WIDTH : 0},${84 + i * 28})"><title>${esc(`${port.label} · ${port.connector} · ${port.direction} · ${port.signal}${connected ? ' · connected' : ''}`)}</title><circle class="rt-port-hit" r="13" fill="transparent"/><circle class="rt-port-ring" r="5" fill="${connected ? COLORS[port.signal] || '#93a4bc' : '#122137'}" stroke="${COLORS[port.signal] || '#93a4bc'}" stroke-width="2"/><text x="${isRight ? -13 : 13}" y="4" fill="#b6c4d7" font-size="10" text-anchor="${isRight ? 'end' : 'start'}">${esc(port.label.length > 17 ? port.label.slice(0, 16) + '…' : port.label)}</text></g>`;
      }).join('');
      return `<g class="rt-device-node${selected ? ' is-selected' : ''}${device.locked ? ' is-locked' : ''}" data-node="${esc(device.id)}" transform="translate(${number(device.position?.x)},${number(device.position?.y)})" role="group" aria-label="${esc(device.label || def.name)}">
        <g class="rt-device-select" role="button" tabindex="0" aria-pressed="${selected}" aria-labelledby="${id}-${esc(device.id)}-name ${id}-${esc(device.id)}-category">
        <rect class="rt-node-body" x="0" y="0" width="${WIDTH}" height="${dimensions.height}" rx="12" fill="#14233a" stroke="${selected ? '#8b80ff' : '#31445e'}" stroke-width="${selected ? 2 : 1}" filter="url(#${id}-shadow)"/>
        <path d="M12 1H${WIDTH - 12}" stroke="${accent}" stroke-opacity=".6"/>
        <rect x="14" y="15" width="34" height="34" rx="8" fill="${accent}" fill-opacity=".1"/>
        <g transform="translate(19,20)" fill="none" stroke="${accent}" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">${ICONS[def.kind] || ICONS.default}</g>
        <text id="${id}-${esc(device.id)}-name" x="59" y="29" fill="#eef3fc" font-size="12" font-weight="600">${esc((device.label || def.name).length > 23 ? (device.label || def.name).slice(0, 22) + '…' : device.label || def.name)}</text>
        <text id="${id}-${esc(device.id)}-category" x="59" y="45" fill="#7f96b3" font-size="9.5">${esc(def.category || def.kind || 'Equipment')}${device.locked ? ' · Locked' : ''}</text>
        <line x1="0" x2="${WIDTH}" y1="62" y2="62" stroke="#293c54"/>
        </g>
        ${left.length + right.length ? ports(left, false) + ports(right, true) : '<text x="122" y="88" fill="#768ca8" font-size="10" text-anchor="middle">No signal ports</text>'}
      </g>`;
    }).join('');
    restoreFocus();
  }
  function cableSignal(cable) {
    const dev = graph.devices.find(d => d.id === cable.sourceDeviceId);
    const def = definitions.get(dev?.definitionId);
    const port = def?.ports?.find(p => p.id === cable.sourcePortId);
    return port?.signal || (cable.type === 'Power' ? 'power' : ['XLR', 'TRS'].includes(cable.type) ? 'audio' : cable.type === 'HDMI' ? 'video' : 'data');
  }
  function renderCables() {
    const restoreFocus=keepLayerFocus(cablesLayer);
    cablesLayer.innerHTML = graph.cables.map(cable => {
      const from = portPoint(cable.sourceDeviceId, cable.sourcePortId), to = portPoint(cable.targetDeviceId, cable.targetPortId);
      if (!from || !to) return '';
      const selected = selection?.type === 'cable' && selection.id === cable.id;
      const signal = cableSignal(cable);
      const matchesFilter = activeSignalFilter === 'all' || activeSignalFilter === signal;
      const isConnectedToSelected = selection?.type === 'device' && (cable.sourceDeviceId === selection.id || cable.targetDeviceId === selection.id);
      const verdict = status(cable), color = verdict === 'incompatible' ? '#fb7185' : /^#[0-9a-f]{3,8}$/i.test(cable.color || '') ? cable.color : (COLORS[signal] || '#8c9df5');
      const middle = { x: (from.x + to.x) / 2, y: (from.y + to.y) / 2 };
      const label = cable.label || cable.type || 'Cable';
      const labelWidth = Math.min(180, label.length * 5.7 + 24);
      const strokeWidth = selected ? 3.5 : (isConnectedToSelected ? 3 : 2);
      const strokeOpacity = !matchesFilter ? 0.08 : (selected || isConnectedToSelected ? 1 : 0.8);
      const pointerEvents = matchesFilter ? 'auto' : 'none';
      return `<g class="rt-cable${selected ? ' is-selected' : ''}${isConnectedToSelected ? ' is-connected-selected' : ''}" data-cable="${esc(cable.id)}" role="button" tabindex="0" aria-label="${esc(`${label}, ${verdict}`)}" style="pointer-events:${pointerEvents}"><title>${esc(`${label} · ${cable.type} · ${verdict}`)}</title>
        <path d="${path(from, to)}" stroke="transparent" stroke-width="18" fill="none"/>
        ${selected || isConnectedToSelected ? `<path d="${path(from, to)}" stroke="${color}" stroke-width="${selected ? 10 : 7}" opacity="${matchesFilter ? 0.22 : 0.04}" fill="none"/>` : ''}
        <path class="rt-cable-line" data-cable="${esc(cable.id)}" d="${path(from, to)}" stroke="${color}" stroke-width="${strokeWidth}" stroke-opacity="${strokeOpacity}" ${verdict === 'incompatible' ? 'stroke-dasharray="7 5"' : ''} fill="none"/>
        <rect x="${middle.x - labelWidth / 2}" y="${middle.y - 11}" width="${labelWidth}" height="22" rx="6" fill="#0c192b" stroke="${selected ? color : isConnectedToSelected ? color : '#293e57'}" opacity="${matchesFilter ? 1 : 0.12}"/>
        <text x="${middle.x}" y="${middle.y + 3.5}" text-anchor="middle" fill="${color}" font-size="9" opacity="${matchesFilter ? 1 : 0.2}">${esc(label.length > 27 ? label.slice(0, 26) + '…' : label)}</text>
      </g>`;
    }).join('');
    restoreFocus();
  }
  function render() {
    if (destroyed) return;
    renderCables(); renderNodes(); applyView();
    root.querySelector('.rt-editor-empty').hidden = graph.devices.some(device => !device.hidden);
    root.querySelector('.rt-canvas-count').textContent = `${graph.devices.length} devices · ${graph.cables.length} cables`;
  }
  function applyView() {
    graphLayer.setAttribute('transform', `translate(${pan.x},${pan.y}) scale(${zoom})`);
    pattern.setAttribute('patternTransform', `translate(${pan.x},${pan.y}) scale(${zoom})`);
    root.querySelector('.rt-zoom-value').textContent = `${Math.round(zoom * 100)}%`;
  }
  function screen(event) { const rect = svg.getBoundingClientRect(); return { x: event.clientX - rect.left, y: event.clientY - rect.top }; }
  function world(event) { const p = screen(event); return { x: (p.x - pan.x) / zoom, y: (p.y - pan.y) / zoom }; }
  function setSelection(next, notify = true) {
    selection = next;
    render();
    if (notify) onSelect(next ? { ...next } : null);
  }
  function emit() { onChange(clone(graph)); }
  function cableType(port) {
    const connector = String(port?.connector || '').toLowerCase();
    if (connector.includes('hdmi')) return 'HDMI';
    if (connector.includes('usb')) return 'USB';
    if (connector.includes('xlr')) return 'XLR';
    if (/ethernet|rj45/.test(connector)) return 'Ethernet';
    if (/trs|3.5|6.35/.test(connector)) return 'TRS';
    if (port?.signal === 'power') return 'Power';
    return 'Custom';
  }
  function connect(target) {
    if (!wire) return;
    let from = wire, to = target;
    if (from.deviceId === to.deviceId && from.portId === to.portId) return;
    const a = graph.devices.find(device => device.id === from.deviceId), b = graph.devices.find(device => device.id === to.deviceId);
    if (!a || !b) return;
    let port = definition(a).ports.find(item => item.id === from.portId);
    const other = definition(b).ports.find(item => item.id === to.portId);
    if (!port || !other) return;
    if (port.direction === 'in' || (port.direction === 'bidirectional' && other.direction === 'out')) { [from, to] = [to, from]; port = other; }
    const duplicate = graph.cables.some(cable => (cable.sourceDeviceId === from.deviceId && cable.sourcePortId === from.portId && cable.targetDeviceId === to.deviceId && cable.targetPortId === to.portId) || (cable.sourceDeviceId === to.deviceId && cable.sourcePortId === to.portId && cable.targetDeviceId === from.deviceId && cable.targetPortId === from.portId));
    wire = null; previewLayer.innerHTML = '';
    if (duplicate) { announce('These two ports already have a cable. Select it to edit.'); render(); return; }
    const type = cableType(port);
    const cable = { id: uid('cable'), label: `${type} ${graph.cables.filter(item => item.type === type).length + 1}`, type, sourceDeviceId: from.deviceId, sourcePortId: from.portId, targetDeviceId: to.deviceId, targetPortId: to.portId, length: null, color: COLORS[port.signal] || '#9b8afb', notes: '' };
    graph.cables.push(cable);
    const verdict = status(cable);
    setSelection({ type: 'cable', id: cable.id }); emit();
    announce(verdict === 'incompatible' ? 'Cable added with a compatibility conflict. Review the inspector.' : 'Cable connected. Review compatibility in the inspector.');
  }
  function cancelWire() { wire = null; previewLayer.innerHTML = ''; root.classList.remove('is-connecting'); renderNodes(); }
  function down(event) {
    if (![0, 1].includes(event.button)) return;
    svg.focus({ preventScroll: true });
    const port = event.target.closest('[data-port]'), node = event.target.closest('[data-node]'), cable = event.target.closest('.rt-cable[data-cable]');
    if (port && event.button === 0 && !spacePressed) {
      event.preventDefault();
      const target = { deviceId: port.dataset.device, portId: port.dataset.port };
      if (wire && (wire.deviceId !== target.deviceId || wire.portId !== target.portId)) { connect(target); root.classList.remove('is-connecting'); return; }
      wire = target; interaction = { type: 'wire' }; root.classList.add('is-connecting');
      announce('Drag or click another port to connect · Esc to cancel'); renderNodes();
    } else if (node && event.button === 0 && !spacePressed) {
      cancelWire();
      const device = graph.devices.find(item => item.id === node.dataset.node);
      setSelection({ type: 'device', id: device.id });
      if (!device.locked) interaction = { type: 'node', id: device.id, start: world(event), origin: clone(device.position || { x: 0, y: 0 }), moved: false };
      else announce('This device is locked. Unlock it in the inspector to move it.');
    } else if (cable && event.button === 0 && !spacePressed) {
      cancelWire();
      if (root.classList.contains('is-simulating') || root.closest('.is-simulating')) {
        const cid = cable.dataset.cable;
        cable.classList.toggle('is-severed');
        cable.querySelectorAll('path.rt-cable-line').forEach(p => p.classList.toggle('rt-cable-severed'));
        const isCut = cable.classList.contains('is-severed');
        announce(isCut ? 'Connection marked interrupted in this preview.' : 'Connection restored in this preview.');
        root.dispatchEvent(new CustomEvent('rt:simulate-cut', { bubbles: true, detail: { cableId: cid, severed: isCut } }));
        return;
      }
      setSelection({ type: 'cable', id: cable.dataset.cable });
    } else {
      if (wire) cancelWire();
      interaction = { type: 'pan', start: screen(event), origin: { ...pan }, moved: false };
      root.classList.add('is-panning');
    }
    if (interaction) { event.preventDefault(); svg.setPointerCapture(event.pointerId); }
  }
  function move(event) {
    if (wire) {
      const from = portPoint(wire.deviceId, wire.portId);
      if (from) { const to = { ...world(event), side: -from.side }; previewLayer.innerHTML = `<path d="${path(from, to)}" stroke="#b5a5ff" stroke-width="2" stroke-dasharray="6 4" fill="none" pointer-events="none"/>`; }
    }
    if (!interaction) return;
    if (interaction.type === 'pan') {
      const p = screen(event), dx = p.x - interaction.start.x, dy = p.y - interaction.start.y;
      interaction.moved ||= Math.abs(dx) + Math.abs(dy) > 3;
      pan = { x: interaction.origin.x + dx, y: interaction.origin.y + dy }; applyView();
    } else if (interaction.type === 'node') {
      const p = world(event), dx = p.x - interaction.start.x, dy = p.y - interaction.start.y;
      if (Math.abs(dx) + Math.abs(dy) < 3 && !interaction.moved) return;
      interaction.moved = true;
      const device = graph.devices.find(item => item.id === interaction.id);
      if (!device) return;
      const step = snap && !event.altKey ? 12 : 1;
      device.position = { x: Math.round((interaction.origin.x + dx) / step) * step, y: Math.round((interaction.origin.y + dy) / step) * step };
      renderNodes(); renderCables();
    }
  }
  function up(event) {
    const action = interaction; interaction = null;
    root.classList.remove('is-panning');
    if (svg.hasPointerCapture(event.pointerId)) svg.releasePointerCapture(event.pointerId);
    if (action?.type === 'wire') {
      const port = document.elementFromPoint(event.clientX, event.clientY)?.closest('[data-port]');
      if (port && root.contains(port)) connect({ deviceId: port.dataset.device, portId: port.dataset.port });
      if (!wire) root.classList.remove('is-connecting');
    } else if (action?.type === 'node' && action.moved) emit();
    else if (action?.type === 'pan' && !action.moved) setSelection(null);
  }
  function cancelPointer(event) {
    if (interaction?.type === 'node' && interaction.moved) {
      const device = graph.devices.find(item => item.id === interaction.id);
      if (device) device.position = interaction.origin;
    }
    interaction = null; root.classList.remove('is-panning'); cancelWire(); render();
    if (svg.hasPointerCapture(event.pointerId)) svg.releasePointerCapture(event.pointerId);
  }
  function changeZoom(next, point) {
    const old = zoom; zoom = Math.max(.05, Math.min(2.5, next));
    pan.x = point.x - (point.x - pan.x) * zoom / old;
    pan.y = point.y - (point.y - pan.y) * zoom / old;
    applyView();
  }
  function wheel(event) { event.preventDefault(); changeZoom(zoom * Math.exp(-event.deltaY * .0013), screen(event)); }
  function fit() {
    const devices = graph.devices.filter(device => !device.hidden), rect = svg.getBoundingClientRect();
    if (!devices.length || !rect.width || !rect.height) { zoom = .9; pan = { x: 42, y: 48 }; applyView(); return; }
    const left = Math.min(...devices.map(device => number(device.position?.x))), top = Math.min(...devices.map(device => number(device.position?.y)));
    const right = Math.max(...devices.map(device => number(device.position?.x) + WIDTH)), bottom = Math.max(...devices.map(device => number(device.position?.y) + size(device).height));
    zoom = Math.max(.025, Math.min(1.15, (rect.width - 100) / (right - left), (rect.height - 150) / (bottom - top)));
    pan = { x: (rect.width - (right - left) * zoom) / 2 - left * zoom, y: (rect.height - (bottom - top) * zoom) / 2 - top * zoom };
    applyView();
  }
  function removeSelected() {
    if (!selection) return;
    if (selection.type === 'device') {
      const device = graph.devices.find(item => item.id === selection.id);
      if (device?.locked) { announce('Unlock this device in the inspector before deleting it.'); return; }
      const count = graph.cables.filter(item => item.sourceDeviceId === selection.id || item.targetDeviceId === selection.id).length;
      if (count > 0 && !window.confirm(`Remove this device and its ${count} connected cable${count === 1 ? '' : 's'}?`)) return;
      graph.devices = graph.devices.filter(item => item.id !== selection.id);
      graph.cables = graph.cables.filter(item => item.sourceDeviceId !== selection.id && item.targetDeviceId !== selection.id);
    } else graph.cables = graph.cables.filter(item => item.id !== selection.id);
    setSelection(null); emit();
  }
  let spacePressed = false;
  function keydown(event) {
    if (event.target.closest('input,textarea,select')) return;
    if ((event.key==='Enter'||event.code==='Space')&&event.target.closest('button,a,summary')) return;
    if (event.code === 'Space' && !event.target.closest('.rt-port,.rt-device-select,.rt-cable')) { event.preventDefault(); spacePressed = true; root.classList.add('is-pan-ready'); }
    if (event.key === 'Escape') { cancelWire(); setSelection(null); }
    if (event.key === 'Delete' || event.key === 'Backspace') { event.preventDefault(); event.stopPropagation(); removeSelected(); }
    if (event.key.toLowerCase() === 'f' && !event.metaKey && !event.ctrlKey) { event.preventDefault(); fit(); }
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'd' && selection?.type === 'device') {
      event.preventDefault();
      const device = graph.devices.find(item => item.id === selection.id);
      if (device) {
        const copy = clone(device); copy.id = uid('device'); copy.label += ' copy';
        copy.position = { x: (copy.position?.x || 0) + 60, y: (copy.position?.y || 0) + 60 };
        copy.transform = { ...(copy.transform || { x: 0, y: 0, z: 0, rotation: 0 }), x: +((copy.transform?.x || 0) + 0.3).toFixed(3) };
        graph.devices.push(copy); setSelection({ type: 'device', id: copy.id }); emit(); announce(`${copy.label} duplicated.`);
      }
      return;
    }
    if (event.key.toLowerCase() === 'l' && !event.metaKey && !event.ctrlKey && selection?.type === 'device') {
      event.preventDefault();
      const device = graph.devices.find(item => item.id === selection.id);
      if (device) {
        device.locked = !device.locked; renderNodes(); emit();
        announce(device.locked ? `${device.label} locked.` : `${device.label} unlocked.`);
      }
      return;
    }
    if ((event.key === 'Enter' || event.code === 'Space') && event.target.closest('.rt-port,.rt-device-select,.rt-cable')) {
      event.preventDefault();
      const port = event.target.closest('[data-port]'), node = event.target.closest('[data-node]'), cable = event.target.closest('.rt-cable[data-cable]');
      if (port) { event.preventDefault(); const target = { deviceId: port.dataset.device, portId: port.dataset.port }; if (wire) connect(target); else { wire = target; announce('Tab to another port and press Enter to connect. Escape cancels.'); renderNodes(); } }
      else if (node) setSelection({ type: 'device', id: node.dataset.node });
      else if (cable) setSelection({ type: 'cable', id: cable.dataset.cable });
    }
    if (selection?.type === 'device' && ['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'].includes(event.key)) {
      const device = graph.devices.find(item => item.id === selection.id);
      if (device && !device.locked) { event.preventDefault(); const step = event.shiftKey ? 1 : 12; device.position.x += event.key === 'ArrowLeft' ? -step : event.key === 'ArrowRight' ? step : 0; device.position.y += event.key === 'ArrowUp' ? -step : event.key === 'ArrowDown' ? step : 0; render(); emit(); }
    }
  }
  function keyup(event) { if (event.code === 'Space') { spacePressed = false; root.classList.remove('is-pan-ready'); } }
  function blur() { spacePressed = false; root.classList.remove('is-pan-ready'); }
  function controls(event) {
    const button = event.target.closest('[data-action]'); if (!button) return;
    const center = { x: svg.clientWidth / 2, y: svg.clientHeight / 2 };
    if (button.dataset.action === 'in') changeZoom(zoom * 1.2, center);
    if (button.dataset.action === 'out') changeZoom(zoom / 1.2, center);
    if (button.dataset.action === 'fit') fit();
    if (button.dataset.action === 'snap') { snap = !snap; button.setAttribute('aria-pressed', String(snap)); announce(snap ? 'Grid snapping enabled. Hold Alt while dragging for precise placement.' : 'Grid snapping disabled.'); }
  }
  function dragOver(event) {
    if (event.dataTransfer.types.includes('application/json') || event.dataTransfer.types.includes('text/plain')) { event.preventDefault(); event.dataTransfer.dropEffect = 'copy'; }
  }
  function drop(event) {
    const raw = event.dataTransfer.getData('application/json') || event.dataTransfer.getData('text/plain');
    let payload = raw; try { payload = JSON.parse(raw); } catch { /* Raw definition IDs are also accepted. */ }
    const def = definitions.get(typeof payload === 'object' ? payload?.definitionId : payload); if (!def) return;
    event.preventDefault(); event.stopPropagation();
    const device = createDevice(def, graph.devices.length), point = world(event);
    device.position = { x: Math.round((point.x - WIDTH / 2) / 12) * 12, y: Math.round((point.y - 30) / 12) * 12 };
    graph.devices.push(device); setSelection({ type: 'device', id: device.id }); emit(); announce(`${device.label} added. Connect its ports to create cables.`);
  }
  root.querySelector('.rt-editor-legend').addEventListener('click', e => {
    const btn = e.target.closest('[data-signal]'); if (!btn) return;
    activeSignalFilter = btn.dataset.signal;
    root.querySelectorAll('.rt-editor-legend .rt-legend-btn').forEach(b => b.classList.toggle('active', b === btn));
    renderCables();
    announce(activeSignalFilter === 'all' ? 'All signals visible' : `Filter: ${activeSignalFilter} signals highlighted`);
  });
  svg.addEventListener('pointerdown', down); svg.addEventListener('pointermove', move); svg.addEventListener('pointerup', up); svg.addEventListener('pointercancel', cancelPointer);
  svg.addEventListener('wheel', wheel, { passive: false }); root.addEventListener('keydown', keydown); root.addEventListener('keyup', keyup); root.addEventListener('click', controls); root.addEventListener('dragover', dragOver); root.addEventListener('drop', drop); window.addEventListener('blur', blur);
  render();
  const firstFit = requestAnimationFrame(fit);
  return {
    update(next) {
      if (destroyed) return;
      const movingPosition = interaction?.type === 'node' ? graph.devices.find(item => item.id === interaction.id)?.position : null;
      graph = clone(next);
      if (movingPosition) { const device = graph.devices.find(item => item.id === interaction.id); if (device) device.position = clone(movingPosition); else interaction = null; }
      if (selection && !(selection.type === 'device' ? graph.devices : graph.cables).some(item => item.id === selection.id)) selection = null;
      if (!interaction) render();
    },
    select(next) { setSelection(next, false); },
    fit,
    snapshot() {
      const copy = svg.cloneNode(true); copy.setAttribute('xmlns', NS); copy.setAttribute('width', svg.clientWidth); copy.setAttribute('height', svg.clientHeight); copy.setAttribute('style', 'background:#0b1527;font-family:Inter,Arial,sans-serif');
      const background = document.createElementNS(NS, 'rect'); background.setAttribute('width', '100%'); background.setAttribute('height', '100%'); background.setAttribute('fill', '#0b1527'); copy.insertBefore(background, copy.firstChild);
      copy.querySelector('.rt-preview-layer')?.remove();
      return new XMLSerializer().serializeToString(copy);
    },
    destroy() {
      if (destroyed) return;
      destroyed = true; clearTimeout(hintTimer); cancelAnimationFrame(firstFit);
      svg.removeEventListener('pointerdown', down); svg.removeEventListener('pointermove', move); svg.removeEventListener('pointerup', up); svg.removeEventListener('pointercancel', cancelPointer); svg.removeEventListener('wheel', wheel);
      root.removeEventListener('keydown', keydown); root.removeEventListener('keyup', keyup); root.removeEventListener('click', controls); root.removeEventListener('dragover', dragOver); root.removeEventListener('drop', drop); window.removeEventListener('blur', blur); root.remove();
    },
  };
}
