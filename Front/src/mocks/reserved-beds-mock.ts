import type { BedGender, BedType } from '@/mocks/bed-overview-mock'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 预留床位演示数据。
 * GET /beds/reserved 的 mock 实现，字段仅用于跑通页面。
 */

export type ReserveStatus = 'RESERVED' | 'CONFIRMED' | 'OVERDUE' | 'CANCELLED'

export interface ReservedBed {
  id: string
  bedNo: string
  hospital: string
  deptName: string
  deptType: BedType
  patientName: string
  gender: BedGender
  age: number
  diagnosis: string
  reserveStatus: ReserveStatus
  reserveTime: string
  expectedAdmitAt: string
  doctorName: string
}

export interface ReservedBedQuery {
  pageNum?: number
  pageSize?: number
  hospital?: string
  reserveStatus?: ReserveStatus | ''
  keyword?: string
}

export interface ReservedBedPage {
  list: ReservedBed[]
  total: number
}

const RESERVED_BEDS: ReservedBed[] = [
  {
    id: 'rsv-001',
    bedNo: '急诊 A-6',
    hospital: '成武县人民医院',
    deptName: '急诊科',
    deptType: 'ERS',
    patientName: '张伟',
    gender: 'MALE',
    age: 56,
    diagnosis: '急性脑卒中',
    reserveStatus: 'RESERVED',
    reserveTime: '09:05',
    expectedAdmitAt: '10:30',
    doctorName: '王秀兰',
  },
  {
    id: 'rsv-002',
    bedNo: '急诊 B-4',
    hospital: '成武县人民医院',
    deptName: '急诊科',
    deptType: 'ERS',
    patientName: '李秀英',
    gender: 'FEMALE',
    age: 62,
    diagnosis: '心功能不全',
    reserveStatus: 'CONFIRMED',
    reserveTime: '08:40',
    expectedAdmitAt: '09:50',
    doctorName: '陈建国',
  },
  {
    id: 'rsv-003',
    bedNo: 'ICU-7',
    hospital: '成武县人民医院',
    deptName: '重症医学科',
    deptType: 'ICU',
    patientName: '赵敏',
    gender: 'FEMALE',
    age: 44,
    diagnosis: '呼吸衰竭',
    reserveStatus: 'RESERVED',
    reserveTime: '09:20',
    expectedAdmitAt: '11:00',
    doctorName: '周强',
  },
  {
    id: 'rsv-004',
    bedNo: '急诊 A-3',
    hospital: '威远县人民医院',
    deptName: '急诊科',
    deptType: 'ERS',
    patientName: '刘海',
    gender: 'MALE',
    age: 38,
    diagnosis: '急性胰腺炎',
    reserveStatus: 'CONFIRMED',
    reserveTime: '08:15',
    expectedAdmitAt: '09:30',
    doctorName: '刘芳',
  },
  {
    id: 'rsv-005',
    bedNo: '急诊 B-2',
    hospital: '威远县人民医院',
    deptName: '急诊科',
    deptType: 'ERS',
    patientName: '王桂芳',
    gender: 'FEMALE',
    age: 71,
    diagnosis: '慢阻肺急性加重',
    reserveStatus: 'OVERDUE',
    reserveTime: '07:30',
    expectedAdmitAt: '09:00',
    doctorName: '孙磊',
  },
  {
    id: 'rsv-006',
    bedNo: 'ICU-6',
    hospital: '威远县人民医院',
    deptName: '重症医学科',
    deptType: 'ICU',
    patientName: '陈国栋',
    gender: 'MALE',
    age: 65,
    diagnosis: '术后重症监护',
    reserveStatus: 'RESERVED',
    reserveTime: '09:35',
    expectedAdmitAt: '12:00',
    doctorName: '赵敏',
  },
  {
    id: 'rsv-007',
    bedNo: '急诊 A-4',
    hospital: '四川大学华西医院',
    deptName: '急诊科',
    deptType: 'ERS',
    patientName: '李明',
    gender: 'MALE',
    age: 50,
    diagnosis: '急性心肌梗死',
    reserveStatus: 'CONFIRMED',
    reserveTime: '08:55',
    expectedAdmitAt: '10:00',
    doctorName: '张佳美',
  },
  {
    id: 'rsv-008',
    bedNo: 'ICU-6',
    hospital: '四川大学华西医院',
    deptName: '重症医学科',
    deptType: 'ICU',
    patientName: '何强',
    gender: 'MALE',
    age: 59,
    diagnosis: '感染性休克',
    reserveStatus: 'RESERVED',
    reserveTime: '09:40',
    expectedAdmitAt: '11:20',
    doctorName: '吴琳',
  },
  {
    id: 'rsv-009',
    bedNo: '急诊 A-3',
    hospital: '内江市第一人民医院',
    deptName: '急诊科',
    deptType: 'ERS',
    patientName: '张丽',
    gender: 'FEMALE',
    age: 47,
    diagnosis: '急性胆囊炎',
    reserveStatus: 'CANCELLED',
    reserveTime: '07:10',
    expectedAdmitAt: '08:30',
    doctorName: '孙磊',
  },
  {
    id: 'rsv-010',
    bedNo: 'ICU-5',
    hospital: '内江市第一人民医院',
    deptName: '重症医学科',
    deptType: 'ICU',
    patientName: '郭建华',
    gender: 'MALE',
    age: 68,
    diagnosis: '脑出血',
    reserveStatus: 'OVERDUE',
    reserveTime: '06:50',
    expectedAdmitAt: '08:00',
    doctorName: '张佳美',
  },
]

/** GET /beds/reserved —— 服务端分页 + 筛选。 */
export async function mockReservedBeds(query: ReservedBedQuery = {}): Promise<ReservedBedPage> {
  await mockDelay(150)
  const keyword = query.keyword?.trim() ?? ''
  const filtered = RESERVED_BEDS.filter((bed) => {
    if (query.hospital && bed.hospital !== query.hospital) {
      return false
    }
    if (query.reserveStatus && bed.reserveStatus !== query.reserveStatus) {
      return false
    }
    if (keyword && !`${bed.bedNo}${bed.patientName}`.includes(keyword)) {
      return false
    }
    return true
  })
  const pageNum = query.pageNum ?? 1
  const pageSize = query.pageSize ?? 10
  const start = (pageNum - 1) * pageSize
  return {
    list: filtered.slice(start, start + pageSize).map((bed) => ({ ...bed })),
    total: filtered.length,
  }
}
