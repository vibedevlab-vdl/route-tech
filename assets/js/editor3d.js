import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { TransformControls } from 'three/addons/controls/TransformControls.js';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { createDevice } from './domain.js';

const clone = value => structuredClone(value);
const num = (value, fallback = 0) => Number.isFinite(Number(value)) ? Number(value) : fallback;
const ESTIMATES = {
  camera: [.14, .12, .1], microphone: [.06, .19, .07], mixer: [.3, .25, .09], monitor: [.58, .2, .43], computer: [.2, .4, .45],
  table: [1.8, .8, .75], chair: [.6, .6, 1.05], speaker: [.22, .25, .38], light: [.48, .35, 1.8], tripod: [.65, .65, 1.5], rack: [.6, .65, 1.8], headphones: [.2, .1, .24],
};

function dimensions(definition) {
  const fallback = ESTIMATES[definition.kind] || [.17, .1, .035];
  return ['width', 'depth', 'height'].map((key, index) => Math.max(.01, num(definition.dimensions?.[key]) > 0 ? num(definition.dimensions[key]) : fallback[index]));
}

/** Primitive silhouettes are deliberately generic, with no claim of manufacturer geometry. */
function createModel(definition) {
  const group = new THREE.Group();
  const dark = new THREE.MeshStandardMaterial({ color: '#202b3c', roughness: .65, metalness: .28 });
  const black = new THREE.MeshStandardMaterial({ color: '#0d1524', roughness: .65, metalness: .18 });
  const metal = new THREE.MeshStandardMaterial({ color: '#65738a', roughness: .35, metalness: .7 });
  const blue = new THREE.MeshStandardMaterial({ color: '#4384b9', emissive: '#245b97', emissiveIntensity: .55, roughness: .35 });
  const cyan = new THREE.MeshStandardMaterial({ color: '#49c2c7', emissive: '#16818d', emissiveIntensity: .2, roughness: .5 });
  const amber = new THREE.MeshStandardMaterial({ color: '#b18a64', roughness: .7, metalness: .05 });
  group.userData.ownedMaterials = [dark, black, metal, blue, cyan, amber];
  function box(w, h, d, x = 0, y = 0, z = 0, material = dark) {
    const mesh = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), material); mesh.position.set(x, y, z); mesh.castShadow = true; mesh.receiveShadow = true; group.add(mesh); return mesh;
  }
  function cylinder(r, h, x, y, z, material = black, r2 = r) {
    const mesh = new THREE.Mesh(new THREE.CylinderGeometry(r, r2, h, 20), material); mesh.position.set(x, y, z); mesh.castShadow = true; mesh.receiveShadow = true; group.add(mesh); return mesh;
  }
  function rod(a, b, radius = .018, material = metal) {
    const start = new THREE.Vector3(...a), end = new THREE.Vector3(...b), diff = end.clone().sub(start);
    const mesh = cylinder(radius, diff.length(), 0, 0, 0, material); mesh.position.copy(start.add(end).multiplyScalar(.5)); mesh.quaternion.setFromUnitVectors(new THREE.Vector3(0, 1, 0), diff.normalize()); return mesh;
  }
  switch (definition.kind) {
    case 'camera': {
      box(.85, .6, .4, 0, .38, -.05); box(.22, .72, .47, -.4, .38, -.03, black); box(.32, .14, .25, -.03, .75, -.06);
      const lens = cylinder(.25, .49, .12, .4, .34, black); lens.rotation.x = Math.PI / 2;
      const glass = cylinder(.21, .015, .12, .4, .59, blue); glass.rotation.x = Math.PI / 2;
      box(.45, .3, .012, .05, .39, -.259, blue); break;
    }
    case 'monitor': {
      box(1, .6, .055, 0, .46, 0, black); box(.93, .52, .01, 0, .47, .033, blue);
      box(.45, .23, .005, -.2, .57, .042, cyan); box(.38, .23, .005, .23, .57, .042, dark);
      box(.88, .065, .005, 0, .28, .042, dark); box(.08, .22, .06, 0, .11, -.02, metal); box(.38, .025, .27, 0, .012, .02, black); break;
    }
    case 'computer': {
      box(.43, 1, .9, 0, .5, 0); box(.37, .88, .015, 0, .51, .458, black);
      for (const y of [.28, .68]) { const fan = cylinder(.12, .012, 0, y, .472, metal); fan.rotation.x = Math.PI / 2; const center = cylinder(.07, .016, 0, y, .484, blue); center.rotation.x = Math.PI / 2; }
      box(.03, .025, .012, .1, .92, .48, cyan); break;
    }
    case 'table': {
      box(1.8, .065, .8, 0, .725, 0, amber); box(1.64, .07, .66, 0, .66, 0, black);
      for (const x of [-.77, .77]) for (const z of [-.29, .29]) box(.045, .66, .045, x, .33, z, metal);
      break;
    }
    case 'chair': {
      box(.5, .09, .48, 0, .47, .02, black); const back = box(.47, .5, .09, 0, .78, -.18, dark); back.rotation.x = -.12;
      cylinder(.045, .35, 0, .25, 0, metal); cylinder(.13, .04, 0, .08, 0, black);
      for (let i = 0; i < 5; i++) { const a = i * Math.PI * 2 / 5; rod([0, .09, 0], [Math.sin(a) * .29, .04, Math.cos(a) * .29], .022, metal); cylinder(.035, .055, Math.sin(a) * .29, .035, Math.cos(a) * .29, black); }
      for (const x of [-.3, .3]) { rod([x, .46, .07], [x, .64, .07], .02, metal); box(.07, .05, .28, x, .65, .02, black); }
      break;
    }
    case 'microphone': {
      const body = cylinder(.105, .38, 0, .2, 0, dark); body.rotation.x = Math.PI / 2;
      const grill = cylinder(.115, .2, 0, .2, .25, black); grill.rotation.x = Math.PI / 2;
      for (const x of [-.13, .13]) box(.025, .22, .025, x, .09, -.02, metal);
      box(.27, .025, .03, 0, -.01, -.02, metal); cylinder(.03, .1, 0, -.06, -.02, metal); break;
    }
    case 'mixer': case 'switcher': {
      box(1, .17, .75, 0, .085, 0); box(.93, .02, .68, 0, .18, 0, black);
      const channels = definition.kind === 'mixer' ? 7 : 5;
      for (let i = 0; i < channels; i++) {
        const x = -.4 + i * .8 / (channels - 1);
        if (definition.kind === 'mixer') { for (let k = 0; k < 3; k++) cylinder(.025, .035, x, .21, -.24 + k * .1, k === 0 ? cyan : metal); box(.012, .005, .22, x, .195, .17, metal); box(.065, .025, .045, x, .22, .11 + (i % 3) * .055, i === channels - 1 ? cyan : metal); }
        else { box(.11, .03, .1, x, .21, .2, i === 0 ? cyan : metal); box(.09, .022, .06, x, .21, -.03, dark); }
      }
      if (definition.kind === 'switcher') box(.25, .012, .1, .25, .2, -.23, blue);
      break;
    }
    case 'speaker': {
      box(.57, 1, .55, 0, .5, 0, black); box(.52, .95, .025, 0, .5, .29, dark);
      for (const [radius, y] of [[.19, .34], [.09, .78]]) { const cone = cylinder(radius, .025, 0, y, .317, black); cone.rotation.x = Math.PI / 2; const center = cylinder(radius * .45, .03, 0, y, .34, metal); center.rotation.x = Math.PI / 2; }
      break;
    }
    case 'light': case 'tripod': {
      cylinder(.018, 1.4, 0, .72, 0, metal);
      for (let i = 0; i < 3; i++) { const a = i * Math.PI * 2 / 3; rod([0, .34, 0], [Math.sin(a) * .34, .015, Math.cos(a) * .34], .015, black); }
      if (definition.kind === 'light') { box(.5, .37, .055, 0, 1.55, 0, black); box(.45, .32, .01, 0, 1.55, .035, new THREE.MeshStandardMaterial({ color: '#fff3d3', emissive: '#ffc48a', emissiveIntensity: .65 })); }
      else { box(.16, .07, .13, 0, 1.45, 0, black); rod([.08, 1.44, 0], [.2, 1.35, .18], .012, black); }
      break;
    }
    case 'rack': {
      box(.05, 1.8, .65, -.28, .9, 0, black); box(.05, 1.8, .65, .28, .9, 0, black); box(.6, .05, .65, 0, 1.8, 0, dark); box(.6, .05, .65, 0, .025, 0, dark);
      for (let i = 0; i < 7; i++) { box(.5, .16, .52, 0, .2 + i * .22, 0, dark); box(.015, .015, .01, -.2, .2 + i * .22, .27, cyan); }
      break;
    }
    case 'headphones': {
      const arc = new THREE.Mesh(new THREE.TorusGeometry(.3, .035, 8, 24, Math.PI), metal); arc.position.y = .2; group.add(arc);
      for (const x of [-.3, .3]) box(.11, .22, .19, x, .18, 0, black); break;
    }
    case 'router': case 'network': {
      box(1, .16, .65, 0, .08, 0, dark); for (let i = 0; i < 5; i++) { box(.1, .06, .015, -.35 + i * .17, .08, .335, black); box(.02, .015, .018, -.37 + i * .17, .13, .34, cyan); }
      if (definition.kind === 'router') for (const x of [-.4, .4]) rod([x, .1, -.2], [x * 1.15, .55, -.25], .015, black);
      break;
    }
    default: {
      box(1, .22, .6, 0, .11, 0, definition.kind === 'hub' ? metal : dark);
      const ports = definition.ports || [];
      for (let i = 0; i < Math.min(6, Math.max(1, ports.length)); i++) box(.1, .08, .01, -.38 + i * .14, .11, .307, black);
      box(.045, .01, .035, .35, .225, -.12, cyan);
      break;
    }
  }
  const bounds = new THREE.Box3().setFromObject(group), size = bounds.getSize(new THREE.Vector3()), desired = dimensions(definition);
  const center = bounds.getCenter(new THREE.Vector3());
  for (const child of group.children) child.position.sub(new THREE.Vector3(center.x, bounds.min.y, center.z));
  group.scale.set(desired[0] / Math.max(size.x, .01), desired[2] / Math.max(size.y, .01), desired[1] / Math.max(size.z, .01));
  return group;
}

