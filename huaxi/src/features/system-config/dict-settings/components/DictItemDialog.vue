<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { DictDisplayConfig } from '@/features/system-config/dict-settings/constants/dict-display'
import type { DictItemPayload, DictItemRow } from '@/shared/api/dict-settings-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { requiredText } from '@/constants/validation'
import { saveDictItem } from '@/shared/api/dict-settings-api'

interface DictItemForm {
  label: string
  value: string
  color: string
  sort: number
  enabled: boolean
  remark: string
}

const props = defineProps<{
  modelValue: boolean
  dictCode: string
  item: DictItemRow | null
  display: DictDisplayConfig
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  saved: []
}>()

const EMPTY_FORM: DictItemForm = {
  label: '',
  value: '',
  color: '',
  sort: 0,
  enabled: true,
  remark: '',
}

const formRef = ref<FormInstance>()
const form = ref<DictItemForm>({ ...EMPTY_FORM })
const rules = computed<FormRules<DictItemForm>>(() => ({
  label: [requiredText(`请输入${props.display.nameLabel}`)],
  value: [requiredText(`请输入${props.display.valueLabel}`)],
}))

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const isEdit = computed(() => props.item !== null)

const dialogTitle = computed(() => `${isEdit.value ? '编辑' : '新增'}${props.display.addLabel}`)

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    const item = props.item
    form.value = item
      ? {
          label: item.label,
          value: String(item.value),
          color: item.color,
          sort: item.sort,
          enabled: item.enabled,
          remark: item.remark ?? '',
        }
      : { ...EMPTY_FORM }
    void nextTick(() => formRef.value?.clearValidate())
  },
)

function parseValue(raw: string): string | number {
  const value = raw.trim()
  return /^-?\d+$/.test(value) ? Number(value) : value
}

async function handleSave() {
  if (!formRef.value) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  const payload: DictItemPayload = {
    ...(props.item ? { id: props.item.id } : {}),
    label: form.value.label.trim(),
    value: parseValue(form.value.value),
    color: form.value.color,
    sort: form.value.sort,
    enabled: form.value.enabled,
    remark: form.value.remark.trim(),
  }
  await saveDictItem(props.dictCode, payload)
  ElMessage.success(isEdit.value ? '已更新（演示）' : '已新增（演示）')
  emit('saved')
  visible.value = false
}
</script>

<template>
  <el-dialog v-model="visible" :title="dialogTitle" width="480px" :close-on-click-modal="false">
    <el-form ref="formRef" :model="form" :rules="rules" label-width="88px">
      <el-form-item :label="display.nameLabel" prop="label">
        <el-input v-model="form.label" :placeholder="`请输入${display.nameLabel}`" clearable />
      </el-form-item>
      <el-form-item :label="display.valueLabel" prop="value">
        <el-input v-model="form.value" :placeholder="display.valueHint" clearable />
      </el-form-item>
      <el-form-item :label="display.remarkLabel">
        <el-input
          v-model="form.remark"
          type="textarea"
          :rows="2"
          :placeholder="`${display.remarkLabel}（选填）`"
        />
      </el-form-item>
      <el-form-item label="排序">
        <el-input-number v-model="form.sort" :min="0" :max="999" class="dict-item-dialog__field" />
      </el-form-item>
      <el-form-item label="状态">
        <el-switch v-model="form.enabled" active-text="启用" inactive-text="停用" />
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="visible = false"> 取消 </el-button>
      <el-button type="primary" @click="handleSave"> 保存 </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.dict-item-dialog__field {
  width: 100%;
}
</style>
