<script setup lang="ts">
import type {
  GrassrootsBedMonitor,
  GrassrootsVitalTrendPoint,
  Severity,
} from '@/shared/api/grassroots-monitor-api'
import { ArrowLeft } from '@element-plus/icons-vue'
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import GrassrootsEcgWave from '@/features/county-critical-care/grassroots-monitor/components/GrassrootsEcgWave.vue'
import GrassrootsRecordList from '@/features/county-critical-care/grassroots-monitor/components/GrassrootsRecordList.vue'
import GrassrootsVitalTrend from '@/features/county-critical-care/grassroots-monitor/components/GrassrootsVitalTrend.vue'
import {
  fetchGrassrootsBedMonitor,
  fetchGrassrootsVitalSeries,
} from '@/shared/api/grassroots-monitor-api'
import { formatDate } from '@/utils/format-date'

const route = useRoute()
const router = useRouter()

const detail = ref<GrassrootsBedMonitor | null>(null)
const loading = ref(false)
const trendPoints = ref<GrassrootsVitalTrendPoint[]>([])
const trendLoading = ref(false)

/** 视频源 ID（路由参数），对应基层远程监护页的卡片。 */
const feedId = computed(() => String(route.params.feedId ?? ''))

watch(
  feedId,
  (id) => {
    if (id) {
      void load(id)
    }
  },
  { immediate: true },
)

async function load(id: string) {
  loading.value = true
  trendLoading.value = true
  try {
    const [monitor, series] = await Promise.all([
      fetchGrassrootsBedMonitor(id),
      fetchGrassrootsVitalSeries(id),
    ])
    detail.value = monitor
    trendPoints.value = series
  } finally {
    loading.value = false
    trendLoading.value = false
  }
}

function genderText(gender: GrassrootsBedMonitor['gender']) {
  return gender === 'female' ? '女' : '男'
}

function severityLabel(severity: Severity) {
  if (severity === 'CRITICAL') {
    return '危重'
  }
  if (severity === 'ATTENTION') {
    return '关注'
  }
  return '平稳'
}

function severityTagType(severity: Severity): 'danger' | 'warning' | 'success' {
  if (severity === 'CRITICAL') {
    return 'danger'
  }
  if (severity === 'ATTENTION') {
    return 'warning'
  }
  return 'success'
}

function admittedText(detail: GrassrootsBedMonitor) {
  return formatDate(detail.admittedAt, 'YYYY-MM-DD HH:mm')
}

/** 摄像头 playUrl 为短时效现签地址，展示有效期。 */
const cameraExpireText = computed(() =>
  detail.value ? formatDate(detail.value.camera.expireAt, 'YYYY-MM-DD HH:mm') : '',
)

/** 返回来源页（基层远程监护或床位全景），直接打开页面时回基层远程监护。 */
function goBack() {
  const back = router.options.history.state.back
  if (typeof back === 'string' && back) {
    router.back()
    return
  }
  void router.push({ name: 'critical-grassroots' })
}
</script>

