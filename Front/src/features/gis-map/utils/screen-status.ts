import type { AmbulanceStatus } from '@/features/emergency-dispatch/dispatch-list/types/ambulance'
import type { ScreenEventStatus } from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'

/**
 * 大屏事件状态 → 页面救护车任务状态
 * 两者枚举命名与语义不同，必须显式转换，禁止用类型断言绕过检查。
 */
export function toAmbulanceStatusFromScreenEvent(status: ScreenEventStatus): AmbulanceStatus {
  switch (status) {
    case 'ACCEPTED':
    case 'DISPATCHED':
      return 'dispatched'
    case 'ON_SCENE':
    case 'ARRIVED':
      return 'on_scene'
    case 'TRANSPORTING':
      return 'returning'
    case 'CLOSED':
    default:
      return 'standby'
  }
}
