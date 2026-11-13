import type { Gender } from '@/features/emergency-dispatch/patient-list/types/patient'
import type {
  ConsultationRoomView,
  ConsultationStatus as RoomStatus,
} from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 框架演示数据。
 * 字段仅用于把基层会诊队列视图跑通，不能当作正式接口字段。
 */

export type ConsultationStatus = 'PENDING' | 'IN_PROGRESS' | 'ENDED' | 'CANCELLED'
export type ConsultationType = 'remote' | 'bidirectional' | 'onsite' | 'teaching'

export interface GrassrootsConsultationRow {
  id: string
  type: ConsultationType
  code: string
  patientName: string
  gender: Gender
  age?: number | null
  sourceOrg?: string
  sourceDept?: string
  targetOrg: string
  targetExpert?: string
  chiefComplaint: string
  status: ConsultationStatus
  applyTime: string
  respondTime?: string
  notes?: string
  /** 发起模式 */
  mode?: ConsultationMode
}

export type ConsultationMode = 'normal' | 'emergency' | 'expert'

export interface GrassrootsConsultationForm {
  patientName: string
  gender: Gender
  age?: number | null
  chiefComplaint: string
  sourceOrg?: string
  sourceDept?: string
  targetExpert?: string
  notes?: string
  /** 发起模式：普通会诊 / 紧急求助 / 专家会诊 */
  mode?: ConsultationMode
}

