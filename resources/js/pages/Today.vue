<script setup lang="ts">
import { ref, computed } from 'vue';
import { api, state } from '../api';
import { useLoad } from '../composables';
import Icon from '../components/Icon.vue';
import Loading from '../components/Loading.vue';
import ErrorState from '../components/ErrorState.vue';
import { startTour } from '../tour';

const data = ref<any>(null);
const progress = ref<any>(null);
const lessons = ref<any[]>([]);
const chartMode = ref<'reviews' | 'minutes'>('reviews');
const hoverIdx = ref<number | null>(null);

const { busy, error, run } = useLoad(async () => {
  const [d, p, c] = await Promise.all([
    api('/dashboard'),
    api('/progress').catch(() => null),
    api('/curriculum').catch(() => []),
  ]);
  data.value = d;
  progress.value = p;
  lessons.value = Array.isArray(c) ? c : [];
  state.due = d.due;
});

const firstName = computed(() => state.user?.name?.split(' ').slice(-1)[0] ?? 'bạn');

const primary = computed(() => {
  const d = data.value;
  if (!d) return { label: '', title: '', text: '', url: '/app', button: '' };
  if (d.active_session) {
    return {
      label: 'ĐANG HỌC DỞ',
      title: d.active_session.title,
      text: 'Lưu tại bước gần nhất trên máy chủ.',
      url: '/app/lesson/' + d.active_session.lesson_id,
      button: 'Tiếp tục học',
    };
  }
  if (d.due) {
    return {
      label: 'CẦN ÔN NGAY',
      title: 'Ôn ' + d.due + ' thẻ đến hạn',
      text: 'Tối đa 20 thẻ mỗi phiên.',
      url: '/app/review',
      button: 'Ôn tập ngay',
    };
  }
  if (d.next_lesson && d.new_recommended > 0) {
    return {
      label: 'BÀI TIẾP THEO',
      title: d.next_lesson.title,
      text: d.next_lesson.objective,
      url: '/app/lesson/' + d.next_lesson.id,
      button: 'Học bài mới',
    };
  }
  if (d.goal_complete) {
    return {
      label: 'HOÀN THÀNH',
      title: 'Đã xong kế hoạch hôm nay',
      text: 'Bạn có thể luyện thêm hoặc tra từ mới.',
      url: '/app/progress',
      button: 'Xem phân tích',
    };
  }
  return {
    label: 'LUYỆN TẬP',
    title: 'Luyện tự chọn & mở rộng',
    text: 'Củng cố từ vựng theo chủ đề hoặc kỹ năng.',
    url: '/app/practice/elective',
    button: 'Luyện tự chọn',
  };
});

const minutesToday = computed(() => Math.floor((data.value?.activity?.seconds ?? 0) / 60));
const totalLessons = computed(() => lessons.value.length || 39);
const completedLessons = computed(() => Number(data.value?.completed_lessons ?? 0));
const lessonPct = computed(() => Math.min(100, Math.round((completedLessons.value / totalLessons.value) * 100)));

// Build real 7-day time series from /progress days[]
const series7 = computed(() => {
  const daysMap = new Map<string, any>();
  for (const row of progress.value?.days ?? []) {
    daysMap.set(String(row.study_day), row);
  }
  const out: { key: string; label: string; reviews: number; minutes: number; lessons: number }[] = [];
  const base = data.value?.day ? new Date(data.value.day + 'T00:00:00Z') : new Date();
  for (let i = 6; i >= 0; i--) {
    const dt = new Date(base.getTime() - i * 86400000);
    const key = dt.toISOString().slice(0, 10);
    const label = `${String(dt.getUTCDate()).padStart(2, '0')}/${String(dt.getUTCMonth() + 1).padStart(2, '0')}`;
    const r = daysMap.get(key);
    out.push({
      key,
      label,
      reviews: Number(r?.reviews ?? 0),
      minutes: Math.floor(Number(r?.seconds ?? 0) / 60),
      lessons: Number(r?.lessons ?? 0),
    });
  }
  return out;
});

