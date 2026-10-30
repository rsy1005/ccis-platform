import type {
  BedOccupancyRow,
  DepartmentMonitorData,
  DepartmentRunQuery,
  DepartmentRunRow,
  IcuAlertQuery,
  IcuAlertRow,
  InterventionQuery,
  InterventionRecord,
} from '@/features/hospital-warning/department-monitor/types/department-monitor'
import type { PageData } from '@/shared/types/page-result'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 科室监控演示数据。
 * 内容按原型截图整理，仅用于还原页面展示，不是正式接口字段。
 */
export const departmentMonitorData: DepartmentMonitorData = {
  summary: {
    coveredDepartments: 8,
    inpatients: 8,
    pendingAlerts: 11,
    monitorCells: 9,
  },
  updatedAt: '14:52',
  alertCategories: [
    {
      key: 'lab-critical',
      name: '检验危急值',
      total: 3,
      handled: 2,
      pending: 1,
      pendingTone: 'danger',
      note: {
        patientName: '赵德海',
        patientId: 1106,
        text: '动脉血氧分压危急值',
        status: 'pending',
      },
    },
    {
      key: 'vasoactive',
      name: '血管活性药物',
      total: 2,
      handled: 1,
      pending: 1,
      pendingTone: 'warning',
      note: {
        patientName: '刘芳',
        patientId: 1107,
        text: '用药后血压偏低',
        status: 'pending',
      },
    },
    {
      key: 'news',
      name: '体征 / NEWS',
      total: 1,
      handled: 1,
      pending: 0,
      pendingTone: 'danger',
      note: {
        patientName: '王秀兰',
        patientId: 1105,
        text: 'NEWS 评分关注',
        status: 'handled',
      },
    },
  ],
  bedCards: [
    {
      key: 'cardio',
      code: 'cardio',
      name: '心血管、内分泌内科',
      campus: '威远县人民医院',
      totalBeds: 12,
      occupiedBeds: 4,
      alerts: 2,
    },
    {
      key: 'emergency',
      code: 'emergency',
      name: '急诊科',
      campus: '威远县人民医院',
      totalBeds: 10,
      occupiedBeds: 6,
      alerts: 3,
    },
    {
      key: 'general',
      code: 'general',
      name: '普外科',
      campus: '威远县人民医院',
      totalBeds: 8,
      occupiedBeds: 3,
      alerts: 1,
    },
    {
      key: 'resp',
      code: 'respiratory',
      name: '呼吸内科',
      campus: '威远县人民医院',
      totalBeds: 10,
      occupiedBeds: 5,
      alerts: 2,
    },
    {
      key: 'icu',
      code: 'icu',
      name: '重症医学科',
      campus: '威远县人民医院',
      totalBeds: 6,
      occupiedBeds: 5,
      alerts: 4,
    },
    {
      key: 'neuro',
      code: 'neuro',
      name: '神经内科',
      campus: '大方县人民医院',
      totalBeds: 9,
      occupiedBeds: 4,
      alerts: 1,
    },
    {
      key: 'town-emergency',
      code: 'emergency',
      name: '连界镇卫生院 · 急诊科',
      campus: '威远县连界镇卫生院',
      totalBeds: 1,
      occupiedBeds: 1,
      alerts: 1,
    },
    {
      key: 'town-general',
      code: 'general',
      name: '连界镇卫生院 · 全科诊室',
      campus: '威远县连界镇卫生院',
      totalBeds: 1,
      occupiedBeds: 0,
      alerts: 0,
    },
    {
      key: 'village-clinic',
      code: 'village',
      name: '卫生室（演示工作单元）',
      campus: '威远县连界镇船石村卫生室',
      totalBeds: 0,
      occupiedBeds: 0,
      alerts: 0,
    },
  ],
  runRows: [
    {
      key: 'cardio',
      name: '心血管、内分泌内科',
      code: 'cardio',
      campus: '威远县人民医院',
      totalBeds: 12,
      occupiedBeds: 4,
      alerts: 2,
      occupancyRate: 33,
    },
    {
      key: 'emergency',
      name: '急诊科',
      code: 'emergency',
      campus: '威远县人民医院',
      totalBeds: 10,
      occupiedBeds: 6,
      alerts: 3,
      occupancyRate: 60,
    },
    {
      key: 'general',
      name: '普外科',
      code: 'general',
      campus: '威远县人民医院',
      totalBeds: 8,
      occupiedBeds: 3,
      alerts: 1,
      occupancyRate: 38,
    },
    {
      key: 'resp',
      name: '呼吸内科',
      code: 'respiratory',
      campus: '威远县人民医院',
      totalBeds: 10,
      occupiedBeds: 5,
      alerts: 2,
      occupancyRate: 50,
    },
    {
      key: 'icu',
      name: '重症医学科',
      code: 'icu',
      campus: '威远县人民医院',
      totalBeds: 6,
      occupiedBeds: 5,
      alerts: 4,
      occupancyRate: 83,
    },
    {
      key: 'neuro',
      name: '神经内科',
      code: 'neuro',
      campus: '大方县人民医院',
      totalBeds: 9,
      occupiedBeds: 4,
      alerts: 1,
      occupancyRate: 44,
    },
  ],
  bedRows: [
    {
      key: 'huaxi-icu',
      name: '重症医学科',
      campus: '四川大学华西医院',
      totalBeds: 1,
      occupied: 1,
      reserved: 0,
      empty: 0,
      occupancyRate: 100,
    },
    {
      key: 'town-emergency',
      name: '急诊科',
      campus: '威远县连界镇卫生院',
      totalBeds: 1,
      occupied: 1,
      reserved: 0,
      empty: 0,
      occupancyRate: 100,
    },
    {
      key: 'county-emergency',
      name: '急诊科',
      campus: '威远县人民医院',
      totalBeds: 5,
      occupied: 2,
      reserved: 1,
      empty: 2,
      occupancyRate: 40,
    },
    {
      key: 'cardio',
      name: '心血管、内分泌内科',
      campus: '威远县人民医院',
      totalBeds: 12,
      occupied: 4,
      reserved: 1,
      empty: 7,
      occupancyRate: 33,
    },
    {
      key: 'resp',
      name: '呼吸内科',
      campus: '威远县人民医院',
      totalBeds: 10,
      occupied: 5,
      reserved: 1,
      empty: 4,
      occupancyRate: 50,
    },
    {
      key: 'icu',
      name: '重症医学科',
      campus: '威远县人民医院',
      totalBeds: 6,
      occupied: 5,
      reserved: 1,
      empty: 0,
      occupancyRate: 83,
    },
  ],
  icuAlerts: [
    {
      id: 1,
      patientId: 1009,
      patientName: '李建国',
      alert: '动脉血气危急值',
      score: 6,
      status: 'pending',
      occurredAt: '2026-10-22 09:12',
    },
    {
      id: 2,
      patientId: 1101,
      patientName: '何秀英',
      alert: '血压进行性下降',
      score: 6,
      status: 'processing',
      occurredAt: '2026-10-22 08:46',
    },
    {
      id: 3,
      patientId: 1102,
      patientName: '罗永强',
      alert: '血氧饱和度持续偏低',
      score: 7,
      status: 'processing',
      occurredAt: '2026-10-22 09:25',
    },
    {
      id: 4,
      patientId: 1103,
      patientName: '周德福',
      alert: '意识状态波动',
      score: 5,
      status: 'handled',
      occurredAt: '2026-10-22 07:58',
    },
  ],
  interventions: [
    {
      id: 1,
      patientId: 1106,
      patientName: '赵德海',
      department: '重症医学科',
      note: '动脉血氧分压危急值 · 等待现场核对与人工评估',
      tags: ['archive', 'critical'],
      status: 'pending',
      version: 1,
    },
    {
      id: 2,
      patientId: 1107,
      patientName: '刘芳',
      department: '重症医学科',
      note: '血管活性药物使用后血压偏低 · 等待现场核对与人工评估',
      tags: ['archive', 'critical'],
      status: 'pending',
      version: 1,
    },
    {
      id: 3,
      patientId: 1108,
      patientName: '李国强',
      department: '重症医学科',
      note: '血小板计数下降 · 等待现场核对与人工评估',
      tags: ['archive', 'critical'],
      status: 'pending',
      version: 1,
    },
    {
      id: 4,
      patientId: 1105,
      patientName: '王秀兰',
      department: '重症医学科',
      note: '心率增快预警 · 等待现场核对与人工评估',
      tags: ['archive', 'critical', 'bedside'],
      status: 'pending',
      version: 1,
    },
  ],
  monitor: {
    area: '公共区域观察',
    scene: '行走场景演示',
    note: '代码场景 · 非实时视频 / 已识别',
    access: '演示数据',
    tiles: [
      { id: 1, active: false },
      { id: 2, active: false },
      { id: 3, active: false },
      { id: 4, active: false },
      { id: 5, active: true },
      { id: 6, active: false },
      { id: 7, active: false },
      { id: 8, active: false },
      { id: 9, active: false },
    ],
  },
}

