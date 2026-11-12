import type {
  ConsultationAcceptPayload,
  ConsultationAction,
  ConsultationActionResult,
  ConsultationAddParticipantPayload,
  ConsultationAssignment,
  ConsultationBizCategory,
  ConsultationCoordinationPayload,
  ConsultationCoordinationResult,
  ConsultationCreatePayload,
  ConsultationCreateResult,
  ConsultationDoctor,
  ConsultationDoctorQuery,
  ConsultationDutyQueue,
  ConsultationForm,
  ConsultationHandoverDecisionPayload,
  ConsultationHandoverPayload,
  ConsultationHandoverRecordItem,
  ConsultationHandoversResult,
  ConsultationJoinLink,
  ConsultationListItem,
  ConsultationListQuery,
  ConsultationMaterial,
  ConsultationMaterialForm,
  ConsultationOpinion,
  ConsultationOpinionQuery,
  ConsultationParticipant,
  ConsultationParticipantItem,
  ConsultationParticipantQuery,
  ConsultationParticipantsPayload,
  ConsultationQuickCreatePayload,
  ConsultationQuickCreateResult,
  ConsultationRequest,
  ConsultationRoomDetail,
  ConsultationSlaStatus,
  ConsultationSource,
  ConsultationStats,
  ConsultationUpdatePayload,
  ConsultationWorkspace,
  DutyQueueCreatePayload,
  DutyQueueCreateResult,
  DutyQueueListResult,
  DutyQueueQuery,
  DutyQueueStatusResult,
  UrgencyLevel,
  VehicleConsultationStatus,
} from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import type { PageData } from '@/shared/types/page-result'
import {
  CONSULTATION_WAITING_TIMEOUT_SECONDS,
  DUTY_ROSTERS,
  findDutyRoster,
} from '@/mocks/duty-data'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 远程会诊演示数据。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 */

function isoAt(date: string, time: string) {
  return `${date}T${time}`
}

function dutyFieldsFor(department: string, urgency: UrgencyLevel): Partial<ConsultationRequest> {
  const roster = findDutyRoster(department)
  return {
    urgencyLevel: urgency,
    assignedQueue: roster ? `${roster.hospital} · ${roster.department}` : `${department} 值班队列`,
    queueContact: roster?.fallbackContact,
    queuePhone: roster?.fallbackPhone,
    handoffHistory: [],
  }
}

/** 当前登录值班医生（演示用，与 Vue 中 CURRENT_DUTY_DOCTOR 必须保持一致） */
const CURRENT_DUTY_DOCTOR = '康焰'

const consultationStore: ConsultationRequest[] = [
  {
    id: 201,
    consultationNo: 'CON-20261102-010',
    patientNo: 'PAT-20261102-030',
    patientName: '王大爷',
    gender: 'male',
    age: 68,
    organizationName: '威远县新场镇卫生院',
    departmentName: '急诊科',
    chiefComplaint: '田间劳作突发意识丧失，现场心肺复苏2分钟',
    applicantName: '李医生',
    targetHospitalName: '四川大学华西医院',
    targetDepartmentName: '急诊科',
    doctorName: '',
    note: '紧急求助，未指定专家，直接进入华西急诊科值班队列',
    appointmentTime: '',
    status: 'WAITING_ACCEPT',
    participants: [],
    createdAt: isoAt('2026-11-02', '10:45:00'),
    startedAt: null,
    finishedAt: null,
    canceledAt: null,
    version: 1,
    ...dutyFieldsFor('急诊科', 'critical'),
    waitingSeconds: 180,
  },
  {
    id: 202,
    consultationNo: 'CON-20261102-011',
    patientNo: 'PAT-20261102-031',
    patientName: '临时患者（车祸外伤）',
    gender: 'female',
    age: 32,
    organizationName: '威远县连界镇卫生院',
    departmentName: '急诊科',
    chiefComplaint: '车祸外伤，右侧肢体活动障碍，呕吐一次',
    applicantName: '张医生',
    targetHospitalName: '四川大学华西医院',
    targetDepartmentName: '急诊科',
    doctorName: '',
    note: '',
    appointmentTime: '',
    status: 'WAITING_ACCEPT',
    participants: [],
    createdAt: isoAt('2026-11-02', '10:30:00'),
    startedAt: null,
    finishedAt: null,
    canceledAt: null,
    version: 1,
    ...dutyFieldsFor('急诊科', 'critical'),
    waitingSeconds: 2_700, // 45 分钟
  },
  {
    id: 203,
    consultationNo: 'CON-20261102-012',
    patientNo: 'PAT-20261102-032',
    patientName: '刘建国',
    gender: 'male',
    age: 56,
    organizationName: '清溪镇中心卫生院',
    departmentName: '心内科',
    chiefComplaint: '饮酒后剧烈胸痛，心电图提示广泛 ST 段抬高',
    applicantName: '王医生',
    targetHospitalName: '四川大学华西医院',
    targetDepartmentName: '心脏大血管外科',
    doctorName: '',
    note: '疑似急性心梗',
    appointmentTime: '',
    status: 'WAITING_ACCEPT',
    participants: [],
    createdAt: isoAt('2026-11-02', '08:15:00'),
    startedAt: null,
    finishedAt: null,
    canceledAt: null,
    version: 1,
    ...dutyFieldsFor('心脏大血管外科', 'critical'),
    waitingSeconds: CONSULTATION_WAITING_TIMEOUT_SECONDS + 900, // 超时 15 分钟
  },

  // —— 值班承接队列：我已接单（WAITING_ACCEPT → ONGOING，2 条） ——
  {
    id: 211,
    consultationNo: 'CON-20261102-020',
    patientNo: 'PAT-20261102-040',
    patientName: '张秀兰',
    gender: 'female',
    age: 74,
    organizationName: '威远县界牌镇卫生院',
    departmentName: '神经内科',
    chiefComplaint: '突发言语不清伴右侧肢体无力 40 分钟',
    applicantName: '赵医生',
    targetHospitalName: '四川大学华西医院',
    targetDepartmentName: '神经内科',
    doctorName: '',
    note: '符合静脉溶栓时间窗，请求指导',
    appointmentTime: '',
    status: 'ONGOING',
    participants: [{ id: 50, name: '李建平', departmentName: '神经内科' }],
    createdAt: isoAt('2026-11-02', '09:05:00'),
    startedAt: isoAt('2026-11-02', '09:10:00'),
    finishedAt: null,
    canceledAt: null,
    version: 2,
    ...dutyFieldsFor('神经内科', 'high'),
    acceptedBy: '李建平',
    acceptedAt: isoAt('2026-11-02', '09:08:00'),
    handoffHistory: [
      {
        action: 'accept',
        operatorName: '李建平',
        createdAt: isoAt('2026-11-02', '09:08:00'),
      },
    ],
  },
  {
    id: 212,
    consultationNo: 'CON-20261102-021',
    patientNo: 'PAT-20261102-041',
    patientName: '陈建国',
    gender: 'male',
    age: 62,
    organizationName: '新场镇卫生院',
    departmentName: '呼吸科',
    chiefComplaint: '呼吸衰竭加重 3 天，基层无创通气效果不佳',
    applicantName: '刘医生',
    targetHospitalName: '四川大学华西医院',
    targetDepartmentName: '重症医学科',
    doctorName: '',
    note: '',
    appointmentTime: '',
    status: 'ONGOING',
    participants: [],
    createdAt: isoAt('2026-11-02', '11:20:00'),
    startedAt: isoAt('2026-11-02', '11:25:00'),
    finishedAt: null,
    canceledAt: null,
    version: 2,
    ...dutyFieldsFor('重症医学科', 'high'),
    acceptedBy: '康焰',
    acceptedAt: isoAt('2026-11-02', '11:23:00'),
    handoffHistory: [
      {
        action: 'accept',
        operatorName: '康焰',
        createdAt: isoAt('2026-11-02', '11:23:00'),
      },
    ],
  },

  // —— 原有会诊（已指定医生，补值班字段保持一致） ——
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

/** 给所有记录统一补值班承接扩展字段（已显式填值的不覆盖） */
for (const row of consultationStore) {
  row.urgencyLevel ??= 'normal'
  if (!row.assignedQueue) {
    const roster = findDutyRoster(row.targetDepartmentName)
    row.assignedQueue = roster
      ? `${roster.hospital} · ${roster.department}`
      : `${row.targetHospitalName} · ${row.targetDepartmentName} 值班队列`
  }
  if (!row.queueContact || !row.queuePhone) {
    const roster = findDutyRoster(row.targetDepartmentName)
    row.queueContact = row.queueContact ?? roster?.fallbackContact
    row.queuePhone = row.queuePhone ?? roster?.fallbackPhone
  }
  if (!row.handoffHistory) {
    row.handoffHistory = []
  }
}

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
    recorderName: '陈静',
    content: '已阅头颅 CT，未见出血，符合静脉溶栓时间窗要求。',
    recordedAt: isoAt('2026-10-27', '10:28:00'),
  },
  {
    id: 2,
    consultationId: 2,
    recorderName: '李建平',
    content: '建议立即启动 rt-PA 静脉溶栓，溶栓前复核血糖与凝血功能。',
    recordedAt: isoAt('2026-10-27', '10:31:00'),
  },
  {
    id: 3,
    consultationId: 2,
    recorderName: '张伟民',
    content: '凝血功能已回报，INR 1.1，血糖 6.4 mmol/L。',
    recordedAt: isoAt('2026-10-27', '10:35:00'),
  },
  {
    id: 4,
    consultationId: 2,
    recorderName: '陈静',
    content: '同意溶栓，剂量按 0.9 mg/kg 计算，10% 推注，其余 1 小时内泵入。',
    recordedAt: isoAt('2026-10-27', '10:38:00'),
  },
  {
    id: 5,
    consultationId: 2,
    recorderName: '李建平',
    content: '溶栓期间密切监测血压与神经功能，出现异常立即复查 CT。',
    recordedAt: isoAt('2026-10-27', '10:42:00'),
  },
  {
    id: 6,
    consultationId: 2,
    recorderName: '张伟民',
    content: '已开始溶栓，生命体征平稳。',
    recordedAt: isoAt('2026-10-27', '10:50:00'),
  },
  {
    id: 7,
    consultationId: 2,
    recorderName: '陈静',
    content: '溶栓后 1 小时 NIHSS 评分较前下降 3 分，继续观察。',
    recordedAt: isoAt('2026-10-27', '11:52:00'),
  },
  {
    id: 8,
    consultationId: 3,
    recorderName: '王建华',
    content: 'CTA 提示 B 型夹层，建议尽快转院行腔内修复。',
    recordedAt: isoAt('2026-10-26', '16:56:00'),
  },
]

