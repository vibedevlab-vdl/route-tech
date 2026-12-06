import {api,state} from './api.js';
import {esc,icon,busy,formError,toast,downloadBlob} from './ui.js';
import {budgetSummary,rowKey} from './planning.js';

let unsaved = false;
export const planningUnsaved = () => unsaved;
export function clearPlanningDraft(){unsaved=false;}
window.addEventListener('beforeunload',event=>{if(unsaved){event.preventDefault();event.returnValue='';}});
export const money = (value,currency='IDR') => value === null ? 'Pending' : new Intl.NumberFormat('en-US',{style:'currency',currency,maximumFractionDigits:currency==='IDR'?0:2}).format(value);
const numeric = input => input.value.trim()==='' ? null : Number(input.value);

export function renderPlanning(project,rows,type,root,onSaved){
  const budget=budgetSummary(rows,project.graph.budget),packing=project.graph.packing??{};
  const disabled=project.preview?'disabled':'';
  root.innerHTML=`<form id="planning-form"><p class="planning-explanation">${type==='cost'?'Enter your supplier prices and installation costs. Empty fields stay pending; enter 0 where no charge applies. Amounts use the selected currency without conversion.':'Record your packing decisions and measured unit weights. A checked row means you have packed its full quantity.'}</p>
    ${type==='cost'?`<div class="planning-fields"><div class="field"><label for="budget-currency">Currency</label><select id="budget-currency" ${disabled}>${['IDR','USD','EUR','SGD'].map(c=>`<option ${budget.currency===c?'selected':''}>${c}</option>`).join('')}</select></div><div class="field"><label for="budget-labor">Installation / labor</label><input id="budget-labor" type="number" min="0" max="1000000000000" step="any" placeholder="Pending" value="${budget.labor??''}" ${disabled}></div><div class="field"><label for="budget-tax">Tax rate (%)</label><input id="budget-tax" type="number" min="0" max="100" step="any" placeholder="Pending" value="${budget.taxRate??''}" ${disabled}></div></div>`:''}
    <div class="table-scroll"><table class="planning-table"><thead><tr>${type==='cost'?'<th>Item</th><th>Quantity</th><th>Unit price</th><th>Subtotal</th>':'<th>Packed</th><th>Item</th><th>Quantity</th><th>Case / location</th><th>Unit weight (kg)</th><th>Handling notes</th>'}</tr></thead><tbody>${rows.map((row,i)=>{const key=rowKey(row),entry=packing[key]??{};return `<tr data-planning-row="${i}">${type==='cost'?`<td><strong>${esc(row.name)}</strong><small class="table-secondary">${esc(row.category)}</small></td><td>${row.quantity} ${esc(row.unit)}</td><td><input data-price type="number" min="0" max="1000000000000" step="any" aria-label="Unit price for ${esc(row.name)}" placeholder="Pending" value="${budget.items[i].price??''}" ${disabled}></td><td data-line-total>${money(budget.items[i].subtotal,budget.currency)}</td>`:`<td><input data-packed type="checkbox" aria-label="Packed ${esc(row.name)}" ${entry.packed?'checked':''} ${disabled}></td><td><strong>${esc(row.name)}</strong></td><td>${row.quantity}</td><td><input data-case maxlength="180" aria-label="Case for ${esc(row.name)}" placeholder="Unassigned" value="${esc(entry.case??'')}" ${disabled}></td><td><input data-weight type="number" min="0" max="100000" step="any" aria-label="Unit weight for ${esc(row.name)}" placeholder="Unknown" value="${entry.weight??''}" ${disabled}></td><td><input data-notes maxlength="1000" aria-label="Handling notes for ${esc(row.name)}" value="${esc(entry.notes??'')}" placeholder="Add a note" ${disabled}></td>`}</tr>`;}).join('')||`<tr><td colspan="6" class="table-empty">Add equipment or cables to start planning.</td></tr>`}</tbody></table></div>
    <div class="planning-summary" id="planning-summary" aria-live="polite"></div><div class="planning-actions"><span id="planning-state" class="muted">${project.preview?'Public example · Save an editable copy in the workspace.':'Saved values belong to this project.'}</span><button class="button primary" type="submit" ${disabled}>${icon('save')}Save ${type==='cost'?'Budget':'Packing List'}</button></div></form>`;
  const form=root.querySelector('form');
  const read=()=>{
    if(type==='cost')return {currency:form.querySelector('#budget-currency').value,labor:numeric(form.querySelector('#budget-labor')),taxRate:numeric(form.querySelector('#budget-tax')),unitPrices:Object.fromEntries([...form.querySelectorAll('[data-planning-row]')].map(tr=>[rowKey(rows[Number(tr.dataset.planningRow)]),numeric(tr.querySelector('[data-price]'))]))};
    return Object.fromEntries([...form.querySelectorAll('[data-planning-row]')].map(tr=>[rowKey(rows[Number(tr.dataset.planningRow)]),{packed:tr.querySelector('[data-packed]').checked,case:tr.querySelector('[data-case]').value,weight:numeric(tr.querySelector('[data-weight]')),notes:tr.querySelector('[data-notes]').value}]));
  };
  const summary=()=>{
    if(type==='cost'){
      const b=budgetSummary(rows,read());
      form.querySelectorAll('[data-line-total]').forEach((td,i)=>td.textContent=money(b.items[i].subtotal,b.currency));
      root.querySelector('#planning-summary').innerHTML=`<span>Known subtotal <strong>${money(b.subtotal,b.currency)}</strong></span><span>Tax ${b.taxRate??'—'}% <strong>${money(b.tax,b.currency)}</strong></span><span>${b.missing?'Total pending':'Total including tax'}<strong>${b.missing?`${b.missing} field(s) remaining`:money(b.total,b.currency)}</strong></span>`;
    }else{
      const data=read(),packed=rows.filter(r=>data[rowKey(r)].packed).length,unknown=rows.filter(r=>data[rowKey(r)].weight===null).length;
      const weight=rows.reduce((sum,r)=>sum+(data[rowKey(r)].weight??0)*r.quantity,0);
      root.querySelector('#planning-summary').innerHTML=`<span>Packing progress <strong>${packed} / ${rows.length} lines</strong></span><span>Known equipment weight <strong>${weight.toFixed(2)} kg</strong></span><span>Unspecified weights <strong>${unknown} lines</strong></span><p class="form-hint">Road case tare and packaging weight are not included.</p>`;
    }
  };
  form.oninput=()=>{unsaved=true;root.querySelector('#planning-state').textContent='Unsaved changes';summary();};
  form.onsubmit=async event=>{
    event.preventDefault();if(project.preview||!form.reportValidity())return;
    const button=form.querySelector('[type=submit]');busy(button,true);
    const fields=[...form.elements],disabledBefore=fields.map(f=>f.disabled);fields.forEach(f=>f.disabled=true);
    try{
      const graph=structuredClone(project.graph);graph[type==='cost'?'budget':'packing']=read();
      const result=await api(`projects/${project.id}`,'PUT',{...project,graph});
      Object.assign(project,result.project);const index=state.projects.findIndex(p=>p.id===project.id);if(index>=0)state.projects[index]=project;
      unsaved=false;toast(type==='cost'?'Budget saved.':'Packing list saved.');onSaved();
    }catch(error){formError(form,error);}finally{fields.forEach((f,i)=>f.disabled=disabledBefore[i]);busy(button,false);}
  };
  summary();
}

export function planningCSV(project,rows,type){
  let table;
  if(type==='cost'){
    const b=budgetSummary(rows,project.graph.budget);
    table=[['Project',project.name],['Currency',b.currency],['Item','Quantity','Unit price','Subtotal'],...b.items.map(r=>[r.name,r.quantity,r.price??'Pending',r.subtotal??'Pending']),['Labor',b.labor??'Pending'],['Tax rate (%)',b.taxRate??'Pending'],['Known subtotal',b.subtotal],['Total',b.total??'Pending']];
  }else{
    table=[['Project',project.name],['Item','Quantity','Packed','Case','Unit weight (kg)','Notes'],...rows.map(r=>{const p=project.graph.packing?.[rowKey(r)]??{};return [r.name,r.quantity,p.packed?'Yes':'No',p.case??'',p.weight??'Unknown',p.notes??''];})];
  }
  const csv=table.map(row=>row.map(value=>{let text=String(value);if(/^[=+@\-\t\r]/.test(text))text="'"+text;return '"'+text.replaceAll('"','""')+'"';}).join(',')).join('\r\n');
  downloadBlob('\uFEFF'+csv,`${project.name}-${type}.csv`,'text/csv;charset=utf-8');
}
