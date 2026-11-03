import type {
  RegisterForm,
  RegisterResult,
} from '@/features/emergency-dispatch/patient-register/types/registration'
import { createTemporaryPatientNo } from '@/features/emergency-dispatch/patient-register/utils/temporary-patient-no'
import { mockDelay } from '@/mocks/mock-delay'
import { createRegisteredPatient } from '@/mocks/patient-mock'
import { formatDate } from '@/utils/format-date'

/**
 * 患者登记演示数据。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 */
/** 语音演示数据；不含患者类型与临时编号，避免覆盖用户已选择的登记方式。 */
const VOICE_DEMO: Omit<RegisterForm, 'patientType' | 'temporaryNo'> = {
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

/** 证件识别演示结果（身份证：姓名 / 性别 / 年龄 / 电话）。 */
const ID_DEMO: Pick<RegisterForm, 'name' | 'gender' | 'age' | 'phone'> = {
  name: '陈志强',
  gender: 'male',
  age: 47,
  phone: '13912345678',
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

let offlineSimulated = false

/** 演示用：页面上的「模拟断网」开关通过它控制提交结果，接正式接口后删除。 */
export function setMockOffline(value: boolean) {
  offlineSimulated = value
}

/** 真实离线（浏览器离线）或演示开关打开时，都按断网处理。 */
export function isMockOffline() {
  return offlineSimulated || (typeof navigator !== 'undefined' && !navigator.onLine)
}

export async function mockVoiceRecognize() {
  await mockDelay(450)
  return {
    ...VOICE_DEMO,
    symptoms: [...VOICE_DEMO.symptoms],
    vitalSigns: { ...VOICE_DEMO.vitalSigns },
  }
}

/** 证件识别：模拟 OCR 扫描后返回证件字段。 */
export async function mockIdRecognize() {
  await mockDelay(1200)
  return { ...ID_DEMO }
}

/** 正式患者编号：演示环境用「日期 + 本机自增序号」保证当次会话内不重复。 */
function nextFormalPatientNo() {
  registeredCount += 1
  return `PAT-${formatDate(new Date(), 'YYYYMMDD')}-${String(registeredCount).padStart(3, '0')}`
}

/** 列表主诉：优先取已选症状，未选症状时用情况补充兜底。 */
function buildChiefComplaint(form: RegisterForm) {
  const symptoms = form.symptoms.join('、')
  if (symptoms) {
    return symptoms
  }
  const note = form.note.trim()
  return note ? note.slice(0, 40) : '待补充主诉'
}

export async function mockRegisterPatient(form: RegisterForm): Promise<RegisterResult> {
  // 断网演示时延长等待，便于观察「待同步」状态。
  await mockDelay(isMockOffline() ? 1200 : 400)
  if (isMockOffline()) {
    throw new Error('网络不可用，请检查网络后重试')
  }
  const isTemporary = form.patientType === 'temporary'
  // 临时患者直接使用系统生成的编号，不需要用户填写姓名。
  const patientNo = isTemporary
    ? form.temporaryNo || createTemporaryPatientNo()
    : nextFormalPatientNo()
  const row = createRegisteredPatient({
    patientNo,
    name: isTemporary ? '临时患者' : form.name.trim(),
    gender: form.gender,
    age: form.age ?? 0,
    phone: form.phone.trim(),
    organizationName: form.organizationName.trim(),
    departmentName: form.departmentName.trim(),
    chiefComplaint: buildChiefComplaint(form),
    symptoms: [...form.symptoms],
    note: form.note.trim(),
    vitalSigns: { ...form.vitalSigns },
  })
  return { patientNo: row.patientNo, name: row.name }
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
