import type { AmbulanceStatus } from '../types/ambulance'
import { STATUS_TIMEOUT_MINUTES } from '../constants/status-timeout'

export interface StatusTimeoutInfo {
  /** 是否纳入超时监控（仅活跃状态参与） */
  monitored: boolean
  /** 当前状态是否已超过阈值 */
  isTimeout: boolean
  /** 当前状态已持续的分钟数 */
  elapsedMinutes: number
  /** 超过阈值的分钟数（向下取整） */
  overshotMinutes: number
}

const NOT_MONITORED: StatusTimeoutInfo = {
  monitored: false,
  isTimeout: false,
  elapsedMinutes: 0,
  overshotMinutes: 0,
}

/**
 * 判断单辆车当前状态是否超时。
 * 纯函数：不依赖定时器，任何时刻调用都基于传入时间即时计算。
 */
export function evaluateStatusTimeout(
  status: AmbulanceStatus,
  statusSince: string | null,
  now = Date.now(),
): StatusTimeoutInfo {
  const threshold = STATUS_TIMEOUT_MINUTES[status]
  if (threshold === undefined || !statusSince) {
    return NOT_MONITORED
  }

  const startedAt = new Date(statusSince).getTime()
  if (Number.isNaN(startedAt)) {
    return NOT_MONITORED
  }

  const elapsedMinutes = Math.max(0, (now - startedAt) / 60000)
  const isTimeout = elapsedMinutes > threshold

  return {
    monitored: true,
    isTimeout,
    elapsedMinutes,
    overshotMinutes: Math.floor(elapsedMinutes - threshold),
  }
}

/** 超时提示文案；未超时或未监控返回空串。 */
export function statusTimeoutText(info: StatusTimeoutInfo): string {
  if (!info.isTimeout) {
    return ''
  }
  return `已超时 ${Math.max(1, info.overshotMinutes)} 分钟`
}
