import type {
  ConsultationAction,
  ConsultationBizCategory,
  ConsultationForm,
  ConsultationMaterial,
  ConsultationMaterialForm,
  ConsultationOpinion,
  ConsultationOpinionQuery,
  ConsultationParticipant,
  ConsultationParticipantsPayload,
  ConsultationRequest,
  ConsultationSource,
} from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import type { PageData } from '@/shared/types/page-result'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 远程会诊演示数据。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 */

function isoAt(date: string, time: string) {
  return `${date}T${time}`
}

const consultationStore: ConsultationRequest[] = [
  {
    id: 1,
    consultationNo: 'CON-20261027-001',
    patientNo: 'PAT-20261027-003',
    patientName: '赵德海',
    gender: 'male',
    age: 68,
    organizationName: '新场镇卫生院',
    departmentName: '内科',
    chiefComplaint: '呼吸困难加重 2 天，活动后明显',
    applicantName: '王立新',
    targetHospitalName: '四川大学华西医院',
    targetDepartmentName: '呼吸内科',
    doctorName: '刘洋',
    note: '基层无创呼吸支持效果不佳，请求上级指导。',
    appointmentTime: '',
    status: 'PENDING',
    participants: [],
    createdAt: isoAt('2026-10-27', '09:12:00'),
    startedAt: null,
    finishedAt: null,
    canceledAt: null,
    version: 1,
  },
  {
    id: 2,
    consultationNo: 'CON-20261027-002',
    patientNo: 'PAT-20261027-005',
    patientName: '罗秀英',
    gender: 'female',
    age: 74,
    organizationName: '连界镇中心卫生院',
    departmentName: '急诊科',
    chiefComplaint: '突发左侧肢体无力 90 分钟',
    applicantName: '张伟民',
    targetHospitalName: '四川大学华西医院',
    targetDepartmentName: '神经内科',
    doctorName: '陈静',
    note: '基层溶栓评估能力不足，请求静脉溶栓指导。',
    appointmentTime: isoAt('2026-10-27', '10:30:00'),
    status: 'ONGOING',
    participants: [
      { id: 1, name: '陈静', departmentName: '神经内科' },
      { id: 2, name: '李建平', departmentName: '神经内科' },
    ],
    createdAt: isoAt('2026-10-27', '10:08:00'),
    startedAt: isoAt('2026-10-27', '10:26:00'),
    finishedAt: null,
    canceledAt: null,
    version: 1,
  },
  {
    id: 3,
    consultationNo: 'CON-20261026-004',
    patientNo: 'PAT-20261026-011',
    patientName: '康秀兰',
    gender: 'female',
    age: 71,
    organizationName: '镇西镇卫生院',
    departmentName: '心内科',
    chiefComplaint: '胸痛伴呼吸困难 3 小时，怀疑主动脉夹层',
    applicantName: '何俊',
    targetHospitalName: '四川大学华西医院',
    targetDepartmentName: '心脏大血管外科',
    doctorName: '王建华',
    note: '已完成会诊，建议转院进一步 CTA 检查。',
    appointmentTime: '',
    status: 'FINISHED',
    participants: [
      { id: 3, name: '王建华', departmentName: '心脏大血管外科' },
      { id: 4, name: '赵铁军', departmentName: '急诊外科' },
    ],
    createdAt: isoAt('2026-10-26', '16:20:00'),
    startedAt: isoAt('2026-10-26', '16:31:00'),
    finishedAt: isoAt('2026-10-26', '17:02:00'),
    canceledAt: null,
    version: 1,
  },
  {
    id: 4,
    consultationNo: 'CON-20261026-005',
    patientNo: 'PAT-20261026-014',
    patientName: '孙浩',
    gender: 'male',
    age: 34,
    organizationName: '新场镇卫生院',
    departmentName: '外科',
    chiefComplaint: '高处坠落致左下肢开放性骨折',
    applicantName: '杨光',
    targetHospitalName: '内江市第一人民医院',
    targetDepartmentName: '骨科',
    doctorName: '李敏',
    note: '患者已转运至内江一院，会诊取消。',
    appointmentTime: '',
    status: 'CANCELED',
    participants: [],
    createdAt: isoAt('2026-10-26', '11:05:00'),
    startedAt: null,
    finishedAt: null,
    canceledAt: isoAt('2026-10-26', '11:40:00'),
    version: 1,
  },
  {
    id: 5,
    consultationNo: 'CON-20261027-003',
    patientNo: 'PAT-20261027-008',
    patientName: '柳春燕',
    gender: 'female',
    age: 27,
    organizationName: '船石村卫生室',
    departmentName: '全科',
    chiefComplaint: '孕 38 周临产，基层无剖宫产条件',
    applicantName: '沈丹',
    targetHospitalName: '四川大学华西医院',
    targetDepartmentName: '产科',
    doctorName: '周雯',
    note: '请求预留产科床位并安排接诊。',
    appointmentTime: isoAt('2026-10-27', '14:00:00'),
    status: 'PENDING',
    participants: [],
    createdAt: isoAt('2026-10-27', '11:16:00'),
    startedAt: null,
    finishedAt: null,
    canceledAt: null,
    version: 1,
  },
  {
    id: 101,
    consultationNo: 'MON-20261029-001',
    patientNo: 'PAT-20261029-001',
    patientName: '冯建军',
    gender: 'male',
    age: 54,
    organizationName: '威远县界牌镇卫生院',
    departmentName: '观察区',
    chiefComplaint: '胸闷伴双下肢水肿 3 天',
    applicantName: '汤医生',
    targetHospitalName: '四川大学华西医院',
    targetDepartmentName: '重症医学科',
    doctorName: '远程监护组',
    note: '基层远程监护视频会话。',
    appointmentTime: '',
    status: 'ONGOING',
    participants: [],
    createdAt: isoAt('2026-10-29', '08:00:00'),
    startedAt: isoAt('2026-10-29', '08:05:00'),
    finishedAt: null,
    canceledAt: null,
    version: 1,
    bizCategory: 'MONITOR',
    source: 'GRASSROOTS',
    roomName: '观察床 1',
    remoteUrl: 'https://demo.huaxi.local/monitor/room-101',
    rtcStatus: 'ONLINE',
  },
  {
    id: 102,
    consultationNo: 'MON-20261029-002',
    patientNo: 'PAT-20261029-002',
    patientName: '吴明涛',
    gender: 'male',
    age: 55,
    organizationName: '威远县越溪镇卫生院',
    departmentName: '观察区',
    chiefComplaint: '重症肺炎恢复期',
    applicantName: '李医生',
    targetHospitalName: '四川大学华西医院',
    targetDepartmentName: '呼吸内科',
    doctorName: '远程监护组',
    note: '基层远程监护视频会话。',
    appointmentTime: '',
    status: 'ONGOING',
    participants: [],
    createdAt: isoAt('2026-10-29', '08:10:00'),
    startedAt: isoAt('2026-10-29', '08:15:00'),
    finishedAt: null,
    canceledAt: null,
    version: 1,
    bizCategory: 'MONITOR',
    source: 'GRASSROOTS',
    roomName: '观察床 2',
    remoteUrl: 'https://demo.huaxi.local/monitor/room-102',
    rtcStatus: 'ONLINE',
  },
  {
    id: 103,
    consultationNo: 'MON-20261029-003',
    patientNo: 'PAT-20261029-003',
    patientName: '吴明超',
    gender: 'male',
    age: 33,
    organizationName: '威远县界牌镇卫生院',
    departmentName: '观察区',
    chiefComplaint: '先天性心脏病术后监护',
    applicantName: '汤医生',
    targetHospitalName: '四川大学华西医院',
    targetDepartmentName: '心脏大血管外科',
    doctorName: '远程监护组',
    note: '基层远程监护视频会话。',
    appointmentTime: '',
    status: 'ONGOING',
    participants: [],
    createdAt: isoAt('2026-10-29', '08:20:00'),
    startedAt: isoAt('2026-10-29', '08:25:00'),
    finishedAt: null,
    canceledAt: null,
    version: 1,
    bizCategory: 'MONITOR',
    source: 'GRASSROOTS',
    roomName: '观察床 3',
    remoteUrl: 'https://demo.huaxi.local/monitor/room-103',
    rtcStatus: 'ONLINE',
  },
  {
    id: 104,
    consultationNo: 'MON-20261029-004',
    patientNo: 'PAT-20261029-004',
    patientName: '冯建军',
    gender: 'male',
    age: 54,
    organizationName: '威远县越溪镇卫生院',
    departmentName: '观察区',
    chiefComplaint: '胸闷伴双下肢水肿 3 天',
    applicantName: '李医生',
    targetHospitalName: '四川大学华西医院',
    targetDepartmentName: '重症医学科',
    doctorName: '远程监护组',
    note: '基层远程监护视频会话。',
    appointmentTime: '',
    status: 'ONGOING',
    participants: [],
    createdAt: isoAt('2026-10-29', '08:30:00'),
    startedAt: isoAt('2026-10-29', '08:35:00'),
    finishedAt: null,
    canceledAt: null,
    version: 1,
    bizCategory: 'MONITOR',
    source: 'GRASSROOTS',
    roomName: '观察床 4',
    remoteUrl: 'https://demo.huaxi.local/monitor/room-104',
    rtcStatus: 'ONLINE',
  },
]