const BASE_ROWS: GrassrootsConsultationRow[] = [
  // —— 紧急求助样本 ——
  {
    id: 'gc-emg-001',
    type: 'remote',
    code: 'EMG-20261102-001',
    patientName: '王大爷',
    gender: 'male',
    age: 68,
    sourceOrg: '威远县新场镇卫生院',
    targetOrg: '四川大学华西医院',
    targetExpert: '待分配值班',
    chiefComplaint:
      '在田间劳作时突发意识丧失，呼之不应，现场已心肺复苏2分钟，目前自主呼吸弱，心率45次/分，血压80/50',
    status: 'PENDING',
    applyTime: '2026-11-02 10:45',
    mode: 'emergency',
  },
  {
    id: 'gc-emg-002',
    type: 'remote',
    code: 'EMG-20261102-002',
    patientName: '临时患者（车祸外伤）',
    gender: 'female',
    age: null,
    sourceOrg: '威远县连界镇卫生院',
    targetOrg: '四川大学华西医院',
    targetExpert: '梁鹏（华西）',
    chiefComplaint: '车祸外伤，意识模糊，右侧肢体活动障碍，呕吐一次，现场血压测不出',
    status: 'IN_PROGRESS',
    applyTime: '2026-11-02 09:12',
    respondTime: '2026-11-02 09:14',
    notes: '已接入视频会诊，华西急诊科指导现场止血',
    mode: 'emergency',
  },
  {
    id: 'gc-emg-003',
    type: 'remote',
    code: 'EMG-20261101-007',
    patientName: '刘华',
    gender: 'male',
    age: null,
    sourceOrg: '清溪镇中心卫生院',
    targetOrg: '四川大学华西医院',
    targetExpert: '待分配值班',
    chiefComplaint: '饮酒后出现剧烈胸痛，向左肩放射，伴大汗淋漓，心电图提示广泛ST段抬高',
    status: 'ENDED',
    applyTime: '2026-11-01 22:30',
    respondTime: '2026-11-01 22:32',
    notes: '会诊意见：急性心梗，紧急转诊华西胸痛中心，已启动绿色通道',
    mode: 'emergency',
  },

  // —— 普通会诊样本 ——
  {
    id: 'gc-001',
    type: 'remote',
    code: 'HZ-20261022-008',
    patientName: '冯建军',
    gender: 'male',
    age: 54,
    sourceOrg: '威远县界牌镇卫生院',
    sourceDept: '观察床',
    targetOrg: '四川大学华西医院',
    targetExpert: '唐耘熳',
    chiefComplaint: '呼吸衰竭加重3天',
    status: 'PENDING',
    applyTime: '2026-10-22 08:45',
  },
  {
    id: 'gc-002',
    type: 'remote',
    code: 'HZ-20261022-009',
    patientName: '赵国辉',
    gender: 'male',
    age: 71,
    sourceOrg: '威远县新场镇卫生院',
    sourceDept: '综合内科',
    targetOrg: '威远县人民医院',
    targetExpert: '张佳美',
    chiefComplaint: '呼吸衰竭加重2天',
    status: 'IN_PROGRESS',
    applyTime: '2026-10-22 08:30',
    respondTime: '2026-10-22 09:02',
    notes: '已接入会诊室，华西急诊科线上参与中',
  },
  {
    id: 'gc-003',
    type: 'bidirectional',
    code: 'HZ-20261022-010',
    patientName: '李建国',
    gender: 'male',
    age: 62,
    sourceOrg: '清溪镇中心卫生院',
    sourceDept: '急诊科',
    targetOrg: '威远县人民医院',
    targetExpert: '王志强',
    chiefComplaint: '突发胸痛2小时',
    status: 'ENDED',
    applyTime: '2026-10-22 07:20',
    respondTime: '2026-10-22 07:45',
    notes: '建议转入导管室，已派发急诊',
  },
  {
    id: 'gc-004',
    type: 'remote',
    code: 'HZ-20261022-011',
    patientName: '赵敏',
    gender: 'female',
    age: 68,
    sourceOrg: '威远县连界镇卫生院',
    sourceDept: '观察床 03',
    targetOrg: '四川大学华西医院',
    targetExpert: '梁鹏',
    chiefComplaint: '心悸、黑矇',
    status: 'IN_PROGRESS',
    applyTime: '2026-10-22 09:12',
    respondTime: '2026-10-22 09:15',
    notes: '心电监护数据已同步',
  },
  {
    id: 'gc-005',
    type: 'remote',
    code: 'HZ-20261021-012',
    patientName: '郭庆南',
    gender: 'male',
    age: 77,
    sourceOrg: '威远县人民医院',
    sourceDept: 'ICU-02',
    targetOrg: '四川大学华西医院',
    targetExpert: '康焰',
    chiefComplaint: '心跳骤停后',
    status: 'ENDED',
    applyTime: '2026-10-21 16:40',
    respondTime: '2026-10-21 17:05',
    notes: '建议继续ECMO支持，后续康复治疗方案已出',
  },
  {
    id: 'gc-006',
    type: 'remote',
    code: 'HZ-20261021-013',
    patientName: '何秀兰',
    gender: 'female',
    age: 42,
    sourceOrg: '威远县人民医院',
    sourceDept: 'ICU',
    targetOrg: '四川大学华西医院',
    targetExpert: '周杰',
    chiefComplaint: '感染性休克',
    status: 'CANCELLED',
    applyTime: '2026-10-21 15:20',
    respondTime: '2026-10-21 15:40',
    notes: '病情恶化已启动转诊华西，会诊取消',
  },
  {
    id: 'gc-007',
    type: 'teaching',
    code: 'HZ-20261021-014',
    patientName: '张佳美',
    gender: 'female',
    age: 55,
    sourceOrg: '威远县人民医院',
    sourceDept: '神经内科',
    targetOrg: '四川大学华西医院',
    targetExpert: '邓勇',
    chiefComplaint: '急性脑卒中溶栓后',
    status: 'ENDED',
    applyTime: '2026-10-21 10:00',
    respondTime: '2026-10-21 10:30',
    notes: '建议继续康复治疗',
  },
  {
    id: 'gc-008',
    type: 'remote',
    code: 'HZ-20261022-015',
    patientName: '林瑞清',
    gender: 'female',
    age: 77,
    sourceOrg: '威远县人民医院',
    sourceDept: '急诊科',
    targetOrg: '四川大学华西医院',
    targetExpert: '陈茂',
    chiefComplaint: '心悸、黑矇',
    status: 'PENDING',
    applyTime: '2026-10-22 10:00',
  },
]

/** 队列内存态：发起 / 结束会诊后回写，返回队列即可看到最新状态。 */
const rowsStore: GrassrootsConsultationRow[] = BASE_ROWS.map((row) => ({ ...row }))

/** 队列状态 → 会诊工作区状态码 */
const ROOM_STATUS: Record<ConsultationStatus, RoomStatus> = {
  PENDING: 'PENDING',
  IN_PROGRESS: 'ONGOING',
  ENDED: 'FINISHED',
  CANCELLED: 'CANCELED',
}

function findRow(id: string) {
  const row = rowsStore.find((item) => item.id === id)
  if (!row) {
    throw new Error('会诊记录不存在，可能已被删除或无权查看')
  }
  return row
}

