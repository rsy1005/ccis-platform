<script setup lang="ts">
import type {
  CameraFeed,
  DepartmentAlertItem,
  DepartmentDetail,
  DepartmentPatient,
  DepartmentPatientSeverity,
  DepartmentTask,
  DepartmentTaskStatus,
} from '@/features/hospital-warning/department-monitor/types/department-monitor'
import {
  DEPARTMENT_TASK_STATUS_LABELS,
  ICU_ALERT_STATUS_LABELS,
} from '@/features/hospital-warning/department-monitor/constants/department-monitor-theme'

defineProps<{
  camera: CameraFeed
  detail: DepartmentDetail | null
  loading: boolean
}>()

const emit = defineEmits<{
  /** 点击识别事件，进入预警消息 */
  messagesClick: []
  /** 点击科室预警条目，进入消息中心 */
  alertClick: []
  /** 点击患者，打开患者档案 */
  patientClick: [patientId: number]
  /** 点击整改任务，进入质控整改看板 */
  taskClick: []
  /** 查看床位全景 */
  bedsClick: []
  /** 查看质控整改看板 */
  qualityClick: []
}>()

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
  <div v-loading="loading" class="link-panels">
    <section class="panel">
      <header class="panel__head">
        <h2 class="panel__title">识别事件</h2>
        <button type="button" class="panel__link" @click="emit('messagesClick')">预警消息 →</button>
      </header>
      <div class="panel__body">
        <button
          v-for="event in camera.events"
          :key="event.id"
          type="button"
          class="row"
          @click="emit('messagesClick')"
        >
          <span class="row__time">{{ event.time }}</span>
          <span class="row__main">{{ event.label }}</span>
          <span class="tone" :class="`tone--${event.level}`">
            {{ event.level === 'danger' ? '异常' : event.level === 'warning' ? '关注' : '正常' }}
          </span>
        </button>
        <p v-if="!camera.events.length" class="empty">该机位今日暂无识别事件</p>
      </div>
    </section>

    <section class="panel">
      <header class="panel__head">
        <h2 class="panel__title">科室预警</h2>
        <button type="button" class="panel__link" @click="emit('alertClick')">消息中心 →</button>
      </header>
      <div class="panel__body">
        <button
          v-for="alert in detail?.alertItems ?? []"
          :key="alert.id"
          type="button"
          class="row"
          @click="emit('alertClick')"
        >
          <span class="row__time">{{ alert.occurredAt }}</span>
          <span class="row__main">
            <strong>{{ alert.patientName }}</strong> · {{ alert.alert }}
          </span>
          <span class="tone" :class="alertTone(alert)">{{
            ICU_ALERT_STATUS_LABELS[alert.status]
          }}</span>
        </button>
        <p v-if="!detail?.alertItems.length" class="empty">该科室暂无未结预警</p>
      </div>
    </section>

    <section class="panel">
      <header class="panel__head">
        <h2 class="panel__title">在床患者</h2>
        <button type="button" class="panel__link" @click="emit('bedsClick')">床位全景 →</button>
      </header>
      <div class="panel__body">
        <button
          v-for="patient in detail?.patients ?? []"
          :key="patient.patientId"
          type="button"
          class="row"
          @click="emit('patientClick', patient.patientId)"
        >
          <span class="row__main">
            <strong>{{ patient.name }}</strong>
            <span class="row__sub"> · {{ patient.bedNo }} · {{ patient.diagnosis }}</span>
          </span>
          <span class="news" :class="newsTone(patient)">NEWS {{ patient.news }}</span>
          <span class="tone" :class="SEVERITY_TONE[patient.severity]">
            {{ SEVERITY_LABEL[patient.severity] }}
          </span>
        </button>
        <p v-if="!detail?.patients.length" class="empty">该科室暂无在床患者</p>
      </div>
    </section>

    <section class="panel">
      <header class="panel__head">
        <h2 class="panel__title">整改任务</h2>
        <button type="button" class="panel__link" @click="emit('qualityClick')">质控整改 →</button>
      </header>
      <div class="panel__body">
        <button
          v-for="task in detail?.tasks ?? []"
          :key="task.id"
          type="button"
          class="row"
          @click="emit('taskClick')"
        >
          <span class="row__main">{{ task.title }}</span>
          <span class="row__sub">{{ task.owner }} · {{ task.due }}</span>
          <span class="tone" :class="statusTone(task)">{{
            DEPARTMENT_TASK_STATUS_LABELS[task.status]
          }}</span>
        </button>
        <p v-if="!detail?.tasks.length" class="empty">该科室暂无整改任务</p>
      </div>
    </section>
  </div>
</template>

<style scoped lang="scss">
.link-panels {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: var(--spacing-md);
}

.panel {
  display: flex;
  flex-direction: column;
  min-width: 0;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.panel__head {
  display: flex;
  gap: var(--spacing-sm);
  align-items: center;
  justify-content: space-between;
  padding: 12px 14px;
  border-bottom: 1px solid var(--color-border-light);
}

.panel__title {
  margin: 0;
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.panel__link {
  padding: 0;
  color: var(--color-primary);
  font: inherit;
  font-size: 11px;
  background: transparent;
  border: none;
  cursor: pointer;
}

.panel__link:hover {
  text-decoration: underline;
}

.panel__body {
  display: flex;
  flex-direction: column;
  padding: 4px 0;
}

.row {
  display: flex;
  flex-wrap: wrap;
  gap: 4px 8px;
  align-items: center;
  width: 100%;
  padding: 9px 14px;
  font: inherit;
  text-align: left;
  background: transparent;
  border: none;
  cursor: pointer;
  transition: background-color 0.16s ease;
}

.row:hover {
  background: var(--color-bg-muted);
}

.row__time {
  flex: none;
  color: var(--color-text-placeholder);
  font-size: 10px;
  font-variant-numeric: tabular-nums;
}

.row__main {
  flex: 1;
  min-width: 0;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
  line-height: 1.5;
}

.row__main strong {
  color: var(--color-text);
  font-weight: 600;
}

.row__sub {
  flex-basis: 100%;
  color: var(--color-text-placeholder);
  font-size: 10px;
}

.tone {
  flex: none;
  padding: 1px 7px;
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

.empty {
  padding: 20px 14px;
  margin: 0;
  color: var(--color-text-placeholder);
  font-size: var(--font-size-xs);
  text-align: center;
}

@media (width <= 1200px) {
  .link-panels {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (width <= 720px) {
  .link-panels {
    grid-template-columns: 1fr;
  }
}
</style>
