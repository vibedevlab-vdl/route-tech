/** Domain helpers shared by the routing editor, physical scene and documentation. */
export const uid = (prefix = 'id') => `${prefix}-${globalThis.crypto?.randomUUID?.() ?? `${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 11)}`}`;
export const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, character => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[character]));
export const emptyGraph = () => ({schemaVersion:1,devices:[],cables:[],room:{width:7,depth:6,height:3},notes:''});

export function createDevice(definition, index = 0) {
  const floorKinds = ['table','chair','rack','speaker','tripod','computer'];
  return {id:uid('device'),definitionId:definition.id,label:definition.name,
    position:{x:80+(index%4)*360,y:80+Math.floor(index/4)*400},
    transform:{x:(index%4-1.5)*.65,y:floorKinds.includes(definition.kind)?0:.76,z:Math.floor(index/4)*.65,rotation:0},
    notes:'',locked:false,hidden:false};
}

export function removeDevice(graph,id) {
  const next=structuredClone(graph);
  next.devices=next.devices.filter(device=>device.id!==id);
  next.cables=next.cables.filter(cable=>cable.sourceDeviceId!==id&&cable.targetDeviceId!==id);
  return next;
}

function endpoint(cable,end,graph,catalog) {
  const device=graph.devices.find(item=>item.id===cable[`${end}DeviceId`]);
  const definition=catalog.find(item=>item.id===device?.definitionId);
  const port=definition?.ports?.find(item=>item.id===cable[`${end}PortId`]);
  return port?{device,definition,port}:null;
}

const connectorFamily=connector=>{
  if(connector.startsWith('USB'))return 'USB';
  if(connector.includes('HDMI'))return 'HDMI';
  if(connector.startsWith('XLR'))return 'XLR';
  if(['RJ45','8P8C','ETHERCON'].includes(connector))return 'Ethernet';
  if(connector.startsWith('TRS')||connector.startsWith('TS '))return 'TRS';
  return connector;
};
const isNumeric=value=>value!==null&&value!==''&&value!==undefined&&Number.isFinite(Number(value));