const doctors: ConsultationDoctor[] = [
  { userId: '101', name: '刘洋', jobTitle: '主任医师', orgId: '1001', orgName: '华西医院', deptId: '2001', deptName: '急诊科', online: true },
  { userId: '102', name: '陈静', jobTitle: '副主任医师', orgId: '1001', orgName: '华西医院', deptId: '2002', deptName: '心血管内科', online: true },
  { userId: '103', name: '王建华', jobTitle: '主任医师', orgId: '1001', orgName: '华西医院', deptId: '2003', deptName: '神经内科', online: false },
  { userId: '104', name: '李敏', jobTitle: '主治医师', orgId: '1002', orgName: '市第一人民医院', deptId: '2001', deptName: '急诊科', online: true },
  { userId: '105', name: '周雯', jobTitle: '副主任医师', orgId: '1002', orgName: '市第一人民医院', deptId: '2002', deptName: '心血管内科', online: true },
  { userId: '106', name: '赵铁军', jobTitle: '主任医师', orgId: '1003', orgName: '威远县人民医院', deptId: '2001', deptName: '急诊科', online: true },
]

let nextConsultationId = 6
let nextMaterialId = 7
let nextOpinionId = 9
let nextParticipantId = 5

/** 车辆 / 急救事件 → 会诊记录 id。演练内存索引，不写回接口字段。 */
const vehicleConsultationIndex = new Map<string, number>()

function vehicleKey(vehicleId: number | null, eventId: number | null) {
  return `${vehicleId ?? ''}:${eventId ?? ''}`
}

