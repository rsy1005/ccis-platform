<script setup lang="ts">
import type {
  DepartmentAlertItem,
  DepartmentDetail,
  DepartmentDeviceItem,
  DepartmentPatient,
  DepartmentPatientSeverity,
  DepartmentTask,
  DepartmentTaskStatus,
} from '@/features/hospital-warning/department-monitor/types/department-monitor'
import { Close } from '@element-plus/icons-vue'
import { computed, ref, watch } from 'vue'
import {
  DEPARTMENT_TASK_STATUS_LABELS,
  DEVICE_STATUS_LABELS,
  ICU_ALERT_STATUS_LABELS,
} from '@/features/hospital-warning/department-monitor/constants/department-monitor-theme'

const props = defineProps<{
  modelValue: boolean
  detail: DepartmentDetail | null
  loading: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [visible: boolean]
  /** 点击患者，打开患者档案 */
  patientClick: [patientId: number]
  /** 点击预警条目，进入消息中心 */
  alertClick: []
  /** 查看床旁设备 */
  devicesClick: []
  /** 查看质控整改 */
  tasksClick: []
  /** 查看床位全景 */
  bedsClick: []
  /** 查看预警消息 */
  messagesClick: []
}>()

type DrawerTab = 'patients' | 'alerts' | 'devices' | 'tasks'

const activeTab = ref<DrawerTab>('patients')

watch(
  () => props.detail,
  () => {
    activeTab.value = 'patients'
  },
)

const patientCount = computed(() => props.detail?.patients.length ?? 0)
const alertCount = computed(() => props.detail?.alertItems.length ?? 0)
const deviceCount = computed(() => props.detail?.devices.length ?? 0)
const taskCount = computed(() => props.detail?.tasks.length ?? 0)

const SEVERITY_LABEL: Record<DepartmentPatientSeverity, string> = {
  critical: '危重',
  attention: '关注',
  stable: '平稳',
}

const SEVERITY_TONE: Record<DepartmentPatientSeverity, string> = {
  critical: 'tone--danger',
  attention: 'tone--warning',
  stable: 'tone--success',
}

const TASK_TONE: Record<DepartmentTaskStatus, string> = {
  pending: 'tone--danger',
  rectifying: 'tone--warning',
  reviewing: 'tone--primary',
  completed: 'tone--success',
}

const DEVICE_TONE: Record<DepartmentDeviceItem['status'], string> = {
  online: 'tone--success',
  offline: 'tone--info',
  maintenance: 'tone--warning',
}

function newsTone(patient: DepartmentPatient) {
  if (patient.news >= 7) {
    return 'tone--danger'
  }
  if (patient.news >= 4) {
    return 'tone--warning'
  }
  return 'tone--success'
}

function alertTone(alert: DepartmentAlertItem) {
  return alert.level === 'danger' ? 'tone--danger' : 'tone--warning'
}

function statusTone(task: DepartmentTask) {
  return TASK_TONE[task.status]
}
</script>

