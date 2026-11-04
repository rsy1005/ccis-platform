<script setup lang="ts">
import type { AmbulanceStatus } from '@/features/emergency-dispatch/dispatch-list/types/ambulance'
import type {
  DispatchChannelState,
  DispatchTask,
  ManualDispatchTaskForm,
  RealtimeVehicle,
  StatusTone,
} from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { ElMessage } from 'element-plus'
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useDebounceFn } from '@/composables/useDebounce'
import { usePolling } from '@/composables/usePolling'
import {
  evaluateStatusTimeout,
  statusTimeoutText,
} from '@/features/emergency-dispatch/dispatch-list/composables/useStatusTimeout'
import DispatchTaskDetailDialog from '@/features/emergency-dispatch/realtime-dispatch/components/DispatchTaskDetailDialog.vue'
import ManualTaskCreateDialog from '@/features/emergency-dispatch/realtime-dispatch/components/ManualTaskCreateDialog.vue'
import RealtimeMapPanel from '@/features/emergency-dispatch/realtime-dispatch/components/RealtimeMapPanel.vue'
import RealtimeTaskCard from '@/features/emergency-dispatch/realtime-dispatch/components/RealtimeTaskCard.vue'
import RealtimeVehicleItem from '@/features/emergency-dispatch/realtime-dispatch/components/RealtimeVehicleItem.vue'
import VehicleCabinDialog from '@/features/emergency-dispatch/realtime-dispatch/components/VehicleCabinDialog.vue'
import VehicleTrackDialog from '@/features/emergency-dispatch/realtime-dispatch/components/VehicleTrackDialog.vue'
import {
  mockRealtimeDispatchSnapshot,
  mockSetDispatchChannelOnline,
} from '@/mocks/realtime-dispatch-mock'
import { createEvent } from '@/shared/api/event-api'
import { useMessageCenterStore } from '@/stores/message-center-store'
import { formatDate } from '@/utils/format-date'
import { showActionError } from '@/utils/request'

interface StatusMeta {
  label: string
  tone: StatusTone
}

const STATUS_META: Record<AmbulanceStatus, StatusMeta> = {
  standby: { label: '待命', tone: 'gray' },
  dispatched: { label: '出警中', tone: 'orange' },
  on_scene: { label: '现场处置', tone: 'red' },
  returning: { label: '返程途中', tone: 'blue' },
}

const ACTIVE_STATUSES: AmbulanceStatus[] = ['dispatched', 'on_scene']

const STATUS_OPTIONS = (Object.keys(STATUS_META) as AmbulanceStatus[]).map((value) => ({
  value,
  label: STATUS_META[value].label,
}))

const router = useRouter()

const vehicles = ref<RealtimeVehicle[]>([])
const tasks = ref<DispatchTask[]>([])
const channel = ref<DispatchChannelState>({
  online: true,
  manualAllowed: false,
  lastReceivedAt: null,
})
const loading = ref(true)
const selectedId = ref<number | null>(null)
const keyword = ref('')
const appliedKeyword = ref('')
const statusFilter = ref<AmbulanceStatus | ''>('')
const gpsUpdatedAt = ref(formatDate(new Date(), 'HH:mm:ss'))
const cabinVisible = ref(false)
const cabinVehicle = ref<RealtimeVehicle | null>(null)
const manualVisible = ref(false)
const manualSubmitting = ref(false)
const taskDetailVisible = ref(false)
const detailTask = ref<DispatchTask | null>(null)
const trackVisible = ref(false)
const trackVehicle = ref<RealtimeVehicle | null>(null)
const messageStore = useMessageCenterStore()

/** 已推送过超时消息的车辆 id，同一辆车只提醒一次。 */
const notifiedTimeoutIds = ref<number[]>([])

