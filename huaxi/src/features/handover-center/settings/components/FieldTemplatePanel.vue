<script setup lang="ts">
import type {
  CustomFieldDef,
  FieldEditorType,
  FieldTemplateConfig,
  TemplateSectionOverride,
} from '@/features/handover-center/types/handover-settings'
import type { HandoverUnit } from '@/features/handover-center/types/handover-unit'
import { ElMessage } from 'element-plus'
import { computed, ref } from 'vue'
import { useDict } from '@/composables/useDict'
import { HANDOVER_UNITS } from '@/features/handover-center/types/handover-unit'

defineProps<{
  canEdit: boolean
}>()
const fieldTemplates = defineModel<FieldTemplateConfig[]>('fieldTemplates', { required: true })
const customFields = defineModel<CustomFieldDef[]>('customFields', { required: true })

const { label: unitLabel } = useDict('handover_unit')

const currentUnit = ref<HandoverUnit>(HANDOVER_UNITS[0])
const newLabel = ref('')
const newType = ref<FieldEditorType>('text')

const UNIT_OPTIONS = computed(() =>
  HANDOVER_UNITS.map((unit) => ({ label: unitLabel(unit) || unit, value: unit })),
)

const currentConfig = computed(() =>
  fieldTemplates.value.find((item) => item.unit === currentUnit.value),
)

const unitCustomFields = computed(() =>
  customFields.value.filter((field) => field.unit === currentUnit.value),
)

function sectionFields(section: TemplateSectionOverride) {
  return section.fields
}

function addCustomField() {
  const label = newLabel.value.trim()
  if (!label) {
    ElMessage.warning('请输入自定义字段名称')
    return
  }
  const config = currentConfig.value
  if (!config) {
    return
  }
  const key = `custom-${currentUnit.value}-${Date.now()}`
  let section = config.sections.find((item) => item.key === 'custom')
  if (!section) {
    section = { key: 'custom', title: '自定义字段', enabled: true, fields: [] }
    config.sections.push(section)
  }
  section.fields.push({ key, label, enabled: true, required: false })
  customFields.value.push({
    key,
    label,
    type: newType.value,
    sectionKey: 'custom',
    unit: currentUnit.value,
  })
  newLabel.value = ''
  ElMessage.success(`已添加字段「${label}」`)
}

function removeCustomField(key: string) {
  const config = currentConfig.value
  const section = config?.sections.find((item) => item.key === 'custom')
  if (section) {
    section.fields = section.fields.filter((field) => field.key !== key)
  }
  const index = customFields.value.findIndex((field) => field.key === key)
  if (index >= 0) {
    customFields.value.splice(index, 1)
  }
}
</script>

<template>
  <section class="panel">
    <div class="panel-head">
      <h2 class="panel-title">字段模板</h2>
      <span class="panel-hint">关闭的区块 / 字段在填报页不渲染；必填字段提交时校验</span>
    </div>

    <el-segmented v-model="currentUnit" :options="UNIT_OPTIONS" size="small" class="unit-seg" />

    <div v-if="currentConfig" class="section-list">
      <div v-for="section in currentConfig.sections" :key="section.key" class="section-card">
        <div class="section-card__head">
          <span class="section-card__title">{{ section.title }}</span>
          <span class="section-card__switch">
            显示
            <el-switch v-model="section.enabled" :disabled="!canEdit" />
          </span>
        </div>

        <div v-if="section.enabled" class="field-list">
          <div v-for="field in sectionFields(section)" :key="field.key" class="field-row">
            <span class="field-row__label">{{ field.label }}</span>
            <span class="field-row__switch">
              显示
              <el-switch v-model="field.enabled" size="small" :disabled="!canEdit" />
            </span>
            <span class="field-row__switch">
              必填
              <el-switch v-model="field.required" size="small" :disabled="!canEdit" />
            </span>
            <el-button
              v-if="section.key === 'custom'"
              size="small"
              text
              type="danger"
              :disabled="!canEdit"
              @click="removeCustomField(field.key)"
            >
              删除
            </el-button>
          </div>
        </div>
      </div>
    </div>

    <div class="custom-add">
      <h3 class="custom-add__title">新增自定义字段（追加到「自定义字段」区块）</h3>
      <div class="custom-add__row">
        <el-input
          v-model="newLabel"
          size="small"
          placeholder="字段名称，如：交班注意事项"
          maxlength="20"
          :disabled="!canEdit"
          class="custom-add__label"
        />
        <el-select v-model="newType" size="small" :disabled="!canEdit" class="custom-add__type">
          <el-option label="单行文本" value="text" />
          <el-option label="多行文本" value="textarea" />
        </el-select>
        <el-button size="small" type="primary" :disabled="!canEdit" @click="addCustomField">
          添加字段
        </el-button>
      </div>
      <p v-if="unitCustomFields.length === 0" class="panel-footnote">当前单元暂无自定义字段</p>
    </div>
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

.panel-hint,
.panel-footnote {
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.panel-footnote {
  margin: 8px 0 0;
}

.unit-seg {
  margin-bottom: 12px;
}

.section-list {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
  gap: 12px;
}

.section-card {
  padding: 12px 14px;
  background: var(--color-bg-page);
  border: 1px solid var(--color-border);
  border-radius: 6px;
}

.section-card__head {
  display: flex;
  gap: 8px;
  align-items: center;
  justify-content: space-between;
}

.section-card__title {
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.section-card__switch,
.field-row__switch {
  display: flex;
  gap: 4px;
  align-items: center;
  color: var(--color-text-secondary);
  font-size: 11px;
}

.field-list {
  margin-top: 8px;
}

.field-row {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  align-items: center;
  padding: 4px 0;
  border-bottom: 1px dashed var(--color-border);
}

.field-row__label {
  flex: 1;
  min-width: 90px;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.custom-add {
  margin-top: 16px;
}

.custom-add__title {
  margin: 0 0 8px;
  color: var(--color-text);
  font-size: var(--font-size-xs);
  font-weight: 600;
}

.custom-add__row {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  align-items: center;
}

.custom-add__label {
  width: 220px;
}

.custom-add__type {
  width: 130px;
}
</style>