const materialStore: ConsultationMaterial[] = [
  {
    id: 1,
    consultationId: 1,
    fileName: '胸部CT报告.pdf',
    fileType: 'PDF',
    fileSize: 2_310_000,
    category: '影像资料',
    uploadedAt: isoAt('2026-10-27', '09:15:00'),
    uploadedBy: '王立新',
  },
  {
    id: 2,
    consultationId: 1,
    fileName: '心电图.jpg',
    fileType: 'JPG',
    fileSize: 860_000,
    category: '检验报告',
    uploadedAt: isoAt('2026-10-27', '09:18:00'),
    uploadedBy: '王立新',
  },
  {
    id: 3,
    consultationId: 1,
    fileName: '入院记录.pdf',
    fileType: 'PDF',
    fileSize: 1_120_000,
    category: '病历文书',
    uploadedAt: isoAt('2026-10-27', '09:20:00'),
    uploadedBy: '王立新',
  },
  {
    id: 4,
    consultationId: 2,
    fileName: '头颅CT平扫.pdf',
    fileType: 'PDF',
    fileSize: 2_840_000,
    category: '影像资料',
    uploadedAt: isoAt('2026-10-27', '10:12:00'),
    uploadedBy: '张伟民',
  },
  {
    id: 5,
    consultationId: 2,
    fileName: '溶栓评估表.pdf',
    fileType: 'PDF',
    fileSize: 640_000,
    category: '病历文书',
    uploadedAt: isoAt('2026-10-27', '10:15:00'),
    uploadedBy: '张伟民',
  },
  {
    id: 6,
    consultationId: 3,
    fileName: '主动脉CTA影像.png',
    fileType: 'PNG',
    fileSize: 3_460_000,
    category: '影像资料',
    uploadedAt: isoAt('2026-10-26', '16:24:00'),
    uploadedBy: '何俊',
  },
]

