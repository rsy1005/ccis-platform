import type {
  OcrIdCardResult,
  Push120Payload,
  Push120Result,
  RegisterForm,
  SceneRegistrationPayload,
  SceneRegistrationResult,
} from '@/features/emergency-dispatch/patient-register/types/registration'
import { createTemporaryPatientNo } from '@/features/emergency-dispatch/patient-register/utils/temporary-patient-no'
import { mockDelay } from '@/mocks/mock-delay'
import { createRegisteredPatient } from '@/mocks/patient-mock'
import { formatDate } from '@/utils/format-date'

/**
 * 患者登记演示数据。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 */
/** 语音演示数据；不含患者类型、临时编号与 120 推送字段，避免覆盖用户已选择的登记方式。 */
const VOICE_DEMO: Omit<
  RegisterForm,
  'patientType' | 'temporaryNo' | 'sourceId' | 'extTaskNo' | 'eventId'
> = {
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

/** 证件识别演示结果，结构与后端 OCR 接口一致。 */
const ID_CARD_DEMO: OcrIdCardResult['ocrResult'] = {
  name: '陈志强',
  gender: 'MALE',
  idCardNo: '510***********1234',
  address: '成都市武侯区人民南路三段 18 号',
  birthDate: '1979-03-18',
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

/** 证件识别：模拟 OCR 扫描，按后端响应结构返回证件字段。 */
export async function mockIdCardOcr(imageUrl: string): Promise<OcrIdCardResult> {
  await mockDelay(1200)
  return {
    id: '64001',
    ocrType: 'ID_CARD',
    imageUrl,
    ocrResult: { ...ID_CARD_DEMO },
    confidence: 96.5,
    createdAt: formatDate(new Date(), 'YYYY-MM-DD HH:mm:ss'),
  }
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

/**
 * 现场登记建档 · POST /v1/registrations。
 * demoForm 只用于让演示患者列表带上页面录入的症状/体征，正式请求不会携带。
 */
export async function mockSceneRegistration(
  payload: SceneRegistrationPayload,
  demoForm?: RegisterForm,
): Promise<SceneRegistrationResult> {
  // 断网演示时延长等待，便于观察「待同步」状态。
  await mockDelay(isMockOffline() ? 1200 : 400)
  if (isMockOffline()) {
    throw new Error('网络不可用，请检查网络后重试')
  }

  const patientType = payload.patientType ?? 'FORMAL'
  const isTemporary = patientType === 'TEMP'
  if (!isTemporary && !payload.name?.trim()) {
    throw new Error('正式患者姓名不能为空')
  }

  // 临时编号由服务端发号；回传的编号已被占用时以新生成值为准。
  const tempNo = isTemporary ? payload.tempNo || createTemporaryPatientNo() : null
  const name = isTemporary
    ? payload.name?.trim() || `无名氏${(tempNo ?? '').slice(-4)}`
    : (payload.name ?? '').trim()
  const patientNo = nextFormalPatientNo()
  const gender = payload.gender ?? 'UNKNOWN'
  const patientGender = gender === 'FEMALE' ? 'female' : 'male'

  const row = createRegisteredPatient({
    patientNo,
    name,
    gender: patientGender,
    age: payload.age ?? 0,
    phone: payload.phone ?? '',
    organizationName: demoForm?.organizationName.trim() ?? '',
    departmentName: demoForm?.departmentName.trim() ?? '',
    chiefComplaint: demoForm ? buildChiefComplaint(demoForm) : '待补充主诉',
    symptoms: demoForm ? [...demoForm.symptoms] : [],
    note: demoForm?.note.trim() ?? '',
    vitalSigns: { ...(demoForm?.vitalSigns ?? {}) },
  })

  return {
    id: String(row.id + 50000),
    patientNo,
    tempNo,
    identityStatus: isTemporary ? 'PENDING' : 'FORMAL',
    name,
    patientType,
    gender,
    age: payload.age ?? null,
    ageUnit: payload.ageUnit ?? 'YEAR',
    phone: payload.phone ?? null,
    source: payload.source ?? 'MANUAL',
    eventId: payload.eventId ?? null,
    stage: 'PENDING',
    version: 0,
    createdAt: formatDate(new Date(), 'YYYY-MM-DD HH:mm:ss'),
    registration: {
      id: String(row.id + 60000),
      registrationNo: `REG-${formatDate(new Date(), 'YYYYMMDD')}-${String(row.id).padStart(3, '0')}`,
      channel: 'SCENE',
      status: 'DRAFT',
      checkStatus: 'UNCHECKED',
    },
  }
}

/** 120 推送结果按来源记录号缓存，模拟服务端按 sourceId 幂等。 */
const push120Results = new Map<string, Push120Result>()

/**
 * 120 患者推送登记 · POST /v1/registrations/120-push。
 * 首次推送创建患者与登记单，重复推送返回已有结果（created=false）。
 */
export async function mockPush120Registration(payload: Push120Payload): Promise<Push120Result> {
  await mockDelay(isMockOffline() ? 1200 : 400)
  if (isMockOffline()) {
    throw new Error('网络不可用，请检查网络后重试')
  }

  const existing = push120Results.get(payload.sourceId)
  if (existing) {
    return { ...existing, created: false }
  }

  const patientNo = nextFormalPatientNo()
  const name = payload.name?.trim() || `120患者${payload.sourceId}`
  const patientGender =
    payload.gender === 'FEMALE' ? 'female' : payload.gender === 'MALE' ? 'male' : 'unknown'
  const row = createRegisteredPatient({
    patientNo,
    name,
    gender: patientGender,
    age: payload.age ?? 0,
    phone: '',
    organizationName: '120 急救中心',
    departmentName: '',
    chiefComplaint: '待补充主诉',
    symptoms: [],
    note: payload.extTaskNo ? `120 任务号：${payload.extTaskNo}` : '',
    vitalSigns: {},
  })

  const result: Push120Result = {
    patientId: String(row.id + 50000),
    patientNo,
    registrationId: String(row.id + 60000),
    registrationNo: `REG-${formatDate(new Date(), 'YYYYMMDD')}-${String(row.id).padStart(3, '0')}`,
    source: 'EXT_120',
    sourceSystem: '120',
    sourceId: payload.sourceId,
    created: true,
    readOnly: true,
    createdAt: formatDate(new Date(), 'YYYY-MM-DD HH:mm:ss'),
  }
  push120Results.set(payload.sourceId, result)
  return result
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
