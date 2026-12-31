import type {
  BedOccupancyRow,
  CameraMonitorData,
  DepartmentDetail,
  DepartmentMonitorData,
  DepartmentRunQuery,
  DepartmentRunRow,
  IcuAlertQuery,
  IcuAlertRow,
  InterventionQuery,
  InterventionRecord,
} from '@/features/hospital-warning/department-monitor/types/department-monitor'
import type { PageData, PageQuery } from '@/shared/types/page-result'
import { cameraMonitorData } from '@/mocks/camera-monitor-mock'
import { mockDepartmentDetail } from '@/mocks/department-monitor-detail-mock'
import {
  mockArchiveIntervention,
  mockDepartmentBeds,
  mockDepartmentMonitor,
  mockDepartmentRuns,
  mockIcuAlerts,
  mockInterventions,
  mockReviewIntervention,
} from '@/mocks/department-monitor-mock'
import { isMockEnabled } from '@/utils/env'
import { formatDate } from '@/utils/format-date'
import { httpGet } from '@/utils/request'

export type { DepartmentDetail, DepartmentMonitorData }

/** GET /v1/warnings/departments 行（后端契约，字段以《院内预警模块接口文档》为准） */
interface DepartmentSummaryDto {
  deptId: string
  deptName: string | null
  total: number
  pending: number
  processing: number
  closed: number
  overdue: number
}

/** GET /v1/warnings/departments/{dept}/detail 行（后端契约，同台账行） */
interface DepartmentDetailRowDto {
  id: string
  warningNo: string
  severity: string | null
  warningName: string
  patientId: string | null
  patientName: string | null
  deptId: string | null
  deptName: string | null
  status: string | null
  triggeredAt: string | null
}

/** GET /v1/warnings/departments/{dept}/cameras（后端契约） */
interface DepartmentCamerasDto {
  deptId: string
  updatedAt: string
  cameras: Array<{
    cameraId: string
    cameraName: string | null
    online: boolean
    playUrl: string | null
    expireAt: string | null
  }>
}

/** 处置状态 → ICU 筛查行状态 */
const STATUS_TO_ICU: Record<string, 'pending' | 'processing' | 'handled'> = {
  PENDING: 'pending',
  PROCESSING: 'processing',
  HANDLED: 'handled',
  IGNORED: 'handled',
}

/** 科室监控看板 · GET /v1/warnings/departments（后端缺失维度置空，不伪造） */
export async function fetchDepartmentMonitor(): Promise<DepartmentMonitorData> {
  if (!isMockEnabled()) {
    const rows = await httpGet<DepartmentSummaryDto[]>('/v1/warnings/departments')
    const pendingAlerts = rows.reduce((sum, row) => sum + row.pending, 0)
    return {
      summary: {
        coveredDepartments: rows.length,
        inpatients: 0,
        pendingAlerts,
        monitorCells: 0,
      },
      updatedAt: formatDate(new Date()),
      alertCategories: [],
      bedCards: [],
      runRows: rows.map((row) => ({
        key: row.deptId,
        name: row.deptName ?? '未知科室',
        code: '—',
        campus: '—',
        totalBeds: 0,
        occupiedBeds: 0,
        alerts: row.total,
        occupancyRate: 0,
      })),
      bedRows: [],
      icuAlerts: [],
      interventions: [],
      monitor: { area: '—', scene: '—', note: '', access: '—', tiles: [] },
    }
  }
  return mockDepartmentMonitor()
}

