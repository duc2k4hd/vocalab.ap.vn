<script setup lang="ts">
import { ref, computed } from 'vue';
import { api, state } from '../api';
import { useLoad } from '../composables';
import Icon from '../components/Icon.vue';
import Loading from '../components/Loading.vue';
import ErrorState from '../components/ErrorState.vue';
import { startTour } from '../tour';

const data = ref<any>(null);
const { busy, error, run } = useLoad(async () => {
  data.value = await api('/dashboard');
  state.due = data.value.due;
});

const firstName = computed(() => state.user?.name?.split(' ').slice(-1)[0] ?? 'bạn');

const primary = computed(() => {
  const d = data.value;
  if (!d) return { eyebrow: '', title: '', text: '', url: '/app', button: '' };
  if (d.active_session) {
    return {
      eyebrow: 'ĐANG HỌC DỞ',
      title: d.active_session.title,
      text: 'Bài đang làm được giữ nguyên ở bước máy chủ đã lưu.',
      url: '/app/lesson/' + d.active_session.lesson_id,
      button: 'Tiếp tục học',
    };
  }
  if (d.due) {
    return {
      eyebrow: 'ƯU TIÊN HÔM NAY',
      title: 'Ôn ' + d.due + ' thẻ đến hạn',
      text: 'Mỗi phiên tối đa 20 thẻ. Lịch ôn riêng cho từng chiều nhớ và kỹ năng.',
      url: '/app/review',
      button: 'Bắt đầu ôn tập',
    };
  }
  if (d.goal_complete) {
    return {
      eyebrow: 'HOÀN THÀNH MỤC TIÊU',
      title: 'Bạn đã xong kế hoạch hôm nay.',
      text: 'Tiến độ đã lưu. Bạn vẫn có thể luyện nghe, nói hoặc tra thêm từ mới.',
      url: '/app/progress',
      button: 'Xem tổng kết',
    };
  }
  if (d.next_lesson && d.new_recommended > 0) {
    return {
      eyebrow: 'BÀI HỌC TIẾP THEO',
      title: d.next_lesson.title,
      text: d.next_lesson.objective,
      url: '/app/lesson/' + d.next_lesson.id,
      button: 'Bắt đầu bài mới',
    };
  }
  if (!d.new_recommended && d.next_lesson) {
    return {
      eyebrow: 'CHẾ ĐỘ ÔN TẬP',
      title: 'Hôm nay bạn đang tắt từ mới.',
      text: 'Điều chỉnh số nghĩa mới trong Cài đặt, hoặc tra từ và luyện nghe/nói.',
      url: '/app/settings',
      button: 'Điều chỉnh kế hoạch',
    };
  }
  return {
    eyebrow: 'LUYỆN TẬP TỰ DO',
    title: 'Bạn đã hoàn thành các bài đang xuất bản.',
    text: 'Tiếp tục ôn, luyện tự chọn hoặc tra từ đang quan tâm.',
    url: '/app/practice/elective',
    button: 'Luyện tự chọn',
  };
});

const minutesToday = computed(() => Math.floor((data.value?.activity?.seconds ?? 0) / 60));
const stablePct = computed(() => {
  const cards = Number(data.value?.cards ?? 0);
  const stable = Number(data.value?.stable_cards ?? 0);
  if (!cards) return 0;
  return Math.min(100, Math.round((stable / cards) * 100));
});
const ringOffset = computed(() => 2 * Math.PI * 46 * (1 - stablePct.value / 100));
const lessonPct = computed(() => {
  const done = Number(data.value?.completed_lessons ?? 0);
  return Math.min(100, Math.round((done / 39) * 100));
});

const quickActions = [
  { to: '/app/review', label: 'Ôn nhanh', icon: 'review', tone: 'blue' },
  { to: '/app/path', label: 'Lộ trình', icon: 'path', tone: 'violet' },
  { to: '/app/dictionary', label: 'Tra từ', icon: 'search', tone: 'mint' },
  { to: '/app/practice/listening', label: 'Nghe', icon: 'headphones', tone: 'amber' },
  { to: '/app/practice/speaking', label: 'Nói', icon: 'mic', tone: 'rose' },
  { to: '/app/practice/mistakes', label: 'Luyện lỗi', icon: 'bolt', tone: 'amber' },
  { to: '/app/notebook', label: 'Sổ từ', icon: 'bookmark', tone: 'violet' },
  { to: '/app/ai-tutor', label: 'Hỏi AI', icon: 'sparkle', tone: 'blue' },
];
</script>

