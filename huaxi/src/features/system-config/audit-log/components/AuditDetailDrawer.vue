<script setup lang="ts">
import type { AuditLogRow } from '@/shared/api/audit-log-api'
import { computed } from 'vue'
import { RESULT_META, RISK_META } from '@/features/system-config/audit-log/constants/audit-log-meta'
import { formatDate } from '@/utils/format-date'

const props = defineProps<{
  modelValue: boolean
  row: AuditLogRow | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const info = computed(() => {
  const row = props.row
  if (!row) {
    return null
  }
  const risk = RISK_META[row.riskLevel]
  const result = RESULT_META[row.result]
  return {
    operator: `${row.operatorName}（${row.operatorAccount}）`,
    dept: row.dept,
    module: row.module,
    action: row.action,
    riskLabel: risk.label,
    riskTag: risk.tag,
    resultLabel: result.label,
    resultTag: result.tag,
    time: formatDate(row.operatedAt, 'YYYY-MM-DD HH:mm:ss'),
    ip: row.ip,
    detail: row.detail,
  }
})
</script>

<template>
  <el-drawer v-model="visible" title="操作审计详情" size="420px">
    <template v-if="info">
      <el-descriptions :column="1" border>
        <el-descriptions-item label="操作人">{{ info.operator }}</el-descriptions-item>
        <el-descriptions-item label="所属部门">{{ info.dept }}</el-descriptions-item>
        <el-descriptions-item label="操作模块">{{ info.module }}</el-descriptions-item>
        <el-descriptions-item label="操作内容">{{ info.action }}</el-descriptions-item>
        <el-descriptions-item label="风险等级">
          <el-tag :type="info.riskTag" effect="dark">{{ info.riskLabel }}</el-tag>
        </el-descriptions-item>
        <el-descriptions-item label="操作结果">
          <el-tag :type="info.resultTag" effect="light">{{ info.resultLabel }}</el-tag>
        </el-descriptions-item>
        <el-descriptions-item label="操作时间">{{ info.time }}</el-descriptions-item>
        <el-descriptions-item label="来源 IP">{{ info.ip }}</el-descriptions-item>
      </el-descriptions>

      <div class="audit-drawer__detail">
        <div class="audit-drawer__detail-title">操作详情</div>
        <p class="audit-drawer__detail-text">{{ info.detail }}</p>
      </div>
    </template>
    <el-empty v-else description="暂无详情" />
  </el-drawer>
</template>

<style scoped lang="scss">
.audit-drawer__detail {
  margin-top: var(--spacing-lg);

  &-title {
    margin-bottom: var(--spacing-xs);
    font-size: var(--font-size-sm);
    font-weight: 600;
    color: var(--color-text);
  }

  &-text {
    margin: 0;
    padding: var(--spacing-md);
    font-size: var(--font-size-sm);
    line-height: 1.7;
    color: var(--color-text-secondary);
    background: var(--color-bg-muted);
    border-radius: var(--border-radius-base);
  }
}
</style>
