<script setup lang="ts">
import type { WarningAnalysisCategory } from '../types/warning-overview'

interface Props {
  /** 每日筛查分析类别 */
  items: WarningAnalysisCategory[]
}

defineProps<Props>()

const emit = defineEmits<{
  /** 查看预警消息 */
  messagesClick: []
}>()
</script>

<template>
  <div class="analysis">
    <ul class="analysis__grid">
      <li
        v-for="item in items"
        :key="item.key"
        class="analysis__item"
        :class="`analysis__item--${item.tone}`"
      >
        <span class="analysis__name">{{ item.name }}</span>
        <div class="analysis__stats">
          <span class="analysis__stat">
            <em class="analysis__num">{{ item.patients }}</em>
            <span class="analysis__label">预警人数</span>
          </span>
          <span class="analysis__stat">
            <em class="analysis__num" :class="{ 'is-pending': item.pending > 0 }">
              {{ item.pending }}
            </em>
            <span class="analysis__label">待处置数</span>
          </span>
        </div>
      </li>
    </ul>
    <div class="analysis__foot">
      <el-button link type="primary" @click="emit('messagesClick')"> 查看预警消息 → </el-button>
    </div>
  </div>
</template>

<style scoped lang="scss">
.analysis {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.analysis__grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 8px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.analysis__item {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 10px 12px;
  background: var(--color-bg-muted);
  border-radius: var(--border-radius-base);
  border-left: 3px solid var(--color-border-strong);
}

.analysis__item--danger {
  border-left-color: var(--color-danger);
}

.analysis__item--warning {
  border-left-color: var(--color-warning);
}

.analysis__item--primary {
  border-left-color: var(--color-primary);
}

.analysis__item--info {
  border-left-color: var(--color-info);
}

.analysis__name {
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.analysis__stats {
  display: flex;
  gap: var(--spacing-lg);
}

.analysis__stat {
  display: flex;
  flex-direction: column;
  gap: 1px;
}

.analysis__num {
  color: var(--color-text);
  font-size: 20px;
  font-style: normal;
  font-weight: 700;
  line-height: 1.1;
  font-variant-numeric: tabular-nums;
}

.analysis__num.is-pending {
  color: var(--color-danger);
}

.analysis__label {
  color: var(--color-text-placeholder);
  font-size: 10px;
}

.analysis__foot {
  display: flex;
  justify-content: flex-end;
}

@media (width <= 560px) {
  .analysis__grid {
    grid-template-columns: 1fr;
  }
}
</style>
