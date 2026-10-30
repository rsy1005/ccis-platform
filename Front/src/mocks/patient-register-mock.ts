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
  vitalSigns: {
    temperature: 37,
    heartRate: 102,
    respiratoryRate: 22,
    systolicPressure: 142,
    diastolicPressure: 88,
    oxygenSaturation: 94,
  },
}

/** 会诊邀请短信的演示参数，正式字段以短信服务接口文档为准。 */
export interface ConsultationInvitePayload {
  patientNo: string
  patientName: string
  phone: string
}

export interface ConsultationInviteResult {
  messageId: string
  sentAt: string
  phone: string
}

const INVITE_LINK_PREFIX = 'https://demo.example.com/pre-consult'

/** 生成会诊邀请短信文案；正式环境的链接与模板由短信服务返回。 */
export function buildConsultationSms(patientNo: string, patientName: string) {
  return `【华西急救】${patientName}（${patientNo}）已完成院前登记，点击链接进入院前远程会诊：${INVITE_LINK_PREFIX}/${patientNo}`
}

let registeredCount = 0
let inviteCount = 0

export async function mockVoiceRecognize() {
  await mockDelay(450)
  return {
    ...VOICE_DEMO,
    symptoms: [...VOICE_DEMO.symptoms],
    vitalSigns: { ...VOICE_DEMO.vitalSigns },
  }
}

export async function mockRegisterPatient(form: RegisterForm): Promise<RegisterResult> {
  await mockDelay(400)
  registeredCount += 1
  return {
    patientNo: `PAT-${formatDate(new Date(), 'YYYYMMDD')}-${String(registeredCount).padStart(3, '0')}`,
    name: form.name.trim(),
  }
}

/** 演示环境只模拟发送结果，不会真实触达短信通道。 */
export async function mockSendConsultationInvite(
  payload: ConsultationInvitePayload,
): Promise<ConsultationInviteResult> {
  await mockDelay(450)
  inviteCount += 1
  return {
    messageId: `SMS-${formatDate(new Date(), 'YYYYMMDDHHmmss')}-${String(inviteCount).padStart(2, '0')}`,
    sentAt: formatDate(new Date(), 'YYYY-MM-DD HH:mm'),
    phone: payload.phone,
  }
}
