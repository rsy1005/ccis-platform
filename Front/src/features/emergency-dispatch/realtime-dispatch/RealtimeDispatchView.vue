<script setup lang="ts">
import type { AmbulanceStatus } from '@/features/emergency-dispatch/dispatch-list/types/ambulance'
import type {
  DispatchChannelState,
  DispatchSyncStatus,
  DispatchTask,
  DispatchTaskStatusCode,
  ManualDispatchTaskForm,
  PendingDispatchTask,
  RealtimeVehicle,
  StatusTone,
} from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { ElMessage } from 'element-plus'
import { computed, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useDebounceFn } from '@/composables/useDebounce'
import { usePolling } from '@/composables/usePolling'
import {
  evaluateStatusTimeout,
  statusTimeoutText,
} from '@/features/emergency-dispatch/dispatch-list/composables/useStatusTimeout'
import DispatchTaskDetailDialog from '@/features/emergency-dispatch/realtime-dispatch/components/DispatchTaskDetailDialog.vue'
import ManualTaskCreateDialog from '@/features/emergency-dispatch/realtime-dispatch/components/ManualTaskCreateDialog.vue'
import PendingDispatchTaskItem from '@/features/emergency-dispatch/realtime-dispatch/components/PendingDispatchTaskItem.vue'
import RealtimeMapPanel from '@/features/emergency-dispatch/realtime-dispatch/components/RealtimeMapPanel.vue'
import RealtimeTaskCard from '@/features/emergency-dispatch/realtime-dispatch/components/RealtimeTaskCard.vue'
import VehicleCabinDialog from '@/features/emergency-dispatch/realtime-dispatch/components/VehicleCabinDialog.vue'
import { mockSetDispatchChannelOnline } from '@/mocks/realtime-dispatch-mock'
import { createDispatchTask, fetchPendingDispatchTaskPage } from '@/shared/api/dispatch-task-api'
import { fetchRealtimeDispatchSnapshot } from '@/shared/api/realtime-dispatch-api'
import { useMessageCenterStore } from '@/stores/message-center-store'
import { isMockEnabled } from '@/utils/env'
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
  offline: { label: '离线', tone: 'gray' },
  maintenance: { label: '维保', tone: 'gray' },
}

const ACTIVE_STATUSES: AmbulanceStatus[] = ['dispatched', 'on_scene']

/** 后端调度任务状态（GET /v1/dispatch/tasks 默认返回 PENDING 待派车）。 */
const TASK_STATUS_META: Record<DispatchTaskStatusCode, StatusMeta> = {
  PENDING: { label: '待派车', tone: 'orange' },
  DISPATCHED: { label: '已派车', tone: 'blue' },
  ON_SCENE: { label: '已到场', tone: 'red' },
  TRANSPORTING: { label: '转运中', tone: 'orange' },
  ARRIVED: { label: '已到院', tone: 'blue' },
  COMPLETED: { label: '已完成', tone: 'green' },
  CANCELLED: { label: '已取消', tone: 'gray' },
}

const TASK_STATUS_OPTIONS = (Object.keys(TASK_STATUS_META) as DispatchTaskStatusCode[]).map(
  (value) => ({ value, label: TASK_STATUS_META[value].label }),
)

/** 120 同步状态展示文案，FAIL 在接口侧已转换为 FAILED。 */
const SYNC_META: Record<
  DispatchSyncStatus,
  { label: string; tone: 'ok' | 'warn' | 'danger' | 'muted' }
> = {
  OK: { label: '同步正常', tone: 'ok' },
  STALE: { label: '同步过期', tone: 'warn' },
  FAILED: { label: '同步失败', tone: 'danger' },
  NONE: { label: '未同步', tone: 'muted' },
}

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
/** 默认使用后端默认状态 PENDING（待派车）。 */
const statusFilter = ref<DispatchTaskStatusCode | ''>('PENDING')
const gpsUpdatedAt = ref(formatDate(new Date(), 'HH:mm:ss'))
const cabinVisible = ref(false)
const cabinVehicle = ref<RealtimeVehicle | null>(null)
const manualVisible = ref(false)
const manualSubmitting = ref(false)
/** 本地截断自动同步。打开后才允许手动建单，不改变后端同步任务。 */
const syncCutOff = ref(false)
const taskDetailVisible = ref(false)
/** 详情弹窗按任务主键拉取 GET /v1/dispatch/tasks/{id}。 */
const detailTaskId = ref<string | number | null>(null)
const messageStore = useMessageCenterStore()
/** 通道中断/恢复模拟按钮只在 mock 环境可用，真实数据由大屏同步状态驱动。 */
const mockChannelDemoEnabled = isMockEnabled()

// ---- 120 待派车任务：后端默认 EXT_120 + PENDING ----
const pendingTasks = ref<PendingDispatchTask[]>([])
const pendingTotal = ref(0)
const pendingLoading = ref(false)
const pendingLoaded = ref(false)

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
      const snapshot = await fetchRealtimeDispatchSnapshot()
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

/** 待派车任务每 30 秒轮询一次；首次加载展示 loading，后续静默更新。 */
const { run: refreshPendingTasks } = usePolling(
  async (signal) => {
    if (!pendingLoaded.value) {
      pendingLoading.value = true
    }
    try {
      const page = await fetchPendingDispatchTaskPage({
        status: statusFilter.value || undefined,
        keyword: appliedKeyword.value || undefined,
      })
      if (signal.aborted) {
        return
      }
      pendingTasks.value = page.list
      pendingTotal.value = page.total
      pendingLoaded.value = true
    } finally {
      if (!signal.aborted) {
        pendingLoading.value = false
      }
    }
  },
  { interval: 30000 },
)

