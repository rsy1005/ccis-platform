<script setup lang="ts">
import type { WarningTrendPoint } from '../types/warning-overview'
import { computed } from 'vue'

interface Props {
  /** 趋势数据 */
  points: WarningTrendPoint[]
}

const props = defineProps<Props>()

const maxTotal = computed(() => Math.max(...props.points.map((point) => point.total), 1))

function totalHeight(total: number) {
  return `${Math.round((total / maxTotal.value) * 100)}%`
}

function criticalHeight(critical: number) {
  return `${Math.round((critical / maxTotal.value) * 100)}%`
}
</script>

<template>
  <div class="warning-trend">
    <ul v-if="points.length" class="warning-trend__chart">
      <li v-for="point in points" :key="point.label" class="warning-trend__col">
        <div class="warning-trend__bars">
          <el-tooltip
            :content="`新增 ${point.total} 条 · 高危 ${point.critical} 条 · 已处置 ${point.handled} 条`"
            placement="top"
          >
            <div class="warning-trend__bar-wrap">
              <span
                class="warning-trend__bar warning-trend__bar--critical"
                :style="{ height: criticalHeight(point.critical) }"
              />
              <span
                class="warning-trend__bar warning-trend__bar--total"
                :style="{ height: totalHeight(point.total) }"
              />
            </div>
          </el-tooltip>
        </div>
        <span class="warning-trend__label">{{ point.label }}</span>
        <span class="warning-trend__value">{{ point.total }}</span>
      </li>
    </ul>
    <el-empty v-else description="暂无趋势数据" :image-size="60" />

    <div class="warning-trend__legend">
      <span class="warning-trend__legend-item">
        <i class="warning-trend__dot warning-trend__dot--total" />新增预警
      </span>
      <span class="warning-trend__legend-item">
        <i class="warning-trend__dot warning-trend__dot--critical" />高危预警
      </span>
    </div>
  </div>
</template>

<style scoped>
.warning-trend__chart {
  display: flex;
  gap: var(--spacing-md);
  align-items: flex-end;
  justify-content: space-between;
  height: 200px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.warning-trend__col {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: var(--spacing-xs);
  align-items: center;
  height: 100%;
}

.warning-trend__bars {
  display: flex;
  flex: 1;
  align-items: flex-end;
  width: 100%;
}

.warning-trend__bar-wrap {
  display: flex;
  gap: 2px;
  align-items: flex-end;
  justify-content: center;
  width: 100%;
  height: 100%;
}

.warning-trend__bar {
  width: 12px;
  border-radius: var(--border-radius-sm) var(--border-radius-sm) 0 0;
  transition: height 0.25s ease;
}

.warning-trend__bar--total {
  background: var(--chart-1);
}

.warning-trend__bar--critical {
  background: var(--chart-7);
}

.warning-trend__label {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.warning-trend__value {
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--color-text);
}

.warning-trend__legend {
  display: flex;
  gap: var(--spacing-lg);
  justify-content: center;
  margin-top: var(--spacing-md);
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.warning-trend__legend-item {
  display: flex;
  gap: var(--spacing-xs);
  align-items: center;
}

.warning-trend__dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
}

.warning-trend__dot--total {
  background: var(--chart-1);
}

.warning-trend__dot--critical {
  background: var(--chart-7);
}
</style>