function cloneConsultation(row: ConsultationRequest): ConsultationRequest {
  return {
    ...row,
    participants: row.participants.map((item) => ({ ...item })),
    handoffHistory: row.handoffHistory?.map((h) => ({ ...h })) ?? [],
  }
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

// —— 4.3.1 列表映射：ConsultationRequest → ConsultationListItem ——

/**
 * 旧状态枚举 → 文档枚举（4.3.1 列表用）
 *
 * 语义对照：
 * - PENDING（已指定医生，待开始）→ ACCEPTED
 * - WAITING_ACCEPT（未接单）     → WAITING
 * - ONGOING                     → IN_PROGRESS
 * - FINISHED                    → FINISHED（同名）
 * - CANCELED                    → CANCELLED（拼写差）
 */
function mapStatusToListItem(status: ConsultationRequest['status']): ConsultationListItem['status'] {
  switch (status) {
    case 'PENDING':
      return 'ACCEPTED'
    case 'WAITING_ACCEPT':
      return 'WAITING'
    case 'ONGOING':
      return 'IN_PROGRESS'
    case 'FINISHED':
      return 'FINISHED'
    case 'CANCELED':
      return 'CANCELLED'
    default:
      return 'WAITING'
  }
}

/** 计算 SLA 状态（NORMAL / WARNING / OVERDUE） */
function computeSlaStatus(waitingSeconds: number): ConsultationSlaStatus {
  if (waitingSeconds > CONSULTATION_WAITING_TIMEOUT_SECONDS) {
    return 'OVERDUE'
  }
  const warningThreshold = CONSULTATION_WAITING_TIMEOUT_SECONDS * 0.7
  if (waitingSeconds > warningThreshold) {
    return 'WARNING'
  }
  return 'NORMAL'
}

/** 计算承接状态：根据 acceptedBy 和 handoffHistory 推断 assignment.status */
function computeAssignmentStatus(row: ConsultationRequest): ConsultationAssignment['status'] {
  const handoffOut = row.handoffHistory?.some((h) => h.action === 'handoff_out')
  if (handoffOut && !row.acceptedBy) {
    return 'TRANSFERRING'
  }
  return row.acceptedBy ? 'ACCEPTED' : 'PENDING'
}

/** 兜底医生信息（从 mock 值班队列取） */
function pickFallbackDoctor(row: ConsultationRequest): {
  id: string | null
  name: string | null
  phone: string | null
} {
  const roster = findDutyRoster(row.targetDepartmentName)
  if (!roster) {
    return { id: null, name: null, phone: null }
  }
  const fallbackId = String(row.id)
  return {
    id: fallbackId,
    name: roster.fallbackContact ?? null,
    phone: roster.fallbackPhone ?? null,
  }
}

/** 构建 01B 承接块（列表 / 工作区复用） */
function buildAssignment(row: ConsultationRequest): ConsultationAssignment {
  const now = Date.now()
  const waitingSeconds = Math.max(0, Math.floor((now - new Date(row.createdAt).getTime()) / 1000))
  const fallback = pickFallbackDoctor(row)
  const roster = findDutyRoster(row.targetDepartmentName)
  const queueName =
    row.assignedQueue ??
    (roster ? `${roster.hospital}·${roster.department}值班` : null)
  return {
    status: computeAssignmentStatus(row),
    assigneeId: row.acceptedBy ? `doc-${row.id}` : null,
    assigneeName: row.acceptedBy ?? null,
    queueId: String(row.id * 100) ?? null,
    queueName,
    fallbackDoctorId: fallback.id,
    fallbackDoctorName: fallback.name,
    fallbackDoctorPhone: fallback.phone,
    assignedAt: row.acceptedAt ?? null,
    slaDeadline: new Date(now + CONSULTATION_WAITING_TIMEOUT_SECONDS * 1000).toISOString(),
    waitingSeconds,
    slaStatus: computeSlaStatus(waitingSeconds),
  }
}

/** ConsultationRequest → ConsultationListItem（文档 4.3.1 列表精简） */
function toListItem(row: ConsultationRequest): ConsultationListItem {
  const now = Date.now()
  const waitingSeconds = Math.max(0, Math.floor((now - new Date(row.createdAt).getTime()) / 1000))
  const slaStatus = computeSlaStatus(waitingSeconds)
  const assignment = buildAssignment(row)

  return {
    id: row.id,
    consultNo: row.consultationNo,
    title: row.chiefComplaint,
    status: mapStatusToListItem(row.status),
    source: row.source ?? 'HOSPITAL',
    patientId: String(row.id),
    patientNo: row.patientNo,
    patientName: row.patientName,
    gender: row.gender === 'female' ? 'FEMALE' : 'MALE',
    age: row.age,
    applicantName: row.applicantName,
    targetDoctorName: row.doctorName?.trim() ? row.doctorName.trim() : null,
    applicantOrgName: row.organizationName,
    targetOrgName: row.targetHospitalName,
    targetDeptName: row.targetDepartmentName,
    mediaMode: 'RTC',
    rtcSyncStatus: row.rtcStatus === 'ONLINE' ? 1 : 0,
    rtcStatus: row.rtcStatus === 'ONLINE' ? 'CONNECTED' : 'WAITING',
    roomStatus: row.status === 'FINISHED' ? 'CLOSED' : 'ACTIVE',
    assignment,
    waitingSeconds,
    slaStatus,
    createdAt: row.createdAt,
    version: row.version,
  }
}

/**
 * 4.3.1 会诊列表 · GET /api/v1/consultations。
 *
 * 支持 scope / assignmentStatus / status / keyword / pageNum / pageSize 等文档字段，
 * 返回标准分页对象，列表不返回 participants / handoffHistory 等明细。
 */
export async function mockConsultationList(
  query: Partial<ConsultationListQuery> = {},
): Promise<PageData<ConsultationListItem>> {
  await mockDelay(280)
  const { pageNum = 1, pageSize = 20 } = query

  let rows = consultationStore.filter((row) => (row.bizCategory ?? 'CONSULT') === 'CONSULT')

  // —— scope 承接视角 ——
  if (query.scope === 'PENDING' || query.assignmentStatus === 'PENDING') {
    rows = rows.filter((row) => !row.acceptedBy)
  } else if (query.scope === 'MINE') {
    rows = rows.filter((row) => row.acceptedBy === CURRENT_DUTY_DOCTOR)
  } else if (query.scope === 'ALL') {
    // 不额外过滤
  }

  // —— 其他筛选 ——
  if (query.status) {
    const doc = query.status
    rows = rows.filter((row) => mapStatusToListItem(row.status) === doc)
  }
  if (query.source) {
    rows = rows.filter((row) => row.source === query.source)
  }
  if (query.keyword?.trim()) {
    const kw = query.keyword.trim()
    rows = rows.filter(
      (row) =>
        row.consultationNo.includes(kw) ||
        row.patientName.includes(kw) ||
        row.chiefComplaint.includes(kw),
    )
  }
  if (query.waitingOver) {
    rows = rows.filter((row) => {
      const sec = Math.floor((Date.now() - new Date(row.createdAt).getTime()) / 1000)
      return sec > CONSULTATION_WAITING_TIMEOUT_SECONDS
    })
  }

  // 映射到列表项 + 分页
  const mapped = rows.map(toListItem)
  return paginate(mapped, pageNum, pageSize)
}

/** 基层远程监护视频会话数（与 GET /grassroots-monitor/summary 口径一致）。 */
export function getMonitorConsultationCount(): number {
  return consultationStore.filter(
    (row) => row.bizCategory === 'MONITOR' && row.source === 'GRASSROOTS',
  ).length
}

/** 基层远程监护视频会话：完整 ConsultationRequest 返回（MONITOR 业务需要完整字段）。 */
export async function mockMonitorConsultations(): Promise<ConsultationRequest[]> {
  await mockDelay(220)
  return consultationStore
    .filter((row) => row.bizCategory === 'MONITOR' && row.source === 'GRASSROOTS')
    .map(cloneConsultation)
}

/** 入会链接 · 短时效现签（01B §3.7）：房主 60 秒，受邀人 30 分钟。 */
export async function mockConsultationJoinLink(
  id: number,
  userId?: string,
): Promise<ConsultationJoinLink> {
  await mockDelay(180)
  const row = findConsultation(id)
  if ((row.rtcStatus ?? 'ONLINE') !== 'ONLINE') {
    throw new Error('视频会话不在线，无法获取入会链接')
  }
  const isOwner = userId === undefined
  const expireAt = Date.now() + (isOwner ? 60 * 1000 : 30 * 60 * 1000)
  return {
    consultationId: String(id),
    joinUrl: `https://demo.huaxi.local/consultation/join/${id}?token=${id}-${expireAt}&expireAt=${new Date(expireAt).toISOString()}`,
    expireAt: new Date(expireAt).toISOString().replace('T', ' ').slice(0, 19),
    role: isOwner ? 'OWNER' : 'GUEST',
    rtcStatus: row.status === 'ONGOING' ? 'CONNECTED' : 'WAITING',
  }
}

/** 入会链接（仅返回 URL，基层监护视频会话复用）。 */
export async function mockConsultationJoinUrl(id: number): Promise<string> {
  const link = await mockConsultationJoinLink(id)
  return link.joinUrl
}

/** 会诊详情 · GET /consultations/{id} */
export async function mockConsultationDetail(id: number): Promise<ConsultationRequest> {
  await mockDelay(220)
  return cloneConsultation(findConsultation(id))
}

/** 会诊房间详情：会诊单 + 患者临床信息 + 实时监护 + 参会状态（演示数据）。 */
export async function mockConsultationRoomDetail(id: number): Promise<ConsultationRoomDetail> {
  await mockDelay(260)
  const row = findConsultation(id)
  return {
    ...cloneConsultation(row),
    bedNo: '观察床 3',
    visitNo: `VIS-${String(id).padStart(6, '0')}`,
    admissionDiagnosis: '急性心肌梗死（下壁）待排',
    allergyNote: '青霉素过敏 · 无输血反应史',
    riskLevel: 'high',
    keyPoints: '评估急诊 PCI 指征与转诊时机',
    vitals: {
      heartRate: 96,
      systolicPressure: 142,
      diastolicPressure: 88,
      oxygenSaturation: 94,
      respiratoryRate: 22,
      temperature: 36.8,
      collectedAt: new Date().toISOString(),
      deviceOnline: true,
    },
    roomParticipants: [
      {
        id: 1,
        name: row.doctorName || '发起医生',
        departmentName: row.departmentName || '急诊科',
        online: true,
        speaking: true,
        role: 'initiator',
      },
      {
        id: 2,
        name: '刘主任',
        departmentName: row.targetDepartmentName || '心内科',
        online: true,
        speaking: false,
        role: 'host',
      },
      {
        id: 3,
        name: '陈静',
        departmentName: '护理部',
        online: true,
        speaking: false,
        role: 'member',
      },
    ],
  }
}

/**
 * 会诊可分配医生 · GET /consultations/doctors（4.3.19）。
 *
 * 按 orgId / deptId / keyword 过滤（仅接口文档字段），返回分页对象。
 */
export async function mockConsultationDoctors(
  query: ConsultationDoctorQuery = {},
): Promise<PageData<ConsultationDoctor>> {
  await mockDelay(200)
  const { orgId, deptId, keyword, pageNum = 1, pageSize = 20 } = query
  const kw = keyword?.trim().toLowerCase()
  const filtered = doctors.filter((d) => {
    if (orgId && d.orgId !== orgId) { return false }
    if (deptId && d.deptId !== deptId) { return false }
    if (kw && !d.name.toLowerCase().includes(kw)) { return false }
    return true
  })
  const start = (pageNum - 1) * pageSize
  return {
    total: filtered.length,
    list: filtered.slice(start, start + pageSize).map((d) => ({ ...d })),
  }
}

/** 修改会诊 · PUT /consultations/{id} */
export async function mockUpdateConsultation(
  id: number,
  payload: ConsultationUpdatePayload,
): Promise<void> {
  await mockDelay(360)
  const row = findConsultation(id)
  if (row.status === 'FINISHED' || row.status === 'CANCELED') {
    throw new Error('已结束的会诊不可修改')
  }
  if (payload.title !== undefined) {
    row.chiefComplaint = payload.title.trim()
  }
  if (payload.remark !== undefined) {
    row.note = payload.remark.trim()
  }
  if (payload.targetDoctorId) {
    const doctor = doctors.find((item) => item.userId === payload.targetDoctorId)
    if (doctor) {
      row.doctorName = doctor.name
      row.targetHospitalName = doctor.orgName ?? row.targetHospitalName
      row.targetDepartmentName = doctor.deptName ?? row.targetDepartmentName
    }
  }
  row.version += 1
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
    // 01B §3.7：取消允许 WAITING（未接单）与 ACCEPTED（已接单待开始）
    if (row.status !== 'PENDING' && row.status !== 'WAITING_ACCEPT') {
      throw new Error('仅待开始或待接单的会诊可以取消')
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
    .sort((a, b) => b.recordedAt.localeCompare(a.recordedAt))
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
    recorderName: row.doctorName || '本院医生',
    content,
    recordedAt: new Date().toISOString(),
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
  /** 发起时的当前车辆 / 急救事件，用于同一来源再次进入时复用会诊 */
  vehicleId?: number | null
  eventId?: number | null
}

/**
 * 发起会诊 · POST /consultations（4.3.2）。
 *
 * 两种调用方式：
 *  1) 新接口：传入 ConsultationCreatePayload，返回 ConsultationCreateResult（带 assignment / reused / ownerJoinUrl）
 *  2) 兼容旧接口：传入 ConsultationForm + ConsultationCreateOptions，返回 ConsultationRequest（基层 MONITOR 业务用）
 */
export async function mockCreateConsultation(
  payload: ConsultationCreatePayload,
): Promise<ConsultationCreateResult>
export async function mockCreateConsultation(
  form: ConsultationForm,
  options: ConsultationCreateOptions,
): Promise<ConsultationRequest>
export async function mockCreateConsultation(
  first: ConsultationCreatePayload | ConsultationForm,
  second?: ConsultationCreateOptions,
): Promise<ConsultationCreateResult | ConsultationRequest> {
  // —— 分支：ConsultationCreatePayload（新接口） ——
  if ('source' in first && typeof first.source === 'string' && second === undefined) {
    return mockCreateConsultationNew(first)
  }
  // —— 分支：ConsultationForm + ConsultationCreateOptions（旧接口，基层 MONITOR） ——
  const form = first as ConsultationForm
  const options = second ?? {}
  return mockCreateConsultationLegacy(form, options)
}

/** 新接口内部实现（4.3.2） */
async function mockCreateConsultationNew(
  payload: ConsultationCreatePayload,
): Promise<ConsultationCreateResult> {
  await mockDelay(400)

  // 幂等：同车同事件且未结束时复用
  const reuseKey = vehicleKey(payload.originVehicleId ?? null, payload.originEventId ?? null)
  if (payload.originVehicleId != null || payload.originEventId != null) {
    const existingId = vehicleConsultationIndex.get(reuseKey)
    if (existingId !== undefined) {
      const existing = consultationStore.find((item) => item.id === existingId)
      if (existing && existing.status !== 'FINISHED' && existing.status !== 'CANCELED') {
        return toCreateResultFromRequest(existing, true, payload)
      }
    }
  }

  const today = new Date()
  const datePart = `${today.getFullYear()}${String(today.getMonth() + 1).padStart(2, '0')}${String(
    today.getDate(),
  ).padStart(2, '0')}`

  // 创建新的 ConsultationRequest 入库，同时返回 ConsultationCreateResult
  const created: ConsultationRequest = {
    id: nextConsultationId,
    consultationNo: `CNS${datePart}${String(nextConsultationId).padStart(3, '0')}`,
    patientNo: payload.patientId ?? '',
    patientName: '临时患者',
    gender: 'male',
    age: 0,
    organizationName: '发起机构',
    departmentName: '发起科室',
    chiefComplaint: payload.title ?? '',
    applicantName: '本院医生',
    targetHospitalName: '',
    targetDepartmentName: '',
    doctorName: '',
    note: payload.remark ?? '',
    appointmentTime: '',
    status: 'PENDING',
    participants: [],
    createdAt: today.toISOString(),
    startedAt: null,
    finishedAt: null,
    canceledAt: null,
    version: 0,
    bizCategory: 'CONSULT',
    source: payload.source,
    rtcStatus: 'ONLINE',
  }

  // 指定医生 → 已承接待开始（旧 PENDING）；未指定 → 值班队列待接单（旧 WAITING_ACCEPT）
  created.status = payload.targetDoctorId ? 'PENDING' : 'WAITING_ACCEPT'
  if (payload.targetDoctorId) {
    const doc = doctors.find((d) => d.userId === payload.targetDoctorId)
    if (doc) {
      created.doctorName = doc.name
      created.targetHospitalName = doc.orgName ?? ''
      created.targetDepartmentName = doc.deptName ?? ''
      created.acceptedBy = doc.name
      created.acceptedAt = today.toISOString()
    }
  }

  nextConsultationId += 1
  consultationStore.unshift(created)

  if (payload.originVehicleId != null || payload.originEventId != null) {
    vehicleConsultationIndex.set(reuseKey, created.id)
  }

  return toCreateResultFromRequest(created, false, payload)
}

/**
 * 救护车一键发起 · POST /consultations/quick（01B §3.2.1）。
 *
 * 复用标准发起的内存建单与同车幂等，只补车辆与目标名称；
 * 演示数据没有车辆-患者关联，患者统一按未录入处理。
 */
export async function mockCreateQuickConsultation(
  payload: ConsultationQuickCreatePayload,
): Promise<ConsultationQuickCreateResult> {
  const doctor = doctors.find((item) => item.userId === payload.targetDoctorId)
  const created = await mockCreateConsultationNew({
    source: 'AMBULANCE',
    vehicleId: payload.vehicleId,
    targetDoctorId: payload.targetDoctorId,
    targetOrgId: doctor?.orgId,
    targetDeptId: doctor?.deptId,
    title: '救护车远程会诊',
    originVehicleId: Number(payload.vehicleId),
    originEventId: null,
  })

  return {
    ...created,
    vehicleId: payload.vehicleId,
    vehicleCode: `AMB-${payload.vehicleId}`,
    patientName: null,
    targetOrgName: doctor?.orgName ?? null,
    targetDeptName: doctor?.deptName ?? null,
    targetDoctorName: doctor?.name ?? null,
  }
}

/** 旧接口内部实现（ConsultationForm + ConsultationCreateOptions，基层 MONITOR 业务用） */
async function mockCreateConsultationLegacy(
  form: ConsultationForm,
  options: ConsultationCreateOptions,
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
  if (options.vehicleId != null || options.eventId != null) {
    vehicleConsultationIndex.set(
      vehicleKey(options.vehicleId ?? null, options.eventId ?? null),
      created.id,
    )
  }
  return cloneConsultation(created)
}

/** 内部工具：把 ConsultationRequest 转成 4.3.2 发起响应结构 */
function toCreateResultFromRequest(
  row: ConsultationRequest,
  reused: boolean,
  payload?: ConsultationCreatePayload,
): ConsultationCreateResult {
  const now = new Date()
  // 计算 SLA 截止时间：30 分钟后
  const slaDeadline = new Date(now.getTime() + 30 * 60 * 1000).toISOString().replace('T', ' ').slice(0, 19)
  // 指定医生 / 已接单 → assignment 直接 ACCEPTED；否则进入值班队列待接单
  const assignedDoctor = payload?.targetDoctorId
    ? doctors.find((d) => d.userId === payload.targetDoctorId)
    : undefined
  const assigneeName = row.acceptedBy ?? assignedDoctor?.name ?? null
  const assignment: ConsultationAssignment = assigneeName
    ? {
        status: 'ACCEPTED',
        assigneeId: assignedDoctor?.userId ?? 'mock',
        assigneeName,
        queueId: null,
        queueName: row.assignedQueue ?? null,
        fallbackDoctorId: null,
        fallbackDoctorName: row.queueContact ?? null,
        fallbackDoctorPhone: row.queuePhone ?? null,
        assignedAt: row.acceptedAt ?? now.toISOString(),
        slaDeadline,
        waitingSeconds: row.waitingSeconds ?? 0,
        slaStatus: 'NORMAL',
      }
    : {
        status: 'PENDING',
        assigneeId: null,
        assigneeName: null,
        queueId: '801',
        queueName: row.assignedQueue ?? '华西医院·急诊科值班',
        fallbackDoctorId: null,
        fallbackDoctorName: row.queueContact ?? CURRENT_DUTY_DOCTOR,
        fallbackDoctorPhone: row.queuePhone ?? '138****0000',
        assignedAt: null,
        slaDeadline,
        waitingSeconds: 0,
        slaStatus: 'NORMAL',
      }

  return {
    id: String(row.id),
    consultNo: row.consultationNo,
    title: row.chiefComplaint,
    status: mapStatusToListItem(row.status),
    source: payload?.source ?? row.source ?? 'HOSPITAL',
    patientId: payload?.patientId ?? (row.patientNo || null),
    eventId: payload?.eventId ?? null,
    targetOrgId: payload?.targetOrgId ?? null,
    targetDeptId: payload?.targetDeptId ?? null,
    targetDoctorId:
      payload?.targetDoctorId ??
      (row.doctorName ? doctors.find((d) => d.name === row.doctorName)?.userId ?? null : null),
    mediaMode: 'RTC',
    rtcSyncStatus: 1,
    // 新建会诊尚未入会，01B §3.2 示例为 NOT_CONNECTED
    rtcStatus: 'NOT_CONNECTED',
    rtcSessionId: `sess-cns-${row.id}`,
    roomId: `room-cns-${row.id}`,
    roomStatus: 'CREATED',
    ownerJoinUrl: `https://localhost:5173/#/join/sess-cns-${row.id}?ownerTicket=mock&userId=101&name=康焰`,
    assignment,
    reused,
    version: row.version,
    createdAt: row.createdAt,
  }
}

/** 同一车辆 / 急救事件已发起的会诊 · 车辆发起会诊时优先复用（GET /consultations?vehicleId=&eventId=） */
export async function mockConsultationByVehicle(
  vehicleId: number | null,
  eventId: number | null,
): Promise<ConsultationRequest | null> {
  await mockDelay(160)
  const id = vehicleConsultationIndex.get(vehicleKey(vehicleId, eventId))
  if (id === undefined) {
    return null
  }
  const row = consultationStore.find((item) => item.id === id)
  return row ? cloneConsultation(row) : null
}

// ———————————————— 值班承接队列扩展接口（规格 11） ————————————————

/**
 * 接单 · POST /consultations/{id}/accept
 *  乐观锁：若 acceptedBy 已被别人写上则抛冲突。
 */
export async function mockAcceptConsultation(id: number): Promise<ConsultationRequest> {
  await mockDelay(280)
  const row = findConsultation(id)
  if (row.status !== 'WAITING_ACCEPT') {
    throw new Error('仅「待会诊」状态的记录可以会诊')
  }
  if (row.acceptedBy) {
    throw new Error(`该会诊已由 ${row.acceptedBy} 承接，无法重复操作`)
  }
  const now = new Date().toISOString()
  row.acceptedBy = CURRENT_DUTY_DOCTOR
  row.acceptedAt = now
  row.status = 'ONGOING'
  row.handoffHistory = row.handoffHistory ?? []
  row.handoffHistory.push({
    action: 'accept',
    operatorName: CURRENT_DUTY_DOCTOR,
    createdAt: now,
  })
  row.version += 1
  return cloneConsultation(row)
}

/**
 * 转交 · POST /consultations/{id}/handoff
 *  仅已接单（acceptedBy === 当前人）的可转交。
 */
export async function mockHandoffConsultation(
  id: number,
  payload: { targetName: string; reason: string },
): Promise<ConsultationRequest> {
  await mockDelay(320)
  const row = findConsultation(id)
  if (!row.acceptedBy) {
    throw new Error('未接单的会诊无法转交')
  }
  if (row.acceptedBy !== CURRENT_DUTY_DOCTOR) {
    throw new Error('不是当前负责人，无法转交')
  }
  if (!payload.targetName.trim()) {
    throw new Error('请选择接收方')
  }
  if (!payload.reason.trim()) {
    throw new Error('请填写转交原因')
  }
  const now = new Date().toISOString()
  // 转交后原负责人暂时保留，等 mockAcceptBy 接收后才换人
  row.handoffHistory = row.handoffHistory ?? []
  row.handoffHistory.push({
    action: 'handoff_out',
    operatorName: CURRENT_DUTY_DOCTOR,
    targetName: payload.targetName.trim(),
    reason: payload.reason.trim(),
    createdAt: now,
  })
  row.version += 1
  return cloneConsultation(row)
}

/** 无法承接 / 拒绝 · POST /consultations/{id}/decline */
export async function mockDeclineConsultation(
  id: number,
  payload: { reason: string },
): Promise<ConsultationRequest> {
  await mockDelay(260)
  const row = findConsultation(id)
  if (row.status !== 'WAITING_ACCEPT') {
    throw new Error('仅「待会诊」状态的记录可以拒绝')
  }
  if (!payload.reason.trim()) {
    throw new Error('请填写无法承接的原因')
  }
  const now = new Date().toISOString()
  row.handoffHistory = row.handoffHistory ?? []
  row.handoffHistory.push({
    action: 'decline',
    operatorName: CURRENT_DUTY_DOCTOR,
    reason: payload.reason.trim(),
    createdAt: now,
  })
  // 拒绝后把申请重新放回值班队列（实际后端会自动轮转下一个值班人）
  row.acceptedBy = undefined
  row.acceptedAt = undefined
  row.waitingSeconds = (row.waitingSeconds ?? 0) + 60
  row.version += 1
  return cloneConsultation(row)
}

/** 转交接收方确认接单（演示链路）· 真实后端由转交方系统回传，这里直接手动模拟 */
export async function mockHandoffAccept(
  id: number,
  newOwner: string,
): Promise<ConsultationRequest> {
  await mockDelay(260)
  const row = findConsultation(id)
  const now = new Date().toISOString()
  row.acceptedBy = newOwner
  row.acceptedAt = now
  row.handoffHistory = row.handoffHistory ?? []
  row.handoffHistory.push({
    action: 'handoff_in',
    operatorName: newOwner,
    createdAt: now,
  })
  row.version += 1
  return cloneConsultation(row)
}

/** 查询当前值班医生（转交下拉用）· 从 duty-data 查当前机构当前科室 */
export function mockCurrentDutyDoctors(targetDepartment?: string): string[] {
  const dept = targetDepartment ?? '急诊科'
  const roster = findDutyRoster(dept)
  if (roster) {
    return roster.dutyDoctors
  }
  // 兜底：随便给几个候选
  return DUTY_ROSTERS.flatMap((r) => r.dutyDoctors).filter((v, i, a) => a.indexOf(v) === i)
}

// —— 01B 动作接口（前端统一走 shared/api，path 与后端契约一致） ——

/** 内部：把详情行转换为 01B 动作响应 */
function toActionResult(row: ConsultationRequest): ConsultationActionResult {
  return {
    id: String(row.id),
    status: mapStatusToListItem(row.status),
    assignmentStatus: computeAssignmentStatus(row),
    version: row.version,
    startedAt: row.startedAt,
    finishedAt: row.finishedAt,
    canceledAt: row.canceledAt,
  }
}

/** 01B 内部：解析转交接收方名称 */
function resolveHandoverTargetName(payload: ConsultationHandoverPayload): string {
  if (payload.targetDoctorId) {
    const doctor = doctors.find((item) => item.userId === payload.targetDoctorId)
    return doctor?.name ?? payload.targetDoctorId
  }
  return payload.targetQueueId ?? ''
}

/** 接单 · POST /consultations/{id}/accept（01B §3.4） */
export async function mockAcceptConsultationResult(
  id: string,
  payload: ConsultationAcceptPayload = {},
): Promise<ConsultationActionResult> {
  // 指定医生参数留待后端接管，mock 当前值班医生固定承接
  void payload
  const updated = await mockAcceptConsultation(Number(id))
  return toActionResult(updated)
}

/** 开始会诊 · POST /consultations/{id}/start（01B §3.5） */
export async function mockStartConsultationResult(id: string): Promise<ConsultationActionResult> {
  const updated = await mockConsultationAction(Number(id), 'start')
  return toActionResult(updated)
}

/** 结束会诊 · POST /consultations/{id}/finish（01B §3.6） */
export async function mockFinishConsultationResult(id: string): Promise<ConsultationActionResult> {
  const updated = await mockConsultationAction(Number(id), 'finish')
  return toActionResult(updated)
}

/** 取消会诊 · POST /consultations/{id}/cancel（01B §3.7） */
export async function mockCancelConsultationResult(id: string): Promise<ConsultationActionResult> {
  const updated = await mockConsultationAction(Number(id), 'cancel')
  return toActionResult(updated)
}

/** 转交 · POST /consultations/{id}/handover（01B §3.12） */
export async function mockCreateHandoverResult(
  id: string,
  payload: ConsultationHandoverPayload,
): Promise<ConsultationActionResult> {
  const reason = payload.reason.trim()
  if (!payload.targetDoctorId && !payload.targetQueueId) {
    throw new Error('请选择接收医生或值班队列')
  }
  if (!reason) {
    throw new Error('请填写转交原因')
  }
  if (reason.length > 200) {
    throw new Error('转交原因不能超过 200 字')
  }
  const targetName = resolveHandoverTargetName(payload)
  if (!targetName) {
    throw new Error('接收方不存在')
  }
  const updated = await mockHandoffConsultation(Number(id), { targetName, reason })
  return toActionResult(updated)
}

/** 接受转交 · POST /consultations/{id}/handover/accept（01B §3.13） */
export async function mockAcceptHandoverResult(
  id: string,
  payload: ConsultationHandoverDecisionPayload = {},
): Promise<ConsultationActionResult> {
  void payload
  const updated = await mockHandoffAccept(Number(id), CURRENT_DUTY_DOCTOR)
  return toActionResult(updated)
}

/** 拒绝转交 · POST /consultations/{id}/handover/reject（01B §3.14） */
export async function mockRejectHandoverResult(
  id: string,
  payload: ConsultationHandoverDecisionPayload,
): Promise<ConsultationActionResult> {
  await mockDelay(260)
  const row = findConsultation(Number(id))
  const reason = payload.reason?.trim() ?? ''
  if (!reason) {
    throw new Error('请填写拒绝原因')
  }
  if (reason.length > 200) {
    throw new Error('拒绝原因不能超过 200 字')
  }
  const now = new Date().toISOString()
  row.handoffHistory = row.handoffHistory ?? []
  row.handoffHistory.push({
    action: 'decline',
    operatorName: CURRENT_DUTY_DOCTOR,
    reason,
    createdAt: now,
  })
  row.version += 1
  return toActionResult(cloneConsultation(row))
}

/** 请求协调 · POST /consultations/{id}/coordination（01B §3.15） */
export async function mockRequestCoordination(
  id: string,
  payload: ConsultationCoordinationPayload = {},
): Promise<ConsultationCoordinationResult> {
  await mockDelay(360)
  const remark = payload.remark?.trim() ?? ''
  if (remark.length > 200) {
    throw new Error('协调说明不能超过 200 字')
  }
  const row = findConsultation(Number(id))
  const fallback = pickFallbackDoctor(row)
  const notifiedCount = fallback.name && fallback.phone ? 1 : 0
  return {
    id: `coord-${row.id}`,
    consultationId: String(row.id),
    status: notifiedCount > 0 ? 'SENT' : 'FAILED',
    notifiedCount,
    notifiedRoles: notifiedCount > 0 ? ['FALLBACK_DOCTOR'] : [],
    createdAt: new Date().toISOString(),
  }
}

/** 会诊工作区 · GET /consultations/{id}/workspace（01B §3.16） */
export async function mockConsultationWorkspace(id: number): Promise<ConsultationWorkspace> {
  await mockDelay(320)
  const detail = await mockConsultationDetail(id)
  const room = await mockConsultationRoomDetail(id)
  const opinionPage = await mockConsultationOpinions({
    consultationId: id,
    pageNum: 1,
    pageSize: 50,
  })
  const assignment = buildAssignment(detail)
  const active = detail.status !== 'FINISHED' && detail.status !== 'CANCELED'
  return {
    detail,
    assignment,
    participants: detail.participants ?? [],
    opinions: opinionPage.list,
    room,
    joinUrl: `https://rtc.demo.local/room/${id}?role=owner`,
    permissions: {
      canAccept: detail.status === 'WAITING_ACCEPT' && assignment.status === 'PENDING',
      canStart: detail.status === 'PENDING',
      canFinish: detail.status === 'ONGOING',
      canCancel: detail.status === 'PENDING' || detail.status === 'WAITING_ACCEPT',
      canHandover: assignment.status === 'ACCEPTED' && detail.status === 'PENDING',
      canAddParticipant: active,
      canRecordOpinion: active,
    },
  }
}

/** 手机号脱敏（01B §3.15） */
function maskPhone(phone: string): string {
  if (!phone || phone.length <= 7) {
    return phone
  }
  return `${phone.slice(0, 3)}****${phone.slice(-4)}`
}

/** 参与人列表 · GET /consultations/{id}/participants（01B §3.8） */
export async function mockConsultationParticipants(
  id: number,
  query: ConsultationParticipantQuery = {},
): Promise<PageData<ConsultationParticipantItem>> {
  await mockDelay(240)
  const row = findConsultation(id)
  const { pageNum = 1, pageSize = 20 } = query
  const items: ConsultationParticipantItem[] = [
    {
      id: `${id}-applicant`,
      consultationId: String(row.id),
      userId: null,
      name: row.applicantName,
      orgName: row.organizationName,
      role: 1,
      roleName: '申请人',
      joinAt: row.createdAt,
      leaveAt: null,
      online: false,
      source: 'LOCAL',
      phone: null,
      createdAt: row.createdAt,
    },
    ...row.participants.map((p) => ({
      id: String(p.id),
      consultationId: String(row.id),
      userId: null,
      name: p.name,
      orgName: p.departmentName ?? null,
      role: 3,
      roleName: '参与方',
      joinAt: null,
      leaveAt: null,
      online: false,
      source: 'EXTERNAL' as const,
      phone: null,
      createdAt: row.createdAt,
    })),
  ]
  const start = (pageNum - 1) * pageSize
  return { total: items.length, list: items.slice(start, start + pageSize) }
}

/** 追加参与人 · POST /consultations/{id}/participants（01B §3.8） */
export async function mockAddParticipantItem(
  id: number,
  payload: ConsultationAddParticipantPayload,
): Promise<ConsultationParticipantItem> {
  const row = await mockAddParticipants(id, { participantNames: [payload.name] })
  const name = payload.name.trim()
  const matched = row.participants.find((p) => p.name === name)
  const pid = matched?.id ?? row.participants[row.participants.length - 1]?.id ?? 0
  return {
    id: String(pid),
    consultationId: String(row.id),
    userId: payload.userId ?? null,
    name,
    orgName: row.targetHospitalName || null,
    role: 3,
    roleName: '参与方',
    joinAt: null,
    leaveAt: null,
    online: false,
    source: payload.userId ? 'LOCAL' : 'EXTERNAL',
    phone: payload.phone ?? null,
    createdAt: new Date().toISOString(),
  }
}

/** 转交记录 · GET /consultations/{id}/handovers（01B §3.13） */
export async function mockConsultationHandovers(id: number): Promise<ConsultationHandoversResult> {
  await mockDelay(240)
  const row = findConsultation(id)
  const list: ConsultationHandoverRecordItem[] = (row.handoffHistory ?? []).map((record, index) => ({
    id: `${row.id}-ho-${index + 1}`,
    status:
      record.action === 'handoff_in'
        ? 'ACCEPTED'
        : record.action === 'decline'
          ? 'REJECTED'
          : 'PENDING',
    fromDoctorId: null,
    fromDoctorName: record.operatorName,
    toDoctorId: null,
    toDoctorName: record.targetName ?? null,
    toQueueId: null,
    toQueueName: null,
    reason: record.reason ?? null,
    rejectReason: record.action === 'decline' ? record.reason ?? null : null,
    createdBy: null,
    createdByName: record.operatorName,
    createdAt: record.createdAt,
    handledAt: record.action === 'handoff_in' || record.action === 'decline' ? record.createdAt : null,
    expiresAt: null,
  }))
  return { total: list.length, truncated: false, list }
}

/** 值班队列演示数据（由 DUTY_ROSTERS 派生） */
const dutyQueueStore: ConsultationDutyQueue[] = DUTY_ROSTERS.map((roster, index) => {
  const doc = doctors.find((d) => d.deptName === roster.department)
  return {
    id: String(801 + index),
    name: `${roster.hospital}·${roster.department}值班`,
    orgId: doc?.orgId ?? '1001',
    orgName: roster.hospital,
    deptId: doc?.deptId ?? '2001',
    deptName: roster.department,
    source: 'ALL',
    confirmLimitMinutes: 30,
    onDuty: roster.dutyDoctors.map((name, i) => {
      const doctor = doctors.find((d) => d.name === name)
      return {
        userId: doctor?.userId ?? `u-${index}-${i}`,
        name,
        phone: maskPhone('13800001111'),
        shiftType: 'DAY',
      }
    }),
    fallbackDoctor: {
      doctorId: '108',
      name: roster.fallbackContact,
      phone: maskPhone(roster.fallbackPhone),
    },
    adminUserIds: ['108'],
    enabled: true,
  }
})

/** 值班队列查询 · GET /duty-queues（01B §3.15） */
export async function mockDutyQueues(query: DutyQueueQuery = {}): Promise<DutyQueueListResult> {
  await mockDelay(240)
  const { orgId, deptId, enabledOnly } = query
  const list = dutyQueueStore.filter((queue) => {
    if (orgId && queue.orgId !== orgId) {
      return false
    }
    if (deptId && queue.deptId !== deptId) {
      return false
    }
    if (enabledOnly && !queue.enabled) {
      return false
    }
    return true
  })
  return { total: list.length, list: list.map((queue) => ({ ...queue })) }
}

/** 新增值班队列 · POST /duty-queues（01B §3.15） */
export async function mockCreateDutyQueue(
  payload: DutyQueueCreatePayload,
): Promise<DutyQueueCreateResult> {
  await mockDelay(300)
  const name = payload.name?.trim()
  if (!name) {
    throw new Error('请填写队列名称')
  }
  if (!payload.orgId) {
    throw new Error('请选择所属机构')
  }
  const now = new Date().toISOString()
  const queue: ConsultationDutyQueue = {
    id: String(801 + dutyQueueStore.length),
    name,
    orgId: payload.orgId,
    orgName: doctors.find((d) => d.orgId === payload.orgId)?.orgName ?? payload.orgId,
    deptId: payload.deptId ?? '',
    deptName: doctors.find((d) => d.deptId === payload.deptId)?.deptName ?? '',
    source: payload.source ?? 'ALL',
    confirmLimitMinutes: payload.confirmLimitMinutes ?? 30,
    onDuty: [],
    fallbackDoctor: null,
    adminUserIds: payload.adminUserIds ?? [],
    enabled: true,
  }
  dutyQueueStore.push(queue)
  return {
    id: queue.id,
    name: queue.name,
    confirmLimitMinutes: queue.confirmLimitMinutes,
    shiftCount: payload.shifts?.length ?? 0,
    enabled: queue.enabled,
    createdAt: now,
  }
}

/** 修改值班队列 · PUT /duty-queues/{id}（01B §3.15） */
export async function mockUpdateDutyQueue(
  id: string,
  payload: DutyQueueCreatePayload,
): Promise<DutyQueueCreateResult> {
  await mockDelay(300)
  const queue = dutyQueueStore.find((item) => item.id === id)
  if (!queue) {
    throw new Error('值班队列不存在')
  }
  if (!payload.name?.trim()) {
    throw new Error('请填写队列名称')
  }
  if (!payload.orgId) {
    throw new Error('请选择所属机构')
  }
  queue.name = payload.name.trim()
  queue.orgId = payload.orgId
  queue.orgName = doctors.find((d) => d.orgId === payload.orgId)?.orgName ?? payload.orgId
  queue.deptId = payload.deptId ?? ''
  queue.deptName = doctors.find((d) => d.deptId === payload.deptId)?.deptName ?? ''
  queue.source = payload.source ?? queue.source
  queue.confirmLimitMinutes = payload.confirmLimitMinutes ?? queue.confirmLimitMinutes
  queue.adminUserIds = payload.adminUserIds ?? queue.adminUserIds
  if (payload.fallbackDoctorId) {
    const fallback = doctors.find((d) => d.userId === payload.fallbackDoctorId)
    queue.fallbackDoctor = fallback
      ? {
          doctorId: fallback.userId,
          name: fallback.name,
          phone: maskPhone('13800000000'),
        }
      : null
  }
  return {
    id: queue.id,
    name: queue.name,
    confirmLimitMinutes: queue.confirmLimitMinutes,
    shiftCount: payload.shifts?.length ?? queue.onDuty.length,
    enabled: queue.enabled,
    createdAt: new Date().toISOString(),
  }
}

/** 启停值班队列 · PUT /duty-queues/{id}/status（01B §3.15） */
export async function mockUpdateDutyQueueStatus(
  id: string,
  enabled: boolean,
): Promise<DutyQueueStatusResult> {
  await mockDelay(260)
  const queue = dutyQueueStore.find((item) => item.id === id)
  if (!queue) {
    throw new Error('值班队列不存在')
  }
  // 停用前若仍有该队列 PENDING 的会诊，01B §3.15 要求 409 40002
  if (!enabled) {
    const pending = consultationStore.some((row) => {
      if (row.status === 'FINISHED' || row.status === 'CANCELED') {
        return false
      }
      return (row.assignedQueue ?? '').includes(queue.name)
    })
    if (pending) {
      throw new Error('该队列仍有待接单会诊，停用前请先转交或取消')
    }
  }
  queue.enabled = enabled
  return { id, enabled, updatedAt: new Date().toISOString() }
}

/** 车辆会诊状态 · GET /vehicles/{vehicleId}/consultation-status（01B §3.12） */
export async function mockVehicleConsultationStatus(
  vehicleId: string,
): Promise<VehicleConsultationStatus> {
  await mockDelay(220)
  const entry = Array.from(vehicleConsultationIndex.entries()).find(([key]) =>
    key.startsWith(`${vehicleId}:`),
  )
  const row = entry
    ? consultationStore.find(
        (item) => item.id === entry[1] && item.status !== 'FINISHED' && item.status !== 'CANCELED',
      )
    : undefined
  if (!row) {
    return {
      vehicleId,
      vehicleCode: null,
      consultationId: null,
      consultNo: null,
      mediaMode: null,
      rtcStatus: 'NOT_CONNECTED',
      participants: [],
    }
  }
  const participants = [
    ...(row.acceptedBy
      ? [
          {
            userId: '105',
            name: row.acceptedBy,
            role: 2,
            roleName: '接诊',
            online: row.rtcStatus === 'ONLINE',
          },
        ]
      : []),
    ...row.participants.map((p, index) => ({
      userId: `u-${row.id}-${index}`,
      name: p.name,
      role: 3,
      roleName: '参与方',
      online: false,
    })),
  ]
  return {
    vehicleId,
    vehicleCode: `AMB-${String(vehicleId).padStart(3, '0')}`,
    consultationId: String(row.id),
    consultNo: row.consultationNo,
    mediaMode: 'RTC',
    rtcStatus: row.rtcStatus === 'ONLINE' ? 'CONNECTED' : 'NOT_CONNECTED',
    participants,
  }
}

/** 会诊统计 · GET /consultations/stats（01B §3.10.1） */
export async function mockConsultationStats(
  scope: 'ALL' | 'MINE' = 'ALL',
): Promise<ConsultationStats> {
  await mockDelay(200)
  let rows = consultationStore.filter((row) => (row.bizCategory ?? 'CONSULT') === 'CONSULT')
  if (scope === 'MINE') {
    rows = rows.filter((row) => row.acceptedBy === CURRENT_DUTY_DOCTOR)
  }
  const counts: Record<string, number> = {
    WAITING: 0,
    ACCEPTED: 0,
    IN_PROGRESS: 0,
    FINISHED: 0,
    CANCELLED: 0,
  }
  let pendingCount = 0
  let acceptedCount = 0
  let transferringCount = 0
  for (const row of rows) {
    const status = mapStatusToListItem(row.status)
    counts[status] = (counts[status] ?? 0) + 1
    const assignmentStatus = computeAssignmentStatus(row)
    if (assignmentStatus === 'PENDING') {
      pendingCount += 1
    } else if (assignmentStatus === 'ACCEPTED') {
      acceptedCount += 1
    } else {
      transferringCount += 1
    }
  }
  return {
    total: rows.length,
    waitingCount: counts.WAITING ?? 0,
    acceptedCount: counts.ACCEPTED ?? 0,
    inProgressCount: counts.IN_PROGRESS ?? 0,
    finishedCount: counts.FINISHED ?? 0,
    cancelledCount: counts.CANCELLED ?? 0,
    assignment: { pendingCount, acceptedCount, transferringCount },
    cachedAt: new Date().toISOString(),
  }
}
