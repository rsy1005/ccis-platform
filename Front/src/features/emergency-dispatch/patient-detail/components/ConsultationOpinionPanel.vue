<script setup lang="ts">
import type { PatientSummaryOpinionItem } from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import DetailEmpty from '@/features/emergency-dispatch/patient-detail/components/DetailEmpty.vue'
import { formatDate } from '@/utils/format-date'

defineProps<{
  /** 摘要接口 blocks.OPINION，最多 5 条 */
  opinions: PatientSummaryOpinionItem[]
  truncated: boolean
  loading: boolean
}>()
</script>

<template>
  <div v-loading="loading" class="opinion-panel">
    <p v-if="truncated" class="panel-hint">摘要仅返回最近 5 条会诊意见</p>
    <ul v-if="opinions.length > 0" class="opinion-list">
      <li v-for="opinion in opinions" :key="opinion.id" class="opinion-card">
        <div class="opinion-card__head">
          <span class="opinion-card__expert">{{ opinion.recorderName || '会诊记录' }}</span>
          <span class="opinion-card__time">
            {{ opinion.recordedAt ? formatDate(opinion.recordedAt, 'YYYY-MM-DD HH:mm') : '—' }}
          </span>
        </div>
        <p class="opinion-card__content">{{ opinion.content }}</p>
      </li>
    </ul>
    <DetailEmpty v-else-if="!loading" description="暂无会诊意见" />
  </div>
</template>

<style scoped lang="scss">
.opinion-panel {
  min-height: 120px;
}

.panel-hint {
  margin: 0 0 var(--spacing-sm);
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.opinion-list {
  display: grid;
  gap: var(--spacing-md);
  margin: 0;
  padding: 0;
  list-style: none;
}

.opinion-card {
  padding: var(--spacing-lg);
  background: var(--color-bg-muted);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.opinion-card__head {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: 4px var(--spacing-md);
}

.opinion-card__expert {
  flex: 1;
  min-width: 0;
  font-size: var(--font-size-base);
  font-weight: 600;
  color: var(--color-text);
}

.opinion-card__time {
  flex: none;
  font-size: var(--font-size-xs);
  color: var(--color-text-placeholder);
}

.opinion-card__content {
  margin: var(--spacing-sm) 0 0;
  font-size: var(--font-size-sm);
  line-height: 1.6;
  color: var(--color-text);
}
</style>
