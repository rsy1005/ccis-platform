<script setup lang="ts">
import type { TreatmentPlan } from '@/features/emergency-dispatch/event-list/types/event'
import type {
  RealtimeVehicle,
  VehicleDevice,
} from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import type { VehicleConsultationStatus } from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import { VideoCamera } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { computed, reactive, ref, watch } from 'vue'
import { fetchVehicleDevices } from '@/features/emergency-dispatch/realtime-dispatch/api/vehicle-devices-api'
import { fetchVehicleConsultationStatus } from '@/shared/api/consultation-api'
import { fetchEventTreatmentPlan } from '@/shared/api/event-api'
import { formatDate } from '@/utils/format-date'
import { showActionError } from '@/utils/request'

const props = defineProps<{
  modelValue: boolean
  vehicle: RealtimeVehicle | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  consult: []
}>()

/** 车载设备类型文案 */
const DEVICE_TYPE_LABELS: Record<string, string> = {
  GPS: '定位终端',
  CAMERA: '摄像头',
  CAMERA_PTZ: '云台摄像头',
  CAMERA_IP: '网络摄像头',
  CAMERA_TERMINAL: '终端摄像头',
  COMM_MODULE: '通信模组',
}

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const dialogTitle = computed(() =>
  props.vehicle ? `${props.vehicle.plateNo} · 车内监控与院前病历` : '车内监控与院前病历',
)

const crewText = computed(() => props.vehicle?.crewNames.join(' / ') || '—')

/** 车辆维度会诊状态（01B §3.12）：无进行中会诊时各字段为 null */
const consultStatus = ref<VehicleConsultationStatus | null>(null)
const consultLoading = ref(false)

/** 5G 远程会诊面板展示口径：无进行中会诊时统一「—」 */
const consultStateText = computed(() => {
  if (!consultStatus.value?.consultationId) {
    return '未发起'
  }
  return consultStatus.value.rtcStatus === 'CONNECTED' ? '进行中' : '已创建'
})

const consultParticipantsText = computed(() => {
  const list = consultStatus.value?.participants ?? []
  if (list.length === 0) {
    return '—'
  }
  return list.map((item) => (item.online ? `${item.name}（在线）` : item.name)).join('、')
})

const expanded = reactive({
  score: true,
  plan: true,
})

const devices = ref<VehicleDevice[]>([])
const treatmentPlans = ref<TreatmentPlan[]>([])
const planLoading = ref(false)
const planFailed = ref(false)
/** 同一弹窗内按事件 ID 缓存救治方案，避免重复请求 */
const planCache = new Map<number, TreatmentPlan[]>()
const planEventId = ref<number | null>(null)

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened || !props.vehicle) {
      return
    }
    devices.value = []
    treatmentPlans.value = []
    planFailed.value = false
    consultStatus.value = null
    planEventId.value = props.vehicle.eventId
    void loadDevices()
    void loadConsultStatus()
    if (expanded.plan) {
      void loadPlan()
    }
  },
)

function toggleExpanded(key: 'score' | 'plan') {
  expanded[key] = !expanded[key]
  if (key === 'plan' && expanded.plan) {
    void loadPlan()
  }
}

async function loadDevices() {
  if (!props.vehicle) {
    return
  }
  try {
    devices.value = await fetchVehicleDevices(props.vehicle.id)
  } catch (error) {
    devices.value = []
    showActionError(error)
  }
}

/** 01B §3.12：车辆维度会诊状态与在线参与人，无进行中会诊时字段为 null */
async function loadConsultStatus() {
  if (!props.vehicle) {
    return
  }
  consultLoading.value = true
  try {
    consultStatus.value = await fetchVehicleConsultationStatus(String(props.vehicle.id))
  } catch {
    consultStatus.value = null
  } finally {
    consultLoading.value = false
  }
}

async function loadPlan(force = false) {
  const eventId = planEventId.value
  if (eventId === null) {
    treatmentPlans.value = []
    return
  }
  const cached = planCache.get(eventId)
  if (cached && !force) {
    treatmentPlans.value = cached
    planFailed.value = false
    return
  }
  planLoading.value = true
  planFailed.value = false
  try {
    const plans = await fetchEventTreatmentPlan(eventId)
    planCache.set(eventId, plans)
    if (planEventId.value === eventId) {
      treatmentPlans.value = plans
    }
  } catch (error) {
    if (planEventId.value !== eventId) {
      return
    }
    planFailed.value = true
    showActionError(error)
  } finally {
    planLoading.value = false
  }
}