const chartValues = computed(() => series7.value.map(d => (chartMode.value === 'reviews' ? d.reviews : d.minutes)));
const chartTotal = computed(() => chartValues.value.reduce((a, b) => a + b, 0));
const chartMax = computed(() => Math.max(4, ...chartValues.value));

const chartGeom = computed(() => {
  const w = 520;
  const h = 160;
  const padL = 32;
  const padR = 14;
  const padT = 14;
  const padB = 26;
  const iw = w - padL - padR;
  const ih = h - padT - padB;
  const vals = chartValues.value;
  const max = chartMax.value;

  const pts = vals.map((v, i) => ({
    x: padL + (i / Math.max(1, vals.length - 1)) * iw,
    y: padT + ih - (v / max) * ih,
    v,
    label: series7.value[i]?.label ?? '',
  }));

  // Smooth cubic bezier line
  let line = '';
  if (pts.length) {
    line = `M ${pts[0].x.toFixed(1)} ${pts[0].y.toFixed(1)}`;
    for (let i = 1; i < pts.length; i++) {
      const prev = pts[i - 1];
      const cur = pts[i];
      const cx = ((prev.x + cur.x) / 2).toFixed(1);
      line += ` C ${cx} ${prev.y.toFixed(1)}, ${cx} ${cur.y.toFixed(1)}, ${cur.x.toFixed(1)} ${cur.y.toFixed(1)}`;
    }
  }
  const area = pts.length
    ? `${line} L ${pts[pts.length - 1].x.toFixed(1)} ${(padT + ih).toFixed(1)} L ${pts[0].x.toFixed(1)} ${(padT + ih).toFixed(1)} Z`
    : '';

  const ticks = [0, Math.round(max / 2), max].map(v => ({
    v,
    y: padT + ih - (v / max) * ih,
  }));

  return { w, h, padL, padT, ih, pts, line, area, ticks };
});

// Multi-segment donut from real card/lesson data
const donutData = computed(() => {
  const cards = Number(data.value?.cards ?? 0);
  const stable = Number(data.value?.stable_cards ?? 0);
  const due = Number(data.value?.due ?? 0);
  const learning = Math.max(0, cards - stable - due);

  const total = Math.max(1, stable + learning + due);
  const hasCards = cards > 0 || due > 0;
  const r = 46;
  const circ = 2 * Math.PI * r;

  const segments = hasCards
    ? [
        { key: 'stable', label: 'Nhớ ổn định', value: stable, color: '#10b981' },
        { key: 'learning', label: 'Đang ôn ổn', value: learning, color: '#3b82f6' },
        { key: 'due', label: 'Đến hạn ôn', value: due, color: '#f59e0b' },
      ]
    : [
        { key: 'done', label: 'Bài đã xong', value: completedLessons.value, color: '#3b82f6' },
        { key: 'left', label: 'Bài còn lại', value: Math.max(0, totalLessons.value - completedLessons.value), color: 'var(--donut-track)' },
      ];

  const denom = hasCards ? total : Math.max(1, totalLessons.value);
  let offset = 0;
  const arcs = segments.map(s => {
    const len = (s.value / denom) * circ;
    const arc = { ...s, dasharray: `${len.toFixed(2)} ${circ.toFixed(2)}`, dashoffset: (-offset).toFixed(2) };
    offset += len;
    return arc;
  });

  const centerPct = hasCards ? Math.round((stable / total) * 100) : lessonPct.value;
  const centerLabel = hasCards ? 'ổn định' : 'lộ trình';
  return { r, circ, arcs, centerPct, centerLabel, legend: segments.filter(s => s.key !== 'left') };
});

const upcomingLessons = computed(() => {
  const open = lessons.value.filter(l => !l.completed_at && !l.locked);
  return open.slice(0, 4);
});

const recentDays = computed(() => (progress.value?.days ?? []).slice(0, 5));