<template>
  <div>
    <div class="dash-head">
      <div>
        <p class="eyebrow">KHÔNG GIAN HỌC · {{ data?.day ?? 'HÔM NAY' }}</p>
        <h1>Chào {{ firstName }}, mình học một chút nhé.</h1>
        <p class="intro" style="margin-bottom:0">
          {{ data?.backlog ? 'Mình chia nhỏ phần ôn để bạn quay lại nhẹ nhàng. Tạm giảm từ mới hôm nay.' : 'Ôn một điều đã biết. Học thêm một điều mới.' }}
        </p>
      </div>
      <div class="dash-head-actions">
        <span class="day-chip"><span class="dot" />Đã sẵn sàng học</span>
        <button v-if="state.user?.tour_version < 1" class="compact" @click="startTour">Hướng dẫn nhanh</button>
      </div>
    </div>

    <Loading v-if="busy" />
    <ErrorState v-else-if="error" :message="error" @retry="run" />

    <template v-else-if="data">
      <!-- 4 Pastel KPI Cards -->
      <section class="kpi-grid" aria-label="Thống kê hôm nay">
        <div class="kpi-card blue">
          <div class="kpi-icon"><Icon name="clock" /></div>
          <div>
            <div class="kpi-value">{{ minutesToday }}<span class="small muted">p</span></div>
            <div class="kpi-label">Phút học hôm nay</div>
          </div>
        </div>
        <div class="kpi-card mint">
          <div class="kpi-icon"><Icon name="check" /></div>
          <div>
            <div class="kpi-value">{{ data.activity?.lessons ?? 0 }}</div>
            <div class="kpi-label">Bài xong hôm nay</div>
          </div>
        </div>
        <div class="kpi-card amber" id="due-count">
          <div class="kpi-icon"><Icon name="review" /></div>
          <div>
            <div class="kpi-value">{{ data.due }}</div>
            <div class="kpi-label">Thẻ đến hạn</div>
          </div>
        </div>
        <div class="kpi-card violet">
          <div class="kpi-icon"><Icon name="sparkle" /></div>
          <div>
            <div class="kpi-value">{{ data.new_senses_today }}</div>
            <div class="kpi-label">Nghĩa mới hôm nay</div>
          </div>
        </div>
      </section>

      <!-- 8 Circular Quick Actions -->
      <section class="quick-strip" aria-label="Thao tác nhanh">
        <RouterLink v-for="a in quickActions" :key="a.to" :to="a.to" class="quick-circle-btn">
          <span class="quick-circle" :class="a.tone"><Icon :name="a.icon" /></span>
          <span>{{ a.label }}</span>
        </RouterLink>
      </section>

      <!-- Main 2-column Bento Grid -->
      <div class="bento-grid">
        <div class="bento-col">
          <section class="hero-task-card" id="today-cta">
            <p class="eyebrow">{{ primary.eyebrow }}</p>
            <h2>{{ primary.title }}</h2>
            <p>{{ primary.text }}</p>
            <div class="hero-task-actions">
              <RouterLink class="button primary" :to="primary.url">
                {{ primary.button }} <span aria-hidden="true">→</span>
              </RouterLink>
              <RouterLink class="button" to="/app/path">Xem lộ trình</RouterLink>
              <RouterLink class="button" to="/app/dictionary">Tra nhanh</RouterLink>
            </div>
            <div class="plan-strip">
              <span class="plan-pill active">01 Ôn tập</span>
              <span class="plan-pill">02 Bài mới</span>
              <RouterLink class="plan-pill" to="/app/practice/mistakes">03 Luyện lỗi →</RouterLink>
            </div>
          </section>

          <section class="surface-card">
            <div class="section-label" style="margin:0">
              <h2>Khám phá & mở rộng</h2>
              <RouterLink class="small muted" to="/app/path">Tất cả bài →</RouterLink>
            </div>
            <div class="shortcut-grid">
              <RouterLink to="/app/specialist" class="shortcut-tile">
                <span class="tile-icon" style="background:var(--kpi-violet-bg);color:var(--kpi-violet-fg)"><Icon name="layers" /></span>
                <div><strong>Chuyên ngành</strong><span>Bài học thực tế theo lĩnh vực</span></div>
              </RouterLink>
              <RouterLink to="/app/practice/elective" class="shortcut-tile">
                <span class="tile-icon" style="background:var(--kpi-mint-bg);color:var(--kpi-mint-fg)"><Icon name="target" /></span>
                <div><strong>Bài tự chọn</strong><span>Nội dung bổ sung đã duyệt</span></div>
              </RouterLink>
              <RouterLink to="/app/practice/sounds" class="shortcut-tile">
                <span class="tile-icon" style="background:var(--kpi-rose-bg);color:var(--kpi-rose-fg)"><Icon name="mic" /></span>
                <div><strong>Cặp âm khó</strong><span>Khẩu hình & luyện nghe nói</span></div>
              </RouterLink>
              <RouterLink to="/app/downloads" class="shortcut-tile">
                <span class="tile-icon" style="background:var(--kpi-blue-bg);color:var(--kpi-blue-fg)"><Icon name="download" /></span>
                <div><strong>Gói ngoại tuyến</strong><span>Tải bài học khi mất mạng</span></div>
              </RouterLink>
            </div>
          </section>
        </div>

        <div class="bento-col">
          <section class="surface-card">
            <div class="section-label" style="margin:0">
              <h2>Tiến độ của bạn</h2>
              <RouterLink class="small muted" to="/app/progress">Chi tiết →</RouterLink>
            </div>

            <div class="donut-wrap">
              <div class="donut">
                <svg viewBox="0 0 118 118" aria-hidden="true">
                  <defs>
                    <linearGradient id="vlGrad" x1="0" y1="0" x2="1" y2="1">
                      <stop offset="0%" stop-color="#2b7fff" />
                      <stop offset="100%" stop-color="#7c5cff" />
                    </linearGradient>
                  </defs>
                  <circle class="track" cx="59" cy="59" r="46" />
                  <circle
                    class="fill"
                    cx="59"
                    cy="59"
                    r="46"
                    :stroke-dasharray="2 * Math.PI * 46"
                    :stroke-dashoffset="ringOffset"
                  />
                </svg>
                <div class="donut-center">
                  <strong>{{ stablePct }}%</strong>
                  <span>ổn định</span>
                </div>
              </div>
              <div style="flex:1;min-width:0">
                <p style="margin:0 0 6px;font-weight:700;font-size:15px">{{ data.stable_cards }} / {{ data.cards }} thẻ ổn định</p>
                <p class="small muted" style="margin:0">Thẻ ổn định có ≥ 3 lần ôn đạt và khoảng ôn từ 21 ngày.</p>
              </div>
            </div>

            <div class="stat-bars">
              <div class="stat-bar-row">
                <div class="stat-bar-top">
                  <span>Bài đã hoàn thành</span>
                  <strong>{{ data.completed_lessons }} / 39</strong>
                </div>
                <div class="stat-track"><span :style="{ width: lessonPct + '%' }" /></div>
              </div>
              <div class="stat-bar-row">
                <div class="stat-bar-top">
                  <span>Thẻ đang theo lịch ôn</span>
                  <strong>{{ data.cards }}</strong>
                </div>
                <div class="stat-track violet"><span :style="{ width: Math.min(100, data.cards ? 100 : 0) + '%' }" /></div>
              </div>
              <div class="stat-bar-row">
                <div class="stat-bar-top">
                  <span>Thẻ nhớ ổn định</span>
                  <strong>{{ data.stable_cards }}</strong>
                </div>
                <div class="stat-track mint"><span :style="{ width: stablePct + '%' }" /></div>
              </div>
            </div>
          </section>

          <section class="surface-card">
            <div class="section-label" style="margin:0 0 12px">
              <h2>Tiện ích cá nhân</h2>
            </div>
            <div style="display:grid;gap:10px">
              <RouterLink class="button" to="/app/settings" style="justify-content:flex-start"><Icon name="settings" /> Điều chỉnh mục tiêu & giao diện</RouterLink>
              <RouterLink class="button" to="/app/notifications" style="justify-content:flex-start"><Icon name="bell" /> Xem thông báo mới</RouterLink>
              <RouterLink class="button" to="/app/help" style="justify-content:flex-start"><Icon name="help" /> Hướng dẫn & báo lỗi nội dung</RouterLink>
            </div>
          </section>
        </div>
      </div>
    </template>
  </div>
</template>
