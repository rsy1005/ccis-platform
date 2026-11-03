import type { AmbulanceStatus } from '../types/ambulance'

/**
 * 救护车各活跃状态的超时阈值（分钟）。
 * 状态持续时间超过阈值仍未更新，判定为异常并提示。
 * standby 为待命正常态，不参与超时监控。
 */
export const STATUS_TIMEOUT_MINUTES: Partial<Record<AmbulanceStatus, number>> = {
  dispatched: 30,
  on_scene: 60,
  returning: 45,
}
