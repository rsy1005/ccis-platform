import type {
  DepartmentDeviceStatus,
  DepartmentTaskStatus,
  IcuAlertStatus,
  InterventionTag,
} from '../types/department-monitor'

/** ICU 预警筛查状态文案 */
export const ICU_ALERT_STATUS_LABELS: Record<IcuAlertStatus, string> = {
  pending: '待复核',
  processing: '处置中',
  handled: '已处置',
}

/** 干预记录标签文案 */
export const INTERVENTION_TAG_LABELS: Record<InterventionTag, string> = {
  archive: '档案',
  critical: '重症',
  bedside: '床旁',
}

/** 设备状态文案 */
export const DEVICE_STATUS_LABELS: Record<DepartmentDeviceStatus, string> = {
  online: '在线',
  offline: '离线',
  maintenance: '维护',
}

/** 科室任务状态文案 */
export const DEPARTMENT_TASK_STATUS_LABELS: Record<DepartmentTaskStatus, string> = {
  pending: '待整改',
  rectifying: '整改中',
  reviewing: '待复评',
  completed: '已完成',
}
