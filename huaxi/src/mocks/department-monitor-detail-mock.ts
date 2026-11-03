import type {
  DepartmentAlertItem,
  DepartmentDetail,
  DepartmentDeviceItem,
  DepartmentPatient,
  DepartmentTask,
} from '@/features/hospital-warning/department-monitor/types/department-monitor'
import { departmentMonitorData } from '@/mocks/department-monitor-mock'
import { mockDelay } from '@/mocks/mock-delay'

interface DepartmentDetailExtra {
  patients: DepartmentPatient[]
  alertItems: DepartmentAlertItem[]
  devices: DepartmentDeviceItem[]
  tasks: DepartmentTask[]
}

/**
 * 科室详情抽屉演示数据。
 * 患者 id 均来自患者主数据或院内预警患者档案，保证抽屉内可继续跳转。
 */
const DETAIL_EXTRAS: Record<string, DepartmentDetailExtra> = {
  cardio: {
    patients: [
      {
        patientId: 11,
        name: '吴海',
        bedNo: '09床',
        diagnosis: '急性冠脉综合征',
        news: 6,
        severity: 'attention',
      },
      {
        patientId: 12,
        name: '郑晓红',
        bedNo: '待分配',
        diagnosis: '2 型糖尿病伴血糖波动',
        news: 3,
        severity: 'stable',
      },
    ],
    alertItems: [
      {
        id: 1,
        patientId: 2003,
        patientName: '王志强',
        alert: '肌钙蛋白 I 显著升高',
        level: 'danger',
        status: 'pending',
        occurredAt: '14:26',
      },
      {
        id: 2,
        patientId: 11,
        patientName: '吴海',
        alert: '心率持续高于 110 次/分',
        level: 'warning',
        status: 'processing',
        occurredAt: '13:58',
      },
    ],
    devices: [
      { id: 'dev-cardio-1', name: '监护仪', code: 'DEV-MON-012', bedNo: '09床', status: 'online' },
      { id: 'dev-cardio-2', name: '输液泵', code: 'DEV-PUMP-031', bedNo: '09床', status: 'online' },
    ],
    tasks: [
      {
        id: 1,
        title: '胸痛患者首次医疗接触时间记录缺失',
        owner: '心血管内科质控组',
        due: '2026-10-28',
        status: 'pending',
        score: 72,
      },
      {
        id: 2,
        title: '血糖监测频次未按路径执行',
        owner: '内分泌质控组',
        due: '2026-10-30',
        status: 'rectifying',
        score: 78,
      },
    ],
  },
  emergency: {
    patients: [
      {
        patientId: 1,
        name: '小鑫',
        bedNo: '01床',
        diagnosis: '多发伤待排查',
        news: 5,
        severity: 'attention',
      },
      {
        patientId: 8,
        name: '赵秀英',
        bedNo: '02床',
        diagnosis: '急性腹痛',
        news: 2,
        severity: 'stable',
      },
      {
        patientId: 9,
        name: '孙国梁',
        bedNo: '06床',
        diagnosis: '发热伴意识改变',
        news: 7,
        severity: 'critical',
      },
    ],
    alertItems: [
      {
        id: 1,
        patientId: 2001,
        patientName: '陈建国',
        alert: '血氧饱和度持续低于 90%',
        level: 'danger',
        status: 'pending',
        occurredAt: '14:42',
      },
      {
        id: 2,
        patientId: 9,
        patientName: '孙国梁',
        alert: 'NEWS 评分 7 分',
        level: 'danger',
        status: 'processing',
        occurredAt: '14:10',
      },
      {
        id: 3,
        patientId: 2005,
        patientName: '刘建军',
        alert: '连续两次巡视记录缺失',
        level: 'warning',
        status: 'handled',
        occurredAt: '13:26',
      },
    ],
    devices: [
      { id: 'dev-emg-1', name: '监护仪', code: 'DEV-MON-001', bedNo: '急诊-01', status: 'online' },
      { id: 'dev-emg-2', name: '除颤仪', code: 'DEV-DEF-004', bedNo: '抢救区', status: 'online' },
      {
        id: 'dev-emg-3',
        name: '转运监护仪',
        code: 'DEV-TRA-007',
        bedNo: '抢救区',
        status: 'maintenance',
      },
    ],
    tasks: [
      {
        id: 1,
        title: '创伤中心启动响应超时',
        owner: '急诊质控组',
        due: '2026-10-27',
        status: 'reviewing',
        score: 68,
      },
      {
        id: 2,
        title: '应急演练记录归档不及时',
        owner: '急诊护理组',
        due: '2026-10-29',
        status: 'pending',
        score: 74,
      },
    ],
  },
  general: {
    patients: [
      {
        patientId: 6,
        name: '刘建国',
        bedNo: '16床',
        diagnosis: '急性阑尾炎术后',
        news: 2,
        severity: 'stable',
      },
    ],
    alertItems: [
      {
        id: 1,
        patientId: 6,
        patientName: '刘建国',
        alert: '术后体温 38.6℃',
        level: 'warning',
        status: 'processing',
        occurredAt: '13:48',
      },
    ],
    devices: [
      { id: 'dev-gen-1', name: '监护仪', code: 'DEV-MON-018', bedNo: '16床', status: 'online' },
      { id: 'dev-gen-2', name: '输液泵', code: 'DEV-PUMP-012', bedNo: '16床', status: 'online' },
    ],
    tasks: [
      {
        id: 1,
        title: '术后首次病程记录超时',
        owner: '普外科质控组',
        due: '2026-10-30',
        status: 'rectifying',
        score: 80,
      },
    ],
  },
  resp: {
    patients: [
      {
        patientId: 3,
        name: '王强',
        bedNo: '08床',
        diagnosis: '慢性阻塞性肺疾病急性加重',
        news: 6,
        severity: 'attention',
      },
      {
        patientId: 2004,
        name: '赵敏',
        bedNo: '15床',
        diagnosis: '重症肺炎',
        news: 7,
        severity: 'critical',
      },
    ],
    alertItems: [
      {
        id: 1,
        patientId: 2004,
        patientName: '赵敏',
        alert: '呼吸频率持续高于 28 次/分',
        level: 'danger',
        status: 'pending',
        occurredAt: '14:36',
      },
      {
        id: 2,
        patientId: 3,
        patientName: '王强',
        alert: '血氧饱和度降至 88%',
        level: 'warning',
        status: 'handled',
        occurredAt: '12:52',
      },
    ],
    devices: [
      { id: 'dev-resp-1', name: '呼吸机', code: 'DEV-VEN-006', bedNo: '15床', status: 'online' },
      { id: 'dev-resp-2', name: '监护仪', code: 'DEV-MON-021', bedNo: '08床', status: 'online' },
      {
        id: 'dev-resp-3',
        name: '血气分析仪',
        code: 'DEV-BGA-002',
        bedNo: '治疗室',
        status: 'offline',
      },
    ],
    tasks: [
      {
        id: 1,
        title: '院内预警未按测评-干预-复评顺序结案',
        owner: '呼吸与危重症质控组',
        due: '2026-10-28',
        status: 'rectifying',
        score: 71,
      },
    ],
  },
  icu: {
    patients: [
      {
        patientId: 5,
        name: '张桂兰',
        bedNo: 'ICU-3',
        diagnosis: '脓毒性休克',
        news: 8,
        severity: 'critical',
      },
      {
        patientId: 1101,
        name: '何秀英',
        bedNo: 'ICU-5',
        diagnosis: '心源性休克',
        news: 7,
        severity: 'critical',
      },
      {
        patientId: 2002,
        name: '李秀兰',
        bedNo: '11床',
        diagnosis: '重症肺炎伴呼吸衰竭',
        news: 7,
        severity: 'attention',
      },
    ],
    alertItems: [
      {
        id: 1,
        patientId: 1106,
        patientName: '赵德海',
        alert: '动脉血氧分压危急值',
        level: 'danger',
        status: 'pending',
        occurredAt: '14:50',
      },
      {
        id: 2,
        patientId: 1107,
        patientName: '刘芳',
        alert: '血管活性药物使用后血压偏低',
        level: 'warning',
        status: 'processing',
        occurredAt: '14:28',
      },
      {
        id: 3,
        patientId: 1108,
        patientName: '李国强',
        alert: '血小板计数下降',
        level: 'warning',
        status: 'processing',
        occurredAt: '13:44',
      },
    ],
    devices: [
      { id: 'dev-icu-1', name: '呼吸机', code: 'DEV-VEN-001', bedNo: 'ICU-3', status: 'online' },
      { id: 'dev-icu-2', name: '监护仪', code: 'DEV-MON-005', bedNo: 'ICU-5', status: 'online' },
      {
        id: 'dev-icu-3',
        name: 'CRRT',
        code: 'DEV-CRRT-002',
        bedNo: 'ICU-3',
        status: 'maintenance',
      },
    ],
    tasks: [
      {
        id: 1,
        title: 'ICU 个体阈值未按周期复核',
        owner: '重症医学质控组',
        due: '2026-10-27',
        status: 'rectifying',
        score: 69,
      },
      {
        id: 2,
        title: '导管相关血流感染预警处置超时',
        owner: '院感质控组',
        due: '2026-10-26',
        status: 'pending',
        score: 66,
      },
    ],
  },
  neuro: {
    patients: [
      {
        patientId: 7,
        name: '陈志远',
        bedNo: '03床',
        diagnosis: '急性缺血性脑卒中',
        news: 5,
        severity: 'attention',
      },
      {
        patientId: 1103,
        name: '周德福',
        bedNo: '05床',
        diagnosis: '意识状态波动',
        news: 6,
        severity: 'attention',
      },
    ],
    alertItems: [
      {
        id: 1,
        patientId: 1103,
        patientName: '周德福',
        alert: '意识状态波动',
        level: 'warning',
        status: 'handled',
        occurredAt: '07:58',
      },
    ],
    devices: [
      { id: 'dev-neuro-1', name: '监护仪', code: 'DEV-MON-033', bedNo: '03床', status: 'online' },
      { id: 'dev-neuro-2', name: '微量泵', code: 'DEV-PUMP-045', bedNo: '05床', status: 'online' },
    ],
    tasks: [
      {
        id: 1,
        title: '卒中患者到院至 CT 开始时间波动大',
        owner: '卒中中心质控组',
        due: '2026-10-29',
        status: 'pending',
        score: 75,
      },
    ],
  },
  'county-emergency': {
    patients: [
      {
        patientId: 1,
        name: '小鑫',
        bedNo: '01床',
        diagnosis: '多发伤待排查',
        news: 5,
        severity: 'attention',
      },
      {
        patientId: 8,
        name: '赵秀英',
        bedNo: '02床',
        diagnosis: '急性腹痛',
        news: 2,
        severity: 'stable',
      },
    ],
    alertItems: [
      {
        id: 1,
        patientId: 2001,
        patientName: '陈建国',
        alert: '血氧饱和度持续低于 90%',
        level: 'danger',
        status: 'pending',
        occurredAt: '14:42',
      },
    ],
    devices: [
      { id: 'dev-ce-1', name: '监护仪', code: 'DEV-MON-008', bedNo: '01床', status: 'online' },
      { id: 'dev-ce-2', name: '除颤仪', code: 'DEV-DEF-002', bedNo: '抢救区', status: 'online' },
    ],
    tasks: [
      {
        id: 1,
        title: '急诊留观交接记录填写不完整',
        owner: '急诊质控组',
        due: '2026-10-29',
        status: 'rectifying',
        score: 77,
      },
    ],
  },
  'huaxi-icu': {
    patients: [
      {
        patientId: 5,
        name: '张桂兰',
        bedNo: 'ICU-3',
        diagnosis: '脓毒性休克',
        news: 8,
        severity: 'critical',
      },
    ],
    alertItems: [
      {
        id: 1,
        patientId: 5,
        patientName: '张桂兰',
        alert: '乳酸持续升高，需复评灌注',
        level: 'warning',
        status: 'processing',
        occurredAt: '14:06',
      },
    ],
    devices: [
      { id: 'dev-hx-1', name: '呼吸机', code: 'DEV-VEN-009', bedNo: 'ICU-3', status: 'online' },
      { id: 'dev-hx-2', name: '监护仪', code: 'DEV-MON-044', bedNo: 'ICU-3', status: 'online' },
    ],
    tasks: [
      {
        id: 1,
        title: '跨院会诊记录归档不及时',
        owner: '华西重症质控组',
        due: '2026-10-30',
        status: 'reviewing',
        score: 82,
      },
    ],
  },
  'town-emergency': {
    patients: [
      {
        patientId: 1102,
        name: '罗永强',
        bedNo: '01床',
        diagnosis: '血氧饱和度持续偏低',
        news: 7,
        severity: 'critical',
      },
    ],
    alertItems: [
      {
        id: 1,
        patientId: 1102,
        patientName: '罗永强',
        alert: '指脉氧持续低于 90%',
        level: 'danger',
        status: 'pending',
        occurredAt: '14:18',
      },
    ],
    devices: [
      {
        id: 'dev-town-1',
        name: '转运监护仪',
        code: 'DEV-TRA-011',
        bedNo: '01床',
        status: 'online',
      },
    ],
    tasks: [
      {
        id: 1,
        title: '基层上报响应时长反馈集中',
        owner: '连界镇卫生院质控组',
        due: '2026-10-30',
        status: 'pending',
        score: 73,
      },
    ],
  },
  'town-general': {
    patients: [],
    alertItems: [],
    devices: [
      { id: 'dev-town-2', name: '监护仪', code: 'DEV-MON-042', bedNo: '诊室', status: 'online' },
    ],
    tasks: [
      {
        id: 1,
        title: '门诊病历必填项缺失',
        owner: '连界镇卫生院质控组',
        due: '2026-10-31',
        status: 'pending',
        score: 81,
      },
    ],
  },
  'village-clinic': {
    patients: [],
    alertItems: [],
    devices: [],
    tasks: [
      {
        id: 1,
        title: '村级随访记录未按要求上传',
        owner: '船石村卫生室',
        due: '2026-11-02',
        status: 'pending',
        score: 76,
      },
    ],
  },
}