export async function mockDepartmentMonitor() {
  await mockDelay(200)
  return departmentMonitorData
}

const interventionStore: InterventionRecord[] = departmentMonitorData.interventions.map((item) => ({
  ...item,
  tags: [...item.tags],
}))

function paginate<T>(rows: T[], pageNum: number, pageSize: number): PageData<T> {
  const start = (pageNum - 1) * pageSize
  return { list: rows.slice(start, start + pageSize), total: rows.length }
}

/** 科室运行概况 · GET /department-monitor/runs（服务端分页 + 关键字筛选） */
export async function mockDepartmentRuns(
  query: DepartmentRunQuery,
): Promise<PageData<DepartmentRunRow>> {
  await mockDelay(160)
  const keyword = (query.keyword ?? '').trim()
  const rows = departmentMonitorData.runRows.filter((row) => {
    if (!keyword) {
      return true
    }
    return [row.name, row.campus, row.code].some((value) => value.includes(keyword))
  })
  return paginate(
    rows.map((row) => ({ ...row })),
    query.pageNum,
    query.pageSize,
  )
}

/** 科室床位对照 · GET /department-monitor/beds（服务端分页 + 关键字筛选） */
export async function mockDepartmentBeds(
  query: DepartmentRunQuery,
): Promise<PageData<BedOccupancyRow>> {
  await mockDelay(160)
  const keyword = (query.keyword ?? '').trim()
  const rows = departmentMonitorData.bedRows.filter((row) => {
    if (!keyword) {
      return true
    }
    return [row.name, row.campus].some((value) => value.includes(keyword))
  })
  return paginate(
    rows.map((row) => ({ ...row })),
    query.pageNum,
    query.pageSize,
  )
}