<template>
  <el-drawer
    :model-value="modelValue"
    size="min(560px, 92vw)"
    :with-header="false"
    class="dept-drawer"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <div v-loading="loading" class="drawer">
      <header class="drawer__head">
        <div class="drawer__title-box">
          <p class="drawer__eyebrow">科室监控 · 科室详情</p>
          <h2 class="drawer__title">{{ detail?.name ?? '科室详情' }}</h2>
          <p class="drawer__sub">
            {{ detail?.campus ?? '—' }} · 数据更新 {{ detail?.updatedAt ?? '—' }}
          </p>
        </div>
        <button
          type="button"
          class="drawer__close"
          aria-label="关闭"
          @click="emit('update:modelValue', false)"
        >
          <el-icon :size="16"><Close /></el-icon>
        </button>
      </header>

      <template v-if="detail">
        <section class="kpis">
          <div class="kpi">
            <span class="kpi__label">总床位</span>
            <strong class="kpi__value">{{ detail.totalBeds }}</strong>
          </div>
          <div class="kpi">
            <span class="kpi__label">在床</span>
            <strong class="kpi__value">{{ detail.occupiedBeds }}</strong>
          </div>
          <div class="kpi">
            <span class="kpi__label">占用率</span>
            <strong class="kpi__value">{{ detail.occupancyRate }}%</strong>
          </div>
          <div class="kpi">
            <span class="kpi__label">未结预警</span>
            <strong class="kpi__value kpi__value--danger">{{ detail.alerts }}</strong>
          </div>
        </section>

        <div class="usage">
          <span class="usage__fill" :style="{ width: `${detail.occupancyRate}%` }" />
        </div>

        <el-tabs v-model="activeTab" class="drawer__tabs">
          <el-tab-pane :label="`在床患者 ${patientCount}`" name="patients">
            <div class="list">
              <button
                v-for="patient in detail.patients"
                :key="patient.patientId"
                type="button"
                class="row row--link"
                @click="emit('patientClick', patient.patientId)"
              >
                <span class="row__main">
                  <strong>{{ patient.name }}</strong>
                  <span class="row__sub"> {{ patient.bedNo }} · {{ patient.diagnosis }} </span>
                </span>
                <span class="news" :class="newsTone(patient)">NEWS {{ patient.news }}</span>
                <span class="tone" :class="SEVERITY_TONE[patient.severity]">
                  {{ SEVERITY_LABEL[patient.severity] }}
                </span>
              </button>
              <p v-if="!patientCount" class="empty">该科室暂无在床患者</p>
            </div>
          </el-tab-pane>

          <el-tab-pane :label="`预警 ${alertCount}`" name="alerts">
            <div class="list">
              <button
                v-for="alert in detail.alertItems"
                :key="alert.id"
                type="button"
                class="row row--link"
                @click="emit('alertClick')"
              >
                <span class="row__time">{{ alert.occurredAt }}</span>
                <span class="row__main">
                  <strong>{{ alert.patientName }}</strong>
                  <span class="row__sub">{{ alert.alert }}</span>
                </span>
                <span class="tone" :class="alertTone(alert)">{{
                  ICU_ALERT_STATUS_LABELS[alert.status]
                }}</span>
              </button>
              <p v-if="!alertCount" class="empty">该科室暂无未结预警</p>
            </div>
          </el-tab-pane>

          <el-tab-pane :label="`设备 ${deviceCount}`" name="devices">
            <div class="list">
              <button
                v-for="device in detail.devices"
                :key="device.id"
                type="button"
                class="row row--link"
                @click="emit('devicesClick')"
              >
                <span class="row__main">
                  <strong>{{ device.name }}</strong>
                  <span class="row__sub">{{ device.code }} · {{ device.bedNo }}</span>
                </span>
                <span class="tone" :class="DEVICE_TONE[device.status]">{{
                  DEVICE_STATUS_LABELS[device.status]
                }}</span>
              </button>
              <p v-if="!deviceCount" class="empty">该科室暂无床旁设备</p>
            </div>
          </el-tab-pane>

          <el-tab-pane :label="`整改 ${taskCount}`" name="tasks">
            <div class="list">
              <button
                v-for="task in detail.tasks"
                :key="task.id"
                type="button"
                class="row row--link"
                @click="emit('tasksClick')"
              >
                <span class="row__main">
                  <strong>{{ task.title }}</strong>
                  <span class="row__sub">{{ task.owner }} · 截止 {{ task.due }}</span>
                </span>
                <span v-if="task.score !== undefined" class="score">{{ task.score }} 分</span>
                <span class="tone" :class="statusTone(task)">{{
                  DEPARTMENT_TASK_STATUS_LABELS[task.status]
                }}</span>
              </button>
              <p v-if="!taskCount" class="empty">该科室暂无整改任务</p>
            </div>
          </el-tab-pane>
        </el-tabs>

        <footer class="drawer__foot">
          <el-button size="small" @click="emit('bedsClick')">床位全景</el-button>
          <el-button size="small" @click="emit('devicesClick')">床旁设备</el-button>
          <el-button size="small" @click="emit('tasksClick')">质控整改</el-button>
          <el-button size="small" type="primary" @click="emit('messagesClick')">
            预警消息
          </el-button>
        </footer>
      </template>

      <p v-else-if="!loading" class="empty empty--page">未找到该科室的详情数据</p>
    </div>
  </el-drawer>
</template>