function disposeTree(group) {
  const geometries = new Set(), materials = new Set(), textures = new Set();
  group.traverse(object => { if (object.geometry) geometries.add(object.geometry); for (const material of [...(Array.isArray(object.material) ? object.material : object.material ? [object.material] : []), ...(object.userData.ownedMaterials || [])]) materials.add(material); });
  for (const geometry of geometries) geometry.dispose();
  for (const material of materials) { for (const value of Object.values(material)) if (value?.isTexture) textures.add(value); material.dispose(); }
  for (const texture of textures) { texture.dispose(); texture.source?.data?.close?.(); }
  group.clear();
}

class CableRoute extends THREE.Curve {
  constructor(points) { super(); this.points = points; this.lengths = [0]; for (let i = 1; i < points.length; i++) this.lengths.push(this.lengths[i - 1] + points[i].distanceTo(points[i - 1])); this.total = this.lengths.at(-1); }
  getPoint(t, target = new THREE.Vector3()) {
    const distance = t * this.total;
    let i = 1; while (i < this.lengths.length - 1 && this.lengths[i] < distance) i++;
    return target.lerpVectors(this.points[i - 1], this.points[i], (distance - this.lengths[i - 1]) / Math.max(.0001, this.lengths[i] - this.lengths[i - 1]));
  }
}

