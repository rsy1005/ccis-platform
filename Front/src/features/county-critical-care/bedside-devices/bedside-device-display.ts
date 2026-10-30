import type {
  DeviceCollectionStatus,
  DeviceExtSource,
  DeviceSyncStatus,
} from '@/shared/api/bedside-devices-api'

/** 镜像同步状态中文映射。 */
export const SYNC_STATUS_LABELS: Record<DeviceSyncStatus, string> = {
  SYNCED: '已同步',
  PENDING: '待同步',
  FAILED: '同步失败',
}

export const SYNC_STATUS_TAG_TYPES: Record<DeviceSyncStatus, string> = {
  SYNCED: 'success',
  PENDING: 'warning',
  FAILED: 'danger',
}

/** 镜像来源系统中文映射。 */
export const EXT_SOURCE_LABELS: Record<DeviceExtSource, string> = {
  HIS: 'HIS 系统',
  EMR: '电子病历',
  GATEWAY: '设备网关',
  MANUAL: '手工录入',
}

/** 设备类型采集状态中文映射。 */
export const COLLECTION_STATUS_LABELS: Record<DeviceCollectionStatus, string> = {
  COLLECTING: '采集中',
  PAUSED: '已暂停',
  UNSUPPORTED: '不支持采集',
}

export const COLLECTION_STATUS_TAG_TYPES: Record<DeviceCollectionStatus, string> = {
  COLLECTING: 'success',
  PAUSED: 'warning',
  UNSUPPORTED: 'info',
}
