import type { AmbulanceStatus } from '@/features/emergency-dispatch/dispatch-list/types/ambulance'

export type StatusTone = 'orange' | 'red' | 'blue' | 'gray' | 'green'

export interface VehicleLocation {
  lng: number
  lat: number
}

export interface RealtimeVehicle {
  id: number
  plateNo: string
  vehicleCode: string
  status: AmbulanceStatus
  taskNo: string | null
  hospitalName: string
  crewNames: string[]
  location: VehicleLocation | null
}
