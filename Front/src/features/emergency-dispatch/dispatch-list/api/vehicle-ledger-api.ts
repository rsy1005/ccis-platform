import type { AmbulanceRow, AmbulanceStatus } from '../types/ambulance'
import type { VehicleStatus } from './vehicle-status'
import { mockAmbulanceList } from '@/mocks/ambulance-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet } from '@/utils/request'
import { toAmbulanceStatus, toVehicleStatus } from './vehicle-status'

export type { VehicleStatus } from './vehicle-status'

/** 车辆台账列表查询参数 · 接口文档 4.5.1 */
export interface VehicleListQuery {
  pageNum?: number
  pageSize?: number
  orgId?: string
  status?: VehicleStatus
  online?: boolean
  keyword?: string
}

/** 车辆台账列表项 · 接口文档 4.5.1 */
export interface VehicleListItem {
  id: string
  vehicleCode: string
  plateNo: string
  vehicleType: string
  orgId: string
  orgName: string
  status: VehicleStatus
  online: boolean
  currentDriverId: string | null
  currentDriverName: string | null
  /** 当班车组人员姓名列表；未排班（如维保）时后端返回 null。 */
  crewNames: string[] | null
  lastLocatedAt: string | null
  extSource: string | null
  extId: string | null
  syncedAt: string | null
  syncStatus: 'OK' | 'FAILED'
}

/** 车辆台账列表响应 · 接口文档 4.5.1 */
export interface VehicleListPage {
  pageNum: number
  pageSize: number
  total: number
  list: VehicleListItem[]
}

/** 页面侧查询参数：状态使用页面枚举，'all' 表示不过滤 */
export interface VehiclePageQuery {
  pageNum?: number
  pageSize?: number
  orgId?: string
  status?: AmbulanceStatus | 'all'
  online?: boolean
  keyword?: string
}

/** 页面侧台账分页结果（已转换为 AmbulanceRow） */
export interface AmbulanceListPage {
  pageNum: number
  pageSize: number
  total: number
  list: AmbulanceRow[]
}

function toAmbulanceRow(item: VehicleListItem): AmbulanceRow {
  return {
    id: Number(item.id),
    plateNo: item.plateNo,
    vehicleCode: item.vehicleCode,
    status: toAmbulanceStatus(item.status),
    // 列表接口不返回状态开始时间，超时监控在列表页不生效。
    statusSince: null,
    organizationName: item.orgName,
    // 台账接口未返回绑定医院，以所属机构兜底。
    hospitalName: item.orgName,
    // 维保等未排班车辆后端会返回 null。
    crewNames: item.crewNames ?? [],
    taskNo: null,
    vehicleType: item.vehicleType,
    online: item.online,
    syncedAt: item.syncedAt,
    syncStatus: item.syncStatus,
  }
}

function toVehicleListQuery(query: VehiclePageQuery): VehicleListQuery {
  return {
    pageNum: query.pageNum,
    pageSize: query.pageSize,
    orgId: query.orgId,
    status: query.status && query.status !== 'all' ? toVehicleStatus(query.status) : undefined,
    online: query.online,
    keyword: query.keyword,
  }
}

/** 演示环境按同样条件在本地过滤、分页。 */
async function mockVehiclePage(query: VehiclePageQuery = {}): Promise<AmbulanceListPage> {
  const all = await mockAmbulanceList()
  const keyword = query.keyword?.toLowerCase()
  const filtered = all.filter((row) => {
    if (query.status && query.status !== 'all' && row.status !== query.status) {
      return false
    }
    if (query.online !== undefined && (row.online ?? true) !== query.online) {
      return false
    }
    if (
      keyword &&
      !row.plateNo.toLowerCase().includes(keyword) &&
      !row.vehicleCode.toLowerCase().includes(keyword)
    ) {
      return false
    }
    return true
  })
  const pageNum = query.pageNum ?? 1
  const pageSize = query.pageSize ?? 20
  const start = (pageNum - 1) * pageSize
  return {
    pageNum,
    pageSize,
    total: filtered.length,
    list: filtered.slice(start, start + pageSize),
  }
}

/** 车辆台账列表查询 · GET /v1/vehicles；mock 开启时返回本地演示数据。 */
export async function fetchVehiclePage(
  query: VehiclePageQuery = {},
): Promise<AmbulanceListPage> {
  if (!isMockEnabled()) {
    const data = await httpGet<VehicleListPage>('/v1/vehicles', {
      params: toVehicleListQuery(query),
    })
    return {
      pageNum: data.pageNum,
      pageSize: data.pageSize,
      total: data.total,
      list: data.list.map(toAmbulanceRow),
    }
  }
  return mockVehiclePage(query)
}

/**
 * 取全量车辆台账，供监控大屏等不分页场景使用。
 * 按接口分页上限 100 条/页逐页拉取后合并。
 */
export async function fetchVehicleList(): Promise<AmbulanceRow[]> {
  const pageSize = 100
  const first = await fetchVehiclePage({ pageNum: 1, pageSize })
  const list = [...first.list]
  const pageCount = Math.ceil(first.total / pageSize)
  for (let pageNum = 2; pageNum <= pageCount; pageNum += 1) {
    const page = await fetchVehiclePage({ pageNum, pageSize })
    list.push(...page.list)
  }
  return list
}
