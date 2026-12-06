# Shared implementation contract

All browser modules are plain ES modules. No Node build dependencies. PHP 8.2, native PDO MySQL by default; SQLite when explicitly configured. Database failure does not switch drivers. `api/index.php?route=...` routes, same-origin cookies. Mutation requests send `X-CSRF-Token` from bootstrap. JSON response objects as below; errors `{error: string, details?: any}` with proper HTTP status.

## Domain JSON
`DeviceDefinition`: `{id,name,brand,model,category,kind,description,image,verification,dimensions:{width,depth,height},ports:PortDefinition[],specs:{[key]:string},ownerId?:string|null}`. dimensions in meters; generic/estimated explicitly. `kind` one of camera,switcher,capture,hub,microphone,mixer,computer,monitor,speaker,light,table,chair,rack,router,network,adapter,splitter,power,headphones,tripod,cable. image string local URL or empty; no arbitrary HTML. verification `unknown|user|verified`.
`PortDefinition`: `{id,label,direction:'in'|'out'|'bidirectional',connector:string,signal:'video'|'audio'|'data'|'power'|'control',protocol?:string|null,role?:'host'|'device'|'source'|'sink'|null,verified?:boolean}`.
`DeviceInstance`: `{id,definitionId,label,position:{x,y},transform:{x,y,z,rotation},notes?:string,locked?:boolean,hidden?:boolean}`. 2D pixels; 3D meters; rotation radians around Y. Ports use definition port IDs paired with the unique device instance ID.
`CableInstance`: `{id,label,type,sourceDeviceId,sourcePortId,targetDeviceId,targetPortId,length:number|null,color:string,notes:string,waypoints?:[{x,y,z}]}`. IDs stable and unique. nominal length meters. Types HDMI,USB,XLR,Ethernet,TRS,Power,Custom. Each cable is a first-class connection between precisely two ports.
`Graph`: `{schemaVersion:1,devices:DeviceInstance[],cables:CableInstance[],room:{width,depth,height},notes:string}`. Device/port existence must validate server-side. Deleting a device removes connected cables. position and transform independent. Notes separate from technical validation.
`Project`: `{id,name,description,category,ownerId,graph,revision,createdAt,updatedAt}`. Revision compare-and-swap on save; 409 on conflict.
`User`: `{id,name,email,role:'admin'|'user',preferences?:object}`.
`Template`: `{id,name,description,category,graph}`.

Optional graph planning fields:
- `budget`: `{currency:'IDR'|'USD'|'EUR'|'SGD',unitPrices:{[rowKey]:number|null},labor:number|null,taxRate:number|null}`. A row key is `device:<definitionId>` or `cable:cable:<type>:<length|unknown>`. Zero is a known zero amount, null is unknown. Values come from user input; no seeded/default price inference. Import remaps device keys to new definition IDs.
- `packing`: `{[rowKey]:{packed:boolean,case:string,weight:number|null,notes:string}}`. Weight is per unit in kg. Import remaps definition IDs.
- `rack`: `{capacity:integer,assignments:[{deviceId,startU:integer,units:integer}]}`. Capacity 1–60 U; U1 is the bottom; assignments cannot overlap or reference absent devices.
- A cable can store `routeEstimate:{meters,slackPercent,basis,points}` as a planning snapshot. Displayed estimates recompute from current device centres and waypoints with 15% slack. `length` remains the independent user-entered nominal length.

These fields are version-1 optional extensions, persisted by the ordinary project revision-checked PUT and JSON export. Rack assignments are removed when their device is removed. Shared port verification requires administrator access.

