<script setup lang="ts">
import type { PendingItem } from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import DetailEmpty from '@/features/emergency-dispatch/patient-detail/components/DetailEmpty.vue'
import { formatDate } from '@/utils/format-date'

defineProps<{
  items: PendingItem[]
  loading: boolean
}>()

const LEVEL_LABELS: Record<PendingItem['level'], string> = {
  high: '紧急',
  medium: '一般',
  low: '低优先',
}
</script>

<template>
  <div v-loading="loading" class="pending-panel">
    <ul v-if="items.length > 0" class="pending-list">
      <li v-for="item in items" :key="item.id" class="pending-item">
        <span class="pending-item__dot" :class="`pending-item__dot--${item.level}`" />
        <div class="pending-item__body">
          <p class="pending-item__title">{{ item.title }}</p>
          <p class="pending-item__meta">
            {{ item.category }} · {{ item.ownerName }}
            <template v-if="item.dueAt">
              · 截止 {{ formatDate(item.dueAt, 'YYYY-MM-DD HH:mm') }}
            </template>
          </p>
        </div>
        <span class="pending-item__level" :class="`pending-item__level--${item.level}`">
          {{ LEVEL_LABELS[item.level] }}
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

.pending-item__dot--high {
  background: var(--color-danger);
}

.pending-item__dot--medium {
  background: var(--color-warning);
}

.pending-item__dot--low {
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

.pending-item__level--high {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.pending-item__level--medium {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.pending-item__level--low {
  color: var(--color-info);
  background: var(--color-info-bg);
}
</style>
