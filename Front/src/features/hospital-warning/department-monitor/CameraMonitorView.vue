<script setup lang="ts">
import type {
  CameraMonitorData,
  DepartmentDetail,
} from '@/features/hospital-warning/department-monitor/types/department-monitor'
import { ArrowLeft, Bell, DataAnalysis, Monitor, VideoCamera } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  fetchDepartmentCameras,
  fetchDepartmentDetail,
} from '@/shared/api/department-monitor-api'
import CameraFeedList from './components/CameraFeedList.vue'
import CameraLinkPanels from './components/CameraLinkPanels.vue'
import CameraStage from './components/CameraStage.vue'

const route = useRoute()
const router = useRouter()

const data = ref<CameraMonitorData | null>(null)
const detail = ref<DepartmentDetail | null>(null)
const loading = ref(false)
const detailLoading = ref(false)

/** 路由参数中的机位 ID，一个页面只展示这一路画面 */
const cameraId = computed(() => Number(route.params.cameraId ?? 0))
const camera = computed(
  () => data.value?.cameras.find((item) => item.id === cameraId.value) ?? null,
)

async function loadDetail() {
  const key = camera.value?.departmentKey
  if (!key) {
    detail.value = null
    return
  }
  detailLoading.value = true
  try {
    detail.value = await fetchDepartmentDetail(key)
  } finally {
    detailLoading.value = false
  }
}

async function load() {
  loading.value = true
  try {
    // 后端按科室粒度提供摄像头清单：真实模式下路由参数解读为科室 ID；
    // mock 模式沿用全量机位演示数据（忽略该参数），行为不变。
    data.value = await fetchDepartmentCameras(String(cameraId.value))
    await loadDetail()
  } finally {
    loading.value = false
  }
}

watch(cameraId, () => {
  if (data.value) {
    void loadDetail()
  }
})

onMounted(() => {
  void load()
})

function selectCamera(id: number) {
  if (id === cameraId.value) {
    return
  }
  void router.replace({
    name: 'warning-camera-monitor',
    params: { cameraId: String(id) },
  })
}

function goBack() {
  void router.push({ path: '/warning/departments' })
}

function goDepartment() {
  const key = camera.value?.departmentKey
  if (!key) {
    return
  }
  void router.push({ path: '/warning/departments', hash: `#dept-${key}` })
}

function goMessages() {
  void router.push({ path: '/warning/messages', query: { category: 'warning' } })
}

function goPatient(patientId: number) {
  void router.push(`/patients/${patientId}`)
}

function goDevices() {
  void router.push({ path: '/devices' })
}

function goQuality() {
  void router.push({ path: '/medical-quality' })
}

function goBeds() {
  void router.push({ path: '/beds' })
}

function play() {
  ElMessage.info('演示环境暂未接入实时视频流')
}
</script>

