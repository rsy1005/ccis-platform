import type { Gender } from '@/features/emergency-dispatch/patient-list/types/patient'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 框架演示数据。
 * 字段仅用于把 ICU 床位监护视图跑通，不能当作正式接口字段。
 */

export type IcuBedStatus = 'CRITICAL' | 'ATTENTION' | 'STABLE' | 'EMPTY'

export interface IcuVitals {
  /** 心率 bpm */
  hr: number
  /** 指氧 SpO₂ % */
  spo2: number
  /** 呼吸 / 分 */
  rr: number
  /** 无创血压 mmHg，格式 收缩压/舒张压 */
  nibp: string
  /** NEWS 评分 */
  news: number
}

export interface IcuBedRow {
  id: number
  /** 床号展示，如 ICU-床 1 */
  bedNo: string
  /** 患者姓名 */
  patientName: string
  /** 年龄 */
  age: number
  /** 性别 */
  gender: Gender
  /** 诊断 */
  diagnosis: string
  /** 床位状态 */
  status: IcuBedStatus
  /** 生命体征 */
  vitals: IcuVitals
  /** 是否有实时数据（卡片 LIVE 角标） */
  live: boolean
  /** 最近采集时间 ISO */
  lastUpdate: string
  /** 备注，如"膜肺"、"转运中" */
  remark?: string
}

const BASE_ROWS: IcuBedRow[] = [
  {
    id: 1,
    bedNo: 'ICU-床 1',
    patientName: '李建国',
    age: 63,
    gender: 'male',
    diagnosis: '急性心肌梗死',
    status: 'ATTENTION',
    vitals: { hr: 84, spo2: 93, rr: 18, nibp: '110/65', news: 5 },
    live: true,
    lastUpdate: '2026-10-22T08:05:00',
  },
  {
    id: 2,
    bedNo: 'ICU-床 2',
    patientName: '何秀兰',
    age: 42,
    gender: 'female',
    diagnosis: '感染性休克',
    status: 'CRITICAL',
    vitals: { hr: 118, spo2: 88, rr: 26, nibp: '80/50', news: 9 },
    live: true,
    lastUpdate: '2026-10-22T08:06:00',
    remark: '膜肺',
  },
  {
    id: 3,
    bedNo: 'ICU-床 3',
    patientName: '郭庆南',
    age: 77,
    gender: 'male',
    diagnosis: '重型颅脑损伤',
    status: 'STABLE',
    vitals: { hr: 76, spo2: 96, rr: 16, nibp: '125/80', news: 3 },
    live: true,
    lastUpdate: '2026-10-22T08:04:00',
  },
  {
    id: 4,
    bedNo: 'ICU-床 4',
    patientName: '演示患者01',
    age: 39,
    gender: 'male',
    diagnosis: '多发外伤',
    status: 'STABLE',
    vitals: { hr: 76, spo2: 96, rr: 6, nibp: '50/40', news: 1 },
    live: true,
    lastUpdate: '2026-10-22T08:03:00',
  },
  {
    id: 5,
    bedNo: 'ICU-床 5',
    patientName: '张佳美',
    age: 55,
    gender: 'female',
    diagnosis: '急性脑卒中',
    status: 'STABLE',
    vitals: { hr: 70, spo2: 98, rr: 14, nibp: '132/85', news: 1 },
    live: true,
    lastUpdate: '2026-10-22T08:07:00',
  },
  {
    id: 6,
    bedNo: 'ICU-床 6',
    patientName: '赵明',
    age: 68,
    gender: 'male',
    diagnosis: '脓毒性休克',
    status: 'ATTENTION',
    vitals: { hr: 102, spo2: 90, rr: 22, nibp: '95/55', news: 6 },
    live: true,
    lastUpdate: '2026-10-22T08:05:30',
  },
  {
    id: 7,
    bedNo: 'ICU-床 7',
    patientName: '周强',
    age: 71,
    gender: 'male',
    diagnosis: 'COPD 急性加重',
    status: 'STABLE',
    vitals: { hr: 82, spo2: 95, rr: 18, nibp: '120/78', news: 2 },
    live: true,
    lastUpdate: '2026-10-22T08:06:30',
  },
  {
    id: 8,
    bedNo: 'ICU-床 8',
    patientName: '',
    age: 0,
    gender: 'male',
    diagnosis: '—',
    status: 'EMPTY',
    vitals: { hr: 0, spo2: 0, rr: 0, nibp: '—', news: 0 },
    live: false,
    lastUpdate: '2026-10-22T06:00:00',
  },
  {
    id: 9,
    bedNo: 'ICU-床 9',
    patientName: '吴天佑',
    age: 58,
    gender: 'male',
    diagnosis: '急性呼吸窘迫综合征',
    status: 'CRITICAL',
    vitals: { hr: 124, spo2: 86, rr: 30, nibp: '86/54', news: 9 },
    live: true,
    lastUpdate: '2026-10-22T08:06:40',
    remark: '俯卧位通气',
  },
  {
    id: 10,
    bedNo: 'ICU-床 10',
    patientName: '郑桂芳',
    age: 74,
    gender: 'female',
    diagnosis: '心源性休克',
    status: 'CRITICAL',
    vitals: { hr: 116, spo2: 89, rr: 24, nibp: '78/48', news: 8 },
    live: true,
    lastUpdate: '2026-10-22T08:06:10',
    remark: 'IABP 辅助',
  },
  {
    id: 11,
    bedNo: 'ICU-床 11',
    patientName: '罗世坤',
    age: 66,
    gender: 'male',
    diagnosis: '严重电解质紊乱',
    status: 'ATTENTION',
    vitals: { hr: 98, spo2: 93, rr: 20, nibp: '108/64', news: 6 },
    live: true,
    lastUpdate: '2026-10-22T08:05:50',
  },
  {
    id: 12,
    bedNo: 'ICU-床 12',
    patientName: '冯绍峰',
    age: 45,
    gender: 'male',
    diagnosis: '多发肋骨骨折术后',
    status: 'STABLE',
    vitals: { hr: 80, spo2: 96, rr: 16, nibp: '118/74', news: 2 },
    live: true,
    lastUpdate: '2026-10-22T08:04:20',
  },
]

