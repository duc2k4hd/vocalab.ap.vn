import {createParser} from'eventsource-parser';import{state}from'./api';
export async function streamTutor(message:string,onDelta:(text:string)=>void,signal:AbortSignal,eventId:string){
 const response=await fetch('/api/v1/tutor/stream',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':state.csrf},body:JSON.stringify({message,event_id:eventId}),signal});
 if(!response.ok){const r=await response.json();throw new Error(r.errors?.[0]?.message??'Không mở được luồng AI.');}if(!response.body)throw new Error('Trình duyệt không hỗ trợ luồng phản hồi.');
 let complete=false,error='',bytes=0;const reader=response.body.getReader();const decoder=new TextDecoder();
 const parser=createParser({onEvent(event){const data=JSON.parse(event.data);if(event.event==='delta')onDelta(data.text);if(event.event==='done')complete=true;if(event.event==='error')error=data.message;}});
 try{while(true){const{value,done}=await reader.read();if(done)break;bytes+=value.length;if(bytes>1048576)throw new Error('Luồng phản hồi vượt giới hạn.');parser.feed(decoder.decode(value,{stream:true}));if(error)throw new Error(error);}if(!complete)throw new Error('Luồng phản hồi đã ngắt. Nội dung chưa được lưu hoàn chỉnh.');}finally{reader.releaseLock();}
}
