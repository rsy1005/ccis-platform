/**
 * 监控大屏聚合快照类型（对应《11-监控大屏新增数据文档》§4.2 数据格式标准）。
 * 后端契约：GET /screen/overview，信封 data 即本结构。
 */

/** D1 在岗医护人力（补齐「医生护士数」口径）。 */
export interface StaffOnDuty {
  /** 当前在岗医生数 */
  doctors: number
  /** 当前在岗护士数 */
  nurses: number
  /** 所属医院 */
  hospitalName: string
  /** 数据更新时间（ISO 8601） */
  updatedAt: string
}

/** D2 协作节点实时负荷，nodeId 对齐 gis-collab.json 的 CollabNode.id。 */
export interface NodeLoad {
  nodeId: string
  /** 当前急诊在诊人数 */
  er: number
  /** 空余床位数 */
  bedsFree: number
  /** 床位使用率（0–1） */
  occupancyRate: number
  /** 负荷偏高（服务端按可配置阈值判定） */
  tight: boolean
  /** 数据更新时间（ISO 8601） */
  updatedAt: string
}

export type VehicleStatus = 'idle' | 'dispatching' | 'onScene' | 'returning' | 'offline'

/** D3 急救运行统计（今日 KPI 口径）。 */
export interface DispatchStats {
  todayEvents: number
  todayDispatched: number
  todayClosed: number
  /** 平均响应时长（接警→出车，秒） */
  avgResponseSeconds: number
  vehicleStatusCount: Record<VehicleStatus, number>
}

export type ScreenAlertLevel = 'critical' | 'high'
export type ScreenAlertSource = 'warning' | 'dispatch' | 'icu'

/** D4 大屏高优先级告警。 */
export interface ScreenAlert {
  id: string
  level: ScreenAlertLevel
  source: ScreenAlertSource
  /** 展示文案（服务端拼装，≤ 40 字） */
  text: string
  occurredAt: string
}

/** 聚合快照：字段不可缺，未知值用 null（禁止用 0 表达未知）。 */
export interface ScreenOverview {
  staffOnDuty: StaffOnDuty | null
  nodeLoads: NodeLoad[]
  dispatchStats: DispatchStats
  /** 按 occurredAt 倒序，服务端截断 ≤ 20 条 */
  screenAlerts: ScreenAlert[]
  /** 服务端时间（ISO 8601），用于新鲜度判定 */
  serverTime: string
}
