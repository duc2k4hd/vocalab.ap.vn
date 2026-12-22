import {api,loadSession,state} from './api';
import {getOfflineOwner,listOfflinePacks,removeOfflinePack,saveOfflinePack,type OfflinePack} from './offline-store';
export async function flushOfflineDeletions(){for(const p of await listOfflinePacks(true)){if(!p.deleted||p.owner_id!==state.user?.id)continue;try{await api('/offline/packs/'+p.id,'DELETE');await removeOfflinePack(p.id,true);}catch(e){if((e as any).status===404)await removeOfflinePack(p.id,true);else throw e;}}}
export async function downloadOfflinePack(lessonId:number,includeAudio:boolean):Promise<OfflinePack>{
 await flushOfflineDeletions();const manifest=await api('/offline/packs','POST',{lesson_id:lessonId,consent:true});
 const existing=(await listOfflinePacks()).find(p=>p.id===manifest.id);if(existing)return existing;
 const blobs:OfflinePack['blobs']=[];let audioBytes=0;
 try{if(includeAudio)for(const a of manifest.audio){const controller=new AbortController(),timer=setTimeout(()=>controller.abort(),15000);try{const r=await fetch(a.url,{credentials:'same-origin',cache:'no-store',signal:controller.signal});if(!r.ok)throw new Error('Không tải được audio đã chọn. Thử lại hoặc tải gói không kèm audio.');const data=await r.blob();audioBytes+=data.size;if(audioBytes>10*1024*1024)throw new Error('Audio vượt 10 MB cho một gói. Tải không kèm audio hoặc chọn bài ngắn hơn.');blobs.push({text:a.text,voice:a.voice,expires_at:a.expires_at,blob:data});}finally{clearTimeout(timer);}}
 const pack:OfflinePack={...manifest,events:[],confirmed:0,feedback:[],blobs,bytes:new Blob([JSON.stringify(manifest)]).size+audioBytes};await saveOfflinePack(pack);return pack;
 }catch(e){await api('/offline/packs/'+manifest.id,'DELETE').catch(()=>{});throw e;}
}
export async function syncOfflinePack(pack:OfflinePack){
 // Never upload another account's local responses. Refresh the cookie/CSRF identity first.
 const owner=await getOfflineOwner();const session=await loadSession();if(!session.user||session.user.id!==pack.owner_id||owner!==pack.owner_id)throw new Error('Cần đăng nhập đúng tài khoản đã tải gói. Không gửi câu trả lời sang tài khoản khác.');
 const result=await api('/offline/packs/'+pack.id+'/sync','POST',{events:pack.events});
 pack.confirmed=result.confirmed.length;pack.feedback=result.confirmed.map((c:any)=>c.feedback);pack.blocked=result.blocked;
 await saveOfflinePack(pack);return result;
}
