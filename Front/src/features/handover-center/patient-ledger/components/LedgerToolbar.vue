<script setup lang="ts">
import type { HandoverUnit, ShiftCode } from '@/features/handover-center/types/handover-unit'
import { useDict } from '@/composables/useDict'
import { SHIFT_LABELS } from '@/composables/useShiftWindow'
import { HANDOVER_UNITS, SHIFT_CODES } from '@/features/handover-center/types/handover-unit'

const props = defineProps<{
  loading: boolean
  canImport: boolean
}>()
const emit = defineEmits<{
  refresh: []
  import: []
}>()
const unit = defineModel<HandoverUnit>('unit', { required: true })
const businessDate = defineModel<string>('businessDate', { required: true })
const shift = defineModel<ShiftCode>('shift', { required: true })

const { label: unitLabel } = useDict('handover_unit')
</script>

<template>
  <header class="pl-card pl-head">
    <div class="pl-head__title">
      <h1 class="page-title">患者台账</h1>
      <p class="pl-head__sub">
        {{ unitLabel(unit) }} · {{ SHIFT_LABELS[shift] }} · 交班日 {{ businessDate }}
      </p>
    </div>
    <div class="pl-head__filters">
      <el-radio-group v-model="unit" size="default">
        <el-radio-button v-for="item in HANDOVER_UNITS" :key="item" :value="item">
          {{ unitLabel(item) }}
        </el-radio-button>
      </el-radio-group>
      <el-date-picker
        v-model="businessDate"
        type="date"
        value-format="YYYY-MM-DD"
        :clearable="false"
        class="pl-filter__date"
      />
      <el-radio-group v-model="shift" size="default">
        <el-radio-button v-for="item in SHIFT_CODES" :key="item" :value="item">
          {{ SHIFT_LABELS[item] }}
        </el-radio-button>
      </el-radio-group>
      <el-button :loading="props.loading" @click="emit('refresh')"> 刷新 </el-button>
      <el-button v-if="props.canImport" type="primary" @click="emit('import')">
        导入患者
      </el-button>
    </div>
  </header>
</template>

<style scoped lang="scss">
.pl-card {
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.pl-head {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-md);
  padding: var(--spacing-lg) var(--spacing-xl);
}

.pl-head__title .page-title {
  margin-bottom: 4px;
}

.pl-head__sub {
  margin: 0;
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.pl-head__filters {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: var(--spacing-sm);
}

.pl-filter__date {
  width: 152px;
}
</style>