function retryPlan() {
  void loadPlan(true)
}

function handlePreview() {
  ElMessage.info('本机摄像头预览为演示功能，设备暂未接入。')
}

function handleArchive() {
  ElMessage.info('连续患者档案为演示功能，暂未接入。')
}

function handleSelectEvent() {
  ElMessage.info('选择急救事件为演示功能，暂未接入。')
}

function handleConsult() {
  emit('consult')
  visible.value = false
}
</script>

<template>
  <el-dialog
    v-model="visible"
    width="min(1180px, 94vw)"
    top="4vh"
    :close-on-click-modal="false"
    destroy-on-close
  >
    <template #header>
      <h2 class="cabin-dialog__title">{{ dialogTitle }}</h2>
    </template>

    <div v-if="vehicle" class="cabin-body">
      <aside class="cabin-side">
        <section class="side-block">
          <h3 class="side-block__title">车辆信息</h3>
          <dl class="info-list">
            <div class="info-row">
              <dt>车辆编号</dt>
              <dd>{{ vehicle.vehicleCode }}</dd>
            </div>
            <div class="info-row">
              <dt>所属机构</dt>
              <dd>{{ vehicle.hospitalName }}</dd>
            </div>
            <div class="info-row">
              <dt>随车人员</dt>
              <dd>{{ crewText }}</dd>
            </div>
          </dl>
        </section>

        <section class="side-block">
          <h3 class="side-block__title">车载设备</h3>
          <dl v-if="devices.length" class="info-list">
            <div v-for="device in devices" :key="device.id" class="info-row">
              <dt :title="device.deviceCode">{{ device.name }}</dt>
              <dd>
                <span class="device-type">{{
                  DEVICE_TYPE_LABELS[device.type] ?? device.type
                }}</span>
                <span class="device-status" :class="device.online ? 'is-online' : 'is-offline'">
                  {{ device.online ? '在线' : '离线' }}
                </span>
                <span v-if="device.syncStatus === 'FAILED'" class="device-sync-failed">
                  同步失败
                </span>
                <span v-if="!device.online && device.lastOnlineAt" class="device-last-online">
                  最近在线 {{ formatDate(device.lastOnlineAt, 'MM-DD HH:mm') }}
                </span>
              </dd>
            </div>
          </dl>
          <p v-else class="side-block__empty">暂无设备数据</p>
        </section>

        <section class="side-block">
          <h3 class="side-block__title">院前病历</h3>
          <p class="side-block__empty">暂无关联急救事件</p>
          <div class="side-block__actions">
            <button type="button" class="soft-button" @click="handleArchive">
              查看连续患者档案
            </button>
            <button type="button" class="soft-button" @click="handleSelectEvent">
              选择急救事件
            </button>
          </div>
        </section>

        <section class="side-block">
          <button
            type="button"
            class="side-block__toggle"
            :aria-expanded="expanded.score"
            @click="toggleExpanded('score')"
          >
            <span class="side-block__caret" :class="{ 'is-expanded': expanded.score }">▶</span>
            <span>动态评分</span>
          </button>
          <p v-show="expanded.score" class="side-block__empty">暂无评分数据</p>
        </section>

        <section class="side-block side-block--last">
          <button
            type="button"
            class="side-block__toggle"
            :aria-expanded="expanded.plan"
            @click="toggleExpanded('plan')"
          >
            <span class="side-block__caret" :class="{ 'is-expanded': expanded.plan }">▶</span>
            <span>救治方案</span>
          </button>
          <div v-show="expanded.plan" class="plan-panel">
            <p v-if="planLoading" class="side-block__empty">方案加载中…</p>
            <template v-else-if="planFailed">
              <p class="side-block__empty">方案加载失败</p>
              <button type="button" class="soft-button plan-panel__retry" @click="retryPlan">
                重试
              </button>
            </template>
            <p v-else-if="!treatmentPlans.length" class="side-block__empty">暂无方案数据</p>
            <template v-else>
              <article v-for="plan in treatmentPlans" :key="plan.id" class="plan-card">
                <h4 class="plan-card__title">{{ plan.name }}</h4>
                <p class="plan-card__meta">
                  适用主诉：{{ plan.chiefComplaints.join('、') || '—' }}
                </p>
                <p class="plan-card__meta">接入类型：{{ plan.accessTypes.join('、') || '—' }}</p>
                <ol class="plan-card__steps">
                  <li v-for="step in plan.steps" :key="step.id" class="plan-step">
                    <span class="plan-step__content">{{ step.content }}</span>
                    <span v-if="step.note" class="plan-step__note">{{ step.note }}</span>
                  </li>
                </ol>
              </article>
            </template>
          </div>
        </section>
      </aside>

      <div class="cabin-main">
        <section class="video-panel video-panel--main">
          <span class="video-panel__label">云台摄像头</span>
          <div class="video-panel__empty">
            <el-icon class="video-panel__icon"><VideoCamera /></el-icon>
            <p class="video-panel__text">摄像设备未连接</p>
            <el-button class="video-panel__preview" @click="handlePreview">
              <el-icon><VideoCamera /></el-icon>
              本机摄像头预览
            </el-button>
          </div>
          <span class="video-panel__signal">NO SIGNAL</span>
        </section>

        <div class="cabin-cameras">
          <section class="video-panel">
            <span class="video-panel__label">网络摄像头</span>
            <div class="video-panel__empty">
              <el-icon class="video-panel__icon"><VideoCamera /></el-icon>
              <p class="video-panel__text">摄像设备未连接</p>
            </div>
            <span class="video-panel__signal">NO SIGNAL</span>
          </section>

          <section class="video-panel">
            <span class="video-panel__label">终端摄像头</span>
            <div class="video-panel__empty">
              <el-icon class="video-panel__icon"><VideoCamera /></el-icon>
              <p class="video-panel__text">摄像设备未连接</p>
            </div>
            <span class="video-panel__signal">NO SIGNAL</span>
          </section>

          <section v-loading="consultLoading" class="consult-panel">
            <h3 class="consult-panel__title">5G 远程会诊</h3>
            <dl class="consult-panel__list">
              <div class="info-row">
                <dt>会议状态</dt>
                <dd>{{ consultStateText }}</dd>
              </div>
              <div class="info-row">
                <dt>会议号</dt>
                <dd>{{ consultStatus?.consultNo || '—' }}</dd>
              </div>
              <div class="info-row">
                <dt>参与方</dt>
                <dd>{{ consultParticipantsText }}</dd>
              </div>
            </dl>
            <el-button class="consult-panel__button" @click="handleConsult">
              <el-icon><VideoCamera /></el-icon>
              {{ consultStatus?.consultationId ? '进入会诊' : '发起会诊' }}
            </el-button>
          </section>
        </div>
      </div>
    </div>
  </el-dialog>
