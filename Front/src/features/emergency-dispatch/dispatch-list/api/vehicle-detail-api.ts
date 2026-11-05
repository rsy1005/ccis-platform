import type { AmbulanceRow, VehicleLocation } from '../types/ambulance'
import type { VehicleStatus } from './vehicle-status'
import { mockAmbulanceDetail } from '@/mocks/ambulance-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet } from '@/utils/request'
import { toAmbulanceStatus } from './vehicle-status'

/** 车辆当前未完结调度任务 · 接口文档 4.5.2 */
export interface VehicleCurrentTask {
  id: string
  taskNo: string
  status: string
  eventId: string
  eventNo: string
}

/** 车辆关联事件摘要 · 接口文档 4.5.2 */
export interface VehicleEventSummary {
  id: string
  eventNo: string
  status: string
  riskLevel: string
  chiefComplaint: string
}

/** 车辆当日班组排班 · 接口文档 4.5.2 */
export interface VehicleShiftItem {
  id: string
  shiftType: string
  startAt: string
  endAt: string
}

/** 车载设备 · 接口文档 4.5.2 */
export interface VehicleDeviceItem {
  id: string
  deviceCode: string
  deviceType: string
  online: boolean
}

/** 车辆详情响应 · 接口文档 4.5.2 */
export interface VehicleDetail {
  id: string
  vehicleCode: string
  plateNo: string
  vehicleType: string
  model: string
  orgId: string
  orgName: string
  status: VehicleStatus
  online: boolean
  currentDriverId: string | null
  currentDriverName: string | null
  /** 当班车组人员姓名列表；未排班（如维保）时后端返回 null。 */
  crewNames: string[] | null
  lastLocation: VehicleLocation | null
  currentTask: VehicleCurrentTask | null
  eventSummary: VehicleEventSummary | null
  todayShifts: VehicleShiftItem[]
  devices: VehicleDeviceItem[]
  extSource: string | null
  extId: string | null
  syncedAt: string | null
  syncStatus: 'OK' | 'FAILED'
}

/** 页面侧车辆详情：在列表行基础上补齐详情区块 */
export interface AmbulanceDetail extends AmbulanceRow {
  vehicleType: string
  model: string
  online: boolean
  currentDriverName: string | null
  lastLocation: VehicleLocation | null
  currentTask: VehicleCurrentTask | null
  eventSummary: VehicleEventSummary | null
  todayShifts: VehicleShiftItem[]
  devices: VehicleDeviceItem[]
  extSource: string | null
  extId: string | null
  syncedAt: string | null
  syncStatus: 'OK' | 'FAILED'
}

function toAmbulanceDetail(detail: VehicleDetail): AmbulanceDetail {
  return {
    id: Number(detail.id),
    plateNo: detail.plateNo,
    vehicleCode: detail.vehicleCode,
    status: toAmbulanceStatus(detail.status),
    // 详情接口不返回状态开始时间，超时监控仅依赖轮询快照。
    statusSince: null,
    organizationName: detail.orgName,
    // 详情接口未返回绑定医院，以所属机构兜底。
    hospitalName: detail.orgName,
    // 维保等未排班车辆后端会返回 null。
    crewNames: detail.crewNames ?? [],
    taskNo: detail.currentTask?.taskNo ?? null,
    vehicleType: detail.vehicleType,
    model: detail.model,
    online: detail.online,
    currentDriverName: detail.currentDriverName,
    lastLocation: detail.lastLocation,
    currentTask: detail.currentTask,
    eventSummary: detail.eventSummary,
    todayShifts: detail.todayShifts,
    devices: detail.devices,
    extSource: detail.extSource,
    extId: detail.extId,
    syncedAt: detail.syncedAt,
    syncStatus: detail.syncStatus,
  }
}

/** 演示环境在列表演示数据上补齐详情字段。 */
async function mockVehicleDetail(id: number): Promise<AmbulanceDetail> {
  const row = await mockAmbulanceDetail(id)
  return {
    ...row,
    vehicleType: '监护型',
    model: '福特全顺',
    online: row.status !== 'offline',
    currentDriverName: row.crewNames[0] ?? null,
    lastLocation: null,
    currentTask: row.taskNo
      ? {
          id: '',
          taskNo: row.taskNo,
          status: row.status.toUpperCase(),
          eventId: '',
          eventNo: '',
        }
      : null,
    eventSummary: null,
    todayShifts: [],
    devices: [],
    extSource: 'MOCK',
    extId: String(row.id),
    syncedAt: row.statusSince,
    syncStatus: 'OK',
  }
}

/** 车辆详情查询 · GET /v1/vehicles/{id}；mock 开启时返回本地演示数据。 */
export async function fetchVehicleDetail(id: number): Promise<AmbulanceDetail> {
  if (!isMockEnabled()) {
    return toAmbulanceDetail(await httpGet<VehicleDetail>(`/v1/vehicles/${id}`))
  }
  return mockVehicleDetail(id)
}
