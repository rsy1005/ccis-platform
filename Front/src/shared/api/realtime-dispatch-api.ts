import type { AmbulanceStatus } from '@/features/emergency-dispatch/dispatch-list/types/ambulance'
import type {
  DispatchScreen,
  DispatchScreenEvent,
  DispatchScreenVehicle,
  DispatchTask,
  RealtimeDispatchSnapshot,
  RealtimeVehicle,
} from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { mockDispatchScreen, mockRealtimeDispatchSnapshot } from '@/mocks/realtime-dispatch-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet } from '@/utils/request'

export type { DispatchScreen, RealtimeDispatchSnapshot }

/** 大屏车辆状态 → 页面车辆状态。 */
const VEHICLE_STATUS: Record<DispatchScreenVehicle['status'], AmbulanceStatus> = {
  STANDBY: 'standby',
  DISPATCHED: 'dispatched',
  ON_SCENE: 'on_scene',
  RETURNING: 'returning',
  OFFLINE: 'offline',
  MAINTENANCE: 'maintenance',
}

/** 大屏事件状态 → 车辆侧任务状态；转运中仍按出警中展示。 */
const EVENT_STATUS: Record<DispatchScreenEvent['status'], AmbulanceStatus> = {
  ACCEPTED: 'standby',
  DISPATCHED: 'dispatched',
  ON_SCENE: 'on_scene',
  TRANSPORTING: 'dispatched',
  ARRIVED: 'returning',
  CLOSED: 'standby',
}

/** 实时调度大屏轮询 · GET /v1/dispatch/screen；前端按轮询间隔整包拉取。 */
export function fetchDispatchScreen(): Promise<DispatchScreen> {
  if (!isMockEnabled()) {
    return httpGet<DispatchScreen>('/v1/dispatch/screen')
  }
  return mockDispatchScreen()
}

/**
 * 实时出警页的车辆/事件快照 · 由大屏轮询结果转换。
 * 大屏接口不返回医院、班组与主诉，这里以占位符兜底；
 * statusSince 置空，避免用定位时间误判状态超时。
 */
export async function fetchRealtimeDispatchSnapshot(): Promise<RealtimeDispatchSnapshot> {
  if (isMockEnabled()) {
    return mockRealtimeDispatchSnapshot()
  }
  return toSnapshot(await fetchDispatchScreen())
}

function toSnapshot(screen: DispatchScreen): RealtimeDispatchSnapshot {
  const findEvent = (vehicleCode: string | null) =>
    screen.inTransitEvents.find((event) => event.vehicleCode === vehicleCode)

  const vehicles: RealtimeVehicle[] = screen.vehicles.map((vehicle) => {
    const event = findEvent(vehicle.vehicleCode)
    return {
      id: Number(vehicle.vehicleId),
      plateNo: vehicle.plateNo,
      vehicleCode: vehicle.vehicleCode,
      status: VEHICLE_STATUS[vehicle.status],
      statusSince: null,
      taskNo: event?.eventNo ?? null,
      eventId: event ? Number(event.eventId) : null,
      hospitalName: '—',
      crewNames: [],
      online: vehicle.online,
      location:
        vehicle.longitude === null || vehicle.latitude === null
          ? null
          : { lng: vehicle.longitude, lat: vehicle.latitude },
    }
  })

  const tasks: DispatchTask[] = screen.inTransitEvents.map((event) => {
    const vehicle = screen.vehicles.find((item) => item.vehicleCode === event.vehicleCode)
    return {
      id: Number(event.eventId),
      taskNo: event.eventNo,
      vehicleId: vehicle ? Number(vehicle.vehicleId) : 0,
      plateNo: event.plateNo ?? '—',
      hospitalName: '—',
      crewNames: [],
      chiefComplaint: '',
      address: event.address ?? '',
      occurredAt: event.lastLocatedAt ?? '',
      status: EVENT_STATUS[event.status],
      source: 'external',
    }
  })

  return {
    vehicles,
    tasks,
    channel: {
      online: screen.syncStatus !== 'FAILED',
      manualAllowed: screen.syncStatus === 'FAILED',
      lastReceivedAt: screen.syncedAt,
    },
  }
}
