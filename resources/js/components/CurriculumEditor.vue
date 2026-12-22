<script setup lang="ts">
import {ref} from 'vue';import LessonComposer from './LessonComposer.vue';
const editor=ref<InstanceType<typeof LessonComposer>|null>(null);defineEmits<{saved:[]}>();defineExpose({clone:(lesson:any)=>editor.value?.clone(lesson)});
</script>
<template><LessonComposer ref="editor" @saved="$emit('saved')"/></template>
