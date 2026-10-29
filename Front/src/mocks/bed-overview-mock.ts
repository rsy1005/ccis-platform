import { mockDelay } from '@/mocks/mock-delay'

/**
 * 框架演示数据。
 * 字段仅用于把床位全景视图跑通，不能当作正式接口字段。
 */

export type BedStatus = 'OCCUPIED' | 'CLEANING' | 'MAINTENANCE' | 'AVAILABLE'
export type BedType = 'ICU' | 'ERS' | 'RESP' | 'CARD' | 'NEURO' | 'GENERAL'
export type Severity = 'CRITICAL' | 'URGENT' | 'GENERAL'

export interface BedPatient {
  name: string
  severity: Severity
}

export interface BedTile {
  id: string
  bedNo: string
  status: BedStatus
  bedType: BedType
  patient?: BedPatient
}

export interface BedDeptRow {
  deptName: string
  deptType: BedType
  beds: BedTile[]
}

export interface HospitalBedGroup {
  hospital: string
  depts: BedDeptRow[]
}

export interface BedOverviewStats {
  total: number
  occupied: number
  available: number
  cleaning: number
  maintenance: number
  /** 入住率 0~1 */
  utilizationRate: number
}

export interface CriticalAlert {
  id: string
  time: string
  title: string
  location: string
  level: Severity
}

export interface BedOverview {
  hospitals: HospitalBedGroup[]
  stats: BedOverviewStats
  alerts: CriticalAlert[]
  /** 右侧栏重症监控区域数据 */
  monitor: {
    bedCount: number
    totalPatients: number
    occupied: number
    cleaning: number
  }
  /** 右侧栏床房体征（展示用静态数字，非实时） */
  vitals: {
    hr: number
    spo2: number
    rr: number
    nibp: string
  }
}

function makeBed(
  id: string,
  bedNo: string,
  status: BedStatus,
  bedType: BedType,
  patient?: BedPatient,
): BedTile {
  return { id, bedNo, status, bedType, patient }
}

function makeDept(deptName: string, deptType: BedType, beds: BedTile[]): BedDeptRow {
  return { deptName, deptType, beds }
}