const EMPTY_EXTRA: DepartmentDetailExtra = {
  patients: [],
  alertItems: [],
  devices: [],
  tasks: [],
}

export async function mockDepartmentDetail(key: string): Promise<DepartmentDetail | null> {
  await mockDelay(180)
  const card = departmentMonitorData.bedCards.find((item) => item.key === key)
  const bedRow = departmentMonitorData.bedRows.find((item) => item.key === key)
  if (!card && !bedRow) {
    return null
  }
  const extra = DETAIL_EXTRAS[key] ?? EMPTY_EXTRA
  const totalBeds = card?.totalBeds ?? bedRow?.totalBeds ?? 0
  const occupiedBeds = card?.occupiedBeds ?? bedRow?.occupied ?? 0
  const occupancyRate = totalBeds
    ? Math.round((occupiedBeds / totalBeds) * 100)
    : (bedRow?.occupancyRate ?? 0)
  return {
    key,
    name: card?.name ?? bedRow?.name ?? '未知科室',
    campus: card?.campus ?? bedRow?.campus ?? '—',
    totalBeds,
    occupiedBeds,
    occupancyRate,
    alerts: card?.alerts ?? extra.alertItems.length,
    updatedAt: departmentMonitorData.updatedAt,
    patients: extra.patients.map((item) => ({ ...item })),
    alertItems: extra.alertItems.map((item) => ({ ...item })),
    devices: extra.devices.map((item) => ({ ...item })),
    tasks: extra.tasks.map((item) => ({ ...item })),
  }
}