const opinionStore: ConsultationOpinion[] = [
  {
    id: 1,
    consultationId: 2,
    authorName: '陈静',
    content: '已阅头颅 CT，未见出血，符合静脉溶栓时间窗要求。',
    createdAt: isoAt('2026-10-27', '10:28:00'),
  },
  {
    id: 2,
    consultationId: 2,
    authorName: '李建平',
    content: '建议立即启动 rt-PA 静脉溶栓，溶栓前复核血糖与凝血功能。',
    createdAt: isoAt('2026-10-27', '10:31:00'),
  },
  {
    id: 3,
    consultationId: 2,
    authorName: '张伟民',
    content: '凝血功能已回报，INR 1.1，血糖 6.4 mmol/L。',
    createdAt: isoAt('2026-10-27', '10:35:00'),
  },
  {
    id: 4,
    consultationId: 2,
    authorName: '陈静',
    content: '同意溶栓，剂量按 0.9 mg/kg 计算，10% 推注，其余 1 小时内泵入。',
    createdAt: isoAt('2026-10-27', '10:38:00'),
  },
  {
    id: 5,
    consultationId: 2,
    authorName: '李建平',
    content: '溶栓期间密切监测血压与神经功能，出现异常立即复查 CT。',
    createdAt: isoAt('2026-10-27', '10:42:00'),
  },
  {
    id: 6,
    consultationId: 2,
    authorName: '张伟民',
    content: '已开始溶栓，生命体征平稳。',
    createdAt: isoAt('2026-10-27', '10:50:00'),
  },
  {
    id: 7,
    consultationId: 2,
    authorName: '陈静',
    content: '溶栓后 1 小时 NIHSS 评分较前下降 3 分，继续观察。',
    createdAt: isoAt('2026-10-27', '11:52:00'),
  },
  {
    id: 8,
    consultationId: 3,
    authorName: '王建华',
    content: 'CTA 提示 B 型夹层，建议尽快转院行腔内修复。',
    createdAt: isoAt('2026-10-26', '16:56:00'),
  },
]

