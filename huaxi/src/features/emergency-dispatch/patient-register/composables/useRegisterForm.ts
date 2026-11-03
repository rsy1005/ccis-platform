import type {
  RegisterForm,
  RegisterPatientType,
} from '@/features/emergency-dispatch/patient-register/types/registration'
import { ElMessage } from 'element-plus'
import { reactive, ref } from 'vue'
import { useFormValidate } from '@/composables/useFormValidate'
import { REGISTER_RULES } from '@/features/emergency-dispatch/patient-register/constants/register-options'
import { createTemporaryPatientNo } from '@/features/emergency-dispatch/patient-register/utils/temporary-patient-no'
import { mockIdRecognize, mockVoiceRecognize } from '@/mocks/patient-register-mock'

/**
 * 患者登记表单的函数层：表单状态、字段处理函数与校验入口。
 * 视图只负责模板绑定，不直接修改表单字段。
 */
export function useRegisterForm() {
  const { formRef, validate, clearValidate } = useFormValidate<RegisterForm>(REGISTER_RULES)

  const form = reactive<RegisterForm>({
    organizationName: '威远县人民医院',
    departmentName: '',
    name: '',
    gender: 'male',
    age: undefined,
    phone: '',
    symptoms: [],
    note: '',
    vitalSigns: {},
    patientType: 'named',
    temporaryNo: '',
  })

  const voiceLoading = ref(false)

  /** 切换患者类型：临时患者由系统生成不重复编号，切回实名患者时清掉临时编号。 */
  function selectPatientType(type: RegisterPatientType) {
    if (form.patientType === type) {
      return
    }
    form.patientType = type
    form.temporaryNo = type === 'temporary' ? createTemporaryPatientNo() : ''
    clearValidate()
  }

  function handlePatientTypeChange(value: string | number | boolean | undefined) {
    selectPatientType(value === 'temporary' ? 'temporary' : 'named')
  }

  function handleGenderChange(value: string | number | boolean | undefined) {
    form.gender = value === 'female' ? 'female' : 'male'
  }

  function handleSymptomsChange(values: (string | number | boolean)[]) {
    form.symptoms = values.map((value) => String(value))
  }

  function handleVoiceStart() {
    ElMessage.info('语音听写为演示功能，可点击「演示短语」查看识别效果。')
  }

  async function handleVoiceDemo() {
    if (voiceLoading.value) {
      return
    }
    voiceLoading.value = true
    try {
      // 演示数据不含患者类型与临时编号，不会覆盖已选择的登记方式。
      Object.assign(form, await mockVoiceRecognize())
      clearValidate()
    } finally {
      voiceLoading.value = false
    }
  }

  /** 证件识别（OCR 演示）结果写入表单。 */
  async function applyIdScan() {
    Object.assign(form, await mockIdRecognize())
    clearValidate()
  }

  return {
    formRef,
    form,
    voiceLoading,
    handlePatientTypeChange,
    handleGenderChange,
    handleSymptomsChange,
    handleVoiceStart,
    handleVoiceDemo,
    applyIdScan,
    validate,
    clearValidate,
  }
}
