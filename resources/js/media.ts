import {api,state} from './api';
let recorder: MediaRecorder|null=null;
let stream:MediaStream|null=null;
let recordingTimer:ReturnType<typeof setTimeout>|null=null;
let playing:HTMLAudioElement|null=null;
let objectUrl:string|null=null;
let audioGeneration=0,recordGeneration=0;
const discarded=new WeakSet<MediaRecorder>();
export function stopAudio(){audioGeneration++;window.speechSynthesis?.cancel();if(playing){playing.pause();playing=null;}if(objectUrl){URL.revokeObjectURL(objectUrl);objectUrl=null;}}
let capability:{user:number,time:number,enabled:boolean}|null=null;
export async function speak(text:string,accent='US',rate=1,lessonAudio=false){
 stopAudio();const generation=audioGeneration;
 if(lessonAudio&&state.user){
  const controller=new AbortController(),timer=setTimeout(()=>controller.abort(),8000);
  try{
   if(!capability||capability.user!==state.user.id||Date.now()-capability.time>60000){const c=await api('/capabilities','GET',undefined,controller.signal);capability={user:state.user.id,time:Date.now(),enabled:c.speech_configured};}
   if(capability.enabled){const asset=await api('/tts','POST',{text},controller.signal);if(generation!==audioGeneration||document.hidden)return {voice:'',lang:'',fallback:false,canceled:true};const current=new Audio(asset.url);playing=current;current.playbackRate=Math.max(.6,Math.min(1.2,rate));current.onended=()=>{if(playing===current)stopAudio();};await current.play();return {voice:asset.voice,lang:accent==='UK'?'en-GB':'en-US',fallback:false};}
  }catch{if(generation===audioGeneration&&playing){playing.pause();playing=null;}}finally{clearTimeout(timer);}
 }
 if(generation!==audioGeneration||document.hidden)return {voice:'',lang:'',fallback:false,canceled:true};
 if(!('speechSynthesis'in window))throw new Error('Thiết bị chưa hỗ trợ giọng đọc. Bạn vẫn có thể đọc nghĩa và học tiếp.');
 let voices=speechSynthesis.getVoices();if(!voices.length)await new Promise<void>(resolve=>{const finish=()=>{speechSynthesis.removeEventListener('voiceschanged',finish);resolve();};speechSynthesis.addEventListener('voiceschanged',finish,{once:true});setTimeout(finish,1500);});voices=speechSynthesis.getVoices();
 if(generation!==audioGeneration||document.hidden)return {voice:'',lang:'',fallback:false,canceled:true};
 const english=voices.filter(v=>v.lang.toLowerCase().startsWith('en'));if(!english.length)throw new Error('Chưa tìm thấy giọng tiếng Anh. Cài giọng tiếng Anh trong thiết bị rồi thử lại.');
 const preferred=accent==='UK'?'en-gb':'en-us';const voice=english.find(v=>v.lang.toLowerCase()===preferred)??english[0];
 const u=new SpeechSynthesisUtterance(text);u.voice=voice;u.lang=voice.lang;u.rate=Math.max(.6,Math.min(1.2,rate));speechSynthesis.speak(u);return {voice:voice.name,lang:voice.lang,fallback:voice.lang.toLowerCase()!==preferred};
}
function endRecording(discard:boolean){recordGeneration++;if(recordingTimer)clearTimeout(recordingTimer);if(recorder&&recorder.state!=='inactive'){if(discard)discarded.add(recorder);recorder.stop();}stream?.getTracks().forEach(t=>t.stop());stream=null;}
export function stopRecording(){endRecording(false);}
export function cancelRecording(){endRecording(true);}
export async function record(onStop:(blob:Blob,duration:number)=>void,onLevel?:(level:number)=>void){
 stopAudio();if(!navigator.mediaDevices?.getUserMedia||!window.MediaRecorder)throw new Error('Trình duyệt chưa hỗ trợ ghi âm. Bạn có thể nghe mẫu và đọc theo.');
 cancelRecording();const generation=++recordGeneration;let acquired:MediaStream;
 try{acquired=await navigator.mediaDevices.getUserMedia({audio:true});}catch(e){const name=(e as DOMException).name;throw new Error(name==='NotAllowedError'?'Bạn chưa cấp quyền micro. Có thể học tiếp hoặc cấp lại quyền trong trình duyệt.':name==='NotFoundError'?'Không tìm thấy micro.':'Không truy cập được micro. Kiểm tra thiết bị rồi thử lại.');}
 if(generation!==recordGeneration){acquired.getTracks().forEach(t=>t.stop());throw new DOMException('Đã hủy yêu cầu micro.','AbortError');}
 stream=acquired;const type=['audio/webm;codecs=opus','audio/mp4','audio/ogg;codecs=opus'].find(t=>MediaRecorder.isTypeSupported(t));const current=new MediaRecorder(acquired,type?{mimeType:type}:undefined);recorder=current;const chunks:Blob[]=[];const start=performance.now();
 let meterContext:AudioContext|undefined,meterTimer:ReturnType<typeof setInterval>|undefined;
 if(onLevel&&window.AudioContext){try{meterContext=new AudioContext();const analyzer=meterContext.createAnalyser();analyzer.fftSize=256;meterContext.createMediaStreamSource(acquired).connect(analyzer);const samples=new Uint8Array(256);meterTimer=setInterval(()=>{analyzer.getByteTimeDomainData(samples);let sum=0;for(const value of samples)sum+=((value-128)/128)**2;onLevel(Math.min(1,Math.sqrt(sum/samples.length)*4));},120);}catch{}}
 current.ondataavailable=e=>{if(e.data.size)chunks.push(e.data);};current.onstop=()=>{if(meterTimer)clearInterval(meterTimer);meterContext?.close();acquired.getTracks().forEach(t=>t.stop());if(stream===acquired)stream=null;if(!discarded.has(current))onStop(new Blob(chunks,{type:current.mimeType}),(performance.now()-start)/1000);};current.start();recordingTimer=setTimeout(stopRecording,30000);
}
export async function playSenseAudio(source:string,sense:number,rate=1){stopAudio();const generation=audioGeneration;const asset=await api('/sense-audio','POST',{source_id:source,sense_id:sense});if(generation!==audioGeneration||document.hidden)return;const current=new Audio(asset.url);playing=current;current.playbackRate=Math.max(.6,Math.min(1.2,rate));current.onended=()=>{if(playing===current)stopAudio();};await current.play();return asset;}
export function playBlob(blob:Blob){stopAudio();objectUrl=URL.createObjectURL(blob);const current=new Audio(objectUrl);playing=current;current.onended=()=>{if(playing===current)stopAudio();};return current.play();}
export function cleanupMedia(){stopAudio();cancelRecording();}
document.addEventListener('visibilitychange',()=>{if(document.hidden)cleanupMedia();});
