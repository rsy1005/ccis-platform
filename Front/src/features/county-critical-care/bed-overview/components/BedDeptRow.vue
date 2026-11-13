<script setup lang="ts">
import type { BedDeptRow, BedTile as BedTileType } from '@/shared/api/bed-overview-api'
import { computed } from 'vue'
import { useDict } from '@/composables/useDict'
import BedTile from '@/features/county-critical-care/bed-overview/components/BedTile.vue'

const props = defineProps<{
  row: BedDeptRow
}>()

defineEmits<{
  bedClick: [bed: BedTileType]
  manage: [bed: BedTileType]
}>()

const { label: typeLabel, color: typeColor } = useDict('bed_type')

const occupiedCount = computed(() => props.row.beds.filter((b) => b.status === 'OCCUPIED').length)
const totalCount = computed(() => props.row.beds.length)

function deptBadgeColor(c: string) {
  if (c === 'red') {
    return 'danger'
  }
  if (c === 'orange') {
    return 'warning'
  }
  if (c === 'blue' || c === 'teal') {
    return 'primary'
  }
  if (c === 'purple') {
    return 'success'
  }
  return 'info'
}
</script>

<template>
  <div class="bed-dept">
    <header class="bed-dept__header">
      <el-tag :type="deptBadgeColor(typeColor(row.deptType) ?? '')" effect="dark" size="small">
        {{ typeLabel(row.deptType) ?? row.deptName }}
      </el-tag>
      <span class="bed-dept__name">{{ row.deptName }}</span>
      <span class="bed-dept__count"> {{ occupiedCount }} / {{ totalCount }} 床已占用 </span>
    </header>
    <div class="bed-dept__row">
      <BedTile
        v-for="bed in row.beds"
        :key="bed.id"
        :row="bed"
        @click="$emit('bedClick', bed)"
        @manage="$emit('manage', bed)"
      />
    </div>
  </div>
</template>

<style scoped lang="scss">
.bed-dept {
  display: flex;
  flex-direction: column;
  gap: 10px;

  &__header {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 6px 12px;
    border-radius: 8px;
    background: var(--el-fill-color-lighter);
  }

  &__name {
    font-weight: 600;
    font-size: var(--font-size-base);
    color: var(--el-text-color-primary);
  }

  &__count {
    margin-left: auto;
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }

  &__row {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
  }
}
</style>