const doctors = ['刘洋', '陈静', '王建华', '李敏', '周雯', '赵铁军']

let nextConsultationId = 6
let nextMaterialId = 7
let nextOpinionId = 9
let nextParticipantId = 5

function cloneConsultation(row: ConsultationRequest): ConsultationRequest {
  return { ...row, participants: row.participants.map((item) => ({ ...item })) }
}

function findConsultation(id: number) {
  const row = consultationStore.find((item) => item.id === id)
  if (!row) {
    throw new Error('会诊记录不存在')
  }
  return row
}

function paginate<T>(rows: T[], pageNum: number, pageSize: number): PageData<T> {
  const start = (pageNum - 1) * pageSize
  return { list: rows.slice(start, start + pageSize), total: rows.length }
}

export interface ConsultationListQuery {
  source?: ConsultationSource
  bizCategory?: ConsultationBizCategory
}

/** 会诊列表 · GET /consultations，默认只返回远程会诊（bizCategory=CONSULT）。 */
export async function mockConsultationList(
  query: ConsultationListQuery = {},
): Promise<ConsultationRequest[]> {
  await mockDelay(280)
  const bizCategory = query.bizCategory ?? 'CONSULT'
  return consultationStore
    .filter((row) => (row.bizCategory ?? 'CONSULT') === bizCategory)
    .filter((row) => !query.source || row.source === query.source)
    .map(cloneConsultation)
}

/** 基层远程监护视频会话数（与 GET /grassroots-monitor/summary 口径一致）。 */
export function getMonitorConsultationCount(): number {
  return consultationStore.filter(
    (row) => row.bizCategory === 'MONITOR' && row.source === 'GRASSROOTS',
  ).length
}

/** 基层远程监护视频会话 · GET /consultations?source=GRASSROOTS&bizCategory=MONITOR */
export function mockMonitorConsultations(): Promise<ConsultationRequest[]> {
  return mockConsultationList({ source: 'GRASSROOTS', bizCategory: 'MONITOR' })
}

/** 入会链接 · 短时效现签。 */
export async function mockConsultationJoinUrl(id: number): Promise<string> {
  await mockDelay(180)
  const row = findConsultation(id)
  if ((row.rtcStatus ?? 'ONLINE') !== 'ONLINE') {
    throw new Error('视频会话不在线，无法获取入会链接')
  }
  const expireAt = Date.now() + 10 * 60 * 1000
  return `https://demo.huaxi.local/consultation/join/${id}?token=${id}-${expireAt}&expireAt=${new Date(expireAt).toISOString()}`
}

