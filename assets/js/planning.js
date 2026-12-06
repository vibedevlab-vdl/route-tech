import {validateConnection} from './domain.js';

export const rowKey = row => `${row.type}:${row.id}`;
const amount = value => typeof value === 'number' && Number.isFinite(value) && value >= 0 ? value : null;

export function budgetSummary(rows, budget = {}) {
  const currency = ['IDR','USD','EUR','SGD'].includes(budget.currency) ? budget.currency : 'IDR';
  const items = rows.map(row => {
    const price = amount(budget.unitPrices?.[rowKey(row)]);
    return {...row, price, subtotal:price === null ? null : price * row.quantity};
  });
  const labor = amount(budget.labor), taxRate = amount(budget.taxRate);
  const missing = items.filter(row => row.price === null).length + Number(labor === null) + Number(taxRate === null);
  const subtotal = items.reduce((sum,row) => sum + (row.subtotal ?? 0),0) + (labor ?? 0);
  const tax = taxRate === null ? null : subtotal * taxRate / 100;
  return {currency,items,labor,taxRate,missing,subtotal,tax,total:missing ? null : subtotal + tax};
}

export function estimateRoute(cable, graph, slackPercent = 15) {
  const source = graph.devices.find(d => d.id === cable.sourceDeviceId)?.transform;
  const target = graph.devices.find(d => d.id === cable.targetDeviceId)?.transform;
  const points = [source,...(cable.waypoints ?? []),target].map(p => p && ({x:p.x,y:p.y,z:p.z}));
  if (points.some(p => !p || !['x','y','z'].every(axis => Number.isFinite(p[axis])))) return null;
  const straight = points.slice(1).reduce((sum,p,i) => sum + Math.hypot(p.x-points[i].x,p.y-points[i].y,p.z-points[i].z),0);
  return {meters:Math.round(straight * (1 + slackPercent / 100) * 100) / 100,slackPercent,basis:'device-centres-and-waypoints',points};
}

export function rackErrors(rack, devices) {
  if (!rack || !Number.isInteger(rack.capacity) || rack.capacity < 1 || rack.capacity > 60) return ['Rack capacity must be 1–60 U.'];
  const occupied = new Set(), assigned = new Set(), errors = [];
  for (const item of rack.assignments ?? []) {
    if (!devices.some(d => d.id === item.deviceId)) errors.push('A rack device is missing from the project.');
    if (assigned.has(item.deviceId)) errors.push('Each device can occupy only one rack position.');
    assigned.add(item.deviceId);
    if (!Number.isInteger(item.startU) || !Number.isInteger(item.units) || item.units < 1 || item.startU < 1 || item.startU + item.units - 1 > rack.capacity) {
      errors.push('Every device must fit inside the rack with a whole-number start and height.'); continue;
    }
    for (let u=item.startU; u<item.startU+item.units; u++) {
      if (occupied.has(u)) errors.push(`Two devices occupy U${u}.`);
      occupied.add(u);
    }
  }
  return [...new Set(errors)];
}

const family = connector => {
  const c = String(connector ?? '').trim().toUpperCase();
  if (c.includes('HDMI')) return 'HDMI';
  if (c.startsWith('USB')) return 'USB';
  if (c.startsWith('XLR')) return 'XLR';
  if (['RJ45','8P8C','ETHERCON'].includes(c)) return 'Ethernet';
  if (c.startsWith('TRS') || c.startsWith('TS ')) return 'TRS';
  return null;
};

// Candidate drafts only; the user chooses which connections to add.
export function connectionCandidates(graph, catalog) {
  const used = new Set(graph.cables.flatMap(c => [`${c.sourceDeviceId}:${c.sourcePortId}`,`${c.targetDeviceId}:${c.targetPortId}`]));
  const candidates = [], devices = graph.devices.map(device => ({device,definition:catalog.find(d => d.id === device.definitionId)}));
  for (const {device:source,definition:sdef} of devices) {
    for (const a of sdef?.ports ?? []) {
      if (a.direction === 'in' || a.signal === 'power' || used.has(`${source.id}:${a.id}`) || !family(a.connector)) continue;
      let found = false;
      for (const {device:target,definition:tdef} of devices) {
        if (source.id === target.id) continue;
        for (const b of tdef?.ports ?? []) {
          if (b.direction === 'out' || b.signal !== a.signal || family(b.connector) !== family(a.connector) || used.has(`${target.id}:${b.id}`)) continue;
          const cable = {id:`candidate-${candidates.length}`,label:`${source.label} → ${target.label}`,type:family(a.connector),sourceDeviceId:source.id,sourcePortId:a.id,targetDeviceId:target.id,targetPortId:b.id,length:null,color:a.signal === 'audio'?'#34d399':'#22d3ee',notes:'User-reviewed connection draft. Verify against physical equipment.'};
          const check = validateConnection(cable,graph,catalog);
          if (['incompatible','warning'].includes(check.status)) continue;
          candidates.push({cable,check,sourceLabel:source.label,targetLabel:target.label,sourcePort:a.label,targetPort:b.label});
          used.add(`${source.id}:${a.id}`);used.add(`${target.id}:${b.id}`);found=true;break;
        }
        if (found) break;
      }
      if (candidates.length >= 80) return candidates;
    }
  }
  return candidates;
}
