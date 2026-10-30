<script setup lang="ts">
import type {
  WarningActionKey,
  WarningLedgerDetail,
  WarningLedgerRow,
} from '../types/warning-overview'
import { computed } from 'vue'
import {
  WARNING_ACTION_LABELS,
  WARNING_SEVERITY_LABELS,
  WARNING_SEVERITY_TAG_TYPES,
  WARNING_STATUS_LABELS,
  WARNING_STATUS_TONES,
} from '../constants/warning-theme'

interface Props {
  modelValue: boolean
  detail: WarningLedgerDetail | null
  loading: boolean
}

const props = defineProps<Props>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  action: [payload: { id: string; action: WarningActionKey }]
  patient: [patientId: number]
  department: [key: string]
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const VITAL_ITEMS = [
  { key: 'respiration', label: '呼吸', unit: '次/分' },
  { key: 'spo2', label: 'SpO₂', unit: '%' },
  { key: 'heartRate', label: '心率', unit: '次/分' },
  { key: 'temperature', label: '体温', unit: '℃' },
  { key: 'systolic', label: '收缩压', unit: 'mmHg' },
] as const

/** 可执行动作与台账状态机保持一致 */
function availableActions(row: WarningLedgerRow | null): WarningActionKey[] {
  if (!row) {
    return []
  }
  if (row.status === 'pending') {
    return ['confirm', 'escalate', 'ignore']
  }
  if (row.status === 'processing') {
    return row.handledAt ? ['close', 'escalate'] : ['process', 'escalate']
  }
  return []
}
</script>

<template>
  <el-dialog v-model="visible" title="预警详情" width="640px" append-to-body>
    <el-skeleton v-if="loading" :rows="6" animated />

    <div v-else-if="detail" class="warning-detail">
      <header class="warning-detail__head">
        <div>
          <h3 class="warning-detail__title">{{ detail.indicator }}</h3>
          <p class="warning-detail__code">{{ detail.id }}</p>
        </div>
        <div class="warning-detail__tags">
          <el-tag size="small" effect="plain" :type="WARNING_SEVERITY_TAG_TYPES[detail.severity]">
            {{ WARNING_SEVERITY_LABELS[detail.severity] }}
          </el-tag>
          <span class="warning-detail__status" :class="WARNING_STATUS_TONES[detail.status]">
            {{ WARNING_STATUS_LABELS[detail.status] }}
          </span>
        </div>
      </header>

      <p class="warning-detail__summary">{{ detail.summary }}</p>

      <dl class="warning-detail__grid">
        <div class="warning-detail__item">
          <dt>患者</dt>
          <dd>
            <button
              type="button"
              class="warning-detail__link"
              @click="emit('patient', detail.patientId)"
            >
              {{ detail.patientName }}
            </button>
          </dd>
        </div>
        <div class="warning-detail__item">
          <dt>科室</dt>
          <dd>
            <button
              type="button"
              class="warning-detail__link"
              @click="emit('department', detail.departmentKey)"
            >
              {{ detail.departmentName }}
            </button>
          </dd>
        </div>
        <div class="warning-detail__item">
          <dt>发生时间</dt>
          <dd>{{ detail.createdAt }}</dd>
        </div>
        <div class="warning-detail__item">
          <dt>处置人</dt>
          <dd>{{ detail.owner }}</dd>
        </div>
        <div class="warning-detail__item">
          <dt>处置完成</dt>
          <dd>{{ detail.handledAt ?? '—' }}</dd>
        </div>
        <div class="warning-detail__item">
          <dt>NEWS 评分</dt>
          <dd>{{ detail.news ?? '—' }}</dd>
        </div>
      </dl>

      <section class="warning-detail__section">
        <h4 class="warning-detail__section-title">生命体征</h4>
        <ul class="warning-detail__vitals">
          <li v-for="item in VITAL_ITEMS" :key="item.key" class="warning-detail__vital">
            <span class="warning-detail__vital-label">{{ item.label }}</span>
            <span class="warning-detail__vital-value">
              {{ detail.vitals[item.key] ?? '—' }}
              <small v-if="detail.vitals[item.key] !== null">{{ item.unit }}</small>
            </span>
          </li>
        </ul>
      </section>

      <section class="warning-detail__section">
        <h4 class="warning-detail__section-title">处置记录</h4>
        <ul class="warning-detail__timeline">
          <li
            v-for="(node, index) in detail.timeline"
            :key="`${node.time}-${index}`"
            class="warning-detail__node"
            :class="`is-${node.tone}`"
          >
            <span class="warning-detail__dot" />
            <span class="warning-detail__node-time">{{ node.time }}</span>
            <span class="warning-detail__node-text">{{ node.text }}</span>
          </li>
        </ul>
      </section>
    </div>

    <template #footer>
      <div class="warning-detail__footer">
        <el-button @click="visible = false">关闭</el-button>
        <el-button link type="primary" @click="detail && emit('patient', detail.patientId)">
          患者档案
        </el-button>
        <el-button link type="primary" @click="detail && emit('department', detail.departmentKey)">
          科室监控
        </el-button>
        <el-button
          v-for="action in availableActions(detail)"
          :key="action"
          size="small"
          :type="action === 'ignore' ? 'info' : action === 'escalate' ? 'danger' : 'primary'"
          @click="detail && emit('action', { id: detail.id, action })"
        >
          {{ WARNING_ACTION_LABELS[action] }}
        </el-button>
      </div>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.warning-detail {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
}