/** 4 家医院 × 2~3 科室 × 8~10 床位，总计约 90 床位。 */
const HOSPITALS: HospitalBedGroup[] = [
  {
    hospital: '成武县人民医院',
    depts: [
      makeDept('急诊科', 'ERS', [
        makeBed('cw-ers-01', '急诊 A-1', 'OCCUPIED', 'ERS', { name: '张佳美', severity: 'URGENT' }),
        makeBed('cw-ers-02', '急诊 A-2', 'OCCUPIED', 'ERS', {
          name: '李国强',
          severity: 'CRITICAL',
        }),
        makeBed('cw-ers-03', '急诊 A-3', 'OCCUPIED', 'ERS', {
          name: '王秀兰',
          severity: 'GENERAL',
        }),
        makeBed('cw-ers-04', '急诊 A-4', 'CLEANING', 'ERS'),
        makeBed('cw-ers-05', '急诊 A-5', 'OCCUPIED', 'ERS', {
          name: '陈建国',
          severity: 'CRITICAL',
        }),
        makeBed('cw-ers-06', '急诊 A-6', 'AVAILABLE', 'ERS'),
        makeBed('cw-ers-07', '急诊 B-1', 'OCCUPIED', 'ERS', { name: '赵敏', severity: 'URGENT' }),
        makeBed('cw-ers-08', '急诊 B-2', 'OCCUPIED', 'ERS', { name: '孙磊', severity: 'GENERAL' }),
        makeBed('cw-ers-09', '急诊 B-3', 'MAINTENANCE', 'ERS'),
        makeBed('cw-ers-10', '急诊 B-4', 'AVAILABLE', 'ERS'),
      ]),
      makeDept('重症医学科', 'ICU', [
        makeBed('cw-icu-01', 'ICU-1', 'OCCUPIED', 'ICU', { name: '周强', severity: 'CRITICAL' }),
        makeBed('cw-icu-02', 'ICU-2', 'OCCUPIED', 'ICU', { name: '吴琳', severity: 'CRITICAL' }),
        makeBed('cw-icu-03', 'ICU-3', 'OCCUPIED', 'ICU', { name: '郭庆南', severity: 'URGENT' }),
        makeBed('cw-icu-04', 'ICU-4', 'CLEANING', 'ICU'),
        makeBed('cw-icu-05', 'ICU-5', 'OCCUPIED', 'ICU', { name: '赵明', severity: 'CRITICAL' }),
        makeBed('cw-icu-06', 'ICU-6', 'OCCUPIED', 'ICU', { name: '何秀兰', severity: 'URGENT' }),
        makeBed('cw-icu-07', 'ICU-7', 'AVAILABLE', 'ICU'),
        makeBed('cw-icu-08', 'ICU-8', 'MAINTENANCE', 'ICU'),
      ]),
    ],
  },
  {
    hospital: '威远县人民医院',
    depts: [
      makeDept('急诊科', 'ERS', [
        makeBed('wy-ers-01', '急诊 A-1', 'OCCUPIED', 'ERS', { name: '刘芳', severity: 'CRITICAL' }),
        makeBed('wy-ers-02', '急诊 A-2', 'OCCUPIED', 'ERS', { name: '陈建国', severity: 'URGENT' }),
        makeBed('wy-ers-03', '急诊 A-3', 'AVAILABLE', 'ERS'),
        makeBed('wy-ers-04', '急诊 A-4', 'OCCUPIED', 'ERS', { name: '孙磊', severity: 'URGENT' }),
        makeBed('wy-ers-05', '急诊 A-5', 'OCCUPIED', 'ERS', {
          name: '张佳美',
          severity: 'GENERAL',
        }),
        makeBed('wy-ers-06', '急诊 A-6', 'CLEANING', 'ERS'),
        makeBed('wy-ers-07', '急诊 B-1', 'OCCUPIED', 'ERS', {
          name: '李国强',
          severity: 'CRITICAL',
        }),
        makeBed('wy-ers-08', '急诊 B-2', 'AVAILABLE', 'ERS'),
      ]),
      makeDept('重症医学科', 'ICU', [
        makeBed('wy-icu-01', 'ICU-1', 'OCCUPIED', 'ICU', { name: '赵敏', severity: 'CRITICAL' }),
        makeBed('wy-icu-02', 'ICU-2', 'OCCUPIED', 'ICU', { name: '周强', severity: 'CRITICAL' }),
        makeBed('wy-icu-03', 'ICU-3', 'OCCUPIED', 'ICU', { name: '吴琳', severity: 'URGENT' }),
        makeBed('wy-icu-04', 'ICU-4', 'CLEANING', 'ICU'),
        makeBed('wy-icu-05', 'ICU-5', 'OCCUPIED', 'ICU', { name: '郭庆南', severity: 'URGENT' }),
        makeBed('wy-icu-06', 'ICU-6', 'AVAILABLE', 'ICU'),
        makeBed('wy-icu-07', 'ICU-7', 'OCCUPIED', 'ICU', { name: '何秀兰', severity: 'CRITICAL' }),
        makeBed('wy-icu-08', 'ICU-8', 'MAINTENANCE', 'ICU'),
      ]),
    ],
  },
  {
    hospital: '四川大学华西医院',
    depts: [
      makeDept('急诊科', 'ERS', [
        makeBed('hx-ers-01', '急诊 A-1', 'OCCUPIED', 'ERS', {
          name: '王秀兰',
          severity: 'CRITICAL',
        }),
        makeBed('hx-ers-02', '急诊 A-2', 'OCCUPIED', 'ERS', { name: '刘芳', severity: 'URGENT' }),
        makeBed('hx-ers-03', '急诊 A-3', 'OCCUPIED', 'ERS', { name: '陈建国', severity: 'URGENT' }),
        makeBed('hx-ers-04', '急诊 A-4', 'AVAILABLE', 'ERS'),
        makeBed('hx-ers-05', '急诊 A-5', 'CLEANING', 'ERS'),
        makeBed('hx-ers-06', '急诊 B-1', 'OCCUPIED', 'ERS', {
          name: '张佳美',
          severity: 'GENERAL',
        }),
      ]),
      makeDept('重症医学科', 'ICU', [
        makeBed('hx-icu-01', 'ICU-1', 'OCCUPIED', 'ICU', { name: '赵敏', severity: 'CRITICAL' }),
        makeBed('hx-icu-02', 'ICU-2', 'OCCUPIED', 'ICU', { name: '周强', severity: 'CRITICAL' }),
        makeBed('hx-icu-03', 'ICU-3', 'OCCUPIED', 'ICU', { name: '吴琳', severity: 'CRITICAL' }),
        makeBed('hx-icu-04', 'ICU-4', 'OCCUPIED', 'ICU', { name: '郭庆南', severity: 'URGENT' }),
        makeBed('hx-icu-05', 'ICU-5', 'CLEANING', 'ICU'),
        makeBed('hx-icu-06', 'ICU-6', 'AVAILABLE', 'ICU'),
        makeBed('hx-icu-07', 'ICU-7', 'OCCUPIED', 'ICU', { name: '何秀兰', severity: 'CRITICAL' }),
        makeBed('hx-icu-08', 'ICU-8', 'OCCUPIED', 'ICU', { name: '李国强', severity: 'CRITICAL' }),
      ]),
    ],
  },
  {
    hospital: '内江市第一人民医院',
    depts: [
      makeDept('急诊科', 'ERS', [
        makeBed('nj-ers-01', '急诊 A-1', 'OCCUPIED', 'ERS', { name: '孙磊', severity: 'CRITICAL' }),
        makeBed('nj-ers-02', '急诊 A-2', 'OCCUPIED', 'ERS', { name: '赵敏', severity: 'URGENT' }),
        makeBed('nj-ers-03', '急诊 A-3', 'AVAILABLE', 'ERS'),
        makeBed('nj-ers-04', '急诊 A-4', 'OCCUPIED', 'ERS', { name: '何秀兰', severity: 'URGENT' }),
        makeBed('nj-ers-05', '急诊 A-5', 'CLEANING', 'ERS'),
        makeBed('nj-ers-06', '急诊 B-1', 'OCCUPIED', 'ERS', { name: '吴琳', severity: 'GENERAL' }),
      ]),
      makeDept('重症医学科', 'ICU', [
        makeBed('nj-icu-01', 'ICU-1', 'OCCUPIED', 'ICU', { name: '张佳美', severity: 'CRITICAL' }),
        makeBed('nj-icu-02', 'ICU-2', 'OCCUPIED', 'ICU', { name: '刘芳', severity: 'URGENT' }),
        makeBed('nj-icu-03', 'ICU-3', 'CLEANING', 'ICU'),
        makeBed('nj-icu-04', 'ICU-4', 'OCCUPIED', 'ICU', { name: '陈建国', severity: 'CRITICAL' }),
        makeBed('nj-icu-05', 'ICU-5', 'AVAILABLE', 'ICU'),
        makeBed('nj-icu-06', 'ICU-6', 'MAINTENANCE', 'ICU'),
      ]),
    ],
  },
]

