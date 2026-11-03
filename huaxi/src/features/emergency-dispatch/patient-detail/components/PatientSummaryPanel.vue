<script setup lang="ts">
import type {
  SummaryDimension,
  SummaryDimensionKey,
} from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import { computed, ref, watch } from 'vue'

const props = defineProps<{
  dimensions: SummaryDimension[]
  loading?: boolean
}>()

const emit = defineEmits<{
  (e: 'locate', tab: string): void
}>()

/** 已展开来源的维度 */
const expandedKeys = ref(new Set<SummaryDimensionKey>())

const totalSources = computed(() =>
  props.dimensions.reduce((sum, dimension) => sum + dimension.sources.length, 0),
)

const allExpanded = computed(
  () =>
    props.dimensions.length > 0 &&
    props.dimensions.every(
      (dimension) => dimension.sources.length === 0 || expandedKeys.value.has(dimension.key),
    ),
)

// 数据刷新后清理失效的展开状态，避免残留
watch(
  () => props.dimensions,
  (dimensions) => {
    const validKeys = new Set(dimensions.map((dimension) => dimension.key))
    for (const key of Array.from(expandedKeys.value)) {
      if (!validKeys.has(key)) {
        expandedKeys.value.delete(key)
      }
    }
  },
  { immediate: true },
)

function isExpanded(key: SummaryDimensionKey) {
  return expandedKeys.value.has(key)
}

function toggle(key: SummaryDimensionKey) {
  if (expandedKeys.value.has(key)) {
    expandedKeys.value.delete(key)
  } else {
    expandedKeys.value.add(key)
  }
}

function toggleAll() {
  if (allExpanded.value) {
    expandedKeys.value.clear()
    return
  }
  for (const dimension of props.dimensions) {
    if (dimension.sources.length > 0) {
      expandedKeys.value.add(dimension.key)
    }
  }
}

function locate(dimension: SummaryDimension) {
  if (dimension.sourceTab) {
    emit('locate', dimension.sourceTab)
  }
}
</script>

<template>
  <div v-loading="loading" class="summary-panel">
    <header class="summary-panel__head">
      <h2 class="summary-panel__title">病情摘要</h2>
      <button
        v-if="totalSources > 0"
        type="button"
        class="summary-panel__toggle"
        @click="toggleAll"
      >
        {{ allExpanded ? '收起全部来源' : '展开全部来源' }}
      </button>
    </header>

    <p v-if="!loading && dimensions.length === 0" class="summary-panel__empty">暂无摘要数据</p>

    <ul v-else class="summary-list">
      <li v-for="dimension in dimensions" :key="dimension.key" class="summary-row">
        <div class="summary-row__main">
          <span class="summary-row__dot" :class="`summary-row__dot--${dimension.tone}`" />
          <span class="summary-row__title">{{ dimension.title }}</span>
          <span class="summary-row__count">{{ dimension.count }}</span>
          <span class="summary-row__headline">{{ dimension.headline }}</span>
          <span class="summary-row__meta">{{ dimension.meta }}</span>
          <button
            v-if="dimension.sources.length > 0"
            type="button"
            class="summary-row__source-btn"
            :aria-expanded="isExpanded(dimension.key)"
            @click="toggle(dimension.key)"
          >
            {{ isExpanded(dimension.key) ? '收起来源' : `来源 ${dimension.sources.length}` }}
          </button>
        </div>

        <div v-if="isExpanded(dimension.key)" class="summary-row__sources">
          <div v-for="source in dimension.sources" :key="source.id" class="summary-source">
            <span v-if="source.at" class="summary-source__time">{{ source.at }}</span>
            <span class="summary-source__tag">{{ source.tag }}</span>
            <span class="summary-source__text">{{ source.text }}</span>
            <span v-if="source.actor" class="summary-source__actor">{{ source.actor }}</span>
          </div>
          <el-button
            v-if="dimension.sourceTab"
            link
            type="primary"
            size="small"
            class="summary-row__locate"
            @click="locate(dimension)"
          >
            前往查看
          </el-button>
        </div>
      </li>
    </ul>
  </div>
