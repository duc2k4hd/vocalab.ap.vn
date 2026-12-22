import { createApp } from 'vue';
import { createPinia } from 'pinia';
import { createRouter,createWebHistory } from 'vue-router';
import App from './App.vue';
import { loadSession,state } from './api';
import { cleanupMedia } from './media';
import '../css/style.css';
const router=createRouter({history:createWebHistory(),routes:[
 {path:'/app',component:()=>import('./pages/Today.vue')},
 {path:'/app/onboarding',component:()=>import('./pages/Onboarding.vue')},
 {path:'/app/tour',component:()=>import('./pages/Tour.vue')},
 {path:'/app/path',component:()=>import('./pages/Path.vue')},
 {path:'/app/specialist',component:()=>import('./pages/Specialist.vue')},
 {path:'/app/downloads',component:()=>import('./pages/Downloads.vue')},
 {path:'/app/lesson/:id',component:()=>import('./pages/Lesson.vue')},
 {path:'/app/review',component:()=>import('./pages/Review.vue')},
 {path:'/app/dictionary',component:()=>import('./pages/Dictionary.vue')},
 {path:'/app/words/:id',component:()=>import('./pages/Word.vue')},
 {path:'/app/notebook',component:()=>import('./pages/Notebook.vue')},
 {path:'/app/practice/sounds',component:()=>import('./pages/Sounds.vue')},
 {path:'/app/practice/elective',component:()=>import('./pages/Electives.vue')},
 {path:'/app/practice/mistakes',component:()=>import('./pages/Mistakes.vue')},
 {path:'/app/practice/:skill(listening|speaking)',component:()=>import('./pages/Practice.vue')},
 {path:'/app/ai-tutor',component:()=>import('./pages/Tutor.vue')},
 {path:'/app/progress',component:()=>import('./pages/Progress.vue')},
 {path:'/app/:section(profile|settings|notifications|help)',component:()=>import('./pages/Settings.vue')},
 {path:'/admin/catalog',component:()=>import('./pages/Catalog.vue')},
 {path:'/admin/:section?',component:()=>import('./pages/Admin.vue')},
 {path:'/:pathMatch(.*)*',component:()=>import('./pages/NotFound.vue')}
],scrollBehavior:()=>({top:0})});
let initialized=false;
router.beforeEach(async to=>{cleanupMedia();if(!initialized){await loadSession();initialized=true;}if(!state.user){location.assign('/login?return='+encodeURIComponent(to.fullPath));return false;}if(state.user.onboarding_step<7&&to.path!=='/app/onboarding')return '/app/onboarding';if(to.path.startsWith('/admin')&&state.user.role==='learner')return '/app';});
router.afterEach(to=>{document.title='VocaLab · '+(to.path.startsWith('/admin')?'Quản trị':'Không gian học');setTimeout(()=>{const main=document.querySelector<HTMLElement>('#main');main?.focus({preventScroll:true});},50);});
router.onError(()=>{state.navigationError='Không tải được màn hình. Có thể mạng gián đoạn hoặc ứng dụng vừa cập nhật. Tiến độ đã được máy chủ xác nhận vẫn được giữ.';});
const app=createApp(App);app.use(createPinia());app.use(router);app.mount('#app');
if('serviceWorker'in navigator)navigator.serviceWorker.register('/sw.js').catch(()=>{});