.warning-detail__head {
  display: flex;
  gap: var(--spacing-md);
  align-items: flex-start;
  justify-content: space-between;
}

.warning-detail__title {
  margin: 0;
  color: var(--color-text);
  font-size: 16px;
  font-weight: 600;
}

.warning-detail__code {
  margin: 4px 0 0;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
  font-variant-numeric: tabular-nums;
}

.warning-detail__tags {
  display: flex;
  gap: 6px;
  align-items: center;
}

.warning-detail__status {
  padding: 1px 8px;
  font-size: var(--font-size-xs);
  border-radius: var(--border-radius-base);
}

.warning-detail__status.is-danger {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.warning-detail__status.is-warning {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.warning-detail__status.is-success {
  color: var(--color-success);
  background: var(--color-success-bg);
}

.warning-detail__status.is-escalated {
  color: var(--chart-4);
  background: rgb(124 58 237 / 8%);
}

.warning-detail__status.is-muted {
  color: var(--color-text-placeholder);
  background: var(--color-bg-muted);
}

.warning-detail__summary {
  margin: 0;
  padding: 10px var(--spacing-md);
  color: var(--color-text);
  font-size: var(--font-size-sm);
  line-height: 1.6;
  background: var(--color-bg-muted);
  border-left: 3px solid var(--color-danger);
  border-radius: var(--border-radius-base);
}

.warning-detail__grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: var(--spacing-md);
  margin: 0;
}

.warning-detail__item dt {
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.warning-detail__item dd {
  margin: 4px 0 0;
  color: var(--color-text);
  font-size: var(--font-size-sm);
}

.warning-detail__link {
  padding: 0;
  color: var(--color-primary);
  font-size: var(--font-size-sm);
  background: transparent;
  border: none;
  cursor: pointer;
}

.warning-detail__link:hover {
  text-decoration: underline;
}

.warning-detail__section-title {
  margin: 0 0 var(--spacing-sm);
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
  font-weight: 500;
}

.warning-detail__vitals {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: var(--spacing-sm);
  margin: 0;
  padding: 0;
  list-style: none;
}

.warning-detail__vital {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 8px;
  text-align: center;
  background: var(--color-bg-muted);
  border-radius: var(--border-radius-base);
}

.warning-detail__vital-label {
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.warning-detail__vital-value {
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.warning-detail__vital-value small {
  color: var(--color-text-placeholder);
  font-size: 10px;
  font-weight: 400;
}

.warning-detail__timeline {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.warning-detail__node {
  display: grid;
  grid-template-columns: 8px 118px minmax(0, 1fr);
  gap: 8px;
  align-items: center;
  font-size: var(--font-size-xs);
}

.warning-detail__dot {
  width: 8px;
  height: 8px;
  background: var(--color-border-strong);
  border-radius: 50%;
}

.warning-detail__node.is-danger .warning-detail__dot {
  background: var(--color-danger);
}

.warning-detail__node.is-success .warning-detail__dot {
  background: var(--color-success);
}

.warning-detail__node-time {
  color: var(--color-text-placeholder);
  font-variant-numeric: tabular-nums;
}

.warning-detail__node-text {
  color: var(--color-text);
}

.warning-detail__footer {
  display: flex;
  gap: var(--spacing-sm);
  align-items: center;
  justify-content: flex-end;
}

@media (width <= 640px) {
  .warning-detail__grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .warning-detail__vitals {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}
</style>