/** 会诊详情 · GET /consultations/{id} */
export async function mockConsultationDetail(id: number): Promise<ConsultationRequest> {
  await mockDelay(220)
  return cloneConsultation(findConsultation(id))
}

/** 会诊可分配医生 · GET /consultations/doctors */
export async function mockConsultationDoctors(): Promise<string[]> {
  await mockDelay(200)
  return [...doctors]
}

/** 修改会诊 · PUT /consultations/{id} */
export async function mockUpdateConsultation(
  id: number,
  form: ConsultationForm,
): Promise<ConsultationRequest> {
  await mockDelay(360)
  const row = findConsultation(id)
  if (row.status === 'FINISHED' || row.status === 'CANCELED') {
    throw new Error('已结束的会诊不可修改')
  }
  row.patientName = form.patientName.trim()
  row.patientNo = form.patientNo.trim()
  row.gender = form.gender
  row.age = form.age ?? row.age
  row.chiefComplaint = form.chiefComplaint.trim()
  row.organizationName = form.organizationName.trim()
  row.departmentName = form.departmentName.trim()
  row.targetHospitalName = form.targetHospitalName.trim()
  row.targetDepartmentName = form.targetDepartmentName.trim()
  row.doctorName = form.doctorName.trim()
  row.note = form.note.trim()
  row.appointmentTime = form.appointmentTime
  row.version += 1
  return cloneConsultation(row)
}

/** 开始 / 结束 / 取消会诊 · POST /consultations/{id}/start | /finish | /cancel */
export async function mockConsultationAction(
  id: number,
  action: ConsultationAction,
): Promise<ConsultationRequest> {
  await mockDelay(320)
  const row = findConsultation(id)
  const now = new Date().toISOString()

  if (action === 'start') {
    if (row.status !== 'PENDING') {
      throw new Error('仅待开始的会诊可以开始')
    }
    row.status = 'ONGOING'
    row.startedAt = now
  } else if (action === 'finish') {
    if (row.status !== 'ONGOING') {
      throw new Error('仅会诊中的记录可以结束')
    }
    row.status = 'FINISHED'
    row.finishedAt = now
  } else {
    if (row.status !== 'PENDING') {
      throw new Error('仅待开始的会诊可以取消')
    }
    row.status = 'CANCELED'
    row.canceledAt = now
  }
  row.version += 1
  return cloneConsultation(row)
}

/** 追加参与人 · POST /consultations/{id}/participants */
export async function mockAddParticipants(
  id: number,
  payload: ConsultationParticipantsPayload,
): Promise<ConsultationRequest> {
  await mockDelay(300)
  const row = findConsultation(id)
  if (row.status === 'FINISHED' || row.status === 'CANCELED') {
    throw new Error('已结束的会诊不可追加参与人')
  }
  const names = payload.participantNames.map((name) => name.trim()).filter(Boolean)
  if (names.length === 0) {
    throw new Error('请选择要追加的参与人')
  }
  for (const name of names) {
    if (row.participants.some((item) => item.name === name)) {
      continue
    }
    const participant: ConsultationParticipant = {
      id: nextParticipantId,
      name,
      departmentName: row.targetDepartmentName,
    }
    nextParticipantId += 1
    row.participants.push(participant)
  }
  row.version += 1
  return cloneConsultation(row)
}

/** 过程意见 · GET /consultations/{id}/opinions（服务端分页） */
export async function mockConsultationOpinions(
  query: ConsultationOpinionQuery,
): Promise<PageData<ConsultationOpinion>> {
  await mockDelay(260)
  const rows = opinionStore
    .filter((row) => row.consultationId === query.consultationId)
    .sort((a, b) => b.createdAt.localeCompare(a.createdAt))
    .map((row) => ({ ...row }))
  return paginate(rows, query.pageNum, query.pageSize)
}