const ALERTS: CriticalAlert[] = [
  {
    id: 'a-01',
    time: '09:42',
    title: '张佳美 SpO₂ 降至 82%',
    location: '威远县人民医院 ICU-2',
    level: 'CRITICAL',
  },
  {
    id: 'a-02',
    time: '09:38',
    title: '成武县人民医院 ICU-5 心电异常',
    location: '成武县人民医院 ICU-5',
    level: 'CRITICAL',
  },
  {
    id: 'a-03',
    time: '09:25',
    title: '何秀兰 NEWS 评分升至 9',
    location: '威远县人民医院 ICU-7',
    level: 'CRITICAL',
  },
  {
    id: 'a-04',
    time: '09:12',
    title: '陈建国 转入 ICU',
    location: '成武县人民医院 ICU',
    level: 'URGENT',
  },
  {
    id: 'a-05',
    time: '09:05',
    title: '周强 膜肺参数告警',
    location: '成武县人民医院 ICU-1',
    level: 'CRITICAL',
  },
  {
    id: 'a-06',
    time: '08:50',
    title: '孙磊 转入观察区',
    location: '内江市第一人民医院',
    level: 'URGENT',
  },
]

function buildStats(): BedOverviewStats {
  let total = 0
  let occupied = 0
  let available = 0
  let cleaning = 0
  let maintenance = 0
  for (const h of HOSPITALS) {
    for (const d of h.depts) {
      for (const b of d.beds) {
        total++
        switch (b.status) {
          case 'OCCUPIED':
            occupied++
            break
          case 'CLEANING':
            cleaning++
            break
          case 'MAINTENANCE':
            maintenance++
            break
          case 'AVAILABLE':
            available++
            break
        }
      }
    }
  }
  return {
    total,
    occupied,
    available,
    cleaning,
    maintenance,
    utilizationRate: total ? occupied / total : 0,
  }
}

const BASE: BedOverview = {
  hospitals: HOSPITALS,
  stats: buildStats(),
  alerts: ALERTS,
  monitor: {
    bedCount: 88,
    totalPatients: 62,
    occupied: 58,
    cleaning: 8,
  },
  vitals: {
    hr: 84,
    spo2: 93,
    rr: 18,
    nibp: '110/65',
  },
}

export async function mockFetchBedOverview(): Promise<BedOverview> {
  await mockDelay(200)
  return {
    ...BASE,
    hospitals: HOSPITALS.map((h) => ({
      ...h,
      depts: h.depts.map((d) => ({
        ...d,
        beds: d.beds.map((b) => ({ ...b })),
      })),
    })),
  }
}
