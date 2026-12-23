<script setup lang="ts">
import { ref } from 'vue';
import { api } from '../api';
import { useLoad } from '../composables';
import Icon from '../components/Icon.vue';
import Loading from '../components/Loading.vue';
import ErrorState from '../components/ErrorState.vue';

const data = ref<any>(null);
const { busy, error, run } = useLoad(async () => (data.value = await api('/progress')));

function skillLabel(skill: string) {
  if (skill === 'recall') return 'Chủ động nhớ';
  if (skill === 'listening') return 'Nghe hiểu';
  return 'Nhận diện';
}
function skillTone(skill: string) {
  if (skill === 'recall') return 'violet';
  if (skill === 'listening') return 'amber';
  return 'mint';
}
function skillPct(s: any) {
  if (!s.cards) return 0;
  return Math.min(100, Math.round(((s.stable ?? 0) / s.cards) * 100));
}
</script>

<template>
  <div>
    <p class="eyebrow">TIẾN ĐỘ CÓ CĂN CỨ</p>
    <h1>Mỗi lần thử đều có ý nghĩa.</h1>
    <p class="intro">
      Nhớ ổn định: ít nhất 3 lần ôn thành công và khoảng ôn từ 21 ngày. Không đồng nghĩa đạt chứng chỉ CEFR.
    </p>

    <Loading v-if="busy" />
    <ErrorState v-else-if="error" :message="error" @retry="run" />

    <template v-if="data">
      <section class="kpi-grid" aria-label="Tổng quan tiến độ">
        <div class="kpi-card blue">
          <div class="kpi-icon"><Icon name="path" /></div>
          <div>
            <div class="kpi-value">{{ data.summary.completed_lessons }}</div>
            <div class="kpi-label">Bài hoàn thành</div>
          </div>
        </div>
        <div class="kpi-card violet">
          <div class="kpi-icon"><Icon name="layers" /></div>
          <div>
            <div class="kpi-value">{{ data.summary.cards }}</div>
            <div class="kpi-label">Thẻ đang học</div>
          </div>
        </div>
        <div class="kpi-card mint">
          <div class="kpi-icon"><Icon name="check" /></div>
          <div>
            <div class="kpi-value">{{ data.summary.stable_cards }}</div>
            <div class="kpi-label">Thẻ nhớ ổn định</div>
          </div>
        </div>
        <div class="kpi-card amber">
          <div class="kpi-icon"><Icon name="clock" /></div>
          <div>
            <div class="kpi-value">{{ data.days.length }}</div>
            <div class="kpi-label">Ngày đã học</div>
          </div>
        </div>
      </section>

      <section v-if="data.archived_lessons?.length || data.archived_cards" class="notice">
        <h2 style="font-size:18px;margin-bottom:8px">Phiên bản trước</h2>
        <p style="margin-bottom:8px">Tiến độ và lịch ôn cũ vẫn được giữ. Bài phiên bản mới có nội dung riêng.</p>
        <p v-if="data.archived_cards">{{ data.archived_cards }} thẻ từ nguồn cũ.</p>
        <p v-for="l in data.archived_lessons" :key="l.title + l.version">{{ l.title }} · v{{ l.version }} · {{ l.completed_at }}</p>
      </section>

      <div class="bento-grid">
        <section class="surface-card">
          <div class="section-label" style="margin:0 0 16px">
            <h2>Theo từng kỹ năng</h2>
          </div>
          <div class="stat-bars">
            <div v-for="s in data.skills" :key="s.skill" class="stat-bar-row">
              <div class="stat-bar-top">
                <strong>{{ skillLabel(s.skill) }}</strong>
                <span>{{ s.stable ?? 0 }} / {{ s.cards }} ổn định ({{ skillPct(s) }}%)</span>
              </div>
              <div class="stat-track" :class="skillTone(s.skill)">
                <span :style="{ width: skillPct(s) + '%' }" />
              </div>
            </div>
          </div>
        </section>

        <section class="surface-card">
          <div class="section-label" style="margin:0 0 16px">
            <h2>Nhật ký học</h2>
          </div>
          <div v-if="!data.days.length" class="empty" style="padding:10px 0">
            <p>Chưa có hoạt động học. Mở ứng dụng hoặc tra từ không tự ghi nhận mastery.</p>
            <RouterLink class="button primary" to="/app/path">Chọn bài đầu →</RouterLink>
          </div>
          <div v-for="d in data.days" :key="d.study_day" class="list-row" style="box-shadow:none;background:var(--app-bg)">
            <div class="list-body">
              <h3>{{ d.study_day }}</h3>
              <p>{{ d.lessons }} bài · {{ d.reviews }} lượt ôn · {{ Math.floor(d.seconds / 60) }} phút · {{ d.timezone }}</p>
            </div>
          </div>
        </section>
      </div>

      <p class="small muted" style="margin-top:20px">Giờ sự kiện lưu UTC; ngày học dùng múi giờ đã chọn. Thuật toán ôn: SM-2 v1.</p>
    </template>
  </div>
</template>