export function validateConnection(cable,graph,catalog) {
  const source=endpoint(cable,'source',graph,catalog),target=endpoint(cable,'target',graph,catalog);
  if(!source||!target)return {status:'incompatible',reasons:['A referenced device or port is missing.']};
  const a=source.port,b=target.port,bad=[],warnings=[],unknown=[],type=cable.type??'Custom';
  if(cable.sourceDeviceId===cable.targetDeviceId&&cable.sourcePortId===cable.targetPortId)bad.push('A port cannot connect to itself.');
  if(a.direction==='in')bad.push('The source port is input-only; choose an output or bidirectional source.');
  if(b.direction==='out')bad.push('The target port is output-only; choose an input or bidirectional target.');
  if(a.signal&&b.signal&&a.signal!==b.signal)bad.push(`The declared signals differ (${a.signal} → ${b.signal}); an appropriate converter is required.`);
  if(!a.signal||!b.signal)unknown.push('Signal support is not specified at both ends.');
  const ca=(a.connector??'').trim().toUpperCase(),cb=(b.connector??'').trim().toUpperCase();
  const fa=connectorFamily(ca),fb=connectorFamily(cb);
  if(!ca||!cb||[ca,cb].some(c=>c.includes('UNKNOWN')||c.includes('UNSPECIFIED')))unknown.push('Exact connector mating is unknown; inspect both cable ends.');
  else if(fa!==fb)bad.push(`Connector families do not match (${a.connector} → ${b.connector}); add a suitable adapter/converter.`);
  else if(!['USB','HDMI','Ethernet'].includes(fa)&&ca!==cb)bad.push('Connector sizes or pin counts differ; a suitable adapter is required.');
  if(!['Custom','Power'].includes(type)&&(fa!==type||fb!==type))bad.push(`The ${type} cable type does not match both declared port connectors.`);
  if(type==='Power'&&(a.signal!=='power'||b.signal!=='power'))bad.push('A power cable must connect declared power ports.');
  if(type==='Custom')unknown.push('Custom cable capabilities are not specified.');
  if(fa==='USB'&&fb==='USB') {
    if(['host','device'].includes(a.role)&&a.role===b.role)bad.push(`USB ${a.role}-to-${b.role} topology is not a normal peripheral connection; a specific supported bridge/mode is required.`);
    else if(!['host','device'].includes(a.role)||!['host','device'].includes(b.role))unknown.push('USB host/device roles are unknown at one or both ends.');
    if(a.signal==='video'||b.signal==='video')unknown.push('USB-C connector shape does not establish video Alternate Mode support.');
  }
  const pa=(a.protocol??'').trim(),pb=(b.protocol??'').trim();
  if(!pa||!pb)unknown.push('Protocol, format and bandwidth support are not fully specified.');
  else if(pa.toLowerCase()!==pb.toLowerCase())warnings.push(`Declared protocols differ (${pa} / ${pb}); verify compatible negotiation or conversion.`);
  const sourceSpecs=source.definition.specs??{},targetSpecs=target.definition.specs??{};
  for(const [outputKey,inputKey,label,unit] of [['outputRefreshHz','maxInputRefreshHz','refresh rate','Hz'],['outputBandwidthGbps','maxInputBandwidthGbps','bandwidth','Gbps']]) {
    if(sourceSpecs[outputKey]===undefined&&targetSpecs[inputKey]===undefined)continue;
    if(isNumeric(sourceSpecs[outputKey])&&isNumeric(targetSpecs[inputKey])) {
      if(Number(sourceSpecs[outputKey])>Number(targetSpecs[inputKey]))bad.push(`Declared output ${label} (${sourceSpecs[outputKey]} ${unit}) exceeds the input limit (${targetSpecs[inputKey]} ${unit}).`);
    } else unknown.push(`Output ${label} and maximum input ${label} are not both numeric and specified.`);
  }
  if(sourceSpecs.outputResolution!==undefined||targetSpecs.maxInputResolution!==undefined) {
    const outSize=String(sourceSpecs.outputResolution??'').trim().match(/^(\d+)\s*[x×]\s*(\d+)$/u),inSize=String(targetSpecs.maxInputResolution??'').trim().match(/^(\d+)\s*[x×]\s*(\d+)$/u);
    if(outSize&&inSize) {
      if(Number(outSize[1])>Number(inSize[1])||Number(outSize[2])>Number(inSize[2]))bad.push('Declared output resolution exceeds the maximum input resolution; adjust the format or add compatible conversion.');
    } else unknown.push('Resolution comparison requires explicit outputResolution and maxInputResolution as width x height pixels.');
  }
  for(const end of [source,target]) {
    if(end.definition.verification!=='verified'&&end.port.verified!==true)unknown.push(`${end.device.label}: port capabilities are user-supplied or unverified.`);
    const specs=end.definition.specs??{};
    if(isNumeric(specs.maxCableLength)&&isNumeric(cable.length)&&Number(cable.length)>Number(specs.maxCableLength))warnings.push(`Nominal cable length exceeds ${end.device.label} declared maximum of ${specs.maxCableLength} m.`);
    if(String(specs.PoE??'').toLowerCase().includes('unknown'))unknown.push('PoE compatibility, sourcing and power budget are unknown; Ethernet mating does not verify power support.');
    if(['yes','true','required'].includes(String(specs.powerRequired??'').trim().toLowerCase())) {
      const powerPorts=(end.definition.ports??[]).filter(port=>port.signal==='power'&&port.direction!=='out').map(port=>port.id);
      const assigned=[...(graph.cables??[]),cable].some(link=>['source','target'].some(side=>link[`${side}DeviceId`]===end.device.id&&powerPorts.includes(link[`${side}PortId`])));
      if(!assigned)warnings.push(`${end.device.label}: external power is declared required, but no power input has an assigned cable.`);
    }
  }
  if(cable.length==null)unknown.push('Nominal cable length is not specified; distance-dependent capability cannot be checked.');
  if(a.signal==='power'||b.signal==='power') {
    const sa=source.definition.specs??{},sb=target.definition.specs??{};
    if(isNumeric(sa.voltage)&&isNumeric(sb.voltage)) {
      if(Number(sa.voltage)!==Number(sb.voltage))bad.push(`Declared supply voltage (${sa.voltage} V) differs from the input requirement (${sb.voltage} V).`);
    } else unknown.push('Supply voltage and input voltage are not both specified.');
    if(isNumeric(sa.currentMax)&&isNumeric(sb.currentRequired)) {
      if(Number(sa.currentMax)<Number(sb.currentRequired))bad.push('Declared supply current capacity is below the device requirement.');
    } else unknown.push('Supply current capacity and device current requirement are not both specified.');
    if(sa.polarity&&sb.polarity) {
      if(sa.polarity.trim().toLowerCase()!==sb.polarity.trim().toLowerCase())bad.push('Declared DC polarities differ.');
    } else unknown.push('Polarity and connector dimensions require verification.');
    warnings.push('Power planning requires electrical review; this tool does not certify installation safety.');
  }
  for(const other of graph.cables??[]) {
    if(other.id===cable.id)continue;
    for(const end of ['source','target'])for(const otherEnd of ['source','target']) {
      if(cable[`${end}DeviceId`]===other[`${otherEnd}DeviceId`]&&cable[`${end}PortId`]===other[`${otherEnd}PortId`])warnings.push('A port is already assigned to another cable; add an explicit splitter/hub if needed.');
    }
  }
  const reasons=[...new Set([...bad,...warnings,...unknown])];
  return {status:bad.length?'incompatible':warnings.length?'warning':unknown.length?'unknown':'valid',
    reasons:reasons.length?reasons:['Declared connector, signal, direction and protocol are consistent. This is a planning check, not a physical equipment test.']};
}