/** 科室详情抽屉 · GET /v1/warnings/departments/{dept}/detail */
export async function fetchDepartmentDetail(key: string): Promise<DepartmentDetail | null> {
  if (!isMockEnabled()) {
    const data = await httpGet<{
      total: number
      deptId: string
      deptName: string | null
      list: DepartmentDetailRowDto[]
    }>(`/v1/warnings/departments/${key}/detail`, {
      params: { pageNum: 1, pageSize: 50 },
    })
    const rows = data.list ?? []
    return {
      key,
      name: data.deptName ?? rows[0]?.deptName ?? '未知科室',
      campus: '—',
      totalBeds: 0,
      occupiedBeds: 0,
      occupancyRate: 0,
      alerts: data.total ?? rows.length,
      updatedAt: formatDate(new Date()),
      // 患者床位 / 设备 / 质控任务后端暂无对应维度，置空不伪造
      patients: [],
      alertItems: rows.map((row) => ({
        id: Number(row.id),
        patientId: row.patientId !== null ? Number(row.patientId) : undefined,
        patientName: row.patientName ?? '未知患者',
        alert: row.warningName,
        level: row.severity === 'CRITICAL' ? 'danger' : 'warning',
        status: STATUS_TO_ICU[row.status ?? ''] ?? 'pending',
        occurredAt: row.triggeredAt ?? '—',
      })),
      devices: [],
      tasks: [],
    }
  }
  return mockDepartmentDetail(key)
}

/** 科室摄像头清单 · GET /v1/warnings/departments/{dept}/cameras（拉流地址短时效现签） */
export async function fetchDepartmentCameras(key: string): Promise<CameraMonitorData> {
  if (!isMockEnabled()) {
    const data = await httpGet<DepartmentCamerasDto>(`/v1/warnings/departments/${key}/cameras`)
    return {
      updatedAt: data.updatedAt,
      cameras: (data.cameras ?? []).map((camera, index) => ({
        id: index + 1,
        code: camera.cameraId,
        name: camera.cameraName ?? camera.cameraId,
        area: '—',
        scene: '—',
        campus: '—',
        department: '—',
        departmentKey: key,
        online: camera.online,
        resolution: '—',
        fps: 0,
        bitrate: '—',
        tags: [],
        todayClips: 0,
        todayEvents: 0,
        abnormalEvents: 0,
        accessSince: '—',
        events: [],
      })),
    }
  }
  return cameraMonitorData
}

/** 科室床位（后端暂无对应接口，真实模式返回空页不伪造；待后端支持后接入） */
export function fetchDepartmentBeds(query: PageQuery & { keyword?: string }): Promise<PageData<BedOccupancyRow>> {
  if (!isMockEnabled()) {
    return Promise.resolve({ list: [], total: 0 })
  }
  return mockDepartmentBeds(query)
}

/** 科室运行概况（同上，待后端支持后接入） */
export function fetchDepartmentRuns(query: DepartmentRunQuery): Promise<PageData<DepartmentRunRow>> {
  if (!isMockEnabled()) {
    return Promise.resolve({ list: [], total: 0 })
  }
  return mockDepartmentRuns(query)
}

/** ICU 预警筛查（同上，待后端支持后接入） */
export function fetchIcuAlerts(query: IcuAlertQuery): Promise<PageData<IcuAlertRow>> {
  if (!isMockEnabled()) {
    return Promise.resolve({ list: [], total: 0 })
  }
  return mockIcuAlerts(query)
}

/** 待测评与干预记录（同上，待后端支持后接入） */
export function fetchInterventions(query: InterventionQuery): Promise<PageData<InterventionRecord>> {
  if (!isMockEnabled()) {
    return Promise.resolve({ list: [], total: 0 })
  }
  return mockInterventions(query)
}

/** 归档干预记录：后端暂无对应动作接口，真实模式直接报错不伪造成功 */
export function archiveIntervention(id: number, version: number): Promise<void> {
  if (!isMockEnabled()) {
    return Promise.reject(new Error('后端暂未支持干预记录归档，待后端支持'))
  }
  return mockArchiveIntervention(id, version).then(() => undefined)
}

/** 标记复评：后端暂无对应动作接口，真实模式直接报错不伪造成功 */
export function reviewIntervention(id: number, version: number): Promise<void> {
  if (!isMockEnabled()) {
    return Promise.reject(new Error('后端暂未支持干预记录复评，待后端支持'))
  }
  return mockReviewIntervention(id, version).then(() => undefined)
}