<template>
  <section v-loading="loading" class="feature-page bm-page">
    <header class="bm-page__top">
      <el-button text :icon="ArrowLeft" @click="goBack">返回</el-button>
      <h1 class="page-title bm-page__title">床位监护</h1>
    </header>

    <template v-if="detail">
      <!-- 患者信息条 -->
      <header class="bm-page__patient">
        <span class="bm-page__name">{{ detail.patientName }}</span>
        <span class="bm-page__meta">{{ genderText(detail.gender) }} / {{ detail.age }} 岁</span>
        <el-tag :type="severityTagType(detail.severity)" size="small">
          {{ severityLabel(detail.severity) }}
        </el-tag>
        <span class="bm-page__meta">
          {{ detail.institutionName }} · {{ detail.departmentName }} · 床位 {{ detail.bedNo }}
        </span>
        <span class="bm-page__meta">入院 {{ admittedText(detail) }}</span>
        <span class="bm-page__diagnosis">诊断：{{ detail.diagnosis }}</span>
      </header>

      <!-- 床位视频 + 波形 + 体征 -->
      <div class="bm-page__body">
        <!-- 床旁摄像头视频：playUrl 为短时效现签地址，无地址时保留占位 -->
        <div class="bm-page__video">
          <span class="bm-page__video-label">{{ detail.camera.cameraName }}</span>
          <video
            v-if="detail.camera.playUrl"
            class="bm-page__video-player"
            :src="detail.camera.playUrl"
            controls
            muted
            playsinline
          />
          <template v-else>
            <div class="bm-page__video-play">
              <svg viewBox="0 0 48 48" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                <path
                  d="M16 12.5v23c0 .8.9 1.3 1.6.8l18.5-11.5c.6-.4.6-1.3 0-1.7L17.6 11.7c-.7-.4-1.6 0-1.6.8z"
                />
              </svg>
            </div>
            <span class="bm-page__video-hint">暂无可用视频地址</span>
          </template>
          <span v-if="detail.camera.online" class="bm-page__video-live">LIVE</span>
          <span v-else class="bm-page__video-offline">离线</span>
          <span v-if="detail.camera.playUrl" class="bm-page__video-expire">
            链接有效期至 {{ cameraExpireText }}
          </span>
        </div>

        <div class="bm-page__waves">
          <div class="bm-page__wave-card">
            <header class="bm-page__wave-head">
              <span class="bm-page__wave-label">ECG 心电</span>
              <b class="bm-page__wave-value">{{ detail.vitals.hr }} 次/分</b>
            </header>
            <GrassrootsEcgWave kind="ecg" color="#22c55e" class="bm-page__wave" />
          </div>
          <div class="bm-page__wave-card">
            <header class="bm-page__wave-head">
              <span class="bm-page__wave-label">RESP 呼吸</span>
              <b class="bm-page__wave-value">{{ detail.vitals.rr }} 次/分</b>
            </header>
            <GrassrootsEcgWave kind="resp" color="#22d3ee" class="bm-page__wave" />
          </div>
        </div>

        <div class="bm-page__vitals">
          <div class="bm-page__vital">
            <span class="bm-page__vital-num">{{ detail.vitals.hr }}</span>
            <span class="bm-page__vital-label">心率 (次/分)</span>
          </div>
          <div class="bm-page__vital">
            <span class="bm-page__vital-num">{{ detail.vitals.spo2 }}</span>
            <span class="bm-page__vital-label">血氧 (%)</span>
          </div>
          <div class="bm-page__vital">
            <span class="bm-page__vital-num">{{ detail.vitals.rr }}</span>
            <span class="bm-page__vital-label">呼吸 (次/分)</span>
          </div>
          <div class="bm-page__vital">
            <span class="bm-page__vital-num">{{ detail.vitals.temp }}</span>
            <span class="bm-page__vital-label">体温 (℃)</span>
          </div>
          <div class="bm-page__vital">
            <span class="bm-page__vital-num">{{ detail.vitals.nibp }}</span>
            <span class="bm-page__vital-label">血压 (mmHg)</span>
          </div>
        </div>
      </div>

      <!-- 体征时序 -->
      <section class="bm-page__trend">
        <h3 class="bm-page__record-title">体征时序</h3>
        <GrassrootsVitalTrend :points="trendPoints" :loading="trendLoading" />
      </section>

      <!-- 四类记录 -->
      <div class="bm-page__records">
        <section class="bm-page__record">
          <h3 class="bm-page__record-title">护理记录</h3>
          <GrassrootsRecordList :items="detail.nursingRecords" class="bm-page__record-list" />
        </section>
        <section class="bm-page__record">
          <h3 class="bm-page__record-title">体位异动</h3>
          <GrassrootsRecordList :items="detail.positionEvents" class="bm-page__record-list" />
        </section>
        <section class="bm-page__record">
          <h3 class="bm-page__record-title">用药记录</h3>
          <GrassrootsRecordList :items="detail.medicationRecords" class="bm-page__record-list" />
        </section>
        <section class="bm-page__record">
          <h3 class="bm-page__record-title">输血记录</h3>
          <GrassrootsRecordList :items="detail.transfusionRecords" class="bm-page__record-list" />
        </section>
      </div>
    </template>
  </section>
</template>

<style scoped lang="scss">
.bm-page {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-lg);
}

.bm-page__top {
  display: flex;
  align-items: baseline;
  gap: var(--spacing-md);
}

.bm-page__title {
  margin: 0;
}

.bm-page__patient {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: var(--spacing-sm) var(--spacing-lg);
  padding: var(--spacing-md) var(--spacing-lg);
  background: var(--el-color-primary-light-9);
  border-radius: var(--border-radius-base);
}

