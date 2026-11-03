<script setup lang="ts">
import type { WarningDeptRankItem } from '../types/warning-overview'

interface Props {
  /** 科室预警排行 */
  items: WarningDeptRankItem[]
}

defineProps<Props>()

const emit = defineEmits<{
  /** 点击科室，查看该科室预警 */
  departmentClick: [key: string]
}>()
</script>

<template>
  <ol v-if="items.length" class="rank">
    <li v-for="(item, index) in items" :key="item.key" class="rank__row">
      <button
        type="button"
        class="rank__button"
        :title="`查看 ${item.name} 科室预警`"
        @click="emit('departmentClick', item.key)"
      >
        <span class="rank__no" :class="index < 3 ? `rank__no--top${index + 1}` : ''">
          {{ index + 1 }}
        </span>
        <span class="rank__text">
          <span class="rank__name">{{ item.name }}</span>
          <span class="rank__org">{{ item.organization }}</span>
        </span>
        <span class="rank__count" :class="{ 'is-zero': item.count === 0 }">
          {{ item.count }}<em>人</em>
        </span>
      </button>
    </li>
  </ol>
  <el-empty v-else description="暂无科室预警数据" :image-size="56" />
</template>

<style scoped lang="scss">
.rank {
  display: flex;
  flex-direction: column;
  gap: 6px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.rank__button {
  display: flex;
  gap: 10px;
  align-items: center;
  width: 100%;
  padding: 8px 10px;
  font: inherit;
  text-align: left;
  background: var(--color-bg-muted);
  border: 1px solid transparent;
  border-radius: var(--border-radius-base);
  cursor: pointer;
  transition:
    background-color 0.18s ease,
    border-color 0.18s ease;
}

.rank__button:hover {
  background: var(--color-primary-soft);
  border-color: var(--color-primary-light);
}

.rank__button:focus-visible {
  outline: 2px solid var(--color-primary-light);
  outline-offset: 1px;
}

.rank__no {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  justify-content: center;
  width: 20px;
  height: 20px;
  color: var(--color-text-secondary);
  font-size: 11px;
  font-weight: 700;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: 50%;
}

.rank__no--top1 {
  color: #fff;
  background: var(--chart-5);
  border-color: var(--chart-5);
}

.rank__no--top2 {
  color: #fff;
  background: var(--chart-6);
  border-color: var(--chart-6);
}

.rank__no--top3 {
  color: #fff;
  background: var(--chart-3);
  border-color: var(--chart-3);
}

.rank__text {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 0;
}

.rank__name {
  overflow: hidden;
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
  white-space: nowrap;
  text-overflow: ellipsis;
}

.rank__org {
  overflow: hidden;
  color: var(--color-text-placeholder);
  font-size: 10px;
  white-space: nowrap;
  text-overflow: ellipsis;
}

.rank__count {
  flex: 0 0 auto;
  color: var(--color-danger);
  font-size: var(--font-size-base);
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}

.rank__count.is-zero {
  color: var(--color-text-placeholder);
}

.rank__count em {
  margin-left: 1px;
  color: var(--color-text-secondary);
  font-size: 10px;
  font-style: normal;
  font-weight: 400;
}
</style>
