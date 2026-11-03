<script setup lang="ts">
import type { GrassrootsRecordItem } from '@/shared/api/grassroots-monitor-api'
import { formatDate } from '@/utils/format-date'

withDefaults(
  defineProps<{
    items: GrassrootsRecordItem[]
    emptyText?: string
  }>(),
  {
    emptyText: '暂无记录',
  },
)

function timeText(item: GrassrootsRecordItem) {
  return formatDate(item.time, 'MM-DD HH:mm')
}
</script>

<template>
  <ul v-if="items.length > 0" class="gr-records">
    <li v-for="item in items" :key="item.id" class="gr-records__item">
      <span class="gr-records__time">{{ timeText(item) }}</span>
      <span class="gr-records__content">
        {{ item.content }}
        <em v-if="item.operator" class="gr-records__operator">{{ item.operator }}</em>
      </span>
    </li>
  </ul>
  <el-empty v-else :description="emptyText" :image-size="56" />
</template>

<style scoped lang="scss">
.gr-records {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-sm);
  margin: 0;
  padding: 0;
  list-style: none;
  overflow: auto;

  &__item {
    display: flex;
    gap: var(--spacing-sm);
    padding: var(--spacing-sm) var(--spacing-md);
    font-size: var(--font-size-sm);
    line-height: 1.5;
    background: var(--el-fill-color-lighter);
    border-radius: var(--border-radius-sm);
  }

  &__time {
    flex-shrink: 0;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-secondary);
  }

  &__content {
    flex: 1;
    min-width: 0;
    color: var(--el-text-color-primary);
  }

  &__operator {
    margin-left: var(--spacing-sm);
    font-style: normal;
    color: var(--el-text-color-secondary);
  }
}
</style>
