<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type {
  Gender,
  PatientRow,
  PatientUpdatePayload,
} from '@/features/emergency-dispatch/patient-list/types/patient'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { mobileRule, requiredSelect, requiredText } from '@/constants/validation'
import { mockUpdatePatient } from '@/mocks/patient-mock'

interface PatientEditForm {
  name: string
  gender: Gender
  age: number
  phone: string
  bedNo: string
  chiefComplaint: string
}

const props = defineProps<{
  modelValue: boolean
  row: PatientRow | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  updated: []
}>()

const GENDER_OPTIONS: Array<{ value: Gender; label: string }> = [
  { value: 'male', label: '男' },
  { value: 'female', label: '女' },
]

const formRef = ref<FormInstance>()
const form = ref<PatientEditForm>({
  name: '',
  gender: 'male',
  age: 0,
  phone: '',
  bedNo: '',
  chiefComplaint: '',
})
const rules: FormRules<PatientEditForm> = {
  name: [requiredText('请输入姓名')],
  gender: [requiredSelect('请选择性别')],
  phone: [requiredText('请输入手机号'), mobileRule],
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
          name: row.name,
          gender: row.gender,
          age: row.age,
          phone: row.phone,
          bedNo: row.bedNo ?? '',
          chiefComplaint: row.chiefComplaint,
        }
      : { name: '', gender: 'male', age: 0, phone: '', bedNo: '', chiefComplaint: '' }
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
  const payload: PatientUpdatePayload = {
    name: form.value.name.trim(),
    gender: form.value.gender,
    age: form.value.age,
    phone: form.value.phone.trim(),
    bedNo: form.value.bedNo.trim(),
    chiefComplaint: form.value.chiefComplaint.trim(),
  }
  await mockUpdatePatient(props.row.id, payload)
  ElMessage.success('患者信息已修改（演示）')
  emit('updated')
  visible.value = false
}
</script>

<template>
  <el-dialog v-model="visible" title="修改患者信息" width="520px" :close-on-click-modal="false">
    <el-form ref="formRef" :model="form" :rules="rules" label-width="88px">
      <el-form-item label="姓名" prop="name">
        <el-input v-model="form.name" placeholder="请输入姓名" clearable />
      </el-form-item>
      <el-form-item label="性别" prop="gender">
        <el-select v-model="form.gender" class="patient-edit-dialog__field">
          <el-option
            v-for="item in GENDER_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>
      <el-form-item label="年龄">
        <el-input-number v-model="form.age" :min="0" :max="200" controls-position="right" />
      </el-form-item>
      <el-form-item label="手机号" prop="phone">
        <el-input v-model="form.phone" placeholder="请输入手机号" clearable />
      </el-form-item>
      <el-form-item label="床位">
        <el-input v-model="form.bedNo" placeholder="床位（选填）" clearable />
      </el-form-item>
      <el-form-item label="主诉">
        <el-input
          v-model="form.chiefComplaint"
          type="textarea"
          :rows="2"
          placeholder="主诉（选填）"
        />
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="visible = false"> 取消 </el-button>
      <el-button type="primary" @click="handleSubmit"> 保存 </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.patient-edit-dialog__field {
  width: 100%;
}
</style>
