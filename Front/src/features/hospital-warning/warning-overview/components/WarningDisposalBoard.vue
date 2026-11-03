<script setup lang="ts">
import type {
  WarningDisposalPatient,
  WarningDisposalStage,
  WarningDisposalStageKey,
} from '../types/warning-overview'
import { computed, ref } from 'vue'

interface Props {
  /** 处置阶段 */
  stages: WarningDisposalStage[]
  /** 已按筛选条件过滤的患者 */
  patients: WarningDisposalPatient[]
}

const props = defineProps<Props>()

const emit = defineEmits<{
  /** 打开患者详情 */
  patientClick: [patientId: number]
  /** 打开科室预警 */
  departmentClick: [key: string]
  /** 查看全部预警消息 */
  messagesClick: []
}>()

/** 当前选中的阶段，null 表示全部 */
const activeStage = ref<WarningDisposalStageKey | null>(null)

const visiblePatients = computed(() =>
  activeStage.value
    ? props.patients.filter((item) => item.stage === activeStage.value)
    : props.patients,
)

function selectStage(key: WarningDisposalStageKey) {
  activeStage.value = activeStage.value === key ? null : key
}

function newsTone(news: number | null) {
  if (news === null) {
    return 'is-empty'
  }
  if (news >= 7) {
    return 'is-danger'
  }
  if (news >= 5) {
    return 'is-warning'
  }
  return ''
}

function formatVital(value: number | null, digits = 0) {
  return value === null ? '—' : value.toFixed(digits)
}
</script>

<template>
  <div class="disposal">
    <ul class="disposal__stages">
      <li v-for="stage in stages" :key="stage.key" class="disposal__stage">
        <button
          type="button"
          class="disposal__stage-btn"
          :class="[`is-${stage.tone}`, { 'is-active': activeStage === stage.key }]"
          @click="selectStage(stage.key)"
        >
          <span class="disposal__stage-text">
            <span class="disposal__stage-name">{{ stage.name }}</span>
            <span class="disposal__stage-hint">{{ stage.hint }}</span>
          </span>
          <span class="disposal__stage-side">
            <span class="disposal__stage-count">{{ stage.count }}</span>
            <span class="disposal__badge" :class="`is-${stage.tone}`">
              {{ stage.badge }}
            </span>
          </span>
        </button>
      </li>
    </ul>

    <div class="disposal__patients">
      <header class="disposal__patients-head">
        <span>
          共 <strong>{{ visiblePatients.length }}</strong> 人
          <em v-if="activeStage" class="disposal__filter-hint">· 已筛选阶段</em>
        </span>
        <el-button link type="primary" @click="emit('messagesClick')"> 全部预警 → </el-button>
      </header>

      <ul class="disposal__list">
        <li
          v-for="patient in visiblePatients"
          :key="patient.id"
          class="disposal__card"
          @click="emit('patientClick', patient.patientId)"
        >
          <header class="disposal__card-head">
            <button
              type="button"
              class="disposal__dept"
              @click.stop="emit('departmentClick', patient.departmentKey)"
            >
              {{ patient.departmentName }}
            </button>
            <button
              type="button"
              class="disposal__name"
              @click.stop="emit('patientClick', patient.patientId)"
            >
              {{ patient.name }}
            </button>
            <span class="disposal__status">{{ patient.status }}</span>
          </header>

          <div class="disposal__news">
            <span class="disposal__news-label">NEWS</span>
            <strong class="disposal__news-score" :class="newsTone(patient.news)">
              {{ patient.news ?? '—' }}
            </strong>
            <span class="disposal__news-hint">
              {{ patient.news === null ? '待测评' : '风险评分' }}
            </span>
          </div>

          <dl class="disposal__vitals">
            <div class="disposal__vital">
              <dt>呼吸</dt>
              <dd>{{ formatVital(patient.vitals.respiration) }}</dd>
              <small>次/分</small>
            </div>
            <div class="disposal__vital">
              <dt>血氧</dt>
              <dd>{{ formatVital(patient.vitals.spo2) }}</dd>
              <small>%</small>
            </div>
            <div class="disposal__vital">
              <dt>心率</dt>
              <dd>{{ formatVital(patient.vitals.heartRate) }}</dd>
              <small>次/分</small>
            </div>
            <div class="disposal__vital">
              <dt>体温</dt>
              <dd>{{ formatVital(patient.vitals.temperature, 1) }}</dd>
              <small>°C</small>
            </div>
            <div class="disposal__vital">
              <dt>收缩压</dt>
              <dd>{{ formatVital(patient.vitals.systolic) }}</dd>
              <small>mmHg</small>
            </div>
          </dl>
        </li>
      </ul>

      <p v-if="!visiblePatients.length" class="disposal__empty">当前阶段暂无患者</p>
    </div>
  </div>
</template>

<style scoped lang="scss">
.disposal {
  display: grid;
  grid-template-columns: minmax(0, 0.85fr) minmax(0, 1.3fr);
  gap: 10px;
}