export function buildBOM(graph,catalog) {
  const definitions=new Map(catalog.map(definition=>[definition.id,definition])),rows=new Map();
  for(const device of graph.devices??[]) {
    const definition=definitions.get(device.definitionId),id=device.definitionId,key=`device:${id}`;
    if(!rows.has(key))rows.set(key,{id,type:'device',name:definition?.name??'Missing definition',brand:definition?.brand??'',model:definition?.model??'',
      category:definition?.category??'Unknown',quantity:0,qty:0,unit:'pcs',specification:Object.entries(definition?.specs??{}).map(([k,v])=>`${k}: ${v}`).join('; '),
      verification:definition?.verification??'unknown',notes:'',instances:[],length:null,location:''});
    const row=rows.get(key);row.quantity++;row.qty++;row.instances.push(device.id);
    if(device.notes&&!row.notes.includes(device.notes))row.notes+=(row.notes?'; ':'')+device.notes;
    row.location+=(row.location?'; ':'')+(device.label??device.id);
  }
  for(const cable of graph.cables??[]) {
    const length=cable.length??null,type=cable.type??'Custom',id=`cable:${type}:${length??'unknown'}`;
    if(!rows.has(id))rows.set(id,{id,type:'cable',name:`${type} Cable${length!==null?` · ${length} m`:''}`,brand:'',model:'',category:'Cables & Connectors',quantity:0,qty:0,unit:'pcs',
      specification:length===null?'Nominal length unknown':`Nominal length: ${length} m`,verification:'unknown',notes:'',instances:[],length,location:''});
    const row=rows.get(id);row.quantity++;row.qty++;row.instances.push(cable.id);
    if(cable.notes&&!row.notes.includes(cable.notes))row.notes+=(row.notes?'; ':'')+cable.notes;
  }
  return [...rows.values()];
}