</template>

<style scoped lang="scss">
.cabin-dialog__title {
  margin: 0;
  font-size: 22px;
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.cabin-body {
  display: grid;
  grid-template-columns: minmax(280px, 0.34fr) minmax(0, 1fr);
  gap: var(--spacing-xl);
  height: min(720px, calc(100vh - 200px));
  min-height: 480px;
}

.cabin-side {
  display: flex;
  flex-direction: column;
  min-height: 0;
  padding-right: var(--spacing-xl);
  overflow-y: auto;
  border-right: 1px solid var(--color-border-light);
}

.side-block {
  flex: none;
  padding-bottom: 18px;
  margin-bottom: 18px;
  border-bottom: 1px solid var(--color-border-light);
}

.side-block--last {
  margin-bottom: 0;
}

.side-block__title {
  display: flex;
  align-items: center;
  gap: 6px;
  margin: 0 0 12px;
  font-size: var(--font-size-lg);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.side-block__toggle {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 0;
  margin: 0 0 12px;
  font-size: var(--font-size-lg);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
  cursor: pointer;
  background: none;
  border: 0;
}

.side-block__caret {
  display: inline-block;
  font-size: 10px;
  line-height: 1;
  color: var(--color-text-secondary);
  transition: transform 0.18s ease;
}

.side-block__caret.is-expanded {
  transform: rotate(90deg);
}

.side-block__empty {
  margin: 0;
  font-size: var(--font-size-base);
  line-height: 1.6;
  color: var(--color-text-secondary);
}

.side-block__actions {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-md);
  margin-top: 14px;
}

.soft-button {
  padding: 8px 16px;
  font-size: var(--font-size-base);
  line-height: 1.5;
  color: var(--color-secondary);
  cursor: pointer;
  background: var(--color-bg-active);
  border: 0;
  border-radius: var(--border-radius-base);
  transition: background-color 0.18s ease;
}

.soft-button:hover {
  background: var(--color-primary-soft);
}

.info-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin: 0;
}

