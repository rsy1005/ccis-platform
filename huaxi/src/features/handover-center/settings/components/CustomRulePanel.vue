<script setup lang="ts">
import type {
  CustomRule,
  RuleCondition,
  RuleField,
} from '@/features/handover-center/types/handover-settings'
import { ElMessage } from 'element-plus'
import { computed } from 'vue'
import { SPECIAL_TAG_LABELS } from '@/features/handover-center/constants/special-patient-rules'
import {
  CLINICAL_TAG_LABELS,
  CLINICAL_TAGS,
  PATIENT_TAGS,
} from '@/features/handover-center/types/handover-patient'
import {
  RULE_FIELD_OPTIONS,
  RULE_OPERATOR_OPTIONS,
} from '@/features/handover-center/types/handover-settings'

defineProps<{
  canEdit: boolean
}>()

const rules = defineModel<CustomRule[]>('rules', { required: true })

const SEVERITY_OPTIONS = [
  { value: 'CRITICAL', label: '病危' },
  { value: 'URGENT', label: '病重' },
  { value: 'GENERAL', label: '一般' },
]

const TAG_OPTIONS = computed(() =>
  PATIENT_TAGS.map((tag) => ({ value: tag, label: SPECIAL_TAG_LABELS[tag] ?? tag })),
)

const CLINICAL_OPTIONS = computed(() =>
  CLINICAL_TAGS.map((tag) => ({ value: tag, label: CLINICAL_TAG_LABELS[tag] })),
)

const enabledCount = computed(() => rules.value.filter((item) => item.enabled).length)

function fieldKind(field: RuleField) {
  return RULE_FIELD_OPTIONS.find((item) => item.value === field)?.kind ?? 'text'
}

function numberValue(condition: RuleCondition) {
  return typeof condition.value === 'number' ? condition.value : Number(condition.value) || 0
}

function fieldOptions(field: RuleField) {
  if (field === 'SEVERITY') {
    return SEVERITY_OPTIONS
  }
  if (field === 'TAG') {
    return TAG_OPTIONS.value
  }
  if (field === 'CLINICAL_TAG') {
    return CLINICAL_OPTIONS.value
  }
  return []
}

function operatorOptions(field: RuleField) {
  const kind = fieldKind(field)
  if (kind === 'number') {
    return RULE_OPERATOR_OPTIONS.filter((item) => item.value !== 'CONTAINS')
  }
  if (kind === 'text') {
    return RULE_OPERATOR_OPTIONS.filter((item) => item.value === 'CONTAINS')
  }
  return RULE_OPERATOR_OPTIONS.filter((item) => item.value === 'EQ')
}

function addRule() {
  const id = `rule-${Date.now()}`
  rules.value.push({
    id,
    name: `自定义规则 ${rules.value.length + 1}`,
    logic: 'AND',
    enabled: true,
    conditions: [{ field: 'OVERSTAY_HOURS', op: 'GTE', value: 12 }],
  })
}

function removeRule(index: number) {
  rules.value.splice(index, 1)
}

function addCondition(rule: CustomRule) {
  rule.conditions.push({ field: 'OVERSTAY_HOURS', op: 'GTE', value: 12 })
}

function removeCondition(rule: CustomRule, index: number) {
  rule.conditions.splice(index, 1)
}

function handleFieldChange(condition: RuleCondition, field: RuleField) {
  condition.field = field
  const kind = fieldKind(field)
  const options = operatorOptions(field)
  if (!options.some((item) => item.value === condition.op)) {
    condition.op = options[0]?.value ?? 'EQ'
  }
  if (kind === 'number') {
    condition.value = 0
  } else if (kind === 'enum') {
    condition.value = fieldOptions(field)[0]?.value ?? ''
  } else {
    condition.value = ''
  }
}

function validateRule(rule: CustomRule) {
  if (!rule.name.trim()) {
    return '规则名称不能为空'
  }
  if (rule.conditions.length === 0) {
    return `规则「${rule.name}」至少需要一条条件`
  }
  const empty = rule.conditions.find((condition) => String(condition.value).trim().length === 0)
  if (empty) {
    return `规则「${rule.name}」存在未填写的条件值`
  }
  return ''
}

