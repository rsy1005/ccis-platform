<script setup lang="ts">
import type { HandoverSettings } from '@/features/handover-center/types/handover-settings'
import { ElMessage } from 'element-plus'
import { computed, onMounted, ref } from 'vue'
import { useDict } from '@/composables/useDict'
import { HANDOVER_TEMPLATES } from '@/features/handover-center/constants/handover-templates'
import { SPECIAL_PATIENT_RULES } from '@/features/handover-center/constants/special-patient-rules'
import { HANDOVER_UNITS } from '@/features/handover-center/types/handover-unit'
import { fetchHandoverSettings, saveHandoverSettings } from '@/shared/api/handover-api'
import { usePermissionStore } from '@/stores/permission-store'
import CustomRulePanel from './components/CustomRulePanel.vue'
import FieldTemplatePanel from './components/FieldTemplatePanel.vue'
import PermissionMatrixPanel from './components/PermissionMatrixPanel.vue'
import ReviewFlowPanel from './components/ReviewFlowPanel.vue'
import ShiftTemplatePanel from './components/ShiftTemplatePanel.vue'
import TemplateMappingPanel from './components/TemplateMappingPanel.vue'

const permissionStore = usePermissionStore()
const { label: unitLabel } = useDict('handover_unit')

const CUT_HOUR_OPTIONS = [6, 7, 8, 9, 10]

const form = ref<HandoverSettings | null>(null)
const initial = ref<HandoverSettings | null>(null)
const loading = ref(false)
const saving = ref(false)
const newNursingItem = ref('')

const canEdit = computed(() => permissionStore.has('handover:settings'))

function cloneSettings(source: HandoverSettings): HandoverSettings {
  return JSON.parse(JSON.stringify(source)) as HandoverSettings
}

/** 补齐候选规则、同步阈值，保证表单结构完整 */
function normalize(source: HandoverSettings): HandoverSettings {
  const next = cloneSettings(source)
  const existing = new Map(next.candidateRules.map((item) => [item.tag, item] as const))
  next.candidateRules = SPECIAL_PATIENT_RULES.map(
    (rule) => existing.get(rule.tag) ?? { tag: rule.tag, enabled: false },
  )
  applyThresholds(next)
  return next
}

function applyThresholds(target: HandoverSettings) {
  target.candidateRules.forEach((rule) => {
    if (rule.tag === 'OVER_72H') {
      rule.thresholdHours = target.over72hHours
    }
    if (rule.tag === 'PENDING_TRANSFER') {
      rule.thresholdHours = target.pendingTransferHours
    }
  })
}

const ruleRows = computed(() => {
  const current = form.value
  if (!current) {
    return []
  }
  return SPECIAL_PATIENT_RULES.map((rule) => ({
    tag: rule.tag,
    label: rule.label,
    hint: rule.hint,
    config: current.candidateRules.find((item) => item.tag === rule.tag) ?? {
      tag: rule.tag,
      enabled: false,
    },
  }))
})

const enabledCount = computed(
  () => form.value?.candidateRules.filter((item) => item.enabled).length ?? 0,
)

const totalBeds = computed(() => {
  const current = form.value
  if (!current) {
    return 0
  }
  return HANDOVER_UNITS.reduce((sum, unit) => sum + (current.unitBeds[unit] ?? 0), 0)
})

async function load() {
  loading.value = true
  try {
    const data = normalize(await fetchHandoverSettings())
    form.value = cloneSettings(data)
    initial.value = cloneSettings(data)
  } catch (error) {
    ElMessage.error(error instanceof Error && error.message ? error.message : '交班设置加载失败')
  } finally {
    loading.value = false
  }
}

function addNursingItem() {
  const current = form.value
  if (!current) {
    return
  }
  const text = newNursingItem.value.trim()
  if (!text) {
    ElMessage.warning('请输入护理指标名称')
    return
  }
  if (current.nursingItems.includes(text)) {
    ElMessage.warning('该护理指标已存在')
    return
  }
  current.nursingItems.push(text)
  newNursingItem.value = ''
}

