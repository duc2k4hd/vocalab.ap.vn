import {createApp}from'vue';import OfflineApp from'./OfflineApp.vue';import'../css/style.css';
import{safeLocal}from'./storage';
const theme=safeLocal.getItem('vocalab_theme')??'system';document.documentElement.dataset.theme=theme==='system'?(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'):theme;
createApp(OfflineApp).mount('#offline-app');