<style scoped lang="scss">
.drawer {
  display: flex;
  flex-direction: column;
  padding: 18px 20px 20px;
}

.drawer__head {
  display: flex;
  gap: var(--spacing-md);
  align-items: flex-start;
  justify-content: space-between;
  padding-bottom: 14px;
  border-bottom: 1px solid var(--color-border-light);
}

.drawer__title-box {
  min-width: 0;
}

.drawer__eyebrow {
  margin: 0;
  color: var(--color-primary);
  font-size: 10px;
  letter-spacing: 0.6px;
}

.drawer__title {
  margin: 4px 0 0;
  color: var(--color-text);
  font-size: var(--font-size-lg);
  font-weight: 700;
  line-height: 1.3;
}

.drawer__sub {
  margin: 4px 0 0;
  color: var(--color-text-placeholder);
  font-size: var(--font-size-xs);
}

.drawer__close {
  display: inline-flex;
  flex: none;
  align-items: center;
  justify-content: center;
  width: 28px;
  height: 28px;
  color: var(--color-text-secondary);
  background: var(--color-bg-muted);
  border: none;
  border-radius: 50%;
  cursor: pointer;
}

.drawer__close:hover {
  color: var(--color-text);
  background: var(--color-bg-hover);
}

.kpis {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: var(--spacing-sm);
  margin-top: 14px;
}

.kpi {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 9px 10px;
  background: var(--color-bg-muted);
  border-radius: var(--border-radius-base);
}

.kpi__label {
  color: var(--color-text-placeholder);
  font-size: 10px;
}

.kpi__value {
  color: var(--color-text);
  font-size: 18px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  line-height: 1.2;
}

.kpi__value--danger {
  color: var(--color-danger);
}

.usage {
  height: 4px;
  margin: 10px 0 4px;
  overflow: hidden;
  background: var(--color-bg-hover);
  border-radius: 999px;
}

.usage__fill {
  display: block;
  height: 100%;
  background: linear-gradient(90deg, var(--color-primary-light), var(--color-primary));
  border-radius: inherit;
  transition: width 0.24s ease;
}

.drawer__tabs {
  margin-top: 4px;
}

.list {
  display: flex;
  flex-direction: column;
  max-height: 46vh;
  overflow-y: auto;
}

.row {
  display: flex;
  flex-wrap: wrap;
  gap: 4px 10px;
  align-items: center;
  width: 100%;
  padding: 10px 8px;
  font: inherit;
  text-align: left;
  background: transparent;
  border: none;
  border-bottom: 1px solid var(--color-border-light);
}

.row--link {
  cursor: pointer;
  transition: background-color 0.16s ease;
}

.row--link:hover {
  background: var(--color-bg-muted);
}

.row__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.row__main strong {
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.row__sub {
  overflow: hidden;
  color: var(--color-text-placeholder);
  font-size: 10px;
  white-space: nowrap;
  text-overflow: ellipsis;
}

.row__time {
  flex: none;
  color: var(--color-text-placeholder);
  font-size: 10px;
  font-variant-numeric: tabular-nums;
}

.tone {
  flex: none;
  padding: 1px 8px;
  font-size: 10px;
  border-radius: 999px;
}

.tone--danger {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.tone--warning {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.tone--success {
  color: var(--color-success);
  background: var(--color-success-bg);
}

.tone--primary {
  color: var(--color-primary);
  background: var(--color-primary-soft);
}

.tone--info {
  color: var(--color-info);
  background: var(--color-info-bg);
}

.news {
  flex: none;
  font-size: 10px;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.score {
  flex: none;
  color: var(--color-text-secondary);
  font-size: 10px;
  font-variant-numeric: tabular-nums;
}

.empty {
  padding: 28px 8px;
  margin: 0;
  color: var(--color-text-placeholder);
  font-size: var(--font-size-xs);
  text-align: center;
}

.empty--page {
  margin-top: 40px;
}

.drawer__foot {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-sm);
  justify-content: flex-end;
  padding-top: 14px;
  margin-top: var(--spacing-md);
  border-top: 1px solid var(--color-border-light);
}

@media (width <= 720px) {
  .drawer {
    padding: 16px;
  }

  .kpis {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
</style>
