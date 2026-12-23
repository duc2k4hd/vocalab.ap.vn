<script setup lang="ts">
import { computed, ref, onMounted, onUnmounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { state, api, toggleTheme } from './api';
import Icon from './components/Icon.vue';

const route = useRoute();
const router = useRouter();
const focus = computed(() => route.path.includes('/lesson/') || route.path === '/app/review');

const primaryLinks = [
  ['/app', 'Hôm nay', 'today'],
  ['/app/path', 'Lộ trình', 'path'],
  ['/app/review', 'Ôn tập', 'review'],
  ['/app/dictionary', 'Từ điển', 'dictionary'],
];

const practiceLinks = [
  ['/app/practice/listening', 'Luyện nghe', 'headphones'],
  ['/app/practice/speaking', 'Luyện nói', 'mic'],
  ['/app/ai-tutor', 'Gia sư AI', 'sparkle'],
  ['/app/notebook', 'Sổ từ', 'bookmark'],
];

const otherLinks = [
  ['/app/specialist', 'Chuyên ngành', 'layers'],
  ['/app/progress', 'Tiến độ', 'progress'],
  ['/app/downloads', 'Ngoại tuyến', 'download'],
  ['/app/settings', 'Cài đặt', 'settings'],
];

const update = ref<ServiceWorker | null>(null);
let worker: ServiceWorkerRegistration | undefined;

onMounted(async () => {
  try {
    const d = await api('/dashboard');
    state.due = d.due;
  } catch {}
  if ('serviceWorker' in navigator) {
    worker = await navigator.serviceWorker.ready;
    if (worker.waiting) update.value = worker.waiting;
    worker.addEventListener('updatefound', () => {
      const installing = worker!.installing;
      installing?.addEventListener('statechange', () => {
        if (installing.state === 'installed' && navigator.serviceWorker.controller) {
          update.value = installing;
        }
      });
    });
  }
});

function reload() {
  update.value?.postMessage({ type: 'SKIP_WAITING' });
  navigator.serviceWorker.addEventListener('controllerchange', () => location.reload(), { once: true });
}

const stop = router.afterEach(async () => {
  if (state.user) {
    try {
      const d = await api('/dashboard');
      state.due = d.due;
    } catch {}
  }
});
onUnmounted(stop);
</script>

<template>
  <div class="app-layout" :class="{ 'focus-mode': focus }">
    <aside class="sidebar">
      <a class="brand" href="/">voca<span>lab</span><i /></a>

      <nav aria-label="Điều hướng ứng dụng">
        <p class="sidebar-group-label">Học tập</p>
        <RouterLink v-for="[url, label, icon] in primaryLinks" :key="url" :to="url">
          <Icon :name="icon" />
          <span>{{ label }}</span>
          <span v-if="icon === 'review' && state.due" class="badge">{{ state.due }}</span>
        </RouterLink>

        <p class="sidebar-group-label">Luyện nhanh</p>
        <RouterLink v-for="[url, label, icon] in practiceLinks" :key="url" :to="url">
          <Icon :name="icon" />
          <span>{{ label }}</span>
        </RouterLink>

        <p class="sidebar-group-label">Tiện ích</p>
        <RouterLink v-for="[url, label, icon] in otherLinks" :key="url" :to="url">
          <Icon :name="icon" />
          <span>{{ label }}</span>
        </RouterLink>
      </nav>

      <div class="sidebar-bottom">
        <div class="theme-switch" role="group" aria-label="Chế độ giao diện">
          <button
            type="button"
            :class="{ active: state.theme === 'light' }"
            @click="toggleTheme('light')"
          >
            <Icon name="sun" />
            <span>Sáng</span>
          </button>
          <button
            type="button"
            :class="{ active: state.theme === 'dark' }"
            @click="toggleTheme('dark')"
          >
            <Icon name="moon" />
            <span>Tối</span>
          </button>
        </div>
        <RouterLink to="/app/help" class="small muted" style="padding:0 6px">Hướng dẫn & trợ giúp</RouterLink>
      </div>
    </aside>

    <div class="app-content">
      <header class="app-header">
        <RouterLink to="/app/dictionary" class="header-search" aria-label="Tìm từ trong từ điển">
          <Icon name="search" />
          <span>Tìm từ vựng, cụm từ, nghĩa tiếng Việt…</span>
        </RouterLink>

        <div class="header-links">
          <RouterLink v-if="state.user?.role !== 'learner'" to="/admin" class="header-pill">
            <Icon name="shield" />
            <span class="hide-sm">Quản trị</span>
          </RouterLink>

          <button
            type="button"
            class="icon-btn"
            :aria-label="state.theme === 'dark' ? 'Chuyển sang giao diện sáng' : 'Chuyển sang giao diện tối'"
            :title="state.theme === 'dark' ? 'Chế độ sáng' : 'Chế độ tối'"
            @click="toggleTheme()"
          >
            <Icon :name="state.theme === 'dark' ? 'sun' : 'moon'" />
          </button>

          <RouterLink to="/app/notifications" class="icon-btn" aria-label="Thông báo" title="Thông báo">
            <Icon name="bell" />
          </RouterLink>

          <RouterLink to="/app/profile" class="avatar" aria-label="Hồ sơ" :title="state.user?.name">
            {{ state.user?.name?.charAt(0) }}
          </RouterLink>
        </div>
      </header>

      <div v-if="update && !focus" class="update-banner" role="status">
        Có phiên bản mới.
        <button class="compact" @click="reload">Cập nhật</button>
      </div>

      <div v-if="state.navigationError" class="error-box" role="alert">
        {{ state.navigationError }}
        <a class="button compact" :href="route.fullPath">Tải lại màn hình</a>
      </div>

      <main id="main" tabindex="-1" class="app-main">
        <RouterView v-slot="{ Component }">
          <component :is="Component" :key="route.fullPath" />
        </RouterView>
      </main>
    </div>

    <nav class="bottom-nav" aria-label="Điều hướng ứng dụng">
      <RouterLink to="/app">
        <Icon name="today" />
        <span>Hôm nay</span>
      </RouterLink>
      <RouterLink to="/app/path">
        <Icon name="path" />
        <span>Lộ trình</span>
      </RouterLink>
      <RouterLink to="/app/review" class="bottom-fab" aria-label="Ôn tập nhanh">
        <Icon name="play" />
        <span>Ôn tập</span>
      </RouterLink>
      <RouterLink to="/app/dictionary">
        <Icon name="dictionary" />
        <span>Từ điển</span>
      </RouterLink>
      <RouterLink to="/app/profile">
        <Icon name="profile" />
        <span>Cá nhân</span>
      </RouterLink>
    </nav>

    <div v-if="state.toast" role="status" class="toast">{{ state.toast }}</div>
  </div>
</template>