/** 返回原始床位列表（供 UI 初次渲染）。 */
export async function mockFetchIcuBeds(): Promise<IcuBedRow[]> {
  await mockDelay(200)
  return BASE_ROWS.map((row) => ({ ...row, vitals: { ...row.vitals } }))
}

/**
 * 模拟实时体征微抖动。
 * 真实接口会有 WebSocket/轮询推送，这里把心率和 SpO₂ 在小范围内 ±2 波动，
 * 危重床位的 NIBP 偶尔也会更新，用来体现 LIVE 角标的意义。
 */
export function tickIcuVitals(rows: IcuBedRow[]): IcuBedRow[] {
  return rows.map((row) => {
    if (!row.live || row.status === 'EMPTY') {
      return row
    }
    const hrDelta = Math.round((Math.random() - 0.5) * 4)
    const spo2Delta = Math.round((Math.random() - 0.5) * 2)
    const rrDelta = Math.round((Math.random() - 0.5) * 2)
    const [systolic, diastolic] = row.vitals.nibp.split('/').map(Number)
    const sysDelta =
      row.status === 'CRITICAL'
        ? Math.round((Math.random() - 0.5) * 8)
        : Math.round((Math.random() - 0.5) * 4)
    const diaDelta =
      row.status === 'CRITICAL'
        ? Math.round((Math.random() - 0.5) * 6)
        : Math.round((Math.random() - 0.5) * 3)
    const newHr = Math.max(40, Math.min(180, row.vitals.hr + hrDelta))
    const newSpo2 = Math.max(70, Math.min(100, row.vitals.spo2 + spo2Delta))
    const newRr = Math.max(8, Math.min(35, row.vitals.rr + rrDelta))
    const newSys = Math.max(60, systolic + sysDelta)
    const newDia = Math.max(30, diastolic + diaDelta)
    return {
      ...row,
      vitals: {
        hr: newHr,
        spo2: newSpo2,
        rr: newRr,
        nibp: `${newSys}/${newDia}`,
        news: row.vitals.news, // NEWS 依赖多指标，这里保持不变避免过度抖动
      },
      lastUpdate: new Date().toISOString(),
    }
  })
}
