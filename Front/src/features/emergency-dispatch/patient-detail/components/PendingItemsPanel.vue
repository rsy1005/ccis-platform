<script setup lang="ts">
import type { PatientSummaryTodoItem } from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import DetailEmpty from '@/features/emergency-dispatch/patient-detail/components/DetailEmpty.vue'
import { formatDate } from '@/utils/format-date'

defineProps<{
  /** 摘要接口 blocks.TODO：检验未回报 + 转运未完成，最多 5 条 */
  items: PatientSummaryTodoItem[]
  truncated: boolean
  loading: boolean
}>()

/** 待办原始状态码 → 中文；未知状态码原样展示。 */
const STATUS_LABELS: Record<string, string> = {
  PENDING: '待处理',
  PROCESSING: '处理中',
  COMPLETED: '已完成',
  CANCELLED: '已取消',
}

function statusLabel(status: string): string {
  return STATUS_LABELS[status] ?? status
}

function statusTone(status: string): 'red' | 'orange' | 'blue' | 'gray' {
  if (status === 'PENDING') {
    return 'orange'
  }
  if (status === 'PROCESSING') {
    return 'blue'
  }
  return 'gray'
}
</script>

<template>
  <div v-loading="loading" class="pending-panel">
    <p v-if="truncated" class="panel-hint">摘要仅返回最近 5 条待办</p>
    <ul v-if="items.length > 0" class="pending-list">
      <li v-for="item in items" :key="item.id" class="pending-item">
        <span class="pending-item__dot" :class="`pending-item__dot--${statusTone(item.status)}`" />
        <div class="pending-item__body">
          <p class="pending-item__title">{{ item.item }}</p>
          <p class="pending-item__meta">
            {{ statusLabel(item.status) }}
            <template v-if="item.dueAt">
              · 截止 {{ formatDate(item.dueAt, 'YYYY-MM-DD HH:mm') }}
            </template>
          </p>
        </div>
        <span
          class="pending-item__level"
          :class="`pending-item__level--${statusTone(item.status)}`"
        >
          {{ statusLabel(item.status) }}
        </span>
      </li>
    </ul>
    <DetailEmpty v-else-if="!loading" description="暂无未完成事项" />
  </div>
</template>

<style scoped lang="scss">
.pending-panel {
  min-height: 120px;
}

.panel-hint {
  margin: 0 0 var(--spacing-sm);
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.pending-list {
  display: grid;
  gap: var(--spacing-sm);
  margin: 0;
  padding: 0;
  list-style: none;
}

.pending-item {
  display: flex;
  align-items: center;
  gap: var(--spacing-md);
  padding: var(--spacing-md) var(--spacing-lg);
  background: var(--color-bg-muted);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.pending-item__dot {
  flex: none;
  width: 8px;
  height: 8px;
  border-radius: 50%;
}

.pending-item__dot--orange {
  background: var(--color-warning);
}

.pending-item__dot--blue {
  background: var(--color-secondary);
}

.pending-item__dot--gray {
  background: var(--color-info);
}

.pending-item__body {
  flex: 1;
  min-width: 0;
}

.pending-item__title {
  margin: 0;
  font-size: var(--font-size-base);
  font-weight: 500;
  line-height: 1.5;
  color: var(--color-text);
}

.pending-item__meta {
  margin: 2px 0 0;
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.pending-item__level {
  flex: none;
  padding: 2px 8px;
  font-size: var(--font-size-xs);
  font-weight: 500;
  border-radius: var(--border-radius-sm);
}

.pending-item__level--orange {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.pending-item__level--blue {
  color: var(--color-secondary);
  background: var(--color-primary-soft);
}

.pending-item__level--gray {
  color: var(--color-info);
  background: var(--color-info-bg);
}
</style>
