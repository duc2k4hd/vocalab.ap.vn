import '../css/style.css';
import { speak, stopAudio } from './media';
import{safeLocal}from'./storage';
let theme=safeLocal.getItem('vocalab_theme')??'system';if(!['light','dark','system'].includes(theme))theme='system';
const themeQuery=matchMedia('(prefers-color-scheme: dark)');
const applyPublicTheme=()=>{document.documentElement.dataset.theme=theme==='system'?(themeQuery.matches?'dark':'light'):theme;document.querySelector('[data-theme-toggle]')?.setAttribute('aria-label','Giao diện: '+(theme==='system'?'theo thiết bị':theme==='dark'?'tối':'sáng')+'. Nhấn để đổi.');};applyPublicTheme();themeQuery.addEventListener('change',applyPublicTheme);
document.querySelector('[data-theme-toggle]')?.addEventListener('click',()=>{theme=['system','light','dark'][(['system','light','dark'].indexOf(theme)+1)%3];safeLocal.setItem('vocalab_theme',theme);applyPublicTheme();});
let step=1;
const feedback=document.querySelector<HTMLElement>('#demo-feedback');
document.querySelectorAll<HTMLButtonElement>('[data-speak]').forEach(b=>b.addEventListener('click',async()=>{try{await speak(b.dataset.speak!,'US',1);}catch(e){if(feedback)feedback.textContent=(e as Error).message;}}));
document.querySelectorAll<HTMLButtonElement>('[data-answer]').forEach(b=>b.addEventListener('click',()=>{
 const correct=b.dataset.answer==='true'; if(feedback)feedback.textContent=correct?'Đúng rồi. “Hello” là lời chào khi bắt đầu trò chuyện.':'Chưa đúng. “Hello” là “xin chào”; “goodbye” dùng khi tạm biệt.';
 b.classList.toggle('correct',correct);if(correct){const next=document.querySelector<HTMLButtonElement>('#demo-next');if(next)next.hidden=false;}
}));
document.querySelector('#demo-next')?.addEventListener('click',()=>{
 const content=document.querySelector('.demo-content')!;
 if(step===1){step=2;content.replaceChildren();const title=document.createElement('h2');title.textContent='Xin chào';const label=document.createElement('label');label.textContent='Bạn nhớ từ tiếng Anh là gì?';label.htmlFor='demo-input';const input=document.createElement('input');input.id='demo-input';input.autocomplete='off';const check=document.createElement('button');check.className='primary';check.textContent='Kiểm tra';const status=document.createElement('p');status.setAttribute('role','status');check.onclick=()=>{if(input.value.trim().toLowerCase()==='hello'){step=3;status.textContent='Chính xác. Bạn vừa chủ động nhớ lại một từ.';check.remove();const link=document.createElement('a');link.href='/login';link.className='button primary';link.textContent='Đăng nhập để lưu tiến độ →';content.append(link);}else status.textContent='Thử lại nhé. Gợi ý: bắt đầu bằng “h”.';document.querySelector('#demo-step')!.textContent=`0${step} / 03`;};content.append(title,label,input,check,status);input.focus();}
 document.querySelector('#demo-step')!.textContent=`0${step} / 03`;const bar=document.querySelector<HTMLElement>('#demo-progress');if(bar)bar.style.width=`${step/3*100}%`;
});
const reduced=matchMedia('(prefers-reduced-motion: reduce)');
let frame=0;
function scrollUpdate(){frame=0;if(reduced.matches)return;const orbit=document.querySelector<HTMLElement>('.word-orbit');if(orbit){const top=orbit.getBoundingClientRect().top;orbit.style.setProperty('--orbit',String(Math.min(1,Math.max(0,(innerHeight-top)/(innerHeight*.5)))));}const preview=document.querySelector<HTMLElement>('.review-preview');if(preview){const rect=preview.closest('section')!.getBoundingClientRect();const p=Math.min(1,Math.max(0,(innerHeight*.8-rect.top)/rect.height));preview.style.setProperty('--morph',String(p));}const journey=document.querySelector<HTMLElement>('.journey');if(!journey)return;const r=journey.getBoundingClientRect();const progress=Math.min(1,Math.max(0,(innerHeight*.7-r.top)/r.height));journey.style.setProperty('--progress',String(progress));document.querySelectorAll<HTMLElement>('.journey-step').forEach(el=>el.classList.toggle('in-view',el.getBoundingClientRect().top<innerHeight*.75));}
const onScroll=()=>{if(!frame&&!document.hidden)frame=requestAnimationFrame(scrollUpdate);};addEventListener('scroll',onScroll,{passive:true});addEventListener('resize',onScroll);scrollUpdate();
addEventListener('pagehide',()=>{stopAudio();cancelAnimationFrame(frame);removeEventListener('scroll',onScroll);});
if('serviceWorker' in navigator)navigator.serviceWorker.register('/sw.js').catch(()=>{});