</template>

<style scoped lang="scss">
.summary-panel {
  padding: var(--spacing-md) var(--spacing-lg) var(--spacing-sm);
  background: var(--color-bg-muted);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.summary-panel__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-md);
}

.summary-panel__title {
  position: relative;
  padding-left: 12px;
  margin: 0;
  font-size: var(--font-size-lg);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.summary-panel__title::before {
  position: absolute;
  top: 50%;
  left: 0;
  width: 3px;
  height: 16px;
  background: var(--color-primary);
  border-radius: 2px;
  transform: translateY(-50%);
  content: '';
}

.summary-panel__toggle {
  padding: 3px 10px;
  font-size: var(--font-size-xs);
  color: var(--color-secondary);
  cursor: pointer;
  background: var(--color-primary-soft);
  border: none;
  border-radius: var(--border-radius-sm);
}

.summary-panel__toggle:hover {
  color: var(--color-primary);
}

.summary-panel__empty {
  margin: var(--spacing-md) 0;
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.summary-list {
  margin: 0;
  padding: 0;
  list-style: none;
}

.summary-row {
  padding: var(--spacing-md) 0;
}

.summary-row + .summary-row {
  border-top: 1px solid var(--color-border);
}

.summary-row__main {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: 4px var(--spacing-sm);
}

.summary-row__dot {
  flex: none;
  align-self: center;
  width: 7px;
  height: 7px;
  border-radius: 50%;
}

.summary-row__dot--red {
  background: var(--color-danger);
}

.summary-row__dot--orange {
  background: var(--color-warning);
}

.summary-row__dot--blue {
  background: var(--color-secondary);
}

.summary-row__dot--green {
  background: var(--color-success);
}

.summary-row__dot--gray {
  background: var(--color-info);
}

.summary-row__title {
  flex: none;
  min-width: 64px;
  font-size: var(--font-size-base);
  font-weight: 600;
  color: var(--color-text);
}

.summary-row__count {
  flex: none;
  padding: 0 7px;
  font-size: var(--font-size-xs);
  line-height: 1.6;
  color: var(--color-text-secondary);
  background: var(--color-bg-active);
  border-radius: 9px;
}

.summary-row__headline {
  display: -webkit-box;
  flex: 1;
  min-width: 220px;
  overflow: hidden;
  font-size: var(--font-size-sm);
  line-height: 1.6;
  color: var(--color-text);
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.summary-row__meta {
  flex: none;
  font-size: var(--font-size-xs);
  color: var(--color-text-placeholder);
}

.summary-row__source-btn {
  flex: none;
  padding: 0;
  font-size: var(--font-size-xs);
  color: var(--color-secondary);
  cursor: pointer;
  background: none;
  border: none;
}

.summary-row__source-btn:hover {
  color: var(--color-primary);
}

.summary-row__sources {
  padding: 6px 0 0 15px;
  margin-top: 6px;
  border-left: 2px solid var(--color-border);
}

.summary-source {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: 2px var(--spacing-sm);
  padding: 4px 0;
}

.summary-source__time {
  flex: none;
  font-size: var(--font-size-xs);
  color: var(--color-text-placeholder);
}

.summary-source__tag {
  flex: none;
  padding: 0 6px;
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
  background: var(--color-bg-active);
  border-radius: var(--border-radius-sm);
}

.summary-source__text {
  flex: 1;
  min-width: 200px;
  font-size: var(--font-size-xs);
  line-height: 1.6;
  color: var(--color-text);
}

.summary-source__actor {
  flex: none;
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.summary-row__locate {
  margin-top: var(--spacing-xs);
}

@media (width <= 900px) {
  .summary-row__headline {
    flex-basis: 100%;
    min-width: 0;
  }
}
</style>