export async function mockFetchGrassrootsConsultations(): Promise<GrassrootsConsultationRow[]> {
  await mockDelay(150)
  return rowsStore.map((r) => ({ ...r }))
}

export async function mockCreateGrassrootsConsultation(
  form: GrassrootsConsultationForm,
): Promise<GrassrootsConsultationRow> {
  await mockDelay(180)
  const now = new Date()
  const pad = (n: number) => String(n).padStart(2, '0')
  const timeStr = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}`
  const code = `HZ-${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}-${String(rowsStore.length + 1).padStart(3, '0')}`
  const isEmergency = form.mode === 'emergency'
  const isExpert = form.mode === 'expert'
  const created: GrassrootsConsultationRow = {
    id: `gc-new-${Date.now()}`,
    type: 'remote',
    code: isEmergency ? `EMG-${code.slice(3)}` : isExpert ? `EXP-${code.slice(3)}` : code,
    patientName: form.patientName,
    gender: form.gender,
    age: form.age ?? null,
    sourceOrg: form.sourceOrg || '待补充',
    sourceDept: form.sourceDept,
    targetOrg: isExpert && form.targetExpert?.includes('威远县医院')
      ? '威远县人民医院'
      : '四川大学华西医院',
    targetExpert: form.targetExpert || '待分配值班',
    chiefComplaint: form.chiefComplaint,
    status: 'PENDING',
    applyTime: timeStr,
    notes: form.notes,
    mode: form.mode ?? 'normal',
  }
  rowsStore.unshift(created)
  return { ...created }
}

/** 基层会诊工作区详情 · GET /consultations/grassroots/{id}/room */
export async function mockGrassrootsConsultationRoom(id: string): Promise<ConsultationRoomView> {
  await mockDelay(220)
  const row = findRow(id)
  return {
    id: row.id,
    consultationNo: row.code,
    patientNo: row.code,
    patientName: row.patientName,
    gender: row.gender,
    age: row.age ?? 0,
    organizationName: row.sourceOrg || '待补充',
    departmentName: row.sourceDept || '',
    chiefComplaint: row.chiefComplaint,
    applicantName: '基层申请医生',
    targetHospitalName: row.targetOrg,
    targetDepartmentName: '',
    doctorName: row.targetExpert || '',
    note: row.notes ?? '',
    appointmentTime: '',
    status: ROOM_STATUS[row.status],
    participants: [],
    createdAt: row.applyTime,
    startedAt: row.respondTime ?? null,
    finishedAt: row.status === 'ENDED' ? (row.respondTime ?? null) : null,
    canceledAt: row.status === 'CANCELLED' ? (row.respondTime ?? null) : null,
    version: 1,
    source: 'GRASSROOTS',
    bedNo: row.sourceDept || '—',
    visitNo: row.code,
    admissionDiagnosis: '基层初诊，诊断待明确',
    allergyNote: '暂无已知过敏史',
    riskLevel: 'medium',
    keyPoints: '评估病情进展与上转指征',
    vitals: {
      heartRate: 88,
      systolicPressure: 132,
      diastolicPressure: 80,
      oxygenSaturation: 96,
      respiratoryRate: 20,
      temperature: 36.6,
      collectedAt: new Date().toISOString(),
      deviceOnline: true,
    },
    roomParticipants: [
      {
        id: 1,
        name: row.targetExpert || '上级专家',
        departmentName: row.targetOrg,
        online: true,
        speaking: false,
        role: 'host',
      },
      {
        id: 2,
        name: '基层申请医生',
        departmentName: row.sourceDept || '基层科室',
        online: true,
        speaking: true,
        role: 'initiator',
      },
      {
        id: 3,
        name: '会诊护士',
        departmentName: '护理部',
        online: false,
        speaking: false,
        role: 'member',
      },
    ],
  }
}

/** 结束基层会诊 · POST /consultations/grassroots/{id}/finish */
export async function mockFinishGrassrootsConsultation(
  id: string,
): Promise<GrassrootsConsultationRow> {
  await mockDelay(260)
  const row = findRow(id)
  if (row.status !== 'IN_PROGRESS') {
    throw new Error('仅会诊中的记录可以结束')
  }
  row.status = 'ENDED'
  return { ...row }
}
