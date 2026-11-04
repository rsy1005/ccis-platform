<script setup lang="ts">
import type {
  NewsRecord,
  PatientScore,
  SummaryTone,
} from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import DetailEmpty from '@/features/emergency-dispatch/patient-detail/components/DetailEmpty.vue'
import { formatDate } from '@/utils/format-date'

defineProps<{
  scores: PatientScore[]
  news: NewsRecord | null
  loading: boolean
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

function scoreTone(level: string): SummaryTone {
  if (level.includes('高')) {
    return 'red'
  }
  if (level.includes('中')) {
    return 'orange'
  }
  return 'gray'
}
</script>

<template>
  <div v-loading="loading" class="risk-panel">
    <template v-if="news || scores.length > 0">
      <div v-if="news" class="risk-news" :class="`risk-news--${NEWS_LEVEL_TONES[news.level]}`">
        <span class="risk-news__score">NEWS {{ news.score }} 分</span>
        <span class="risk-news__level">{{ NEWS_LEVEL_LABELS[news.level] }}</span>
        <span class="risk-news__meta">
          {{ formatDate(news.scoredAt, 'YYYY-MM-DD HH:mm') }}
          <template v-if="news.scorerName"> · {{ news.scorerName }}</template>
        </span>
      </div>

      <div v-if="scores.length > 0" class="risk-grid">
        <div
          v-for="score in scores"
          :key="score.id"
          class="risk-card"
          :class="`risk-card--${scoreTone(score.level)}`"
        >
          <p class="risk-card__name">{{ score.itemName }}</p>
          <p class="risk-card__result">{{ score.score }} · {{ score.level }}</p>
          <p class="risk-card__meta">
            {{ formatDate(score.scoredAt, 'YYYY-MM-DD HH:mm') }} · {{ score.scorerName }}
          </p>
        </div>
      </div>
    </template>
    <DetailEmpty v-else-if="!loading" description="暂无风险评估" />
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

.risk-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: var(--spacing-md);
  margin-top: var(--spacing-md);
}

.risk-card {
  padding: var(--spacing-md) var(--spacing-lg);
  background: var(--color-bg-muted);
  border: 1px solid var(--color-border);
  border-left-width: 3px;
  border-radius: var(--border-radius-lg);
}

.risk-card--red {
  border-left-color: var(--color-danger);
}

.risk-card--orange {
  border-left-color: var(--color-warning);
}

.risk-card--gray {
  border-left-color: var(--color-info);
}

.risk-card__name {
  margin: 0;
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.risk-card__result {
  margin: 6px 0 0;
  font-size: var(--font-size-base);
  font-weight: 600;
  color: var(--color-text);
}

.risk-card__meta {
  margin: 6px 0 0;
  font-size: var(--font-size-xs);
  color: var(--color-text-placeholder);
}

@media (width <= 1100px) {
  .risk-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (width <= 900px) {
  .risk-grid {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