/** ICU 预警筛查 · GET /department-monitor/icu-alerts（服务端分页 + 状态筛选） */
export async function mockIcuAlerts(query: IcuAlertQuery): Promise<PageData<IcuAlertRow>> {
  await mockDelay(160)
  const rows = departmentMonitorData.icuAlerts.filter((row) => {
    if (query.status && row.status !== query.status) {
      return false
    }
    return true
  })
  return paginate(
    rows.map((row) => ({ ...row })),
    query.pageNum,
    query.pageSize,
  )
}

/** 待测评与干预记录 · GET /department-monitor/interventions（服务端分页 + 状态筛选） */
export async function mockInterventions(
  query: InterventionQuery,
): Promise<PageData<InterventionRecord>> {
  await mockDelay(160)
  const rows = interventionStore.filter((row) => {
    if (query.status && row.status !== query.status) {
      return false
    }
    return true
  })
  return paginate(
    rows.map((row) => ({ ...row, tags: [...row.tags] })),
    query.pageNum,
    query.pageSize,
  )
}

/** 干预复评 · POST /department-monitor/interventions/{id}/review（乐观锁） */
export async function mockReviewIntervention(
  id: number,
  version: number,
): Promise<InterventionRecord> {
  await mockDelay(180)
  const record = interventionStore.find((item) => item.id === id)
  if (!record) {
    throw new Error('干预记录不存在')
  }
  if (record.version !== version) {
    throw new Error('记录已被他人更新，请刷新后重试')
  }
  record.status = 'reviewed'
  record.version += 1
  return { ...record, tags: [...record.tags] }
}

/** 干预归档 · POST /department-monitor/interventions/{id}/archive（乐观锁） */
export async function mockArchiveIntervention(id: number, version: number): Promise<void> {
  await mockDelay(180)
  const index = interventionStore.findIndex((item) => item.id === id)
  if (index < 0) {
    throw new Error('干预记录不存在')
  }
  if (interventionStore[index].version !== version) {
    throw new Error('记录已被他人更新，请刷新后重试')
  }
  interventionStore.splice(index, 1)
}