## API contract
- GET `bootstrap`: `{user,csrf,catalog,categories,templates,settings:{brand:string},adminAvailable:boolean}`. Public catalog/templates only; include user's custom definitions when logged in.
- POST `auth/register` `{name,email,password}`; POST `auth/login` `{email,password}` -> `{user,csrf}`. First account admin, subsequent user. POST `auth/logout` -> `{ok:true,csrf}`. POST `auth/profile` `{name,preferences?}` -> `{user}`.
- GET `projects` -> `{projects:Project[]}`; GET `projects/ID` -> `{project}`; POST `projects` `{name,description?,category?,templateId?,graph?}` -> `{project}`.
- PUT `projects/ID` `{name,description,category,graph,revision}` -> `{project}`; DELETE `projects/ID` -> `{ok:true}`; POST `projects/ID/duplicate` -> `{project}`. Ownership enforced on every request.
- GET `catalog` -> `{catalog,categories}`. POST `catalog`, PUT `catalog/ID` body definition (without ownerId) -> `{device}`. Admin controls global catalog; user may create private customs; only owner/admin as appropriate may edit. DELETE `catalog/ID` -> `{ok:true}`; prevent loss of referenced data or preserve definitions.
- POST `uploads` multipart `file` -> `{url,assetId}`; authenticated; raster PNG/JPEG/WebP and binary GLB only, bounded size, metadata/access stored. GET `media/ID` securely returns asset. No active SVG upload.
- GET `admin` admin-only -> `{stats:{users,projects,devices,assets,unverified},users:User[],audit:[]}`. PUT `admin/users/ID` `{role}`; don't demote last admin/self accidentally. POST `admin/settings` `{brand}`.
- GET `export` query `project=ID&format=json|csv|svg|pdf|xlsx|dxf&type=bom|cables|connections`; authenticated owner; native PHP binary/download output. PNG rasterization, budget/packing CSV and browser-print documents are generated in the browser from the authorized project data. DXF uses schematic coordinates, not physical meters.
- POST `import` `{name?,project:object}` accepts exported project package (schema validated, new project, never overwrite). Package `{format:'routetech',version:1,project:Project,definitions:DeviceDefinition[]}`. Definition ownership/ID collision handled explicitly, never overwrite global catalog.

## PHP modules (agent ownership)
Backend agent owns `app/bootstrap.php`, `app/database.php`, `app/auth.php`, `app/projects.php`, `app/catalog.php`, `api/index.php`, tests/api*.php, tests/http*.php, `scripts/setup.php`.
Domain agent owns `app/domain.php`, `app/seeds.php`, `app/exports.php`, `assets/js/domain.js`, tests/domain*.php, tests/domain*.html. Expose PHP functions: `rt_seed_catalog():array`, `rt_seed_templates():array`, `rt_validate_graph(array $graph,array $catalog):array` returns human-readable error strings (empty is structurally valid); `rt_validate_connection(array $cable,array $graph,array $catalog):array` returns `{status:valid|warning|incompatible|unknown,reasons:string[]}`; `rt_bom(array $graph,array $catalog):array`; `rt_export(string $format,string $type,array $project,array $catalog):void` sends headers/body and exits or returns. No DB knowledge in domain functions.
Browser domain JS exports `validateConnection(cable,graph,catalog)`, `buildBOM(graph,catalog)`, `createDevice(definition, index=0)`, `removeDevice(graph,id)` returning new graph, `emptyGraph()`, `uid(prefix='id')`, `escapeHtml(value)`.
Editor agent owns `assets/js/editor2d.js`, `assets/js/editor3d.js`, `assets/css/editors.css`. Both export `mountEditor(container, {graph,catalog,onChange,onSelect})` returning `{update(graph),destroy(),fit(),snapshot?()}`. onChange receives a complete cloned graph. onSelect receives `{type:'device'|'cable',id}` or null. Parent handles autosave/undo and inspector. 2D supports port drag connections, node move, select, pan, zoom, fit, delete with consistent cable removal; 3D supports orbit, transform, room, labels, visible cables, selection. Unknown 3D placements/geometry clearly generic. Importmap will map `three` -> assets/vendor/three/three.module.js and `three/addons/` -> assets/vendor/three/addons/. Editor can request/change API by messaging root.
Root owns all other files: PHP views/index, JS app/api/ui/workspace, CSS shell/pages, images/vendor, documentation and end-to-end browser checks.

## Shared UI hooks
`window.RT_PAGE` is one of dashboard,projects,library,routing,workspace,bom,exports,settings,admin,help. Navigation PHP query `?page=...`, project ID query `project=...`. Root owns icon system, modal and toast. Editor CSS self-contained within `.rt-editor`. Graph changes immediately update inspector and BOM; 2D move never changes transform. All visual tokens follow Prompt.md.
