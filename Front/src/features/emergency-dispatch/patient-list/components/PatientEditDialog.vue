<script setup lang="ts">
import type { FormInstance, FormItemRule, FormRules } from 'element-plus'
import type {
  Gender,
  PatientGenderCode,
  PatientRow,
  PatientUpdatePayload,
} from '@/features/emergency-dispatch/patient-list/types/patient'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { requiredSelect, requiredText } from '@/constants/validation'
import { updatePatient } from '@/shared/api/patient-api'
import { getErrorMessage } from '@/utils/request'

interface PatientEditForm {
  name: string
  gender: Gender
  age: number
  phone: string
}

const props = defineProps<{
  modelValue: boolean
  row: PatientRow | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  updated: []
}>()

const GENDER_CODE: Record<Gender, PatientGenderCode> = {
  male: 'MALE',
  female: 'FEMALE',
  unknown: 'UNKNOWN',
}

const GENDER_OPTIONS: Array<{ value: Gender; label: string }> = [
  { value: 'male', label: '男' },
  { value: 'female', label: '女' },
  { value: 'unknown', label: '未知' },
]

const formRef = ref<FormInstance>()
const form = ref<PatientEditForm>({
  name: '',
  gender: 'male',
  age: 0,
  phone: '',
})
const saving = ref(false)
/** 手机号选填，填写时校验格式。 */
const optionalMobileRule: FormItemRule = {
  trigger: 'blur',
  validator: (_rule, value: string, callback) => {
    if (!value || /^1\d{10}$/.test(value)) {
      callback()
      return
    }
    callback(new Error('手机号码格式不正确'))
  },
}

const rules: FormRules<PatientEditForm> = {
  name: [requiredText('请输入姓名')],
  gender: [requiredSelect('请选择性别')],
  phone: [optionalMobileRule],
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
      ? { name: row.name, gender: row.gender, age: row.age, phone: row.phone }
      : { name: '', gender: 'male', age: 0, phone: '' }
    void nextTick(() => formRef.value?.clearValidate())
  },
)

async function handleSubmit() {
  if (!formRef.value || !props.row || saving.value) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  const payload: PatientUpdatePayload = {
    name: form.value.name.trim(),
    gender: GENDER_CODE[form.value.gender],
    age: form.value.age,
    phone: form.value.phone.trim(),
  }
  saving.value = true
  try {
    await updatePatient(props.row.id, payload)
    ElMessage.success('患者信息已修改')
    emit('updated')
    visible.value = false
  } catch (error) {
    ElMessage.error(getErrorMessage(error, '修改失败，请稍后重试。'))
  } finally {
    saving.value = false
  }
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
        <el-input-number v-model="form.age" :min="0" :max="150" controls-position="right" />
      </el-form-item>
      <el-form-item label="手机号" prop="phone">
        <el-input v-model="form.phone" placeholder="手机号（选填）" clearable />
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="visible = false"> 取消 </el-button>
      <el-button type="primary" :loading="saving" @click="handleSubmit"> 保存 </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.patient-edit-dialog__field {
  width: 100%;
}
</style>
