<script setup lang="ts">
import type { RuleRunRecord, RuleSample } from '../types/quality-rule'
import { computed } from 'vue'
import {
  RUN_STATUS_LABELS,
  RUN_STATUS_TAG_TYPES,
  RUN_TRIGGER_LABELS,
} from '../constants/quality-rule-options'

interface Props {
  modelValue: boolean
  record: RuleRunRecord | null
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
  <el-dialog v-model="visible" title="运行记录详情" width="680px">
    <div v-loading="loading" class="run-detail">
      <template v-if="record">
        <el-descriptions :column="2" border>
          <el-descriptions-item label="记录编号">{{ record.id }}</el-descriptions-item>
          <el-descriptions-item label="执行状态">
            <el-tag size="small" :type="RUN_STATUS_TAG_TYPES[record.status]">
              {{ RUN_STATUS_LABELS[record.status] }}
            </el-tag>
          </el-descriptions-item>
          <el-descriptions-item label="规则名称" :span="2">
            {{ record.ruleName }}
          </el-descriptions-item>
          <el-descriptions-item label="触发方式">
            {{ RUN_TRIGGER_LABELS[record.trigger] }}
          </el-descriptions-item>
          <el-descriptions-item label="执行时间">{{ record.startedAt }}</el-descriptions-item>
          <el-descriptions-item label="检查样本">{{ record.checkedCount }} 条</el-descriptions-item>
          <el-descriptions-item label="命中样本">{{ record.matchedCount }} 条</el-descriptions-item>
          <el-descriptions-item label="执行耗时">{{ record.elapsedMs }} ms</el-descriptions-item>
          <el-descriptions-item label="操作人">{{ record.operator }}</el-descriptions-item>
        </el-descriptions>

        <h3 class="detail-title">命中明细</h3>
        <el-table v-if="record.samples.length" :data="record.samples" size="small">
          <el-table-column prop="patientName" label="患者" width="130" />
          <el-table-column prop="department" label="科室" min-width="140" />
          <el-table-column label="指标值" width="100" align="right">
            <template #default="{ row }: { row: RuleSample }">
              {{ row.value }} {{ row.unit }}
            </template>
          </el-table-column>
          <el-table-column prop="occurredAt" label="发生时间" width="140" />
        </el-table>
        <el-empty v-else description="本次执行没有命中样本" :image-size="48" />
      </template>

      <el-empty v-else-if="!loading" description="请选择要查看的运行记录" :image-size="60" />
    </div>

    <template #footer>
      <el-button @click="visible = false">关闭</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.run-detail {
  min-height: 110px;
}

.detail-title {
  margin: 18px 0 10px;
  font-size: var(--font-size-sm);
  font-weight: 600;
}
</style>