function removeNursingItem(index: number) {
  form.value?.nursingItems.splice(index, 1)
}

function validate(current: HandoverSettings) {
  if (current.cutHour < 6 || current.cutHour > 10) {
    return '交班日切点需在 6-10 时之间'
  }
  if (current.over72hHours < 24 || current.over72hHours > 168) {
    return '在区超时阈值需在 24-168 小时之间'
  }
  if (current.pendingTransferHours < 1 || current.pendingTransferHours > 72) {
    return '待转科阈值需在 1-72 小时之间'
  }
  const invalidShift = current.shiftTemplates.find(
    (item) => !item.label.trim() || !item.start || !item.end,
  )
  if (invalidShift) {
    return '班次模板的名称与起止时间不能为空'
  }
  const sameTimeShift = current.shiftTemplates.find(
    (item) => item.enabled && item.start === item.end,
  )
  if (sameTimeShift) {
    return `班次「${sameTimeShift.label}」开始与结束时间相同`
  }
  const invalidOverride = current.shiftOverrides.find(
    (item) =>
      !item.businessDate || item.templates.some((template) => template.start === template.end),
  )
  if (invalidOverride) {
    return '按日覆盖需选择交班日，且起止时间不能相同'
  }
  const invalidRule = current.customRules.find(
    (rule) => !rule.name.trim() || rule.conditions.length === 0,
  )
  if (invalidRule) {
    return '自定义规则名称不能为空且至少包含一条条件'
  }
  const emptyConditionRule = current.customRules.find((rule) =>
    rule.conditions.some((condition) => String(condition.value).trim().length === 0),
  )
  if (emptyConditionRule) {
    return `规则「${emptyConditionRule.name}」存在未填写的条件值`
  }
  const emptyUnit = HANDOVER_UNITS.find((unit) => (current.unitBeds[unit] ?? 0) <= 0)
  if (emptyUnit) {
    return `${unitLabel(emptyUnit) || HANDOVER_TEMPLATES[emptyUnit].label}床位数需大于 0`
  }
  if (current.nursingItems.length === 0) {
    return '护理指标清单至少保留一项'
  }
  if (current.nursingItems.some((item) => item.trim().length === 0)) {
    return '护理指标名称不能为空'
  }
  return ''
}

async function handleSave() {
  const current = form.value
  if (!current || !canEdit.value) {
    return
  }
  const message = validate(current)
  if (message) {
    ElMessage.warning(message)
    return
  }
  saving.value = true
  try {
    const payload = cloneSettings(current)
    applyThresholds(payload)
    const saved = normalize(await saveHandoverSettings(payload))
    form.value = cloneSettings(saved)
    ElMessage.success('交班设置已保存')
  } catch (error) {
    ElMessage.error(error instanceof Error && error.message ? error.message : '交班设置保存失败')
  } finally {
    saving.value = false
  }
}

function handleReset() {
  if (!initial.value || !canEdit.value) {
    return
  }
  form.value = cloneSettings(initial.value)
  newNursingItem.value = ''
  ElMessage.info('已恢复为初始配置')
}

onMounted(() => {
  void load()
})
</script>