.bm-page__name {
  font-size: var(--font-size-lg);
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.bm-page__meta {
  font-size: var(--font-size-sm);
  color: var(--el-text-color-secondary);
}

.bm-page__diagnosis {
  flex-basis: 100%;
  font-size: var(--font-size-sm);
  color: var(--el-text-color-regular);
}

.bm-page__body {
  display: grid;
  grid-template-columns: 300px 1fr 240px;
  gap: var(--spacing-lg);
}

.bm-page__video {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: var(--spacing-sm);
  min-height: 300px;
  background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 100%);
  border-radius: var(--border-radius-base);
  overflow: hidden;
}

.bm-page__video-label {
  position: absolute;
  top: 10px;
  left: 10px;
  padding: 3px 10px;
  font-size: 11px;
  font-weight: 500;
  color: #fff;
  background: rgb(0 0 0 / 45%);
  border-radius: 10px;
  backdrop-filter: blur(2px);
  max-width: calc(100% - 20px);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.bm-page__video-play {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 56px;
  height: 56px;
  border-radius: 50%;
  background: rgb(255 255 255 / 20%);
  color: #fff;
  backdrop-filter: blur(4px);

  svg {
    width: 28px;
    height: 28px;
  }
}

.bm-page__video-player {
  width: 100%;
  height: 100%;
  min-height: 300px;
  object-fit: cover;
  border-radius: var(--border-radius-base);
  background: #000;
}

.bm-page__video-hint {
  font-size: var(--font-size-xs);
  color: rgb(255 255 255 / 65%);
}

.bm-page__video-expire {
  position: absolute;
  bottom: 10px;
  left: 10px;
  padding: 2px 8px;
  font-size: 10px;
  color: rgb(255 255 255 / 75%);
  background: rgb(0 0 0 / 45%);
  border-radius: 8px;
}

.bm-page__video-live {
  position: absolute;
  bottom: 10px;
  right: 10px;
  padding: 2px 8px;
  font-size: 10px;
  font-weight: 600;
  color: #fff;
  background: var(--el-color-danger);
  border-radius: 8px;
  letter-spacing: 0.5px;
  animation: bm-page-live-blink 1.6s ease-in-out infinite;
}

.bm-page__video-offline {
  position: absolute;
  bottom: 10px;
  right: 10px;
  padding: 2px 8px;
  font-size: 10px;
  font-weight: 600;
  color: #fff;
  background: var(--el-text-color-secondary);
  border-radius: 8px;
  letter-spacing: 0.5px;
}

@keyframes bm-page-live-blink {
  0%,
  100% {
    opacity: 1;
  }
  50% {
    opacity: 0.5;
  }
}

.bm-page__waves {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
}

.bm-page__wave-card {
  overflow: hidden;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: var(--border-radius-base);
}

.bm-page__wave-head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  padding: var(--spacing-xs) var(--spacing-md);
  background: var(--el-fill-color-lighter);
}

.bm-page__wave-label {
  font-size: var(--font-size-xs);
  color: var(--el-text-color-secondary);
}

.bm-page__wave-value {
  font-size: var(--font-size-sm);
  color: var(--el-text-color-primary);
  font-variant-numeric: tabular-nums;
}

.bm-page__wave {
  height: 120px;
}

.bm-page__vitals {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-sm);
}

.bm-page__vital {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  padding: var(--spacing-md) var(--spacing-lg);
  background: var(--el-color-primary-light-9);
  border-radius: var(--border-radius-base);
}

.bm-page__vital-num {
  font-size: 24px;
  font-weight: 600;
  color: var(--el-color-primary);
  font-variant-numeric: tabular-nums;
}

.bm-page__vital-label {
  font-size: var(--font-size-xs);
  color: var(--el-text-color-secondary);
}

.bm-page__records {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: var(--spacing-md);
}

.bm-page__trend {
  padding: var(--spacing-md) var(--spacing-lg);
  background: var(--el-fill-color-blank);
  border: 1px solid var(--el-border-color-lighter);
  border-radius: var(--border-radius-base);
}

.bm-page__record {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-sm);
  min-width: 0;
}

.bm-page__record-title {
  margin: 0;
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.bm-page__record-list {
  max-height: 240px;
}

@media (width <= 1200px) {
  .bm-page__body {
    grid-template-columns: 240px 1fr 200px;
  }

  .bm-page__records {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (width <= 900px) {
  .bm-page__body {
    grid-template-columns: 1fr;
  }

  .bm-page__video {
    min-height: 200px;
  }

  .bm-page__records {
    grid-template-columns: 1fr;
  }
}
</style>