function validateAll() {
  for (const rule of rules.value) {
    const message = validateRule(rule)
    if (message) {
      ElMessage.warning(message)
      return false
    }
  }
  return true
}

defineExpose({ validateAll })
</script>

<template>
  <section class="panel">
    <div class="panel-head">
      <h2 class="panel-title">自定义特殊患者规则</h2>
      <div class="panel-head__right">
        <span class="panel-hint">字段 + 操作符 + 阈值，支持 AND / OR 组合</span>
        <el-button size="small" :disabled="!canEdit" @click="addRule">新增规则</el-button>
      </div>
    </div>

    <p v-if="rules.length === 0" class="panel-footnote">
      暂无自定义规则，内置标签规则仍生效；新增规则命中后患者会出现在特殊患者候选
    </p>

    <div v-for="(rule, index) in rules" :key="rule.id" class="rule-card">
      <div class="rule-card__head">
        <el-input v-model="rule.name" size="small" :disabled="!canEdit" maxlength="20" />
        <el-select v-model="rule.logic" size="small" :disabled="!canEdit" class="logic-select">
          <el-option label="全部满足（AND）" value="AND" />
          <el-option label="任一满足（OR）" value="OR" />
        </el-select>
        <span class="rule-card__switch">
          启用
          <el-switch v-model="rule.enabled" :disabled="!canEdit" />
        </span>
        <el-button size="small" type="danger" plain :disabled="!canEdit" @click="removeRule(index)">
          删除规则
        </el-button>
      </div>

      <div v-for="(condition, condIndex) in rule.conditions" :key="condIndex" class="cond-row">
        <el-select
          :model-value="condition.field"
          size="small"
          :disabled="!canEdit"
          class="cond-field"
          @update:model-value="(value: RuleField) => handleFieldChange(condition, value)"
        >
          <el-option
            v-for="item in RULE_FIELD_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
        <el-select v-model="condition.op" size="small" :disabled="!canEdit" class="cond-op">
          <el-option
            v-for="item in operatorOptions(condition.field)"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
        <el-select
          v-if="fieldKind(condition.field) === 'enum'"
          v-model="condition.value"
          size="small"
          :disabled="!canEdit"
          class="cond-value"
        >
          <el-option
            v-for="item in fieldOptions(condition.field)"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
        <el-input-number
          v-else-if="fieldKind(condition.field) === 'number'"
          :model-value="numberValue(condition)"
          :min="0"
          :max="999"
          size="small"
          :disabled="!canEdit"
          controls-position="right"
          class="cond-value"
          @update:model-value="(value: number | undefined) => (condition.value = value ?? 0)"
        />
        <el-input
          v-else
          :model-value="String(condition.value)"
          size="small"
          :disabled="!canEdit"
          placeholder="包含文本"
          class="cond-value"
          @update:model-value="(value: string) => (condition.value = value)"
        />
        <el-button
          size="small"
          text
          type="danger"
          :disabled="!canEdit"
          @click="removeCondition(rule, condIndex)"
        >
          移除
        </el-button>
      </div>

      <el-button size="small" text type="primary" :disabled="!canEdit" @click="addCondition(rule)">
        + 添加条件
      </el-button>
    </div>

    <p class="panel-footnote">已启用 {{ enabledCount }} / 共 {{ rules.length }} 条规则</p>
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

.panel-head__right {
  display: flex;
  gap: 10px;
  align-items: center;
}

.panel-title {
  margin: 0;
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.panel-hint,
.panel-footnote {
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.panel-footnote {
  margin: 10px 0 0;
}

.rule-card {
  padding: 12px 14px;
  margin-bottom: 10px;
  background: var(--color-bg-page);
  border: 1px solid var(--color-border);
  border-radius: 6px;
}

.rule-card__head {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  align-items: center;
  margin-bottom: 10px;
}

.rule-card__head :deep(.el-input) {
  width: 200px;
}

.logic-select {
  width: 170px;
}

.rule-card__switch {
  display: flex;
  gap: 6px;
  align-items: center;
  margin-left: auto;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.cond-row {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  align-items: center;
  padding: 4px 0;
}

.cond-field {
  width: 160px;
}

.cond-op {
  width: 130px;
}

.cond-value {
  width: 160px;
}
</style>
