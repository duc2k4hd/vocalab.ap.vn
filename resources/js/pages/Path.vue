<script setup lang="ts">
import { ref, computed } from 'vue';
import { api } from '../api';
import { useLoad } from '../composables';
import Loading from '../components/Loading.vue';
import ErrorState from '../components/ErrorState.vue';

const lessons = ref<any[]>([]);
const selectedLevel = ref('ALL');
const { busy, error, run } = useLoad(async () => {
  lessons.value = await api('/curriculum');
});

const levels = computed(() => {
  const seen: string[] = [];
  for (const l of lessons.value) {
    if (!seen.includes(l.level)) seen.push(l.level);
  }
  return seen;
});

const grouped = computed(() => {
  const list = selectedLevel.value === 'ALL'
    ? lessons.value
    : lessons.value.filter(l => l.level === selectedLevel.value);
  const map: Record<string, any[]> = {};
  for (const l of list) {
    (map[l.level] ??= []).push(l);
  }
  return Object.entries(map);
});

const completedCount = computed(() => lessons.value.filter(l => l.completed_at).length);
</script>

<template>
  <div>
    <div class="dash-head">
      <div>
        <p class="eyebrow">LỘ TRÌNH CỦA BẠN</p>
        <h1>Từng bước, có nền tảng.</h1>
        <p class="intro" style="margin-bottom:0">
          Bắt đầu từ Foundation rồi tiến tới các mục tiêu tham khảo A1–C2. Checkpoint cần đạt ít nhất 70% để mở phần tiếp theo.
        </p>
      </div>
      <span class="day-chip"><span class="dot" />{{ completedCount }} / {{ lessons.length }} bài hoàn thành</span>
    </div>

    <Loading v-if="busy" />
    <ErrorState v-else-if="error" :message="error" @retry="run" />

    <template v-else>
      <div class="path-level-bar" role="group" aria-label="Lọc theo cấp độ">
        <button type="button" class="level-chip" :class="{ active: selectedLevel === 'ALL' }" @click="selectedLevel = 'ALL'">
          Tất cả ({{ lessons.length }})
        </button>
        <button
          v-for="lv in levels"
          :key="lv"
          type="button"
          class="level-chip"
          :class="{ active: selectedLevel === lv }"
          @click="selectedLevel = lv"
        >
          {{ lv }}
        </button>
      </div>

      <section v-for="[lv, items] in grouped" :key="lv">
        <h2 class="path-level-heading">
          {{ lv }}
          <span v-if="lv !== 'Foundation'" class="small muted">· mục tiêu tham khảo</span>
        </h2>

        <div class="lesson-grid">
          <article v-for="(l, i) in items" :key="l.id" class="lesson-row">
            <div class="lesson-card-top">
              <span class="number" :class="{ locked: l.locked }">
                {{ l.completed_at ? '✓' : String(i + 1).padStart(2, '0') }}
              </span>
              <span v-if="l.completed_at" class="status-pill done">Đã xong</span>
              <span v-else-if="l.locked" class="status-pill locked">Chưa mở</span>
              <span v-else class="status-pill open">{{ l.is_checkpoint ? 'Checkpoint' : 'Sẵn sàng' }}</span>
            </div>

            <div class="list-body">
              <p class="eyebrow" style="margin-bottom:4px">UNIT {{ l.unit_number }} · {{ l.is_checkpoint ? 'CHECKPOINT' : l.level }}</p>
              <h3>{{ l.title }}</h3>
              <p>{{ l.objective }}</p>
            </div>

            <RouterLink
              v-if="l.locked && l.is_checkpoint"
              class="button compact tail"
              :to="`/app/lesson/${l.id}?challenge=1`"
            >
              Thử vượt unit
            </RouterLink>
            <button v-else-if="l.locked" type="button" class="compact tail" disabled>
              Chưa mở khóa
            </button>
            <RouterLink
              v-else
              class="button compact tail"
              :class="{ primary: !l.completed_at }"
              :to="`/app/lesson/${l.id}`"
            >
              {{ l.completed_at ? 'Học lại' : 'Bắt đầu học →' }}
            </RouterLink>
          </article>
        </div>
      </section>

      <p class="notice">
        Mỗi tầng hiện có unit khởi đầu với từ, mẫu câu và checkpoint, chưa phải khóa CEFR toàn diện. Các nghĩa khác vẫn tra được trong Từ điển; nghĩa chưa xác minh không tự được gắn nhãn CEFR.
      </p>
    </template>
  </div>
</template>
