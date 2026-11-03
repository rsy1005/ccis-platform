<script setup lang="ts">
import type { DepartmentBedCard } from '@/features/hospital-warning/department-monitor/types/department-monitor'
import { OfficeBuilding } from '@element-plus/icons-vue'

defineProps<{
  cards: DepartmentBedCard[]
}>()

const emit = defineEmits<{
  /** 点击卡片右上角预警数，进入消息中心 */
  alertClick: [departmentName: string]
  /** 点击卡片任意位置，打开科室详情 */
  departmentClick: [departmentKey: string]
}>()

function openDetail(card: DepartmentBedCard) {
  emit('departmentClick', card.key)
}

function occupancyRate(card: DepartmentBedCard) {
  if (!card.totalBeds) {
    return 0
  }
  return Math.round((card.occupiedBeds / card.totalBeds) * 100)
}
</script>

<template>
  <div class="bed-card-grid">
    <article
      v-for="card in cards"
      :key="card.key"
      class="bed-card"
      role="button"
      tabindex="0"
      :aria-label="`查看${card.name}科室详情`"
      @click="openDetail(card)"
      @keydown.enter="openDetail(card)"
      @keydown.space.prevent="openDetail(card)"
    >
      <header class="bed-card__head">
        <span class="bed-card__icon">
          <el-icon :size="18"><OfficeBuilding /></el-icon>
        </span>
        <span class="bed-card__title">
          <strong class="bed-card__name">{{ card.name }}</strong>
          <span class="bed-card__campus">{{ card.campus }}</span>
        </span>
        <button
          v-if="card.alerts > 0"
          type="button"
          class="bed-card__badge"
          :title="`查看${card.name}预警消息`"
          @click.stop="emit('alertClick', card.name)"
        >
          {{ card.alerts }}
        </button>
      </header>

      <div class="bed-card__meta">
        <span
          >床位 <strong>{{ card.totalBeds }}</strong></span
        >
        <span
          >在床 <strong>{{ card.occupiedBeds }}</strong></span
        >
        <span class="bed-card__rate">{{ occupancyRate(card) }}%</span>
      </div>

      <div class="bed-card__bar">
        <span class="bed-card__fill" :style="{ width: `${occupancyRate(card)}%` }" />
      </div>

      <footer class="bed-card__foot">
        <span class="bed-card__empty"
          >空床 {{ Math.max(card.totalBeds - card.occupiedBeds, 0) }}</span
        >
        <span class="bed-card__link">科室详情 →</span>
      </footer>
    </article>
  </div>
</template>

<style scoped lang="scss">
.bed-card-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: var(--spacing-md);
  margin-bottom: var(--spacing-md);
}

.bed-card {
  padding: 12px 14px;
  cursor: pointer;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
  transition:
    border-color 0.18s ease,
    box-shadow 0.18s ease;
}

.bed-card:hover {
  border-color: var(--color-primary-light);
  box-shadow: var(--shadow-sm);
}

.bed-card:focus-visible {
  outline: 2px solid var(--color-primary-light);
  outline-offset: 2px;
}

.bed-card__head {
  display: flex;
  gap: var(--spacing-sm);
  align-items: flex-start;
}

.bed-card__icon {
  display: inline-flex;
  flex: none;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  color: var(--color-primary);
  background: var(--color-primary-soft);
  border-radius: var(--border-radius-base);
}

.bed-card__title {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.bed-card__name {
  overflow: hidden;
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
  white-space: nowrap;
  text-overflow: ellipsis;
}

.bed-card__campus {
  overflow: hidden;
  color: var(--color-text-placeholder);
  font-size: 11px;
  white-space: nowrap;
  text-overflow: ellipsis;
}

.bed-card__badge {
  display: inline-flex;
  flex: none;
  align-items: center;
  justify-content: center;
  min-width: 20px;
  height: 20px;
  padding: 0 5px;
  color: var(--color-text-inverse);
  font-size: 11px;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
  background: var(--color-danger);
  border: none;
  border-radius: 999px;
  cursor: pointer;
}

.bed-card__badge:hover {
  background: var(--color-danger);
  box-shadow: 0 0 0 3px var(--color-danger-bg);
}

.bed-card__meta {
  display: flex;
  gap: var(--spacing-md);
  align-items: center;
  margin-top: 10px;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.bed-card__meta strong {
  color: var(--color-text);
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.bed-card__rate {
  margin-left: auto;
  color: var(--color-primary);
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.bed-card__bar {
  height: 4px;
  margin-top: 8px;
  overflow: hidden;
  background: var(--color-bg-hover);
  border-radius: 999px;
}

.bed-card__fill {
  display: block;
  height: 100%;
  background: linear-gradient(90deg, var(--color-primary-light), var(--color-primary));
  border-radius: inherit;
}

.bed-card__foot {
  display: flex;
  gap: var(--spacing-sm);
  align-items: center;
  justify-content: space-between;
  padding-top: 8px;
  margin-top: 8px;
  border-top: 1px dashed var(--color-border-light);
}

.bed-card__empty {
  color: var(--color-text-placeholder);
  font-size: 10px;
}

.bed-card__link {
  color: var(--color-primary);
  font-size: 10px;
  font-weight: 600;
}

.bed-card:hover .bed-card__link {
  text-decoration: underline;
}

@media (width <= 1100px) {
  .bed-card-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (width <= 720px) {
  .bed-card-grid {
    grid-template-columns: 1fr;
  }
}
</style>
