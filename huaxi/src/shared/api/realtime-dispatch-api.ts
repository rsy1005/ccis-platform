import type { RealtimeDispatchSnapshot } from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { mockRealtimeDispatchSnapshot } from '@/mocks/realtime-dispatch-mock'

export type { RealtimeDispatchSnapshot }

/** 实时调度大屏轮询 · GET /api/v1/dispatch/screen（演练环境使用本地 mock）。 */
export function fetchRealtimeDispatchSnapshot(): Promise<RealtimeDispatchSnapshot> {
  return mockRealtimeDispatchSnapshot()
}