/** 首次超时时写入消息中心，随轮询数据刷新调用，不额外起定时器。 */
function notifyTimeoutOnce(list: RealtimeVehicle[]) {
  for (const vehicle of list) {
    const info = evaluateStatusTimeout(vehicle.status, vehicle.statusSince)
    if (info.isTimeout && !notifiedTimeoutIds.value.includes(vehicle.id)) {
      notifiedTimeoutIds.value.push(vehicle.id)
      messageStore.push({
        category: 'system',
        title: '救护车状态超时',
        description: `${vehicle.plateNo} ${statusTimeoutText(info)}`,
        target: { path: '/dispatch' },
      })
    }
  }
}

const { run: refreshSnapshot } = usePolling(
  async (signal) => {
    try {
      const snapshot = await mockRealtimeDispatchSnapshot()
      if (signal.aborted) {
        return
      }
      vehicles.value = snapshot.vehicles
      notifyTimeoutOnce(snapshot.vehicles)

      tasks.value = snapshot.tasks
      channel.value = snapshot.channel
      if (!vehicles.value.some((vehicle) => vehicle.id === selectedId.value)) {
        const firstTask = snapshot.tasks[0]
        selectedId.value =
          firstTask?.vehicleId ?? vehicles.value.find((vehicle) => vehicle.taskNo)?.id ?? null
      }
      gpsUpdatedAt.value = formatDate(new Date(), 'HH:mm:ss')
    } finally {
      if (!signal.aborted) {
        loading.value = false
      }
    }
  },
  { interval: 3000 },
)

const applyKeyword = useDebounceFn(() => {
  appliedKeyword.value = keyword.value.trim()
}, 300)

const activeTasks = computed(() =>
  tasks.value.filter((task) => ACTIVE_STATUSES.includes(task.status)),
)

const availableVehicles = computed(() =>
  vehicles.value.filter(
    (vehicle) => vehicle.status !== 'dispatched' && vehicle.status !== 'on_scene',
  ),
)

const filteredVehicles = computed(() =>
  vehicles.value.filter((vehicle) => {
    if (
      appliedKeyword.value &&
      !vehicle.plateNo.toLowerCase().includes(appliedKeyword.value.toLowerCase())
    ) {
      return false
    }
    if (statusFilter.value && vehicle.status !== statusFilter.value) {
      return false
    }
    return true
  }),
)

function statusMeta(status: AmbulanceStatus) {
  return STATUS_META[status]
}

function selectVehicle(id: number) {
  selectedId.value = id
}

function selectTask(task: DispatchTask) {
  selectedId.value = task.vehicleId
}

function handleViewCabin(vehicleId: number) {
  const vehicle = vehicles.value.find((item) => item.id === vehicleId)
  if (!vehicle) {
    return
  }
  cabinVehicle.value = vehicle
  cabinVisible.value = true
}

function handleTaskDetail(task: DispatchTask) {
  detailTask.value = task
  taskDetailVisible.value = true
}

function handleVehicleTrack(vehicleId: number) {
  const vehicle = vehicles.value.find((item) => item.id === vehicleId)
  if (!vehicle) {
    return
  }
  trackVehicle.value = vehicle
  trackVisible.value = true
}

function toggleChannelDemo() {
  const goingOnline = !channel.value.online
  mockSetDispatchChannelOnline(goingOnline)
  ElMessage.info(goingOnline ? '已模拟 120 通道恢复' : '已模拟 120 通道中断，可手动建单')
  void refreshSnapshot()
}

/**
 * 手动建单只对接接警建档 POST /api/v1/events。
 * 弹窗上的 120 任务号、派车车辆、主诉、接车地址、事发时间不在 §4.1.2 请求体中，不发送。
 * 当前出警列表仍是本地快照，建档成功后不会出现在左侧列表。
 */
async function handleManualCreate(_form: ManualDispatchTaskForm) {
  manualSubmitting.value = true
  try {
    const created = await createEvent({ source: 'MANUAL' })
    manualVisible.value = false
    ElMessage.success(`已接警建档，事件号 ${created.eventNo}`)
  } catch (error) {
    showActionError(error)
  } finally {
    manualSubmitting.value = false
  }
}