.info-row {
  display: flex;
  gap: var(--spacing-md);
  font-size: var(--font-size-base);
  line-height: 1.5;
}

.info-row dt {
  flex: none;
  width: 70px;
  color: var(--color-text-secondary);
}

.info-row dd {
  margin: 0;
  color: var(--color-text);
  word-break: break-all;
}

.device-type {
  margin-right: 8px;
  font-size: var(--font-size-xs);
  color: var(--color-text-placeholder);
}

.device-status {
  font-size: var(--font-size-xs);
  font-weight: 500;
}

.device-status.is-online {
  color: var(--color-success);
}

.device-status.is-offline {
  color: var(--color-text-placeholder);
}

.device-sync-failed {
  margin-left: 6px;
  font-size: var(--font-size-xs);
  color: var(--color-danger);
}

.device-last-online {
  margin-left: 6px;
  font-size: var(--font-size-xs);
  color: var(--color-text-placeholder);
}

.plan-panel {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.plan-panel__retry {
  align-self: flex-start;
}

.plan-card {
  padding: 10px 12px;
  background: var(--color-bg-page);
  border-radius: var(--border-radius-base);
}

.plan-card__title {
  margin: 0 0 6px;
  font-size: var(--font-size-base);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.plan-card__meta {
  margin: 0 0 4px;
  font-size: var(--font-size-xs);
  line-height: 1.6;
  color: var(--color-text-secondary);
}

.plan-card__steps {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding-left: 18px;
  margin: 8px 0 0;
}

.plan-step {
  display: flex;
  flex-direction: column;
  gap: 2px;
  font-size: var(--font-size-sm);
  line-height: 1.6;
}

.plan-step__content {
  color: var(--color-text);
}

.plan-step__note {
  color: var(--color-text-placeholder);
  font-size: var(--font-size-xs);
}

.cabin-main {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-lg);
  min-width: 0;
  min-height: 0;
}

.video-panel {
  position: relative;
  display: flex;
  flex: none;
  align-items: center;
  justify-content: center;
  min-width: 0;
  padding: 20px;
  background: var(--color-bg-page);
  border-radius: var(--border-radius-lg);
}

.video-panel--main {
  flex: 1;
  min-height: 0;
}

.video-panel__label {
  position: absolute;
  top: 16px;
  left: 20px;
  font-size: var(--font-size-base);
  line-height: 1.5;
  color: var(--color-text-secondary);
}

.video-panel__empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
}

.video-panel__icon {
  font-size: 42px;
  color: var(--color-text-placeholder);
}

.video-panel__text {
  margin: 0;
  font-size: var(--font-size-base);
  line-height: 1.5;
  color: var(--color-text-secondary);
}

.video-panel__preview {
  margin-top: 2px;
  background: var(--color-bg-container);
}

.video-panel__signal {
  position: absolute;
  right: 20px;
  bottom: 14px;
  font-size: var(--font-size-sm);
  line-height: 1.5;
  letter-spacing: 1px;
  color: var(--color-text-placeholder);
}

.cabin-cameras {
  display: grid;
  flex: none;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: var(--spacing-lg);
  height: 200px;
}

.consult-panel {
  display: flex;
  flex-direction: column;
  min-width: 0;
  padding: 18px 20px;
  background: var(--color-bg-page);
  border-radius: var(--border-radius-lg);
}

.consult-panel__title {
  margin: 0 0 var(--spacing-md);
  font-size: 15px;
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.consult-panel__list {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin: 0;
}

.consult-panel__button {
  align-self: flex-start;
  margin-top: auto;
  color: var(--color-text-inverse);
  background: var(--color-secondary);
  border-color: var(--color-secondary);
}

.consult-panel__button:hover,
.consult-panel__button:focus {
  color: var(--color-text-inverse);
  background: var(--color-secondary);
  border-color: var(--color-secondary);
  opacity: 0.9;
}

@media (width <= 1000px) {
  .cabin-body {
    grid-template-columns: minmax(0, 1fr);
    height: auto;
  }

  .cabin-side {
    padding-right: 0;
    border-right: 0;
  }

  .cabin-cameras {
    grid-template-columns: minmax(0, 1fr);
    height: auto;
  }

  .video-panel {
    min-height: 180px;
  }
}
</style>
