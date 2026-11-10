<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { PatientRow } from '@/features/emergency-dispatch/patient-list/types/patient'
import type {
  ConsultationDoctor,
  ConsultationForm,
  ConsultationListItem,
  ConsultationRequest,
} from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import { Clock } from '@element-plus/icons-vue'
import { computed, nextTick, ref, watch } from 'vue'
import { requiredText } from '@/constants/validation'
import { fetchConsultationDoctorsByName } from '@/shared/api/consultation-api'

const props = defineProps<{
  modelValue: boolean
  patient: PatientRow | null
  /** 传入会诊详情时切换为编辑模式 */
  consultation?: ConsultationRequest | ConsultationListItem | null
  submitting: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  submit: [form: ConsultationForm]
}>()

const EMPTY_FORM: ConsultationForm = {
  patientName: '',
  patientNo: '',
  gender: 'male',
  age: undefined,
  chiefComplaint: '',
  organizationName: '',
  departmentName: '',
  targetHospitalName: '',
  targetDepartmentName: '',
  doctorName: '',
  note: '',
  appointmentTime: '',
}

const rules: FormRules<ConsultationForm> = {
  patientName: [requiredText('请输入患者姓名')],
  chiefComplaint: [requiredText('请输入主诉')],
  targetHospitalName: [requiredText('请输入目标医院')],
  targetDepartmentName: [requiredText('请输入目标科室')],
}

const formRef = ref<FormInstance>()
const form = ref<ConsultationForm>({ ...EMPTY_FORM })
const doctorOptions = ref<ConsultationDoctor[]>([])
const doctorsLoading = ref(false)

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const isEdit = computed(() => Boolean(props.consultation))

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    form.value = { ...EMPTY_FORM }
    if (props.consultation && 'chiefComplaint' in props.consultation) {
      const detail = props.consultation
      form.value = {
        patientName: detail.patientName,
        patientNo: detail.patientNo,
        gender: detail.gender,
        age: detail.age,
        chiefComplaint: detail.chiefComplaint,
        organizationName: detail.organizationName,
        departmentName: detail.departmentName,
        targetHospitalName: detail.targetHospitalName,
        targetDepartmentName: detail.targetDepartmentName,
        doctorName: detail.doctorName,
        note: detail.note,
        appointmentTime: detail.appointmentTime,
      }
    } else if (props.patient) {
      form.value.patientName = props.patient.name
      form.value.patientNo = props.patient.patientNo
      form.value.gender = props.patient.gender
      form.value.age = props.patient.age
      form.value.chiefComplaint = props.patient.chiefComplaint
      form.value.organizationName = props.patient.organizationName
      form.value.departmentName = props.patient.departmentName
    }
    void nextTick(() => formRef.value?.clearValidate())
    void loadDoctors()
  },
)

/** 表单目标医院/科室变化后重新拉可呼医生（级联过滤）。 */
watch(
  () => [form.value.targetHospitalName, form.value.targetDepartmentName],
  () => {
    void loadDoctors()
  },
)

async function loadDoctors() {
  doctorsLoading.value = true
  try {
    const page = await fetchConsultationDoctorsByName(
      form.value.targetHospitalName || undefined,
      form.value.targetDepartmentName || undefined,
    )
    doctorOptions.value = page.list
  } finally {
    doctorsLoading.value = false
  }
}

async function handleSubmit() {
  if (!formRef.value || props.submitting) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  emit('submit', { ...form.value })
}
</script>

<template>
  <el-dialog
    v-model="visible"
    :title="isEdit ? '编辑会诊' : '发起会诊'"
    width="680px"
    :close-on-click-modal="false"
  >
    <el-form
      ref="formRef"
      :model="form"
      :rules="rules"
      label-width="110px"
      class="consultation-create"
    >
      <el-form-item label="患者姓名" prop="patientName">
        <el-input v-model="form.patientName" placeholder="请输入患者姓名" clearable />
      </el-form-item>
      <el-form-item label="患者ID" prop="patientNo">
        <el-input v-model="form.patientNo" readonly />
      </el-form-item>
      <el-form-item label="性别" prop="gender">
        <el-select v-model="form.gender" class="consultation-create__gender">
          <el-option label="男" value="male" />
          <el-option label="女" value="female" />
        </el-select>
      </el-form-item>
      <el-form-item label="年龄" prop="age">
        <el-input-number v-model="form.age" class="consultation-create__age" :min="0" :max="150" />
      </el-form-item>
      <el-form-item label="主诉" prop="chiefComplaint">
        <el-input
          v-model="form.chiefComplaint"
          type="textarea"
          :rows="2"
          placeholder="请输入主诉"
        />
      </el-form-item>
      <el-form-item label="发起医院" prop="organizationName">
        <el-input v-model="form.organizationName" readonly />
      </el-form-item>
      <el-form-item label="发起科室" prop="departmentName">
        <el-input v-model="form.departmentName" readonly />
      </el-form-item>
      <el-form-item label="目标医院" prop="targetHospitalName">
        <el-input v-model="form.targetHospitalName" placeholder="如 市医院" clearable />
      </el-form-item>
      <el-form-item label="目标科室" prop="targetDepartmentName">
        <el-input v-model="form.targetDepartmentName" placeholder="如 心血管内科" clearable />
      </el-form-item>
      <el-form-item label="指定医生" prop="doctorName">
        <el-select
          v-model="form.doctorName"
          class="consultation-create__field"
          placeholder="请选择"
          :loading="doctorsLoading"
        >
          <el-option
            v-for="doctor in doctorOptions"
            :key="doctor.userId"
            :label="doctor.name"
            :value="doctor.name"
          />
        </el-select>
      </el-form-item>
      <el-form-item label="备注" prop="note">
        <el-input v-model="form.note" type="textarea" :rows="2" placeholder="如 请尽快会诊" />
      </el-form-item>
      <el-form-item label="预约时间" prop="appointmentTime">
        <el-date-picker
          v-model="form.appointmentTime"
          class="consultation-create__field"
          type="datetime"
          placeholder="可选，不填立即会诊"
          value-format="YYYY-MM-DDTHH:mm:ss"
          :prefix-icon="Clock"
        />
      </el-form-item>
    </el-form>

    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="primary" :loading="submitting" @click="handleSubmit">
        {{ isEdit ? '保存修改' : '发起会诊' }}
      </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.consultation-create__field {
  width: 100%;
}

.consultation-create__gender {
  width: 140px;
}

.consultation-create__age {
  width: 150px;
}

.consultation-create :deep(.el-input-number .el-input__inner) {
  text-align: center;
}
</style>
