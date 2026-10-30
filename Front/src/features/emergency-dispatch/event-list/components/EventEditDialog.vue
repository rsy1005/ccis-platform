<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type {
  EventRow,
  EventUpdatePayload,
  RiskLevel,
} from '@/features/emergency-dispatch/event-list/types/event'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { requiredSelect, requiredText } from '@/constants/validation'
import { saveEventDraft, updateEvent } from '@/shared/api/event-api'

interface EventEditForm {
  chiefComplaint: string
  provisionalDiagnosis: string
  address: string
  riskLevel: RiskLevel
}

const props = defineProps<{
  modelValue: boolean
  row: EventRow | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  updated: []
}>()

const RISK_OPTIONS: Array<{ value: RiskLevel; label: string }> = [
  { value: 'high', label: '高风险' },
  { value: 'medium', label: '中风险' },
  { value: 'low', label: '低风险' },
]

const formRef = ref<FormInstance>()
const form = ref<EventEditForm>({
  chiefComplaint: '',
  provisionalDiagnosis: '',
  address: '',
  riskLevel: 'medium',
})
const rules: FormRules<EventEditForm> = {
  chiefComplaint: [requiredText('请输入主诉')],
  address: [requiredText('请输入现场地址')],
  riskLevel: [requiredSelect('请选择风险等级')],
}

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    const row = props.row
    form.value = row
      ? {
          chiefComplaint: row.chiefComplaint,
          provisionalDiagnosis: row.provisionalDiagnosis ?? '',
          address: row.address,
          riskLevel: row.riskLevel,
        }
      : { chiefComplaint: '', provisionalDiagnosis: '', address: '', riskLevel: 'medium' }
    void nextTick(() => formRef.value?.clearValidate())
  },
)

async function handleSubmit() {
  if (!formRef.value || !props.row) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  const payload: EventUpdatePayload = {
    chiefComplaint: form.value.chiefComplaint.trim(),
    provisionalDiagnosis: form.value.provisionalDiagnosis.trim(),
    address: form.value.address.trim(),
    riskLevel: form.value.riskLevel,
  }
  await updateEvent(props.row.id, payload)
  ElMessage.success('事件信息已修改（演示）')
  emit('updated')
  visible.value = false
}

async function handleSaveDraft() {
  if (!props.row) {
    return
  }
  const payload: EventUpdatePayload = {
    chiefComplaint: form.value.chiefComplaint.trim(),
    provisionalDiagnosis: form.value.provisionalDiagnosis.trim(),
    address: form.value.address.trim(),
    riskLevel: form.value.riskLevel,
  }
  await saveEventDraft(props.row.id, payload)
  ElMessage.success('已保存为草稿（演示）')
  emit('updated')
  visible.value = false
}
</script>

<template>
  <el-dialog v-model="visible" title="修改事件信息" width="520px" :close-on-click-modal="false">
    <el-form ref="formRef" :model="form" :rules="rules" label-width="88px">
      <el-form-item label="主诉" prop="chiefComplaint">
        <el-input v-model="form.chiefComplaint" placeholder="请输入主诉" clearable />
      </el-form-item>
      <el-form-item label="拟诊">
        <el-input v-model="form.provisionalDiagnosis" placeholder="拟诊（选填）" clearable />
      </el-form-item>
      <el-form-item label="现场地址" prop="address">
        <el-input v-model="form.address" placeholder="请输入现场地址" clearable />
      </el-form-item>
      <el-form-item label="风险等级" prop="riskLevel">
        <el-select v-model="form.riskLevel" class="event-edit-dialog__field">
          <el-option
            v-for="item in RISK_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="visible = false"> 取消 </el-button>
      <el-button @click="handleSaveDraft"> 存草稿 </el-button>
      <el-button type="primary" @click="handleSubmit"> 保存 </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.event-edit-dialog__field {
  width: 100%;
}
</style>