watch(statusFilter, () => {
  void refreshPendingTasks()
})

watch(appliedKeyword, () => {
  void refreshPendingTasks()
})

const applyKeyword = useDebounceFn(() => {
  appliedKeyword.value = keyword.value.trim()
}, 300)

const activeTasks = computed(() =>
  tasks.value.filter((task) => ACTIVE_STATUSES.includes(task.status)),
)

function statusMeta(status: AmbulanceStatus) {
  return STATUS_META[status]
}

function taskStatusMeta(status: DispatchTaskStatusCode) {
  return TASK_STATUS_META[status]
}

function syncMeta(status: DispatchSyncStatus) {
  return SYNC_META[status]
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
  detailTaskId.value = task.id
  taskDetailVisible.value = true
}

/** 待派车任务只有接口返回的 id，详情由后端按主键补全。 */
function handlePendingTaskDetail(task: PendingDispatchTask) {
  detailTaskId.value = task.id
  taskDetailVisible.value = true
}

function toggleChannelDemo() {
  const goingOnline = !channel.value.online
  mockSetDispatchChannelOnline(goingOnline)
  ElMessage.info(goingOnline ? '已模拟 120 通道恢复' : '已模拟 120 通道中断')
  void refreshSnapshot()
}

function toggleSyncCutOff() {
  syncCutOff.value = !syncCutOff.value
  if (!syncCutOff.value) {
    manualVisible.value = false
  }
}

async function handleManualCreate(form: ManualDispatchTaskForm) {
  if (!syncCutOff.value || form.ambulanceId === undefined) {
    return
  }
  const targetOrgId = form.targetOrgId.trim()
  manualSubmitting.value = true
  try {
    const task = await createDispatchTask({
      source: 'MANUAL',
      ambulanceId: form.ambulanceId,
      extTaskNo: form.extTaskNo.trim(),
      chiefComplaint: form.chiefComplaint.trim(),
      address: form.address.trim(),
      occurredAt: form.occurredAt,
      ...(targetOrgId ? { targetOrgId } : {}),
    })
    manualVisible.value = false
    selectedId.value = Number(form.ambulanceId)
    ElMessage.success(`调度任务 ${task.taskNo} 已创建`)
    await Promise.all([refreshSnapshot(), refreshPendingTasks()])
  } catch (error) {
    showActionError(error)
  } finally {
    manualSubmitting.value = false
  }
}

/** 发起会诊：带入当前车辆并走一键模式，只需选专家即可进入会诊室。 */
function openConsult(vehicleId: number, eventId: number | null) {
  void router.push({
    name: 'consultations-create',
    query: {
      quick: '1',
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
            :disabled="!syncCutOff"
            @click="manualVisible = true"
          >
            手动建单
          </el-button>
        </header>

        <div class="sync-cut-row">
          <span class="sync-cut-row__hint">
            {{ syncCutOff ? '已截断自动同步，可手动建单' : '自动同步开启时不可手动建单' }}
          </span>
          <el-button size="small" :type="syncCutOff ? 'warning' : 'default'" plain @click="toggleSyncCutOff">
            {{ syncCutOff ? '恢复同步' : '截断同步' }}
          </el-button>
        </div>

        <div class="channel-bar" :class="{ 'channel-bar--offline': !channel.online }">
          <span class="channel-bar__dot" />
          <span class="channel-bar__text">
            {{ channel.online ? '120 通道正常，任务自动接入' : '120 通道中断，允许手动补录' }}
          </span>
          <button
            v-if="mockChannelDemoEnabled"
            type="button"
            class="channel-bar__toggle"
            @click="toggleChannelDemo"
          >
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
          <h2 class="column-head__title">120 待派车任务</h2>
          <span class="count-pill">{{ pendingTotal }} 条</span>
        </header>

        <div class="monitor-filter">
          <el-input
            v-model="keyword"
            class="monitor-filter__input"
            placeholder="搜索任务号 / 地址"
            clearable
            @input="applyKeyword"
          />
          <el-select v-model="statusFilter" class="monitor-filter__select" placeholder="任务状态">
            <el-option
              v-for="item in TASK_STATUS_OPTIONS"
              :key="item.value"
              :label="item.label"
              :value="item.value"
            />
          </el-select>
        </div>

        <div v-loading="pendingLoading" class="monitor-list">
          <PendingDispatchTaskItem
            v-for="task in pendingTasks"
            :key="task.id"
            :task="task"
            :status-label="taskStatusMeta(task.status).label"
            :status-tone="taskStatusMeta(task.status).tone"
            :sync-label="syncMeta(task.syncStatus).label"
            :sync-tone="syncMeta(task.syncStatus).tone"
            @select="handlePendingTaskDetail(task)"
          />

          <el-empty
            v-if="!pendingLoading && pendingTasks.length === 0"
            class="column-empty"
            description="暂无待派车任务"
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

    <DispatchTaskDetailDialog v-model="taskDetailVisible" :task-id="detailTaskId" />

    <ManualTaskCreateDialog
      v-model="manualVisible"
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

.sync-cut-row {
  display: flex;
  flex: none;
  align-items: center;
  justify-content: flex-end;
  gap: var(--spacing-sm);
  padding: 0 16px 10px;
}

.sync-cut-row__hint {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
  white-space: nowrap;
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

.monitor-list {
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