const quickTools = [
  { to: '/app/review', title: 'Ôn tập nhanh', sub: 'Lịch SM-2', icon: 'review', tone: 'blue' },
  { to: '/app/practice/listening', title: 'Luyện nghe', sub: 'Nghe & phản xạ', icon: 'headphones', tone: 'amber' },
  { to: '/app/practice/speaking', title: 'Luyện nói', sub: 'Ghi âm & khẩu hình', icon: 'mic', tone: 'rose' },
  { to: '/app/practice/mistakes', title: 'Luyện lỗi sai', sub: 'Củng cố điểm yếu', icon: 'bolt', tone: 'amber' },
  { to: '/app/notebook', title: 'Sổ từ đã lưu', sub: 'Ôn theo nghĩa chọn', icon: 'bookmark', tone: 'violet' },
  { to: '/app/ai-tutor', title: 'Gia sư AI', sub: 'Giải thích ngữ cảnh', icon: 'sparkle', tone: 'mint' },
];
</script>

<template>
  <div class="dashboard-v2">
    <!-- Compact Top Heading Row -->
    <div class="d2-head">
      <div>
        <h1>Tổng quan học tập</h1>
        <p class="muted" style="margin:0;font-size:13px">
          Chào {{ firstName }} · {{ data?.day ?? 'Hôm nay' }} ·
          {{ data?.backlog ? 'Đang chia nhỏ phần ôn để bạn học nhẹ nhàng.' : 'Theo dõi tiến độ thực tế và bắt đầu nhanh.' }}
        </p>
      </div>
      <div class="d2-head-actions">
        <button v-if="state.user?.tour_version < 1" type="button" class="compact" @click="startTour">
          Hướng dẫn
        </button>
        <RouterLink to="/app/dictionary" class="button compact">
          <Icon name="search" /> Tra từ
        </RouterLink>
        <RouterLink v-if="data" :to="primary.url" class="button primary compact">
          {{ primary.button }} →
        </RouterLink>
      </div>
    </div>

    <Loading v-if="busy" />
    <ErrorState v-else-if="error" :message="error" @retry="run" />

    <template v-else-if="data">
      <!-- 4 Crisp White KPI Cards (Revenlo / Acadexa style) -->
      <section class="d2-kpis" aria-label="Chỉ số hôm nay">
        <div class="d2-kpi">
          <div class="d2-kpi-body">
            <span class="d2-kpi-ico blue"><Icon name="clock" /></span>
            <div>
              <div class="d2-kpi-val">{{ minutesToday }}<small> phút</small></div>
              <div class="d2-kpi-lbl">Thời gian hôm nay</div>
            </div>
          </div>
          <RouterLink to="/app/progress" class="d2-kpi-foot">Xem chi tiết <span>→</span></RouterLink>
        </div>

        <div class="d2-kpi">
          <div class="d2-kpi-body">
            <span class="d2-kpi-ico mint"><Icon name="check" /></span>
            <div>
              <div class="d2-kpi-val">{{ completedLessons }}<small> / {{ totalLessons }}</small></div>
              <div class="d2-kpi-lbl">Bài đã hoàn thành</div>
            </div>
          </div>
          <RouterLink to="/app/path" class="d2-kpi-foot">Mở lộ trình <span>→</span></RouterLink>
        </div>

        <div class="d2-kpi" id="due-count">
          <div class="d2-kpi-body">
            <span class="d2-kpi-ico amber"><Icon name="review" /></span>
            <div>
              <div class="d2-kpi-val">{{ data.due }}</div>
              <div class="d2-kpi-lbl">Thẻ đến hạn ôn</div>
            </div>
          </div>
          <RouterLink to="/app/review" class="d2-kpi-foot">Ôn ngay <span>→</span></RouterLink>
        </div>

        <div class="d2-kpi">
          <div class="d2-kpi-body">
            <span class="d2-kpi-ico violet"><Icon name="sparkle" /></span>
            <div>
              <div class="d2-kpi-val">{{ data.new_senses_today }}</div>
              <div class="d2-kpi-lbl">Nghĩa mới hôm nay</div>
            </div>
          </div>
          <RouterLink to="/app/notebook" class="d2-kpi-foot">Xem sổ từ <span>→</span></RouterLink>
        </div>
      </section>

      <!-- Analytics Row: Area Line Chart + Multi-Segment Donut -->
      <section class="d2-analytics">
        <div class="d2-card">
          <div class="d2-card-head">
            <div>
              <h2>Xu hướng 7 ngày gần nhất</h2>
              <p class="d2-card-sub">
                Tổng 7 ngày: <strong>{{ chartTotal }}</strong> {{ chartMode === 'reviews' ? 'lượt ôn' : 'phút học' }}
              </p>
            </div>
            <div class="d2-seg" role="group" aria-label="Chế độ biểu đồ">
              <button type="button" :class="{ active: chartMode === 'reviews' }" @click="chartMode = 'reviews'">Lượt ôn</button>
              <button type="button" :class="{ active: chartMode === 'minutes' }" @click="chartMode = 'minutes'">Phút học</button>
            </div>
          </div>

          <div class="d2-chart-box">
            <svg :viewBox="`0 0 ${chartGeom.w} ${chartGeom.h}`" class="d2-chart" role="img" aria-label="Biểu đồ hoạt động học tập 7 ngày">
              <defs>
                <linearGradient id="areaGrad" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0%" stop-color="#2b7fff" stop-opacity="0.28" />
                  <stop offset="100%" stop-color="#2b7fff" stop-opacity="0.01" />
                </linearGradient>
              </defs>

              <!-- Grid lines -->
              <g v-for="t in chartGeom.ticks" :key="t.v">
                <line :x1="chartGeom.padL" :x2="chartGeom.w - 14" :y1="t.y" :y2="t.y" class="d2-grid-line" />
                <text :x="chartGeom.padL - 8" :y="t.y + 4" text-anchor="end" class="d2-axis-txt">{{ t.v }}</text>
              </g>

              <!-- Area & Curve -->
              <path :d="chartGeom.area" fill="url(#areaGrad)" />
              <path :d="chartGeom.line" fill="none" stroke="#2b7fff" stroke-width="2.5" stroke-linecap="round" />

              <!-- Data Points & Hover -->
              <g
                v-for="(pt, idx) in chartGeom.pts"
                :key="idx"
                style="cursor:pointer"
                @mouseenter="hoverIdx = idx"
                @mouseleave="hoverIdx = null"
              >
                <circle :cx="pt.x" :cy="pt.y" :r="hoverIdx === idx ? 5.5 : 3.5" fill="var(--card-bg)" stroke="#2b7fff" stroke-width="2.2" />
                <text :x="pt.x" :y="chartGeom.h - 6" text-anchor="middle" class="d2-axis-txt">{{ pt.label }}</text>
                <rect :x="pt.x - 24" :y="0" width="48" :height="chartGeom.h" fill="transparent" />
              </g>
            </svg>

            <div
              v-if="hoverIdx !== null && chartGeom.pts[hoverIdx]"
              class="d2-tooltip"
              :style="{ left: `${(chartGeom.pts[hoverIdx].x / chartGeom.w) * 100}%` }"
            >
              <strong>{{ series7[hoverIdx].label }}</strong>
              <span>{{ series7[hoverIdx].reviews }} lượt ôn · {{ series7[hoverIdx].minutes }} phút</span>
            </div>
          </div>
        </div>

        <div class="d2-card">
          <div class="d2-card-head">
            <div>
              <h2>Phân bổ tiến độ</h2>
              <p class="d2-card-sub">{{ data.cards }} thẻ · {{ completedLessons }}/{{ totalLessons }} bài</p>
            </div>
            <RouterLink to="/app/progress" class="d2-link">Chi tiết →</RouterLink>
          </div>

          <div class="d2-donut-row">
            <div class="d2-donut">
              <svg viewBox="0 0 118 118" aria-hidden="true">
                <circle :cx="59" :cy="59" :r="donutData.r" fill="none" stroke="var(--donut-track)" stroke-width="12" />
                <circle
                  v-for="arc in donutData.arcs"
                  :key="arc.key"
                  :cx="59"
                  :cy="59"
                  :r="donutData.r"
                  fill="none"
                  :stroke="arc.color"
                  stroke-width="12"
                  stroke-linecap="round"
                  :stroke-dasharray="arc.dasharray"
                  :stroke-dashoffset="arc.dashoffset"
                />
              </svg>
              <div class="d2-donut-mid">
                <strong>{{ donutData.centerPct }}%</strong>
                <span>{{ donutData.centerLabel }}</span>
              </div>
            </div>

            <div class="d2-legend">
              <div v-for="item in donutData.legend" :key="item.key" class="d2-legend-row">
                <span class="d2-dot" :style="{ background: item.color }" />
                <span class="d2-legend-lbl">{{ item.label }}</span>
                <strong>{{ item.value }}</strong>
              </div>
              <div class="d2-legend-row" style="padding-top:6px;border-top:1px solid var(--card-border)">
                <span class="d2-dot" style="background:#6366f1" />
                <span class="d2-legend-lbl">Chủ đề & mở rộng</span>
                <RouterLink to="/app/specialist" class="d2-link">Xem</RouterLink>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Bottom 3-Column Clean Workspace -->
      <section class="d2-lower">
        <!-- Col 1: Next lesson & quick curriculum queue -->
        <div class="d2-card" id="today-cta">
          <div class="d2-card-head">
            <div>
              <h2>Bước tiếp theo</h2>
              <p class="d2-card-sub">{{ primary.label }}</p>
            </div>
            <RouterLink :to="primary.url" class="button primary compact">{{ primary.button }} →</RouterLink>
          </div>

          <div class="d2-focus-row">
            <strong>{{ primary.title }}</strong>
            <p class="muted" style="margin:3px 0 0;font-size:12.5px">{{ primary.text }}</p>
          </div>

          <div v-if="upcomingLessons.length" class="d2-list">
            <RouterLink v-for="l in upcomingLessons" :key="l.id" :to="`/app/lesson/${l.id}`" class="d2-list-item">
              <span class="d2-list-badge">{{ l.level === 'Foundation' ? 'F' : l.level }}</span>
              <div class="d2-list-text">
                <strong>{{ l.title }}</strong>
                <span>Unit {{ l.unit_number }} · {{ l.is_checkpoint ? 'Checkpoint' : 'Bài học' }}</span>
              </div>
              <span class="muted">→</span>
            </RouterLink>
          </div>
          <RouterLink to="/app/path" class="d2-card-foot">Xem toàn bộ {{ totalLessons }} bài học →</RouterLink>
        </div>

        <!-- Col 2: Compact Quick Practice List -->
        <div class="d2-card">
          <div class="d2-card-head">
            <div>
              <h2>Luyện nhanh</h2>
              <p class="d2-card-sub">Chọn kỹ năng bạn cần</p>
            </div>
            <RouterLink to="/app/practice/sounds" class="d2-link">Cặp âm</RouterLink>
          </div>

          <div class="d2-list">
            <RouterLink v-for="t in quickTools" :key="t.to" :to="t.to" class="d2-list-item">
              <span class="d2-tool-ico" :class="t.tone"><Icon :name="t.icon" /></span>
              <div class="d2-list-text">
                <strong>{{ t.title }}</strong>
                <span>{{ t.sub }}</span>
              </div>
              <span class="muted">↗</span>
            </RouterLink>
          </div>
        </div>

        <!-- Col 3: Recent Real Activity -->
        <div class="d2-card">
          <div class="d2-card-head">
            <div>
              <h2>Hoạt động gần đây</h2>
              <p class="d2-card-sub">Nhật ký học thực tế</p>
            </div>
            <RouterLink to="/app/progress" class="d2-link">Tất cả</RouterLink>
          </div>

          <div v-if="!recentDays.length" class="d2-empty">
            <p>Chưa có phiên học được ghi nhận.</p>
            <RouterLink :to="primary.url" class="button compact">Bắt đầu ngay</RouterLink>
          </div>
          <div v-else class="d2-list">
            <div v-for="d in recentDays" :key="d.study_day" class="d2-list-item">
              <span class="d2-tool-ico blue"><Icon name="clock" /></span>
              <div class="d2-list-text">
                <strong>{{ d.study_day }}</strong>
                <span>{{ d.lessons }} bài · {{ d.reviews }} lượt ôn</span>
              </div>
              <span class="d2-pill">{{ Math.floor(d.seconds / 60) }}p</span>
            </div>
          </div>
          <RouterLink to="/app/downloads" class="d2-card-foot">Quản lý gói ngoại tuyến →</RouterLink>
        </div>
      </section>
    </template>
  </div>
</template>