export function mountEditor(container, { graph: initial, catalog, onChange = () => {}, onSelect = () => {} }) {
  let graph = clone(initial), selection = null, destroyed = false, contextLost = false, showLabels = false, showCables = true, snap = true, mode = 'translate', transformChanged = false, updating = false;
  const definitions = new Map(catalog.map(item => [item.id, item]));
  container.innerHTML = `<div class="rt-editor rt-editor-3d" tabindex="0" aria-label="Interactive physical 3D workspace">
    <div class="rt-scene-labels"></div>
    <div class="rt-editor-corner"><span class="rt-live-dot"></span><span>PHYSICAL WORKSPACE</span></div>
    <div class="rt-scene-controls" role="toolbar" aria-label="3D controls"><button type="button" data-action="translate" aria-pressed="true" title="Move selected device (G)">Move</button><button type="button" data-action="rotate" aria-pressed="false" title="Rotate selected device (R)">Rotate</button><span class="rt-control-divider"></span><button type="button" data-action="top" title="Top view">Top</button><button type="button" data-action="perspective" title="Perspective view">3D</button><button type="button" data-action="focus" title="Focus selected equipment">Focus</button><button type="button" data-action="fit" title="Fit room and equipment (F)">⛶</button><button type="button" data-action="snap" aria-pressed="true" title="Snap movement to 5 cm and rotation to 15°">Snap</button><button type="button" data-action="labels" aria-pressed="false">Labels</button><button type="button" data-action="cables" aria-pressed="true">Cables</button></div>
    <div class="rt-scene-footer"><span class="rt-scene-badge rt-room-size"></span><span class="rt-scene-badge"><em>Generic models · Estimated port anchors</em></span><span class="rt-scene-badge rt-scene-measurement" hidden></span></div>
    <div class="rt-scene-axis"><b>Y</b><span>X</span></div>
    <div class="rt-editor-hint" role="status">Drag to orbit · Right-drag to pan · Scroll to zoom · Select equipment to move</div>
  </div>`;
  const root = container.firstElementChild, labelsLayer = root.querySelector('.rt-scene-labels'), measurement = root.querySelector('.rt-scene-measurement'), hint = root.querySelector('.rt-editor-hint');
  const labelLeaders = document.createElementNS('http://www.w3.org/2000/svg', 'svg'); labelLeaders.classList.add('rt-label-leaders'); labelLeaders.setAttribute('aria-hidden', 'true'); labelsLayer.append(labelLeaders);
  let renderer;
  try { renderer = new THREE.WebGLRenderer({ antialias: true, alpha: false, preserveDrawingBuffer: true }); }
  catch (error) {
    root.innerHTML = '<div class="rt-webgl-error"><strong>3D needs WebGL</strong><span>Your browser could not start a graphics context. Enable hardware acceleration or use another browser.<br>Your saved project remains available in the 2D Routing Designer.</span></div>';
    return { update(next) { graph = clone(next); }, fit() {}, destroy() { root.remove(); }, snapshot() { return null; }, select() {} };
  }
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
  renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFSoftShadowMap;
  renderer.outputColorSpace = THREE.SRGBColorSpace; renderer.toneMapping = THREE.ACESFilmicToneMapping; renderer.toneMappingExposure = 1.25;
  renderer.domElement.className = 'rt-scene-canvas'; renderer.domElement.tabIndex = 0; renderer.domElement.setAttribute('aria-label', '3D room and equipment. Select an object, then use Move or Rotate controls.'); root.prepend(renderer.domElement);
  const scene = new THREE.Scene(); scene.background = new THREE.Color('#0d172a'); scene.fog = new THREE.Fog('#0d172a', 18, 40);
  const camera = new THREE.PerspectiveCamera(38, 1, .01, 200);
  const orbit = new OrbitControls(camera, renderer.domElement); orbit.enableDamping = true; orbit.dampingFactor = .1; orbit.minDistance = .25; orbit.maxDistance = 40; orbit.maxPolarAngle = Math.PI * .495;
  const transform = new TransformControls(camera, renderer.domElement); transform.setSize(.8); transform.setTranslationSnap(.05); transform.setRotationSnap(Math.PI / 12); scene.add(transform.getHelper());
  const roomGroup = new THREE.Group(), deviceGroup = new THREE.Group(), cableGroup = new THREE.Group(); scene.add(roomGroup, deviceGroup, cableGroup);
  scene.add(new THREE.HemisphereLight('#b8d7ff', '#252537', 2.2));
  const key = new THREE.DirectionalLight('#d9e9ff', 3.3); key.position.set(3, 7, 4); key.castShadow = true; key.shadow.mapSize.set(2048, 2048); key.shadow.camera.left = -8; key.shadow.camera.right = 8; key.shadow.camera.top = 8; key.shadow.camera.bottom = -8; key.shadow.normalBias = .025; scene.add(key);
  const purple = new THREE.PointLight('#765afc', 20, 12); purple.position.set(-3, 2, -3); scene.add(purple);
  const blue = new THREE.PointLight('#27a9dd', 12, 10); blue.position.set(3, 2, 0); scene.add(blue);
  const selectionBox = new THREE.BoxHelper(undefined, '#b7a1ff'); selectionBox.material.depthTest = false; selectionBox.material.transparent = true; selectionBox.material.opacity = .7; selectionBox.visible = false; scene.add(selectionBox);
  const deviceObjects = new Map(), labels = new Map(), cableRoutes = new Map();
  const raycaster = new THREE.Raycaster(), pointer = new THREE.Vector2(), projection = new THREE.Vector3();
  let raf = null, downPosition = null, modelGeneration = 0;
  const loadingManager = new THREE.LoadingManager();
  loadingManager.setURLModifier(url => {
    const resolved = new URL(url, window.location.href);
    if (['data:', 'blob:'].includes(resolved.protocol) || resolved.origin === window.location.origin) return resolved.href;
    throw new Error('Only local model resources are supported.');
  });
  const modelLoader = new GLTFLoader(loadingManager);

  function definition(device) { return definitions.get(device.definitionId) || { name: 'Unknown device', kind: 'adapter', dimensions: {}, ports: [] }; }
  function roomSize() { return { width: Math.max(1, num(graph.room?.width, 6)), depth: Math.max(1, num(graph.room?.depth, 5)), height: Math.max(1, num(graph.room?.height, 3)) }; }
  function rebuildRoom() {
    disposeTree(roomGroup);
    const room = roomSize();
    const floor = new THREE.Mesh(new THREE.BoxGeometry(room.width, .06, room.depth), new THREE.MeshStandardMaterial({ color: '#253149', roughness: .88, metalness: .1 })); floor.position.y = -.035; floor.receiveShadow = true; roomGroup.add(floor);
    const grid = new THREE.GridHelper(Math.max(room.width, room.depth), Math.round(Math.max(room.width, room.depth) * 2), '#496180', '#334761'); grid.position.y = .003;
    // Rectangular grid is cropped geometrically to the room instead of overflowing its floor.
    const points = [];
    for (let x = -room.width / 2; x <= room.width / 2 + .001; x += .5) points.push(x, .004, -room.depth / 2, x, .004, room.depth / 2);
    for (let z = -room.depth / 2; z <= room.depth / 2 + .001; z += .5) points.push(-room.width / 2, .004, z, room.width / 2, .004, z);
    grid.geometry.dispose(); grid.material.dispose();
    const lineGeometry = new THREE.BufferGeometry(); lineGeometry.setAttribute('position', new THREE.Float32BufferAttribute(points, 3)); roomGroup.add(new THREE.LineSegments(lineGeometry, new THREE.LineBasicMaterial({ color: '#3c506b', transparent: true, opacity: .5 })));
    const wallMat = new THREE.MeshStandardMaterial({ color: '#25304a', roughness: .88, transparent: true, opacity: .27, depthWrite: false, side: THREE.DoubleSide });
    const back = new THREE.Mesh(new THREE.PlaneGeometry(room.width, room.height), wallMat); back.position.set(0, room.height / 2, -room.depth / 2); roomGroup.add(back);
    const left = new THREE.Mesh(new THREE.PlaneGeometry(room.depth, room.height), wallMat); left.rotation.y = Math.PI / 2; left.position.set(-room.width / 2, room.height / 2, 0); roomGroup.add(left);
    const outline = new THREE.LineSegments(new THREE.EdgesGeometry(new THREE.BoxGeometry(room.width, room.height, room.depth)), new THREE.LineBasicMaterial({ color: '#42617f', transparent: true, opacity: .25 })); outline.position.y = room.height / 2; roomGroup.add(outline);
    root.querySelector('.rt-room-size').textContent = `${room.width} × ${room.depth} × ${room.height} m · 0.5 m grid`;
  }
  function addLabel(type, id, text) {
    const button = document.createElement('button'); button.type = 'button'; button.className = 'rt-object-label'; button.dataset.labelType = type; button.dataset.labelId = id; button.textContent = text; button.title = type === 'device' ? `${text} · Generic model; dimensions require verification` : `${text} · Estimated route and port anchors`;
    labelsLayer.append(button); labels.set(`${type}:${id}`, button);
  }
  function anchor(deviceId, portId) {
    const device = graph.devices.find(item => item.id === deviceId), object = deviceObjects.get(deviceId);
    if (!device || !object) return null;
    const def = definition(device), [width, depth, height] = dimensions(def), ports = def.ports || [], index = ports.findIndex(port => port.id === portId);
    // No manufacturer port coordinates are present: evenly spaced rear anchors are visual estimates.
    const point = new THREE.Vector3(((index + 1) / (ports.length + 1) - .5) * width * .7, height * .55, -depth * .5);
    point.applyAxisAngle(new THREE.Vector3(0, 1, 0), object.rotation.y).add(object.position); return point;
  }
  function rebuildCables() {
    disposeTree(cableGroup); cableRoutes.clear();
    for (const [key, label] of labels) if (key.startsWith('cable:')) { label.remove(); labels.delete(key); }
    for (const cable of graph.cables) {
      const from = anchor(cable.sourceDeviceId, cable.sourcePortId), to = anchor(cable.targetDeviceId, cable.targetPortId); if (!from || !to) continue;
      const points = [from];
      if (cable.waypoints?.length) for (const p of cable.waypoints) points.push(new THREE.Vector3(num(p.x), num(p.y), num(p.z)));
      else { points.push(new THREE.Vector3(from.x, .035, from.z - .12)); points.push(new THREE.Vector3(to.x, .035, to.z - .12)); }
      points.push(to);
      const route = new CableRoute(points); if (route.total < .0001) continue;
      const selected = selection?.type === 'cable' && selection.id === cable.id;
      const isConnectedToSelected = selection?.type === 'device' && (cable.sourceDeviceId === selection.id || cable.targetDeviceId === selection.id);
      const color = /^#[0-9a-f]{3,8}$/i.test(cable.color || '') ? cable.color : '#8c8df8';
      const line = new THREE.Mesh(new THREE.TubeGeometry(route, Math.min(160, Math.max(24, points.length * 14)), (selected || isConnectedToSelected) ? .012 : .007, 6, false), new THREE.MeshStandardMaterial({ color, emissive: color, emissiveIntensity: selected ? .75 : (isConnectedToSelected ? .45 : .14), roughness: .6 }));
      line.userData = { type: 'cable', id: cable.id }; cableGroup.add(line);
      const hit = new THREE.Mesh(new THREE.TubeGeometry(route, Math.max(16, points.length * 8), .035, 4, false), new THREE.MeshBasicMaterial({ transparent: true, opacity: 0, depthWrite: false })); hit.userData = { type: 'cable', id: cable.id }; cableGroup.add(hit);
      cableRoutes.set(cable.id, route); if (selected) addLabel('cable', cable.id, `${cable.label || cable.type} · ≈${route.total.toFixed(2)} m route`);
    }
    cableGroup.visible = showCables;
  }
  function rebuildDevices() {
    modelGeneration++;
    transform.detach(); disposeTree(deviceGroup); deviceObjects.clear();
    for (const [key, label] of labels) if (key.startsWith('device:')) { label.remove(); labels.delete(key); }
    for (const device of graph.devices.filter(item => !item.hidden)) {
      const def = definition(device), object = new THREE.Group(), model = createModel(def); object.add(model);
      object.position.set(num(device.transform?.x), Math.max(0, num(device.transform?.y)), num(device.transform?.z)); object.rotation.y = num(device.transform?.rotation); object.userData = { type: 'device', id: device.id };
      deviceGroup.add(object); deviceObjects.set(device.id, object); addLabel('device', device.id, device.label || definition(device).name);
      if (def.modelUrl) loadUploadedModel(def, object, modelGeneration);
    }
    deviceGroup.updateMatrixWorld(true);
  }
  async function loadUploadedModel(def, object, generation) {
    try {
      const url = new URL(def.modelUrl, window.location.href); if (url.origin !== window.location.origin) return;
      const loaded = await modelLoader.loadAsync(url.href), model = loaded.scene;
      if (destroyed || generation !== modelGeneration || !deviceObjects.has(object.userData.id)) { disposeTree(model); return; }
      const bounds = new THREE.Box3().setFromObject(model), extent = bounds.getSize(new THREE.Vector3()), center = bounds.getCenter(new THREE.Vector3()), desired = dimensions(def);
      if (bounds.isEmpty() || !Number.isFinite(extent.length()) || extent.length() < .0001) { disposeTree(model); return; }
      const wrapper = new THREE.Group(); model.position.sub(new THREE.Vector3(center.x, bounds.min.y, center.z)); wrapper.add(model); wrapper.scale.set(desired[0] / Math.max(extent.x, .001), desired[2] / Math.max(extent.y, .001), desired[1] / Math.max(extent.z, .001));
      model.traverse(child => { if (child.isMesh) { child.castShadow = true; child.receiveShadow = true; } });
      disposeTree(object); object.add(wrapper); object.userData.uploadedModel = true;
      labels.get(`device:${object.userData.id}`)?.setAttribute('title', `${def.name} · Uploaded model; dimensions require verification`);
      if (selection?.type === 'device' && selection.id === object.userData.id) refreshSelection();
    } catch { if (!destroyed && generation === modelGeneration) hint.textContent = 'An uploaded model could not be loaded. Its generic model remains available.'; }
  }
  function refreshSelection(notify = false) {
    transform.detach(); selectionBox.visible = false; measurement.hidden = true;
    for (const [key, label] of labels) label.classList.toggle('is-selected', key === `${selection?.type}:${selection?.id}`);
    if (selection?.type === 'device') {
      const object = deviceObjects.get(selection.id), device = graph.devices.find(item => item.id === selection.id);
      if (object && device) {
        if (!device.locked) { transform.attach(object); transform.setMode(mode); transform.showX = mode === 'translate'; transform.showY = true; transform.showZ = mode === 'translate'; }
        selectionBox.setFromObject(object); selectionBox.visible = true;
        const [w, d, h] = dimensions(definition(device)); measurement.textContent = `${object.userData.uploadedModel ? 'Uploaded' : 'Generic'} ${w.toFixed(2)} × ${d.toFixed(2)} × ${h.toFixed(2)} m · Verify dimensions${device.locked ? ' · Locked' : ''}`; measurement.hidden = false;
      }
    } else if (selection?.type === 'cable') {
      const route = cableRoutes.get(selection.id); if (route) { measurement.textContent = `Estimated route ≈${route.total.toFixed(2)} m · no slack included`; measurement.hidden = false; }
    }
    if (notify) onSelect(selection ? { ...selection } : null);
  }
  function select(next, notify = true) { if (destroyed) return; selection = next; rebuildCables(); refreshSelection(notify); }
  function renderGraph() { updating = true; rebuildRoom(); rebuildDevices(); rebuildCables(); refreshSelection(); updating = false; }
  function fit() {
    if (destroyed) return;
    const room = roomSize(), bounds = new THREE.Box3(new THREE.Vector3(-room.width / 2, 0, -room.depth / 2), new THREE.Vector3(room.width / 2, room.height * .35, room.depth / 2));
    bounds.expandByObject(deviceGroup); const center = bounds.getCenter(new THREE.Vector3()), radius = bounds.getSize(new THREE.Vector3()).length() / 2;
    const verticalFov = THREE.MathUtils.degToRad(camera.fov), limitingFov = Math.min(verticalFov, 2 * Math.atan(Math.tan(verticalFov / 2) * camera.aspect));
    const distance = radius / Math.sin(limitingFov / 2) * .98;
    orbit.target.copy(center); camera.position.copy(center).add(new THREE.Vector3(.87, .78, 1.07).normalize().multiplyScalar(distance));
    camera.far = Math.max(200, distance * 4); camera.updateProjectionMatrix(); orbit.maxDistance = Math.max(40, distance * 3); scene.fog.near = Math.max(18, distance * 1.5); scene.fog.far = Math.max(40, distance * 4);
    camera.up.set(0, 1, 0); camera.lookAt(orbit.target); orbit.update();
  }
  function focusSelected() {
    const object = selection?.type === 'device' && deviceObjects.get(selection.id); if (!object) return;
    const bounds = new THREE.Box3().setFromObject(object), center = bounds.getCenter(new THREE.Vector3()), extent = bounds.getSize(new THREE.Vector3()).length();
    const direction = camera.position.clone().sub(orbit.target).normalize(); orbit.target.copy(center); camera.position.copy(center).add(direction.multiplyScalar(Math.max(.5, extent * 2.2))); orbit.update();
  }
  function viewTop() { const room = roomSize(); orbit.target.set(0, 0, 0); camera.position.set(0, Math.max(room.width, room.depth) * 1.8, .001); camera.up.set(0, 1, 0); orbit.update(); }
  function setMode(next) { mode = next; transform.setMode(mode); transform.showX = mode === 'translate'; transform.showZ = mode === 'translate'; transform.showY = true; for (const button of root.querySelectorAll('[data-action=translate],[data-action=rotate]')) button.setAttribute('aria-pressed', String(button.dataset.action === mode)); }
  function commitTransform() {
    if (!transformChanged || updating || !transform.object) return;
    const object = transform.object, device = graph.devices.find(item => item.id === object.userData.id); if (!device) return;
    object.position.y = Math.max(0, object.position.y);
    device.transform = { ...device.transform, x: +object.position.x.toFixed(4), y: +object.position.y.toFixed(4), z: +object.position.z.toFixed(4), rotation: +object.rotation.y.toFixed(5) };
    transformChanged = false; onChange(clone(graph));
  }
  function dragChanged(event) { orbit.enabled = !event.value; if (!event.value) commitTransform(); }
  function objectChanged() {
    if (updating || !transform.object) return;
    transformChanged = true; transform.object.position.y = Math.max(0, transform.object.position.y); selectionBox.setFromObject(transform.object); rebuildCables();
  }
  transform.addEventListener('dragging-changed', dragChanged); transform.addEventListener('objectChange', objectChanged);
  function pointerDown(event) { if (event.button !== 0) return; renderer.domElement.focus({ preventScroll: true }); downPosition = { x: event.clientX, y: event.clientY, wasTransform: Boolean(transform.axis) }; }
  function pointerUp(event) {
    if (!downPosition || event.button !== 0) return;
    const down = downPosition; downPosition = null;
    if (down.wasTransform || transform.dragging || Math.hypot(event.clientX - down.x, event.clientY - down.y) > 5) return;
    const rect = renderer.domElement.getBoundingClientRect(); pointer.set(((event.clientX - rect.left) / rect.width) * 2 - 1, -((event.clientY - rect.top) / rect.height) * 2 + 1); raycaster.setFromCamera(pointer, camera);
    const hits = raycaster.intersectObjects([...deviceGroup.children, ...(showCables ? cableGroup.children : [])], true);
    for (const hit of hits) {
      let object = hit.object; while (object && !object.userData.type) object = object.parent;
      if (object?.userData.type) {
        if (object.userData.type === 'cable' && root.closest('.is-simulating')) {
          root.dispatchEvent(new CustomEvent('rt:simulate-cut', { bubbles: true, detail: { cableId: object.userData.id, severed: true } }));
        }
        select({ type: object.userData.type, id: object.userData.id }); return;
      }
    }
    select(null);
  }
  function controls(event) {
    const label = event.target.closest('[data-label-id]'); if (label) { select({ type: label.dataset.labelType, id: label.dataset.labelId }); return; }
    const button = event.target.closest('[data-action]'); if (!button) return;
    const action = button.dataset.action;
    if (action === 'translate' || action === 'rotate') setMode(action);
    if (action === 'top') viewTop();
    if (action === 'fit' || action === 'perspective') fit();
    if (action === 'focus') focusSelected();
    if (action === 'labels') { showLabels = !showLabels; button.setAttribute('aria-pressed', String(showLabels)); }
    if (action === 'cables') { showCables = !showCables; cableGroup.visible = showCables; button.setAttribute('aria-pressed', String(showCables)); }
    if (action === 'snap') { snap = !snap; transform.setTranslationSnap(snap ? .05 : null); transform.setRotationSnap(snap ? Math.PI / 12 : null); button.setAttribute('aria-pressed', String(snap)); }
  }
  function keydown(event) {
    if (event.target.closest('input,textarea,select') || event.metaKey || event.ctrlKey) return;
    if (event.key.toLowerCase() === 'g') setMode('translate');
    if (event.key.toLowerCase() === 'r') setMode('rotate');
    if (event.key.toLowerCase() === 'f') fit();
    if (event.key === 'Escape') select(null);
    if (selection?.type === 'device' && ['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'PageUp', 'PageDown'].includes(event.key)) {
      const device = graph.devices.find(item => item.id === selection.id); if (!device || device.locked) return;
      event.preventDefault(); event.stopPropagation();
      const value = { x: 0, y: 0, z: 0, rotation: 0, ...device.transform }, step = event.shiftKey ? .01 : .05;
      if (mode === 'rotate') value.rotation += ['ArrowLeft', 'ArrowDown', 'PageDown'].includes(event.key) ? -(event.shiftKey ? Math.PI / 180 : Math.PI / 12) : event.shiftKey ? Math.PI / 180 : Math.PI / 12;
      else {
        if (event.key === 'ArrowLeft') value.x -= step; if (event.key === 'ArrowRight') value.x += step;
        if (event.key === 'ArrowUp') value.z -= step; if (event.key === 'ArrowDown') value.z += step;
        if (event.key === 'PageUp') value.y += step; if (event.key === 'PageDown') value.y = Math.max(0, value.y - step);
      }
      device.transform = Object.fromEntries(Object.entries(value).map(([key, val]) => [key, +val.toFixed(5)]));
      renderGraph(); onChange(clone(graph));
    }
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'd' && selection?.type === 'device') {
      event.preventDefault();
      const device = graph.devices.find(item => item.id === selection.id);
      if (device) {
        const copy = clone(device); copy.id = uid('device'); copy.label += ' copy';
        copy.position = { x: (copy.position?.x || 0) + 60, y: (copy.position?.y || 0) + 60 };
        copy.transform = { ...(copy.transform || { x: 0, y: 0, z: 0, rotation: 0 }), x: +((copy.transform?.x || 0) + 0.3).toFixed(3) };
        graph.devices.push(copy);
        selection = { type: 'device', id: copy.id };
        renderGraph(); onSelect({ ...selection }); onChange(clone(graph));
        hint.textContent = `${copy.label} duplicated.`;
      }
      return;
    }
    if (event.key === 'Delete' || event.key === 'Backspace') {
      if (!selection) return; event.preventDefault(); event.stopPropagation();
      if (selection.type === 'device') {
        const device = graph.devices.find(item => item.id === selection.id); if (device?.locked) { hint.textContent = 'Unlock this device in the inspector before deleting it.'; return; }
        const count = graph.cables.filter(cable => cable.sourceDeviceId === selection.id || cable.targetDeviceId === selection.id).length;
        if (count > 0 && !window.confirm(`Remove this device and its ${count} connected cable${count === 1 ? '' : 's'}?`)) return;
        graph.devices = graph.devices.filter(item => item.id !== selection.id); graph.cables = graph.cables.filter(item => item.sourceDeviceId !== selection.id && item.targetDeviceId !== selection.id);
      } else graph.cables = graph.cables.filter(item => item.id !== selection.id);
      selection = null; renderGraph(); onSelect(null); onChange(clone(graph));
    }
  }
  function resize() { if (destroyed) return; const width = root.clientWidth || 800, height = root.clientHeight || 560; renderer.setSize(width, height, false); camera.aspect = width / height; camera.updateProjectionMatrix(); }
  function loseContext(event) { event.preventDefault(); contextLost = true; hint.textContent = '3D graphics was interrupted. Waiting for the browser to restore it; your project data is preserved.'; }
  function restoreContext() { contextLost = false; resize(); hint.textContent = '3D graphics restored · Drag to orbit · Select equipment to move'; }
  function dragOver(event) { if (event.dataTransfer.types.includes('application/json') || event.dataTransfer.types.includes('text/plain')) { event.preventDefault(); event.dataTransfer.dropEffect = 'copy'; } }
  function drop(event) {
    const raw = event.dataTransfer.getData('application/json') || event.dataTransfer.getData('text/plain');
    let payload = raw; try { payload = JSON.parse(raw); } catch { /* Plain IDs are accepted. */ }
    const def = definitions.get(typeof payload === 'object' ? payload?.definitionId : payload); if (!def) return;
    event.preventDefault(); event.stopPropagation();
    const rect = renderer.domElement.getBoundingClientRect(); pointer.set(((event.clientX - rect.left) / rect.width) * 2 - 1, -((event.clientY - rect.top) / rect.height) * 2 + 1); raycaster.setFromCamera(pointer, camera);
    const point = new THREE.Vector3(); raycaster.ray.intersectPlane(new THREE.Plane(new THREE.Vector3(0, 1, 0), 0), point);
    const device = createDevice(def, graph.devices.length), room = roomSize();
    device.transform = { x: Math.round(THREE.MathUtils.clamp(point.x, -room.width / 2, room.width / 2) * 20) / 20, y: 0, z: Math.round(THREE.MathUtils.clamp(point.z, -room.depth / 2, room.depth / 2) * 20) / 20, rotation: 0 };
    graph.devices.push(device); selection = { type: 'device', id: device.id }; renderGraph(); onSelect({ ...selection }); onChange(clone(graph)); hint.textContent = `${device.label} added at floor level. Use the green Y handle to place it on a table or shelf.`;
  }
  const observer = new ResizeObserver(resize); observer.observe(root);
  renderer.domElement.addEventListener('pointerdown', pointerDown); renderer.domElement.addEventListener('pointerup', pointerUp); root.addEventListener('click', controls); root.addEventListener('keydown', keydown); root.addEventListener('dragover', dragOver); root.addEventListener('drop', drop);
  renderer.domElement.addEventListener('webglcontextlost', loseContext); renderer.domElement.addEventListener('webglcontextrestored', restoreContext);
  function animate() {
    if (destroyed) return;
    raf = requestAnimationFrame(animate); orbit.update();
    const width = root.clientWidth, height = root.clientHeight;
    const occupied = [], leaders = [];
    const orderedLabels = [...labels.values()].sort((a, b) => Number(b.classList.contains('is-selected')) - Number(a.classList.contains('is-selected')));
    for (const label of orderedLabels) {
      const type = label.dataset.labelType, id = label.dataset.labelId;
      if ((!showLabels && !label.classList.contains('is-selected')) || (type === 'cable' && !showCables)) { label.hidden = true; continue; }
      if (type === 'device') {
        const object = deviceObjects.get(id), device = graph.devices.find(item => item.id === id); if (!object || !device) { label.hidden = true; continue; }
        projection.copy(object.position); projection.y += dimensions(definition(device))[2] + .08;
      } else { const route = cableRoutes.get(id); if (!route) continue; route.getPoint(.5, projection); projection.y += .06; }
      projection.project(camera);
      label.hidden = projection.z < -1 || projection.z > 1 || Math.abs(projection.x) > 1.08 || Math.abs(projection.y) > 1.08;
      if (!label.hidden) {
        const labelWidth = label.offsetWidth || 90, labelHeight = label.offsetHeight || 24;
        const x = THREE.MathUtils.clamp((projection.x * .5 + .5) * width, labelWidth / 2 + 5, width - labelWidth / 2 - 5);
        const anchorY = (-projection.y * .5 + .5) * height, anchorX = (projection.x * .5 + .5) * width;
        let y = anchorY;
        // Stacked equipment frequently shares a screen position. Keep every label reachable.
        for (let attempt = 0; attempt < orderedLabels.length; attempt++) {
          const overlap = occupied.find(rect => x + labelWidth / 2 + 3 > rect.left && x - labelWidth / 2 - 3 < rect.right && y + 3 > rect.top && y - labelHeight - 3 < rect.bottom);
          if (!overlap) break;
          y = overlap.top - 5;
        }
        label.hidden = y < 65;
        if (!label.hidden) {
          occupied.push({ left: x - labelWidth / 2, right: x + labelWidth / 2, top: y - labelHeight, bottom: y }); label.style.transform = `translate(${x}px,${y}px) translate(-50%,-100%)`;
          if (anchorY - y > 8) leaders.push(`<path d="M${x},${y}L${anchorX},${anchorY}" fill="none" stroke="${label.classList.contains('is-selected') ? '#b5a5ee' : '#6b829e'}" stroke-opacity=".45" stroke-width="1"/>`);
        }
      }
    }
    labelLeaders.innerHTML = leaders.join('');
    if (!contextLost) renderer.render(scene, camera);
  }
  renderGraph(); resize(); fit(); animate();
  return {
    update(next) {
      if (destroyed) return; graph = clone(next);
      if (selection && !(selection.type === 'device' ? graph.devices : graph.cables).some(item => item.id === selection.id)) selection = null;
      if (!transform.dragging) renderGraph();
    },
    select(next) { select(next, false); },
    fit,
    snapshot() {
      if (destroyed || contextLost) return null;
      try {
        renderer.render(scene, camera);
        const output = document.createElement('canvas'); output.width = renderer.domElement.width; output.height = renderer.domElement.height;
        const context = output.getContext('2d'); if (!context) return renderer.domElement.toDataURL('image/png');
        context.drawImage(renderer.domElement, 0, 0); const scale = output.width / root.clientWidth; context.scale(scale, scale);
        const bounds = root.getBoundingClientRect();
        for (const label of labels.values()) if (!label.hidden) {
          const rect = label.getBoundingClientRect(), x = rect.left - bounds.left, y = rect.top - bounds.top;
          context.fillStyle = '#132139'; context.fillRect(x, y, rect.width, rect.height); context.strokeStyle = '#53647e'; context.strokeRect(x, y, rect.width, rect.height);
          context.font = '9px Inter, Arial, sans-serif'; context.textBaseline = 'middle'; context.fillStyle = '#e0e8f5'; context.fillText(label.textContent, x + 8, y + rect.height / 2, rect.width - 16);
        }
        context.fillStyle = '#101d33'; context.fillRect(0, root.clientHeight - 38, root.clientWidth, 38); context.fillStyle = '#c1cde0'; context.font = '10px Inter, Arial, sans-serif'; context.textBaseline = 'middle';
        const room = roomSize(); context.fillText(`RouteTech · ${room.width} × ${room.depth} × ${room.height} m · Models and port anchors require verification; cable routes are estimates.`, 14, root.clientHeight - 19, root.clientWidth - 28);
        return output.toDataURL('image/png');
      } catch { hint.textContent = 'Snapshot could not be created in this graphics session. Try reloading the workspace.'; return null; }
    },
    destroy() {
      if (destroyed) return;
      destroyed = true; cancelAnimationFrame(raf); observer.disconnect();
      renderer.domElement.removeEventListener('pointerdown', pointerDown); renderer.domElement.removeEventListener('pointerup', pointerUp); root.removeEventListener('click', controls); root.removeEventListener('keydown', keydown); root.removeEventListener('dragover', dragOver); root.removeEventListener('drop', drop);
      renderer.domElement.removeEventListener('webglcontextlost', loseContext); renderer.domElement.removeEventListener('webglcontextrestored', restoreContext);
      transform.removeEventListener('dragging-changed', dragChanged); transform.removeEventListener('objectChange', objectChanged); transform.detach(); transform.dispose(); orbit.dispose();
      disposeTree(roomGroup); disposeTree(deviceGroup); disposeTree(cableGroup); selectionBox.geometry.dispose(); selectionBox.material.dispose(); key.shadow.map?.dispose(); renderer.dispose(); renderer.forceContextLoss(); root.remove();
    },
  };
}
