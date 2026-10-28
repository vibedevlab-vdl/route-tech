export const state = {user:null,csrf:'',catalog:[],templates:[],categories:[],settings:{brand:'RouteTech'},projects:[],adminAvailable:false};
export class ApiError extends Error { constructor(message,status,details){super(message);this.status=status;this.details=details;} }
export async function api(route,method='GET',body){
  const options={method,credentials:'same-origin',headers:{Accept:'application/json'}};
  if(method!=='GET'){options.headers['X-CSRF-Token']=state.csrf;if(body instanceof FormData)options.body=body;else{options.headers['Content-Type']='application/json';options.body=JSON.stringify(body??{});}}
  let response;try{response=await fetch(`api/index.php?route=${encodeURIComponent(route)}`,options);}catch{throw new ApiError('Unable to reach RouteTech. Check your connection and try again.',0);}
  let data;try{data=await response.json();}catch{throw new ApiError('The server returned an unreadable response. Please try again.',response.status);}
  if(!response.ok)throw new ApiError(data.error??'The request could not be completed.',response.status,data.details);
  if(data.csrf)state.csrf=data.csrf;return data;
}
export async function bootstrap(){Object.assign(state,await api('bootstrap'));if(state.user)state.projects=(await api('projects')).projects;else state.projects=[];return state;}
export async function refreshProjects(){state.projects=state.user?(await api('projects')).projects:[];return state.projects;}
export const exportUrl=(projectId,format,type='bom')=>`api/index.php?route=export&project=${encodeURIComponent(projectId)}&format=${encodeURIComponent(format)}&type=${encodeURIComponent(type)}`;
