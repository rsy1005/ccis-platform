<script setup lang="ts">
import type { WarningActionKey, WarningLedgerRow } from '../types/warning-overview'
import {
  WARNING_ACTION_LABELS,
  WARNING_SEVERITY_LABELS,
  WARNING_SEVERITY_TAG_TYPES,
  WARNING_STATUS_LABELS,
  WARNING_STATUS_TONES,
} from '../constants/warning-theme'

interface Props {
  /** 台账行 */
  rows: WarningLedgerRow[]
  /** 是否加载中 */
  loading?: boolean
}

defineProps<Props>()

const emit = defineEmits<{
  rowClick: [row: WarningLedgerRow]
  action: [payload: { id: string; action: WarningActionKey }]
}>()

/** 可执行动作与后端状态机一致：待处置→确认/升级/忽略，处置中→处置或闭环 */
function availableActions(row: WarningLedgerRow): WarningActionKey[] {
  if (row.status === 'pending') {
    return ['confirm', 'escalate', 'ignore']
  }
  if (row.status === 'processing') {
    return row.handledAt ? ['close', 'escalate'] : ['process', 'escalate']
  }
  return []
}

function triggerAction(row: WarningLedgerRow, action: WarningActionKey) {
  emit('action', { id: row.id, action })
}
</script>

<template>
  <div class="ledger" :class="{ 'is-loading': loading }">
    <table class="ledger__table">
      <colgroup>
        <col style="width: 1%" />
        <col style="width: 8%" />
        <col style="width: 20%" />
        <col style="width: 26%" />
        <col style="width: 9%" />
        <col style="width: 1%" />
      </colgroup>
      <thead>
        <tr>
          <th>预警编号 / 时间</th>
          <th>等级</th>
          <th>科室 / 患者</th>
          <th>触发指标</th>
          <th>状态</th>
          <th>处置</th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="row in rows"
          :key="row.id"
          tabindex="0"
          class="ledger__row"
          @click="emit('rowClick', row)"
          @keydown.enter="emit('rowClick', row)"
        >
          <td>
            <span class="ledger__code">{{ row.id }}</span>
            <span class="ledger__time">{{ row.createdAt }}</span>
          </td>
          <td>
            <el-tag size="small" effect="plain" :type="WARNING_SEVERITY_TAG_TYPES[row.severity]">
              {{ WARNING_SEVERITY_LABELS[row.severity] }}
            </el-tag>
          </td>
          <td>
            <span class="ledger__dept">{{ row.departmentName }}</span>
            <span class="ledger__patient">{{ row.patientName }} · {{ row.owner }}</span>
          </td>
          <td>
            <span class="ledger__indicator">{{ row.indicator }}</span>
            <span class="ledger__summary">{{ row.summary }}</span>
          </td>
          <td>
            <span class="ledger__status" :class="WARNING_STATUS_TONES[row.status]">
              {{ WARNING_STATUS_LABELS[row.status] }}
            </span>
          </td>
          <td>
            <span class="ledger__actions" @click.stop>
              <el-button link type="primary" @click="emit('rowClick', row)">详情</el-button>
              <el-button
                v-for="action in availableActions(row)"
                :key="action"
                link
                :type="action === 'ignore' ? 'info' : action === 'escalate' ? 'danger' : 'primary'"
                @click="triggerAction(row, action)"
              >
                {{ WARNING_ACTION_LABELS[action] }}
              </el-button>
            </span>
          </td>
        </tr>
        <tr v-if="!rows.length">
          <td colspan="6" class="ledger__empty">当前筛选条件下暂无预警</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<style scoped lang="scss">
.ledger {
  overflow-x: auto;
}

.ledger.is-loading {
  opacity: 0.6;
  pointer-events: none;
}

.ledger__table {
  width: 100%;
  min-width: 720px;
  border-collapse: collapse;
}

.ledger__table th {
  height: 34px;
  padding: 0 var(--spacing-sm);
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
  font-weight: 500;
  text-align: left;
  white-space: nowrap;
  background: var(--color-bg-muted);
  border-bottom: 1px solid var(--color-border-light);
}

.ledger__row {
  cursor: pointer;
}

.ledger__row td {
  padding: 10px var(--spacing-sm);
  vertical-align: top;
  border-bottom: 1px solid var(--color-border-light);
}

.ledger__row:hover td,
.ledger__row:focus-visible td {
  background: var(--color-bg-muted);
}

.ledger__row:focus-visible {
  outline: 2px solid var(--color-primary-light);
  outline-offset: -2px;
}

.ledger__code {
  display: block;
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

.ledger__time,
.ledger__patient,
.ledger__summary {
  display: block;
  margin-top: 2px;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.ledger__dept {
  display: block;
  color: var(--color-text);
  font-size: var(--font-size-sm);
}

.ledger__patient {
  color: var(--color-text-secondary);
}

.ledger__indicator {
  display: block;
  color: var(--color-text);
  font-size: var(--font-size-sm);
}

.ledger__summary {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.ledger__status {
  display: inline-block;
  padding: 2px 8px;
  font-size: var(--font-size-xs);
  line-height: 1.4;
  white-space: nowrap;
  border-radius: var(--border-radius-base);
}

.ledger__status.is-danger {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.ledger__status.is-warning {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.ledger__status.is-success {
  color: var(--color-success);
  background: var(--color-success-bg);
}

.ledger__status.is-escalated {
  color: var(--chart-4);
  background: rgb(124 58 237 / 8%);
}

.ledger__status.is-muted {
  color: var(--color-text-placeholder);
  background: var(--color-bg-muted);
}

.ledger__actions {
  display: flex;
  gap: 2px;
  flex-wrap: nowrap;
  align-items: center;
}

.ledger__actions :deep(.el-button) {
  margin-left: 0;
  font-size: var(--font-size-xs);
}

.ledger__empty {
  padding: 32px 0;
  color: var(--color-text-secondary);
  font-size: var(--font-size-sm);
  text-align: center;
}
</style>
