<script setup lang="ts">
import type {
  NewsRecord,
  PatientSummaryWarningItem,
  SummaryTone,
} from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import DetailEmpty from '@/features/emergency-dispatch/patient-detail/components/DetailEmpty.vue'
import { formatDate } from '@/utils/format-date'

defineProps<{
  /** 最新 NEWS 评分，来自 /news/latest */
  news: NewsRecord | null
  /** 摘要接口 blocks.RISK：未闭环预警，最多 5 条 */
  warnings: PatientSummaryWarningItem[]
  loading: boolean
  /** NEWS 评分加载失败时置位，避免把失败显示成「暂无风险」。 */
  failed?: boolean
}>()

const NEWS_LEVEL_LABELS: Record<NewsRecord['level'], string> = {
  low: '低风险',
  medium: '中风险',
  high: '高风险',
}

const NEWS_LEVEL_TONES: Record<NewsRecord['level'], SummaryTone> = {
  low: 'green',
  medium: 'orange',
  high: 'red',
}

/** 预警严重级别原始编码 → 中文；未知编码原样展示。 */
const SEVERITY_LABELS: Record<string, string> = {
  CRITICAL: '危急',
  HIGH: '高',
  MEDIUM: '中',
  LOW: '低',
}

function severityLabel(severity: string | null): string {
  return severity ? (SEVERITY_LABELS[severity] ?? severity) : '未分级'
}

function severityTone(severity: string | null): SummaryTone {
  const level = (severity ?? '').toUpperCase()
  if (level.includes('CRITICAL') || level.includes('HIGH') || level.includes('RED')) {
    return 'red'
  }
  if (level.includes('MEDIUM') || level.includes('YELLOW')) {
    return 'orange'
  }
  return 'gray'
}
</script>

<template>
  <div v-loading="loading" class="risk-panel">
    <template v-if="news || warnings.length > 0">
      <div v-if="news" class="risk-news" :class="`risk-news--${NEWS_LEVEL_TONES[news.level]}`">
        <span class="risk-news__score">NEWS {{ news.score }} 分</span>
        <span class="risk-news__level">{{ NEWS_LEVEL_LABELS[news.level] }}</span>
        <span class="risk-news__meta">
          {{ formatDate(news.scoredAt, 'YYYY-MM-DD HH:mm') }}
          <template v-if="news.scorerName"> · {{ news.scorerName }}</template>
        </span>
      </div>

      <ul v-if="warnings.length > 0" class="risk-warning-list">
        <li
          v-for="warning in warnings"
          :key="warning.id"
          class="risk-warning"
          :class="`risk-warning--${severityTone(warning.severity)}`"
        >
          <div class="risk-warning__head">
            <span class="risk-warning__name">{{ warning.warningName || '未命名预警' }}</span>
            <span
              class="risk-warning__badge"
              :class="`risk-warning__badge--${severityTone(warning.severity)}`"
            >
              {{ severityLabel(warning.severity) }}
            </span>
            <span class="risk-warning__time">
              {{ warning.triggeredAt ? formatDate(warning.triggeredAt, 'YYYY-MM-DD HH:mm') : '—' }}
            </span>
          </div>
          <p v-if="warning.description" class="risk-warning__desc">{{ warning.description }}</p>
        </li>
      </ul>
    </template>
    <DetailEmpty
      v-else-if="!loading"
      :description="failed ? 'NEWS 评分加载失败，请稍后重试' : '暂无风险评估'"
    />
  </div>
</template>

<style scoped lang="scss">
.risk-panel {
  min-height: 120px;
}

.risk-news {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: 4px var(--spacing-md);
  padding: var(--spacing-md) var(--spacing-lg);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.risk-news--red {
  background: var(--color-danger-bg);
  border-color: var(--color-danger-bg);
}

.risk-news--orange {
  background: var(--color-warning-bg);
  border-color: var(--color-warning-bg);
}

.risk-news--green {
  background: var(--color-success-bg);
  border-color: var(--color-success-bg);
}

.risk-news__score {
  font-size: var(--font-size-lg);
  font-weight: 600;
  color: var(--color-text);
}

.risk-news--red .risk-news__level {
  color: var(--color-danger);
}

.risk-news--orange .risk-news__level {
  color: var(--color-warning);
}

.risk-news--green .risk-news__level {
  color: var(--color-success);
}

.risk-news__level {
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.risk-news__meta {
  margin-left: auto;
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.risk-warning-list {
  display: grid;
  gap: var(--spacing-sm);
  margin: var(--spacing-md) 0 0;
  padding: 0;
  list-style: none;
}

.risk-warning {
  padding: var(--spacing-md) var(--spacing-lg);
  background: var(--color-bg-muted);
  border: 1px solid var(--color-border);
  border-left-width: 3px;
  border-radius: var(--border-radius-lg);
}

.risk-warning--red {
  border-left-color: var(--color-danger);
}

.risk-warning--orange {
  border-left-color: var(--color-warning);
}

.risk-warning--gray {
  border-left-color: var(--color-info);
}

.risk-warning__head {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: 4px var(--spacing-sm);
}

.risk-warning__name {
  flex: 1;
  min-width: 0;
  font-size: var(--font-size-base);
  font-weight: 600;
  color: var(--color-text);
}

.risk-warning__badge {
  flex: none;
  padding: 2px 8px;
  font-size: var(--font-size-xs);
  font-weight: 500;
  border-radius: var(--border-radius-sm);
}

.risk-warning__badge--red {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.risk-warning__badge--orange {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.risk-warning__badge--gray {
  color: var(--color-info);
  background: var(--color-info-bg);
}

.risk-warning__time {
  flex: none;
  font-size: var(--font-size-xs);
  color: var(--color-text-placeholder);
}

.risk-warning__desc {
  margin: var(--spacing-sm) 0 0;
  font-size: var(--font-size-sm);
  line-height: 1.6;
  color: var(--color-text);
}
</style>