<template>
  <section v-loading="loading" class="feature-page cam-page">
    <header class="cam-head">
      <div class="cam-head__left">
        <el-button text :icon="ArrowLeft" @click="goBack">返回科室监控</el-button>
        <div class="cam-head__title-box">
          <h1 class="cam-head__title">视频监控</h1>
          <p class="cam-head__sub">
            院内公共区域机位 · 一个页面聚焦一路画面 · 更新
            {{ data?.updatedAt ?? '—' }}
          </p>
        </div>
      </div>
      <div v-if="camera" class="cam-head__right">
        <span class="cam-head__dot" :class="camera.online ? 'is-online' : 'is-offline'" />
        <span>{{ camera.online ? '实时接入' : '机位离线' }} · {{ camera.code }}</span>
      </div>
    </header>

    <template v-if="camera">
      <header class="cam-info">
        <span class="cam-info__name">{{ camera.name }}</span>
        <el-tag :type="camera.online ? 'success' : 'info'" size="small" effect="light">
          {{ camera.online ? '在线' : '离线' }}
        </el-tag>
        <span class="cam-info__meta">{{ camera.campus }} · {{ camera.department }}</span>
        <span class="cam-info__meta">{{ camera.area }} · {{ camera.scene }}</span>
        <span class="cam-info__meta">
          {{ camera.resolution }} / {{ camera.fps }} fps / {{ camera.bitrate }}
        </span>
        <span class="cam-info__tags">
          <span v-for="tag in camera.tags" :key="tag" class="cam-info__tag">{{ tag }}</span>
        </span>
      </header>

      <div class="cam-layout">
        <CameraFeedList
          :cameras="data?.cameras ?? []"
          :active-id="camera.id"
          @select="selectCamera"
        />

        <CameraStage :camera="camera" @play="play" />

        <aside class="cam-side">
          <section class="side-card">
            <header class="side-card__head">
              <h2 class="side-card__title">机位信息</h2>
              <span class="side-card__code">{{ camera.code }}</span>
            </header>
            <dl class="info-list">
              <div class="info-list__row">
                <dt>所属区域</dt>
                <dd>{{ camera.area }}</dd>
              </div>
              <div class="info-list__row">
                <dt>演示场景</dt>
                <dd>{{ camera.scene }}</dd>
              </div>
              <div class="info-list__row">
                <dt>院区</dt>
                <dd>{{ camera.campus }}</dd>
              </div>
              <div class="info-list__row">
                <dt>关联科室</dt>
                <dd>
                  <button type="button" class="info-list__link" @click="goDepartment">
                    {{ camera.department }} →
                  </button>
                </dd>
              </div>
              <div class="info-list__row">
                <dt>分辨率</dt>
                <dd>{{ camera.resolution }}</dd>
              </div>
              <div class="info-list__row">
                <dt>帧率 / 码流</dt>
                <dd>{{ camera.fps }} fps / {{ camera.bitrate }}</dd>
              </div>
              <div class="info-list__row">
                <dt>接入时长</dt>
                <dd>自 {{ camera.accessSince }} 起</dd>
              </div>
            </dl>
          </section>

          <section class="side-card">
            <header class="side-card__head">
              <h2 class="side-card__title">今日识别</h2>
            </header>
            <div class="stat-grid">
              <div class="stat">
                <strong class="stat__num">{{ camera.todayClips }}</strong>
                <span class="stat__label">录制片段</span>
              </div>
              <div class="stat">
                <strong class="stat__num">{{ camera.todayEvents }}</strong>
                <span class="stat__label">识别事件</span>
              </div>
              <div class="stat">
                <strong class="stat__num is-danger">{{ camera.abnormalEvents }}</strong>
                <span class="stat__label">异常事件</span>
              </div>
            </div>
          </section>

          <section class="side-card">
            <header class="side-card__head">
              <h2 class="side-card__title">快捷入口</h2>
            </header>
            <div class="quick">
              <button type="button" class="quick__item" @click="goMessages">
                <el-icon :size="15"><Bell /></el-icon>
                预警消息
              </button>
              <button type="button" class="quick__item" @click="goDevices">
                <el-icon :size="15"><Monitor /></el-icon>
                床旁设备
              </button>
              <button type="button" class="quick__item" @click="goQuality">
                <el-icon :size="15"><DataAnalysis /></el-icon>
                质控整改
              </button>
            </div>
          </section>
        </aside>
      </div>

      <CameraLinkPanels
        :camera="camera"
        :detail="detail"
        :loading="detailLoading"
        @messages-click="goMessages"
        @alert-click="goMessages"
        @patient-click="goPatient"
        @task-click="goQuality"
        @beds-click="goBeds"
        @quality-click="goQuality"
      />
    </template>

    <div v-else-if="!loading" class="cam-empty">
      <el-icon :size="28"><VideoCamera /></el-icon>
      <p>未找到该监控机位，请返回科室监控重新选择。</p>
      <el-button @click="goBack">返回科室监控</el-button>
    </div>
  </section>
</template>

<style scoped lang="scss">
.cam-page {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-lg);
  min-height: 100%;
  color: var(--color-text);
  background: var(--color-bg-page);
}

.cam-head {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-md);
  align-items: center;
  justify-content: space-between;
}

.cam-head__left {
  display: flex;
  gap: var(--spacing-sm);
  align-items: center;
}

.cam-head__title-box {
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.cam-head__title {
  margin: 0;
  font-size: 22px;
  font-weight: 700;
  line-height: 1.25;
}

.cam-head__sub {
  margin: 0;
  color: var(--color-text-placeholder);
  font-size: var(--font-size-xs);
}

.cam-head__right {
  display: inline-flex;
  gap: 6px;
  align-items: center;
  padding: 4px 12px;
  color: var(--color-primary);
  font-size: var(--font-size-xs);
  white-space: nowrap;
  background: var(--color-primary-soft);
  border-radius: 999px;
}

.cam-head__dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
}

