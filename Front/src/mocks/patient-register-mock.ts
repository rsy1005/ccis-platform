import type {
  RegisterForm,
  RegisterResult,
} from '@/features/emergency-dispatch/patient-register/types/registration'
import { mockDelay } from '@/mocks/mock-delay'
import { formatDate } from '@/utils/format-date'

/**
 * 患者登记演示数据。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 */
const VOICE_DEMO: RegisterForm = {
  organizationName: '威远县人民医院',
  departmentName: '急诊科',
  name: '张伟',
  gender: 'male',
  age: 56,
  phone: '13800138000',
  symptoms: ['胸痛', '呼吸困难'],
  note: '胸痛 30 分钟，伴大汗，已含服硝酸甘油。',
}

let registeredCount = 0

export async function mockVoiceRecognize() {
  await mockDelay(450)
  return { ...VOICE_DEMO, symptoms: [...VOICE_DEMO.symptoms] }
}

export async function mockRegisterPatient(form: RegisterForm): Promise<RegisterResult> {
  await mockDelay(400)
  registeredCount += 1
  return {
    patientNo: `PAT-${formatDate(new Date(), 'YYYYMMDD')}-${String(registeredCount).padStart(3, '0')}`,
    name: form.name.trim(),
  }
}
