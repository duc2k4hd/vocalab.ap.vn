<script setup lang="ts">defineProps<{message:string}>();defineEmits(['retry']);</script>
<template><div class="error-box" role="alert"><p>{{message}}</p><button class="compact" @click="$emit('retry')">Thử lại</button><a v-if="message.includes('đăng nhập')" class="button compact" href="/login">Đăng nhập lại</a></div></template>