.cam-head__dot.is-online {
  background: var(--color-success);
  animation: cam-blink 1.6s ease-in-out infinite;
}

.cam-head__dot.is-offline {
  background: var(--color-text-disabled);
}

@keyframes cam-blink {
  0%,
  100% {
    opacity: 1;
  }

  50% {
    opacity: 0.35;
  }
}

.cam-info {
  display: flex;
  flex-wrap: wrap;
  gap: 8px var(--spacing-lg);
  align-items: center;
  padding: 12px 16px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-left: 3px solid var(--color-primary);
  border-radius: var(--border-radius-lg);
}

.cam-info__name {
  color: var(--color-text);
  font-size: var(--font-size-base);
  font-weight: 600;
}

.cam-info__meta {
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.cam-info__tags {
  display: inline-flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-left: auto;
}

.cam-info__tag {
  padding: 1px 8px;
  color: var(--color-primary);
  font-size: 10px;
  background: var(--color-primary-soft);
  border-radius: 999px;
}

.cam-layout {
  display: grid;
  grid-template-columns: 236px minmax(0, 1fr) 290px;
  gap: var(--spacing-lg);
  align-items: stretch;
}

.cam-side {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
  align-self: start;
}

.side-card {
  padding: 14px 16px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.side-card__head {
  display: flex;
  gap: var(--spacing-sm);
  align-items: baseline;
  justify-content: space-between;
  margin-bottom: 10px;
}

.side-card__title {
  display: flex;
  gap: 8px;
  align-items: center;
  margin: 0;
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.side-card__title::before {
  width: 3px;
  height: 13px;
  background: var(--color-primary);
  border-radius: 2px;
  content: '';
}

.side-card__code {
  color: var(--color-text-placeholder);
  font-size: 10px;
  letter-spacing: 0.3px;
}

.info-list {
  display: flex;
  flex-direction: column;
  gap: 7px;
  margin: 0;
}

.info-list__row {
  display: flex;
  gap: var(--spacing-sm);
  align-items: baseline;
  justify-content: space-between;
}

.info-list__row dt {
  flex: none;
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.info-list__row dd {
  margin: 0;
  color: var(--color-text-secondary);
  font-size: 11px;
  text-align: right;
}

.info-list__link {
  padding: 0;
  color: var(--color-primary);
  font: inherit;
  font-size: 11px;
  font-weight: 600;
  background: transparent;
  border: none;
  cursor: pointer;
}

.info-list__link:hover {
  text-decoration: underline;
}

.stat-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: var(--spacing-sm);
}

.stat {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 9px 8px;
  text-align: center;
  background: var(--color-bg-muted);
  border-radius: var(--border-radius-base);
}

.stat__num {
  color: var(--color-text);
  font-size: 20px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  line-height: 1.2;
}

.stat__num.is-danger {
  color: var(--color-danger);
}

.stat__label {
  color: var(--color-text-placeholder);
  font-size: 10px;
}

.quick {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.quick__item {
  display: flex;
  gap: 8px;
  align-items: center;
  padding: 9px 12px;
  color: var(--color-text-secondary);
  font: inherit;
  font-size: var(--font-size-xs);
  text-align: left;
  background: var(--color-bg-muted);
  border: 1px solid transparent;
  border-radius: var(--border-radius-base);
  cursor: pointer;
  transition:
    color 0.16s ease,
    border-color 0.16s ease,
    background-color 0.16s ease;
}

.quick__item:hover {
  color: var(--color-primary);
  background: var(--color-primary-soft);
  border-color: var(--color-primary-light);
}

.cam-empty {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
  align-items: center;
  justify-content: center;
  padding: 80px 0;
  color: var(--color-text-placeholder);
  background: var(--color-bg-container);
  border: 1px dashed var(--color-border-strong);
  border-radius: var(--border-radius-lg);
}

.cam-empty p {
  margin: 0;
  font-size: var(--font-size-sm);
}

@media (width <= 1300px) {
  .cam-layout {
    grid-template-columns: 210px minmax(0, 1fr);
  }

  .cam-side {
    display: grid;
    grid-column: 1 / -1;
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

@media (width <= 900px) {
  .cam-layout {
    grid-template-columns: 1fr;
  }

  .cam-side {
    grid-template-columns: 1fr;
  }

  .cam-info__tags {
    margin-left: 0;
  }
}
</style>