<template>
  <section v-loading="loading" class="settings-page">
    <header class="page-head">
      <div>
        <h1 class="page-head__title">交班设置</h1>
        <p class="page-head__subtitle">
          维护班次模板、切日点、特殊患者规则、字段模板、角色权限与审核签名规则
        </p>
      </div>
      <div class="page-head__actions">
        <el-button :disabled="!canEdit" @click="handleReset">恢复默认</el-button>
        <el-button type="primary" :loading="saving" :disabled="!canEdit" @click="handleSave">
          保存设置
        </el-button>
      </div>
    </header>

    <el-alert
      v-if="!canEdit"
      class="readonly-alert"
      type="info"
      show-icon
      :closable="false"
      title="当前账号无交班设置编辑权限，页面仅可查看配置"
    />

    <template v-if="form">
      <!-- 班次与切点 -->
      <section class="panel">
        <div class="panel-head">
          <h2 class="panel-title">班次与切点</h2>
          <span class="panel-hint">夜班 00-08 归属前一交班日，切点默认 08:00</span>
        </div>
        <el-form label-width="150px" class="setting-form">
          <el-form-item label="交班日切点（时）">
            <el-select v-model="form.cutHour" :disabled="!canEdit" class="form-control">
              <el-option
                v-for="hour in CUT_HOUR_OPTIONS"
                :key="hour"
                :label="`${hour}:00`"
                :value="hour"
              />
            </el-select>
          </el-form-item>
          <el-form-item label="在区超时阈值（小时）">
            <el-input-number
              v-model="form.over72hHours"
              :min="24"
              :max="168"
              :step="1"
              step-strictly
              :disabled="!canEdit"
              controls-position="right"
              class="form-control"
            />
          </el-form-item>
          <el-form-item label="待转科阈值（小时）">
            <el-input-number
              v-model="form.pendingTransferHours"
              :min="1"
              :max="72"
              :step="1"
              step-strictly
              :disabled="!canEdit"
              controls-position="right"
              class="form-control"
            />
          </el-form-item>
        </el-form>
      </section>

      <!-- 班次模板与按日覆盖 -->
      <ShiftTemplatePanel
        v-model:templates="form.shiftTemplates"
        v-model:overrides="form.shiftOverrides"
        :can-edit="canEdit"
        :cut-hour="form.cutHour"
      />

      <!-- 候选规则 -->
      <section class="panel">
        <div class="panel-head">
          <h2 class="panel-title">特殊患者候选规则</h2>
          <span class="rule-count">
            已启用 <strong>{{ enabledCount }}</strong> / 共
            {{ SPECIAL_PATIENT_RULES.length }}
          </span>
        </div>
        <el-table :data="ruleRows" border size="small" class="rule-table">
          <el-table-column label="规则" min-width="240">
            <template #default="{ row }">
              <span class="rule-name">{{ row.label }}</span>
              <span v-if="row.hint" class="rule-hint">{{ row.hint }}</span>
            </template>
          </el-table-column>
          <el-table-column label="启用" width="90" align="center">
            <template #default="{ row }">
              <el-switch v-model="row.config.enabled" :disabled="!canEdit" />
            </template>
          </el-table-column>
          <el-table-column label="阈值（小时）" width="200" align="center">
            <template #default="{ row }">
              <el-input-number
                v-if="row.tag === 'OVER_72H'"
                v-model="form.over72hHours"
                :min="24"
                :max="168"
                size="small"
                :disabled="!canEdit || !row.config.enabled"
                controls-position="right"
              />
              <el-input-number
                v-else-if="row.tag === 'PENDING_TRANSFER'"
                v-model="form.pendingTransferHours"
                :min="1"
                :max="72"
                size="small"
                :disabled="!canEdit || !row.config.enabled"
                controls-position="right"
              />
              <span v-else class="rule-hint">—</span>
            </template>
          </el-table-column>
        </el-table>
        <p class="panel-footnote">阈值与上方「班次与切点」共用同一配置，保存时同步写入候选规则</p>
      </section>

      <!-- 自定义规则条件组合 -->
      <CustomRulePanel v-model:rules="form.customRules" :can-edit="canEdit" />

      <!-- 字段模板 -->
      <FieldTemplatePanel
        v-model:field-templates="form.fieldTemplates"
        v-model:custom-fields="form.customFields"
        :can-edit="canEdit"
      />

      <!-- 角色权限矩阵 -->
      <PermissionMatrixPanel v-model:permissions="form.permissions" :can-edit="canEdit" />

      <!-- 审核流与签名规则 -->
      <ReviewFlowPanel
        v-model:review-flow="form.reviewFlow"
        v-model:signature="form.signature"
        :can-edit="canEdit"
      />

      <!-- 护理指标 -->
      <section class="panel">
        <div class="panel-head">
          <h2 class="panel-title">护理指标清单</h2>
          <span class="panel-hint">共 {{ form.nursingItems.length }} 项</span>
        </div>
        <div class="nursing-tags">
          <el-tag
            v-for="(item, index) in form.nursingItems"
            :key="`${item}-${index}`"
            :closable="canEdit"
            :disable-transitions="true"
            type="info"
            @close="removeNursingItem(index)"
          >
            {{ item }}
          </el-tag>
          <el-empty
            v-if="form.nursingItems.length === 0"
            description="暂未配置护理指标"
            :image-size="50"
          />
        </div>
        <div v-if="canEdit" class="nursing-add">
          <el-input
            v-model="newNursingItem"
            class="nursing-add__input"
            placeholder="输入护理指标名称，回车添加"
            maxlength="20"
            @keyup.enter="addNursingItem"
          />
          <el-button @click="addNursingItem">添加</el-button>
        </div>
      </section>

      <!-- 单元床位 -->
      <section class="panel">
        <div class="panel-head">
          <h2 class="panel-title">单元床位</h2>
          <span class="panel-hint">用于交班本现有数交叉校验</span>
        </div>
        <div class="bed-grid">
          <div v-for="unit in HANDOVER_UNITS" :key="unit" class="bed-item">
            <span class="bed-item__label">
              {{ unitLabel(unit) || HANDOVER_TEMPLATES[unit].label }}
            </span>
            <el-input-number
              v-model="form.unitBeds[unit]"
              :min="1"
              :max="200"
              :step="1"
              step-strictly
              size="small"
              :disabled="!canEdit"
              controls-position="right"
            />
          </div>
        </div>
        <p class="bed-total">
          合计床位 <strong>{{ totalBeds }}</strong> 张
        </p>
      </section>

      <!-- 模板映射（只读） -->
      <TemplateMappingPanel />
    </template>
  </section>
