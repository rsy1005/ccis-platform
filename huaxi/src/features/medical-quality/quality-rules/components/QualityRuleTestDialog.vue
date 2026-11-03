<script setup lang="ts">
import type { RuleSample, RuleTestResult } from '../types/quality-rule'
import { computed } from 'vue'

interface Props {
  modelValue: boolean
  ruleName: string
  result: RuleTestResult | null
  loading?: boolean
}

const props = defineProps<Props>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})
</script>

<template>
  <el-dialog v-model="visible" title="规则试跑" width="680px">
    <div v-loading="loading" class="rule-test">
      <p class="rule-test__rule">{{ ruleName }}</p>

      <template v-if="result">
        <div class="test-stats">
          <div class="test-stat">
            <span class="test-stat__label">检查样本</span>
            <strong class="test-stat__value">{{ result.checkedCount }}</strong>
            <span class="test-stat__unit">条</span>
          </div>
          <div class="test-stat">
            <span class="test-stat__label">命中样本</span>
            <strong class="test-stat__value test-stat__value--danger">
              {{ result.matchedCount }}
            </strong>
            <span class="test-stat__unit">条</span>
          </div>
          <div class="test-stat">
            <span class="test-stat__label">耗时</span>
            <strong class="test-stat__value">{{ result.elapsedMs }}</strong>
            <span class="test-stat__unit">ms</span>
          </div>
        </div>

        <p class="rule-test__meta">试跑时间：{{ result.evaluatedAt }} · 试跑不会生成整改问题</p>

        <template v-if="result.samples.length">
          <h3 class="test-title">命中样本</h3>
          <el-table :data="result.samples" size="small" class="test-table">
            <el-table-column prop="patientName" label="患者" width="130" />
            <el-table-column prop="department" label="科室" min-width="140" />
            <el-table-column label="指标值" width="100" align="right">
              <template #default="{ row }: { row: RuleSample }">
                {{ row.value }} {{ row.unit }}
              </template>
            </el-table-column>
            <el-table-column prop="occurredAt" label="发生时间" width="140" />
          </el-table>
        </template>
        <el-empty v-else description="当前窗口内没有命中样本" :image-size="48" />
      </template>
    </div>

    <template #footer>
      <el-button @click="visible = false">关闭</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.rule-test {
  min-height: 110px;
}

.rule-test__rule {
  margin: 0 0 12px;
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.test-stats {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
}

.test-stat {
  display: flex;
  gap: 4px;
  align-items: baseline;
  padding: 14px 16px;
  background: var(--color-bg-page);
  border: 1px solid var(--color-border);
  border-radius: 6px;
}

.test-stat__label {
  margin-right: auto;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.test-stat__value {
  color: var(--color-text);
  font-size: 22px;
  font-weight: 600;
  line-height: 1;
  font-variant-numeric: tabular-nums;
}

.test-stat__value--danger {
  color: var(--color-danger);
}

.test-stat__unit {
  color: var(--color-text-secondary);
  font-size: 11px;
}

.rule-test__meta {
  margin: 12px 0 0;
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.test-title {
  margin: 16px 0 8px;
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.test-table {
  width: 100%;
}
</style>
