<script setup lang="ts">
import type { WarningFilterState } from '../types/warning-overview'
import { WARNING_RANGE_OPTIONS } from '../constants/warning-theme'

interface Props {
  /** 当前筛选条件 */
  modelValue: WarningFilterState
  /** 科室选项 */
  departmentOptions: readonly string[]
  /** 等级选项 */
  severityOptions: readonly { value: string; label: string }[]
  /** 是否加载中 */
  loading: boolean
}

const props = defineProps<Props>()

const emit = defineEmits<{
  'update:modelValue': [value: WarningFilterState]
  change: []
}>()

/** 筛选条件变更即应用，由父级按新条件重新请求 */
function update(patch: Partial<WarningFilterState>) {
  emit('update:modelValue', { ...props.modelValue, ...patch })
  emit('change')
}
</script>

<template>
  <div class="warning-filter">
    <el-radio-group
      :model-value="modelValue.range"
      size="default"
      @update:model-value="
        (value: string | number | boolean | undefined) =>
          update({ range: value === '30d' ? '30d' : '7d' })
      "
    >
      <el-radio-button
        v-for="option in WARNING_RANGE_OPTIONS"
        :key="option.value"
        :value="option.value"
      >
        {{ option.label }}
      </el-radio-button>
    </el-radio-group>

    <el-select
      :model-value="modelValue.department"
      class="warning-filter__select"
      placeholder="全部科室"
      clearable
      :loading="loading"
      @update:model-value="(value: unknown) => update({ department: (value as string) ?? '' })"
    >
      <el-option v-for="name in departmentOptions" :key="name" :label="name" :value="name" />
    </el-select>

    <el-select
      :model-value="modelValue.severity"
      class="warning-filter__select"
      placeholder="全部等级"
      clearable
      :loading="loading"
      @update:model-value="
        (value: unknown) => update({ severity: (value as WarningFilterState['severity']) ?? '' })
      "
    >
      <el-option
        v-for="option in severityOptions"
        :key="option.value"
        :label="option.label"
        :value="option.value"
      />
    </el-select>

    <el-button :loading="loading" @click="emit('change')">刷新</el-button>
  </div>
</template>

<style scoped>
.warning-filter {
  display: flex;
  gap: var(--spacing-md);
  align-items: center;
  padding: var(--spacing-md) var(--spacing-lg);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
  box-shadow: var(--shadow-sm);
}

.warning-filter__select {
  width: 160px;
}
</style>