/** 提交过程意见 · POST /consultations/{id}/opinions */
export async function mockSubmitOpinion(
  consultationId: number,
  payload: { content: string },
): Promise<ConsultationOpinion> {
  await mockDelay(320)
  const row = findConsultation(consultationId)
  if (row.status === 'PENDING' || row.status === 'CANCELED') {
    throw new Error('当前状态无法提交会诊意见')
  }
  const content = payload.content.trim()
  if (!content) {
    throw new Error('请输入会诊意见')
  }
  const opinion: ConsultationOpinion = {
    id: nextOpinionId,
    consultationId,
    authorName: row.doctorName || '本院医生',
    content,
    createdAt: new Date().toISOString(),
  }
  nextOpinionId += 1
  opinionStore.push(opinion)
  return { ...opinion }
}

/** 会诊素材 · GET /consultations/{id}/materials */
export async function mockConsultationMaterials(id: number): Promise<ConsultationMaterial[]> {
  await mockDelay(240)
  findConsultation(id)
  return materialStore.filter((row) => row.consultationId === id).map((row) => ({ ...row }))
}

/** 新增会诊素材 · POST /consultations/{id}/materials */
export async function mockAddMaterial(
  id: number,
  form: ConsultationMaterialForm,
): Promise<ConsultationMaterial> {
  await mockDelay(300)
  const row = findConsultation(id)
  const fileName = form.fileName.trim()
  if (!fileName) {
    throw new Error('请输入素材名称')
  }
  const material: ConsultationMaterial = {
    id: nextMaterialId,
    consultationId: id,
    fileName,
    fileType: fileName.includes('.') ? fileName.split('.').pop()!.toUpperCase() : 'FILE',
    fileSize: form.fileSize,
    category: form.category,
    uploadedAt: new Date().toISOString(),
    uploadedBy: row.doctorName || '本院医生',
  }
  nextMaterialId += 1
  materialStore.push(material)
  return { ...material }
}

/** 删除会诊素材 · DELETE /consultations/{id}/materials/{materialId} */
export async function mockDeleteMaterial(id: number, materialId: number): Promise<void> {
  await mockDelay(260)
  const index = materialStore.findIndex((row) => row.consultationId === id && row.id === materialId)
  if (index < 0) {
    throw new Error('素材不存在或已被删除')
  }
  materialStore.splice(index, 1)
}

export interface ConsultationCreateOptions {
  bizCategory?: ConsultationBizCategory
  source?: ConsultationSource
  roomName?: string
  rtcStatus?: 'ONLINE' | 'OFFLINE'
}

/** 发起会诊 · POST /consultations */
export async function mockCreateConsultation(
  form: ConsultationForm,
  options: ConsultationCreateOptions = {},
): Promise<ConsultationRequest> {
  await mockDelay(400)
  const today = new Date()
  const datePart = `${today.getFullYear()}${String(today.getMonth() + 1).padStart(2, '0')}${String(
    today.getDate(),
  ).padStart(2, '0')}`
  const created: ConsultationRequest = {
    id: nextConsultationId,
    consultationNo: `CON-${datePart}-${String(nextConsultationId).padStart(3, '0')}`,
    patientNo: form.patientNo.trim(),
    patientName: form.patientName.trim(),
    gender: form.gender,
    age: form.age ?? 0,
    organizationName: form.organizationName.trim(),
    departmentName: form.departmentName.trim(),
    chiefComplaint: form.chiefComplaint.trim(),
    applicantName: '本院医生',
    targetHospitalName: form.targetHospitalName.trim(),
    targetDepartmentName: form.targetDepartmentName.trim(),
    doctorName: form.doctorName.trim(),
    note: form.note.trim(),
    appointmentTime: form.appointmentTime,
    status: 'PENDING',
    participants: [],
    createdAt: today.toISOString(),
    startedAt: null,
    finishedAt: null,
    canceledAt: null,
    version: 1,
    bizCategory: options.bizCategory ?? 'CONSULT',
    source: options.source,
    roomName: options.roomName,
    rtcStatus: options.rtcStatus,
  }
  nextConsultationId += 1
  consultationStore.unshift(created)
  return cloneConsultation(created)
}
