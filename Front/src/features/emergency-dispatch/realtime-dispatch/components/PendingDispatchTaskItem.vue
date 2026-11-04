<script setup lang="ts">
import type {
  PendingDispatchTask,
  StatusTone,
} from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { formatDate } from '@/utils/format-date'

defineProps<{
  task: PendingDispatchTask
  statusLabel: string
  statusTone: StatusTone
  syncLabel: string
  syncTone: 'ok' | 'warn' | 'danger' | 'muted'
}>()

const emit = defineEmits<{
  select: []
}>()
</script>

<template>
  <article
    class="pending-item"
    role="button"
    tabindex="0"
    @click="emit('select')"
    @keydown.enter="emit('select')"
    @keydown.space.prevent="emit('select')"
  >
    <div class="pending-item__head">
      <span class="pending-item__no">{{ task.taskNo }}</span>
      <span class="status-pill" :class="`status-pill--${statusTone}`">{{ statusLabel }}</span>
    </div>

    <p class="pending-item__ext">
      {{ task.extTaskNo ? `120 任务号 ${task.extTaskNo}` : '无 120 任务号' }}
    </p>
    <p class="pending-item__address">{{ task.address || '地址待补充' }}</p>
    <p class="pending-item__summary">{{ task.patientSummary || '患者信息待补充' }}</p>

    <footer class="pending-item__foot">
      <span>{{ formatDate(task.callTime, 'MM-DD HH:mm') || '—' }}</span>
      <span class="sync-tag" :class="`sync-tag--${syncTone}`">{{ syncLabel }}</span>
    </footer>
  </article>
</template>

<style scoped lang="scss">
.pending-item {
  flex: none;
  padding: 10px 12px;
  cursor: pointer;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-base);
  transition: border-color 0.18s ease;
}

.pending-item:hover,
.pending-item:focus-visible {
  border-color: var(--color-primary-light);
  outline: none;
}

.pending-item__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-sm);
  min-width: 0;
}

.pending-item__no {
  overflow: hidden;
  font-size: var(--font-size-base);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.pending-item__ext,
.pending-item__address,
.pending-item__summary {
  margin: 2px 0 0;
  overflow: hidden;
  font-size: var(--font-size-xs);
  line-height: 1.5;
  color: var(--color-text-secondary);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.pending-item__summary {
  color: var(--color-text);
}

.pending-item__foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-sm);
  margin-top: 8px;
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.status-pill {
  display: inline-flex;
  flex: none;
  align-items: center;
  padding: 3px 10px;
  font-size: var(--font-size-xs);
  font-weight: 500;
  line-height: 1.5;
  white-space: nowrap;
  border-radius: var(--border-radius-sm);
}

.status-pill--orange {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.status-pill--red {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.status-pill--blue {
  color: var(--color-secondary);
  background: var(--color-primary-soft);
}

.status-pill--gray {
  color: var(--color-info);
  background: var(--color-info-bg);
}

.status-pill--green {
  color: var(--color-success);
  background: var(--color-success-bg);
}

.sync-tag {
  flex: none;
  padding: 0 6px;
  font-size: 11px;
  line-height: 18px;
  border-radius: 4px;
}

.sync-tag--ok {
  color: var(--color-success);
  background: color-mix(in srgb, var(--color-success) 12%, transparent);
}

.sync-tag--warn {
  color: var(--color-warning);
  background: color-mix(in srgb, var(--color-warning) 14%, transparent);
}

.sync-tag--danger {
  color: var(--color-danger);
  background: color-mix(in srgb, var(--color-danger) 12%, transparent);
}

.sync-tag--muted {
  color: var(--color-text-secondary);
  background: var(--color-bg-active);
}
</style>
