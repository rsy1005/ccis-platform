<script setup lang="ts">
import type {
  QualityIndicator,
  QualityRule,
  RuleLevel,
  RuleOperator,
  RulePayload,
  RuleWindow,
} from '../types/quality-rule'
import { ElMessage } from 'element-plus'
import { computed, reactive, watch } from 'vue'
import {
  RULE_LEVEL_OPTIONS,
  RULE_OPERATOR_OPTIONS,
  RULE_OPERATOR_SYMBOLS,
  RULE_WINDOW_OPTIONS,
} from '../constants/quality-rule-options'

interface Props {
  modelValue: boolean
  rule: QualityRule | null
  indicators: QualityIndicator[]
  submitting?: boolean
}

const props = defineProps<Props>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  submit: [payload: RulePayload]
}>()

const form = reactive({
  name: '',
  indicatorCode: '',
  level: 'level2' as RuleLevel,
  operator: 'gt' as RuleOperator,
  threshold: 0,
  window: '24h' as RuleWindow,
  scope: '全院',
  description: '',
})

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const isEdit = computed(() => Boolean(props.rule))
const title = computed(() => (isEdit.value ? '编辑质控规则' : '新增质控规则'))

const selectedIndicator = computed(
  () => props.indicators.find((item) => item.code === form.indicatorCode) ?? null,
)

const conditionPreview = computed(() => {
  const unit = selectedIndicator.value?.unit ?? ''
  return `${RULE_OPERATOR_SYMBOLS[form.operator]} ${form.threshold} ${unit}`.trim()
})

function resetForm() {
  const rule = props.rule
  form.name = rule?.name ?? ''
  form.indicatorCode = rule?.indicatorCode ?? props.indicators[0]?.code ?? ''
  form.level = rule?.level ?? 'level2'
  form.operator = rule?.operator ?? 'gt'
  form.threshold = rule?.threshold ?? 0
  form.window = rule?.window ?? '24h'
  form.scope = rule?.scope ?? '全院'
  form.description = rule?.description ?? ''
}

function handleSubmit() {
  if (!form.name.trim()) {
    ElMessage.warning('请填写规则名称')
    return
  }
  if (!form.indicatorCode) {
    ElMessage.warning('请选择质控指标')
    return
  }
  if (!Number.isFinite(form.threshold) || form.threshold < 0) {
    ElMessage.warning('触发条件值必须为不小于 0 的数字')
    return
  }
  if (!form.scope.trim()) {
    ElMessage.warning('请填写适用范围')
    return
  }
  emit('submit', {
    name: form.name,
    indicatorCode: form.indicatorCode,
    level: form.level,
    operator: form.operator,
    threshold: form.threshold,
    window: form.window,
    scope: form.scope,
    description: form.description,
  })
}

watch(
  () => props.modelValue,
  (value) => {
    if (value) {
      resetForm()
    }
  },
)
</script>

<template>
  <el-dialog v-model="visible" :title="title" width="640px" destroy-on-close>
    <el-form :model="form" label-width="96px" class="rule-form">
      <el-form-item label="规则名称" required>
        <el-input v-model="form.name" maxlength="60" placeholder="如 卒中 CT 启动超时预警" />
      </el-form-item>

      <el-form-item label="质控指标" required>
        <el-select v-model="form.indicatorCode" class="rule-form__control" filterable>
          <el-option
            v-for="item in props.indicators"
            :key="item.code"
            :value="item.code"
            :label="item.name"
          >
            <span>{{ item.name }}</span>
            <span class="option-code">{{ item.code }} · {{ item.unit }}</span>
          </el-option>
        </el-select>
        <p v-if="selectedIndicator" class="field-hint">
          {{ selectedIndicator.source }} · {{ selectedIndicator.description }}
        </p>
      </el-form-item>

      <div class="form-grid">
        <el-form-item label="规则级别" required>
          <el-select v-model="form.level" class="rule-form__control">
            <el-option
              v-for="item in RULE_LEVEL_OPTIONS"
              :key="item.value"
              :value="item.value"
              :label="item.label"
            />
          </el-select>
        </el-form-item>

        <el-form-item label="统计窗口" required>
          <el-select v-model="form.window" class="rule-form__control">
            <el-option
              v-for="item in RULE_WINDOW_OPTIONS"
              :key="item.value"
              :value="item.value"
              :label="item.label"
            />
          </el-select>
        </el-form-item>
      </div>

      <div class="form-grid form-grid--condition">
        <el-form-item label="条件运算符" required>
          <el-select v-model="form.operator" class="rule-form__control">
            <el-option
              v-for="item in RULE_OPERATOR_OPTIONS"
              :key="item.value"
              :value="item.value"
              :label="`${RULE_OPERATOR_SYMBOLS[item.value]} ${item.label}`"
            />
          </el-select>
        </el-form-item>

        <el-form-item label="触发值" required>
          <div class="threshold-row">
            <el-input-number
              v-model="form.threshold"
              :min="0"
              :step="1"
              :precision="1"
              controls-position="right"
              class="threshold-row__input"
            />
            <span class="threshold-row__unit">{{ selectedIndicator?.unit ?? '' }}</span>
          </div>
        </el-form-item>
      </div>

      <el-form-item label="适用范围" required>
        <el-input v-model="form.scope" maxlength="30" placeholder="全院、具体科室或基层机构" />
      </el-form-item>

      <el-form-item label="规则说明">
        <el-input
          v-model="form.description"
          type="textarea"
          :rows="2"
          maxlength="160"
          show-word-limit
          placeholder="说明触发条件与处置要求"
        />
      </el-form-item>

      <p class="rule-form__preview">
        触发条件预览：{{ selectedIndicator?.name ?? '未选择指标' }} {{ conditionPreview }}
      </p>
    </el-form>

    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="primary" :loading="submitting" @click="handleSubmit">
        {{ isEdit ? '保存修改' : '创建规则' }}
      </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.rule-form {
  padding-right: 8px;
}

.rule-form__control {
  width: 100%;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0 16px;
}

.field-hint {
  margin: 4px 0 0;
  color: var(--color-text-placeholder);
  font-size: 11px;
  line-height: 1.5;
}

.option-code {
  float: right;
  margin-left: 16px;
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.threshold-row {
  display: flex;
  gap: 8px;
  align-items: center;
  width: 100%;
}

.threshold-row__input {
  flex: 1;
}

.threshold-row__unit {
  flex: none;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.rule-form__preview {
  margin: 0;
  padding: 10px 12px;
  color: var(--color-text-secondary);
  font-size: 11px;
  line-height: 1.6;
  background: var(--color-bg-page);
  border-radius: 4px;
}
</style>
