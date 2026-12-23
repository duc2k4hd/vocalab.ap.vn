import '../css/style.css';
import { speak, stopAudio } from './media';
import{safeLocal}from'./storage';
let theme=safeLocal.getItem('vocalab_theme')??'system';if(!['light','dark','system'].includes(theme))theme='system';
const themeQuery=matchMedia('(prefers-color-scheme: dark)');
const applyPublicTheme=()=>{document.documentElement.dataset.theme=theme==='system'?(themeQuery.matches?'dark':'light'):theme;document.querySelector('[data-theme-toggle]')?.setAttribute('aria-label','Giao diện: '+(theme==='system'?'theo thiết bị':theme==='dark'?'tối':'sáng')+'. Nhấn để đổi.');};applyPublicTheme();themeQuery.addEventListener('change',applyPublicTheme);
document.querySelector('[data-theme-toggle]')?.addEventListener('click',()=>{theme=['system','light','dark'][(['system','light','dark'].indexOf(theme)+1)%3];safeLocal.setItem('vocalab_theme',theme);applyPublicTheme();});
let step=1;
const feedback=document.querySelector<HTMLElement>('#demo-feedback');
document.querySelectorAll<HTMLButtonElement>('[data-speak]').forEach(b=>b.addEventListener('click',async()=>{const status=b.closest('.story-panel')?.querySelector<HTMLElement>('[data-audio-feedback]')??feedback;try{const voice=await speak(b.dataset.speak!,'US',1);if(status)status.textContent='Giọng trên thiết bị: '+voice.voice+' · '+voice.lang;}catch(e){if(status)status.textContent=(e as Error).message;}}));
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
const story=document.querySelector<HTMLElement>('.word-story'),panels=[...document.querySelectorAll<HTMLElement>('[data-story-panel]')],controls=[...document.querySelectorAll<HTMLButtonElement>('[data-story-step]')];
let storyStage=-1;
function selectStory(stage:number){if(!story)return;if(reduced.matches){story.removeAttribute('data-motion-ready');for(const p of panels){p.inert=false;p.removeAttribute('aria-hidden');}return;}story.dataset.motionReady='true';if(stage===storyStage)return;storyStage=stage;story.dataset.stage=String(stage);for(const panel of panels){const active=Number(panel.dataset.storyPanel)===stage;panel.inert=!active;panel.setAttribute('aria-hidden',String(!active));}for(const control of controls)control.setAttribute('aria-pressed',String(Number(control.dataset.storyStep)===stage));const status=story.querySelector<HTMLElement>('.story-status');if(status)status.textContent=['Bước 1 · Hiểu nghĩa','Bước 2 · Nghe câu','Bước 3 · Thử nói','Bước 4 · Ôn theo mức nhớ'][stage];}
for(const button of controls)button.addEventListener('click',()=>selectStory(Number(button.dataset.storyStep)));
selectStory(0);
let frame=0;
function scrollUpdate(){frame=0;if(reduced.matches||document.hidden)return;const orbit=document.querySelector<HTMLElement>('.word-orbit');if(orbit){const top=orbit.getBoundingClientRect().top;orbit.style.setProperty('--orbit',String(Math.min(1,Math.max(0,(innerHeight-top)/(innerHeight*.5)))));}if(story){const rect=story.closest('section')!.getBoundingClientRect();if(rect.bottom>=0&&rect.top<innerHeight){const p=Math.min(1,Math.max(0,(innerHeight*.65-rect.top)/(rect.height+innerHeight*.25)));story.style.setProperty('--morph',String(p));if(innerWidth>=768&&!story.contains(document.activeElement))selectStory(Math.min(3,Math.floor(p*4)));}}const journey=document.querySelector<HTMLElement>('.journey');if(!journey)return;const r=journey.getBoundingClientRect();const progress=Math.min(1,Math.max(0,(innerHeight*.7-r.top)/r.height));journey.style.setProperty('--progress',String(progress));document.querySelectorAll<HTMLElement>('.journey-step').forEach(el=>el.classList.toggle('in-view',el.getBoundingClientRect().top<innerHeight*.75));}
const onScroll=()=>{if(!frame&&!document.hidden)frame=requestAnimationFrame(scrollUpdate);};addEventListener('scroll',onScroll,{passive:true});addEventListener('resize',onScroll);scrollUpdate();
addEventListener('pagehide',()=>{stopAudio();cancelAnimationFrame(frame);frame=0;removeEventListener('scroll',onScroll);removeEventListener('resize',onScroll);});
addEventListener('pageshow',()=>{addEventListener('scroll',onScroll,{passive:true});addEventListener('resize',onScroll);onScroll();});
document.addEventListener('visibilitychange',()=>{if(document.hidden){cancelAnimationFrame(frame);frame=0;stopAudio();}else onScroll();});
reduced.addEventListener('change',()=>{storyStage=-1;selectStory(0);onScroll();});
if('serviceWorker' in navigator)navigator.serviceWorker.register('/sw.js').catch(()=>{});

// --- Landing page enhancements: reveal, parallax collage & carousel ---
if (!reduced.matches) {
  const revealEls = document.querySelectorAll<HTMLElement>('.lp-reveal');
  if ('IntersectionObserver' in window && revealEls.length) {
    const io = new IntersectionObserver((entries) => {
      for (const entry of entries) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          io.unobserve(entry.target);
        }
      }
    }, { threshold: 0.12 });
    revealEls.forEach(el => io.observe(el));
  } else {
    revealEls.forEach(el => el.classList.add('is-visible'));
  }

  // Smooth mouse parallax for hero floating collage
  const group = document.querySelector<HTMLElement>('[data-parallax-group]');
  if (group && matchMedia('(pointer: fine)').matches) {
    const items = [...group.querySelectorAll<HTMLElement>('[data-depth]')];
    group.addEventListener('pointermove', (e) => {
      const r = group.getBoundingClientRect();
      const dx = (e.clientX - (r.left + r.width / 2)) / r.width;
      const dy = (e.clientY - (r.top + r.height / 2)) / r.height;
      for (const el of items) {
        const d = Number(el.dataset.depth || 0.1);
        el.style.setProperty('--px', `${(dx * d * 42).toFixed(1)}px`);
        el.style.setProperty('--py', `${(dy * d * 34).toFixed(1)}px`);
      }
    }, { passive: true });
    group.addEventListener('pointerleave', () => {
      for (const el of items) {
        el.style.setProperty('--px', '0px');
        el.style.setProperty('--py', '0px');
      }
    });
  }
} else {
  document.querySelectorAll<HTMLElement>('.lp-reveal').forEach(el => el.classList.add('is-visible'));
}

// Carousel controls for featured lessons
const car = document.querySelector<HTMLElement>('[data-carousel]');
if (car) {
  document.querySelector('[data-carousel-prev]')?.addEventListener('click', () => {
    car.scrollBy({ left: -320, behavior: reduced.matches ? 'auto' : 'smooth' });
  });
  document.querySelector('[data-carousel-next]')?.addEventListener('click', () => {
    car.scrollBy({ left: 320, behavior: reduced.matches ? 'auto' : 'smooth' });
  });
}
