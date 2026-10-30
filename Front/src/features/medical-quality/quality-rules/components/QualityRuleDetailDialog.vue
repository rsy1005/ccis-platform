<script setup lang="ts">
import type { RuleDetail, RuleRunRecord } from '../types/quality-rule'
import { computed } from 'vue'
import {
  RULE_LEVEL_LABELS,
  RULE_LEVEL_TAG_TYPES,
  RULE_OPERATOR_SYMBOLS,
  RULE_STATUS_LABELS,
  RULE_WINDOW_LABELS,
  RUN_STATUS_LABELS,
  RUN_STATUS_TAG_TYPES,
  RUN_TRIGGER_LABELS,
} from '../constants/quality-rule-options'

interface Props {
  modelValue: boolean
  detail: RuleDetail | null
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

const rule = computed(() => props.detail?.rule ?? null)
const indicator = computed(() => props.detail?.indicator ?? null)
const records = computed(() => props.detail?.recentRecords ?? [])
</script>

<template>
  <el-dialog v-model="visible" title="质控规则详情" width="760px">
    <div v-loading="loading" class="rule-detail">
      <template v-if="rule">
        <el-descriptions :column="2" border>
          <el-descriptions-item label="规则编码">{{ rule.code }}</el-descriptions-item>
          <el-descriptions-item label="状态">
            <el-tag
              size="small"
              :type="rule.status === 'enabled' ? 'success' : 'info'"
              disable-transitions
            >
              {{ RULE_STATUS_LABELS[rule.status] }}
            </el-tag>
          </el-descriptions-item>
          <el-descriptions-item label="规则名称" :span="2">{{ rule.name }}</el-descriptions-item>
          <el-descriptions-item label="质控指标">
            {{ rule.indicatorName }}
            <span class="muted">（{{ rule.indicatorCode }}）</span>
          </el-descriptions-item>
          <el-descriptions-item label="指标来源">
            {{ indicator?.source ?? '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="规则级别">
            <el-tag size="small" :type="RULE_LEVEL_TAG_TYPES[rule.level]" disable-transitions>
              {{ RULE_LEVEL_LABELS[rule.level] }}
            </el-tag>
          </el-descriptions-item>
          <el-descriptions-item label="统计窗口">
            {{ RULE_WINDOW_LABELS[rule.window] }}
          </el-descriptions-item>
          <el-descriptions-item label="触发条件">
            {{ indicator?.name ?? rule.indicatorName }}
            {{ RULE_OPERATOR_SYMBOLS[rule.operator] }} {{ rule.threshold }}
            {{ indicator?.unit ?? '' }}
          </el-descriptions-item>
          <el-descriptions-item label="适用范围">{{ rule.scope }}</el-descriptions-item>
          <el-descriptions-item label="最近执行">{{ rule.lastRunAt }}</el-descriptions-item>
          <el-descriptions-item label="最近匹配">{{ rule.matchCount }} 条</el-descriptions-item>
          <el-descriptions-item label="规则说明" :span="2">
            {{ rule.description || '—' }}
          </el-descriptions-item>
          <el-descriptions-item label="最近更新" :span="2">
            {{ rule.updatedAt }} · {{ rule.updatedBy }}
          </el-descriptions-item>
        </el-descriptions>

        <h3 class="detail-title">最近运行记录</h3>
        <el-table :data="records" size="small" class="detail-table">
          <el-table-column prop="startedAt" label="执行时间" width="140" />
          <el-table-column label="触发方式" width="92">
            <template #default="{ row }: { row: RuleRunRecord }">
              {{ RUN_TRIGGER_LABELS[row.trigger] }}
            </template>
          </el-table-column>
          <el-table-column label="状态" width="88">
            <template #default="{ row }: { row: RuleRunRecord }">
              <el-tag size="small" :type="RUN_STATUS_TAG_TYPES[row.status]">
                {{ RUN_STATUS_LABELS[row.status] }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="checkedCount" label="检查数" width="80" align="right" />
          <el-table-column prop="matchedCount" label="匹配数" width="80" align="right" />
          <el-table-column prop="elapsedMs" label="耗时(ms)" width="92" align="right" />
          <el-table-column prop="operator" label="操作人" min-width="120" />
        </el-table>

        <el-empty
          v-if="!records.length && !loading"
          description="该规则暂无运行记录"
          :image-size="48"
        />
      </template>

      <el-empty v-else-if="!loading" description="请选择要查看的质控规则" :image-size="60" />
    </div>

    <template #footer>
      <el-button @click="visible = false">关闭</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.rule-detail {
  min-height: 120px;
}

.detail-title {
  margin: 18px 0 10px;
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.detail-table {
  width: 100%;
}

.muted {
  color: var(--color-text-placeholder);
  font-size: 11px;
}
</style>