/** 发起会诊：带入当前车辆与救治事件，会诊页据此核对患者并复用已有会诊。 */
function openConsult(vehicleId: number, eventId: number | null) {
  void router.push({
    name: 'consultations-create',
    query: {
      vehicleId: String(vehicleId),
      ...(eventId === null ? {} : { eventId: String(eventId) }),
    },
  })
}

function handleConsult(task: DispatchTask) {
  const vehicle = vehicles.value.find((item) => item.id === task.vehicleId)
  openConsult(task.vehicleId, vehicle?.eventId ?? null)
}

function handleCabinConsult() {
  const vehicle = cabinVehicle.value
  if (vehicle) {
    openConsult(vehicle.id, vehicle.eventId)
  }
}

function handleOpenIntake() {
  void router.push({ name: 'patient-register', hash: '#sync' })
}

function handleSceneRegister() {
  void router.push({ name: 'patient-register', hash: '#scene' })
}
</script>

<template>
  <section class="feature-page realtime-page">
    <div class="realtime-page__grid">
      <aside class="realtime-page__dispatch">
        <header class="column-head">
          <h2 class="column-head__title">当前出警车辆信息</h2>
          <span class="count-badge">{{ activeTasks.length }}</span>
          <el-button
            class="column-head__action"
            size="small"
            type="warning"
            plain
            :disabled="!channel.manualAllowed"
            @click="manualVisible = true"
          >
            手动建单
          </el-button>
        </header>

        <div class="channel-bar" :class="{ 'channel-bar--offline': !channel.online }">
          <span class="channel-bar__dot" />
          <span class="channel-bar__text">
            {{ channel.online ? '120 通道正常，任务自动接入' : '120 通道中断，允许手动补录' }}
          </span>
          <button type="button" class="channel-bar__toggle" @click="toggleChannelDemo">
            {{ channel.online ? '模拟中断' : '模拟恢复' }}
          </button>
        </div>

        <div v-loading="loading" class="dispatch-list">
          <RealtimeTaskCard
            v-for="task in activeTasks"
            :key="task.id"
            :task="task"
            :status-label="statusMeta(task.status).label"
            :status-tone="statusMeta(task.status).tone"
            :active="task.vehicleId === selectedId"
            @select="selectTask(task)"
            @consult="handleConsult(task)"
            @view-cabin="handleViewCabin(task.vehicleId)"
            @detail="handleTaskDetail(task)"
          />

          <el-empty
            v-if="!loading && activeTasks.length === 0"
            class="column-empty"
            description="暂无出警任务"
            :image-size="64"
          />
        </div>

        <footer class="dispatch-actions">
          <el-button type="primary" @click="handleOpenIntake"> 120 信息接入 </el-button>
          <el-button @click="handleSceneRegister"> 现场会诊登记 </el-button>
        </footer>
      </aside>

      <aside class="realtime-page__monitor">
        <header class="column-head">
          <h2 class="column-head__title">车辆监控</h2>
          <span class="count-pill">{{ filteredVehicles.length }} 辆</span>
        </header>

        <div class="monitor-filter">
          <el-input
            v-model="keyword"
            class="monitor-filter__input"
            placeholder="搜索车牌"
            clearable
            @input="applyKeyword"
          />
          <el-select
            v-model="statusFilter"
            class="monitor-filter__select"
            placeholder="全部状态"
            clearable
          >
            <el-option
              v-for="item in STATUS_OPTIONS"
              :key="item.value"
              :label="item.label"
              :value="item.value"
            />
          </el-select>
        </div>

        <div v-loading="loading" class="vehicle-list">
          <RealtimeVehicleItem
            v-for="vehicle in filteredVehicles"
            :key="vehicle.id"
            :vehicle="vehicle"
            :status-label="statusMeta(vehicle.status).label"
            :active="vehicle.id === selectedId"
            @select="selectVehicle(vehicle.id)"
            @track="handleVehicleTrack(vehicle.id)"
          />

          <el-empty
            v-if="!loading && filteredVehicles.length === 0"
            class="column-empty"
            description="暂无匹配车辆"
            :image-size="64"
          />
        </div>
      </aside>

      <RealtimeMapPanel
        class="realtime-page__map"
        :vehicles="vehicles"
        :selected-id="selectedId"
        :updated-at="gpsUpdatedAt"
        @select="selectVehicle"
      />
    </div>

    <VehicleCabinDialog
      v-model="cabinVisible"
      :vehicle="cabinVehicle"
      @consult="handleCabinConsult"
    />

    <DispatchTaskDetailDialog v-model="taskDetailVisible" :task="detailTask" />
    <VehicleTrackDialog v-model="trackVisible" :vehicle="trackVehicle" />

    <ManualTaskCreateDialog
      v-model="manualVisible"
      :vehicles="availableVehicles"
      :submitting="manualSubmitting"
      @submit="handleManualCreate"
    />
  </section>
