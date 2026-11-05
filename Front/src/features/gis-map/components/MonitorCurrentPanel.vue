<script setup lang="ts">
import MonitorPanel from '@/features/gis-map/components/MonitorPanel.vue'

interface CurrentMetric {
  label: string
  value: string | number
}

interface SituationCategory {
  label: string
  value: string | number
  tone?: 'danger' | 'warn' | 'ok' | 'accent'
}

export type { SituationCategory }

defineProps<{
  items: CurrentMetric[]
  /** 情况类别（如 危重/关注/稳定），可选 */
  categories?: SituationCategory[]
  /** 远程会诊状态（待会诊/会诊中/已会诊），可选 */
  consultations?: SituationCategory[]
}>()
</script>

<template>
  <MonitorPanel title="当前情况">
    <div class="current-metrics">
      <div v-for="item in items" :key="item.label" class="current-metric">
        <span class="current-metric__label">{{ item.label }}</span>
        <strong class="current-metric__value">{{ item.value }}</strong>
      </div>
    </div>
    <div v-if="categories && categories.length" class="current-categories">
      <span class="current-categories__label">情况类别</span>
      <div class="current-categories__chips">
        <span
          v-for="item in categories"
          :key="item.label"
          class="current-categories__chip"
          :class="item.tone ? `is-${item.tone}` : undefined"
        >
          {{ item.label }}
          <strong>{{ item.value }}</strong>
        </span>
      </div>
    </div>
    <div v-if="consultations && consultations.length" class="current-categories">
      <span class="current-categories__label">远程会诊</span>
      <div class="current-categories__chips">
        <span
          v-for="item in consultations"
          :key="item.label"
          class="current-categories__chip"
          :class="item.tone ? `is-${item.tone}` : undefined"
        >
          {{ item.label }}
          <strong>{{ item.value }}</strong>
        </span>
      </div>
    </div>
  </MonitorPanel>
</template>

<style scoped lang="scss">
.current-metrics {
  /* 弹性拉伸：指标格均分剩余高度，面板再高也不会留白 */
  display: grid;
  flex: 1;
  grid-template-columns: repeat(2, 1fr);
  grid-auto-rows: 1fr;
  align-content: stretch;
  gap: 10px;
}

.current-metric {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 12px;
  background: var(--gis-bg-mid);
  border: 1px solid var(--gis-line);
  border-radius: 6px;
}

.current-metric__label {
  font-size: 0.92em;
  color: var(--gis-muted);
}

.current-metric__value {
  font-size: 1.54em;
  font-weight: 600;
  color: var(--gis-teal);
  font-variant-numeric: tabular-nums;
}

/* 情况类别行（固定在面板底部） */
.current-categories {
  display: flex;
  flex: none;
  align-items: center;
  gap: 8px;
  margin-top: 10px;
  padding-top: 10px;
  border-top: 1px dashed var(--gis-line);
}

.current-categories__label {
  flex: none;
  font-size: 0.85em;
  color: var(--gis-muted);
}

.current-categories__chips {
  display: flex;
  flex: 1;
  justify-content: space-between;
  gap: 6px;
}

.current-categories__chip {
  display: flex;
  flex: 1;
  flex-direction: column;
  align-items: center;
  gap: 2px;
  padding: 6px 4px;
  font-size: 0.85em;
  color: var(--gis-muted);
  text-align: center;
  white-space: nowrap;
  background: var(--gis-bg-mid);
  border: 1px solid var(--gis-line);
  /* 方块样式：与指标格一致的直角块面 */
  border-radius: 6px;

  strong {
    font-size: 1.25em;
    font-weight: 600;
    color: var(--gis-text);
    font-variant-numeric: tabular-nums;
  }

  &.is-danger strong {
    color: var(--gis-danger);
  }

  &.is-warn strong {
    color: var(--gis-warn);
  }

  &.is-ok strong {
    color: var(--gis-ok);
  }

  &.is-accent strong {
    color: var(--gis-cyan);
  }
}
</style>
