<script setup lang="ts">
import type { UnitSummaryRow } from '@/features/handover-center/types/handover-export'
import type { HandoverUnit } from '@/features/handover-center/types/handover-unit'
import { ref, watch } from 'vue'
import { useDict } from '@/composables/useDict'
import { HANDOVER_TEMPLATES } from '@/features/handover-center/constants/handover-templates'

const props = defineProps<{
  units: HandoverUnit[]
  summaries: Record<HandoverUnit, UnitSummaryRow[]>
  loading: Record<HandoverUnit, boolean>
  date: string
}>()

const { label: unitLabel } = useDict('handover_unit')

const activeUnit = ref<HandoverUnit>(props.units[0] ?? 'RESCUE')

function displayUnit(unit: HandoverUnit) {
  return unitLabel(unit) || HANDOVER_TEMPLATES[unit].label
}

watch(
  () => props.units,
  (list) => {
    if (list.length > 0 && !list.includes(activeUnit.value)) {
      activeUnit.value = list[0]
    }
  },
  { deep: true },
)
</script>

<template>
  <section class="panel">
    <div class="panel-head">
      <h2 class="panel-title">单元汇总预览</h2>
      <span class="panel-hint">按交班日 {{ date }} 汇总，切换单元查看各班次项目</span>
    </div>

    <el-empty v-if="units.length === 0" description="请至少选择一个交班单元" :image-size="60" />

    <el-tabs v-else v-model="activeUnit" class="unit-tabs">
      <el-tab-pane v-for="unit in units" :key="unit" :name="unit" :label="displayUnit(unit)">
        <div v-loading="loading[unit]" class="summary-body">
          <el-table v-if="summaries[unit].length > 0" :data="summaries[unit]" border size="small">
            <el-table-column prop="label" label="项目" min-width="160" />
            <el-table-column prop="morning" label="早班" width="100" align="right" />
            <el-table-column prop="afternoon" label="中班" width="100" align="right" />
            <el-table-column prop="night" label="夜班" width="100" align="right" />
            <el-table-column label="24h合计" width="120" align="right">
              <template #default="{ row }">
                <strong class="summary-total">{{ row.total }}</strong>
              </template>
            </el-table-column>
          </el-table>
          <el-empty v-else-if="!loading[unit]" description="该单元本日无交班单" :image-size="60" />
        </div>
      </el-tab-pane>
    </el-tabs>
  </section>
</template>

<style scoped lang="scss">
.panel {
  padding: 16px 18px 18px;
  margin-top: 16px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: 6px;
}

.panel-head {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 12px;
}

.panel-title {
  margin: 0;
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.panel-hint {
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.unit-tabs :deep(.el-tabs__header) {
  margin-bottom: 12px;
}

.summary-body {
  min-height: 180px;
}

.summary-total {
  color: var(--color-primary);
  font-variant-numeric: tabular-nums;
}
</style>
