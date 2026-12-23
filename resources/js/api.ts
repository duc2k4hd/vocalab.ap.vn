import { reactive } from 'vue';
import {safeLocal}from'./storage';
export const state=reactive<{user:any,csrf:string,due:number,toast:string,navigationError:string,theme:'light'|'dark'}>({user:null,csrf:'',due:0,toast:'',navigationError:'',theme:document.documentElement.dataset.theme==='dark'?'dark':'light'});
let toastTimer:ReturnType<typeof setTimeout>;
export function notify(text:string){state.toast=text;clearTimeout(toastTimer);toastTimer=setTimeout(()=>state.toast='',4500);}
export class ApiError extends Error{constructor(public status:number,message:string){super(message);}}
export async function api<T=any>(path:string,method='GET',body?:unknown,signal?:AbortSignal):Promise<T>{
 const controller=new AbortController();let timedOut=false;const cancel=()=>controller.abort();signal?.addEventListener('abort',cancel,{once:true});const timeout=setTimeout(()=>{timedOut=true;cancel();},65000);
 try{const r=await fetch('/api/v1'+path,{method,credentials:'same-origin',headers:{'Accept':'application/json',...(body instanceof FormData?{}:{'Content-Type':'application/json'}),'X-CSRF-Token':state.csrf},body:body===undefined?undefined:body instanceof FormData?body:JSON.stringify(body),signal:controller.signal});
 const json=await r.json();if(!r.ok){if(r.status===401)state.user=null;throw new ApiError(r.status,json.errors?.[0]?.message??'Không xử lý được yêu cầu.');}if((path==='/logout'&&method==='POST')||(path==='/account'&&method==='DELETE'))await import('./offline-store').then(m=>m.bindOfflineOwner(null)).catch(()=>{});return json.data;
 }catch(e){if(e instanceof ApiError)throw e;if((e as Error).name==='AbortError'){if(timedOut)throw new ApiError(504,'Tác vụ quá thời gian chờ. Kiểm tra lại trạng thái đã lưu rồi thử lại.');throw e;}throw new ApiError(0,'Không kết nối được máy chủ. Câu trả lời chưa được xác nhận sẽ chưa tính điểm; kiểm tra mạng rồi thử lại.');}finally{clearTimeout(timeout);signal?.removeEventListener('abort',cancel);}
}
export async function loadSession(){const session=await api('/session');state.user=session.user;state.csrf=session.csrf;if(session.user)await import('./offline-store').then(m=>m.bindOfflineOwner(session.user.id)).catch(()=>{});applyTheme();return session;}
export function applyTheme(){const theme=state.user?.preferences?.theme??safeLocal.getItem('vocalab_theme')??'system';safeLocal.setItem('vocalab_theme',theme);const resolved=theme==='system'?(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'):theme;state.theme=resolved==='dark'?'dark':'light';document.documentElement.dataset.theme=state.theme;}
export function toggleTheme(next?:'light'|'dark'){const target=next??(state.theme==='dark'?'light':'dark');safeLocal.setItem('vocalab_theme',target);state.theme=target;document.documentElement.dataset.theme=target;if(state.user){state.user.preferences={...(state.user.preferences??{}),theme:target};api('/preferences','PATCH',{theme:target}).catch(()=>{});}}
matchMedia('(prefers-color-scheme: dark)').addEventListener('change',()=>{if((state.user?.preferences?.theme??safeLocal.getItem('vocalab_theme')??'system')==='system')applyTheme();});
