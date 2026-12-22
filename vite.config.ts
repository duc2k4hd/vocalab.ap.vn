import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';
export default defineConfig({base:'/assets/build/',plugins:[vue()],build:{outDir:'assets/build',emptyOutDir:true,manifest:true,rollupOptions:{input:{app:'resources/js/main.ts',landing:'resources/js/landing.ts',offline:'resources/js/offline.ts'},output:{entryFileNames:'[name]-[hash].js',chunkFileNames:'[name]-[hash].js',assetFileNames:'[name]-[hash][extname]'}}}});