.disposal__stages {
  display: flex;
  flex-direction: column;
  gap: 6px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.disposal__stage {
  position: relative;
}

.disposal__stage-btn {
  display: flex;
  gap: 8px;
  align-items: center;
  justify-content: space-between;
  width: 100%;
  padding: 9px 10px;
  font: inherit;
  text-align: left;
  background: var(--color-bg-muted);
  border: 1px solid transparent;
  border-left: 3px solid var(--color-border-strong);
  border-radius: var(--border-radius-base);
  cursor: pointer;
  transition:
    background-color 0.18s ease,
    border-color 0.18s ease;
}

.disposal__stage-btn.is-danger {
  border-left-color: var(--color-danger);
}

.disposal__stage-btn.is-warning {
  border-left-color: var(--color-warning);
}

.disposal__stage-btn.is-primary {
  border-left-color: var(--color-primary);
}

.disposal__stage-btn.is-success {
  border-left-color: var(--color-success);
}

.disposal__stage-btn:hover,
.disposal__stage-btn.is-active {
  background: var(--color-primary-soft);
  border-color: var(--color-primary-light);
}

.disposal__stage-btn:focus-visible {
  outline: 2px solid var(--color-primary-light);
  outline-offset: 1px;
}

.disposal__stage-text {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.disposal__stage-name {
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.disposal__stage-hint {
  overflow: hidden;
  color: var(--color-text-placeholder);
  font-size: 10px;
  white-space: nowrap;
  text-overflow: ellipsis;
}

.disposal__stage-side {
  display: flex;
  flex: 0 0 auto;
  flex-direction: column;
  gap: 2px;
  align-items: flex-end;
}

.disposal__stage-count {
  color: var(--color-text);
  font-size: 20px;
  font-weight: 700;
  line-height: 1;
  font-variant-numeric: tabular-nums;
}

.disposal__badge {
  display: inline-block;
  padding: 1px 6px;
  font-size: 10px;
  border-radius: 999px;
}

.disposal__badge.is-danger {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.disposal__badge.is-warning {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.disposal__badge.is-primary {
  color: var(--color-primary);
  background: var(--color-primary-soft);
}

.disposal__badge.is-success {
  color: var(--color-success);
  background: var(--color-success-bg);
}

.disposal__patients {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
}

.disposal__patients-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 2px;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.disposal__filter-hint {
  color: var(--color-primary);
  font-style: normal;
}

.disposal__list {
  display: flex;
  flex-direction: column;
  gap: 6px;
  max-height: 306px;
  margin: 0;
  padding: 0 2px 0 0;
  overflow-y: auto;
  list-style: none;
}

.disposal__card {
  padding: 8px 10px;
  cursor: pointer;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-base);
  transition:
    background-color 0.18s ease,
    border-color 0.18s ease;
}

.disposal__card:hover {
  background: var(--color-bg-active);
  border-color: var(--color-primary-light);
}

.disposal__card-head {
  display: flex;
  gap: 6px;
  align-items: center;
}

.disposal__dept {
  padding: 1px 6px;
  overflow: hidden;
  color: var(--color-text-secondary);
  font: inherit;
  font-size: 10px;
  white-space: nowrap;
  text-overflow: ellipsis;
  background: var(--color-bg-muted);
  border: 1px solid var(--color-border);
  border-radius: 999px;
  cursor: pointer;
}

.disposal__dept:hover {
  color: var(--color-primary);
  border-color: var(--color-primary-light);
}

.disposal__name {
  padding: 0;
  color: var(--color-text);
  font: inherit;
  font-size: var(--font-size-sm);
  font-weight: 600;
  background: none;
  border: none;
  cursor: pointer;
}

.disposal__name:hover {
  color: var(--color-primary);
  text-decoration: underline;
}

.disposal__status {
  margin-left: auto;
  padding: 1px 7px;
  color: var(--color-text-secondary);
  font-size: 10px;
  white-space: nowrap;
  background: var(--color-bg-muted);
  border-radius: 999px;
}

.disposal__news {
  display: flex;
  gap: 6px;
  align-items: baseline;
  margin-top: 4px;
}

.disposal__news-label {
  color: var(--color-text-placeholder);
  font-size: 10px;
  letter-spacing: 0.4px;
}

.disposal__news-score {
  color: var(--color-warning);
  font-size: 18px;
  line-height: 1.1;
  font-variant-numeric: tabular-nums;
}

.disposal__news-score.is-danger {
  color: var(--color-danger);
}

.disposal__news-score.is-empty {
  color: var(--color-text-placeholder);
}

.disposal__news-hint {
  color: var(--color-text-placeholder);
  font-size: 10px;
}

.disposal__vitals {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 2px;
  margin: 4px 0 0;
}

.disposal__vital {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
}

.disposal__vital dt {
  color: var(--color-text-placeholder);
  font-size: 10px;
}

.disposal__vital dd {
  margin: 0;
  color: var(--color-text);
  font-size: var(--font-size-xs);
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.disposal__vital small {
  color: var(--color-text-placeholder);
  font-size: 9px;
}

.disposal__empty {
  margin: 0;
  padding: 24px 0;
  color: var(--color-text-placeholder);
  font-size: var(--font-size-xs);
  text-align: center;
}

@media (width <= 520px) {
  .disposal {
    grid-template-columns: 1fr;
  }

  .disposal__list {
    max-height: none;
  }
}
</style>