</template>

<style scoped lang="scss">
.settings-page {
  min-height: 100%;
  padding: 22px 26px 32px;
  color: var(--color-text);
}

.page-head {
  display: flex;
  gap: 16px;
  align-items: center;
  justify-content: space-between;
}

.page-head__title {
  margin: 0;
  font-size: 22px;
  font-weight: 700;
  line-height: 1.3;
}

.page-head__subtitle {
  margin: 6px 0 0;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.page-head__actions {
  display: flex;
  gap: 10px;
  flex-shrink: 0;
}

.readonly-alert {
  margin-top: 16px;
}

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

.panel-footnote {
  margin: 10px 0 0;
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.setting-form {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
  gap: 0 24px;
}

.form-control {
  width: 180px;
}

.rule-count {
  color: var(--color-text-secondary);
  font-size: 11px;
}

.rule-count strong {
  color: var(--color-primary);
  font-size: var(--font-size-sm);
}

.rule-name {
  color: var(--color-text);
  font-size: var(--font-size-sm);
}

.rule-hint {
  margin-left: 8px;
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.nursing-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  align-items: center;
}

.nursing-add {
  display: flex;
  gap: 8px;
  align-items: center;
  margin-top: 12px;
}

.nursing-add__input {
  width: 260px;
}

.bed-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 12px;
}

.bed-item {
  display: flex;
  gap: 12px;
  align-items: center;
  justify-content: space-between;
  padding: 10px 12px;
  background: var(--color-bg-page);
  border: 1px solid var(--color-border);
  border-radius: 6px;
}

.bed-item__label {
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.bed-item :deep(.el-input-number) {
  width: 130px;
}

.bed-total {
  margin: 12px 0 0;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.bed-total strong {
  color: var(--color-primary);
  font-size: var(--font-size-sm);
}
</style>