</template>

<style scoped lang="scss">
.realtime-page {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
  height: 100%;
  min-height: 560px;
}

.realtime-page__grid {
  display: grid;
  flex: 1;
  gap: var(--spacing-md);
  min-height: 0;
  grid-template-columns: minmax(300px, 1fr) minmax(250px, 0.85fr) minmax(0, 2.6fr);
}

.realtime-page__dispatch,
.realtime-page__monitor {
  display: flex;
  flex-direction: column;
  min-width: 0;
  min-height: 0;
  overflow: hidden;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.column-head {
  display: flex;
  flex: none;
  align-items: center;
  gap: var(--spacing-sm);
  padding: 14px 16px 12px;
}

.column-head__title {
  margin: 0;
  font-size: 15px;
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.column-head__action {
  margin-left: auto;
}

.channel-bar {
  display: flex;
  flex: none;
  align-items: center;
  gap: 6px;
  min-width: 0;
  padding: 0 16px 10px;
  font-size: var(--font-size-xs);
  color: var(--color-success);
}

.channel-bar--offline {
  color: var(--color-warning);
}

.channel-bar__dot {
  flex: none;
  width: 6px;
  height: 6px;
  background: currentColor;
  border-radius: 50%;
}

.channel-bar__text {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.channel-bar__toggle {
  flex: none;
  padding: 0;
  margin-left: auto;
  font-size: var(--font-size-xs);
  color: var(--color-secondary);
  white-space: nowrap;
  cursor: pointer;
  background: none;
  border: 0;
}

.channel-bar__toggle:hover {
  text-decoration: underline;
}

.count-badge,
.count-pill {
  display: inline-flex;
  flex: none;
  align-items: center;
  justify-content: center;
  height: 20px;
  padding: 0 7px;
  font-size: var(--font-size-xs);
  font-weight: 600;
  line-height: 1;
  color: var(--color-text-inverse);
  background: var(--color-warning);
  border-radius: 10px;
}

.dispatch-list {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 10px;
  min-height: 0;
  padding: 0 14px 14px;
  overflow-y: auto;
}

.dispatch-actions {
  display: grid;
  flex: none;
  grid-template-columns: 1.1fr 1fr;
  gap: 10px;
  padding: 12px 14px;
  border-top: 1px solid var(--color-border-light);
}

.dispatch-actions :deep(.el-button) {
  width: 100%;
  margin-left: 0;
}

.monitor-filter {
  display: flex;
  flex: none;
  flex-direction: column;
  gap: 10px;
  padding: 0 14px 12px;
}

.monitor-filter__input,
.monitor-filter__select {
  width: 100%;
}

.vehicle-list {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 8px;
  min-height: 0;
  padding: 0 12px 12px;
  overflow-y: auto;
}

.realtime-page__map {
  min-width: 0;
  min-height: 0;
}

.column-empty {
  margin-top: 24px;
}
</style>
