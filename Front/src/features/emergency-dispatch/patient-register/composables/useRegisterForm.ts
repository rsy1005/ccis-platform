import type {
  OcrGender,
  RegisterForm,
  RegisterGender,
  RegisterPatientType,
} from '@/features/emergency-dispatch/patient-register/types/registration'
import { ElMessage } from 'element-plus'
import { reactive, ref } from 'vue'
import { useFormValidate } from '@/composables/useFormValidate'
import { REGISTER_RULES } from '@/features/emergency-dispatch/patient-register/constants/register-options'
import { createTemporaryPatientNo } from '@/features/emergency-dispatch/patient-register/utils/temporary-patient-no'
import { mockVoiceRecognize } from '@/mocks/patient-register-mock'
import { recognizeIdCard } from '@/shared/api/ocr-api'
import { formatDate } from '@/utils/format-date'

/**
 * 证件照占位地址：所选图片仅本地缩略预览，后端暂无文件上传接口；
 * 接入上传后改为上传接口返回的 imageUrl。
 */
const ID_CARD_IMAGE_URL = 'https://demo.example.com/id-card/demo.jpg'

const GENDER_BY_OCR: Record<OcrGender, RegisterGender | null> = {
  MALE: 'male',
  FEMALE: 'female',
  UNKNOWN: null,
}

/** 按出生日期计算周岁；日期无效时返回 undefined。 */
function ageFromBirthDate(birthDate: string): number | undefined {
  const birth = new Date(`${birthDate}T00:00:00`)
  if (Number.isNaN(birth.getTime())) {
    return undefined
  }
  const today = new Date()
  let age = today.getFullYear() - birth.getFullYear()
  const birthdayPassed =
    today.getMonth() > birth.getMonth() ||
    (today.getMonth() === birth.getMonth() && today.getDate() >= birth.getDate())
  if (!birthdayPassed) {
    age -= 1
  }
  return age >= 0 ? age : undefined
}

let syncRecordSequence = 0

/**
 * 生成 120 同步接入演示单号：来源记录号（幂等键）与任务号均由系统带入，用户不可编辑。
 * 正式环境应从 120 推送报文原样取值，不做本地生成。
 */
function create120RecordNo(kind: 'SRC' | 'TASK'): string {
  syncRecordSequence += 1
  return `120-${kind}-${formatDate(new Date(), 'YYYYMMDD')}-${String(syncRecordSequence).padStart(3, '0')}`
}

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
    eventId: '',
    sourceId: create120RecordNo('SRC'),
    extTaskNo: create120RecordNo('TASK'),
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

  /** 证件识别结果写入表单：仅回填姓名、性别、年龄，其他字段保持人工填写。 */
  async function applyIdScan() {
    const { ocrResult } = await recognizeIdCard({ imageUrl: ID_CARD_IMAGE_URL })
    if (ocrResult.name) {
      form.name = ocrResult.name
    }
    const gender = GENDER_BY_OCR[ocrResult.gender]
    if (gender) {
      form.gender = gender
    }
    const age = ageFromBirthDate(ocrResult.birthDate)
    if (age !== undefined) {
      form.age = age
    }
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
