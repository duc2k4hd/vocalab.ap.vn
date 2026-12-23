<script setup lang="ts">
import { useRoute } from 'vue-router';
import { ref, onMounted, onUnmounted, watch } from 'vue';
import { api } from '../api';
import Loading from '../components/Loading.vue';
import ErrorState from '../components/ErrorState.vue';

const route = useRoute();
const topic = ref(String(route.query.topic ?? ''));
const topics = ref<any[]>([]);
const query = ref(String(route.query.q ?? ''));
const language = ref('en');
const pos = ref('');
const kind = ref('');
const saved = ref(false);
const learned = ref(false);
const level = ref('');
const page = ref(1);
const data = ref<any>(null);
const busy = ref(false);
const error = ref('');
let timer: ReturnType<typeof setTimeout>;
let controller: AbortController | undefined;
let seq = 0;

async function search() {
  controller?.abort();
  controller = new AbortController();
  const current = ++seq;
  busy.value = true;
  error.value = '';
  try {
    const p = new URLSearchParams({
      q: query.value,
      language: language.value,
      pos: pos.value,
      kind: kind.value,
      page: String(page.value),
      saved: saved.value ? '1' : '0',
      learned: learned.value ? '1' : '0',
      level: level.value,
      topic: topic.value,
    });
    const result = await api('/dictionary?' + p, 'GET', undefined, controller.signal);
    if (seq === current) data.value = result;
  } catch (e) {
    if (seq === current && (e as Error).name !== 'AbortError') error.value = (e as Error).message;
  } finally {
    if (seq === current) busy.value = false;
  }
}

watch([query, language, pos, kind, saved, learned, level, topic], () => {
  page.value = 1;
  clearTimeout(timer);
  timer = setTimeout(search, 200);
});
watch(page, search);
onMounted(() => {
  search();
  api('/topics').then(t => (topics.value = t)).catch(() => {});
});
onUnmounted(() => {
  clearTimeout(timer);
  controller?.abort();
});
</script>

<template>
  <div>
    <p class="eyebrow">TỪ ĐIỂN ANH–VIỆT</p>
    <h1>Tìm đúng nghĩa bạn cần.</h1>
    <p class="intro">
      Tra toàn bộ dữ liệu trên máy chủ. Tra cứu không làm tăng mastery. Mức lọc chỉ tham khảo headword + từ loại, chưa xác minh riêng nghĩa.
    </p>

    <section class="dict-panel">
      <label for="search">Từ, cụm từ hoặc nghĩa tiếng Việt</label>
      <div class="search-bar">
        <input id="search" v-model="query" type="search" placeholder="Thử “book”, “give up”…" autocomplete="off" />
        <button class="primary" @click="search">Tìm</button>
      </div>
      <div class="filters" style="margin-bottom:0">
        <select v-model="language" aria-label="Ngôn ngữ tìm">
          <option value="en">Tiếng Anh</option>
          <option value="vi">Nghĩa tiếng Việt</option>
        </select>
        <select v-model="pos" aria-label="Từ loại">
          <option value="">Mọi từ loại</option>
          <option value="N">Danh từ (N)</option>
          <option value="V">Động từ (V)</option>
          <option value="A">Tính từ (A)</option>
          <option value="noun">Danh từ (noun)</option>
          <option value="verb">Động từ (verb)</option>
          <option value="idiom">Thành ngữ</option>
        </select>
        <select v-model="kind" aria-label="Loại mục từ">
          <option value="">Mọi mục từ</option>
          <option value="headword">Từ đơn</option>
          <option value="phrase">Cụm từ</option>
          <option value="proper_noun">Tên riêng / viết hoa</option>
        </select>
        <select v-model="level" aria-label="Mức tham khảo theo headword">
          <option value="">Mọi mức tham khảo</option>
          <option v-for="l in ['A1', 'A2', 'B1', 'B2']" :key="l" :value="l">{{ l }} · headword</option>
        </select>
        <select v-model="topic" aria-label="Chủ đề">
          <option value="">Mọi chủ đề</option>
          <option v-for="t in topics" :key="t.id" :value="t.slug">{{ t.title }} · {{ t.sense_count }} nghĩa</option>
        </select>
        <label class="small" style="display:inline-flex;align-items:center;margin:0"><input v-model="saved" type="checkbox" />Đã lưu</label>
        <label class="small" style="display:inline-flex;align-items:center;margin:0"><input v-model="learned" type="checkbox" />Đã gặp trong bài</label>
      </div>
    </section>

    <Loading v-if="busy" label="Đang tìm từ…" />
    <ErrorState v-if="error" :message="error" @retry="search" />

    <div class="dict-results" :aria-busy="busy">
      <RouterLink v-for="w in data?.items ?? []" :key="w.id" :to="'/app/words/' + w.id" class="list-row">
        <div class="list-body">
          <h3 lang="en">{{ w.word }}</h3>
          <p>{{ w.definition }}</p>
        </div>
        <span class="tail muted">↗</span>
      </RouterLink>
    </div>

    <div v-if="!busy && data && !data.items.length" class="empty">
      <h2>Chưa tìm thấy kết quả.</h2>
      <p>Thử từ ngắn hơn, dạng gốc hoặc đổi ngôn ngữ tìm kiếm.</p>
    </div>

    <div v-if="data" class="pagination">
      <button :disabled="page === 1 || busy" @click="page--">← Trước</button>
      <span class="day-chip">Trang {{ page }}</span>
      <button :disabled="!data.has_more || busy" @click="page++">Sau →</button>
    </div>
  </div>
</template>
